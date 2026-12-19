<?php
/**
 * Unified JSON Product Package & Showcase Engine (`apphub-product-package/v1`).
 * Enables 1-click creation/update of an independent `apphub_app` variable WooCommerce
 * product, license plans, Ed25519 keys, consumer showcase, infographics, FAQs, and SEO.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class EMSLM_AppHub_Product_Package {

    const SCHEMA_VERSION = 'apphub-product-package/v1';

    /**
     * Complete Epic Ghost GPS (`epic-ghost-gps`) Unified Package Preset with exact 4 CafeBazaar SKUs.
     */
    public static function get_ghostroute_product_package_array() {
        $site     = function_exists( 'home_url' ) ? home_url() : 'https://yektap.ir';
        $icon_url = defined( 'EMSLM_PLUGIN_URL' ) ? EMSLM_PLUGIN_URL . 'assets/images/epic-ghost-gps-icon.png' : '';
        $priv_url = function_exists( 'home_url' ) ? home_url( '/epicghostgps-privacy/' ) : 'https://yektap.ir/epicghostgps-privacy/';

        $desc_fa_full = "اپیک گوست جی‌پی‌اس (Epic Ghost GPS) یک ابزار دقیق شبیه‌سازی موقعیت مکانی و مسیر GPS است که برای توسعه‌دهندگان، تست‌کنندگان نرم‌افزارهای مکانی و شبیه‌سازی سناریوهای ناوبری طراحی شده است. این اپلیکیشن با استفاده از قابلیت رسمی Mock Location در تنظیمات توسعه‌دهنده اندروید (Developer Options) کار می‌کند و به دسترسی روت (Root) نیازی ندارد.\n\n"
            . "✨ امکانات نسخه رایگان:\n"
            . "• موقعیت جعلی نقطه‌ای دقیق روی نقشه\n"
            . "• جوی‌استیک شناور روی صفحه با سرعت‌های قابل تنظیم\n"
            . "• ثبت سوابق موقعیت‌های اخیر و ذخیره مکان‌های منتخب\n\n"
            . "👑 امکانات نسخه حرفه‌ای (Pro):\n"
            . "• شبیه‌سازی حرکت واقعی روی مسیر جاده با موتور OSRM (پیاده، دوچرخه، خودرو)\n"
            . "• ورود و اجرای فایل‌های GPX، KML و CSV با سرعت و حلقه تکرار قابل تنظیم\n"
            . "• پشتیبانی از نقاط میانی (Multi-Waypoint) و توقف‌های برنامه‌ریزی‌شده\n"
            . "• پروفایل نوسان سرعت طبیعی و فایل آفلاین رمزنگاری‌شده Ed25519";

        return array(
            'schema'      => self::SCHEMA_VERSION,
            'exported_at' => gmdate( 'c' ),
            'app'         => array(
                'app_slug'        => 'epic-ghost-gps',
                'app_name'        => 'Epic Ghost GPS',
                'package_name'    => 'ir.yektap.ghostroute',
                'description'     => $desc_fa_full,
                'default_channel' => 'DIRECT_WEBSITE',
                'api_base_url'    => $site,
                'token_prefix'    => 'ELM-V1',
                'min_android'     => 'Android 8.0+ (API 26)',
                'ed25519_public'  => 'f2de472428e9378c6fa0b9936ab235e2f93bc919ecdcd8ed8ac2c0f0a1edfffb',
                'channels'        => array(
                    'DIRECT_WEBSITE' => array(
                        'enabled'      => true,
                        'title'        => 'نسخه مستقیم وب‌سایت (yektap.ir)',
                        'subtitle'     => 'نصب مستقیم APK + لایسنس رمزنگاری‌شده Ed25519 + فایل آفلاین .lic',
                        'download_url' => trailingslashit( $site ) . 'downloads/epic-ghost-gps-latest.apk',
                        'highlights'   => array(
                            'تحویل آنی کلید لایسنس و فایل آفلاین .lic در پیشخوان مشتری',
                            'تمدید خودکار با حفظ زمان باقی‌مانده و تبدیل ۱کلیکی به VIP مادام‌العمر',
                            'آزادسازی و انتقال خودکار دستگاه بین گوشی‌ها بدون نیاز به تیکت',
                        ),
                    ),
                    'CAFE_BAZAAR'    => array(
                        'enabled'        => true,
                        'title'          => 'نسخه کافه‌بازار (Poolakey)',
                        'subtitle'       => 'پرداخت درون‌برنامه‌ای استاندارد کافه‌بازار با تایید کلید RSA و ۴ شناسه رسمی',
                        'rsa_public_key' => 'MIHNMA0GCSqGSIb3DQEBAQUAA4G7ADCBtwKBrwC4tnDunKEyGFnUcPLgsw7sZ4vUY7vl8wpyGRG0TS4oR+IZe0ixkq6wEBmf6JbNmbYdHml9ULKwtyZ86kPSlduywZbZCqkTTDNTGQYh2EVQc0k4v+gbDp6NCJJ59DqSb9tGbAPgPh3VAj2x960k7X4wOOwC3aK/v9V0bMcJ012N7ygYE5r/dQQCZk6kfe7uvxnBfjF2S2mfoiVWzJXY1uvPkG81titU0g78qaV7fGMCAwEAAQ==',
                        'bazaar_url'     => 'https://cafebazaar.ir/app/ir.yektap.ghostroute',
                        'highlights'     => array(
                            'فعال‌سازی مستقیم درون اپلیکیشن با SDK Poolakey (اشتراک‌های 1m/3m/1y + دائمی Pro)',
                            'تایید خودکار رسید خرید بازار در سرور لایسنس اپیک',
                            'نصب ایمن و دریافت به‌روزرسانی‌های خودکار از کافه‌بازار',
                        ),
                    ),
                ),
            ),
            'plans'       => array(
                array(
                    'plan_slug'               => 'epic_ghost_sub_1m',
                    'title'                   => 'اشتراک ۱ ماهه استاندارد',
                    'license_model'           => 'subscription',
                    'license_prefix'          => 'EGG-1M',
                    'store_billing_type'      => 'subscription',
                    'variation_code'          => 'اشتراک ۱ ماهه',
                    'duration_days'           => 30,
                    'max_devices'             => 1,
                    'max_transfers'           => 2,
                    'transfer_cooldown_hours' => 24,
                    'offline_grace_days'      => 7,
                    'quota_limit'             => 0,
                    'price_toman'             => 190000,
                    'club_points'             => 50,
                    'recommended'             => false,
                    'badge'                   => 'شروع سریع',
                    'summary'                 => 'مناسب تست پروژه‌های میدانی، شبیه‌سازی مسیر روزانه و جوی‌استیک شناور',
                    'feature_flags'           => array(
                        'mock_gps'           => true,
                        'osrm_road_snapping' => true,
                        'floating_joystick'  => true,
                        'gpx_kml_playback'   => true,
                        'stealth_anti_detect'=> false,
                        'offline_lic'        => true,
                    ),
                    'skus'                    => array(
                        'CAFE_BAZAAR' => 'epic_ghost_sub_1m',
                        'MYKET'       => 'epic_ghost_sub_1m',
                        'GOOGLE_PLAY' => 'epic_ghost_sub_1m',
                    ),
                ),
                array(
                    'plan_slug'               => 'epic_ghost_sub_3m',
                    'title'                   => 'اشتراک ۳ ماهه حرفه‌ای',
                    'license_model'           => 'subscription',
                    'license_prefix'          => 'EGG-3M',
                    'store_billing_type'      => 'subscription',
                    'variation_code'          => 'اشتراک ۳ ماهه',
                    'duration_days'           => 90,
                    'max_devices'             => 2,
                    'max_transfers'           => 4,
                    'transfer_cooldown_hours' => 12,
                    'offline_grace_days'      => 14,
                    'quota_limit'             => 0,
                    'price_toman'             => 490000,
                    'club_points'             => 160,
                    'recommended'             => true,
                    'badge'                   => 'پرفروش‌ترین',
                    'summary'                 => 'نصب هم‌زمان روی ۲ دستگاه + پخش GPX/KML/CSV + حالت مخفی Stealth',
                    'feature_flags'           => array(
                        'mock_gps'           => true,
                        'osrm_road_snapping' => true,
                        'floating_joystick'  => true,
                        'gpx_kml_playback'   => true,
                        'stealth_anti_detect'=> true,
                        'offline_lic'        => true,
                    ),
                    'skus'                    => array(
                        'CAFE_BAZAAR' => 'epic_ghost_sub_3m',
                        'MYKET'       => 'epic_ghost_sub_3m',
                        'GOOGLE_PLAY' => 'epic_ghost_sub_3m',
                    ),
                ),
                array(
                    'plan_slug'               => 'epic_ghost_sub_1y',
                    'title'                   => 'اشتراک ۱ ساله تیمی',
                    'license_model'           => 'subscription',
                    'license_prefix'          => 'EGG-1Y',
                    'store_billing_type'      => 'subscription',
                    'variation_code'          => 'اشتراک ۱ ساله',
                    'duration_days'           => 365,
                    'max_devices'             => 3,
                    'max_transfers'           => 8,
                    'transfer_cooldown_hours' => 6,
                    'offline_grace_days'      => 30,
                    'quota_limit'             => 0,
                    'price_toman'             => 1390000,
                    'club_points'             => 500,
                    'recommended'             => false,
                    'badge'                   => 'به‌صرفه تیمی',
                    'summary'                 => 'پوشش کامل سالانه برای تیم‌های تست نرم‌افزار و عملیات ناوگان تا ۳ دستگاه',
                    'feature_flags'           => array(
                        'mock_gps'           => true,
                        'osrm_road_snapping' => true,
                        'floating_joystick'  => true,
                        'gpx_kml_playback'   => true,
                        'stealth_anti_detect'=> true,
                        'offline_lic'        => true,
                        'batch_routes'       => true,
                    ),
                    'skus'                    => array(
                        'CAFE_BAZAAR' => 'epic_ghost_sub_1y',
                        'MYKET'       => 'epic_ghost_sub_1y',
                        'GOOGLE_PLAY' => 'epic_ghost_sub_1y',
                    ),
                ),
                array(
                    'plan_slug'               => 'epic_ghost_pro_lifetime',
                    'title'                   => 'نسخه دائمی پرو (VIP مادام‌العمر)',
                    'license_model'           => 'perpetual',
                    'license_prefix'          => 'EGG-PRO',
                    'store_billing_type'      => 'inapp',
                    'variation_code'          => 'دائمی Pro مادام‌العمر',
                    'duration_days'           => 36500,
                    'max_devices'             => 5,
                    'max_transfers'           => 20,
                    'transfer_cooldown_hours' => 1,
                    'offline_grace_days'      => 90,
                    'quota_limit'             => 0,
                    'price_toman'             => 2950000,
                    'club_points'             => 1200,
                    'recommended'             => false,
                    'badge'                   => 'VIP مادام‌العمر',
                    'summary'                 => 'خرید غیرمصرفی دائمی (Non-Consumable) با ۵ دستگاه فعال و پشتیبانی اختصاصی',
                    'feature_flags'           => array(
                        'mock_gps'           => true,
                        'osrm_road_snapping' => true,
                        'floating_joystick'  => true,
                        'gpx_kml_playback'   => true,
                        'stealth_anti_detect'=> true,
                        'offline_lic'        => true,
                        'batch_routes'       => true,
                        'vip_priority'       => true,
                    ),
                    'skus'                    => array(
                        'CAFE_BAZAAR' => 'epic_ghost_pro_lifetime',
                        'MYKET'       => 'epic_ghost_pro_lifetime',
                        'GOOGLE_PLAY' => 'epic_ghost_pro_lifetime',
                    ),
                ),
            ),
            'special'     => array(
                'english_name'           => 'Epic Ghost GPS',
                'persian_name'           => 'اپیک گوست جی‌پی‌اس',
                'short_desc_fa'          => 'شبیه‌ساز موقعیت مکانی و مسیر GPS برای تست برنامه‌ها و ناوبری آزمایشی',
                'short_desc_en'          => 'GPS location and route simulator for app testing, navigation QA, and GPX tracks',
                'version'                => '1.1.0',
                'badge_text'             => 'نسخه رسمی مستقیم + کافه‌بازار',
                'accent_color'           => '#F97316',
                'target_audience'        => 'توسعه‌دهندگان اندروید، تیم‌های تست نرم‌افزار (QA)، مهندسان ناوبری و شبیه‌سازی مسیر آزمایشی',
                'free_features'          => array(
                    'موقعیت جعلی نقطه‌ای دقیق روی نقشه بدون نیاز به روت',
                    'جوی‌استیک شناور روی صفحه با سرعت‌های قابل تنظیم',
                    'ثبت سوابق موقعیت‌های اخیر و ذخیره نقاط منتخب',
                ),
                'pro_features'           => array(
                    'مسیریابی خودکار روی جاده‌های واقعی با موتور OSRM (پیاده، دوچرخه، خودرو)',
                    'ورود و بازپخش فایل‌های GPX، KML و CSV با حلقه تکرار و ایستگاه توقف',
                    'حالت مخفی Stealth و حفاظت سرویس Foreground در اندروید مدرن',
                    'فایل آفلاین امضاشده Ed25519 (.lic) و تبدیل ۱کلیکی به VIP مادام‌العمر',
                ),
                'plain_highlights'       => array(
                    'کارکرد رسمی با Mock Location در تنظیمات توسعه‌دهنده (بدون روت)',
                    'پشتیبانی دقیق از ۴ شناسه پرداخت کافه‌بازار (۱ماهه، ۳ماهه، ۱ساله و دائمی Pro)',
                    'صفحه حریم خصوصی دوزبانه استاندارد در آدرس رسمی yektap.ir/epicghostgps-privacy/',
                ),
                'hardware_summary'       => 'اندروید ۸.۰ به بالا (API 26+) · حداقل ۲ گیگابایت رم · سازگار با ARM64 و x86_64',
                'support_sla'            => 'پشتیبانی تخصصی تیکتی در پیشخوان مشتری + انتقال خودکار دستگاه بین گوشی‌ها',
                'delivery_summary'       => 'تحویل فوری کلید لایسنس و فایل .lic پس از پرداخت + افزایش خودکار زمان پیش از انقضا',
                'changelog_summary'      => 'پیکربندی نهایی ۴ شناسه رسمی کافه‌بازار، آیکون جدید اپیک، ویجت‌های المنتور پرو و صفحه حریم خصوصی استاندارد.',
                'cta_label'              => 'خرید و فعال‌سازی آنی لایسنس',
                'privacy_url'            => $priv_url,
                'icon_url'               => $icon_url,
                'use_elementor_template' => false,
            ),
            'showcase'    => array(
                'eyebrow'           => 'EPIC GHOST GPS · DUAL-CHANNEL ANDROID ENGINE',
                'headline'          => 'شبیه‌ساز حرفه‌ای مسیر، جوی‌استیک شناور و ناوبری هوشمند اندروید',
                'subtitle'          => 'شبیه‌ساز موقعیت مکانی و مسیر GPS برای تست برنامه‌ها و ناوبری آزمایشی روی جاده‌های واقعی با موتور OSRM، اجرای فایل‌های GPX/KML و لایسنس رمزنگاری‌شده Ed25519 بدون نیاز به روت.',
                'sticky_cta_enable' => true,
                'featured_image_url'=> $icon_url,
                'kpis'              => array(
                    array( 'label' => 'دقت مسیریابی جاده', 'value' => 'OSRM Real-Road' ),
                    array( 'label' => 'نرخ شبیه‌سازی GPS', 'value' => 'تا ۱۰ هرتز پیوسته' ),
                    array( 'label' => 'اعتبارسنجی آفلاین', 'value' => 'امضای Ed25519' ),
                    array( 'label' => 'دسترسی روت', 'value' => 'بدون نیاز به Root' ),
                ),
                'quote_text'        => '«برای تست اپلیکیشن‌های ناوبری، ناوگان و کنترل مسیر میدانی، تنها تغییر یک نقطه GPS کافی نیست؛ شتاب واقعی جاده، انطباق سرعت با پیچ‌ها و پایداری در پس‌زمینه تعیین‌کننده کیفیت است.»',
                'story_title'       => 'چرا Epic Ghost GPS جایگزین ابزارهای ساده Mock Location شده است؟',
                'story_body'        => 'ابزارهای سنتی موقعیت را به‌صورت خط مستقیم یا پرش‌های غیرطبیعی جابه‌جا می‌کنند که بلافاصله توسط اپ‌های مدرن شناسایی یا قطع می‌شود. موتور GhostRoute مسیر شما را روی نقشه جاده‌های واقعی تراز کرده، نرخ نوسان سرعت طبیعی (پیاده، دوچرخه، خودرو) را شبیه‌سازی می‌کند و با پشتیبانی کامل از فایل‌های GPX/KML و لایسنس دوگانه مستقیم/کافه‌بازار، پایداری بدون وقفه روی اندروید ۸ به بالا فراهم می‌آورد.',
                'pillars'           => array(
                    array(
                        'num'   => '۰۱',
                        'title' => 'انطباق مسیر روی جاده واقعی (OSRM)',
                        'desc'  => 'محاسبه خودکار مسیر خودرویی، پیاده‌روی یا دوچرخه بین نقاط انتخابی و حرکت نرم روی خطوط جاده بدون پرش مختصات.',
                    ),
                    array(
                        'num'   => '۰۲',
                        'title' => 'جوی‌استیک شناور چندسرعته روی صفحه',
                        'desc'  => 'کنترل آنی ۳۶۰ درجه، قفل جهت حرکت و تغییر سریع سرعت پیاده/دوچرخه/خودرو از روی پنجره شناور روی سایر اپلیکیشن‌ها.',
                    ),
                    array(
                        'num'   => '۰۳',
                        'title' => 'پخش و ذخیره فایل‌های GPX / KML / CSV',
                        'desc'  => 'وارد کردن گزارش مسیرهای ثبت‌شده، تنظیم حلقه تکرار (Loop)، توقف در ایستگاه‌ها و خروجی مجدد آرشیو مسیر.',
                    ),
                    array(
                        'num'   => '۰۴',
                        'title' => 'امنیت Ed25519 + دو کانال مستقیم و بازار',
                        'desc'  => 'تایید رمزنگاری‌شده آفلاین با فایل .lic روی نسخه وب‌سایت و پشتیبانی یکپارچه از پرداخت درون‌برنامه‌ای Poolakey در کافه‌بازار.',
                    ),
                ),
                'layers'            => array(
                    array(
                        'badge' => 'لایه ۰۱ · موتور مسیر',
                        'title' => 'شبیه‌ساز مسیر OSRM و انطباق سرعت با پیچ‌ها',
                        'desc'  => 'ایجاد پروفایل سرعت هوشمند با در نظر گرفتن شتاب‌گیری، کاهش سرعت سر پیچ‌ها و اعمال نویز بسیار ریز طبیعی.',
                        'bullets' => array(
                            'سه حالت حرکت از پیش تنظیم‌شده: پیاده (۵km/h)، دوچرخه (۱۸km/h) و خودرو (۵۵km/h)',
                            'پشتیبانی از حالت چندنقطه‌ای (Multi-Waypoint) و توقف خودکار در نقاط میانی',
                            'محاسبه ارتفاع (Altitude) و دقت سنسور (Accuracy) متناسب با وضعیت جاده',
                        ),
                    ),
                    array(
                        'badge' => 'لایه ۰۲ · کنترل زنده',
                        'title' => 'ویجت جوی‌استیک شناور بدون نیاز به خروج از اپ مقصد',
                        'desc'  => 'با فعال‌سازی Overlay مجاز اندروید، کنترلر سبک و کم‌مصرف روی تصویر باقی می‌ماند و بدون سوئیچ صفحه می‌توانید جهت یا سرعت را تغییر دهید.',
                        'bullets' => array(
                            'قفل کروز برای حرکت خودکار در جهت انتخاب‌شده بدون نگه داشتن انگشت',
                            'جمع‌شدن خودکار به دکمه کوچک کنار صفحه در زمان عدم نیاز',
                            'نمایش لحظه‌ای مختصات، سرعت شبیه‌سازی‌شده و وضعیت سرویس پس‌زمینه',
                        ),
                    ),
                    array(
                        'badge' => 'لایه ۰۳ · حالت مخفی',
                        'title' => 'حالت Stealth و محافظت سرویس Foreground اندروید',
                        'desc'  => 'طراحی‌شده برای حفظ پایداری سرویس شبیه‌ساز در گوشی‌های مدرن اندروید و مدیریت Doze Mode.',
                        'bullets' => array(
                            'اعلان سرویس سبک و قابل شخصی‌سازی برای جلوگیری از بسته‌شدن توسط سیستم‌عامل',
                            'سوییچ آنی توقف اضطراری (Kill Switch) برای بازگشت فوری به GPS واقعی دستگاه',
                            'بدون نیاز به دسترسی روت یا دستکاری رام گوشی',
                        ),
                    ),
                    array(
                        'badge' => 'لایه ۰۴ · ورود و خروج داده',
                        'title' => 'پخش‌کننده تخصصی مسیرهای GPX، KML و CSV',
                        'desc'  => 'مسیرهای میدانی واقعی یا طرح‌های تست QA را مستقیماً وارد اپ کرده و با سرعت ۱x تا ۸x بازپخش کنید.',
                        'bullets' => array(
                            'ذخیره مسیرهای پرتکرار در کتابخانه شخصی داخل دستگاه',
                            'قابلیت حرکت رفت‌وبرگشتی (Ping-Pong) یا حلقه‌ای نامحدود',
                            'پیش‌نمایش گرافیکی مسیر روی نقشه پیش از شروع شبیه‌سازی',
                        ),
                    ),
                    array(
                        'badge' => 'لایه ۰۵ · چرخه لایسنس',
                        'title' => 'لایسنس دوگانه Direct Website و Cafe Bazaar + تمدید ۱کلیکی',
                        'desc'  => 'چه‌ از طریق yektap.ir و چه از طریق کافه‌بازار خرید کنید، وضعیت اشتراک، انتقال بین دستگاه‌ها و ارتقا به نسخه دائمی Pro VIP در چند ثانیه انجام می‌شود.',
                        'bullets' => array(
                            'امضای غیرمتقارن Ed25519 قابل استعلام آفلاین تا ۹۰ روز با فایل .lic',
                            'انتقال خودکار دستگاه از پنل حساب کاربری بدون معطلی پشتیبانی',
                            'تمدید پیش از موعد با جمع‌شدن زمان باقی‌مانده و ارتقای آنی به پلن بالاتر یا Pro VIP',
                        ),
                    ),
                ),
                'comparison_rows'   => array(
                    array( 'feature' => 'موتور مسیریابی روی جاده‌های واقعی (OSRM)', 'values' => array( '✓', '✓', '✓', '✓' ) ),
                    array( 'feature' => 'جوی‌استیک شناور چندسرعته و پخش GPX/KML', 'values' => array( '✓', '✓', '✓', '✓' ) ),
                    array( 'feature' => 'حالت مخفی Stealth و حفاظت ضدتشخیص', 'values' => array( '—', '✓', '✓', '✓' ) ),
                    array( 'feature' => 'پخش خودکار گروهی مسیرها (Batch Routes)', 'values' => array( '—', '—', '✓', '✓' ) ),
                    array( 'feature' => 'تعداد دستگاه فعال هم‌زمان / سهمیه انتقال', 'values' => array( '۱ / ۲', '۲ / ۴', '۳ / ۸', '۵ / ۲۰' ) ),
                    array( 'feature' => 'شناسه پرداخت رسمی کافه‌بازار', 'values' => array( 'epic_ghost_sub_1m', 'epic_ghost_sub_3m', 'epic_ghost_sub_1y', 'epic_ghost_pro_lifetime' ) ),
                ),
                'screenshots'       => array(
                    array(
                        'title'   => 'آیکون و هویت بصری Epic Ghost GPS',
                        'caption' => 'شبیه‌ساز موقعیت مکانی و مسیر GPS برای تست برنامه‌ها و ناوبری آزمایشی روی اندروید ۸ به بالا',
                        'url'     => $icon_url,
                        'tag'     => 'Official Identity',
                    ),
                    array(
                        'title'   => 'جوی‌استیک شناور و نقشه زنده OSRM',
                        'caption' => 'تنظیم سرعت دقیق، جهت ۳۶۰ درجه و قفل مسیر بدون بستن اپلیکیشن هدف',
                        'url'     => '',
                        'tag'     => 'Live Map & Joystick',
                    ),
                    array(
                        'title'   => 'پخش‌کننده مسیرهای GPX / KML / CSV',
                        'caption' => 'بارگذاری مسیرهای ثبت‌شده میدانی با کنترل دقیق شتاب، توقف و تکرار حلقه‌ای',
                        'url'     => '',
                        'tag'     => 'Route Playback',
                    ),
                ),
                'faqs'              => array(
                    array(
                        'q' => 'آیا برای استفاده از Epic Ghost GPS نیاز به روت کردن گوشی اندروید وجود دارد؟',
                        'a' => 'خیر. اپلیکیشن به‌صورت استاندارد از بخش Mock Location در Developer Options اندروید ۸ به بالا استفاده می‌کند و برای نصب و اجرا هیچ نیازی به روت کردن گوشی نیست.',
                    ),
                    array(
                        'q' => 'تفاوت خرید از وب‌سایت مستقیم (yektap.ir) و نسخه کافه‌بازار چیست؟',
                        'a' => 'نسخه مستقیم وب‌سایت دارای کلید لایسنس اختصاصی Ed25519، امکان دریافت فایل آفلاین (.lic)، انتقال بین دستگاه‌ها در پنل کاربری و تبدیل به نسخه دائمی VIP است. نسخه کافه‌بازار از پرداخت درون‌برنامه‌ای Poolakey با ۴ شناسه رسمی اشتراک و خرید دائمی بهره می‌برد.',
                    ),
                    array(
                        'q' => 'اگر پیش از پایان اعتبار اشتراک تمدید کنم، روزهای باقی‌مانده از بین می‌رود؟',
                        'a' => 'خیر! سیستم تمدید هوشمند AppHub مدت زمان پلن جدید را مستقیماً به انتهای تاریخ انقضای فعلی شما اضافه می‌کند و هیچ روزی هدر نمی‌رود.',
                    ),
                    array(
                        'q' => 'چگونه می‌توانم اشتراک ماهانه یا سه‌ماهه خود را به نسخه دائمی Pro VIP ارتقا دهم؟',
                        'a' => 'در پیشخوان حساب کاربری بخش «لایسنس اپلیکیشن‌ها»، دکمه «تبدیل به نسخه دائمی VIP» کنار لایسنس فعال شما قرار دارد. پس از تسویه در سبد خرید، همان کلید لایسنس فعلی شما به نسخه دائمی تبدیل می‌شود.',
                    ),
                    array(
                        'q' => 'سیاست حریم خصوصی و دسترسی‌های موقعیت مکانی چگونه مدیریت می‌شود؟',
                        'a' => 'تمام پردازش‌های مسیر و مختصات به‌صورت محلی داخل دستگاه انجام شده و هیچ سابقه GPS یا داده شخصی به سرور خارجی یا شبکه‌های تبلیغاتی ارسال نمی‌شود. متن کامل سیاست حریم خصوصی در صفحه اختصاصی yektap.ir/epicghostgps-privacy/ در دسترس است.',
                    ),
                ),
            ),
            'seo'         => array(
                'title'            => 'خرید لایسنس Epic Ghost GPS | اپیک گوست جی‌پی‌اس (شبیه‌ساز مسیر اندروید)',
                'meta_description' => 'شبیه‌ساز موقعیت مکانی و مسیر GPS برای تست برنامه‌ها و ناوبری آزمایشی با مسیریابی OSRM، پخش فایل GPX/KML، نسخه مستقیم و کافه‌بازار.',
                'schema_category'  => 'UtilitiesApplication',
                'operating_system' => 'Android 8.0+',
            ),
        );
    }

    /**
     * Complete Epic Music Player (`epic-music-player`) Unified Package Preset matching `elm-manifest.json` v1.0.
     */
    public static function get_music_player_product_package_array() {
        $site = function_exists( 'home_url' ) ? home_url() : 'https://yektap.ir';
        return array(
            'schema'      => self::SCHEMA_VERSION,
            'exported_at' => gmdate( 'c' ),
            'app'         => array(
                'app_slug'        => 'epic-music-player',
                'app_name'        => 'Epic Music Player',
                'package_name'    => 'ir.yektap.musicplayer',
                'description'     => 'پخش‌کننده تخصصی موسیقی اندروید با برشگر آهنگ (Music Cutter)، پوشه مخفی صوتی، اکولایزر حرفه‌ای ۱۰ بانده و قابلیت‌های پیشرفته تحت حفاظت لایسنس آفلاین Ed25519.',
                'default_channel' => 'DIRECT_WEBSITE',
                'api_base_url'    => $site,
                'token_prefix'    => 'ELM-V1',
                'min_android'     => 'Android 8.0+ (API 26)',
                'ed25519_public'  => '77715c15aaff120a4e096b6c81c2896896e609ad7081e3781a3b1e18ef64b5ea',
                'channels'        => array(
                    'DIRECT_WEBSITE' => array(
                        'enabled'      => true,
                        'title'        => 'نسخه رسمی وب‌سایت (yektap.ir)',
                        'subtitle'     => 'فعالسازی مستقیم داخل اپلیکیشن یا اتصال به محصول متغیر ووکامرس',
                        'download_url' => trailingslashit( $site ) . 'downloads/epic-music-player-latest.apk',
                        'highlights'   => array(
                            'باز کردن ۴ بخش قفل‌شده: MusicCutterScreen، HiddenSongs، EqualizerScreen و AdvancedFeaturesScreen',
                            'دوره آزمایشی ۳۰ روزه Method2 + مهلت آفلاین ۵ روزه امضاشده با Ed25519',
                            'پشتیبانی کامل از تمدید و ارتقای پلن از پیشخوان حساب کاربری',
                        ),
                    ),
                ),
            ),
            'plans'       => array(
                array(
                    'plan_slug'               => 'emp-trial-30d',
                    'title'                   => 'دوره آزمایشی ۳۰ روزه (Method2 Trial)',
                    'license_model'           => 'trial',
                    'license_prefix'          => 'EMP-TR',
                    'store_billing_type'      => 'auto',
                    'variation_code'          => 'آزمایشی ۳۰ روزه',
                    'duration_days'           => 30,
                    'max_devices'             => 1,
                    'max_transfers'           => 1,
                    'transfer_cooldown_hours' => 48,
                    'offline_grace_days'      => 5,
                    'quota_limit'             => 0,
                    'price_toman'             => 0,
                    'club_points'             => 0,
                    'recommended'             => false,
                    'badge'                   => 'تست ۳۰ روزه',
                    'summary'                 => 'دسترسی آزمایشی به تمام صفحه‌های قفل‌شده به مدت ۳۰ روز',
                    'feature_flags'           => array(
                        'MusicCutterScreen'      => true,
                        'HiddenSongs'            => true,
                        'EqualizerScreen'        => true,
                        'AdvancedFeaturesScreen' => true,
                    ),
                    'skus'                    => array(),
                ),
                array(
                    'plan_slug'               => 'emp-pro-1y',
                    'title'                   => 'لایسنس ۱ ساله حرفه‌ای',
                    'license_model'           => 'subscription',
                    'license_prefix'          => 'EMP-1Y',
                    'store_billing_type'      => 'subscription',
                    'variation_code'          => 'اشتراک ۱ ساله Pro',
                    'duration_days'           => 365,
                    'max_devices'             => 2,
                    'max_transfers'           => 4,
                    'transfer_cooldown_hours' => 12,
                    'offline_grace_days'      => 15,
                    'quota_limit'             => 0,
                    'price_toman'             => 390000,
                    'club_points'             => 150,
                    'recommended'             => true,
                    'badge'                   => 'محبوب‌ترین',
                    'summary'                 => 'فعالسازی کامل برشگر موزیک، مخفی‌سازی آهنگ، اکولایزر و امکانات پیشرفته روی ۲ دستگاه',
                    'feature_flags'           => array(
                        'MusicCutterScreen'      => true,
                        'HiddenSongs'            => true,
                        'EqualizerScreen'        => true,
                        'AdvancedFeaturesScreen' => true,
                    ),
                    'skus'                    => array(),
                ),
                array(
                    'plan_slug'               => 'emp-pro-lifetime',
                    'title'                   => 'نسخه دائمی VIP مادام‌العمر',
                    'license_model'           => 'perpetual',
                    'license_prefix'          => 'EMP-PRO',
                    'store_billing_type'      => 'inapp',
                    'variation_code'          => 'دائمی Pro مادام‌العمر',
                    'duration_days'           => 36500,
                    'max_devices'             => 3,
                    'max_transfers'           => 10,
                    'transfer_cooldown_hours' => 2,
                    'offline_grace_days'      => 60,
                    'quota_limit'             => 0,
                    'price_toman'             => 890000,
                    'club_points'             => 400,
                    'recommended'             => false,
                    'badge'                   => 'مادام‌العمر',
                    'summary'                 => 'مالکیت دائمی تمام ماژول‌های Epic Music Player بدون نیاز به تمدید سالانه',
                    'feature_flags'           => array(
                        'MusicCutterScreen'      => true,
                        'HiddenSongs'            => true,
                        'EqualizerScreen'        => true,
                        'AdvancedFeaturesScreen' => true,
                    ),
                    'skus'                    => array(),
                ),
            ),
            'special'     => array(
                'english_name'           => 'Epic Music Player',
                'persian_name'           => 'موزیک پلیر اپیک',
                'short_desc_fa'          => 'پخش‌کننده تخصصی صوت با اکولایزر ۱۰ بانده، برشگر موزیک و خزانه آهنگ‌های مخفی',
                'short_desc_en'          => 'Pro Android audio player with Music Cutter, Hidden Songs vault, and 10-band Equalizer',
                'version'                => '1.0.0',
                'badge_text'             => 'نسخه رسمی Method2 Ed25519',
                'accent_color'           => '#0F294A',
                'target_audience'        => 'علاقه‌مندان به موسیقی، ادیتورهای زنگ موبایل و کاربران حرفه‌ای اندروید',
                'free_features'          => array(
                    'پخش بدون افت کیفیت فایل‌های MP3 / FLAC / OGG / WAV',
                    'مدیریت پوشه‌ای و لیست پخش هوشمند آفلاین',
                ),
                'pro_features'           => array(
                    'MusicCutterScreen: برش دقیق موج صدا و ساخت رینگتون اختصاصی',
                    'HiddenSongs: خزانه امن و مخفی برای فایل‌های صوتی شخصی',
                    'EqualizerScreen: اکولایزر چندبانده و تقویت بیس سخت‌افزاری',
                    'AdvancedFeaturesScreen: تایمر خواب پیشرفته و پروفایل‌های صوتی',
                ),
                'plain_highlights'       => array(
                    'تایید کاملاً آفلاین با کلید عمومی Ed25519 و مهلت ۵ روزه Grace',
                    'قابل اتصال مستقیم به محصول متغیر فعلی فروشگاه یکتپ',
                ),
                'hardware_summary'       => 'اندروید ۸.۰+ · مصرف ناچیز باتری در پس‌زمینه',
                'support_sla'            => 'پشتیبانی مستقیم پیشخوان + انتقال آنلاین کلید',
                'delivery_summary'       => 'فعال‌سازی فوری با کلید لایسنس و هماهنگی کامل با صفحه محصول ووکامرس',
                'changelog_summary'      => 'پشتیبانی کامل از مانیفست elm-manifest.json v1.0 و ۴ ماژول قفل‌شده Pro.',
                'cta_label'              => 'خرید و فعال‌سازی لایسنس موزیک پلیر',
                'privacy_url'            => '',
                'icon_url'               => '',
                'use_elementor_template' => false,
            ),
            'showcase'    => array(
                'eyebrow'           => 'EPIC MUSIC PLAYER · ED25519 LICENSED AUDIO',
                'headline'          => 'موزیک پلیر اپیک — تجربه صدای استودیویی و ماژول‌های حرفه‌ای در اندروید',
                'subtitle'          => 'باز کردن قفل دائمی برشگر موزیک، خزانه آهنگ‌های مخفی، اکولایزر تخصصی و امکانات پیشرفته با لایسنس رمزنگاری‌شده Ed25519.',
                'sticky_cta_enable' => true,
                'featured_image_url'=> '',
                'kpis'              => array(
                    array( 'label' => 'دوره آزمایشی', 'value' => '۳۰ روز کامل' ),
                    array( 'label' => 'اعتبار آفلاین', 'value' => 'امضای Ed25519' ),
                    array( 'label' => 'ماژول‌های Pro', 'value' => '۴ بخش قفل‌شده' ),
                    array( 'label' => 'تمدید و VIP', 'value' => 'خودکار آنلاین' ),
                ),
                'quote_text'        => '',
                'story_title'       => '',
                'story_body'        => '',
                'pillars'           => array(),
                'layers'            => array(),
                'comparison_rows'   => array(),
                'screenshots'       => array(),
                'faqs'              => array(),
            ),
            'seo'         => array(
                'title'            => 'لایسنس موزیک پلیر اپیک (Epic Music Player)',
                'meta_description' => 'خرید و فعال‌سازی لایسنس رسمی Epic Music Player با اکولایزر ۱۰ بانده، برشگر موزیک و خزانه آهنگ‌های مخفی.',
                'schema_category'  => 'MultimediaApplication',
                'operating_system' => 'Android 8.0+',
            ),
        );
    }

    /**
     * Validates and normalizes an incoming JSON string or decoded array matching `apphub-product-package/v1`.
     */
    public static function validate_and_normalize( $raw_or_array ) {
        if ( is_string( $raw_or_array ) ) {
            $trimmed = trim( $raw_or_array );
            if ( $trimmed === '' ) {
                return new WP_Error( 'apphub_pkg_empty', 'متن یا فایل JSON بسته محصول خالی است.' );
            }
            $data = json_decode( $trimmed, true );
            if ( ! is_array( $data ) ) {
                return new WP_Error( 'apphub_pkg_json', 'ساختار JSON نامعتبر است: ' . ( function_exists( 'json_last_error_msg' ) ? json_last_error_msg() : 'خطای نحو' ) );
            }
        } elseif ( is_array( $raw_or_array ) ) {
            $data = $raw_or_array;
        } else {
            return new WP_Error( 'apphub_pkg_type', 'فرمت ورودی بسته محصول پشتیبانی نمی‌شود.' );
        }

        $schema = sanitize_text_field( (string) ( $data['schema'] ?? self::SCHEMA_VERSION ) );
        if ( $schema !== '' && strpos( $schema, 'apphub-product-package' ) !== 0 ) {
            return new WP_Error( 'apphub_pkg_schema', 'فیلد schema باید با apphub-product-package/v1 منطبق باشد.' );
        }

        $app  = isset( $data['app'] ) && is_array( $data['app'] ) ? $data['app'] : array();
        $slug = sanitize_title( (string) ( $app['app_slug'] ?? '' ) );
        $name = sanitize_text_field( (string) ( $app['app_name'] ?? '' ) );
        if ( $slug === '' || $slug === 'epic-managing-system' ) {
            return new WP_Error( 'apphub_pkg_slug', 'فیلد app.app_slug نامعتبر یا خالی است (و نمی‌تواند epic-managing-system باشد).' );
        }
        if ( $name === '' ) {
            return new WP_Error( 'apphub_pkg_name', 'فیلد app.app_name الزامی است.' );
        }

        $plans_in = isset( $data['plans'] ) && is_array( $data['plans'] ) ? $data['plans'] : array();
        if ( empty( $plans_in ) ) {
            return new WP_Error( 'apphub_pkg_plans', 'حداقل یک پلن معتبر در آرایه plans برای ساخت محصول متغیر الزامی است.' );
        }

        $api_base = esc_url_raw( (string) ( $app['api_base_url'] ?? ( function_exists( 'home_url' ) ? home_url() : 'https://yektap.ir' ) ) );
        $pub_raw  = trim( (string) ( $app['ed25519_public'] ?? '' ) );
        $priv_raw = trim( (string) ( $app['ed25519_private'] ?? '' ) );
        if ( $pub_raw !== '' && stripos( $pub_raw, 'UNSET_' ) !== 0 && class_exists( 'EMSLM_AppHub_Crypto' ) ) {
            $pub_chk = EMSLM_AppHub_Crypto::normalize_public_key( $pub_raw );
            if ( is_wp_error( $pub_chk ) ) {
                return $pub_chk;
            }
        }

        $plans_norm     = array();
        $allowed_models = array( 'subscription', 'perpetual', 'trial', 'tiered', 'quota' );
        $allowed_bill   = array( 'auto', 'subscription', 'inapp' );
        foreach ( $plans_in as $idx => $pl ) {
            if ( ! is_array( $pl ) ) {
                continue;
            }
            $pslug  = sanitize_title( (string) ( $pl['plan_slug'] ?? ( 'plan-' . ( $idx + 1 ) ) ) );
            $ptitle = sanitize_text_field( (string) ( $pl['title'] ?? $pslug ) );
            $model  = sanitize_key( (string) ( $pl['license_model'] ?? 'subscription' ) );
            if ( ! in_array( $model, $allowed_models, true ) ) {
                $model = 'subscription';
            }
            $bill_type = sanitize_key( (string) ( $pl['store_billing_type'] ?? 'auto' ) );
            if ( ! in_array( $bill_type, $allowed_bill, true ) ) {
                $bill_type = 'auto';
            }
            $lic_prefix = strtoupper( preg_replace( '/[^A-Za-z0-9\-]/', '', (string) ( $pl['license_prefix'] ?? '' ) ) );

            $plans_norm[] = array(
                'plan_slug'               => $pslug,
                'title'                   => $ptitle,
                'license_model'           => $model,
                'license_prefix'          => substr( $lic_prefix, 0, 24 ),
                'store_billing_type'      => $bill_type,
                'variation_code'          => sanitize_text_field( (string) ( $pl['variation_code'] ?? '' ) ),
                'duration_days'           => max( 1, (int) ( $pl['duration_days'] ?? ( $model === 'perpetual' ? 36500 : 30 ) ) ),
                'max_devices'             => max( 1, (int) ( $pl['max_devices'] ?? 1 ) ),
                'max_transfers'           => max( 0, (int) ( $pl['max_transfers'] ?? 2 ) ),
                'transfer_cooldown_hours' => max( 0, (int) ( $pl['transfer_cooldown_hours'] ?? 24 ) ),
                'offline_grace_days'      => max( 0, (int) ( $pl['offline_grace_days'] ?? 7 ) ),
                'quota_limit'             => max( 0, (int) ( $pl['quota_limit'] ?? 0 ) ),
                'price_toman'             => max( 0, (int) ( $pl['price_toman'] ?? 0 ) ),
                'club_points'             => max( 0, (int) ( $pl['club_points'] ?? 0 ) ),
                'recommended'             => ! empty( $pl['recommended'] ),
                'badge'                   => sanitize_text_field( (string) ( $pl['badge'] ?? '' ) ),
                'summary'                 => sanitize_text_field( (string) ( $pl['summary'] ?? '' ) ),
                'feature_flags'           => isset( $pl['feature_flags'] ) && is_array( $pl['feature_flags'] ) ? $pl['feature_flags'] : array(),
                'skus'                    => isset( $pl['skus'] ) && is_array( $pl['skus'] ) ? $pl['skus'] : array(),
            );
        }
        if ( empty( $plans_norm ) ) {
            return new WP_Error( 'apphub_pkg_plans_empty', 'هیچ پلن معتبری در آرایه plans یافت نشد.' );
        }

        $showcase_in = isset( $data['showcase'] ) && is_array( $data['showcase'] ) ? $data['showcase'] : array();
        $seo_in      = isset( $data['seo'] ) && is_array( $data['seo'] ) ? $data['seo'] : array();
        $special_in  = isset( $data['special'] ) && is_array( $data['special'] ) ? $data['special'] : array();

        $clean_lines = static function ( $arr ) {
            if ( ! is_array( $arr ) ) {
                return array();
            }
            return array_values( array_filter( array_map( 'sanitize_text_field', array_map( 'strval', $arr ) ), static function ( $v ) {
                return $v !== '';
            } ) );
        };

        $special_norm = array(
            'english_name'           => sanitize_text_field( (string) ( $special_in['english_name'] ?? '' ) ),
            'persian_name'           => sanitize_text_field( (string) ( $special_in['persian_name'] ?? '' ) ),
            'short_desc_fa'          => sanitize_textarea_field( (string) ( $special_in['short_desc_fa'] ?? '' ) ),
            'short_desc_en'          => sanitize_textarea_field( (string) ( $special_in['short_desc_en'] ?? '' ) ),
            'version'                => sanitize_text_field( (string) ( $special_in['version'] ?? '' ) ),
            'badge_text'             => sanitize_text_field( (string) ( $special_in['badge_text'] ?? '' ) ),
            'accent_color'           => sanitize_hex_color( (string) ( $special_in['accent_color'] ?? '' ) ) ?: sanitize_text_field( (string) ( $special_in['accent_color'] ?? '' ) ),
            'target_audience'        => sanitize_textarea_field( (string) ( $special_in['target_audience'] ?? '' ) ),
            'free_features'          => $clean_lines( $special_in['free_features'] ?? array() ),
            'pro_features'           => $clean_lines( $special_in['pro_features'] ?? array() ),
            'plain_highlights'       => $clean_lines( $special_in['plain_highlights'] ?? array() ),
            'hardware_summary'       => sanitize_textarea_field( (string) ( $special_in['hardware_summary'] ?? '' ) ),
            'support_sla'            => sanitize_textarea_field( (string) ( $special_in['support_sla'] ?? '' ) ),
            'delivery_summary'       => sanitize_textarea_field( (string) ( $special_in['delivery_summary'] ?? '' ) ),
            'changelog_summary'      => sanitize_textarea_field( (string) ( $special_in['changelog_summary'] ?? '' ) ),
            'cta_label'              => sanitize_text_field( (string) ( $special_in['cta_label'] ?? '' ) ),
            'privacy_url'            => esc_url_raw( (string) ( $special_in['privacy_url'] ?? '' ) ),
            'icon_url'               => esc_url_raw( (string) ( $special_in['icon_url'] ?? '' ) ),
            'use_elementor_template' => ! empty( $special_in['use_elementor_template'] ),
        );

        return array(
            'schema'   => self::SCHEMA_VERSION,
            'app'      => array(
                'app_slug'        => $slug,
                'app_name'        => $name,
                'package_name'    => sanitize_text_field( (string) ( $app['package_name'] ?? '' ) ),
                'description'     => sanitize_textarea_field( (string) ( $app['description'] ?? '' ) ),
                'default_channel' => strtoupper( sanitize_key( (string) ( $app['default_channel'] ?? 'DIRECT_WEBSITE' ) ) ),
                'api_base_url'    => $api_base,
                'token_prefix'    => sanitize_text_field( (string) ( $app['token_prefix'] ?? 'ELM-V1' ) ),
                'min_android'     => sanitize_text_field( (string) ( $app['min_android'] ?? '' ) ),
                'ed25519_public'  => $pub_raw,
                'ed25519_private' => $priv_raw,
                'channels'        => isset( $app['channels'] ) && is_array( $app['channels'] ) ? $app['channels'] : array(),
            ),
            'plans'    => $plans_norm,
            'special'  => $special_norm,
            'showcase' => array(
                'eyebrow'            => array_key_exists( 'eyebrow', $showcase_in ) ? sanitize_text_field( (string) $showcase_in['eyebrow'] ) : '',
                'headline'           => array_key_exists( 'headline', $showcase_in ) ? sanitize_text_field( (string) $showcase_in['headline'] ) : $name,
                'subtitle'           => array_key_exists( 'subtitle', $showcase_in ) ? sanitize_textarea_field( (string) $showcase_in['subtitle'] ) : sanitize_textarea_field( (string) ( $app['description'] ?? '' ) ),
                'sticky_cta_enable'  => isset( $showcase_in['sticky_cta_enable'] ) ? (bool) $showcase_in['sticky_cta_enable'] : true,
                'featured_image_url' => esc_url_raw( (string) ( $showcase_in['featured_image_url'] ?? '' ) ),
                'kpis'               => isset( $showcase_in['kpis'] ) && is_array( $showcase_in['kpis'] ) ? array_values( $showcase_in['kpis'] ) : array(),
                'quote_text'         => sanitize_textarea_field( (string) ( $showcase_in['quote_text'] ?? '' ) ),
                'story_title'        => sanitize_text_field( (string) ( $showcase_in['story_title'] ?? '' ) ),
                'story_body'         => sanitize_textarea_field( (string) ( $showcase_in['story_body'] ?? '' ) ),
                'pillars'            => isset( $showcase_in['pillars'] ) && is_array( $showcase_in['pillars'] ) ? array_values( $showcase_in['pillars'] ) : array(),
                'layers'             => isset( $showcase_in['layers'] ) && is_array( $showcase_in['layers'] ) ? array_values( $showcase_in['layers'] ) : array(),
                'comparison_rows'    => isset( $showcase_in['comparison_rows'] ) && is_array( $showcase_in['comparison_rows'] ) ? array_values( $showcase_in['comparison_rows'] ) : array(),
                'screenshots'        => isset( $showcase_in['screenshots'] ) && is_array( $showcase_in['screenshots'] ) ? array_values( $showcase_in['screenshots'] ) : array(),
                'faqs'               => isset( $showcase_in['faqs'] ) && is_array( $showcase_in['faqs'] ) ? array_values( $showcase_in['faqs'] ) : array(),
                'plan_meta'          => array_map( static function ( $pl ) {
                    return array(
                        'plan_slug'   => $pl['plan_slug'],
                        'badge'       => $pl['badge'],
                        'recommended' => $pl['recommended'],
                        'summary'     => $pl['summary'],
                    );
                }, $plans_norm ),
            ),
            'seo'      => array(
                'title'            => sanitize_text_field( (string) ( $seo_in['title'] ?? $name ) ),
                'meta_description' => sanitize_textarea_field( (string) ( $seo_in['meta_description'] ?? ( $app['description'] ?? '' ) ) ),
                'schema_category'  => sanitize_text_field( (string) ( $seo_in['schema_category'] ?? 'UtilitiesApplication' ) ),
                'operating_system' => sanitize_text_field( (string) ( $seo_in['operating_system'] ?? ( $app['min_android'] ?? 'Android 8.0+' ) ) ),
            ),
        );
    }

    /**
     * Imports a full `apphub-product-package/v1` JSON package into AppHub DB and builds/syncs `apphub_app`.
     */
    public static function import_package( $raw_or_array, $target_app_id = 0, $sync_wc = true ) {
        $norm = self::validate_and_normalize( $raw_or_array );
        if ( is_wp_error( $norm ) ) {
            return $norm;
        }

        global $wpdb;
        $now     = current_time( 'mysql' );
        $t_apps  = EMSLM_AppHub_DB::table( 'apps' );
        $t_plans = EMSLM_AppHub_DB::table( 'app_plans' );

        $app_in = $norm['app'];
        $exist  = $target_app_id > 0
            ? EMSLM_AppHub_Engine::get_app_by_slug_or_id( (int) $target_app_id )
            : EMSLM_AppHub_Engine::get_app_by_slug_or_id( $app_in['app_slug'] );

        $ch_in  = $app_in['channels'];
        $ch_cfg = array(
            'DIRECT_WEBSITE' => array(
                'enabled'      => isset( $ch_in['DIRECT_WEBSITE']['enabled'] ) ? (bool) $ch_in['DIRECT_WEBSITE']['enabled'] : true,
                'download_url' => esc_url_raw( (string) ( $ch_in['DIRECT_WEBSITE']['download_url'] ?? '' ) ),
            ),
            'CAFE_BAZAAR'    => array(
                'enabled'        => ! empty( $ch_in['CAFE_BAZAAR']['enabled'] ),
                'rsa_public_key' => trim( (string) ( $ch_in['CAFE_BAZAAR']['rsa_public_key'] ?? '' ) ),
                'bazaar_url'     => esc_url_raw( (string) ( $ch_in['CAFE_BAZAAR']['bazaar_url'] ?? '' ) ),
            ),
            'MYKET'          => array( 'enabled' => ! empty( $ch_in['MYKET']['enabled'] ) ),
            'GOOGLE_PLAY'    => array( 'enabled' => ! empty( $ch_in['GOOGLE_PLAY']['enabled'] ) ),
            'ENTERPRISE_B2B' => array( 'enabled' => true ),
        );

        $app_row = array(
            'app_slug'             => $app_in['app_slug'],
            'app_name'             => $app_in['app_name'],
            'package_name'         => $app_in['package_name'],
            'description'          => $app_in['description'],
            'default_channel'      => $app_in['default_channel'],
            'api_base_url'         => $app_in['api_base_url'],
            'token_prefix'         => $app_in['token_prefix'],
            'channels_config_json' => wp_json_encode( $ch_cfg, JSON_UNESCAPED_UNICODE ),
            'updated_at'           => $now,
        );

        if ( $exist ) {
            $old_ch = json_decode( (string) $exist['channels_config_json'], true );
            if ( is_array( $old_ch ) ) {
                $merged                          = array_replace_recursive( $old_ch, $ch_cfg );
                $app_row['channels_config_json'] = wp_json_encode( $merged, JSON_UNESCAPED_UNICODE );
            }
            $wpdb->update( $t_apps, $app_row, array( 'id' => (int) $exist['id'] ) );
            $app_id = (int) $exist['id'];
        } else {
            $app_row['security_config_json'] = wp_json_encode( array(
                'rate_limit_per_min'      => 60,
                'require_signed_response' => true,
                'enforce_replay_window'   => 300,
                'hwm_tolerance_seconds'   => 120,
            ) );
            $app_row['status']     = 'active';
            $app_row['created_at'] = $now;
            $wpdb->insert( $t_apps, $app_row );
            $app_id = (int) $wpdb->insert_id;
        }

        // Keypair handling (preserve active private key unless explicitly supplied; otherwise auto-generate or import public key)
        $active_key = EMSLM_AppHub_Crypto::get_active_key( $app_id );
        if ( ! empty( $app_in['ed25519_private'] ) ) {
            $kp = EMSLM_AppHub_Crypto::parse_secret_key( $app_in['ed25519_private'] );
            if ( ! is_wp_error( $kp ) ) {
                EMSLM_AppHub_Crypto::store_new_keypair( $app_id, $kp, 'کلید خصوصی ایمپورت‌شده از بسته JSON', 'json_package_priv' );
            }
        } elseif ( ! $active_key ) {
            if ( ! empty( $app_in['ed25519_public'] ) ) {
                $pub_norm = EMSLM_AppHub_Crypto::normalize_public_key( $app_in['ed25519_public'] );
                if ( ! is_wp_error( $pub_norm ) ) {
                    EMSLM_AppHub_Crypto::store_new_keypair( $app_id, array(
                        'public_hex'  => $pub_norm['public_hex'],
                        'public_b64'  => $pub_norm['public_b64'],
                        'private_b64' => '',
                    ), 'کلید عمومی ثبت‌شده از بسته JSON', 'json_package_pub' );
                }
            } else {
                $kp = EMSLM_AppHub_Crypto::generate_keypair();
                if ( ! is_wp_error( $kp ) ) {
                    EMSLM_AppHub_Crypto::store_new_keypair( $app_id, $kp, 'جفت‌کلید خودکار Ed25519 بسته JSON', 'json_package_auto' );
                }
            }
        }

        // Upsert Plans (including 2-way SKU / prefix / variation code metadata) while preserving linked WC IDs
        foreach ( $norm['plans'] as $idx => $pl ) {
            $ex_plan   = $wpdb->get_row( $wpdb->prepare(
                "SELECT * FROM {$t_plans} WHERE app_id = %d AND plan_slug = %s LIMIT 1",
                $app_id,
                $pl['plan_slug']
            ), ARRAY_A );
            $plan_data = array(
                'app_id'                  => $app_id,
                'plan_slug'               => $pl['plan_slug'],
                'title'                   => $pl['title'],
                'license_model'           => $pl['license_model'],
                'license_prefix'          => $pl['license_prefix'],
                'store_billing_type'      => $pl['store_billing_type'],
                'variation_code'          => $pl['variation_code'],
                'badge_text'              => $pl['badge'],
                'summary'                 => $pl['summary'],
                'is_recommended'          => ! empty( $pl['recommended'] ) ? 1 : 0,
                'duration_days'           => $pl['duration_days'],
                'max_devices'             => $pl['max_devices'],
                'max_transfers'           => $pl['max_transfers'],
                'transfer_cooldown_hours' => $pl['transfer_cooldown_hours'],
                'offline_grace_days'      => $pl['offline_grace_days'],
                'quota_limit'             => $pl['quota_limit'],
                'feature_flags_json'      => wp_json_encode( $pl['feature_flags'], JSON_UNESCAPED_UNICODE ),
                'store_skus_json'         => wp_json_encode( $pl['skus'], JSON_UNESCAPED_UNICODE ),
                'club_points'             => $pl['club_points'],
                'price_toman'             => $pl['price_toman'],
                'sort_order'              => ( $idx + 1 ) * 10,
                'is_active'               => 1,
                'updated_at'              => $now,
            );
            if ( $ex_plan ) {
                $wpdb->update( $t_plans, $plan_data, array( 'id' => (int) $ex_plan['id'] ) );
            } else {
                $plan_data['created_at'] = $now;
                $wpdb->insert( $t_plans, $plan_data );
            }
        }

        // Consolidate older duplicate Ghost GPS plans if this package targets epic-ghost-gps
        if ( $app_in['app_slug'] === 'epic-ghost-gps' && method_exists( 'EMSLM_AppHub_DB', 'consolidate_ghostroute_exact_skus' ) ) {
            EMSLM_AppHub_DB::consolidate_ghostroute_exact_skus( true );
        }

        // Persist showcase + special + channels + SEO config keyed by app slug
        $showcase_bundle = array(
            'showcase'    => $norm['showcase'],
            'special'     => $norm['special'],
            'seo'         => $norm['seo'],
            'channels'    => $ch_in,
            'min_android' => $app_in['min_android'],
        );
        update_option( 'emslm_apphub_showcase_' . $app_in['app_slug'], $showcase_bundle, false );

        $wc_product_id = 0;
        if ( $sync_wc ) {
            $sync_res = EMSLM_AppHub_WC::sync_wc_product_for_app( $app_id, 'variable' );
            if ( is_wp_error( $sync_res ) ) {
                return $sync_res;
            }
            $wc_product_id = (int) ( $sync_res['product_id'] ?? 0 );
            if ( $wc_product_id > 0 ) {
                update_post_meta( $wc_product_id, '_apphub_has_custom_showcase', '1' );
                update_post_meta( $wc_product_id, '_apphub_showcase_json', wp_json_encode( $norm['showcase'], JSON_UNESCAPED_UNICODE ) );
                update_post_meta( $wc_product_id, '_apphub_special_json', wp_json_encode( $norm['special'], JSON_UNESCAPED_UNICODE ) );
                update_post_meta( $wc_product_id, '_apphub_seo_json', wp_json_encode( $norm['seo'], JSON_UNESCAPED_UNICODE ) );
                update_post_meta( $wc_product_id, '_apphub_channels_showcase_json', wp_json_encode( $ch_in, JSON_UNESCAPED_UNICODE ) );
                update_post_meta( $wc_product_id, '_apphub_apk_url', esc_url_raw( (string) ( $ch_cfg['DIRECT_WEBSITE']['download_url'] ?? '' ) ) );
                update_post_meta( $wc_product_id, '_apphub_bazaar_url', esc_url_raw( (string) ( $ch_cfg['CAFE_BAZAAR']['bazaar_url'] ?? '' ) ) );
                update_post_meta( $wc_product_id, '_apphub_min_android', $app_in['min_android'] );
                update_post_meta( $wc_product_id, '_apphub_use_elementor_template', ! empty( $norm['special']['use_elementor_template'] ) ? '1' : '0' );
            }
        }

        return array(
            'app_id'        => $app_id,
            'app_slug'      => $app_in['app_slug'],
            'app_name'      => $app_in['app_name'],
            'plan_count'    => count( $norm['plans'] ),
            'wc_product_id' => $wc_product_id,
        );
    }

    /**
     * Exports a complete `apphub-product-package/v1` array for an existing app (never exposes private keys).
     */
    public static function export_package( $app_id ) {
        $app = EMSLM_AppHub_Engine::get_app_by_slug_or_id( $app_id );
        if ( ! $app ) {
            return self::get_ghostroute_product_package_array();
        }
        global $wpdb;
        $t_plans  = EMSLM_AppHub_DB::table( 'app_plans' );
        $plans    = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t_plans} WHERE app_id = %d ORDER BY sort_order ASC, id ASC", (int) $app['id'] ), ARRAY_A );
        $key      = EMSLM_AppHub_Crypto::get_active_key( (int) $app['id'] );
        $ch_cfg   = json_decode( (string) $app['channels_config_json'], true ) ?: array();
        $saved    = get_option( 'emslm_apphub_showcase_' . $app['app_slug'], array() );
        $showcase = is_array( $saved['showcase'] ?? null ) ? $saved['showcase'] : self::get_default_showcase( $app );
        $special  = is_array( $saved['special'] ?? null ) ? $saved['special'] : self::get_default_special( $app );
        $seo      = is_array( $saved['seo'] ?? null ) ? $saved['seo'] : array(
            'title'            => $app['app_name'],
            'meta_description' => $app['description'],
            'schema_category'  => 'UtilitiesApplication',
            'operating_system' => 'Android 8.0+',
        );

        // Safe channel copy stripping sensitive refresh secrets
        $safe_channels = is_array( $saved['channels'] ?? null ) ? $saved['channels'] : $ch_cfg;
        unset( $safe_channels['CAFE_BAZAAR']['api_client_secret'], $safe_channels['CAFE_BAZAAR']['api_refresh_token_enc'] );

        $plan_meta_map = array();
        foreach ( (array) ( $showcase['plan_meta'] ?? array() ) as $pm ) {
            if ( ! empty( $pm['plan_slug'] ) ) {
                $plan_meta_map[ $pm['plan_slug'] ] = $pm;
            }
        }

        $out_plans = array();
        foreach ( (array) $plans as $pl ) {
            $pm          = $plan_meta_map[ $pl['plan_slug'] ] ?? array();
            $out_plans[] = array(
                'plan_slug'               => $pl['plan_slug'],
                'title'                   => $pl['title'],
                'license_model'           => $pl['license_model'],
                'license_prefix'          => (string) ( $pl['license_prefix'] ?? '' ),
                'store_billing_type'      => (string) ( $pl['store_billing_type'] ?? 'auto' ),
                'variation_code'          => (string) ( $pl['variation_code'] ?? '' ),
                'duration_days'           => (int) $pl['duration_days'],
                'max_devices'             => (int) $pl['max_devices'],
                'max_transfers'           => (int) $pl['max_transfers'],
                'transfer_cooldown_hours' => (int) $pl['transfer_cooldown_hours'],
                'offline_grace_days'      => (int) $pl['offline_grace_days'],
                'quota_limit'             => (int) $pl['quota_limit'],
                'price_toman'             => (int) $pl['price_toman'],
                'club_points'             => (int) $pl['club_points'],
                'recommended'             => isset( $pl['is_recommended'] ) ? ! empty( $pl['is_recommended'] ) : ! empty( $pm['recommended'] ),
                'badge'                   => (string) ( ! empty( $pl['badge_text'] ) ? $pl['badge_text'] : ( $pm['badge'] ?? '' ) ),
                'summary'                 => (string) ( ! empty( $pl['summary'] ) ? $pl['summary'] : ( $pm['summary'] ?? '' ) ),
                'feature_flags'           => json_decode( (string) $pl['feature_flags_json'], true ) ?: array(),
                'skus'                    => json_decode( (string) $pl['store_skus_json'], true ) ?: array(),
            );
        }

        return array(
            'schema'      => self::SCHEMA_VERSION,
            'exported_at' => gmdate( 'c' ),
            'app'         => array(
                'app_slug'        => $app['app_slug'],
                'app_name'        => $app['app_name'],
                'package_name'    => $app['package_name'],
                'description'     => $app['description'],
                'default_channel' => $app['default_channel'],
                'api_base_url'    => $app['api_base_url'],
                'token_prefix'    => $app['token_prefix'],
                'min_android'     => (string) ( $saved['min_android'] ?? 'Android 8.0+' ),
                'ed25519_public'  => (string) ( $key['public_key_hex'] ?? '' ),
                'channels'        => $safe_channels,
            ),
            'plans'       => $out_plans,
            'special'     => $special,
            'showcase'    => $showcase,
            'seo'         => $seo,
        );
    }

    /**
     * Loads Showcase + Special + SEO payload for a WooCommerce `apphub_app` product ID.
     * Respects `_apphub_has_custom_showcase`: when set, intentionally blank admin fields stay blank and are hidden on frontend.
     */
    public static function get_showcase_for_product( $product_id, $app = null ) {
        $product_id  = (int) $product_id;
        $defaults    = self::get_default_showcase( $app );
        $def_special = self::get_default_special( $app );
        $opt         = ( $app && ! empty( $app['app_slug'] ) ) ? get_option( 'emslm_apphub_showcase_' . $app['app_slug'], array() ) : array();
        $has_custom  = get_post_meta( $product_id, '_apphub_has_custom_showcase', true ) === '1';

        $meta_sc  = json_decode( (string) get_post_meta( $product_id, '_apphub_showcase_json', true ), true );
        $meta_sp  = json_decode( (string) get_post_meta( $product_id, '_apphub_special_json', true ), true );
        $meta_seo = json_decode( (string) get_post_meta( $product_id, '_apphub_seo_json', true ), true );
        $meta_ch  = json_decode( (string) get_post_meta( $product_id, '_apphub_channels_showcase_json', true ), true );

        $empty_sc_shape = array(
            'eyebrow'            => '',
            'headline'           => '',
            'subtitle'           => '',
            'sticky_cta_enable'  => true,
            'featured_image_url' => '',
            'kpis'               => array(),
            'quote_text'         => '',
            'story_title'        => '',
            'story_body'         => '',
            'pillars'            => array(),
            'layers'             => array(),
            'comparison_rows'    => array(),
            'screenshots'        => array(),
            'faqs'               => array(),
            'plan_meta'          => array(),
        );

        $empty_sp_shape = array(
            'english_name'           => '',
            'persian_name'           => '',
            'short_desc_fa'          => '',
            'short_desc_en'          => '',
            'version'                => '',
            'badge_text'             => '',
            'accent_color'           => '',
            'target_audience'        => '',
            'free_features'          => array(),
            'pro_features'           => array(),
            'plain_highlights'       => array(),
            'hardware_summary'       => '',
            'support_sla'            => '',
            'delivery_summary'       => '',
            'changelog_summary'      => '',
            'cta_label'              => '',
            'privacy_url'            => '',
            'icon_url'               => '',
            'use_elementor_template' => false,
        );

        if ( $has_custom ) {
            $showcase = is_array( $meta_sc ) ? array_replace( $empty_sc_shape, $meta_sc ) : $empty_sc_shape;
            $special  = is_array( $meta_sp ) ? array_replace( $empty_sp_shape, $meta_sp ) : ( is_array( $opt['special'] ?? null ) ? array_replace( $empty_sp_shape, $opt['special'] ) : $empty_sp_shape );
        } else {
            $showcase = is_array( $meta_sc ) && ! empty( $meta_sc )
                ? array_replace( $defaults, $meta_sc )
                : ( is_array( $opt['showcase'] ?? null ) ? array_replace( $defaults, $opt['showcase'] ) : $defaults );
            $special  = is_array( $meta_sp ) && ! empty( $meta_sp )
                ? array_replace( $def_special, $meta_sp )
                : ( is_array( $opt['special'] ?? null ) ? array_replace( $def_special, $opt['special'] ) : $def_special );
        }

        $seo = is_array( $meta_seo ) && ! empty( $meta_seo )
            ? $meta_seo
            : ( is_array( $opt['seo'] ?? null ) ? $opt['seo'] : array(
                'title'            => $app ? $app['app_name'] : get_the_title( $product_id ),
                'meta_description' => $app['description'] ?? '',
                'schema_category'  => 'UtilitiesApplication',
                'operating_system' => 'Android 8.0+',
            ) );

        $channels = is_array( $meta_ch ) && ! empty( $meta_ch )
            ? $meta_ch
            : ( is_array( $opt['channels'] ?? null ) ? $opt['channels'] : ( $app ? ( json_decode( (string) $app['channels_config_json'], true ) ?: array() ) : array() ) );

        $raw_apk   = get_post_meta( $product_id, '_apphub_apk_url', true );
        $raw_baz   = get_post_meta( $product_id, '_apphub_bazaar_url', true );
        $raw_min   = get_post_meta( $product_id, '_apphub_min_android', true );
        $min_final = $has_custom
            ? (string) $raw_min
            : ( (string) ( $raw_min !== '' ? $raw_min : ( $opt['min_android'] ?? 'Android 8.0+' ) ) );

        return array(
            'showcase'    => $showcase,
            'special'     => $special,
            'seo'         => $seo,
            'channels'    => $channels,
            'apk_url'     => $has_custom ? (string) $raw_apk : ( (string) ( $raw_apk ?: ( $channels['DIRECT_WEBSITE']['download_url'] ?? '' ) ) ),
            'bazaar_url'  => $has_custom ? (string) $raw_baz : ( (string) ( $raw_baz ?: ( $channels['CAFE_BAZAAR']['bazaar_url'] ?? '' ) ) ),
            'min_android' => $min_final,
        );
    }

    public static function get_default_special( $app = null ) {
        if ( ! $app || $app['app_slug'] === 'epic-ghost-gps' ) {
            $preset = self::get_ghostroute_product_package_array();
            return $preset['special'];
        }
        if ( $app['app_slug'] === 'epic-music-player' ) {
            $preset = self::get_music_player_product_package_array();
            return $preset['special'];
        }
        return array(
            'english_name'           => (string) $app['app_name'],
            'persian_name'           => '',
            'short_desc_fa'          => (string) ( $app['description'] ?? '' ),
            'short_desc_en'          => '',
            'version'                => '',
            'badge_text'             => '',
            'accent_color'           => '#F97316',
            'target_audience'        => '',
            'free_features'          => array(),
            'pro_features'           => array(),
            'plain_highlights'       => array(),
            'hardware_summary'       => '',
            'support_sla'            => '',
            'delivery_summary'       => '',
            'changelog_summary'      => '',
            'cta_label'              => 'خرید و فعال‌سازی آنی لایسنس',
            'privacy_url'            => '',
            'icon_url'               => '',
            'use_elementor_template' => false,
        );
    }

    public static function get_default_showcase( $app = null ) {
        if ( ! $app || $app['app_slug'] === 'epic-ghost-gps' ) {
            $preset = self::get_ghostroute_product_package_array();
            return $preset['showcase'];
        }
        if ( $app['app_slug'] === 'epic-music-player' ) {
            $preset = self::get_music_player_product_package_array();
            return $preset['showcase'];
        }
        $preset = self::get_ghostroute_product_package_array();
        return array(
            'eyebrow'           => strtoupper( str_replace( '-', ' ', (string) $app['app_slug'] ) ) . ' · APPHUB ANDROID ENGINE',
            'headline'          => (string) $app['app_name'],
            'subtitle'          => (string) ( $app['description'] ?: 'لایسنس رسمی و امضاشده با Ed25519 همراه با مدیریت دستگاه و تمدید خودکار در پیشخوان مشتری.' ),
            'sticky_cta_enable' => true,
            'featured_image_url'=> '',
            'kpis'              => array(
                array( 'label' => 'امنیت امضا', 'value' => 'Ed25519 Offline' ),
                array( 'label' => 'تحویل کلید', 'value' => 'آنی پس از پرداخت' ),
                array( 'label' => 'انتقال دستگاه', 'value' => 'خودکار در حساب' ),
                array( 'label' => 'تمدید و VIP', 'value' => 'یک‌کلیکی' ),
            ),
            'quote_text'        => '«فعال‌سازی آنی، تایید رمزنگاری‌شده بدون وابستگی دائمی به اینترنت و امکان انتقال آسان بین گوشی‌ها از پایه‌های طراحی این محصول است.»',
            'story_title'       => 'چرا انتخاب لایسنس رسمی AppHub برای این اپلیکیشن بهترین گزینه است؟',
            'story_body'        => (string) ( $app['description'] ?: 'تمامی پلن‌های این محصول با تحویل آنی، قابلیت افزودن اعتبار پیش از موعد و تبدیل به نسخه دائمی VIP ارائه می‌شوند.' ),
            'pillars'           => $preset['showcase']['pillars'],
            'layers'            => array_slice( $preset['showcase']['layers'], -2 ),
            'comparison_rows'   => array(),
            'screenshots'       => array(),
            'faqs'              => array_slice( $preset['showcase']['faqs'], 2 ),
            'plan_meta'         => array(),
        );
    }
}
