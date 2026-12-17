package ir.yektap.epicghostgps.ui.screens

import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.widthIn
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.automirrored.filled.DirectionsWalk
import androidx.compose.material.icons.filled.DeleteOutline
import androidx.compose.material.icons.filled.DirectionsCar
import androidx.compose.material.icons.filled.Edit
import androidx.compose.material.icons.filled.FileOpen
import androidx.compose.material.icons.filled.Lock
import androidx.compose.material.icons.filled.PlayArrow
import androidx.compose.material.icons.filled.Route
import androidx.compose.material.icons.filled.Search
import androidx.compose.material3.Button
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.FloatingActionButton
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TopAppBar
import androidx.compose.material3.minimumInteractiveComponentSize
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.platform.testTag
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import ir.yektap.epicghostgps.billing.ProFeatureGate
import ir.yektap.epicghostgps.i18n.formatDistance
import ir.yektap.epicghostgps.model.RouteData
import ir.yektap.epicghostgps.model.RouteSource
import ir.yektap.epicghostgps.model.TravelMode
import ir.yektap.epicghostgps.ui.SimulationViewModel
import ir.yektap.epicghostgps.ui.components.TextInputDialog
import ir.yektap.epicghostgps.ui.theme.JetBrainsMonoFontFamily
import ir.yektap.epicghostgps.ui.theme.LocalGhostRouteStyle
import ir.yektap.epicghostgps.ui.theme.PinEndRed

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun SavedRoutesScreen(
  viewModel: SimulationViewModel,
  onNavigateToPaywall: () -> Unit,
  onNavigateBack: () -> Unit,
) {
  val context = LocalContext.current
  val style = LocalGhostRouteStyle.current
  val strings = style.strings
  val savedRoutes by viewModel.savedRoutes.collectAsStateWithLifecycle()
  val settings by viewModel.settings.collectAsStateWithLifecycle()
  val entitlement by viewModel.entitlementState.collectAsStateWithLifecycle()
  val hasPro = entitlement.hasProAccess

  var searchQuery by remember { mutableStateOf("") }
  var renamingRoute by remember { mutableStateOf<RouteData?>(null) }

  val gpxPickerLauncher =
    rememberLauncherForActivityResult(ActivityResultContracts.OpenDocument()) { uri ->
      if (uri != null) {
        viewModel.importGpxUri(context, uri)
      }
    }

  val filteredRoutes =
    remember(savedRoutes, searchQuery) {
      if (searchQuery.isBlank()) savedRoutes
      else savedRoutes.filter { it.name.contains(searchQuery.trim(), ignoreCase = true) }
    }

  Scaffold(
    topBar = {
      TopAppBar(
        title = { Text(strings.savedRoutesTitle) },
        navigationIcon = {
          IconButton(
            onClick = onNavigateBack,
            modifier =
              Modifier.minimumInteractiveComponentSize().testTag("saved_routes_back_button"),
          ) {
            Icon(
              imageVector = Icons.AutoMirrored.Filled.ArrowBack,
              contentDescription = strings.close,
            )
          }
        },
        actions = {
          IconButton(
            onClick = {
              if (!hasPro) {
                viewModel.requestPaywall(ProFeatureGate.GPX_PLAYBACK)
                onNavigateToPaywall()
              } else {
                gpxPickerLauncher.launch(
                  arrayOf("application/gpx+xml", "application/xml", "text/xml", "*/*")
                )
              }
            },
            modifier =
              Modifier.minimumInteractiveComponentSize().testTag("saved_routes_import_gpx_button"),
          ) {
            Icon(
              imageVector = if (hasPro) Icons.Filled.FileOpen else Icons.Filled.Lock,
              contentDescription = strings.toolImportGpx,
            )
          }
        },
      )
    },
    floatingActionButton = {
      FloatingActionButton(
        onClick = {
          if (!hasPro) {
            viewModel.requestPaywall(ProFeatureGate.GPX_PLAYBACK)
            onNavigateToPaywall()
          } else {
            gpxPickerLauncher.launch(
              arrayOf("application/gpx+xml", "application/xml", "text/xml", "*/*")
            )
          }
        },
        containerColor = MaterialTheme.colorScheme.primary,
        contentColor = MaterialTheme.colorScheme.onPrimary,
        modifier = Modifier.testTag("saved_routes_fab_import_gpx"),
      ) {
        Icon(
          imageVector = if (hasPro) Icons.Filled.FileOpen else Icons.Filled.Lock,
          contentDescription = strings.toolImportGpx,
        )
      }
    },
  ) { innerPadding ->
    Box(
      modifier = Modifier.fillMaxSize().padding(innerPadding),
      contentAlignment = Alignment.TopCenter,
    ) {
      Column(
        modifier = Modifier.fillMaxSize().widthIn(max = 700.dp).padding(horizontal = 16.dp),
      ) {
        OutlinedTextField(
          value = searchQuery,
          onValueChange = { searchQuery = it },
          placeholder = { Text(strings.searchRoutesHint) },
          leadingIcon = { Icon(Icons.Filled.Search, contentDescription = null) },
          singleLine = true,
          shape = RoundedCornerShape(style.cardCornerRadius),
          modifier =
            Modifier.fillMaxWidth().padding(vertical = 8.dp).testTag("saved_routes_search_input"),
        )

        if (filteredRoutes.isEmpty()) {
          Column(
            modifier = Modifier.fillMaxSize().padding(32.dp),
            horizontalAlignment = Alignment.CenterHorizontally,
            verticalArrangement = Arrangement.Center,
          ) {
            Icon(
              imageVector = Icons.Filled.Route,
              contentDescription = null,
              tint = MaterialTheme.colorScheme.primary.copy(alpha = 0.7f),
              modifier = Modifier.size(64.dp),
            )
            Spacer(modifier = Modifier.height(16.dp))
            Text(
              text = strings.emptySavedRoutesTitle,
              style = MaterialTheme.typography.titleMedium,
              fontWeight = FontWeight.Bold,
              textAlign = TextAlign.Center,
            )
            Spacer(modifier = Modifier.height(6.dp))
            Text(
              text = strings.emptySavedRoutesSubtitle,
              style = MaterialTheme.typography.bodyMedium,
              color = MaterialTheme.colorScheme.onSurfaceVariant,
              textAlign = TextAlign.Center,
            )
          }
        } else {
          LazyColumn(
            contentPadding = PaddingValues(top = 6.dp, bottom = 88.dp),
            verticalArrangement = Arrangement.spacedBy(10.dp),
          ) {
            items(filteredRoutes, key = { it.id }) { route ->
              SavedRouteCard(
                route = route,
                hasPro = hasPro,
                distanceLabel =
                  formatDistance(route.totalDistanceMeters, settings.distanceUnit, strings),
                onLoad = {
                  if (viewModel.loadSavedRoute(context, route)) {
                    onNavigateBack()
                  } else {
                    onNavigateToPaywall()
                  }
                },
                onRename = { renamingRoute = route },
                onDelete = { viewModel.deleteSavedRoute(route.id) },
              )
            }
          }
        }
      }
    }
  }

  renamingRoute?.let { target ->
    TextInputDialog(
      title = strings.routeNameHint,
      label = strings.routeNameHint,
      initialValue = target.name,
      onConfirm = { newName -> viewModel.renameSavedRoute(target.id, newName) },
      onDismiss = { renamingRoute = null },
    )
  }
}

