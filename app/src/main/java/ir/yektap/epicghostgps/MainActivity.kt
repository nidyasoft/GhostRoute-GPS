package ir.yektap.epicghostgps

import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import androidx.compose.runtime.CompositionLocalProvider
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.saveable.rememberSaveable
import androidx.compose.runtime.setValue
import androidx.compose.ui.platform.LocalLayoutDirection
import androidx.compose.ui.unit.LayoutDirection
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import androidx.lifecycle.viewmodel.compose.viewModel
import androidx.navigation.compose.NavHost
import androidx.navigation.compose.composable
import androidx.navigation.compose.rememberNavController
import ir.yektap.epicghostgps.model.AppLanguage
import ir.yektap.epicghostgps.ui.SimulationViewModel
import ir.yektap.epicghostgps.ui.screens.MainMapScreen
import ir.yektap.epicghostgps.ui.screens.OnboardingGuideScreen
import ir.yektap.epicghostgps.ui.screens.PaywallScreen
import ir.yektap.epicghostgps.ui.screens.PrivacyPolicyScreen
import ir.yektap.epicghostgps.ui.screens.SavedRoutesScreen
import ir.yektap.epicghostgps.ui.screens.SettingsScreen
import ir.yektap.epicghostgps.ui.theme.GhostRouteTheme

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
      val loadedOnboarding by viewModel.loadedOnboardingState.collectAsStateWithLifecycle()

      val layoutDirection =
        if (settings.language == AppLanguage.FA) LayoutDirection.Rtl else LayoutDirection.Ltr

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
