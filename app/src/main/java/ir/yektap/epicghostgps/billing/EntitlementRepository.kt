package ir.yektap.epicghostgps.billing

import android.content.Context
import androidx.datastore.core.DataStore
import androidx.datastore.preferences.core.Preferences
import androidx.datastore.preferences.core.booleanPreferencesKey
import androidx.datastore.preferences.core.edit
import androidx.datastore.preferences.core.longPreferencesKey
import androidx.datastore.preferences.core.stringPreferencesKey
import androidx.datastore.preferences.preferencesDataStore
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.flow.map
import kotlinx.coroutines.flow.update

private val Context.entitlementDataStore: DataStore<Preferences> by
  preferencesDataStore(name = "ghostroute_entitlement")

data class CachedEntitlementRecord(
  val tier: EntitlementTier = EntitlementTier.FREE,
  val activeSkuId: String? = null,
  val orderId: String? = null,
  val purchaseToken: String? = null,
  val lastVerifiedEpochMs: Long = 0L,
  val offlineGraceUntilMs: Long = 0L,
  val elmTokenPayload: String? = null,
  val elmTokenSignature: String? = null,
)

class EntitlementRepository(private val context: Context) {

  private object Keys {
    val TIER = stringPreferencesKey("entitlement_tier")
    val ACTIVE_SKU = stringPreferencesKey("active_sku_id")
    val ORDER_ID = stringPreferencesKey("order_id")
    val PURCHASE_TOKEN = stringPreferencesKey("purchase_token")
    val LAST_VERIFIED_MS = longPreferencesKey("last_verified_epoch_ms")
    val OFFLINE_GRACE_UNTIL_MS = longPreferencesKey("offline_grace_until_ms")
    val ELM_TOKEN_PAYLOAD = stringPreferencesKey("elm_token_payload")
    val ELM_TOKEN_SIGNATURE = stringPreferencesKey("elm_token_signature")

    val COMPLETED_VISUAL_GUIDE = booleanPreferencesKey("completed_visual_guide")
    val ACCEPTED_PRIVACY_DISCLOSURE = booleanPreferencesKey("accepted_privacy_disclosure")
    val SEEN_PRE_PLAY_HELP_PROMPT = booleanPreferencesKey("seen_pre_play_help_prompt")
  }

  private val _entitlementState = MutableStateFlow(EntitlementState())
  val entitlementState: StateFlow<EntitlementState> = _entitlementState.asStateFlow()

  val onboardingFlow: Flow<OnboardingState> =
    context.entitlementDataStore.data.map { prefs ->
      OnboardingState(
        hasCompletedVisualGuide = prefs[Keys.COMPLETED_VISUAL_GUIDE] ?: false,
        hasAcceptedPrivacyDisclosure = prefs[Keys.ACCEPTED_PRIVACY_DISCLOSURE] ?: false,
        hasSeenPrePlayHelpPrompt = prefs[Keys.SEEN_PRE_PLAY_HELP_PROMPT] ?: false,
      )
    }

  suspend fun hydrateFromCache() {
    val prefs = context.entitlementDataStore.data.first()
    val cached = readCachedRecord(prefs)
    val effectiveTier =
      evaluateEffectiveTier(
        cachedTier = cached.tier,
        offlineGraceUntilMs = cached.offlineGraceUntilMs,
        nowMs = System.currentTimeMillis(),
      )

    val elmVerified =
      !cached.elmTokenPayload.isNullOrBlank() &&
        !cached.elmTokenSignature.isNullOrBlank() &&
        (ChannelConfig.elmEd25519PublicKeyOrNull?.let { pub ->
          Ed25519Verifier.verify(cached.elmTokenPayload, cached.elmTokenSignature, pub)
        } ?: true)

    _entitlementState.update { current ->
      current.copy(
        channel = ChannelConfig.channel,
        tier = effectiveTier,
        activeSkuId = if (effectiveTier == EntitlementTier.FREE) null else cached.activeSkuId,
        orderId = if (effectiveTier == EntitlementTier.FREE) null else cached.orderId,
        lastVerifiedEpochMs = cached.lastVerifiedEpochMs,
        offlineGraceUntilMs = cached.offlineGraceUntilMs,
        elmTokenVerified = elmVerified,
      )
    }
  }

