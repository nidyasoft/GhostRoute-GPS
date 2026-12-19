package ir.yektap.epicghostgps.i18n

import ir.yektap.epicghostgps.billing.EntitlementTier
import ir.yektap.epicghostgps.billing.ProductSkus
import ir.yektap.epicghostgps.model.AppLanguage
import ir.yektap.epicghostgps.model.DistanceUnit
import ir.yektap.epicghostgps.model.MapSource
import ir.yektap.epicghostgps.model.MapType
import ir.yektap.epicghostgps.model.SimulationStatus
import ir.yektap.epicghostgps.model.SurfaceStyle
import ir.yektap.epicghostgps.model.ThemeMode
import ir.yektap.epicghostgps.model.ThemePattern
import ir.yektap.epicghostgps.model.TravelMode
import java.util.Locale
import kotlin.math.roundToInt

data class Strings(
  val appName: String,
  val cancel: String,
  val ok: String,
  val save: String,
  val delete: String,
  val load: String,
  val close: String,
  val back: String,
  val next: String,
  val done: String,
  val skip: String,
  val guideButton: String,
  val continueLabel: String,
  val upgradeProBadge: String,
  // Toolbar & Map Actions
  val toolSelect: String,
  val toolAddPoint: String,
  val toolDeleteLast: String,
  val toolMyLocation: String,
  val toolFitRoute: String,
  val toolClearRoute: String,
  val toolSettings: String,
  val toolPlay: String,
  val toolStop: String,
  val toolPause: String,
  val toolResume: String,
  val toolSavedRoutes: String,
  val toolImportGpx: String,
  val toolSaveRoute: String,
  val toolJoystick: String,
  // Status & HUD
  val statusIdle: String,
  val statusMoving: String,
  val statusPaused: String,
  val statusWaiting: String,
  val statusCompleted: String,
  val statusError: String,
  val modeRoute: String,
  val modeSinglePoint: String,
  val modeJoystick: String,
  val modeGpx: String,
  val speedLabel: String,
  val progressLabel: String,
  val traveledLabel: String,
  val remainingLabel: String,
  val stopCountdownLabel: String,
  val targetSpeedLabel: String,
  val freeTimerBadgePrefix: String,
  val mapHintLongPress: String,
  val mapHintAddActive: String,
  val routingSnapping: String,
  val routingOrs: String,
  val routingOsrm: String,
  val routingStraight: String,
  val routingOfflineFallback: String,
  // Messages & Errors
  val emptyRouteMessage: String,
  val routeCompletedMessage: String,
  val routeSavedMessage: String,
  val gpxImportedMessage: String,
  val gpxParseErrorMessage: String,
  val locationPermissionDenied: String,
  val realLocationUnavailable: String,
  val mockNotSelectedTitle: String,
  val mockNotSelectedBody: String,
  val openDeveloperOptions: String,
  val freeLimitReachedMessage: String,
  val proFeatureLockedMessage: String,
  // Waypoint Dialog
  val waypointEditorTitle: String,
  val waypointTypeStart: String,
  val waypointTypeMiddle: String,
  val waypointTypeEnd: String,
  val dwellSecondsLabel: String,
  val dwellSecondsHelper: String,
  val removeWaypoint: String,
  // Save Route Dialog
  val saveRouteTitle: String,
  val routeNameHint: String,
  val defaultRouteName: String,
  // Saved Routes Screen
  val savedRoutesTitle: String,
  val searchRoutesHint: String,
  val emptySavedRoutesTitle: String,
  val emptySavedRoutesSubtitle: String,
  val waypointsCountFormat: String,
  val sourceGpxBadge: String,
  val sourceManualBadge: String,
  // Joystick
  val joystickTitle: String,
  val joystickHint: String,
  // Settings Screen
  val settingsTitle: String,
  val sectionLanguageTheme: String,
  val languageLabel: String,
  val languageEnglish: String,
  val languagePersian: String,
  val themeModeLabel: String,
  val themeModeSystem: String,
  val themeModeDark: String,
  val themeModeLight: String,
  val themePatternLabel: String,
  val patternTacticalTeal: String,
  val patternEmeraldStealth: String,
  val patternMidnightCobalt: String,
  val patternDesertAmber: String,
  val customAccentLabel: String,
  val resetToPatternAccent: String,
  val surfaceStyleLabel: String,
  val surfaceInstrument: String,
  val surfacePill: String,
  val surfaceGlass: String,
  val themePreviewTitle: String,
  val themePreviewSubtitle: String,
  val sectionRoute: String,
  val onTheRoadsLabel: String,
  val onTheRoadsDesc: String,
  val travelModeLabel: String,
  val travelModeDriving: String,
  val travelModeWalking: String,
  val closedRouteLabel: String,
  val closedRouteDesc: String,
  val parkingAtEndpointLabel: String,
  val parkingAtEndpointDesc: String,
  val defaultSpeedLabel: String,
  val variableSpeedLabel: String,
  val variableSpeedDesc: String,
  val speedRangeLabel: String,
  val minSpeedLabel: String,
  val maxSpeedLabel: String,
  val variableSpeedActiveBadge: String,
  val sectionMap: String,
  val mapSourceLabel: String,
  val mapSourceOsm: String,
  val mapTypeLabel: String,
  val mapTypeNormal: String,
  val mapTypeSatellite: String,
  val mapTypeHybrid: String,
  val distanceUnitLabel: String,
  val distanceUnitKm: String,
  val distanceUnitMile: String,
  val sectionMotion: String,
  val updateDelayLabel: String,
  val fluctuateStandingLabel: String,
  val accuracyLabel: String,
  val slowDownTurningLabel: String,
  val slowDownTurningDesc: String,
  val realisticMotionLabel: String,
  val realisticMotionDesc: String,
  val sectionGeneral: String,
  val soundNotificationLabel: String,
  val soundNotificationDesc: String,
  val followMarkerLabel: String,
  val followMarkerDesc: String,
  val orsApiKeyLabel: String,
  val orsApiKeyDesc: String,
  val apiKeyEmpty: String,
  val apiKeyConfigured: String,
  // Support, Community, Legal & Sharing
  val sectionSupportLegal: String,
  val developerGuideSettingTitle: String,
  val developerGuideSettingDesc: String,
  val privacyPolicyTitle: String,
  val privacyPolicyDesc: String,
  val privacyPolicyWebsiteButton: String,
  val privacyPolicyOfflineTitle: String,
  val privacyPolicyFullBody: String,
  val shareAppApkTitle: String,
  val shareAppApkDesc: String,
  val shareAppApkChooserTitle: String,
  val shareAppApkPreparing: String,
  val shareAppApkError: String,
  val shareBazaarTitle: String,
  val shareBazaarDesc: String,
  val shareBazaarMessage: String,
  val rateBazaarTitle: String,
  val rateBazaarDesc: String,
  val moreBazaarAppsTitle: String,
  val moreBazaarAppsDesc: String,
  // Entitlement & Paywall
  val subscriptionCardTitle: String,
  val tierFreeLabel: String,
  val tierSubscribedLabel: String,
  val tierLifetimeLabel: String,
  val tierTrialLabel: String,
  val freePlanSubtitle: String,
  val proPlanSubtitle: String,
  val paywallTitle: String,
  val paywallSubtitle: String,
  val paywallFreeNotice: String,
  val paywallProBenefitsTitle: String,
  val benefitMultiRoute: String,
  val benefitRoadSnap: String,
  val benefitGpxSaved: String,
  val benefitJoystick: String,
  val benefitMotionPro: String,
  val benefitUnlimitedTime: String,
  val plan1mTitle: String,
  val plan3mTitle: String,
  val plan1yTitle: String,
  val planLifetimeTitle: String,
  val planRecommendedBadge: String,
  val planBuyButton: String,
  val restorePurchasesButton: String,
  val offlineGraceActiveLabel: String,
  val bazaarNotInstalledTitle: String,
  val bazaarNotInstalledBody: String,
  val installBazaarButton: String,
  val bazaarLoginRequiredTitle: String,
  val bazaarLoginRequiredBody: String,
  val bazaarLoginButton: String,
  val purchaseSuccessMessage: String,
  val websiteChannelTitle: String,
  val websiteChannelBody: String,
  val websiteDeviceIdLabel: String,
  val websiteLicenseKeyLabel: String,
  val websiteLicenseKeyHint: String,
  val websiteActivateButton: String,
  val websiteTrialButton: String,
  val websiteOpenStoreButton: String,
  val websiteManageAccountButton: String,
  val websiteRefreshStatusButton: String,
  val websiteUnbindDeviceButton: String,
  val websiteUnbindConfirmTitle: String,
  val websiteUnbindConfirmBody: String,
  val websiteCopyDeviceIdButton: String,
  val websiteDeviceIdCopiedMessage: String,
  val websiteRemainingLabel: String,
  val websiteExpiryDateLabel: String,
  val websiteActivatedAtLabel: String,
  val websiteLifetimeBadge: String,
  val websiteExpiringSoonBanner: String,
  val websiteEd25519VerifiedBadge: String,
  val websiteRevokedAlert: String,
  val websiteClockTamperAlert: String,
  val websitePlansReferenceTitle: String,
  val hudDetailsExpandLabel: String,
  val hudDetailsCollapseLabel: String,
  // Visual Onboarding Guide & Pre-Play Dialogs
  val guideHeaderTitle: String,
  val guidePage1Title: String,
  val guidePage1Body: String,
  val guidePage2Title: String,
  val guidePage2Body: String,
  val guidePage3Title: String,
  val guidePage3Body: String,
  val guideOpenDevSettings: String,
  val guideFinishButton: String,
  val prePlayHelpTitle: String,
  val prePlayHelpBody: String,
  val locationDisclosureTitle: String,
  val locationDisclosureBody: String,
  val locationDisclosureAccept: String,
  // Units
  val unitSeconds: String,
  val unitMeters: String,
  val unitKm: String,
  val unitMile: String,
  val unitKmh: String,
  val unitMph: String,
)

