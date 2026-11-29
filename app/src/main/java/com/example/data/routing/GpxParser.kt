package com.example.data.routing

import android.content.Context
import android.net.Uri
import android.util.Xml
import com.example.location.GeoMath
import com.example.model.LatLngPoint
import com.example.model.PointType
import com.example.model.RouteData
import com.example.model.RoutePoint
import com.example.model.RouteSource
import com.example.model.TravelMode
import java.io.InputStream
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import org.xmlpull.v1.XmlPullParser

object GpxParser {

  suspend fun parseFromUri(context: Context, uri: Uri): RouteData? =
    withContext(Dispatchers.IO) {
      runCatching {
          context.contentResolver.openInputStream(uri)?.use { stream -> parseStream(stream) }
        }
        .getOrNull()
    }

  fun parseStream(inputStream: InputStream): RouteData? {
    val trackPoints = mutableListOf<LatLngPoint>()
    val routePoints = mutableListOf<LatLngPoint>()
    val wayPoints = mutableListOf<LatLngPoint>()
    var trackName: String? = null
    var currentTag: String? = null

    val parser = Xml.newPullParser()
    parser.setFeature(XmlPullParser.FEATURE_PROCESS_NAMESPACES, false)
    parser.setInput(inputStream, null)

    var eventType = parser.eventType
    while (eventType != XmlPullParser.END_DOCUMENT) {
      when (eventType) {
        XmlPullParser.START_TAG -> {
          currentTag = parser.name?.lowercase()
          when (currentTag) {
            "trkpt" -> readLatLon(parser)?.let { trackPoints.add(it) }
            "rtept" -> readLatLon(parser)?.let { routePoints.add(it) }
            "wpt" -> readLatLon(parser)?.let { wayPoints.add(it) }
          }
        }
        XmlPullParser.TEXT -> {
          if (currentTag == "name" && trackName.isNullOrBlank()) {
            val text = parser.text?.trim()
            if (!text.isNullOrBlank()) {
              trackName = text
            }
          }
        }
        XmlPullParser.END_TAG -> {
          currentTag = null
        }
      }
      eventType = parser.next()
    }

    val polyline =
      when {
        trackPoints.isNotEmpty() -> trackPoints
        routePoints.isNotEmpty() -> routePoints
        wayPoints.isNotEmpty() -> wayPoints
        else -> return null
      }

    val markerAnchors = selectRepresentativeMarkers(polyline)
    val pins =
      markerAnchors.mapIndexed { idx, latLng ->
        val type =
          when {
            markerAnchors.size == 1 -> PointType.START
            idx == 0 -> PointType.START
            idx == markerAnchors.lastIndex -> PointType.END
            else -> PointType.WAYPOINT
          }
        RoutePoint(
          latitude = latLng.latitude,
          longitude = latLng.longitude,
          order = idx,
          dwellSeconds = 0,
          type = type,
        )
      }

    return RouteData(
      name = trackName ?: "GPX Track",
      points = pins,
      roadPathCoordinates = polyline,
      travelMode = TravelMode.DRIVING,
      isClosedLoop = false,
      totalDistanceMeters = GeoMath.totalPathDistance(polyline),
      source = RouteSource.GPX,
    )
  }

  private fun readLatLon(parser: XmlPullParser): LatLngPoint? {
    val lat = parser.getAttributeValue(null, "lat")?.toDoubleOrNull() ?: return null
    val lon = parser.getAttributeValue(null, "lon")?.toDoubleOrNull() ?: return null
    return LatLngPoint(lat, lon)
  }

  /**
   * Keeps map pin markers clean on dense GPX tracks (up to 12 evenly spaced anchor pins)
   * while preserving 100% of raw coordinates in [RouteData.roadPathCoordinates].
   */
  private fun selectRepresentativeMarkers(raw: List<LatLngPoint>): List<LatLngPoint> {
    if (raw.size <= 10) return raw
    val result = mutableListOf<LatLngPoint>()
    val maxPins = 10
    val step = (raw.size - 1).toDouble() / (maxPins - 1)
    for (i in 0 until maxPins) {
      val idx = (i * step).toInt().coerceIn(0, raw.lastIndex)
      result.add(raw[idx])
    }
    return result
  }
}
