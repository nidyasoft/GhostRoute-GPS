package ir.yektap.epicghostgps.billing

import android.annotation.SuppressLint
import android.content.Context
import android.os.Build
import android.provider.Settings
import com.squareup.moshi.JsonAdapter
import com.squareup.moshi.Moshi
import com.squareup.moshi.Types
import ir.yektap.epicghostgps.BuildConfig
import java.nio.charset.StandardCharsets
import java.security.MessageDigest
import java.security.SecureRandom
import java.util.Locale
import java.util.concurrent.TimeUnit
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import okhttp3.HttpUrl.Companion.toHttpUrlOrNull
import okhttp3.MediaType.Companion.toMediaType
import okhttp3.OkHttpClient
import okhttp3.Request
import okhttp3.RequestBody.Companion.toRequestBody

/**
 * Full wire-level gateway bridging Epic Ghost GPS with EMSLM AppHub v5.3.2 on yektap.ir:
 *  - Primary:  `/wp-json/elm-app/v1/<route>`
 *  - Fallback: `/?elm_app_api=<action>` (zero-`/wp-json/` AIOS firewall bypass)
 */
interface ElmLicenseGateway {
  suspend fun syncBazaarPurchase(
    deviceId: String,
    productSlug: String,
    skuId: String,
    purchaseToken: String,
    orderId: String,
    isSubscription: Boolean = skuId in ProductSkus.ALL_SUBSCRIPTIONS,
  ): ElmSyncResult

  suspend fun activateWebsiteLicense(
    deviceId: String,
    licenseKey: String,
    clientTsSec: Long = System.currentTimeMillis() / 1000L,
  ): ElmWebsiteResult

  suspend fun verifyWebsiteLicense(
    deviceId: String,
    licenseKeyOrSerial: String,
    clientTsSec: Long = System.currentTimeMillis() / 1000L,
  ): ElmWebsiteResult

  suspend fun heartbeatWebsiteLicense(
    deviceId: String,
    licenseKeyOrSerial: String,
    clientTsSec: Long = System.currentTimeMillis() / 1000L,
  ): ElmWebsiteResult

  suspend fun unbindDevice(
    deviceId: String,
    licenseKeyOrSerial: String,
  ): ElmTransferResult

  suspend fun fetchSignedCrl(): ElmCrlResult

  suspend fun checkForUpdates(
    channel: String = ChannelConfig.channel.name,
    currentVersionCode: Int = BuildConfig.VERSION_CODE,
  ): ElmUpdateResult
}

data class ElmVerifiedLicense(
  val tier: EntitlementTier,
  val appSlug: String,
  val serial: String,
  val licenseKey: String,
  val licenseModel: String,
  val maxDevices: Int,
  val offlineGraceDays: Int,
  val issuedAtMs: Long,
  val expiresAtMs: Long, // 0L = perpetual/lifetime
  val serverTsSec: Long,
  val hwmFloorTsSec: Long,
  val compactToken: String,
  val tokenVerified: Boolean,
  val activeSkuId: String?,
)

sealed interface ElmSyncResult {
  data class Verified(val tokenPayload: String, val tokenSignature: String) : ElmSyncResult

  data class Deferred(val reason: String) : ElmSyncResult
}

sealed interface ElmWebsiteResult {
  data class Success(val license: ElmVerifiedLicense) : ElmWebsiteResult

  data class Error(
    val code: String,
    val message: String,
    val httpStatus: Int = 0,
    val isRevoked: Boolean = false,
    val isExpired: Boolean = false,
    val isClockTampered: Boolean = false,
  ) : ElmWebsiteResult
}

sealed interface ElmTransferResult {
  data class Success(val serial: String, val transfersUsed: Int) : ElmTransferResult

  data class Error(val code: String, val message: String, val httpStatus: Int = 0) :
    ElmTransferResult
}

sealed interface ElmCrlResult {
  data class Success(
    val revokedSerials: Set<String>,
    val serverTsSec: Long,
    val verified: Boolean,
  ) : ElmCrlResult

  data class Error(val message: String) : ElmCrlResult
}

