package ir.yektap.epicghostgps.data.routing

import android.content.Context
import android.net.Uri
import ir.yektap.epicghostgps.location.GeoMath
import ir.yektap.epicghostgps.model.LatLngPoint
import ir.yektap.epicghostgps.model.PointType
import ir.yektap.epicghostgps.model.RouteData
import ir.yektap.epicghostgps.model.RoutePoint
import ir.yektap.epicghostgps.model.RouteSource
import ir.yektap.epicghostgps.model.TravelMode
import java.io.InputStream
import javax.xml.parsers.DocumentBuilderFactory
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import org.w3c.dom.Element
import org.w3c.dom.Node

object GpxParser {

  suspend fun parseFromUri(context: Context, uri: Uri): RouteData? =
    withContext(Dispatchers.IO) {
      runCatching {
          context.contentResolver.openInputStream(uri)?.use { stream -> parseStream(stream) }
        }
        .getOrNull()
    }

  fun parseStream(inputStream: InputStream): RouteData? {
    val factory =
      DocumentBuilderFactory.newInstance().apply {
        isNamespaceAware = false
        runCatching {
          setFeature("http://apache.org/xml/features/disallow-doctype-decl", true)
          setFeature("http://xml.org/sax/features/external-general-entities", false)
          setFeature("http://xml.org/sax/features/external-parameter-entities", false)
        }
      }
    val document = factory.newDocumentBuilder().parse(inputStream)
    document.documentElement?.normalize()

    val trackPoints = mutableListOf<LatLngPoint>()
    val routePoints = mutableListOf<LatLngPoint>()
    val wayPoints = mutableListOf<LatLngPoint>()
    var trackName: String? = null

    fun visit(node: Node) {
      if (node.nodeType == Node.ELEMENT_NODE) {
        val el = node as Element
        when (el.tagName.lowercase()) {
          "trkpt" -> readLatLon(el)?.let { trackPoints.add(it) }
          "rtept" -> readLatLon(el)?.let { routePoints.add(it) }
          "wpt" -> readLatLon(el)?.let { wayPoints.add(it) }
          "name" -> {
            if (trackName.isNullOrBlank()) {
              val text = el.textContent?.trim()
              if (!text.isNullOrBlank()) trackName = text
            }
          }
        }
      }
      val children = node.childNodes
      for (i in 0 until children.length) {
        visit(children.item(i))
      }
    }

    document.documentElement?.let { visit(it) }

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

  private fun readLatLon(element: Element): LatLngPoint? {
    val lat = element.getAttribute("lat").toDoubleOrNull() ?: return null
    val lon = element.getAttribute("lon").toDoubleOrNull() ?: return null
    return LatLngPoint(lat, lon)
  }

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
