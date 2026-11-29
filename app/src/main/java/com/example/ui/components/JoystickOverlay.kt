package com.example.ui.components

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.Canvas
import androidx.compose.foundation.gestures.detectDragGestures
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Close
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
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
import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.graphics.drawscope.Stroke
import androidx.compose.ui.input.pointer.pointerInput
import androidx.compose.ui.platform.testTag
import androidx.compose.ui.unit.dp
import com.example.ui.theme.LocalGhostRouteStyle
import kotlin.math.atan2
import kotlin.math.hypot

/**
 * In-app interactive GPS joystick steering control.
 * TODO: Future expansion can optionally bind a SYSTEM_ALERT_WINDOW service overlay
 * when the user explicitly opts into cross-app floating controls.
 */
@Composable
fun JoystickOverlayCard(
  onJoystickChanged: (active: Boolean, bearingDegrees: Float, throttle: Float) -> Unit,
  onClose: () -> Unit,
  modifier: Modifier = Modifier,
) {
  val style = LocalGhostRouteStyle.current
  val strings = style.strings
  val primaryColor = MaterialTheme.colorScheme.primary
  val outlineColor = MaterialTheme.colorScheme.outline

  var knobOffset by remember { mutableStateOf(Offset.Zero) }

  Surface(
    modifier = modifier.testTag("joystick_overlay_card"),
    shape = RoundedCornerShape(style.cardCornerRadius),
    color = MaterialTheme.colorScheme.surface.copy(alpha = style.hudAlpha),
    tonalElevation = 8.dp,
    shadowElevation = 10.dp,
    border = BorderStroke(1.dp, primaryColor.copy(alpha = 0.55f)),
  ) {
    Column(
      modifier = Modifier.padding(12.dp),
      horizontalAlignment = Alignment.CenterHorizontally,
      verticalArrangement = Arrangement.spacedBy(8.dp),
    ) {
      Row(
        verticalAlignment = Alignment.CenterVertically,
        horizontalArrangement = Arrangement.spacedBy(8.dp),
      ) {
        Text(
          text = strings.joystickTitle,
          style = MaterialTheme.typography.titleSmall,
          color = MaterialTheme.colorScheme.onSurface,
        )
        IconButton(
          onClick = {
            knobOffset = Offset.Zero
            onJoystickChanged(false, 0f, 0f)
            onClose()
          },
          modifier = Modifier.minimumInteractiveComponentSize().size(32.dp).testTag("joystick_close_button"),
        ) {
          Icon(
            imageVector = Icons.Filled.Close,
            contentDescription = strings.close,
            tint = MaterialTheme.colorScheme.onSurfaceVariant,
            modifier = Modifier.size(18.dp),
          )
        }
      }

      Canvas(
        modifier =
          Modifier.size(136.dp)
            .pointerInput(Unit) {
              val maxRadius = size.width * 0.36f
              detectDragGestures(
                onDragEnd = {
                  knobOffset = Offset.Zero
                  onJoystickChanged(false, 0f, 0f)
                },
                onDragCancel = {
                  knobOffset = Offset.Zero
                  onJoystickChanged(false, 0f, 0f)
                },
                onDrag = { change, dragAmount ->
                  change.consume()
                  val candidate = knobOffset + dragAmount
                  val dist = hypot(candidate.x, candidate.y)
                  val clamped =
                    if (dist > maxRadius && dist > 0f) {
                      candidate * (maxRadius / dist)
                    } else {
                      candidate
                    }
                  knobOffset = clamped

                  val clampedDist = hypot(clamped.x, clamped.y)
                  val throttle = (clampedDist / maxRadius).coerceIn(0f, 1f)
                  // Map screen up (-Y) to 0 deg North, right (+X) to 90 deg East
                  val angleRad = atan2(clamped.x.toDouble(), -clamped.y.toDouble())
                  val bearing = ((Math.toDegrees(angleRad) + 360.0) % 360.0).toFloat()
                  onJoystickChanged(true, bearing, throttle)
                },
              )
            }
            .testTag("joystick_pad_canvas")
      ) {
        val center = Offset(size.width / 2f, size.height / 2f)
        val outerRadius = size.minDimension * 0.44f
        val innerRadius = size.minDimension * 0.16f

        drawCircle(
          color = primaryColor.copy(alpha = 0.10f),
          radius = outerRadius,
          center = center,
        )
        drawCircle(
          color = outlineColor.copy(alpha = 0.65f),
          radius = outerRadius,
          center = center,
          style = Stroke(width = 2.dp.toPx()),
        )
        // Crosshairs
        drawLine(
          color = outlineColor.copy(alpha = 0.35f),
          start = Offset(center.x - outerRadius, center.y),
          end = Offset(center.x + outerRadius, center.y),
          strokeWidth = 1.dp.toPx(),
        )
        drawLine(
          color = outlineColor.copy(alpha = 0.35f),
          start = Offset(center.x, center.y - outerRadius),
          end = Offset(center.x, center.y + outerRadius),
          strokeWidth = 1.dp.toPx(),
        )

        val knobCenter = center + knobOffset
        drawCircle(
          color = primaryColor.copy(alpha = 0.28f),
          radius = innerRadius * 1.45f,
          center = knobCenter,
        )
        drawCircle(
          color = primaryColor,
          radius = innerRadius,
          center = knobCenter,
        )
      }

      Text(
        text = strings.joystickHint,
        style = MaterialTheme.typography.labelSmall,
        color = MaterialTheme.colorScheme.onSurfaceVariant,
      )
    }
  }
}
