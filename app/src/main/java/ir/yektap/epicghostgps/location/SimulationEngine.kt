package ir.yektap.epicghostgps.location

import android.media.AudioManager
import android.media.ToneGenerator
import android.os.SystemClock
import ir.yektap.epicghostgps.billing.ChannelConfig
import ir.yektap.epicghostgps.data.local.SettingsRepository
import ir.yektap.epicghostgps.model.LatLngPoint
import ir.yektap.epicghostgps.model.RouteData
import ir.yektap.epicghostgps.model.SimulationErrorType
import ir.yektap.epicghostgps.model.SimulationMode
import ir.yektap.epicghostgps.model.SimulationSettings
import ir.yektap.epicghostgps.model.SimulationStatus
import ir.yektap.epicghostgps.model.TravelMode
import kotlin.coroutines.cancellation.CancellationException
import kotlin.math.ceil
import kotlin.math.roundToInt
import kotlin.random.Random
import kotlinx.coroutines.CoroutineScope
import kotlinx.coroutines.Job
import kotlinx.coroutines.delay
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.isActive
import kotlinx.coroutines.launch

class SimulationEngine(
  private val coordinator: SimulationCoordinator,
  private val injector: LocationInjector,
  private val settingsRepository: SettingsRepository,
  private val scope: CoroutineScope,
  private val onServiceStopRequested: () -> Unit,
) {
  private var job: Job? = null
  @Volatile private var paused: Boolean = false
  @Volatile private var currentSettings: SimulationSettings = SimulationSettings()
  private var settingsJob: Job? = null

  fun start(
    mode: SimulationMode,
    initialLat: Double,
    initialLng: Double,
    isFreeSinglePointLimited: Boolean = false,
  ) {
    stop(markIdle = false)

    val initRes = injector.initializeProviders()
    if (initRes is InjectionResult.SecurityFailure) {
      coordinator.setError(SimulationErrorType.MOCK_NOT_SELECTED, initRes.message)
      onServiceStopRequested()
      return
    }

    paused = false
    settingsJob =
      scope.launch {
        settingsRepository.settingsFlow.collect { latest -> currentSettings = latest }
      }

    job =
      scope.launch {
        currentSettings = settingsRepository.settingsFlow.first()
        val route = coordinator.activeRoute.value

        try {
          when (mode) {
            SimulationMode.SINGLE_POINT -> {
              val anchor = route.points.firstOrNull()?.toLatLng() ?: LatLngPoint(initialLat, initialLng)
              runSinglePointLoop(anchor, isFreeSinglePointLimited)
            }
            SimulationMode.JOYSTICK -> {
              val anchor =
                route.points.firstOrNull()?.toLatLng()
                  ?: LatLngPoint(
                    coordinator.simulationState.value.currentLat,
                    coordinator.simulationState.value.currentLng,
                  )
              runJoystickLoop(anchor)
            }
            SimulationMode.ROUTE,
            SimulationMode.GPX -> {
              runRouteLoop(route, mode, isFreeSinglePointLimited)
            }
          }
        } catch (_: CancellationException) {
        } finally {
          injector.cleanupProviders()
          settingsJob?.cancel()
        }
      }
  }

  fun togglePause() {
    paused = !paused
    coordinator.updateSimulationState {
      it.copy(
        isPaused = paused,
        status = if (paused) SimulationStatus.PAUSED else SimulationStatus.MOVING,
        currentSpeedKmh = if (paused) 0f else it.currentSpeedKmh,
      )
    }
  }

  fun setPaused(value: Boolean) {
    paused = value
    coordinator.updateSimulationState {
      it.copy(
        isPaused = paused,
        status = if (paused) SimulationStatus.PAUSED else SimulationStatus.MOVING,
      )
    }
  }

  fun stop(markIdle: Boolean = true) {
    job?.cancel()
    job = null
    settingsJob?.cancel()
    settingsJob = null
    injector.cleanupProviders()
    if (markIdle) {
      coordinator.markStopped()
    }
  }

  private suspend fun CoroutineScope.runSinglePointLoop(
    anchor: LatLngPoint,
    isFreeLimited: Boolean,
  ) {
    var jitterOffset = 0.0 to 0.0
    var activeElapsedMs = 0L
    var lastTickElapsedMs = SystemClock.elapsedRealtime()
    val maxFreeMs = ChannelConfig.FREE_SINGLE_POINT_LIMIT_SECONDS * 1000L

    coordinator.updateSimulationState {
      it.copy(
        isRunning = true,
        isPaused = false,
        currentMode = SimulationMode.SINGLE_POINT,
        currentLat = anchor.latitude,
        currentLng = anchor.longitude,
        currentSpeedKmh = 0f,
        traveledDistanceMeters = 0.0,
        remainingDistanceMeters = 0.0,
        progressPercent = 100f,
        waitingRemainingSeconds = null,
        freeSessionRemainingSeconds =
          if (isFreeLimited) ChannelConfig.FREE_SINGLE_POINT_LIMIT_SECONDS else null,
        status = SimulationStatus.MOVING,
        errorType = SimulationErrorType.NONE,
      )
    }

    while (isActive) {
      val settings = currentSettings
      val nowMs = SystemClock.elapsedRealtime()
      val dtMs = (nowMs - lastTickElapsedMs).coerceIn(0L, 5_000L)
      lastTickElapsedMs = nowMs

      if (!paused) {
        if (isFreeLimited) {
          activeElapsedMs += dtMs
          val remainingMs = (maxFreeMs - activeElapsedMs).coerceAtLeast(0L)
          if (remainingMs <= 0L) {
            coordinator.markFreeLimitReached()
            onServiceStopRequested()
            return
          }
        }

        val next =
          GeoMath.nextGradualFluctuation(
            anchor = anchor,
            previousOffsetMeters = jitterOffset,
            maxRadiusMeters = settings.fluctuateStandingMeters.toDouble(),
          )
        jitterOffset = next.second
        val pos = next.first

        val res =
          injector.injectLocation(
            latitude = pos.latitude,
            longitude = pos.longitude,
            bearing = 0f,
            speedMetersPerSecond = 0f,
            accuracyMeters = settings.accuracyMeters,
          )
        if (res is InjectionResult.SecurityFailure) {
          coordinator.setError(SimulationErrorType.MOCK_NOT_SELECTED, res.message)
          onServiceStopRequested()
          return
        }

        val remainingSeconds =
          if (isFreeLimited) {
            ceil(((maxFreeMs - activeElapsedMs).coerceAtLeast(0L)) / 1000.0).toInt()
          } else null

        coordinator.updateSimulationState {
          it.copy(
            currentLat = pos.latitude,
            currentLng = pos.longitude,
            currentSpeedKmh = 0f,
            freeSessionRemainingSeconds = remainingSeconds,
            status = SimulationStatus.MOVING,
          )
        }
      }
      delay((settings.updateDelaySeconds * 1000f).toLong().coerceIn(200L, 60_000L))
    }
  }

  private suspend fun CoroutineScope.runJoystickLoop(startAnchor: LatLngPoint) {
    var currentPos = startAnchor
    var lastBearing = 0f
    var jitterOffset = 0.0 to 0.0
    var lastTickElapsedMs = SystemClock.elapsedRealtime()

    coordinator.updateSimulationState {
      it.copy(
        isRunning = true,
        isPaused = false,
        currentMode = SimulationMode.JOYSTICK,
        currentLat = currentPos.latitude,
        currentLng = currentPos.longitude,
        currentSpeedKmh = 0f,
        traveledDistanceMeters = 0.0,
        remainingDistanceMeters = 0.0,
        progressPercent = 0f,
        waitingRemainingSeconds = null,
        freeSessionRemainingSeconds = null,
        status = SimulationStatus.MOVING,
        errorType = SimulationErrorType.NONE,
      )
    }

    var totalTraveled = 0.0

    while (isActive) {
      val settings = currentSettings
      val nowElapsedMs = SystemClock.elapsedRealtime()
      val dtSeconds = ((nowElapsedMs - lastTickElapsedMs) / 1000.0).coerceIn(0.0, 5.0)
      lastTickElapsedMs = nowElapsedMs

      if (!paused) {
        val joy = coordinator.joystickInput.value
        val baseMaxKmh =
          if (settings.variableSpeedEnabled) {
            pickRandomSpeedInRange(settings.variableSpeedMinKmh, settings.variableSpeedMaxKmh)
          } else if (settings.travelMode == TravelMode.WALKING) {
            minOf(settings.targetSpeedKmh, 15f)
          } else {
            settings.targetSpeedKmh
          }
        val activeSpeedKmh = if (joy.active && joy.throttle > 0.05f) baseMaxKmh * joy.throttle else 0f
        val activeSpeedMps = activeSpeedKmh / 3.6f

        val emittedPos =
          if (activeSpeedMps > 0.05f) {
            val stepMeters = activeSpeedMps * dtSeconds
            totalTraveled += stepMeters
            lastBearing = joy.bearingDegrees
            currentPos = GeoMath.offsetByDistanceAndBearing(currentPos, stepMeters, lastBearing)
            currentPos
          } else {
            val fluc =
              GeoMath.nextGradualFluctuation(
                anchor = currentPos,
                previousOffsetMeters = jitterOffset,
                maxRadiusMeters = settings.fluctuateStandingMeters.toDouble(),
              )
            jitterOffset = fluc.second
            fluc.first
          }

        val res =
          injector.injectLocation(
            latitude = emittedPos.latitude,
            longitude = emittedPos.longitude,
            bearing = lastBearing,
            speedMetersPerSecond = activeSpeedMps,
            accuracyMeters = settings.accuracyMeters,
          )
        if (res is InjectionResult.SecurityFailure) {
          coordinator.setError(SimulationErrorType.MOCK_NOT_SELECTED, res.message)
          onServiceStopRequested()
          return
        }

        coordinator.updateSimulationState {
          it.copy(
            currentLat = emittedPos.latitude,
            currentLng = emittedPos.longitude,
            currentBearing = lastBearing,
            currentSpeedKmh = activeSpeedKmh,
            traveledDistanceMeters = totalTraveled,
            status = SimulationStatus.MOVING,
          )
        }
      }

      delay((settings.updateDelaySeconds * 1000f).toLong().coerceIn(200L, 5000L))
    }
  }

  private suspend fun CoroutineScope.runRouteLoop(
    route: RouteData,
    mode: SimulationMode,
    isFreeLimited: Boolean,
  ) {
    val path =
      when {
        route.roadPathCoordinates.size >= 2 -> route.roadPathCoordinates
        route.points.size >= 2 -> route.points.map { it.toLatLng() }
        route.points.size == 1 -> {
          runSinglePointLoop(route.points.first().toLatLng(), isFreeLimited)
          return
        }
        else -> {
          coordinator.setError(SimulationErrorType.EMPTY_ROUTE, "No points available.")
          onServiceStopRequested()
          return
        }
      }

    val (cumulative, dwellStops) = GeoMath.buildPathMetrics(path, route.points)
    val totalDistance = cumulative.lastOrNull() ?: 0.0
    if (totalDistance < 0.5) {
      runSinglePointLoop(path.first(), isFreeLimited)
      return
    }

    var distanceTraveled = 0.0
    var nextDwellIdx = 0
    var dwellRemainingMs = 0L
    var jitterOffset = 0.0 to 0.0
    var lastTickElapsedMs = SystemClock.elapsedRealtime()
    var parkedAtEnd = false
    var activePeriodSpeedKmh: Float? = null

    val initialSettings = currentSettings
    val initialSpeedKmh = computePeriodSpeed(initialSettings, turnSharpnessDegrees = 0f)
    if (initialSettings.variableSpeedEnabled) {
      activePeriodSpeedKmh = initialSpeedKmh
    }

    coordinator.updateSimulationState {
      it.copy(
        isRunning = true,
        isPaused = false,
        currentMode = mode,
        currentLat = path.first().latitude,
        currentLng = path.first().longitude,
        currentSpeedKmh = initialSpeedKmh,
        traveledDistanceMeters = 0.0,
        remainingDistanceMeters = totalDistance,
        progressPercent = 0f,
        waitingRemainingSeconds = null,
        freeSessionRemainingSeconds = null,
        status = SimulationStatus.MOVING,
        errorType = SimulationErrorType.NONE,
      )
    }

    while (isActive) {
      val settings = currentSettings
      val nowElapsedMs = SystemClock.elapsedRealtime()
      val dtMs = (nowElapsedMs - lastTickElapsedMs).coerceIn(0L, 5_000L)
      val dtSeconds = dtMs / 1000.0
      lastTickElapsedMs = nowElapsedMs

      if (paused) {
        delay(250L)
        continue
      }

      if (parkedAtEnd) {
        val fluc =
          GeoMath.nextGradualFluctuation(
            anchor = path.last(),
            previousOffsetMeters = jitterOffset,
            maxRadiusMeters = settings.fluctuateStandingMeters.toDouble(),
          )
        jitterOffset = fluc.second
        val res =
          injector.injectLocation(
            latitude = fluc.first.latitude,
            longitude = fluc.first.longitude,
            bearing = 0f,
            speedMetersPerSecond = 0f,
            accuracyMeters = settings.accuracyMeters,
          )
        if (res is InjectionResult.SecurityFailure) {
          coordinator.setError(SimulationErrorType.MOCK_NOT_SELECTED, res.message)
          onServiceStopRequested()
          return
        }
        coordinator.updateSimulationState {
          it.copy(
            currentLat = fluc.first.latitude,
            currentLng = fluc.first.longitude,
            currentSpeedKmh = 0f,
            progressPercent = 100f,
            remainingDistanceMeters = 0.0,
            status = SimulationStatus.WAITING,
          )
        }
        delay((settings.updateDelaySeconds * 1000f).toLong().coerceIn(200L, 60_000L))
        continue
      }

      if (dwellRemainingMs > 0L) {
        dwellRemainingMs = (dwellRemainingMs - dtMs).coerceAtLeast(0L)
        val sample = GeoMath.sampleAtDistance(path, cumulative, distanceTraveled)
        val fluc =
          GeoMath.nextGradualFluctuation(
            anchor = sample.point,
            previousOffsetMeters = jitterOffset,
            maxRadiusMeters = settings.fluctuateStandingMeters.toDouble(),
          )
        jitterOffset = fluc.second

        val res =
          injector.injectLocation(
            latitude = fluc.first.latitude,
            longitude = fluc.first.longitude,
            bearing = sample.bearing,
            speedMetersPerSecond = 0f,
            accuracyMeters = settings.accuracyMeters,
          )
        if (res is InjectionResult.SecurityFailure) {
          coordinator.setError(SimulationErrorType.MOCK_NOT_SELECTED, res.message)
          onServiceStopRequested()
          return
        }

        val waitSec = ceil(dwellRemainingMs / 1000.0).toInt().takeIf { it > 0 }
        coordinator.updateSimulationState {
          it.copy(
            currentLat = fluc.first.latitude,
            currentLng = fluc.first.longitude,
            currentBearing = sample.bearing,
            currentSpeedKmh = 0f,
            waitingRemainingSeconds = waitSec,
            status = if (waitSec != null) SimulationStatus.WAITING else SimulationStatus.MOVING,
          )
        }
        delay((settings.updateDelaySeconds * 1000f).toLong().coerceIn(200L, 1000L))
        continue
      }

      val preSample = GeoMath.sampleAtDistance(path, cumulative, distanceTraveled)
      val periodElapsedSpeedKmh =
        if (settings.variableSpeedEnabled) {
          activePeriodSpeedKmh ?: computePeriodSpeed(settings, preSample.turnSharpnessDegrees)
        } else {
          computePeriodSpeed(settings, preSample.turnSharpnessDegrees)
        }

      val elapsedSpeedMps = periodElapsedSpeedKmh / 3.6
      distanceTraveled += elapsedSpeedMps * dtSeconds

      if (nextDwellIdx < dwellStops.size) {
        val (stopDistance, stopPoint) = dwellStops[nextDwellIdx]
        if (distanceTraveled >= stopDistance) {
          distanceTraveled = stopDistance
          nextDwellIdx++
          dwellRemainingMs = stopPoint.dwellSeconds * 1000L
          if (settings.soundNotification) {
            playBeep(ToneGenerator.TONE_PROP_BEEP)
          }
        }
      }

      if (distanceTraveled >= totalDistance) {
        if (settings.isClosedRoute || route.isClosedLoop) {
          distanceTraveled %= totalDistance
          nextDwellIdx = 0
        } else {
          distanceTraveled = totalDistance
          val endSample = GeoMath.sampleAtDistance(path, cumulative, totalDistance)
          injector.injectLocation(
            latitude = endSample.point.latitude,
            longitude = endSample.point.longitude,
            bearing = endSample.bearing,
            speedMetersPerSecond = 0f,
            accuracyMeters = settings.accuracyMeters,
          )
          if (settings.soundNotification) {
            playBeep(ToneGenerator.TONE_PROP_ACK)
          }
          if (settings.parkingAtEndpoint) {
            parkedAtEnd = true
            coordinator.updateSimulationState {
              it.copy(
                currentLat = endSample.point.latitude,
                currentLng = endSample.point.longitude,
                currentBearing = endSample.bearing,
                currentSpeedKmh = 0f,
                traveledDistanceMeters = totalDistance,
                remainingDistanceMeters = 0.0,
                progressPercent = 100f,
                status = SimulationStatus.WAITING,
              )
            }
            continue
          } else {
            coordinator.markCompleted()
            onServiceStopRequested()
            return
          }
        }
      }

      val sample = GeoMath.sampleAtDistance(path, cumulative, distanceTraveled)
      val emittedPoint =
        if (settings.realisticMotion) {
          GeoMath.nextGradualFluctuation(
            anchor = sample.point,
            previousOffsetMeters = jitterOffset,
            maxRadiusMeters = minOf(settings.fluctuateStandingMeters.toDouble(), 0.8),
          )
            .also { jitterOffset = it.second }
            .first
        } else {
          sample.point
        }

      val upcomingSpeedKmh = computePeriodSpeed(settings, sample.turnSharpnessDegrees)
      activePeriodSpeedKmh = if (settings.variableSpeedEnabled) upcomingSpeedKmh else null
      val upcomingSpeedMps = upcomingSpeedKmh / 3.6f

      val res =
        injector.injectLocation(
          latitude = emittedPoint.latitude,
          longitude = emittedPoint.longitude,
          bearing = sample.bearing,
          speedMetersPerSecond = upcomingSpeedMps,
          accuracyMeters = settings.accuracyMeters,
        )
      if (res is InjectionResult.SecurityFailure) {
        coordinator.setError(SimulationErrorType.MOCK_NOT_SELECTED, res.message)
        onServiceStopRequested()
        return
      }

      val progress = ((distanceTraveled / totalDistance) * 100.0).toFloat().coerceIn(0f, 100f)
      val remaining = (totalDistance - distanceTraveled).coerceAtLeast(0.0)

      coordinator.updateSimulationState {
        it.copy(
          currentLat = emittedPoint.latitude,
          currentLng = emittedPoint.longitude,
          currentBearing = sample.bearing,
          currentSpeedKmh = upcomingSpeedKmh,
          traveledDistanceMeters = distanceTraveled,
          remainingDistanceMeters = remaining,
          progressPercent = progress,
          waitingRemainingSeconds = null,
          status =
            if (dwellRemainingMs > 0L) SimulationStatus.WAITING else SimulationStatus.MOVING,
        )
      }

      delay((settings.updateDelaySeconds * 1000f).toLong().coerceIn(200L, 60_000L))
    }
  }

  private fun computePeriodSpeed(
    settings: SimulationSettings,
    turnSharpnessDegrees: Float,
  ): Float {
    var speedKmh =
      if (settings.variableSpeedEnabled) {
        pickRandomSpeedInRange(settings.variableSpeedMinKmh, settings.variableSpeedMaxKmh)
      } else {
        if (settings.travelMode == TravelMode.WALKING) {
          minOf(settings.targetSpeedKmh, 12f)
        } else {
          settings.targetSpeedKmh
        }
      }

    if (settings.slowDownBeforeTurning && turnSharpnessDegrees > 25f) {
      val factor = (1f - (turnSharpnessDegrees / 140f)).coerceIn(0.45f, 1f)
      speedKmh = (speedKmh * factor).coerceAtLeast(1f)
    }

    if (!settings.variableSpeedEnabled && settings.realisticMotion) {
      val variance = 1f + Random.nextFloat() * 0.08f - 0.04f
      speedKmh = (speedKmh * variance).coerceAtLeast(1f)
    }

    return speedKmh
  }

  private fun pickRandomSpeedInRange(minKmh: Float, maxKmh: Float): Float {
    val low = minOf(minKmh, maxKmh).coerceIn(1f, 300f)
    val high = maxOf(minKmh, maxKmh).coerceIn(low, 300f)
    if (high - low < 0.05f) return low
    val raw = low + Random.nextFloat() * (high - low)
    return ((raw * 10f).roundToInt() / 10f).coerceIn(low, high)
  }

  private fun playBeep(toneType: Int) {
    runCatching {
      val tg = ToneGenerator(AudioManager.STREAM_NOTIFICATION, 60)
      tg.startTone(toneType, 180)
      scope.launch {
        delay(250)
        tg.release()
      }
    }
  }
}
