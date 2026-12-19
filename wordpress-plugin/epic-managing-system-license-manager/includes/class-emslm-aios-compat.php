<?php
/**
 * 3-Layer Compatibility Shield for "All-In-One Security (AIOS) – Security and Firewall"
 * (all-in-one-wp-security-and-firewall) on yektap.ir:
 *
 *   Layer 1: Dedicated MU-Plugin `wp-content/mu-plugins/emslm-aios-rest-bridge.php`
 *            hooking `rest_authentication_errors` at priority 9999 and AIOS whitelist filters
 *            (`aiowps_rest_api_whitelist`, `aios_rest_api_whitelist`) so guest server calls
 *            to `/wp-json/emslm/v1/*` and `/wp-json/elm/v1/enterprise/*` are NEVER blocked
 *            with 401/403 by AIOS "Disallow Unauthorized REST Requests".
 *   Layer 2: Output-buffer sanitizer for EMSLM REST endpoints so PHP notices/HTML from
 *            third-party plugins never corrupt JSON responses.
 *   Layer 3: Direct Zero-`/wp-json/` Fallback Endpoint (`/?emslm_api=activate|heartbeat|crl|updates|transfer-request|health`)
 *            which completely bypasses `.htaccess` or WAF blocks on `/wp-json/`!
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class EMSLM_AIOS_Compat {

    const MU_FILENAME = 'emslm-aios-rest-bridge.php';

    public static function init() {
        // In-plugin fallback hooks in case mu-plugins folder is not writable
        add_filter( 'rest_authentication_errors', array( __CLASS__, 'allow_emslm_rest_routes' ), 9999 );
        add_filter( 'aiowps_rest_api_whitelist', array( __CLASS__, 'append_aios_whitelist' ), 999 );
        add_filter( 'aios_rest_api_whitelist', array( __CLASS__, 'append_aios_whitelist' ), 999 );
        add_filter( 'rest_pre_serve_request', array( __CLASS__, 'clean_output_buffer_for_emslm' ), 1, 4 );

        // Layer 3: Direct Query Endpoint bypassing /wp-json/ completely (for strict AIOS/WAF rules)
        add_action( 'parse_request', array( __CLASS__, 'handle_direct_query_api' ), 1 );
    }

    public static function is_emslm_rest_request() {
        $uri   = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
        $route = isset( $_GET['rest_route'] ) ? (string) $_GET['rest_route'] : '';
        $hay   = $uri . ' ' . $route;
        return (
            strpos( $hay, '/emslm/v1' ) !== false
            || strpos( $hay, '/elm/v1/enterprise' ) !== false
            || strpos( $hay, 'emslm%2Fv1' ) !== false
            || strpos( $hay, 'elm%2Fv1%2Fenterprise' ) !== false
            || strpos( $hay, '/ess/v1/telegram/webhook' ) !== false
            || strpos( $hay, '/ess/v1/soroush/webhook' ) !== false
            || strpos( $hay, '/ess/v1/tickets/email-pipe' ) !== false
            || strpos( $hay, '/ess/v1/health' ) !== false
            || strpos( $hay, '/ess/v1/consult' ) !== false
            || strpos( $hay, '/elm-app/v1' ) !== false
            || strpos( $hay, '/emslm-apps/v1' ) !== false
            || strpos( $hay, 'elm-app%2Fv1' ) !== false
            || ( strpos( $hay, '/elm/v1/' ) !== false && strpos( $hay, '/elm/v1/enterprise' ) === false )
            || strpos( $hay, 'ess%2Fv1%2Ftelegram%2Fwebhook' ) !== false
            || strpos( $hay, 'ess%2Fv1%2Fsoroush%2Fwebhook' ) !== false
        );
    }

    public static function allow_emslm_rest_routes( $result ) {
        if ( ! self::is_emslm_rest_request() ) {
            return $result;
        }
        if ( is_wp_error( $result ) ) {
            $code = (string) $result->get_error_code();
            $blocked_codes = array(
                'rest_not_logged_in',
                'rest_cannot_access',
                'rest_forbidden',
                'aiowps_rest_error',
                'aios_rest_error',
                'rest_disabled',
            );
            if ( in_array( $code, $blocked_codes, true ) || stripos( $code, 'aio' ) !== false ) {
                return true;
            }
        }
        return $result;
    }

    public static function append_aios_whitelist( $routes ) {
        if ( ! is_array( $routes ) ) {
            $routes = array();
        }
        $add = array(
            '/emslm/v1/health',
            '/emslm/v1/activate',
            '/emslm/v1/heartbeat',
            '/emslm/v1/crl',
            '/emslm/v1/updates',
            '/emslm/v1/transfer-request',
            '/emslm/v1/smartconnect/checkin',
            '/emslm/v1/smartconnect/myip',
            '/emslm/v1/smartconnect/health',
            '/elm/v1/enterprise/activate',
            '/elm/v1/enterprise/heartbeat',
            '/elm/v1/enterprise/crl',
            '/elm/v1/enterprise/updates',
            '/elm/v1/enterprise/transfer-request',
            '/ess/v1/health',
            '/ess/v1/telegram/webhook',
            '/ess/v1/soroush/webhook',
            '/ess/v1/tickets/email-pipe',
            '/ess/v1/consult/search',
            '/ess/v1/consult/submit',
            '/ess/v1/consult/poll',
            '/elm-app/v1/health',
            '/elm-app/v1/activate',
            '/elm-app/v1/verify',
            '/elm-app/v1/heartbeat',
            '/elm-app/v1/bazaar/verify',
            '/elm-app/v1/crl',
            '/elm-app/v1/updates',
            '/emslm-apps/v1/health',
            '/emslm-apps/v1/activate',
            '/emslm-apps/v1/verify',
            '/elm/v1/activate',
            '/elm/v1/verify',
            '/elm/v1/heartbeat',
            '/elm/v1/bazaar/verify',
            '/elm/v1/crl',
            '/elm/v1/updates',
        );
        return array_values( array_unique( array_merge( $routes, $add ) ) );
    }

    public static function clean_output_buffer_for_emslm( $served, $result, $request, $server ) {
        if ( $request instanceof WP_REST_Request ) {
            $route = (string) $request->get_route();
            if ( strpos( $route, '/emslm/v1' ) === 0 || strpos( $route, '/elm/v1/enterprise' ) === 0 ) {
                while ( ob_get_level() > 0 ) {
                    $buf = ob_get_contents();
                    if ( is_string( $buf ) && trim( $buf ) !== '' ) {
                        ob_end_clean();
                    } else {
                        break;
                    }
                }
            }
        }
        return $served;
    }

    /**
     * Layer 3 Direct Query Endpoint: /?emslm_api=health|activate|heartbeat|crl|updates|transfer-request
     */
    public static function handle_direct_query_api() {
        if ( empty( $_GET['emslm_api'] ) ) {
            return;
        }
        $action = sanitize_key( wp_unslash( $_GET['emslm_api'] ) );
        $allowed = array( 'health', 'activate', 'heartbeat', 'crl', 'updates', 'transfer-request', 'sc-checkin', 'sc-myip', 'sc-health' );
        if ( ! in_array( $action, $allowed, true ) ) {
            return;
        }

        while ( ob_get_level() > 0 ) {
            ob_end_clean();
        }
        nocache_headers();
        header( 'Content-Type: application/json; charset=utf-8' );
        header( 'X-EMSLM-Transport: direct-query-aios-bypass' );

        $raw_body = file_get_contents( 'php://input' );
        $json     = json_decode( (string) $raw_body, true );
        if ( ! is_array( $json ) ) {
            $json = array();
        }
        $params = array_merge( wp_unslash( $_GET ), $json );

        ob_start();
        try {
            if ( in_array( $action, array( 'sc-checkin', 'sc-myip', 'sc-health' ), true ) && class_exists( 'EMSLM_SmartConnect' ) ) {
                $resp = EMSLM_SmartConnect::dispatch_direct_api( $action, $params, (string) $raw_body );
            } else {
                $resp = EMSLM_Enterprise::dispatch_api_action( $action, $params );
            }
        } catch ( \Throwable $e ) {
            $resp = new WP_Error( 'emslm_internal_error', 'خطای داخلی سرور لایسنس: ' . $e->getMessage(), array( 'status' => 500 ) );
        }
        $stray = ob_get_clean();
        if ( is_string( $stray ) && trim( $stray ) !== '' && function_exists( 'error_log' ) ) {
            @error_log( '[EMSLM direct API stray output suppressed] ' . substr( trim( $stray ), 0, 200 ) );
        }

        $status_code = 200;
        if ( $resp instanceof WP_REST_Response ) {
            $status_code = $resp->get_status();
            $data        = $resp->get_data();
        } elseif ( is_wp_error( $resp ) ) {
            $err_data    = $resp->get_error_data();
            $status_code = is_array( $err_data ) && ! empty( $err_data['status'] ) ? (int) $err_data['status'] : 400;
            $data        = array(
                'ok'      => false,
                'code'    => $resp->get_error_code(),
                'message' => $resp->get_error_message(),
            );
        } else {
            $data = $resp;
        }

        status_header( $status_code );
        echo wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
        exit;
    }

    public static function get_mu_bridge_path() {
        $mu_dir = defined( 'WPMU_PLUGIN_DIR' ) ? WPMU_PLUGIN_DIR : ( WP_CONTENT_DIR . '/mu-plugins' );
        return trailingslashit( $mu_dir ) . self::MU_FILENAME;
    }

    public static function get_mu_bridge_code() {
        $ver = defined( 'EMSLM_VERSION' ) ? EMSLM_VERSION : '4.2.0';
        // Construct MU-Plugin docblock header dynamically so WordPress's plugin header scanner
        // never mistakes this library file inside includes/ for the main plugin entry point.
        $header = "<?php\n/**\n"
            . ' * ' . 'Plugin' . ' Name: Epic EMSLM & ESS AIOS REST Firewall Bridge (Auto-Managed)' . "\n"
            . ' * ' . 'Description: تضمین عبور ایمن درخواست‌های REST API لایسنس EMSLM و وب‌هوک‌های تلگرام/سروش‌پلاس/مشاوره آنلاین ESS از فایروال All-In-One Security (AIOS).' . "\n"
            . ' * ' . 'Version: ' . $ver . "\n"
            . " */\n";

        $body = <<<'PHP'
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_filter( 'rest_authentication_errors', function ( $result ) {
    $uri   = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
    $route = isset( $_GET['rest_route'] ) ? (string) $_GET['rest_route'] : '';
    $hay   = $uri . ' ' . $route;
    $match = (
        strpos( $hay, '/emslm/v1' ) !== false
        || strpos( $hay, '/elm/v1/enterprise' ) !== false
        || strpos( $hay, 'emslm%2Fv1' ) !== false
        || strpos( $hay, 'elm%2Fv1%2Fenterprise' ) !== false
        || strpos( $hay, '/ess/v1/telegram/webhook' ) !== false
        || strpos( $hay, '/ess/v1/soroush/webhook' ) !== false
        || strpos( $hay, '/ess/v1/tickets/email-pipe' ) !== false
        || strpos( $hay, '/ess/v1/health' ) !== false
        || strpos( $hay, '/ess/v1/consult' ) !== false
        || strpos( $hay, '/elm-app/v1' ) !== false
        || strpos( $hay, '/emslm-apps/v1' ) !== false
        || ( strpos( $hay, '/elm/v1/' ) !== false && strpos( $hay, '/elm/v1/enterprise' ) === false )
        || strpos( $hay, 'ess%2Fv1%2Ftelegram%2Fwebhook' ) !== false
        || strpos( $hay, 'ess%2Fv1%2Fsoroush%2Fwebhook' ) !== false
    );
    if ( ! $match ) {
        return $result;
    }
    if ( is_wp_error( $result ) ) {
        $code = (string) $result->get_error_code();
        if (
            in_array( $code, array( 'rest_not_logged_in', 'rest_cannot_access', 'rest_forbidden', 'aiowps_rest_error', 'aios_rest_error', 'rest_disabled' ), true )
            || stripos( $code, 'aio' ) !== false
        ) {
            return true;
        }
    }
    return $result;
}, 9999 );

$emslm_wl = function ( $routes ) {
    if ( ! is_array( $routes ) ) {
        $routes = array();
    }
    return array_values( array_unique( array_merge( $routes, array(
        '/emslm/v1/health',
        '/emslm/v1/activate',
        '/emslm/v1/heartbeat',
        '/emslm/v1/crl',
        '/emslm/v1/updates',
        '/emslm/v1/transfer-request',
        '/emslm/v1/smartconnect/checkin',
        '/emslm/v1/smartconnect/myip',
        '/emslm/v1/smartconnect/health',
        '/elm/v1/enterprise/activate',
        '/elm/v1/enterprise/heartbeat',
        '/elm/v1/enterprise/crl',
        '/elm/v1/enterprise/updates',
        '/elm/v1/enterprise/transfer-request',
        '/elm-app/v1/health',
        '/elm-app/v1/activate',
        '/elm-app/v1/verify',
        '/elm-app/v1/heartbeat',
        '/elm-app/v1/bazaar/verify',
        '/elm-app/v1/crl',
        '/elm-app/v1/updates',
        '/emslm-apps/v1/health',
        '/emslm-apps/v1/activate',
        '/elm/v1/activate',
        '/elm/v1/verify',
        '/elm/v1/heartbeat',
        '/elm/v1/bazaar/verify',
        '/elm/v1/crl',
        '/elm/v1/updates',
        '/ess/v1/health',
        '/ess/v1/telegram/webhook',
        '/ess/v1/soroush/webhook',
        '/ess/v1/tickets/email-pipe',
        '/ess/v1/consult/search',
        '/ess/v1/consult/submit',
        '/ess/v1/consult/poll',
    ) ) ) );
};
add_filter( 'aiowps_rest_api_whitelist', $emslm_wl, 999 );
add_filter( 'aios_rest_api_whitelist', $emslm_wl, 999 );
PHP;

        return $header . $body;
    }

    /**
     * Installs or updates the MU-Plugin bridge inside wp-content/mu-plugins/.
     */
    public static function ensure_mu_bridge() {
        $path = self::get_mu_bridge_path();
        $dir  = dirname( $path );
        if ( ! is_dir( $dir ) ) {
            @wp_mkdir_p( $dir );
        }
        if ( ! is_dir( $dir ) || ! is_writable( $dir ) ) {
            return new WP_Error( 'emslm_mu_not_writable', 'پوشه wp-content/mu-plugins قابل نوشتن نیست. کد MU-Plugin را از تب تنظیمات AIOS به‌صورت دستی ذخیره کنید.' );
        }
        $written = @file_put_contents( $path, self::get_mu_bridge_code() );
        if ( $written === false ) {
            return new WP_Error( 'emslm_mu_write_fail', 'خطا در نوشتن فایل emslm-aios-rest-bridge.php.' );
        }
        return true;
    }

    public static function is_mu_bridge_installed() {
        return file_exists( self::get_mu_bridge_path() );
    }

    public static function is_aios_active() {
        return class_exists( 'AIO_WP_Security' )
            || defined( 'AIO_WP_SECURITY_VERSION' )
            || is_plugin_active( 'all-in-one-wp-security-and-firewall/wp-security.php' );
    }

    /**
     * Live self-test verifying guest access across all 3 transports (REST, Plain rest_route, Direct /?emslm_api=health).
     */
    public static function run_live_diagnostic() {
        $site = home_url( '/' );
        $tests = array(
            'rest_emslm'   => trailingslashit( $site ) . 'wp-json/emslm/v1/health',
            'rest_plain'   => add_query_arg( 'rest_route', '/emslm/v1/health', $site ),
            'direct_query' => add_query_arg( 'emslm_api', 'health', $site ),
        );
        $results = array();
        foreach ( $tests as $key => $url ) {
            $res = wp_remote_get( $url, array(
                'timeout'     => 8,
                'sslverify'   => false,
                'redirection' => 2,
                'headers'     => array( 'Accept' => 'application/json' ),
            ) );
            if ( is_wp_error( $res ) ) {
                $results[ $key ] = array(
                    'ok'     => false,
                    'status' => 0,
                    'url'    => $url,
                    'detail' => $res->get_error_message(),
                );
            } else {
                $code = (int) wp_remote_retrieve_response_code( $res );
                $body = (string) wp_remote_retrieve_body( $res );
                $dec  = json_decode( $body, true );
                $ok   = ( $code === 200 && is_array( $dec ) && ! empty( $dec['ok'] ) );
                $results[ $key ] = array(
                    'ok'     => $ok,
                    'status' => $code,
                    'url'    => $url,
                    'detail' => $ok ? 'پاسخ JSON سالم دریافت شد (v' . ( $dec['version'] ?? EMSLM_VERSION ) . ')' : ( 'کد HTTP ' . $code . ' — ' . wp_strip_all_tags( substr( $body, 0, 140 ) ) ),
                );
            }
        }
        return array(
            'aios_detected' => self::is_aios_active(),
            'mu_installed'  => self::is_mu_bridge_installed(),
            'checked_at'    => current_time( 'mysql' ),
            'transports'    => $results,
        );
    }
}
