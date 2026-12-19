package ir.yektap.epicghostgps.ui

import android.Manifest
import android.annotation.SuppressLint
import android.content.Context
import android.content.pm.PackageManager
import android.location.LocationManager
import android.net.Uri
import androidx.activity.result.ActivityResultRegistry
import androidx.core.content.ContextCompat
import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import ir.yektap.epicghostgps.AppContainer
import ir.yektap.epicghostgps.billing.ChannelConfig
import ir.yektap.epicghostgps.billing.ElmCrlResult
import ir.yektap.epicghostgps.billing.ElmDeviceFingerprint
import ir.yektap.epicghostgps.billing.ElmLicenseGateway
import ir.yektap.epicghostgps.billing.ElmTransferResult
import ir.yektap.epicghostgps.billing.ElmUpdateResult
import ir.yektap.epicghostgps.billing.ElmWebsiteResult
import ir.yektap.epicghostgps.billing.EntitlementRepository
import ir.yektap.epicghostgps.billing.EntitlementState
import ir.yektap.epicghostgps.billing.HwmClockGuard
import ir.yektap.epicghostgps.billing.OnboardingState
import ir.yektap.epicghostgps.billing.PoolakeyBillingManager
import ir.yektap.epicghostgps.billing.ProFeatureGate
import ir.yektap.epicghostgps.billing.StorePlan
import ir.yektap.epicghostgps.data.local.RouteRepository
import ir.yektap.epicghostgps.data.local.SettingsRepository
import ir.yektap.epicghostgps.data.routing.GpxParser
import ir.yektap.epicghostgps.data.routing.RoutingRepository
import ir.yektap.epicghostgps.location.GeoMath
import ir.yektap.epicghostgps.location.JoystickInput
import ir.yektap.epicghostgps.location.MockLocationService
import ir.yektap.epicghostgps.location.SimulationCoordinator
import ir.yektap.epicghostgps.model.LatLngPoint
import ir.yektap.epicghostgps.model.MapInteractionMode
import ir.yektap.epicghostgps.model.PointType
import ir.yektap.epicghostgps.model.RouteData
import ir.yektap.epicghostgps.model.RoutePoint
import ir.yektap.epicghostgps.model.RouteSource
import ir.yektap.epicghostgps.model.RoutingStatus
import ir.yektap.epicghostgps.model.SimulationErrorType
import ir.yektap.epicghostgps.model.SimulationSettings
import ir.yektap.epicghostgps.model.SimulationState
import ir.yektap.epicghostgps.model.SimulationStatus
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

  data object FreeLimitReached : SnackbarSignal

  data object ProFeatureLocked : SnackbarSignal
}

