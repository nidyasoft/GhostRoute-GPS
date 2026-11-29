package com.example.ui.screens

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.ExperimentalLayoutApi
import androidx.compose.foundation.layout.FlowRow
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
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.filled.Check
import androidx.compose.material.icons.filled.Lock
import androidx.compose.material.icons.filled.Palette
import androidx.compose.material.icons.filled.Share
import androidx.compose.material.icons.filled.VerifiedUser
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.FilterChip
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.SnackbarHost
import androidx.compose.material3.SnackbarHostState
import androidx.compose.material3.Surface
import androidx.compose.material3.Switch
import androidx.compose.material3.Text
import androidx.compose.material3.TopAppBar
import androidx.compose.material3.minimumInteractiveComponentSize
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.platform.testTag
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import com.example.i18n.distanceUnitText
import com.example.i18n.mapSourceText
import com.example.i18n.mapTypeText
import com.example.i18n.surfaceStyleText
import com.example.i18n.themeModeText
import com.example.i18n.themePatternText
import com.example.i18n.travelModeText
import com.example.model.AppLanguage
import com.example.model.DistanceUnit
import com.example.model.MapSource
import com.example.model.MapType
import com.example.model.SurfaceStyle
import com.example.model.ThemeMode
import com.example.model.ThemePattern
import com.example.model.TravelMode
import com.example.ui.SimulationViewModel
import com.example.ui.components.NumericInputDialog
import com.example.ui.components.RadioChoiceDialog
import com.example.ui.components.SpeedRangeDialog
import com.example.ui.components.TextInputDialog
import com.example.ui.theme.CustomAccentSwatches
import com.example.ui.theme.JetBrainsMonoFontFamily
import com.example.ui.theme.LocalGhostRouteStyle
import com.example.util.ApkShareHelper
import kotlinx.coroutines.launch

private enum class ActiveSettingsDialog {
  TRAVEL_MODE,
  MAP_SOURCE,
  MAP_TYPE,
  DISTANCE_UNIT,
  DEFAULT_SPEED,
  SPEED_RANGE,
  UPDATE_DELAY,
  FLUCTUATE_STANDING,
  ACCURACY,
  ORS_API_KEY,
  GOOGLE_MAPS_API_KEY,
}

