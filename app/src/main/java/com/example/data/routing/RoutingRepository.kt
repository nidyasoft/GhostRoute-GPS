package com.example.data.routing

import com.example.location.GeoMath
import com.example.model.LatLngPoint
import com.example.model.RoutePoint
import com.example.model.RoutingStatus
import com.example.model.TravelMode
import com.squareup.moshi.Moshi
import com.squareup.moshi.kotlin.reflect.KotlinJsonAdapterFactory
import java.util.Locale
import java.util.concurrent.TimeUnit
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import okhttp3.OkHttpClient
import retrofit2.Retrofit
import retrofit2.converter.moshi.MoshiConverterFactory
import retrofit2.http.Body
import retrofit2.http.GET
import retrofit2.http.Header
import retrofit2.http.POST
import retrofit2.http.Path
import retrofit2.http.Query

data class OsrmResponse(val code: String? = null, val routes: List<OsrmRoute>? = null)

data class OsrmRoute(val geometry: GeoJsonGeometry? = null)

data class GeoJsonGeometry(val coordinates: List<List<Double>>? = null)

data class OrsDirectionsRequest(val coordinates: List<List<Double>>)

data class OrsResponse(val features: List<OrsFeature>? = null)

data class OrsFeature(val geometry: GeoJsonGeometry? = null)

interface OsrmApi {
  @GET("route/v1/{profile}/{coordinates}")
  suspend fun getRoute(
    @Path("profile") profile: String,
    @Path("coordinates", encoded = true) coordinates: String,
    @Query("overview") overview: String = "full",
    @Query("geometries") geometries: String = "geojson",
  ): OsrmResponse
}

interface OrsApi {
  @POST("v2/directions/{profile}/geojson")
  suspend fun getDirections(
    @Path("profile") profile: String,
    @Header("Authorization") apiKey: String,
    @Body request: OrsDirectionsRequest,
  ): OrsResponse
}

data class BuiltRoutePath(
  val coordinates: List<LatLngPoint>,
  val totalDistanceMeters: Double,
  val status: RoutingStatus,
)

class RoutingRepository {
  private val moshi: Moshi = Moshi.Builder().addLast(KotlinJsonAdapterFactory()).build()

  private val okHttpClient: OkHttpClient =
    OkHttpClient.Builder()
      .connectTimeout(8, TimeUnit.SECONDS)
      .readTimeout(12, TimeUnit.SECONDS)
      .addInterceptor { chain ->
        val req =
          chain
            .request()
            .newBuilder()
            .header("User-Agent", "GhostRouteGPS-Android/1.0")
            .build()
        chain.proceed(req)
      }
      .build()

  private val osrmApi: OsrmApi =
    Retrofit.Builder()
      .baseUrl("https://router.project-osrm.org/")
      .client(okHttpClient)
      .addConverterFactory(MoshiConverterFactory.create(moshi))
      .build()
      .create(OsrmApi::class.java)

  private val orsApi: OrsApi =
    Retrofit.Builder()
      .baseUrl("https://api.openrouteservice.org/")
      .client(okHttpClient)
      .addConverterFactory(MoshiConverterFactory.create(moshi))
      .build()
      .create(OrsApi::class.java)

  suspend fun buildRoutePath(
    points: List<RoutePoint>,
    onTheRoads: Boolean,
    travelMode: TravelMode,
    isClosedLoop: Boolean,
    orsApiKey: String,
  ): BuiltRoutePath =
    withContext(Dispatchers.IO) {
      if (points.isEmpty()) {
        return@withContext BuiltRoutePath(emptyList(), 0.0, RoutingStatus.IDLE)
      }
      if (points.size == 1) {
        return@withContext BuiltRoutePath(
          listOf(points.first().toLatLng()),
          0.0,
          RoutingStatus.STRAIGHT_LINE,
        )
      }

      val routeAnchors =
        if (isClosedLoop && points.size >= 2) {
          points.map { it.toLatLng() } + points.first().toLatLng()
        } else {
          points.map { it.toLatLng() }
        }

      if (!onTheRoads) {
        return@withContext BuiltRoutePath(
          coordinates = routeAnchors,
          totalDistanceMeters = GeoMath.totalPathDistance(routeAnchors),
          status = RoutingStatus.STRAIGHT_LINE,
        )
      }

      // 1. Try OpenRouteService if user configured an API key
      val cleanOrsKey = orsApiKey.trim()
      if (cleanOrsKey.isNotEmpty()) {
        val orsResult = queryOrs(routeAnchors, travelMode, cleanOrsKey)
        if (orsResult != null && orsResult.size >= 2) {
          return@withContext BuiltRoutePath(
            coordinates = orsResult,
            totalDistanceMeters = GeoMath.totalPathDistance(orsResult),
            status = RoutingStatus.ORS_SNAP,
          )
        }
      }

      // 2. Try free public OSRM routing service
      val osrmResult = queryOsrm(routeAnchors, travelMode)
      if (osrmResult != null && osrmResult.size >= 2) {
        return@withContext BuiltRoutePath(
          coordinates = osrmResult,
          totalDistanceMeters = GeoMath.totalPathDistance(osrmResult),
          status = RoutingStatus.OSRM_SNAP,
        )
      }

      // 3. Offline / network failure fallback to straight geodesic path
      BuiltRoutePath(
        coordinates = routeAnchors,
        totalDistanceMeters = GeoMath.totalPathDistance(routeAnchors),
        status = RoutingStatus.OFFLINE_FALLBACK,
      )
    }

  private suspend fun queryOrs(
    anchors: List<LatLngPoint>,
    travelMode: TravelMode,
    apiKey: String,
  ): List<LatLngPoint>? =
    runCatching {
        val profile =
          when (travelMode) {
            TravelMode.DRIVING -> "driving-car"
            TravelMode.WALKING -> "foot-walking"
          }
        val coords = anchors.map { listOf(it.longitude, it.latitude) }
        val response = orsApi.getDirections(profile, apiKey, OrsDirectionsRequest(coords))
        val raw = response.features?.firstOrNull()?.geometry?.coordinates ?: return null
        raw.mapNotNull { pair ->
          if (pair.size >= 2) LatLngPoint(pair[1], pair[0]) else null
        }
      }
      .getOrNull()

  private suspend fun queryOsrm(
    anchors: List<LatLngPoint>,
    travelMode: TravelMode,
  ): List<LatLngPoint>? =
    runCatching {
        val profile =
          when (travelMode) {
            TravelMode.DRIVING -> "driving"
            TravelMode.WALKING -> "foot"
          }
        val coordsParam =
          anchors.joinToString(";") {
            String.format(Locale.US, "%.6f,%.6f", it.longitude, it.latitude)
          }
        val response = osrmApi.getRoute(profile = profile, coordinates = coordsParam)
        if (response.code != "Ok") return null
        val raw = response.routes?.firstOrNull()?.geometry?.coordinates ?: return null
        raw.mapNotNull { pair ->
          if (pair.size >= 2) LatLngPoint(pair[1], pair[0]) else null
        }
      }
      .getOrNull()
}
