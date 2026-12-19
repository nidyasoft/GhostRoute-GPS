package ir.yektap.epicghostgps

import com.google.crypto.tink.subtle.Ed25519Sign
import ir.yektap.epicghostgps.billing.ChannelConfig
import ir.yektap.epicghostgps.billing.CompactTokenResult
import ir.yektap.epicghostgps.billing.Ed25519Verifier
import ir.yektap.epicghostgps.billing.EntitlementState
import ir.yektap.epicghostgps.billing.EntitlementTier
import ir.yektap.epicghostgps.billing.HwmClockGuard
import ir.yektap.epicghostgps.billing.RetrofitElmLicenseGateway
import ir.yektap.epicghostgps.billing.JalaliDateFormatter
import ir.yektap.epicghostgps.billing.ProductSkus
import ir.yektap.epicghostgps.billing.StorePlan
import ir.yektap.epicghostgps.model.AppLanguage
import java.nio.charset.StandardCharsets
import java.util.Calendar
import java.util.TimeZone
import org.junit.Assert.assertEquals
import org.junit.Assert.assertFalse
import org.junit.Assert.assertNull
import org.junit.Assert.assertTrue
import org.junit.Test

class AppHubIntegrationTest {

  @Test
  fun `jalali converter handles known dates and leap years accurately`() {
    // 2025-03-20 -> 1403-12-30 (1403 is Jalali leap year)
    assertTrue(JalaliDateFormatter.isJalaliLeapYear(1403))
    assertFalse(JalaliDateFormatter.isJalaliLeapYear(1404))
    assertEquals(Triple(1403, 12, 30), JalaliDateFormatter.gregorianToJalali(2025, 3, 20))
    // 2025-03-21 -> 1404-01-01 (Nowruz 1404)
    assertEquals(Triple(1404, 1, 1), JalaliDateFormatter.gregorianToJalali(2025, 3, 21))
    // 2026-03-21 -> 1405-01-01 (Nowruz 1405)
    assertEquals(Triple(1405, 1, 1), JalaliDateFormatter.gregorianToJalali(2026, 3, 21))
  }

  @Test
  fun `jalali full expiry formatter renders Tehran weekday and 24h time`() {
    val cal = Calendar.getInstance(TimeZone.getTimeZone("UTC"))
    cal.set(2026, Calendar.MARCH, 21, 15, 5, 0) // 18:35 IRST (+03:30)
    cal.set(Calendar.MILLISECOND, 0)
    val epochMs = cal.timeInMillis

    val fa = JalaliDateFormatter.formatFullExpiryDateTime(epochMs, AppLanguage.FA)
    assertTrue("Expected year 1405 in '$fa'", fa.contains("1405"))
    assertTrue("Expected Farvardin in '$fa'", fa.contains("فروردین"))
    assertTrue("Expected Saturday in '$fa'", fa.contains("شنبه"))
    assertTrue("Expected Tehran time 18:35 in '$fa'", fa.contains("18:35"))

    val en = JalaliDateFormatter.formatFullExpiryDateTime(epochMs, AppLanguage.EN)
    assertTrue(en.contains("1405") && en.contains("Farvardin") && en.contains("18:35"))
  }

  @Test
  fun `remaining time formatter shows days and hours, hours and minutes, and expired`() {
    val hourMs = 3_600_000L
    val dayMs = 24L * hourMs
    assertEquals(
      "23 روز و 14 ساعت",
      JalaliDateFormatter.formatRemainingDaysHours(23 * dayMs + 14 * hourMs, AppLanguage.FA),
    )
    assertEquals(
      "5 ساعت و 20 دقیقه",
      JalaliDateFormatter.formatRemainingDaysHours(5 * hourMs + 20 * 60_000L, AppLanguage.FA),
    )
    assertEquals(
      "منقضی‌شده",
      JalaliDateFormatter.formatRemainingDaysHours(0L, AppLanguage.FA),
    )
    assertEquals(
      "2d 6h",
      JalaliDateFormatter.formatRemainingDaysHours(2 * dayMs + 6 * hourMs, AppLanguage.EN),
    )
  }

  @Test
  fun `server timestamp parser supports mysql, iso, epoch seconds, and perpetual zero`() {
    assertNull(JalaliDateFormatter.parseServerTimestampMs(null))
    assertNull(JalaliDateFormatter.parseServerTimestampMs(""))
    assertNull(JalaliDateFormatter.parseServerTimestampMs("0"))
    assertEquals(1_760_000_000_000L, JalaliDateFormatter.parseServerTimestampMs("1760000000"))
    assertTrue((JalaliDateFormatter.parseServerTimestampMs("2026-12-19 14:30:00") ?: 0L) > 0L)
    assertTrue((JalaliDateFormatter.parseServerTimestampMs("2026-12-19T14:30:00Z") ?: 0L) > 0L)
  }

