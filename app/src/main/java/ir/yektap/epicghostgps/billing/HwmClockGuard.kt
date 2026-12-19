package ir.yektap.epicghostgps.billing

/**
 * High-Water Mark (HWM) anti-clock-rollback guard matching EMSLM AppHub v5.3.2
 * (`hwm_tolerance_seconds = 120` default).
 */
object HwmClockGuard {

  data class Evaluation(
    val isTampered: Boolean,
    val nextHwmSec: Long,
    val rollbackSeconds: Long,
  )

  fun evaluate(
    clientNowEpochSec: Long,
    storedHwmEpochSec: Long,
    serverEpochSec: Long? = null,
    toleranceSeconds: Long = ChannelConfig.HWM_TOLERANCE_SECONDS,
  ): Evaluation {
    val tol = toleranceSeconds.coerceAtLeast(30L)
    val effectiveFloor = maxOf(storedHwmEpochSec, serverEpochSec ?: 0L)
    if (effectiveFloor > 0L && (clientNowEpochSec + tol) < effectiveFloor) {
      return Evaluation(
        isTampered = true,
        nextHwmSec = effectiveFloor,
        rollbackSeconds = effectiveFloor - clientNowEpochSec,
      )
    }
    return Evaluation(
      isTampered = false,
      nextHwmSec = maxOf(effectiveFloor, clientNowEpochSec),
      rollbackSeconds = 0L,
    )
  }
}