@Composable
private fun SavedRouteCard(
  route: RouteData,
  hasPro: Boolean,
  distanceLabel: String,
  onLoad: () -> Unit,
  onRename: () -> Unit,
  onDelete: () -> Unit,
) {
  val style = LocalGhostRouteStyle.current
  val strings = style.strings

  Surface(
    modifier = Modifier.fillMaxWidth().testTag("saved_route_card_${route.id}"),
    shape = RoundedCornerShape(style.cardCornerRadius),
    color = MaterialTheme.colorScheme.surface,
    tonalElevation = 3.dp,
    border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline.copy(alpha = 0.4f)),
  ) {
    Column(
      modifier = Modifier.padding(14.dp),
      verticalArrangement = Arrangement.spacedBy(10.dp),
    ) {
      Row(
        modifier = Modifier.fillMaxWidth(),
        verticalAlignment = Alignment.CenterVertically,
        horizontalArrangement = Arrangement.SpaceBetween,
      ) {
        Row(
          modifier = Modifier.weight(1f),
          verticalAlignment = Alignment.CenterVertically,
          horizontalArrangement = Arrangement.spacedBy(10.dp),
        ) {
          Icon(
            imageVector =
              if (route.travelMode == TravelMode.WALKING)
                Icons.AutoMirrored.Filled.DirectionsWalk
              else Icons.Filled.DirectionsCar,
            contentDescription = null,
            tint = MaterialTheme.colorScheme.primary,
          )
          Column {
            Text(
              text = route.name.ifBlank { strings.defaultRouteName },
              style = MaterialTheme.typography.titleMedium,
              maxLines = 1,
              overflow = TextOverflow.Ellipsis,
            )
            Text(
              text =
                "${String.format(strings.waypointsCountFormat, route.points.size)} • $distanceLabel",
              style = MaterialTheme.typography.bodySmall.copy(fontFamily = JetBrainsMonoFontFamily),
              color = MaterialTheme.colorScheme.onSurfaceVariant,
            )
          }
        }

        Surface(
          shape = RoundedCornerShape(8.dp),
          color = MaterialTheme.colorScheme.primaryContainer,
        ) {
          Text(
            text =
              if (route.source == RouteSource.GPX) strings.sourceGpxBadge
              else strings.sourceManualBadge,
            style = MaterialTheme.typography.labelSmall,
            fontWeight = FontWeight.Bold,
            color = MaterialTheme.colorScheme.primary,
            modifier = Modifier.padding(horizontal = 8.dp, vertical = 4.dp),
          )
        }
      }

      Row(
        modifier = Modifier.fillMaxWidth(),
        horizontalArrangement = Arrangement.SpaceBetween,
        verticalAlignment = Alignment.CenterVertically,
      ) {
        Row(horizontalArrangement = Arrangement.spacedBy(4.dp)) {
          IconButton(
            onClick = onRename,
            modifier = Modifier.minimumInteractiveComponentSize().testTag("rename_route_${route.id}"),
          ) {
            Icon(
              imageVector = Icons.Filled.Edit,
              contentDescription = strings.routeNameHint,
              tint = MaterialTheme.colorScheme.onSurfaceVariant,
            )
          }
          IconButton(
            onClick = onDelete,
            modifier = Modifier.minimumInteractiveComponentSize().testTag("delete_route_${route.id}"),
          ) {
            Icon(
              imageVector = Icons.Filled.DeleteOutline,
              contentDescription = strings.delete,
              tint = PinEndRed,
            )
          }
        }

        Button(
          onClick = onLoad,
          shape = RoundedCornerShape(style.cardCornerRadius),
          modifier = Modifier.minimumInteractiveComponentSize().testTag("load_route_${route.id}"),
        ) {
          Icon(
            imageVector = if (hasPro) Icons.Filled.PlayArrow else Icons.Filled.Lock,
            contentDescription = null,
          )
          Text(text = "  ${strings.load}")
        }
      }
    }
  }
}