sealed interface ElmUpdateResult {
  data class Success(val updateInfo: AppUpdateInfo) : ElmUpdateResult

  data class Error(val message: String) : ElmUpdateResult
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

  fun deviceModelLabel(): String = "${Build.MANUFACTURER} ${Build.MODEL}".trim()

  fun osVersionLabel(): String = "Android ${Build.VERSION.RELEASE} (API ${Build.VERSION.SDK_INT})"
}

class RetrofitElmLicenseGateway : ElmLicenseGateway {
  private val moshi: Moshi = Moshi.Builder().build()
  private val mapAdapter: JsonAdapter<Map<String, Any?>> =
    moshi.adapter(Types.newParameterizedType(Map::class.java, String::class.java, Any::class.java))
  private val jsonMediaType = "application/json; charset=utf-8".toMediaType()
  private val secureRandom = SecureRandom()

  private val client: OkHttpClient =
    OkHttpClient.Builder()
      .connectTimeout(10, TimeUnit.SECONDS)
      .readTimeout(15, TimeUnit.SECONDS)
      .writeTimeout(15, TimeUnit.SECONDS)
      .addInterceptor { chain ->
        chain.proceed(
          chain
            .request()
            .newBuilder()
            .header("User-Agent", "EpicGhostGPS-Android/${BuildConfig.VERSION_NAME}")
            .header("Accept", "application/json")
            .build()
        )
      }
      .build()

  override suspend fun syncBazaarPurchase(
    deviceId: String,
    productSlug: String,
    skuId: String,
    purchaseToken: String,
    orderId: String,
    isSubscription: Boolean,
  ): ElmSyncResult =
    withContext(Dispatchers.IO) {
      val body =
        linkedMapOf<String, Any?>(
          "app_slug" to productSlug,
          "store_type" to "CAFE_BAZAAR",
          "sku" to skuId,
          "purchase_token" to purchaseToken,
          "package_name" to BuildConfig.APPLICATION_ID,
          "hardware_id" to deviceId,
          "order_id" to orderId,
          "is_subscription" to isSubscription,
        )
      val resp =
        executeWithAiosFallback(
          method = "POST",
          restRoute = "bazaar/verify",
          fallbackAction = "bazaar-verify",
          bodyMap = body,
          includeReplayHeaders = true,
        )
      if (!resp.httpOk) {
        return@withContext ElmSyncResult.Deferred(
          resp.errorMessage ?: "Bazaar server sync deferred (${resp.httpCode})"
        )
      }
      val map = resp.json ?: return@withContext ElmSyncResult.Deferred("Invalid server response")
      val ok = map["ok"].asBooleanOrFalse()
      val compact = map["compact_token"].asStringOrEmpty()
      if (!ok || compact.isEmpty()) {
        return@withContext ElmSyncResult.Deferred(
          map["message"].asStringOrNull() ?: "Bazaar verification pending"
        )
      }
      val pubKey = ChannelConfig.elmEd25519PublicKeyOrNull
      val parts = compact.split('.')
      if (parts.size == 3) {
        if (pubKey != null) {
          when (val vr = Ed25519Verifier.verifyCompactToken(compact, ChannelConfig.TOKEN_PREFIX, pubKey)) {
            is CompactTokenResult.Valid -> ElmSyncResult.Verified(vr.canonicalB64, vr.signatureB64)
            is CompactTokenResult.Invalid -> ElmSyncResult.Deferred(vr.reason)
          }
        } else {
          ElmSyncResult.Verified(parts[1], parts[2])
        }
      } else {
        ElmSyncResult.Deferred("Unexpected compact token format")
      }
    }

  override suspend fun activateWebsiteLicense(
    deviceId: String,
    licenseKey: String,
    clientTsSec: Long,
  ): ElmWebsiteResult =
    executeLicenseAction(
      restRoute = "activate",
      fallbackAction = "activate",
      deviceId = deviceId,
      licenseKeyOrSerial = licenseKey,
      clientTsSec = clientTsSec,
    )

