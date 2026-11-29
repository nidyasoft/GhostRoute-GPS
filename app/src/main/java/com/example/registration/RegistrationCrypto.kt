package com.example.registration

import java.nio.charset.StandardCharsets
import java.security.MessageDigest
import java.security.SecureRandom
import java.util.Locale
import javax.crypto.Mac
import javax.crypto.spec.SecretKeySpec

object RegistrationCrypto {
  private const val SHARED_SECRET = "GhostRoute-GPS::2026::OfflineActivation#Key!94"
  private const val HMAC_ALGORITHM = "HmacSHA256"
  private val secureRandom = SecureRandom()

  fun computeDeviceKey(androidId: String?, packageName: String): String {
    val cleanId = androidId?.trim()?.takeIf { it.isNotEmpty() } ?: "FALLBACK_DEVICE_ID"
    val material = "$cleanId:$packageName"
    val digest = MessageDigest.getInstance("SHA-256").digest(material.toByteArray(StandardCharsets.UTF_8))
    return digest.take(4).joinToString("") { byte -> String.format(Locale.US, "%02X", byte) }
  }

  fun generateRandomNumericString(length: Int = 10): String {
    require(length >= 6)
    return buildString(length) {
      append(('1'..'9').random(secureRandom.asKotlinRandom()))
      repeat(length - 1) {
        append(('0'..'9').random(secureRandom.asKotlinRandom()))
      }
    }
  }

  private fun SecureRandom.asKotlinRandom(): kotlin.random.Random =
    object : kotlin.random.Random() {
      override fun nextBits(bitCount: Int): Int = next(bitCount)
    }

  private fun SecureRandom.next(bits: Int): Int {
    val bytes = ByteArray((bits + 7) / 8)
    nextBytes(bytes)
    var acc = 0
    for (b in bytes) {
      acc = (acc shl 8) or (b.toInt() and 0xFF)
    }
    val shift = bytes.size * 8 - bits
    return acc ushr shift
  }

  fun formatRequestCode(deviceKey: String, randomDigits: String): String =
    "GR-${deviceKey.trim().uppercase(Locale.US)}-${randomDigits.trim()}"

  fun computeActivationCode(requestCode: String): String {
    val normalizedRequest = requestCode.trim().uppercase(Locale.US)
    val mac = Mac.getInstance(HMAC_ALGORITHM)
    val keySpec = SecretKeySpec(SHARED_SECRET.toByteArray(StandardCharsets.UTF_8), HMAC_ALGORITHM)
    mac.init(keySpec)
    val hmacBytes = mac.doFinal(normalizedRequest.toByteArray(StandardCharsets.UTF_8))
    val rawHex = hmacBytes.take(8).joinToString("") { b -> String.format(Locale.US, "%02X", b) }
    return rawHex.chunked(4).joinToString("-")
  }

  fun verifyActivationCode(requestCode: String, candidateCode: String): Boolean {
    val expected = computeActivationCode(requestCode).replace("-", "")
    val actual = candidateCode.replace("-", "").replace(" ", "").trim().uppercase(Locale.US)
    if (actual.length != expected.length) return false
    return MessageDigest.isEqual(
      expected.toByteArray(StandardCharsets.UTF_8),
      actual.toByteArray(StandardCharsets.UTF_8),
    )
  }
}