@OptIn(ExperimentalMaterial3Api::class, ExperimentalLayoutApi::class)
@Composable
fun SettingsScreen(
  viewModel: SimulationViewModel,
  onNavigateToRegistration: () -> Unit,
  onNavigateBack: () -> Unit,
) {
  val context = LocalContext.current
  val scope = rememberCoroutineScope()
  val style = LocalGhostRouteStyle.current
  val strings = style.strings
  val settings by viewModel.settings.collectAsStateWithLifecycle()
  val regState by viewModel.registrationState.collectAsStateWithLifecycle()

  var activeDialog by remember { mutableStateOf<ActiveSettingsDialog?>(null) }
  var isPreparingApk by remember { mutableStateOf(false) }
  val apkSizeLabel = remember(context) { ApkShareHelper.getInstalledApkSizeLabel(context) }
  val snackbarHostState = remember { SnackbarHostState() }

  Scaffold(
    snackbarHost = { SnackbarHost(hostState = snackbarHostState) },
    topBar = {
      TopAppBar(
        title = { Text(strings.settingsTitle) },
        navigationIcon = {
          IconButton(
            onClick = onNavigateBack,
            modifier = Modifier.minimumInteractiveComponentSize().testTag("settings_back_button"),
          ) {
            Icon(
              imageVector = Icons.AutoMirrored.Filled.ArrowBack,
              contentDescription = strings.close,
            )
          }
        },
      )
    },
  ) { innerPadding ->
    Box(
      modifier = Modifier.fillMaxSize().padding(innerPadding),
      contentAlignment = Alignment.TopCenter,
    ) {
      LazyColumn(
        modifier = Modifier.fillMaxSize().widthIn(max = 700.dp),
        contentPadding = PaddingValues(horizontal = 16.dp, vertical = 12.dp),
        verticalArrangement = Arrangement.spacedBy(14.dp),
      ) {
        // Section 1: Language & Multiple Theme Studio
        item {
          SettingsSectionCard(title = strings.sectionLanguageTheme) {
            // Live Theme Preview Banner
            Surface(
              modifier = Modifier.fillMaxWidth().padding(bottom = 12.dp),
              shape = RoundedCornerShape(style.cardCornerRadius),
              color = MaterialTheme.colorScheme.primaryContainer,
              border = BorderStroke(1.dp, MaterialTheme.colorScheme.primary.copy(alpha = 0.5f)),
            ) {
              Row(
                modifier = Modifier.padding(12.dp),
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.spacedBy(12.dp),
              ) {
                Icon(
                  imageVector = Icons.Filled.Palette,
                  contentDescription = null,
                  tint = MaterialTheme.colorScheme.primary,
                )
                Column(modifier = Modifier.weight(1f)) {
                  Text(
                    text = strings.themePreviewTitle,
                    style = MaterialTheme.typography.titleSmall,
                    fontWeight = FontWeight.Bold,
                    color = MaterialTheme.colorScheme.onPrimaryContainer,
                  )
                  Text(
                    text = strings.themePreviewSubtitle,
                    style = MaterialTheme.typography.bodySmall,
                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                  )
                }
                Text(
                  text = "45.0 ${strings.unitKmh}",
                  style =
                    MaterialTheme.typography.labelLarge.copy(
                      fontFamily = JetBrainsMonoFontFamily,
                      fontWeight = FontWeight.Bold,
                    ),
                  color = MaterialTheme.colorScheme.primary,
                )
              }
            }

            // Language Toggle
            Text(
              text = strings.languageLabel,
              style = MaterialTheme.typography.labelLarge,
              fontWeight = FontWeight.SemiBold,
            )
            FlowRow(
              modifier = Modifier.padding(top = 6.dp, bottom = 12.dp),
              horizontalArrangement = Arrangement.spacedBy(8.dp),
            ) {
              FilterChip(
                selected = settings.language == AppLanguage.EN,
                onClick = { viewModel.updateSettings { it.copy(language = AppLanguage.EN) } },
                label = { Text(strings.languageEnglish) },
                modifier = Modifier.testTag("lang_en_chip"),
              )
              FilterChip(
                selected = settings.language == AppLanguage.FA,
                onClick = { viewModel.updateSettings { it.copy(language = AppLanguage.FA) } },
                label = { Text(strings.languagePersian) },
                modifier = Modifier.testTag("lang_fa_chip"),
              )
            }

            // Appearance Mode (System / Dark / Light)
            Text(
              text = strings.themeModeLabel,
              style = MaterialTheme.typography.labelLarge,
              fontWeight = FontWeight.SemiBold,
            )
            FlowRow(
              modifier = Modifier.padding(top = 6.dp, bottom = 12.dp),
              horizontalArrangement = Arrangement.spacedBy(8.dp),
            ) {
              ThemeMode.entries.forEach { mode ->
                FilterChip(
                  selected = settings.themeMode == mode,
                  onClick = { viewModel.updateSettings { it.copy(themeMode = mode) } },
                  label = { Text(strings.themeModeText(mode)) },
                  modifier = Modifier.testTag("theme_mode_${mode.name.lowercase()}"),
                )
              }
            }

            // Theme Patterns
            Text(
              text = strings.themePatternLabel,
              style = MaterialTheme.typography.labelLarge,
              fontWeight = FontWeight.SemiBold,
            )
            FlowRow(
              modifier = Modifier.padding(top = 6.dp, bottom = 12.dp),
              horizontalArrangement = Arrangement.spacedBy(8.dp),
            ) {
              ThemePattern.entries.forEach { pattern ->
                FilterChip(
                  selected = settings.themePattern == pattern && settings.customPrimaryHex == null,
                  onClick = {
                    viewModel.updateSettings {
                      it.copy(themePattern = pattern, customPrimaryHex = null)
                    }
                  },
                  leadingIcon = {
                    Box(
                      modifier =
                        Modifier.size(12.dp).clip(CircleShape).background(Color(pattern.displayHex))
                    )
                  },
                  label = { Text(strings.themePatternText(pattern)) },
                  modifier = Modifier.testTag("theme_pattern_${pattern.name.lowercase()}"),
                )
              }
            }

            // Custom Accent Swatches
            Row(
              modifier = Modifier.fillMaxWidth(),
              horizontalArrangement = Arrangement.SpaceBetween,
              verticalAlignment = Alignment.CenterVertically,
            ) {
              Text(
                text = strings.customAccentLabel,
                style = MaterialTheme.typography.labelLarge,
                fontWeight = FontWeight.SemiBold,
              )
              if (settings.customPrimaryHex != null) {
                Text(
                  text = strings.resetToPatternAccent,
                  style = MaterialTheme.typography.labelMedium,
                  color = MaterialTheme.colorScheme.primary,
                  modifier =
                    Modifier.clickable {
                        viewModel.updateSettings { it.copy(customPrimaryHex = null) }
                      }
                      .padding(4.dp),
                )
              }
            }
            FlowRow(
              modifier = Modifier.padding(top = 8.dp, bottom = 12.dp),
              horizontalArrangement = Arrangement.spacedBy(10.dp),
              verticalArrangement = Arrangement.spacedBy(8.dp),
            ) {
              CustomAccentSwatches.forEach { hex ->
                val selected = settings.customPrimaryHex == hex
                Box(
                  modifier =
                    Modifier.size(36.dp)
                      .clip(CircleShape)
                      .background(Color(hex))
                      .border(
                        width = if (selected) 2.5.dp else 1.dp,
                        color =
                          if (selected) MaterialTheme.colorScheme.onSurface
                          else MaterialTheme.colorScheme.outline.copy(alpha = 0.5f),
                        shape = CircleShape,
                      )
                      .clickable {
                        viewModel.updateSettings { it.copy(customPrimaryHex = hex) }
                      }
                      .testTag("accent_swatch_${hex.toString(16)}"),
                  contentAlignment = Alignment.Center,
                ) {
                  if (selected) {
                    Icon(
                      imageVector = Icons.Filled.Check,
                      contentDescription = null,
                      tint = Color.White,
                      modifier = Modifier.size(18.dp),
                    )
                  }
                }
              }
            }

            // Surface Style (Sharp / Pill / Glass)
            Text(
              text = strings.surfaceStyleLabel,
              style = MaterialTheme.typography.labelLarge,
              fontWeight = FontWeight.SemiBold,
            )
            FlowRow(
              modifier = Modifier.padding(top = 6.dp),
              horizontalArrangement = Arrangement.spacedBy(8.dp),
            ) {
              SurfaceStyle.entries.forEach { sStyle ->
                FilterChip(
                  selected = settings.surfaceStyle == sStyle,
                  onClick = { viewModel.updateSettings { it.copy(surfaceStyle = sStyle) } },
                  label = { Text(strings.surfaceStyleText(sStyle)) },
                  modifier = Modifier.testTag("surface_style_${sStyle.name.lowercase()}"),
                )
              }
            }
          }
        }

        // Section 2: Route Settings
        item {
          SettingsSectionCard(title = strings.sectionRoute) {
            SettingsSwitchRow(
              title = strings.onTheRoadsLabel,
              subtitle = strings.onTheRoadsDesc,
              checked = settings.onTheRoads,
              testTag = "setting_on_the_roads",
              onCheckedChange = { v -> viewModel.updateSettings { it.copy(onTheRoads = v) } },
            )
            SettingsDivider()
            SettingsValueRow(
              title = strings.travelModeLabel,
              value = strings.travelModeText(settings.travelMode),
              testTag = "setting_travel_mode",
              onClick = { activeDialog = ActiveSettingsDialog.TRAVEL_MODE },
            )
            SettingsDivider()
            SettingsSwitchRow(
              title = strings.closedRouteLabel,
              subtitle = strings.closedRouteDesc,
              checked = settings.isClosedRoute,
              testTag = "setting_closed_route",
              onCheckedChange = { v -> viewModel.updateSettings { it.copy(isClosedRoute = v) } },
            )
            SettingsDivider()
            SettingsSwitchRow(
              title = strings.parkingAtEndpointLabel,
              subtitle = strings.parkingAtEndpointDesc,
              checked = settings.parkingAtEndpoint,
              testTag = "setting_parking_endpoint",
              onCheckedChange = { v ->
                viewModel.updateSettings { it.copy(parkingAtEndpoint = v) }
              },
            )
            SettingsDivider()
            SettingsValueRow(
              title = strings.defaultSpeedLabel,
              value = "${settings.targetSpeedKmh.toInt()} ${strings.unitKmh}",
              testTag = "setting_default_speed",
              onClick = { activeDialog = ActiveSettingsDialog.DEFAULT_SPEED },
            )
            SettingsDivider()
            SettingsSwitchRow(
              title = strings.variableSpeedLabel,
              subtitle = strings.variableSpeedDesc,
              checked = settings.variableSpeedEnabled,
              testTag = "setting_variable_speed",
              onCheckedChange = { v ->
                viewModel.updateSettings { it.copy(variableSpeedEnabled = v) }
              },
            )
            SettingsDivider()
            SettingsValueRow(
              title = strings.speedRangeLabel,
              value =
                "${settings.variableSpeedMinKmh.toInt()} – ${settings.variableSpeedMaxKmh.toInt()} ${strings.unitKmh}",
              testTag = "setting_speed_range",
              onClick = { activeDialog = ActiveSettingsDialog.SPEED_RANGE },
            )
          }
        }

        // Section 3: Map Settings
        item {
          SettingsSectionCard(title = strings.sectionMap) {
            SettingsValueRow(
              title = strings.mapSourceLabel,
              value = strings.mapSourceText(settings.mapSource),
              testTag = "setting_map_source",
              onClick = { activeDialog = ActiveSettingsDialog.MAP_SOURCE },
            )
            SettingsDivider()
            SettingsValueRow(
              title = strings.mapTypeLabel,
              value = strings.mapTypeText(settings.mapType),
              testTag = "setting_map_type",
              onClick = { activeDialog = ActiveSettingsDialog.MAP_TYPE },
            )
            SettingsDivider()
            SettingsValueRow(
              title = strings.distanceUnitLabel,
              value = strings.distanceUnitText(settings.distanceUnit),
              testTag = "setting_distance_unit",
              onClick = { activeDialog = ActiveSettingsDialog.DISTANCE_UNIT },
            )
          }
        }

        // Section 4: Motion Settings
        item {
          SettingsSectionCard(title = strings.sectionMotion) {
            SettingsValueRow(
              title = strings.updateDelayLabel,
              value = "${settings.updateDelaySeconds} ${strings.unitSeconds}",
              testTag = "setting_update_delay",
              onClick = { activeDialog = ActiveSettingsDialog.UPDATE_DELAY },
            )
            SettingsDivider()
            SettingsValueRow(
              title = strings.fluctuateStandingLabel,
              value = "${settings.fluctuateStandingMeters} ${strings.unitMeters}",
              testTag = "setting_fluctuate_standing",
              onClick = { activeDialog = ActiveSettingsDialog.FLUCTUATE_STANDING },
            )
            SettingsDivider()
            SettingsValueRow(
              title = strings.accuracyLabel,
              value = "${settings.accuracyMeters} ${strings.unitMeters}",
              testTag = "setting_accuracy",
              onClick = { activeDialog = ActiveSettingsDialog.ACCURACY },
            )
            SettingsDivider()
            SettingsSwitchRow(
              title = strings.slowDownTurningLabel,
              subtitle = strings.slowDownTurningDesc,
              checked = settings.slowDownBeforeTurning,
              testTag = "setting_slow_down_turning",
              onCheckedChange = { v ->
                viewModel.updateSettings { it.copy(slowDownBeforeTurning = v) }
              },
            )
            SettingsDivider()
            SettingsSwitchRow(
              title = strings.realisticMotionLabel,
              subtitle = strings.realisticMotionDesc,
              checked = settings.realisticMotion,
              testTag = "setting_realistic_motion",
              onCheckedChange = { v -> viewModel.updateSettings { it.copy(realisticMotion = v) } },
            )
          }
        }

        // Section 5: General, Registration & API Keys
        item {
          SettingsSectionCard(title = strings.sectionGeneral) {
            Row(
              modifier =
                Modifier.fillMaxWidth()
                  .minimumInteractiveComponentSize()
                  .clickable(onClick = onNavigateToRegistration)
                  .padding(vertical = 10.dp)
                  .testTag("setting_registration"),
              verticalAlignment = Alignment.CenterVertically,
              horizontalArrangement = Arrangement.SpaceBetween,
            ) {
              Column(modifier = Modifier.weight(1f).padding(end = 12.dp)) {
                Text(
                  text = strings.registrationSettingTitle,
                  style = MaterialTheme.typography.bodyLarge,
                  fontWeight = FontWeight.Medium,
                )
                Spacer(modifier = Modifier.height(2.dp))
                Text(
                  text =
                    if (regState.isActivated) strings.registrationSettingDescActivated
                    else strings.registrationSettingDescUnregistered,
                  style = MaterialTheme.typography.bodySmall,
                  color =
                    if (regState.isActivated) MaterialTheme.colorScheme.primary
                    else MaterialTheme.colorScheme.secondary,
                )
                if (regState.requestCode.isNotBlank()) {
                  Spacer(modifier = Modifier.height(2.dp))
                  Text(
                    text = regState.requestCode,
                    style =
                      MaterialTheme.typography.labelMedium.copy(
                        fontFamily = JetBrainsMonoFontFamily
                      ),
                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                  )
                }
              }
              Icon(
                imageVector =
                  if (regState.isActivated) Icons.Filled.VerifiedUser else Icons.Filled.Lock,
                contentDescription = strings.registrationSettingTitle,
                tint =
                  if (regState.isActivated) MaterialTheme.colorScheme.primary
                  else MaterialTheme.colorScheme.secondary,
              )
            }
            SettingsDivider()
            SettingsSwitchRow(
              title = strings.soundNotificationLabel,
              subtitle = strings.soundNotificationDesc,
              checked = settings.soundNotification,
              testTag = "setting_sound_notification",
              onCheckedChange = { v ->
                viewModel.updateSettings { it.copy(soundNotification = v) }
              },
            )
            SettingsDivider()
            SettingsSwitchRow(
              title = strings.followMarkerLabel,
              subtitle = strings.followMarkerDesc,
              checked = settings.followMarker,
              testTag = "setting_follow_marker",
              onCheckedChange = { v -> viewModel.updateSettings { it.copy(followMarker = v) } },
            )
            SettingsDivider()
            SettingsValueRow(
              title = strings.orsApiKeyLabel,
              value =
                if (settings.orsApiKey.isBlank()) strings.apiKeyEmpty
                else strings.apiKeyConfigured,
              subtitle = strings.orsApiKeyDesc,
              testTag = "setting_ors_api_key",
              onClick = { activeDialog = ActiveSettingsDialog.ORS_API_KEY },
            )
            SettingsDivider()
            SettingsValueRow(
              title = strings.googleMapsApiKeyLabel,
              value =
                if (settings.googleMapsApiKey.isBlank()) strings.apiKeyEmpty
                else strings.apiKeyConfigured,
              subtitle = strings.googleMapsApiKeyDesc,
              testTag = "setting_google_maps_api_key",
              onClick = { activeDialog = ActiveSettingsDialog.GOOGLE_MAPS_API_KEY },
            )
            SettingsDivider()
            Row(
              modifier =
                Modifier.fillMaxWidth()
                  .clickable(enabled = !isPreparingApk) {
                    scope.launch {
                      isPreparingApk = true
                      val res = ApkShareHelper.prepareApkForSharing(context)
                      isPreparingApk = false
                      res
                        .onSuccess { uri ->
                          ApkShareHelper.launchApkShareChooser(
                            context = context,
                            apkUri = uri,
                            chooserTitle = strings.shareAppChooserTitle,
                          )
                        }
                        .onFailure { snackbarHostState.showSnackbar(strings.shareAppError) }
                    }
                  }
                  .padding(vertical = 10.dp)
                  .testTag("setting_share_app_apk"),
              verticalAlignment = Alignment.CenterVertically,
              horizontalArrangement = Arrangement.SpaceBetween,
            ) {
              Column(modifier = Modifier.weight(1f).padding(end = 12.dp)) {
                Text(
                  text = strings.shareAppTitle,
                  style = MaterialTheme.typography.bodyLarge,
                  fontWeight = FontWeight.Medium,
                )
                Spacer(modifier = Modifier.height(2.dp))
                Text(
                  text =
                    if (isPreparingApk) strings.shareAppPreparing
                    else strings.shareAppDesc,
                  style = MaterialTheme.typography.bodySmall,
                  color = MaterialTheme.colorScheme.onSurfaceVariant,
                )
                if (apkSizeLabel != null) {
                  Spacer(modifier = Modifier.height(2.dp))
                  Text(
                    text = "APK • $apkSizeLabel",
                    style =
                      MaterialTheme.typography.bodyMedium.copy(
                        fontFamily = JetBrainsMonoFontFamily
                      ),
                    color = MaterialTheme.colorScheme.primary,
                  )
                }
              }
              if (isPreparingApk) {
                CircularProgressIndicator(
                  modifier = Modifier.size(22.dp),
                  strokeWidth = 2.5.dp,
                )
              } else {
                Icon(
                  imageVector = Icons.Filled.Share,
                  contentDescription = strings.shareAppTitle,
                  tint = MaterialTheme.colorScheme.primary,
                )
              }
            }
          }
        }
      }
    }
  }

  // Active Settings Dialogs
  when (activeDialog) {
    ActiveSettingsDialog.TRAVEL_MODE ->
      RadioChoiceDialog(
        title = strings.travelModeLabel,
        options = TravelMode.entries.map { it to strings.travelModeText(it) },
        selectedOption = settings.travelMode,
        onConfirm = { choice -> viewModel.updateSettings { it.copy(travelMode = choice) } },
        onDismiss = { activeDialog = null },
      )
    ActiveSettingsDialog.MAP_SOURCE ->
      RadioChoiceDialog(
        title = strings.mapSourceLabel,
        options = MapSource.entries.map { it to strings.mapSourceText(it) },
        selectedOption = settings.mapSource,
        onConfirm = { choice -> viewModel.updateSettings { it.copy(mapSource = choice) } },
        onDismiss = { activeDialog = null },
      )
    ActiveSettingsDialog.MAP_TYPE ->
      RadioChoiceDialog(
        title = strings.mapTypeLabel,
        options = MapType.entries.map { it to strings.mapTypeText(it) },
        selectedOption = settings.mapType,
        onConfirm = { choice -> viewModel.updateSettings { it.copy(mapType = choice) } },
        onDismiss = { activeDialog = null },
      )
    ActiveSettingsDialog.DISTANCE_UNIT ->
      RadioChoiceDialog(
        title = strings.distanceUnitLabel,
        options = DistanceUnit.entries.map { it to strings.distanceUnitText(it) },
        selectedOption = settings.distanceUnit,
        onConfirm = { choice -> viewModel.updateSettings { it.copy(distanceUnit = choice) } },
        onDismiss = { activeDialog = null },
      )
    ActiveSettingsDialog.DEFAULT_SPEED ->
      NumericInputDialog(
        title = strings.defaultSpeedLabel,
        unitLabel = strings.unitKmh,
        initialValue = settings.targetSpeedKmh,
        allowDecimals = false,
        onConfirm = { v -> viewModel.updateSettings { it.copy(targetSpeedKmh = v) } },
        onDismiss = { activeDialog = null },
      )
    ActiveSettingsDialog.SPEED_RANGE ->
      SpeedRangeDialog(
        title = strings.speedRangeLabel,
        initialMinKmh = settings.variableSpeedMinKmh,
        initialMaxKmh = settings.variableSpeedMaxKmh,
        onConfirm = { minKmh, maxKmh ->
          viewModel.updateSettings {
            it.copy(variableSpeedMinKmh = minKmh, variableSpeedMaxKmh = maxKmh)
          }
        },
        onDismiss = { activeDialog = null },
      )
    ActiveSettingsDialog.UPDATE_DELAY ->
      NumericInputDialog(
        title = strings.updateDelayLabel,
        unitLabel = strings.unitSeconds,
        initialValue = settings.updateDelaySeconds,
        allowDecimals = true,
        onConfirm = { v -> viewModel.updateSettings { it.copy(updateDelaySeconds = v) } },
        onDismiss = { activeDialog = null },
      )
    ActiveSettingsDialog.FLUCTUATE_STANDING ->
      NumericInputDialog(
        title = strings.fluctuateStandingLabel,
        unitLabel = strings.unitMeters,
        initialValue = settings.fluctuateStandingMeters,
        allowDecimals = true,
        onConfirm = { v -> viewModel.updateSettings { it.copy(fluctuateStandingMeters = v) } },
        onDismiss = { activeDialog = null },
      )
    ActiveSettingsDialog.ACCURACY ->
      NumericInputDialog(
        title = strings.accuracyLabel,
        unitLabel = strings.unitMeters,
        initialValue = settings.accuracyMeters,
        allowDecimals = true,
        onConfirm = { v -> viewModel.updateSettings { it.copy(accuracyMeters = v) } },
        onDismiss = { activeDialog = null },
      )
    ActiveSettingsDialog.ORS_API_KEY ->
      TextInputDialog(
        title = strings.orsApiKeyLabel,
        label = strings.orsApiKeyLabel,
        initialValue = settings.orsApiKey,
        onConfirm = { v -> viewModel.updateSettings { it.copy(orsApiKey = v) } },
        onDismiss = { activeDialog = null },
      )
    ActiveSettingsDialog.GOOGLE_MAPS_API_KEY ->
      TextInputDialog(
        title = strings.googleMapsApiKeyLabel,
        label = strings.googleMapsApiKeyLabel,
        initialValue = settings.googleMapsApiKey,
        onConfirm = { v -> viewModel.updateSettings { it.copy(googleMapsApiKey = v) } },
        onDismiss = { activeDialog = null },
      )
    null -> Unit
  }
}

