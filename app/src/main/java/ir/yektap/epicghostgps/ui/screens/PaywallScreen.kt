package ir.yektap.epicghostgps.ui.screens

import android.content.Intent
import android.net.Uri
import androidx.activity.compose.LocalActivityResultRegistryOwner
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.widthIn
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.automirrored.filled.OpenInNew
import androidx.compose.material.icons.filled.CheckCircle
import androidx.compose.material.icons.filled.CloudDone
import androidx.compose.material.icons.filled.Refresh
import androidx.compose.material.icons.filled.Store
import androidx.compose.material.icons.filled.Verified
import androidx.compose.material.icons.filled.WarningAmber
import androidx.compose.material3.Button
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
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
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.platform.testTag
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import ir.yektap.epicghostgps.billing.ChannelConfig
import ir.yektap.epicghostgps.billing.DistributionChannel
import ir.yektap.epicghostgps.billing.ElmWebsiteResult
import ir.yektap.epicghostgps.billing.StorePlan
import ir.yektap.epicghostgps.i18n.formatTomanFallback
import ir.yektap.epicghostgps.i18n.planTitle
import ir.yektap.epicghostgps.i18n.tierTitle
import ir.yektap.epicghostgps.ui.SimulationViewModel
import ir.yektap.epicghostgps.ui.theme.JetBrainsMonoFontFamily
import ir.yektap.epicghostgps.ui.theme.LocalGhostRouteStyle
import ir.yektap.epicghostgps.ui.theme.StatusMovingColor
import ir.yektap.epicghostgps.ui.theme.StatusWaitingColor
import kotlinx.coroutines.launch

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun PaywallScreen(
  viewModel: SimulationViewModel,
  onNavigateBack: () -> Unit,
) {
  val context = LocalContext.current
  val registryOwner = LocalActivityResultRegistryOwner.current
  val scope = rememberCoroutineScope()
  val style = LocalGhostRouteStyle.current
  val strings = style.strings

  val settings by viewModel.settings.collectAsStateWithLifecycle()
  val entitlement by viewModel.entitlementState.collectAsStateWithLifecycle()
  val snackbarHostState = remember { SnackbarHostState() }

  var licenseKeyInput by remember { mutableStateOf("") }
  var websiteBusy by remember { mutableStateOf(false) }
  val deviceId = remember(context) { viewModel.getDeviceFingerprint(context) }

  Scaffold(
    snackbarHost = { SnackbarHost(hostState = snackbarHostState) },
    topBar = {
      TopAppBar(
        title = { Text(strings.paywallTitle) },
        navigationIcon = {
          IconButton(
            onClick = onNavigateBack,
            modifier = Modifier.minimumInteractiveComponentSize().testTag("paywall_back_button"),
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
      Column(
        modifier =
          Modifier.fillMaxSize()
            .widthIn(max = 700.dp)
            .verticalScroll(rememberScrollState())
            .padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(14.dp),
      ) {
        // Active Entitlement Banner
        Surface(
          modifier = Modifier.fillMaxWidth().testTag("paywall_status_card"),
          shape = RoundedCornerShape(style.cardCornerRadius),
          color =
            if (entitlement.hasProAccess) StatusMovingColor.copy(alpha = 0.14f)
            else MaterialTheme.colorScheme.primaryContainer,
          border =
            BorderStroke(
              1.dp,
              if (entitlement.hasProAccess) StatusMovingColor.copy(alpha = 0.5f)
              else MaterialTheme.colorScheme.primary.copy(alpha = 0.45f),
            ),
        ) {
          Row(
            modifier = Modifier.padding(16.dp),
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.spacedBy(12.dp),
          ) {
            Icon(
              imageVector =
                if (entitlement.hasProAccess) Icons.Filled.Verified else Icons.Filled.Store,
              contentDescription = null,
              tint =
                if (entitlement.hasProAccess) StatusMovingColor
                else MaterialTheme.colorScheme.primary,
              modifier = Modifier.size(30.dp),
            )
            Column(modifier = Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(4.dp)) {
              Text(
                text = strings.tierTitle(entitlement.tier),
                style = MaterialTheme.typography.titleMedium,
                fontWeight = FontWeight.Bold,
              )
              Text(
                text =
                  if (entitlement.hasProAccess) strings.proPlanSubtitle
                  else strings.paywallFreeNotice,
                style = MaterialTheme.typography.bodySmall,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
              )
              if (entitlement.hasProAccess && entitlement.offlineGraceUntilMs > 0L) {
                Row(
                  verticalAlignment = Alignment.CenterVertically,
                  horizontalArrangement = Arrangement.spacedBy(6.dp),
                ) {
                  Icon(
                    imageVector = Icons.Filled.CloudDone,
                    contentDescription = null,
                    tint = MaterialTheme.colorScheme.primary,
                    modifier = Modifier.size(14.dp),
                  )
                  Text(
                    text = strings.offlineGraceActiveLabel,
                    style = MaterialTheme.typography.labelSmall,
                    color = MaterialTheme.colorScheme.primary,
                  )
                }
              }
            }
          }
        }

        // Pro Benefits Checklist
        Surface(
          modifier = Modifier.fillMaxWidth(),
          shape = RoundedCornerShape(style.cardCornerRadius),
          color = MaterialTheme.colorScheme.surface,
          tonalElevation = 2.dp,
          border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline.copy(alpha = 0.35f)),
        ) {
          Column(
            modifier = Modifier.padding(16.dp),
            verticalArrangement = Arrangement.spacedBy(8.dp),
          ) {
            Text(
              text = strings.paywallProBenefitsTitle,
              style = MaterialTheme.typography.titleSmall,
              fontWeight = FontWeight.Bold,
              color = MaterialTheme.colorScheme.primary,
            )
            listOf(
                strings.benefitMultiRoute,
                strings.benefitRoadSnap,
                strings.benefitGpxSaved,
                strings.benefitJoystick,
                strings.benefitMotionPro,
                strings.benefitUnlimitedTime,
              )
              .forEach { benefit ->
                Row(
                  verticalAlignment = Alignment.Top,
                  horizontalArrangement = Arrangement.spacedBy(8.dp),
                ) {
                  Icon(
                    imageVector = Icons.Filled.CheckCircle,
                    contentDescription = null,
                    tint = MaterialTheme.colorScheme.primary,
                    modifier = Modifier.size(18.dp).padding(top = 2.dp),
                  )
                  Text(
                    text = benefit,
                    style = MaterialTheme.typography.bodyMedium,
                    color = MaterialTheme.colorScheme.onSurface,
                  )
                }
              }
          }
        }

        // Channel-specific Purchase UI
        if (entitlement.channel == DistributionChannel.CAFE_BAZAAR) {
          if (!entitlement.bazaarInstalled) {
            Surface(
              modifier = Modifier.fillMaxWidth().testTag("bazaar_not_installed_card"),
              shape = RoundedCornerShape(style.cardCornerRadius),
              color = StatusWaitingColor.copy(alpha = 0.12f),
              border = BorderStroke(1.dp, StatusWaitingColor.copy(alpha = 0.5f)),
            ) {
              Column(
                modifier = Modifier.padding(14.dp),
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
                    text = strings.bazaarNotInstalledTitle,
                    style = MaterialTheme.typography.titleSmall,
                    fontWeight = FontWeight.Bold,
                  )
                }
                Text(strings.bazaarNotInstalledBody, style = MaterialTheme.typography.bodySmall)
                Button(
                  onClick = { viewModel.openBazaarInstall(context) },
                  modifier =
                    Modifier.minimumInteractiveComponentSize().testTag("install_bazaar_button"),
                ) {
                  Text(strings.installBazaarButton)
                }
              }
            }
          } else if (entitlement.bazaarLoginRequired) {
            Surface(
              modifier = Modifier.fillMaxWidth().testTag("bazaar_login_required_card"),
              shape = RoundedCornerShape(style.cardCornerRadius),
              color = StatusWaitingColor.copy(alpha = 0.12f),
              border = BorderStroke(1.dp, StatusWaitingColor.copy(alpha = 0.5f)),
            ) {
              Column(
                modifier = Modifier.padding(14.dp),
                verticalArrangement = Arrangement.spacedBy(8.dp),
              ) {
                Text(
                  text = strings.bazaarLoginRequiredTitle,
                  style = MaterialTheme.typography.titleSmall,
                  fontWeight = FontWeight.Bold,
                )
                Text(strings.bazaarLoginRequiredBody, style = MaterialTheme.typography.bodySmall)
                Button(
                  onClick = { viewModel.openBazaarLogin(context) },
                  modifier =
                    Modifier.minimumInteractiveComponentSize().testTag("bazaar_login_button"),
                ) {
                  Text(strings.bazaarLoginButton)
                }
              }
            }
          }

          entitlement.availablePlans.forEach { plan ->
            val isOwned = entitlement.hasProAccess && entitlement.activeSkuId == plan.skuId
            PlanCard(
              plan = plan,
              title = plan.liveTitle?.takeIf { it.isNotBlank() } ?: strings.planTitle(plan.skuId),
              priceLabel =
                plan.livePriceLabel?.takeIf { it.isNotBlank() }
                  ?: formatTomanFallback(plan.defaultPriceToman, settings.language),
              recommendedLabel = strings.planRecommendedBadge,
              buttonLabel = if (isOwned) strings.done else strings.planBuyButton,
              isOwned = isOwned,
              isBusy = entitlement.isBusy,
              onSelect = {
                val reg = registryOwner?.activityResultRegistry
                if (reg == null) {
                  scope.launch { snackbarHostState.showSnackbar("Activity result registry unavailable") }
                } else {
                  viewModel.launchBazaarPurchase(reg, plan) { success, errMsg ->
                    scope.launch {
                      if (success) {
                        snackbarHostState.showSnackbar(strings.purchaseSuccessMessage)
                      } else if (!errMsg.isNullOrBlank()) {
                        snackbarHostState.showSnackbar(errMsg)
                      }
                    }
                  }
                }
              },
            )
          }

          OutlinedButton(
            onClick = { viewModel.refreshBazaarEntitlements() },
            enabled = !entitlement.isBusy,
            shape = RoundedCornerShape(style.cardCornerRadius),
            modifier =
              Modifier.fillMaxWidth()
                .minimumInteractiveComponentSize()
                .testTag("restore_bazaar_purchases_button"),
          ) {
            if (entitlement.isBusy) {
              CircularProgressIndicator(modifier = Modifier.size(18.dp), strokeWidth = 2.dp)
            } else {
              Icon(
                imageVector = Icons.Filled.Refresh,
                contentDescription = null,
                modifier = Modifier.size(18.dp),
              )
            }
            Text("  ${strings.restorePurchasesButton}")
          }
        } else {
          // DIRECT_WEBSITE Channel (yektap.ir ELM scaffold — strict channel isolation)
          Surface(
            modifier = Modifier.fillMaxWidth().testTag("website_elm_card"),
            shape = RoundedCornerShape(style.cardCornerRadius),
            color = MaterialTheme.colorScheme.surface,
            tonalElevation = 2.dp,
            border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline.copy(alpha = 0.4f)),
          ) {
            Column(
              modifier = Modifier.padding(16.dp),
              verticalArrangement = Arrangement.spacedBy(10.dp),
            ) {
              Text(
                text = strings.websiteChannelTitle,
                style = MaterialTheme.typography.titleMedium,
                fontWeight = FontWeight.Bold,
                color = MaterialTheme.colorScheme.primary,
              )
              Text(strings.websiteChannelBody, style = MaterialTheme.typography.bodySmall)
              Text(
                text = "${strings.websiteDeviceIdLabel}: $deviceId",
                style = MaterialTheme.typography.labelSmall.copy(fontFamily = JetBrainsMonoFontFamily),
                color = MaterialTheme.colorScheme.onSurfaceVariant,
              )
              OutlinedTextField(
                value = licenseKeyInput,
                onValueChange = { licenseKeyInput = it },
                label = { Text(strings.websiteLicenseKeyLabel) },
                placeholder = { Text(strings.websiteLicenseKeyHint) },
                singleLine = true,
                modifier = Modifier.fillMaxWidth().testTag("website_license_key_input"),
              )
              Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.spacedBy(8.dp),
              ) {
                Button(
                  onClick = {
                    scope.launch {
                      websiteBusy = true
                      val res = viewModel.activateWebsiteLicense(context, licenseKeyInput)
                      websiteBusy = false
                      val msg =
                        when (res) {
                          is ElmWebsiteResult.Success -> strings.purchaseSuccessMessage
                          is ElmWebsiteResult.PendingIntegration -> res.message
                          is ElmWebsiteResult.Error -> res.message
                        }
                      snackbarHostState.showSnackbar(msg)
                    }
                  },
                  enabled = !websiteBusy && licenseKeyInput.isNotBlank(),
                  modifier =
                    Modifier.weight(1f)
                      .minimumInteractiveComponentSize()
                      .testTag("website_activate_button"),
                ) {
                  Text(strings.websiteActivateButton)
                }
                OutlinedButton(
                  onClick = {
                    scope.launch {
                      websiteBusy = true
                      val res = viewModel.startWebsiteTrial(context)
                      websiteBusy = false
                      val msg =
                        when (res) {
                          is ElmWebsiteResult.Success -> strings.purchaseSuccessMessage
                          is ElmWebsiteResult.PendingIntegration -> res.message
                          is ElmWebsiteResult.Error -> res.message
                        }
                      snackbarHostState.showSnackbar(msg)
                    }
                  },
                  enabled = !websiteBusy,
                  modifier =
                    Modifier.weight(1f)
                      .minimumInteractiveComponentSize()
                      .testTag("website_trial_button"),
                ) {
                  Text(strings.websiteTrialButton)
                }
              }
              OutlinedButton(
                onClick = {
                  val intent =
                    Intent(Intent.ACTION_VIEW, Uri.parse(ChannelConfig.WEBSITE_HOME_URL)).apply {
                      addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
                    }
                  runCatching { context.startActivity(intent) }
                },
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
                Text("  ${strings.websiteOpenStoreButton}")
              }
            }
          }
        }

        if (!entitlement.lastError.isNullOrBlank()) {
          Text(
            text = entitlement.lastError.orEmpty(),
            style = MaterialTheme.typography.bodySmall,
            color = MaterialTheme.colorScheme.error,
          )
        }
        Spacer(modifier = Modifier.height(16.dp))
      }
    }
  }
}

