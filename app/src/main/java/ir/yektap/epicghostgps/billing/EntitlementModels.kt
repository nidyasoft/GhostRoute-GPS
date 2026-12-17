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
) {
  companion object {
    fun defaults(): List<StorePlan> =
      listOf(
        StorePlan(
          skuId = ProductSkus.SUB_1M,
          billingType = PlanBillingType.SUBSCRIPTION,
          durationDays = 30,
          defaultPriceToman = 89_000L,
        ),
        StorePlan(
          skuId = ProductSkus.SUB_3M,
          billingType = PlanBillingType.SUBSCRIPTION,
          durationDays = 90,
          defaultPriceToman = 199_000L,
          isRecommended = true,
        ),
        StorePlan(
          skuId = ProductSkus.SUB_1Y,
          billingType = PlanBillingType.SUBSCRIPTION,
          durationDays = 365,
          defaultPriceToman = 540_000L,
        ),
        StorePlan(
          skuId = ProductSkus.PRO_LIFETIME,
          billingType = PlanBillingType.LIFETIME,
          durationDays = null,
          defaultPriceToman = 990_000L,
        ),
      )
  }
}

data class EntitlementState(
  val channel: DistributionChannel = ChannelConfig.channel,
  val tier: EntitlementTier = EntitlementTier.FREE,
  val activeSkuId: String? = null,
  val orderId: String? = null,
  val lastVerifiedEpochMs: Long = 0L,
  val offlineGraceUntilMs: Long = 0L,
  val elmTokenVerified: Boolean = false,
  val bazaarInstalled: Boolean = false,
  val bazaarConnected: Boolean = false,
  val bazaarLoginRequired: Boolean = false,
  val isBusy: Boolean = false,
  val lastError: String? = null,
  val availablePlans: List<StorePlan> = StorePlan.defaults(),
) {
  val hasProAccess: Boolean
    get() =
      when (tier) {
        EntitlementTier.LIFETIME -> true
        EntitlementTier.SUBSCRIBED,
        EntitlementTier.TRIAL ->
          offlineGraceUntilMs == 0L || System.currentTimeMillis() <= offlineGraceUntilMs
        EntitlementTier.FREE -> false
      }
}

data class OnboardingState(
  val hasCompletedVisualGuide: Boolean = false,
  val hasAcceptedPrivacyDisclosure: Boolean = false,
  val hasSeenPrePlayHelpPrompt: Boolean = false,
)
