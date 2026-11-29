package com.example.location

import com.example.model.LatLngPoint
import com.example.model.RoutePoint
import kotlin.math.PI
import kotlin.math.abs
import kotlin.math.asin
import kotlin.math.atan2
import kotlin.math.cos
import kotlin.math.sin
import kotlin.math.sqrt
import kotlin.random.Random

object GeoMath {
  private const val EARTH_RADIUS_METERS = 6_371_000.0

  fun distanceMeters(a: LatLngPoint, b: LatLngPoint): Double =
    distanceMeters(a.latitude, a.longitude, b.latitude, b.longitude)

  fun distanceMeters(lat1: Double, lon1: Double, lat2: Double, lon2: Double): Double {
    val dLat = Math.toRadians(lat2 - lat1)
    val dLon = Math.toRadians(lon2 - lon1)
    val rLat1 = Math.toRadians(lat1)
    val rLat2 = Math.toRadians(lat2)
    val h =
      sin(dLat / 2) * sin(dLat / 2) +
        cos(rLat1) * cos(rLat2) * sin(dLon / 2) * sin(dLon / 2)
    return 2.0 * EARTH_RADIUS_METERS * asin(minOf(1.0, sqrt(h)))
  }

  fun totalPathDistance(path: List<LatLngPoint>): Double {
    if (path.size < 2) return 0.0
    var sum = 0.0
    for (i in 0 until path.lastIndex) {
      sum += distanceMeters(path[i], path[i + 1])
    }
    return sum
  }

  fun bearingDegrees(from: LatLngPoint, to: LatLngPoint): Float {
    val lat1 = Math.toRadians(from.latitude)
    val lat2 = Math.toRadians(to.latitude)
    val dLon = Math.toRadians(to.longitude - from.longitude)
    val y = sin(dLon) * cos(lat2)
    val x = cos(lat1) * sin(lat2) - sin(lat1) * cos(lat2) * cos(dLon)
    val brng = Math.toDegrees(atan2(y, x))
    return ((brng + 360.0) % 360.0).toFloat()
  }

  fun interpolate(a: LatLngPoint, b: LatLngPoint, fraction: Double): LatLngPoint {
    val t = fraction.coerceIn(0.0, 1.0)
    return LatLngPoint(
      latitude = a.latitude + (b.latitude - a.latitude) * t,
      longitude = a.longitude + (b.longitude - a.longitude) * t,
    )
  }

  /**
   * Computes cumulative path distances (in meters) for each vertex in [path]
   * and maps each [RoutePoint] to its nearest cumulative distance along [path].
   */
  fun buildPathMetrics(
    path: List<LatLngPoint>,
    waypoints: List<RoutePoint>,
  ): Pair<DoubleArray, List<Pair<Double, RoutePoint>>> {
    if (path.isEmpty()) return DoubleArray(0) to emptyList()
    val cumulative = DoubleArray(path.size)
    cumulative[0] = 0.0
    for (i in 1 until path.size) {
      cumulative[i] = cumulative[i - 1] + distanceMeters(path[i - 1], path[i])
    }

    val dwellStops = mutableListOf<Pair<Double, RoutePoint>>()
    var searchStartIndex = 0
    for (wp in waypoints) {
      if (wp.dwellSeconds <= 0) continue
      var bestIdx = searchStartIndex
      var bestDist = Double.MAX_VALUE
      val target = wp.toLatLng()
      for (idx in searchStartIndex until path.size) {
        val d = distanceMeters(path[idx], target)
        if (d < bestDist) {
          bestDist = d
          bestIdx = idx
        }
      }
      searchStartIndex = bestIdx
      dwellStops += cumulative[bestIdx] to wp
    }

    return cumulative to dwellStops
  }

  /**
   * Samples coordinate, bearing, and corner-turn angle at [distanceAlongPath] meters.
   */
  data class PathSample(
    val point: LatLngPoint,
    val bearing: Float,
    val turnSharpnessDegrees: Float,
  )