  override suspend fun verifyWebsiteLicense(
    deviceId: String,
    licenseKeyOrSerial: String,
    clientTsSec: Long,
  ): ElmWebsiteResult =
    executeLicenseAction(
      restRoute = "verify",
      fallbackAction = "verify",
      deviceId = deviceId,
      licenseKeyOrSerial = licenseKeyOrSerial,
      clientTsSec = clientTsSec,
    )

  override suspend fun heartbeatWebsiteLicense(
    deviceId: String,
    licenseKeyOrSerial: String,
    clientTsSec: Long,
  ): ElmWebsiteResult =
    executeLicenseAction(
      restRoute = "heartbeat",
      fallbackAction = "heartbeat",
      deviceId = deviceId,
      licenseKeyOrSerial = licenseKeyOrSerial,
      clientTsSec = clientTsSec,
    )

  private suspend fun executeLicenseAction(
    restRoute: String,
    fallbackAction: String,
    deviceId: String,
    licenseKeyOrSerial: String,
    clientTsSec: Long,
  ): ElmWebsiteResult =
    withContext(Dispatchers.IO) {
      val cleanKey = licenseKeyOrSerial.trim()
      if (cleanKey.isEmpty()) {
        return@withContext ElmWebsiteResult.Error(
          code = "apphub_empty_key",
          message = "لطفاً کلید لایسنس را وارد کنید.",
        )
      }

      val payload =
        linkedMapOf<String, Any?>(
          "app_slug" to ChannelConfig.elmProductSlug,
          "license_key" to cleanKey,
          "hardware_id" to deviceId,
          "device_model" to ElmDeviceFingerprint.deviceModelLabel(),
          "os_version" to ElmDeviceFingerprint.osVersionLabel(),
          "app_version" to BuildConfig.VERSION_NAME,
          "channel" to ChannelConfig.channel.name,
          "client_ts" to clientTsSec,
        )

      val resp =
        executeWithAiosFallback(
          method = "POST",
          restRoute = restRoute,
          fallbackAction = fallbackAction,
          bodyMap = payload,
          includeReplayHeaders = true,
        )

      val map = resp.json
      if (!resp.httpOk || map == null || !map["ok"].asBooleanOrFalse()) {
        val code = resp.errorCode ?: map?.get("code").asStringOrNull() ?: "apphub_network_error"
        val rawMsg =
          resp.errorMessage
            ?: map?.get("message").asStringOrNull()
            ?: "امکان برقراری ارتباط با سرور yektap.ir وجود ندارد."
        return@withContext ElmWebsiteResult.Error(
          code = code,
          message = mapFriendlyErrorMessage(code, rawMsg),
          httpStatus = resp.httpCode,
          isRevoked = code == "apphub_license_revoked",
          isExpired = code == "apphub_license_expired",
          isClockTampered = code == "apphub_clock_tamper",
        )
      }

      val compactToken = map["compact_token"].asStringOrEmpty()
      val pubKey = ChannelConfig.elmEd25519PublicKeyOrNull
      var tokenVerified = false
      var tokenPayloadMap: Map<String, Any?>? = null

      if (compactToken.isNotEmpty() && pubKey != null) {
        when (
          val vr = Ed25519Verifier.verifyCompactToken(compactToken, ChannelConfig.TOKEN_PREFIX, pubKey)
        ) {
          is CompactTokenResult.Valid -> {
            tokenVerified = true
            tokenPayloadMap = runCatching { mapAdapter.fromJson(vr.payloadJson) }.getOrNull()
          }
          is CompactTokenResult.Invalid -> {
            return@withContext ElmWebsiteResult.Error(
              code = "apphub_bad_signature",
              message = "امضای دیجیتال Ed25519 توکن نامعتبر است (${vr.reason}).",
            )
          }
        }
      } else if (compactToken.isNotEmpty()) {
        val unsafeJson = Ed25519Verifier.decodeCompactPayloadUnsafe(compactToken)
        if (unsafeJson != null) {
          tokenPayloadMap = runCatching { mapAdapter.fromJson(unsafeJson) }.getOrNull()
        }
      }

      val model =
        (map["license_model"].asStringOrNull()
            ?: tokenPayloadMap?.get("model").asStringOrNull()
            ?: "subscription")
          .lowercase(Locale.US)

      val serverTsSec =
        map["server_ts"].asLongOrNull()
          ?: tokenPayloadMap?.get("server_ts").asLongOrNull()
          ?: (System.currentTimeMillis() / 1000L)
      val hwmFloorTsSec = map["hwm_floor_ts"].asLongOrNull() ?: serverTsSec

      val issuedAtMs =
        JalaliDateFormatter.parseEpochSecondsToMs(tokenPayloadMap?.get("issued_at").asLongOrNull())
          ?: JalaliDateFormatter.parseServerTimestampMs(map["issued_at"].asStringOrNull())
          ?: (serverTsSec * 1000L)

      val expiresAtMs =
        if (model == "perpetual" || model == "lifetime") {
          0L
        } else {
          JalaliDateFormatter.parseEpochSecondsToMs(tokenPayloadMap?.get("expires_at").asLongOrNull())
            ?: JalaliDateFormatter.parseServerTimestampMs(map["expires_at"].asStringOrNull())
            ?: 0L
        }

      val tier =
        when (model) {
          "perpetual",
          "lifetime" -> EntitlementTier.LIFETIME
          "trial" -> EntitlementTier.TRIAL
          else -> EntitlementTier.SUBSCRIBED
        }

      val maxDevices =
        (map["max_devices"].asLongOrNull() ?: tokenPayloadMap?.get("max_devices").asLongOrNull() ?: 1L)
          .toInt()
          .coerceAtLeast(1)

      val graceDays =
        (map["offline_grace_days"].asLongOrNull()
            ?: tokenPayloadMap?.get("grace_days").asLongOrNull()
            ?: 7L)
          .toInt()
          .coerceAtLeast(0)

      val serial =
        map["serial"].asStringOrNull() ?: tokenPayloadMap?.get("serial").asStringOrNull() ?: ""
      val serverKey =
        map["license_key"].asStringOrNull()
          ?: tokenPayloadMap?.get("license_key").asStringOrNull()
          ?: cleanKey

      val inferredSku =
        inferSkuFromPlanOrModel(
          model = model,
          serialOrKey = "$serial $serverKey",
          durationDaysEstimate =
            if (expiresAtMs > issuedAtMs) ((expiresAtMs - issuedAtMs) / 86_400_000L).toInt()
            else null,
        )

      ElmWebsiteResult.Success(
        ElmVerifiedLicense(
          tier = tier,
          appSlug = map["app_slug"].asStringOrNull() ?: ChannelConfig.elmProductSlug,
          serial = serial,
          licenseKey = serverKey,
          licenseModel = model,
          maxDevices = maxDevices,
          offlineGraceDays = graceDays,
          issuedAtMs = issuedAtMs,
          expiresAtMs = expiresAtMs,
          serverTsSec = serverTsSec,
          hwmFloorTsSec = hwmFloorTsSec,
          compactToken = compactToken,
          tokenVerified = tokenVerified,
          activeSkuId = inferredSku,
        )
      )
    }

