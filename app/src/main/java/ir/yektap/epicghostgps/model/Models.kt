package ir.yektap.epicghostgps.model

import java.util.UUID

enum class PointType {
  START,
  WAYPOINT,
  END,
}

data class LatLngPoint(val latitude: Double, val longitude: Double)

data class RoutePoint(
  val id: String = UUID.randomUUID().toString(),
  val latitude: Double,
  val longitude: Double,
  val order: Int,
  val dwellSeconds: Int = 0,
  val type: PointType = PointType.WAYPOINT,
) {
  fun toLatLng(): LatLngPoint = LatLngPoint(latitude, longitude)
}

enum class TravelMode {
  DRIVING,
  WALKING,
}

enum class RouteSource {
  MANUAL,
  GPX,
}

enum class RoutingStatus {
  IDLE,
  ROUTING,
  ORS_SNAP,
  OSRM_SNAP,
  STRAIGHT_LINE,
  OFFLINE_FALLBACK,
}

data class RouteData(
  val id: String = UUID.randomUUID().toString(),
  val name: String = "",
  val points: List<RoutePoint> = emptyList(),
  val roadPathCoordinates: List<LatLngPoint> = emptyList(),
  val travelMode: TravelMode = TravelMode.DRIVING,
  val isClosedLoop: Boolean = false,
  val totalDistanceMeters: Double = 0.0,
  val source: RouteSource = RouteSource.MANUAL,
  val createdAt: Long = System.currentTimeMillis(),
)

enum class MapSource {
  OSM,
}

enum class MapType {
  NORMAL,
  SATELLITE,
  HYBRID,
}

enum class DistanceUnit {
  KM,
  MILE,
}

enum class AppLanguage {
  EN,
  FA,
}

enum class ThemeMode {
  SYSTEM,
  DARK,
  LIGHT,
}

enum class ThemePattern(val displayHex: Long) {
  TACTICAL_TEAL(0xFF00BFA5),
  EMERALD_STEALTH(0xFF00E676),
  MIDNIGHT_COBALT(0xFF3D8BFF),
  DESERT_AMBER(0xFFFFB300),
}

enum class SurfaceStyle {
  INSTRUMENT,
  PILL,
  GLASS,
}

data class SimulationSettings(
  // Route
  val onTheRoads: Boolean = false,
  val travelMode: TravelMode = TravelMode.DRIVING,
  val isClosedRoute: Boolean = false,
  val parkingAtEndpoint: Boolean = false,
  val targetSpeedKmh: Float = 45f,
  val variableSpeedEnabled: Boolean = false,
  val variableSpeedMinKmh: Float = 5f,
  val variableSpeedMaxKmh: Float = 150f,
  // Map
  val mapSource: MapSource = MapSource.OSM,
  val mapType: MapType = MapType.NORMAL,
  val distanceUnit: DistanceUnit = DistanceUnit.KM,
  // Motion
  val updateDelaySeconds: Float = 1.0f,
  val fluctuateStandingMeters: Float = 0.1f,
  val accuracyMeters: Float = 5.0f,
  val slowDownBeforeTurning: Boolean = false,
  val realisticMotion: Boolean = false,
  // General
  val soundNotification: Boolean = true,
  val followMarker: Boolean = true,
  val language: AppLanguage = AppLanguage.FA,
  val orsApiKey: String = "",
  // Theme Studio
  val themeMode: ThemeMode = ThemeMode.DARK,
  val themePattern: ThemePattern = ThemePattern.TACTICAL_TEAL,
  val customPrimaryHex: Long? = null,
  val surfaceStyle: SurfaceStyle = SurfaceStyle.GLASS,
)

enum class SimulationMode {
  ROUTE,
  SINGLE_POINT,
  JOYSTICK,
  GPX,
}

enum class SimulationStatus {
  IDLE,
  MOVING,
  PAUSED,
  WAITING,
  COMPLETED,
  ERROR,
}

enum class SimulationErrorType {
  NONE,
  MOCK_NOT_SELECTED,
  EMPTY_ROUTE,
  SECURITY,
  FREE_LIMIT_REACHED,
}

data class SimulationState(
  val isRunning: Boolean = false,
  val isPaused: Boolean = false,
  val currentMode: SimulationMode = SimulationMode.ROUTE,
  val currentLat: Double = 35.6892,
  val currentLng: Double = 51.3890,
  val currentBearing: Float = 0f,
  val currentSpeedKmh: Float = 0f,
  val traveledDistanceMeters: Double = 0.0,
  val remainingDistanceMeters: Double = 0.0,
  val progressPercent: Float = 0f,
  val waitingRemainingSeconds: Int? = null,
  val freeSessionRemainingSeconds: Int? = null,
  val status: SimulationStatus = SimulationStatus.IDLE,
  val errorType: SimulationErrorType = SimulationErrorType.NONE,
  val errorDetail: String? = null,
)

enum class MapInteractionMode {
  SELECT,
  ADD_POINT,
  JOYSTICK,
}
