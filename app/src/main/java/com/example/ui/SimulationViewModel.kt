package com.example.ui

import android.Manifest
import android.annotation.SuppressLint
import android.content.Context
import android.content.pm.PackageManager
import android.location.LocationManager
import android.net.Uri
import androidx.core.content.ContextCompat
import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import com.example.AppContainer
import com.example.data.local.RouteRepository
import com.example.data.local.SettingsRepository
import com.example.data.routing.GpxParser
import com.example.data.routing.RoutingRepository
import com.example.location.GeoMath
import com.example.location.JoystickInput
import com.example.location.MockLocationService
import com.example.location.SimulationCoordinator
import com.example.registration.RegistrationRepository
import com.example.registration.RegistrationState
import com.example.model.LatLngPoint
import com.example.model.MapInteractionMode
import com.example.model.MapSource
import com.example.model.PointType
import com.example.model.RouteData
import com.example.model.RoutePoint
import com.example.model.RouteSource
import com.example.model.RoutingStatus
import com.example.model.SimulationSettings
import com.example.model.SimulationState
import com.example.model.SimulationStatus
import java.util.UUID
import kotlinx.coroutines.Job
import kotlinx.coroutines.flow.MutableSharedFlow
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.SharedFlow
import kotlinx.coroutines.flow.SharingStarted
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asSharedFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.distinctUntilChanged
import kotlinx.coroutines.flow.map
import kotlinx.coroutines.flow.stateIn
import kotlinx.coroutines.launch

sealed interface MapCameraCommand {
  data class CenterOn(val lat: Double, val lng: Double, val zoom: Double? = null) :
    MapCameraCommand

  data class FitBounds(val points: List<LatLngPoint>) : MapCameraCommand
}

sealed interface SnackbarSignal {
  data object EmptyRoute : SnackbarSignal

  data object RouteCompleted : SnackbarSignal

  data object RouteSaved : SnackbarSignal

  data object GpxImported : SnackbarSignal

  data object GpxError : SnackbarSignal

  data object LocationUnavailable : SnackbarSignal

  data object GoogleMapsNotice : SnackbarSignal

  data object ActivationRequired : SnackbarSignal
}

