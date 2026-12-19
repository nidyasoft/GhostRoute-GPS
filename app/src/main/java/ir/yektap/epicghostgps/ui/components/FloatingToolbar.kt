package ir.yektap.epicghostgps.ui.components

import androidx.compose.animation.animateColorAsState
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.Undo
import androidx.compose.material.icons.filled.AddLocationAlt
import androidx.compose.material.icons.filled.DeleteSweep
import androidx.compose.material.icons.filled.FitScreen
import androidx.compose.material.icons.filled.MyLocation
import androidx.compose.material.icons.filled.NearMe
import androidx.compose.material.icons.filled.PlayArrow
import androidx.compose.material.icons.filled.Settings
import androidx.compose.material.icons.filled.Stop
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.IconButtonDefaults
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Surface
import androidx.compose.material3.minimumInteractiveComponentSize
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.platform.testTag
import androidx.compose.ui.unit.dp
import ir.yektap.epicghostgps.model.MapInteractionMode
import ir.yektap.epicghostgps.ui.theme.LocalGhostRouteStyle
import ir.yektap.epicghostgps.ui.theme.PinEndRed

@Composable
fun FloatingMapToolbar(
  interactionMode: MapInteractionMode,
  isRunning: Boolean,
  hasPoints: Boolean,
  onSelectMode: () -> Unit,
  onAddPointMode: () -> Unit,
  onDeleteLast: () -> Unit,
  onMyLocation: () -> Unit,
  onFitRoute: () -> Unit,
  onClearRoute: () -> Unit,
  onOpenSettings: () -> Unit,
  onPlayStop: () -> Unit,
  modifier: Modifier = Modifier,
) {
  val style = LocalGhostRouteStyle.current
  val strings = style.strings
  val containerColor = MaterialTheme.colorScheme.surface.copy(alpha = style.hudAlpha)

  Column(
    modifier = modifier,
    verticalArrangement = Arrangement.spacedBy(10.dp),
    horizontalAlignment = Alignment.CenterHorizontally,
  ) {
    Surface(
      modifier = Modifier.weight(1f, fill = false),
      shape = RoundedCornerShape(style.cardCornerRadius),
      color = containerColor,
      tonalElevation = 6.dp,
      shadowElevation = 8.dp,
      border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline.copy(alpha = 0.45f)),
    ) {
      Column(
        modifier =
          Modifier.verticalScroll(rememberScrollState()).padding(vertical = 6.dp, horizontal = 4.dp),
        verticalArrangement = Arrangement.spacedBy(2.dp),
        horizontalAlignment = Alignment.CenterHorizontally,
      ) {
        ToolbarActionButton(
          icon = Icons.Filled.NearMe,
          contentDescription = strings.toolSelect,
          selected = interactionMode == MapInteractionMode.SELECT,
          testTag = "tool_select_button",
          onClick = onSelectMode,
        )
        ToolbarActionButton(
          icon = Icons.Filled.AddLocationAlt,
          contentDescription = strings.toolAddPoint,
          selected = interactionMode == MapInteractionMode.ADD_POINT,
          testTag = "tool_add_point_button",
          onClick = onAddPointMode,
        )
        ToolbarActionButton(
          icon = Icons.AutoMirrored.Filled.Undo,
          contentDescription = strings.toolDeleteLast,
          enabled = hasPoints,
          testTag = "tool_delete_last_button",
          onClick = onDeleteLast,
        )

        HorizontalDivider(
          modifier =
            Modifier.padding(horizontal = 8.dp, vertical = 2.dp).size(width = 24.dp, height = 1.dp),
          color = MaterialTheme.colorScheme.outline.copy(alpha = 0.4f),
        )

        ToolbarActionButton(
          icon = Icons.Filled.MyLocation,
          contentDescription = strings.toolMyLocation,
          testTag = "tool_my_location_button",
          onClick = onMyLocation,
        )
        ToolbarActionButton(
          icon = Icons.Filled.FitScreen,
          contentDescription = strings.toolFitRoute,
          enabled = hasPoints,
          testTag = "tool_fit_route_button",
          onClick = onFitRoute,
        )
        ToolbarActionButton(
          icon = Icons.Filled.DeleteSweep,
          contentDescription = strings.toolClearRoute,
          enabled = hasPoints,
          testTag = "tool_clear_route_button",
          onClick = onClearRoute,
        )

        HorizontalDivider(
          modifier =
            Modifier.padding(horizontal = 8.dp, vertical = 2.dp).size(width = 24.dp, height = 1.dp),
          color = MaterialTheme.colorScheme.outline.copy(alpha = 0.4f),
        )

        ToolbarActionButton(
          icon = Icons.Filled.Settings,
          contentDescription = strings.toolSettings,
          testTag = "tool_settings_button",
          onClick = onOpenSettings,
        )
      }
    }

    val playContainerColor by
      animateColorAsState(
        targetValue = if (isRunning) PinEndRed else MaterialTheme.colorScheme.primary,
        label = "playStopColor",
      )
    val playContentColor = if (isRunning) Color.White else MaterialTheme.colorScheme.onPrimary

    Surface(
      shape = RoundedCornerShape(style.cardCornerRadius),
      color = playContainerColor,
      shadowElevation = 10.dp,
    ) {
      IconButton(
        onClick = onPlayStop,
        modifier =
          Modifier.minimumInteractiveComponentSize().size(52.dp).testTag("tool_play_stop_button"),
        colors = IconButtonDefaults.iconButtonColors(contentColor = playContentColor),
      ) {
        Icon(
          imageVector = if (isRunning) Icons.Filled.Stop else Icons.Filled.PlayArrow,
          contentDescription = if (isRunning) strings.toolStop else strings.toolPlay,
          modifier = Modifier.size(28.dp),
        )
      }
    }
  }
}

@Composable
private fun ToolbarActionButton(
  icon: ImageVector,
  contentDescription: String,
  selected: Boolean = false,
  enabled: Boolean = true,
  testTag: String,
  onClick: () -> Unit,
) {
  val bgColor by
    animateColorAsState(
      targetValue =
        if (selected) MaterialTheme.colorScheme.primaryContainer else Color.Transparent,
      label = "toolSelectionBg",
    )
  val iconTint =
    when {
      !enabled -> MaterialTheme.colorScheme.onSurface.copy(alpha = 0.32f)
      selected -> MaterialTheme.colorScheme.primary
      else -> MaterialTheme.colorScheme.onSurface
    }

  Surface(
    shape = RoundedCornerShape(10.dp),
    color = bgColor,
  ) {
    IconButton(
      onClick = onClick,
      enabled = enabled,
      modifier = Modifier.minimumInteractiveComponentSize().size(48.dp).testTag(testTag),
    ) {
      Icon(
        imageVector = icon,
        contentDescription = contentDescription,
        tint = iconTint,
        modifier = Modifier.size(22.dp),
      )
    }
  }
}
