package ir.yektap.epicghostgps.ui.components

import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.ExperimentalLayoutApi
import androidx.compose.foundation.layout.FlowRow
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.DeleteOutline
import androidx.compose.material.icons.filled.DeveloperMode
import androidx.compose.material.icons.filled.HelpOutline
import androidx.compose.material.icons.filled.LocationOn
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Button
import androidx.compose.material3.FilterChip
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.RadioButton
import androidx.compose.material3.RangeSlider
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.minimumInteractiveComponentSize
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.testTag
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.unit.dp
import ir.yektap.epicghostgps.model.PointType
import ir.yektap.epicghostgps.model.RoutePoint
import ir.yektap.epicghostgps.ui.theme.JetBrainsMonoFontFamily
import ir.yektap.epicghostgps.ui.theme.LocalGhostRouteStyle
import ir.yektap.epicghostgps.ui.theme.PinEndRed
import ir.yektap.epicghostgps.ui.theme.StatusErrorColor
import java.util.Locale

@OptIn(ExperimentalLayoutApi::class)
@Composable
fun WaypointEditorDialog(
  point: RoutePoint,
  onSaveDwell: (Int) -> Unit,
  onRemove: () -> Unit,
  onDismiss: () -> Unit,
) {
  val strings = LocalGhostRouteStyle.current.strings
  var dwellText by remember(point.id) { mutableStateOf(point.dwellSeconds.toString()) }

  val roleTitle =
    when (point.type) {
      PointType.START -> strings.waypointTypeStart
      PointType.WAYPOINT -> strings.waypointTypeMiddle
      PointType.END -> strings.waypointTypeEnd
    }

  AlertDialog(
    onDismissRequest = onDismiss,
    title = {
      Text(
        text = "${strings.waypointEditorTitle} • #${point.order + 1}",
        style = MaterialTheme.typography.titleMedium,
      )
    },
    text = {
      Column(verticalArrangement = Arrangement.spacedBy(10.dp)) {
        Text(
          text =
            "$roleTitle (${String.format(Locale.US, "%.5f, %.5f", point.latitude, point.longitude)})",
          style = MaterialTheme.typography.bodySmall.copy(fontFamily = JetBrainsMonoFontFamily),
          color = MaterialTheme.colorScheme.onSurfaceVariant,
        )
        OutlinedTextField(
          value = dwellText,
          onValueChange = { input -> dwellText = input.filter { it.isDigit() } },
          label = { Text(strings.dwellSecondsLabel) },
          supportingText = { Text(strings.dwellSecondsHelper) },
          singleLine = true,
          keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
          modifier = Modifier.fillMaxWidth().testTag("waypoint_dwell_input"),
        )
        FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
          listOf(0, 5, 15, 30, 60).forEach { preset ->
            FilterChip(
              selected = dwellText.toIntOrNull() == preset,
              onClick = { dwellText = preset.toString() },
              label = { Text("${preset}${strings.unitSeconds}") },
            )
          }
        }
        OutlinedButton(
          onClick = {
            onRemove()
            onDismiss()
          },
          modifier = Modifier.fillMaxWidth().testTag("waypoint_remove_button"),
        ) {
          Icon(
            imageVector = Icons.Filled.DeleteOutline,
            contentDescription = strings.removeWaypoint,
            tint = PinEndRed,
          )
          Text(
            text = "  ${strings.removeWaypoint}",
            color = PinEndRed,
          )
        }
      }
    },
    dismissButton = {
      TextButton(
        onClick = onDismiss,
        modifier = Modifier.minimumInteractiveComponentSize().testTag("dialog_cancel_button"),
      ) {
        Text(strings.cancel)
      }
    },
    confirmButton = {
      TextButton(
        onClick = {
          onSaveDwell(dwellText.toIntOrNull() ?: 0)
          onDismiss()
        },
        modifier = Modifier.minimumInteractiveComponentSize().testTag("dialog_ok_button"),
      ) {
        Text(
          text = strings.ok,
          color = MaterialTheme.colorScheme.primary,
          fontWeight = FontWeight.Bold,
        )
      }
    },
  )
}