@Composable
private fun PlanCard(
  plan: StorePlan,
  title: String,
  priceLabel: String,
  recommendedLabel: String,
  buttonLabel: String,
  isOwned: Boolean,
  isBusy: Boolean,
  onSelect: () -> Unit,
) {
  val style = LocalGhostRouteStyle.current
  Surface(
    modifier = Modifier.fillMaxWidth().testTag("plan_card_${plan.skuId}"),
    shape = RoundedCornerShape(style.cardCornerRadius),
    color =
      if (plan.isRecommended || isOwned) MaterialTheme.colorScheme.primaryContainer.copy(alpha = 0.5f)
      else MaterialTheme.colorScheme.surface,
    tonalElevation = if (plan.isRecommended) 4.dp else 2.dp,
    border =
      BorderStroke(
        width = if (plan.isRecommended || isOwned) 1.5.dp else 1.dp,
        color =
          if (plan.isRecommended || isOwned) MaterialTheme.colorScheme.primary
          else MaterialTheme.colorScheme.outline.copy(alpha = 0.35f),
      ),
  ) {
    Row(
      modifier = Modifier.fillMaxWidth().padding(14.dp),
      verticalAlignment = Alignment.CenterVertically,
      horizontalArrangement = Arrangement.SpaceBetween,
    ) {
      Column(modifier = Modifier.weight(1f).padding(end = 10.dp)) {
        Row(
          verticalAlignment = Alignment.CenterVertically,
          horizontalArrangement = Arrangement.spacedBy(8.dp),
        ) {
          Text(
            text = title,
            style = MaterialTheme.typography.titleMedium,
            fontWeight = FontWeight.Bold,
          )
          if (plan.isRecommended) {
            Surface(
              shape = RoundedCornerShape(6.dp),
              color = MaterialTheme.colorScheme.primary,
            ) {
              Text(
                text = recommendedLabel,
                style = MaterialTheme.typography.labelSmall,
                fontWeight = FontWeight.Bold,
                color = MaterialTheme.colorScheme.onPrimary,
                modifier = Modifier.padding(horizontal = 6.dp, vertical = 2.dp),
              )
            }
          }
        }
        Spacer(modifier = Modifier.height(4.dp))
        Text(
          text = priceLabel,
          style =
            MaterialTheme.typography.bodyLarge.copy(
              fontFamily = JetBrainsMonoFontFamily,
              fontWeight = FontWeight.Bold,
            ),
          color = MaterialTheme.colorScheme.primary,
        )
      }

      Button(
        onClick = onSelect,
        enabled = !isBusy && !isOwned,
        shape = RoundedCornerShape(style.cardCornerRadius),
        modifier = Modifier.minimumInteractiveComponentSize().testTag("buy_plan_${plan.skuId}"),
      ) {
        Text(text = buttonLabel, fontWeight = FontWeight.Bold)
      }
    }
  }
}
