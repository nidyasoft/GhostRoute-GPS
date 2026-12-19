package ir.yektap.epicghostgps.billing

enum class EntitlementTier {
  FREE,
  SUBSCRIBED,
  LIFETIME,
  TRIAL,
}

enum class PlanBillingType {
  SUBSCRIPTION,
  LIFETIME,
}

enum class ProFeatureGate {
  MULTI_WAYPOINT_ROUTE,
  ON_THE_ROADS,
  GPX_PLAYBACK,
  SAVED_ROUTES_PLAYBACK,
  VIRTUAL_JOYSTICK,
  REALISTIC_MOTION_PRO,
  UNLIMITED_SINGLE_POINT,
}

object ProductSkus {
  const val SUB_1M = "epic_ghost_sub_1m"
  const val SUB_3M = "epic_ghost_sub_3m"
  const val SUB_1Y = "epic_ghost_sub_1y"
  const val PRO_LIFETIME = "epic_ghost_pro_lifetime"

  val ALL_SUBSCRIPTIONS = listOf(SUB_1M, SUB_3M, SUB_1Y)
  val ALL_IN_APP = listOf(PRO_LIFETIME)
}

data class StorePlan(
  val skuId: String,
  val billingType: PlanBillingType,
  val durationDays: Int?,
  val defaultPriceToman: Long,
  val livePriceLabel: String? = null,
  val liveTitle: String? = null,
  val isRecommended: Boolean = false,
  val licensePrefix: String = "",
  val maxDevices: Int = 1,
  val offlineGraceDays: Int = 7,
) {
  companion object {
    /**
     * Canonical 4 plans aligned with EMSLM AppHub v5.3.2 live database (`class-emslm-apphub-db.php`)
     * and Cafe Bazaar SKU IDs.
     */
    fun defaults(): List<StorePlan> =
      listOf(
        StorePlan(
          skuId = ProductSkus.SUB_1M,
          billingType = PlanBillingType.SUBSCRIPTION,
          durationDays = 30,
          defaultPriceToman = 190_000L,
          licensePrefix = "EGG-1M",
          maxDevices = 1,
          offlineGraceDays = 7,
        ),
        StorePlan(
          skuId = ProductSkus.SUB_3M,
          billingType = PlanBillingType.SUBSCRIPTION,
          durationDays = 90,
          defaultPriceToman = 490_000L,
          isRecommended = true,
          licensePrefix = "EGG-3M",
          maxDevices = 1,
          offlineGraceDays = 10,
        ),
        StorePlan(
          skuId = ProductSkus.SUB_1Y,
          billingType = PlanBillingType.SUBSCRIPTION,
          durationDays = 365,
          defaultPriceToman = 1_290_000L,
          licensePrefix = "EGG-1Y",
          maxDevices = 2,
          offlineGraceDays = 14,
        ),
        StorePlan(
          skuId = ProductSkus.PRO_LIFETIME,
          billingType = PlanBillingType.LIFETIME,
          durationDays = null,
          defaultPriceToman = 2_900_000L,
          licensePrefix = "EGG-PRO",
          maxDevices = 3,
          offlineGraceDays = 30,
        ),
      )
  }
}

data class AppUpdateInfo(
  val updateAvailable: Boolean = false,
  val forceUpdate: Boolean = false,
  val versionCode: Int = 0,
  val versionName: String = "",
  val minSupportedVersionCode: Int = 0,
  val downloadUrl: String = "",
  val sha256: String = "",
  val changelog: String = "",
  val releasedAt: String = "",
)

data class EntitlementState(
  val channel: DistributionChannel = ChannelConfig.channel,
  val tier: EntitlementTier = EntitlementTier.FREE,
  val activeSkuId: String? = null,
  val orderId: String? = null,
  val licenseSerial: String? = null,
  val licenseKeyMasked: String? = null,
  val licenseModel: String? = null,
  val maxDevices: Int = 1,
  val offlineGraceDays: Int = 7,
  val activatedAtEpochMs: Long = 0L,
  val expiresAtEpochMs: Long = 0L, // 0L for perpetual/lifetime or unknown
  val lastVerifiedEpochMs: Long = 0L,
  val offlineGraceUntilMs: Long = 0L,
  val hwmFloorTsSec: Long = 0L,
  val lastCrlCheckEpochMs: Long = 0L,
  val isRevoked: Boolean = false,
  val isClockTampered: Boolean = false,
  val elmTokenVerified: Boolean = false,
  val bazaarInstalled: Boolean = false,
  val bazaarConnected: Boolean = false,
  val bazaarLoginRequired: Boolean = false,
  val isBusy: Boolean = false,
  val lastError: String? = null,
  val lastSyncStatus: String? = null,
  val pendingUpdate: AppUpdateInfo? = null,
  val availablePlans: List<StorePlan> = StorePlan.defaults(),
) {
  val hasProAccess: Boolean
    get() =
      if (isRevoked || isClockTampered) {
        false
      } else {
        when (tier) {
          EntitlementTier.LIFETIME -> true
          EntitlementTier.SUBSCRIBED,
          EntitlementTier.TRIAL -> {
            val now = System.currentTimeMillis()
            val graceOk = offlineGraceUntilMs == 0L || now <= offlineGraceUntilMs
            val expiryOk = expiresAtEpochMs == 0L || now <= expiresAtEpochMs
            graceOk && expiryOk
          }
          EntitlementTier.FREE -> false
        }
      }

  fun remainingMillis(nowMs: Long = System.currentTimeMillis()): Long {
    if (tier == EntitlementTier.LIFETIME || expiresAtEpochMs <= 0L) return 0L
    return (expiresAtEpochMs - nowMs).coerceAtLeast(0L)
  }

  fun isExpiringSoon(nowMs: Long = System.currentTimeMillis()): Boolean {
    if (!hasProAccess || tier == EntitlementTier.LIFETIME || expiresAtEpochMs <= 0L) return false
    val rem = expiresAtEpochMs - nowMs
    return rem in 1L..ChannelConfig.EXPIRY_WARNING_THRESHOLD_MS
  }

  fun progressFraction(nowMs: Long = System.currentTimeMillis()): Float {
    if (tier == EntitlementTier.LIFETIME) return 1f
    if (expiresAtEpochMs <= 0L) return 0f
    val startMs =
      if (activatedAtEpochMs in 1 until expiresAtEpochMs) activatedAtEpochMs
      else (expiresAtEpochMs - 30L * 24L * 3_600_000L)
    val total = (expiresAtEpochMs - startMs).toDouble()
    if (total <= 0.0) return 0f
    val rem = (expiresAtEpochMs - nowMs).toDouble()
    return (rem / total).toFloat().coerceIn(0f, 1f)
  }
}

data class OnboardingState(
  val hasCompletedVisualGuide: Boolean = false,
  val hasAcceptedPrivacyDisclosure: Boolean = false,
  val hasSeenPrePlayHelpPrompt: Boolean = false,
)

fun maskLicenseKey(raw: String?): String {
  val clean = raw?.trim().orEmpty()
  if (clean.isEmpty()) return ""
  if (clean.length <= 8) return clean.take(2) + "****" + clean.takeLast(2)
  return "${clean.take(6)}••••${clean.takeLast(4)}"
}