private val EnglishStrings = Strings(
  appName = "Epic Ghost GPS",
  cancel = "CANCEL",
  ok = "OK",
  save = "SAVE",
  delete = "Delete",
  load = "Load",
  close = "Close",
  back = "Back",
  next = "Next",
  done = "Done",
  skip = "Skip",
  guideButton = "Guide",
  continueLabel = "Continue",
  upgradeProBadge = "PRO",
  toolSelect = "Select",
  toolAddPoint = "Add Point",
  toolDeleteLast = "Delete Last",
  toolMyLocation = "My Location",
  toolFitRoute = "Fit Route",
  toolClearRoute = "Clear Route",
  toolSettings = "Settings",
  toolPlay = "Start Simulation",
  toolStop = "Stop Simulation",
  toolPause = "Pause",
  toolResume = "Resume",
  toolSavedRoutes = "Saved Routes",
  toolImportGpx = "Import GPX",
  toolSaveRoute = "Save Route",
  toolJoystick = "Joystick",
  statusIdle = "Ready",
  statusMoving = "Moving",
  statusPaused = "Paused",
  statusWaiting = "Stopped at Pin",
  statusCompleted = "Completed",
  statusError = "Attention",
  modeRoute = "Route Mode",
  modeSinglePoint = "Single Point",
  modeJoystick = "Joystick Mode",
  modeGpx = "GPX Playback",
  speedLabel = "Speed",
  progressLabel = "Progress",
  traveledLabel = "Traveled",
  remainingLabel = "Remaining",
  stopCountdownLabel = "Wait",
  targetSpeedLabel = "Target Speed",
  freeTimerBadgePrefix = "FREE",
  mapHintLongPress = "Long-press map to drop pins • Tap pin to edit dwell timer",
  mapHintAddActive = "Tap anywhere on map to add route point",
  routingSnapping = "Snapping to roads…",
  routingOrs = "ORS Road Path",
  routingOsrm = "OSRM Road Path",
  routingStraight = "Direct Path",
  routingOfflineFallback = "Offline Straight Path",
  emptyRouteMessage = "Add at least one point on the map to start.",
  routeCompletedMessage = "Route completed",
  routeSavedMessage = "Route saved to library",
  gpxImportedMessage = "GPX route loaded",
  gpxParseErrorMessage = "Could not read coordinates from this GPX file.",
  locationPermissionDenied = "Location permission needed to center on your real position.",
  realLocationUnavailable = "Unable to obtain current device location fix.",
  mockNotSelectedTitle = "Mock Location App Required",
  mockNotSelectedBody =
    "Android blocked simulated GPS injection. Open Developer Options, tap \"Select mock location app\", and choose Epic Ghost GPS.",
  openDeveloperOptions = "OPEN DEVELOPER OPTIONS",
  freeLimitReachedMessage =
    "Free 5-minute Single Point session ended. Upgrade to Pro for unlimited sessions and multi-point routes.",
  proFeatureLockedMessage = "This Pro feature requires an active subscription or lifetime unlock.",
  waypointEditorTitle = "Waypoint Settings",
  waypointTypeStart = "Start Pin",
  waypointTypeMiddle = "Waypoint",
  waypointTypeEnd = "Destination Pin",
  dwellSecondsLabel = "Stop duration (seconds)",
  dwellSecondsHelper = "0 = pass through without stopping",
  removeWaypoint = "Remove Pin",
  saveRouteTitle = "Save Current Route",
  routeNameHint = "Route name",
  defaultRouteName = "Route",
  savedRoutesTitle = "Saved Routes",
  searchRoutesHint = "Search saved routes…",
  emptySavedRoutesTitle = "No Saved Routes Yet",
  emptySavedRoutesSubtitle = "Plot waypoints on the map or import a GPX track to build your library.",
  waypointsCountFormat = "%d pins",
  sourceGpxBadge = "GPX",
  sourceManualBadge = "Route",
  joystickTitle = "Virtual Joystick",
  joystickHint = "Drag thumbstick to steer live GPS coordinates",
  settingsTitle = "Settings & Theme Studio",
  sectionLanguageTheme = "Language & Theme Studio",
  languageLabel = "App Language",
  languageEnglish = "English (LTR)",
  languagePersian = "فارسی (RTL)",
  themeModeLabel = "Appearance Mode",
  themeModeSystem = "System",
  themeModeDark = "Dark",
  themeModeLight = "Light",
  themePatternLabel = "Theme Pattern",
  patternTacticalTeal = "Tactical Telemetry",
  patternEmeraldStealth = "Emerald Stealth",
  patternMidnightCobalt = "Midnight Cobalt",
  patternDesertAmber = "Desert Amber",
  customAccentLabel = "Custom Accent Color",
  resetToPatternAccent = "Pattern Default",
  surfaceStyleLabel = "HUD & Card Style",
  surfaceInstrument = "Sharp",
  surfacePill = "Soft Pill",
  surfaceGlass = "Glass",
  themePreviewTitle = "Telemetry Preview",
  themePreviewSubtitle = "Live accent, typography & surface radius",
  sectionRoute = "Route",
  onTheRoadsLabel = "On the roads",
  onTheRoadsDesc = "Snap route to roads via ORS (with API key) or OSRM, offline fallback",
  travelModeLabel = "Travel mode",
  travelModeDriving = "Driving",
  travelModeWalking = "Walking",
  closedRouteLabel = "Closed route",
  closedRouteDesc = "Loop continuously back to the first point",
  parkingAtEndpointLabel = "Parking at endpoint",
  parkingAtEndpointDesc = "Hold and fluctuate at the destination instead of stopping",
  defaultSpeedLabel = "Simulation speed",
  variableSpeedLabel = "Fluctuating speed",
  variableSpeedDesc = "Pick a random speed in range for each location update interval",
  speedRangeLabel = "Speed range",
  minSpeedLabel = "Min speed (km/h)",
  maxSpeedLabel = "Max speed (km/h)",
  variableSpeedActiveBadge = "Random Range",
  sectionMap = "Map",
  mapSourceLabel = "Map engine",
  mapSourceOsm = "OpenStreetMap (OSMDroid)",
  mapTypeLabel = "Map type",
  mapTypeNormal = "Normal",
  mapTypeSatellite = "Satellite",
  mapTypeHybrid = "Hybrid",
  distanceUnitLabel = "Distance unit",
  distanceUnitKm = "Kilometers (km)",
  distanceUnitMile = "Miles (mi)",
  sectionMotion = "Motion",
  updateDelayLabel = "Location update delay",
  fluctuateStandingLabel = "Fluctuate standing point",
  accuracyLabel = "GPS accuracy",
  slowDownTurningLabel = "Slow down before turning",
  slowDownTurningDesc = "Reduce speed naturally around sharp route corners",
  realisticMotionLabel = "Realistic motion",
  realisticMotionDesc = "Add subtle speed & coordinate micro-variance",
  sectionGeneral = "General & Routing",
  soundNotificationLabel = "Sound notification",
  soundNotificationDesc = "Play subtle chime at waypoint stops & completion",
  followMarkerLabel = "Route guidance (Follow marker)",
  followMarkerDesc = "Keep camera centered on the simulated GPS marker",
  orsApiKeyLabel = "OpenRouteService API Key",
  orsApiKeyDesc = "Optional key for ORS road directions (uses OSRM if blank)",
  apiKeyEmpty = "Not set (using free OSRM)",
  apiKeyConfigured = "Configured",
  sectionSupportLegal = "Guide, Privacy & Community",
  developerGuideSettingTitle = "Developer Options Visual Guide",
  developerGuideSettingDesc = "Step-by-step illustrated setup for Mock Location App",
  privacyPolicyTitle = "Privacy Policy & Data Safety",
  privacyPolicyDesc = "How Epic Ghost GPS handles location permissions, billing & offline routing",
  privacyPolicyWebsiteButton = "Open Online Policy (yektap.ir)",
  privacyPolicyOfflineTitle = "Full Privacy Policy — Epic Ghost GPS",
  privacyPolicyFullBody =
    """
    1. Overview & Purpose
    Epic Ghost GPS ("the App") is a GPS location and route simulation utility developed for Android testing, navigation prototyping, and educational mapping workflows.

    2. Location Permission & Telemetry
    • ACCESS_FINE_LOCATION & ACCESS_COARSE_LOCATION are requested strictly to center the map on your current coordinates when you tap "My Location" and to support Android's location foreground service.
    • Simulated GPS coordinates injected via Android's Mock Location API stay strictly on your device and are NEVER uploaded, tracked, or sold to any analytics or advertising server.

    3. Third-Party Services & APIs
    • Map Tiles & Road Snapping: Coordinates for route waypoints may be sent directly over HTTPS to OpenStreetMap / OSRM / OpenRouteService solely to render map tiles and compute road geometry.
    • In-App Billing: In the Cafe Bazaar build, subscriptions and lifetime purchases are processed securely by Cafe Bazaar (Poolakey SDK). No credit card data is collected by the App.
    • License Verification (yektap.ir): An anonymous SHA-256 device hash and purchase token / license key may be transmitted to yektap.ir to issue signed Ed25519 entitlement tokens.

    4. Data Retention & User Control
    Saved routes, theme preferences, and GPX imports are stored locally on your device. Uninstalling the App removes local preferences and route databases.

    5. Contact
    Website: https://yektap.ir/epicghostgps-privacy/
    """.trimIndent(),
  shareAppApkTitle = "Share App (APK)",
  shareAppApkDesc = "Send APK via messengers, Bluetooth, Quick Share, or cloud storage",
  shareAppApkChooserTitle = "Share Epic Ghost GPS APK",
  shareAppApkPreparing = "Preparing APK file…",
  shareAppApkError = "Unable to export APK file on this device.",
  shareBazaarTitle = "Share Epic Ghost GPS",
  shareBazaarDesc = "Share the official Cafe Bazaar app link with friends",
  shareBazaarMessage = "Try Epic Ghost GPS — Route & Mock Location Simulator on Cafe Bazaar:",
  rateBazaarTitle = "Rate on Cafe Bazaar",
  rateBazaarDesc = "Support development with a 5-star review on Cafe Bazaar",
  moreBazaarAppsTitle = "More Apps on Cafe Bazaar",
  moreBazaarAppsDesc = "Browse other apps by Yektap on Cafe Bazaar",
  subscriptionCardTitle = "Epic Ghost GPS Pro",
  tierFreeLabel = "Free Tier",
  tierSubscribedLabel = "Pro Subscription Active",
  tierLifetimeLabel = "Pro Lifetime Unlocked",
  tierTrialLabel = "Pro Trial Active",
  freePlanSubtitle = "Free: Map browse + 2 pins + 5-min Single Point • Tap to upgrade",
  proPlanSubtitle = "All multi-waypoint, road snapping, GPX & joystick tools unlocked",
  paywallTitle = "Unlock Epic Ghost GPS Pro",
  paywallSubtitle = "Full route automation, road snapping, GPX tracks & unlimited runtime",
  paywallFreeNotice =
    "Free mode includes map browsing, settings, and Single Point simulation (up to 5 minutes per session).",
  paywallProBenefitsTitle = "Included with Pro",
  benefitMultiRoute = "Unlimited waypoints & multi-stop dwell routes",
  benefitRoadSnap = "Road snapping (ORS & OSRM) with Driving/Walking modes",
  benefitGpxSaved = "GPX track import & unlimited Saved Routes playback",
  benefitJoystick = "Live interactive Virtual Joystick steering",
  benefitMotionPro = "Fluctuating speed range, corner slowdown & realistic motion",
  benefitUnlimitedTime = "No 5-minute session limit on Single Point & Route playback",
  plan1mTitle = "1-Month Subscription",
  plan3mTitle = "3-Month Subscription",
  plan1yTitle = "1-Year Subscription",
  planLifetimeTitle = "Permanent Lifetime Unlock",
  planRecommendedBadge = "Best Value",
  planBuyButton = "Select",
  restorePurchasesButton = "Restore / Refresh Purchases",
  offlineGraceActiveLabel = "7-day offline entitlement cache active",
  bazaarNotInstalledTitle = "Cafe Bazaar Not Installed",
  bazaarNotInstalledBody =
    "Install or update Cafe Bazaar to subscribe or restore purchases securely.",
  installBazaarButton = "Get Cafe Bazaar",
  bazaarLoginRequiredTitle = "Cafe Bazaar Account Sign-In Required",
  bazaarLoginRequiredBody = "Please sign in to your Cafe Bazaar account to complete purchase or sync.",
  bazaarLoginButton = "Sign in to Bazaar",
  purchaseSuccessMessage = "Pro features unlocked! Enjoy Epic Ghost GPS Pro.",
  websiteChannelTitle = "Direct Website License (yektap.ir)",
  websiteChannelBody =
    "Activate your yektap.ir license key to sync directly with EMSLM AppHub, track exact remaining days & hours, and manage device transfers.",
  websiteDeviceIdLabel = "Device Fingerprint (SHA-256)",
  websiteLicenseKeyLabel = "ELM License Key",
  websiteLicenseKeyHint = "EGG-3M-XXXX-XXXX-XXXX",
  websiteActivateButton = "Activate License",
  websiteTrialButton = "Sync Status",
  websiteOpenStoreButton = "Open yektap.ir",
  websiteManageAccountButton = "Renew / Manage in Account",
  websiteRefreshStatusButton = "Refresh from Server",
  websiteUnbindDeviceButton = "Unbind This Device",
  websiteUnbindConfirmTitle = "Unbind Current Device?",
  websiteUnbindConfirmBody =
    "This removes this phone from your license seats on yektap.ir so you can activate on another device. Cooldown rules apply.",
  websiteCopyDeviceIdButton = "Copy ID",
  websiteDeviceIdCopiedMessage = "Device ID copied",
  websiteRemainingLabel = "Time Remaining",
  websiteExpiryDateLabel = "Expires (Iran Time)",
  websiteActivatedAtLabel = "Activated On",
  websiteLifetimeBadge = "Lifetime License (Never Expires)",
  websiteExpiringSoonBanner = "Less than 72 hours remaining — renew soon to avoid interruption.",
  websiteEd25519VerifiedBadge = "Ed25519 Signed",
  websiteRevokedAlert = "This license has been revoked (Signed CRL). Please contact support.",
  websiteClockTamperAlert = "Clock rollback detected (HWM). Set device time to automatic and refresh.",
  websitePlansReferenceTitle = "Available Plans on yektap.ir",
  hudDetailsExpandLabel = "Details",
  hudDetailsCollapseLabel = "Less",
  guideHeaderTitle = "Developer Setup Guide",
  guidePage1Title = "1. Enable Developer Options",
  guidePage1Body =
    "Open phone Settings → About phone → tap \"Build number\" 7 times until Android shows \"You are now a developer!\".",
  guidePage2Title = "2. Select Mock Location App",
  guidePage2Body =
    "Go to Settings → System → Developer options → scroll to \"Select mock location app\" and pick Epic Ghost GPS.",
  guidePage3Title = "3. Plot Route & Simulate",
  guidePage3Body =
    "Long-press on the map to drop pins (Free: 5-min Single Point, Pro: unlimited multi-point routes, GPX & Joystick) and tap Play.",
  guideOpenDevSettings = "Open Developer Options",
  guideFinishButton = "Got It, Open Map",
  prePlayHelpTitle = "Need Setup Help?",
  prePlayHelpBody =
    "Mock GPS requires selecting Epic Ghost GPS inside Android Developer Options. Would you like to view the illustrated setup guide before starting?",
  locationDisclosureTitle = "Location Permission Notice",
  locationDisclosureBody =
    "Epic Ghost GPS uses Android Location permission only to center the map on your current position and maintain the active foreground simulation service. Your coordinates are never sold or shared for advertising.",
  locationDisclosureAccept = "Agree & Continue",
  unitSeconds = "s",
  unitMeters = "m",
  unitKm = "km",
  unitMile = "mi",
  unitKmh = "km/h",
  unitMph = "mph",
)