@Composable
fun SaveRouteDialog(
  defaultName: String,
  onConfirmSave: (String) -> Unit,
  onDismiss: () -> Unit,
) {
  val strings = LocalGhostRouteStyle.current.strings
  var routeName by remember { mutableStateOf(defaultName) }

  AlertDialog(
    onDismissRequest = onDismiss,
    title = { Text(strings.saveRouteTitle) },
    text = {
      OutlinedTextField(
        value = routeName,
        onValueChange = { routeName = it },
        label = { Text(strings.routeNameHint) },
        singleLine = true,
        modifier = Modifier.fillMaxWidth().testTag("save_route_name_input"),
      )
    },
    dismissButton = {
      TextButton(
        onClick = onDismiss,
        modifier = Modifier.minimumInteractiveComponentSize().testTag("save_route_cancel_button"),
      ) {
        Text(strings.cancel)
      }
    },
    confirmButton = {
      TextButton(
        onClick = {
          onConfirmSave(routeName)
          onDismiss()
        },
        modifier = Modifier.minimumInteractiveComponentSize().testTag("save_route_ok_button"),
      ) {
        Text(
          text = strings.ok,
          color = MaterialTheme.colorScheme.primary,
          fontWeight = FontWeight.Bold,
        )
      }
    },
  )
}

@Composable
fun MockLocationRequiredDialog(
  detail: String?,
  onOpenDeveloperOptions: () -> Unit,
  onDismiss: () -> Unit,
) {
  val strings = LocalGhostRouteStyle.current.strings
  AlertDialog(
    onDismissRequest = onDismiss,
    icon = {
      Icon(
        imageVector = Icons.Filled.DeveloperMode,
        contentDescription = strings.mockNotSelectedTitle,
        tint = StatusErrorColor,
      )
    },
    title = { Text(strings.mockNotSelectedTitle) },
    text = {
      Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
        Text(strings.mockNotSelectedBody, style = MaterialTheme.typography.bodyMedium)
        if (!detail.isNullOrBlank()) {
          Text(
            text = detail,
            style = MaterialTheme.typography.bodySmall.copy(fontFamily = JetBrainsMonoFontFamily),
            color = MaterialTheme.colorScheme.onSurfaceVariant,
          )
        }
      }
    },
    dismissButton = {
      TextButton(
        onClick = onDismiss,
        modifier = Modifier.minimumInteractiveComponentSize().testTag("mock_dialog_cancel_button"),
      ) {
        Text(strings.cancel)
      }
    },
    confirmButton = {
      TextButton(
        onClick = {
          onOpenDeveloperOptions()
          onDismiss()
        },
        modifier =
          Modifier.minimumInteractiveComponentSize()
            .testTag("mock_dialog_open_dev_options_button"),
      ) {
        Text(
          text = strings.openDeveloperOptions,
          color = MaterialTheme.colorScheme.primary,
          fontWeight = FontWeight.Bold,
        )
      }
    },
  )
}

@Composable
fun PrePlayHelpDialog(
  onOpenGuide: () -> Unit,
  onContinue: () -> Unit,
  onDismiss: () -> Unit,
) {
  val strings = LocalGhostRouteStyle.current.strings
  AlertDialog(
    onDismissRequest = onDismiss,
    icon = {
      Icon(
        imageVector = Icons.Filled.HelpOutline,
        contentDescription = strings.prePlayHelpTitle,
        tint = MaterialTheme.colorScheme.primary,
      )
    },
    title = { Text(strings.prePlayHelpTitle) },
    text = {
      Text(
        text = strings.prePlayHelpBody,
        style = MaterialTheme.typography.bodyMedium,
      )
    },
    dismissButton = {
      OutlinedButton(
        onClick = onOpenGuide,
        modifier = Modifier.minimumInteractiveComponentSize().testTag("preplay_open_guide_button"),
      ) {
        Text(strings.guideButton)
      }
    },
    confirmButton = {
      Button(
        onClick = onContinue,
        modifier = Modifier.minimumInteractiveComponentSize().testTag("preplay_continue_button"),
      ) {
        Text(strings.continueLabel)
      }
    },
  )
}

@Composable
fun ProminentLocationDisclosureDialog(
  onAgree: () -> Unit,
  onDismiss: () -> Unit,
) {
  val strings = LocalGhostRouteStyle.current.strings
  AlertDialog(
    onDismissRequest = onDismiss,
    icon = {
      Icon(
        imageVector = Icons.Filled.LocationOn,
        contentDescription = strings.locationDisclosureTitle,
        tint = MaterialTheme.colorScheme.primary,
      )
    },
    title = { Text(strings.locationDisclosureTitle) },
    text = {
      Text(
        text = strings.locationDisclosureBody,
        style = MaterialTheme.typography.bodyMedium,
      )
    },
    dismissButton = {
      TextButton(
        onClick = onDismiss,
        modifier = Modifier.minimumInteractiveComponentSize().testTag("disclosure_cancel_button"),
      ) {
        Text(strings.cancel)
      }
    },
    confirmButton = {
      Button(
        onClick = onAgree,
        modifier = Modifier.minimumInteractiveComponentSize().testTag("disclosure_accept_button"),
      ) {
        Text(strings.locationDisclosureAccept)
      }
    },
  )
}

