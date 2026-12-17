package ir.yektap.epicghostgps.billing

import com.google.crypto.tink.subtle.Ed25519Verify
import java.nio.charset.StandardCharsets

/**
 * Verifies Ed25519 cryptographic signatures issued by Epic License Manager (ELM) across Android API 24–36.
 */
object Ed25519Verifier {

  fun verify(
    payload: String,
    signatureEncoded: String,
    publicKeyEncoded: String,
  ): Boolean {
    return runCatching {
        val pubBytes = decodeFlexibleBytes(publicKeyEncoded) ?: return false
        val sigBytes = decodeFlexibleBytes(signatureEncoded) ?: return false
        if (pubBytes.size != 32 || sigBytes.size != 64) return false
        val verifier = Ed25519Verify(pubBytes)
        verifier.verify(sigBytes, payload.toByteArray(StandardCharsets.UTF_8))
        true
      }
      .getOrDefault(false)
  }

  internal fun decodeFlexibleBytes(input: String): ByteArray? {
    val clean = input.trim().replace("\\s+".toRegex(), "")
    if (clean.isEmpty()) return null

    // 1. Hex string (64 chars for 32-byte key or 128 chars for 64-byte signature)
    if (clean.length % 2 == 0 && clean.all { it in '0'..'9' || it in 'a'..'f' || it in 'A'..'F' }) {
      return ByteArray(clean.length / 2) { idx ->
        clean.substring(idx * 2, idx * 2 + 2).toInt(16).toByte()
      }
    }

    // 2. Standard or URL-safe Base64 (API 24+ and pure JVM compatible)
    val normalized = clean.replace('-', '+').replace('_', '/')
    val padded =
      when (normalized.length % 4) {
        2 -> "$normalized=="
        3 -> "$normalized="
        else -> normalized
      }
    return decodeBase64(padded)
  }

  private fun decodeBase64(input: String): ByteArray? {
    if (input.isEmpty() || input.length % 4 != 0) return null
    val output = ArrayList<Byte>((input.length * 3) / 4)
    var i = 0
    while (i < input.length) {
      val c0 = base64Value(input[i]) ?: return null
      val c1 = base64Value(input[i + 1]) ?: return null
      val ch2 = input[i + 2]
      val ch3 = input[i + 3]

      output.add(((c0 shl 2) or (c1 ushr 4)).toByte())
      if (ch2 != '=') {
        val c2 = base64Value(ch2) ?: return null
        output.add((((c1 and 0x0F) shl 4) or (c2 ushr 2)).toByte())
        if (ch3 != '=') {
          val c3 = base64Value(ch3) ?: return null
          output.add((((c2 and 0x03) shl 6) or c3).toByte())
        }
      } else if (ch3 != '=') {
        return null
      }
      i += 4
    }
    return output.toByteArray()
  }

  private fun base64Value(ch: Char): Int? =
    when (ch) {
      in 'A'..'Z' -> ch.code - 'A'.code
      in 'a'..'z' -> ch.code - 'a'.code + 26
      in '0'..'9' -> ch.code - '0'.code + 52
      '+' -> 62
      '/' -> 63
      else -> null
    }
}
