package ir.yektap.epicghostgps.ui.components

import androidx.compose.animation.AnimatedVisibility
import androidx.compose.animation.core.Spring
import androidx.compose.animation.core.spring
import androidx.compose.animation.fadeIn
import androidx.compose.animation.fadeOut
import androidx.compose.animation.slideInVertically
import androidx.compose.animation.slideOutVertically
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.widthIn
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.ExpandLess
import androidx.compose.material.icons.filled.ExpandMore
import androidx.compose.material.icons.filled.Pause
import androidx.compose.material.icons.filled.PlayArrow
import androidx.compose.material.icons.filled.Speed
import androidx.compose.material.icons.filled.Stop
import androidx.compose.material.icons.filled.Timer
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.LinearProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Slider
import androidx.compose.material3.SliderDefaults
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.minimumInteractiveComponentSize
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.platform.testTag
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import ir.yektap.epicghostgps.i18n.formatDistance
import ir.yektap.epicghostgps.i18n.formatSpeed
import ir.yektap.epicghostgps.i18n.statusText
import ir.yektap.epicghostgps.model.SimulationMode
import ir.yektap.epicghostgps.model.SimulationSettings
import ir.yektap.epicghostgps.model.SimulationState
import ir.yektap.epicghostgps.model.SimulationStatus
import ir.yektap.epicghostgps.ui.theme.JetBrainsMonoFontFamily
import ir.yektap.epicghostgps.ui.theme.LocalGhostRouteStyle
import ir.yektap.epicghostgps.ui.theme.LocalResponsiveMetrics
import ir.yektap.epicghostgps.ui.theme.PinEndRed
import ir.yektap.epicghostgps.ui.theme.StatusErrorColor
import ir.yektap.epicghostgps.ui.theme.StatusMovingColor
import ir.yektap.epicghostgps.ui.theme.StatusPausedColor
import ir.yektap.epicghostgps.ui.theme.StatusWaitingColor
import java.util.Locale
import kotlin.math.roundToInt