private val PersianStrings = Strings(
  appName = "Epic Ghost GPS",
  cancel = "انصراف",
  ok = "تأیید",
  save = "ذخیره",
  delete = "حذف",
  load = "بارگذاری",
  close = "بستن",
  back = "بازگشت",
  next = "بعدی",
  done = "پایان",
  skip = "رد کردن",
  guideButton = "راهنما",
  continueLabel = "ادامه و شروع",
  upgradeProBadge = "حرفه‌ای",
  toolSelect = "انتخاب",
  toolAddPoint = "افزودن نقطه",
  toolDeleteLast = "حذف آخرین نقطه",
  toolMyLocation = "موقعیت من",
  toolFitRoute = "نمایش کل مسیر",
  toolClearRoute = "پاک کردن مسیر",
  toolSettings = "تنظیمات",
  toolPlay = "شروع شبیه‌سازی",
  toolStop = "توقف شبیه‌سازی",
  toolPause = "مکث",
  toolResume = "ادامه",
  toolSavedRoutes = "مسیرهای ذخیره",
  toolImportGpx = "ورود GPX",
  toolSaveRoute = "ذخیره مسیر",
  toolJoystick = "جوی‌استیک",
  statusIdle = "آماده",
  statusMoving = "در حال حرکت",
  statusPaused = "متوقف",
  statusWaiting = "توقف در نقطه",
  statusCompleted = "تکمیل شد",
  statusError = "توجه",
  modeRoute = "حالت مسیر",
  modeSinglePoint = "تک‌نقطه",
  modeJoystick = "حالت جوی‌استیک",
  modeGpx = "پخش GPX",
  speedLabel = "سرعت",
  progressLabel = "پیشرفت",
  traveledLabel = "طی‌شده",
  remainingLabel = "باقیمانده",
  stopCountdownLabel = "انتظار",
  targetSpeedLabel = "سرعت هدف",
  freeTimerBadgePrefix = "رایگان",
  mapHintLongPress = "برای افزودن نقطه روی نقشه لمس طولانی کنید • برای زمان توقف روی نشانگر بزنید",
  mapHintAddActive = "برای افزودن نقطه روی نقشه ضربه بزنید",
  routingSnapping = "در حال مسیریابی روی جاده…",
  routingOrs = "مسیریابی ORS",
  routingOsrm = "مسیریابی OSRM",
  routingStraight = "مسیر مستقیم",
  routingOfflineFallback = "مسیر مستقیم آفلاین",
  emptyRouteMessage = "برای شروع حداقل یک نقطه روی نقشه اضافه کنید.",
  routeCompletedMessage = "مسیر با موفقیت به پایان رسید",
  routeSavedMessage = "مسیر در کتابخانه ذخیره شد",
  gpxImportedMessage = "فایل مسیر GPX بارگذاری شد",
  gpxParseErrorMessage = "امکان خواندن مختصات از این فایل GPX وجود ندارد.",
  locationPermissionDenied = "برای نمایش موقعیت واقعی، مجوز مکان لازم است.",
  realLocationUnavailable = "دریافت موقعیت فعلی دستگاه امکان‌پذیر نبود.",
  mockNotSelectedTitle = "انتخاب اپ مکان ساختگی لازم است",
  mockNotSelectedBody =
    "اندروید تزریق موقعیت را مسدود کرد. وارد Developer Options شوید، گزینه «Select mock location app» را بزنید و Epic Ghost GPS را انتخاب کنید.",
  openDeveloperOptions = "باز کردن تنظیمات توسعه‌دهنده",
  freeLimitReachedMessage =
    "زمان شبیه‌سازی تک‌نقطه ۵ دقیقه‌ای رایگان به پایان رسید. برای استفاده نامحدود و مسیرهای چندنقطه‌ای نسخه حرفه‌ای را فعال کنید.",
  proFeatureLockedMessage = "این قابلیت حرفه‌ای نیازمند تهیه اشتراک یا نسخه دائمی است.",
  waypointEditorTitle = "تنظیمات نقطه مسیر",
  waypointTypeStart = "نقطه شروع",
  waypointTypeMiddle = "نقطه میانی",
  waypointTypeEnd = "نقطه پایان",
  dwellSecondsLabel = "مدت توقف (ثانیه)",
  dwellSecondsHelper = "۰ = عبور بدون توقف",
  removeWaypoint = "حذف نقطه",
  saveRouteTitle = "ذخیره مسیر فعلی",
  routeNameHint = "نام مسیر",
  defaultRouteName = "مسیر",
  savedRoutesTitle = "مسیرهای ذخیره‌شده",
  searchRoutesHint = "جستجو در مسیرها…",
  emptySavedRoutesTitle = "هنوز مسیری ذخیره نشده است",
  emptySavedRoutesSubtitle = "نقاطی روی نقشه بگذارید یا یک فایل GPX وارد کنید.",
  waypointsCountFormat = "%d نقطه",
  sourceGpxBadge = "GPX",
  sourceManualBadge = "مسیر",
  joystickTitle = "جوی‌استیک مجازی",
  joystickHint = "برای هدایت زنده مختصات GPS دسته را بکشید",
  settingsTitle = "تنظیمات و استودیو تم",
  sectionLanguageTheme = "زبان و استودیو تم",
  languageLabel = "زبان برنامه",
  languageEnglish = "English (LTR)",
  languagePersian = "فارسی (RTL)",
  themeModeLabel = "حالت نمایش",
  themeModeSystem = "سیستم",
  themeModeDark = "تیره",
  themeModeLight = "روشن",
  themePatternLabel = "الگوی تم",
  patternTacticalTeal = "تله‌متری فیروزه‌ای",
  patternEmeraldStealth = "زمردی مخفی",
  patternMidnightCobalt = "کبالت نیمه‌شب",
  patternDesertAmber = "کهربایی کویر",
  customAccentLabel = "رنگ تاکیدی دلخواه",
  resetToPatternAccent = "پیش‌فرض الگو",
  surfaceStyleLabel = "سبک کارت و HUD",
  surfaceInstrument = "تیز",
  surfacePill = "نرم",
  surfaceGlass = "شیشه‌ای",
  themePreviewTitle = "پیشنمایش تله‌متری",
  themePreviewSubtitle = "رنگ تاکیدی، تایپوگرافی و انحنای سطوح",
  sectionRoute = "مسیر",
  onTheRoadsLabel = "حرکت روی جاده",
  onTheRoadsDesc = "مسیریابی جاده‌ای با ORS (در صورت داشتن کلید) یا OSRM با پشتیبان آفلاین",
  travelModeLabel = "حالت حرکت",
  travelModeDriving = "رانندگی",
  travelModeWalking = "پیاده‌روی",
  closedRouteLabel = "مسیر بسته",
  closedRouteDesc = "تکرار پیوسته مسیر به نقطه اول",
  parkingAtEndpointLabel = "توقف در نقطه پایان",
  parkingAtEndpointDesc = "ماندن و نوسان در مقصد پس از پایان مسیر",
  defaultSpeedLabel = "سرعت شبیه‌سازی",
  variableSpeedLabel = "سرعت نوسانی",
  variableSpeedDesc = "تعیین سرعت تصادفی در بازه مشخص برای هر دوره به‌روزرسانی موقعیت",
  speedRangeLabel = "بازه سرعت",
  minSpeedLabel = "حداقل سرعت (km/h)",
  maxSpeedLabel = "حداکثر سرعت (km/h)",
  variableSpeedActiveBadge = "بازه تصادفی",
  sectionMap = "نقشه",
  mapSourceLabel = "موتور نقشه",
  mapSourceOsm = "OpenStreetMap (OSMDroid)",
  mapTypeLabel = "نوع نقشه",
  mapTypeNormal = "عادی",
  mapTypeSatellite = "ماهواره‌ای",
  mapTypeHybrid = "ترکیبی",
  distanceUnitLabel = "واحد مسافت",
  distanceUnitKm = "کیلومتر (km)",
  distanceUnitMile = "مایل (mi)",
  sectionMotion = "حرکت و GPS",
  updateDelayLabel = "فاصله به‌روزرسانی موقعیت",
  fluctuateStandingLabel = "نوسان در حالت ایستاده",
  accuracyLabel = "دقت GPS",
  slowDownTurningLabel = "کاهش سرعت در پیچ‌ها",
  slowDownTurningDesc = "کاهش طبیعی سرعت پیش از تغییر جهت‌های تند",
  realisticMotionLabel = "حرکت واقع‌گرایانه",
  realisticMotionDesc = "افزودن نوسان طبیعی جزئی به سرعت و مختصات",
  sectionGeneral = "عمومی و مسیریابی",
  soundNotificationLabel = "اعلان صوتی",
  soundNotificationDesc = "پخش صدای کوتاه هنگام توقف در نقطه و پایان مسیر",
  followMarkerLabel = "دنبال کردن نشانگر",
  followMarkerDesc = "همگام‌سازی دوربین نقشه با موقعیت شبیه‌سازی‌شده",
  orsApiKeyLabel = "کلید API سرویس OpenRouteService",
  orsApiKeyDesc = "اختیاری برای مسیریابی ORS (در صورت خالی بودن از OSRM استفاده می‌شود)",
  apiKeyEmpty = "تنظیم نشده (استفاده از OSRM)",
  apiKeyConfigured = "تنظیم شده",
  sectionSupportLegal = "راهنما، حریم خصوصی و کافه‌بازار",
  developerGuideSettingTitle = "راهنمای تصویری تنظیمات توسعه‌دهنده",
  developerGuideSettingDesc = "آموزش مرحله‌به‌مرحله انتخاب برنامه موقعیت ساختگی (Mock Location)",
  privacyPolicyTitle = "سیاست حریم خصوصی و امنیت داده‌ها",
  privacyPolicyDesc = "نحوه استفاده از دسترسی مکان، پرداخت کافه‌بازار و لینک وب‌سایت",
  privacyPolicyWebsiteButton = "مشاهده صفحه آنلاین (yektap.ir)",
  privacyPolicyOfflineTitle = "سیاست حریم خصوصی — Epic Ghost GPS",
  privacyPolicyFullBody =
    """
    ۱. معرفی و هدف اپلیکیشن
    اپلیکیشن Epic Ghost GPS یک ابزار حرفه‌ای برای شبیه‌سازی موقعیت GPS و مسیرهای حرکتی روی دستگاه‌های اندروید جهت تست نرم‌افزار، شبیه‌سازی ناوبری و آزمایش سناریوهای مکانی است.

    ۲. دسترسی مکان (Location Permission) و داده‌ها
    • دسترسی‌های ACCESS_FINE_LOCATION و ACCESS_COARSE_LOCATION صرفاً برای نمایش موقعیت فعلی شما هنگام زدن دکمه «موقعیت من» و اجرای پایدار سرویس پیش‌زمینه (Foreground Service) درخواست می‌شوند.
    • مختصات شبیه‌سازی‌شده فقط به صورت محلی به سیستم Mock Location اندروید تزریق می‌شوند و هیچ‌گونه ردیابی یا فروش اطلاعات مکانی به سرورهای تبلیغاتی انجام نمی‌شود.

    ۳. سرویس‌های شخص ثالث و پرداخت
    • نقشه و مسیریابی: مختصات نقاط مسیر برای دریافت کاشی‌های نقشه و مسیر جاده‌ای مستقیماً از طریق HTTPS به سرویس‌های OpenStreetMap، OSRM و در صورت وارد کردن کلید توسط کاربر به OpenRouteService ارسال می‌شود.
    • پرداخت درون‌برنامه‌ای: در نسخه کافه‌بازار، پرداخت اشتراک‌ها و نسخه دائمی از طریق درگاه امن کافه‌بازار (کتابخانه Poolakey) انجام شده و هیچ اطلاعات بانکی در اپ ذخیره نمی‌شود.
    • همگام‌سازی لایسنس (yektap.ir): شناسه رمزنگاری‌شده دستگاه (SHA-256) و توکن خرید جهت صدور توکن تایید امضاشده با Ed25519 قابل همگام‌سازی است.

    ۴. کنترل کاربر و نگهداری اطلاعات
    مسیرهای ذخیره‌شده، تنظیمات تم و فایل‌های GPX به صورت محلی روی گوشی نگهداری می‌شوند و با حذف اپلیکیشن پاک خواهند شد.

    ۵. پشتیبانی و وب‌سایت
    آدرس صفحه حریم خصوصی: https://yektap.ir/epicghostgps-privacy/
    """.trimIndent(),
  shareAppApkTitle = "اشتراک‌گذاری اپلیکیشن (فایل APK)",
  shareAppApkDesc = "ارسال فایل APK از طریق پیام‌رسان‌ها، بلوتوث یا فضای ابری",
  shareAppApkChooserTitle = "اشتراک‌گذاری فایل APK برنامه Epic Ghost GPS",
  shareAppApkPreparing = "در حال آماده‌سازی فایل APK…",
  shareAppApkError = "امکان استخراج فایل APK در این دستگاه وجود ندارد.",
  shareBazaarTitle = "معرفی اپلیکیشن در کافه‌بازار",
  shareBazaarDesc = "ارسال لینک رسمی کافه‌بازار برنامه برای دوستان",
  shareBazaarMessage = "اپلیکیشن شبیه‌ساز مسیر و موقعیت GPS حرفه‌ای Epic Ghost GPS در کافه‌بازار:",
  rateBazaarTitle = "ثبت امتیاز و نظر در کافه‌بازار",
  rateBazaarDesc = "با ثبت امتیاز ۵ ستاره از توسعه و بروزرسانی برنامه حمایت کنید",
  moreBazaarAppsTitle = "سایر برنامه‌های ما در کافه‌بازار",
  moreBazaarAppsDesc = "مشاهده سایر اپلیکیشن‌های تیم یکتاپ در کافه‌بازار",
  subscriptionCardTitle = "نسخه حرفه‌ای Epic Ghost GPS",
  tierFreeLabel = "نسخه رایگان",
  tierSubscribedLabel = "اشتراک حرفه‌ای فعال",
  tierLifetimeLabel = "نسخه دائمی فعال",
  tierTrialLabel = "دوره آزمایشی فعال",
  freePlanSubtitle = "رایگان: نقشه آزاد + ۲ نقطه + ۵ دقیقه تک‌نقطه • برای ارتقا بزنید",
  proPlanSubtitle = "تمام قابلیت‌های مسیر چندنقطه‌ای، جاده‌ای، GPX و جوی‌استیک باز هستند",
  paywallTitle = "ارتقا به Epic Ghost GPS حرفه‌ای",
  paywallSubtitle = "شبیه‌سازی مسیر کامل، حرکت روی جاده، فایل GPX و زمان نامحدود",
  paywallFreeNotice =
    "در حالت رایگان، مرور نقشه، تنظیمات و شبیه‌سازی تک‌نقطه (تا ۵ دقیقه در هر اجرا) بدون پرداخت باز است.",
  paywallProBenefitsTitle = "امکانات نسخه حرفه‌ای",
  benefitMultiRoute = "ثبت نامحدود نقاط مسیر (۳ نقطه به بالا) با توقف زمان‌دار در هر ایستگاه",
  benefitRoadSnap = "مسیریابی دقیق روی جاده (OSRM / ORS) برای خودرو و پیاده",
  benefitGpxSaved = "ورود و پخش فایل‌های GPX و مسیرهای ذخیره‌شده",
  benefitJoystick = "هدایت زنده موقعیت با جوی‌استیک مجازی",
  benefitMotionPro = "سرعت نوسانی تصادفی، کاهش سرعت در پیچ‌ها و حرکت واقع‌گرایانه",
  benefitUnlimitedTime = "حذف محدودیت ۵ دقیقه‌ای شبیه‌سازی تک‌نقطه و اجرای نامحدود",
  plan1mTitle = "اشتراک یک‌ماهه",
  plan3mTitle = "اشتراک سه‌ماهه",
  plan1yTitle = "اشتراک یک‌ساله",
  planLifetimeTitle = "خرید دائمی (همیشگی)",
  planRecommendedBadge = "پیشنهاد ویژه",
  planBuyButton = "انتخاب",
  restorePurchasesButton = "بازیابی و بررسی اشتراک قبلی",
  offlineGraceActiveLabel = "کش آفلاین ۷ روزه فعال است (اعتبارسنجی ایمن)",
  bazaarNotInstalledTitle = "کافه‌بازار نصب نیست",
  bazaarNotInstalledBody =
    "برای خرید اشتراک یا بازیابی خریدهای قبلی، ابتدا اپلیکیشن کافه‌بازار را نصب یا به‌روزرسانی کنید.",
  installBazaarButton = "نصب کافه‌بازار",
  bazaarLoginRequiredTitle = "ورود به حساب کافه‌بازار لازم است",
  bazaarLoginRequiredBody = "لطفاً وارد حساب کاربری خود در کافه‌بازار شوید و سپس دوباره تلاش کنید.",
  bazaarLoginButton = "ورود به کافه‌بازار",
  purchaseSuccessMessage = "نسخه حرفه‌ای فعال شد! تمام قابلیت‌ها در دسترس هستند.",
  websiteChannelTitle = "لایسنس مستقیم وب‌سایت (yektap.ir)",
  websiteChannelBody =
    "کلید لایسنس خریداری‌شده از yektap.ir را وارد کنید تا اتصال فعال با سرور EMSLM AppHub برقرار شده و زمان دقیق باقی‌مانده نمایش داده شود.",
  websiteDeviceIdLabel = "شناسه دستگاه (SHA-256)",
  websiteLicenseKeyLabel = "کلید لایسنس AppHub",
  websiteLicenseKeyHint = "EGG-3M-XXXX-XXXX-XXXX",
  websiteActivateButton = "فعال‌سازی لایسنس",
  websiteTrialButton = "بررسی وضعیت",
  websiteOpenStoreButton = "ورود به yektap.ir",
  websiteManageAccountButton = "تمدید / مدیریت در حساب کاربری",
  websiteRefreshStatusButton = "بررسی مجدد از سرور",
  websiteUnbindDeviceButton = "آزادسازی این دستگاه",
  websiteUnbindConfirmTitle = "آزادسازی این گوشی از لایسنس؟",
  websiteUnbindConfirmBody =
    "با تایید، این دستگاه از لیست دستگاه‌های فعال لایسنس در yektap.ir آزاد می‌شود تا بتوانید روی گوشی دیگری فعال‌سازی کنید. قوانین دوره انتظار (Cooldown) اعمال می‌شود.",
  websiteCopyDeviceIdButton = "کپی شناسه",
  websiteDeviceIdCopiedMessage = "شناسه دستگاه کپی شد",
  websiteRemainingLabel = "زمان باقی‌مانده",
  websiteExpiryDateLabel = "تاریخ دقیق انقضا (به وقت ایران)",
  websiteActivatedAtLabel = "تاریخ فعال‌سازی اولیه",
  websiteLifetimeBadge = "لایسنس دائمی مادام‌العمر (بدون انقضا)",
  websiteExpiringSoonBanner = "کمتر از ۷۲ ساعت از اشتراک باقی مانده؛ برای جلوگیری از قطع شدن تمدید کنید.",
  websiteEd25519VerifiedBadge = "امضای معتبر Ed25519",
  websiteRevokedAlert = "این لایسنس ابطال شده است (Signed CRL). با پشتیبانی yektap.ir تماس بگیرید.",
  websiteClockTamperAlert = "عقب بردن ساعت دستگاه شناسایی شد (HWM). ساعت گوشی را روی خودکار قرار دهید.",
  websitePlansReferenceTitle = "پلن‌های رسمی در yektap.ir",
  hudDetailsExpandLabel = "جزئیات",
  hudDetailsCollapseLabel = "بستن",
  guideHeaderTitle = "راهنمای راه‌اندازی گوشی",
  guidePage1Title = "۱. فعال‌سازی بخش توسعه‌دهنده (Developer Options)",
  guidePage1Body =
    "وارد تنظیمات گوشی (Settings) ← درباره تلفن (About phone) شوید و ۷ بار روی «Build number / شماره ساخت» ضربه بزنید تا بخش Developer Options فعال شود.",
  guidePage2Title = "۲. انتخاب برنامه مکان ساختگی",
  guidePage2Body =
    "در تنظیمات ← سیستم ← Developer options گزینه «Select mock location app» را پیدا کرده و اپلیکیشن Epic Ghost GPS را انتخاب کنید.",
  guidePage3Title = "۳. رسم مسیر و اجرای شبیه‌سازی",
  guidePage3Body =
    "روی نقشه لمس طولانی کنید تا نقاط ثبت شوند (رایگان: تک‌نقطه ۵ دقیقه‌ای؛ حرفه‌ای: مسیر کامل، GPX و جوی‌استیک) و سپس دکمه Play را بزنید.",
  guideOpenDevSettings = "باز کردن Developer Options",
  guideFinishButton = "متوجه شدم، ورود به نقشه",
  prePlayHelpTitle = "نیاز به راهنما دارید؟",
  prePlayHelpBody =
    "برای تزریق موقعیت GPS لازم است Epic Ghost GPS در Developer Options گوشی انتخاب شده باشد. پیش از شروع مایلید راهنمای تصویری کامل را ببینید؟",
  locationDisclosureTitle = "اطلاعیه شفاف دسترسی موقعیت مکانی",
  locationDisclosureBody =
    "اپلیکیشن Epic Ghost GPS از دسترسی مکان (Location) فقط برای تمرکز نقشه روی موقعیت فعلی شما و اجرای پایدار سرویس پیش‌زمینه شبیه‌سازی استفاده می‌کند. اطلاعات مکانی شما به هیچ سرور تبلیغاتی ارسال نمی‌شود.",
  locationDisclosureAccept = "موافقم و ادامه",
  unitSeconds = "ثانیه",
  unitMeters = "متر",
  unitKm = "km",
  unitMile = "mi",
  unitKmh = "km/h",
  unitMph = "mph",
)