  @Test
  fun `compact ELM-V1 and ELM-CRL-V1 tokens verify signature over canonicalB64`() {
    val keyPair = Ed25519Sign.KeyPair.newKeyPair()
    val signer = Ed25519Sign(keyPair.privateKey)
    val pubHex = keyPair.publicKey.joinToString("") { "%02x".format(it) }

    val payloadJson = """{"serial":"EGG-3M-TEST","license_model":"subscription","expires_at":1800000000}"""
    val canonicalB64 = Ed25519Verifier.encodeBase64UrlNoPadding(payloadJson.toByteArray(StandardCharsets.UTF_8))
    val sigBytes = signer.sign(canonicalB64.toByteArray(StandardCharsets.UTF_8))
    val sigB64 = Ed25519Verifier.encodeBase64UrlNoPadding(sigBytes)

    val validLicenseToken = "${ChannelConfig.TOKEN_PREFIX}.$canonicalB64.$sigB64"
    val validResult = Ed25519Verifier.verifyCompactToken(validLicenseToken, ChannelConfig.TOKEN_PREFIX, pubHex)
    assertTrue(validResult is CompactTokenResult.Valid)
    assertEquals(payloadJson, (validResult as CompactTokenResult.Valid).payloadJson)

    // Wrong prefix must fail
    val wrongPrefix = Ed25519Verifier.verifyCompactToken(validLicenseToken, ChannelConfig.CRL_PREFIX, pubHex)
    assertTrue(wrongPrefix is CompactTokenResult.Invalid)

    // CRL token prefix passes when matching
    val validCrlToken = "${ChannelConfig.CRL_PREFIX}.$canonicalB64.$sigB64"
    assertTrue(
      Ed25519Verifier.verifyCompactToken(validCrlToken, ChannelConfig.CRL_PREFIX, pubHex)
        is CompactTokenResult.Valid
    )

    // Tampered payload must fail
    val tamperedB64 = Ed25519Verifier.encodeBase64UrlNoPadding("$payloadJson ".toByteArray(StandardCharsets.UTF_8))
    assertTrue(
      Ed25519Verifier.verifyCompactToken("${ChannelConfig.TOKEN_PREFIX}.$tamperedB64.$sigB64", ChannelConfig.TOKEN_PREFIX, pubHex)
        is CompactTokenResult.Invalid
    )
  }

  @Test
  fun `hwm clock guard allows minor drift and flags rollback beyond 120s`() {
    val floor = 1_750_000_000L
    val okProgress = HwmClockGuard.evaluate(clientNowEpochSec = floor + 60L, storedHwmEpochSec = floor)
    assertFalse(okProgress.isTampered)
    assertEquals(floor + 60L, okProgress.nextHwmSec)

    val okDrift = HwmClockGuard.evaluate(clientNowEpochSec = floor - 90L, storedHwmEpochSec = floor)
    assertFalse(okDrift.isTampered)
    assertEquals(floor, okDrift.nextHwmSec)

    val tampered = HwmClockGuard.evaluate(clientNowEpochSec = floor - 300L, storedHwmEpochSec = floor)
    assertTrue(tampered.isTampered)
    assertEquals(300L, tampered.rollbackSeconds)
    assertEquals(floor, tampered.nextHwmSec)
  }

  @Test
  fun `entitlement state flags expiring soon, revocation, clock tamper, and lifetime`() {
    val now = System.currentTimeMillis()
    val expiring =
      EntitlementState(
        tier = EntitlementTier.SUBSCRIBED,
        expiresAtEpochMs = now + 24L * 3_600_000L,
        offlineGraceUntilMs = now + 7L * 24L * 3_600_000L,
      )
    assertTrue(expiring.hasProAccess)
    assertTrue(expiring.isExpiringSoon(now))

    assertFalse(expiring.copy(isRevoked = true).hasProAccess)
    assertFalse(expiring.copy(isClockTampered = true).hasProAccess)

    val lifetime =
      EntitlementState(
        tier = EntitlementTier.LIFETIME,
        expiresAtEpochMs = 0L,
      )
    assertTrue(lifetime.hasProAccess)
    assertFalse(lifetime.isExpiringSoon(now))
    assertEquals(1f, lifetime.progressFraction(now), 0.001f)
  }

  @Test
  fun `canonical plans match live apphub pricing and prefixes`() {
    val bySku = StorePlan.defaults().associateBy { it.skuId }
    assertEquals(190_000L, bySku[ProductSkus.SUB_1M]?.defaultPriceToman)
    assertEquals("EGG-1M", bySku[ProductSkus.SUB_1M]?.licensePrefix)
    assertEquals(490_000L, bySku[ProductSkus.SUB_3M]?.defaultPriceToman)
    assertEquals(10, bySku[ProductSkus.SUB_3M]?.offlineGraceDays)
    assertEquals(1_290_000L, bySku[ProductSkus.SUB_1Y]?.defaultPriceToman)
    assertEquals(2, bySku[ProductSkus.SUB_1Y]?.maxDevices)
    assertEquals(2_900_000L, bySku[ProductSkus.PRO_LIFETIME]?.defaultPriceToman)
    assertEquals(3, bySku[ProductSkus.PRO_LIFETIME]?.maxDevices)
    assertEquals(30, bySku[ProductSkus.PRO_LIFETIME]?.offlineGraceDays)
  }

  @Test
  fun `apphub error codes map to friendly persian messages`() {
    assertTrue(RetrofitElmLicenseGateway.mapFriendlyErrorMessage("apphub_device_limit", "").contains("دستگاه"))
    assertTrue(RetrofitElmLicenseGateway.mapFriendlyErrorMessage("apphub_transfer_cooldown", "").contains("انتقال"))
    assertTrue(RetrofitElmLicenseGateway.mapFriendlyErrorMessage("apphub_clock_tamper", "").contains("ساعت"))
    assertTrue(RetrofitElmLicenseGateway.mapFriendlyErrorMessage("apphub_license_revoked", "").contains("ابطال"))
  }
}
