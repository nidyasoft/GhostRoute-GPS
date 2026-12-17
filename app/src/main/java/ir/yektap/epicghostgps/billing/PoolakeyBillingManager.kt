package ir.yektap.epicghostgps.billing

import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.net.Uri
import android.util.Log
import androidx.activity.result.ActivityResultRegistry
import ir.cafebazaar.poolakey.Connection
import ir.cafebazaar.poolakey.ConnectionState
import ir.cafebazaar.poolakey.Payment
import ir.cafebazaar.poolakey.config.PaymentConfiguration
import ir.cafebazaar.poolakey.config.SecurityCheck
import ir.cafebazaar.poolakey.entity.PurchaseInfo
import ir.cafebazaar.poolakey.entity.PurchaseState
import ir.cafebazaar.poolakey.request.PurchaseRequest
import kotlinx.coroutines.CoroutineScope
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.SupervisorJob
import kotlinx.coroutines.launch

/**
 * Manages Cafe Bazaar Poolakey 2.2.0 connection, catalog pricing, subscriptions, lifetime purchase,
 * and non-blocking optional ELM backend sync, plus compliant Cafe Bazaar rating/sharing intents.
 */
class PoolakeyBillingManager(
  private val context: Context,
  private val entitlementRepository: EntitlementRepository,
  private val elmGateway: ElmLicenseGateway,
) {
  private val scope = CoroutineScope(SupervisorJob() + Dispatchers.Main.immediate)

  private val securityCheck: SecurityCheck by lazy {
    val rsa = ChannelConfig.bazaarRsaPublicKeyOrNull
    if (rsa != null) SecurityCheck.Enable(rsaPublicKey = rsa) else SecurityCheck.Disable
  }

  private val paymentConfig: PaymentConfiguration by lazy {
    PaymentConfiguration(localSecurityCheck = securityCheck)
  }

  private val payment: Payment by lazy {
    Payment(context = context.applicationContext, config = paymentConfig)
  }

  private var connection: Connection? = null

  fun isBazaarInstalled(): Boolean =
    runCatching {
        context.packageManager.getPackageInfo(ChannelConfig.BAZAAR_PACKAGE_NAME, 0)
        true
      }
      .getOrDefault(false)

  fun connectAndRefresh() {
    scope.launch {
      entitlementRepository.hydrateFromCache()

      if (!ChannelConfig.isBazaarChannel) {
        return@launch
      }

      val installed = isBazaarInstalled()
      entitlementRepository.updateRuntimeStatus { it.copy(bazaarInstalled = installed) }
      if (!installed) {
        entitlementRepository.updateRuntimeStatus {
          it.copy(bazaarConnected = false, lastError = null)
        }
        return@launch
      }

      if (connection?.getState() == ConnectionState.Connected) {
        refreshCatalogAndOwnedProducts()
        return@launch
      }

      runCatching { connection?.disconnect() }
      connection =
        payment.connect {
          connectionSucceed {
            entitlementRepository.updateRuntimeStatus {
              it.copy(bazaarConnected = true, lastError = null)
            }
            refreshCatalogAndOwnedProducts()
          }
          connectionFailed { throwable ->
            Log.w(TAG, "Poolakey connectionFailed: ${throwable.message}")
            entitlementRepository.updateRuntimeStatus {
              it.copy(bazaarConnected = false, lastError = throwable.message)
            }
          }
          disconnected {
            entitlementRepository.updateRuntimeStatus { it.copy(bazaarConnected = false) }
          }
        }
    }
  }

  fun disconnect() {
    runCatching { connection?.disconnect() }
    connection = null
  }

  fun refreshCatalogAndOwnedProducts() {
    if (!ChannelConfig.isBazaarChannel) return
    if (connection?.getState() != ConnectionState.Connected) {
      connectAndRefresh()
      return
    }

    entitlementRepository.updateRuntimeStatus { it.copy(isBusy = true, lastError = null) }

    // 1. Fetch SKU details for Subscriptions + Lifetime in-app product
    payment.getSubscriptionSkuDetails(ProductSkus.ALL_SUBSCRIPTIONS) {
      getSkuDetailsSucceed { details ->
        val mapBySku = details.associateBy { it.sku }
        entitlementRepository.updateRuntimeStatus { state ->
          val updated =
            state.availablePlans.map { plan ->
              val skuInfo = mapBySku[plan.skuId]
              if (skuInfo != null) {
                plan.copy(livePriceLabel = skuInfo.price, liveTitle = skuInfo.title)
              } else plan
            }
          state.copy(availablePlans = updated)
        }
      }
      getSkuDetailsFailed { err ->
        Log.w(TAG, "getSubscriptionSkuDetails failed: ${err.message}")
      }
    }

    payment.getInAppSkuDetails(ProductSkus.ALL_IN_APP) {
      getSkuDetailsSucceed { details ->
        val mapBySku = details.associateBy { it.sku }
        entitlementRepository.updateRuntimeStatus { state ->
          val updated =
            state.availablePlans.map { plan ->
              val skuInfo = mapBySku[plan.skuId]
              if (skuInfo != null) {
                plan.copy(livePriceLabel = skuInfo.price, liveTitle = skuInfo.title)
              } else plan
            }
          state.copy(availablePlans = updated)
        }
      }
      getSkuDetailsFailed { err -> Log.w(TAG, "getInAppSkuDetails failed: ${err.message}") }
    }

    // 2. Query active owned Lifetime products and active Subscriptions
    payment.getPurchasedProducts {
      querySucceed { purchases ->
        val activeLifetime =
          purchases.firstOrNull {
            it.productId == ProductSkus.PRO_LIFETIME && it.purchaseState == PurchaseState.PURCHASED
          }
        if (activeLifetime != null) {
          applyPurchase(activeLifetime, EntitlementTier.LIFETIME)
        } else {
          querySubscriptionsFallback()
        }
      }
      queryFailed { err ->
        Log.w(TAG, "getPurchasedProducts failed: ${err.message}")
        val msg = err.message.orEmpty()
        if (msg.contains("login", ignoreCase = true) || msg.contains("account", ignoreCase = true)) {
          entitlementRepository.updateRuntimeStatus {
            it.copy(isBusy = false, bazaarLoginRequired = true, lastError = msg)
          }
        } else {
          querySubscriptionsFallback()
        }
      }
    }
  }

  private fun querySubscriptionsFallback() {
    payment.getSubscribedProducts {
      querySucceed { subscriptions ->
        val activeSub =
          subscriptions.firstOrNull {
            it.purchaseState == PurchaseState.PURCHASED &&
              it.productId in ProductSkus.ALL_SUBSCRIPTIONS
          }
        if (activeSub != null) {
          applyPurchase(activeSub, EntitlementTier.SUBSCRIBED)
        } else {
          scope.launch {
            val cached = entitlementRepository.getCachedRecord()
            // Live Bazaar query returned empty while online -> clear stale Bazaar grant
            if (cached.tier == EntitlementTier.SUBSCRIBED || cached.tier == EntitlementTier.LIFETIME) {
              entitlementRepository.downgradeToFree()
            }
            entitlementRepository.updateRuntimeStatus {
              it.copy(isBusy = false, bazaarLoginRequired = false)
            }
          }
        }
      }
      queryFailed { err ->
        Log.w(TAG, "getSubscribedProducts failed: ${err.message}")
        val msg = err.message.orEmpty()
        entitlementRepository.updateRuntimeStatus {
          it.copy(
            isBusy = false,
            bazaarLoginRequired =
              msg.contains("login", ignoreCase = true) || msg.contains("account", ignoreCase = true),
            lastError = msg.ifBlank { null },
          )
        }
      }
    }
  }

  fun launchPurchase(
    registry: ActivityResultRegistry,
    plan: StorePlan,
    onCompleted: (Boolean, String?) -> Unit,
  ) {
    if (!ChannelConfig.isBazaarChannel) {
      onCompleted(false, "Poolakey purchase only runs in CAFE_BAZAAR channel")
      return
    }
    if (!isBazaarInstalled()) {
      entitlementRepository.updateRuntimeStatus { it.copy(bazaarInstalled = false) }
      onCompleted(false, "Cafe Bazaar is not installed")
      return
    }
    if (connection?.getState() != ConnectionState.Connected) {
      connectAndRefresh()
      onCompleted(false, "Connecting to Cafe Bazaar billing service. Please try again.")
      return
    }

    entitlementRepository.updateRuntimeStatus {
      it.copy(isBusy = true, bazaarLoginRequired = false, lastError = null)
    }

    val payload = "elm:${ElmDeviceFingerprint.compute(context)}:${plan.skuId}"
    val request = PurchaseRequest(productId = plan.skuId, payload = payload)

    if (plan.billingType == PlanBillingType.SUBSCRIPTION) {
      payment.subscribeProduct(registry = registry, request = request) {
        purchaseFlowBegan { /* Launched Bazaar payment sheet */ }
        failedToBeginFlow { throwable ->
          handlePurchaseError(throwable.message, onCompleted)
        }
        purchaseSucceed { purchaseInfo ->
          applyPurchase(purchaseInfo, EntitlementTier.SUBSCRIBED)
          onCompleted(true, null)
        }
        purchaseCanceled {
          entitlementRepository.updateRuntimeStatus { it.copy(isBusy = false) }
          onCompleted(false, null)
        }
        purchaseFailed { throwable -> handlePurchaseError(throwable.message, onCompleted) }
      }
    } else {
      payment.purchaseProduct(registry = registry, request = request) {
        purchaseFlowBegan { /* Launched Bazaar payment sheet */ }
        failedToBeginFlow { throwable ->
          handlePurchaseError(throwable.message, onCompleted)
        }
        purchaseSucceed { purchaseInfo ->
          applyPurchase(purchaseInfo, EntitlementTier.LIFETIME)
          onCompleted(true, null)
        }
        purchaseCanceled {
          entitlementRepository.updateRuntimeStatus { it.copy(isBusy = false) }
          onCompleted(false, null)
        }
        purchaseFailed { throwable -> handlePurchaseError(throwable.message, onCompleted) }
      }
    }
  }

  private fun handlePurchaseError(message: String?, onCompleted: (Boolean, String?) -> Unit) {
    val clean = message.orEmpty()
    val needsLogin =
      clean.contains("login", ignoreCase = true) || clean.contains("not logged", ignoreCase = true)
    entitlementRepository.updateRuntimeStatus {
      it.copy(isBusy = false, bazaarLoginRequired = needsLogin, lastError = clean.ifBlank { null })
    }
    onCompleted(false, clean.ifBlank { "Purchase failed" })
  }

  private fun applyPurchase(purchaseInfo: PurchaseInfo, tier: EntitlementTier) {
    scope.launch {
      val graceUntil =
        if (tier == EntitlementTier.LIFETIME) 0L
        else System.currentTimeMillis() + ChannelConfig.OFFLINE_GRACE_MILLIS
      entitlementRepository.persistVerifiedEntitlement(
        tier = tier,
        skuId = purchaseInfo.productId,
        orderId = purchaseInfo.orderId,
        purchaseToken = purchaseInfo.purchaseToken,
        offlineGraceUntilMs = graceUntil,
      )
      entitlementRepository.updateRuntimeStatus {
        it.copy(isBusy = false, bazaarLoginRequired = false, lastError = null)
      }

      // Non-blocking optional ELM token synchronization
      val sync =
        elmGateway.syncBazaarPurchase(
          deviceId = ElmDeviceFingerprint.compute(context),
          productSlug = ChannelConfig.elmProductSlug,
          skuId = purchaseInfo.productId,
          purchaseToken = purchaseInfo.purchaseToken,
          orderId = purchaseInfo.orderId,
        )
      if (sync is ElmSyncResult.Verified) {
        entitlementRepository.persistElmToken(sync.tokenPayload, sync.tokenSignature)
      }
    }
  }

  fun openBazaarLogin(ctx: Context) {
    val intent =
      Intent(Intent.ACTION_VIEW, Uri.parse("bazaar://login")).apply {
        setPackage(ChannelConfig.BAZAAR_PACKAGE_NAME)
        addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
      }
    runCatching { ctx.startActivity(intent) }.onFailure { openBazaarStoreHome(ctx) }
  }

  fun openBazaarStoreHome(ctx: Context) {
    val intent =
      Intent(Intent.ACTION_VIEW, Uri.parse("https://cafebazaar.ir/install")).apply {
        addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
      }
    runCatching { ctx.startActivity(intent) }
  }

  fun openBazaarRating(ctx: Context) {
    val editIntent =
      Intent(Intent.ACTION_EDIT, Uri.parse(ChannelConfig.bazaarDetailsDeepLink())).apply {
        setPackage(ChannelConfig.BAZAAR_PACKAGE_NAME)
        addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
      }
    runCatching { ctx.startActivity(editIntent) }
      .onFailure {
        val webIntent =
          Intent(Intent.ACTION_VIEW, Uri.parse(ChannelConfig.bazaarWebAppUrl())).apply {
            addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
          }
        runCatching { ctx.startActivity(webIntent) }
      }
  }

  fun openMoreAppsByDeveloper(ctx: Context) {
    val collectionIntent =
      Intent(
          Intent.ACTION_VIEW,
          Uri.parse("bazaar://collection?slug=by_author&aid=${ctx.packageName}"),
        )
        .apply {
          setPackage(ChannelConfig.BAZAAR_PACKAGE_NAME)
          addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
        }
    runCatching { ctx.startActivity(collectionIntent) }.onFailure { openBazaarRating(ctx) }
  }

  fun shareBazaarAppLink(ctx: Context, shareText: String, chooserTitle: String) {
    val sendIntent =
      Intent(Intent.ACTION_SEND).apply {
        type = "text/plain"
        putExtra(Intent.EXTRA_TEXT, "$shareText\n${ChannelConfig.bazaarWebAppUrl()}")
      }
    ctx.startActivity(Intent.createChooser(sendIntent, chooserTitle))
  }

  companion object {
    private const val TAG = "PoolakeyBillingManager"
  }
}
