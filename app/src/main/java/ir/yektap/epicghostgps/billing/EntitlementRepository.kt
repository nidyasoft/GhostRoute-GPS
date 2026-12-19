package ir.yektap.epicghostgps.billing

import android.content.Context
import androidx.datastore.core.DataStore
import androidx.datastore.preferences.core.Preferences
import androidx.datastore.preferences.core.booleanPreferencesKey
import androidx.datastore.preferences.core.edit
import androidx.datastore.preferences.core.intPreferencesKey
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
  val licenseKeyRaw: String? = null,
  val licenseSerial: String? = null,
  val licenseModel: String? = null,
  val maxDevices: Int = 1,
  val offlineGraceDays: Int = 7,
  val activatedAtEpochMs: Long = 0L,
  val expiresAtEpochMs: Long = 0L,
  val lastVerifiedEpochMs: Long = 0L,
  val offlineGraceUntilMs: Long = 0L,
  val hwmFloorTsSec: Long = 0L,
  val lastCrlCheckEpochMs: Long = 0L,
  val isRevoked: Boolean = false,
  val isClockTampered: Boolean = false,
  val elmTokenPayload: String? = null,
  val elmTokenSignature: String? = null,
)

class EntitlementRepository(private val context: Context) {

  private object Keys {
    val TIER = stringPreferencesKey("entitlement_tier")
    val ACTIVE_SKU = stringPreferencesKey("active_sku_id")
    val ORDER_ID = stringPreferencesKey("order_id")
    val PURCHASE_TOKEN = stringPreferencesKey("purchase_token")
    val LICENSE_KEY_RAW = stringPreferencesKey("elm_license_key_raw")
    val LICENSE_SERIAL = stringPreferencesKey("elm_license_serial")
    val LICENSE_MODEL = stringPreferencesKey("elm_license_model")
    val MAX_DEVICES = intPreferencesKey("elm_max_devices")
    val OFFLINE_GRACE_DAYS = intPreferencesKey("elm_offline_grace_days")
    val ACTIVATED_AT_MS = longPreferencesKey("elm_activated_at_ms")
    val EXPIRES_AT_MS = longPreferencesKey("elm_expires_at_ms")
    val LAST_VERIFIED_MS = longPreferencesKey("last_verified_epoch_ms")
    val OFFLINE_GRACE_UNTIL_MS = longPreferencesKey("offline_grace_until_ms")
    val HWM_FLOOR_TS_SEC = longPreferencesKey("elm_hwm_floor_ts_sec")
    val LAST_CRL_CHECK_MS = longPreferencesKey("elm_last_crl_check_ms")
    val IS_REVOKED = booleanPreferencesKey("elm_is_revoked")
    val IS_CLOCK_TAMPERED = booleanPreferencesKey("elm_is_clock_tampered")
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
    val nowMs = System.currentTimeMillis()
    val nowSec = nowMs / 1000L

    val hwmEval =
      HwmClockGuard.evaluate(
        clientNowEpochSec = nowSec,
        storedHwmEpochSec = cached.hwmFloorTsSec,
      )
    val clockTampered = cached.isClockTampered || hwmEval.isTampered

