package ir.yektap.epicghostgps.ui.screens

import android.Manifest
import android.content.Intent
import android.content.pm.PackageManager
import android.os.Build
import android.provider.Settings
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.navigationBarsPadding
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.statusBarsPadding
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Bookmarks
import androidx.compose.material.icons.filled.FileOpen
import androidx.compose.material.icons.filled.Gamepad
import androidx.compose.material.icons.filled.HelpOutline
import androidx.compose.material.icons.filled.Save
import androidx.compose.material.icons.filled.Settings
import androidx.compose.material.icons.filled.WorkspacePremium
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.SnackbarHost
import androidx.compose.material3.SnackbarHostState
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.minimumInteractiveComponentSize
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.platform.testTag
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.core.content.ContextCompat
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import ir.yektap.epicghostgps.billing.EntitlementTier
import ir.yektap.epicghostgps.billing.JalaliDateFormatter
import ir.yektap.epicghostgps.billing.ProFeatureGate
import ir.yektap.epicghostgps.i18n.formatDistance
import ir.yektap.epicghostgps.model.MapInteractionMode
import ir.yektap.epicghostgps.model.RoutePoint
import ir.yektap.epicghostgps.model.RoutingStatus
import ir.yektap.epicghostgps.model.SimulationErrorType
import ir.yektap.epicghostgps.ui.SimulationViewModel
import ir.yektap.epicghostgps.ui.SnackbarSignal
import ir.yektap.epicghostgps.ui.components.FloatingMapToolbar
import ir.yektap.epicghostgps.ui.components.JoystickOverlayCard
import ir.yektap.epicghostgps.ui.components.MockLocationRequiredDialog
import ir.yektap.epicghostgps.ui.components.OsmMapCanvas
import ir.yektap.epicghostgps.ui.components.PrePlayHelpDialog
import ir.yektap.epicghostgps.ui.components.ProminentLocationDisclosureDialog
import ir.yektap.epicghostgps.ui.components.SaveRouteDialog
import ir.yektap.epicghostgps.ui.components.SimulationHud
import ir.yektap.epicghostgps.ui.components.WaypointEditorDialog
import ir.yektap.epicghostgps.ui.theme.JetBrainsMonoFontFamily
import ir.yektap.epicghostgps.ui.theme.LocalGhostRouteStyle
import ir.yektap.epicghostgps.ui.theme.LocalResponsiveMetrics
import ir.yektap.epicghostgps.ui.theme.StatusMovingColor
import ir.yektap.epicghostgps.ui.theme.StatusWaitingColor

private enum class PendingPermissionTarget {
  MY_LOCATION,
  PLAY_SIMULATION,
}

