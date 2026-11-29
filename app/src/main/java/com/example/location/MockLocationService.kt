package com.example.location

import android.app.Notification
import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.app.Service
import android.content.Context
import android.content.Intent
import android.content.pm.ServiceInfo
import android.os.Build
import android.os.IBinder
import androidx.core.app.NotificationCompat
import androidx.core.app.ServiceCompat
import com.example.GhostRouteApplication
import com.example.MainActivity
import com.example.R
import com.example.model.SimulationMode
import com.example.model.SimulationStatus
import java.util.Locale
import kotlinx.coroutines.CoroutineScope
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.Job
import kotlinx.coroutines.SupervisorJob
import kotlinx.coroutines.cancel
import kotlinx.coroutines.flow.collectLatest
import kotlinx.coroutines.launch

class MockLocationService : Service() {

  private val serviceScope = CoroutineScope(SupervisorJob() + Dispatchers.Main.immediate)
  private lateinit var engine: SimulationEngine
  private var observerJob: Job? = null

  override fun onCreate() {
    super.onCreate()
    createNotificationChannel()
    val container = (application as GhostRouteApplication).container
    engine =
      SimulationEngine(
        coordinator = container.simulationCoordinator,
        injector = LocationInjector(this),
        settingsRepository = container.settingsRepository,
        scope = serviceScope,
        onServiceStopRequested = { stopSelf() },
      )
  }

  override fun onStartCommand(intent: Intent?, flags: Int, startId: Int): Int {
    when (intent?.action) {
      ACTION_STOP -> {
        engine.stop(markIdle = true)
        stopSelf()
        return START_NOT_STICKY
      }
      ACTION_TOGGLE_PAUSE -> {
        engine.togglePause()
        return START_STICKY
      }
      ACTION_START,
      null -> {
        val modeName = intent?.getStringExtra(EXTRA_MODE) ?: SimulationMode.ROUTE.name
        val mode = runCatching { SimulationMode.valueOf(modeName) }.getOrDefault(SimulationMode.ROUTE)
        val lat = intent?.getDoubleExtra(EXTRA_LAT, 35.6892) ?: 35.6892
        val lng = intent?.getDoubleExtra(EXTRA_LNG, 51.3890) ?: 51.3890

        val notification = buildNotification(statusText = "Starting…", isPaused = false, progress = 0f)
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.Q) {
          ServiceCompat.startForeground(
            this,
            NOTIFICATION_ID,
            notification,
            ServiceInfo.FOREGROUND_SERVICE_TYPE_LOCATION,
          )
        } else {
          startForeground(NOTIFICATION_ID, notification)
        }

        engine.start(mode, lat, lng)
        startObservingState()
        return START_STICKY
      }
    }
    return START_NOT_STICKY
  }

  private fun startObservingState() {
    observerJob?.cancel()
    val container = (application as GhostRouteApplication).container
    val notificationManager = getSystemService(Context.NOTIFICATION_SERVICE) as NotificationManager
    observerJob =
      serviceScope.launch {
        container.simulationCoordinator.simulationState.collectLatest { state ->
          if (!state.isRunning) return@collectLatest
          val label =
            when (state.status) {
              SimulationStatus.PAUSED -> "Paused"
              SimulationStatus.WAITING ->
                "Waiting ${state.waitingRemainingSeconds?.let { "${it}s" } ?: ""}".trim()
              SimulationStatus.MOVING ->
                String.format(
                  Locale.US,
                  "%.1f km/h • %.0f%%",
                  state.currentSpeedKmh,
                  state.progressPercent,
                )
              else -> "Active"
            }
          notificationManager.notify(
            NOTIFICATION_ID,
            buildNotification(label, state.isPaused, state.progressPercent),
          )
        }
      }
  }

  private fun buildNotification(
    statusText: String,
    isPaused: Boolean,
    progress: Float,
  ): Notification {
    val openAppIntent =
      PendingIntent.getActivity(
        this,
        0,
        Intent(this, MainActivity::class.java).apply {
          flags = Intent.FLAG_ACTIVITY_SINGLE_TOP or Intent.FLAG_ACTIVITY_CLEAR_TOP
        },
        PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE,
      )

    val pauseResumeIntent =
      PendingIntent.getService(
        this,
        1,
        Intent(this, MockLocationService::class.java).apply { action = ACTION_TOGGLE_PAUSE },
        PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE,
      )

    val stopIntent =
      PendingIntent.getService(
        this,
        2,
        Intent(this, MockLocationService::class.java).apply { action = ACTION_STOP },
        PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE,
      )

    return NotificationCompat.Builder(this, CHANNEL_ID)
      .setContentTitle(getString(R.string.app_name))
      .setContentText(statusText)
      .setSmallIcon(android.R.drawable.ic_menu_mylocation)
      .setOngoing(true)
      .setOnlyAlertOnce(true)
      .setContentIntent(openAppIntent)
      .setProgress(100, progress.toInt().coerceIn(0, 100), false)
      .addAction(
        android.R.drawable.ic_media_pause,
        if (isPaused) "Resume" else "Pause",
        pauseResumeIntent,
      )
      .addAction(android.R.drawable.ic_menu_close_clear_cancel, "Stop", stopIntent)
      .build()
  }

  private fun createNotificationChannel() {
    if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
      val manager = getSystemService(Context.NOTIFICATION_SERVICE) as NotificationManager
      val channel =
        NotificationChannel(
            CHANNEL_ID,
            getString(R.string.notification_channel_name),
            NotificationManager.IMPORTANCE_LOW,
          )
          .apply { description = getString(R.string.notification_channel_description) }
      manager.createNotificationChannel(channel)
    }
  }

  override fun onDestroy() {
    observerJob?.cancel()
    engine.stop(markIdle = false)
    serviceScope.cancel()
    super.onDestroy()
  }

  override fun onBind(intent: Intent?): IBinder? = null

  companion object {
    const val CHANNEL_ID = "ghostroute_mock_location"
    const val NOTIFICATION_ID = 7041

    const val ACTION_START = "com.example.action.START_MOCK"
    const val ACTION_STOP = "com.example.action.STOP_MOCK"
    const val ACTION_TOGGLE_PAUSE = "com.example.action.TOGGLE_PAUSE_MOCK"

    const val EXTRA_MODE = "extra_mode"
    const val EXTRA_LAT = "extra_lat"
    const val EXTRA_LNG = "extra_lng"

    fun startIntent(context: Context, mode: SimulationMode, lat: Double, lng: Double): Intent =
      Intent(context, MockLocationService::class.java).apply {
        action = ACTION_START
        putExtra(EXTRA_MODE, mode.name)
        putExtra(EXTRA_LAT, lat)
        putExtra(EXTRA_LNG, lng)
      }

    fun stopIntent(context: Context): Intent =
      Intent(context, MockLocationService::class.java).apply { action = ACTION_STOP }

    fun togglePauseIntent(context: Context): Intent =
      Intent(context, MockLocationService::class.java).apply { action = ACTION_TOGGLE_PAUSE }
  }
}
