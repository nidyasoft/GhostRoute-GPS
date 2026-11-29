package com.example

import android.app.Application
import com.example.data.local.AppDatabase
import com.example.data.local.RouteRepository
import com.example.data.local.SettingsRepository
import com.example.data.routing.RoutingRepository
import com.example.location.SimulationCoordinator
import com.example.registration.RegistrationRepository
import java.io.File
import org.osmdroid.config.Configuration

class AppContainer(context: Application) {
  private val database by lazy { AppDatabase.getInstance(context) }
  val settingsRepository by lazy { SettingsRepository(context) }
  val routeRepository by lazy { RouteRepository(database.routeDao()) }
  val routingRepository by lazy { RoutingRepository() }
  val simulationCoordinator by lazy { SimulationCoordinator() }
  val registrationRepository by lazy { RegistrationRepository(context) }
}

class GhostRouteApplication : Application() {
  lateinit var container: AppContainer
    private set

  override fun onCreate() {
    super.onCreate()
    container = AppContainer(this)

    // Configure OSMDroid to store tile cache strictly in internal cacheDir (no storage permissions needed)
    val osmConfig = Configuration.getInstance()
    osmConfig.userAgentValue = "$packageName/1.0"
    val basePath = File(cacheDir, "osmdroid").apply { mkdirs() }
    val tileCache = File(basePath, "tiles").apply { mkdirs() }
    osmConfig.osmdroidBasePath = basePath
    osmConfig.osmdroidTileCache = tileCache
  }
}