@Composable
fun SimulationHud(
  visible: Boolean,
  simulationState: SimulationState,
  settings: SimulationSettings,
  onTogglePause: () -> Unit,
  onStop: () -> Unit,
  onTargetSpeedChange: (Float) -> Unit,
  modifier: Modifier = Modifier,
) {
  val style = LocalGhostRouteStyle.current
  val metrics = LocalResponsiveMetrics.current
  val strings = style.strings
  var detailsExpanded by remember(metrics.compactHudByDefault) {
    mutableStateOf(!metrics.compactHudByDefault)
  }

  AnimatedVisibility(
    visible = visible,
    enter =
      slideInVertically(
        animationSpec = spring(stiffness = Spring.StiffnessMediumLow),
        initialOffsetY = { it },
      ) + fadeIn(),
    exit = slideOutVertically(targetOffsetY = { it }) + fadeOut(),
    modifier = modifier,
  ) {
    Surface(
      modifier = Modifier.fillMaxWidth().widthIn(max = 560.dp).testTag("simulation_hud_card"),
      shape = RoundedCornerShape(style.cardCornerRadius),
      color = MaterialTheme.colorScheme.surface.copy(alpha = style.hudAlpha),
      tonalElevation = 8.dp,
      shadowElevation = 12.dp,
      border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline.copy(alpha = 0.5f)),
    ) {
      Column(
        modifier = Modifier.padding(horizontal = 16.dp, vertical = 12.dp),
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
            horizontalArrangement = Arrangement.spacedBy(8.dp),
          ) {
            val dotColor =
              when (simulationState.status) {
                SimulationStatus.MOVING -> StatusMovingColor
                SimulationStatus.WAITING -> StatusWaitingColor
                SimulationStatus.PAUSED -> StatusPausedColor
                SimulationStatus.ERROR -> StatusErrorColor
                else -> MaterialTheme.colorScheme.primary
              }
            Box(modifier = Modifier.size(10.dp).clip(CircleShape).background(dotColor))
            Column {
              Text(
                text = strings.statusText(simulationState.status),
                style = MaterialTheme.typography.titleSmall,
                fontWeight = FontWeight.Bold,
                color = MaterialTheme.colorScheme.onSurface,
              )
              val modeLabel =
                when (simulationState.currentMode) {
                  SimulationMode.ROUTE -> strings.modeRoute
                  SimulationMode.SINGLE_POINT -> strings.modeSinglePoint
                  SimulationMode.JOYSTICK -> strings.modeJoystick
                  SimulationMode.GPX -> strings.modeGpx
                }
              Text(
                text =
                  "$modeLabel • ${
                    String.format(
                      Locale.US,
                      "%.5f, %.5f",
                      simulationState.currentLat,
                      simulationState.currentLng,
                    )
                  }",
                style = MaterialTheme.typography.labelSmall.copy(fontFamily = JetBrainsMonoFontFamily),
                color = MaterialTheme.colorScheme.onSurfaceVariant,
              )
            }
          }

          Row(
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.spacedBy(4.dp),
          ) {
            if (simulationState.freeSessionRemainingSeconds != null) {
              val sec = simulationState.freeSessionRemainingSeconds.coerceAtLeast(0)
              val timerText = String.format(Locale.US, "%d:%02d", sec / 60, sec % 60)
              Surface(
                shape = RoundedCornerShape(8.dp),
                color = MaterialTheme.colorScheme.secondaryContainer,
                modifier = Modifier.testTag("hud_free_timer_badge"),
              ) {
                Text(
                  text = "${strings.freeTimerBadgePrefix} • $timerText",
                  style =
                    MaterialTheme.typography.labelSmall.copy(
                      fontFamily = JetBrainsMonoFontFamily,
                      fontWeight = FontWeight.Bold,
                    ),
                  color = MaterialTheme.colorScheme.onSecondaryContainer,
                  modifier = Modifier.padding(horizontal = 8.dp, vertical = 4.dp),
                )
              }
            }

            if (simulationState.waitingRemainingSeconds != null) {
              Surface(
                shape = RoundedCornerShape(8.dp),
                color = StatusWaitingColor.copy(alpha = 0.18f),
              ) {
                Row(
                  modifier = Modifier.padding(horizontal = 8.dp, vertical = 4.dp),
                  verticalAlignment = Alignment.CenterVertically,
                  horizontalArrangement = Arrangement.spacedBy(4.dp),
                ) {
                  Icon(
                    imageVector = Icons.Filled.Timer,
                    contentDescription = strings.stopCountdownLabel,
                    tint = StatusWaitingColor,
                    modifier = Modifier.size(14.dp),
                  )
                  Text(
                    text = "${simulationState.waitingRemainingSeconds}${strings.unitSeconds}",
                    style =
                      MaterialTheme.typography.labelMedium.copy(
                        fontFamily = JetBrainsMonoFontFamily,
                        fontWeight = FontWeight.Bold,
                      ),
                    color = StatusWaitingColor,
                  )
                }
              }
            }

            IconButton(
              onClick = onTogglePause,
              modifier = Modifier.minimumInteractiveComponentSize().testTag("hud_pause_resume_button"),
            ) {
              Icon(
                imageVector =
                  if (simulationState.isPaused) Icons.Filled.PlayArrow else Icons.Filled.Pause,
                contentDescription =
                  if (simulationState.isPaused) strings.toolResume else strings.toolPause,
                tint = MaterialTheme.colorScheme.primary,
              )
            }
            IconButton(
              onClick = onStop,
              modifier = Modifier.minimumInteractiveComponentSize().testTag("hud_stop_button"),
            ) {
              Icon(
                imageVector = Icons.Filled.Stop,
                contentDescription = strings.toolStop,
                tint = PinEndRed,
              )
            }
            if (metrics.compactHudByDefault) {
              IconButton(
                onClick = { detailsExpanded = !detailsExpanded },
                modifier =
                  Modifier.minimumInteractiveComponentSize().testTag("hud_expand_toggle_button"),
              ) {
                Icon(
                  imageVector =
                    if (detailsExpanded) Icons.Filled.ExpandMore else Icons.Filled.ExpandLess,
                  contentDescription =
                    if (detailsExpanded) strings.hudDetailsCollapseLabel
                    else strings.hudDetailsExpandLabel,
                  tint = MaterialTheme.colorScheme.onSurfaceVariant,
                )
              }
            }
          }
        }

        if (
          simulationState.currentMode == SimulationMode.ROUTE ||
            simulationState.currentMode == SimulationMode.GPX
        ) {
          LinearProgressIndicator(
            progress = { (simulationState.progressPercent / 100f).coerceIn(0f, 1f) },
            modifier = Modifier.fillMaxWidth().height(6.dp).clip(CircleShape),
            color = MaterialTheme.colorScheme.primary,
            trackColor = MaterialTheme.colorScheme.surfaceVariant,
          )
        }

        AnimatedVisibility(visible = detailsExpanded || !metrics.compactHudByDefault) {
          Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
            Row(
              modifier = Modifier.fillMaxWidth(),
              horizontalArrangement = Arrangement.SpaceBetween,
            ) {
              HudMetricItem(
                label = strings.speedLabel,
                value = formatSpeed(simulationState.currentSpeedKmh, settings.distanceUnit, strings),
              )
              HudMetricItem(
                label = strings.progressLabel,
                value = "${simulationState.progressPercent.roundToInt()}%",
              )
              HudMetricItem(
                label = strings.traveledLabel,
                value =
                  formatDistance(
                    simulationState.traveledDistanceMeters,
                    settings.distanceUnit,
                    strings,
                  ),
              )
              HudMetricItem(
                label = strings.remainingLabel,
                value =
                  formatDistance(
                    simulationState.remainingDistanceMeters,
                    settings.distanceUnit,
                    strings,
                  ),
              )
            }

            if (simulationState.currentMode != SimulationMode.SINGLE_POINT) {
              Row(
            modifier = Modifier.fillMaxWidth(),
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.spacedBy(8.dp),
          ) {
            Icon(
              imageVector = Icons.Filled.Speed,
              contentDescription = strings.targetSpeedLabel,
              tint = MaterialTheme.colorScheme.primary,
              modifier = Modifier.size(18.dp),
            )
            if (settings.variableSpeedEnabled) {
              Surface(
                shape = RoundedCornerShape(8.dp),
                color = MaterialTheme.colorScheme.primaryContainer,
              ) {
                Text(
                  text = strings.variableSpeedActiveBadge,
                  style = MaterialTheme.typography.labelSmall,
                  fontWeight = FontWeight.Bold,
                  color = MaterialTheme.colorScheme.primary,
                  modifier = Modifier.padding(horizontal = 8.dp, vertical = 4.dp),
                )
              }
              Spacer(modifier = Modifier.weight(1f))
              Text(
                text =
                  "${settings.variableSpeedMinKmh.toInt()}–${settings.variableSpeedMaxKmh.toInt()} ${strings.unitKmh}",
                style =
                  MaterialTheme.typography.labelMedium.copy(
                    fontFamily = JetBrainsMonoFontFamily,
                    fontSize = 12.sp,
                  ),
                color = MaterialTheme.colorScheme.onSurface,
              )
            } else {
              Slider(
                value = settings.targetSpeedKmh.coerceIn(2f, 160f),
                onValueChange = onTargetSpeedChange,
                valueRange = 2f..160f,
                modifier = Modifier.weight(1f).testTag("hud_speed_slider"),
                colors =
                  SliderDefaults.colors(
                    thumbColor = MaterialTheme.colorScheme.primary,
                    activeTrackColor = MaterialTheme.colorScheme.primary,
                  ),
              )
              Text(
                text = formatSpeed(settings.targetSpeedKmh, settings.distanceUnit, strings),
                style =
                  MaterialTheme.typography.labelMedium.copy(
                    fontFamily = JetBrainsMonoFontFamily,
                    fontSize = 12.sp,
                  ),
                color = MaterialTheme.colorScheme.onSurface,
              )
            }
              }
            }
          }
        }
      }
    }
  }
}

@Composable
private fun HudMetricItem(label: String, value: String) {
  Column(horizontalAlignment = Alignment.Start) {
    Text(
      text = label,
      style = MaterialTheme.typography.labelSmall,
      color = MaterialTheme.colorScheme.onSurfaceVariant,
    )
    Spacer(modifier = Modifier.height(2.dp))
    Text(
      text = value,
      style =
        MaterialTheme.typography.labelLarge.copy(
          fontFamily = JetBrainsMonoFontFamily,
          fontWeight = FontWeight.Bold,
        ),
      color = MaterialTheme.colorScheme.onSurface,
    )
  }
}
