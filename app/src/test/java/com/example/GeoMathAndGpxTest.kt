package com.example

import com.example.data.routing.GpxParser
import com.example.location.GeoMath
import com.example.model.LatLngPoint
import com.example.model.PointType
import com.example.model.RoutePoint
import com.example.model.RouteSource
import java.io.ByteArrayInputStream
import org.junit.Assert.assertEquals
import org.junit.Assert.assertNotNull
import org.junit.Assert.assertTrue
import org.junit.Test
import org.junit.runner.RunWith
import org.robolectric.RobolectricTestRunner
import org.robolectric.annotation.Config

@RunWith(RobolectricTestRunner::class)
@Config(sdk = [36])
class GeoMathAndGpxTest {

  @Test
  fun `interpolation and bearing along north path`() {
    val p1 = LatLngPoint(35.6892, 51.3890)
    val p2 = LatLngPoint(35.6992, 51.3890)
    val bearing = GeoMath.bearingDegrees(p1, p2)
    assertTrue("Expected near 0 deg north, got $bearing", bearing < 1f || bearing > 359f)

    val mid = GeoMath.interpolate(p1, p2, 0.5)
    assertEquals(35.6942, mid.latitude, 0.0001)
    assertEquals(51.3890, mid.longitude, 0.0001)
  }

  @Test
  fun `dwell stop metrics map accurately to cumulative path distances`() {
    val path =
      listOf(
        LatLngPoint(35.6800, 51.3800),
        LatLngPoint(35.6850, 51.3800),
        LatLngPoint(35.6900, 51.3800),
      )
    val waypoints =
      listOf(
        RoutePoint(latitude = 35.6800, longitude = 51.3800, order = 0, dwellSeconds = 0, type = PointType.START),
        RoutePoint(latitude = 35.6850, longitude = 51.3800, order = 1, dwellSeconds = 12, type = PointType.WAYPOINT),
        RoutePoint(latitude = 35.6900, longitude = 51.3800, order = 2, dwellSeconds = 0, type = PointType.END),
      )

    val (cumulative, dwellStops) = GeoMath.buildPathMetrics(path, waypoints)
    assertEquals(3, cumulative.size)
    assertEquals(1, dwellStops.size)
    assertEquals(12, dwellStops.first().second.dwellSeconds)
    assertEquals(cumulative[1], dwellStops.first().first, 1.0)
  }

  @Test
  fun `gradual fluctuation remains within configured radius`() {
    val anchor = LatLngPoint(35.6892, 51.3890)
    var offset = 0.0 to 0.0
    val maxRadius = 2.5
    repeat(25) {
      val next = GeoMath.nextGradualFluctuation(anchor, offset, maxRadius)
      offset = next.second
      val dist = GeoMath.distanceMeters(anchor, next.first)
      assertTrue("Distance $dist exceeded radius $maxRadius", dist <= maxRadius + 0.15)
    }
  }

  @Test
  fun `gpx parser reads trkpt track name and coordinates`() {
    val gpxXml =
      """
      <?xml version="1.0" encoding="UTF-8"?>
      <gpx version="1.1" creator="Test">
        <trk>
          <name>Morning Loop</name>
          <trkseg>
            <trkpt lat="35.7000" lon="51.4000"></trkpt>
            <trkpt lat="35.7050" lon="51.4050"></trkpt>
            <trkpt lat="35.7100" lon="51.4100"></trkpt>
          </trkseg>
        </trk>
      </gpx>
      """.trimIndent()

    val parsed = GpxParser.parseStream(ByteArrayInputStream(gpxXml.toByteArray()))
    assertNotNull(parsed)
    assertEquals("Morning Loop", parsed!!.name)
    assertEquals(RouteSource.GPX, parsed.source)
    assertEquals(3, parsed.roadPathCoordinates.size)
    assertEquals(3, parsed.points.size)
    assertTrue(parsed.totalDistanceMeters > 500.0)
  }
}
