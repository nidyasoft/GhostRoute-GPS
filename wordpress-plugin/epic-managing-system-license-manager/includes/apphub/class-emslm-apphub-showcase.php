<?php
/**
 * Independent WooCommerce Variable Product Type (`apphub_app`),
 * Editable Product Data Tabs, JSON-LD SEO Output, and 7-Chapter Rennsport Showcase Renderer.
 * Completely independent from EMSLM Core `emslm_license` (`EMSLM_Catalog::PRODUCT_TYPE`).
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class EMSLM_AppHub_Showcase {

    const PRODUCT_TYPE = 'apphub_app';

    public static function init() {
        add_action( 'init', array( __CLASS__, 'load_custom_product_class' ), 6 );
        add_action( 'init', array( __CLASS__, 'register_privacy_endpoint' ), 8 );
        add_filter( 'query_vars', array( __CLASS__, 'add_privacy_query_var' ) );
        add_action( 'template_redirect', array( __CLASS__, 'maybe_render_ghost_privacy_page' ), 5 );

        // Independent WooCommerce Variable Product Type (`apphub_app`)
        add_filter( 'product_type_selector', array( __CLASS__, 'add_product_type_selector' ) );
        add_filter( 'woocommerce_product_class', array( __CLASS__, 'map_wc_product_class' ), 10, 2 );

        // Editable Product Data Tabs + Variation Field in WooCommerce Admin
        add_filter( 'woocommerce_product_data_tabs', array( __CLASS__, 'add_wc_product_data_tabs' ) );
        add_action( 'woocommerce_product_data_panels', array( __CLASS__, 'render_wc_product_data_panels' ) );
        add_action( 'woocommerce_process_product_meta', array( __CLASS__, 'save_wc_product_meta' ), 20 );
        add_action( 'woocommerce_product_after_variable_attributes', array( __CLASS__, 'render_variation_fields' ), 10, 3 );
        add_action( 'woocommerce_save_product_variation', array( __CLASS__, 'save_variation_fields' ), 10, 2 );
        add_action( 'admin_footer', array( __CLASS__, 'wc_product_type_admin_js' ) );

        // Independent Front-End Storefront Template (bypasses theme single-product layout unless Elementor Pro template enabled)
        add_filter( 'template_include', array( __CLASS__, 'override_single_product_template' ), 99 );
        add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_showcase_assets' ), 20 );
        add_action( 'wp_head', array( __CLASS__, 'output_seo_and_json_ld' ), 20 );
    }

    public static function register_privacy_endpoint() {
        add_rewrite_rule( '^epicghostgps-privacy/?$', 'index.php?emslm_apphub_privacy=epicghostgps', 'top' );
        if ( get_option( 'emslm_apphub_rewrite_ver' ) !== '5.3.2' ) {
            flush_rewrite_rules( false );
            update_option( 'emslm_apphub_rewrite_ver', '5.3.2', false );
        }
    }

    public static function add_privacy_query_var( $vars ) {
        $vars[] = 'emslm_apphub_privacy';
        return $vars;
    }

    public static function maybe_render_ghost_privacy_page() {
        $qv  = function_exists( 'get_query_var' ) ? (string) get_query_var( 'emslm_apphub_privacy' ) : '';
        $uri = isset( $_SERVER['REQUEST_URI'] ) ? trim( (string) strtok( wp_unslash( $_SERVER['REQUEST_URI'] ), '?' ), '/' ) : '';
        if ( $qv !== 'epicghostgps' && $uri !== 'epicghostgps-privacy' && substr( $uri, -20 ) !== 'epicghostgps-privacy' ) {
            return;
        }
        status_header( 200 );
        nocache_headers();
        header( 'Content-Type: text/html; charset=utf-8' );
        $home = function_exists( 'home_url' ) ? home_url( '/' ) : 'https://yektap.ir/';
        echo '<!DOCTYPE html><html lang="fa"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
        echo '<title>سیاست حریم خصوصی Epic Ghost GPS | Privacy Policy</title>';
        echo '<style>body{margin:0;background:#F8FAFC;color:#0F172A;font-family:Tahoma,Vazirmatn,sans-serif;line-height:1.85;}.wrap{max-width:920px;margin:28px auto;padding:0 18px;}.card{background:#fff;border:1px solid #E2E8F0;border-top:4px solid #0F294A;border-radius:18px;padding:28px;box-shadow:0 12px 30px rgba(15,23,42,.06);margin-bottom:20px;}.hero{background:linear-gradient(135deg,#091B33,#0F294A);color:#fff;border-radius:18px;padding:28px;margin-bottom:20px;}.hero h1{margin:0 0 8px;font-size:24px;}.hero p{margin:0;color:#CBD5E1;font-size:14px;}.btn{display:inline-block;margin-top:12px;padding:9px 16px;border-radius:10px;background:#F97316;color:#fff;text-decoration:none;font-weight:700;font-size:13px;}h2{color:#0F294A;font-size:18px;margin:0 0 10px;}ul{padding-inline-start:20px;}li{margin-bottom:6px;}</style></head><body>';
        echo '<div class="wrap"><div class="hero" dir="rtl"><h1>سیاست حریم خصوصی اپیک گوست جی‌پی‌اس (Epic Ghost GPS)</h1><p>Android Mock Location & Route Simulator — Privacy Policy & Permissions Disclosure</p><a class="btn" href="' . esc_url( $home ) . '">بازگشت به وب‌سایت یکتپ</a></div>';
        echo self::render_ghost_privacy_body_html();
        echo '</div></body></html>';
        exit;
    }

    public static function render_ghost_privacy_body_html() {
        $site = function_exists( 'home_url' ) ? home_url( '/' ) : 'https://yektap.ir/';
        ob_start();
        ?>
        <div class="apphub-s-privacy-wrap">
            <div class="card" dir="rtl" style="text-align:right;">
                <h2>🔒 سیاست حریم خصوصی (نسخه فارسی — اپیک گوست جی‌پی‌اس)</h2>
                <p>اپلیکیشن <strong>اپیک گوست جی‌پی‌اس (Epic Ghost GPS)</strong> با شماره بسته <code>ir.yektap.ghostroute</code> یک ابزار تخصصی شبیه‌سازی موقعیت مکانی و مسیر GPS برای توسعه‌دهندگان، تیم‌های تست نرم‌افزار (QA) و سناریوهای ناوبری آزمایشی است. حفظ حریم خصوصی کاربران اولویت اصلی ماست.</p>
                <ul>
                    <li><strong>عدم جمع‌آوری یا فروش داده‌های موقعیت مکانی:</strong> تمامی مختصات جغرافیایی، نقاط منتخب و فایل‌های GPX/KML/CSV صرفاً به‌صورت محلی روی حافظه دستگاه شما پردازش می‌شوند و هیچ‌گونه سابقه حرکت یا مختصات GPS به سرورهای ما یا اشخاص ثالث (از جمله شبکه‌های تبلیغاتی) ارسال نمی‌شود.</li>
                    <li><strong>عدم نیاز به دسترسی روت (Root):</strong> این اپلیکیشن منحصراً از API رسمی «Mock Location» در بخش تنظیمات توسعه‌دهنده اندروید (Developer Options) استفاده می‌کند.</li>
                    <li><strong>شفافیت دسترسی‌های اندروید:</strong>
                        <ul>
                            <li><em>Location / Mock Location:</em> برای نمایش موقعیت مرجع و تزریق مختصات آزمایشی شبیه‌سازی‌شده به سیستم موقعیت‌یاب اندروید.</li>
                            <li><em>Display Over Other Apps (Overlay):</em> صرفاً برای نمایش کنترلر جوی‌استیک شناور روی صفحه در زمان تست سایر اپلیکیشن‌ها.</li>
                            <li><em>Foreground Service & Notification:</em> برای پایدار ماندن شبیه‌سازی مسیر در پس‌زمینه مطابق قوانین اندروید.</li>
                            <li><em>Files / Photo & File Picker:</em> فقط هنگام انتخاب فایل مسیر GPX/KML/CSV توسط خود کاربر یا ذخیره فایل لایسنس آفلاین <code>.lic</code>.</li>
                            <li><em>Internet Access:</em> جهت دریافت محاسبه مسیر جاده‌ای OSRM (در صورت درخواست کاربر)، بررسی وضعیت پرداخت کافه‌بازار (Poolakey) یا تایید رمزنگاری‌شده لایسنس <code>yektap.ir</code>.</li>
                        </ul>
                    </li>
                    <li><strong>اطلاعات لایسنس و خرید:</strong> هنگام فعال‌سازی نسخه Pro تنها شناسه سخت‌افزاری هش‌شده (SHA-256 غیرقابل بازگشت)، شماره سریال لایسنس یا توکن خرید استور (کافه‌بازار) برای تطبیق مجوز و جلوگیری از سوءاستفاده بررسی می‌شود.</li>
                    <li><strong>تماس با توسعه‌دهنده و درخواست حذف داده:</strong> کاربران می‌توانند از طریق پورتال <a href="<?php echo esc_url( $site ); ?>" dir="ltr"><?php echo esc_html( $site ); ?></a> یا بخش تیکت‌های حساب کاربری با ما در ارتباط باشند.</li>
                </ul>
            </div>

            <div class="card" dir="ltr" style="text-align:left;">
                <h2>🔐 Privacy Policy (English — Epic Ghost GPS)</h2>
                <p><strong>Epic Ghost GPS</strong> (<code>ir.yektap.ghostroute</code>) is a developer QA and mock GPS route simulation utility powered by Android's official Developer Options Mock Location framework. No root access is required.</p>
                <ul>
                    <li><strong>Zero GPS Tracking & No Third-Party Data Brokers:</strong> Simulated coordinates, waypoints, favorite locations, and imported GPX/KML/CSV routes stay strictly on your device. We do not collect, sell, or share location telemetry with ad networks or data brokers.</li>
                    <li><strong>Permissions Used Only for Core Functionality:</strong>
                        <ul>
                            <li><em>Mock Location / Location:</em> Required solely to provide Android test location simulation via Developer Options.</li>
                            <li><em>Overlay (Draw over other apps):</em> Powers the optional floating joystick HUD.</li>
                            <li><em>Foreground Service Notification:</em> Keeps simulated route playback active reliably as required by Android OS.</li>
                            <li><em>Storage / Document Picker:</em> Accessed strictly when you choose to import/export GPX/KML/CSV tracks or offline <code>.lic</code> files.</li>
                            <li><em>Network:</em> Used strictly for OSRM route geometry queries, CafeBazaar (Poolakey) purchase verification, and <code>yektap.ir</code> Ed25519 license validation.</li>
                        </ul>
                    </li>
                    <li><strong>License Verification Data:</strong> Direct website or CafeBazaar activations store only an irreversible device SHA-256 fingerprint, license serial, and purchase reference token for anti-fraud enforcement and self-service device transfers.</li>
                    <li><strong>Support Contact:</strong> For privacy questions or license/device data removal requests, visit <a href="<?php echo esc_url( $site ); ?>"><?php echo esc_html( $site ); ?></a>.</li>
                </ul>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    public static function load_custom_product_class() {
        $file = EMSLM_PLUGIN_DIR . 'includes/apphub/class-emslm-apphub-wc-product.php';
        if ( file_exists( $file ) ) {
            require_once $file;
        }
    }

    public static function add_product_type_selector( $types ) {
        $types[ self::PRODUCT_TYPE ] = 'اپلیکیشن موبایل / متغیر AppHub';
        return $types;
    }

    public static function map_wc_product_class( $classname, $product_type ) {
        if ( $product_type === self::PRODUCT_TYPE ) {
            self::load_custom_product_class();
            if ( class_exists( 'WC_Product_AppHub_App' ) ) {
                return 'WC_Product_AppHub_App';
            }
        }
        return $classname;
    }

    public static function add_wc_product_data_tabs( $tabs ) {
        $tabs['apphub_special_fields'] = array(
            'label'    => 'فیلدهای تخصصی و معرفی (AppHub)',
            'target'   => 'apphub_special_fields_data',
            'class'    => array( 'show_if_' . self::PRODUCT_TYPE ),
            'priority' => 23,
        );
        $tabs['apphub_app_config'] = array(
            'label'    => 'تنظیمات اپ و کانال توزیع (AppHub)',
            'target'   => 'apphub_app_config_data',
            'class'    => array( 'show_if_' . self::PRODUCT_TYPE ),
            'priority' => 24,
        );
        $tabs['apphub_showcase_seo'] = array(
            'label'    => 'ویترین گرافیکی و سئو (AppHub)',
            'target'   => 'apphub_showcase_seo_data',
            'class'    => array( 'show_if_' . self::PRODUCT_TYPE ),
            'priority' => 25,
        );
        return $tabs;
    }

    public static function render_wc_product_data_panels() {
        global $post, $wpdb;
        if ( ! $post ) {
            return;
        }
        $pid       = (int) $post->ID;
        $linked_id = (int) get_post_meta( $pid, '_emslm_apphub_app_id', true );
        $t_apps    = EMSLM_AppHub_DB::table( 'apps' );
        $apps      = $wpdb->get_results( "SELECT id, app_slug, app_name, package_name FROM {$t_apps} ORDER BY id ASC", ARRAY_A );
        $cur_app   = $linked_id > 0 ? EMSLM_AppHub_Engine::get_app_by_slug_or_id( $linked_id ) : null;
        $bundle    = EMSLM_AppHub_Product_Package::get_showcase_for_product( $pid, $cur_app );
        $sc        = $bundle['showcase'];
        $sp        = $bundle['special'] ?? array();
        $seo       = $bundle['seo'];
        $apk_url   = $bundle['apk_url'];
        $baz_url   = $bundle['bazaar_url'];
        $min_and   = $bundle['min_android'];
        $use_el    = get_post_meta( $pid, '_apphub_use_elementor_template', true ) === '1' || ! empty( $sp['use_elementor_template'] );
        ?>
        <div id="apphub_special_fields_data" class="panel woocommerce_options_panel">
            <?php wp_nonce_field( 'apphub_wc_meta_save', 'apphub_wc_meta_nonce' ); ?>
            <div style="margin:12px;padding:10px 14px;background:#EFF6FF;border:1px solid #BFDBFE;border-radius:8px;color:#1E3A8A;font-size:12.5px;">
                <strong>قانون نمایش هوشمند:</strong> این فیلدها مشابه «پله‌های Epic Managing Studio» ولی کاملاً مستقل برای محصولات متغیر <code>apphub_app</code> هستند. <strong>هر فیلدی را که خالی بگذارید، در صفحه محصول و ویجت‌های المنتور پرو به هیچ وجه نمایش داده نمی‌شود.</strong>
            </div>
            <div class="options_group">
                <p class="form-field">
                    <label for="_apphub_use_elementor_template">استفاده از قالب المنتور پرو (Theme Builder)</label>
                    <input type="checkbox" name="_apphub_use_elementor_template" id="_apphub_use_elementor_template" value="1" <?php checked( $use_el ); ?>>
                    <span class="description">با فعال کردن این گزینه، صفحه محصول توسط قالب المنتور پرو شما (همراه با ویجت‌ها و Dynamic Tagهای AppHub) رندر می‌شود.</span>
                </p>
                <p class="form-field">
                    <label for="apphub_sp_english_name">نام انگلیسی رسمی</label>
                    <input type="text" name="apphub_sp_english_name" id="apphub_sp_english_name" value="<?php echo esc_attr( $sp['english_name'] ?? '' ); ?>" class="regular-text" dir="ltr" placeholder="Epic Ghost GPS">
                </p>
                <p class="form-field">
                    <label for="apphub_sp_persian_name">نام فارسی اپلیکیشن</label>
                    <input type="text" name="apphub_sp_persian_name" id="apphub_sp_persian_name" value="<?php echo esc_attr( $sp['persian_name'] ?? '' ); ?>" class="regular-text" placeholder="اپیک گوست جی‌پی‌اس">
                </p>
                <p class="form-field">
                    <label for="apphub_sp_short_desc_fa">توضیح کوتاه فارسی (کافه‌بازار / معرفی)</label>
                    <input type="text" name="apphub_sp_short_desc_fa" id="apphub_sp_short_desc_fa" value="<?php echo esc_attr( $sp['short_desc_fa'] ?? '' ); ?>" class="regular-text">
                </p>
                <p class="form-field">
                    <label for="apphub_sp_short_desc_en">توضیح کوتاه انگلیسی (Short Description EN)</label>
                    <input type="text" name="apphub_sp_short_desc_en" id="apphub_sp_short_desc_en" value="<?php echo esc_attr( $sp['short_desc_en'] ?? '' ); ?>" class="regular-text" dir="ltr">
                </p>
                <p class="form-field">
                    <label for="apphub_sp_version">نسخه فعلی اپ (Version)</label>
                    <input type="text" name="apphub_sp_version" id="apphub_sp_version" value="<?php echo esc_attr( $sp['version'] ?? '' ); ?>" class="short" dir="ltr" placeholder="1.1.0">
                </p>
                <p class="form-field">
                    <label for="apphub_sp_badge_text">نشان ویژه بالای کارت (Badge Text)</label>
                    <input type="text" name="apphub_sp_badge_text" id="apphub_sp_badge_text" value="<?php echo esc_attr( $sp['badge_text'] ?? '' ); ?>" class="regular-text">
                </p>
                <p class="form-field">
                    <label for="apphub_sp_accent_color">رنگ تاکیدی اختصاصی (Hex)</label>
                    <input type="text" name="apphub_sp_accent_color" id="apphub_sp_accent_color" value="<?php echo esc_attr( $sp['accent_color'] ?? '' ); ?>" class="short" dir="ltr" placeholder="#F97316">
                </p>
                <p class="form-field">
                    <label for="apphub_sp_icon_url">لینک آیکون رسمی اپلیکیشن</label>
                    <input type="url" name="apphub_sp_icon_url" id="apphub_sp_icon_url" value="<?php echo esc_attr( $sp['icon_url'] ?? '' ); ?>" class="regular-text" dir="ltr">
                </p>
                <p class="form-field">
                    <label for="apphub_sp_privacy_url">لینک صفحه حریم خصوصی</label>
                    <input type="url" name="apphub_sp_privacy_url" id="apphub_sp_privacy_url" value="<?php echo esc_attr( $sp['privacy_url'] ?? '' ); ?>" class="regular-text" dir="ltr" placeholder="https://yektap.ir/epicghostgps-privacy/">
                </p>
                <p class="form-field">
                    <label for="apphub_sp_target_audience">مناسب برای (Target Audience)</label>
                    <textarea name="apphub_sp_target_audience" id="apphub_sp_target_audience" rows="2" class="regular-text"><?php echo esc_textarea( $sp['target_audience'] ?? '' ); ?></textarea>
                </p>
                <p class="form-field">
                    <label for="apphub_sp_free_features">امکانات نسخه رایگان (هر مورد در یک خط)</label>
                    <textarea name="apphub_sp_free_features" id="apphub_sp_free_features" rows="4" class="regular-text"><?php echo esc_textarea( implode( "\n", (array) ( $sp['free_features'] ?? array() ) ) ); ?></textarea>
                </p>
                <p class="form-field">
                    <label for="apphub_sp_pro_features">امکانات نسخه حرفه‌ای Pro (هر مورد در یک خط)</label>
                    <textarea name="apphub_sp_pro_features" id="apphub_sp_pro_features" rows="5" class="regular-text"><?php echo esc_textarea( implode( "\n", (array) ( $sp['pro_features'] ?? array() ) ) ); ?></textarea>
                </p>
                <p class="form-field">
                    <label for="apphub_sp_plain_highlights">نکات برجسته / مزایا (هر مورد در یک خط)</label>
                    <textarea name="apphub_sp_plain_highlights" id="apphub_sp_plain_highlights" rows="4" class="regular-text"><?php echo esc_textarea( implode( "\n", (array) ( $sp['plain_highlights'] ?? array() ) ) ); ?></textarea>
                </p>
                <p class="form-field">
                    <label for="apphub_sp_hardware_summary">پیشنهاد سیستمی و سازگاری اندروید</label>
                    <textarea name="apphub_sp_hardware_summary" id="apphub_sp_hardware_summary" rows="2" class="regular-text"><?php echo esc_textarea( $sp['hardware_summary'] ?? '' ); ?></textarea>
                </p>
                <p class="form-field">
                    <label for="apphub_sp_support_sla">پشتیبانی و به‌روزرسانی (Support SLA)</label>
                    <input type="text" name="apphub_sp_support_sla" id="apphub_sp_support_sla" value="<?php echo esc_attr( $sp['support_sla'] ?? '' ); ?>" class="regular-text">
                </p>
                <p class="form-field">
                    <label for="apphub_sp_delivery_summary">خلاصه تحویل و تمدید لایسنس</label>
                    <input type="text" name="apphub_sp_delivery_summary" id="apphub_sp_delivery_summary" value="<?php echo esc_attr( $sp['delivery_summary'] ?? '' ); ?>" class="regular-text">
                </p>
                <p class="form-field">
                    <label for="apphub_sp_changelog_summary">تازه‌های این نسخه (Changelog)</label>
                    <textarea name="apphub_sp_changelog_summary" id="apphub_sp_changelog_summary" rows="2" class="regular-text"><?php echo esc_textarea( $sp['changelog_summary'] ?? '' ); ?></textarea>
                </p>
                <p class="form-field">
                    <label for="apphub_sp_cta_label">متن دکمه خرید (CTA Label)</label>
                    <input type="text" name="apphub_sp_cta_label" id="apphub_sp_cta_label" value="<?php echo esc_attr( $sp['cta_label'] ?? '' ); ?>" class="regular-text">
                </p>
            </div>
        </div>

        <div id="apphub_app_config_data" class="panel woocommerce_options_panel">
            <div class="options_group">
                <p class="form-field">
                    <label for="_emslm_apphub_app_id">اپلیکیشن متصل در AppHub</label>
                    <select name="_emslm_apphub_app_id" id="_emslm_apphub_app_id" class="select short">
                        <option value="0">— انتخاب کنید —</option>
                        <?php foreach ( (array) $apps as $a ) : ?>
                            <option value="<?php echo (int) $a['id']; ?>" <?php selected( $linked_id, (int) $a['id'] ); ?>>
                                <?php echo esc_html( $a['app_name'] . ' (' . $a['app_slug'] . ')' ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="description">صدور خودکار لایسنس، تمدید و تبدیل به VIP بر اساس پلن‌های این اپلیکیشن انجام می‌شود.</span>
                </p>
                <p class="form-field">
                    <label for="_apphub_min_android">حداقل نسخه اندروید</label>
                    <input type="text" name="_apphub_min_android" id="_apphub_min_android" value="<?php echo esc_attr( $min_and ); ?>" class="short" dir="ltr">
                </p>
                <p class="form-field">
                    <label for="_apphub_apk_url">لینک مستقیم دانلود APK (کانال وب‌سایت)</label>
                    <input type="url" name="_apphub_apk_url" id="_apphub_apk_url" value="<?php echo esc_attr( $apk_url ); ?>" class="regular-text" dir="ltr" placeholder="https://yektap.ir/downloads/app.apk">
                </p>
                <p class="form-field">
                    <label for="_apphub_bazaar_url">لینک صفحه کافه‌بازار (اختیاری)</label>
                    <input type="url" name="_apphub_bazaar_url" id="_apphub_bazaar_url" value="<?php echo esc_attr( $baz_url ); ?>" class="regular-text" dir="ltr" placeholder="https://cafebazaar.ir/app/...">
                </p>
            </div>
        </div>

        <div id="apphub_showcase_seo_data" class="panel woocommerce_options_panel">
            <div class="options_group">
                <p class="form-field">
                    <label for="apphub_sc_eyebrow">عنوان کوچک بالای هیرو (Eyebrow)</label>
                    <input type="text" name="apphub_sc_eyebrow" id="apphub_sc_eyebrow" value="<?php echo esc_attr( $sc['eyebrow'] ?? '' ); ?>" class="regular-text" dir="ltr">
                </p>
                <p class="form-field">
                    <label for="apphub_sc_headline">تیتر اصلی (H1 صفحه محصول)</label>
                    <input type="text" name="apphub_sc_headline" id="apphub_sc_headline" value="<?php echo esc_attr( $sc['headline'] ?? '' ); ?>" class="regular-text">
                </p>
                <p class="form-field">
                    <label for="apphub_sc_subtitle">زیرتیتر توضیحی هیرو</label>
                    <textarea name="apphub_sc_subtitle" id="apphub_sc_subtitle" rows="3" class="regular-text"><?php echo esc_textarea( $sc['subtitle'] ?? '' ); ?></textarea>
                </p>
                <p class="form-field">
                    <label for="apphub_sc_quote">نقل‌قول برجسته (فصل دوم)</label>
                    <textarea name="apphub_sc_quote" id="apphub_sc_quote" rows="2" class="regular-text"><?php echo esc_textarea( $sc['quote_text'] ?? '' ); ?></textarea>
                </p>
                <p class="form-field">
                    <label for="apphub_sc_story_title">عنوان روایت ارزش محصول</label>
                    <input type="text" name="apphub_sc_story_title" id="apphub_sc_story_title" value="<?php echo esc_attr( $sc['story_title'] ?? '' ); ?>" class="regular-text">
                </p>
                <p class="form-field">
                    <label for="apphub_sc_story_body">متن روایت محصول</label>
                    <textarea name="apphub_sc_story_body" id="apphub_sc_story_body" rows="3" class="regular-text"><?php echo esc_textarea( $sc['story_body'] ?? '' ); ?></textarea>
                </p>
                <p class="form-field">
                    <label for="apphub_sc_sticky">نوار خرید چسبان (Sticky Bar)</label>
                    <input type="checkbox" name="apphub_sc_sticky" id="apphub_sc_sticky" value="1" <?php checked( ! empty( $sc['sticky_cta_enable'] ) ); ?>> نمایش دکمه خرید سریع هنگام اسکرول
                </p>
                <p class="form-field">
                    <label for="apphub_seo_title">عنوان سئو (SEO Title)</label>
                    <input type="text" name="apphub_seo_title" id="apphub_seo_title" value="<?php echo esc_attr( $seo['title'] ?? '' ); ?>" class="regular-text">
                </p>
                <p class="form-field">
                    <label for="apphub_seo_desc">توضیحات متا سئو (Meta Description)</label>
                    <textarea name="apphub_seo_desc" id="apphub_seo_desc" rows="2" class="regular-text"><?php echo esc_textarea( $seo['meta_description'] ?? '' ); ?></textarea>
                </p>
                <p class="form-field">
                    <label for="apphub_sc_kpis_json">آمارهای هیرو (KPIs JSON)</label>
                    <textarea name="apphub_sc_kpis_json" id="apphub_sc_kpis_json" rows="3" dir="ltr" class="regular-text" style="font-family:monospace;"><?php echo esc_textarea( wp_json_encode( $sc['kpis'] ?? array(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) ); ?></textarea>
                </p>
                <p class="form-field">
                    <label for="apphub_sc_pillars_json">۴ ستون اینفوگرافیک (Pillars JSON)</label>
                    <textarea name="apphub_sc_pillars_json" id="apphub_sc_pillars_json" rows="4" dir="ltr" class="regular-text" style="font-family:monospace;"><?php echo esc_textarea( wp_json_encode( $sc['pillars'] ?? array(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) ); ?></textarea>
                </p>
                <p class="form-field">
                    <label for="apphub_sc_layers_json">لایه‌های تعاملی قابلیت‌ها (Layers JSON)</label>
                    <textarea name="apphub_sc_layers_json" id="apphub_sc_layers_json" rows="5" dir="ltr" class="regular-text" style="font-family:monospace;"><?php echo esc_textarea( wp_json_encode( $sc['layers'] ?? array(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) ); ?></textarea>
                </p>
                <p class="form-field">
                    <label for="apphub_sc_matrix_json">ماتریس مقایسه پلن‌ها (Comparison Rows JSON)</label>
                    <textarea name="apphub_sc_matrix_json" id="apphub_sc_matrix_json" rows="4" dir="ltr" class="regular-text" style="font-family:monospace;"><?php echo esc_textarea( wp_json_encode( $sc['comparison_rows'] ?? array(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) ); ?></textarea>
                </p>
                <p class="form-field">
                    <label for="apphub_sc_screenshots_json">تصاویر اسکرین‌شات (Screenshots JSON)</label>
                    <textarea name="apphub_sc_screenshots_json" id="apphub_sc_screenshots_json" rows="4" dir="ltr" class="regular-text" style="font-family:monospace;"><?php echo esc_textarea( wp_json_encode( $sc['screenshots'] ?? array(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) ); ?></textarea>
                </p>
                <p class="form-field">
                    <label for="apphub_sc_faqs_json">سوالات متداول سئو و FAQPage Schema (FAQs JSON)</label>
                    <textarea name="apphub_sc_faqs_json" id="apphub_sc_faqs_json" rows="5" dir="ltr" class="regular-text" style="font-family:monospace;"><?php echo esc_textarea( wp_json_encode( $sc['faqs'] ?? array(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) ); ?></textarea>
                </p>
            </div>
        </div>
        <?php
    }

    public static function save_wc_product_meta( $post_id ) {
        if ( empty( $_POST['apphub_wc_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['apphub_wc_meta_nonce'] ) ), 'apphub_wc_meta_save' ) ) {
            return;
        }
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }
        $linked_id = (int) ( $_POST['_emslm_apphub_app_id'] ?? 0 );
        update_post_meta( $post_id, '_emslm_apphub_app_id', $linked_id );
        update_post_meta( $post_id, '_apphub_has_custom_showcase', '1' );
        update_post_meta( $post_id, '_apphub_min_android', sanitize_text_field( wp_unslash( $_POST['_apphub_min_android'] ?? '' ) ) );
        update_post_meta( $post_id, '_apphub_apk_url', esc_url_raw( wp_unslash( $_POST['_apphub_apk_url'] ?? '' ) ) );
        update_post_meta( $post_id, '_apphub_bazaar_url', esc_url_raw( wp_unslash( $_POST['_apphub_bazaar_url'] ?? '' ) ) );
        $use_el = ! empty( $_POST['_apphub_use_elementor_template'] );
        update_post_meta( $post_id, '_apphub_use_elementor_template', $use_el ? '1' : '0' );

        $split_lines = static function ( $raw ) {
            $lines = preg_split( '/\r?\n/', (string) $raw );
            return array_values( array_filter( array_map( 'sanitize_text_field', array_map( 'trim', (array) $lines ) ), static function ( $v ) {
                return $v !== '';
            } ) );
        };

        $special = array(
            'english_name'           => sanitize_text_field( wp_unslash( $_POST['apphub_sp_english_name'] ?? '' ) ),
            'persian_name'           => sanitize_text_field( wp_unslash( $_POST['apphub_sp_persian_name'] ?? '' ) ),
            'short_desc_fa'          => sanitize_textarea_field( wp_unslash( $_POST['apphub_sp_short_desc_fa'] ?? '' ) ),
            'short_desc_en'          => sanitize_textarea_field( wp_unslash( $_POST['apphub_sp_short_desc_en'] ?? '' ) ),
            'version'                => sanitize_text_field( wp_unslash( $_POST['apphub_sp_version'] ?? '' ) ),
            'badge_text'             => sanitize_text_field( wp_unslash( $_POST['apphub_sp_badge_text'] ?? '' ) ),
            'accent_color'           => sanitize_hex_color( wp_unslash( $_POST['apphub_sp_accent_color'] ?? '' ) ) ?: '',
            'target_audience'        => sanitize_textarea_field( wp_unslash( $_POST['apphub_sp_target_audience'] ?? '' ) ),
            'free_features'          => $split_lines( wp_unslash( $_POST['apphub_sp_free_features'] ?? '' ) ),
            'pro_features'           => $split_lines( wp_unslash( $_POST['apphub_sp_pro_features'] ?? '' ) ),
            'plain_highlights'       => $split_lines( wp_unslash( $_POST['apphub_sp_plain_highlights'] ?? '' ) ),
            'hardware_summary'       => sanitize_textarea_field( wp_unslash( $_POST['apphub_sp_hardware_summary'] ?? '' ) ),
            'support_sla'            => sanitize_textarea_field( wp_unslash( $_POST['apphub_sp_support_sla'] ?? '' ) ),
            'delivery_summary'       => sanitize_textarea_field( wp_unslash( $_POST['apphub_sp_delivery_summary'] ?? '' ) ),
            'changelog_summary'      => sanitize_textarea_field( wp_unslash( $_POST['apphub_sp_changelog_summary'] ?? '' ) ),
            'cta_label'              => sanitize_text_field( wp_unslash( $_POST['apphub_sp_cta_label'] ?? '' ) ),
            'privacy_url'            => esc_url_raw( wp_unslash( $_POST['apphub_sp_privacy_url'] ?? '' ) ),
            'icon_url'               => esc_url_raw( wp_unslash( $_POST['apphub_sp_icon_url'] ?? '' ) ),
            'use_elementor_template' => $use_el,
        );
        update_post_meta( $post_id, '_apphub_special_json', wp_json_encode( $special, JSON_UNESCAPED_UNICODE ) );

        $existing_sc = json_decode( (string) get_post_meta( $post_id, '_apphub_showcase_json', true ), true ) ?: array();
        $sc          = array_replace( $existing_sc, array(
            'eyebrow'           => sanitize_text_field( wp_unslash( $_POST['apphub_sc_eyebrow'] ?? '' ) ),
            'headline'          => sanitize_text_field( wp_unslash( $_POST['apphub_sc_headline'] ?? '' ) ),
            'subtitle'          => sanitize_textarea_field( wp_unslash( $_POST['apphub_sc_subtitle'] ?? '' ) ),
            'quote_text'        => sanitize_textarea_field( wp_unslash( $_POST['apphub_sc_quote'] ?? '' ) ),
            'story_title'       => sanitize_text_field( wp_unslash( $_POST['apphub_sc_story_title'] ?? '' ) ),
            'story_body'        => sanitize_textarea_field( wp_unslash( $_POST['apphub_sc_story_body'] ?? '' ) ),
            'sticky_cta_enable' => ! empty( $_POST['apphub_sc_sticky'] ),
        ) );

        $json_fields = array(
            'kpis'            => 'apphub_sc_kpis_json',
            'pillars'         => 'apphub_sc_pillars_json',
            'layers'          => 'apphub_sc_layers_json',
            'comparison_rows' => 'apphub_sc_matrix_json',
            'screenshots'     => 'apphub_sc_screenshots_json',
            'faqs'            => 'apphub_sc_faqs_json',
        );
        foreach ( $json_fields as $sc_key => $post_key ) {
            if ( isset( $_POST[ $post_key ] ) ) {
                $decoded = json_decode( (string) wp_unslash( $_POST[ $post_key ] ), true );
                if ( is_array( $decoded ) ) {
                    $sc[ $sc_key ] = $decoded;
                }
            }
        }
        update_post_meta( $post_id, '_apphub_showcase_json', wp_json_encode( $sc, JSON_UNESCAPED_UNICODE ) );

        $seo = array(
            'title'            => sanitize_text_field( wp_unslash( $_POST['apphub_seo_title'] ?? '' ) ),
            'meta_description' => sanitize_textarea_field( wp_unslash( $_POST['apphub_seo_desc'] ?? '' ) ),
            'schema_category'  => 'UtilitiesApplication',
            'operating_system' => sanitize_text_field( wp_unslash( $_POST['_apphub_min_android'] ?? '' ) ),
        );
        update_post_meta( $post_id, '_apphub_seo_json', wp_json_encode( $seo, JSON_UNESCAPED_UNICODE ) );

        if ( $linked_id > 0 ) {
            $app = EMSLM_AppHub_Engine::get_app_by_slug_or_id( $linked_id );
            if ( $app ) {
                update_post_meta( $post_id, '_emslm_apphub_app_slug', $app['app_slug'] );
                $opt = get_option( 'emslm_apphub_showcase_' . $app['app_slug'], array() );
                if ( ! is_array( $opt ) ) {
                    $opt = array();
                }
                $opt['showcase']    = $sc;
                $opt['special']     = $special;
                $opt['seo']         = $seo;
                $opt['min_android'] = $seo['operating_system'];
                update_option( 'emslm_apphub_showcase_' . $app['app_slug'], $opt, false );
            }
        }
    }

    public static function render_variation_fields( $loop, $variation_data, $variation ) {
        global $wpdb;
        $vid      = (int) $variation->ID;
        $plan_id  = (int) get_post_meta( $vid, '_emslm_apphub_plan_id', true );
        $prefix   = (string) get_post_meta( $vid, '_emslm_apphub_license_prefix', true );
        $bill     = (string) get_post_meta( $vid, '_emslm_apphub_store_billing_type', true );
        $t_plans  = EMSLM_AppHub_DB::table( 'app_plans' );
        $t_apps   = EMSLM_AppHub_DB::table( 'apps' );
        $all_pl   = $wpdb->get_results( "SELECT p.id, p.title, a.app_name FROM {$t_plans} p LEFT JOIN {$t_apps} a ON a.id = p.app_id WHERE p.is_active = 1 ORDER BY a.id ASC, p.sort_order ASC", ARRAY_A );
        ?>
        <div class="form-row form-row-first">
            <label for="_emslm_apphub_plan_id_<?php echo (int) $loop; ?>">پلن متصل AppHub (صدور / تمدید / VIP):</label>
            <select name="_emslm_apphub_plan_id[<?php echo (int) $loop; ?>]" id="_emslm_apphub_plan_id_<?php echo (int) $loop; ?>" class="short">
                <option value="0">— بدون اتصال مستقیم AppHub —</option>
                <?php foreach ( (array) $all_pl as $pl ) : ?>
                    <option value="<?php echo (int) $pl['id']; ?>" <?php selected( $plan_id, (int) $pl['id'] ); ?>>
                        <?php echo esc_html( $pl['app_name'] . ' — ' . $pl['title'] ); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-row form-row-last">
            <label for="_emslm_apphub_license_prefix_<?php echo (int) $loop; ?>">پیشوند اختصاصی کد لایسنس (مثال: EGG-1M):</label>
            <input type="text" name="_emslm_apphub_license_prefix[<?php echo (int) $loop; ?>]" id="_emslm_apphub_license_prefix_<?php echo (int) $loop; ?>" value="<?php echo esc_attr( $prefix ); ?>" dir="ltr" placeholder="ELM">
        </div>
        <div class="form-row form-row-full">
            <label for="_emslm_apphub_store_billing_type_<?php echo (int) $loop; ?>">نوع پرداخت کافه‌بازار / استور:</label>
            <select name="_emslm_apphub_store_billing_type[<?php echo (int) $loop; ?>]" id="_emslm_apphub_store_billing_type_<?php echo (int) $loop; ?>">
                <option value="auto" <?php selected( $bill, 'auto' ); ?>>خودکار (بر اساس مدل پلن)</option>
                <option value="subscription" <?php selected( $bill, 'subscription' ); ?>>اشتراک دوره‌ای (Subscription)</option>
                <option value="inapp" <?php selected( $bill, 'inapp' ); ?>>خرید غیرمصرفی دائمی (In-App / Non-Consumable)</option>
            </select>
        </div>
        <?php
    }

    public static function save_variation_fields( $variation_id, $loop ) {
        if ( isset( $_POST['_emslm_apphub_plan_id'][ $loop ] ) ) {
            $plan_id = (int) $_POST['_emslm_apphub_plan_id'][ $loop ];
            update_post_meta( $variation_id, '_emslm_apphub_plan_id', $plan_id );
            if ( $plan_id > 0 ) {
                $plan = EMSLM_AppHub_Engine::get_plan( $plan_id );
                if ( $plan ) {
                    update_post_meta( $variation_id, '_emslm_apphub_app_id', (int) $plan['app_id'] );
                }
            }
        }
        if ( isset( $_POST['_emslm_apphub_license_prefix'][ $loop ] ) ) {
            $prefix = strtoupper( preg_replace( '/[^A-Za-z0-9\-]/', '', sanitize_text_field( wp_unslash( $_POST['_emslm_apphub_license_prefix'][ $loop ] ) ) ) );
            update_post_meta( $variation_id, '_emslm_apphub_license_prefix', substr( $prefix, 0, 24 ) );
        }
        if ( isset( $_POST['_emslm_apphub_store_billing_type'][ $loop ] ) ) {
            $bill = sanitize_key( wp_unslash( $_POST['_emslm_apphub_store_billing_type'][ $loop ] ) );
            if ( in_array( $bill, array( 'auto', 'subscription', 'inapp' ), true ) ) {
                update_post_meta( $variation_id, '_emslm_apphub_store_billing_type', $bill );
            }
        }
    }

    public static function wc_product_type_admin_js() {
        if ( 'product' !== get_post_type() ) {
            return;
        }
        ?>
        <script type="text/javascript">
        jQuery(function($){
            var pt = '<?php echo esc_js( self::PRODUCT_TYPE ); ?>';
            $('.product_data_tabs .attribute_tab, .product_data_tabs .variations_tab, #general_product_data .show_if_variable, #inventory_product_data .show_if_variable, .options_group.show_if_variable').addClass('show_if_' + pt);
            function syncAppHubPanelVisibility() {
                if ($('#product-type').val() === pt) {
                    $('.show_if_variable, .show_if_' + pt + ', .attribute_tab, .variations_tab').show();
                    $('.apphub_special_fields_tab, .apphub_app_config_tab, .apphub_showcase_seo_tab').show();
                    $('.enable_variation').show();
                }
            }
            $('#product-type').on('change', syncAppHubPanelVisibility);
            syncAppHubPanelVisibility();
        });
        </script>
        <?php
    }

    public static function is_apphub_product_page() {
        if ( ! function_exists( 'is_singular' ) || ! is_singular( 'product' ) || ! function_exists( 'wc_get_product' ) ) {
            return false;
        }
        $pid = get_queried_object_id();
        if ( $pid <= 0 ) {
            return false;
        }
        $product = wc_get_product( $pid );
        return $product && $product->get_type() === self::PRODUCT_TYPE;
    }

    public static function override_single_product_template( $template ) {
        if ( self::is_apphub_product_page() ) {
            $pid = get_queried_object_id();
            $use_el = get_post_meta( $pid, '_apphub_use_elementor_template', true ) === '1'
                || get_post_meta( $pid, '_elementor_edit_mode', true ) === 'builder'
                || ! empty( $_GET['elementor-preview'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            if ( $use_el ) {
                return $template;
            }
            $custom = EMSLM_PLUGIN_DIR . 'templates/single-apphub-app.php';
            if ( file_exists( $custom ) ) {
                return $custom;
            }
        }
        return $template;
    }

    public static function enqueue_showcase_assets() {
        if ( ! self::is_apphub_product_page() ) {
            return;
        }
        wp_enqueue_style( 'emslm-apphub-front', EMSLM_PLUGIN_URL . 'assets/apphub-front.css', array(), EMSLM_VERSION );
        wp_enqueue_script( 'emslm-apphub-front-js', EMSLM_PLUGIN_URL . 'assets/apphub-front.js', array(), EMSLM_VERSION, true );
        wp_localize_script( 'emslm-apphub-front-js', 'APPHUB_FE', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'emslm_apphub_public' ),
            'cartUrl' => function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' ),
        ) );
    }

    public static function output_seo_and_json_ld() {
        if ( ! self::is_apphub_product_page() ) {
            return;
        }
        $pid       = get_queried_object_id();
        $linked_id = (int) get_post_meta( $pid, '_emslm_apphub_app_id', true );
        $app       = $linked_id > 0 ? EMSLM_AppHub_Engine::get_app_by_slug_or_id( $linked_id ) : null;
        $bundle    = EMSLM_AppHub_Product_Package::get_showcase_for_product( $pid, $app );
        $seo       = $bundle['seo'];
        $sc        = $bundle['showcase'];
        if ( ! empty( $seo['meta_description'] ) ) {
            echo '<meta name="description" content="' . esc_attr( $seo['meta_description'] ) . '">' . "\n";
        }

        $product   = function_exists( 'wc_get_product' ) ? wc_get_product( $pid ) : null;
        $min_price = $product ? (float) $product->get_variation_price( 'min', true ) : 0;
        $soft_ld   = array(
            '@context'            => 'https://schema.org',
            '@type'               => 'SoftwareApplication',
            'name'                => $seo['title'] ?: get_the_title( $pid ),
            'operatingSystem'     => $bundle['min_android'] ?: 'Android 8.0+',
            'applicationCategory' => $seo['schema_category'] ?: 'UtilitiesApplication',
            'description'         => $seo['meta_description'] ?: '',
            'url'                 => get_permalink( $pid ),
            'offers'              => array(
                '@type'         => 'Offer',
                'priceCurrency' => 'IRT',
                'price'         => $min_price,
                'availability'  => 'https://schema.org/InStock',
            ),
        );
        echo '<script type="application/ld+json">' . wp_json_encode( $soft_ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";

        if ( ! empty( $sc['faqs'] ) ) {
            $faq_entities = array();
            foreach ( (array) $sc['faqs'] as $f ) {
                if ( empty( $f['q'] ) || empty( $f['a'] ) ) {
                    continue;
                }
                $faq_entities[] = array(
                    '@type'          => 'Question',
                    'name'           => $f['q'],
                    'acceptedAnswer' => array(
                        '@type' => 'Answer',
                        'text'  => $f['a'],
                    ),
                );
            }
            if ( ! empty( $faq_entities ) ) {
                echo '<script type="application/ld+json">' . wp_json_encode( array(
                    '@context'   => 'https://schema.org',
                    '@type'      => 'FAQPage',
                    'mainEntity' => $faq_entities,
                ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
            }
        }
    }

    private static function build_product_render_context( $product_id ) {
        $product_id = (int) $product_id;
        $product    = function_exists( 'wc_get_product' ) ? wc_get_product( $product_id ) : null;
        $linked_id  = (int) get_post_meta( $product_id, '_emslm_apphub_app_id', true );
        $app        = $linked_id > 0 ? EMSLM_AppHub_Engine::get_app_by_slug_or_id( $linked_id ) : null;
        $bundle     = EMSLM_AppHub_Product_Package::get_showcase_for_product( $product_id, $app );
        $sc         = $bundle['showcase'];
        $sp         = $bundle['special'] ?? array();
        $ch         = $bundle['channels'];

        global $wpdb;
        $t_plans = EMSLM_AppHub_DB::table( 'app_plans' );
        $plans   = $app ? $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$t_plans} WHERE app_id = %d AND is_active = 1 ORDER BY sort_order ASC, price_toman ASC",
            (int) $app['id']
        ), ARRAY_A ) : array();

        $plan_meta_map = array();
        foreach ( (array) ( $sc['plan_meta'] ?? array() ) as $pm ) {
            if ( ! empty( $pm['plan_slug'] ) ) {
                $plan_meta_map[ $pm['plan_slug'] ] = $pm;
            }
        }

        $plan_cards  = array();
        $default_vid = 0;
        foreach ( (array) $plans as $pl ) {
            $vid = (int) $pl['wc_variation_id'];
            $pm  = $plan_meta_map[ $pl['plan_slug'] ] ?? array();
            $rec = isset( $pl['is_recommended'] ) ? ! empty( $pl['is_recommended'] ) : ! empty( $pm['recommended'] );
            if ( $rec && $vid > 0 ) {
                $default_vid = $vid;
            }
            $badge_str = (string) ( ! empty( $pl['badge_text'] ) ? $pl['badge_text'] : ( $pm['badge'] ?? '' ) );
            if ( $badge_str === '' && $pl['license_model'] === 'perpetual' ) {
                $badge_str = 'VIP مادام‌العمر';
            }
            $plan_cards[] = array(
                'id'            => (int) $pl['id'],
                'vid'           => $vid,
                'slug'          => $pl['plan_slug'],
                'title'         => $pl['title'],
                'model'         => $pl['license_model'],
                'prefix'        => (string) ( $pl['license_prefix'] ?? '' ),
                'duration_days' => (int) $pl['duration_days'],
                'max_devices'   => (int) $pl['max_devices'],
                'max_transfers' => (int) $pl['max_transfers'],
                'price_toman'   => (int) $pl['price_toman'],
                'recommended'   => $rec,
                'badge'         => $badge_str,
                'summary'       => (string) ( ! empty( $pl['summary'] ) ? $pl['summary'] : ( $pm['summary'] ?? '' ) ),
            );
        }
        if ( $default_vid === 0 && ! empty( $plan_cards ) ) {
            $default_vid = (int) $plan_cards[0]['vid'];
        }

        return array(
            'product_id'  => $product_id,
            'product'     => $product,
            'app'         => $app,
            'bundle'      => $bundle,
            'sc'          => $sc,
            'sp'          => $sp,
            'ch'          => $ch,
            'plan_cards'  => $plan_cards,
            'default_vid' => $default_vid,
        );
    }

    /**
     * Renders ONLY the interactive Variable Plan Selector & Channel Commerce Box (used both in Showcase & Elementor Widget).
     */
    public static function render_commerce_box_only( $product_id, $standalone = false ) {
        $ctx         = self::build_product_render_context( $product_id );
        $sp          = $ctx['sp'];
        $ch          = $ctx['ch'];
        $plan_cards  = $ctx['plan_cards'];
        $default_vid = $ctx['default_vid'];
        $has_bazaar  = ! empty( $ch['CAFE_BAZAAR']['enabled'] );
        $apk_url     = $ctx['bundle']['apk_url'];
        $baz_url     = $ctx['bundle']['bazaar_url'];
        $cta_label   = trim( (string) ( $sp['cta_label'] ?? '' ) ) ?: 'خرید و فعال‌سازی آنی لایسنس';
        $account_url = function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( EMSLM_AppHub_WC::ENDPOINT ) : home_url( '/my-account/' );

        if ( $standalone ) {
            echo '<div class="apphub-s-shell apphub-s-widget-root" data-product-id="' . (int) $product_id . '">';
        }
        ?>
        <div class="apphub-s-commerce">
            <div class="apphub-s-ch-switch" role="tablist">
                <button type="button" class="apphub-s-ch-btn is-active" data-channel="DIRECT_WEBSITE">نسخه مستقیم وب‌سایت</button>
                <?php if ( $has_bazaar ) : ?>
                    <button type="button" class="apphub-s-ch-btn" data-channel="CAFE_BAZAAR">نسخه کافه‌بازار (Poolakey)</button>
                <?php endif; ?>
            </div>

            <div class="apphub-s-ch-panel is-active" data-channel-panel="DIRECT_WEBSITE">
                <div class="apphub-s-price-header">
                    <div>
                        <span class="apphub-s-price-lbl">پلن انتخاب‌شده:</span>
                        <strong id="apphub-selected-plan-title" class="apphub-s-sel-title">—</strong>
                    </div>
                    <div id="apphub-selected-plan-price" class="apphub-s-price-val">—</div>
                </div>

                <input type="hidden" id="apphub-selected-vid" value="<?php echo (int) $default_vid; ?>">

                <div class="apphub-s-plans-grid">
                    <?php foreach ( $plan_cards as $pidx => $pc ) :
                        $is_sel      = ( $pc['vid'] > 0 && $pc['vid'] === $default_vid ) || ( $default_vid === 0 && $pidx === 0 );
                        $price_label = number_format( $pc['price_toman'] ) . ' تومان';
                        $dur_label   = $pc['model'] === 'perpetual' ? 'دائمی (VIP مادام‌العمر)' : ( $pc['duration_days'] . ' روز اعتبار' );
                        ?>
                        <button type="button"
                            class="apphub-s-plan-card <?php echo $is_sel ? 'is-selected' : ''; ?> <?php echo $pc['model'] === 'perpetual' ? 'is-vip' : ''; ?>"
                            data-vid="<?php echo (int) $pc['vid']; ?>"
                            data-title="<?php echo esc_attr( $pc['title'] ); ?>"
                            data-price="<?php echo esc_attr( $price_label ); ?>">
                            <div class="apphub-s-plan-top">
                                <strong><?php echo esc_html( $pc['title'] ); ?></strong>
                                <?php if ( $pc['badge'] !== '' ) : ?>
                                    <span class="apphub-s-plan-badge"><?php echo esc_html( $pc['badge'] ); ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="apphub-s-plan-meta">
                                <span><?php echo esc_html( $dur_label ); ?></span>
                                <span>· <?php echo (int) $pc['max_devices']; ?> دستگاه / <?php echo (int) $pc['max_transfers']; ?> انتقال</span>
                            </div>
                            <?php if ( $pc['summary'] !== '' ) : ?>
                                <div class="apphub-s-plan-desc"><?php echo esc_html( $pc['summary'] ); ?></div>
                            <?php endif; ?>
                            <div class="apphub-s-plan-price"><?php echo esc_html( $price_label ); ?></div>
                        </button>
                    <?php endforeach; ?>
                </div>

                <div class="apphub-s-cta-row">
                    <button type="button" class="apphub-s-btn-primary apphub-s-buy-btn"><?php echo esc_html( $cta_label ); ?></button>
                    <?php if ( $apk_url !== '' ) : ?>
                        <a href="<?php echo esc_url( $apk_url ); ?>" class="apphub-s-btn-ghost" target="_blank" rel="noopener">دانلود فایل نصب APK</a>
                    <?php endif; ?>
                </div>

                <div class="apphub-s-trust-row">
                    <span>✓ تحویل آنی کلید و فایل .lic</span>
                    <span>✓ تمدید با ذخیره زمان باقی‌مانده</span>
                    <span>✓ <a href="<?php echo esc_url( $account_url ); ?>">مدیریت در حساب کاربری</a></span>
                </div>
            </div>

            <?php if ( $has_bazaar ) : ?>
                <div class="apphub-s-ch-panel" data-channel-panel="CAFE_BAZAAR">
                    <div class="apphub-s-bazaar-box">
                        <h4>پرداخت درون‌برنامه‌ای امن کافه‌بازار (Poolakey)</h4>
                        <p><?php echo esc_html( $ch['CAFE_BAZAAR']['subtitle'] ?? 'فعال‌سازی مستقیم از داخل اپلیکیشن کافه‌بازار با کلید عمومی RSA تاییدشده.' ); ?></p>
                        <?php if ( ! empty( $ch['CAFE_BAZAAR']['highlights'] ) ) : ?>
                            <ul class="apphub-s-bullets">
                                <?php foreach ( (array) $ch['CAFE_BAZAAR']['highlights'] as $hl ) : ?>
                                    <li><?php echo esc_html( $hl ); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                        <?php if ( $baz_url !== '' ) : ?>
                            <a href="<?php echo esc_url( $baz_url ); ?>" class="apphub-s-btn-primary" target="_blank" rel="noopener">دریافت و نصب از کافه‌بازار</a>
                        <?php endif; ?>
                        <p class="apphub-s-bazaar-note">نکته: نسخه کافه‌بازار و نسخه مستقیم وب‌سایت هر دو به هسته امنیتی یکتپ متصل هستند؛ برای استفاده از فایل آفلاین .lic و تبدیل به VIP مادام‌العمر، نسخه مستقیم وب‌سایت پیشنهاد می‌شود.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <?php
        if ( $standalone ) {
            echo '</div>';
        }
    }

    /**
     * Renders ONLY the Distribution Channels comparison section (used in Showcase & Elementor Widget).
     */
    public static function render_channels_section_only( $product_id ) {
        $ctx = self::build_product_render_context( $product_id );
        $ch  = $ctx['ch'];
        $dir = $ch['DIRECT_WEBSITE'] ?? array();
        $baz = $ch['CAFE_BAZAAR'] ?? array();
        if ( empty( $dir ) && empty( $baz ) ) {
            return '';
        }
        ob_start();
        ?>
        <section class="apphub-s-section">
            <div class="apphub-s-container">
                <div class="apphub-s-sec-head">
                    <span class="apphub-s-sec-kicker">دو کانال توزیع و امنیت کلید</span>
                    <h2>نسخه مستقیم وب‌سایت (yektap.ir) در برابر نسخه کافه‌بازار</h2>
                </div>
                <div class="apphub-s-ch-compare-grid">
                    <div class="apphub-s-ch-card is-direct">
                        <span class="apphub-s-ch-tag" dir="ltr">DIRECT_WEBSITE · Ed25519</span>
                        <h3><?php echo esc_html( $dir['title'] ?? 'نسخه مستقیم وب‌سایت (yektap.ir)' ); ?></h3>
                        <p><?php echo esc_html( $dir['subtitle'] ?? 'تحویل فوری کلید و فایل آفلاین رمزنگاری‌شده' ); ?></p>
                        <ul class="apphub-s-bullets">
                            <?php foreach ( (array) ( $dir['highlights'] ?? array( 'تایید آفلاین با فایل .lic', 'تمدید خودکار و تبدیل به VIP', 'آزادسازی دستگاه از پیشخوان' ) ) as $dh ) : ?>
                                <li><?php echo esc_html( $dh ); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php if ( ! empty( $baz['enabled'] ) ) : ?>
                        <div class="apphub-s-ch-card is-bazaar">
                            <span class="apphub-s-ch-tag" dir="ltr">CAFE_BAZAAR · Poolakey RSA</span>
                            <h3><?php echo esc_html( $baz['title'] ?? 'نسخه کافه‌بازار (Poolakey)' ); ?></h3>
                            <p><?php echo esc_html( $baz['subtitle'] ?? 'پرداخت درون‌برنامه‌ای استاندارد از داخل استور کافه‌بازار' ); ?></p>
                            <ul class="apphub-s-bullets">
                                <?php foreach ( (array) ( $baz['highlights'] ?? array( 'پرداخت ریالی درون‌اپ با Poolakey', 'به‌روزرسانی خودکار از کافه‌بازار', 'تطبیق رسید خرید در سرور لایسنس اپیک' ) ) as $bh ) : ?>
                                    <li><?php echo esc_html( $bh ); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>
        <?php
        return ob_get_clean();
    }

    /**
     * Renders the complete Rennsport Consumer Showcase for an `apphub_app` WooCommerce Product.
     * Strict Empty-Field Rule: Any field left blank by the admin is completely omitted from output.
     */
    public static function render_single_app_product_page( $product_id ) {
        $ctx         = self::build_product_render_context( $product_id );
        $product_id  = $ctx['product_id'];
        $product     = $ctx['product'];
        $app         = $ctx['app'];
        $bundle      = $ctx['bundle'];
        $sc          = $ctx['sc'];
        $sp          = $ctx['sp'];
        $ch          = $ctx['ch'];
        $plan_cards  = $ctx['plan_cards'];
        $has_bazaar  = ! empty( $ch['CAFE_BAZAAR']['enabled'] );
        $kpis        = ! empty( $sc['kpis'] ) ? (array) $sc['kpis'] : array();
        $pillars     = ! empty( $sc['pillars'] ) ? (array) $sc['pillars'] : array();
        $layers      = ! empty( $sc['layers'] ) ? (array) $sc['layers'] : array();
        $matrix      = ! empty( $sc['comparison_rows'] ) ? (array) $sc['comparison_rows'] : array();
        $shots       = ! empty( $sc['screenshots'] ) ? (array) $sc['screenshots'] : array();
        $faqs        = ! empty( $sc['faqs'] ) ? (array) $sc['faqs'] : array();
        $specs_html  = class_exists( 'EMSLM_AppHub_Elementor' ) ? EMSLM_AppHub_Elementor::render_specs_card_html( $product_id ) : '';

        $accent      = ! empty( $sp['accent_color'] ) ? $sp['accent_color'] : '#F97316';
        $icon_url    = trim( (string) ( $sp['icon_url'] ?? '' ) );
        $eyebrow     = trim( (string) ( $sc['eyebrow'] ?? '' ) );
        $pkg_name    = trim( (string) ( $app['package_name'] ?? '' ) );
        $min_android = trim( (string) ( $bundle['min_android'] ?? '' ) );
        $headline    = trim( (string) ( $sc['headline'] ?? '' ) );
        if ( $headline === '' && $product ) {
            $headline = trim( (string) $product->get_name() );
        }
        $subtitle      = trim( (string) ( $sc['subtitle'] ?? '' ) );
        $persian_name  = trim( (string) ( $sp['persian_name'] ?? '' ) );
        $english_name  = trim( (string) ( $sp['english_name'] ?? '' ) );
        $short_desc_fa = trim( (string) ( $sp['short_desc_fa'] ?? '' ) );
        $short_desc_en = trim( (string) ( $sp['short_desc_en'] ?? '' ) );
        $badge_text    = trim( (string) ( $sp['badge_text'] ?? '' ) );
        $version_str   = trim( (string) ( $sp['version'] ?? '' ) );
        $privacy_url   = trim( (string) ( $sp['privacy_url'] ?? '' ) );
        $cta_label     = trim( (string) ( $sp['cta_label'] ?? '' ) ) ?: 'خرید و صدور فوری لایسنس';
        ?>
        <div id="apphub-showcase-root" class="apphub-s-shell" data-product-id="<?php echo (int) $product_id; ?>" data-cur-slide="0" style="--apphub-accent: <?php echo esc_attr( $accent ); ?>;">

            <!-- CHAPTER 01: DEEP-NAVY HERO + VARIABLE PLAN SELECTOR + DUAL CHANNEL SWITCHER -->
            <section class="apphub-s-hero">
                <div class="apphub-s-container">
                    <?php if ( $icon_url !== '' || $eyebrow !== '' || $pkg_name !== '' || $min_android !== '' || $badge_text !== '' || $version_str !== '' ) : ?>
                        <div class="apphub-s-hero-top">
                            <div class="apphub-s-brand-bar">
                                <?php if ( $icon_url !== '' ) : ?>
                                    <img src="<?php echo esc_url( $icon_url ); ?>" alt="<?php echo esc_attr( $english_name ?: $headline ); ?>" class="apphub-s-icon-img">
                                <?php else : ?>
                                    <span class="apphub-s-brand-mark">A</span>
                                <?php endif; ?>
                                <div>
                                    <?php if ( $eyebrow !== '' ) : ?>
                                        <div class="apphub-s-eyebrow"><?php echo esc_html( $eyebrow ); ?></div>
                                    <?php endif; ?>
                                    <?php if ( $pkg_name !== '' ) : ?>
                                        <div class="apphub-s-pkg-code" dir="ltr"><?php echo esc_html( $pkg_name ); ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="apphub-s-meta-pills">
                                <?php if ( $badge_text !== '' ) : ?>
                                    <span class="apphub-s-pill is-accent"><?php echo esc_html( $badge_text ); ?></span>
                                <?php endif; ?>
                                <?php if ( $version_str !== '' ) : ?>
                                    <span class="apphub-s-pill" dir="ltr">v<?php echo esc_html( $version_str ); ?></span>
                                <?php endif; ?>
                                <?php if ( $min_android !== '' ) : ?>
                                    <span class="apphub-s-pill"><?php echo esc_html( $min_android ); ?></span>
                                <?php endif; ?>
                                <?php if ( $has_bazaar ) : ?>
                                    <span class="apphub-s-pill">نسخه مستقیم + کافه‌بازار</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="apphub-s-hero-grid">
                        <div class="apphub-s-hero-copy">
                            <?php if ( $persian_name !== '' || $english_name !== '' ) : ?>
                                <div class="apphub-s-bilingual-names">
                                    <?php if ( $persian_name !== '' ) : ?>
                                        <span class="apphub-s-name-fa"><?php echo esc_html( $persian_name ); ?></span>
                                    <?php endif; ?>
                                    <?php if ( $english_name !== '' ) : ?>
                                        <span class="apphub-s-name-en" dir="ltr"><?php echo esc_html( $english_name ); ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <?php if ( $headline !== '' ) : ?>
                                <h1 class="apphub-s-h1"><?php echo esc_html( $headline ); ?></h1>
                            <?php endif; ?>
                            <?php if ( $short_desc_fa !== '' ) : ?>
                                <p class="apphub-s-short-fa"><?php echo esc_html( $short_desc_fa ); ?></p>
                            <?php endif; ?>
                            <?php if ( $short_desc_en !== '' ) : ?>
                                <p class="apphub-s-short-en" dir="ltr"><?php echo esc_html( $short_desc_en ); ?></p>
                            <?php endif; ?>
                            <?php if ( $subtitle !== '' && $subtitle !== $short_desc_fa ) : ?>
                                <p class="apphub-s-lead"><?php echo esc_html( $subtitle ); ?></p>
                            <?php endif; ?>

                            <?php if ( ! empty( $kpis ) ) : ?>
                                <div class="apphub-s-kpi-strip">
                                    <?php foreach ( array_slice( $kpis, 0, 4 ) as $kpi ) :
                                        if ( empty( $kpi['label'] ) && empty( $kpi['value'] ) ) {
                                            continue;
                                        }
                                        ?>
                                        <div class="apphub-s-kpi">
                                            <span><?php echo esc_html( $kpi['label'] ?? '' ); ?></span>
                                            <strong><?php echo esc_html( $kpi['value'] ?? '' ); ?></strong>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <!-- Visual App Preview Slider -->
                            <?php if ( ! empty( $shots ) ) : ?>
                                <div class="apphub-s-slider">
                                    <?php foreach ( $shots as $sidx => $shot ) : ?>
                                        <div class="apphub-s-slide <?php echo $sidx === 0 ? 'is-active' : ''; ?>">
                                            <?php if ( ! empty( $shot['url'] ) ) : ?>
                                                <img src="<?php echo esc_url( $shot['url'] ); ?>" alt="<?php echo esc_attr( $shot['title'] ?? '' ); ?>" class="apphub-s-open-lb" data-img="<?php echo esc_url( $shot['url'] ); ?>" data-caption="<?php echo esc_attr( $shot['caption'] ?? '' ); ?>">
                                            <?php else : ?>
                                                <div class="apphub-s-slide-mockup">
                                                    <span class="apphub-s-slide-tag" dir="ltr"><?php echo esc_html( $shot['tag'] ?? 'App Preview' ); ?></span>
                                                    <strong><?php echo esc_html( $shot['title'] ?? '' ); ?></strong>
                                                    <p><?php echo esc_html( $shot['caption'] ?? '' ); ?></p>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                    <?php if ( count( $shots ) > 1 ) : ?>
                                        <div class="apphub-s-slide-controls">
                                            <button type="button" class="apphub-s-slide-prev" aria-label="قبلی">‹</button>
                                            <div class="apphub-s-slide-dots">
                                                <?php foreach ( $shots as $sidx => $shot ) : ?>
                                                    <button type="button" class="apphub-s-slide-dot <?php echo $sidx === 0 ? 'is-active' : ''; ?>" aria-label="اسلاید <?php echo (int) $sidx + 1; ?>"></button>
                                                <?php endforeach; ?>
                                            </div>
                                            <button type="button" class="apphub-s-slide-next" aria-label="بعدی">›</button>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <?php if ( $privacy_url !== '' ) : ?>
                                <div class="apphub-s-privacy-cta">
                                    <a href="<?php echo esc_url( $privacy_url ); ?>" class="apphub-s-privacy-link" target="_blank" rel="noopener">🔒 مشاهده سیاست حریم خصوصی و دسترسی‌های اپلیکیشن</a>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Live Commerce & Variable Plan Card -->
                        <?php self::render_commerce_box_only( $product_id, false ); ?>
                    </div>
                </div>
            </section>

            <!-- SPECIAL TIER & SPECS CHAPTER (EMSLM_Catalog-Parity, Strictly Empty-Hidden) -->
            <?php if ( $specs_html !== '' ) : ?>
                <section class="apphub-s-section apphub-s-specs-sec">
                    <div class="apphub-s-container">
                        <?php echo $specs_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </div>
                </section>
            <?php endif; ?>

            <!-- CHAPTER 02: EDITORIAL QUOTE & VALUE PROPOSITION -->
            <?php if ( ! empty( $sc['quote_text'] ) || ! empty( $sc['story_body'] ) || ! empty( $sc['story_title'] ) ) : ?>
                <section class="apphub-s-section apphub-s-quote-sec">
                    <div class="apphub-s-container">
                        <?php if ( ! empty( $sc['quote_text'] ) ) : ?>
                            <blockquote class="apphub-s-quote"><?php echo esc_html( $sc['quote_text'] ); ?></blockquote>
                        <?php endif; ?>
                        <?php if ( ! empty( $sc['story_body'] ) || ! empty( $sc['story_title'] ) ) : ?>
                            <div class="apphub-s-story-card">
                                <?php if ( ! empty( $sc['story_title'] ) ) : ?>
                                    <h2><?php echo esc_html( $sc['story_title'] ); ?></h2>
                                <?php endif; ?>
                                <?php if ( ! empty( $sc['story_body'] ) ) : ?>
                                    <p><?php echo esc_html( $sc['story_body'] ); ?></p>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>
            <?php endif; ?>

            <!-- CHAPTER 03: 4-PILLAR RADIAL INFOGRAPHIC -->
            <?php if ( ! empty( $pillars ) ) : ?>
                <section class="apphub-s-section apphub-s-alt">
                    <div class="apphub-s-container">
                        <div class="apphub-s-sec-head">
                            <span class="apphub-s-sec-kicker">معماری ۴ ستون کلیدی</span>
                            <h2>چهار رکن مهندسی این اپلیکیشن و سیستم لایسنس آن</h2>
                        </div>
                        <div class="apphub-s-radial-grid">
                            <?php foreach ( array_slice( $pillars, 0, 4 ) as $idx => $pil ) : ?>
                                <div class="apphub-s-pillar-card">
                                    <div class="apphub-s-pillar-num"><?php echo esc_html( $pil['num'] ?? ( '۰' . ( $idx + 1 ) ) ); ?></div>
                                    <h3><?php echo esc_html( $pil['title'] ?? '' ); ?></h3>
                                    <p><?php echo esc_html( $pil['desc'] ?? '' ); ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <!-- CHAPTER 04: INTERACTIVE CAPABILITIES & ARCHITECTURE LAYERS -->
            <?php if ( ! empty( $layers ) ) : ?>
                <section class="apphub-s-section">
                    <div class="apphub-s-container">
                        <div class="apphub-s-sec-head">
                            <span class="apphub-s-sec-kicker">کاوشگر لایه‌های فنی و امکانات</span>
                            <h2>جزئیات عملکرد موتور، کنترل زنده و حفاظت آفلاین</h2>
                        </div>
                        <div class="apphub-s-layers-wrap">
                            <div class="apphub-s-layer-tabs">
                                <?php foreach ( $layers as $lidx => $ly ) : ?>
                                    <button type="button" class="apphub-s-layer-tab <?php echo $lidx === 0 ? 'is-active' : ''; ?>" data-layer="<?php echo (int) $lidx; ?>">
                                        <span class="apphub-s-layer-badge"><?php echo esc_html( $ly['badge'] ?? '' ); ?></span>
                                        <strong><?php echo esc_html( $ly['title'] ?? '' ); ?></strong>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                            <div class="apphub-s-layer-stages">
                                <?php foreach ( $layers as $lidx => $ly ) : ?>
                                    <div class="apphub-s-layer-stage <?php echo $lidx === 0 ? 'is-active' : ''; ?>" data-layer-stage="<?php echo (int) $lidx; ?>">
                                        <span class="apphub-s-stage-tag"><?php echo esc_html( $ly['badge'] ?? '' ); ?></span>
                                        <h3><?php echo esc_html( $ly['title'] ?? '' ); ?></h3>
                                        <p><?php echo esc_html( $ly['desc'] ?? '' ); ?></p>
                                        <?php if ( ! empty( $ly['bullets'] ) ) : ?>
                                            <ul class="apphub-s-bullets">
                                                <?php foreach ( (array) $ly['bullets'] as $bl ) : ?>
                                                    <li><?php echo esc_html( $bl ); ?></li>
                                                <?php endforeach; ?>
                                            </ul>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <!-- CHAPTER 05: PLAN COMPARISON MATRIX -->
            <?php if ( ! empty( $matrix ) && ! empty( $plan_cards ) ) : ?>
                <section class="apphub-s-section apphub-s-alt">
                    <div class="apphub-s-container">
                        <div class="apphub-s-sec-head">
                            <span class="apphub-s-sec-kicker">مقایسه پلن‌ها</span>
                            <h2>مقایسه دقیق امکانات، سقف دستگاه و شرایط VIP هر پلن</h2>
                        </div>
                        <div class="apphub-s-matrix-scroll">
                            <table class="apphub-s-matrix">
                                <thead>
                                    <tr>
                                        <th>قابلیت / مشخصه</th>
                                        <?php foreach ( $plan_cards as $pc ) : ?>
                                            <th>
                                                <div><?php echo esc_html( $pc['title'] ); ?></div>
                                                <small><?php echo esc_html( number_format( $pc['price_toman'] ) . ' تومان' ); ?></small>
                                            </th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ( $matrix as $row ) : ?>
                                        <tr>
                                            <td><strong><?php echo esc_html( $row['feature'] ?? '' ); ?></strong></td>
                                            <?php foreach ( $plan_cards as $pidx => $pc ) : ?>
                                                <td><?php echo esc_html( $row['values'][ $pidx ] ?? '—' ); ?></td>
                                            <?php endforeach; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                    <tr class="apphub-s-matrix-cta-row">
                                        <td>انتخاب سریع</td>
                                        <?php foreach ( $plan_cards as $pc ) : ?>
                                            <td>
                                                <button type="button" class="apphub-s-matrix-pick" data-vid="<?php echo (int) $pc['vid']; ?>">انتخاب این پلن</button>
                                            </td>
                                        <?php endforeach; ?>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <!-- CHAPTER 06: DISTRIBUTION CHANNELS & CRYPTO SECURITY -->
            <?php echo self::render_channels_section_only( $product_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

            <!-- CHAPTER 07: SEARCHABLE FAQ ACCORDION -->
            <?php if ( ! empty( $faqs ) ) : ?>
                <section class="apphub-s-section apphub-s-alt">
                    <div class="apphub-s-container">
                        <div class="apphub-s-sec-head">
                            <span class="apphub-s-sec-kicker">پرسش‌های متداول</span>
                            <h2>پاسخ به سوالات رایج پیش از خرید و فعال‌سازی</h2>
                        </div>
                        <div class="apphub-s-faq-search-wrap">
                            <input type="search" id="apphub-faq-search" placeholder="جستجو در سوالات متداول (مثلاً روت، فایل .lic، تمدید، کافه‌بازار...)" aria-label="جستجو در سوالات متداول">
                        </div>
                        <div class="apphub-s-faq-list">
                            <?php foreach ( $faqs as $fidx => $fq ) : ?>
                                <div class="apphub-s-faq-item <?php echo $fidx === 0 ? 'is-open' : ''; ?>">
                                    <button type="button" class="apphub-s-faq-q" aria-expanded="<?php echo $fidx === 0 ? 'true' : 'false'; ?>">
                                        <span><?php echo esc_html( $fq['q'] ?? '' ); ?></span>
                                        <span class="apphub-s-faq-icon">+</span>
                                    </button>
                                    <div class="apphub-s-faq-a">
                                        <p><?php echo esc_html( $fq['a'] ?? '' ); ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <!-- STICKY BOTTOM PURCHASE BAR -->
            <?php if ( ! empty( $sc['sticky_cta_enable'] ) ) : ?>
                <div id="apphub-s-sticky-bar" class="apphub-s-sticky-bar">
                    <div class="apphub-s-container apphub-s-sticky-inner">
                        <div>
                            <strong id="apphub-sticky-plan">—</strong>
                            <span id="apphub-sticky-price" class="apphub-s-sticky-price">—</span>
                        </div>
                        <button type="button" class="apphub-s-btn-primary apphub-s-buy-btn"><?php echo esc_html( $cta_label ); ?></button>
                    </div>
                </div>
            <?php endif; ?>

            <!-- LIGHTBOX MODAL -->
            <div id="apphub-s-lightbox" class="apphub-s-lightbox" role="dialog" aria-modal="true" aria-label="پیش‌نمایش تصویر">
                <button type="button" class="apphub-s-lb-close" aria-label="بستن">×</button>
                <img id="apphub-s-lb-img" src="" alt="">
                <p id="apphub-s-lb-caption"></p>
            </div>
        </div>
        <?php
    }
}
