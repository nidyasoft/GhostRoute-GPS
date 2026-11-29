package com.example.ui.screens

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
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.layout.widthIn
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.filled.CheckCircle
import androidx.compose.material.icons.filled.ContentCopy
import androidx.compose.material.icons.filled.Key
import androidx.compose.material.icons.filled.Lock
import androidx.compose.material.icons.filled.Refresh
import androidx.compose.material.icons.filled.VerifiedUser
import androidx.compose.material3.Button
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.FilledTonalButton
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Scaffold
import androidx.compose.material3.SnackbarHost
import androidx.compose.material3.SnackbarHostState
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TopAppBar
import androidx.compose.material3.minimumInteractiveComponentSize
import androidx.compose.runtime.Composable
import androidx.compose.runtime.CompositionLocalProvider
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalClipboardManager
import androidx.compose.ui.platform.LocalLayoutDirection
import androidx.compose.ui.platform.testTag
import androidx.compose.ui.text.AnnotatedString
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.LayoutDirection
import androidx.compose.ui.unit.dp
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import com.example.ui.SimulationViewModel
import com.example.ui.theme.JetBrainsMonoFontFamily
import com.example.ui.theme.LocalGhostRouteStyle
import java.text.DateFormat
import java.util.Date
import kotlinx.coroutines.launch

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun RegistrationScreen(
  viewModel: SimulationViewModel,
  onNavigateBack: () -> Unit,
) {
  val style = LocalGhostRouteStyle.current
  val strings = style.strings
  val regState by viewModel.registrationState.collectAsStateWithLifecycle()
  val clipboardManager = LocalClipboardManager.current
  val snackbarHostState = remember { SnackbarHostState() }
  val scope = rememberCoroutineScope()

  var activationInput by remember { mutableStateOf("") }
  var showInvalidError by remember { mutableStateOf(false) }

  Scaffold(
    snackbarHost = { SnackbarHost(hostState = snackbarHostState) },
    topBar = {
      TopAppBar(
        title = { Text(strings.registrationTitle) },
        navigationIcon = {
          IconButton(
            onClick = onNavigateBack,
            modifier =
              Modifier.minimumInteractiveComponentSize().testTag("registration_back_button"),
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
        contentPadding = PaddingValues(horizontal = 16.dp, vertical = 14.dp),
        verticalArrangement = Arrangement.spacedBy(14.dp),
      ) {
        // Status Hero Card
        item {
          val isActivated = regState.isActivated
          val containerColor =
            if (isActivated) MaterialTheme.colorScheme.primaryContainer
            else MaterialTheme.colorScheme.secondaryContainer
          val contentColor =
            if (isActivated) MaterialTheme.colorScheme.onPrimaryContainer
            else MaterialTheme.colorScheme.onSecondaryContainer

          Surface(
            modifier = Modifier.fillMaxWidth().testTag("registration_status_card"),
            shape = RoundedCornerShape(style.cardCornerRadius),
            color = containerColor,
            border =
              BorderStroke(
                1.dp,
                (if (isActivated) MaterialTheme.colorScheme.primary
                  else MaterialTheme.colorScheme.outline)
                  .copy(alpha = 0.55f),
              ),
          ) {
            Row(
              modifier = Modifier.fillMaxWidth().padding(16.dp),
              verticalAlignment = Alignment.CenterVertically,
              horizontalArrangement = Arrangement.spacedBy(14.dp),
            ) {
              Icon(
                imageVector =
                  if (isActivated) Icons.Filled.VerifiedUser else Icons.Filled.Lock,
                contentDescription = null,
                tint =
                  if (isActivated) MaterialTheme.colorScheme.primary
                  else MaterialTheme.colorScheme.secondary,
                modifier = Modifier.size(34.dp),
              )
              Column(modifier = Modifier.weight(1f)) {
                Text(
                  text =
                    if (isActivated) strings.registrationStatusActivated
                    else strings.registrationStatusUnregistered,
                  style = MaterialTheme.typography.titleMedium,
                  fontWeight = FontWeight.Bold,
                  color = contentColor,
                )
                Spacer(modifier = Modifier.height(4.dp))
                Text(
                  text =
                    if (isActivated) {
                      regState.activatedAt?.let { ts ->
                        val formatted = DateFormat.getDateTimeInstance().format(Date(ts))
                        "${strings.registrationSettingDescActivated} • $formatted"
                      } ?: strings.registrationSettingDescActivated
                    } else {
                      strings.registrationGateMessage
                    },
                  style = MaterialTheme.typography.bodySmall,
                  color = contentColor.copy(alpha = 0.88f),
                )
              }
            }
          }
        }

        // Step 1: Device Key + Random Numeric Challenge
        item {
          Surface(
            modifier = Modifier.fillMaxWidth(),
            shape = RoundedCornerShape(style.cardCornerRadius),
            color = MaterialTheme.colorScheme.surface,
            tonalElevation = 2.dp,
            border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline.copy(alpha = 0.35f)),
          ) {
            Column(modifier = Modifier.padding(16.dp)) {
              Text(
                text = strings.registrationStep1Title,
                style = MaterialTheme.typography.titleSmall,
                fontWeight = FontWeight.Bold,
                color = MaterialTheme.colorScheme.primary,
              )
              Spacer(modifier = Modifier.height(4.dp))
              Text(
                text = strings.registrationStep1Desc,
                style = MaterialTheme.typography.bodySmall,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
              )
              Spacer(modifier = Modifier.height(12.dp))

              // Breakdown: Device Key & Random Digits
              Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.spacedBy(10.dp),
              ) {
                Surface(
                  modifier = Modifier.weight(1f),
                  shape = RoundedCornerShape(10.dp),
                  color = MaterialTheme.colorScheme.surfaceVariant.copy(alpha = 0.6f),
                ) {
                  Column(modifier = Modifier.padding(10.dp)) {
                    Text(
                      text = strings.deviceKeyLabel,
                      style = MaterialTheme.typography.labelSmall,
                      color = MaterialTheme.colorScheme.onSurfaceVariant,
                    )
                    Spacer(modifier = Modifier.height(2.dp))
                    CompositionLocalProvider(LocalLayoutDirection provides LayoutDirection.Ltr) {
                      Text(
                        text = regState.deviceKey.ifBlank { "--------" },
                        style =
                          MaterialTheme.typography.titleSmall.copy(
                            fontFamily = JetBrainsMonoFontFamily,
                            fontWeight = FontWeight.Bold,
                          ),
                        modifier = Modifier.testTag("registration_device_key_text"),
                      )
                    }
                  }
                }
                Surface(
                  modifier = Modifier.weight(1f),
                  shape = RoundedCornerShape(10.dp),
                  color = MaterialTheme.colorScheme.surfaceVariant.copy(alpha = 0.6f),
                ) {
                  Column(modifier = Modifier.padding(10.dp)) {
                    Text(
                      text = strings.randomChallengeLabel,
                      style = MaterialTheme.typography.labelSmall,
                      color = MaterialTheme.colorScheme.onSurfaceVariant,
                    )
                    Spacer(modifier = Modifier.height(2.dp))
                    CompositionLocalProvider(LocalLayoutDirection provides LayoutDirection.Ltr) {
                      Text(
                        text = regState.randomChallenge.ifBlank { "----------" },
                        style =
                          MaterialTheme.typography.titleSmall.copy(
                            fontFamily = JetBrainsMonoFontFamily,
                            fontWeight = FontWeight.Bold,
                          ),
                        modifier = Modifier.testTag("registration_challenge_text"),
                      )
                    }
                  }
                }
              }

              Spacer(modifier = Modifier.height(12.dp))

              // Combined Request Code Box
              Surface(
                modifier = Modifier.fillMaxWidth(),
                shape = RoundedCornerShape(12.dp),
                color = MaterialTheme.colorScheme.primary.copy(alpha = 0.1f),
                border = BorderStroke(1.dp, MaterialTheme.colorScheme.primary.copy(alpha = 0.45f)),
              ) {
                Column(modifier = Modifier.padding(12.dp)) {
                  Text(
                    text = strings.requestCodeLabel,
                    style = MaterialTheme.typography.labelSmall,
                    color = MaterialTheme.colorScheme.primary,
                    fontWeight = FontWeight.SemiBold,
                  )
                  Spacer(modifier = Modifier.height(4.dp))
                  CompositionLocalProvider(LocalLayoutDirection provides LayoutDirection.Ltr) {
                    Text(
                      text = regState.requestCode.ifBlank { "GR---------" },
                      style =
                        MaterialTheme.typography.titleMedium.copy(
                          fontFamily = JetBrainsMonoFontFamily,
                          fontWeight = FontWeight.Bold,
                        ),
                      color = MaterialTheme.colorScheme.onSurface,
                      modifier = Modifier.testTag("registration_request_code_text"),
                    )
                  }
                }
              }

              Spacer(modifier = Modifier.height(12.dp))

              Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.spacedBy(10.dp),
              ) {
                FilledTonalButton(
                  onClick = {
                    if (regState.requestCode.isNotBlank()) {
                      clipboardManager.setText(AnnotatedString(regState.requestCode))
                      scope.launch { snackbarHostState.showSnackbar(strings.codeCopiedMessage) }
                    }
                  },
                  enabled = regState.requestCode.isNotBlank(),
                  modifier =
                    Modifier.weight(1f)
                      .minimumInteractiveComponentSize()
                      .testTag("registration_copy_request_button"),
                ) {
                  Icon(
                    imageVector = Icons.Filled.ContentCopy,
                    contentDescription = null,
                    modifier = Modifier.size(18.dp),
                  )
                  Spacer(modifier = Modifier.width(6.dp))
                  Text(strings.copyCode)
                }

                if (!regState.isActivated) {
                  OutlinedButton(
                    onClick = {
                      showInvalidError = false
                      viewModel.regenerateChallenge()
                    },
                    modifier =
                      Modifier.weight(1f)
                        .minimumInteractiveComponentSize()
                        .testTag("registration_regenerate_button"),
                  ) {
                    Icon(
                      imageVector = Icons.Filled.Refresh,
                      contentDescription = null,
                      modifier = Modifier.size(18.dp),
                    )
                    Spacer(modifier = Modifier.width(6.dp))
                    Text(strings.regenerateNumbers)
                  }
                }
              }
            }
          }
        }

        // Step 2: Activation Code Entry or Confirmed State
        item {
          Surface(
            modifier = Modifier.fillMaxWidth(),
            shape = RoundedCornerShape(style.cardCornerRadius),
            color = MaterialTheme.colorScheme.surface,
            tonalElevation = 2.dp,
            border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline.copy(alpha = 0.35f)),
          ) {
            Column(modifier = Modifier.padding(16.dp)) {
              Text(
                text = strings.registrationStep2Title,
                style = MaterialTheme.typography.titleSmall,
                fontWeight = FontWeight.Bold,
                color = MaterialTheme.colorScheme.primary,
              )
              Spacer(modifier = Modifier.height(4.dp))
              Text(
                text = strings.registrationStep2Desc,
                style = MaterialTheme.typography.bodySmall,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
              )
              Spacer(modifier = Modifier.height(12.dp))

              if (regState.isActivated) {
                Surface(
                  modifier = Modifier.fillMaxWidth(),
                  shape = RoundedCornerShape(12.dp),
                  color = MaterialTheme.colorScheme.primary.copy(alpha = 0.12f),
                ) {
                  Row(
                    modifier = Modifier.padding(12.dp),
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.spacedBy(10.dp),
                  ) {
                    Icon(
                      imageVector = Icons.Filled.CheckCircle,
                      contentDescription = null,
                      tint = MaterialTheme.colorScheme.primary,
                    )
                    CompositionLocalProvider(LocalLayoutDirection provides LayoutDirection.Ltr) {
                      Text(
                        text = regState.activationCodeMasked,
                        style =
                          MaterialTheme.typography.titleMedium.copy(
                            fontFamily = JetBrainsMonoFontFamily,
                            fontWeight = FontWeight.Bold,
                          ),
                        color = MaterialTheme.colorScheme.primary,
                        modifier = Modifier.testTag("registration_activated_code_text"),
                      )
                    }
                  }
                }
                Spacer(modifier = Modifier.height(14.dp))
                Button(
                  onClick = onNavigateBack,
                  modifier =
                    Modifier.fillMaxWidth()
                      .minimumInteractiveComponentSize()
                      .testTag("registration_done_button"),
                ) {
                  Text(strings.registrationDoneButton)
                }
              } else {
                CompositionLocalProvider(LocalLayoutDirection provides LayoutDirection.Ltr) {
                  OutlinedTextField(
                    value = activationInput,
                    onValueChange = { raw ->
                      activationInput = raw.uppercase()
                      showInvalidError = false
                    },
                    label = { Text(strings.activationCodeLabel) },
                    placeholder = {
                      Text(
                        text = strings.activationCodeHint,
                        fontFamily = JetBrainsMonoFontFamily,
                      )
                    },
                    leadingIcon = {
                      Icon(imageVector = Icons.Filled.Key, contentDescription = null)
                    },
                    singleLine = true,
                    isError = showInvalidError,
                    textStyle =
                      MaterialTheme.typography.titleMedium.copy(
                        fontFamily = JetBrainsMonoFontFamily,
                        fontWeight = FontWeight.SemiBold,
                      ),
                    modifier = Modifier.fillMaxWidth().testTag("registration_activation_input"),
                  )
                }

                if (showInvalidError) {
                  Spacer(modifier = Modifier.height(6.dp))
                  Text(
                    text = strings.activationInvalidMessage,
                    style = MaterialTheme.typography.bodySmall,
                    color = MaterialTheme.colorScheme.error,
                    modifier = Modifier.testTag("registration_error_text"),
                  )
                }

                HorizontalDivider(
                  modifier = Modifier.padding(vertical = 12.dp),
                  color = MaterialTheme.colorScheme.outline.copy(alpha = 0.25f),
                )

                Button(
                  onClick = {
                    scope.launch {
                      val ok = viewModel.activateApp(activationInput)
                      if (ok) {
                        showInvalidError = false
                        snackbarHostState.showSnackbar(strings.activationSuccessMessage)
                      } else {
                        showInvalidError = true
                      }
                    }
                  },
                  enabled = activationInput.isNotBlank(),
                  modifier =
                    Modifier.fillMaxWidth()
                      .minimumInteractiveComponentSize()
                      .testTag("registration_activate_button"),
                ) {
                  Text(strings.activateButton)
                }
              }
            }
          }
        }
      }
    }
  }
}