  override suspend fun unbindDevice(
    deviceId: String,
    licenseKeyOrSerial: String,
  ): ElmTransferResult =
    withContext(Dispatchers.IO) {
      // IMPORTANT: Do NOT pass `hardware_id` here because EMSLM REST handler falls back to
      // `hardware_id` for `new_hardware_id`, which would immediately re-bind instead of unbinding!
      val payload =
        linkedMapOf<String, Any?>(
          "app_slug" to ChannelConfig.elmProductSlug,
          "license_key" to licenseKeyOrSerial.trim(),
          "old_hardware_id" to deviceId,
          "new_hardware_id" to "",
        )
      val resp =
        executeWithAiosFallback(
          method = "POST",
          restRoute = "transfer-request",
          fallbackAction = "transfer-request",
          bodyMap = payload,
          includeReplayHeaders = true,
        )
      val map = resp.json
      if (!resp.httpOk || map == null || !map["ok"].asBooleanOrFalse()) {
        val code = resp.errorCode ?: map?.get("code").asStringOrNull() ?: "apphub_transfer_failed"
        val rawMsg =
          resp.errorMessage
            ?: map?.get("message").asStringOrNull()
            ?: "آزادسازی دستگاه انجام نشد."
        return@withContext ElmTransferResult.Error(
          code = code,
          message = mapFriendlyErrorMessage(code, rawMsg),
          httpStatus = resp.httpCode,
        )
      }
      ElmTransferResult.Success(
        serial = map["serial"].asStringOrNull().orEmpty(),
        transfersUsed = map["transfers_used"].asLongOrNull()?.toInt() ?: 0,
      )
    }