fun localizedStrings(language: AppLanguage): Strings =
  when (language) {
    AppLanguage.EN -> EnglishStrings
    AppLanguage.FA -> PersianStrings
  }

fun Strings.statusText(status: SimulationStatus): String =
  when (status) {
    SimulationStatus.IDLE -> statusIdle
    SimulationStatus.MOVING -> statusMoving
    SimulationStatus.PAUSED -> statusPaused
    SimulationStatus.WAITING -> statusWaiting
    SimulationStatus.COMPLETED -> statusCompleted
    SimulationStatus.ERROR -> statusError
  }

fun Strings.travelModeText(mode: TravelMode): String =
  when (mode) {
    TravelMode.DRIVING -> travelModeDriving
    TravelMode.WALKING -> travelModeWalking
  }

fun Strings.mapSourceText(source: MapSource): String =
  when (source) {
    MapSource.OSM -> mapSourceOsm
  }

fun Strings.mapTypeText(type: MapType): String =
  when (type) {
    MapType.NORMAL -> mapTypeNormal
    MapType.SATELLITE -> mapTypeSatellite
    MapType.HYBRID -> mapTypeHybrid
  }

fun Strings.distanceUnitText(unit: DistanceUnit): String =
  when (unit) {
    DistanceUnit.KM -> distanceUnitKm
    DistanceUnit.MILE -> distanceUnitMile
  }