  suspend fun persistVerifiedEntitlement(
    tier: EntitlementTier,
    skuId: String?,
    orderId: String?,
    purchaseToken: String?,
    offlineGraceUntilMs: Long =
      if (tier == EntitlementTier.LIFETIME || tier == EntitlementTier.FREE) 0L
      else System.currentTimeMillis() + ChannelConfig.OFFLINE_GRACE_MILLIS,
    elmTokenPayload: String? = null,
    elmTokenSignature: String? = null,
  ) {
    val nowMs = System.currentTimeMillis()
    context.entitlementDataStore.edit { prefs ->
      prefs[Keys.TIER] = tier.name
      if (skuId != null) prefs[Keys.ACTIVE_SKU] = skuId else prefs.remove(Keys.ACTIVE_SKU)
      if (orderId != null) prefs[Keys.ORDER_ID] = orderId else prefs.remove(Keys.ORDER_ID)
      if (purchaseToken != null) prefs[Keys.PURCHASE_TOKEN] = purchaseToken
      else prefs.remove(Keys.PURCHASE_TOKEN)
      prefs[Keys.LAST_VERIFIED_MS] = nowMs
      prefs[Keys.OFFLINE_GRACE_UNTIL_MS] = offlineGraceUntilMs
      if (elmTokenPayload != null) prefs[Keys.ELM_TOKEN_PAYLOAD] = elmTokenPayload
      if (elmTokenSignature != null) prefs[Keys.ELM_TOKEN_SIGNATURE] = elmTokenSignature
    }

    _entitlementState.update { current ->
      current.copy(
        tier = tier,
        activeSkuId = skuId,
        orderId = orderId,
        lastVerifiedEpochMs = nowMs,
        offlineGraceUntilMs = offlineGraceUntilMs,
        elmTokenVerified =
          current.elmTokenVerified ||
            (!elmTokenPayload.isNullOrBlank() && !elmTokenSignature.isNullOrBlank()),
        lastError = null,
      )
    }
  }

  suspend fun persistElmToken(payload: String, signature: String) {
    context.entitlementDataStore.edit { prefs ->
      prefs[Keys.ELM_TOKEN_PAYLOAD] = payload
      prefs[Keys.ELM_TOKEN_SIGNATURE] = signature
    }
    _entitlementState.update { it.copy(elmTokenVerified = true) }
  }

  suspend fun downgradeToFree() {
    persistVerifiedEntitlement(
      tier = EntitlementTier.FREE,
      skuId = null,
      orderId = null,
      purchaseToken = null,
      offlineGraceUntilMs = 0L,
    )
  }

  suspend fun getCachedRecord(): CachedEntitlementRecord =
    readCachedRecord(context.entitlementDataStore.data.first())

  fun updateRuntimeStatus(transform: (EntitlementState) -> EntitlementState) {
    _entitlementState.update(transform)
  }

  suspend fun markVisualGuideCompleted() {
    context.entitlementDataStore.edit { prefs -> prefs[Keys.COMPLETED_VISUAL_GUIDE] = true }
  }

  suspend fun markPrivacyDisclosureAccepted() {
    context.entitlementDataStore.edit { prefs -> prefs[Keys.ACCEPTED_PRIVACY_DISCLOSURE] = true }
  }

  suspend fun markPrePlayHelpPromptSeen() {
    context.entitlementDataStore.edit { prefs -> prefs[Keys.SEEN_PRE_PLAY_HELP_PROMPT] = true }
  }

  private fun readCachedRecord(prefs: Preferences): CachedEntitlementRecord {
    val tier =
      prefs[Keys.TIER]?.let { raw -> runCatching { EntitlementTier.valueOf(raw) }.getOrNull() }
        ?: EntitlementTier.FREE
    return CachedEntitlementRecord(
      tier = tier,
      activeSkuId = prefs[Keys.ACTIVE_SKU],
      orderId = prefs[Keys.ORDER_ID],
      purchaseToken = prefs[Keys.PURCHASE_TOKEN],
      lastVerifiedEpochMs = prefs[Keys.LAST_VERIFIED_MS] ?: 0L,
      offlineGraceUntilMs = prefs[Keys.OFFLINE_GRACE_UNTIL_MS] ?: 0L,
      elmTokenPayload = prefs[Keys.ELM_TOKEN_PAYLOAD],
      elmTokenSignature = prefs[Keys.ELM_TOKEN_SIGNATURE],
    )
  }

  companion object {
    fun evaluateEffectiveTier(
      cachedTier: EntitlementTier,
      offlineGraceUntilMs: Long,
      nowMs: Long,
    ): EntitlementTier =
      when (cachedTier) {
        EntitlementTier.LIFETIME -> EntitlementTier.LIFETIME
        EntitlementTier.SUBSCRIBED,
        EntitlementTier.TRIAL ->
          if (offlineGraceUntilMs == 0L || nowMs <= offlineGraceUntilMs) cachedTier
          else EntitlementTier.FREE
        EntitlementTier.FREE -> EntitlementTier.FREE
      }
  }
}