  override suspend fun fetchSignedCrl(): ElmCrlResult =
    withContext(Dispatchers.IO) {
      val resp =
        executeWithAiosFallback(
          method = "GET",
          restRoute = "crl",
          fallbackAction = "crl",
          queryParams = mapOf("app_slug" to ChannelConfig.elmProductSlug),
          includeReplayHeaders = false,
        )
      val map = resp.json
      if (!resp.httpOk || map == null) {
        return@withContext ElmCrlResult.Error(resp.errorMessage ?: "CRL fetch failed")
      }
      val compactCrl = map["compact_crl"].asStringOrNull().orEmpty()
      val pubKey = ChannelConfig.elmEd25519PublicKeyOrNull
      var verified = false
      var effectiveMap: Map<String, Any?> = map

      if (compactCrl.isNotEmpty() && pubKey != null) {
        when (
          val vr = Ed25519Verifier.verifyCompactToken(compactCrl, ChannelConfig.CRL_PREFIX, pubKey)
        ) {
          is CompactTokenResult.Valid -> {
            verified = true
            runCatching { mapAdapter.fromJson(vr.payloadJson) }.getOrNull()?.let { effectiveMap = it }
          }
          is CompactTokenResult.Invalid -> {
            return@withContext ElmCrlResult.Error("CRL signature invalid: ${vr.reason}")
          }
        }
      }

      val revokedRaw = effectiveMap["revoked"] as? List<*>
      val serials =
        revokedRaw
          ?.mapNotNull { entry ->
            when (entry) {
              is Map<*, *> -> entry["serial"]?.toString()?.trim()?.takeIf { it.isNotEmpty() }
              is String -> entry.trim().takeIf { it.isNotEmpty() }
              else -> null
            }
          }
          ?.toSet() ?: emptySet()

      ElmCrlResult.Success(
        revokedSerials = serials,
        serverTsSec = effectiveMap["server_ts"].asLongOrNull() ?: (System.currentTimeMillis() / 1000L),
        verified = verified,
      )
    }

  override suspend fun checkForUpdates(
    channel: String,
    currentVersionCode: Int,
  ): ElmUpdateResult =
    withContext(Dispatchers.IO) {
      val resp =
        executeWithAiosFallback(
          method = "GET",
          restRoute = "updates",
          fallbackAction = "updates",
          queryParams =
            mapOf(
              "app_slug" to ChannelConfig.elmProductSlug,
              "channel" to channel,
              "version_code" to currentVersionCode.toString(),
            ),
          includeReplayHeaders = false,
        )
      val map = resp.json
      if (!resp.httpOk || map == null || !map["ok"].asBooleanOrFalse()) {
        return@withContext ElmUpdateResult.Error(resp.errorMessage ?: "Updates check unavailable")
      }
      val updateAvailable = map["update_available"].asBooleanOrFalse()
      ElmUpdateResult.Success(
        AppUpdateInfo(
          updateAvailable = updateAvailable,
          forceUpdate = map["force_update"].asBooleanOrFalse(),
          versionCode = map["version_code"].asLongOrNull()?.toInt() ?: 0,
          versionName = map["version_name"].asStringOrNull().orEmpty(),
          minSupportedVersionCode = map["min_supported_version_code"].asLongOrNull()?.toInt() ?: 0,
          downloadUrl = map["download_url"].asStringOrNull().orEmpty(),
          sha256 = map["sha256"].asStringOrNull().orEmpty(),
          changelog = map["changelog"].asStringOrNull().orEmpty(),
          releasedAt = map["released_at"].asStringOrNull().orEmpty(),
        )
      )
    }