@Composable
fun <T> RadioChoiceDialog(
  title: String,
  options: List<Pair<T, String>>,
  selectedOption: T,
  onConfirm: (T) -> Unit,
  onDismiss: () -> Unit,
) {
  val strings = LocalGhostRouteStyle.current.strings
  var currentSelection by remember(selectedOption) { mutableStateOf(selectedOption) }

  AlertDialog(
    onDismissRequest = onDismiss,
    title = { Text(title) },
    text = {
      Column {
        options.forEach { (value, label) ->
          Row(
            modifier =
              Modifier.fillMaxWidth()
                .clickable { currentSelection = value }
                .padding(vertical = 8.dp),
            verticalAlignment = Alignment.CenterVertically,
          ) {
            RadioButton(
              selected = currentSelection == value,
              onClick = { currentSelection = value },
            )
            Text(
              text = label,
              style = MaterialTheme.typography.bodyLarge,
              modifier = Modifier.padding(start = 8.dp),
            )
          }
        }
      }
    },
    dismissButton = {
      TextButton(
        onClick = onDismiss,
        modifier = Modifier.minimumInteractiveComponentSize().testTag("radio_dialog_cancel"),
      ) {
        Text(strings.cancel)
      }
    },
    confirmButton = {
      TextButton(
        onClick = {
          onConfirm(currentSelection)
          onDismiss()
        },
        modifier = Modifier.minimumInteractiveComponentSize().testTag("radio_dialog_ok"),
      ) {
        Text(
          text = strings.ok,
          color = MaterialTheme.colorScheme.primary,
          fontWeight = FontWeight.Bold,
        )
      }
    },
  )
}

@Composable
fun NumericInputDialog(
  title: String,
  unitLabel: String,
  initialValue: Float,
  allowDecimals: Boolean = true,
  onConfirm: (Float) -> Unit,
  onDismiss: () -> Unit,
) {
  val strings = LocalGhostRouteStyle.current.strings
  var textValue by
    remember(initialValue) {
      val formatted =
        if (allowDecimals) initialValue.toString() else initialValue.toInt().toString()
      mutableStateOf(formatted)
    }

  AlertDialog(
    onDismissRequest = onDismiss,
    title = { Text(title) },
    text = {
      OutlinedTextField(
        value = textValue,
        onValueChange = { raw ->
          textValue =
            if (allowDecimals) raw.filter { it.isDigit() || it == '.' }
            else raw.filter { it.isDigit() }
        },
        suffix = { Text(unitLabel) },
        singleLine = true,
        keyboardOptions =
          KeyboardOptions(
            keyboardType = if (allowDecimals) KeyboardType.Decimal else KeyboardType.Number
          ),
        modifier = Modifier.fillMaxWidth().testTag("numeric_dialog_input"),
      )
    },
    dismissButton = {
      TextButton(
        onClick = onDismiss,
        modifier = Modifier.minimumInteractiveComponentSize().testTag("numeric_dialog_cancel"),
      ) {
        Text(strings.cancel)
      }
    },
    confirmButton = {
      TextButton(
        onClick = {
          val parsed = textValue.toFloatOrNull()
          if (parsed != null) {
            onConfirm(parsed)
          }
          onDismiss()
        },
        modifier = Modifier.minimumInteractiveComponentSize().testTag("numeric_dialog_ok"),
      ) {
        Text(
          text = strings.ok,
          color = MaterialTheme.colorScheme.primary,
          fontWeight = FontWeight.Bold,
        )
      }
    },
  )
}