@Composable
private fun SettingsSectionCard(
  title: String,
  content: @Composable () -> Unit,
) {
  val style = LocalGhostRouteStyle.current
  Column {
    Text(
      text = title,
      style = MaterialTheme.typography.titleSmall,
      fontWeight = FontWeight.Bold,
      color = MaterialTheme.colorScheme.primary,
      modifier = Modifier.padding(start = 4.dp, bottom = 6.dp),
    )
    Surface(
      modifier = Modifier.fillMaxWidth(),
      shape = RoundedCornerShape(style.cardCornerRadius),
      color = MaterialTheme.colorScheme.surface,
      tonalElevation = 2.dp,
      border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline.copy(alpha = 0.35f)),
    ) {
      Column(modifier = Modifier.padding(14.dp)) { content() }
    }
  }
}

@Composable
private fun SettingsSwitchRow(
  title: String,
  subtitle: String,
  checked: Boolean,
  testTag: String,
  onCheckedChange: (Boolean) -> Unit,
) {
  Row(
    modifier =
      Modifier.fillMaxWidth()
        .clickable { onCheckedChange(!checked) }
        .padding(vertical = 8.dp)
        .testTag(testTag),
    verticalAlignment = Alignment.CenterVertically,
    horizontalArrangement = Arrangement.SpaceBetween,
  ) {
    Column(modifier = Modifier.weight(1f).padding(end = 12.dp)) {
      Text(text = title, style = MaterialTheme.typography.bodyLarge, fontWeight = FontWeight.Medium)
      Spacer(modifier = Modifier.height(2.dp))
      Text(
        text = subtitle,
        style = MaterialTheme.typography.bodySmall,
        color = MaterialTheme.colorScheme.onSurfaceVariant,
      )
    }
    Switch(checked = checked, onCheckedChange = onCheckedChange)
  }
}