@Composable
fun MainMapScreen(
  viewModel: SimulationViewModel,
  onNavigateToSettings: () -> Unit,
  onNavigateToSavedRoutes: () -> Unit,
  onNavigateToPaywall: () -> Unit,
  onNavigateToGuide: () -> Unit,
) {
  val context = LocalContext.current
  val style = LocalGhostRouteStyle.current
  val metrics = LocalResponsiveMetrics.current
  val strings = style.strings

  val settings by viewModel.settings.collectAsStateWithLifecycle()
  val entitlement by viewModel.entitlementState.collectAsStateWithLifecycle()
  val onboarding by viewModel.onboardingState.collectAsStateWithLifecycle()
  val simState by viewModel.simulationState.collectAsStateWithLifecycle()
  val activeRoute by viewModel.activeRoute.collectAsStateWithLifecycle()
  val routingStatus by viewModel.routingStatus.collectAsStateWithLifecycle()
  val interactionMode by viewModel.interactionMode.collectAsStateWithLifecycle()

  val hasPro = entitlement.hasProAccess
  val snackbarHostState = remember { SnackbarHostState() }
  var editingPoint by remember { mutableStateOf<RoutePoint?>(null) }
  var showSaveRouteDialog by remember { mutableStateOf(false) }
  var showPrePlayHelpDialog by remember { mutableStateOf(false) }
  var pendingDisclosureTarget by remember { mutableStateOf<PendingPermissionTarget?>(null) }

  val gpxPickerLauncher =
    rememberLauncherForActivityResult(ActivityResultContracts.OpenDocument()) { uri ->
      if (uri != null) {
        viewModel.importGpxUri(context, uri)
      }
    }

  val myLocationPermissionLauncher =
    rememberLauncherForActivityResult(ActivityResultContracts.RequestMultiplePermissions()) {
      viewModel.centerOnMyLocation(context)
    }

  val startServicePermissionLauncher =
    rememberLauncherForActivityResult(ActivityResultContracts.RequestMultiplePermissions()) {
      viewModel.startSimulation(context)
    }

  fun proceedWithPlayPermissionAndStart() {
    val missingPermissions = buildList {
      val hasLocation =
        ContextCompat.checkSelfPermission(context, Manifest.permission.ACCESS_FINE_LOCATION) ==
          PackageManager.PERMISSION_GRANTED ||
          ContextCompat.checkSelfPermission(context, Manifest.permission.ACCESS_COARSE_LOCATION) ==
            PackageManager.PERMISSION_GRANTED
      if (!hasLocation) {
        add(Manifest.permission.ACCESS_FINE_LOCATION)
        add(Manifest.permission.ACCESS_COARSE_LOCATION)
      }
      if (
        Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU &&
          ContextCompat.checkSelfPermission(context, Manifest.permission.POST_NOTIFICATIONS) !=
            PackageManager.PERMISSION_GRANTED
      ) {
        add(Manifest.permission.POST_NOTIFICATIONS)
      }
    }

    if (missingPermissions.isNotEmpty()) {
      if (
        !onboarding.hasAcceptedPrivacyDisclosure &&
          Manifest.permission.ACCESS_FINE_LOCATION in missingPermissions
      ) {
        pendingDisclosureTarget = PendingPermissionTarget.PLAY_SIMULATION
      } else {
        startServicePermissionLauncher.launch(missingPermissions.toTypedArray())
      }
    } else {
      viewModel.startSimulation(context)
    }
  }

  LaunchedEffect(viewModel.paywallRequests) {
    viewModel.paywallRequests.collect { onNavigateToPaywall() }
  }

  LaunchedEffect(viewModel.snackbarSignals, strings) {
    viewModel.snackbarSignals.collect { signal ->
      val msg =
        when (signal) {
          SnackbarSignal.EmptyRoute -> strings.emptyRouteMessage
          SnackbarSignal.RouteCompleted -> strings.routeCompletedMessage
          SnackbarSignal.RouteSaved -> strings.routeSavedMessage
          SnackbarSignal.GpxImported -> strings.gpxImportedMessage
          SnackbarSignal.GpxError -> strings.gpxParseErrorMessage
          SnackbarSignal.LocationUnavailable -> strings.realLocationUnavailable
          SnackbarSignal.FreeLimitReached -> strings.freeLimitReachedMessage
          SnackbarSignal.ProFeatureLocked -> strings.proFeatureLockedMessage
        }
      snackbarHostState.showSnackbar(msg)
    }
  }

  Scaffold(
    snackbarHost = {
      SnackbarHost(
        hostState = snackbarHostState,
        modifier = Modifier.navigationBarsPadding(),
      )
    }
  ) { _ ->
    Box(modifier = Modifier.fillMaxSize()) {
      OsmMapCanvas(
        route = activeRoute,
        simulationState = simState,
        mapType = settings.mapType,
        interactionMode = interactionMode,
        accentColor = MaterialTheme.colorScheme.primary,
        cameraCommands = viewModel.cameraCommands,
        onMapAddPoint = { lat, lng -> viewModel.addWaypoint(lat, lng) },
        onMarkerTap = { point -> editingPoint = point },
        modifier = Modifier.fillMaxSize(),
      )

      Column(
        modifier =
          Modifier.align(Alignment.TopCenter)
            .fillMaxWidth()
            .statusBarsPadding()
            .padding(horizontal = 12.dp, vertical = 10.dp),
        verticalArrangement = Arrangement.spacedBy(8.dp),
      ) {
        val topBarSubtitle =
          if (activeRoute.points.isEmpty()) {
            if (interactionMode == MapInteractionMode.ADD_POINT) strings.mapHintAddActive
            else strings.mapHintLongPress
          } else {
            val routingLabel =
              when (routingStatus) {
                RoutingStatus.ROUTING -> strings.routingSnapping
                RoutingStatus.ORS_SNAP -> strings.routingOrs
                RoutingStatus.OSRM_SNAP -> strings.routingOsrm
                RoutingStatus.OFFLINE_FALLBACK -> strings.routingOfflineFallback
                else -> strings.routingStraight
              }
            val dist =
              formatDistance(activeRoute.totalDistanceMeters, settings.distanceUnit, strings)
            "$routingLabel • ${activeRoute.points.size} • $dist"
          }

        val actionIcons: @Composable () -> Unit = {
          IconButton(
            onClick = { showSaveRouteDialog = true },
            enabled = activeRoute.points.isNotEmpty(),
            modifier =
              Modifier.minimumInteractiveComponentSize()
                .size(48.dp)
                .testTag("top_save_route_button"),
          ) {
            Icon(
              imageVector = Icons.Filled.Save,
              contentDescription = strings.toolSaveRoute,
              tint =
                if (activeRoute.points.isNotEmpty()) MaterialTheme.colorScheme.primary
                else MaterialTheme.colorScheme.onSurface.copy(alpha = 0.35f),
            )
          }
          IconButton(
            onClick = {
              if (!hasPro) {
                viewModel.requestPaywall(ProFeatureGate.GPX_PLAYBACK)
              } else {
                gpxPickerLauncher.launch(
                  arrayOf("application/gpx+xml", "application/xml", "text/xml", "*/*")
                )
              }
            },
            modifier =
              Modifier.minimumInteractiveComponentSize()
                .size(48.dp)
                .testTag("top_import_gpx_button"),
          ) {
            Icon(imageVector = Icons.Filled.FileOpen, contentDescription = strings.toolImportGpx)
          }
          IconButton(
            onClick = onNavigateToSavedRoutes,
            modifier =
              Modifier.minimumInteractiveComponentSize()
                .size(48.dp)
                .testTag("top_saved_routes_button"),
          ) {
            Icon(imageVector = Icons.Filled.Bookmarks, contentDescription = strings.toolSavedRoutes)
          }
          IconButton(
            onClick = { viewModel.toggleJoystickMode(context) },
            modifier =
              Modifier.minimumInteractiveComponentSize()
                .size(48.dp)
                .testTag("top_joystick_button"),
          ) {
            Icon(
              imageVector = Icons.Filled.Gamepad,
              contentDescription = strings.toolJoystick,
              tint =
                if (interactionMode == MapInteractionMode.JOYSTICK)
                  MaterialTheme.colorScheme.primary
                else MaterialTheme.colorScheme.onSurface,
            )
          }
          IconButton(
            onClick = onNavigateToSettings,
            modifier =
              Modifier.minimumInteractiveComponentSize()
                .size(48.dp)
                .testTag("top_settings_button"),
          ) {
            Icon(imageVector = Icons.Filled.Settings, contentDescription = strings.toolSettings)
          }
        }

        Surface(
          modifier = Modifier.fillMaxWidth().testTag("top_telemetry_bar"),
          shape = RoundedCornerShape(style.cardCornerRadius),
          color = MaterialTheme.colorScheme.surface.copy(alpha = style.hudAlpha),
          tonalElevation = 6.dp,
          shadowElevation = 8.dp,
          border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline.copy(alpha = 0.45f)),
        ) {
          if (metrics.useTwoRowTopBar) {
            Column(
              modifier = Modifier.fillMaxWidth().padding(horizontal = 10.dp, vertical = 4.dp),
            ) {
              Row(
                modifier = Modifier.fillMaxWidth().padding(top = 4.dp, bottom = 2.dp),
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.spacedBy(8.dp),
              ) {
                Box(
                  modifier =
                    Modifier.size(9.dp)
                      .clip(CircleShape)
                      .background(MaterialTheme.colorScheme.primary)
                )
                Column(modifier = Modifier.weight(1f)) {
                  Text(
                    text = strings.appName,
                    style = MaterialTheme.typography.titleSmall,
                    fontWeight = FontWeight.Bold,
                    maxLines = 1,
                    overflow = TextOverflow.Ellipsis,
                  )
                  Text(
                    text = topBarSubtitle,
                    style =
                      MaterialTheme.typography.labelSmall.copy(
                        fontFamily =
                          if (activeRoute.points.isNotEmpty()) JetBrainsMonoFontFamily
                          else MaterialTheme.typography.labelSmall.fontFamily
                      ),
                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                    maxLines = 1,
                    overflow = TextOverflow.Ellipsis,
                  )
                }
              }
              Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.SpaceEvenly,
                verticalAlignment = Alignment.CenterVertically,
              ) {
                actionIcons()
              }
            }
          } else {
            Row(
              modifier = Modifier.fillMaxWidth().padding(horizontal = 12.dp, vertical = 6.dp),
              verticalAlignment = Alignment.CenterVertically,
              horizontalArrangement = Arrangement.SpaceBetween,
            ) {
              Row(
                modifier = Modifier.weight(1f),
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.spacedBy(8.dp),
              ) {
                Box(
                  modifier =
                    Modifier.size(10.dp)
                      .clip(CircleShape)
                      .background(MaterialTheme.colorScheme.primary)
                )
                Column {
                  Text(
                    text = strings.appName,
                    style = MaterialTheme.typography.titleMedium,
                    fontWeight = FontWeight.Bold,
                    maxLines = 1,
                    overflow = TextOverflow.Ellipsis,
                  )
                  Text(
                    text = topBarSubtitle,
                    style =
                      MaterialTheme.typography.labelSmall.copy(
                        fontFamily =
                          if (activeRoute.points.isNotEmpty()) JetBrainsMonoFontFamily
                          else MaterialTheme.typography.labelSmall.fontFamily
                      ),
                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                    maxLines = 1,
                    overflow = TextOverflow.Ellipsis,
                  )
                }
              }
              Spacer(modifier = Modifier.width(4.dp))
              Row(verticalAlignment = Alignment.CenterVertically) { actionIcons() }
            }
          }
        }

        Row(
          modifier = Modifier.fillMaxWidth(),
          horizontalArrangement = Arrangement.SpaceBetween,
          verticalAlignment = Alignment.CenterVertically,
        ) {
          Surface(
            modifier =
              Modifier.minimumInteractiveComponentSize()
                .clickable(onClick = onNavigateToGuide)
                .testTag("top_guide_chip"),
            shape = RoundedCornerShape(style.cardCornerRadius),
            color = MaterialTheme.colorScheme.surface.copy(alpha = style.hudAlpha),
            border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline.copy(alpha = 0.45f)),
            shadowElevation = 4.dp,
          ) {
            Row(
              modifier = Modifier.padding(horizontal = 10.dp, vertical = 6.dp),
              verticalAlignment = Alignment.CenterVertically,
              horizontalArrangement = Arrangement.spacedBy(4.dp),
            ) {
              Icon(
                imageVector = Icons.Filled.HelpOutline,
                contentDescription = strings.guideButton,
                tint = MaterialTheme.colorScheme.primary,
                modifier = Modifier.size(16.dp),
              )
              Text(
                text = strings.guideButton,
                style = MaterialTheme.typography.labelMedium,
                fontWeight = FontWeight.SemiBold,
              )
            }
          }

          val expiringSoon = entitlement.isExpiringSoon()
          val badgeLabel =
            when {
              !hasPro -> "${strings.tierFreeLabel} • ${strings.upgradeProBadge}"
              entitlement.tier == EntitlementTier.LIFETIME ->
                if (settings.language == ir.yektap.epicghostgps.model.AppLanguage.FA)
                  "پرو • مادام‌العمر"
                else "Pro • Lifetime"
              entitlement.expiresAtEpochMs > 0L -> {
                val remCompact =
                  JalaliDateFormatter.formatCompactRemainingBadge(
                    entitlement.remainingMillis(),
                    settings.language,
                  )
                if (settings.language == ir.yektap.epicghostgps.model.AppLanguage.FA)
                  "پرو • $remCompact"
                else "Pro • $remCompact"
              }
              else -> strings.upgradeProBadge
            }
          val badgeColor =
            when {
              !hasPro -> MaterialTheme.colorScheme.primaryContainer.copy(alpha = 0.94f)
              expiringSoon -> StatusWaitingColor.copy(alpha = 0.22f)
              else -> StatusMovingColor.copy(alpha = 0.18f)
            }
          val badgeTint =
            when {
              !hasPro -> MaterialTheme.colorScheme.primary
              expiringSoon -> StatusWaitingColor
              else -> StatusMovingColor
            }

          Surface(
            modifier =
              Modifier.minimumInteractiveComponentSize()
                .clickable(onClick = onNavigateToPaywall)
                .testTag(if (hasPro) "top_pro_status_pill" else "top_upgrade_pro_banner"),
            shape = RoundedCornerShape(style.cardCornerRadius),
            color = badgeColor,
            border = BorderStroke(1.dp, badgeTint.copy(alpha = 0.65f)),
            shadowElevation = 4.dp,
          ) {
            Row(
              modifier = Modifier.padding(horizontal = 10.dp, vertical = 6.dp),
              verticalAlignment = Alignment.CenterVertically,
              horizontalArrangement = Arrangement.spacedBy(5.dp),
            ) {
              Icon(
                imageVector = Icons.Filled.WorkspacePremium,
                contentDescription = badgeLabel,
                tint = badgeTint,
                modifier = Modifier.size(16.dp),
              )
              Text(
                text = badgeLabel,
                style = MaterialTheme.typography.labelMedium,
                fontWeight = FontWeight.SemiBold,
                color = MaterialTheme.colorScheme.onSurface,
                maxLines = 1,
                overflow = TextOverflow.Ellipsis,
              )
            }
          }
        }
      }

      FloatingMapToolbar(
        interactionMode = interactionMode,
        isRunning = simState.isRunning,
        hasPoints = activeRoute.points.isNotEmpty(),
        onSelectMode = { viewModel.setInteractionMode(MapInteractionMode.SELECT) },
        onAddPointMode = {
          val next =
            if (interactionMode == MapInteractionMode.ADD_POINT) MapInteractionMode.SELECT
            else MapInteractionMode.ADD_POINT
          viewModel.setInteractionMode(next)
        },
        onDeleteLast = { viewModel.deleteLastWaypoint() },
        onMyLocation = {
          val hasLoc =
            ContextCompat.checkSelfPermission(context, Manifest.permission.ACCESS_FINE_LOCATION) ==
              PackageManager.PERMISSION_GRANTED ||
              ContextCompat.checkSelfPermission(
                context,
                Manifest.permission.ACCESS_COARSE_LOCATION,
              ) == PackageManager.PERMISSION_GRANTED
          if (hasLoc) {
            viewModel.centerOnMyLocation(context)
          } else if (!onboarding.hasAcceptedPrivacyDisclosure) {
            pendingDisclosureTarget = PendingPermissionTarget.MY_LOCATION
          } else {
            myLocationPermissionLauncher.launch(
              arrayOf(
                Manifest.permission.ACCESS_FINE_LOCATION,
                Manifest.permission.ACCESS_COARSE_LOCATION,
              )
            )
          }
        },
        onFitRoute = { viewModel.fitRouteToMap() },
        onClearRoute = { viewModel.clearRoute(context) },
        onOpenSettings = onNavigateToSettings,
        onPlayStop = {
          if (simState.isRunning) {
            viewModel.stopSimulation(context)
          } else if (!onboarding.hasSeenPrePlayHelpPrompt) {
            showPrePlayHelpDialog = true
          } else {
            proceedWithPlayPermissionAndStart()
          }
        },
        modifier =
          Modifier.align(Alignment.CenterStart)
            .padding(start = 12.dp)
            .testTag("floating_map_toolbar"),
      )

      Column(
        modifier =
          Modifier.align(Alignment.BottomCenter)
            .fillMaxWidth()
            .navigationBarsPadding()
            .padding(horizontal = 14.dp, vertical = 12.dp),
        horizontalAlignment = Alignment.End,
        verticalArrangement = Arrangement.spacedBy(10.dp),
      ) {
        if (interactionMode == MapInteractionMode.JOYSTICK) {
          JoystickOverlayCard(
            onJoystickChanged = { active, bearing, throttle ->
              viewModel.updateJoystickInput(active, bearing, throttle)
            },
            onClose = { viewModel.setInteractionMode(MapInteractionMode.SELECT) },
          )
        }

        SimulationHud(
          visible = simState.isRunning,
          simulationState = simState,
          settings = settings,
          onTogglePause = { viewModel.togglePause(context) },
          onStop = { viewModel.stopSimulation(context) },
          onTargetSpeedChange = { newSpeed ->
            viewModel.updateSettings { it.copy(targetSpeedKmh = newSpeed) }
          },
          modifier = Modifier.align(Alignment.CenterHorizontally),
        )
      }
    }
  }

  editingPoint?.let { point ->
    WaypointEditorDialog(
      point = point,
      onSaveDwell = { dwell -> viewModel.updateWaypointDwell(point.id, dwell) },
      onRemove = { viewModel.removeWaypoint(point.id) },
      onDismiss = { editingPoint = null },
    )
  }

  if (showSaveRouteDialog) {
    SaveRouteDialog(
      defaultName =
        activeRoute.name.ifBlank { "${strings.defaultRouteName} ${viewModel.savedRoutes.value.size + 1}" },
      onConfirmSave = { name -> viewModel.saveCurrentRoute(name) },
      onDismiss = { showSaveRouteDialog = false },
    )
  }

  if (showPrePlayHelpDialog) {
    PrePlayHelpDialog(
      onOpenGuide = {
        showPrePlayHelpDialog = false
        viewModel.markPrePlayHelpPromptSeen()
        onNavigateToGuide()
      },
      onContinue = {
        showPrePlayHelpDialog = false
        viewModel.markPrePlayHelpPromptSeen()
        proceedWithPlayPermissionAndStart()
      },
      onDismiss = { showPrePlayHelpDialog = false },
    )
  }

  pendingDisclosureTarget?.let { target ->
    ProminentLocationDisclosureDialog(
      onAgree = {
        viewModel.markPrivacyDisclosureAccepted()
        pendingDisclosureTarget = null
        when (target) {
          PendingPermissionTarget.MY_LOCATION ->
            myLocationPermissionLauncher.launch(
              arrayOf(
                Manifest.permission.ACCESS_FINE_LOCATION,
                Manifest.permission.ACCESS_COARSE_LOCATION,
              )
            )
          PendingPermissionTarget.PLAY_SIMULATION -> {
            val perms = buildList {
              add(Manifest.permission.ACCESS_FINE_LOCATION)
              add(Manifest.permission.ACCESS_COARSE_LOCATION)
              if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU) {
                add(Manifest.permission.POST_NOTIFICATIONS)
              }
            }
            startServicePermissionLauncher.launch(perms.toTypedArray())
          }
        }
      },
      onDismiss = { pendingDisclosureTarget = null },
    )
  }

  if (
    simState.errorType == SimulationErrorType.MOCK_NOT_SELECTED ||
      simState.errorType == SimulationErrorType.SECURITY
  ) {
    MockLocationRequiredDialog(
      detail = simState.errorDetail,
      onOpenDeveloperOptions = {
        val devIntent = Intent(Settings.ACTION_APPLICATION_DEVELOPMENT_SETTINGS)
        val fallbackIntent = Intent(Settings.ACTION_SETTINGS)
        runCatching { context.startActivity(devIntent) }
          .onFailure { runCatching { context.startActivity(fallbackIntent) } }
      },
      onDismiss = { viewModel.dismissErrorDialog() },
    )
  }
}
