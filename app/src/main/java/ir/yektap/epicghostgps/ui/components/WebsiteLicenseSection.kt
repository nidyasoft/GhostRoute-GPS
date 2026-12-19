package ir.yektap.epicghostgps.ui.components

import android.content.ClipData
import android.content.ClipboardManager
import android.content.Context
import android.content.Intent
import android.net.Uri
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.OpenInNew
import androidx.compose.material.icons.filled.AllInclusive
import androidx.compose.material.icons.filled.ContentCopy
import androidx.compose.material.icons.filled.PhonelinkErase
import androidx.compose.material.icons.filled.Refresh
import androidx.compose.material.icons.filled.Shield
import androidx.compose.material.icons.filled.Verified
import androidx.compose.material.icons.filled.WarningAmber
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.LinearProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.minimumInteractiveComponentSize
import androidx.compose.runtime.Composable
import androidx.compose.runtime.CompositionLocalProvider
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableLongStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.platform.LocalLayoutDirection
import androidx.compose.ui.platform.testTag
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.LayoutDirection
import androidx.compose.ui.unit.dp
import ir.yektap.epicghostgps.billing.ChannelConfig
import ir.yektap.epicghostgps.billing.EntitlementState
import ir.yektap.epicghostgps.billing.EntitlementTier
import ir.yektap.epicghostgps.billing.JalaliDateFormatter
import ir.yektap.epicghostgps.i18n.formatTomanFallback
import ir.yektap.epicghostgps.i18n.planTitle
import ir.yektap.epicghostgps.model.AppLanguage
import ir.yektap.epicghostgps.ui.theme.JetBrainsMonoFontFamily
import ir.yektap.epicghostgps.ui.theme.LocalGhostRouteStyle
import ir.yektap.epicghostgps.ui.theme.LocalResponsiveMetrics
import ir.yektap.epicghostgps.ui.theme.StatusErrorColor
import ir.yektap.epicghostgps.ui.theme.StatusMovingColor
import ir.yektap.epicghostgps.ui.theme.StatusWaitingColor
import kotlinx.coroutines.delay

