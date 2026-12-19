<?php
/**
 * REST API & AIOS-Safe Direct Query Gateway for EMSLM AppHub:
 *  - Dedicated routes: /wp-json/elm-app/v1/* and /wp-json/emslm-apps/v1/*
 *  - Collision-safe legacy ELM routes: /wp-json/elm/v1/* (never touches /elm/v1/enterprise/*)
 *  - Direct Zero-/wp-json/ AIOS Bypass: /?elm_app_api=<action>
 *  - Replay protection (Nonce + Timestamp), sliding-window Rate Limit & Ed25519 Signed Responses
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class EMSLM_AppHub_Rest {

    public static function init() {
        add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ), 25 );
        add_action( 'parse_request', array( __CLASS__, 'handle_direct_query_api' ), 1 );
        add_filter( 'rest_authentication_errors', array( __CLASS__, 'allow_apphub_rest_routes' ), 9998 );
        add_filter( 'aiowps_rest_api_whitelist', array( __CLASS__, 'append_aios_whitelist' ), 999 );
        add_filter( 'aios_rest_api_whitelist', array( __CLASS__, 'append_aios_whitelist' ), 999 );
    }

    public static function register_routes() {
        $routes = array(
            array( 'health', 'GET', 'rest_health' ),
            array( 'activate', 'POST', 'rest_activate' ),
            array( 'verify', 'POST', 'rest_verify' ),
            array( 'heartbeat', 'POST', 'rest_heartbeat' ),
            array( 'offline-sign', 'POST', 'rest_offline_sign' ),
            array( 'transfer-request', 'POST', 'rest_transfer_request' ),
            array( 'quota/consume', 'POST', 'rest_quota_consume' ),
            array( 'bazaar/verify', 'POST', 'rest_store_verify' ),
            array( 'store/verify', 'POST', 'rest_store_verify' ),
            array( 'crl', 'GET', 'rest_crl' ),
            array( 'updates', 'GET', 'rest_updates' ),
            array( 'apps/(?P<slug>[a-zA-Z0-9\-_]+)/manifest', 'GET', 'rest_app_manifest' ),
        );

        foreach ( array( 'elm-app/v1', 'emslm-apps/v1' ) as $ns ) {
            foreach ( $routes as $r ) {
                register_rest_route( $ns, '/' . $r[0], array(
                    'methods'             => $r[1],
                    'callback'            => array( __CLASS__, $r[2] ),
                    'permission_callback' => '__return_true',
                ) );
            }
        }

        // Collision-safe legacy /wp-json/elm/v1/* (never overwrites /elm/v1/enterprise/* or pre-existing routes)
        $server          = function_exists( 'rest_get_server' ) ? rest_get_server() : null;
        $existing_routes = $server ? $server->get_routes( 'elm/v1' ) : array();
        foreach ( $routes as $r ) {
            $full = '/elm/v1/' . str_replace( '(?P<slug>[a-zA-Z0-9\-_]+)', '(?P<slug>[a-zA-Z0-9\\-_]+)', $r[0] );
            if ( strpos( $full, '/enterprise' ) !== false ) {
                continue;
            }
            if ( ! isset( $existing_routes[ '/elm/v1/' . $r[0] ] ) && ! isset( $existing_routes[ $full ] ) ) {
                register_rest_route( 'elm/v1', '/' . $r[0], array(
                    'methods'             => $r[1],
                    'callback'            => array( __CLASS__, $r[2] ),
                    'permission_callback' => '__return_true',
                ) );
            }
        }
    }

    public static function allow_apphub_rest_routes( $result ) {
        $uri   = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
        $route = isset( $_GET['rest_route'] ) ? (string) $_GET['rest_route'] : '';
        $hay   = $uri . ' ' . $route;
        $is_ours = (
            strpos( $hay, '/elm-app/v1' ) !== false
            || strpos( $hay, '/emslm-apps/v1' ) !== false
            || strpos( $hay, 'elm-app%2Fv1' ) !== false
            || ( strpos( $hay, '/elm/v1/' ) !== false && strpos( $hay, '/elm/v1/enterprise' ) === false )
        );
        if ( $is_ours && is_wp_error( $result ) ) {
            return true;
        }
        return $result;
    }

    public static function append_aios_whitelist( $routes ) {
        if ( ! is_array( $routes ) ) {
            $routes = array();
        }
        $add = array(
            '/elm-app/v1/health',
            '/elm-app/v1/activate',
            '/elm-app/v1/verify',
            '/elm-app/v1/heartbeat',
            '/elm-app/v1/offline-sign',
            '/elm-app/v1/transfer-request',
            '/elm-app/v1/quota/consume',
            '/elm-app/v1/bazaar/verify',
            '/elm-app/v1/store/verify',
            '/elm-app/v1/crl',
            '/elm-app/v1/updates',
            '/emslm-apps/v1/health',
            '/emslm-apps/v1/activate',
            '/emslm-apps/v1/verify',
            '/emslm-apps/v1/heartbeat',
            '/emslm-apps/v1/crl',
            '/emslm-apps/v1/updates',
            '/elm/v1/health',
            '/elm/v1/activate',
            '/elm/v1/verify',
            '/elm/v1/heartbeat',
            '/elm/v1/bazaar/verify',
            '/elm/v1/crl',
            '/elm/v1/updates',
        );
        return array_values( array_unique( array_merge( $routes, $add ) ) );
    }

    public static function handle_direct_query_api() {
        if ( empty( $_GET['elm_app_api'] ) ) {
            return;
        }
        $action  = sanitize_key( wp_unslash( $_GET['elm_app_api'] ) );
        $allowed = array( 'health', 'activate', 'verify', 'heartbeat', 'offline-sign', 'transfer-request', 'quota-consume', 'bazaar-verify', 'store-verify', 'crl', 'updates', 'manifest' );
        if ( ! in_array( $action, $allowed, true ) ) {
            return;
        }

        while ( ob_get_level() > 0 ) {
            ob_end_clean();
        }
        nocache_headers();
        header( 'Content-Type: application/json; charset=utf-8' );
        header( 'X-EMSLM-AppHub-Transport: direct-query-aios-bypass' );

        $raw  = file_get_contents( 'php://input' );
        $json = json_decode( (string) $raw, true );
        if ( ! is_array( $json ) ) {
            $json = array();
        }
        $params = array_merge( wp_unslash( $_GET ), $json );
        $req    = new WP_REST_Request( in_array( $action, array( 'health', 'crl', 'updates', 'manifest' ), true ) ? 'GET' : 'POST' );
        foreach ( $params as $k => $v ) {
            $req->set_param( $k, $v );
        }
        if ( ! empty( $_SERVER['HTTP_X_ELM_NONCE'] ) ) {
            $req->set_header( 'X-ELM-Nonce', wp_unslash( $_SERVER['HTTP_X_ELM_NONCE'] ) );
        }
        if ( ! empty( $_SERVER['HTTP_X_ELM_TIMESTAMP'] ) ) {
            $req->set_header( 'X-ELM-Timestamp', wp_unslash( $_SERVER['HTTP_X_ELM_TIMESTAMP'] ) );
        }

        switch ( $action ) {
            case 'health':
                $resp = self::rest_health( $req );
                break;
            case 'activate':
                $resp = self::rest_activate( $req );
                break;
            case 'verify':
                $resp = self::rest_verify( $req );
                break;
            case 'heartbeat':
                $resp = self::rest_heartbeat( $req );
                break;
            case 'offline-sign':
                $resp = self::rest_offline_sign( $req );
                break;
            case 'transfer-request':
                $resp = self::rest_transfer_request( $req );
                break;
            case 'quota-consume':
                $resp = self::rest_quota_consume( $req );
                break;
            case 'bazaar-verify':
            case 'store-verify':
                $resp = self::rest_store_verify( $req );
                break;
            case 'crl':
                $resp = self::rest_crl( $req );
                break;
            case 'updates':
                $resp = self::rest_updates( $req );
                break;
            case 'manifest':
                $resp = self::rest_app_manifest( $req );
                break;
            default:
                $resp = new WP_Error( 'apphub_bad_action', 'اکشن نامعتبر است.', array( 'status' => 404 ) );
        }

        $status = 200;
        if ( $resp instanceof WP_REST_Response ) {
            $status = $resp->get_status();
            $data   = $resp->get_data();
        } elseif ( is_wp_error( $resp ) ) {
            $ed     = $resp->get_error_data();
            $status = is_array( $ed ) && ! empty( $ed['status'] ) ? (int) $ed['status'] : 400;
            $data   = array( 'ok' => false, 'code' => $resp->get_error_code(), 'message' => $resp->get_error_message() );
        } else {
            $data = $resp;
        }
        status_header( $status );
        echo wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
        exit;
    }

    private static function resolve_app_and_guard( WP_REST_Request $req, $enforce_replay_if_present = true ) {
        $slug = sanitize_title( (string) ( $req->get_param( 'app_slug' ) ?: $req->get_param( 'product_slug' ) ?: $req->get_param( 'slug' ) ?: 'epic-ghost-gps' ) );
        $app  = EMSLM_AppHub_Engine::get_app_by_slug_or_id( $slug );
        if ( ! $app || $app['status'] !== 'active' ) {
            return new WP_Error( 'apphub_unknown_app', 'اپلیکیشن با اسلاگ مشخص‌شده یافت نشد یا غیرفعال است.', array( 'status' => 404 ) );
        }

        $sec   = json_decode( (string) ( $app['security_config_json'] ?? '' ), true ) ?: array();
        $limit = max( 10, (int) ( $sec['rate_limit_per_min'] ?? 60 ) );
        $ip    = sanitize_text_field( (string) ( $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0' ) );
        if ( ! EMSLM_AppHub_Crypto::check_rate_limit( $slug . '|' . $ip, $limit ) ) {
            EMSLM_AppHub_DB::log_activation_event( (int) $app['id'], 0, '', 'rate_limited', 'blocked', array( 'ip' => $ip ) );
            return new WP_Error( 'apphub_rate_limited', 'تعداد درخواست‌ها بیش از حد مجاز است. لطفاً کمی صبر کنید.', array( 'status' => 429 ) );
        }

        if ( $enforce_replay_if_present ) {
            $nonce = $req->get_header( 'X-ELM-Nonce' ) ?: $req->get_param( 'nonce' );
            $ts    = $req->get_header( 'X-ELM-Timestamp' ) ?: $req->get_param( 'request_ts' );
            $win   = max( 60, (int) ( $sec['enforce_replay_window'] ?? 300 ) );
            $rg    = EMSLM_AppHub_Crypto::check_replay_guard( $nonce, $ts, $win );
            if ( ! $rg['ok'] ) {
                EMSLM_AppHub_DB::log_activation_event( (int) $app['id'], 0, '', 'replay_blocked', 'blocked', array( 'code' => $rg['code'] ) );
                return new WP_Error( $rg['code'], $rg['message'], array( 'status' => 403 ) );
            }
        }
        return $app;
    }

    private static function respond_signed( array $app, array $payload, $status = 200 ) {
        $sec = json_decode( (string) ( $app['security_config_json'] ?? '' ), true ) ?: array();
        if ( ! empty( $sec['require_signed_response'] ) ) {
            $env = EMSLM_AppHub_Crypto::sign_api_response_envelope( (int) $app['id'], $payload );
            if ( ! empty( $env['signature'] ) ) {
                $payload['_sig']     = $env['signature'];
                $payload['_sig_ver'] = $env['key_version'];
            }
        }
        $resp = new WP_REST_Response( $payload, $status );
        if ( ! empty( $payload['_sig'] ) ) {
            $resp->header( 'X-ELM-Signature', $payload['_sig'] );
            $resp->header( 'X-ELM-Key-Version', (string) $payload['_sig_ver'] );
        }
        return $resp;
    }

    public static function rest_health( WP_REST_Request $req ) {
        return new WP_REST_Response( array(
            'ok'         => true,
            'service'    => 'emslm-apphub',
            'version'    => defined( 'EMSLM_VERSION' ) ? EMSLM_VERSION : '5.3.0',
            'server_ts'  => time(),
            'sodium'     => EMSLM_AppHub_Crypto::has_sodium(),
            'aios_ready' => true,
        ), 200 );
    }

    public static function rest_app_manifest( WP_REST_Request $req ) {
        $app = self::resolve_app_and_guard( $req, false );
        if ( is_wp_error( $app ) ) {
            return $app;
        }
        $key      = EMSLM_AppHub_Crypto::get_active_key( (int) $app['id'] );
        $channels = json_decode( (string) ( $app['channels_config_json'] ?? '' ), true ) ?: array();
        // Scrub Bazaar developer secret credentials before returning public manifest!
        if ( isset( $channels['CAFE_BAZAAR'] ) ) {
            unset( $channels['CAFE_BAZAAR']['api_client_secret'], $channels['CAFE_BAZAAR']['api_refresh_token_enc'], $channels['CAFE_BAZAAR']['api_refresh_token'] );
        }
        global $wpdb;
        $t_plans = EMSLM_AppHub_DB::table( 'app_plans' );
        $plans   = $wpdb->get_results( $wpdb->prepare(
            "SELECT plan_slug, title, license_model, duration_days, max_devices, offline_grace_days, quota_limit, feature_flags_json, store_skus_json, price_toman FROM {$t_plans} WHERE app_id = %d AND is_active = 1 ORDER BY sort_order ASC",
            (int) $app['id']
        ), ARRAY_A );

        return self::respond_signed( $app, array(
            'ok'                 => true,
            'app_slug'           => $app['app_slug'],
            'app_name'           => $app['app_name'],
            'package_name'       => $app['package_name'],
            'default_channel'    => $app['default_channel'],
            'ed25519_public_hex' => $key ? $key['public_key_hex'] : '',
            'ed25519_public_b64' => $key ? $key['public_key_b64'] : '',
            'channels'           => $channels,
            'plans'              => $plans,
            'server_ts'          => time(),
        ) );
    }

    public static function rest_activate( WP_REST_Request $req ) {
        $app = self::resolve_app_and_guard( $req );
        if ( is_wp_error( $app ) ) {
            return $app;
        }
        $res = EMSLM_AppHub_Engine::activate_or_verify( $app, $req->get_params(), 'activate' );
        if ( is_wp_error( $res ) ) {
            return $res;
        }
        return self::respond_signed( $app, $res );
    }

    public static function rest_verify( WP_REST_Request $req ) {
        $app = self::resolve_app_and_guard( $req );
        if ( is_wp_error( $app ) ) {
            return $app;
        }
        $res = EMSLM_AppHub_Engine::activate_or_verify( $app, $req->get_params(), 'verify' );
        if ( is_wp_error( $res ) ) {
            return $res;
        }
        return self::respond_signed( $app, $res );
    }

    public static function rest_heartbeat( WP_REST_Request $req ) {
        $app = self::resolve_app_and_guard( $req );
        if ( is_wp_error( $app ) ) {
            return $app;
        }
        $res = EMSLM_AppHub_Engine::activate_or_verify( $app, $req->get_params(), 'heartbeat' );
        if ( is_wp_error( $res ) ) {
            return $res;
        }
        return self::respond_signed( $app, $res );
    }

    public static function rest_offline_sign( WP_REST_Request $req ) {
        $app = self::resolve_app_and_guard( $req );
        if ( is_wp_error( $app ) ) {
            return $app;
        }
        $res = EMSLM_AppHub_Engine::sign_offline_request( $app, $req->get_params() );
        if ( is_wp_error( $res ) ) {
            return $res;
        }
        return self::respond_signed( $app, $res );
    }

    public static function rest_transfer_request( WP_REST_Request $req ) {
        $app = self::resolve_app_and_guard( $req );
        if ( is_wp_error( $app ) ) {
            return $app;
        }
        $key      = (string) ( $req->get_param( 'license_key' ) ?: $req->get_param( 'serial' ) ?: '' );
        $old_hwid = sanitize_text_field( (string) ( $req->get_param( 'old_hardware_id' ) ?: '' ) );
        $new_hwid = sanitize_text_field( (string) ( $req->get_param( 'new_hardware_id' ) ?: $req->get_param( 'hardware_id' ) ?: '' ) );
        $res      = EMSLM_AppHub_Engine::transfer_device( $app, $key, $old_hwid, $new_hwid, false, get_current_user_id() );
        if ( is_wp_error( $res ) ) {
            return $res;
        }
        return self::respond_signed( $app, $res );
    }

    public static function rest_quota_consume( WP_REST_Request $req ) {
        $app = self::resolve_app_and_guard( $req );
        if ( is_wp_error( $app ) ) {
            return $app;
        }
        $key  = (string) ( $req->get_param( 'license_key' ) ?: $req->get_param( 'serial' ) ?: '' );
        $amt  = (int) ( $req->get_param( 'amount' ) ?: 1 );
        $hwid = sanitize_text_field( (string) ( $req->get_param( 'hardware_id' ) ?: '' ) );
        $res  = EMSLM_AppHub_Engine::consume_quota( $app, $key, $amt, $hwid );
        if ( is_wp_error( $res ) ) {
            return $res;
        }
        return self::respond_signed( $app, $res );
    }

    public static function rest_store_verify( WP_REST_Request $req ) {
        $app = self::resolve_app_and_guard( $req );
        if ( is_wp_error( $app ) ) {
            return $app;
        }
        $res = EMSLM_AppHub_Stores::verify_store_purchase( $app, $req->get_params() );
        if ( is_wp_error( $res ) ) {
            return $res;
        }
        return self::respond_signed( $app, $res );
    }

    public static function rest_crl( WP_REST_Request $req ) {
        $app = self::resolve_app_and_guard( $req, false );
        if ( is_wp_error( $app ) ) {
            return $app;
        }
        return new WP_REST_Response( EMSLM_AppHub_Engine::build_signed_crl( $app ), 200 );
    }

    public static function rest_updates( WP_REST_Request $req ) {
        $app = self::resolve_app_and_guard( $req, false );
        if ( is_wp_error( $app ) ) {
            return $app;
        }
        $ch  = sanitize_text_field( (string) ( $req->get_param( 'channel' ) ?: '' ) );
        $ver = (int) ( $req->get_param( 'version_code' ) ?: 0 );
        return self::respond_signed( $app, EMSLM_AppHub_Engine::get_updates_for_app( $app, $ch, $ver ) );
    }
}
