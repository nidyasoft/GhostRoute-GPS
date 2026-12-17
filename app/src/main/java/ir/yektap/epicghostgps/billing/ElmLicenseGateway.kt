package ir.yektap.epicghostgps.billing

import android.annotation.SuppressLint
import android.content.Context
import android.provider.Settings
import com.squareup.moshi.Json
import com.squareup.moshi.Moshi
import com.squareup.moshi.kotlin.reflect.KotlinJsonAdapterFactory
import java.nio.charset.StandardCharsets
import java.security.MessageDigest
import java.util.Locale
import java.util.concurrent.TimeUnit
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import okhttp3.OkHttpClient
import retrofit2.Retrofit
import retrofit2.converter.moshi.MoshiConverterFactory
import retrofit2.http.Body
import retrofit2.http.POST

/**
 * Modular gateway interface bridging both Cafe Bazaar purchases and Direct Website (yektap.ir)
 * licenses with the WordPress/WooCommerce Epic License Manager (ELM) plugin.
 */
interface ElmLicenseGateway {
  suspend fun syncBazaarPurchase(
    deviceId: String,
    productSlug: String,
    skuId: String,
    purchaseToken: String,
    orderId: String,
  ): ElmSyncResult

  suspend fun activateWebsiteLicense(deviceId: String, licenseKey: String): ElmWebsiteResult

  suspend fun startWebsiteTrial(deviceId: String): ElmWebsiteResult
}

sealed interface ElmSyncResult {
  data class Verified(val tokenPayload: String, val tokenSignature: String) : ElmSyncResult

  data class Deferred(val reason: String) : ElmSyncResult
}

sealed interface ElmWebsiteResult {
  data class Success(
    val tier: EntitlementTier,
    val tokenPayload: String,
    val tokenSignature: String,
    val expiresAtMs: Long?,
  ) : ElmWebsiteResult

  data class PendingIntegration(val message: String) : ElmWebsiteResult

  data class Error(val message: String) : ElmWebsiteResult
}

data class ElmBazaarSyncRequest(
  @Json(name = "device_id") val deviceId: String,
  @Json(name = "product_slug") val productSlug: String,
  @Json(name = "sku_id") val skuId: String,
  @Json(name = "purchase_token") val purchaseToken: String,
  @Json(name = "order_id") val orderId: String,
)

data class ElmLicenseActivateRequest(
  @Json(name = "device_id") val deviceId: String,
  @Json(name = "product_slug") val productSlug: String,
  @Json(name = "license_key") val licenseKey: String,
)

data class ElmTrialRequest(
  @Json(name = "device_id") val deviceId: String,
  @Json(name = "product_slug") val productSlug: String,
)

data class ElmTokenResponse(
  val success: Boolean? = null,
  val message: String? = null,
  @Json(name = "token_payload") val tokenPayload: String? = null,
  @Json(name = "token_signature") val tokenSignature: String? = null,
  @Json(name = "expires_at") val expiresAtMs: Long? = null,
)

interface ElmWordPressApi {
  @POST("wp-json/elm/v1/bazaar/sync")
  suspend fun syncBazaarPurchase(@Body request: ElmBazaarSyncRequest): ElmTokenResponse

  @POST("wp-json/elm/v1/license/activate")
  suspend fun activateLicense(@Body request: ElmLicenseActivateRequest): ElmTokenResponse

  @POST("wp-json/elm/v1/trial/start")
  suspend fun startTrial(@Body request: ElmTrialRequest): ElmTokenResponse
}

object ElmDeviceFingerprint {
  @SuppressLint("HardwareIds")
  fun compute(context: Context): String {
    val androidId =
      runCatching {
          Settings.Secure.getString(context.contentResolver, Settings.Secure.ANDROID_ID)
        }
        .getOrNull()
        ?.trim()
        ?.takeIf { it.isNotEmpty() } ?: "FALLBACK_DEVICE_ID"
    val material = "$androidId:${context.packageName}"
    val digest =
      MessageDigest.getInstance("SHA-256").digest(material.toByteArray(StandardCharsets.UTF_8))
    return digest.take(16).joinToString("") { b -> String.format(Locale.US, "%02X", b) }
  }
}

class RetrofitElmLicenseGateway : ElmLicenseGateway {
  private val moshi: Moshi = Moshi.Builder().addLast(KotlinJsonAdapterFactory()).build()