class SimulationViewModel(
  private val settingsRepository: SettingsRepository,
  private val routeRepository: RouteRepository,
  private val routingRepository: RoutingRepository,
  private val coordinator: SimulationCoordinator,
  private val entitlementRepository: EntitlementRepository,
  private val poolakeyBillingManager: PoolakeyBillingManager,
  private val elmGateway: ElmLicenseGateway,
) : ViewModel() {

  val settings: StateFlow<SimulationSettings> =
    settingsRepository.settingsFlow.stateIn(
      scope = viewModelScope,
      started = SharingStarted.Eagerly,
      initialValue = SimulationSettings(),
    )

  val entitlementState: StateFlow<EntitlementState> = entitlementRepository.entitlementState

  val onboardingState: StateFlow<OnboardingState> =
    entitlementRepository.onboardingFlow.stateIn(
      scope = viewModelScope,
      started = SharingStarted.Eagerly,
      initialValue = OnboardingState(),
    )

  val loadedOnboardingState: StateFlow<OnboardingState?> =
    entitlementRepository.onboardingFlow.stateIn(
      scope = viewModelScope,
      started = SharingStarted.Eagerly,
      initialValue = null,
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

  private val _paywallRequests = MutableSharedFlow<ProFeatureGate>(extraBufferCapacity = 4)
  val paywallRequests: SharedFlow<ProFeatureGate> = _paywallRequests.asSharedFlow()

  private var routeBuildJob: Job? = null
  private var lastCompletedNotified = false
  private var lastFreeLimitNotified = false

  init {
    poolakeyBillingManager.connectAndRefresh()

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

        if (state.errorType == SimulationErrorType.FREE_LIMIT_REACHED) {
          if (!lastFreeLimitNotified) {
            lastFreeLimitNotified = true
            _snackbarSignals.tryEmit(SnackbarSignal.FreeLimitReached)
            _paywallRequests.tryEmit(ProFeatureGate.UNLIMITED_SINGLE_POINT)
            coordinator.clearError()
          }
        } else {
          lastFreeLimitNotified = false
        }

        if (state.isRunning && !state.isPaused && settings.value.followMarker) {
          _cameraCommands.tryEmit(MapCameraCommand.CenterOn(state.currentLat, state.currentLng))
        }
      }
    }
  }

  override fun onCleared() {
    super.onCleared()
    poolakeyBillingManager.disconnect()
  }

  fun hasProAccess(): Boolean = entitlementState.value.hasProAccess

  fun requestPaywall(gate: ProFeatureGate) {
    _paywallRequests.tryEmit(gate)
  }

  fun markVisualGuideCompleted() {
    viewModelScope.launch { entitlementRepository.markVisualGuideCompleted() }
  }

  fun markPrivacyDisclosureAccepted() {
    viewModelScope.launch { entitlementRepository.markPrivacyDisclosureAccepted() }
  }

  fun markPrePlayHelpPromptSeen() {
    viewModelScope.launch { entitlementRepository.markPrePlayHelpPromptSeen() }
  }

  fun setInteractionMode(mode: MapInteractionMode) {
    _interactionMode.value = mode
  }

  fun toggleJoystickMode(context: Context): Boolean {
    if (!hasProAccess()) {
      _snackbarSignals.tryEmit(SnackbarSignal.ProFeatureLocked)
      _paywallRequests.tryEmit(ProFeatureGate.VIRTUAL_JOYSTICK)
      return false
    }
    val next =
      if (_interactionMode.value == MapInteractionMode.JOYSTICK) {
        MapInteractionMode.SELECT
      } else {
        MapInteractionMode.JOYSTICK
      }
    _interactionMode.value = next
    if (next == MapInteractionMode.JOYSTICK && simulationState.value.isRunning) {
      startSimulation(context)
    }
    return true
  }

  fun addWaypoint(lat: Double, lng: Double): Boolean {
    val currentPoints = activeRoute.value.points
    if (!hasProAccess() && currentPoints.size >= 2) {
      _snackbarSignals.tryEmit(SnackbarSignal.ProFeatureLocked)
      _paywallRequests.tryEmit(ProFeatureGate.MULTI_WAYPOINT_ROUTE)
      return false
    }
    val updated =
      normalizePoints(
        currentPoints + RoutePoint(latitude = lat, longitude = lng, order = currentPoints.size)
      )
    updateRoutePoints(updated, RouteSource.MANUAL)
    return true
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

  fun startSimulation(context: Context): Boolean {
    val route = activeRoute.value
    val joystickActive = _interactionMode.value == MapInteractionMode.JOYSTICK

    if (!hasProAccess()) {
      if (joystickActive) {
        _snackbarSignals.tryEmit(SnackbarSignal.ProFeatureLocked)
        _paywallRequests.tryEmit(ProFeatureGate.VIRTUAL_JOYSTICK)
        return false
      }
      if (route.source == RouteSource.GPX) {
        _snackbarSignals.tryEmit(SnackbarSignal.ProFeatureLocked)
        _paywallRequests.tryEmit(ProFeatureGate.GPX_PLAYBACK)
        return false
      }
      if (route.points.size >= 2) {
        _snackbarSignals.tryEmit(SnackbarSignal.ProFeatureLocked)
        _paywallRequests.tryEmit(ProFeatureGate.MULTI_WAYPOINT_ROUTE)
        return false
      }
    }

    if (route.points.isEmpty() && !joystickActive) {
      _snackbarSignals.tryEmit(SnackbarSignal.EmptyRoute)
      return false
    }

    coordinator.clearError()
    val mode = coordinator.determineModeForRoute(route, joystickActive)
    val startLat = route.points.firstOrNull()?.latitude ?: simulationState.value.currentLat
    val startLng = route.points.firstOrNull()?.longitude ?: simulationState.value.currentLng

    val intent = MockLocationService.startIntent(context, mode, startLat, startLng)
    ContextCompat.startForegroundService(context, intent)
    return true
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
    viewModelScope.launch { settingsRepository.updateSettings(transform) }
  }

  fun updateProSettingBoolean(
    gate: ProFeatureGate,
    newValue: Boolean,
    applyChange: (SimulationSettings) -> SimulationSettings,
  ): Boolean {
    if (newValue && !hasProAccess()) {
      _snackbarSignals.tryEmit(SnackbarSignal.ProFeatureLocked)
      _paywallRequests.tryEmit(gate)
      return false
    }
    updateSettings(applyChange)
    return true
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

  fun loadSavedRoute(context: Context, route: RouteData): Boolean {
    if (!hasProAccess()) {
      _snackbarSignals.tryEmit(SnackbarSignal.ProFeatureLocked)
      _paywallRequests.tryEmit(ProFeatureGate.SAVED_ROUTES_PLAYBACK)
      return false
    }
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
    return true
  }

  fun deleteSavedRoute(id: String) {
    viewModelScope.launch { routeRepository.deleteRoute(id) }
  }

  fun renameSavedRoute(id: String, newName: String) {
    if (newName.isBlank()) return
    viewModelScope.launch { routeRepository.renameRoute(id, newName) }
  }

  fun importGpxUri(context: Context, uri: Uri) {
    if (!hasProAccess()) {
      _snackbarSignals.tryEmit(SnackbarSignal.ProFeatureLocked)
      _paywallRequests.tryEmit(ProFeatureGate.GPX_PLAYBACK)
      return
    }
    viewModelScope.launch {
      val parsed = GpxParser.parseFromUri(context, uri)
      if (parsed == null) {
        _snackbarSignals.tryEmit(SnackbarSignal.GpxError)
        return@launch
      }
      if (simulationState.value.isRunning) {
        stopSimulation(context)
      }
      val namedRoute =
        parsed.copy(id = UUID.randomUUID().toString(), createdAt = System.currentTimeMillis())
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

  // Billing & Channel Actions
  fun refreshBazaarEntitlements() {
    poolakeyBillingManager.refreshCatalogAndOwnedProducts()
  }

  fun launchBazaarPurchase(
    registry: ActivityResultRegistry,
    plan: StorePlan,
    onCompleted: (Boolean, String?) -> Unit,
  ) {
    poolakeyBillingManager.launchPurchase(registry, plan, onCompleted)
  }

  fun openBazaarLogin(context: Context) = poolakeyBillingManager.openBazaarLogin(context)

  fun openBazaarInstall(context: Context) = poolakeyBillingManager.openBazaarStoreHome(context)

  fun openBazaarRating(context: Context) = poolakeyBillingManager.openBazaarRating(context)

  fun openMoreBazaarApps(context: Context) = poolakeyBillingManager.openMoreAppsByDeveloper(context)

  fun shareBazaarAppLink(context: Context, shareText: String, chooserTitle: String) =
    poolakeyBillingManager.shareBazaarAppLink(context, shareText, chooserTitle)

  fun getDeviceFingerprint(context: Context): String = ElmDeviceFingerprint.compute(context)

  suspend fun activateWebsiteLicense(context: Context, licenseKey: String): ElmWebsiteResult {
    if (!ChannelConfig.isDirectWebsiteChannel) {
      return ElmWebsiteResult.Error(
        code = "wrong_channel",
        message = "Website license activation is only available in DIRECT_WEBSITE builds.",
      )
    }
    entitlementRepository.updateRuntimeStatus { it.copy(isBusy = true, lastError = null) }
    val result =
      elmGateway.activateWebsiteLicense(
        deviceId = ElmDeviceFingerprint.compute(context),
        licenseKey = licenseKey,
      )
    when (result) {
      is ElmWebsiteResult.Success -> {
        entitlementRepository.persistAppHubLicense(result.license)
        entitlementRepository.updateRuntimeStatus {
          it.copy(isBusy = false, lastError = null, lastSyncStatus = "فعال و تاییدشده")
        }
      }
      is ElmWebsiteResult.Error -> {
        if (result.isRevoked) {
          entitlementRepository.markRevoked(result.message)
        } else if (result.isClockTampered) {
          entitlementRepository.markClockTampered(
            result.message,
            entitlementState.value.hwmFloorTsSec,
          )
        }
        entitlementRepository.updateRuntimeStatus { it.copy(isBusy = false, lastError = result.message) }
      }
    }
    return result
  }

  /**
   * Checks license heartbeat/verify, signed CRL, and APK updates for DIRECT_WEBSITE channel.
   * When [force] is false, skips network calls if last check occurred within 24 hours.
   */
  suspend fun refreshWebsiteStatus(context: Context, force: Boolean = false): String? {
    if (!ChannelConfig.isDirectWebsiteChannel) return null
    val cached = entitlementRepository.getCachedRecord()
    val nowMs = System.currentTimeMillis()
    val lastCheckMs = maxOf(cached.lastVerifiedEpochMs, cached.lastCrlCheckEpochMs)
    if (!force && lastCheckMs > 0L && (nowMs - lastCheckMs) < ChannelConfig.AUTO_REFRESH_INTERVAL_MS) {
      return null
    }

    val hwmEval =
      HwmClockGuard.evaluate(
        clientNowEpochSec = nowMs / 1000L,
        storedHwmEpochSec = cached.hwmFloorTsSec,
      )
    if (hwmEval.isTampered && !force) {
      entitlementRepository.markClockTampered(
        "تغییر ساعت دستگاه شناسایی شد. ساعت گوشی را روی خودکار قرار دهید.",
        hwmEval.nextHwmSec,
      )
    }

    entitlementRepository.updateRuntimeStatus { it.copy(isBusy = true, lastError = null) }
    var feedback: String? = null
    val deviceId = ElmDeviceFingerprint.compute(context)

    // 1. Verify / Heartbeat active license if present
    val storedKeyOrSerial = cached.licenseKeyRaw ?: cached.licenseSerial
    if (!storedKeyOrSerial.isNullOrBlank()) {
      when (
        val verifyRes =
          elmGateway.heartbeatWebsiteLicense(
            deviceId = deviceId,
            licenseKeyOrSerial = storedKeyOrSerial,
            clientTsSec = nowMs / 1000L,
          )
      ) {
        is ElmWebsiteResult.Success -> {
          entitlementRepository.persistAppHubLicense(verifyRes.license)
          feedback = "وضعیت لایسنس با سرور yektap.ir به‌روزرسانی شد."
        }
        is ElmWebsiteResult.Error -> {
          when {
            verifyRes.isRevoked -> {
              entitlementRepository.markRevoked(verifyRes.message)
              feedback = verifyRes.message
            }
            verifyRes.isExpired -> {
              entitlementRepository.clearWebsiteLicense()
              entitlementRepository.updateRuntimeStatus { it.copy(lastError = verifyRes.message) }
              feedback = verifyRes.message
            }
            verifyRes.isClockTampered -> {
              entitlementRepository.markClockTampered(verifyRes.message, cached.hwmFloorTsSec)
              feedback = verifyRes.message
            }
            else -> {
              // Offline or transient error: keep offline grace cache intact
              feedback = verifyRes.message
              entitlementRepository.updateRuntimeStatus { it.copy(lastError = verifyRes.message) }
            }
          }
        }
      }
    }

    // 2. Fetch Signed CRL
    when (val crlRes = elmGateway.fetchSignedCrl()) {
      is ElmCrlResult.Success -> {
        entitlementRepository.recordCrlCheckTimestamp(nowMs)
        val serial = entitlementState.value.licenseSerial
        if (!serial.isNullOrBlank() && serial in crlRes.revokedSerials) {
          entitlementRepository.markRevoked(
            "این لایسنس در لیست ابطال امضاشده (Signed CRL) قرار گرفته است."
          )
        }
      }
      is ElmCrlResult.Error -> Unit
    }

    // 3. Check DIRECT_WEBSITE APK updates
    when (val updRes = elmGateway.checkForUpdates(channel = "DIRECT_WEBSITE")) {
      is ElmUpdateResult.Success -> {
        val info = updRes.updateInfo
        entitlementRepository.updateRuntimeStatus {
          it.copy(pendingUpdate = if (info.updateAvailable) info else null)
        }
      }
      is ElmUpdateResult.Error -> Unit
    }

    entitlementRepository.updateRuntimeStatus {
      it.copy(isBusy = false, lastSyncStatus = feedback ?: it.lastSyncStatus)
    }
    return feedback
  }

  suspend fun unbindCurrentWebsiteDevice(context: Context): ElmTransferResult {
    if (!ChannelConfig.isDirectWebsiteChannel) {
      return ElmTransferResult.Error("wrong_channel", "Only available in DIRECT_WEBSITE builds.")
    }
    val cached = entitlementRepository.getCachedRecord()
    val keyOrSerial = cached.licenseKeyRaw ?: cached.licenseSerial
    if (keyOrSerial.isNullOrBlank()) {
      return ElmTransferResult.Error("no_license", "لایسنس فعالی روی این دستگاه ثبت نشده است.")
    }
    entitlementRepository.updateRuntimeStatus { it.copy(isBusy = true, lastError = null) }
    val res =
      elmGateway.unbindDevice(
        deviceId = ElmDeviceFingerprint.compute(context),
        licenseKeyOrSerial = keyOrSerial,
      )
    when (res) {
      is ElmTransferResult.Success -> {
        entitlementRepository.clearWebsiteLicense()
        entitlementRepository.updateRuntimeStatus {
          it.copy(isBusy = false, lastSyncStatus = "دستگاه با موفقیت آزاد شد.")
        }
      }
      is ElmTransferResult.Error -> {
        entitlementRepository.updateRuntimeStatus { it.copy(isBusy = false, lastError = res.message) }
      }
    }
    return res
  }

  fun dismissOptionalUpdate() {
    entitlementRepository.updateRuntimeStatus { current ->
      if (current.pendingUpdate?.forceUpdate == true) current
      else current.copy(pendingUpdate = null)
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
    val effectiveOnRoads = currentSettings.onTheRoads && hasProAccess()
    routeBuildJob =
      viewModelScope.launch {
        if (effectiveOnRoads) {
          _routingStatus.value = RoutingStatus.ROUTING
        }
        val built =
          routingRepository.buildRoutePath(
            points = points,
            onTheRoads = effectiveOnRoads,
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
        entitlementRepository = container.entitlementRepository,
        poolakeyBillingManager = container.poolakeyBillingManager,
        elmGateway = container.elmLicenseGateway,
      )
        as T
    }
  }
}
