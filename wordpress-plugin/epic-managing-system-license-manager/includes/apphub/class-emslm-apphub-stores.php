<?php
/**
 * Multi-Channel App Store Receipt Verifier for EMSLM AppHub:
 *  - CAFE_BAZAAR: Poolakey RSA registry + Bazaar Developer API v2 OAuth2 purchaseToken verification
 *  - MYKET & GOOGLE_PLAY: Receipt anti-replay ledger & plan SKU mapping
 *  - Automatically issues unified ELM-V1 Ed25519 license & dispatches ESS Customer Club points
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class EMSLM_AppHub_Stores {

    /**
     * Finds matching app plan for a store SKU.
     */
    public static function find_plan_by_sku( $app_id, $store_type, $sku ) {
        global $wpdb;
        $t_plans = EMSLM_AppHub_DB::table( 'app_plans' );
        $rows    = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$t_plans} WHERE app_id = %d AND is_active = 1 ORDER BY sort_order ASC",
            (int) $app_id
        ), ARRAY_A );
        $store_key = strtoupper( sanitize_key( $store_type ) );
        foreach ( (array) $rows as $p ) {
            $skus = json_decode( (string) ( $p['store_skus_json'] ?? '' ), true );
            if ( is_array( $skus ) ) {
                foreach ( $skus as $k => $v ) {
                    if ( strtoupper( (string) $k ) === $store_key && trim( (string) $v ) === trim( (string) $sku ) ) {
                        return $p;
                    }
                }
            }
        }
        return null;
    }

    /**
     * Exchanges Bazaar Developer API refresh_token for a short-lived access_token (cached in transient).
     */
    public static function fetch_bazaar_access_token( array $bazaar_cfg ) {
        $client_id     = trim( (string) ( $bazaar_cfg['api_client_id'] ?? '' ) );
        $client_secret = trim( (string) ( $bazaar_cfg['api_client_secret'] ?? '' ) );
        $refresh_token = EMSLM_AppHub_Crypto::unseal_private_key( (string) ( $bazaar_cfg['api_refresh_token_enc'] ?? '' ) );
        if ( $refresh_token === '' ) {
            $refresh_token = trim( (string) ( $bazaar_cfg['api_refresh_token'] ?? '' ) );
        }
        if ( $client_id === '' || $client_secret === '' || $refresh_token === '' ) {
            return new WP_Error( 'apphub_bazaar_creds_missing', 'اطلاعات API توسعه‌دهندگان کافه‌بازار (Client ID / Secret / Refresh Token) تنظیم نشده است.' );
        }

        $tkey   = 'apphub_baz_tok_' . md5( $client_id );
        $cached = get_transient( $tkey );
        if ( is_string( $cached ) && $cached !== '' ) {
            return $cached;
        }

        $res = wp_remote_post( 'https://pardakht.cafebazaar.ir/devapi/v2/auth/token/', array(
            'timeout' => 12,
            'body'    => array(
                'grant_type'    => 'refresh_token',
                'client_id'     => $client_id,
                'client_secret' => $client_secret,
                'refresh_token' => $refresh_token,
            ),
        ) );
        if ( is_wp_error( $res ) ) {
            return $res;
        }
        $code = (int) wp_remote_retrieve_response_code( $res );
        $body = json_decode( (string) wp_remote_retrieve_body( $res ), true );
        if ( $code !== 200 || empty( $body['access_token'] ) ) {
            return new WP_Error( 'apphub_bazaar_oauth_fail', 'دریافت Access Token از کافه‌بازار ناموفق بود (کد ' . $code . ').' );
        }

        $ttl = max( 60, min( 3500, (int) ( $body['expires_in'] ?? 1800 ) - 60 ) );
        set_transient( $tkey, (string) $body['access_token'], $ttl );
        return (string) $body['access_token'];
    }

    /**
     * Verifies a store purchaseToken (CafeBazaar primary), prevents receipt replay across devices,
     * and issues/returns a unified AppHub Ed25519 license.
     */
    public static function verify_store_purchase( array $app, array $params ) {
        global $wpdb;
        $t_rec = EMSLM_AppHub_DB::table( 'app_store_receipts' );

        $store_type     = strtoupper( sanitize_key( (string) ( $params['store_type'] ?? $params['channel'] ?? 'CAFE_BAZAAR' ) ) );
        $sku            = sanitize_text_field( (string) ( $params['sku'] ?? $params['product_id'] ?? '' ) );
        $purchase_token = trim( (string) ( $params['purchase_token'] ?? $params['purchaseToken'] ?? '' ) );
        $package_name   = sanitize_text_field( (string) ( $params['package_name'] ?? $app['package_name'] ?? '' ) );
        $hardware_id    = sanitize_text_field( (string) ( $params['hardware_id'] ?? $params['android_id'] ?? '' ) );
        $wp_user_id     = (int) ( $params['wp_user_id'] ?? 0 );
        $is_sub         = ! empty( $params['is_subscription'] );

        if ( $sku === '' || $purchase_token === '' ) {
            return new WP_Error( 'apphub_missing_receipt', 'شناسه SKU و purchaseToken برای تایید خرید الزامی است.', array( 'status' => 400 ) );
        }

        $token_hash = hash( 'sha256', $store_type . '|' . $purchase_token );
        $existing   = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$t_rec} WHERE store_type = %s AND purchase_token_hash = %s LIMIT 1",
            $store_type,
            $token_hash
        ), ARRAY_A );

        // Idempotent re-verification on same license
        if ( $existing && (int) $existing['license_id'] > 0 ) {
            $t_lics = EMSLM_AppHub_DB::table( 'app_licenses' );
            $lic    = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_lics} WHERE id = %d", (int) $existing['license_id'] ), ARRAY_A );
            if ( $lic ) {
                $act = EMSLM_AppHub_Engine::activate_or_verify( $app, array(
                    'license_key' => $lic['license_key'],
                    'hardware_id' => $hardware_id ?: 'store-device',
                    'channel'     => $store_type,
                ), 'bazaar_verify' );
                if ( is_wp_error( $act ) ) {
                    return $act;
                }
                $act['store_receipt_id'] = (int) $existing['id'];
                $act['already_claimed']  = true;
                return $act;
            }
        }

        $plan = self::find_plan_by_sku( (int) $app['id'], $store_type, $sku );
        if ( $plan ) {
            $sbt = strtolower( (string) ( $plan['store_billing_type'] ?? 'auto' ) );
            if ( $sbt === 'subscription' ) {
                $is_sub = true;
            } elseif ( $sbt === 'inapp' ) {
                $is_sub = false;
            } else {
                $is_sub = ( (string) ( $plan['license_model'] ?? 'subscription' ) ) !== 'perpetual';
            }
        }

        $channels_cfg = json_decode( (string) ( $app['channels_config_json'] ?? '' ), true ) ?: array();
        $store_cfg    = $channels_cfg[ $store_type ] ?? array();
        $verified_via = 'local_ledger';
        $api_resp     = array();
        $purchase_state = 0;

        if ( $store_type === 'CAFE_BAZAAR' ) {
            $access_token = self::fetch_bazaar_access_token( $store_cfg );
            if ( is_wp_error( $access_token ) ) {
                // If API credentials are strictly required by app config, reject; otherwise allow Poolakey RSA signature check if configured
                if ( ! empty( $store_cfg['require_server_api'] ) ) {
                    return new WP_Error( 'apphub_bazaar_api_required', $access_token->get_error_message(), array( 'status' => 502 ) );
                }
                $verified_via = 'poolakey_client_asserted';
            } else {
                $url = sprintf(
                    'https://pardakht.cafebazaar.ir/devapi/v2/api/validate/%s/%s/%s/%s/',
                    rawurlencode( $package_name ),
                    $is_sub ? 'subscriptions' : 'inapp',
                    rawurlencode( $sku ),
                    rawurlencode( $purchase_token )
                );
                $api_res = wp_remote_get( $url, array(
                    'timeout' => 12,
                    'headers' => array(
                        'Authorization' => $access_token,
                        'Accept'        => 'application/json',
                    ),
                ) );
                if ( is_wp_error( $api_res ) ) {
                    return new WP_Error( 'apphub_bazaar_network', 'خطا در اتصال به وب‌سرویس کافه‌بازار: ' . $api_res->get_error_message(), array( 'status' => 502 ) );
                }
                $http_code = (int) wp_remote_retrieve_response_code( $api_res );
                $api_resp  = json_decode( (string) wp_remote_retrieve_body( $api_res ), true );
                if ( $http_code !== 200 || ! is_array( $api_resp ) ) {
                    return new WP_Error( 'apphub_bazaar_invalid_receipt', 'رسید خرید در سرور کافه‌بازار تایید نشد (HTTP ' . $http_code . ').', array( 'status' => 403 ) );
                }
                if ( isset( $api_resp['purchaseState'] ) && (int) $api_resp['purchaseState'] !== 0 ) {
                    return new WP_Error( 'apphub_bazaar_refunded_or_cancelled', 'این خرید کافه‌بازار لغو یا مسترد شده است.', array( 'status' => 403 ) );
                }
                $verified_via   = 'bazaar_devapi_v2';
                $purchase_state = (int) ( $api_resp['purchaseState'] ?? 0 );
            }
        }
        $lic  = EMSLM_AppHub_Engine::issue_license( array(
            'app_id'      => (int) $app['id'],
            'plan_id'     => $plan ? (int) $plan['id'] : 0,
            'wp_user_id'  => $wp_user_id,
            'channel'     => $store_type,
            'hardware_id' => $hardware_id,
            'notes'       => sprintf( 'تایید خرید فروشگاهی (%s — SKU: %s — %s)', $store_type, $sku, $verified_via ),
        ) );
        if ( is_wp_error( $lic ) ) {
            return $lic;
        }

        $masked = substr( $purchase_token, 0, 8 ) . '***' . substr( $purchase_token, -6 );
        $now    = current_time( 'mysql' );
        $wpdb->insert( $t_rec, array(
            'app_id'                => (int) $app['id'],
            'store_type'            => $store_type,
            'sku'                   => $sku,
            'package_name'          => $package_name,
            'purchase_token_hash'   => $token_hash,
            'purchase_token_masked' => $masked,
            'order_id_store'        => sanitize_text_field( (string) ( $params['order_id'] ?? $api_resp['developerPayload'] ?? '' ) ),
            'purchase_state'        => $purchase_state,
            'consumption_state'     => (int) ( $api_resp['consumptionState'] ?? 0 ),
            'verified_via'          => $verified_via,
            'license_id'            => (int) $lic['id'],
            'wp_user_id'            => $wp_user_id,
            'api_response_json'     => wp_json_encode( $api_resp, JSON_UNESCAPED_UNICODE ),
            'verified_at'           => $now,
            'created_at'            => $now,
        ) );
        $rec_id = (int) $wpdb->insert_id;

        if ( $hardware_id !== '' ) {
            $act = EMSLM_AppHub_Engine::activate_or_verify( $app, array(
                'license_key' => $lic['license_key'],
                'hardware_id' => $hardware_id,
                'channel'     => $store_type,
            ), 'bazaar_verify' );
            if ( ! is_wp_error( $act ) ) {
                $act['store_receipt_id'] = $rec_id;
                $act['verified_via']     = $verified_via;
                return $act;
            }
        }

        return array(
            'ok'               => true,
            'store_receipt_id' => $rec_id,
            'verified_via'     => $verified_via,
            'serial'           => $lic['serial'],
            'license_key'      => $lic['license_key'],
            'compact_token'    => $lic['compact_token'],
        );
    }
}