@Composable
private fun SettingsValueRow(
  title: String,
  value: String,
  subtitle: String? = null,
  testTag: String,
  onClick: () -> Unit,
) {
  Row(
    modifier =
      Modifier.fillMaxWidth()
        .clickable(onClick = onClick)
        .padding(vertical = 10.dp)
        .testTag(testTag),
    verticalAlignment = Alignment.CenterVertically,
    horizontalArrangement = Arrangement.SpaceBetween,
  ) {
    Column(modifier = Modifier.weight(1f).padding(end = 12.dp)) {
      Text(text = title, style = MaterialTheme.typography.bodyLarge, fontWeight = FontWeight.Medium)
      if (!subtitle.isNullOrBlank()) {
        Spacer(modifier = Modifier.height(2.dp))
        Text(
          text = subtitle,
          style = MaterialTheme.typography.bodySmall,
          color = MaterialTheme.colorScheme.onSurfaceVariant,
        )
      }
      Spacer(modifier = Modifier.height(2.dp))
      Text(
        text = value,
        style = MaterialTheme.typography.bodyMedium,
        color = MaterialTheme.colorScheme.primary,
      )
    }
  }
}

@Composable
private fun SettingsDivider() {
  HorizontalDivider(
    modifier = Modifier.padding(vertical = 4.dp),
    color = MaterialTheme.colorScheme.outline.copy(alpha = 0.25f),
  )
}
