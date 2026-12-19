<?php
/**
 * Epic SmartConnect Core Engine (Dynamic-IP Always-On Tunnel & Subscription Manager)
 *
 * - Secure random customer endpoints: https://yektap.ir/epic-c-<8hex>/
 * - Cryptographic HMAC-SHA256 Agent Check-In with ±120s Timestamp + Single-Use Nonce anti-replay + Rate-Limit lockout
 * - 3-Tier WAN IP & CGNAT detection (Modem UPnP/SSDP vs yektap.ir self-endpoint vs public fallback)
 * - Two-Way Health Check (Heartbeat + CGNAT + Port Forwarding + Pinned Self-Signed TLS SHA-256 + Latency)
 * - 3-Day Grace Period + Expiry Lifecycle Cron + Deduplicated ESS Support Ticket & Alert-Only SMS/Email notices
 * - One-Click Standalone Windows PowerShell Service & Linux systemd Agent script generator
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class EMSLM_SmartConnect {

    const CRON_HOOK        = 'emslm_smartconnect_daily_lifecycle';
    const GRACE_DAYS       = 3;
    const HMAC_WINDOW_SEC  = 120;
    const MAX_HMAC_FAILS   = 10;
    const LOCKOUT_MINUTES  = 15;
    const DEFAULT_REDIRECT_MONTHLY_TOMAN   = 400000;
    const DEFAULT_REDIRECT_QUARTERLY_TOMAN = 1000000;
    const DEFAULT_REDIRECT_ANNUAL_TOMAN    = 3600000;
    const DEFAULT_MONTHLY_PRICE_TOMAN      = 950000;
    const DEFAULT_ANNUAL_STD_PRICE_TOMAN   = 10000000;
    const DEFAULT_ANNUAL_PRICE_TOMAN       = 16000000;

    public static function init() {
        add_action( 'rest_api_init', array( __CLASS__, 'register_rest_routes' ) );
        add_action( self::CRON_HOOK, array( __CLASS__, 'run_daily_lifecycle' ) );
        self::ensure_cron_scheduled();

        // Customer My Account AJAX endpoints (strict ownership + nonce verified)
        add_action( 'wp_ajax_emslm_sc_customer_health', array( __CLASS__, 'ajax_customer_health_check' ) );
        add_action( 'wp_ajax_emslm_sc_customer_update', array( __CLASS__, 'ajax_customer_update_settings' ) );
        add_action( 'wp_ajax_emslm_sc_start_trial', array( __CLASS__, 'ajax_start_free_trial' ) );
        add_action( 'wp_ajax_emslm_sc_download_agent', array( __CLASS__, 'ajax_download_agent_script' ) );
    }

    public static function ensure_cron_scheduled() {
        if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
            wp_schedule_event( time() + 600, 'hourly', self::CRON_HOOK );
        }
    }

    public static function get_allowed_routing_modes() {
        return array( 'reverse_proxy', 'instant_307', 'smart_hybrid' );
    }

    public static function get_routing_mode_label( $mode ) {
        if ( $mode === 'instant_307' ) {
            return 'ریدایرکت لحظه‌ای 307 (اکونومی · ترافیک نامحدود)';
        }
        if ( $mode === 'smart_hybrid' ) {
            return 'ترکیبی هوشمند (SSL پروکسی + ریدایرکت فایل/رسانه)';
        }
        return 'پروکسی معکوس HTTPS (SSL دائمی yektap.ir)';
    }

    public static function get_plans() {
        return array(
            'trial_7d' => array(
                'id'              => 'trial_7d',
                'tierGroup'       => 'trial',
                'titleFa'         => 'دوره آزمایشی رایگان ۷ روزه SmartConnect',
                'shortFa'         => 'تست رایگان ۷ روزه (پروکسی + 307)',
                'days'            => 7,
                'priceToman'      => 0,
                'quotaGb'         => 20,
                'routingMode'     => 'reverse_proxy',
                'allowModeSwitch' => true,
                'isTrial'         => true,
                'badgeFa'         => 'شروع بدون ریسک',
            ),
            // --- Economy Tier: Instant 307 Redirect (Unlimited Traffic, Native WebSocket/LiveKit) ---
            'redirect_monthly' => array(
                'id'              => 'redirect_monthly',
                'tierGroup'       => 'economy_307',
                'titleFa'         => 'اشتراک ماهانه SmartConnect اکونومی (ریدایرکت لحظه‌ای 307 نامحدود)',
                'shortFa'         => 'اکونومی 307 — ماهانه',
                'days'            => 30,
                'priceToman'      => self::DEFAULT_REDIRECT_MONTHLY_TOMAN,
                'quotaGb'         => 0,
                'routingMode'     => 'instant_307',
                'allowModeSwitch' => false,
                'isTrial'         => false,
                'badgeFa'         => 'اکونومی · ترافیک نامحدود',
            ),
            'redirect_quarterly' => array(
                'id'              => 'redirect_quarterly',
                'tierGroup'       => 'economy_307',
                'titleFa'         => 'اشتراک ۳ ماهه SmartConnect اکونومی (ریدایرکت لحظه‌ای 307 نامحدود)',
                'shortFa'         => 'اکونومی 307 — ۳ ماهه',
                'days'            => 90,
                'priceToman'      => self::DEFAULT_REDIRECT_QUARTERLY_TOMAN,
                'quotaGb'         => 0,
                'routingMode'     => 'instant_307',
                'allowModeSwitch' => false,
                'isTrial'         => false,
                'badgeFa'         => 'به‌صرفه ۳ ماهه',
            ),
            'redirect_annual' => array(
                'id'              => 'redirect_annual',
                'tierGroup'       => 'economy_307',
                'titleFa'         => 'اشتراک سالانه SmartConnect اکونومی (ریدایرکت لحظه‌ای 307 نامحدود)',
                'shortFa'         => 'اکونومی 307 — سالانه',
                'days'            => 365,
                'priceToman'      => self::DEFAULT_REDIRECT_ANNUAL_TOMAN,
                'quotaGb'         => 0,
                'routingMode'     => 'instant_307',
                'allowModeSwitch' => false,
                'isTrial'         => false,
                'badgeFa'         => 'بهترین اقتصاد سالانه',
            ),
            // --- Pro Tier: HTTPS Reverse Proxy (Permanent SSL + Hidden Origin IP + Optional 307 Toggle) ---
            'org_monthly' => array(
                'id'              => 'org_monthly',
                'tierGroup'       => 'pro_proxy',
                'titleFa'         => 'اشتراک ماهانه SmartConnect پرو (پروکسی HTTPS + SSL دائمی)',
                'shortFa'         => 'پرو HTTPS — ماهانه',
                'days'            => 30,
                'priceToman'      => self::DEFAULT_MONTHLY_PRICE_TOMAN,
                'quotaGb'         => 250,
                'routingMode'     => 'reverse_proxy',
                'allowModeSwitch' => true,
                'isTrial'         => false,
                'badgeFa'         => 'SSL دائمی · ماهانه',
            ),
            'org_annual_std' => array(
                'id'              => 'org_annual_std',
                'tierGroup'       => 'pro_proxy',
                'titleFa'         => 'اشتراک سالانه استاندارد SmartConnect پرو (پروکسی HTTPS + ۲ ماه هدیه)',
                'shortFa'         => 'پرو HTTPS — سالانه استاندارد',
                'days'            => 365,
                'priceToman'      => self::DEFAULT_ANNUAL_STD_PRICE_TOMAN,
                'quotaGb'         => 250,
                'routingMode'     => 'reverse_proxy',
                'allowModeSwitch' => true,
                'isTrial'         => false,
                'badgeFa'         => 'محبوب سازمان‌ها',
            ),
            'org_quarterly' => array(
                'id'              => 'org_quarterly',
                'tierGroup'       => 'pro_proxy',
                'titleFa'         => 'اشتراک ۳ ماهه پرترافیک SmartConnect پرو (پروکسی HTTPS)',
                'shortFa'         => 'پرو HTTPS — ۳ ماهه پرترافیک',
                'days'            => 90,
                'priceToman'      => 3500000,
                'quotaGb'         => 400,
                'routingMode'     => 'reverse_proxy',
                'allowModeSwitch' => true,
                'isTrial'         => false,
                'badgeFa'         => 'پرترافیک فصلی',
            ),
            'org_semiannual' => array(
                'id'              => 'org_semiannual',
                'tierGroup'       => 'pro_proxy',
                'titleFa'         => 'اشتراک ۶ ماهه پرترافیک SmartConnect پرو (پروکسی HTTPS)',
                'shortFa'         => 'پرو HTTPS — ۶ ماهه پرترافیک',
                'days'            => 180,
                'priceToman'      => 6000000,
                'quotaGb'         => 500,
                'routingMode'     => 'reverse_proxy',
                'allowModeSwitch' => true,
                'isTrial'         => false,
                'badgeFa'         => 'پرترافیک ۶ ماهه',
            ),
            'org_annual' => array(
                'id'              => 'org_annual',
                'tierGroup'       => 'pro_proxy',
                'titleFa'         => 'اشتراک سالانه پرترافیک SmartConnect پرو (۸۰۰ گیگابایت/ماه + SSL دائمی)',
                'shortFa'         => 'پرو HTTPS — سالانه پرترافیک',
                'days'            => 365,
                'priceToman'      => self::DEFAULT_ANNUAL_PRICE_TOMAN,
                'quotaGb'         => 800,
                'routingMode'     => 'reverse_proxy',
                'allowModeSwitch' => true,
                'isTrial'         => false,
                'badgeFa'         => 'بهترین انتخاب سازمانی',
            ),
            'enterprise_unlimited' => array(
                'id'              => 'enterprise_unlimited',
                'tierGroup'       => 'pro_proxy',
                'titleFa'         => 'اشتراک ماهانه سازمانی نامحدود SmartConnect پرو + اولویت Relay اختصاصی',
                'shortFa'         => 'سازمانی نامحدود — ماهانه',
                'days'            => 30,
                'priceToman'      => 8000000,
                'quotaGb'         => 2048,
                'routingMode'     => 'reverse_proxy',
                'allowModeSwitch' => true,
                'isTrial'         => false,
                'badgeFa'         => 'سازمان‌ها و هلدینگ‌ها',
            ),
        );
    }

    public static function register_rest_routes() {
        register_rest_route( 'emslm/v1', '/smartconnect/myip', array(
            'methods'             => 'GET',
            'callback'            => array( __CLASS__, 'rest_myip' ),
            'permission_callback' => '__return_true',
        ) );

        register_rest_route( 'emslm/v1', '/smartconnect/checkin', array(
            'methods'             => 'POST',
            'callback'            => array( __CLASS__, 'rest_checkin' ),
            'permission_callback' => '__return_true',
        ) );

        register_rest_route( 'emslm/v1', '/smartconnect/health', array(
            'methods'             => 'GET',
            'callback'            => array( __CLASS__, 'rest_health' ),
            'permission_callback' => '__return_true',
        ) );
    }

    public static function dispatch_direct_api( $action, array $params, $raw_body = '' ) {
        if ( $action === 'sc-myip' ) {
            return self::handle_myip();
        }
        if ( $action === 'sc-health' ) {
            return new WP_REST_Response( array(
                'ok'        => true,
                'service'   => 'epic-smartconnect',
                'version'   => EMSLM_VERSION,
                'timestamp' => time(),
            ), 200 );
        }
        if ( $action === 'sc-checkin' ) {
            return self::process_checkin_request( $params, $raw_body );
        }
        return new WP_Error( 'sc_unknown_action', 'اکشن نامعتبر است.', array( 'status' => 400 ) );
    }

    public static function rest_health() {
        return new WP_REST_Response( array(
            'ok'        => true,
            'service'   => 'epic-smartconnect',
            'version'   => EMSLM_VERSION,
            'timestamp' => time(),
        ), 200 );
    }

    public static function rest_myip() {
        return self::handle_myip();
    }

    public static function handle_myip() {
        $ip = self::detect_client_ip();
        return new WP_REST_Response( array(
            'ok'        => true,
            'ip'        => $ip,
            'is_public' => self::is_routable_public_ipv4( $ip ),
            'is_cgnat'  => self::is_cgnat_ipv4( $ip ),
            'timestamp' => time(),
        ), 200 );
    }

    public static function rest_checkin( WP_REST_Request $req ) {
        $raw_body = (string) $req->get_body();
        $params   = $req->get_json_params();
        if ( ! is_array( $params ) ) {
            $params = $req->get_params();
        }
        return self::process_checkin_request( is_array( $params ) ? $params : array(), $raw_body );
    }

    /* ---------------------------------------------------------------------
     * IP Validation, SSRF Guard & CGNAT Detection
     * ------------------------------------------------------------------- */

    public static function detect_client_ip() {
        $candidates = array();
        if ( ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) {
            $candidates[] = trim( (string) $_SERVER['HTTP_CF_CONNECTING_IP'] );
        }
        if ( ! empty( $_SERVER['HTTP_AR_REAL_IP'] ) ) {
            $candidates[] = trim( (string) $_SERVER['HTTP_AR_REAL_IP'] );
        }
        if ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
            $parts = explode( ',', (string) $_SERVER['HTTP_X_FORWARDED_FOR'] );
            foreach ( $parts as $p ) {
                $candidates[] = trim( $p );
            }
        }
        if ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
            $candidates[] = trim( (string) $_SERVER['REMOTE_ADDR'] );
        }
        foreach ( $candidates as $ip ) {
            if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
                return $ip;
            }
        }
        return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( (string) $_SERVER['REMOTE_ADDR'] ) : '';
    }

    public static function is_cgnat_ipv4( $ip ) {
        if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
            return false;
        }
        $long = ip2long( $ip );
        if ( $long === false ) {
            return false;
        }
        // RFC 6598 Shared Address Space: 100.64.0.0/10
        $start = ip2long( '100.64.0.0' );
        $end   = ip2long( '100.127.255.255' );
        return ( $long >= $start && $long <= $end );
    }

    /**
     * Strict SSRF & CGNAT Guard: allows ONLY globally routable public IPv4 addresses.
     */
    public static function is_routable_public_ipv4( $ip ) {
        if ( ! is_string( $ip ) || ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
            return false;
        }
        if ( self::is_cgnat_ipv4( $ip ) ) {
            return false;
        }
        return true;
    }

    public static function sanitize_lan_origin( $raw ) {
        $val = trim( (string) $raw );
        if ( $val === '' || strlen( $val ) > 120 ) {
            return '';
        }
        if ( ! preg_match( '#^(https?)://(\d{1,3}(?:\.\d{1,3}){3}):(\d{1,5})$#i', $val, $m ) ) {
            return '';
        }
        $proto = strtolower( $m[1] );
        $ip    = $m[2];
        $port  = (int) $m[3];
        if ( $port < 1 || $port > 65535 || ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
            return '';
        }
        // Only allow RFC1918 private LAN addresses (10/8, 172.16/12, 192.168/16)
        if ( self::is_routable_public_ipv4( $ip ) || strpos( $ip, '127.' ) === 0 || strpos( $ip, '169.254.' ) === 0 ) {
            return '';
        }
        return $proto . '://' . $ip . ':' . $port;
    }

    public static function ensure_lan_origin_column() {
        static $checked = false;
        if ( $checked ) {
            return;
        }
        $checked = true;
        global $wpdb;
        $t_tun = EMSLM_DB::table( 'smartconnect_tunnels' );
        $col = $wpdb->get_var( "SHOW COLUMNS FROM {$t_tun} LIKE 'lan_origin'" );
        if ( empty( $col ) ) {
            $wpdb->query( "ALTER TABLE {$t_tun} ADD COLUMN lan_origin VARCHAR(120) NOT NULL DEFAULT '' AFTER observed_ip" );
        }
    }

    /* ---------------------------------------------------------------------
     * Tunnel CRUD, Random Secure Slug & Key Rotation
     * ------------------------------------------------------------------- */

    public static function generate_random_slug() {
        global $wpdb;
        $t = EMSLM_DB::table( 'smartconnect_tunnels' );
        for ( $i = 0; $i < 12; $i++ ) {
            $slug = 'epic-c-' . bin2hex( random_bytes( 4 ) );
            $exists = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE slug = %s", $slug ) );
            if ( $exists === 0 ) {
                return $slug;
            }
        }
        return 'epic-c-' . bin2hex( random_bytes( 6 ) );
    }

    public static function generate_tunnel_uid() {
        return 'SC-' . strtoupper( bin2hex( random_bytes( 5 ) ) );
    }

    public static function generate_hmac_secret() {
        return 'scsec_' . bin2hex( random_bytes( 24 ) );
    }

    public static function get_tunnel_url( $slug ) {
        return trailingslashit( home_url( '/' . trim( (string) $slug, '/' ) ) );
    }

    public static function get_tunnel_by_id( $id ) {
        global $wpdb;
        $t = EMSLM_DB::table( 'smartconnect_tunnels' );
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE id = %d LIMIT 1", (int) $id ), ARRAY_A );
    }

    public static function get_tunnel_by_uid( $uid ) {
        global $wpdb;
        $t = EMSLM_DB::table( 'smartconnect_tunnels' );
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE tunnel_uid = %s LIMIT 1", sanitize_text_field( (string) $uid ) ), ARRAY_A );
    }

    public static function get_tunnel_by_slug( $slug ) {
        global $wpdb;
        $t = EMSLM_DB::table( 'smartconnect_tunnels' );
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE slug = %s LIMIT 1", sanitize_key( (string) $slug ) ), ARRAY_A );
    }

    public static function get_tunnels_by_license_ids( array $license_ids ) {
        global $wpdb;
        $ids = array_values( array_filter( array_map( 'intval', $license_ids ) ) );
        if ( empty( $ids ) ) {
            return array();
        }
        $t = EMSLM_DB::table( 'smartconnect_tunnels' );
        $placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
        $rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE license_id IN ({$placeholders}) ORDER BY id DESC", $ids ), ARRAY_A );
        $map = array();
        foreach ( (array) $rows as $r ) {
            $lid = (int) $r['license_id'];
            if ( ! isset( $map[ $lid ] ) ) {
                $map[ $lid ] = $r;
            }
        }
        return $map;
    }

    public static function create_or_extend_tunnel( array $args ) {
        global $wpdb;
        $t = EMSLM_DB::table( 'smartconnect_tunnels' );
        $plans = self::get_plans();
        $plan_slug = sanitize_key( (string) ( $args['plan_slug'] ?? 'org_monthly' ) );
        $plan = $plans[ $plan_slug ] ?? $plans['org_monthly'];

        $days = isset( $args['days'] ) ? max( 1, (int) $args['days'] ) : (int) $plan['days'];
        $quota_gb = isset( $args['traffic_quota_gb'] ) ? max( 0, (int) $args['traffic_quota_gb'] ) : (int) $plan['quotaGb'];
        $req_mode = sanitize_key( (string) ( $args['routing_mode'] ?? ( $plan['routingMode'] ?? 'reverse_proxy' ) ) );
        if ( ! in_array( $req_mode, self::get_allowed_routing_modes(), true ) ) {
            $req_mode = (string) ( $plan['routingMode'] ?? 'reverse_proxy' );
        }
        $now = current_time( 'mysql' );
        $now_ts = current_time( 'timestamp' );

        // If renewing an existing tunnel ID or license_id
        $existing = null;
        if ( ! empty( $args['tunnel_id'] ) ) {
            $existing = self::get_tunnel_by_id( (int) $args['tunnel_id'] );
        } elseif ( ! empty( $args['license_id'] ) ) {
            $existing = $wpdb->get_row(
                $wpdb->prepare( "SELECT * FROM {$t} WHERE license_id = %d ORDER BY id DESC LIMIT 1", (int) $args['license_id'] ),
                ARRAY_A
            );
        }

        if ( $existing ) {
            $base_ts = ! empty( $existing['expires_at'] ) ? max( $now_ts, strtotime( $existing['expires_at'] ) ) : $now_ts;
            $new_exp = gmdate( 'Y-m-d H:i:s', $base_ts + ( $days * DAY_IN_SECONDS ) );
            $new_status = in_array( $existing['status'], array( 'suspended', 'grace' ), true ) ? 'active' : $existing['status'];
            $update_fields = array(
                'plan_slug'         => $plan_slug,
                'is_trial'          => ! empty( $plan['isTrial'] ) ? 1 : 0,
                'traffic_quota_gb'  => $quota_gb === 0 ? (int) $existing['traffic_quota_gb'] : max( (int) $existing['traffic_quota_gb'], $quota_gb ),
                'status'            => $new_status,
                'expires_at'        => $new_exp,
                'grace_notified_at' => null,
                'updated_at'        => $now,
            );
            if ( isset( $args['routing_mode'] ) || isset( $args['plan_slug'] ) ) {
                $update_fields['routing_mode'] = $req_mode;
            }
            $wpdb->update( $t, $update_fields, array( 'id' => (int) $existing['id'] ) );
            self::log_event( (int) $existing['id'], 'SUBSCRIPTION_EXTENDED', 'info', '', 'اشتراک SmartConnect به مدت ' . $days . ' روز تمدید شد (انقضای جدید: ' . $new_exp . ').' );
            return self::get_tunnel_by_id( (int) $existing['id'] );
        }

        $uid    = self::generate_tunnel_uid();
        $slug   = self::generate_random_slug();
        $secret = self::generate_hmac_secret();
        $exp    = gmdate( 'Y-m-d H:i:s', $now_ts + ( $days * DAY_IN_SECONDS ) );

        $port = isset( $args['internal_port'] ) ? max( 1, min( 65535, (int) $args['internal_port'] ) ) : 8443;
        $poll = isset( $args['poll_interval_sec'] ) ? max( 5, min( 60, (int) $args['poll_interval_sec'] ) ) : 10;

        $wpdb->insert( $t, array(
            'tunnel_uid'         => $uid,
            'slug'               => $slug,
            'label'              => sanitize_text_field( (string) ( $args['label'] ?? 'دروازه هوشمند سازمانی' ) ),
            'app_kind'           => in_array( $args['app_kind'] ?? 'epic', array( 'epic', 'standalone_web' ), true ) ? $args['app_kind'] : 'epic',
            'license_id'         => (int) ( $args['license_id'] ?? 0 ),
            'customer_id'        => (int) ( $args['customer_id'] ?? 0 ),
            'wp_user_id'         => (int) ( $args['wp_user_id'] ?? 0 ),
            'order_id'           => (int) ( $args['order_id'] ?? 0 ),
            'plan_slug'          => $plan_slug,
            'is_trial'           => ! empty( $plan['isTrial'] ) ? 1 : 0,
            'transport_mode'     => 'direct_reverse_proxy',
            'routing_mode'       => $req_mode,
            'hmac_secret'        => $secret,
            'internal_port'      => $port,
            'internal_protocol'  => 'https',
            'poll_interval_sec'  => $poll,
            'status'             => 'active',
            'iran_only_geo'      => ! empty( $args['iran_only_geo'] ) ? 1 : 0,
            'traffic_quota_gb'   => $quota_gb,
            'traffic_month_key'  => gmdate( 'Y-m' ),
            'expires_at'         => $exp,
            'notes'              => sanitize_textarea_field( (string) ( $args['notes'] ?? '' ) ),
            'created_at'         => $now,
            'updated_at'         => $now,
        ) );

        $new_id = (int) $wpdb->insert_id;
        self::log_event( $new_id, 'TUNNEL_CREATED', 'info', '', 'دروازه اختصاصی SmartConnect با مسیر /' . $slug . '/ و حالت ' . $req_mode . ' صادر شد.' );
        EMSLM_DB::log_audit( 'SMARTCONNECT_CREATED', 'info', 'smartconnect', $uid, 'ایجاد دروازه اتصال هوشمند ' . $uid . ' (/' . $slug . '/ · ' . $req_mode . ')' );
        return self::get_tunnel_by_id( $new_id );
    }

    public static function rotate_secret( $tunnel_id ) {
        global $wpdb;
        $t = EMSLM_DB::table( 'smartconnect_tunnels' );
        $new_secret = self::generate_hmac_secret();
        $wpdb->update(
            $t,
            array(
                'hmac_secret'       => $new_secret,
                'failed_hmac_count' => 0,
                'locked_until'      => null,
                'updated_at'        => current_time( 'mysql' ),
            ),
            array( 'id' => (int) $tunnel_id )
        );
        self::log_event( (int) $tunnel_id, 'SECRET_ROTATED', 'warning', '', 'کلید محرمانه HMAC-SHA256 با دستور مدیر چرخش داده شد.' );
        return $new_secret;
    }

    public static function set_status( $tunnel_id, $status, $reason = '' ) {
        global $wpdb;
        $allowed = array( 'active', 'paused', 'killed', 'grace', 'suspended' );
        if ( ! in_array( $status, $allowed, true ) ) {
            return false;
        }
        $t = EMSLM_DB::table( 'smartconnect_tunnels' );
        $wpdb->update(
            $t,
            array(
                'status'     => $status,
                'updated_at' => current_time( 'mysql' ),
            ),
            array( 'id' => (int) $tunnel_id )
        );
        self::log_event( (int) $tunnel_id, 'STATUS_CHANGED', $status === 'killed' ? 'critical' : 'info', '', 'تغییر وضعیت دروازه به ' . $status . ( $reason ? ' — ' . $reason : '' ) );
        return true;
    }

    /* ---------------------------------------------------------------------
     * HMAC-SHA256 Anti-Replay Agent Check-In Handler
     * ------------------------------------------------------------------- */

    public static function process_checkin_request( array $params, $raw_body = '' ) {
        global $wpdb;
        $t_tun   = EMSLM_DB::table( 'smartconnect_tunnels' );
        $t_iph   = EMSLM_DB::table( 'smartconnect_ip_history' );
        $t_nonce = EMSLM_DB::table( 'smartconnect_nonces' );

        $client_ip = self::detect_client_ip();

        $tunnel_uid = sanitize_text_field( (string) ( $_SERVER['HTTP_X_SMARTCONNECT_TUNNEL'] ?? ( $params['tunnel_uid'] ?? '' ) ) );
        $ts_raw     = (string) ( $_SERVER['HTTP_X_SMARTCONNECT_TIMESTAMP'] ?? ( $params['timestamp'] ?? '' ) );
        $nonce      = sanitize_text_field( (string) ( $_SERVER['HTTP_X_SMARTCONNECT_NONCE'] ?? ( $params['nonce'] ?? '' ) ) );
        $sig        = strtolower( trim( (string) ( $_SERVER['HTTP_X_SMARTCONNECT_SIGNATURE'] ?? ( $params['signature'] ?? '' ) ) ) );

        if ( $tunnel_uid === '' || $ts_raw === '' || $nonce === '' || $sig === '' ) {
            return new WP_REST_Response( array( 'ok' => false, 'code' => 'MISSING_HMAC_HEADERS', 'message' => 'هدرهای احراز هویت HMAC کامل نیستند.' ), 401 );
        }

        $tunnel = self::get_tunnel_by_uid( $tunnel_uid );
        if ( ! $tunnel ) {
            self::log_event( 0, 'HMAC_UNKNOWN_TUNNEL', 'warning', $client_ip, 'تلاش اتصال با شناسه نامعتبر: ' . $tunnel_uid );
            return new WP_REST_Response( array( 'ok' => false, 'code' => 'TUNNEL_NOT_FOUND', 'message' => 'دروازه یافت نشد.' ), 404 );
        }

        $tid = (int) $tunnel['id'];

        // Check lockout
        if ( ! empty( $tunnel['locked_until'] ) && strtotime( $tunnel['locked_until'] ) > time() ) {
            return new WP_REST_Response( array( 'ok' => false, 'code' => 'RATE_LIMITED', 'message' => 'به دلیل تلاش‌های نامعتبر متعدد، اتصال موقتاً مسدود شده است.' ), 429 );
        }

        // Timestamp drift check (±120s)
        $ts = (int) $ts_raw;
        if ( abs( time() - $ts ) > self::HMAC_WINDOW_SEC ) {
            self::record_hmac_failure( $tunnel, $client_ip, 'اختلاف ساعت سرور بیش از ۱۲۰ ثانیه (Timestamp Drift)' );
            return new WP_REST_Response( array( 'ok' => false, 'code' => 'TIMESTAMP_OUT_OF_WINDOW', 'message' => 'زمان درخواست خارج از پنجره مجاز ۱۲۰ ثانیه‌ای است.' ), 401 );
        }

        // Nonce replay check
        $nonce_hash = hash( 'sha256', $nonce );
        $nonce_exists = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$t_nonce} WHERE tunnel_id = %d AND nonce_hash = %s",
            $tid,
            $nonce_hash
        ) );
        if ( $nonce_exists > 0 ) {
            self::record_hmac_failure( $tunnel, $client_ip, 'تلاش تکرار درخواست (Replay Attack / Nonce تکراری)' );
            return new WP_REST_Response( array( 'ok' => false, 'code' => 'REPLAY_DETECTED', 'message' => 'کد Nonce قبلاً مصرف شده است.' ), 401 );
        }

        // Canonical HMAC verification
        $reported_ip   = sanitize_text_field( (string) ( $params['wan_ip'] ?? '' ) );
        $internal_port = isset( $params['port'] ) ? max( 1, min( 65535, (int) $params['port'] ) ) : (int) $tunnel['internal_port'];
        $protocol      = in_array( strtolower( (string) ( $params['protocol'] ?? 'https' ) ), array( 'https', 'http' ), true ) ? strtolower( (string) ( $params['protocol'] ?? 'https' ) ) : 'https';
        $cert_sha256   = strtolower( preg_replace( '/[^a-f0-9]/i', '', (string) ( $params['cert_sha256'] ?? '' ) ) );
        $ip_source     = sanitize_key( (string) ( $params['ip_source'] ?? 'upnp' ) );
        $agent_ver     = sanitize_text_field( (string) ( $params['agent_version'] ?? '' ) );
        $agent_plat    = sanitize_text_field( (string) ( $params['platform'] ?? '' ) );

        $canonical = implode( '|', array(
            $tunnel_uid,
            $reported_ip,
            (string) $internal_port,
            $protocol,
            $cert_sha256,
            (string) $ts,
            $nonce,
        ) );
        $expected_sig = hash_hmac( 'sha256', $canonical, (string) $tunnel['hmac_secret'] );

        if ( ! hash_equals( $expected_sig, $sig ) ) {
            self::record_hmac_failure( $tunnel, $client_ip, 'عدم تطابق امضای HMAC-SHA256' );
            return new WP_REST_Response( array( 'ok' => false, 'code' => 'INVALID_HMAC_SIGNATURE', 'message' => 'امضای امنیتی HMAC نامعتبر است.' ), 401 );
        }

        // Store consumed nonce & periodically prune expired nonces
        $wpdb->insert( $t_nonce, array(
            'tunnel_id'  => $tid,
            'nonce_hash' => $nonce_hash,
            'expires_at' => gmdate( 'Y-m-d H:i:s', time() + ( self::HMAC_WINDOW_SEC * 2 ) ),
        ) );
        if ( wp_rand( 1, 20 ) === 1 ) {
            $wpdb->query( $wpdb->prepare( "DELETE FROM {$t_nonce} WHERE expires_at < %s", gmdate( 'Y-m-d H:i:s' ) ) );
        }

        // Determine effective public IP & detect CGNAT / Double-NAT accurately
        $cgnat_flag   = 0;
        $cgnat_reason = '';
        $effective_ip = '';

        if ( $reported_ip !== '' && self::is_cgnat_ipv4( $reported_ip ) ) {
            $cgnat_flag   = 1;
            $cgnat_reason = 'آی‌پی مودم (' . $reported_ip . ') در بازه اشتراکی CGNAT (100.64.0.0/10) قرار دارد و از بیرون قابل مسیریابی نیست.';
            $effective_ip = self::is_routable_public_ipv4( $client_ip ) ? $client_ip : '';
        } elseif ( $reported_ip !== '' && filter_var( $reported_ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) && ! self::is_routable_public_ipv4( $reported_ip ) ) {
            $cgnat_flag   = 1;
            $cgnat_reason = 'آی‌پی گزارش‌شده مودم (' . $reported_ip . ') یک آی‌پی خصوصی (پشت روتر دوم / Double-NAT) است.';
            $effective_ip = self::is_routable_public_ipv4( $client_ip ) ? $client_ip : '';
        } elseif ( $reported_ip !== '' && self::is_routable_public_ipv4( $reported_ip ) ) {
            $effective_ip = $reported_ip;
            if ( self::is_routable_public_ipv4( $client_ip ) && $client_ip !== $reported_ip && $ip_source === 'upnp' ) {
                $cgnat_flag   = 1;
                $cgnat_reason = 'اختلاف بین آی‌پی WAN مودم (' . $reported_ip . ') و آی‌پی عمومی مشاهده‌شده (' . $client_ip . ')؛ احتمال CGNAT اپراتور یا وجود VPN فعال روی سرور.';
            }
        } elseif ( self::is_routable_public_ipv4( $client_ip ) ) {
            $effective_ip = $client_ip;
        }

        $now = current_time( 'mysql' );
        $old_ip = (string) $tunnel['current_ip'];

        // Pin TLS certificate on first connection (TOFU) or accept explicit self-signed cert fingerprint
        $pinned_sha = (string) $tunnel['pinned_cert_sha256'];
        if ( $pinned_sha === '' && $cert_sha256 !== '' && strlen( $cert_sha256 ) === 64 ) {
            $pinned_sha = $cert_sha256;
            self::log_event( $tid, 'TLS_CERT_PINNED', 'info', $client_ip, 'اثر انگشت گواهی TLS اختصاصی سرور مشتری با موفقیت پین شد (' . substr( $pinned_sha, 0, 16 ) . '...).' );
        } elseif ( $cert_sha256 !== '' && strlen( $cert_sha256 ) === 64 && $pinned_sha !== $cert_sha256 ) {
            // Update pinned cert when customer regenerates self-signed cert (authenticated by valid HMAC)
            $pinned_sha = $cert_sha256;
            self::log_event( $tid, 'TLS_CERT_UPDATED', 'warning', $client_ip, 'اثر انگشت گواهی TLS سرور مشتری به‌روزرسانی شد (' . substr( $pinned_sha, 0, 16 ) . '...).' );
        }

        self::ensure_lan_origin_column();
        $lan_origin = self::sanitize_lan_origin( $params['lan_origin'] ?? '' );

        $update_data = array(
            'current_ip'         => $effective_ip !== '' ? $effective_ip : $old_ip,
            'observed_ip'        => $client_ip,
            'ip_source'          => $ip_source,
            'internal_port'      => $internal_port,
            'internal_protocol'  => $protocol,
            'pinned_cert_sha256' => $pinned_sha,
            'cgnat_detected'     => $cgnat_flag,
            'cgnat_reason'       => $cgnat_reason,
            'last_heartbeat_at'  => $now,
            'agent_version'      => $agent_ver,
            'agent_platform'     => $agent_plat,
            'failed_hmac_count'  => 0,
            'locked_until'       => null,
            'uptime_ok_count'    => (int) $tunnel['uptime_ok_count'] + 1,
            'updated_at'         => $now,
        );
        if ( $lan_origin !== '' ) {
            $update_data['lan_origin'] = $lan_origin;
        }
        $wpdb->update( $t_tun, $update_data, array( 'id' => $tid ) );

        // Log IP transition whenever IP actually changes
        if ( $effective_ip !== '' && $effective_ip !== $old_ip ) {
            $wpdb->insert( $t_iph, array(
                'tunnel_id'   => $tid,
                'old_ip'      => $old_ip,
                'new_ip'      => $effective_ip,
                'observed_ip' => $client_ip,
                'source'      => $ip_source,
                'cgnat_flag'  => $cgnat_flag,
                'changed_at'  => $now,
            ) );
            self::log_event( $tid, 'IP_CHANGED', 'info', $client_ip, 'آی‌پی مودم به‌روزرسانی شد: ' . ( $old_ip ?: 'اولین اتصال' ) . ' ← ' . $effective_ip . ' (' . $ip_source . ')' );
        }

        // Alert on newly detected CGNAT (deduplicated every 12h)
        if ( $cgnat_flag === 1 && (int) $tunnel['cgnat_detected'] === 0 ) {
            self::log_event( $tid, 'CGNAT_DETECTED', 'critical', $client_ip, $cgnat_reason );
            self::maybe_send_outage_ess_ticket( $tunnel, 'هشدار CGNAT در Epic SmartConnect (' . $tunnel['tunnel_uid'] . ')', $cgnat_reason );
        }

        $grace_left = self::compute_grace_days_left( $tunnel );

        return new WP_REST_Response( array(
            'ok'               => true,
            'tunnel_uid'       => $tunnel['tunnel_uid'],
            'slug'             => $tunnel['slug'],
            'tunnel_url'       => self::get_tunnel_url( $tunnel['slug'] ),
            'status'           => $tunnel['status'],
            'routing_mode'     => ! empty( $tunnel['routing_mode'] ) ? $tunnel['routing_mode'] : 'reverse_proxy',
            'effective_ip'     => $effective_ip !== '' ? $effective_ip : $old_ip,
            'observed_ip'      => $client_ip,
            'poll_interval_sec'=> max( 5, min( 60, (int) $tunnel['poll_interval_sec'] ) ),
            'cgnat_detected'   => (bool) $cgnat_flag,
            'cgnat_reason'     => $cgnat_reason,
            'expires_at'       => $tunnel['expires_at'],
            'grace_days_left'  => $grace_left,
            'server_time'      => time(),
        ), 200 );
    }

    private static function record_hmac_failure( array $tunnel, $client_ip, $reason ) {
        global $wpdb;
        $t_tun = EMSLM_DB::table( 'smartconnect_tunnels' );
        $fails = (int) $tunnel['failed_hmac_count'] + 1;
        $lock  = null;
        if ( $fails >= self::MAX_HMAC_FAILS ) {
            $lock = gmdate( 'Y-m-d H:i:s', time() + ( self::LOCKOUT_MINUTES * 60 ) );
        }
        $wpdb->update(
            $t_tun,
            array(
                'failed_hmac_count' => $fails,
                'locked_until'      => $lock,
                'updated_at'        => current_time( 'mysql' ),
            ),
            array( 'id' => (int) $tunnel['id'] )
        );
        self::log_event( (int) $tunnel['id'], 'HMAC_AUTH_FAILED', $lock ? 'critical' : 'warning', $client_ip, $reason . ( $lock ? ' (مسدودسازی ۱۵ دقیقه‌ای فعال شد)' : '' ) );
    }

    /* ---------------------------------------------------------------------
     * Two-Way Health Check (Heartbeat + CGNAT + Port Forwarding + TLS Pin)
     * ------------------------------------------------------------------- */

    public static function run_health_check( $tunnel_id ) {
        global $wpdb;
        $tunnel = self::get_tunnel_by_id( $tunnel_id );
        if ( ! $tunnel ) {
            return array( 'ok' => false, 'error' => 'دروازه یافت نشد.' );
        }

        $checks = array();
        $overall_ok = true;
        $guidance = array();

        // 1. Subscription & Status
        $st = (string) $tunnel['status'];
        $sub_ok = in_array( $st, array( 'active', 'grace' ), true );
        $checks['subscription'] = array(
            'ok'     => $sub_ok,
            'label'  => 'وضعیت اشتراک و دروازه',
            'detail' => $st === 'active' ? 'فعال و آماده سرویس‌دهی' : ( $st === 'grace' ? 'در مهلت ارفاقی ۳ روزه (نیاز به تمدید)' : 'غیرفعال (' . $st . ')' ),
        );
        if ( ! $sub_ok ) {
            $overall_ok = false;
        }

        // 2. Agent Heartbeat Recency
        $hb_at = ! empty( $tunnel['last_heartbeat_at'] ) ? strtotime( $tunnel['last_heartbeat_at'] ) : 0;
        $hb_age = $hb_at > 0 ? max( 0, current_time( 'timestamp' ) - $hb_at ) : 999999;
        $hb_ok = ( $hb_at > 0 && $hb_age <= max( 90, (int) $tunnel['poll_interval_sec'] * 4 ) );
        $checks['heartbeat'] = array(
            'ok'     => $hb_ok,
            'label'  => 'پالس زنده Agent روی سرور مشتری',
            'detail' => $hb_at > 0 ? ( 'آخرین پالس ' . $hb_age . ' ثانیه پیش (' . ( $tunnel['agent_platform'] ?: 'سرور مشتری' ) . ')' ) : 'هنوز هیچ پالسی از Agent دریافت نشده است.',
        );
        if ( ! $hb_ok ) {
            $overall_ok = false;
            $guidance[] = 'مطمئن شوید سرویس SmartConnect Agent در پنل سوپرادمین سرور اپیک فعال است و کلید اتصال به‌درستی ذخیره شده است.';
        }

        // 3. Public IP & CGNAT Verification
        $ip = (string) $tunnel['current_ip'];
        $ip_routable = self::is_routable_public_ipv4( $ip );
        $cgnat_flag  = (int) $tunnel['cgnat_detected'] === 1;
        $checks['ip_cgnat'] = array(
            'ok'     => $ip_routable && ! $cgnat_flag,
            'label'  => 'بررسی IP عمومی و وضعیت CGNAT',
            'detail' => $cgnat_flag
                ? ( 'هشدار CGNAT: ' . ( $tunnel['cgnat_reason'] ?: 'آی‌پی اشتراکی اپراتور شناسایی شد.' ) )
                : ( $ip_routable ? ( 'آی‌پی عمومی قابل مسیریابی تایید شد (' . $ip . ')' ) : 'آی‌پی عمومی معتبر ثبت نشده است.' ),
        );
        if ( ! $ip_routable || $cgnat_flag ) {
            $overall_ok = false;
            $guidance[] = 'اینترنت شما پشت CGNAT (آی‌پی اشتراکی) قرار دارد. با پشتیبانی ISP (مخابرات/آسیاتک/شاتل/...) تماس بگیرید و درخواست «تخصیص آی‌پی عمومی پویا (Public Dynamic IP) و خروج از NAT/CGNAT» کنید.';
        }

        // 4. Live Upstream Probe (Port Forwarding + TLS Pin + Latency)
        $port = max( 1, min( 65535, (int) $tunnel['internal_port'] ) );
        $proto = ( $tunnel['internal_protocol'] === 'http' ) ? 'http' : 'https';
        $latency_ms = 0;
        $probe_ok = false;
        $probe_detail = 'به دلیل نبود آی‌پی عمومی معتبر، تست پورت اجرا نشد.';
        $cert_match = true;

        if ( $ip_routable && function_exists( 'curl_init' ) ) {
            $url = $proto . '://' . $ip . ':' . $port . '/health';
            $t0 = microtime( true );
            $ch = curl_init( $url );
            curl_setopt_array( $ch, array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 7,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => 0,
                CURLOPT_CERTINFO       => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_USERAGENT      => 'EpicSmartConnect-HealthCheck/' . EMSLM_VERSION,
            ) );
            $body = curl_exec( $ch );
            $err  = curl_error( $ch );
            $code = (int) curl_getinfo( $ch, CURLINFO_HTTP_CODE );
            $certinfo = curl_getinfo( $ch, CURLINFO_CERTINFO );
            curl_close( $ch );
            $latency_ms = (int) round( ( microtime( true ) - $t0 ) * 1000 );

            if ( $err !== '' || $code === 0 ) {
                $probe_detail = 'پورت ' . $port . ' روی آی‌پی ' . $ip . ' پاسخ نداد (' . ( $err ?: 'Connection Timeout' ) . ').';
                $guidance[] = 'تنظیم Port Forwarding روی مودم (انتقال پورت خارجی ' . $port . ' به IP داخلی سرور روی پورت ' . $port . ') و باز بودن پورت در فایروال ویندوز/لینوکس را بررسی کنید.';
            } else {
                // Verify pinned TLS SHA-256 fingerprint if available
                $pinned = (string) $tunnel['pinned_cert_sha256'];
                if ( $proto === 'https' && $pinned !== '' && is_array( $certinfo ) && ! empty( $certinfo[0]['Cert'] ) ) {
                    $pem = (string) $certinfo[0]['Cert'];
                    $clean = preg_replace( '/-----BEGIN CERTIFICATE-----|-----END CERTIFICATE-----|\s+/', '', $pem );
                    $der = base64_decode( (string) $clean, true );
                    if ( $der !== false ) {
                        $actual_sha = strtolower( hash( 'sha256', $der ) );
                        if ( ! hash_equals( strtolower( $pinned ), $actual_sha ) ) {
                            $cert_match = false;
                        }
                    }
                }
                if ( ! $cert_match ) {
                    $probe_detail = 'پورت باز است اما اثر انگشت گواهی TLS با مقدار پین‌شده مطابقت ندارد (احتمال تغییر گواهی یا تداخل).';
                } else {
                    $probe_ok = ( $code >= 200 && $code < 500 );
                    $probe_detail = 'اتصال موفق! کد HTTP ' . $code . ' با تاخیر ' . $latency_ms . ' میلی‌ثانیه' . ( $proto === 'https' ? ' (TLS تاییدشد)' : '' );
                }
            }
        }

        $checks['port_tls'] = array(
            'ok'         => $probe_ok && $cert_match,
            'label'      => 'تست Port Forwarding، گواهی TLS و پینگ از yektap.ir',
            'detail'     => $probe_detail,
            'latency_ms' => $latency_ms,
        );
        if ( ! $probe_ok || ! $cert_match ) {
            $overall_ok = false;
        }

        $result = array(
            'ok'         => $overall_ok,
            'checked_at' => current_time( 'mysql' ),
            'latency_ms' => $latency_ms,
            'checks'     => $checks,
            'guidance'   => $guidance,
        );

        $t_tun = EMSLM_DB::table( 'smartconnect_tunnels' );
        $wpdb->update(
            $t_tun,
            array(
                'last_health_check_at' => current_time( 'mysql' ),
                'last_health_json'     => wp_json_encode( $result, JSON_UNESCAPED_UNICODE ),
                'avg_latency_ms'       => $latency_ms > 0 ? $latency_ms : (int) $tunnel['avg_latency_ms'],
                'uptime_fail_count'    => $overall_ok ? (int) $tunnel['uptime_fail_count'] : ( (int) $tunnel['uptime_fail_count'] + 1 ),
                'updated_at'           => current_time( 'mysql' ),
            ),
            array( 'id' => (int) $tunnel['id'] )
        );

        if ( ! $overall_ok ) {
            self::log_event( (int) $tunnel['id'], 'HEALTH_CHECK_FAILED', 'warning', $ip, $probe_detail );
            self::maybe_send_outage_ess_ticket( $tunnel, 'گزارش اختلال اتصال SmartConnect (' . $tunnel['tunnel_uid'] . ')', $probe_detail . "\n" . implode( "\n", $guidance ) );
        }

        return $result;
    }

    /* ---------------------------------------------------------------------
     * 3-Day Grace Period & Expiry Lifecycle + ESS / Email / Alert-Only SMS
     * ------------------------------------------------------------------- */

    public static function compute_grace_days_left( array $tunnel ) {
        if ( empty( $tunnel['expires_at'] ) ) {
            return 0;
        }
        $exp_ts = strtotime( $tunnel['expires_at'] );
        $now_ts = current_time( 'timestamp' );
        if ( $now_ts <= $exp_ts ) {
            return 0;
        }
        $grace_end = $exp_ts + ( self::GRACE_DAYS * DAY_IN_SECONDS );
        if ( $now_ts >= $grace_end ) {
            return 0;
        }
        return (int) ceil( ( $grace_end - $now_ts ) / DAY_IN_SECONDS );
    }

    public static function run_daily_lifecycle() {
        global $wpdb;
        $t = EMSLM_DB::table( 'smartconnect_tunnels' );
        $now_ts = current_time( 'timestamp' );
        $now = current_time( 'mysql' );
        $month_key = gmdate( 'Y-m' );

        // Reset monthly bandwidth counters at month rollover
        $wpdb->query( $wpdb->prepare(
            "UPDATE {$t} SET traffic_bytes_month = 0, traffic_month_key = %s WHERE traffic_month_key <> %s",
            $month_key,
            $month_key
        ) );

        $rows = $wpdb->get_results( "SELECT * FROM {$t} WHERE status IN ('active','grace') AND expires_at IS NOT NULL", ARRAY_A );
        foreach ( (array) $rows as $row ) {
            $exp_ts    = strtotime( $row['expires_at'] );
            $grace_end = $exp_ts + ( self::GRACE_DAYS * DAY_IN_SECONDS );

            if ( $now_ts > $grace_end ) {
                // Grace period finished -> safely suspend proxy while preserving slug & config
                $wpdb->update( $t, array( 'status' => 'suspended', 'updated_at' => $now ), array( 'id' => (int) $row['id'] ) );
                self::log_event( (int) $row['id'], 'SUBSCRIPTION_SUSPENDED', 'warning', '', 'مهلت ارفاقی ۳ روزه به پایان رسید و دروازه SmartConnect به‌طور موقت تعلیق شد.' );
                self::notify_customer_lifecycle( $row, 'suspended' );
            } elseif ( $now_ts > $exp_ts && $row['status'] === 'active' ) {
                // Enter 3-day grace period
                $wpdb->update( $t, array( 'status' => 'grace', 'grace_notified_at' => $now, 'updated_at' => $now ), array( 'id' => (int) $row['id'] ) );
                self::log_event( (int) $row['id'], 'ENTERED_GRACE_PERIOD', 'warning', '', 'اشتراک به پایان رسید؛ مهلت ارفاقی ۳ روزه آغاز شد.' );
                self::notify_customer_lifecycle( $row, 'grace' );
            } elseif ( $now_ts <= $exp_ts && ( $exp_ts - $now_ts ) <= ( 3 * DAY_IN_SECONDS ) && empty( $row['grace_notified_at'] ) ) {
                // 3-day advance expiry reminder
                $wpdb->update( $t, array( 'grace_notified_at' => $now, 'updated_at' => $now ), array( 'id' => (int) $row['id'] ) );
                self::notify_customer_lifecycle( $row, 'expiring_soon' );
            }
        }
    }

    private static function notify_customer_lifecycle( array $tunnel, $stage ) {
        $email = '';
        $phone = '';
        if ( ! empty( $tunnel['customer_id'] ) ) {
            $cust = EMSLM_DB::get_customer( (int) $tunnel['customer_id'] );
            if ( $cust ) {
                $email = sanitize_email( (string) $cust['email'] );
                $phone = sanitize_text_field( (string) $cust['mobile'] );
            }
        }
        if ( $email === '' && ! empty( $tunnel['wp_user_id'] ) ) {
            $u = get_userdata( (int) $tunnel['wp_user_id'] );
            if ( $u ) {
                $email = sanitize_email( (string) $u->user_email );
            }
        }

        $renew_url = wc_get_account_endpoint_url( EMSLM_WooCommerce::ENDPOINT );
        if ( $stage === 'expiring_soon' ) {
            $subj = 'یادآوری تمدید اشتراک Epic SmartConnect (' . $tunnel['tunnel_uid'] . ')';
            $msg  = 'اشتراک سرویس اتصال هوشمند SmartConnect شما کمتر از ۳ روز دیگر منقضی می‌شود. برای جلوگیری از وقفه، از پنل حساب کاربری در yektap.ir تمدید نمایید: ' . $renew_url;
        } elseif ( $stage === 'grace' ) {
            $subj = 'آغاز مهلت ارفاقی ۳ روزه Epic SmartConnect (' . $tunnel['tunnel_uid'] . ')';
            $msg  = 'مدت اشتراک Epic SmartConnect شما به پایان رسیده است. سرویس شما به مدت ۳ روز در مهلت ارفاقی فعال می‌ماند. لطفاً از حساب کاربری yektap.ir اقدام به تمدید کنید: ' . $renew_url;
        } else {
            $subj = 'تعلیق موقت دروازه Epic SmartConnect (' . $tunnel['tunnel_uid'] . ')';
            $msg  = 'به دلیل پایان مهلت ارفاقی ۳ روزه، دروازه SmartConnect شما موقتاً متوقف شد. تمامی تنظیمات و آدرس اختصاصی شما محفوظ است و بلافاصله پس از تمدید مجدداً فعال می‌شود: ' . $renew_url;
        }

        if ( $email !== '' ) {
            wp_mail( $email, $subj, $msg );
        }
        self::maybe_send_outage_ess_ticket( $tunnel, $subj, $msg );

        // Alert-Only SMS hook (strictly zero secrets/keys in SMS!)
        if ( $phone !== '' ) {
            do_action( 'emslm_send_alert_sms', $phone, 'یادآوری سرویس اتصال هوشمند اپیک: لطفاً وضعیت اشتراک SmartConnect خود را در yektap.ir بررسی و تمدید فرمایید.' );
        }
    }

    public static function maybe_send_outage_ess_ticket( array $tunnel, $subject, $body ) {
        global $wpdb;
        // Deduplicate ESS ticket creation to max once per 12 hours per tunnel
        if ( ! empty( $tunnel['ess_alert_sent_at'] ) && ( time() - strtotime( $tunnel['ess_alert_sent_at'] ) ) < ( 12 * HOUR_IN_SECONDS ) ) {
            return;
        }
        if ( ! class_exists( 'ESS_DB' ) || ! method_exists( 'ESS_DB', 'create_ticket' ) ) {
            return;
        }
        try {
            $wp_uid = (int) $tunnel['wp_user_id'];
            ESS_DB::create_ticket( array(
                'user_id'    => $wp_uid,
                'subject'    => $subject,
                'message'    => $body,
                'priority'   => 'high',
                'department' => 'technical',
                'source'     => 'emslm_smartconnect',
            ) );
            $wpdb->update(
                EMSLM_DB::table( 'smartconnect_tunnels' ),
                array( 'ess_alert_sent_at' => current_time( 'mysql' ) ),
                array( 'id' => (int) $tunnel['id'] )
            );
        } catch ( \Throwable $e ) {
            // Silent fail if ESS signature differs
        }
    }

    public static function log_event( $tunnel_id, $type, $severity, $source_ip, $message, array $meta = array() ) {
        global $wpdb;
        $wpdb->insert( EMSLM_DB::table( 'smartconnect_events' ), array(
            'tunnel_id'  => (int) $tunnel_id,
            'event_type' => sanitize_key( (string) $type ),
            'severity'   => sanitize_key( (string) $severity ),
            'source_ip'  => sanitize_text_field( (string) $source_ip ),
            'message'    => sanitize_textarea_field( (string) $message ),
            'meta_json'  => ! empty( $meta ) ? wp_json_encode( $meta, JSON_UNESCAPED_UNICODE ) : null,
            'created_at' => current_time( 'mysql' ),
        ) );
    }

    public static function get_dashboard_stats() {
        global $wpdb;
        $t = EMSLM_DB::table( 'smartconnect_tunnels' );
        $total     = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t}" );
        $active    = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t} WHERE status = 'active'" );
        $grace     = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t} WHERE status = 'grace'" );
        $cgnat     = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t} WHERE cgnat_detected = 1" );
        $online    = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$t} WHERE status IN ('active','grace') AND last_heartbeat_at >= %s",
            gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - 120 )
        ) );
        $bytes     = (int) $wpdb->get_var( "SELECT COALESCE(SUM(traffic_bytes_month), 0) FROM {$t}" );
        return array(
            'total'       => $total,
            'active'      => $active,
            'online'      => $online,
            'grace'       => $grace,
            'cgnat'       => $cgnat,
            'traffic_gb'  => round( $bytes / ( 1024 * 1024 * 1024 ), 2 ),
        );
    }

    /* ---------------------------------------------------------------------
     * Customer My Account AJAX Actions & Standalone Agent Script Generator
     * ------------------------------------------------------------------- */

    private static function verify_customer_tunnel_ownership( $tunnel_id ) {
        if ( ! is_user_logged_in() ) {
            return null;
        }
        $uid = get_current_user_id();
        $tunnel = self::get_tunnel_by_id( (int) $tunnel_id );
        if ( ! $tunnel ) {
            return null;
        }
        if ( current_user_can( 'manage_options' ) ) {
            return $tunnel;
        }
        if ( (int) $tunnel['wp_user_id'] === $uid ) {
            return $tunnel;
        }
        if ( ! empty( $tunnel['customer_id'] ) ) {
            $cust = EMSLM_DB::get_customer( (int) $tunnel['customer_id'] );
            if ( $cust && (int) $cust['wp_user_id'] === $uid ) {
                return $tunnel;
            }
        }
        return null;
    }

    public static function ajax_customer_health_check() {
        check_ajax_referer( 'emslm_sc_customer', 'nonce' );
        $tid = isset( $_POST['tunnel_id'] ) ? (int) $_POST['tunnel_id'] : 0;
        $tunnel = self::verify_customer_tunnel_ownership( $tid );
        if ( ! $tunnel ) {
            wp_send_json_error( array( 'message' => 'دسترسی غیرمجاز.' ), 403 );
        }
        $res = self::run_health_check( $tid );
        wp_send_json_success( $res );
    }

    public static function ajax_customer_update_settings() {
        check_ajax_referer( 'emslm_sc_customer', 'nonce' );
        global $wpdb;
        $tid = isset( $_POST['tunnel_id'] ) ? (int) $_POST['tunnel_id'] : 0;
        $tunnel = self::verify_customer_tunnel_ownership( $tid );
        if ( ! $tunnel ) {
            wp_send_json_error( array( 'message' => 'دسترسی غیرمجاز.' ), 403 );
        }
        $port = isset( $_POST['internal_port'] ) ? max( 1, min( 65535, (int) $_POST['internal_port'] ) ) : (int) $tunnel['internal_port'];
        $poll = isset( $_POST['poll_interval_sec'] ) ? max( 5, min( 60, (int) $_POST['poll_interval_sec'] ) ) : (int) $tunnel['poll_interval_sec'];
        $action_mode = sanitize_key( (string) ( $_POST['toggle_pause'] ?? '' ) );
        $req_routing = sanitize_key( (string) ( $_POST['routing_mode'] ?? '' ) );

        $upd = array(
            'internal_port'     => $port,
            'poll_interval_sec' => $poll,
            'updated_at'        => current_time( 'mysql' ),
        );
        if ( $req_routing !== '' && in_array( $req_routing, self::get_allowed_routing_modes(), true ) ) {
            $plans = self::get_plans();
            $plan = $plans[ (string) $tunnel['plan_slug'] ] ?? null;
            $can_switch = current_user_can( 'manage_options' ) || ( is_array( $plan ) && ! empty( $plan['allowModeSwitch'] ) );
            if ( $can_switch ) {
                $upd['routing_mode'] = $req_routing;
                self::log_event( $tid, 'ROUTING_MODE_CHANGED', 'info', self::detect_client_ip(), 'حالت مسیریابی دروازه به ' . $req_routing . ' تغییر یافت.' );
            } elseif ( $req_routing !== 'instant_307' ) {
                wp_send_json_error( array( 'message' => 'پلن فعلی شما اکونومی (ریدایرکت 307) است. برای فعال‌سازی پروکسی معکوس HTTPS لطفاً به پلن پرو ارتقا دهید.' ), 403 );
            }
        }
        if ( $action_mode === 'pause' && $tunnel['status'] === 'active' ) {
            $upd['status'] = 'paused';
            self::log_event( $tid, 'CUSTOMER_PAUSED', 'info', self::detect_client_ip(), 'سرویس توسط مشتری به‌صورت موقت متوقف شد.' );
        } elseif ( $action_mode === 'resume' && $tunnel['status'] === 'paused' ) {
            $upd['status'] = 'active';
            self::log_event( $tid, 'CUSTOMER_RESUMED', 'info', self::detect_client_ip(), 'سرویس توسط مشتری مجدداً فعال شد.' );
        }
        $wpdb->update( EMSLM_DB::table( 'smartconnect_tunnels' ), $upd, array( 'id' => $tid ) );
        wp_send_json_success( array(
            'message'      => 'تنظیمات دروازه ذخیره شد.',
            'status'       => $upd['status'] ?? $tunnel['status'],
            'routing_mode' => $upd['routing_mode'] ?? ( $tunnel['routing_mode'] ?? 'reverse_proxy' ),
        ) );
    }

    public static function ajax_start_free_trial() {
        check_ajax_referer( 'emslm_sc_trial', 'nonce' );
        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => 'برای فعال‌سازی دوره آزمایشی رایگان ۷ روزه لطفاً ابتدا وارد حساب کاربری خود شوید.' ), 401 );
        }
        global $wpdb;
        $uid = get_current_user_id();
        $t = EMSLM_DB::table( 'smartconnect_tunnels' );
        $already = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE wp_user_id = %d AND is_trial = 1", $uid ) );
        if ( $already > 0 ) {
            wp_send_json_error( array( 'message' => 'شما قبلاً از دوره آزمایشی رایگان ۷ روزه استفاده کرده‌اید.' ), 400 );
        }
        $user = wp_get_current_user();
        $tunnel = self::create_or_extend_tunnel( array(
            'wp_user_id' => $uid,
            'label'      => 'تست رایگان ۷ روزه — ' . ( $user->display_name ?: $user->user_login ),
            'plan_slug'  => 'trial_7d',
            'days'       => 7,
        ) );
        wp_send_json_success( array(
            'message'    => 'دوره آزمایشی رایگان ۷ روزه Epic SmartConnect با موفقیت فعال شد!',
            'tunnel_uid' => $tunnel['tunnel_uid'],
            'tunnel_url' => self::get_tunnel_url( $tunnel['slug'] ),
            'dashboard'  => function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( EMSLM_WooCommerce::ENDPOINT ) : home_url( '/my-account/' ),
        ) );
    }

    public static function build_standalone_agent_script( array $tunnel, $os = 'windows' ) {
        $portal     = untrailingslashit( home_url() );
        $uid        = $tunnel['tunnel_uid'];
        $secret     = $tunnel['hmac_secret'];
        $port       = (int) $tunnel['internal_port'];
        $proto      = $tunnel['internal_protocol'] ?: 'https';
        $interval   = max( 5, min( 60, (int) $tunnel['poll_interval_sec'] ) );

        if ( $os === 'linux' ) {
            return <<<BASH
#!/usr/bin/env bash
# Epic SmartConnect Always-On Linux systemd Agent Installer
# Tunnel: {$uid} | Portal: {$portal}
set -euo pipefail

INSTALL_DIR="/opt/epic-smartconnect-agent"
mkdir -p "\$INSTALL_DIR"

cat <<'PYEOF' > "\$INSTALL_DIR/agent.py"
#!/usr/bin/env python3
import hashlib, hmac, ipaddress, json, os, re, secrets, socket, ssl, time, urllib.parse, urllib.request, xml.etree.ElementTree as ET

PORTAL = "{$portal}"
TUNNEL_UID = "{$uid}"
HMAC_SECRET = "{$secret}"
INTERNAL_PORT = {$port}
INTERNAL_PROTO = "{$proto}"
INTERVAL = {$interval}
HTTP = urllib.request.build_opener(urllib.request.ProxyHandler({}))

def discover_upnp_ip():
    try:
        addrs = socket.gethostbyname_ex(socket.gethostname())[2]
    except Exception:
        addrs = []
    found = set()
    for addr in addrs:
        s = socket.socket(socket.AF_INET, socket.SOCK_DGRAM)
        try:
            s.setsockopt(socket.IPPROTO_IP, socket.IP_MULTICAST_IF, socket.inet_aton(addr))
            s.bind((addr, 0))
            s.settimeout(2.5)
            for target in ("urn:schemas-upnp-org:device:InternetGatewayDevice:1", "upnp:rootdevice"):
                msg = f'M-SEARCH * HTTP/1.1\\r\\nHOST: 239.255.255.250:1900\\r\\nMAN: "ssdp:discover"\\r\\nMX: 2\\r\\nST: {target}\\r\\n\\r\\n'
                s.sendto(msg.encode(), ("239.255.255.250", 1900))
            while True:
                reply = s.recv(4096).decode(errors="ignore")
                m = re.search(r"(?im)^location:\\s*(\\S+)", reply)
                if m:
                    found.add(m.group(1))
        except OSError:
            pass
        finally:
            s.close()
    for loc in found:
        try:
            root = ET.fromstring(HTTP.open(loc, timeout=5).read())
            for svc in root.iter():
                if not svc.tag.endswith("}service"):
                    continue
                info = {c.tag.split("}")[-1]: (c.text or "").strip() for c in svc}
                kind = info.get("serviceType", "")
                if "WANIPConnection" not in kind and "WANPPPConnection" not in kind:
                    continue
                body = f'<?xml version="1.0"?><s:Envelope xmlns:s="http://schemas.xmlsoap.org/soap/envelope/" s:encodingStyle="http://schemas.xmlsoap.org/soap/encoding/"><s:Body><u:GetExternalIPAddress xmlns:u="{kind}"/></s:Body></s:Envelope>'
                req = urllib.request.Request(urllib.parse.urljoin(loc, info["controlURL"]), body.encode(), {"Content-Type": 'text/xml; charset="utf-8"', "SOAPAction": f'"{kind}#GetExternalIPAddress"'})
                ans = HTTP.open(req, timeout=5).read().decode(errors="ignore")
                m = re.search(r"<NewExternalIPAddress>\\s*([\\d.]+)\\s*<", ans)
                if m and m.group(1) != "0.0.0.0":
                    return m.group(1), "upnp"
        except Exception:
            continue
    return None, None

def detect_wan_ip():
    ip, src = discover_upnp_ip()
    if ip:
        return ip, src
    for url, src in [
        (f"{PORTAL}/?emslm_api=sc-myip", "yektap"),
        ("https://api.ipify.org?format=json", "ipify"),
        ("https://ifconfig.me/ip", "ifconfig"),
        ("https://icanhazip.com", "icanhazip"),
    ]:
        try:
            raw = HTTP.open(url, timeout=6).read().decode(errors="ignore").strip()
            if raw.startswith("{"):
                raw = json.loads(raw).get("ip", "")
            ipaddress.IPv4Address(raw)
            return raw, src
        except Exception:
            continue
    return "", "none"

def local_tls_sha256():
    if INTERNAL_PROTO != "https":
        return ""
    try:
        ctx = ssl.create_default_context()
        ctx.check_hostname = False
        ctx.verify_mode = ssl.CERT_NONE
        with socket.create_connection(("127.0.0.1", INTERNAL_PORT), timeout=3) as sock:
            with ctx.wrap_socket(sock, server_hostname="localhost") as ssock:
                der = ssock.getpeercert(binary_form=True)
                return hashlib.sha256(der).hexdigest()
    except Exception:
        return ""

def checkin():
    wan_ip, src = detect_wan_ip()
    cert_sha = local_tls_sha256()
    ts = str(int(time.time()))
    nonce = secrets.token_hex(12)
    canonical = "|".join([TUNNEL_UID, wan_ip, str(INTERNAL_PORT), INTERNAL_PROTO, cert_sha, ts, nonce])
    sig = hmac.new(HMAC_SECRET.encode(), canonical.encode(), hashlib.sha256).hexdigest()
    payload = json.dumps({
        "tunnel_uid": TUNNEL_UID, "wan_ip": wan_ip, "port": INTERNAL_PORT,
        "protocol": INTERNAL_PROTO, "cert_sha256": cert_sha, "ip_source": src,
        "agent_version": "4.6.0-py", "platform": "linux-systemd",
        "timestamp": int(ts), "nonce": nonce, "signature": sig
    }).encode()
    req = urllib.request.Request(f"{PORTAL}/?emslm_api=sc-checkin", data=payload, headers={
        "Content-Type": "application/json",
        "X-SmartConnect-Tunnel": TUNNEL_UID,
        "X-SmartConnect-Timestamp": ts,
        "X-SmartConnect-Nonce": nonce,
        "X-SmartConnect-Signature": sig
    })
    res = json.loads(HTTP.open(req, timeout=12).read().decode())
    return res

while True:
    try:
        out = checkin()
        if isinstance(out, dict) and out.get("poll_interval_sec"):
            INTERVAL = max(5, min(60, int(out["poll_interval_sec"])))
    except Exception as exc:
        print("SmartConnect check-in error:", type(exc).__name__, exc, flush=True)
    time.sleep(INTERVAL)
PYEOF

chmod +x "\$INSTALL_DIR/agent.py"

cat <<'UNIT' > /etc/systemd/system/epic-smartconnect.service
[Unit]
Description=Epic SmartConnect Dynamic-IP Always-On Agent
After=network-online.target
Wants=network-online.target

[Service]
Type=simple
ExecStart=/usr/bin/python3 /opt/epic-smartconnect-agent/agent.py
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
UNIT

systemctl daemon-reload
systemctl enable --now epic-smartconnect.service
systemctl status epic-smartconnect.service --no-pager
BASH;
        }

        // Windows PowerShell one-click background scheduled task / service installer
        return <<<PS1
# Epic SmartConnect Always-On Windows Agent Installer (Run as Administrator)
# Tunnel: {$uid} | Portal: {$portal}
\$ErrorActionPreference = "Stop"
\$InstallDir = "C:\\ProgramData\\EpicSmartConnect"
New-Item -ItemType Directory -Force -Path \$InstallDir | Out-Null

\$AgentScript = @'
\$Portal = "{$portal}"
\$TunnelUid = "{$uid}"
\$Secret = "{$secret}"
\$InternalPort = {$port}
\$InternalProto = "{$proto}"
\$Interval = {$interval}

function Get-WanIp {
    try {
        \$r = Invoke-RestMethod -Uri "\$Portal/?emslm_api=sc-myip" -TimeoutSec 6
        if (\$r.ip) { return @{ ip = \$r.ip; src = "yektap" } }
    } catch {}
    foreach (\$u in @("https://api.ipify.org", "https://ifconfig.me/ip", "https://icanhazip.com")) {
        try {
            \$ip = (Invoke-RestMethod -Uri \$u -TimeoutSec 6).ToString().Trim()
            if (\$ip -match '^\d+\.\d+\.\d+\.\d+\$') { return @{ ip = \$ip; src = "fallback" } }
        } catch {}
    }
    return @{ ip = ""; src = "none" }
}

while (\$true) {
    try {
        \$det = Get-WanIp
        \$ts = [DateTimeOffset]::UtcNow.ToUnixTimeSeconds().ToString()
        \$nonce = [Guid]::NewGuid().ToString("N")
        \$canonical = "\$TunnelUid|\$(\$det.ip)|\$InternalPort|\$InternalProto||\$ts|\$nonce"
        \$hmac = New-Object System.Security.Cryptography.HMACSHA256
        \$hmac.Key = [Text.Encoding]::UTF8.GetBytes(\$Secret)
        \$sig = ([BitConverter]::ToString(\$hmac.ComputeHash([Text.Encoding]::UTF8.GetBytes(\$canonical))) -replace "-","").ToLower()
        \$body = @{
            tunnel_uid = \$TunnelUid; wan_ip = \$det.ip; port = \$InternalPort; protocol = \$InternalProto;
            cert_sha256 = ""; ip_source = \$det.src; agent_version = "4.6.0-ps"; platform = "windows-service";
            timestamp = [int]\$ts; nonce = \$nonce; signature = \$sig
        } | ConvertTo-Json -Compress
        \$headers = @{
            "X-SmartConnect-Tunnel" = \$TunnelUid; "X-SmartConnect-Timestamp" = \$ts;
            "X-SmartConnect-Nonce" = \$nonce; "X-SmartConnect-Signature" = \$sig
        }
        \$resp = Invoke-RestMethod -Method Post -Uri "\$Portal/?emslm_api=sc-checkin" -Body \$body -ContentType "application/json" -Headers \$headers -TimeoutSec 12
        if (\$resp.poll_interval_sec) { \$Interval = [Math]::Max(5, [Math]::Min(60, [int]\$resp.poll_interval_sec)) }
    } catch {}
    Start-Sleep -Seconds \$Interval
}
'@

Set-Content -Path "\$InstallDir\\smartconnect-agent.ps1" -Value \$AgentScript -Encoding UTF8

\$Action = New-ScheduledTaskAction -Execute "powershell.exe" -Argument "-NoProfile -WindowStyle Hidden -ExecutionPolicy Bypass -File `"\$InstallDir\\smartconnect-agent.ps1`""
\$Trigger = New-ScheduledTaskTrigger -AtStartup
\$Principal = New-ScheduledTaskPrincipal -UserId "SYSTEM" -LogonType ServiceAccount -RunLevel Highest
\$Settings = New-ScheduledTaskSettingsSet -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -RestartCount 999 -RestartInterval (New-TimeSpan -Minutes 1)
Register-ScheduledTask -TaskName "EpicSmartConnectAgent" -Action \$Action -Trigger \$Trigger -Principal \$Principal -Settings \$Settings -Force | Out-Null
Start-ScheduledTask -TaskName "EpicSmartConnectAgent"
Write-Host "Epic SmartConnect Agent installed and running as SYSTEM service!" -ForegroundColor Green
PS1;
    }

    public static function ajax_download_agent_script() {
        check_ajax_referer( 'emslm_sc_customer', 'nonce' );
        $tid = isset( $_GET['tunnel_id'] ) ? (int) $_GET['tunnel_id'] : 0;
        $os  = sanitize_key( (string) ( $_GET['os'] ?? 'windows' ) );
        $tunnel = self::verify_customer_tunnel_ownership( $tid );
        if ( ! $tunnel ) {
            wp_die( 'دسترسی غیرمجاز.' );
        }
        $script = self::build_standalone_agent_script( $tunnel, $os );
        $ext = ( $os === 'linux' ) ? 'sh' : 'ps1';
        nocache_headers();
        header( 'Content-Type: text/plain; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="epic-smartconnect-' . sanitize_file_name( $tunnel['slug'] ) . '.' . $ext . '"' );
        echo $script;
        exit;
    }
}