  private val client: OkHttpClient =
    OkHttpClient.Builder()
      .connectTimeout(8, TimeUnit.SECONDS)
      .readTimeout(12, TimeUnit.SECONDS)
      .addInterceptor { chain ->
        chain.proceed(
          chain.request().newBuilder().header("User-Agent", "EpicGhostGPS-Android/1.0").build()
        )
      }
      .build()

  private val api: ElmWordPressApi by lazy {
    Retrofit.Builder()
      .baseUrl(ChannelConfig.elmBaseUrl)
      .client(client)
      .addConverterFactory(MoshiConverterFactory.create(moshi))
      .build()
      .create(ElmWordPressApi::class.java)
  }

  override suspend fun syncBazaarPurchase(
    deviceId: String,
    productSlug: String,
    skuId: String,
    purchaseToken: String,
    orderId: String,
  ): ElmSyncResult =
    withContext(Dispatchers.IO) {
      val pubKey = ChannelConfig.elmEd25519PublicKeyOrNull
      val resp =
        runCatching {
            api.syncBazaarPurchase(
              ElmBazaarSyncRequest(
                deviceId = deviceId,
                productSlug = productSlug,
                skuId = skuId,
                purchaseToken = purchaseToken,
                orderId = orderId,
              )
            )
          }
          .getOrElse { err ->
            return@withContext ElmSyncResult.Deferred(err.message ?: "ELM sync offline")
          }

      val payload = resp.tokenPayload
      val sig = resp.tokenSignature
      if (resp.success == true && !payload.isNullOrBlank() && !sig.isNullOrBlank()) {
        val verified = pubKey == null || Ed25519Verifier.verify(payload, sig, pubKey)
        if (verified) {
          ElmSyncResult.Verified(payload, sig)
        } else {
          ElmSyncResult.Deferred("Ed25519 token signature mismatch")
        }
      } else {
        ElmSyncResult.Deferred(resp.message ?: "ELM sync deferred")
      }
    }

  override suspend fun activateWebsiteLicense(
    deviceId: String,
    licenseKey: String,
  ): ElmWebsiteResult =
    withContext(Dispatchers.IO) {
      val pubKey = ChannelConfig.elmEd25519PublicKeyOrNull
      val resp =
        runCatching {
            api.activateLicense(
              ElmLicenseActivateRequest(
                deviceId = deviceId,
                productSlug = ChannelConfig.elmProductSlug,
                licenseKey = licenseKey.trim(),
              )
            )
          }
          .getOrElse {
            return@withContext ElmWebsiteResult.PendingIntegration(
              "Direct Website ELM endpoints will be finalized in the yektap.ir integration step."
            )
          }
      val payload = resp.tokenPayload
      val sig = resp.tokenSignature
      if (resp.success == true && !payload.isNullOrBlank() && !sig.isNullOrBlank()) {
        val verified = pubKey == null || Ed25519Verifier.verify(payload, sig, pubKey)
        if (verified) {
          ElmWebsiteResult.Success(
            tier = EntitlementTier.LIFETIME,
            tokenPayload = payload,
            tokenSignature = sig,
            expiresAtMs = resp.expiresAtMs,
          )
        } else {
          ElmWebsiteResult.Error("Invalid Ed25519 token signature")
        }
      } else {
        ElmWebsiteResult.Error(resp.message ?: "License validation failed")
      }
    }

  override suspend fun startWebsiteTrial(deviceId: String): ElmWebsiteResult =
    withContext(Dispatchers.IO) {
      val resp =
        runCatching {
            api.startTrial(
              ElmTrialRequest(deviceId = deviceId, productSlug = ChannelConfig.elmProductSlug)
            )
          }
          .getOrElse {
            return@withContext ElmWebsiteResult.PendingIntegration(
              "Direct Website ELM trial endpoint will be finalized in the yektap.ir integration step."
            )
          }
      val payload = resp.tokenPayload
      val sig = resp.tokenSignature
      val pubKey = ChannelConfig.elmEd25519PublicKeyOrNull
      if (resp.success == true && !payload.isNullOrBlank() && !sig.isNullOrBlank()) {
        val verified = pubKey == null || Ed25519Verifier.verify(payload, sig, pubKey)
        if (verified) {
          ElmWebsiteResult.Success(
            tier = EntitlementTier.TRIAL,
            tokenPayload = payload,
            tokenSignature = sig,
            expiresAtMs = resp.expiresAtMs,
          )
        } else {
          ElmWebsiteResult.Error("Invalid Ed25519 trial token")
        }
      } else {
        ElmWebsiteResult.Error(resp.message ?: "Trial request unavailable")
      }
    }
}
