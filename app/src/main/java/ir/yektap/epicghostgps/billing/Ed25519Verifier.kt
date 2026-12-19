package ir.yektap.epicghostgps.billing

import com.google.crypto.tink.subtle.Ed25519Verify
import java.nio.charset.StandardCharsets

sealed interface CompactTokenResult {
  data class Valid(
    val prefix: String,
    val canonicalB64: String,
    val signatureB64: String,
    val payloadJson: String,
  ) : CompactTokenResult

  data class Invalid(val reason: String) : CompactTokenResult
}

/**
 * Verifies Ed25519 signatures issued by EMSLM AppHub v5.3.2 across Android API 24–36 and pure JVM.
 *
 * CRITICAL: EMSLM computes Ed25519 signatures over the exact UTF-8 bytes of the `canonicalB64`
 * segment between the two dots (`PREFIX.canonicalB64.sigB64`), NOT over raw JSON bytes.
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

  /**
   * Verifies a compact EMSLM token formatted as `PREFIX.canonicalB64.sigB64`.
   * Checks the prefix, Ed25519 signature over `canonicalB64`, and decodes the payload JSON.
   */
  fun verifyCompactToken(
    compactToken: String,
    expectedPrefix: String = ChannelConfig.TOKEN_PREFIX,
    publicKeyEncoded: String,
  ): CompactTokenResult {
    val clean = compactToken.trim()
    val parts = clean.split('.')
    if (parts.size != 3) {
      return CompactTokenResult.Invalid("Malformed compact token segment count")
    }
    val prefix = parts[0].trim()
    val canonicalB64 = parts[1].trim()
    val sigB64 = parts[2].trim()

    if (expectedPrefix.isNotEmpty() && !prefix.equals(expectedPrefix, ignoreCase = false)) {
      return CompactTokenResult.Invalid("Unexpected token prefix: $prefix")
    }
    if (canonicalB64.isEmpty() || sigB64.isEmpty()) {
      return CompactTokenResult.Invalid("Empty token payload or signature")
    }
    if (!verify(canonicalB64, sigB64, publicKeyEncoded)) {
      return CompactTokenResult.Invalid("Ed25519 signature verification failed")
    }
    val jsonBytes =
      decodeBase64Url(canonicalB64)
        ?: return CompactTokenResult.Invalid("Invalid base64url payload")
    val jsonString = String(jsonBytes, StandardCharsets.UTF_8)
    return CompactTokenResult.Valid(
      prefix = prefix,
      canonicalB64 = canonicalB64,
      signatureB64 = sigB64,
      payloadJson = jsonString,
    )
  }

  /**
   * Decodes a compact token payload WITHOUT signature verification (only for extracting metadata
   * when public key is not yet configured in local dev builds).
   */
  fun decodeCompactPayloadUnsafe(compactToken: String): String? {
    val parts = compactToken.trim().split('.')
    if (parts.size != 3) return null
    val jsonBytes = decodeBase64Url(parts[1].trim()) ?: return null
    return String(jsonBytes, StandardCharsets.UTF_8)
  }

  fun decodeBase64Url(input: String): ByteArray? {
    val clean = input.trim().replace("\\s+".toRegex(), "")
    if (clean.isEmpty()) return null
    val normalized = clean.replace('-', '+').replace('_', '/')
    val padded =
      when (normalized.length % 4) {
        2 -> "$normalized=="
        3 -> "$normalized="
        1 -> return null
        else -> normalized
      }
    return decodeBase64(padded)
  }

  fun encodeBase64UrlNoPadding(bytes: ByteArray): String {
    val table = "ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-_"
    val out = StringBuilder((bytes.size * 4 + 2) / 3)
    var i = 0
    while (i < bytes.size) {
      val b0 = bytes[i].toInt() and 0xFF
      val has1 = i + 1 < bytes.size
      val has2 = i + 2 < bytes.size
      val b1 = if (has1) bytes[i + 1].toInt() and 0xFF else 0
      val b2 = if (has2) bytes[i + 2].toInt() and 0xFF else 0

      out.append(table[(b0 ushr 2) and 0x3F])
      out.append(table[((b0 and 0x03) shl 4) or ((b1 ushr 4) and 0x0F)])
      if (has1) {
        out.append(table[((b1 and 0x0F) shl 2) or ((b2 ushr 6) and 0x03)])
      }
      if (has2) {
        out.append(table[b2 and 0x3F])
      }
      i += 3
    }
    return out.toString()
  }

  internal fun decodeFlexibleBytes(input: String): ByteArray? {
    val clean = input.trim().replace("\\s+".toRegex(), "")
    if (clean.isEmpty()) return null

    // 1. Hex string (64 chars for 32-byte key or 128 chars for 64-byte signature)
    if (
      clean.length % 2 == 0 && clean.all { it in '0'..'9' || it in 'a'..'f' || it in 'A'..'F' }
    ) {
      return ByteArray(clean.length / 2) { idx ->
        clean.substring(idx * 2, idx * 2 + 2).toInt(16).toByte()
      }
    }

    // 2. Standard or URL-safe Base64 (API 24+ and pure JVM compatible)
    return decodeBase64Url(clean)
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
