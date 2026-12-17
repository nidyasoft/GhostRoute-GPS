package ir.yektap.epicghostgps

import com.google.crypto.tink.subtle.Ed25519Sign
import ir.yektap.epicghostgps.billing.ChannelConfig
import ir.yektap.epicghostgps.billing.Ed25519Verifier
import ir.yektap.epicghostgps.billing.EntitlementRepository
import ir.yektap.epicghostgps.billing.EntitlementTier
import ir.yektap.epicghostgps.billing.ProductSkus
import ir.yektap.epicghostgps.billing.StorePlan
import java.nio.charset.StandardCharsets
import java.util.Base64
import org.junit.Assert.assertEquals
import org.junit.Assert.assertFalse
import org.junit.Assert.assertTrue
import org.junit.Test

class EntitlementAndEd25519Test {

  @Test
  fun `ed25519 verifies valid signature and rejects tampered payload or key`() {
    val keyPair = Ed25519Sign.KeyPair.newKeyPair()
    val signer = Ed25519Sign(keyPair.privateKey)
    val payload = """{"device_id":"ABCDEF","sku":"epic_ghost_sub_3m","tier":"SUBSCRIBED"}"""
    val sigBytes = signer.sign(payload.toByteArray(StandardCharsets.UTF_8))

    val pubBase64 = Base64.getEncoder().encodeToString(keyPair.publicKey)
    val sigBase64 = Base64.getEncoder().encodeToString(sigBytes)
    val pubHex = keyPair.publicKey.joinToString("") { "%02x".format(it) }
    val sigHex = sigBytes.joinToString("") { "%02x".format(it) }

    assertTrue(Ed25519Verifier.verify(payload, sigBase64, pubBase64))
    assertTrue(Ed25519Verifier.verify(payload, sigHex, pubHex))
    assertFalse(Ed25519Verifier.verify("$payload ", sigBase64, pubBase64))
    assertFalse(Ed25519Verifier.verify(payload, sigBase64, pubHex.reversed()))
  }

  @Test
  fun `7-day offline grace expires cleanly back to FREE tier`() {
    val now = 1_700_000_000_000L
    val withinGrace = now + ChannelConfig.OFFLINE_GRACE_MILLIS - 1000L
    val expired = now + ChannelConfig.OFFLINE_GRACE_MILLIS + 1000L

    assertEquals(
      EntitlementTier.SUBSCRIBED,
      EntitlementRepository.evaluateEffectiveTier(
        cachedTier = EntitlementTier.SUBSCRIBED,
        offlineGraceUntilMs = expired,
        nowMs = withinGrace,
      ),
    )

    assertEquals(
      EntitlementTier.FREE,
      EntitlementRepository.evaluateEffectiveTier(
        cachedTier = EntitlementTier.SUBSCRIBED,
        offlineGraceUntilMs = now + 5000L,
        nowMs = now + 6000L,
      ),
    )

    // Lifetime remains active regardless of grace window
    assertEquals(
      EntitlementTier.LIFETIME,
      EntitlementRepository.evaluateEffectiveTier(
        cachedTier = EntitlementTier.LIFETIME,
        offlineGraceUntilMs = now - 99999L,
        nowMs = now,
      ),
    )
  }

  @Test
  fun `bazaar sku catalog matches expected free limits and 4 plans`() {
    assertEquals(300, ChannelConfig.FREE_SINGLE_POINT_LIMIT_SECONDS)
    val plans = StorePlan.defaults()
    assertEquals(4, plans.size)
    assertTrue(plans.any { it.skuId == ProductSkus.SUB_1M && it.durationDays == 30 })
    assertTrue(plans.any { it.skuId == ProductSkus.SUB_3M && it.isRecommended })
    assertTrue(plans.any { it.skuId == ProductSkus.SUB_1Y && it.durationDays == 365 })
    assertTrue(plans.any { it.skuId == ProductSkus.PRO_LIFETIME && it.durationDays == null })
  }
}