    val effectiveTier =
      if (cached.isRevoked || clockTampered) {
        EntitlementTier.FREE
      } else {
        evaluateEffectiveTier(
          cachedTier = cached.tier,
          offlineGraceUntilMs = cached.offlineGraceUntilMs,
          expiresAtEpochMs = cached.expiresAtEpochMs,
          nowMs = nowMs,
        )
      }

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
        licenseSerial = cached.licenseSerial,
        licenseKeyMasked = maskLicenseKey(cached.licenseKeyRaw ?: cached.orderId),
        licenseModel = cached.licenseModel,
        maxDevices = cached.maxDevices,
        offlineGraceDays = cached.offlineGraceDays,
        activatedAtEpochMs = cached.activatedAtEpochMs,
        expiresAtEpochMs = cached.expiresAtEpochMs,
        lastVerifiedEpochMs = cached.lastVerifiedEpochMs,
        offlineGraceUntilMs = cached.offlineGraceUntilMs,
        hwmFloorTsSec = hwmEval.nextHwmSec,
        lastCrlCheckEpochMs = cached.lastCrlCheckEpochMs,
        isRevoked = cached.isRevoked,
        isClockTampered = clockTampered,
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
      prefs[Keys.IS_REVOKED] = false
      prefs[Keys.IS_CLOCK_TAMPERED] = false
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
        isRevoked = false,
        isClockTampered = false,
        elmTokenVerified =
          current.elmTokenVerified ||
            (!elmTokenPayload.isNullOrBlank() && !elmTokenSignature.isNullOrBlank()),
        lastError = null,
      )
    }
  }

  suspend fun persistAppHubLicense(license: ElmVerifiedLicense) {
    val nowMs = System.currentTimeMillis()
    val graceMs =
      if (license.tier == EntitlementTier.LIFETIME) 0L
      else {
        val graceDaysMs = license.offlineGraceDays.coerceAtLeast(1) * 86_400_000L
        val candidate = nowMs + graceDaysMs
        if (license.expiresAtMs > 0L) minOf(candidate, license.expiresAtMs) else candidate
      }

    val parts = license.compactToken.split('.')
    val canonicalB64 = if (parts.size == 3) parts[1] else null
    val sigB64 = if (parts.size == 3) parts[2] else null
    val nextHwm = maxOf(license.hwmFloorTsSec, license.serverTsSec, nowMs / 1000L)

    context.entitlementDataStore.edit { prefs ->
      prefs[Keys.TIER] = license.tier.name
      if (license.activeSkuId != null) prefs[Keys.ACTIVE_SKU] = license.activeSkuId
      else prefs.remove(Keys.ACTIVE_SKU)
      prefs[Keys.ORDER_ID] = license.serial.ifEmpty { license.licenseKey }
      prefs[Keys.LICENSE_KEY_RAW] = license.licenseKey
      prefs[Keys.LICENSE_SERIAL] = license.serial
      prefs[Keys.LICENSE_MODEL] = license.licenseModel
      prefs[Keys.MAX_DEVICES] = license.maxDevices
      prefs[Keys.OFFLINE_GRACE_DAYS] = license.offlineGraceDays
      prefs[Keys.ACTIVATED_AT_MS] = license.issuedAtMs
      prefs[Keys.EXPIRES_AT_MS] = license.expiresAtMs
      prefs[Keys.LAST_VERIFIED_MS] = nowMs
      prefs[Keys.OFFLINE_GRACE_UNTIL_MS] = graceMs
      prefs[Keys.HWM_FLOOR_TS_SEC] = nextHwm
      prefs[Keys.IS_REVOKED] = false
      prefs[Keys.IS_CLOCK_TAMPERED] = false
      if (canonicalB64 != null) prefs[Keys.ELM_TOKEN_PAYLOAD] = canonicalB64
      if (sigB64 != null) prefs[Keys.ELM_TOKEN_SIGNATURE] = sigB64
    }

    _entitlementState.update { current ->
      current.copy(
        tier = license.tier,
        activeSkuId = license.activeSkuId,
        orderId = license.serial.ifEmpty { license.licenseKey },
        licenseSerial = license.serial,
        licenseKeyMasked = maskLicenseKey(license.licenseKey),
        licenseModel = license.licenseModel,
        maxDevices = license.maxDevices,
        offlineGraceDays = license.offlineGraceDays,
        activatedAtEpochMs = license.issuedAtMs,
        expiresAtEpochMs = license.expiresAtMs,
        lastVerifiedEpochMs = nowMs,
        offlineGraceUntilMs = graceMs,
        hwmFloorTsSec = nextHwm,
        isRevoked = false,
        isClockTampered = false,
        elmTokenVerified = license.tokenVerified,
        lastError = null,
      )
    }
  }

  suspend fun markRevoked(reason: String) {
    context.entitlementDataStore.edit { prefs ->
      prefs[Keys.IS_REVOKED] = true
      prefs[Keys.TIER] = EntitlementTier.FREE.name
    }
    _entitlementState.update { it.copy(tier = EntitlementTier.FREE, isRevoked = true, lastError = reason) }
  }

  suspend fun markClockTampered(reason: String, hwmFloorTsSec: Long) {
    context.entitlementDataStore.edit { prefs ->
      prefs[Keys.IS_CLOCK_TAMPERED] = true
      if (hwmFloorTsSec > 0L) prefs[Keys.HWM_FLOOR_TS_SEC] = hwmFloorTsSec
    }
    _entitlementState.update {
      it.copy(isClockTampered = true, hwmFloorTsSec = maxOf(it.hwmFloorTsSec, hwmFloorTsSec), lastError = reason)
    }
  }

  suspend fun recordCrlCheckTimestamp(epochMs: Long) {
    context.entitlementDataStore.edit { prefs -> prefs[Keys.LAST_CRL_CHECK_MS] = epochMs }
    _entitlementState.update { it.copy(lastCrlCheckEpochMs = epochMs) }
  }

  suspend fun persistElmToken(payload: String, signature: String) {
    context.entitlementDataStore.edit { prefs ->
      prefs[Keys.ELM_TOKEN_PAYLOAD] = payload
      prefs[Keys.ELM_TOKEN_SIGNATURE] = signature
    }
    _entitlementState.update { it.copy(elmTokenVerified = true) }
  }

  suspend fun clearWebsiteLicense() {
    context.entitlementDataStore.edit { prefs ->
      prefs[Keys.TIER] = EntitlementTier.FREE.name
      prefs.remove(Keys.ACTIVE_SKU)
      prefs.remove(Keys.ORDER_ID)
      prefs.remove(Keys.LICENSE_KEY_RAW)
      prefs.remove(Keys.LICENSE_SERIAL)
      prefs.remove(Keys.LICENSE_MODEL)
      prefs.remove(Keys.ACTIVATED_AT_MS)
      prefs.remove(Keys.EXPIRES_AT_MS)
      prefs.remove(Keys.OFFLINE_GRACE_UNTIL_MS)
      prefs.remove(Keys.ELM_TOKEN_PAYLOAD)
      prefs.remove(Keys.ELM_TOKEN_SIGNATURE)
      prefs[Keys.IS_REVOKED] = false
      prefs[Keys.IS_CLOCK_TAMPERED] = false
    }
    _entitlementState.update { current ->
      current.copy(
        tier = EntitlementTier.FREE,
        activeSkuId = null,
        orderId = null,
        licenseSerial = null,
        licenseKeyMasked = null,
        licenseModel = null,
        activatedAtEpochMs = 0L,
        expiresAtEpochMs = 0L,
        offlineGraceUntilMs = 0L,
        isRevoked = false,
        isClockTampered = false,
        elmTokenVerified = false,
        lastError = null,
      )
    }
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
      licenseKeyRaw = prefs[Keys.LICENSE_KEY_RAW],
      licenseSerial = prefs[Keys.LICENSE_SERIAL],
      licenseModel = prefs[Keys.LICENSE_MODEL],
      maxDevices = prefs[Keys.MAX_DEVICES] ?: 1,
      offlineGraceDays = prefs[Keys.OFFLINE_GRACE_DAYS] ?: 7,
      activatedAtEpochMs = prefs[Keys.ACTIVATED_AT_MS] ?: 0L,
      expiresAtEpochMs = prefs[Keys.EXPIRES_AT_MS] ?: 0L,
      lastVerifiedEpochMs = prefs[Keys.LAST_VERIFIED_MS] ?: 0L,
      offlineGraceUntilMs = prefs[Keys.OFFLINE_GRACE_UNTIL_MS] ?: 0L,
      hwmFloorTsSec = prefs[Keys.HWM_FLOOR_TS_SEC] ?: 0L,
      lastCrlCheckEpochMs = prefs[Keys.LAST_CRL_CHECK_MS] ?: 0L,
      isRevoked = prefs[Keys.IS_REVOKED] ?: false,
      isClockTampered = prefs[Keys.IS_CLOCK_TAMPERED] ?: false,
      elmTokenPayload = prefs[Keys.ELM_TOKEN_PAYLOAD],
      elmTokenSignature = prefs[Keys.ELM_TOKEN_SIGNATURE],
    )
  }

  companion object {
    fun evaluateEffectiveTier(
      cachedTier: EntitlementTier,
      offlineGraceUntilMs: Long,
      expiresAtEpochMs: Long = 0L,
      nowMs: Long,
    ): EntitlementTier =
      when (cachedTier) {
        EntitlementTier.LIFETIME -> EntitlementTier.LIFETIME
        EntitlementTier.SUBSCRIBED,
        EntitlementTier.TRIAL -> {
          val graceOk = offlineGraceUntilMs == 0L || nowMs <= offlineGraceUntilMs
          val expiryOk = expiresAtEpochMs == 0L || nowMs <= expiresAtEpochMs
          if (graceOk && expiryOk) cachedTier else EntitlementTier.FREE
        }
        EntitlementTier.FREE -> EntitlementTier.FREE
      }
  }
}