@Composable
fun TextInputDialog(
  title: String,
  label: String,
  initialValue: String,
  onConfirm: (String) -> Unit,
  onDismiss: () -> Unit,
) {
  val strings = LocalGhostRouteStyle.current.strings
  var textValue by remember(initialValue) { mutableStateOf(initialValue) }

  AlertDialog(
    onDismissRequest = onDismiss,
    title = { Text(title) },
    text = {
      OutlinedTextField(
        value = textValue,
        onValueChange = { textValue = it },
        label = { Text(label) },
        singleLine = true,
        modifier = Modifier.fillMaxWidth().testTag("text_dialog_input"),
      )
    },
    dismissButton = {
      TextButton(
        onClick = onDismiss,
        modifier = Modifier.minimumInteractiveComponentSize().testTag("text_dialog_cancel"),
      ) {
        Text(strings.cancel)
      }
    },
    confirmButton = {
      TextButton(
        onClick = {
          onConfirm(textValue.trim())
          onDismiss()
        },
        modifier = Modifier.minimumInteractiveComponentSize().testTag("text_dialog_ok"),
      ) {
        Text(
          text = strings.ok,
          color = MaterialTheme.colorScheme.primary,
          fontWeight = FontWeight.Bold,
        )
      }
    },
  )
}

@OptIn(ExperimentalLayoutApi::class)
@Composable
fun SpeedRangeDialog(
  title: String,
  initialMinKmh: Float,
  initialMaxKmh: Float,
  onConfirm: (minKmh: Float, maxKmh: Float) -> Unit,
  onDismiss: () -> Unit,
) {
  val strings = LocalGhostRouteStyle.current.strings
  var minText by remember(initialMinKmh) { mutableStateOf(initialMinKmh.toInt().toString()) }
  var maxText by remember(initialMaxKmh) { mutableStateOf(initialMaxKmh.toInt().toString()) }

  val currentMin = (minText.toFloatOrNull() ?: initialMinKmh).coerceIn(1f, 300f)
  val currentMax = (maxText.toFloatOrNull() ?: initialMaxKmh).coerceIn(currentMin, 300f)

  AlertDialog(
    onDismissRequest = onDismiss,
    title = { Text(title) },
    text = {
      Column(verticalArrangement = Arrangement.spacedBy(12.dp)) {
        RangeSlider(
          value =
            currentMin.coerceIn(1f, 200f)..currentMax.coerceIn(currentMin.coerceIn(1f, 200f), 200f),
          onValueChange = { range ->
            minText = range.start.toInt().coerceAtLeast(1).toString()
            maxText = range.endInclusive.toInt().coerceAtLeast(range.start.toInt()).toString()
          },
          valueRange = 1f..200f,
          modifier = Modifier.fillMaxWidth().testTag("speed_range_slider"),
        )

        Row(
          modifier = Modifier.fillMaxWidth(),
          horizontalArrangement = Arrangement.spacedBy(10.dp),
        ) {
          OutlinedTextField(
            value = minText,
            onValueChange = { raw -> minText = raw.filter { it.isDigit() } },
            label = { Text(strings.minSpeedLabel) },
            singleLine = true,
            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
            modifier = Modifier.weight(1f).testTag("speed_range_min_input"),
          )
          OutlinedTextField(
            value = maxText,
            onValueChange = { raw -> maxText = raw.filter { it.isDigit() } },
            label = { Text(strings.maxSpeedLabel) },
            singleLine = true,
            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
            modifier = Modifier.weight(1f).testTag("speed_range_max_input"),
          )
        }

        FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
          listOf(5 to 30, 20 to 60, 40 to 100, 5 to 150).forEach { (pMin, pMax) ->
            FilterChip(
              selected = currentMin.toInt() == pMin && currentMax.toInt() == pMax,
              onClick = {
                minText = pMin.toString()
                maxText = pMax.toString()
              },
              label = { Text("$pMin–$pMax ${strings.unitKmh}") },
            )
          }
        }
      }
    },
    dismissButton = {
      TextButton(
        onClick = onDismiss,
        modifier = Modifier.minimumInteractiveComponentSize().testTag("speed_range_cancel"),
      ) {
        Text(strings.cancel)
      }
    },
    confirmButton = {
      TextButton(
        onClick = {
          val parsedMin = (minText.toFloatOrNull() ?: initialMinKmh).coerceIn(1f, 300f)
          val parsedMax = (maxText.toFloatOrNull() ?: initialMaxKmh).coerceIn(1f, 300f)
          onConfirm(minOf(parsedMin, parsedMax), maxOf(parsedMin, parsedMax))
          onDismiss()
        },
        modifier = Modifier.minimumInteractiveComponentSize().testTag("speed_range_ok"),
      ) {
        Text(
          text = strings.ok,
          color = MaterialTheme.colorScheme.primary,
          fontWeight = FontWeight.Bold,
        )
      }
    },
  )
}