  private data class HttpEnvelope(
    val httpOk: Boolean,
    val httpCode: Int,
    val json: Map<String, Any?>?,
    val errorCode: String?,
    val errorMessage: String?,
  )

  private fun executeWithAiosFallback(
    method: String,
    restRoute: String,
    fallbackAction: String,
    bodyMap: Map<String, Any?>? = null,
    queryParams: Map<String, String> = emptyMap(),
    includeReplayHeaders: Boolean,
  ): HttpEnvelope {
    val base = ChannelConfig.elmBaseUrl.trimEnd('/')
    val primaryUrlBuilder = "$base/wp-json/${ChannelConfig.REST_NAMESPACE}/$restRoute".toHttpUrlOrNull()?.newBuilder()
    val fallbackUrlBuilder = base.toHttpUrlOrNull()?.newBuilder()

    if (primaryUrlBuilder == null || fallbackUrlBuilder == null) {
      return HttpEnvelope(false, 0, null, "apphub_bad_url", "آدرس سرور نامعتبر است.")
    }

    queryParams.forEach { (k, v) ->
      primaryUrlBuilder.addQueryParameter(k, v)
      fallbackUrlBuilder.addQueryParameter(k, v)
    }
    fallbackUrlBuilder.addQueryParameter(ChannelConfig.FALLBACK_QUERY_PARAM, fallbackAction)

    val primaryResult =
      executeOnce(
        method = method,
        url = primaryUrlBuilder.build().toString(),
        bodyMap = bodyMap,
        includeReplayHeaders = includeReplayHeaders,
      )

    // If primary returned a real AppHub JSON error (`apphub_*`), do NOT retry via fallback
    val isRealAppHubError = primaryResult.errorCode?.startsWith("apphub_") == true
    val shouldFallback =
      !primaryResult.httpOk &&
        !isRealAppHubError &&
        (primaryResult.httpCode == 0 ||
          primaryResult.httpCode == 403 ||
          primaryResult.httpCode == 404 ||
          primaryResult.httpCode == 405 ||
          primaryResult.httpCode == 406 ||
          primaryResult.json == null)

    if (!shouldFallback) return primaryResult

    return executeOnce(
      method = method,
      url = fallbackUrlBuilder.build().toString(),
      bodyMap = bodyMap,
      includeReplayHeaders = includeReplayHeaders,
    )
  }

  private fun executeOnce(
    method: String,
    url: String,
    bodyMap: Map<String, Any?>?,
    includeReplayHeaders: Boolean,
  ): HttpEnvelope {
    val reqBuilder = Request.Builder().url(url)
    if (includeReplayHeaders) {
      val nonceBytes = ByteArray(12).also { secureRandom.nextBytes(it) }
      val nonce = nonceBytes.joinToString("") { "%02x".format(it) }
      val tsSec = System.currentTimeMillis() / 1000L
      reqBuilder.header("X-ELM-Nonce", nonce)
      reqBuilder.header("X-ELM-Timestamp", tsSec.toString())
    }
    if (method == "POST") {
      val jsonStr = mapAdapter.toJson(bodyMap ?: emptyMap())
      reqBuilder.post(jsonStr.toRequestBody(jsonMediaType))
    } else {
      reqBuilder.get()
    }

    return runCatching {
        client.newCall(reqBuilder.build()).execute().use { response ->
          val rawBody = response.body?.string().orEmpty()
          val parsedMap =
            runCatching {
                if (rawBody.trimStart().startsWith("{")) mapAdapter.fromJson(rawBody) else null
              }
              .getOrNull()
          val errCode = parsedMap?.get("code").asStringOrNull()
          val errMsg = parsedMap?.get("message").asStringOrNull()
          HttpEnvelope(
            httpOk = response.isSuccessful,
            httpCode = response.code,
            json = parsedMap,
            errorCode = errCode,
            errorMessage = errMsg,
          )
        }
      }
      .getOrElse { ex ->
        HttpEnvelope(
          httpOk = false,
          httpCode = 0,
          json = null,
          errorCode = "network_error",
          errorMessage = ex.message ?: "خطا در ارتباط با اینترنت",
        )
      }
  }

