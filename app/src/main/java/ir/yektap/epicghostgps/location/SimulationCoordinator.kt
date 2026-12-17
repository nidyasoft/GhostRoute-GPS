package ir.yektap.epicghostgps.location

import ir.yektap.epicghostgps.model.RouteData
import ir.yektap.epicghostgps.model.RouteSource
import ir.yektap.epicghostgps.model.SimulationErrorType
import ir.yektap.epicghostgps.model.SimulationMode
import ir.yektap.epicghostgps.model.SimulationState
import ir.yektap.epicghostgps.model.SimulationStatus
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update

data class JoystickInput(
  val active: Boolean = false,
  val bearingDegrees: Float = 0f,
  val throttle: Float = 0f,
)

class SimulationCoordinator {
  private val _simulationState = MutableStateFlow(SimulationState())
  val simulationState: StateFlow<SimulationState> = _simulationState.asStateFlow()

  private val _activeRoute = MutableStateFlow(RouteData())
  val activeRoute: StateFlow<RouteData> = _activeRoute.asStateFlow()

  private val _joystickInput = MutableStateFlow(JoystickInput())
  val joystickInput: StateFlow<JoystickInput> = _joystickInput.asStateFlow()

  fun updateActiveRoute(route: RouteData) {
    _activeRoute.value = route
  }

  fun updateJoystickInput(input: JoystickInput) {
    _joystickInput.value = input
  }

  fun updateSimulationState(transform: (SimulationState) -> SimulationState) {
    _simulationState.update(transform)
  }

  fun setIdlePosition(lat: Double, lng: Double) {
    _simulationState.update { current ->
      if (!current.isRunning) {
        current.copy(currentLat = lat, currentLng = lng)
      } else {
        current
      }
    }
  }

  fun clearError() {
    _simulationState.update {
      if (it.status == SimulationStatus.ERROR || it.errorType != SimulationErrorType.NONE) {
        it.copy(
          status = SimulationStatus.IDLE,
          errorType = SimulationErrorType.NONE,
          errorDetail = null,
        )
      } else {
        it
      }
    }
  }

  fun markCompleted() {
    _simulationState.update {
      it.copy(
        isRunning = false,
        isPaused = false,
        currentSpeedKmh = 0f,
        waitingRemainingSeconds = null,
        freeSessionRemainingSeconds = null,
        progressPercent = 100f,
        remainingDistanceMeters = 0.0,
        status = SimulationStatus.COMPLETED,
      )
    }
  }

  fun markFreeLimitReached() {
    _simulationState.update {
      it.copy(
        isRunning = false,
        isPaused = false,
        currentSpeedKmh = 0f,
        waitingRemainingSeconds = null,
        freeSessionRemainingSeconds = 0,
        status = SimulationStatus.ERROR,
        errorType = SimulationErrorType.FREE_LIMIT_REACHED,
        errorDetail = null,
      )
    }
  }

  fun markStopped() {
    _simulationState.update {
      it.copy(
        isRunning = false,
        isPaused = false,
        currentSpeedKmh = 0f,
        waitingRemainingSeconds = null,
        freeSessionRemainingSeconds = null,
        status = SimulationStatus.IDLE,
      )
    }
  }

  fun setError(type: SimulationErrorType, detail: String?) {
    _simulationState.update {
      it.copy(
        isRunning = false,
        isPaused = false,
        currentSpeedKmh = 0f,
        waitingRemainingSeconds = null,
        freeSessionRemainingSeconds = null,
        status = SimulationStatus.ERROR,
        errorType = type,
        errorDetail = detail,
      )
    }
  }

  fun determineModeForRoute(route: RouteData, joystickRequested: Boolean): SimulationMode {
    return when {
      joystickRequested -> SimulationMode.JOYSTICK
      route.points.size == 1 -> SimulationMode.SINGLE_POINT
      route.source == RouteSource.GPX -> SimulationMode.GPX
      else -> SimulationMode.ROUTE
    }
  }
}
