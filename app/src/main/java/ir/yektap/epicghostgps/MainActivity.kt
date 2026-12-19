package ir.yektap.epicghostgps

import android.content.Intent
import android.net.Uri
import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Button
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.CompositionLocalProvider
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.saveable.rememberSaveable
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalLayoutDirection
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.LayoutDirection
import androidx.compose.ui.unit.dp
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import androidx.lifecycle.viewmodel.compose.viewModel
import androidx.navigation.compose.NavHost
import androidx.navigation.compose.composable
import androidx.navigation.compose.rememberNavController
import ir.yektap.epicghostgps.billing.ChannelConfig
import ir.yektap.epicghostgps.model.AppLanguage
import ir.yektap.epicghostgps.ui.SimulationViewModel
import ir.yektap.epicghostgps.ui.screens.MainMapScreen
import ir.yektap.epicghostgps.ui.screens.OnboardingGuideScreen
import ir.yektap.epicghostgps.ui.screens.PaywallScreen
import ir.yektap.epicghostgps.ui.screens.PrivacyPolicyScreen
import ir.yektap.epicghostgps.ui.screens.SavedRoutesScreen
import ir.yektap.epicghostgps.ui.screens.SettingsScreen
import ir.yektap.epicghostgps.ui.theme.GhostRouteTheme
import ir.yektap.epicghostgps.ui.theme.JetBrainsMonoFontFamily

object Routes {
  const val MAP = "map"
  const val SETTINGS = "settings"
  const val SAVED_ROUTES = "saved_routes"
  const val PAYWALL = "paywall"
  const val ONBOARDING_GUIDE = "onboarding_guide"
  const val PRIVACY_POLICY = "privacy_policy"
}

class MainActivity : ComponentActivity() {
  override fun onCreate(savedInstanceState: Bundle?) {
    super.onCreate(savedInstanceState)
    enableEdgeToEdge()
    val container = (application as EpicGhostApplication).container

    setContent {
      val viewModel: SimulationViewModel =
        viewModel(factory = SimulationViewModel.Factory(container))
      val settings by viewModel.settings.collectAsStateWithLifecycle()
      val entitlement by viewModel.entitlementState.collectAsStateWithLifecycle()
      val loadedOnboarding by viewModel.loadedOnboardingState.collectAsStateWithLifecycle()

      val layoutDirection =
        if (settings.language == AppLanguage.FA) LayoutDirection.Rtl else LayoutDirection.Ltr

      LaunchedEffect(Unit) {
        if (ChannelConfig.isDirectWebsiteChannel) {
          viewModel.refreshWebsiteStatus(applicationContext, force = false)
        }
      }

      CompositionLocalProvider(LocalLayoutDirection provides layoutDirection) {
        GhostRouteTheme(settings = settings) {
          val navController = rememberNavController()
          var checkedInitialGuide by rememberSaveable { mutableStateOf(false) }

          LaunchedEffect(loadedOnboarding) {
            val state = loadedOnboarding
            if (state != null && !checkedInitialGuide) {
              checkedInitialGuide = true
              if (!state.hasCompletedVisualGuide) {
                navController.navigate(Routes.ONBOARDING_GUIDE)
              }
            }
          }

          val pendingUpdate =
            if (ChannelConfig.isDirectWebsiteChannel) entitlement.pendingUpdate else null
          if (pendingUpdate != null && pendingUpdate.updateAvailable) {
            val isFa = settings.language == AppLanguage.FA
            AlertDialog(
              onDismissRequest = {
                if (!pendingUpdate.forceUpdate) viewModel.dismissOptionalUpdate()
              },
              title = {
                Text(
                  text =
                    if (pendingUpdate.forceUpdate) {
                      if (isFa) "به‌روزرسانی اجباری نسخه ${pendingUpdate.versionName}"
                      else "Required Update v${pendingUpdate.versionName}"
                    } else {
                      if (isFa) "نسخه جدید ${pendingUpdate.versionName} موجود است"
                      else "Update v${pendingUpdate.versionName} Available"
                    },
                  fontWeight = FontWeight.Bold,
                )
              },
              text = {
                Column(
                  modifier = Modifier.fillMaxWidth(),
                  verticalArrangement = Arrangement.spacedBy(8.dp),
                ) {
                  if (pendingUpdate.changelog.isNotBlank()) {
                    Text(
                      text = pendingUpdate.changelog,
                      style = MaterialTheme.typography.bodyMedium,
                    )
                  }
                  if (pendingUpdate.sha256.isNotBlank()) {
                    Text(
                      text = "SHA-256: ${pendingUpdate.sha256.take(24)}…",
                      style =
                        MaterialTheme.typography.labelSmall.copy(
                          fontFamily = JetBrainsMonoFontFamily
                        ),
                      color = MaterialTheme.colorScheme.onSurfaceVariant,
                    )
                  }
                }
              },
              confirmButton = {
                Button(
                  onClick = {
                    val targetUrl =
                      pendingUpdate.downloadUrl.ifBlank { ChannelConfig.MY_ACCOUNT_LICENSES_URL }
                    runCatching {
                      startActivity(
                        Intent(Intent.ACTION_VIEW, Uri.parse(targetUrl)).apply {
                          addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
                        }
                      )
                    }
                  }
                ) {
                  Text(if (isFa) "دانلود مستقیم" else "Download")
                }
              },
              dismissButton =
                if (!pendingUpdate.forceUpdate) {
                  {
                    TextButton(onClick = { viewModel.dismissOptionalUpdate() }) {
                      Text(if (isFa) "بعداً" else "Later")
                    }
                  }
                } else null,
            )
          }

          NavHost(navController = navController, startDestination = Routes.MAP) {
            composable(Routes.MAP) {
              MainMapScreen(
                viewModel = viewModel,
                onNavigateToSettings = { navController.navigate(Routes.SETTINGS) },
                onNavigateToSavedRoutes = { navController.navigate(Routes.SAVED_ROUTES) },
                onNavigateToPaywall = { navController.navigate(Routes.PAYWALL) },
                onNavigateToGuide = { navController.navigate(Routes.ONBOARDING_GUIDE) },
              )
            }
            composable(Routes.SETTINGS) {
              SettingsScreen(
                viewModel = viewModel,
                onNavigateToPaywall = { navController.navigate(Routes.PAYWALL) },
                onNavigateToGuide = { navController.navigate(Routes.ONBOARDING_GUIDE) },
                onNavigateToPrivacy = { navController.navigate(Routes.PRIVACY_POLICY) },
                onNavigateBack = { navController.popBackStack() },
              )
            }
            composable(Routes.SAVED_ROUTES) {
              SavedRoutesScreen(
                viewModel = viewModel,
                onNavigateToPaywall = { navController.navigate(Routes.PAYWALL) },
                onNavigateBack = { navController.popBackStack() },
              )
            }
            composable(Routes.PAYWALL) {
              PaywallScreen(
                viewModel = viewModel,
                onNavigateBack = { navController.popBackStack() },
              )
            }
            composable(Routes.ONBOARDING_GUIDE) {
              OnboardingGuideScreen(
                onFinish = {
                  viewModel.markVisualGuideCompleted()
                  navController.popBackStack()
                },
                onNavigateBack = {
                  viewModel.markVisualGuideCompleted()
                  navController.popBackStack()
                },
              )
            }
            composable(Routes.PRIVACY_POLICY) {
              PrivacyPolicyScreen(
                onNavigateBack = { navController.popBackStack() },
              )
            }
          }
        }
      }
    }
  }
}
