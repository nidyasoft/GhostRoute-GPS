package ir.yektap.epicghostgps.billing

import ir.yektap.epicghostgps.BuildConfig

enum class DistributionChannel {
  CAFE_BAZAAR,
  DIRECT_WEBSITE,
}

object ChannelConfig {
  val channel: DistributionChannel by lazy {
    when (BuildConfig.DISTRIBUTION_CHANNEL.trim().uppercase()) {
      "DIRECT_WEBSITE" -> DistributionChannel.DIRECT_WEBSITE
      else -> DistributionChannel.CAFE_BAZAAR
    }
  }

  val isBazaarChannel: Boolean
    get() = channel == DistributionChannel.CAFE_BAZAAR

  val isDirectWebsiteChannel: Boolean
    get() = channel == DistributionChannel.DIRECT_WEBSITE

  val bazaarRsaPublicKeyOrNull: String?
    get() =
      BuildConfig.BAZAAR_RSA_PUBLIC_KEY.trim().takeIf {
        it.isNotEmpty() && !it.startsWith("UNSET_")
      }

  val elmBaseUrl: String
    get() {
      val raw = BuildConfig.ELM_API_BASE_URL.trim().ifEmpty { "https://yektap.ir" }
      val withScheme =
        if (raw.startsWith("https://")) raw else "https://${raw.removePrefix("http://")}"
      return if (withScheme.endsWith("/")) withScheme else "$withScheme/"
    }

  val elmProductSlug: String
    get() = BuildConfig.ELM_PRODUCT_SLUG.trim().ifEmpty { "epic-ghost-gps" }

  val elmEd25519PublicKeyOrNull: String?
    get() =
      BuildConfig.ELM_ED25519_PUBLIC_KEY.trim().takeIf {
        it.isNotEmpty() && !it.startsWith("UNSET_")
      }

  const val REST_NAMESPACE = "elm-app/v1"
  const val FALLBACK_QUERY_PARAM = "elm_app_api"
  const val TOKEN_PREFIX = "ELM-V1"
  const val CRL_PREFIX = "ELM-CRL-V1"

  const val PRIVACY_POLICY_URL = "https://yektap.ir/epicghostgps-privacy/"
  const val WEBSITE_HOME_URL = "https://yektap.ir/"
  const val MY_ACCOUNT_LICENSES_URL = "https://yektap.ir/my-account/epic-app-licenses/"
  const val BAZAAR_PACKAGE_NAME = "com.farsitel.bazaar"

  const val FREE_SINGLE_POINT_LIMIT_SECONDS = 300 // 5 minutes
  const val OFFLINE_GRACE_MILLIS = 7L * 24L * 60L * 60L * 1000L // 7 days
  const val AUTO_REFRESH_INTERVAL_MS = 24L * 60L * 60L * 1000L // 24 hours
  const val EXPIRY_WARNING_THRESHOLD_MS = 72L * 60L * 60L * 1000L // 72 hours
  const val HWM_TOLERANCE_SECONDS = 120L

  fun bazaarDetailsDeepLink(packageId: String = BuildConfig.APPLICATION_ID): String =
    "bazaar://details?id=$packageId"

  fun bazaarWebAppUrl(packageId: String = BuildConfig.APPLICATION_ID): String =
    "https://cafebazaar.ir/app/$packageId"
}
