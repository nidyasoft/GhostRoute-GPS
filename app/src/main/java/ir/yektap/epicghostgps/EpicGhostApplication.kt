package ir.yektap.epicghostgps

import android.app.Application
import ir.yektap.epicghostgps.billing.ElmLicenseGateway
import ir.yektap.epicghostgps.billing.EntitlementRepository
import ir.yektap.epicghostgps.billing.PoolakeyBillingManager
import ir.yektap.epicghostgps.billing.RetrofitElmLicenseGateway
import ir.yektap.epicghostgps.data.local.AppDatabase
import ir.yektap.epicghostgps.data.local.RouteRepository
import ir.yektap.epicghostgps.data.local.SettingsRepository
import ir.yektap.epicghostgps.data.routing.RoutingRepository
import ir.yektap.epicghostgps.location.SimulationCoordinator
import java.io.File
import org.osmdroid.config.Configuration

class AppContainer(context: Application) {
  private val database by lazy { AppDatabase.getInstance(context) }
  val settingsRepository by lazy { SettingsRepository(context) }
  val routeRepository by lazy { RouteRepository(database.routeDao()) }
  val routingRepository by lazy { RoutingRepository() }
  val simulationCoordinator by lazy { SimulationCoordinator() }
  val entitlementRepository by lazy { EntitlementRepository(context) }
  val elmLicenseGateway: ElmLicenseGateway by lazy { RetrofitElmLicenseGateway() }
  val poolakeyBillingManager by lazy {
    PoolakeyBillingManager(
      context = context,
      entitlementRepository = entitlementRepository,
      elmGateway = elmLicenseGateway,
    )
  }
}

class EpicGhostApplication : Application() {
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
