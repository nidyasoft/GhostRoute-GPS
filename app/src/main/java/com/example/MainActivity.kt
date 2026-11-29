package com.example

import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import androidx.compose.runtime.CompositionLocalProvider
import androidx.compose.runtime.getValue
import androidx.compose.ui.platform.LocalLayoutDirection
import androidx.compose.ui.unit.LayoutDirection
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import androidx.lifecycle.viewmodel.compose.viewModel
import androidx.navigation.compose.NavHost
import androidx.navigation.compose.composable
import androidx.navigation.compose.rememberNavController
import com.example.model.AppLanguage
import com.example.ui.SimulationViewModel
import com.example.ui.screens.MainMapScreen
import com.example.ui.screens.RegistrationScreen
import com.example.ui.screens.SavedRoutesScreen
import com.example.ui.screens.SettingsScreen
import com.example.ui.theme.GhostRouteTheme

object Routes {
  const val MAP = "map"
  const val SETTINGS = "settings"
  const val SAVED_ROUTES = "saved_routes"
  const val REGISTRATION = "registration"
}

class MainActivity : ComponentActivity() {
  override fun onCreate(savedInstanceState: Bundle?) {
    super.onCreate(savedInstanceState)
    enableEdgeToEdge()
    val container = (application as GhostRouteApplication).container

    setContent {
      val viewModel: SimulationViewModel =
        viewModel(factory = SimulationViewModel.Factory(container))
      val settings by viewModel.settings.collectAsStateWithLifecycle()

      val layoutDirection =
        if (settings.language == AppLanguage.FA) LayoutDirection.Rtl else LayoutDirection.Ltr

      CompositionLocalProvider(LocalLayoutDirection provides layoutDirection) {
        GhostRouteTheme(settings = settings) {
          val navController = rememberNavController()
          NavHost(navController = navController, startDestination = Routes.MAP) {
            composable(Routes.MAP) {
              MainMapScreen(
                viewModel = viewModel,
                onNavigateToSettings = { navController.navigate(Routes.SETTINGS) },
                onNavigateToSavedRoutes = { navController.navigate(Routes.SAVED_ROUTES) },
                onNavigateToRegistration = { navController.navigate(Routes.REGISTRATION) },
              )
            }
            composable(Routes.SETTINGS) {
              SettingsScreen(
                viewModel = viewModel,
                onNavigateToRegistration = { navController.navigate(Routes.REGISTRATION) },
                onNavigateBack = { navController.popBackStack() },
              )
            }
            composable(Routes.SAVED_ROUTES) {
              SavedRoutesScreen(
                viewModel = viewModel,
                onNavigateBack = { navController.popBackStack() },
              )
            }
            composable(Routes.REGISTRATION) {
              RegistrationScreen(
                viewModel = viewModel,
                onNavigateBack = { navController.popBackStack() },
              )
            }
          }
        }
      }
    }
  }
}