  fun sampleAtDistance(
    path: List<LatLngPoint>,
    cumulative: DoubleArray,
    distanceAlongPath: Double,
  ): PathSample {
    if (path.isEmpty()) return PathSample(LatLngPoint(0.0, 0.0), 0f, 0f)
    if (path.size == 1) return PathSample(path.first(), 0f, 0f)

    val total = cumulative.last()
    val clamped = distanceAlongPath.coerceIn(0.0, total)

    var segIdx = 0
    for (i in 0 until cumulative.lastIndex) {
      if (clamped <= cumulative[i + 1] || i == cumulative.lastIndex - 1) {
        segIdx = i
        break
      }
    }

    val startDist = cumulative[segIdx]
    val endDist = cumulative[segIdx + 1]
    val segLen = (endDist - startDist).coerceAtLeast(1e-6)
    val frac = ((clamped - startDist) / segLen).coerceIn(0.0, 1.0)
    val pos = interpolate(path[segIdx], path[segIdx + 1], frac)
    val bearing = bearingDegrees(path[segIdx], path[segIdx + 1])

    val turnAngle =
      if (segIdx + 2 < path.size && (endDist - clamped) < 35.0) {
        val nextBearing = bearingDegrees(path[segIdx + 1], path[segIdx + 2])
        val diff = abs(nextBearing - bearing)
        if (diff > 180f) 360f - diff else diff
      } else {
        0f
      }

    return PathSample(pos, bearing, turnAngle)
  }

  /**
   * Moves [point] by [distanceMeters] along [bearingDegrees].
   */
  fun offsetByDistanceAndBearing(
    point: LatLngPoint,
    distanceMeters: Double,
    bearingDegrees: Float,
  ): LatLngPoint {
    if (distanceMeters == 0.0) return point
    val angularDistance = distanceMeters / EARTH_RADIUS_METERS
    val bearingRad = Math.toRadians(bearingDegrees.toDouble())
    val lat1 = Math.toRadians(point.latitude)
    val lon1 = Math.toRadians(point.longitude)

    val lat2 =
      asin(
        sin(lat1) * cos(angularDistance) +
          cos(lat1) * sin(angularDistance) * cos(bearingRad)
      )
    val lon2 =
      lon1 +
        atan2(
          sin(bearingRad) * sin(angularDistance) * cos(lat1),
          cos(angularDistance) - sin(lat1) * sin(lat2),
        )

    return LatLngPoint(
      latitude = Math.toDegrees(lat2),
      longitude = ((Math.toDegrees(lon2) + 540.0) % 360.0) - 180.0,
    )
  }

  /**
   * Computes a gradual random-walk offset inside [maxRadiusMeters] relative to [anchor]
   * so standing GPS jitter looks natural without sudden jumps.
   */
  fun nextGradualFluctuation(
    anchor: LatLngPoint,
    previousOffsetMeters: Pair<Double, Double>,
    maxRadiusMeters: Double,
  ): Pair<LatLngPoint, Pair<Double, Double>> {
    if (maxRadiusMeters <= 0.0) return anchor to (0.0 to 0.0)

    val stepSize = maxRadiusMeters * 0.35
    val angle = Random.nextDouble(0.0, 2.0 * PI)
    var dx = previousOffsetMeters.first + cos(angle) * stepSize
    var dy = previousOffsetMeters.second + sin(angle) * stepSize

    val dist = sqrt(dx * dx + dy * dy)
    if (dist > maxRadiusMeters) {
      val scale = maxRadiusMeters / dist
      dx *= scale
      dy *= scale
    }

    val metersPerDegLat = 111_320.0
    val metersPerDegLng = 111_320.0 * cos(Math.toRadians(anchor.latitude)).coerceAtLeast(0.1)

    val jittered =
      LatLngPoint(
        latitude = anchor.latitude + dy / metersPerDegLat,
        longitude = anchor.longitude + dx / metersPerDegLng,
      )
    return jittered to (dx to dy)
  }
}