fun Strings.themeModeText(mode: ThemeMode): String =
  when (mode) {
    ThemeMode.SYSTEM -> themeModeSystem
    ThemeMode.DARK -> themeModeDark
    ThemeMode.LIGHT -> themeModeLight
  }

fun Strings.themePatternText(pattern: ThemePattern): String =
  when (pattern) {
    ThemePattern.TACTICAL_TEAL -> patternTacticalTeal
    ThemePattern.EMERALD_STEALTH -> patternEmeraldStealth
    ThemePattern.MIDNIGHT_COBALT -> patternMidnightCobalt
    ThemePattern.DESERT_AMBER -> patternDesertAmber
  }

fun Strings.surfaceStyleText(style: SurfaceStyle): String =
  when (style) {
    SurfaceStyle.INSTRUMENT -> surfaceInstrument
    SurfaceStyle.PILL -> surfacePill
    SurfaceStyle.GLASS -> surfaceGlass
  }

fun Strings.tierTitle(tier: EntitlementTier): String =
  when (tier) {
    EntitlementTier.FREE -> tierFreeLabel
    EntitlementTier.SUBSCRIBED -> tierSubscribedLabel
    EntitlementTier.LIFETIME -> tierLifetimeLabel
    EntitlementTier.TRIAL -> tierTrialLabel
  }

