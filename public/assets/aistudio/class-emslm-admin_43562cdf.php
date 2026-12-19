<?php
/**
 * Modern RTL 9-Tab WordPress Admin Studio for EMSLM:
 *   1. dashboard     — KPI Bento Cards, Drift/Heartbeat/Expiry Alerts, AIOS & Backup Health
 *   2. licenses      — Issue 5 Tiers + Trial, EPIC-INST-V1, EPIC-MOD-V1, Transfer + Reset Quota (0/2), Revoke
 *   3. offline_crl   — Offline req.json -> signed .lic downloader + Signed EPIC-CRL-V1 manager
 *   4. products      — Specialized WooCommerce + CPT + Elementor Pro Products with TRUE Bidirectional Editor!
 *   5. customers     — Enterprise CRM Customers & contract notes
 *   6. releases      — Release & Update Center (JSON Payload Importer, SHA-256, androidRebuildRequired, Jalali Changelog)
 *   7. backups       — Full JSON+SQL Backup (Optional AES-256-GCM), WP-Cron Scheduler, Verify & Selective Restore
 *   8. audit_export  — Immutable Audit Log & Real .xlsx Excel Exports
 *   9. settings_help — Ed25519 Keypair & Self-Test, 1-Click wp_elm_* Migration Wizard, AIOS Live Self-Test & Built-in Help
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class EMSLM_Admin {

    const PAGE_SLUG = 'emslm-studio';

    public static function init() {
        add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
        add_action( 'admin_init', array( __CLASS__, 'handle_actions_and_downloads' ) );
    }

    public static function register_menu() {
        add_menu_page(
            'مدیریت لایسنس سیستم اپیک',
            'لایسنس اپیک (EMSLM)',
            'manage_options',
            self::PAGE_SLUG,
            array( __CLASS__, 'render_page' ),
            'dashicons-shield-alt',
            26
        );
        add_submenu_page(
            self::PAGE_SLUG,
            'استودیو لایسنس اپیک',
            'پیشخوان لایسنس',
            'manage_options',
            self::PAGE_SLUG,
            array( __CLASS__, 'render_page' )
        );
    }

    public static function enqueue_assets( $hook ) {
        if ( strpos( (string) $hook, self::PAGE_SLUG ) === false ) {
            return;
        }
        wp_enqueue_style( 'emslm-admin', EMSLM_PLUGIN_URL . 'assets/admin.css', array(), EMSLM_VERSION );
        wp_enqueue_script( 'emslm-admin', EMSLM_PLUGIN_URL . 'assets/admin.js', array(), EMSLM_VERSION, true );
        wp_localize_script( 'emslm-admin', 'EMSLM_TIERS', EMSLM_Manifest::get_tiers() );
    }

    private static function redirect_with_notice( $tab, $type, $message, $extra = array() ) {
        set_transient( 'emslm_admin_notice_' . get_current_user_id(), array( 'type' => $type, 'msg' => $message ), 45 );
        $url = add_query_arg( array_merge( array( 'page' => self::PAGE_SLUG, 'tab' => $tab ), $extra ), admin_url( 'admin.php' ) );
        wp_safe_redirect( $url );
        exit;
    }

    /* ---------------------------------------------------------------------
     * POST Actions & Direct File Downloads (All Nonce + Capability Protected)
     * ------------------------------------------------------------------- */

    public static function handle_actions_and_downloads() {
        if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
            return;
        }

        // Direct GET Downloads (XLSX, .lic, CRL, Backup file)
        if ( isset( $_GET['emslm_download'] ) && isset( $_GET['_wpnonce'] ) ) {
            $dl = sanitize_key( wp_unslash( $_GET['emslm_download'] ) );
            if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'emslm_dl_' . $dl ) ) {
                wp_die( 'توکن امنیتی نامعتبر است.' );
            }
            self::handle_download( $dl );
            exit;
        }

        if ( $_SERVER['REQUEST_METHOD'] !== 'POST' || empty( $_POST['emslm_action'] ) ) {
            return;
        }
        $action = sanitize_key( wp_unslash( $_POST['emslm_action'] ) );
        if ( empty( $_POST['emslm_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['emslm_nonce'] ) ), 'emslm_act_' . $action ) ) {
            wp_die( 'درخواست فاقد امضای امنیتی معتبر (Nonce) است.' );
        }

        global $wpdb;

        switch ( $action ) {
            case 'issue_license':
                $res = EMSLM_Enterprise::create_license( array(
                    'customer_id'           => (int) ( $_POST['customer_id'] ?? 0 ),
                    'tier'                  => sanitize_key( wp_unslash( $_POST['tier'] ?? 'engineering' ) ),
                    'max_users'             => (int) ( $_POST['max_users'] ?? 1000 ),
                    'duration_days'         => (int) ( $_POST['duration_days'] ?? 365 ),
                    'offline_grace_days'    => (int) ( $_POST['offline_grace_days'] ?? 10 ),
                    'is_trial'              => ! empty( $_POST['is_trial'] ),
                    'modules'               => isset( $_POST['modules'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['modules'] ) ) : array(),
                    'consolidated_from_ids' => isset( $_POST['consolidated_from_ids'] ) ? array_map( 'intval', (array) wp_unslash( $_POST['consolidated_from_ids'] ) ) : array(),
                    'notes'                 => sanitize_textarea_field( wp_unslash( $_POST['notes'] ?? '' ) ),
                ) );
                if ( is_wp_error( $res ) ) {
                    self::redirect_with_notice( 'licenses', 'error', $res->get_error_message() );
                }
                self::redirect_with_notice( 'licenses', 'success', 'لایسنس سازمانی ' . $res['license_key'] . ' (سریال: ' . $res['serial'] . ') با امضای Ed25519 صادر شد.' );
                break;

            case 'deactivate_superseded_licenses':
                $res = EMSLM_Enterprise::deactivate_superseded_licenses( (int) ( $_POST['license_id'] ?? 0 ) );
                if ( is_wp_error( $res ) ) {
                    self::redirect_with_notice( 'licenses', 'error', $res->get_error_message() );
                }
                self::redirect_with_notice( 'licenses', 'success', sprintf( 'پس از تایید فعال‌سازی لایسنس یکپارچه %s در سوپرادمین، %d لایسنس قبلی (%s) غیرفعال و در CRL ثبت شد.', $res['replacement_serial'], $res['deactivated_count'], implode( '، ', $res['deactivated_serials'] ) ) );
                break;

            case 'issue_install_token':
                $res = EMSLM_Enterprise::create_install_token( array(
                    'customer_id' => (int) ( $_POST['customer_id'] ?? 0 ),
                    'tier'        => sanitize_key( wp_unslash( $_POST['tier'] ?? 'engineering' ) ),
                    'max_users'   => (int) ( $_POST['max_users'] ?? 1000 ),
                    'ttl_hours'   => (int) ( $_POST['ttl_hours'] ?? 72 ),
                ) );
                if ( is_wp_error( $res ) ) {
                    self::redirect_with_notice( 'licenses', 'error', $res->get_error_message() );
                }
                self::redirect_with_notice( 'licenses', 'success', 'توکن پیش‌نصب ' . $res['token_id'] . ' با موفقیت صادر شد.' );
                break;

            case 'renew_install_token':
                $res = EMSLM_Enterprise::renew_install_token( (int) ( $_POST['token_row_id'] ?? 0 ), 72, 0 );
                if ( is_wp_error( $res ) ) {
                    self::redirect_with_notice( 'licenses', 'error', $res->get_error_message() );
                }
                self::redirect_with_notice( 'licenses', 'success', 'توکن پیش‌نصب ' . $res['token_id'] . ' به مدت ۷۲ ساعت تمدید شد.' );
                break;

            case 'issue_addon_grant':
                $res = EMSLM_Enterprise::create_addon_grant( array(
                    'customer_id'   => (int) ( $_POST['customer_id'] ?? 0 ),
                    'license_id'    => (int) ( $_POST['license_id'] ?? 0 ),
                    'modules'       => isset( $_POST['modules'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['modules'] ) ) : array(),
                    'duration_days' => (int) ( $_POST['duration_days'] ?? 365 ),
                ) );
                if ( is_wp_error( $res ) ) {
                    self::redirect_with_notice( 'licenses', 'error', $res->get_error_message() );
                }
                self::redirect_with_notice( 'licenses', 'success', 'توکن ماژول افزایشی ' . $res['grant_id'] . ' صادر و با لایسنس مادر همگام شد.' );
                break;

            case 'approve_transfer':
                $res = EMSLM_Enterprise::execute_hardware_transfer( (int) ( $_POST['license_id'] ?? 0 ), 'تایید دستی توسط مدیر در پیشخوان' );
                if ( is_wp_error( $res ) ) {
                    self::redirect_with_notice( 'licenses', 'error', $res->get_error_message() );
                }
                self::redirect_with_notice( 'licenses', 'success', 'انتقال سخت‌افزار لایسنس ' . $res['serial'] . ' انجام شد (شمارنده: ' . $res['transfer_count'] . ' از ' . $res['max_transfers'] . ').' );
                break;

            case 'reset_transfer_quota':
                $res = EMSLM_Enterprise::reset_transfer_quota( (int) ( $_POST['license_id'] ?? 0 ), 2 );
                if ( is_wp_error( $res ) ) {
                    self::redirect_with_notice( 'licenses', 'error', $res->get_error_message() );
                }
                self::redirect_with_notice( 'licenses', 'success', 'شمارنده انتقال سخت‌افزار لایسنس ' . $res['serial'] . ' با موفقیت به ۰ از ۲ بازنشانی شد.' );
                break;

            case 'revoke_license':
                $res = EMSLM_Enterprise::revoke_license( (int) ( $_POST['license_id'] ?? 0 ), sanitize_text_field( wp_unslash( $_POST['reason'] ?? 'revoked_by_admin' ) ) );
                if ( is_wp_error( $res ) ) {
                    self::redirect_with_notice( 'licenses', 'error', $res->get_error_message() );
                }
                self::redirect_with_notice( 'licenses', 'success', 'لایسنس ابطال و در فهرست امضاشده CRL ثبت گردید.' );
                break;

            case 'sc_create_tunnel':
                $ret_tab = sanitize_key( (string) wp_unslash( $_POST['return_tab'] ?? 'smartconnect' ) );
                $tun = EMSLM_SmartConnect::create_or_extend_tunnel( array(
                    'label'             => sanitize_text_field( wp_unslash( $_POST['label'] ?? 'دروازه هوشمند سازمانی' ) ),
                    'app_kind'          => sanitize_key( wp_unslash( $_POST['app_kind'] ?? 'epic' ) ),
                    'license_id'        => (int) ( $_POST['license_id'] ?? 0 ),
                    'customer_id'       => (int) ( $_POST['customer_id'] ?? 0 ),
                    'plan_slug'         => sanitize_key( wp_unslash( $_POST['plan_slug'] ?? 'org_monthly' ) ),
                    'routing_mode'      => sanitize_key( wp_unslash( $_POST['routing_mode'] ?? '' ) ),
                    'internal_port'     => (int) ( $_POST['internal_port'] ?? 8443 ),
                    'poll_interval_sec' => (int) ( $_POST['poll_interval_sec'] ?? 10 ),
                    'iran_only_geo'     => ! empty( $_POST['iran_only_geo'] ) ? 1 : 0,
                ) );
                self::redirect_with_notice( $ret_tab, 'success', 'دروازه اتصال هوشمند ' . $tun['tunnel_uid'] . ' با آدرس /' . $tun['slug'] . '/ صادر شد.' );
                break;

            case 'sc_set_routing_mode':
                global $wpdb;
                $tid = (int) ( $_POST['tunnel_id'] ?? 0 );
                $rm  = sanitize_key( wp_unslash( $_POST['routing_mode'] ?? 'reverse_proxy' ) );
                if ( in_array( $rm, EMSLM_SmartConnect::get_allowed_routing_modes(), true ) && $tid > 0 ) {
                    $wpdb->update( EMSLM_DB::table( 'smartconnect_tunnels' ), array( 'routing_mode' => $rm, 'updated_at' => current_time( 'mysql' ) ), array( 'id' => $tid ) );
                    EMSLM_SmartConnect::log_event( $tid, 'ROUTING_MODE_CHANGED', 'info', EMSLM_SmartConnect::detect_client_ip(), 'تغییر حالت مسیریابی توسط مدیر سایت به ' . $rm );
                }
                self::redirect_with_notice( 'smartconnect', 'success', 'حالت مسیریابی دروازه به ' . EMSLM_SmartConnect::get_routing_mode_label( $rm ) . ' تغییر یافت.' );
                break;

            case 'sc_health_check':
                $res = EMSLM_SmartConnect::run_health_check( (int) ( $_POST['tunnel_id'] ?? 0 ) );
                self::redirect_with_notice( 'smartconnect', ! empty( $res['ok'] ) ? 'success' : 'error', ! empty( $res['ok'] ) ? 'تست سلامت دوطرفه با موفقیت تایید شد (پینگ ' . (int) ( $res['latency_ms'] ?? 0 ) . 'ms).' : ( 'هشدار تست سلامت: ' . ( $res['checks']['port_tls']['detail'] ?? ( $res['checks']['ip_cgnat']['detail'] ?? 'خطا' ) ) ) );
                break;

            case 'sc_rotate_secret':
                EMSLM_SmartConnect::rotate_secret( (int) ( $_POST['tunnel_id'] ?? 0 ) );
                self::redirect_with_notice( 'smartconnect', 'success', 'کلید محرمانه HMAC-SHA256 با موفقیت چرخش داده شد.' );
                break;

            case 'sc_toggle_status':
                $st = sanitize_key( wp_unslash( $_POST['target_status'] ?? 'killed' ) );
                EMSLM_SmartConnect::set_status( (int) ( $_POST['tunnel_id'] ?? 0 ), $st, 'تغییر توسط مدیر سایت' );
                self::redirect_with_notice( 'smartconnect', 'success', 'وضعیت دروازه به ' . $st . ' تغییر یافت.' );
                break;

            case 'sc_toggle_iran_geo':
                global $wpdb;
                $tid = (int) ( $_POST['tunnel_id'] ?? 0 );
                $cur = EMSLM_SmartConnect::get_tunnel_by_id( $tid );
                if ( $cur ) {
                    $next = ( (int) $cur['iran_only_geo'] === 1 ) ? 0 : 1;
                    $wpdb->update( EMSLM_DB::table( 'smartconnect_tunnels' ), array( 'iran_only_geo' => $next, 'updated_at' => current_time( 'mysql' ) ), array( 'id' => $tid ) );
                }
                self::redirect_with_notice( 'smartconnect', 'success', 'تنظیم محدودیت جغرافیایی آی‌پی ایران به‌روزرسانی شد.' );
                break;

            case 'sc_extend_days':
                EMSLM_SmartConnect::create_or_extend_tunnel( array(
                    'tunnel_id' => (int) ( $_POST['tunnel_id'] ?? 0 ),
                    'days'      => max( 1, (int) ( $_POST['days'] ?? 30 ) ),
                ) );
                self::redirect_with_notice( 'smartconnect', 'success', 'مدت اشتراک دروازه تمدید شد.' );
                break;

            case 'sc_provision_wc':
                $st = EMSLM_SmartConnect_UI::ensure_wc_products_and_page();
                self::redirect_with_notice( 'smartconnect', 'success', sprintf( 'همگام‌سازی انجام شد: %d محصول اشتراکی ووکامرس آماده و برگه مارکتینگ (#%d) منتشر شد.', (int) $st['products'], (int) $st['page_id'] ) );
                break;

            case 'sign_offline_req':
                $raw_json = '';
                if ( ! empty( $_FILES['req_file']['tmp_name'] ) && is_uploaded_file( $_FILES['req_file']['tmp_name'] ) ) {
                    $raw_json = (string) file_get_contents( $_FILES['req_file']['tmp_name'] );
                } else {
                    $raw_json = (string) wp_unslash( $_POST['req_json'] ?? '' );
                }
                $res = EMSLM_Enterprise::sign_offline_request( $raw_json, array(
                    'customer_id'   => (int) ( $_POST['customer_id'] ?? 0 ),
                    'tier'          => sanitize_key( wp_unslash( $_POST['tier'] ?? 'engineering' ) ),
                    'max_users'     => (int) ( $_POST['max_users'] ?? 1000 ),
                    'duration_days' => (int) ( $_POST['duration_days'] ?? 365 ),
                    'modules'       => isset( $_POST['modules'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['modules'] ) ) : array(),
                ) );
                if ( is_wp_error( $res ) ) {
                    self::redirect_with_notice( 'offline_crl', 'error', $res->get_error_message() );
                }
                self::redirect_with_notice( 'offline_crl', 'success', 'فایل لایسنس آفلاین برای سریال ' . $res['serial'] . ' امضا شد! از جدول زیر فایل .lic را دانلود کنید.' );
                break;

            case 'provision_products':
                $force_copy = ! empty( $_POST['force_copy'] );
                $with_var   = ! empty( $_POST['also_variable'] );
                $force_tpl  = ! empty( $_POST['force_templates'] );
                $stats      = EMSLM_Catalog::provision_or_sync_all_products( $force_copy, $with_var );
                $tpl_stats  = EMSLM_Templates::ensure_all_templates_and_pages( $force_tpl );
                self::redirect_with_notice( 'products', 'success', sprintf( 'همگام‌سازی کامل محصولات، تصاویر ۱۱گانه و قالب‌های المنتور انجام شد: ووکامرس جدید=%d | بروزرسانی=%d | کاتالوگ CPT=%d | قالب محصول=#%d | برگه مدیرعامل=#%d', $stats['created_wc'], $stats['updated_wc'], $stats['created_catalog'] + $stats['updated_catalog'], (int) ( $tpl_stats['product_template_id'] ?? 0 ), (int) ( $tpl_stats['executive_page_id'] ?? 0 ) ) );
                break;

            case 'sync_templates_and_brand':
                update_option( 'emslm_brand_logo_url', esc_url_raw( trim( (string) wp_unslash( $_POST['brand_logo_url'] ?? '' ) ) ) );
                $p_clr = sanitize_hex_color( (string) wp_unslash( $_POST['brand_primary_color'] ?? '#0F294A' ) );
                $a_clr = sanitize_hex_color( (string) wp_unslash( $_POST['brand_accent_color'] ?? '#F97316' ) );
                if ( $p_clr ) {
                    update_option( 'emslm_brand_primary_color', $p_clr );
                }
                if ( $a_clr ) {
                    update_option( 'emslm_brand_accent_color', $a_clr );
                }
                update_option( 'emslm_consult_whatsapp', esc_url_raw( trim( (string) wp_unslash( $_POST['consult_whatsapp'] ?? '' ) ) ) );
                update_option( 'emslm_consult_phone', sanitize_text_field( (string) wp_unslash( $_POST['consult_phone'] ?? '' ) ) );
                update_option( 'emslm_consult_cta_text', sanitize_text_field( (string) wp_unslash( $_POST['consult_cta_text'] ?? '' ) ) );
                update_option( EMSLM_Templates::OPT_ENABLE_OVERRIDE, ! empty( $_POST['enable_custom_product_template'] ) ? '1' : '0' );
                $reset_el = ! empty( $_POST['reset_elementor_layout'] );
                $res      = EMSLM_Templates::ensure_all_templates_and_pages( $reset_el );
                self::redirect_with_notice( 'products', 'success', sprintf( 'تنظیمات برندینگ، لوگو و قالب‌های المنتور ذخیره شد (قالب محصول: #%d | برگه مدیرعامل: #%d).', (int) ( $res['product_template_id'] ?? 0 ), (int) ( $res['executive_page_id'] ?? 0 ) ) );
                break;

            case 'save_product_item':
                $pid = (int) ( $_POST['post_id'] ?? 0 );
                if ( $pid <= 0 ) {
                    self::redirect_with_notice( 'products', 'error', 'شناسه محصول نامعتبر است.' );
                }
                $g = function ( $k, $def = '' ) {
                    return isset( $_POST[ $k ] ) ? wp_unslash( $_POST[ $k ] ) : $def;
                };
                EMSLM_Catalog::save_and_sync_bidirectional( $pid, array(
                    'title'              => $g( 'title' ),
                    'price'              => $g( 'price' ),
                    'sale_price'         => $g( 'sale_price' ),
                    'kind'               => $g( 'kind' ),
                    'slug'               => $g( 'slug' ),
                    'version'            => $g( 'version', EMSLM_VERSION ),
                    'subtitle'           => $g( 'subtitle' ),
                    'badge_text'         => $g( 'badge_text' ),
                    'accent_color'       => $g( 'accent_color', '#0F294A' ),
                    'max_users'          => (int) $g( 'max_users', 0 ),
                    'duration_days'      => (int) $g( 'duration_days', 365 ),
                    'offline_grace'      => (int) $g( 'offline_grace', 10 ),
                    'max_transfers'      => (int) $g( 'max_transfers', 2 ),
                    'token_ttl'          => (int) $g( 'token_ttl', 72 ),
                    'included_modules'   => $g( 'included_modules' ),
                    'target_audience'    => $g( 'target_audience' ),
                    'plain_highlights'   => $g( 'plain_highlights' ),
                    'hardware_summary'   => $g( 'hardware_summary' ),
                    'support_sla'        => $g( 'support_sla' ),
                    'delivery_summary'   => $g( 'delivery_summary' ),
                    'changelog_summary'  => $g( 'changelog_summary' ),
                    'cta_label'          => $g( 'cta_label' ),
                    'hero_eyebrow'       => $g( 'hero_eyebrow' ),
                    'hero_headline'      => $g( 'hero_headline' ),
                    'hero_subheadline'   => $g( 'hero_subheadline' ),
                    'en_tagline'         => $g( 'en_tagline' ),
                    'editorial_quote'    => $g( 'editorial_quote' ),
                    'editorial_story'    => $g( 'editorial_story' ),
                    'schematic_title'    => $g( 'schematic_title' ),
                    'schematic_subtitle' => $g( 'schematic_subtitle' ),
                    'schematic_caption'  => $g( 'schematic_caption' ),
                    'faqs_lines'         => $g( 'faqs_lines' ),
                    'sticky_bar_enabled' => ! empty( $_POST['sticky_bar_enabled'] ) ? '1' : '0',
                    'auto_sync_copy'     => ! empty( $_POST['auto_sync_copy'] ),
                ), ! empty( $_POST['regen_plain_copy'] ) );
                self::redirect_with_notice( 'products', 'success', 'تغییرات محصول، فیلدهای نمایشگاهی و پرسش‌های متداول ذخیره و به‌صورت ۳طرفه در افزونه، ووکامرس و المنتور همگام‌سازی شد.' );
                break;

            case 'update_lead_status':
                $lid = (int) ( $_POST['lead_id'] ?? 0 );
                $st  = sanitize_key( (string) wp_unslash( $_POST['lead_status'] ?? 'new' ) );
                if ( $lid > 0 ) {
                    EMSLM_DB::update_lead_status( $lid, $st );
                }
                self::redirect_with_notice( 'customers', 'success', 'وضعیت درخواست مشاوره / دمو به‌روزرسانی شد.' );
                break;

            case 'save_customer':
                $saved_cid = EMSLM_Enterprise::upsert_customer( array(
                    'id'                 => (int) ( $_POST['customer_id'] ?? 0 ),
                    'wp_user_id'         => (int) ( $_POST['wp_user_id'] ?? 0 ),
                    'full_name'          => sanitize_text_field( wp_unslash( $_POST['full_name'] ?? '' ) ),
                    'company_name'       => sanitize_text_field( wp_unslash( $_POST['company_name'] ?? '' ) ),
                    'email'              => sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ),
                    'mobile'             => sanitize_text_field( wp_unslash( $_POST['mobile'] ?? '' ) ),
                    'city'               => sanitize_text_field( wp_unslash( $_POST['city'] ?? '' ) ),
                    'contract_code'      => sanitize_text_field( wp_unslash( $_POST['contract_code'] ?? '' ) ),
                    'notes'              => sanitize_textarea_field( wp_unslash( $_POST['notes'] ?? '' ) ),
                ) );
                $redirect_extra = ! empty( $_POST['return_to_view'] ) && $saved_cid > 0 ? array( 'view_customer' => $saved_cid ) : array();
                self::redirect_with_notice( 'customers', 'success', 'پرونده مشتری سازمانی ذخیره شد.', $redirect_extra );
                break;

            case 'update_license_inline':
                $lid   = (int) ( $_POST['license_id'] ?? 0 );
                $cid   = (int) ( $_POST['view_customer'] ?? 0 );
                $rtab  = $cid > 0 ? 'customers' : 'licenses';
                $extra = $cid > 0 ? array( 'view_customer' => $cid ) : array();
                $res   = EMSLM_Enterprise::update_license_details( $lid, array(
                    'tier'               => sanitize_key( wp_unslash( $_POST['tier'] ?? 'engineering' ) ),
                    'max_users'          => (int) ( $_POST['max_users'] ?? 100 ),
                    'status'             => sanitize_key( wp_unslash( $_POST['status'] ?? 'active' ) ),
                    'offline_grace_days' => (int) ( $_POST['offline_grace_days'] ?? 10 ),
                    'max_transfers'      => (int) ( $_POST['max_transfers'] ?? 2 ),
                    'expires_at'         => sanitize_text_field( wp_unslash( $_POST['expires_at'] ?? '' ) ),
                    'modules'            => isset( $_POST['modules'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['modules'] ) ) : array(),
                    'notes'              => sanitize_textarea_field( wp_unslash( $_POST['notes'] ?? '' ) ),
                ) );
                if ( is_wp_error( $res ) ) {
                    self::redirect_with_notice( $rtab, 'error', $res->get_error_message(), $extra );
                }
                self::redirect_with_notice( $rtab, 'success', 'لایسنس ' . $res['serial'] . ' ویرایش و مجدداً با Ed25519 امضا شد.', $extra );
                break;

            case 'revoke_addon_grant_inline':
                $gid   = (int) ( $_POST['grant_row_id'] ?? 0 );
                $cid   = (int) ( $_POST['view_customer'] ?? 0 );
                $rtab  = $cid > 0 ? 'customers' : 'licenses';
                $extra = $cid > 0 ? array( 'view_customer' => $cid ) : array();
                $res   = EMSLM_Enterprise::revoke_addon_grant( $gid );
                if ( is_wp_error( $res ) ) {
                    self::redirect_with_notice( $rtab, 'error', $res->get_error_message(), $extra );
                }
                self::redirect_with_notice( $rtab, 'success', 'ماژول افزایشی ابطال و از لایسنس مادر همگام‌سازی شد.', $extra );
                break;

            case 'crm_issue_license':
                $cid = (int) ( $_POST['customer_id'] ?? 0 );
                $res = EMSLM_Enterprise::create_license( array(
                    'customer_id'        => $cid,
                    'tier'               => sanitize_key( wp_unslash( $_POST['tier'] ?? 'engineering' ) ),
                    'max_users'          => (int) ( $_POST['max_users'] ?? 300 ),
                    'duration_days'      => (int) ( $_POST['duration_days'] ?? 365 ),
                    'offline_grace_days' => (int) ( $_POST['offline_grace_days'] ?? 10 ),
                    'modules'            => isset( $_POST['modules'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['modules'] ) ) : array(),
                    'notes'              => sanitize_textarea_field( wp_unslash( $_POST['notes'] ?? 'صدور مستقیم از پرونده CRM مشتری' ) ),
                ) );
                if ( is_wp_error( $res ) ) {
                    self::redirect_with_notice( 'customers', 'error', $res->get_error_message(), array( 'view_customer' => $cid ) );
                }
                self::redirect_with_notice( 'customers', 'success', 'لایسنس جدید ' . $res['license_key'] . ' برای این مشتری صادر شد.', array( 'view_customer' => $cid ) );
                break;

            case 'crm_issue_addon':
                $cid = (int) ( $_POST['customer_id'] ?? 0 );
                $res = EMSLM_Enterprise::create_addon_grant( array(
                    'customer_id'   => $cid,
                    'license_id'    => (int) ( $_POST['license_id'] ?? 0 ),
                    'modules'       => isset( $_POST['modules'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['modules'] ) ) : array(),
                    'duration_days' => (int) ( $_POST['duration_days'] ?? 365 ),
                ) );
                if ( is_wp_error( $res ) ) {
                    self::redirect_with_notice( 'customers', 'error', $res->get_error_message(), array( 'view_customer' => $cid ) );
                }
                self::redirect_with_notice( 'customers', 'success', 'ماژول افزایشی ' . $res['grant_id'] . ' صادر و به پرونده مشتری افزوده شد.', array( 'view_customer' => $cid ) );
                break;

            case 'save_wc_fulfillment_settings':
                $trig = sanitize_key( (string) wp_unslash( $_POST['wc_fulfillment_trigger'] ?? 'both' ) );
                if ( ! in_array( $trig, array( 'processing', 'completed', 'both' ), true ) ) {
                    $trig = 'both';
                }
                update_option( 'emslm_wc_fulfillment_trigger', $trig );
                update_option( 'emslm_wc_auto_ess_ticket', ! empty( $_POST['wc_auto_ess_ticket'] ) ? 1 : 0 );
                update_option( 'emslm_wc_auto_telegram', ! empty( $_POST['wc_auto_telegram'] ) ? 1 : 0 );
                update_option( 'emslm_wc_auto_sms_alert', ! empty( $_POST['wc_auto_sms_alert'] ) ? 1 : 0 );
                self::redirect_with_notice( 'settings_help', 'success', 'تنظیمات تحویل خودکار ووکامرس و اتصال به ESS ذخیره شد.' );
                break;

            case 'import_release_json':
                $raw = '';
                if ( ! empty( $_FILES['release_json_file']['tmp_name'] ) && is_uploaded_file( $_FILES['release_json_file']['tmp_name'] ) ) {
                    $raw = (string) file_get_contents( $_FILES['release_json_file']['tmp_name'] );
                } else {
                    $raw = (string) wp_unslash( $_POST['release_json_text'] ?? '' );
                }
                $dec = json_decode( $raw, true );
                if ( ! is_array( $dec ) ) {
                    self::redirect_with_notice( 'releases', 'error', 'ساختار JSON معتبر نیست.' );
                }
                $res = EMSLM_DB::import_release_payload( $dec, 'admin_upload' );
                if ( is_wp_error( $res ) ) {
                    self::redirect_with_notice( 'releases', 'error', $res->get_error_message() );
                }
                self::redirect_with_notice( 'releases', 'success', 'انتشار نسخه v' . sanitize_text_field( $dec['version'] ) . ' در مرکز انتشار ثبت و برای سرورهای اپیک فعال شد.' );
                break;

            case 'create_backup':
                $encrypt = ! empty( $_POST['encrypt_backup'] );
                $res     = EMSLM_Backup::create_backup( array(
                    'include_keys' => ! empty( $_POST['include_keys'] ),
                    'encrypt'      => $encrypt,
                    'password'     => $encrypt ? (string) wp_unslash( $_POST['backup_password'] ?? '' ) : '',
                    'notes'        => sanitize_text_field( wp_unslash( $_POST['backup_notes'] ?? '' ) ),
                    'trigger'      => 'manual',
                ) );
                if ( is_wp_error( $res ) ) {
                    self::redirect_with_notice( 'backups', 'error', $res->get_error_message() );
                }
                self::redirect_with_notice( 'backups', 'success', 'بکاپ کامل ' . $res['filename'] . ' ایجاد شد (SHA-256: ' . substr( $res['sha256'], 0, 16 ) . '...).' );
                break;

            case 'save_backup_schedule':
                update_option( 'emslm_backup_cron_enabled', ! empty( $_POST['cron_enabled'] ) ? 1 : 0 );
                update_option( 'emslm_backup_cron_freq', sanitize_key( wp_unslash( $_POST['cron_freq'] ?? 'daily' ) ) );
                update_option( 'emslm_backup_retention_count', max( 3, (int) ( $_POST['retention_count'] ?? 14 ) ) );
                EMSLM_Backup::ensure_cron_scheduled();
                self::redirect_with_notice( 'backups', 'success', 'تنظیمات زمان‌بند خودکار بکاپ WP-Cron ذخیره شد.' );
                break;

            case 'restore_backup':
                $raw = '';
                if ( ! empty( $_FILES['restore_file']['tmp_name'] ) && is_uploaded_file( $_FILES['restore_file']['tmp_name'] ) ) {
                    $raw = (string) file_get_contents( $_FILES['restore_file']['tmp_name'] );
                } elseif ( ! empty( $_POST['backup_id'] ) ) {
                    $t_bk = EMSLM_DB::table( 'backups' );
                    $bk   = $wpdb->get_row( $wpdb->prepare( "SELECT file_path FROM {$t_bk} WHERE id = %d", (int) $_POST['backup_id'] ), ARRAY_A );
                    if ( $bk && file_exists( $bk['file_path'] ) ) {
                        $raw = (string) file_get_contents( $bk['file_path'] );
                    }
                }
                if ( $raw === '' ) {
                    self::redirect_with_notice( 'backups', 'error', 'فایل بکاپ انتخاب نشده است.' );
                }
                $res = EMSLM_Backup::restore_backup( $raw, (string) wp_unslash( $_POST['restore_password'] ?? '' ), ! empty( $_POST['restore_keys'] ) );
                if ( is_wp_error( $res ) ) {
                    self::redirect_with_notice( 'backups', 'error', $res->get_error_message() );
                }
                self::redirect_with_notice( 'backups', 'success', 'بازیابی بکاپ با تایید SHA-256 انجام شد! اسنپ‌شات ایمنی پیش‌ازبازیابی: ' . ( $res['safety_backup'] ?? 'ثبت شد' ) );
                break;

            case 'import_or_generate_key':
                $raw_key = trim( (string) wp_unslash( $_POST['secret_key_input'] ?? '' ) );
                if ( $raw_key !== '' ) {
                    $kp = EMSLM_Crypto::parse_secret_key( $raw_key );
                } else {
                    $kp = EMSLM_Crypto::generate_keypair();
                }
                if ( is_wp_error( $kp ) ) {
                    self::redirect_with_notice( 'settings_help', 'error', $kp->get_error_message() );
                }
                EMSLM_DB::save_active_key( $kp['public_b64'], $kp['public_hex'], $kp['private_b64'], sanitize_text_field( wp_unslash( $_POST['key_label'] ?? '' ) ), $raw_key !== '' ? 'manual_import' : 'generated' );
                self::redirect_with_notice( 'settings_help', 'success', 'جفت‌کلید Ed25519 ذخیره شد. کلید عمومی Hex: ' . $kp['public_hex'] );
                break;

            case 'migrate_from_elm':
                $stats = EMSLM_DB::migrate_from_legacy_elm( ! empty( $_POST['import_key'] ) );
                self::redirect_with_notice( 'settings_help', 'success', sprintf( 'مهاجرت غیرتخریبی انجام شد: کلید=%s | مشتریان=%d | لایسنس=%d | توکن پیش‌نصب=%d | افزونه=%d | CRL=%d', $stats['key_imported'] ? 'منتقل شد' : 'خیر', $stats['customers'], $stats['licenses'], $stats['install_tokens'], $stats['addon_grants'], $stats['crl'] ) );
                break;

            case 'install_aios_mu':
                $res = EMSLM_AIOS_Compat::ensure_mu_bridge();
                if ( is_wp_error( $res ) ) {
                    self::redirect_with_notice( 'settings_help', 'error', $res->get_error_message() );
                }
                self::redirect_with_notice( 'settings_help', 'success', 'فایل MU-Plugin سپر سازگاری AIOS (emslm-aios-rest-bridge.php) با موفقیت نصب/به‌روزرسانی شد.' );
                break;

            case 'save_compat_settings':
                update_option( 'emslm_enable_elm_compat_routes', ! empty( $_POST['enable_elm_compat'] ) ? 1 : 0 );
                flush_rewrite_rules();
                self::redirect_with_notice( 'settings_help', 'success', 'تنظیمات مسیرهای REST API ذخیره شد.' );
                break;

            case 'run_aios_diagnostic':
                $diag = EMSLM_AIOS_Compat::run_live_diagnostic();
                set_transient( 'emslm_aios_self_test_cache', $diag, 600 );
                self::redirect_with_notice( 'settings_help', 'info', 'تست زنده عبور از فایروال AIOS اجرا شد؛ نتایج ۳ لایه ارتباطی را در زیر ببینید.' );
                break;
        }
    }

    private static function handle_download( $dl ) {
        global $wpdb;
        if ( $dl === 'xlsx_licenses' ) {
            $t_lic  = EMSLM_DB::table( 'licenses' );
            $t_cust = EMSLM_DB::table( 'customers' );
            $rows   = $wpdb->get_results( "SELECT l.*, c.full_name, c.company_name FROM {$t_lic} l LEFT JOIN {$t_cust} c ON l.customer_id = c.id ORDER BY l.id DESC", ARRAY_A );
            $out    = array();
            foreach ( $rows as $r ) {
                $out[] = array(
                    $r['serial'], $r['license_key'], $r['company_name'] ?: $r['full_name'], $r['tier'],
                    $r['max_users'], $r['active_users'], $r['status'], $r['activation_mode'],
                    $r['transfer_count'] . '/' . ( $r['max_transfers'] ?: 2 ),
                    EMSLM_Calendar::format_dual( $r['issued_at'], false ),
                    ! empty( $r['expires_at'] ) ? EMSLM_Calendar::format_dual( $r['expires_at'], false ) : 'دائمی',
                    ! empty( $r['last_heartbeat_at'] ) ? EMSLM_Calendar::format_dual( $r['last_heartbeat_at'] ) : '—',
                );
            }
            EMSLM_XLSX::stream_xlsx( 'emslm-licenses-' . gmdate( 'Ymd' ) . '.xlsx', 'لایسنس‌های اپیک', array( 'سریال', 'کلید تجاری', 'سازمان/مشتری', 'پله', 'سقف کاربر', 'کاربر فعال', 'وضعیت', 'حالت', 'انتقال سخت‌افزار', 'تاریخ صدور', 'انقضا', 'آخرین پالس' ), $out );
        } elseif ( $dl === 'xlsx_customers' ) {
            $t_cust = EMSLM_DB::table( 'customers' );
            $rows   = $wpdb->get_results( "SELECT * FROM {$t_cust} ORDER BY id DESC", ARRAY_A );
            $out    = array();
            foreach ( $rows as $r ) {
                $out[] = array( $r['id'], $r['full_name'], $r['company_name'], $r['mobile'], $r['email'], $r['city'], $r['contract_code'], EMSLM_Calendar::format_dual( $r['created_at'], false ) );
            }
            EMSLM_XLSX::stream_xlsx( 'emslm-customers-' . gmdate( 'Ymd' ) . '.xlsx', 'مشتریان سازمانی', array( 'شناسه', 'نام رابط', 'سازمان', 'تلفن', 'ایمیل', 'شهر', 'کد قرارداد', 'تاریخ ثبت' ), $out );
        } elseif ( $dl === 'xlsx_audit' ) {
            $t_aud = EMSLM_DB::table( 'audit_log' );
            $rows  = $wpdb->get_results( "SELECT * FROM {$t_aud} ORDER BY id DESC LIMIT 1000", ARRAY_A );
            $out   = array();
            foreach ( $rows as $r ) {
                $out[] = array( $r['id'], EMSLM_Calendar::format_dual( $r['created_at'] ), $r['event_type'], $r['severity'], $r['actor_name'], $r['ip_address'], $r['target_id'], $r['summary'] );
            }
            EMSLM_XLSX::stream_xlsx( 'emslm-audit-' . gmdate( 'Ymd' ) . '.xlsx', 'لاگ ممیزی', array( 'شناسه', 'زمان (شمسی/میلادی)', 'رویداد', 'شدت', 'کاربر', 'IP', 'هدف', 'شرح عملیات' ), $out );
        } elseif ( $dl === 'lic_file' ) {
            $id  = (int) ( $_GET['id'] ?? 0 );
            $lic = EMSLM_Enterprise::get_license_by_id( $id );
            if ( ! $lic || empty( $lic['last_envelope_json'] ) ) {
                wp_die( 'فایل لایسنس یافت نشد.' );
            }
            while ( ob_get_level() > 0 ) { ob_end_clean(); }
            header( 'Content-Type: application/json; charset=utf-8' );
            header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $lic['serial'] ) . '.lic"' );
            echo $lic['last_envelope_json'];
        } elseif ( $dl === 'crl_file' ) {
            $crl = EMSLM_Enterprise::build_signed_crl();
            if ( ! $crl ) {
                wp_die( 'کلید خصوصی فعال نیست.' );
            }
            while ( ob_get_level() > 0 ) { ob_end_clean(); }
            header( 'Content-Type: application/json; charset=utf-8' );
            header( 'Content-Disposition: attachment; filename="epic-crl-v' . (int) get_option( 'emslm_crl_version', 1 ) . '.json"' );
            echo $crl['envelope_json'];
        } elseif ( $dl === 'backup_file' ) {
            $id   = (int) ( $_GET['id'] ?? 0 );
            $t_bk = EMSLM_DB::table( 'backups' );
            $bk   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_bk} WHERE id = %d", $id ), ARRAY_A );
            if ( ! $bk || ! file_exists( $bk['file_path'] ) ) {
                wp_die( 'فایل بکاپ روی دیسک یافت نشد.' );
            }
            while ( ob_get_level() > 0 ) { ob_end_clean(); }
            header( 'Content-Type: application/json; charset=utf-8' );
            header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $bk['filename'] ) . '"' );
            readfile( $bk['file_path'] );
        }
    }

    /* ---------------------------------------------------------------------
     * Main Page Shell (Hero + 9 Segmented Tabs)
     * ------------------------------------------------------------------- */

    public static function render_page() {
        $tab     = sanitize_key( wp_unslash( $_GET['tab'] ?? 'dashboard' ) );
        $metrics = EMSLM_Enterprise::get_dashboard_metrics();
        $key_row = EMSLM_DB::get_active_key();
        $aios    = EMSLM_AIOS_Compat::is_aios_active();
        $mu_ok   = EMSLM_AIOS_Compat::is_mu_bridge_installed();
        $sodium  = EMSLM_Crypto::has_sodium();
        $notice  = get_transient( 'emslm_admin_notice_' . get_current_user_id() );
        if ( $notice ) {
            delete_transient( 'emslm_admin_notice_' . get_current_user_id() );
        }

        $sc_stats = class_exists( 'EMSLM_SmartConnect' ) ? EMSLM_SmartConnect::get_dashboard_stats() : array( 'cgnat' => 0, 'grace' => 0 );
        $tabs = array(
            'dashboard'     => array( 'label' => 'داشبورد و هشدارها', 'badge' => $metrics['drift_alerts'] + $metrics['pending_transfers'] ),
            'licenses'      => array( 'label' => 'لایسنس‌ها و توکن‌ها', 'badge' => 0 ),
            'smartconnect'  => array( 'label' => 'اتصال هوشمند (SmartConnect)', 'badge' => (int) ( $sc_stats['cgnat'] + $sc_stats['grace'] ) ),
            'offline_crl'   => array( 'label' => 'آفلاین (.lic) و CRL', 'badge' => 0 ),
            'products'      => array( 'label' => 'محصولات ووکامرس و المنتور', 'badge' => 0 ),
            'customers'     => array( 'label' => 'مشتریان (CRM)', 'badge' => 0 ),
            'releases'      => array( 'label' => 'مرکز انتشار و Changelog', 'badge' => 0 ),
            'backups'       => array( 'label' => 'بکاپ رمزنگاری‌شده و بازیابی', 'badge' => 0 ),
            'audit_export'  => array( 'label' => 'لاگ ممیزی و اکسل', 'badge' => 0 ),
            'settings_help' => array( 'label' => 'AIOS، مهاجرت، کلید و راهنما', 'badge' => 0 ),
        );
        if ( ! isset( $tabs[ $tab ] ) ) {
            $tab = 'dashboard';
        }
        ?>
        <div class="emslm-studio">
            <div class="emslm-hero">
                <div class="emslm-hero-brand">
                    <div class="emslm-hero-logo">E</div>
                    <div>
                        <div class="emslm-hero-eyebrow">EMSLM v<?php echo esc_html( EMSLM_VERSION ); ?> · ENTERPRISE LICENSE STUDIO</div>
                        <h1>استودیوی تخصصی لایسنس سیستم مدیریتی اپیک</h1>
                        <div class="emslm-hero-sub"><?php echo esc_html( home_url( '/wp-json/emslm/v1/' ) ); ?> · <?php echo esc_html( home_url( '/?emslm_api=health' ) ); ?></div>
                    </div>
                </div>
                <div class="emslm-hero-badges">
                    <span class="emslm-hbadge <?php echo $sodium ? 'is-ok' : 'is-err'; ?>"><span class="emslm-dot"></span>Ed25519 Sodium <?php echo $sodium ? 'فعال' : 'غیرفعال'; ?></span>
                    <span class="emslm-hbadge <?php echo $key_row ? 'is-ok' : 'is-warn'; ?>"><span class="emslm-dot"></span>کلید امضا <?php echo $key_row ? 'آماده' : 'تنظیم‌نشده'; ?></span>
                    <span class="emslm-hbadge <?php echo $mu_ok ? 'is-ok' : 'is-warn'; ?>"><span class="emslm-dot"></span>سپر AIOS <?php echo $mu_ok ? 'نصب و فعال' : ( $aios ? 'نیازمند نصب MU' : 'آماده' ); ?></span>
                    <span class="emslm-hbadge"><span class="emslm-dot"></span>v<?php echo esc_html( EMSLM_VERSION ); ?></span>
                </div>
            </div>

            <nav class="emslm-nav">
                <?php foreach ( $tabs as $tk => $tv ) :
                    $url = add_query_arg( array( 'page' => self::PAGE_SLUG, 'tab' => $tk ), admin_url( 'admin.php' ) );
                ?>
                    <a href="<?php echo esc_url( $url ); ?>" class="<?php echo $tab === $tk ? 'is-active' : ''; ?>">
                        <?php echo esc_html( $tv['label'] ); ?>
                        <?php if ( $tv['badge'] > 0 ) : ?>
                            <span class="emslm-nav-count"><?php echo (int) $tv['badge']; ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <?php if ( $notice && is_array( $notice ) ) : ?>
                <div class="emslm-notice is-<?php echo esc_attr( $notice['type'] ); ?>"><?php echo esc_html( $notice['msg'] ); ?></div>
            <?php endif; ?>

            <?php
            switch ( $tab ) {
                case 'dashboard':     self::render_tab_dashboard( $metrics, $key_row ); break;
                case 'licenses':      self::render_tab_licenses(); break;
                case 'smartconnect':  EMSLM_SmartConnect_UI::render_admin_tab(); break;
                case 'offline_crl':   self::render_tab_offline_crl(); break;
                case 'products':      self::render_tab_products(); break;
                case 'customers':     self::render_tab_customers(); break;
                case 'releases':      self::render_tab_releases(); break;
                case 'backups':       self::render_tab_backups(); break;
                case 'audit_export':  self::render_tab_audit_export(); break;
                case 'settings_help': self::render_tab_settings_help( $key_row ); break;
            }
            ?>
        </div>
        <?php
    }

    /* ---------------------------------------------------------------------
     * TAB 1: Dashboard & Alerts
     * ------------------------------------------------------------------- */

    private static function render_tab_dashboard( array $m, $key_row ) {
        $legacy = EMSLM_DB::inspect_legacy_elm_tables();
        ?>
        <div class="emslm-kpi-grid">
            <div class="emslm-kpi" style="--kpi-color:#2563eb;"><div class="emslm-kpi-label">کل لایسنس‌های سازمانی</div><div class="emslm-kpi-val"><?php echo esc_html( EMSLM_Calendar::fa_digits( (string) $m['total_licenses'] ) ); ?></div><div class="emslm-kpi-sub">مشتریان ثبت‌شده: <?php echo esc_html( EMSLM_Calendar::fa_digits( (string) $m['customers_count'] ) ); ?></div></div>
            <div class="emslm-kpi" style="--kpi-color:#059669;"><div class="emslm-kpi-label">آنلاین فعال (پالس ۶ ساعته)</div><div class="emslm-kpi-val"><?php echo esc_html( EMSLM_Calendar::fa_digits( (string) $m['active_online'] ) ); ?></div><div class="emslm-kpi-sub">آفلاین امضاشده (.lic): <?php echo esc_html( EMSLM_Calendar::fa_digits( (string) $m['active_offline'] ) ); ?></div></div>
            <div class="emslm-kpi" style="--kpi-color:#7c3aed;"><div class="emslm-kpi-label">توکن پیش‌نصب آماده</div><div class="emslm-kpi-val"><?php echo esc_html( EMSLM_Calendar::fa_digits( (string) $m['unused_tokens'] ) ); ?></div><div class="emslm-kpi-sub">دوره آزمایشی (Trial): <?php echo esc_html( EMSLM_Calendar::fa_digits( (string) $m['trial_count'] ) ); ?></div></div>
            <div class="emslm-kpi" style="--kpi-color:#d97706;"><div class="emslm-kpi-label">انقضای زیر ۱۴ روز</div><div class="emslm-kpi-val"><?php echo esc_html( EMSLM_Calendar::fa_digits( (string) $m['expiring_soon'] ) ); ?></div><div class="emslm-kpi-sub">پالس قطع بیش از ۴۸ ساعت: <?php echo esc_html( EMSLM_Calendar::fa_digits( (string) $m['stale_heartbeat'] ) ); ?></div></div>
            <div class="emslm-kpi" style="--kpi-color:#e11d48;"><div class="emslm-kpi-label">هشدار Drift / انتقال سخت‌افزار</div><div class="emslm-kpi-val"><?php echo esc_html( EMSLM_Calendar::fa_digits( (string) ( $m['drift_alerts'] + $m['pending_transfers'] ) ) ); ?></div><div class="emslm-kpi-sub">ابطال‌شده در CRL: <?php echo esc_html( EMSLM_Calendar::fa_digits( (string) $m['revoked_count'] ) ); ?></div></div>
        </div>

        <div class="emslm-grid-2">
            <div class="emslm-card">
                <div class="emslm-card-head">
                    <div>
                        <h2>وضعیت امنیتی، کلید Ed25519 و فایروال AIOS</h2>
                        <p class="emslm-card-desc">بررسی سلامت زیرساخت امضای دیجیتال و ارتباط آنلاین سرورهای مشتریان</p>
                    </div>
                    <a class="emslm-btn emslm-btn-primary emslm-btn-sm" href="<?php echo esc_url( add_query_arg( array( 'page' => self::PAGE_SLUG, 'tab' => 'settings_help' ), admin_url( 'admin.php' ) ) ); ?>">تست زنده AIOS و کلیدها</a>
                </div>
                <table class="emslm-table">
                    <tr>
                        <td><strong>کلید عمومی فعال (Public Key Hex)</strong></td>
                        <td>
                            <?php if ( $key_row ) : ?>
                                <span class="emslm-code-chip"><?php echo esc_html( $key_row['public_key_hex'] ); ?><button class="emslm-copy-mini" data-emslm-copy="<?php echo esc_attr( $key_row['public_key_hex'] ); ?>">کپی</button></span>
                            <?php else : ?>
                                <span class="emslm-tag emslm-tag-warn">هنوز کلید خصوصی ثبت نشده است</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td><strong>تطابق با کلید پیش‌فرض سرور اپیک</strong></td>
                        <td>
                            <?php if ( $key_row && strtolower( $key_row['public_key_hex'] ) === EMSLM_DEFAULT_PUBKEY_HEX ) : ?>
                                <span class="emslm-tag emslm-tag-ok">۱۰۰٪ منطبق با کلید رسمی yektap.ir (بدون نیاز به بیلد مجدد سرور)</span>
                            <?php else : ?>
                                <span class="emslm-tag emslm-tag-blue">کلید سفارشی / در انتظار مهاجرت از افزونه قبلی</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td><strong>فایروال All-In-One Security (AIOS)</strong></td>
                        <td>
                            <?php echo EMSLM_AIOS_Compat::is_aios_active() ? '<span class="emslm-tag emslm-tag-blue">AIOS فعال شناسایی شد</span>' : '<span class="emslm-tag emslm-tag-gray">AIOS غیرفعال</span>'; ?>
                            <?php echo EMSLM_AIOS_Compat::is_mu_bridge_installed() ? ' <span class="emslm-tag emslm-tag-ok">MU-Plugin نصب است</span>' : ' <span class="emslm-tag emslm-tag-warn">MU-Plugin نصب نشده</span>'; ?>
                        </td>
                    </tr>
                    <tr>
                        <td><strong>جداول افزونه قبلی (`wp_elm_*`)</strong></td>
                        <td>
                            <?php if ( $legacy['available'] ) : ?>
                                <span class="emslm-tag emslm-tag-purple">شناسایی شد (<?php echo (int) $legacy['licenses']; ?> لایسنس | <?php echo (int) $legacy['customers']; ?> مشتری) — آماده انتقال یک‌کلیک</span>
                            <?php else : ?>
                                <span class="emslm-tag emslm-tag-gray">جداول قدیمی یافت نشد (نصب کاملاً مستقل)</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>
            </div>

            <div class="emslm-card">
                <div class="emslm-card-head">
                    <div>
                        <h2>میان‌برهای عملیات سریع و محصولات تخصصی</h2>
                        <p class="emslm-card-desc">مدیریت یکپارچه محصولات ووکامرس، المنتور پرو، بکاپ رمزنگاری‌شده و گزارش‌ها</p>
                    </div>
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:10px;">
                    <a class="emslm-btn emslm-btn-primary" href="<?php echo esc_url( add_query_arg( array( 'page' => self::PAGE_SLUG, 'tab' => 'licenses' ), admin_url( 'admin.php' ) ) ); ?>">صدور لایسنس / توکن پیش‌نصب</a>
                    <a class="emslm-btn emslm-btn-purple" href="<?php echo esc_url( add_query_arg( array( 'page' => self::PAGE_SLUG, 'tab' => 'products' ), admin_url( 'admin.php' ) ) ); ?>">مدیریت محصولات ووکامرس + المنتور</a>
                    <a class="emslm-btn emslm-btn-teal" href="<?php echo esc_url( add_query_arg( array( 'page' => self::PAGE_SLUG, 'tab' => 'backups' ), admin_url( 'admin.php' ) ) ); ?>">بکاپ رمزنگاری‌شده AES-256-GCM</a>
                    <a class="emslm-btn emslm-btn-ghost" href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'page' => self::PAGE_SLUG, 'emslm_download' => 'xlsx_licenses' ), admin_url( 'admin.php' ) ), 'emslm_dl_xlsx_licenses' ) ); ?>">دانلود اکسل لایسنس‌ها (.xlsx)</a>
                </div>
            </div>
        </div>
        <?php
    }

    /* ---------------------------------------------------------------------
     * TAB 2: Enterprise Licenses, Pre-Install Tokens, Add-ons & Reset 0/2
     * ------------------------------------------------------------------- */

    private static function render_tab_licenses() {
        global $wpdb;
        $t_cust = EMSLM_DB::table( 'customers' );
        $t_lic  = EMSLM_DB::table( 'licenses' );
        $t_inst = EMSLM_DB::table( 'install_tokens' );
        $t_add  = EMSLM_DB::table( 'addon_grants' );

        $customers = $wpdb->get_results( "SELECT * FROM {$t_cust} ORDER BY id DESC", ARRAY_A );
        $licenses  = $wpdb->get_results( "SELECT l.*, c.full_name, c.company_name FROM {$t_lic} l LEFT JOIN {$t_cust} c ON l.customer_id = c.id ORDER BY l.id DESC LIMIT 100", ARRAY_A );
        $tokens    = $wpdb->get_results( "SELECT * FROM {$t_inst} ORDER BY id DESC LIMIT 30", ARRAY_A );
        $addons    = $wpdb->get_results( "SELECT * FROM {$t_add} ORDER BY id DESC LIMIT 30", ARRAY_A );
        $tiers     = EMSLM_Manifest::get_tiers();
        $modules   = EMSLM_Manifest::get_modules();
        ?>
        <div class="emslm-grid-2">
            <!-- Issue License -->
            <div class="emslm-card">
                <div class="emslm-card-head">
                    <div>
                        <h2>صدور لایسنس سازمانی جدید / دوره آزمایشی (Trial)</h2>
                        <p class="emslm-card-desc">امضای دیجیتال Ed25519 با ۵ پله استاندارد و انتخاب ماژول‌ها</p>
                    </div>
                </div>
                <form method="post">
                    <?php wp_nonce_field( 'emslm_act_issue_license', 'emslm_nonce' ); ?>
                    <input type="hidden" name="emslm_action" value="issue_license">
                    <div class="emslm-form-grid">
                        <div class="emslm-field">
                            <label>مشتری سازمانی</label>
                            <select name="customer_id">
                                <option value="0">— مشتری عمومی / جدید —</option>
                                <?php foreach ( $customers as $c ) : ?>
                                    <option value="<?php echo (int) $c['id']; ?>"><?php echo esc_html( ( $c['company_name'] ?: $c['full_name'] ) . ( $c['email'] ? ' (' . $c['email'] . ')' : '' ) ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="emslm-field">
                            <label>پله فروش (Tier)</label>
                            <select name="tier" data-emslm-tier-select="1">
                                <?php foreach ( $tiers as $tid => $t ) : ?>
                                    <option value="<?php echo esc_attr( $tid ); ?>" <?php selected( $tid, 'engineering' ); ?>><?php echo esc_html( $t['titleFa'] . ' — ' . $t['maxUsers'] . ' کاربر' ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="emslm-field">
                            <label>سقف کاربران مجاز</label>
                            <input type="number" name="max_users" value="1000" min="1">
                        </div>
                        <div class="emslm-field">
                            <label>مدت اعتبار (روز | ۰ = دائمی)</label>
                            <input type="number" name="duration_days" value="365" min="0">
                        </div>
                        <div class="emslm-field">
                            <label>مهلت آفلاین مجاز (روز)</label>
                            <input type="number" name="offline_grace_days" value="10" min="1">
                        </div>
                        <div class="emslm-field" style="display:flex;align-items:flex-end;">
                            <label class="emslm-check-item" style="width:100%;margin:0;">
                                <input type="checkbox" name="is_trial" value="1">
                                صدور به‌عنوان آزمایشی محدود (Trial — فقط ادمین)
                            </label>
                        </div>
                    </div>
                    <div class="emslm-check-box">
                        <strong>ماژول‌های مجاز (با انتخاب اتوماسیون جامع، دبیرخانه پایه خودکار اضافه می‌شود):</strong>
                        <div class="emslm-check-grid">
                            <?php foreach ( $modules as $mid => $mod ) :
                                $def_checked = in_array( $mid, array( 'core_messenger', 'office_basic', 'office_full' ), true );
                            ?>
                                <label class="emslm-check-item">
                                    <input type="checkbox" name="modules[]" value="<?php echo esc_attr( $mid ); ?>" <?php checked( $def_checked ); ?>>
                                    <span><?php echo esc_html( $mod['shortTitleFa'] ?? $mod['titleFa'] ); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="emslm-field" style="margin-bottom:14px;">
                        <label>تجمیع از لایسنس‌های قبلی (اختیاری — تا فعال‌سازی لایسنس جدید در سوپرادمین فعال می‌مانند)</label>
                        <select name="consolidated_from_ids[]" multiple size="3" style="min-height:74px;">
                            <?php foreach ( $licenses as $ol ) : if ( $ol['status'] === 'revoked' ) continue; ?>
                                <option value="<?php echo (int) $ol['id']; ?>"><?php echo esc_html( $ol['serial'] . ' — ' . ( $ol['company_name'] ?: $ol['full_name'] ?: 'عمومی' ) . ' (' . $ol['tier'] . ')' ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="emslm-field" style="margin-bottom:14px;">
                        <label>یادداشت قرارداد</label>
                        <input type="text" name="notes" placeholder="مثلاً شماره قرارداد پشتیبانی یک‌ساله">
                    </div>
                    <button type="submit" class="emslm-btn emslm-btn-primary">صدور لایسنس سازمانی + امضای Ed25519</button>
                </form>
            </div>

            <!-- Pre-Install Token & Add-on Grant -->
            <div style="display:flex;flex-direction:column;gap:18px;">
                <div class="emslm-card" style="margin:0;">
                    <div class="emslm-card-head">
                        <div>
                            <h2>صدور توکن پیش‌نصب یکبارمصرف (EPIC-INST-V1)</h2>
                            <p class="emslm-card-desc">الزامی برای اجرای install.bat و install-ubuntu.sh (اعتبار پیش‌فرض ۷۲ ساعت)</p>
                        </div>
                    </div>
                    <form method="post">
                        <?php wp_nonce_field( 'emslm_act_issue_install_token', 'emslm_nonce' ); ?>
                        <input type="hidden" name="emslm_action" value="issue_install_token">
                        <div class="emslm-form-grid">
                            <div class="emslm-field">
                                <label>مشتری</label>
                                <select name="customer_id">
                                    <option value="0">— انتخاب —</option>
                                    <?php foreach ( $customers as $c ) : ?>
                                        <option value="<?php echo (int) $c['id']; ?>"><?php echo esc_html( $c['company_name'] ?: $c['full_name'] ); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="emslm-field">
                                <label>پله فروش</label>
                                <select name="tier" data-emslm-tier-select="1">
                                    <?php foreach ( $tiers as $tid => $t ) : ?>
                                        <option value="<?php echo esc_attr( $tid ); ?>" <?php selected( $tid, 'engineering' ); ?>><?php echo esc_html( $t['titleFa'] ); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="emslm-field"><label>سقف کاربران</label><input type="number" name="max_users" value="1000"></div>
                            <div class="emslm-field"><label>اعتبار (ساعت)</label><input type="number" name="ttl_hours" value="72" min="12"></div>
                        </div>
                        <button type="submit" class="emslm-btn emslm-btn-teal">تولید توکن پیش‌نصب EPIC-INST-V1</button>
                    </form>
                </div>

                <div class="emslm-card" style="margin:0;">
                    <div class="emslm-card-head">
                        <div>
                            <h2>اعطای ماژول افزایشی (EPIC-MOD-V1)</h2>
                            <p class="emslm-card-desc">باز کردن فوری ماژول‌های پولی روی سرور فعلی مشتری</p>
                        </div>
                    </div>
                    <form method="post">
                        <?php wp_nonce_field( 'emslm_act_issue_addon_grant', 'emslm_nonce' ); ?>
                        <input type="hidden" name="emslm_action" value="issue_addon_grant">
                        <div class="emslm-form-grid">
                            <div class="emslm-field">
                                <label>لایسنس مادر (اختیاری)</label>
                                <select name="license_id">
                                    <option value="0">— بدون اتصال مستقیم —</option>
                                    <?php foreach ( $licenses as $l ) : ?>
                                        <option value="<?php echo (int) $l['id']; ?>"><?php echo esc_html( $l['serial'] . ' — ' . ( $l['company_name'] ?: $l['full_name'] ) ); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="emslm-field"><label>مدت (روز | ۰ = دائمی)</label><input type="number" name="duration_days" value="365"></div>
                        </div>
                        <div class="emslm-check-grid" style="margin-bottom:12px;">
                            <?php foreach ( EMSLM_Manifest::get_addon_modules() as $mid => $mod ) : ?>
                                <label class="emslm-check-item">
                                    <input type="checkbox" name="modules[]" value="<?php echo esc_attr( $mid ); ?>">
                                    <span><?php echo esc_html( $mod['shortTitleFa'] ); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <button type="submit" class="emslm-btn emslm-btn-purple">صدور توکن EPIC-MOD-V1 و همگام‌سازی</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Enterprise Licenses Management Table (with Transfer + Reset Quota 0/2!) -->
        <div class="emslm-card">
            <div class="emslm-card-head">
                <div>
                    <h2>مدیریت لایسنس‌های سازمانی (انتقال سخت‌افزار، ریست شمارنده ۰ از ۲ و ابطال)</h2>
                    <p class="emslm-card-desc">کنترل زنده کاربران فعال، پالس ۶ ساعته، هشدار Drift و بازنشانی سهمیه انتقال سخت‌افزار</p>
                </div>
                <a class="emslm-btn emslm-btn-ghost emslm-btn-sm" href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'page' => self::PAGE_SLUG, 'emslm_download' => 'xlsx_licenses' ), admin_url( 'admin.php' ) ), 'emslm_dl_xlsx_licenses' ) ); ?>">خروجی اکسل (.xlsx)</a>
            </div>
            <div class="emslm-table-wrap">
                <table class="emslm-table">
                    <thead>
                        <tr>
                            <th>سریال و کلید تجاری</th>
                            <th>سازمان / مشتری</th>
                            <th>پله / ظرفیت / ماژول‌ها</th>
                            <th>وضعیت و سخت‌افزار</th>
                            <th>انتقال سخت‌افزار</th>
                            <th>تاریخ‌ها (شمسی / میلادی)</th>
                            <th>عملیات مدیریتی</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    $sc_map = class_exists( 'EMSLM_SmartConnect' ) ? EMSLM_SmartConnect::get_tunnels_by_license_ids( wp_list_pluck( (array) $licenses, 'id' ) ) : array();
                    if ( empty( $licenses ) ) : ?>
                        <tr><td colspan="7" style="text-align:center;color:#64748b;padding:24px;">هنوز لایسنس سازمانی صادر نشده است.</td></tr>
                    <?php else : foreach ( $licenses as $l ) :
                        $mods = json_decode( (string) $l['modules_json'], true ) ?: array();
                        $st_class = ( $l['status'] === 'active' ) ? 'emslm-tag-ok' : ( $l['status'] === 'revoked' ? 'emslm-tag-err' : 'emslm-tag-warn' );
                        $tr_used  = (int) $l['transfer_count'];
                        $tr_max   = max( 1, (int) ( $l['max_transfers'] ?: 2 ) );
                        $sc_row   = $sc_map[ (int) $l['id'] ] ?? null;
                    ?>
                        <tr>
                            <td>
                                <div><strong><?php echo esc_html( $l['serial'] ); ?></strong></div>
                                <div style="margin-top:4px;"><span class="emslm-code-chip"><?php echo esc_html( $l['license_key'] ); ?><button class="emslm-copy-mini" data-emslm-copy="<?php echo esc_attr( $l['license_key'] ); ?>">کپی</button></span></div>
                            </td>
                            <td>
                                <strong><?php echo esc_html( $l['company_name'] ?: $l['full_name'] ?: 'عمومی' ); ?></strong>
                                <?php if ( ! empty( $l['order_id'] ) ) : ?><div style="font-size:11px;color:#64748b;">سفارش ووکامرس #<?php echo (int) $l['order_id']; ?></div><?php endif; ?>
                            </td>
                            <td>
                                <span class="emslm-tag emslm-tag-blue"><?php echo esc_html( $l['tier'] ); ?></span>
                                <div style="margin-top:4px;font-size:12px;">کاربران: <strong><?php echo (int) $l['active_users']; ?></strong> / <?php echo (int) $l['max_users']; ?></div>
                                <div style="margin-top:4px;font-size:11px;color:#64748b;"><?php echo esc_html( implode( '، ', $mods ) ); ?></div>
                            </td>
                            <td>
                                <span class="emslm-tag <?php echo esc_attr( $st_class ); ?>"><?php echo esc_html( $l['status'] . ' · ' . $l['activation_mode'] ); ?></span>
                                <?php if ( ! empty( $l['hardware_fingerprint'] ) ) : ?>
                                    <div style="font-family:monospace;font-size:11px;color:#475569;margin-top:4px;" dir="ltr"><?php echo esc_html( substr( $l['hardware_fingerprint'], 0, 18 ) ); ?>...</div>
                                <?php endif; ?>
                                <?php if ( (int) $l['hardware_drift_warning'] === 1 ) : ?>
                                    <div style="margin-top:4px;"><span class="emslm-tag emslm-tag-warn">هشدار Drift: <?php echo esc_html( $l['hardware_drift_details'] ); ?></span></div>
                                <?php endif; ?>
                                <?php
                                $cons_ids = json_decode( (string) ( $l['consolidated_from_ids'] ?? '[]' ), true );
                                if ( is_array( $cons_ids ) && ! empty( $cons_ids ) ) :
                                ?>
                                    <div style="margin-top:4px;">
                                        <?php if ( ! empty( $l['superseded_deactivated_at'] ) ) : ?>
                                            <span class="emslm-tag emslm-tag-ok">تجمیع تکمیل‌شده (قبلی‌ها غیرفعال شد)</span>
                                        <?php elseif ( $l['status'] === 'active' ) : ?>
                                            <span class="emslm-tag emslm-tag-ok">فعال‌شده در سوپرادمین — آماده غیرفعال‌سازی قبلی</span>
                                        <?php else : ?>
                                            <span class="emslm-tag emslm-tag-warn">یکپارچه (<?php echo (int) count( $cons_ids ); ?> مورد) — منتظر فعال‌سازی مشتری</span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                <?php if ( (int) ( $l['replaced_by_license_id'] ?? 0 ) > 0 ) : ?>
                                    <div style="margin-top:4px;"><span class="emslm-tag emslm-tag-purple">جایگزین در حال انتقال (#<?php echo (int) $l['replaced_by_license_id']; ?>)</span></div>
                                <?php endif; ?>
                                <?php if ( class_exists( 'EMSLM_SmartConnect_UI' ) ) { EMSLM_SmartConnect_UI::render_license_row_cell( $l, $sc_row ); } ?>
                            </td>
                            <td>
                                <div><span class="emslm-tag <?php echo $tr_used >= $tr_max ? 'emslm-tag-err' : 'emslm-tag-purple'; ?>"><?php echo esc_html( EMSLM_Calendar::fa_digits( $tr_used . ' از ' . $tr_max ) ); ?></span></div>
                                <?php if ( ! empty( $l['pending_transfer_at'] ) ) : ?>
                                    <div style="margin-top:4px;"><span class="emslm-tag emslm-tag-warn">درخواست انتقال در انتظار!</span></div>
                                <?php endif; ?>
                            </td>
                            <td style="font-size:11.5px;">
                                <div>صدور: <?php echo esc_html( EMSLM_Calendar::format_dual( $l['issued_at'], false ) ); ?></div>
                                <div>انقضا: <?php echo esc_html( ! empty( $l['expires_at'] ) ? EMSLM_Calendar::format_dual( $l['expires_at'], false ) : 'دائمی' ); ?></div>
                                <div>پالس: <?php echo esc_html( ! empty( $l['last_heartbeat_at'] ) ? EMSLM_Calendar::format_dual( $l['last_heartbeat_at'] ) : '—' ); ?></div>
                            </td>
                            <td>
                                <div style="display:flex;flex-wrap:wrap;gap:6px;">
                                    <a class="emslm-btn emslm-btn-ghost emslm-btn-sm" href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'page' => self::PAGE_SLUG, 'emslm_download' => 'lic_file', 'id' => (int) $l['id'] ), admin_url( 'admin.php' ) ), 'emslm_dl_lic_file' ) ); ?>">دانلود .lic</a>

                                    <?php if ( is_array( $cons_ids ) && ! empty( $cons_ids ) && empty( $l['superseded_deactivated_at'] ) && $l['status'] === 'active' ) : ?>
                                        <form method="post" style="display:inline;">
                                            <?php wp_nonce_field( 'emslm_act_deactivate_superseded_licenses', 'emslm_nonce' ); ?>
                                            <input type="hidden" name="emslm_action" value="deactivate_superseded_licenses">
                                            <input type="hidden" name="license_id" value="<?php echo (int) $l['id']; ?>">
                                            <button type="submit" class="emslm-btn emslm-btn-teal emslm-btn-sm" data-emslm-confirm="لایسنس یکپارچه جدید در سوپرادمین مشتری فعال شده است. لایسنس‌های قبلی متصل‌شده غیرفعال و در CRL ثبت شوند؟">تایید فعال‌سازی توسط مشتری — غیرفعال‌سازی لایسنس قبلی</button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if ( $l['status'] !== 'revoked' ) : ?>
                                        <form method="post" style="display:inline;">
                                            <?php wp_nonce_field( 'emslm_act_approve_transfer', 'emslm_nonce' ); ?>
                                            <input type="hidden" name="emslm_action" value="approve_transfer">
                                            <input type="hidden" name="license_id" value="<?php echo (int) $l['id']; ?>">
                                            <button type="submit" class="emslm-btn emslm-btn-amber emslm-btn-sm" data-emslm-confirm="قفل سخت‌افزار آزاد شده و ۱ واحد به شمارنده انتقال اضافه شود؟">انتقال سخت‌افزار</button>
                                        </form>

                                        <form method="post" style="display:inline;">
                                            <?php wp_nonce_field( 'emslm_act_reset_transfer_quota', 'emslm_nonce' ); ?>
                                            <input type="hidden" name="emslm_action" value="reset_transfer_quota">
                                            <input type="hidden" name="license_id" value="<?php echo (int) $l['id']; ?>">
                                            <button type="submit" class="emslm-btn emslm-btn-purple emslm-btn-sm" data-emslm-confirm="شمارنده انتقال سخت‌افزار این لایسنس به ۰ از ۲ بازنشانی شود؟">ریست انتقال به ۰ از ۲</button>
                                        </form>

                                        <form method="post" style="display:inline;">
                                            <?php wp_nonce_field( 'emslm_act_revoke_license', 'emslm_nonce' ); ?>
                                            <input type="hidden" name="emslm_action" value="revoke_license">
                                            <input type="hidden" name="license_id" value="<?php echo (int) $l['id']; ?>">
                                            <button type="submit" class="emslm-btn emslm-btn-danger emslm-btn-sm" data-emslm-confirm="آیا از ابطال دائم این لایسنس و افزودن به CRL مطمئن هستید؟">ابطال (CRL)</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Pre-Install Tokens & Add-on Grants -->
        <div class="emslm-grid-2">
            <div class="emslm-card">
                <div class="emslm-card-head"><h3>آخرین توکن‌های پیش‌نصب (EPIC-INST-V1)</h3></div>
                <table class="emslm-table">
                    <thead><tr><th>شناسه / پله</th><th>وضعیت / انقضا</th><th>توکن و عملیات</th></tr></thead>
                    <tbody>
                    <?php if ( empty( $tokens ) ) : ?>
                        <tr><td colspan="3" style="text-align:center;color:#64748b;">موردی ثبت نشده است.</td></tr>
                    <?php else : foreach ( $tokens as $tk ) : ?>
                        <tr>
                            <td><strong><?php echo esc_html( $tk['token_id'] ); ?></strong><br><span class="emslm-tag emslm-tag-blue"><?php echo esc_html( $tk['tier'] ); ?></span></td>
                            <td>
                                <?php echo (int) $tk['is_used'] === 1 ? '<span class="emslm-tag emslm-tag-ok">مصرف‌شده</span>' : '<span class="emslm-tag emslm-tag-warn">آماده نصب</span>'; ?>
                                <div style="font-size:11px;margin-top:4px;"><?php echo esc_html( EMSLM_Calendar::format_dual( $tk['expires_at'] ) ); ?></div>
                            </td>
                            <td>
                                <button type="button" class="emslm-btn emslm-btn-ghost emslm-btn-sm" data-emslm-copy="<?php echo esc_attr( $tk['compact_token'] ); ?>">کپی توکن</button>
                                <?php if ( (int) $tk['is_used'] === 0 ) : ?>
                                    <form method="post" style="display:inline;">
                                        <?php wp_nonce_field( 'emslm_act_renew_install_token', 'emslm_nonce' ); ?>
                                        <input type="hidden" name="emslm_action" value="renew_install_token">
                                        <input type="hidden" name="token_row_id" value="<?php echo (int) $tk['id']; ?>">
                                        <button type="submit" class="emslm-btn emslm-btn-teal emslm-btn-sm">تمدید ۷۲ ساعته</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="emslm-card">
                <div class="emslm-card-head"><h3>آخرین توکن‌های ماژول افزایشی (EPIC-MOD-V1)</h3></div>
                <table class="emslm-table">
                    <thead><tr><th>شناسه</th><th>ماژول‌ها</th><th>کپی توکن</th></tr></thead>
                    <tbody>
                    <?php if ( empty( $addons ) ) : ?>
                        <tr><td colspan="3" style="text-align:center;color:#64748b;">موردی ثبت نشده است.</td></tr>
                    <?php else : foreach ( $addons as $ad ) :
                        $ms = json_decode( (string) $ad['modules_json'], true ) ?: array();
                    ?>
                        <tr>
                            <td><strong><?php echo esc_html( $ad['grant_id'] ); ?></strong></td>
                            <td><?php echo esc_html( implode( '، ', $ms ) ); ?></td>
                            <td><button type="button" class="emslm-btn emslm-btn-purple emslm-btn-sm" data-emslm-copy="<?php echo esc_attr( $ad['compact_token'] ); ?>">کپی EPIC-MOD-V1</button></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php
    }

    /* ---------------------------------------------------------------------
     * TAB 3: Offline req.json -> .lic & Signed CRL
     * ------------------------------------------------------------------- */

    private static function render_tab_offline_crl() {
        global $wpdb;
        $customers = $wpdb->get_results( 'SELECT * FROM ' . EMSLM_DB::table( 'customers' ) . ' ORDER BY id DESC', ARRAY_A );
        $crl_rows  = $wpdb->get_results( 'SELECT * FROM ' . EMSLM_DB::table( 'crl' ) . ' ORDER BY id DESC LIMIT 100', ARRAY_A );
        $tiers     = EMSLM_Manifest::get_tiers();
        $modules   = EMSLM_Manifest::get_modules();
        ?>
        <div class="emslm-grid-2">
            <div class="emslm-card">
                <div class="emslm-card-head">
                    <div>
                        <h2>امضای درخواست آفلاین (req.json → .lic)</h2>
                        <p class="emslm-card-desc">ویژه سرورهای کاملاً ایزوله (Air-Gapped) بدون دسترسی به اینترنت</p>
                    </div>
                </div>
                <form method="post" enctype="multipart/form-data">
                    <?php wp_nonce_field( 'emslm_act_sign_offline_req', 'emslm_nonce' ); ?>
                    <input type="hidden" name="emslm_action" value="sign_offline_req">
                    <div class="emslm-form-grid">
                        <div class="emslm-field">
                            <label>مشتری هدف</label>
                            <select name="customer_id">
                                <option value="0">— انتخاب —</option>
                                <?php foreach ( $customers as $c ) : ?>
                                    <option value="<?php echo (int) $c['id']; ?>"><?php echo esc_html( $c['company_name'] ?: $c['full_name'] ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="emslm-field">
                            <label>پله اشتراک</label>
                            <select name="tier" data-emslm-tier-select="1">
                                <?php foreach ( $tiers as $tid => $t ) : ?>
                                    <option value="<?php echo esc_attr( $tid ); ?>" <?php selected( $tid, 'engineering' ); ?>><?php echo esc_html( $t['titleFa'] ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="emslm-field"><label>سقف کاربران</label><input type="number" name="max_users" value="1000"></div>
                        <div class="emslm-field"><label>مدت اعتبار (روز | ۰ = دائمی)</label><input type="number" name="duration_days" value="365"></div>
                    </div>
                    <div class="emslm-field" style="margin-bottom:12px;">
                        <label>آپلود فایل req.json</label>
                        <input type="file" name="req_file" accept=".json,application/json">
                    </div>
                    <div class="emslm-field" style="margin-bottom:12px;">
                        <label>یا چسباندن متن JSON درخواست سرور آفلاین</label>
                        <textarea name="req_json" rows="4" dir="ltr" placeholder='{"productSlug":"epic-managing-system","hardwareFingerprint":"...","factorDigests":{...}}'></textarea>
                    </div>
                    <div class="emslm-check-grid" style="margin-bottom:14px;">
                        <?php foreach ( $modules as $mid => $mod ) : ?>
                            <label class="emslm-check-item">
                                <input type="checkbox" name="modules[]" value="<?php echo esc_attr( $mid ); ?>" <?php checked( in_array( $mid, array( 'core_messenger', 'office_basic', 'office_full' ), true ) ); ?>>
                                <span><?php echo esc_html( $mod['shortTitleFa'] ?? $mod['titleFa'] ); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <button type="submit" class="emslm-btn emslm-btn-primary">امضای Ed25519 و تولید فایل .lic</button>
                </form>
            </div>

            <div class="emslm-card">
                <div class="emslm-card-head">
                    <div>
                        <h2>فهرست ابطال امضاشده (EPIC-CRL-V1 · نسخه <?php echo (int) get_option( 'emslm_crl_version', 1 ); ?>)</h2>
                        <p class="emslm-card-desc">برای انتقال آفلاین به سرورهای ایزوله دانلود کنید</p>
                    </div>
                    <a class="emslm-btn emslm-btn-teal emslm-btn-sm" href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'page' => self::PAGE_SLUG, 'emslm_download' => 'crl_file' ), admin_url( 'admin.php' ) ), 'emslm_dl_crl_file' ) ); ?>">دانلود فایل CRL امضاشده</a>
                </div>
                <table class="emslm-table">
                    <thead><tr><th>سریال باطل‌شده</th><th>دلیل</th><th>نسخه</th><th>زمان ابطال</th></tr></thead>
                    <tbody>
                    <?php if ( empty( $crl_rows ) ) : ?>
                        <tr><td colspan="4" style="text-align:center;color:#64748b;padding:20px;">موردی در لیست ابطال ثبت نشده است.</td></tr>
                    <?php else : foreach ( $crl_rows as $cr ) : ?>
                        <tr>
                            <td><strong><?php echo esc_html( $cr['serial'] ); ?></strong></td>
                            <td><?php echo esc_html( $cr['reason'] ); ?></td>
                            <td>v<?php echo (int) $cr['crl_version']; ?></td>
                            <td><?php echo esc_html( EMSLM_Calendar::format_dual( $cr['revoked_at'] ) ); ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php
    }

    /* ---------------------------------------------------------------------
     * TAB 4: Specialized Products, Custom Post Type, WooCommerce & Elementor Pro
     * (TRUE Bidirectional Editor for ALL 5 Tiers + 5 Add-ons!)
     * ------------------------------------------------------------------- */

    private static function render_tab_products() {
        $items    = EMSLM_Catalog::list_catalog_items();
        $edit_id  = (int) ( $_GET['edit_product'] ?? 0 );
        $editing  = $edit_id > 0 ? EMSLM_Catalog::get_item_data( $edit_id ) : null;
        $brand    = EMSLM_Showcase_Data::get_brand_settings();
        $tpl_id   = (int) get_option( EMSLM_Templates::OPT_PRODUCT_TPL_ID, 0 );
        $exec_id  = (int) get_option( EMSLM_Templates::OPT_EXEC_PAGE_ID, 0 );
        $override = get_option( EMSLM_Templates::OPT_ENABLE_OVERRIDE, '1' ) !== '0';
        $tpl_el   = $tpl_id > 0 ? add_query_arg( array( 'post' => $tpl_id, 'action' => 'elementor' ), admin_url( 'post.php' ) ) : '';
        $exec_el  = $exec_id > 0 ? add_query_arg( array( 'post' => $exec_id, 'action' => 'elementor' ), admin_url( 'post.php' ) ) : '';
        $exec_url = $exec_id > 0 ? get_permalink( $exec_id ) : '';
        $exec_ed  = $exec_id > 0 ? get_edit_post_link( $exec_id ) : '';
        ?>
        <div class="emslm-card">
            <div class="emslm-card-head">
                <div>
                    <h2>کارخانه محصولات تخصصی ووکامرس، قالب‌های المنتور و برگه مدیران عامل (v5.2.0)</h2>
                    <p class="emslm-card-desc">ایجاد خودکار ۵ پله فروش و ۹ ماژول افزایشی (شامل ماژول مستقل استعلام چک صیادی اپیک) با نوع محصول تخصصی (<code>emslm_license</code>)، ۱۶ تصویر استودیویی اختصاصی، پرسش‌های متداول + Schema و قالب‌های قابل ویرایش در «قالب‌های المنتور» بدون تداخل با سایر محصولات سایت</p>
                </div>
                <form method="post" style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;">
                    <?php wp_nonce_field( 'emslm_act_provision_products', 'emslm_nonce' ); ?>
                    <input type="hidden" name="emslm_action" value="provision_products">
                    <label style="font-size:12px;"><input type="checkbox" name="force_copy" value="1"> بازنویسی توضیحات و FAQ</label>
                    <label style="font-size:12px;"><input type="checkbox" name="force_templates" value="1"> بازنشانی چیدمان المنتور</label>
                    <label style="font-size:12px;"><input type="checkbox" name="also_variable" value="1"> محصول متغیر ۵ پله</label>
                    <button type="submit" class="emslm-btn emslm-btn-primary">همگام‌سازی کامل محصولات، تصاویر و قالب‌ها</button>
                </form>
            </div>
            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:12px 16px;font-size:12.5px;display:flex;flex-wrap:wrap;gap:16px;justify-content:space-between;">
                <div><strong>۱۴ ابزارک المنتور (گروه EMSLM):</strong> <code>emslm_product_hero_buy</code> · <code>emslm_radial_benefits</code> · <code>emslm_technical_schematic</code> · <code>emslm_addon_bundle</code> · <code>emslm_product_faq</code> · <code>emslm_smart_recommender</code> · <code>emslm_demo_consult_hub</code></div>
                <div><strong>اعمال قالب اختصاصی:</strong> صرفاً روی محصولات <code>emslm_license</code> (سایر محصولات ووکامرس دست‌نخورده می‌مانند)</div>
            </div>
        </div>

        <div class="emslm-card" style="border-top:4px solid #0F294A;">
            <div class="emslm-card-head">
                <div>
                    <h2>مدیریت قالب‌های المنتور، هویت بصری برند و برگه معرفی مدیرعامل</h2>
                    <p class="emslm-card-desc">قالب اختصاصی صفحه محصول در بخش «قالب‌های المنتور» نصب شده و به‌طور کامل با درگ‌ودراپ قابل ویرایش است. لوگوی برند و دکمه‌های مشاوره از همین‌جا مدیریت می‌شوند.</p>
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:8px;">
                    <?php if ( $tpl_el ) : ?>
                        <a class="emslm-btn emslm-btn-purple emslm-btn-sm" href="<?php echo esc_url( $tpl_el ); ?>" target="_blank">ویرایش قالب محصول در المنتور (#<?php echo (int) $tpl_id; ?>)</a>
                    <?php endif; ?>
                    <?php if ( $exec_el ) : ?>
                        <a class="emslm-btn emslm-btn-primary emslm-btn-sm" href="<?php echo esc_url( $exec_el ); ?>" target="_blank">ویرایش برگه مدیرعامل در المنتور</a>
                    <?php endif; ?>
                    <?php if ( $exec_ed ) : ?>
                        <a class="emslm-btn emslm-btn-ghost emslm-btn-sm" href="<?php echo esc_url( $exec_ed ); ?>">ویرایشگر وردپرس برگه</a>
                    <?php endif; ?>
                    <?php if ( $exec_url ) : ?>
                        <a class="emslm-btn emslm-btn-ghost emslm-btn-sm" href="<?php echo esc_url( $exec_url ); ?>" target="_blank">مشاهده برگه معرفی ↗</a>
                    <?php endif; ?>
                </div>
            </div>
            <form method="post">
                <?php wp_nonce_field( 'emslm_act_sync_templates_and_brand', 'emslm_nonce' ); ?>
                <input type="hidden" name="emslm_action" value="sync_templates_and_brand">
                <div class="emslm-form-grid">
                    <div class="emslm-field" style="grid-column:span 2;">
                        <label>آدرس فایل لوگوی برند (SVG / PNG)</label>
                        <div style="display:flex;gap:12px;align-items:center;">
                            <input type="url" name="brand_logo_url" dir="ltr" value="<?php echo esc_attr( $brand['logo_url'] ); ?>" style="flex:1;">
                            <div style="background:#0F294A;padding:6px 12px;border-radius:8px;display:flex;align-items:center;">
                                <img src="<?php echo esc_url( $brand['logo_url'] ); ?>" alt="Logo Preview" style="height:24px;width:auto;max-width:110px;">
                            </div>
                        </div>
                    </div>
                    <div class="emslm-field"><label>رنگ اصلی برند (سرمه‌ای)</label><input type="color" name="brand_primary_color" value="<?php echo esc_attr( $brand['primary_color'] ); ?>" style="height:38px;"></div>
                    <div class="emslm-field"><label>رنگ تاکیدی دکمه‌ها (نارنجی)</label><input type="color" name="brand_accent_color" value="<?php echo esc_attr( $brand['accent_color'] ); ?>" style="height:38px;"></div>
                    <div class="emslm-field"><label>لینک مشاوره واتساپ</label><input type="url" name="consult_whatsapp" dir="ltr" value="<?php echo esc_attr( $brand['consult_whatsapp'] ); ?>"></div>
                    <div class="emslm-field"><label>شماره تماس مستقیم فروش</label><input type="text" name="consult_phone" dir="ltr" value="<?php echo esc_attr( $brand['consult_phone'] ); ?>"></div>
                    <div class="emslm-field"><label>متن دکمه مشاوره/دمو</label><input type="text" name="consult_cta_text" value="<?php echo esc_attr( $brand['consult_cta_text'] ); ?>"></div>
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:20px;align-items:center;margin:14px 0;">
                    <label style="font-size:13px;"><input type="checkbox" name="enable_custom_product_template" value="1" <?php checked( $override ); ?>> فعال‌سازی قالب اختصاصی Rennsport صرفاً برای محصولات <code>emslm_license</code></label>
                    <label style="font-size:13px;"><input type="checkbox" name="reset_elementor_layout" value="1"> بازنصب/بازنشانی چیدمان پیش‌فرض قالب‌های المنتور و تصاویر</label>
                </div>
                <button type="submit" class="emslm-btn emslm-btn-primary">ذخیره تنظیمات برندینگ و همگام‌سازی قالب‌ها</button>
            </form>
        </div>

        <?php if ( $editing ) :
            $faq_lines_arr = array();
            foreach ( (array) ( $editing['faqs'] ?? array() ) as $fq ) {
                $faq_lines_arr[] = ( $fq['cat'] ?? 'مدیریتی' ) . ' | ' . ( $fq['q'] ?? '' ) . ' | ' . ( $fq['a'] ?? '' );
            }
            ?>
            <div class="emslm-card" style="border-top:4px solid <?php echo esc_attr( $editing['accent_color'] ); ?>;">
                <div class="emslm-card-head">
                    <div>
                        <h2>ویرایش ۳طرفه تمام فیلدهای تخصصی و نمایشگاهی: <?php echo esc_html( $editing['title'] ); ?></h2>
                        <p class="emslm-card-desc">ذخیره این فرم به‌صورت هم‌زمان محصول ووکامرس (#<?php echo (int) $editing['linked_product_id']; ?>)، پست کاتالوگ CPT (#<?php echo (int) $editing['linked_catalog_id']; ?>) و ابزارک‌های المنتور را به‌روزرسانی می‌کند.</p>
                    </div>
                    <a class="emslm-btn emslm-btn-ghost emslm-btn-sm" href="<?php echo esc_url( add_query_arg( array( 'page' => self::PAGE_SLUG, 'tab' => 'products' ), admin_url( 'admin.php' ) ) ); ?>">بستن ویرایشگر</a>
                </div>
                <form method="post">
                    <?php wp_nonce_field( 'emslm_act_save_product_item', 'emslm_nonce' ); ?>
                    <input type="hidden" name="emslm_action" value="save_product_item">
                    <input type="hidden" name="post_id" value="<?php echo (int) $editing['post_id']; ?>">
                    <input type="hidden" name="kind" value="<?php echo esc_attr( $editing['kind'] ); ?>">
                    <input type="hidden" name="slug" value="<?php echo esc_attr( $editing['slug'] ); ?>">

                    <div class="emslm-form-grid">
                        <div class="emslm-field"><label>عنوان محصول</label><input type="text" name="title" value="<?php echo esc_attr( $editing['title'] ); ?>"></div>
                        <div class="emslm-field"><label>قیمت اصلی (تومان)</label><input type="text" name="price" value="<?php echo esc_attr( $editing['price'] ); ?>"></div>
                        <div class="emslm-field"><label>قیمت فروش ویژه (اختیاری)</label><input type="text" name="sale_price" value="<?php echo esc_attr( $editing['sale_price'] ); ?>"></div>
                        <div class="emslm-field"><label>برچسب ویژه (Badge)</label><input type="text" name="badge_text" value="<?php echo esc_attr( $editing['badge_text'] ); ?>"></div>
                        <div class="emslm-field"><label>رنگ شاخص کارت</label><input type="color" name="accent_color" value="<?php echo esc_attr( $editing['accent_color'] ); ?>" style="height:38px;"></div>
                        <div class="emslm-field"><label>نسخه سامانه</label><input type="text" name="version" value="<?php echo esc_attr( $editing['version'] ); ?>"></div>
                        <div class="emslm-field"><label>سقف کاربران مجاز</label><input type="number" name="max_users" value="<?php echo (int) $editing['max_users']; ?>"></div>
                        <div class="emslm-field"><label>مدت اشتراک (روز | ۰ = دائمی)</label><input type="number" name="duration_days" value="<?php echo (int) $editing['duration_days']; ?>"></div>
                        <div class="emslm-field"><label>سقف انتقال سخت‌افزار</label><input type="number" name="max_transfers" value="<?php echo (int) $editing['max_transfers']; ?>"></div>
                        <div class="emslm-field"><label>اعتبار توکن پیش‌نصب (ساعت)</label><input type="number" name="token_ttl" value="<?php echo (int) $editing['token_ttl']; ?>"></div>
                        <div class="emslm-field"><label>متن دکمه خرید (CTA)</label><input type="text" name="cta_label" value="<?php echo esc_attr( $editing['cta_label'] ); ?>"></div>
                        <div class="emslm-field"><label>کد ماژول‌های همراه</label><input type="text" name="included_modules" dir="ltr" value="<?php echo esc_attr( $editing['included_modules'] ); ?>"></div>
                    </div>
                    <div class="emslm-field" style="margin-bottom:12px;"><label>زیرعنوان جذاب فروش (زبان ساده)</label><input type="text" name="subtitle" value="<?php echo esc_attr( $editing['subtitle'] ); ?>"></div>
                    <div class="emslm-field" style="margin-bottom:12px;"><label>مناسب برای چه سازمان‌هایی (بدون اصطلاحات فنی)</label><textarea name="target_audience" rows="2"><?php echo esc_textarea( $editing['target_audience'] ); ?></textarea></div>
                    <div class="emslm-field" style="margin-bottom:12px;"><label>امکانات کلیدی به زبان ساده (هر خط یک مورد برای نمایش تیک‌دار)</label><textarea name="plain_highlights" rows="5"><?php echo esc_textarea( $editing['plain_highlights'] ); ?></textarea></div>
                    <div class="emslm-form-grid">
                        <div class="emslm-field"><label>سرور پیشنهادی (زبان ساده)</label><input type="text" name="hardware_summary" value="<?php echo esc_attr( $editing['hardware_summary'] ); ?>"></div>
                        <div class="emslm-field"><label>سطح پشتیبانی و گارانتی</label><input type="text" name="support_sla" value="<?php echo esc_attr( $editing['support_sla'] ); ?>"></div>
                    </div>
                    <div class="emslm-field" style="margin-bottom:12px;"><label>اقلام تحویلی بلافاصله پس از خرید</label><textarea name="delivery_summary" rows="2"><?php echo esc_textarea( $editing['delivery_summary'] ); ?></textarea></div>
                    <div class="emslm-field" style="margin-bottom:12px;"><label>خلاصه تازه‌های نسخه (زبان ساده)</label><textarea name="changelog_summary" rows="2"><?php echo esc_textarea( $editing['changelog_summary'] ); ?></textarea></div>

                    <hr style="margin:20px 0;border:none;border-top:1px dashed #cbd5e1;">
                    <h3 style="margin:0 0 12px;color:#0F294A;">فیلدهای صفحه نمایشگاهی Rennsport، شماتیک معماری و پرسش‌های متداول (FAQ)</h3>
                    <div class="emslm-form-grid">
                        <div class="emslm-field"><label>برچسب بالای هیرو (Eyebrow)</label><input type="text" name="hero_eyebrow" value="<?php echo esc_attr( $editing['hero_eyebrow'] ?? '' ); ?>"></div>
                        <div class="emslm-field"><label>تیتر اصلی صفحه محصول</label><input type="text" name="hero_headline" value="<?php echo esc_attr( $editing['hero_headline'] ?? '' ); ?>"></div>
                        <div class="emslm-field"><label>شعار انگلیسی زیر بنر گرافیکی</label><input type="text" name="en_tagline" dir="ltr" value="<?php echo esc_attr( $editing['en_tagline'] ?? '' ); ?>"></div>
                        <div class="emslm-field"><label>عنوان انگلیسی شماتیک معماری</label><input type="text" name="schematic_title" dir="ltr" value="<?php echo esc_attr( $editing['schematic_title'] ?? '' ); ?>"></div>
                    </div>
                    <div class="emslm-field" style="margin-bottom:12px;"><label>زیرعنوان هیرو</label><textarea name="hero_subheadline" rows="2"><?php echo esc_textarea( $editing['hero_subheadline'] ?? '' ); ?></textarea></div>
                    <div class="emslm-field" style="margin-bottom:12px;"><label>جمله کلیدی ادیتوریال</label><textarea name="editorial_quote" rows="2"><?php echo esc_textarea( $editing['editorial_quote'] ?? '' ); ?></textarea></div>
                    <div class="emslm-field" style="margin-bottom:12px;"><label>داستان ارزش تجاری ادیتوریال</label><textarea name="editorial_story" rows="2"><?php echo esc_textarea( $editing['editorial_story'] ?? '' ); ?></textarea></div>
                    <div class="emslm-form-grid">
                        <div class="emslm-field"><label>زیرعنوان فارسی شماتیک</label><input type="text" name="schematic_subtitle" value="<?php echo esc_attr( $editing['schematic_subtitle'] ?? '' ); ?>"></div>
                        <div class="emslm-field"><label>توضیح زیر نمودار شماتیک</label><input type="text" name="schematic_caption" value="<?php echo esc_attr( $editing['schematic_caption'] ?? '' ); ?>"></div>
                    </div>
                    <div class="emslm-field" style="margin-bottom:12px;">
                        <label>پرسش‌های متداول اختصاصی این محصول (هر خط یک سوال با قالب: <code>دسته‌بندی | متن سوال | متن پاسخ</code> — خروجی خودکار FAQPage Schema)</label>
                        <textarea name="faqs_lines" rows="8"><?php echo esc_textarea( implode( "\n", $faq_lines_arr ) ); ?></textarea>
                    </div>

                    <div style="display:flex;flex-wrap:wrap;gap:18px;margin-bottom:16px;font-size:13px;">
                        <label><input type="checkbox" name="sticky_bar_enabled" value="1" <?php checked( ! empty( $editing['sticky_bar_enabled'] ) ); ?>> نمایش نوار خرید شناور (Sticky Bar) هنگام اسکرول</label>
                        <label><input type="checkbox" name="auto_sync_copy" value="1" <?php checked( $editing['auto_sync_copy'] ); ?>> همگام‌سازی خودکار هنگام انتشار نسخه‌های جدید</label>
                        <label><input type="checkbox" name="regen_plain_copy" value="1" checked> بازتولید توضیحات کامل و کوتاه محصول از روی همین فیلدها</label>
                    </div>
                    <button type="submit" class="emslm-btn emslm-btn-primary">ذخیره و همگام‌سازی ۳طرفه (افزونه ↔ ووکامرس ↔ المنتور)</button>
                </form>
            </div>
        <?php endif; ?>

        <div class="emslm-prod-grid">
            <?php foreach ( $items as $it ) :
                $edit_studio_url = add_query_arg( array( 'page' => self::PAGE_SLUG, 'tab' => 'products', 'edit_product' => (int) $it['post_id'] ), admin_url( 'admin.php' ) );
                $wc_edit_url     = $it['linked_product_id'] > 0 ? get_edit_post_link( $it['linked_product_id'] ) : '';
                $el_edit_url     = $it['linked_product_id'] > 0 ? add_query_arg( array( 'post' => (int) $it['linked_product_id'], 'action' => 'elementor' ), admin_url( 'post.php' ) ) : '';
                $view_url        = $it['linked_product_id'] > 0 ? get_permalink( $it['linked_product_id'] ) : get_permalink( $it['post_id'] );
            ?>
                <div class="emslm-prod-card" style="--p-accent:<?php echo esc_attr( $it['accent_color'] ); ?>;">
                    <div class="emslm-prod-head">
                        <div>
                            <span class="emslm-tag <?php echo $it['kind'] === 'tier' ? 'emslm-tag-blue' : 'emslm-tag-purple'; ?>"><?php echo $it['kind'] === 'tier' ? 'پله فروش' : 'ماژول افزایشی'; ?> · v<?php echo esc_html( $it['version'] ); ?></span>
                            <h3 class="emslm-prod-title" style="margin-top:6px;"><?php echo esc_html( $it['title'] ); ?></h3>
                        </div>
                        <span class="emslm-tag emslm-tag-ok"><?php echo is_numeric( $it['price'] ) ? esc_html( EMSLM_Calendar::fa_digits( number_format( (float) $it['price'] ) ) ) . ' ت' : '—'; ?></span>
                    </div>
                    <div style="font-size:12px;color:#475569;line-height:1.6;"><?php echo esc_html( $it['subtitle'] ); ?></div>
                    <div style="font-size:11.5px;color:#64748b;">
                        <?php if ( $it['kind'] === 'tier' ) : ?>سقف: <strong><?php echo esc_html( EMSLM_Calendar::fa_digits( number_format( (int) $it['max_users'] ) ) ); ?> کاربر</strong> · <?php endif; ?>
                        شناسه: <code><?php echo esc_html( $it['slug'] ); ?></code> · انتقال: <?php echo (int) $it['max_transfers']; ?> بار
                    </div>
                    <div class="emslm-prod-links">
                        <a class="emslm-btn emslm-btn-primary emslm-btn-sm" href="<?php echo esc_url( $edit_studio_url ); ?>">ویرایش دوطرفه فیلدها</a>
                        <?php if ( $wc_edit_url ) : ?><a class="emslm-btn emslm-btn-ghost emslm-btn-sm" href="<?php echo esc_url( $wc_edit_url ); ?>">ووکامرس</a><?php endif; ?>
                        <?php if ( $el_edit_url && defined( 'ELEMENTOR_VERSION' ) ) : ?><a class="emslm-btn emslm-btn-purple emslm-btn-sm" href="<?php echo esc_url( $el_edit_url ); ?>">ویرایش با المنتور</a><?php endif; ?>
                        <?php if ( $view_url ) : ?><a class="emslm-btn emslm-btn-ghost emslm-btn-sm" href="<?php echo esc_url( $view_url ); ?>" target="_blank">مشاهده</a><?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php
    }

    /* ---------------------------------------------------------------------
     * TAB 5: CRM Customers
     * ------------------------------------------------------------------- */

    private static function render_tab_customers() {
        global $wpdb;
        $view_cid = isset( $_GET['view_customer'] ) ? (int) $_GET['view_customer'] : 0;
        if ( $view_cid > 0 ) {
            $cust = EMSLM_Enterprise::get_customer_by_id( $view_cid );
            if ( $cust ) {
                self::render_customer_360_profile( $cust );
                return;
            }
        }

        $t_cust    = EMSLM_DB::table( 'customers' );
        $t_lic     = EMSLM_DB::table( 'licenses' );
        $t_addon   = EMSLM_DB::table( 'addon_grants' );
        $customers = $wpdb->get_results(
            "SELECT c.*,
                    (SELECT COUNT(*) FROM {$t_lic} l WHERE l.customer_id = c.id) AS lic_count,
                    (SELECT COUNT(*) FROM {$t_addon} a WHERE a.customer_id = c.id AND a.status = 'active') AS addon_count
             FROM {$t_cust} c ORDER BY c.id DESC LIMIT 120",
            ARRAY_A
        );
        $leads     = EMSLM_DB::list_leads( 100 );
        $st_labels = array(
            'new'            => 'جدید',
            'contacted'      => 'تماس گرفته شد',
            'demo_scheduled' => 'دمو زمان‌بندی شد',
            'converted'      => 'تبدیل به مشتری',
            'archived'       => 'بایگانی',
        );
        ?>
        <div class="emslm-card" style="border-top:4px solid #F97316;">
            <div class="emslm-card-head">
                <div>
                    <h2>درخواست‌های دمو و مشاوره مدیران (<?php echo count( $leads ); ?>)</h2>
                    <p class="emslm-card-desc">درخواست‌هایی که از فرم صفحه محصولات یا برگه معرفی مدیرعامل (<code>/epic-managing-system/</code>) ثبت شده‌اند.</p>
                </div>
            </div>
            <?php if ( empty( $leads ) ) : ?>
                <div style="padding:18px;background:#f8fafc;border-radius:10px;color:#64748b;font-size:13px;">هنوز درخواست دمو یا مشاوره‌ای ثبت نشده است.</div>
            <?php else : ?>
                <table class="emslm-table">
                    <thead><tr><th>#</th><th>نام و سازمان</th><th>تماس / پرسنل</th><th>پله موردعلاقه و پیام</th><th>تاریخ ثبت</th><th>وضعیت پیگیری</th></tr></thead>
                    <tbody>
                    <?php foreach ( $leads as $ld ) : ?>
                        <tr>
                            <td>#<?php echo (int) $ld['id']; ?></td>
                            <td>
                                <strong><?php echo esc_html( $ld['organization'] ?: $ld['full_name'] ); ?></strong>
                                <div style="font-size:11.5px;color:#64748b;"><?php echo esc_html( $ld['full_name'] ); ?></div>
                            </td>
                            <td>
                                <strong><?php echo esc_html( $ld['phone'] ); ?></strong>
                                <?php if ( ! empty( $ld['staff_count'] ) ) : ?>
                                    <div style="font-size:11.5px;color:#64748b;">پرسنل: <?php echo esc_html( $ld['staff_count'] ); ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ( ! empty( $ld['interest_slug'] ) ) : ?>
                                    <span class="emslm-tag emslm-tag-blue"><?php echo esc_html( $ld['interest_slug'] ); ?></span>
                                <?php endif; ?>
                                <div style="font-size:12px;color:#334155;margin-top:4px;"><?php echo esc_html( $ld['message'] ?: '—' ); ?></div>
                            </td>
                            <td><?php echo esc_html( EMSLM_Calendar::format_dual( $ld['created_at'], false ) ); ?></td>
                            <td>
                                <form method="post" style="display:flex;gap:6px;align-items:center;">
                                    <?php wp_nonce_field( 'emslm_act_update_lead_status', 'emslm_nonce' ); ?>
                                    <input type="hidden" name="emslm_action" value="update_lead_status">
                                    <input type="hidden" name="lead_id" value="<?php echo (int) $ld['id']; ?>">
                                    <select name="lead_status" style="font-size:12px;padding:4px 8px;">
                                        <?php foreach ( $st_labels as $sk => $sl ) : ?>
                                            <option value="<?php echo esc_attr( $sk ); ?>" <?php selected( $ld['status'], $sk ); ?>><?php echo esc_html( $sl ); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="emslm-btn emslm-btn-ghost emslm-btn-sm">ثبت</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <div class="emslm-card">
            <div class="emslm-card-head">
                <div><h2>ثبت مشتری / سازمان جدید (CRM)</h2></div>
                <a class="emslm-btn emslm-btn-ghost emslm-btn-sm" href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'page' => self::PAGE_SLUG, 'emslm_download' => 'xlsx_customers' ), admin_url( 'admin.php' ) ), 'emslm_dl_xlsx_customers' ) ); ?>">خروجی اکسل مشتریان (.xlsx)</a>
            </div>
            <form method="post">
                <?php wp_nonce_field( 'emslm_act_save_customer', 'emslm_nonce' ); ?>
                <input type="hidden" name="emslm_action" value="save_customer">
                <div class="emslm-form-grid">
                    <div class="emslm-field"><label>نام و نام خانوادگی رابط</label><input type="text" name="full_name" required></div>
                    <div class="emslm-field"><label>نام شرکت / سازمان</label><input type="text" name="company_name"></div>
                    <div class="emslm-field"><label>ایمیل</label><input type="email" name="email"></div>
                    <div class="emslm-field"><label>شماره تماس / موبایل</label><input type="text" name="mobile"></div>
                    <div class="emslm-field"><label>شهر</label><input type="text" name="city"></div>
                    <div class="emslm-field"><label>شماره قرارداد</label><input type="text" name="contract_code"></div>
                </div>
                <div class="emslm-field" style="margin-bottom:12px;"><label>یادداشت قرارداد و پشتیبانی</label><textarea name="notes" rows="2"></textarea></div>
                <button type="submit" class="emslm-btn emslm-btn-primary">ذخیره مشتری سازمانی</button>
            </form>
        </div>

        <div class="emslm-card">
            <div class="emslm-card-head">
                <div>
                    <h3>فهرست مشتریان و سازمان‌ها (<?php echo count( $customers ); ?>)</h3>
                    <p class="emslm-card-desc">برای مدیریت یکپارچه لایسنس‌ها، ماژول‌های افزایشی، سفارش‌های ووکامرس و تیکت‌های ESS روی «پرونده ۳۶۰°» هر مشتری کلیک کنید.</p>
                </div>
            </div>
            <table class="emslm-table">
                <thead><tr><th>شناسه</th><th>سازمان / رابط</th><th>ایمیل و تلفن</th><th>لایسنس / ماژول</th><th>لینک‌های سریع</th><th>مدیریت کامل CRM</th></tr></thead>
                <tbody>
                <?php foreach ( $customers as $c ) :
                    $wp_uid   = (int) ( $c['wp_user_id'] ?? 0 );
                    $view_url = add_query_arg( array( 'page' => self::PAGE_SLUG, 'tab' => 'customers', 'view_customer' => (int) $c['id'] ), admin_url( 'admin.php' ) );
                    $wc_orders_url = $wp_uid > 0
                        ? admin_url( 'admin.php?page=wc-orders&_customer_user=' . $wp_uid )
                        : admin_url( 'admin.php?page=wc-orders&s=' . rawurlencode( (string) $c['email'] ) );
                    ?>
                    <tr>
                        <td>#<?php echo (int) $c['id']; ?></td>
                        <td>
                            <strong><?php echo esc_html( $c['company_name'] ?: $c['full_name'] ); ?></strong>
                            <div style="font-size:11.5px;color:#64748b;"><?php echo esc_html( $c['full_name'] ); ?><?php if ( ! empty( $c['contract_code'] ) ) echo ' — قرارداد: ' . esc_html( $c['contract_code'] ); ?></div>
                        </td>
                        <td><?php echo esc_html( $c['email'] ); ?><br><?php echo esc_html( $c['mobile'] ); ?></td>
                        <td>
                            <span class="emslm-tag emslm-tag-blue"><?php echo (int) ( $c['lic_count'] ?? 0 ); ?> لایسنس</span>
                            <span class="emslm-tag emslm-tag-ok"><?php echo (int) ( $c['addon_count'] ?? 0 ); ?> ماژول</span>
                        </td>
                        <td style="font-size:12px;">
                            <?php if ( $wp_uid > 0 ) : ?>
                                <a href="<?php echo esc_url( get_edit_user_link( $wp_uid ) ); ?>" target="_blank" rel="noopener">حساب وردپرس</a> |
                            <?php endif; ?>
                            <a href="<?php echo esc_url( $wc_orders_url ); ?>" target="_blank" rel="noopener">سفارش‌های ووکامرس</a>
                        </td>
                        <td>
                            <a class="emslm-btn emslm-btn-primary emslm-btn-sm" href="<?php echo esc_url( $view_url ); ?>">پرونده ۳۶۰° و لایسنس‌ها</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    /**
     * Full 360° Customer CRM View:
     * Direct links (WP User / WooCommerce Orders / ESS Tickets) + Inline License Editor + Add-on Manager + Orders & Tickets history.
     */
    private static function render_customer_360_profile( array $c ) {
        global $wpdb;
        $cid      = (int) $c['id'];
        $wp_uid   = (int) ( $c['wp_user_id'] ?? 0 );
        $email    = (string) ( $c['email'] ?? '' );
        if ( $wp_uid <= 0 && $email !== '' ) {
            $u = get_user_by( 'email', $email );
            if ( $u ) {
                $wp_uid = (int) $u->ID;
            }
        }

        $back_url = add_query_arg( array( 'page' => self::PAGE_SLUG, 'tab' => 'customers' ), admin_url( 'admin.php' ) );
        $wp_user_url = $wp_uid > 0 ? get_edit_user_link( $wp_uid ) : '';
        $wc_orders_url = $wp_uid > 0
            ? admin_url( 'admin.php?page=wc-orders&_customer_user=' . $wp_uid )
            : admin_url( 'admin.php?page=wc-orders&s=' . rawurlencode( $email ) );
        $ess_tickets_url = admin_url( 'admin.php?page=ess-tickets' . ( $wp_uid > 0 ? '&user_id=' . $wp_uid : '' ) );

        $t_lic   = EMSLM_DB::table( 'licenses' );
        $t_addon = EMSLM_DB::table( 'addon_grants' );
        $licenses = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t_lic} WHERE customer_id = %d ORDER BY id DESC", $cid ), ARRAY_A );
        $addons   = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t_addon} WHERE customer_id = %d ORDER BY id DESC", $cid ), ARRAY_A );

        // Fetch recent WooCommerce Orders (HPOS compatible via wc_get_orders)
        $wc_orders = array();
        if ( function_exists( 'wc_get_orders' ) ) {
            $q_args = array( 'limit' => 15, 'orderby' => 'date', 'order' => 'DESC' );
            if ( $wp_uid > 0 ) {
                $q_args['customer_id'] = $wp_uid;
            } elseif ( $email !== '' ) {
                $q_args['billing_email'] = $email;
            } else {
                $q_args = array();
            }
            if ( ! empty( $q_args ) ) {
                $wc_orders = wc_get_orders( $q_args );
            }
        }

        // Fetch recent ESS Support Tickets if ESS is installed
        $ess_tickets = array();
        $t_ess_t = "{$wpdb->prefix}ess_tickets";
        if ( $wp_uid > 0 && $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t_ess_t ) ) === $t_ess_t ) {
            $ess_tickets = $wpdb->get_results(
                $wpdb->prepare( "SELECT id, public_code, subject, status, order_id, created_at FROM {$t_ess_t} WHERE user_id = %d ORDER BY id DESC LIMIT 15", $wp_uid ),
                ARRAY_A
            );
        }

        $tiers         = EMSLM_Manifest::get_tiers();
        $all_modules   = EMSLM_Manifest::get_modules();
        $addon_modules = EMSLM_Manifest::get_addon_modules();
        ?>
        <div class="emslm-card" style="border-top:4px solid #2563eb;">
            <div class="emslm-card-head">
                <div>
                    <h2>پرونده ۳۶۰° مشتری: <?php echo esc_html( $c['company_name'] ?: $c['full_name'] ); ?> (#<?php echo $cid; ?>)</h2>
                    <p class="emslm-card-desc">رابط: <?php echo esc_html( $c['full_name'] ); ?> | ایمیل: <?php echo esc_html( $email ?: '—' ); ?> | موبایل: <?php echo esc_html( $c['mobile'] ?: '—' ); ?></p>
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <a class="emslm-btn emslm-btn-ghost emslm-btn-sm" href="<?php echo esc_url( $back_url ); ?>">بازگشت به فهرست CRM</a>
                    <?php if ( $wp_user_url !== '' ) : ?>
                        <a class="emslm-btn emslm-btn-teal emslm-btn-sm" href="<?php echo esc_url( $wp_user_url ); ?>" target="_blank" rel="noopener">حساب کاربری وردپرس (#<?php echo $wp_uid; ?>)</a>
                    <?php endif; ?>
                    <a class="emslm-btn emslm-btn-primary emslm-btn-sm" href="<?php echo esc_url( $wc_orders_url ); ?>" target="_blank" rel="noopener">سفارش‌های ووکامرس (<?php echo count( $wc_orders ); ?>)</a>
                    <a class="emslm-btn emslm-btn-purple emslm-btn-sm" href="<?php echo esc_url( $ess_tickets_url ); ?>" target="_blank" rel="noopener">تیکت‌های ESS (<?php echo count( $ess_tickets ); ?>)</a>
                </div>
            </div>

            <!-- Inline Customer Info Editor -->
            <form method="post" style="margin-top:10px;">
                <?php wp_nonce_field( 'emslm_act_save_customer', 'emslm_nonce' ); ?>
                <input type="hidden" name="emslm_action" value="save_customer">
                <input type="hidden" name="customer_id" value="<?php echo $cid; ?>">
                <input type="hidden" name="return_to_view" value="1">
                <div class="emslm-form-grid">
                    <div class="emslm-field"><label>نام رابط</label><input type="text" name="full_name" value="<?php echo esc_attr( $c['full_name'] ); ?>" required></div>
                    <div class="emslm-field"><label>نام شرکت / سازمان</label><input type="text" name="company_name" value="<?php echo esc_attr( $c['company_name'] ); ?>"></div>
                    <div class="emslm-field"><label>ایمیل</label><input type="email" name="email" value="<?php echo esc_attr( $c['email'] ); ?>"></div>
                    <div class="emslm-field"><label>موبایل</label><input type="text" name="mobile" value="<?php echo esc_attr( $c['mobile'] ); ?>"></div>
                    <div class="emslm-field"><label>شناسه کاربر وردپرس (WP User ID)</label><input type="number" name="wp_user_id" value="<?php echo $wp_uid; ?>"></div>
                    <div class="emslm-field"><label>شهر / کد قرارداد</label><input type="text" name="contract_code" value="<?php echo esc_attr( $c['contract_code'] ); ?>"></div>
                </div>
                <div class="emslm-field" style="margin-bottom:10px;"><label>یادداشت CRM و پشتیبانی</label><textarea name="notes" rows="2"><?php echo esc_textarea( $c['notes'] ); ?></textarea></div>
                <button type="submit" class="emslm-btn emslm-btn-primary emslm-btn-sm">ذخیره تغییرات مشخصات مشتری</button>
            </form>
        </div>

        <!-- Inline License Editor for Customer -->
        <div class="emslm-card">
            <div class="emslm-card-head">
                <div>
                    <h3>لایسنس‌های این مشتری (<?php echo count( $licenses ); ?>) — ویرایشگر کامل مستقیم</h3>
                    <p class="emslm-card-desc">تغییر پله، سقف کاربران، تاریخ انقضا، وضعیت و ماژول‌ها با امضای مجدد Ed25519 و همگام‌سازی خودکار روی سرور مشتری در پالس بعدی.</p>
                </div>
            </div>
            <?php if ( empty( $licenses ) ) : ?>
                <p style="color:#64748b;font-size:13px;">هنوز لایسنسی برای این مشتری صادر نشده است.</p>
            <?php else : ?>
                <?php foreach ( $licenses as $lic ) :
                    $cur_mods = json_decode( (string) $lic['modules_json'], true ) ?: array();
                    $exp_val  = ! empty( $lic['expires_at'] ) ? substr( (string) $lic['expires_at'], 0, 10 ) : '';
                    ?>
                    <div style="border:1px solid #cbd5e1;border-radius:12px;padding:14px;margin-bottom:14px;background:#f8fafc;">
                        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
                            <div>
                                <strong>کلید:</strong> <code dir="ltr" style="font-size:13px;background:#eff6ff;padding:2px 8px;border-radius:6px;"><?php echo esc_html( $lic['license_key'] ); ?></code>
                                &nbsp;|&nbsp; <strong>سریال:</strong> <code><?php echo esc_html( $lic['serial'] ); ?></code>
                                &nbsp;|&nbsp; <span class="emslm-tag <?php echo $lic['status'] === 'active' ? 'emslm-tag-ok' : ( $lic['status'] === 'revoked' ? 'emslm-tag-err' : 'emslm-tag-warn' ); ?>"><?php echo esc_html( $lic['status'] ); ?></span>
                                &nbsp;|&nbsp; انتقال سخت‌افزار: <strong><?php echo (int) $lic['transfer_count']; ?> / <?php echo (int) ( $lic['max_transfers'] ?: 2 ); ?></strong>
                            </div>
                            <div style="display:flex;gap:6px;">
                                <form method="post">
                                    <?php wp_nonce_field( 'emslm_act_reset_transfer_quota', 'emslm_nonce' ); ?>
                                    <input type="hidden" name="emslm_action" value="reset_transfer_quota">
                                    <input type="hidden" name="license_id" value="<?php echo (int) $lic['id']; ?>">
                                    <button type="submit" class="emslm-btn emslm-btn-purple emslm-btn-sm">ریست انتقال (۰/۲)</button>
                                </form>
                                <?php if ( $lic['status'] !== 'revoked' ) : ?>
                                    <form method="post">
                                        <?php wp_nonce_field( 'emslm_act_revoke_license', 'emslm_nonce' ); ?>
                                        <input type="hidden" name="emslm_action" value="revoke_license">
                                        <input type="hidden" name="license_id" value="<?php echo (int) $lic['id']; ?>">
                                        <button type="submit" class="emslm-btn emslm-btn-danger emslm-btn-sm" data-emslm-confirm="آیا از ابطال این لایسنس اطمینان دارید؟">ابطال</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>

                        <form method="post">
                            <?php wp_nonce_field( 'emslm_act_update_license_inline', 'emslm_nonce' ); ?>
                            <input type="hidden" name="emslm_action" value="update_license_inline">
                            <input type="hidden" name="license_id" value="<?php echo (int) $lic['id']; ?>">
                            <input type="hidden" name="view_customer" value="<?php echo $cid; ?>">
                            <div class="emslm-form-grid">
                                <div class="emslm-field">
                                    <label>پله لایسنس</label>
                                    <select name="tier">
                                        <?php foreach ( $tiers as $tk => $tm ) : ?>
                                            <option value="<?php echo esc_attr( $tk ); ?>" <?php selected( $lic['tier'], $tk ); ?>><?php echo esc_html( $tm['titleFa'] ?? $tk ); ?></option>
                                        <?php endforeach; ?>
                                        <option value="trial" <?php selected( $lic['tier'], 'trial' ); ?>>آزمایشی (Trial)</option>
                                    </select>
                                </div>
                                <div class="emslm-field"><label>سقف کاربران</label><input type="number" name="max_users" value="<?php echo (int) $lic['max_users']; ?>" min="1"></div>
                                <div class="emslm-field">
                                    <label>وضعیت</label>
                                    <select name="status">
                                        <option value="active" <?php selected( $lic['status'], 'active' ); ?>>فعال (active)</option>
                                        <option value="pending_bind" <?php selected( $lic['status'], 'pending_bind' ); ?>>در انتظار اتصال (pending_bind)</option>
                                        <option value="suspended" <?php selected( $lic['status'], 'suspended' ); ?>>معلق (suspended)</option>
                                        <option value="revoked" <?php selected( $lic['status'], 'revoked' ); ?>>ابطال‌شده (revoked)</option>
                                    </select>
                                </div>
                                <div class="emslm-field"><label>تاریخ انقضا (میلادی YYYY-MM-DD — خالی=دائمی)</label><input type="date" name="expires_at" value="<?php echo esc_attr( $exp_val ); ?>"></div>
                                <div class="emslm-field"><label>مهلت آفلاین (روز)</label><input type="number" name="offline_grace_days" value="<?php echo (int) $lic['offline_grace_days']; ?>" min="1"></div>
                                <div class="emslm-field"><label>سقف انتقال سرور</label><input type="number" name="max_transfers" value="<?php echo (int) ( $lic['max_transfers'] ?: 2 ); ?>" min="1"></div>
                            </div>
                            <div style="margin:8px 0;font-size:12.5px;">
                                <strong>ماژول‌های فعال روی این لایسنس:</strong>
                                <div style="display:flex;flex-wrap:wrap;gap:10px;margin-top:6px;">
                                    <?php foreach ( $all_modules as $mk => $mm ) : ?>
                                        <label style="display:inline-flex;align-items:center;gap:4px;background:#fff;padding:4px 8px;border:1px solid #cbd5e1;border-radius:8px;">
                                            <input type="checkbox" name="modules[]" value="<?php echo esc_attr( $mk ); ?>" <?php checked( in_array( $mk, $cur_mods, true ) ); ?>>
                                            <?php echo esc_html( $mm['titleFa'] ?? $mk ); ?>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <button type="submit" class="emslm-btn emslm-btn-primary emslm-btn-sm">ذخیره ویرایش لایسنس و امضای مجدد Ed25519</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <!-- Quick Issue New License for this Customer -->
            <details style="margin-top:12px;border:1px dashed #94a3b8;border-radius:10px;padding:12px;">
                <summary style="cursor:pointer;font-weight:bold;color:#1d4ed8;">+ صدور لایسنس جدید مستقیم برای این مشتری</summary>
                <form method="post" style="margin-top:10px;">
                    <?php wp_nonce_field( 'emslm_act_crm_issue_license', 'emslm_nonce' ); ?>
                    <input type="hidden" name="emslm_action" value="crm_issue_license">
                    <input type="hidden" name="customer_id" value="<?php echo $cid; ?>">
                    <div class="emslm-form-grid">
                        <div class="emslm-field">
                            <label>پله فروش</label>
                            <select name="tier">
                                <?php foreach ( $tiers as $tk => $tm ) : ?>
                                    <option value="<?php echo esc_attr( $tk ); ?>"><?php echo esc_html( $tm['titleFa'] ?? $tk ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="emslm-field"><label>سقف کاربران</label><input type="number" name="max_users" value="300" min="1"></div>
                        <div class="emslm-field"><label>مدت اعتبار (روز — ۰=دائمی)</label><input type="number" name="duration_days" value="365" min="0"></div>
                    </div>
                    <button type="submit" class="emslm-btn emslm-btn-teal emslm-btn-sm">صدور فوری لایسنس</button>
                </form>
            </details>
        </div>

        <!-- Inline Add-on Grants Manager -->
        <div class="emslm-card">
            <div class="emslm-card-head">
                <div><h3>ماژول‌های افزایشی (Add-on Grants — <?php echo count( $addons ); ?>)</h3></div>
            </div>
            <?php if ( ! empty( $addons ) ) : ?>
                <table class="emslm-table" style="margin-bottom:12px;">
                    <thead><tr><th>شناسه Grant</th><th>ماژول‌ها</th><th>وضعیت</th><th>تاریخ صدور</th><th>عملیات</th></tr></thead>
                    <tbody>
                    <?php foreach ( $addons as $ad ) :
                        $ad_mods = json_decode( (string) $ad['modules_json'], true ) ?: array();
                        ?>
                        <tr>
                            <td><code><?php echo esc_html( $ad['grant_id'] ); ?></code></td>
                            <td><?php echo esc_html( implode( '، ', $ad_mods ) ); ?></td>
                            <td><span class="emslm-tag <?php echo $ad['status'] === 'active' ? 'emslm-tag-ok' : 'emslm-tag-err'; ?>"><?php echo esc_html( $ad['status'] ); ?></span></td>
                            <td><?php echo esc_html( EMSLM_Calendar::format_dual( $ad['issued_at'], false ) ); ?></td>
                            <td>
                                <?php if ( $ad['status'] === 'active' ) : ?>
                                    <form method="post">
                                        <?php wp_nonce_field( 'emslm_act_revoke_addon_grant_inline', 'emslm_nonce' ); ?>
                                        <input type="hidden" name="emslm_action" value="revoke_addon_grant_inline">
                                        <input type="hidden" name="grant_row_id" value="<?php echo (int) $ad['id']; ?>">
                                        <input type="hidden" name="view_customer" value="<?php echo $cid; ?>">
                                        <button type="submit" class="emslm-btn emslm-btn-danger emslm-btn-sm">ابطال ماژول</button>
                                    </form>
                                <?php else : ?>—<?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>

            <form method="post" style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap;">
                <?php wp_nonce_field( 'emslm_act_crm_issue_addon', 'emslm_nonce' ); ?>
                <input type="hidden" name="emslm_action" value="crm_issue_addon">
                <input type="hidden" name="customer_id" value="<?php echo $cid; ?>">
                <div class="emslm-field" style="min-width:200px;">
                    <label>اتصال به لایسنس مادر</label>
                    <select name="license_id">
                        <option value="0">بدون اتصال به لایسنس خاص</option>
                        <?php foreach ( $licenses as $lic ) : ?>
                            <option value="<?php echo (int) $lic['id']; ?>"><?php echo esc_html( $lic['serial'] . ' (' . $lic['tier'] . ')' ); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="emslm-field">
                    <label>انتخاب ماژول(ها)</label>
                    <div style="display:flex;flex-wrap:wrap;gap:6px;">
                        <?php foreach ( $addon_modules as $mk => $mm ) : ?>
                            <label style="font-size:12px;"><input type="checkbox" name="modules[]" value="<?php echo esc_attr( $mk ); ?>"> <?php echo esc_html( $mm['titleFa'] ?? $mk ); ?></label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <button type="submit" class="emslm-btn emslm-btn-teal emslm-btn-sm">افزودن ماژول افزایشی</button>
            </form>
        </div>

        <!-- WooCommerce Orders & ESS Tickets History Grid -->
        <div class="emslm-grid-2">
            <div class="emslm-card">
                <h3>سفارش‌های ووکامرس این مشتری (<?php echo count( $wc_orders ); ?>)</h3>
                <?php if ( empty( $wc_orders ) ) : ?>
                    <p style="font-size:12.5px;color:#64748b;">سفارشی برای این مشتری یافت نشد.</p>
                <?php else : ?>
                    <table class="emslm-table">
                        <thead><tr><th>سفارش</th><th>وضعیت</th><th>مبلغ</th><th>تحویل خودکار</th></tr></thead>
                        <tbody>
                        <?php foreach ( $wc_orders as $ord ) : ?>
                            <tr>
                                <td><a href="<?php echo esc_url( $ord->get_edit_order_url() ); ?>" target="_blank" rel="noopener"><strong>#<?php echo (int) $ord->get_id(); ?></strong></a></td>
                                <td><?php echo esc_html( wc_get_order_status_name( $ord->get_status() ) ); ?></td>
                                <td><?php echo wp_kses_post( $ord->get_formatted_order_total() ); ?></td>
                                <td><?php echo $ord->get_meta( '_emslm_fulfilled' ) === 'yes' ? '<span class="emslm-tag emslm-tag-ok">تحویل شد</span>' : '<span class="emslm-tag emslm-tag-gray">در انتظار</span>'; ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
            <div class="emslm-card">
                <h3>تیکت‌های پشتیبانی ESS این مشتری (<?php echo count( $ess_tickets ); ?>)</h3>
                <?php if ( empty( $ess_tickets ) ) : ?>
                    <p style="font-size:12.5px;color:#64748b;">تیکت پشتیبانی ثبت‌شده‌ای یافت نشد.</p>
                <?php else : ?>
                    <table class="emslm-table">
                        <thead><tr><th>کد تیکت</th><th>موضوع</th><th>وضعیت</th></tr></thead>
                        <tbody>
                        <?php foreach ( $ess_tickets as $tk ) : ?>
                            <tr>
                                <td><a href="<?php echo esc_url( admin_url( 'admin.php?page=ess-tickets&ticket_id=' . (int) $tk['id'] ) ); ?>" target="_blank" rel="noopener"><code><?php echo esc_html( $tk['public_code'] ); ?></code></a></td>
                                <td><?php echo esc_html( $tk['subject'] ); ?></td>
                                <td><span class="emslm-tag emslm-tag-blue"><?php echo esc_html( $tk['status'] ); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    /* ---------------------------------------------------------------------
     * TAB 6: Release & Update Center + Changelog (Jalali & Gregorian)
     * ------------------------------------------------------------------- */

    private static function render_tab_releases() {
        global $wpdb;
        $releases = $wpdb->get_results( 'SELECT * FROM ' . EMSLM_DB::table( 'releases' ) . ' ORDER BY id DESC LIMIT 20', ARRAY_A );
        $current  = EMSLM_DB::get_current_release();
        $manifest = EMSLM_Manifest::get_data();
        ?>
        <div class="emslm-grid-2">
            <div class="emslm-card">
                <div class="emslm-card-head">
                    <div>
                        <h2>ایمپورت فایل JSON انتشار (elm-v3-update-payload.json)</h2>
                        <p class="emslm-card-desc">بارگذاری مستقیم خروجی کارخانه انتشار پروژه برای فعال‌سازی API بررسی آپدیت سرورهای مشتریان</p>
                    </div>
                </div>
                <form method="post" enctype="multipart/form-data">
                    <?php wp_nonce_field( 'emslm_act_import_release_json', 'emslm_nonce' ); ?>
                    <input type="hidden" name="emslm_action" value="import_release_json">
                    <div class="emslm-field" style="margin-bottom:12px;"><label>آپلود فایل JSON انتشار</label><input type="file" name="release_json_file" accept=".json,application/json"></div>
                    <div class="emslm-field" style="margin-bottom:12px;"><label>یا چسباندن متن JSON</label><textarea name="release_json_text" rows="5" dir="ltr" placeholder='{"version":"4.0.0","android_version_code":40000,...}'></textarea></div>
                    <button type="submit" class="emslm-btn emslm-btn-primary">ثبت و انتشار نسخه جدید در مرکز آپدیت</button>
                </form>
            </div>

            <div class="emslm-card">
                <div class="emslm-card-head">
                    <div>
                        <h2>وضعیت نسخه فعال جاری در API آپدیت</h2>
                        <p class="emslm-card-desc">مسیر بررسی آپدیت سرورهای اپیک: <code>/wp-json/emslm/v1/updates</code></p>
                    </div>
                </div>
                <?php if ( $current ) :
                    $deliv = json_decode( (string) $current['deliverables_json'], true ) ?: array();
                    $mods  = json_decode( (string) $current['modules_json'], true ) ?: array();
                ?>
                    <p>
                        <strong>نسخه جاری:</strong> <span class="emslm-tag emslm-tag-blue">v<?php echo esc_html( $current['version'] ); ?></span>
                        &nbsp;<strong>کد اندروید:</strong> <?php echo (int) $current['android_version_code']; ?>
                        &nbsp;<strong>تاریخ:</strong> <?php echo esc_html( $current['release_date_jalali'] . ' (' . $current['release_date_gregorian'] . ')' ); ?>
                    </p>
                    <p>
                        <strong>وضعیت بیلد مجدد APK اندروید:</strong>
                        <?php echo (int) $current['android_rebuild_required'] === 1 ? '<span class="emslm-tag emslm-tag-warn">الزامی (androidRebuildRequired = true)</span>' : '<span class="emslm-tag emslm-tag-ok">فقط آپدیت سرور</span>'; ?>
                    </p>
                    <?php if ( ! empty( $current['android_rebuild_reason'] ) ) : ?>
                        <p style="font-size:12.5px;color:#475569;"><?php echo esc_html( $current['android_rebuild_reason'] ); ?></p>
                    <?php endif; ?>
                    <?php if ( ! empty( $deliv ) ) : ?>
                        <div class="emslm-terminal"><?php echo esc_html( wp_json_encode( $deliv, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ); ?></div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="emslm-card">
            <div class="emslm-card-head"><h3>تاریخچه تغییرات کامل (Changelog — شمسی و میلادی) و نسخه‌های تفکیکی ماژول‌ها</h3></div>
            <?php foreach ( $manifest['changelog'] as $cl ) : ?>
                <div style="border:1px solid #e2e8f0;border-right:4px solid #2563eb;border-radius:12px;padding:16px;margin-bottom:14px;background:#f8fafc;">
                    <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px;">
                        <strong>نسخه v<?php echo esc_html( $cl['version'] ); ?> (Build <?php echo (int) $cl['androidVersionCode']; ?>)</strong>
                        <span class="emslm-tag emslm-tag-blue"><?php echo esc_html( $cl['dateJalali'] . ' (' . $cl['dateGregorian'] . ')' ); ?></span>
                    </div>
                    <p style="margin:8px 0;font-size:13px;"><?php echo esc_html( $cl['summaryFa'] ); ?></p>
                    <ul style="margin:8px 0 0 0;padding-right:18px;font-size:12.5px;line-height:1.8;">
                        <?php foreach ( (array) $cl['globalChangesFa'] as $g ) : ?>
                            <li><?php echo esc_html( $g ); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endforeach; ?>
        </div>
        <?php
    }

    /* ---------------------------------------------------------------------
     * TAB 7: Encrypted Database Backup (AES-256-GCM) & Selective Restore
     * ------------------------------------------------------------------- */

    private static function render_tab_backups() {
        $backups = EMSLM_Backup::list_backups( 30 );
        $cron_on = (int) get_option( 'emslm_backup_cron_enabled', 1 );
        $freq    = (string) get_option( 'emslm_backup_cron_freq', 'daily' );
        $keep    = (int) get_option( 'emslm_backup_retention_count', 14 );
        ?>
        <div class="emslm-grid-2">
            <div class="emslm-card">
                <div class="emslm-card-head">
                    <div>
                        <h2>بکاپ فوری دیتابیس افزونه (JSON + SQL + SHA-256)</h2>
                        <p class="emslm-card-desc">پشتیبان‌گیری ایمن با رمزنگاری اختیاری AES-256-GCM برای حفاظت از کلید خصوصی Ed25519</p>
                    </div>
                </div>
                <form method="post">
                    <?php wp_nonce_field( 'emslm_act_create_backup', 'emslm_nonce' ); ?>
                    <input type="hidden" name="emslm_action" value="create_backup">
                    <div class="emslm-field" style="margin-bottom:12px;">
                        <label>توضیحات بکاپ (اختیاری)</label>
                        <input type="text" name="backup_notes" placeholder="مثلاً بکاپ پیش از ارتقای سرور yektap.ir">
                    </div>
                    <div style="display:flex;flex-direction:column;gap:8px;margin-bottom:12px;font-size:13px;">
                        <label><input type="checkbox" name="include_keys" value="1" checked> شامل کلیدهای امضای دیجیتال Ed25519</label>
                        <label><input type="checkbox" id="emslm-backup-encrypt-toggle" name="encrypt_backup" value="1"> <strong>رمزنگاری فایل با AES-256-GCM + PBKDF2-SHA256</strong> (توصیه‌شده هنگام شامل بودن کلید خصوصی)</label>
                    </div>
                    <div class="emslm-field" id="emslm-backup-pass-wrap" style="display:none;margin-bottom:12px;">
                        <label>رمز عبور رمزنگاری (حداقل ۸ کاراکتر — حتماً در جای امن ذخیره کنید)</label>
                        <input type="password" name="backup_password" minlength="8" autocomplete="new-password">
                    </div>
                    <button type="submit" class="emslm-btn emslm-btn-teal">ایجاد بکاپ کامل با هش SHA-256</button>
                </form>

                <hr style="margin:20px 0;border:none;border-top:1px solid #e2e8f0;">
                <h3 style="margin:0 0 10px;font-size:14.5px;">زمان‌بند خودکار بکاپ (WP-Cron)</h3>
                <form method="post">
                    <?php wp_nonce_field( 'emslm_act_save_backup_schedule', 'emslm_nonce' ); ?>
                    <input type="hidden" name="emslm_action" value="save_backup_schedule">
                    <div class="emslm-form-grid">
                        <div class="emslm-field">
                            <label>دوره اجرا</label>
                            <select name="cron_freq">
                                <option value="daily" <?php selected( $freq, 'daily' ); ?>>روزانه</option>
                                <option value="twicedaily" <?php selected( $freq, 'twicedaily' ); ?>>دوبار در روز</option>
                                <option value="weekly" <?php selected( $freq, 'weekly' ); ?>>هفتگی</option>
                            </select>
                        </div>
                        <div class="emslm-field"><label>تعداد بکاپ نگهداری‌شده</label><input type="number" name="retention_count" value="<?php echo (int) $keep; ?>" min="3" max="90"></div>
                    </div>
                    <label style="display:block;margin-bottom:12px;font-size:13px;"><input type="checkbox" name="cron_enabled" value="1" <?php checked( $cron_on === 1 ); ?>> فعال بودن بکاپ خودکار WP-Cron</label>
                    <button type="submit" class="emslm-btn emslm-btn-ghost">ذخیره زمان‌بند</button>
                </form>
            </div>

            <div class="emslm-card">
                <div class="emslm-card-head">
                    <div>
                        <h2>بازیابی انتخابی با اسنپ‌شات ایمنی خودکار</h2>
                        <p class="emslm-card-desc">پیش از Restore، هش SHA-256 بررسی و یک اسنپ‌شات ایمنی خودکار ذخیره می‌شود</p>
                    </div>
                </div>
                <form method="post" enctype="multipart/form-data">
                    <?php wp_nonce_field( 'emslm_act_restore_backup', 'emslm_nonce' ); ?>
                    <input type="hidden" name="emslm_action" value="restore_backup">
                    <div class="emslm-field" style="margin-bottom:12px;">
                        <label>آپلود فایل بکاپ (.emslm.json یا .emslm.enc.json)</label>
                        <input type="file" name="restore_file" accept=".json">
                    </div>
                    <div class="emslm-field" style="margin-bottom:12px;">
                        <label>یا انتخاب از بکاپ‌های ذخیره‌شده روی سرور</label>
                        <select name="backup_id">
                            <option value="0">— انتخاب فایل از آرشیو —</option>
                            <?php foreach ( $backups as $b ) : ?>
                                <option value="<?php echo (int) $b['id']; ?>"><?php echo esc_html( $b['filename'] . ' (' . EMSLM_Calendar::format_dual( $b['created_at'] ) . ')' ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="emslm-field" style="margin-bottom:12px;">
                        <label>رمز عبور رمزگشایی (فقط برای بکاپ‌های AES-256-GCM)</label>
                        <input type="password" name="restore_password" autocomplete="off">
                    </div>
                    <div style="background:#fffbeb;border:1px solid #fde68a;border-radius:10px;padding:12px;margin-bottom:14px;font-size:12.5px;">
                        <label><input type="checkbox" name="restore_keys" value="1"> <strong>بازیابی کلیدهای خصوصی Ed25519 نیز انجام شود</strong> (در حالت بدون تیک، فقط مشتریان/لایسنس‌ها بازیابی شده و کلید امضای فعلی سرور دست‌نخورده می‌ماند)</label>
                    </div>
                    <button type="submit" class="emslm-btn emslm-btn-amber" data-emslm-confirm="ابتدا اسنپ‌شات ایمنی گرفته شده و سپس بازیابی اجرا می‌شود. ادامه می‌دهید؟">اعتبارسنجی SHA-256 و اجرای بازیابی</button>
                </form>
            </div>
        </div>

        <div class="emslm-card">
            <div class="emslm-card-head"><h3>آرشیو بکاپ‌های ثبت‌شده (محافظت‌شده با .htaccess Deny All)</h3></div>
            <table class="emslm-table">
                <thead><tr><th>نام فایل</th><th>رمزنگاری / کلید</th><th>هش SHA-256</th><th>زمان ایجاد</th><th>دانلود</th></tr></thead>
                <tbody>
                <?php if ( empty( $backups ) ) : ?>
                    <tr><td colspan="5" style="text-align:center;color:#64748b;">هنوز بکاپی ایجاد نشده است.</td></tr>
                <?php else : foreach ( $backups as $b ) : ?>
                    <tr>
                        <td><strong><?php echo esc_html( $b['filename'] ); ?></strong><div style="font-size:11px;color:#64748b;"><?php echo esc_html( size_format( (int) $b['size_bytes'] ) . ' · ' . $b['trigger_type'] ); ?></div></td>
                        <td>
                            <?php echo (int) $b['is_encrypted'] === 1 ? '<span class="emslm-tag emslm-tag-ok">AES-256-GCM</span>' : '<span class="emslm-tag emslm-tag-gray">عادی</span>'; ?>
                            <?php echo (int) $b['includes_keys'] === 1 ? ' <span class="emslm-tag emslm-tag-purple">دارای کلید</span>' : ''; ?>
                        </td>
                        <td style="font-family:monospace;font-size:11px;" dir="ltr"><?php echo esc_html( substr( $b['sha256'], 0, 24 ) ); ?>...</td>
                        <td><?php echo esc_html( EMSLM_Calendar::format_dual( $b['created_at'] ) ); ?></td>
                        <td><a class="emslm-btn emslm-btn-ghost emslm-btn-sm" href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'page' => self::PAGE_SLUG, 'emslm_download' => 'backup_file', 'id' => (int) $b['id'] ), admin_url( 'admin.php' ) ), 'emslm_dl_backup_file' ) ); ?>">دانلود</a></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    /* ---------------------------------------------------------------------
     * TAB 8: Immutable Audit Log & XLSX Exports
     * ------------------------------------------------------------------- */

    private static function render_tab_audit_export() {
        global $wpdb;
        $logs = $wpdb->get_results( 'SELECT * FROM ' . EMSLM_DB::table( 'audit_log' ) . ' ORDER BY id DESC LIMIT 120', ARRAY_A );
        ?>
        <div class="emslm-card">
            <div class="emslm-card-head">
                <div>
                    <h2>لاگ ممیزی کامل عملیات و خروجی اکسل واقعی (.xlsx)</h2>
                    <p class="emslm-card-desc">ثبت غیرقابل‌حذف تمام صدورها، ابطال‌ها، انتقال سخت‌افزار، ریست سهمیه ۰ از ۲، بکاپ/بازیابی و مهاجرت</p>
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <a class="emslm-btn emslm-btn-teal emslm-btn-sm" href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'page' => self::PAGE_SLUG, 'emslm_download' => 'xlsx_licenses' ), admin_url( 'admin.php' ) ), 'emslm_dl_xlsx_licenses' ) ); ?>">اکسل لایسنس‌ها (.xlsx)</a>
                    <a class="emslm-btn emslm-btn-primary emslm-btn-sm" href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'page' => self::PAGE_SLUG, 'emslm_download' => 'xlsx_customers' ), admin_url( 'admin.php' ) ), 'emslm_dl_xlsx_customers' ) ); ?>">اکسل مشتریان (.xlsx)</a>
                    <a class="emslm-btn emslm-btn-ghost emslm-btn-sm" href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'page' => self::PAGE_SLUG, 'emslm_download' => 'xlsx_audit' ), admin_url( 'admin.php' ) ), 'emslm_dl_xlsx_audit' ) ); ?>">اکسل لاگ ممیزی (.xlsx)</a>
                </div>
            </div>
            <div class="emslm-table-wrap">
                <table class="emslm-table">
                    <thead><tr><th>زمان (شمسی و میلادی)</th><th>نوع رویداد</th><th>کاربر / IP</th><th>شرح عملیات</th></tr></thead>
                    <tbody>
                    <?php foreach ( $logs as $lg ) :
                        $sc = $lg['severity'] === 'critical' ? 'emslm-tag-err' : ( $lg['severity'] === 'warn' ? 'emslm-tag-warn' : 'emslm-tag-blue' );
                    ?>
                        <tr>
                            <td style="white-space:nowrap;"><?php echo esc_html( EMSLM_Calendar::format_dual( $lg['created_at'] ) ); ?></td>
                            <td><span class="emslm-tag <?php echo esc_attr( $sc ); ?>"><?php echo esc_html( $lg['event_type'] ); ?></span></td>
                            <td><?php echo esc_html( $lg['actor_name'] ); ?><div style="font-size:11px;color:#64748b;" dir="ltr"><?php echo esc_html( $lg['ip_address'] ); ?></div></td>
                            <td><?php echo esc_html( $lg['summary'] ); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php
    }

    /* ---------------------------------------------------------------------
     * TAB 9: AIOS Firewall Shield, Ed25519 Keys, wp_elm_* Migration & Built-in Help
     * ------------------------------------------------------------------- */

    private static function render_tab_settings_help( $key_row ) {
        $legacy = EMSLM_DB::inspect_legacy_elm_tables();
        $diag   = get_transient( 'emslm_aios_self_test_cache' );
        $compat = (int) get_option( 'emslm_enable_elm_compat_routes', 1 );
        ?>
        <div class="emslm-grid-2">
            <!-- AIOS Compatibility & Live Diagnostic -->
            <div class="emslm-card">
                <div class="emslm-card-head">
                    <div>
                        <h2>سپر سه‌لایه سازگاری با All-In-One Security (AIOS)</h2>
                        <p class="emslm-card-desc">تضمین عبور ۱۰۰٪ درخواست‌های سرور اپیک از فایروال و مسدودکننده REST در AIOS</p>
                    </div>
                </div>
                <p style="font-size:13px;line-height:1.7;">
                    <strong>وضعیت فعلی:</strong>
                    <?php echo EMSLM_AIOS_Compat::is_aios_active() ? '<span class="emslm-tag emslm-tag-blue">AIOS روی سایت فعال است</span>' : '<span class="emslm-tag emslm-tag-gray">AIOS شناسایی نشد</span>'; ?>
                    &nbsp;
                    <?php echo EMSLM_AIOS_Compat::is_mu_bridge_installed() ? '<span class="emslm-tag emslm-tag-ok">MU-Plugin نصب است</span>' : '<span class="emslm-tag emslm-tag-warn">MU-Plugin نصب نشده</span>'; ?>
                </p>
                <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:14px;">
                    <form method="post">
                        <?php wp_nonce_field( 'emslm_act_install_aios_mu', 'emslm_nonce' ); ?>
                        <input type="hidden" name="emslm_action" value="install_aios_mu">
                        <button type="submit" class="emslm-btn emslm-btn-teal">نصب / بروزرسانی خودکار MU-Plugin سپر AIOS</button>
                    </form>
                    <form method="post">
                        <?php wp_nonce_field( 'emslm_act_run_aios_diagnostic', 'emslm_nonce' ); ?>
                        <input type="hidden" name="emslm_action" value="run_aios_diagnostic">
                        <button type="submit" class="emslm-btn emslm-btn-primary">اجرای تست زنده عبور از فایروال AIOS</button>
                    </form>
                </div>

                <?php if ( is_array( $diag ) && ! empty( $diag['transports'] ) ) : ?>
                    <table class="emslm-table" style="margin-bottom:14px;">
                        <thead><tr><th>لایه ارتباطی</th><th>وضعیت</th><th>جزئیات</th></tr></thead>
                        <tbody>
                        <?php foreach ( $diag['transports'] as $tk => $tr ) : ?>
                            <tr>
                                <td><strong><?php echo esc_html( $tk ); ?></strong></td>
                                <td><span class="emslm-tag <?php echo $tr['ok'] ? 'emslm-tag-ok' : 'emslm-tag-err'; ?>"><?php echo $tr['ok'] ? 'سالم (200)' : 'مسدود (' . (int) $tr['status'] . ')'; ?></span></td>
                                <td style="font-size:11.5px;"><?php echo esc_html( $tr['detail'] ); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>

                <form method="post">
                    <?php wp_nonce_field( 'emslm_act_save_compat_settings', 'emslm_nonce' ); ?>
                    <input type="hidden" name="emslm_action" value="save_compat_settings">
                    <label style="display:block;margin-bottom:10px;font-size:13px;">
                        <input type="checkbox" name="enable_elm_compat" value="1" <?php checked( $compat === 1 ); ?>>
                        فعال بودن مسیر سازگاری <code>/wp-json/elm/v1/enterprise/*</code> (با تشخیص خودکار عدم تداخل با افزونه قبلی)
                    </label>
                    <button type="submit" class="emslm-btn emslm-btn-ghost emslm-btn-sm">ذخیره تنظیمات مسیر REST</button>
                </form>
            </div>

            <!-- One-Click wp_elm_* Migration + Ed25519 Key Manager -->
            <div class="emslm-card">
                <div class="emslm-card-head">
                    <div>
                        <h2>مهاجرت یک‌کلیک از افزونه قبلی (wp_elm_*) و کلید Ed25519</h2>
                        <p class="emslm-card-desc">انتقال بدون حذف و بدون تغییر کلیدها و لایسنس‌های قبلی yektap.ir</p>
                    </div>
                </div>
                <?php if ( $legacy['available'] ) : ?>
                    <div style="background:#f5f3ff;border:1px solid #ddd6fe;border-radius:12px;padding:14px;margin-bottom:16px;">
                        <strong>جداول افزونه قبلی شناسایی شد:</strong>
                        کلید خصوصی=<?php echo $legacy['has_key'] ? 'بله' : 'خیر'; ?> | مشتریان=<?php echo (int) $legacy['customers']; ?> | لایسنس‌ها=<?php echo (int) $legacy['licenses']; ?> | توکن‌ها=<?php echo (int) $legacy['install_tokens']; ?> | افزونه‌ها=<?php echo (int) $legacy['addon_grants']; ?>
                        <form method="post" style="margin-top:10px;">
                            <?php wp_nonce_field( 'emslm_act_migrate_from_elm', 'emslm_nonce' ); ?>
                            <input type="hidden" name="emslm_action" value="migrate_from_elm">
                            <label style="display:block;margin-bottom:8px;font-size:12.5px;"><input type="checkbox" name="import_key" value="1" checked> انتقال جفت‌کلید Ed25519 فعلی yektap.ir (تضمین کارکرد بدون بیلد مجدد سرورها)</label>
                            <button type="submit" class="emslm-btn emslm-btn-purple" data-emslm-confirm="داده‌ها از wp_elm_* به wp_emslm_* کپی می‌شوند (جداول قبلی دست‌نخورده می‌مانند). ادامه؟">اجرای مهاجرت یک‌کلیک بدون تخریب</button>
                        </form>
                    </div>
                <?php endif; ?>

                <form method="post">
                    <?php wp_nonce_field( 'emslm_act_import_or_generate_key', 'emslm_nonce' ); ?>
                    <input type="hidden" name="emslm_action" value="import_or_generate_key">
                    <div class="emslm-field" style="margin-bottom:10px;">
                        <label>ایمپورت کلید خصوصی Ed25519 (Base64 ۶۴ بایتی یا Seed ۶۴ کاراکتری Hex — خالی بگذارید تا جفت‌کلید جدید ساخته شود)</label>
                        <input type="password" name="secret_key_input" dir="ltr" autocomplete="new-password" placeholder="Base64 64-byte secret key OR 64-char hex seed">
                    </div>
                    <div class="emslm-field" style="margin-bottom:12px;">
                        <label>برچسب کلید</label>
                        <input type="text" name="key_label" value="کلید اصلی امضای Ed25519 سایت yektap.ir">
                    </div>
                    <button type="submit" class="emslm-btn emslm-btn-primary">ذخیره / تولید جفت‌کلید Ed25519</button>
                </form>
            </div>
        </div>

        <!-- WooCommerce Auto-Fulfillment & ESS Integration Settings -->
        <?php
        $wc_trig = EMSLM_WooCommerce::get_fulfillment_trigger();
        $wc_ess  = (int) get_option( 'emslm_wc_auto_ess_ticket', 1 );
        $wc_tg   = (int) get_option( 'emslm_wc_auto_telegram', 1 );
        $wc_sms  = (int) get_option( 'emslm_wc_auto_sms_alert', 1 );
        ?>
        <div class="emslm-card" style="border-top:4px solid #0d9488;">
            <div class="emslm-card-head">
                <div>
                    <h2>تنظیمات تحویل خودکار ووکامرس و اتصال به ESS (نسخه ۴.۴)</h2>
                    <p class="emslm-card-desc">کنترل زمان صدور خودکار لایسنس، ایجاد تیکت پشتیبانی ESS، ارسال تلگرام و پیامک هشدار امن</p>
                </div>
            </div>
            <form method="post">
                <?php wp_nonce_field( 'emslm_act_save_wc_fulfillment_settings', 'emslm_nonce' ); ?>
                <input type="hidden" name="emslm_action" value="save_wc_fulfillment_settings">
                <div class="emslm-form-grid">
                    <div class="emslm-field">
                        <label>وضعیت سفارش برای تریگر صدور خودکار (Idempotent)</label>
                        <select name="wc_fulfillment_trigger">
                            <option value="both" <?php selected( $wc_trig, 'both' ); ?>>هر دو وضعیت: «در حال انجام (Processing)» یا «تکمیل‌شده (Completed)» (پیشنهادی)</option>
                            <option value="processing" <?php selected( $wc_trig, 'processing' ); ?>>فقط هنگام «در حال انجام (Processing)» / تایید پرداخت</option>
                            <option value="completed" <?php selected( $wc_trig, 'completed' ); ?>>فقط هنگام «تکمیل‌شده (Completed)»</option>
                        </select>
                    </div>
                </div>
                <div style="display:flex;flex-direction:column;gap:8px;margin:10px 0 14px;font-size:13px;">
                    <label><input type="checkbox" name="wc_auto_ess_ticket" value="1" <?php checked( $wc_ess === 1 ); ?>> ایجاد خودکار <strong>تیکت پشتیبانی در ESS</strong> حاوی کلید لایسنس، توکن ۷۲ ساعته و ماژول‌ها</label>
                    <label><input type="checkbox" name="wc_auto_telegram" value="1" <?php checked( $wc_tg === 1 ); ?>> ارسال خودکار خلاصه لایسنس و لینک پیشخوان به <strong>ربات تلگرام ESS</strong> (در صورت اتصال حساب کاربر)</label>
                    <label><input type="checkbox" name="wc_auto_sms_alert" value="1" <?php checked( $wc_sms === 1 ); ?>> ارسال <strong>پیامک هشدار (Alert-Only SMS)</strong> برای اطلاع‌رسانی به مشتری جهت مراجعه به سایت/تیکت <em>(کلید لایسنس و توکن هرگز در متن پیامک ارسال نمی‌شود)</em></label>
                </div>
                <button type="submit" class="emslm-btn emslm-btn-teal">ذخیره تنظیمات تحویل خودکار ووکامرس</button>
            </form>
        </div>

        <!-- Built-in Quick Help Guide -->
        <div class="emslm-card">
            <div class="emslm-card-head">
                <div>
                    <h2>راهنمای گام‌به‌گام داخلی استقرار، ووکامرس، المنتور پرو و AIOS</h2>
                    <p class="emslm-card-desc">چک‌لیست عملیاتی سریع برای تیم فنی yektap.ir</p>
                </div>
            </div>
            <ol style="line-height:2;font-size:13px;padding-right:20px;">
                <li><strong>مهاجرت بدون ریسک از افزونه قبلی:</strong> افزونه جدید در کنار افزونه قبلی نصب می‌شود. دکمه «اجرای مهاجرت یک‌کلیک» در بالا را بزنید تا کلید Ed25519 و لایسنس‌های قبلی بدون حذف به <code>wp_emslm_*</code> منتقل شوند؛ سپس می‌توانید افزونه قبلی را غیرفعال کنید.</li>
                <li><strong>سازگاری کامل با AIOS:</strong> روی دکمه «نصب خودکار MU-Plugin» و سپس «تست زنده عبور از فایروال AIOS» کلیک کنید. اگر هرکدام از مسیرهای <code>/wp-json/emslm/v1/health</code> یا <code>/?emslm_api=health</code> کد <code>200</code> داد، ارتباط آنلاین سرورهای مشتریان ۱۰۰٪ تضمین است.</li>
                <li><strong>محصولات تخصصی ووکامرس و المنتور پرو:</strong> به تب <strong>«محصولات ووکامرس و المنتور»</strong> بروید و دکمه «شناسایی، ساخت و همگام‌سازی ۱۰ محصول تخصصی» را بزنید. تمامی ۵ پله فروش و ۵ ماژول پولی با توضیحات ساده و غیرفنی ساخته می‌شوند. در <strong>المنتور پرو</strong> از ابزارک‌های دسته «سیستم مدیریتی اپیک (EMSLM)» و <strong>Dynamic Tags</strong> برای طراحی دلخواه صفحات فروش و قالب تک‌محصول استفاده کنید.</li>
                <li><strong>انتقال سخت‌افزار و ریست شمارنده ۰ از ۲:</strong> در تب «لایسنس‌ها و توکن‌ها»، هر لایسنس سقف ۲ بار انتقال دارد و مدیر هر زمان با دکمه بنفش <strong>«ریست انتقال به ۰ از ۲»</strong> می‌تواند سهمیه را بازنشانی کند.</li>
                <li><strong>بکاپ رمزنگاری‌شده AES-256-GCM:</strong> پیش از هر تغییر مهم روی هاست، از تب «بکاپ رمزنگاری‌شده» یک نسخه رمزنگاری‌شده دانلود و نگهداری کنید. حذف یا آپدیت افزونه هرگز جداول <code>wp_emslm_*</code> را پاک نمی‌کند.</li>
            </ol>
        </div>
        <?php
    }
}