  private fun inferSkuFromPlanOrModel(
    model: String,
    serialOrKey: String,
    durationDaysEstimate: Int?,
  ): String {
    val upper = serialOrKey.uppercase(Locale.US)
    return when {
      model == "perpetual" || model == "lifetime" || upper.contains("EGG-PRO") ->
        ProductSkus.PRO_LIFETIME
      upper.contains("EGG-1Y") -> ProductSkus.SUB_1Y
      upper.contains("EGG-3M") -> ProductSkus.SUB_3M
      upper.contains("EGG-1M") -> ProductSkus.SUB_1M
      durationDaysEstimate != null && durationDaysEstimate >= 300 -> ProductSkus.SUB_1Y
      durationDaysEstimate != null && durationDaysEstimate >= 75 -> ProductSkus.SUB_3M
      durationDaysEstimate != null && durationDaysEstimate >= 20 -> ProductSkus.SUB_1M
      else -> ChannelConfig.elmProductSlug
    }
  }

  companion object {
    fun mapFriendlyErrorMessage(code: String, serverMessage: String): String =
      when (code) {
        "apphub_license_not_found" ->
          serverMessage.ifBlank { "لایسنس واردشده برای این اپلیکیشن یافت نشد." }
        "apphub_license_revoked" ->
          serverMessage.ifBlank { "این لایسنس ابطال شده است و در لیست سیاه (CRL) قرار دارد." }
        "apphub_license_suspended" ->
          serverMessage.ifBlank { "این لایسنس به‌صورت موقت توسط پشتیبانی معلق شده است." }
        "apphub_license_expired" ->
          serverMessage.ifBlank {
            "اعتبار زمانی اشتراک به پایان رسیده است. از بخش حساب کاربری yektap.ir تمدید کنید."
          }
        "apphub_clock_tamper" ->
          serverMessage.ifBlank {
            "ناسازگاری ساعت دستگاه شناسایی شد. ساعت گوشی را روی حالت خودکار قرار داده و دوباره بررسی کنید."
          }
        "apphub_device_limit" ->
          serverMessage.ifBlank {
            "ظرفیت تعداد دستگاه مجاز این لایسنس تکمیل شده است. ابتدا یکی از دستگاه‌ها را از حساب کاربری آزاد کنید."
          }
        "apphub_device_blocked" ->
          serverMessage.ifBlank { "این دستگاه توسط مدیر سیستم مسدود شده است." }
        "apphub_rate_limited" ->
          serverMessage.ifBlank { "تعداد درخواست‌ها زیاد است؛ چند لحظه صبر کرده و دوباره تلاش کنید." }
        "apphub_replay_detected",
        "apphub_stale_timestamp" ->
          serverMessage.ifBlank {
            "ساعت گوشی با سرور هماهنگ نیست. تنظیمات تاریخ و ساعت را روی خودکار قرار دهید."
          }
        "apphub_transfer_exhausted" ->
          serverMessage.ifBlank {
            "سقف مجاز انتقال این لایسنس به پایان رسیده است. با پشتیبانی yektap.ir تماس بگیرید."
          }
        "apphub_transfer_cooldown" ->
          serverMessage.ifBlank {
            "برای انتقال مجدد دستگاه باید دوره انتظار (Cooldown) به پایان برسد."
          }
        else -> serverMessage
      }
  }
}

private fun Any?.asStringOrNull(): String? =
  when (this) {
    is String -> this.trim().takeIf { it.isNotEmpty() }
    is Number -> this.toString()
    else -> null
  }

private fun Any?.asStringOrEmpty(): String = asStringOrNull().orEmpty()

private fun Any?.asBooleanOrFalse(): Boolean =
  when (this) {
    is Boolean -> this
    is Number -> this.toInt() != 0
    is String -> this.equals("true", ignoreCase = true) || this == "1"
    else -> false
  }

private fun Any?.asLongOrNull(): Long? =
  when (this) {
    is Number -> this.toLong()
    is String -> this.trim().toLongOrNull()
    else -> null
  }