fun Strings.planTitle(skuId: String): String =
  when (skuId) {
    ProductSkus.SUB_1M -> plan1mTitle
    ProductSkus.SUB_3M -> plan3mTitle
    ProductSkus.SUB_1Y -> plan1yTitle
    ProductSkus.PRO_LIFETIME -> planLifetimeTitle
    else -> skuId
  }

fun formatTomanFallback(toman: Long, language: AppLanguage): String {
  val formatted = String.format(Locale.US, "%,d", toman)
  return if (language == AppLanguage.FA) "$formatted تومان" else "$formatted Toman"
}

fun formatDistance(meters: Double, unit: DistanceUnit, strings: Strings): String {
  return when (unit) {
    DistanceUnit.KM -> {
      if (meters < 1000.0) {
        "${meters.roundToInt()} ${strings.unitMeters}"
      } else {
        String.format(Locale.US, "%.2f %s", meters / 1000.0, strings.unitKm)
      }
    }
    DistanceUnit.MILE -> {
      val miles = meters / 1609.344
      if (miles < 0.2) {
        val feet = (meters * 3.28084).roundToInt()
        "$feet ft"
      } else {
        String.format(Locale.US, "%.2f %s", miles, strings.unitMile)
      }
    }
  }
}

fun formatSpeed(kmh: Float, unit: DistanceUnit, strings: Strings): String {
  return when (unit) {
    DistanceUnit.KM -> String.format(Locale.US, "%.1f %s", kmh, strings.unitKmh)
    DistanceUnit.MILE -> String.format(Locale.US, "%.1f %s", kmh * 0.621371f, strings.unitMph)
  }
}