@Composable
fun WebsiteLicenseSection(
  context: Context,
  language: AppLanguage,
  entitlement: EntitlementState,
  deviceId: String,
  licenseKeyInput: String,
  onLicenseKeyChange: (String) -> Unit,
  busy: Boolean,
  onActivateClick: () -> Unit,
  onRefreshClick: () -> Unit,
  onUnbindConfirm: () -> Unit,
  onShowMessage: (String) -> Unit,
) {
  val style = LocalGhostRouteStyle.current
  val metrics = LocalResponsiveMetrics.current
  val strings = style.strings

  var showUnbindDialog by remember { mutableStateOf(false) }
  var nowMs by remember { mutableLongStateOf(System.currentTimeMillis()) }

  // Live countdown ticker updating once per minute (low battery overhead)
  LaunchedEffect(entitlement.expiresAtEpochMs, entitlement.hasProAccess) {
    while (true) {
      nowMs = System.currentTimeMillis()
      delay(60_000L)
    }
  }

  val isLifetime = entitlement.tier == EntitlementTier.LIFETIME && !entitlement.isRevoked
  val isExpiringSoon = entitlement.isExpiringSoon(nowMs)
  val borderColor =
    when {
      entitlement.isRevoked || entitlement.isClockTampered -> StatusErrorColor
      isExpiringSoon -> StatusWaitingColor
      entitlement.hasProAccess -> StatusMovingColor.copy(alpha = 0.65f)
      else -> MaterialTheme.colorScheme.outline.copy(alpha = 0.4f)
    }

  // Revocation / Clock Tamper alert card
  if (entitlement.isRevoked || entitlement.isClockTampered) {
    Surface(
      modifier = Modifier.fillMaxWidth().testTag("website_security_alert_card"),
      shape = RoundedCornerShape(style.cardCornerRadius),
      color = StatusErrorColor.copy(alpha = 0.14f),
      border = BorderStroke(1.5.dp, StatusErrorColor),
    ) {
      Row(
        modifier = Modifier.padding(metrics.cardPadding),
        verticalAlignment = Alignment.CenterVertically,
        horizontalArrangement = Arrangement.spacedBy(10.dp),
      ) {
        Icon(
          imageVector = Icons.Filled.WarningAmber,
          contentDescription = null,
          tint = StatusErrorColor,
        )
        Text(
          text =
            if (entitlement.isRevoked) strings.websiteRevokedAlert
            else strings.websiteClockTamperAlert,
          style = MaterialTheme.typography.bodySmall,
          fontWeight = FontWeight.SemiBold,
          color = StatusErrorColor,
        )
      }
    }
  }

  // 72h Expiring Soon Warning Banner
  if (isExpiringSoon) {
    Surface(
      modifier = Modifier.fillMaxWidth().testTag("website_expiring_soon_banner"),
      shape = RoundedCornerShape(style.cardCornerRadius),
      color = StatusWaitingColor.copy(alpha = 0.16f),
      border = BorderStroke(1.dp, StatusWaitingColor),
    ) {
      Column(
        modifier = Modifier.padding(metrics.cardPadding),
        verticalArrangement = Arrangement.spacedBy(8.dp),
      ) {
        Row(
          verticalAlignment = Alignment.CenterVertically,
          horizontalArrangement = Arrangement.spacedBy(8.dp),
        ) {
          Icon(
            imageVector = Icons.Filled.WarningAmber,
            contentDescription = null,
            tint = StatusWaitingColor,
          )
          Text(
            text = strings.websiteExpiringSoonBanner,
            style = MaterialTheme.typography.bodySmall,
            fontWeight = FontWeight.SemiBold,
            color = MaterialTheme.colorScheme.onSurface,
          )
        }
        Button(
          onClick = { openMyAccountLicenses(context) },
          colors = ButtonDefaults.buttonColors(containerColor = StatusWaitingColor),
          modifier = Modifier.fillMaxWidth().minimumInteractiveComponentSize(),
        ) {
          Icon(
            imageVector = Icons.AutoMirrored.Filled.OpenInNew,
            contentDescription = null,
            modifier = Modifier.size(16.dp),
          )
          Text("  ${strings.websiteManageAccountButton}")
        }
      }
    }
  }

  // Active License Countdown / Lifetime Detail Card
  if (entitlement.hasProAccess || !entitlement.licenseKeyMasked.isNullOrBlank()) {
    Surface(
      modifier = Modifier.fillMaxWidth().testTag("website_active_license_card"),
      shape = RoundedCornerShape(style.cardCornerRadius),
      color = MaterialTheme.colorScheme.surface,
      tonalElevation = 3.dp,
      border = BorderStroke(1.5.dp, borderColor),
    ) {
      Column(
        modifier = Modifier.padding(metrics.cardPadding),
        verticalArrangement = Arrangement.spacedBy(10.dp),
      ) {
        Row(
          modifier = Modifier.fillMaxWidth(),
          verticalAlignment = Alignment.CenterVertically,
          horizontalArrangement = Arrangement.SpaceBetween,
        ) {
          Row(
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.spacedBy(8.dp),
            modifier = Modifier.weight(1f),
          ) {
            Icon(
              imageVector = if (isLifetime) Icons.Filled.AllInclusive else Icons.Filled.Verified,
              contentDescription = null,
              tint = if (isExpiringSoon) StatusWaitingColor else StatusMovingColor,
            )
            Text(
              text =
                if (isLifetime) strings.websiteLifetimeBadge
                else strings.websiteRemainingLabel,
              style = MaterialTheme.typography.titleSmall,
              fontWeight = FontWeight.Bold,
            )
          }
          if (entitlement.elmTokenVerified) {
            Surface(
              shape = RoundedCornerShape(6.dp),
              color = StatusMovingColor.copy(alpha = 0.16f),
            ) {
              Row(
                modifier = Modifier.padding(horizontal = 6.dp, vertical = 3.dp),
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.spacedBy(4.dp),
              ) {
                Icon(
                  imageVector = Icons.Filled.Shield,
                  contentDescription = null,
                  tint = StatusMovingColor,
                  modifier = Modifier.size(12.dp),
                )
                Text(
                  text = strings.websiteEd25519VerifiedBadge,
                  style = MaterialTheme.typography.labelSmall,
                  color = StatusMovingColor,
                  fontWeight = FontWeight.Bold,
                )
              }
            }
          }
        }

        if (!isLifetime && entitlement.expiresAtEpochMs > 0L) {
          val remainingMs = entitlement.remainingMillis(nowMs)
          val remainingLabel = JalaliDateFormatter.formatRemainingDaysHours(remainingMs, language)
          Text(
            text = remainingLabel,
            style =
              MaterialTheme.typography.headlineSmall.copy(
                fontFamily = JetBrainsMonoFontFamily,
                fontWeight = FontWeight.Bold,
              ),
            color = if (isExpiringSoon) StatusWaitingColor else MaterialTheme.colorScheme.primary,
          )
          LinearProgressIndicator(
            progress = { entitlement.progressFraction(nowMs) },
            modifier = Modifier.fillMaxWidth().height(7.dp).clip(RoundedCornerShape(4.dp)),
            color = if (isExpiringSoon) StatusWaitingColor else StatusMovingColor,
            trackColor = MaterialTheme.colorScheme.surfaceVariant,
          )
          Column(verticalArrangement = Arrangement.spacedBy(2.dp)) {
            Text(
              text = strings.websiteExpiryDateLabel,
              style = MaterialTheme.typography.labelSmall,
              color = MaterialTheme.colorScheme.onSurfaceVariant,
            )
            Text(
              text = JalaliDateFormatter.formatFullExpiryDateTime(entitlement.expiresAtEpochMs, language),
              style = MaterialTheme.typography.bodyMedium,
              fontWeight = FontWeight.SemiBold,
            )
          }
        }

        if (entitlement.activatedAtEpochMs > 0L) {
          Text(
            text =
              "${strings.websiteActivatedAtLabel}: ${
                JalaliDateFormatter.formatShortJalaliDate(entitlement.activatedAtEpochMs, language)
              }",
            style = MaterialTheme.typography.bodySmall,
            color = MaterialTheme.colorScheme.onSurfaceVariant,
          )
        }

        if (!entitlement.licenseKeyMasked.isNullOrBlank()) {
          CompositionLocalProvider(LocalLayoutDirection provides LayoutDirection.Ltr) {
            Text(
              text = entitlement.licenseKeyMasked.orEmpty(),
              style =
                MaterialTheme.typography.labelMedium.copy(
                  fontFamily = JetBrainsMonoFontFamily,
                  fontWeight = FontWeight.Bold,
                ),
              color = MaterialTheme.colorScheme.onSurfaceVariant,
            )
          }
        }

        // Actions: Refresh + Unbind (stacked vertically on narrow phones!)
        if (metrics.stackDualButtons) {
          Column(
            modifier = Modifier.fillMaxWidth(),
            verticalArrangement = Arrangement.spacedBy(8.dp),
          ) {
            RefreshStatusButton(
              label = strings.websiteRefreshStatusButton,
              busy = busy,
              onClick = onRefreshClick,
              modifier = Modifier.fillMaxWidth(),
            )
            OutlinedButton(
              onClick = { showUnbindDialog = true },
              enabled = !busy,
              modifier =
                Modifier.fillMaxWidth()
                  .minimumInteractiveComponentSize()
                  .testTag("website_unbind_button"),
            ) {
              Icon(
                imageVector = Icons.Filled.PhonelinkErase,
                contentDescription = null,
                modifier = Modifier.size(16.dp),
              )
              Text("  ${strings.websiteUnbindDeviceButton}")
            }
          }
        } else {
          Row(
            modifier = Modifier.fillMaxWidth(),
            horizontalArrangement = Arrangement.spacedBy(8.dp),
          ) {
            RefreshStatusButton(
              label = strings.websiteRefreshStatusButton,
              busy = busy,
              onClick = onRefreshClick,
              modifier = Modifier.weight(1f),
            )
            OutlinedButton(
              onClick = { showUnbindDialog = true },
              enabled = !busy,
              modifier =
                Modifier.weight(1f)
                  .minimumInteractiveComponentSize()
                  .testTag("website_unbind_button"),
            ) {
              Icon(
                imageVector = Icons.Filled.PhonelinkErase,
                contentDescription = null,
                modifier = Modifier.size(16.dp),
              )
              Text("  ${strings.websiteUnbindDeviceButton}")
            }
          }
        }
      }
    }
  }

  // Activation Input + Device ID Card
  Surface(
    modifier = Modifier.fillMaxWidth().testTag("website_elm_card"),
    shape = RoundedCornerShape(style.cardCornerRadius),
    color = MaterialTheme.colorScheme.surface,
    tonalElevation = 2.dp,
    border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline.copy(alpha = 0.4f)),
  ) {
    Column(
      modifier = Modifier.padding(metrics.cardPadding),
      verticalArrangement = Arrangement.spacedBy(10.dp),
    ) {
      Text(
        text = strings.websiteChannelTitle,
        style = MaterialTheme.typography.titleMedium,
        fontWeight = FontWeight.Bold,
        color = MaterialTheme.colorScheme.primary,
      )
      Text(strings.websiteChannelBody, style = MaterialTheme.typography.bodySmall)

      Surface(
        modifier = Modifier.fillMaxWidth(),
        shape = RoundedCornerShape(10.dp),
        color = MaterialTheme.colorScheme.surfaceVariant.copy(alpha = 0.65f),
      ) {
        Row(
          modifier = Modifier.fillMaxWidth().padding(start = 10.dp, top = 4.dp, bottom = 4.dp),
          verticalAlignment = Alignment.CenterVertically,
          horizontalArrangement = Arrangement.SpaceBetween,
        ) {
          Column(modifier = Modifier.weight(1f)) {
            Text(
              text = strings.websiteDeviceIdLabel,
              style = MaterialTheme.typography.labelSmall,
              color = MaterialTheme.colorScheme.onSurfaceVariant,
            )
            CompositionLocalProvider(LocalLayoutDirection provides LayoutDirection.Ltr) {
              Text(
                text = deviceId,
                style =
                  MaterialTheme.typography.labelMedium.copy(
                    fontFamily = JetBrainsMonoFontFamily,
                    fontWeight = FontWeight.Bold,
                  ),
                color = MaterialTheme.colorScheme.onSurface,
              )
            }
          }
          IconButton(
            onClick = {
              val cm = context.getSystemService(Context.CLIPBOARD_SERVICE) as ClipboardManager
              cm.setPrimaryClip(ClipData.newPlainText("Epic Ghost GPS Device ID", deviceId))
              onShowMessage(strings.websiteDeviceIdCopiedMessage)
            },
            modifier =
              Modifier.minimumInteractiveComponentSize().testTag("website_copy_device_id_button"),
          ) {
            Icon(
              imageVector = Icons.Filled.ContentCopy,
              contentDescription = strings.websiteCopyDeviceIdButton,
              tint = MaterialTheme.colorScheme.primary,
              modifier = Modifier.size(18.dp),
            )
          }
        }
      }

      CompositionLocalProvider(LocalLayoutDirection provides LayoutDirection.Ltr) {
        OutlinedTextField(
          value = licenseKeyInput,
          onValueChange = onLicenseKeyChange,
          label = { Text(strings.websiteLicenseKeyLabel) },
          placeholder = { Text(strings.websiteLicenseKeyHint) },
          singleLine = true,
          modifier = Modifier.fillMaxWidth().testTag("website_license_key_input"),
        )
      }

      if (metrics.stackDualButtons) {
        Column(
          modifier = Modifier.fillMaxWidth(),
          verticalArrangement = Arrangement.spacedBy(8.dp),
        ) {
          Button(
            onClick = onActivateClick,
            enabled = !busy && licenseKeyInput.isNotBlank(),
            modifier =
              Modifier.fillMaxWidth()
                .minimumInteractiveComponentSize()
                .testTag("website_activate_button"),
          ) {
            if (busy) CircularProgressIndicator(modifier = Modifier.size(18.dp), strokeWidth = 2.dp)
            else Text(strings.websiteActivateButton)
          }
          RefreshStatusButton(
            label = strings.websiteTrialButton,
            busy = busy,
            onClick = onRefreshClick,
            modifier = Modifier.fillMaxWidth().testTag("website_trial_button"),
          )
        }
      } else {
        Row(
          modifier = Modifier.fillMaxWidth(),
          horizontalArrangement = Arrangement.spacedBy(8.dp),
        ) {
          Button(
            onClick = onActivateClick,
            enabled = !busy && licenseKeyInput.isNotBlank(),
            modifier =
              Modifier.weight(1f)
                .minimumInteractiveComponentSize()
                .testTag("website_activate_button"),
          ) {
            if (busy) CircularProgressIndicator(modifier = Modifier.size(18.dp), strokeWidth = 2.dp)
            else Text(strings.websiteActivateButton)
          }
          RefreshStatusButton(
            label = strings.websiteTrialButton,
            busy = busy,
            onClick = onRefreshClick,
            modifier = Modifier.weight(1f).testTag("website_trial_button"),
          )
        }
      }

      OutlinedButton(
        onClick = { openMyAccountLicenses(context) },
        modifier =
          Modifier.fillMaxWidth()
            .minimumInteractiveComponentSize()
            .testTag("website_open_store_button"),
      ) {
        Icon(
          imageVector = Icons.AutoMirrored.Filled.OpenInNew,
          contentDescription = null,
          modifier = Modifier.size(16.dp),
        )
        Text("  ${strings.websiteManageAccountButton}")
      }
    }
  }

  // Canonical 4 Plans Reference Card
  Surface(
    modifier = Modifier.fillMaxWidth(),
    shape = RoundedCornerShape(style.cardCornerRadius),
    color = MaterialTheme.colorScheme.surface,
    tonalElevation = 1.dp,
    border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline.copy(alpha = 0.3f)),
  ) {
    Column(
      modifier = Modifier.padding(metrics.cardPadding),
      verticalArrangement = Arrangement.spacedBy(8.dp),
    ) {
      Text(
        text = strings.websitePlansReferenceTitle,
        style = MaterialTheme.typography.titleSmall,
        fontWeight = FontWeight.Bold,
        color = MaterialTheme.colorScheme.primary,
      )
      entitlement.availablePlans.forEach { plan ->
        Row(
          modifier = Modifier.fillMaxWidth(),
          verticalAlignment = Alignment.CenterVertically,
          horizontalArrangement = Arrangement.SpaceBetween,
        ) {
          Column(modifier = Modifier.weight(1f).padding(end = 8.dp)) {
            Text(
              text = strings.planTitle(plan.skuId),
              style = MaterialTheme.typography.bodyMedium,
              fontWeight = if (plan.isRecommended) FontWeight.Bold else FontWeight.Medium,
            )
            Text(
              text =
                if (language == AppLanguage.FA) "${plan.maxDevices} دستگاه • کش آفلاین ${plan.offlineGraceDays} روزه"
                else "${plan.maxDevices} device(s) • ${plan.offlineGraceDays}d offline grace",
              style = MaterialTheme.typography.labelSmall,
              color = MaterialTheme.colorScheme.onSurfaceVariant,
            )
          }
          Text(
            text = formatTomanFallback(plan.defaultPriceToman, language),
            style =
              MaterialTheme.typography.labelLarge.copy(
                fontFamily = JetBrainsMonoFontFamily,
                fontWeight = FontWeight.Bold,
              ),
            color = MaterialTheme.colorScheme.primary,
          )
        }
        Spacer(modifier = Modifier.height(2.dp))
      }
    }
  }

  if (showUnbindDialog) {
    AlertDialog(
      onDismissRequest = { showUnbindDialog = false },
      title = { Text(strings.websiteUnbindConfirmTitle) },
      text = { Text(strings.websiteUnbindConfirmBody) },
      confirmButton = {
        Button(
          onClick = {
            showUnbindDialog = false
            onUnbindConfirm()
          },
          colors = ButtonDefaults.buttonColors(containerColor = StatusErrorColor),
        ) {
          Text(strings.websiteUnbindDeviceButton)
        }
      },
      dismissButton = {
        TextButton(onClick = { showUnbindDialog = false }) { Text(strings.cancel) }
      },
    )
  }
}

@Composable
private fun RefreshStatusButton(
  label: String,
  busy: Boolean,
  onClick: () -> Unit,
  modifier: Modifier = Modifier,
) {
  OutlinedButton(
    onClick = onClick,
    enabled = !busy,
    modifier = modifier.minimumInteractiveComponentSize(),
  ) {
    Icon(
      imageVector = Icons.Filled.Refresh,
      contentDescription = null,
      modifier = Modifier.size(16.dp),
    )
    Text("  $label")
  }
}

private fun openMyAccountLicenses(context: Context) {
  val intent =
    Intent(Intent.ACTION_VIEW, Uri.parse(ChannelConfig.MY_ACCOUNT_LICENSES_URL)).apply {
      addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
    }
  runCatching { context.startActivity(intent) }
}
