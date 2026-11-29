package com.example.ui.screens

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
import androidx.compose.material.icons.filled.Lock
import androidx.compose.material.icons.filled.Save
import androidx.compose.material.icons.filled.Settings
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
import com.example.i18n.formatDistance
import com.example.model.MapInteractionMode
import com.example.model.RoutePoint
import com.example.model.RoutingStatus
import com.example.model.SimulationErrorType
import com.example.ui.SimulationViewModel
import com.example.ui.SnackbarSignal
import com.example.ui.components.FloatingMapToolbar
import com.example.ui.components.JoystickOverlayCard
import com.example.ui.components.MockLocationRequiredDialog
import com.example.ui.components.OsmMapCanvas
import com.example.ui.components.SaveRouteDialog
import com.example.ui.components.SimulationHud
import com.example.ui.components.WaypointEditorDialog
import com.example.ui.theme.JetBrainsMonoFontFamily
import com.example.ui.theme.LocalGhostRouteStyle

@Composable
fun MainMapScreen(
  viewModel: SimulationViewModel,
  onNavigateToSettings: () -> Unit,
  onNavigateToSavedRoutes: () -> Unit,
  onNavigateToRegistration: () -> Unit,
) {
  val context = LocalContext.current
  val style = LocalGhostRouteStyle.current
  val strings = style.strings

  val settings by viewModel.settings.collectAsStateWithLifecycle()
  val regState by viewModel.registrationState.collectAsStateWithLifecycle()
  val simState by viewModel.simulationState.collectAsStateWithLifecycle()
  val activeRoute by viewModel.activeRoute.collectAsStateWithLifecycle()
  val routingStatus by viewModel.routingStatus.collectAsStateWithLifecycle()
  val interactionMode by viewModel.interactionMode.collectAsStateWithLifecycle()

  val snackbarHostState = remember { SnackbarHostState() }
  var editingPoint by remember { mutableStateOf<RoutePoint?>(null) }
  var showSaveRouteDialog by remember { mutableStateOf(false) }

  // GPX File Picker via Storage Access Framework (Zero broad storage permissions)
  val gpxPickerLauncher =
    rememberLauncherForActivityResult(ActivityResultContracts.OpenDocument()) { uri ->
      if (uri != null) {
        viewModel.importGpxUri(context, uri)
      }
    }

  // Runtime permission launchers
  val myLocationPermissionLauncher =
    rememberLauncherForActivityResult(ActivityResultContracts.RequestMultiplePermissions()) { result
      ->
      val granted =
        result[Manifest.permission.ACCESS_FINE_LOCATION] == true ||
          result[Manifest.permission.ACCESS_COARSE_LOCATION] == true
      if (granted) {
        viewModel.centerOnMyLocation(context)
      } else {
        viewModel.centerOnMyLocation(context) // triggers localized snackbar
      }
    }

  val startServicePermissionLauncher =
    rememberLauncherForActivityResult(ActivityResultContracts.RequestMultiplePermissions()) {
      // Proceed to start simulation; Foreground Service handles location type if permission granted
      viewModel.startSimulation(context)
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
          SnackbarSignal.GoogleMapsNotice -> strings.googleMapsPlaceholderNotice
          SnackbarSignal.ActivationRequired -> strings.registrationGateMessage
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
      // Full-screen OSMDroid Map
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

      // Top Header Bar
      Column(
        modifier =
          Modifier.align(Alignment.TopCenter)
            .fillMaxWidth()
            .statusBarsPadding()
            .padding(horizontal = 12.dp, vertical = 10.dp),
        verticalArrangement = Arrangement.spacedBy(8.dp),
      ) {
        Surface(
          modifier = Modifier.fillMaxWidth().testTag("top_telemetry_bar"),
          shape = RoundedCornerShape(style.cardCornerRadius),
          color = MaterialTheme.colorScheme.surface.copy(alpha = style.hudAlpha),
          tonalElevation = 6.dp,
          shadowElevation = 8.dp,
          border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline.copy(alpha = 0.45f)),
        ) {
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
                val subtitle =
                  if (activeRoute.points.isEmpty()) {
                    if (interactionMode == MapInteractionMode.ADD_POINT) {
                      strings.mapHintAddActive
                    } else {
                      strings.mapHintLongPress
                    }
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
                      formatDistance(
                        activeRoute.totalDistanceMeters,
                        settings.distanceUnit,
                        strings,
                      )
                    "$routingLabel • ${activeRoute.points.size} • $dist"
                  }
                Text(
                  text = subtitle,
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

            Row(verticalAlignment = Alignment.CenterVertically) {
              IconButton(
                onClick = { showSaveRouteDialog = true },
                enabled = activeRoute.points.isNotEmpty(),
                modifier =
                  Modifier.minimumInteractiveComponentSize().size(42.dp).testTag("top_save_route_button"),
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
                  gpxPickerLauncher.launch(
                    arrayOf("application/gpx+xml", "application/xml", "text/xml", "*/*")
                  )
                },
                modifier =
                  Modifier.minimumInteractiveComponentSize().size(42.dp).testTag("top_import_gpx_button"),
              ) {
                Icon(
                  imageVector = Icons.Filled.FileOpen,
                  contentDescription = strings.toolImportGpx,
                )
              }
              IconButton(
                onClick = onNavigateToSavedRoutes,
                modifier =
                  Modifier.minimumInteractiveComponentSize().size(42.dp).testTag("top_saved_routes_button"),
              ) {
                Icon(
                  imageVector = Icons.Filled.Bookmarks,
                  contentDescription = strings.toolSavedRoutes,
                )
              }
              IconButton(
                onClick = { viewModel.toggleJoystickMode(context) },
                modifier =
                  Modifier.minimumInteractiveComponentSize().size(42.dp).testTag("top_joystick_button"),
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
                  Modifier.minimumInteractiveComponentSize().size(42.dp).testTag("top_settings_button"),
              ) {
                Icon(
                  imageVector = Icons.Filled.Settings,
                  contentDescription = strings.toolSettings,
                )
              }
            }
          }
        }

        if (!regState.isActivated) {
          Surface(
            modifier =
              Modifier.align(Alignment.End)
                .minimumInteractiveComponentSize()
                .clickable(onClick = onNavigateToRegistration)
                .testTag("top_activation_banner"),
            shape = RoundedCornerShape(style.cardCornerRadius),
            color = MaterialTheme.colorScheme.secondaryContainer.copy(alpha = 0.94f),
            border = BorderStroke(1.dp, MaterialTheme.colorScheme.secondary.copy(alpha = 0.6f)),
            shadowElevation = 4.dp,
          ) {
            Row(
              modifier = Modifier.padding(horizontal = 12.dp, vertical = 6.dp),
              verticalAlignment = Alignment.CenterVertically,
              horizontalArrangement = Arrangement.spacedBy(6.dp),
            ) {
              Icon(
                imageVector = Icons.Filled.Lock,
                contentDescription = strings.registrationStatusUnregistered,
                tint = MaterialTheme.colorScheme.secondary,
                modifier = Modifier.size(16.dp),
              )
              Text(
                text = "${strings.registrationStatusUnregistered} • ${strings.registrationBadgeUnregistered}",
                style = MaterialTheme.typography.labelMedium,
                fontWeight = FontWeight.SemiBold,
                color = MaterialTheme.colorScheme.onSecondaryContainer,
              )
            }
          }
        }
      }

      // Vertical Floating Toolbar on Start side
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
          } else if (!regState.isActivated) {
            onNavigateToRegistration()
          } else {
            val missingPermissions = buildList {
              val hasLocation =
                ContextCompat.checkSelfPermission(
                  context,
                  Manifest.permission.ACCESS_FINE_LOCATION,
                ) == PackageManager.PERMISSION_GRANTED ||
                  ContextCompat.checkSelfPermission(
                    context,
                    Manifest.permission.ACCESS_COARSE_LOCATION,
                  ) == PackageManager.PERMISSION_GRANTED
              if (!hasLocation) {
                add(Manifest.permission.ACCESS_FINE_LOCATION)
                add(Manifest.permission.ACCESS_COARSE_LOCATION)
              }
              if (
                Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU &&
                  ContextCompat.checkSelfPermission(
                    context,
                    Manifest.permission.POST_NOTIFICATIONS,
                  ) != PackageManager.PERMISSION_GRANTED
              ) {
                add(Manifest.permission.POST_NOTIFICATIONS)
              }
            }

            if (missingPermissions.isNotEmpty()) {
              startServicePermissionLauncher.launch(missingPermissions.toTypedArray())
            } else {
              viewModel.startSimulation(context)
            }
          }
        },
        modifier =
          Modifier.align(Alignment.CenterStart)
            .padding(start = 12.dp)
            .testTag("floating_map_toolbar"),
      )

      // Bottom Stack: Joystick (if active) + Simulation HUD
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

  // Waypoint Editor Dialog
  editingPoint?.let { point ->
    WaypointEditorDialog(
      point = point,
      onSaveDwell = { dwell -> viewModel.updateWaypointDwell(point.id, dwell) },
      onRemove = { viewModel.removeWaypoint(point.id) },
      onDismiss = { editingPoint = null },
    )
  }

  // Save Route Dialog
  if (showSaveRouteDialog) {
    SaveRouteDialog(
      defaultName =
        activeRoute.name.ifBlank { "${strings.defaultRouteName} ${viewModel.savedRoutes.value.size + 1}" },
      onConfirmSave = { name -> viewModel.saveCurrentRoute(name) },
      onDismiss = { showSaveRouteDialog = false },
    )
  }

  // Mock Location App Not Selected in Developer Options Error Dialog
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