class SimulationViewModel(
  private val settingsRepository: SettingsRepository,
  private val routeRepository: RouteRepository,
  private val routingRepository: RoutingRepository,
  private val coordinator: SimulationCoordinator,
  private val registrationRepository: RegistrationRepository,
) : ViewModel() {

  val settings: StateFlow<SimulationSettings> =
    settingsRepository.settingsFlow.stateIn(
      scope = viewModelScope,
      started = SharingStarted.Eagerly,
      initialValue = SimulationSettings(),
    )

  val registrationState: StateFlow<RegistrationState> =
    registrationRepository.registrationState.stateIn(
      scope = viewModelScope,
      started = SharingStarted.Eagerly,
      initialValue = RegistrationState(),
    )

  val simulationState: StateFlow<SimulationState> = coordinator.simulationState

  val activeRoute: StateFlow<RouteData> = coordinator.activeRoute

  val savedRoutes: StateFlow<List<RouteData>> =
    routeRepository.savedRoutes.stateIn(
      scope = viewModelScope,
      started = SharingStarted.WhileSubscribed(5000),
      initialValue = emptyList(),
    )

  private val _routingStatus = MutableStateFlow(RoutingStatus.IDLE)
  val routingStatus: StateFlow<RoutingStatus> = _routingStatus.asStateFlow()

  private val _interactionMode = MutableStateFlow(MapInteractionMode.SELECT)
  val interactionMode: StateFlow<MapInteractionMode> = _interactionMode.asStateFlow()

  private val _cameraCommands = MutableSharedFlow<MapCameraCommand>(extraBufferCapacity = 8)
  val cameraCommands: SharedFlow<MapCameraCommand> = _cameraCommands.asSharedFlow()

  private val _snackbarSignals = MutableSharedFlow<SnackbarSignal>(extraBufferCapacity = 8)
  val snackbarSignals: SharedFlow<SnackbarSignal> = _snackbarSignals.asSharedFlow()

  private var routeBuildJob: Job? = null
  private var lastCompletedNotified = false

  init {
    viewModelScope.launch {
      registrationRepository.ensureChallengeInitialized()
    }

    // Auto-rebuild road path whenever route-affecting settings change
    viewModelScope.launch {
      settings
        .map { Triple(it.onTheRoads, it.travelMode, it.isClosedRoute) to it.orsApiKey }
        .distinctUntilChanged()
        .collect {
          val current = activeRoute.value
          if (current.points.size >= 2 && current.source != RouteSource.GPX) {
            rebuildRoutePolyline(current.points)
          }
        }
    }

    // Watch simulation state for completion toast & follow-marker camera updates
    viewModelScope.launch {
      simulationState.collect { state ->
        if (state.status == SimulationStatus.COMPLETED) {
          if (!lastCompletedNotified) {
            lastCompletedNotified = true
            _snackbarSignals.tryEmit(SnackbarSignal.RouteCompleted)
          }
        } else {
          lastCompletedNotified = false
        }

        if (state.isRunning && !state.isPaused && settings.value.followMarker) {
          _cameraCommands.tryEmit(MapCameraCommand.CenterOn(state.currentLat, state.currentLng))
        }
      }
    }
  }

  fun setInteractionMode(mode: MapInteractionMode) {
    _interactionMode.value = mode
  }

  fun toggleJoystickMode(context: Context) {
    val next =
      if (_interactionMode.value == MapInteractionMode.JOYSTICK) {
        MapInteractionMode.SELECT
      } else {
        MapInteractionMode.JOYSTICK
      }
    _interactionMode.value = next
    if (next == MapInteractionMode.JOYSTICK && simulationState.value.isRunning) {
      // Restart simulation into Joystick steering mode seamlessly
      startSimulation(context)
    }
  }

  fun addWaypoint(lat: Double, lng: Double) {
    val currentPoints = activeRoute.value.points
    val updated = normalizePoints(currentPoints + RoutePoint(latitude = lat, longitude = lng, order = currentPoints.size))
    updateRoutePoints(updated, RouteSource.MANUAL)
  }

  fun updateWaypointDwell(pointId: String, dwellSeconds: Int) {
    val updated =
      activeRoute.value.points.map { pt ->
        if (pt.id == pointId) pt.copy(dwellSeconds = dwellSeconds.coerceAtLeast(0)) else pt
      }
    val nextRoute = activeRoute.value.copy(points = updated)
    coordinator.updateActiveRoute(nextRoute)
  }

  fun removeWaypoint(pointId: String) {
    val filtered = activeRoute.value.points.filterNot { it.id == pointId }
    updateRoutePoints(normalizePoints(filtered), RouteSource.MANUAL)
  }

  fun deleteLastWaypoint() {
    val current = activeRoute.value.points
    if (current.isEmpty()) return
    updateRoutePoints(normalizePoints(current.dropLast(1)), RouteSource.MANUAL)
  }

  fun clearRoute(context: Context) {
    if (simulationState.value.isRunning) {
      stopSimulation(context)
    }
    _routingStatus.value = RoutingStatus.IDLE
    coordinator.updateActiveRoute(RouteData())
  }

  fun fitRouteToMap() {
    val route = activeRoute.value
    val targetPoints =
      if (route.roadPathCoordinates.isNotEmpty()) {
        route.roadPathCoordinates
      } else {
        route.points.map { it.toLatLng() }
      }
    if (targetPoints.isNotEmpty()) {
      _cameraCommands.tryEmit(MapCameraCommand.FitBounds(targetPoints))
    }
  }

  @SuppressLint("MissingPermission")
  fun centerOnMyLocation(context: Context) {
    val hasFine =
      ContextCompat.checkSelfPermission(context, Manifest.permission.ACCESS_FINE_LOCATION) ==
        PackageManager.PERMISSION_GRANTED
    val hasCoarse =
      ContextCompat.checkSelfPermission(context, Manifest.permission.ACCESS_COARSE_LOCATION) ==
        PackageManager.PERMISSION_GRANTED
    if (!hasFine && !hasCoarse) {
      _snackbarSignals.tryEmit(SnackbarSignal.LocationUnavailable)
      return
    }

    val lm = context.getSystemService(Context.LOCATION_SERVICE) as LocationManager
    val providers =
      listOf(
        LocationManager.GPS_PROVIDER,
        LocationManager.NETWORK_PROVIDER,
        LocationManager.PASSIVE_PROVIDER,
      )
    val bestFix =
      providers
        .mapNotNull { provider -> runCatching { lm.getLastKnownLocation(provider) }.getOrNull() }
        .maxByOrNull { it.time }

    if (bestFix != null) {
      coordinator.setIdlePosition(bestFix.latitude, bestFix.longitude)
      _cameraCommands.tryEmit(MapCameraCommand.CenterOn(bestFix.latitude, bestFix.longitude, 16.0))
    } else if (simulationState.value.isRunning) {
      val s = simulationState.value
      _cameraCommands.tryEmit(MapCameraCommand.CenterOn(s.currentLat, s.currentLng, 16.0))
    } else {
      _snackbarSignals.tryEmit(SnackbarSignal.LocationUnavailable)
    }
  }

  fun regenerateChallenge() {
    viewModelScope.launch { registrationRepository.regenerateChallenge() }
  }

  suspend fun activateApp(code: String): Boolean = registrationRepository.activateWithCode(code)

  fun startSimulation(context: Context) {
    if (!registrationState.value.isActivated) {
      _snackbarSignals.tryEmit(SnackbarSignal.ActivationRequired)
      return
    }
    val route = activeRoute.value
    val joystickActive = _interactionMode.value == MapInteractionMode.JOYSTICK
    if (route.points.isEmpty() && !joystickActive) {
      _snackbarSignals.tryEmit(SnackbarSignal.EmptyRoute)
      return
    }

    coordinator.clearError()
    val mode = coordinator.determineModeForRoute(route, joystickActive)
    val startLat = route.points.firstOrNull()?.latitude ?: simulationState.value.currentLat
    val startLng = route.points.firstOrNull()?.longitude ?: simulationState.value.currentLng

    val intent = MockLocationService.startIntent(context, mode, startLat, startLng)
    ContextCompat.startForegroundService(context, intent)
  }

  fun stopSimulation(context: Context) {
    context.startService(MockLocationService.stopIntent(context))
    coordinator.markStopped()
  }

  fun togglePause(context: Context) {
    context.startService(MockLocationService.togglePauseIntent(context))
  }

  fun updateJoystickInput(active: Boolean, bearingDegrees: Float, throttle: Float) {
    coordinator.updateJoystickInput(JoystickInput(active, bearingDegrees, throttle))
  }

  fun dismissErrorDialog() {
    coordinator.clearError()
  }

  fun updateSettings(transform: (SimulationSettings) -> SimulationSettings) {
    viewModelScope.launch {
      val previousSource = settings.value.mapSource
      settingsRepository.updateSettings(transform)
      val nextSource = settings.value.mapSource
      if (previousSource != MapSource.GOOGLE && nextSource == MapSource.GOOGLE) {
        _snackbarSignals.tryEmit(SnackbarSignal.GoogleMapsNotice)
      }
    }
  }

  fun saveCurrentRoute(name: String) {
    val route = activeRoute.value
    if (route.points.isEmpty()) {
      _snackbarSignals.tryEmit(SnackbarSignal.EmptyRoute)
      return
    }
    viewModelScope.launch {
      val cleanName = name.trim().ifEmpty { "Route ${savedRoutes.value.size + 1}" }
      val toSave =
        route.copy(
          id = UUID.randomUUID().toString(),
          name = cleanName,
          travelMode = settings.value.travelMode,
          isClosedLoop = settings.value.isClosedRoute,
          createdAt = System.currentTimeMillis(),
        )
      routeRepository.saveRoute(toSave)
      _snackbarSignals.tryEmit(SnackbarSignal.RouteSaved)
    }
  }

  fun loadSavedRoute(context: Context, route: RouteData) {
    if (simulationState.value.isRunning) {
      stopSimulation(context)
    }
    coordinator.updateActiveRoute(route)
    _routingStatus.value =
      if (route.source == RouteSource.GPX) RoutingStatus.OSRM_SNAP else RoutingStatus.STRAIGHT_LINE
    val pts =
      if (route.roadPathCoordinates.isNotEmpty()) route.roadPathCoordinates
      else route.points.map { it.toLatLng() }
    if (pts.isNotEmpty()) {
      coordinator.setIdlePosition(pts.first().latitude, pts.first().longitude)
      _cameraCommands.tryEmit(MapCameraCommand.FitBounds(pts))
    }
  }

  fun deleteSavedRoute(id: String) {
    viewModelScope.launch { routeRepository.deleteRoute(id) }
  }

  fun renameSavedRoute(id: String, newName: String) {
    if (newName.isBlank()) return
    viewModelScope.launch { routeRepository.renameRoute(id, newName) }
  }

  fun importGpxUri(context: Context, uri: Uri) {
    viewModelScope.launch {
      val parsed = GpxParser.parseFromUri(context, uri)
      if (parsed == null) {
        _snackbarSignals.tryEmit(SnackbarSignal.GpxError)
        return@launch
      }
      if (simulationState.value.isRunning) {
        stopSimulation(context)
      }
      val namedRoute = parsed.copy(id = UUID.randomUUID().toString(), createdAt = System.currentTimeMillis())
      coordinator.updateActiveRoute(namedRoute)
      routeRepository.saveRoute(namedRoute)
      _routingStatus.value = RoutingStatus.OSRM_SNAP
      val pts = namedRoute.roadPathCoordinates
      if (pts.isNotEmpty()) {
        coordinator.setIdlePosition(pts.first().latitude, pts.first().longitude)
        _cameraCommands.tryEmit(MapCameraCommand.FitBounds(pts))
      }
      _snackbarSignals.tryEmit(SnackbarSignal.GpxImported)
    }
  }

  private fun updateRoutePoints(points: List<RoutePoint>, source: RouteSource) {
    val currentSettings = settings.value
    val straight =
      if (currentSettings.isClosedRoute && points.size >= 2) {
        points.map { it.toLatLng() } + points.first().toLatLng()
      } else {
        points.map { it.toLatLng() }
      }
    val initialRoute =
      activeRoute.value.copy(
        points = points,
        roadPathCoordinates = straight,
        totalDistanceMeters = GeoMath.totalPathDistance(straight),
        travelMode = currentSettings.travelMode,
        isClosedLoop = currentSettings.isClosedRoute,
        source = source,
      )
    coordinator.updateActiveRoute(initialRoute)
    if (points.size == 1) {
      coordinator.setIdlePosition(points.first().latitude, points.first().longitude)
    }
    rebuildRoutePolyline(points)
  }

  private fun rebuildRoutePolyline(points: List<RoutePoint>) {
    routeBuildJob?.cancel()
    if (points.size < 2) {
      _routingStatus.value =
        if (points.isEmpty()) RoutingStatus.IDLE else RoutingStatus.STRAIGHT_LINE
      return
    }

    val currentSettings = settings.value
    routeBuildJob =
      viewModelScope.launch {
        if (currentSettings.onTheRoads) {
          _routingStatus.value = RoutingStatus.ROUTING
        }
        val built =
          routingRepository.buildRoutePath(
            points = points,
            onTheRoads = currentSettings.onTheRoads,
            travelMode = currentSettings.travelMode,
            isClosedLoop = currentSettings.isClosedRoute,
            orsApiKey = currentSettings.orsApiKey,
          )
        _routingStatus.value = built.status
        val latest = activeRoute.value
        if (latest.points == points) {
          coordinator.updateActiveRoute(
            latest.copy(
              roadPathCoordinates = built.coordinates,
              totalDistanceMeters = built.totalDistanceMeters,
              travelMode = currentSettings.travelMode,
              isClosedLoop = currentSettings.isClosedRoute,
            )
          )
        }
      }
  }

  private fun normalizePoints(raw: List<RoutePoint>): List<RoutePoint> =
    raw.mapIndexed { index, pt ->
      val type =
        when {
          raw.size == 1 -> PointType.START
          index == 0 -> PointType.START
          index == raw.lastIndex -> PointType.END
          else -> PointType.WAYPOINT
        }
      pt.copy(order = index, type = type)
    }

  class Factory(private val container: AppContainer) : ViewModelProvider.Factory {
    @Suppress("UNCHECKED_CAST")
    override fun <T : ViewModel> create(modelClass: Class<T>): T {
      return SimulationViewModel(
        settingsRepository = container.settingsRepository,
        routeRepository = container.routeRepository,
        routingRepository = container.routingRepository,
        coordinator = container.simulationCoordinator,
        registrationRepository = container.registrationRepository,
      )
        as T
    }
  }
}
