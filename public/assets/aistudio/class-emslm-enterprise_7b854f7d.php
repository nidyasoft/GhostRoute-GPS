<?php
/**
 * Enterprise License Engine for Epic Managing System:
 *  - 5 commercial tiers + admin-only hardware-bound Trial
 *  - One-time Pre-Install Tokens (EPIC-INST-V1) with configurable TTL & 72h renewal
 *  - Paid Add-on Grants (EPIC-MOD-V1) with automatic office_basic inclusion for office_full
 *  - Offline req.json -> signed .lic generator (Ed25519)
 *  - Signed Revocation List (EPIC-CRL-V1)
 *  - Hardware Fingerprint Matching, Drift Detection, Hardware Transfer (up to 2)
 *    + Dedicated Admin "Reset Transfer Quota to 0/2" action!
 *  - REST API on `/wp-json/emslm/v1/*` + collision-safe `/wp-json/elm/v1/enterprise/*`
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class EMSLM_Enterprise {

    public static function init() {
        add_action( 'init', array( 'EMSLM_DB', 'maybe_ensure_schema_extensions' ), 5 );
        add_action( 'rest_api_init', array( __CLASS__, 'register_rest_routes' ), 20 );
    }

    public static function register_rest_routes() {
        $routes = array(
            array( 'health',           'GET',  'rest_health' ),
            array( 'activate',         'POST', 'rest_activate' ),
            array( 'heartbeat',        'POST', 'rest_heartbeat' ),
            array( 'crl',              'GET',  'rest_crl' ),
            array( 'updates',          'GET',  'rest_updates' ),
            array( 'transfer-request', 'POST', 'rest_transfer_request' ),
        );

        // Primary dedicated namespace: /wp-json/emslm/v1/*
        foreach ( $routes as $r ) {
            register_rest_route( 'emslm/v1', '/' . $r[0], array(
                'methods'             => $r[1],
                'callback'            => array( __CLASS__, $r[2] ),
                'permission_callback' => '__return_true',
            ) );
        }

        // Collision-safe backward-compatible namespace: /wp-json/elm/v1/enterprise/*
        if ( (int) get_option( 'emslm_enable_elm_compat_routes', 1 ) === 1 ) {
            $server = rest_get_server();
            $existing_routes = $server ? $server->get_routes( 'elm/v1' ) : array();
            $old_plugin_owns_elm = isset( $existing_routes['/elm/v1/enterprise/activate'] );

            if ( ! $old_plugin_owns_elm ) {
                foreach ( $routes as $r ) {
                    register_rest_route( 'elm/v1', '/enterprise/' . $r[0], array(
                        'methods'             => $r[1],
                        'callback'            => array( __CLASS__, $r[2] ),
                        'permission_callback' => '__return_true',
                    ) );
                }
            }
        }
    }

    public static function dispatch_api_action( $action, array $params ) {
        $req = new WP_REST_Request( $action === 'health' || $action === 'crl' || $action === 'updates' ? 'GET' : 'POST' );
        foreach ( $params as $k => $v ) {
            $req->set_param( $k, $v );
        }
        switch ( $action ) {
            case 'health':
                return self::rest_health( $req );
            case 'activate':
                return self::rest_activate( $req );
            case 'heartbeat':
                return self::rest_heartbeat( $req );
            case 'crl':
                return self::rest_crl( $req );
            case 'updates':
                return self::rest_updates( $req );
            case 'transfer-request':
                return self::rest_transfer_request( $req );
            default:
                return new WP_Error( 'emslm_unknown_action', 'مسیر API نامعتبر است.', array( 'status' => 404 ) );
        }
    }

    /* ---------------------------------------------------------------------
     * Customer CRM helpers
     * ------------------------------------------------------------------- */

    public static function upsert_customer( array $data ) {
        global $wpdb;
        $t   = EMSLM_DB::table( 'customers' );
        $now = current_time( 'mysql' );

        $id           = (int) ( $data['id'] ?? 0 );
        $wp_user_id   = (int) ( $data['wp_user_id'] ?? 0 );
        $email        = sanitize_email( (string) ( $data['email'] ?? '' ) );
        $full_name    = sanitize_text_field( (string) ( $data['full_name'] ?? '' ) );
        $company_name = sanitize_text_field( (string) ( $data['company_name'] ?? '' ) );

        if ( $id === 0 && $email !== '' ) {
            $id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t} WHERE email = %s LIMIT 1", $email ) );
        }
        if ( $id === 0 && $wp_user_id > 0 ) {
            $id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t} WHERE wp_user_id = %d LIMIT 1", $wp_user_id ) );
        }

        $merge_existing = ! empty( $data['merge_existing'] );
        $existing       = ( $id > 0 && $merge_existing ) ? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE id = %d", $id ), ARRAY_A ) : null;

        $pick = function ( $key, $incoming ) use ( $existing ) {
            $incoming_str = (string) $incoming;
            if ( $incoming_str !== '' ) {
                return $incoming_str;
            }
            return $existing && isset( $existing[ $key ] ) ? (string) $existing[ $key ] : '';
        };

        $final_wp_uid = $wp_user_id > 0 ? $wp_user_id : ( $existing ? (int) $existing['wp_user_id'] : 0 );
        $final_notes  = sanitize_textarea_field( (string) ( $data['notes'] ?? '' ) );
        if ( $existing && ! empty( $existing['notes'] ) && $merge_existing ) {
            $final_notes = (string) $existing['notes'];
        }

        $fields = array(
            'wp_user_id'         => $final_wp_uid,
            'full_name'          => $pick( 'full_name', $full_name ) ?: ( $pick( 'company_name', $company_name ) ?: 'مشتری سازمانی' ),
            'company_name'       => $pick( 'company_name', $company_name ),
            'mobile'             => $pick( 'mobile', sanitize_text_field( (string) ( $data['mobile'] ?? '' ) ) ),
            'email'              => $pick( 'email', $email ),
            'national_or_reg_id' => $pick( 'national_or_reg_id', sanitize_text_field( (string) ( $data['national_or_reg_id'] ?? '' ) ) ),
            'city'               => $pick( 'city', sanitize_text_field( (string) ( $data['city'] ?? '' ) ) ),
            'contract_code'      => $pick( 'contract_code', sanitize_text_field( (string) ( $data['contract_code'] ?? '' ) ) ),
            'notes'              => $final_notes,
            'updated_at'         => $now,
        );

        if ( $id > 0 ) {
            $wpdb->update( $t, $fields, array( 'id' => $id ) );
            return $id;
        }
        $fields['created_at'] = $now;
        $wpdb->insert( $t, $fields );
        $new_id = (int) $wpdb->insert_id;
        EMSLM_DB::log_audit( 'CUSTOMER_CREATED', 'info', 'customer', (string) $new_id, 'مشتری سازمانی جدید ثبت شد: ' . $fields['full_name'] );
        return $new_id;
    }

    /* ---------------------------------------------------------------------
     * License Issuance, Upgrade, Offline Signing, Pre-Install & Add-on Tokens
     * ------------------------------------------------------------------- */

    public static function create_license( array $args ) {
        global $wpdb;
        $key_row = EMSLM_DB::get_active_key();
        if ( ! $key_row || empty( $key_row['private_key_b64'] ) ) {
            return new WP_Error( 'emslm_no_key', 'کلید خصوصی امضای Ed25519 فعال نیست. ابتدا از تب تنظیمات کلید را ایمپورت یا ایجاد کنید.' );
        }

        $tier_id   = sanitize_key( (string) ( $args['tier'] ?? 'engineering' ) );
        $is_trial  = ! empty( $args['is_trial'] ) || $tier_id === 'trial';
        $tier_meta = EMSLM_Manifest::get_tier( $tier_id );

        $max_users = (int) ( $args['max_users'] ?? ( $tier_meta ? $tier_meta['maxUsers'] : ( $is_trial ? 50 : 1000 ) ) );
        if ( $max_users < 1 ) {
            $max_users = 100;
        }

        $duration_days = isset( $args['duration_days'] ) ? (int) $args['duration_days'] : ( $is_trial ? 14 : 365 );
        $offline_grace = max( 1, (int) ( $args['offline_grace_days'] ?? 10 ) );
        $modules       = EMSLM_Manifest::normalize_modules( $args['modules'] ?? array(), $is_trial ? 'engineering' : $tier_id );
        $customer_id   = (int) ( $args['customer_id'] ?? 0 );
        $order_id      = (int) ( $args['order_id'] ?? 0 );
        $mode          = ( ( $args['activation_mode'] ?? 'online' ) === 'offline' ) ? 'offline' : 'online';
        $max_transfers = max( 1, (int) ( $args['max_transfers'] ?? 2 ) );

        $serial      = EMSLM_Crypto::random_token_code( $is_trial ? 'EPIC-TRIAL' : 'EPIC-SER', 3, 4 );
        $license_key = EMSLM_Crypto::random_token_code( 'EPIC', 4, 4 );
        $now_ts      = time();
        $now_mysql   = gmdate( 'Y-m-d H:i:s', $now_ts );
        $expires_ts  = ( $duration_days > 0 ) ? ( $now_ts + ( $duration_days * 86400 ) ) : 0;
        $expires_sql = ( $expires_ts > 0 ) ? gmdate( 'Y-m-d H:i:s', $expires_ts ) : null;

        $customer = self::get_customer_by_id( $customer_id );
        $cust_name = $customer ? ( $customer['company_name'] ?: $customer['full_name'] ) : (string) ( $args['customer_name'] ?? 'سازمان مشترک' );

        $bound_fp      = sanitize_text_field( (string) ( $args['hardware_fingerprint'] ?? '' ) );
        $bound_factors = is_array( $args['hardware_factors'] ?? null ) ? $args['hardware_factors'] : array();
        $status        = ! empty( $bound_fp ) ? 'active' : 'pending_bind';

        $signed = self::sign_license_envelope( array(
            'serial'               => $serial,
            'tier'                 => $is_trial ? 'trial' : $tier_id,
            'customer_name'        => $cust_name,
            'license_mode'         => $mode,
            'max_users'            => $max_users,
            'entitlements'         => $modules,
            'is_trial'             => $is_trial,
            'issued_at_ms'         => $now_ts * 1000,
            'expires_at_ms'        => $expires_ts * 1000,
            'offline_grace_days'   => $offline_grace,
            'hardware_fingerprint' => $bound_fp,
            'factor_digests'       => $bound_factors,
            'install_token_id'     => (string) ( $args['install_token_id'] ?? '' ),
        ), $key_row['private_key_b64'] );

        if ( is_wp_error( $signed ) ) {
            return $signed;
        }

        $raw_cons_ids = isset( $args['consolidated_from_ids'] ) ? (array) $args['consolidated_from_ids'] : array();
        $cons_ids     = array_values( array_unique( array_filter( array_map( 'intval', $raw_cons_ids ) ) ) );

        $t_lic = EMSLM_DB::table( 'licenses' );
        $wpdb->insert( $t_lic, array(
            'serial'                  => $serial,
            'license_key'             => $license_key,
            'app_slug'                => EMSLM_PRODUCT_SLUG,
            'customer_id'             => $customer_id,
            'order_id'                => $order_id,
            'tier'                    => $is_trial ? 'trial' : $tier_id,
            'max_users'               => $max_users,
            'modules_json'            => wp_json_encode( $modules ),
            'status'                  => $status,
            'activation_mode'         => $mode,
            'is_trial'                => $is_trial ? 1 : 0,
            'offline_grace_days'      => $offline_grace,
            'issued_at'               => $now_mysql,
            'activated_at'            => ! empty( $bound_fp ) ? $now_mysql : null,
            'expires_at'              => $expires_sql,
            'hardware_fingerprint'    => $bound_fp,
            'hardware_factors_json'   => ! empty( $bound_factors ) ? wp_json_encode( $bound_factors ) : null,
            'transfer_count'          => 0,
            'max_transfers'           => $max_transfers,
            'install_token_id'        => sanitize_text_field( (string) ( $args['install_token_id'] ?? '' ) ),
            'last_compact'            => $signed['compact'],
            'last_envelope_json'      => $signed['envelope_json'],
            'consolidated_from_ids'   => ! empty( $cons_ids ) ? wp_json_encode( $cons_ids ) : null,
            'replaced_by_license_id'  => 0,
            'notes'                   => sanitize_textarea_field( (string) ( $args['notes'] ?? '' ) ),
            'created_at'              => $now_mysql,
            'updated_at'              => $now_mysql,
        ) );

        $lic_id = (int) $wpdb->insert_id;

        // Tag superseded source licenses (keep them active until customer activates this unified license in Super Admin)
        if ( $lic_id > 0 && ! empty( $cons_ids ) ) {
            $linked = array();
            foreach ( $cons_ids as $old_id ) {
                if ( $old_id === $lic_id || $old_id <= 0 ) {
                    continue;
                }
                $old_lic = self::get_license_by_id( $old_id );
                if ( ! $old_lic || $old_lic['status'] === 'revoked' ) {
                    continue;
                }
                if ( $customer_id > 0 && (int) $old_lic['customer_id'] > 0 && (int) $old_lic['customer_id'] !== $customer_id ) {
                    continue;
                }
                $wpdb->update(
                    $t_lic,
                    array( 'replaced_by_license_id' => $lic_id, 'updated_at' => $now_mysql ),
                    array( 'id' => $old_id )
                );
                $linked[] = $old_id;
            }
            if ( count( $linked ) !== count( $cons_ids ) ) {
                $wpdb->update(
                    $t_lic,
                    array( 'consolidated_from_ids' => ! empty( $linked ) ? wp_json_encode( $linked ) : null ),
                    array( 'id' => $lic_id )
                );
            }
        }

        EMSLM_DB::log_audit(
            'LICENSE_ISSUED',
            'info',
            'license',
            $serial,
            sprintf( 'لایسنس جدید (%s | سقف %d کاربر | حالت %s) برای «%s» صادر شد.', $is_trial ? 'trial' : $tier_id, $max_users, $mode, $cust_name ),
            array( 'license_id' => $lic_id, 'order_id' => $order_id, 'modules' => $modules, 'consolidated_from_ids' => $cons_ids )
        );

        $created_lic = self::get_license_by_id( $lic_id );
        do_action( 'emslm_license_issued', $created_lic, $customer );
        return $created_lic;
    }

    /**
     * Renews an existing commercial EMS license in-place, stacking days onto max(now, expires_at).
     */
    public static function renew_license_subscription( $license_id, $duration_days = 365, $order_id = 0 ) {
        global $wpdb;
        $lic = self::get_license_by_id( $license_id );
        if ( ! $lic ) {
            return new WP_Error( 'emslm_not_found', 'لایسنس هدف برای تمدید یافت نشد.' );
        }
        if ( $lic['status'] === 'revoked' ) {
            return new WP_Error( 'emslm_revoked', 'لایسنس ابطال‌شده قابل تمدید نیست.' );
        }

        $key_row = EMSLM_DB::get_active_key();
        if ( ! $key_row || empty( $key_row['private_key_b64'] ) ) {
            return new WP_Error( 'emslm_no_key', 'کلید خصوصی Ed25519 فعال نیست.' );
        }

        $days      = (int) $duration_days;
        $now_ts    = time();
        $now_mysql = current_time( 'mysql' );
        $exp_ts    = ! empty( $lic['expires_at'] ) ? strtotime( (string) $lic['expires_at'] ) : 0;
        $base_ts   = ( $exp_ts && $exp_ts > $now_ts ) ? $exp_ts : $now_ts;

        if ( $days <= 0 ) {
            $new_exp_ts  = 0;
            $new_exp_sql = null;
        } else {
            $new_exp_ts  = $base_ts + ( $days * 86400 );
            $new_exp_sql = gmdate( 'Y-m-d H:i:s', $new_exp_ts );
        }

        $customer      = self::get_customer_by_id( (int) $lic['customer_id'] );
        $cust_name     = $customer ? ( $customer['company_name'] ?: $customer['full_name'] ) : 'سازمان مشترک';
        $modules       = EMSLM_Manifest::normalize_modules( json_decode( (string) $lic['modules_json'], true ) ?: array(), (string) $lic['tier'] );
        $bound_factors = json_decode( (string) $lic['hardware_factors_json'], true ) ?: array();

        $signed = self::sign_license_envelope( array(
            'serial'               => $lic['serial'],
            'tier'                 => $lic['tier'],
            'customer_name'        => $cust_name,
            'license_mode'         => (string) $lic['activation_mode'],
            'max_users'            => (int) $lic['max_users'],
            'entitlements'         => $modules,
            'is_trial'             => false,
            'issued_at_ms'         => strtotime( (string) $lic['issued_at'] ) * 1000,
            'expires_at_ms'        => $new_exp_ts * 1000,
            'offline_grace_days'   => max( 1, (int) $lic['offline_grace_days'] ),
            'hardware_fingerprint' => (string) $lic['hardware_fingerprint'],
            'factor_digests'       => $bound_factors,
            'install_token_id'     => (string) $lic['install_token_id'],
        ), $key_row['private_key_b64'] );

        if ( is_wp_error( $signed ) ) {
            return $signed;
        }

        $new_status = ! empty( $lic['hardware_fingerprint'] ) ? 'active' : 'pending_bind';
        $note_add   = $order_id > 0 ? sprintf( "\n[تمدید خودکار #%d: +%d روز]", (int) $order_id, $days ) : sprintf( "\n[تمدید اعتبار: +%d روز]", $days );

        $wpdb->update(
            EMSLM_DB::table( 'licenses' ),
            array(
                'status'             => $new_status,
                'is_trial'           => 0,
                'expires_at'         => $new_exp_sql,
                'reissue_required'   => 1,
                'last_compact'       => $signed['compact'],
                'last_envelope_json' => $signed['envelope_json'],
                'notes'              => trim( (string) $lic['notes'] . $note_add ),
                'updated_at'         => $now_mysql,
            ),
            array( 'id' => (int) $lic['id'] )
        );

        EMSLM_DB::log_audit(
            'LICENSE_RENEWED',
            'info',
            'license',
            (string) $lic['serial'],
            sprintf( 'اعتبار لایسنس %s با افزودن زمان باقی‌مانده (+%d روز) تمدید و مجدداً امضا شد.', $lic['serial'], $days ),
            array( 'license_id' => (int) $lic['id'], 'order_id' => (int) $order_id, 'expires_at' => $new_exp_sql )
        );

        $updated = self::get_license_by_id( (int) $lic['id'] );
        do_action( 'emslm_license_renewed', $updated, $customer, $days, (int) $order_id );
        return $updated;
    }

    /**
     * Manual Admin Action: Deactivates previous standalone licenses ONLY AFTER customer activates
     * the unified replacement license in Super Admin (`status === 'active'`).
     */
    public static function deactivate_superseded_licenses( $replacement_license_id ) {
        global $wpdb;
        $rep = self::get_license_by_id( $replacement_license_id );
        if ( ! $rep ) {
            return new WP_Error( 'emslm_not_found', 'لایسنس یکپارچه جایگزین یافت نشد.' );
        }
        if ( $rep['status'] !== 'active' ) {
            return new WP_Error( 'emslm_not_activated_yet', 'لایسنس جدید هنوز توسط مشتری در پنل سوپرادمین فعال نشده است (وضعیت فعلی: ' . $rep['status'] . '). برای جلوگیری از قطعی سیستم مشتری، ابتدا منتظر فعال‌سازی لایسنس جدید بمانید.' );
        }

        $t_lic = EMSLM_DB::table( 'licenses' );
        $ids   = json_decode( (string) ( $rep['consolidated_from_ids'] ?? '[]' ), true );
        $ids   = is_array( $ids ) ? array_map( 'intval', $ids ) : array();
        $by_fk = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$t_lic} WHERE replaced_by_license_id = %d", (int) $rep['id'] ) );
        $all_ids = array_values( array_unique( array_filter( array_merge( $ids, array_map( 'intval', (array) $by_fk ) ) ) ) );

        if ( empty( $all_ids ) ) {
            return new WP_Error( 'emslm_no_superseded', 'هیچ لایسنس قبلی برای غیرفعال‌سازی به این لایسنس متصل نشده است.' );
        }

        $now        = current_time( 'mysql' );
        $revoked_no = 0;
        $revoked_serials = array();

        foreach ( $all_ids as $old_id ) {
            if ( $old_id === (int) $rep['id'] ) {
                continue;
            }
            $old_lic = self::get_license_by_id( $old_id );
            if ( ! $old_lic ) {
                continue;
            }
            if ( $old_lic['status'] !== 'revoked' ) {
                self::revoke_license( $old_id, 'superseded_by_' . $rep['serial'] );
                $revoked_serials[] = (string) $old_lic['serial'];
                $revoked_no++;
            }
            $wpdb->update(
                $t_lic,
                array( 'superseded_deactivated_at' => $now, 'updated_at' => $now ),
                array( 'id' => $old_id )
            );
        }

        $wpdb->update(
            $t_lic,
            array( 'superseded_deactivated_at' => $now, 'updated_at' => $now ),
            array( 'id' => (int) $rep['id'] )
        );

        EMSLM_DB::log_audit(
            'CONSOLIDATION_SUPERSEDED_DEACTIVATED',
            'warn',
            'license',
            (string) $rep['serial'],
            sprintf( 'پس از فعال‌سازی لایسنس یکپارچه %s در سوپرادمین، %d لایسنس قبلی (%s) توسط مدیر غیرفعال و در CRL ثبت شد.', $rep['serial'], $revoked_no, implode( '، ', $revoked_serials ) ),
            array( 'replacement_id' => (int) $rep['id'], 'deactivated_ids' => $all_ids )
        );

        return array(
            'replacement_serial' => (string) $rep['serial'],
            'deactivated_count'  => $revoked_no,
            'deactivated_serials'=> $revoked_serials,
        );
    }

    public static function sign_license_envelope( array $params, $private_b64 ) {
        $payload = array(
            'schema'               => 1,
            'kind'                 => 'epic_license',
            'productSlug'          => EMSLM_PRODUCT_SLUG,
            'serial'               => (string) $params['serial'],
            'tier'                 => (string) $params['tier'],
            'customerName'         => (string) $params['customer_name'],
            'licenseMode'          => (string) $params['license_mode'],
            'maxUsers'             => (int) $params['max_users'],
            'entitlements'         => array_values( $params['entitlements'] ),
            'modules'              => array_values( $params['entitlements'] ),
            'isTrial'              => ! empty( $params['is_trial'] ),
            'issuedAt'             => (int) $params['issued_at_ms'],
            'expiresAt'            => (int) $params['expires_at_ms'],
            'offlineGraceDays'     => (int) $params['offline_grace_days'],
            'boundFingerprint'     => (string) ( $params['hardware_fingerprint'] ?? '' ),
            'hardwareFingerprint'  => (string) ( $params['hardware_fingerprint'] ?? '' ),
            'boundFactors'         => ! empty( $params['factor_digests'] ) ? $params['factor_digests'] : new stdClass(),
            'factorDigests'        => ! empty( $params['factor_digests'] ) ? $params['factor_digests'] : new stdClass(),
            'installTokenId'       => (string) ( $params['install_token_id'] ?? '' ),
            'issuer'               => 'yektap.ir/emslm-v' . EMSLM_VERSION,
        );
        return EMSLM_Crypto::sign_payload( 'EPIC-LIC-V1', $payload, $private_b64 );
    }

    public static function create_install_token( array $args ) {
        global $wpdb;
        $key_row = EMSLM_DB::get_active_key();
        if ( ! $key_row || empty( $key_row['private_key_b64'] ) ) {
            return new WP_Error( 'emslm_no_key', 'کلید خصوصی Ed25519 فعال نیست.' );
        }

        $tier_id   = sanitize_key( (string) ( $args['tier'] ?? 'engineering' ) );
        $tier_meta = EMSLM_Manifest::get_tier( $tier_id );
        $max_users = (int) ( $args['max_users'] ?? ( $tier_meta ? $tier_meta['maxUsers'] : 1000 ) );
        $ttl_hours = max( 1, (int) ( $args['ttl_hours'] ?? 72 ) );
        $modules   = EMSLM_Manifest::normalize_modules( $args['modules'] ?? array(), $tier_id );

        $token_id   = EMSLM_Crypto::random_token_code( 'INST', 3, 4 );
        $now_ts     = time();
        $expires_ts = $now_ts + ( $ttl_hours * 3600 );
        $customer   = self::get_customer_by_id( (int) ( $args['customer_id'] ?? 0 ) );
        $cust_label = $customer ? ( $customer['company_name'] ?: $customer['full_name'] ) : (string) ( $args['customer_label'] ?? 'مشتری سازمانی' );

        $payload = array(
            'schema'        => 1,
            'kind'          => 'epic_install_token',
            'productSlug'   => EMSLM_PRODUCT_SLUG,
            'tokenId'       => $token_id,
            'tier'          => $tier_id,
            'maxUsers'      => $max_users,
            'modules'       => $modules,
            'customerLabel' => $cust_label,
            'issuedAt'      => $now_ts * 1000,
            'expiresAt'     => $expires_ts * 1000,
        );

        $signed = EMSLM_Crypto::sign_payload( 'EPIC-INST-V1', $payload, $key_row['private_key_b64'] );
        if ( is_wp_error( $signed ) ) {
            return $signed;
        }

        $t_inst = EMSLM_DB::table( 'install_tokens' );
        $wpdb->insert( $t_inst, array(
            'token_id'      => $token_id,
            'app_slug'      => EMSLM_PRODUCT_SLUG,
            'customer_id'   => (int) ( $args['customer_id'] ?? 0 ),
            'license_id'    => (int) ( $args['license_id'] ?? 0 ),
            'order_id'      => (int) ( $args['order_id'] ?? 0 ),
            'tier'          => $tier_id,
            'max_users'     => $max_users,
            'modules_json'  => wp_json_encode( $modules ),
            'ttl_hours'     => $ttl_hours,
            'expires_at'    => gmdate( 'Y-m-d H:i:s', $expires_ts ),
            'compact_token' => $signed['compact'],
            'envelope_json' => $signed['envelope_json'],
            'is_used'       => 0,
            'renewal_count' => 0,
            'created_at'    => gmdate( 'Y-m-d H:i:s', $now_ts ),
        ) );

        EMSLM_DB::log_audit( 'INSTALL_TOKEN_ISSUED', 'info', 'install_token', $token_id, sprintf( 'توکن پیش‌نصب %s با اعتبار %d ساعت برای پله %s صادر شد.', $token_id, $ttl_hours, $tier_id ) );
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_inst} WHERE id = %d", (int) $wpdb->insert_id ), ARRAY_A );
    }

    /**
     * Renews an unused Pre-Install Token for another 72 hours (callable by Admin or Customer My Account).
     */
    public static function renew_install_token( $token_row_id, $ttl_hours = 72, $requesting_wp_user_id = 0 ) {
        global $wpdb;
        $t_inst = EMSLM_DB::table( 'install_tokens' );
        $row    = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_inst} WHERE id = %d", (int) $token_row_id ), ARRAY_A );
        if ( ! $row ) {
            return new WP_Error( 'emslm_not_found', 'توکن پیش‌نصب یافت نشد.' );
        }
        if ( (int) $row['is_used'] === 1 ) {
            return new WP_Error( 'emslm_already_used', 'این توکن قبلاً روی سرور استفاده شده و قابل تمدید نیست.' );
        }
        if ( $requesting_wp_user_id > 0 && ! current_user_can( 'manage_options' ) ) {
            $cust = self::get_customer_by_id( (int) $row['customer_id'] );
            if ( ! $cust || (int) $cust['wp_user_id'] !== (int) $requesting_wp_user_id ) {
                return new WP_Error( 'emslm_forbidden', 'شما مجاز به تمدید این توکن نیستید.' );
            }
            if ( (int) $row['renewal_count'] >= 5 ) {
                return new WP_Error( 'emslm_limit', 'سقف تمدید خودکار مشتری (۵ بار) تکمیل شده است؛ لطفاً با پشتیبانی تماس بگیرید.' );
            }
        }

        $key_row = EMSLM_DB::get_active_key();
        if ( ! $key_row || empty( $key_row['private_key_b64'] ) ) {
            return new WP_Error( 'emslm_no_key', 'کلید امضای Ed25519 فعال نیست.' );
        }

        $now_ts     = time();
        $expires_ts = $now_ts + ( max( 12, (int) $ttl_hours ) * 3600 );
        $modules    = json_decode( (string) $row['modules_json'], true ) ?: array();
        $cust       = self::get_customer_by_id( (int) $row['customer_id'] );
        $cust_label = $cust ? ( $cust['company_name'] ?: $cust['full_name'] ) : 'مشتری سازمانی';

        $payload = array(
            'schema'        => 1,
            'kind'          => 'epic_install_token',
            'productSlug'   => EMSLM_PRODUCT_SLUG,
            'tokenId'       => (string) $row['token_id'],
            'tier'          => (string) $row['tier'],
            'maxUsers'      => (int) $row['max_users'],
            'modules'       => $modules,
            'customerLabel' => $cust_label,
            'issuedAt'      => $now_ts * 1000,
            'expiresAt'     => $expires_ts * 1000,
        );

        $signed = EMSLM_Crypto::sign_payload( 'EPIC-INST-V1', $payload, $key_row['private_key_b64'] );
        if ( is_wp_error( $signed ) ) {
            return $signed;
        }

        $wpdb->update(
            $t_inst,
            array(
                'ttl_hours'     => (int) $ttl_hours,
                'expires_at'    => gmdate( 'Y-m-d H:i:s', $expires_ts ),
                'compact_token' => $signed['compact'],
                'envelope_json' => $signed['envelope_json'],
                'renewal_count' => (int) $row['renewal_count'] + 1,
            ),
            array( 'id' => (int) $row['id'] )
        );

        EMSLM_DB::log_audit( 'INSTALL_TOKEN_RENEWED', 'info', 'install_token', (string) $row['token_id'], sprintf( 'اعتبار توکن پیش‌نصب %s به مدت %d ساعت تمدید شد.', $row['token_id'], $ttl_hours ) );
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_inst} WHERE id = %d", (int) $row['id'] ), ARRAY_A );
    }

    public static function create_addon_grant( array $args ) {
        global $wpdb;
        $key_row = EMSLM_DB::get_active_key();
        if ( ! $key_row || empty( $key_row['private_key_b64'] ) ) {
            return new WP_Error( 'emslm_no_key', 'کلید خصوصی Ed25519 فعال نیست.' );
        }

        $raw_modules = is_array( $args['modules'] ?? null ) ? $args['modules'] : array();
        $modules     = EMSLM_Manifest::normalize_modules( $raw_modules, '' );
        if ( empty( $modules ) ) {
            return new WP_Error( 'emslm_no_modules', 'حداقل یک ماژول افزایشی معتبر انتخاب کنید.' );
        }

        $license_id    = (int) ( $args['license_id'] ?? 0 );
        $parent_lic    = $license_id > 0 ? self::get_license_by_id( $license_id ) : null;
        $duration_days = isset( $args['duration_days'] ) ? (int) $args['duration_days'] : 365;
        $now_ts        = time();
        $expires_ts    = ( $duration_days > 0 ) ? ( $now_ts + ( $duration_days * 86400 ) ) : 0;
        $grant_id      = EMSLM_Crypto::random_token_code( 'MOD', 3, 4 );

        $payload = array(
            'schema'              => 1,
            'kind'                => 'epic_addon_module',
            'productSlug'         => EMSLM_PRODUCT_SLUG,
            'serial'              => $grant_id,
            'grantId'             => $grant_id,
            'parentLicenseSerial' => $parent_lic ? (string) $parent_lic['serial'] : '',
            'boundFingerprint'    => $parent_lic ? (string) $parent_lic['hardware_fingerprint'] : '',
            'modules'             => $modules,
            'issuedAt'            => $now_ts * 1000,
            'expiresAt'           => $expires_ts * 1000,
        );

        $signed = EMSLM_Crypto::sign_payload( 'EPIC-MOD-V1', $payload, $key_row['private_key_b64'] );
        if ( is_wp_error( $signed ) ) {
            return $signed;
        }

        $t_addon = EMSLM_DB::table( 'addon_grants' );
        $wpdb->insert( $t_addon, array(
            'grant_id'      => $grant_id,
            'app_slug'      => EMSLM_PRODUCT_SLUG,
            'customer_id'   => (int) ( $args['customer_id'] ?? ( $parent_lic ? $parent_lic['customer_id'] : 0 ) ),
            'license_id'    => $license_id,
            'order_id'      => (int) ( $args['order_id'] ?? 0 ),
            'modules_json'  => wp_json_encode( $modules ),
            'status'        => 'active',
            'expires_at'    => $expires_ts > 0 ? gmdate( 'Y-m-d H:i:s', $expires_ts ) : null,
            'compact_token' => $signed['compact'],
            'envelope_json' => $signed['envelope_json'],
            'issued_at'     => gmdate( 'Y-m-d H:i:s', $now_ts ),
        ) );

        // Also sync modules into parent license if linked so next online heartbeat delivers them automatically
        if ( $parent_lic ) {
            $existing_mods = json_decode( (string) $parent_lic['modules_json'], true ) ?: array();
            $merged        = EMSLM_Manifest::normalize_modules( array_merge( $existing_mods, $modules ), (string) $parent_lic['tier'] );
            $wpdb->update(
                EMSLM_DB::table( 'licenses' ),
                array( 'modules_json' => wp_json_encode( $merged ), 'reissue_required' => 1, 'updated_at' => current_time( 'mysql' ) ),
                array( 'id' => (int) $parent_lic['id'] )
            );
        }

        EMSLM_DB::log_audit( 'ADDON_GRANTED', 'info', 'addon_grant', $grant_id, 'توکن ماژول افزایشی ' . $grant_id . ' برای [' . implode( ', ', $modules ) . '] صادر شد.' );
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_addon} WHERE id = %d", (int) $wpdb->insert_id ), ARRAY_A );
    }

    /**
     * Offline Request Signer: takes req.json from air-gapped Epic Server -> issues signed .lic envelope!
     */
    public static function sign_offline_request( $req_json_str, array $args ) {
        $req = json_decode( (string) $req_json_str, true );
        if ( ! is_array( $req ) || empty( $req['hardwareFingerprint'] ) ) {
            return new WP_Error( 'emslm_bad_req', 'فایل درخواست آفلاین (req.json) نامعتبر است یا فاقد فیلد hardwareFingerprint می‌باشد.' );
        }
        $args['activation_mode']      = 'offline';
        $args['hardware_fingerprint'] = sanitize_text_field( (string) $req['hardwareFingerprint'] );
        $args['hardware_factors']     = is_array( $req['factorDigests'] ?? null ) ? $req['factorDigests'] : array();
        $args['install_token_id']     = sanitize_text_field( (string) ( $req['installTokenId'] ?? '' ) );
        return self::create_license( $args );
    }

    /* ---------------------------------------------------------------------
     * Hardware Transfer, Quota Reset (0/2) & CRL Revocation
     * ------------------------------------------------------------------- */

    /**
     * Approves or initiates hardware transfer for a license (unbinds hardware & increments transfer_count).
     */
    public static function execute_hardware_transfer( $license_id, $reason = '' ) {
        global $wpdb;
        $lic = self::get_license_by_id( $license_id );
        if ( ! $lic ) {
            return new WP_Error( 'emslm_not_found', 'لایسنس یافت نشد.' );
        }
        $used = (int) $lic['transfer_count'];
        $max  = max( 1, (int) ( $lic['max_transfers'] ?? 2 ) );
        if ( $used >= $max ) {
            return new WP_Error( 'emslm_transfer_limit', sprintf( 'سقف انتقال سخت‌افزار (%d از %d) تکمیل شده است. ابتدا با دکمه «بازنشانی شمارنده انتقال به ۰ از ۲» سهمیه را ریست کنید.', $used, $max ) );
        }

        $next_count = $used + 1;
        $new_fp     = ! empty( $lic['pending_transfer_fp'] ) ? (string) $lic['pending_transfer_fp'] : '';
        $new_fac    = ! empty( $lic['pending_transfer_factors'] ) ? (string) $lic['pending_transfer_factors'] : null;

        $wpdb->update(
            EMSLM_DB::table( 'licenses' ),
            array(
                'hardware_fingerprint'     => $new_fp,
                'hardware_factors_json'    => $new_fac,
                'hardware_drift_warning'   => 0,
                'hardware_drift_details'   => null,
                'transfer_count'           => $next_count,
                'pending_transfer_at'      => null,
                'pending_transfer_reason'  => null,
                'pending_transfer_fp'      => '',
                'pending_transfer_factors' => null,
                'status'                   => empty( $new_fp ) ? 'pending_bind' : 'active',
                'reissue_required'         => 1,
                'updated_at'               => current_time( 'mysql' ),
            ),
            array( 'id' => (int) $lic['id'] )
        );

        EMSLM_DB::log_audit(
            'HARDWARE_TRANSFER_APPROVED',
            'warn',
            'license',
            (string) $lic['serial'],
            sprintf( 'انتقال سخت‌افزار لایسنس %s تایید شد (شمارنده انتقال: %d از %d). %s', $lic['serial'], $next_count, $max, $reason )
        );
        return self::get_license_by_id( $license_id );
    }

    /**
     * CRITICAL USER REQUIREMENT: Admin one-click button to reset hardware transfer counter back to 0 / 2!
     */
    public static function reset_transfer_quota( $license_id, $new_max = 2 ) {
        global $wpdb;
        $lic = self::get_license_by_id( $license_id );
        if ( ! $lic ) {
            return new WP_Error( 'emslm_not_found', 'لایسنس یافت نشد.' );
        }
        $old_count = (int) $lic['transfer_count'];
        $max       = max( 1, (int) $new_max );

        $wpdb->update(
            EMSLM_DB::table( 'licenses' ),
            array(
                'transfer_count' => 0,
                'max_transfers'  => $max,
                'updated_at'     => current_time( 'mysql' ),
            ),
            array( 'id' => (int) $lic['id'] )
        );

        EMSLM_DB::log_audit(
            'TRANSFER_QUOTA_RESET',
            'warn',
            'license',
            (string) $lic['serial'],
            sprintf( 'شمارنده انتقال سخت‌افزار لایسنس %s توسط مدیر از %d به ۰ از %d بازنشانی شد.', $lic['serial'], $old_count, $max )
        );
        return self::get_license_by_id( $license_id );
    }

    public static function revoke_license( $license_id, $reason = 'revoked_by_admin' ) {
        global $wpdb;
        $lic = self::get_license_by_id( $license_id );
        if ( ! $lic ) {
            return new WP_Error( 'emslm_not_found', 'لایسنس یافت نشد.' );
        }
        $now = current_time( 'mysql' );
        $wpdb->update(
            EMSLM_DB::table( 'licenses' ),
            array( 'status' => 'revoked', 'updated_at' => $now ),
            array( 'id' => (int) $lic['id'] )
        );

        $crl_ver = (int) get_option( 'emslm_crl_version', 1 ) + 1;
        update_option( 'emslm_crl_version', $crl_ver );

        $t_crl = EMSLM_DB::table( 'crl' );
        $wpdb->replace( $t_crl, array(
            'serial'      => (string) $lic['serial'],
            'app_slug'    => EMSLM_PRODUCT_SLUG,
            'reason'      => sanitize_text_field( (string) $reason ),
            'crl_version' => $crl_ver,
            'revoked_at'  => $now,
        ) );

        EMSLM_DB::log_audit( 'LICENSE_REVOKED', 'critical', 'license', (string) $lic['serial'], 'لایسنس ' . $lic['serial'] . ' ابطال و به فهرست CRL نسخه ' . $crl_ver . ' اضافه شد (' . $reason . ').' );
        do_action( 'emslm_license_revoked', $lic, $reason );
        return true;
    }

    public static function build_signed_crl() {
        global $wpdb;
        $key_row = EMSLM_DB::get_active_key();
        if ( ! $key_row || empty( $key_row['private_key_b64'] ) ) {
            return null;
        }
        $t_crl   = EMSLM_DB::table( 'crl' );
        $rows    = $wpdb->get_results( $wpdb->prepare( "SELECT serial, reason, revoked_at FROM {$t_crl} WHERE app_slug = %s ORDER BY id DESC", EMSLM_PRODUCT_SLUG ), ARRAY_A );
        $entries = array();
        foreach ( $rows as $r ) {
            $entries[] = array(
                'serial'    => (string) $r['serial'],
                'reason'    => (string) $r['reason'],
                'revokedAt' => strtotime( (string) $r['revoked_at'] ) * 1000,
            );
        }
        $payload = array(
            'schema'      => 1,
            'kind'        => 'epic_crl',
            'productSlug' => EMSLM_PRODUCT_SLUG,
            'crlVersion'  => (int) get_option( 'emslm_crl_version', 1 ),
            'issuedAt'    => time() * 1000,
            'entries'     => $entries,
            'revoked'     => $entries,
        );
        $signed = EMSLM_Crypto::sign_payload( 'EPIC-CRL-V1', $payload, $key_row['private_key_b64'] );
        return is_wp_error( $signed ) ? null : $signed;
    }

    /* ---------------------------------------------------------------------
     * Hardware Factor Fuzzy Matching & Drift Analysis (matching Node server)
     * ------------------------------------------------------------------- */

    private static function normalize_license_key_input( $raw ) {
        $str = (string) $raw;
        $str = preg_replace( '/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{FEFF}]/u', '', $str );
        $persian = array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' );
        $arabic  = array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' );
        $ascii   = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );
        $str     = str_replace( $persian, $ascii, (string) $str );
        $str     = str_replace( $arabic, $ascii, $str );
        $str     = preg_replace( '/[\x{2010}-\x{2015}\x{2212}]/u', '-', $str );
        $str     = preg_replace( '/\s+/u', '', (string) $str );
        return strtoupper( trim( (string) $str ) );
    }

    private static function defer_after_response( callable $callback ) {
        add_action( 'shutdown', static function () use ( $callback ) {
            if ( function_exists( 'litespeed_finish_request' ) ) {
                @litespeed_finish_request();
            } elseif ( function_exists( 'fastcgi_finish_request' ) ) {
                @fastcgi_finish_request();
            }
            if ( ob_get_level() === 0 ) {
                @ob_start();
            }
            try {
                $callback();
            } catch ( \Throwable $e ) {
                if ( function_exists( 'error_log' ) ) {
                    @error_log( '[EMSLM deferred hook error] ' . $e->getMessage() );
                }
            }
            while ( ob_get_level() > 0 ) {
                @ob_end_clean();
            }
        }, 99 );
    }

    public static function compare_hardware_factors( $bound_fp, array $bound_factors, $live_fp, array $live_factors ) {
        if ( empty( $bound_fp ) ) {
            return array( 'matched' => true, 'score' => 100, 'drift' => false, 'reason' => 'اولین اتصال سخت‌افزار' );
        }
        if ( strtoupper( (string) $bound_fp ) === strtoupper( (string) $live_fp ) ) {
            return array( 'matched' => true, 'score' => 100, 'drift' => false, 'reason' => 'تطابق ۱۰۰٪ اثرانگشت سخت‌افزار' );
        }
        $weights = array(
            'machineId'  => array( 'weight' => 40, 'aliases' => array( 'machineId' ) ),
            'boardUuid'  => array( 'weight' => 30, 'aliases' => array( 'boardUuid' ) ),
            'volumeId'   => array( 'weight' => 20, 'aliases' => array( 'volumeId', 'diskSerial' ) ),
            'cpuProfile' => array( 'weight' => 10, 'aliases' => array( 'cpuProfile', 'cpuSignature' ) ),
        );
        $pick_factor = static function ( array $src, array $aliases ) {
            foreach ( $aliases as $a ) {
                if ( isset( $src[ $a ] ) && (string) $src[ $a ] !== '' ) {
                    return (string) $src[ $a ];
                }
            }
            return '';
        };
        $total_weight    = 0;
        $matched_weight  = 0;
        $matched_factors = array();
        $changed         = array();
        foreach ( $weights as $k => $cfg ) {
            $bv = $pick_factor( $bound_factors, $cfg['aliases'] );
            $lv = $pick_factor( $live_factors, $cfg['aliases'] );
            if ( $bv === '' || $bv === 'UNAVAILABLE' ) {
                continue;
            }
            $total_weight += $cfg['weight'];
            if ( $lv !== '' && $bv === $lv ) {
                $matched_weight += $cfg['weight'];
                $matched_factors[] = $k;
            } else {
                $changed[] = $k;
            }
        }
        $score = $total_weight > 0 ? (int) round( ( $matched_weight / $total_weight ) * 100 ) : 0;
        $b_mid = $pick_factor( $bound_factors, array( 'machineId' ) );
        $l_mid = $pick_factor( $live_factors, array( 'machineId' ) );
        $b_bid = $pick_factor( $bound_factors, array( 'boardUuid' ) );
        $l_bid = $pick_factor( $live_factors, array( 'boardUuid' ) );
        $both_critical_changed = ( $b_mid !== '' && $b_mid !== 'UNAVAILABLE' && $b_mid !== $l_mid )
            && ( $b_bid !== '' && $b_bid !== 'UNAVAILABLE' && $b_bid !== $l_bid );
        $min_factors = min( 2, max( 1, count( $matched_factors ) + count( $changed ) ) );
        $matched = ! $both_critical_changed && $total_weight > 0 && $score >= 65 && count( $matched_factors ) >= $min_factors;
        $drift   = ( $score < 100 );
        $reason  = $matched
            ? ( $drift ? 'تطابق نسبی سخت‌افزار (امتیاز ' . $score . ' — تغییر در: ' . implode( ', ', $changed ) . ')' : 'تطابق کامل' )
            : 'عدم تطابق سخت‌افزار (امتیاز ' . $score . ' از ۱۰۰ — تغییر در: ' . implode( ', ', $changed ) . ')';
        return array( 'matched' => $matched, 'score' => $score, 'drift' => $drift, 'reason' => $reason );
    }

    /* ---------------------------------------------------------------------
     * REST API Handlers
     * ------------------------------------------------------------------- */

    public static function rest_health( WP_REST_Request $req ) {
        $key = EMSLM_DB::get_active_key();
        $rel = EMSLM_DB::get_current_release();
        return new WP_REST_Response( array(
            'ok'            => true,
            'plugin'        => 'epic-managing-system-license-manager',
            'version'       => EMSLM_VERSION,
            'productSlug'   => EMSLM_PRODUCT_SLUG,
            'sodiumReady'   => EMSLM_Crypto::has_sodium(),
            'keyConfigured' => ! empty( $key['private_key_b64'] ),
            'publicKeyHex'  => $key ? (string) $key['public_key_hex'] : EMSLM_DEFAULT_PUBKEY_HEX,
            'latestRelease' => $rel ? (string) $rel['version'] : EMSLM_VERSION,
            'serverTimeMs'  => time() * 1000,
        ), 200 );
    }

    public static function rest_activate( WP_REST_Request $req ) {
        global $wpdb;
        $license_key = self::normalize_license_key_input( sanitize_text_field( (string) $req->get_param( 'licenseKey' ) ) );
        $live_fp     = trim( sanitize_text_field( (string) $req->get_param( 'hardwareFingerprint' ) ) );
        $factors     = $req->get_param( 'factorDigests' );
        $host_sum    = $req->get_param( 'hostSummary' );
        $inst_id     = trim( sanitize_text_field( (string) $req->get_param( 'installTokenId' ) ) );
        $active_u    = (int) $req->get_param( 'activeUsers' );

        if ( $license_key === '' || $live_fp === '' ) {
            return new WP_Error( 'emslm_missing_fields', 'کلید لایسنس و اثرانگشت سخت‌افزار الزامی است.', array( 'status' => 400 ) );
        }

        $t_lic = EMSLM_DB::table( 'licenses' );
        $lic   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_lic} WHERE license_key = %s OR serial = %s LIMIT 1", $license_key, $license_key ), ARRAY_A );
        if ( ! $lic ) {
            return new WP_Error( 'emslm_invalid_key', 'کلید لایسنس واردشده در سامانه yektap.ir یافت نشد.', array( 'status' => 404 ) );
        }
        if ( $lic['status'] === 'revoked' ) {
            return new WP_Error( 'emslm_revoked', 'این لایسنس ابطال شده است.', array( 'status' => 403 ) );
        }
        if ( ! empty( $lic['expires_at'] ) && strtotime( (string) $lic['expires_at'] ) < time() ) {
            return new WP_Error( 'emslm_expired', 'مدت اعتبار این لایسنس به پایان رسیده است.', array( 'status' => 403 ) );
        }

        $bound_factors = json_decode( (string) $lic['hardware_factors_json'], true ) ?: array();
        $live_factors  = is_array( $factors ) ? $factors : array();
        $cmp           = self::compare_hardware_factors( (string) $lic['hardware_fingerprint'], $bound_factors, $live_fp, $live_factors );

        if ( ! $cmp['matched'] ) {
            return new WP_Error( 'emslm_hardware_mismatch', 'این کلید لایسنس قبلاً روی سرور دیگری قفل شده است. برای جابه‌جایی سرور، درخواست انتقال سخت‌افزار ثبت کنید.', array( 'status' => 403 ) );
        }

        $key_row = EMSLM_DB::get_active_key();
        if ( ! $key_row || empty( $key_row['private_key_b64'] ) ) {
            return new WP_Error( 'emslm_no_key', 'کلید امضای Ed25519 در پورتال فعال نیست.', array( 'status' => 500 ) );
        }

        $customer  = self::get_customer_by_id( (int) $lic['customer_id'] );
        $cust_name = $customer ? ( $customer['company_name'] ?: $customer['full_name'] ) : 'سازمان مشترک';
        $modules   = EMSLM_Manifest::normalize_modules( json_decode( (string) $lic['modules_json'], true ) ?: array(), (string) $lic['tier'] );
        $now_mysql = current_time( 'mysql' );

        $signed = self::sign_license_envelope( array(
            'serial'               => $lic['serial'],
            'tier'                 => $lic['tier'],
            'customer_name'        => $cust_name,
            'license_mode'         => 'online',
            'max_users'            => (int) $lic['max_users'],
            'entitlements'         => $modules,
            'is_trial'             => (int) $lic['is_trial'] === 1,
            'issued_at_ms'         => strtotime( (string) $lic['issued_at'] ) * 1000,
            'expires_at_ms'        => ! empty( $lic['expires_at'] ) ? strtotime( (string) $lic['expires_at'] ) * 1000 : 0,
            'offline_grace_days'   => max( 1, (int) $lic['offline_grace_days'] ),
            'hardware_fingerprint' => $live_fp,
            'factor_digests'       => $live_factors,
            'install_token_id'     => $inst_id ?: (string) $lic['install_token_id'],
        ), $key_row['private_key_b64'] );

        if ( is_wp_error( $signed ) ) {
            return $signed;
        }

        $wpdb->update( $t_lic, array(
            'status'                 => 'active',
            'activation_mode'        => 'online',
            'activated_at'           => $lic['activated_at'] ?: $now_mysql,
            'hardware_fingerprint'   => $live_fp,
            'hardware_factors_json'  => wp_json_encode( $live_factors ),
            'host_summary_json'      => is_array( $host_sum ) ? wp_json_encode( $host_sum, JSON_UNESCAPED_UNICODE ) : $lic['host_summary_json'],
            'hardware_match_score'   => $cmp['score'],
            'hardware_drift_warning' => $cmp['drift'] ? 1 : 0,
            'hardware_drift_details' => $cmp['drift'] ? $cmp['reason'] : null,
            'active_users'           => $active_u,
            'last_heartbeat_at'      => $now_mysql,
            'install_token_id'       => $inst_id ?: (string) $lic['install_token_id'],
            'reissue_required'       => 0,
            'last_compact'           => $signed['compact'],
            'last_envelope_json'     => $signed['envelope_json'],
            'updated_at'             => $now_mysql,
        ), array( 'id' => (int) $lic['id'] ) );

        if ( $inst_id !== '' ) {
            $wpdb->update(
                EMSLM_DB::table( 'install_tokens' ),
                array( 'is_used' => 1, 'used_at' => $now_mysql, 'bound_hardware_fingerprint' => $live_fp ),
                array( 'token_id' => $inst_id )
            );
        }

        EMSLM_DB::log_audit( 'ONLINE_ACTIVATION', 'info', 'license', (string) $lic['serial'], 'فعال‌سازی آنلاین لایسنس ' . $lic['serial'] . ' روی سخت‌افزار ' . substr( $live_fp, 0, 16 ) . '...' );

        $crl = self::build_signed_crl();
        $lic_for_hook = $lic;
        $cust_for_hook = $customer;
        $fp_for_hook = $live_fp;
        self::defer_after_response( static function () use ( $lic_for_hook, $cust_for_hook, $fp_for_hook ) {
            do_action( 'emslm_license_activated', $lic_for_hook, $cust_for_hook, $fp_for_hook );
        } );

        return new WP_REST_Response( array(
            'ok'       => true,
            'license'  => $signed['compact'],
            'envelope' => $signed['envelope'],
            'crl'      => $crl ? $crl['compact'] : null,
        ), 200 );
    }

    public static function rest_heartbeat( WP_REST_Request $req ) {
        global $wpdb;
        $serial   = trim( sanitize_text_field( (string) $req->get_param( 'serial' ) ) );
        $live_fp  = trim( sanitize_text_field( (string) $req->get_param( 'hardwareFingerprint' ) ) );
        $factors  = $req->get_param( 'factorDigests' );
        $active_u = (int) $req->get_param( 'activeUsers' );
        $hw_ms    = (int) $req->get_param( 'highWaterMs' );

        if ( $serial === '' ) {
            return new WP_Error( 'emslm_missing_serial', 'سریال لایسنس ارسال نشده است.', array( 'status' => 400 ) );
        }

        $t_lic = EMSLM_DB::table( 'licenses' );
        $lic   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_lic} WHERE serial = %s LIMIT 1", $serial ), ARRAY_A );
        if ( ! $lic ) {
            return new WP_Error( 'emslm_not_found', 'سریال لایسنس یافت نشد.', array( 'status' => 404 ) );
        }

        $crl = self::build_signed_crl();
        if ( $lic['status'] === 'revoked' ) {
            return new WP_REST_Response( array(
                'ok'      => false,
                'revoked' => true,
                'message' => 'این لایسنس در فهرست ابطال قرار گرفته است.',
                'crl'     => $crl ? $crl['compact'] : null,
            ), 200 );
        }

        $bound_factors = json_decode( (string) $lic['hardware_factors_json'], true ) ?: array();
        $live_factors  = is_array( $factors ) ? $factors : array();
        $cmp           = self::compare_hardware_factors( (string) $lic['hardware_fingerprint'], $bound_factors, $live_fp, $live_factors );

        $now_mysql = current_time( 'mysql' );
        $upd       = array(
            'active_users'           => $active_u,
            'last_heartbeat_at'      => $now_mysql,
            'high_water_ms'          => max( (int) $lic['high_water_ms'], $hw_ms ),
            'hardware_match_score'   => $cmp['score'],
            'hardware_drift_warning' => $cmp['drift'] ? 1 : 0,
            'hardware_drift_details' => $cmp['drift'] ? $cmp['reason'] : null,
            'updated_at'             => $now_mysql,
        );

        $reissued_compact = null;
        if ( (int) $lic['reissue_required'] === 1 && $cmp['matched'] ) {
            $key_row = EMSLM_DB::get_active_key();
            if ( $key_row && ! empty( $key_row['private_key_b64'] ) ) {
                $customer  = self::get_customer_by_id( (int) $lic['customer_id'] );
                $cust_name = $customer ? ( $customer['company_name'] ?: $customer['full_name'] ) : 'سازمان مشترک';
                $modules   = EMSLM_Manifest::normalize_modules( json_decode( (string) $lic['modules_json'], true ) ?: array(), (string) $lic['tier'] );
                $signed    = self::sign_license_envelope( array(
                    'serial'               => $lic['serial'],
                    'tier'                 => $lic['tier'],
                    'customer_name'        => $cust_name,
                    'license_mode'         => 'online',
                    'max_users'            => (int) $lic['max_users'],
                    'entitlements'         => $modules,
                    'is_trial'             => (int) $lic['is_trial'] === 1,
                    'issued_at_ms'         => strtotime( (string) $lic['issued_at'] ) * 1000,
                    'expires_at_ms'        => ! empty( $lic['expires_at'] ) ? strtotime( (string) $lic['expires_at'] ) * 1000 : 0,
                    'offline_grace_days'   => max( 1, (int) $lic['offline_grace_days'] ),
                    'hardware_fingerprint' => $live_fp ?: (string) $lic['hardware_fingerprint'],
                    'factor_digests'       => ! empty( $live_factors ) ? $live_factors : $bound_factors,
                    'install_token_id'     => (string) $lic['install_token_id'],
                ), $key_row['private_key_b64'] );
                if ( ! is_wp_error( $signed ) ) {
                    $reissued_compact          = $signed['compact'];
                    $upd['reissue_required']   = 0;
                    $upd['last_compact']       = $signed['compact'];
                    $upd['last_envelope_json'] = $signed['envelope_json'];
                    if ( empty( $lic['hardware_fingerprint'] ) && $live_fp !== '' ) {
                        $upd['hardware_fingerprint']  = $live_fp;
                        $upd['hardware_factors_json'] = wp_json_encode( $live_factors );
                        $upd['status']                = 'active';
                    }
                }
            }
        }

        $wpdb->update( $t_lic, $upd, array( 'id' => (int) $lic['id'] ) );

        return new WP_REST_Response( array(
            'ok'                 => true,
            'status'             => $lic['status'],
            'hardwareMatched'    => $cmp['matched'],
            'hardwareMatchScore' => $cmp['score'],
            'license'            => $reissued_compact,
            'crl'                => $crl ? $crl['compact'] : null,
            'serverTimeMs'       => time() * 1000,
        ), 200 );
    }

    public static function rest_crl( WP_REST_Request $req ) {
        $crl = self::build_signed_crl();
        if ( ! $crl ) {
            return new WP_Error( 'emslm_no_key', 'امکان امضای CRL بدون کلید خصوصی فعال وجود ندارد.', array( 'status' => 500 ) );
        }
        return new WP_REST_Response( array(
            'ok'       => true,
            'crl'      => $crl['compact'],
            'envelope' => $crl['envelope'],
        ), 200 );
    }

    public static function rest_updates( WP_REST_Request $req ) {
        $current_ver = sanitize_text_field( (string) $req->get_param( 'currentVersion' ) );
        $rel         = EMSLM_DB::get_current_release();
        $m           = EMSLM_Manifest::get_data();

        $latest_ver = $rel ? (string) $rel['version'] : (string) $m['version'];
        $has_update = ( $current_ver !== '' && version_compare( $latest_ver, $current_ver, '>' ) );
        $changelog  = $rel ? ( json_decode( (string) $rel['changelog_json'], true ) ?: array() ) : EMSLM_Manifest::get_latest_changelog();
        $deliv      = $rel ? ( json_decode( (string) $rel['deliverables_json'], true ) ?: array() ) : array();
        $modules    = $rel ? ( json_decode( (string) $rel['modules_json'], true ) ?: array() ) : array();

        return new WP_REST_Response( array(
            'ok'                     => true,
            'productSlug'            => EMSLM_PRODUCT_SLUG,
            'version'                => $latest_ver,
            'latestServerVersion'    => $latest_ver,
            'latestApkVersion'       => $latest_ver,
            'androidVersionCode'     => $rel ? (int) $rel['android_version_code'] : (int) $m['androidVersionCode'],
            'androidRebuildRequired' => $rel ? ( (int) $rel['android_rebuild_required'] === 1 ) : (bool) $m['androidRebuildRequired'],
            'androidRebuildReasonFa' => $rel ? (string) $rel['android_rebuild_reason'] : (string) $m['androidRebuildReasonFa'],
            'releaseDateJalali'      => $rel ? (string) $rel['release_date_jalali'] : (string) $m['releaseDateJalali'],
            'releaseDateGregorian'   => $rel ? (string) $rel['release_date_gregorian'] : (string) $m['releaseDateGregorian'],
            'hasUpdate'              => $has_update,
            'downloadUrl'            => function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( 'emslm-licenses' ) : home_url( '/my-account/' ),
            'releaseNotes'           => (string) ( $changelog['summaryFa'] ?? '' ),
            'deliverables'           => $deliv,
            'modules'                => $modules,
        ), 200 );
    }

    public static function rest_transfer_request( WP_REST_Request $req ) {
        global $wpdb;
        $raw_ref = (string) ( $req->get_param( 'serial' ) ?: $req->get_param( 'licenseKey' ) );
        $serial  = self::normalize_license_key_input( sanitize_text_field( $raw_ref ) );
        $new_fp  = trim( sanitize_text_field( (string) $req->get_param( 'hardwareFingerprint' ) ) );
        $factors = $req->get_param( 'factorDigests' );
        $reason  = sanitize_textarea_field( (string) $req->get_param( 'reason' ) );

        if ( $serial === '' ) {
            return new WP_Error( 'emslm_missing_serial', 'کلید یا سریال لایسنس الزامی است.', array( 'status' => 400 ) );
        }
        $t_lic = EMSLM_DB::table( 'licenses' );
        $lic   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_lic} WHERE serial = %s OR license_key = %s LIMIT 1", $serial, $serial ), ARRAY_A );
        if ( ! $lic ) {
            return new WP_Error( 'emslm_not_found', 'لایسنس با این سریال یا کلید تجاری در سامانه یافت نشد.', array( 'status' => 404 ) );
        }

        $lic_serial = (string) $lic['serial'];
        $ticket = 'TRF-' . strtoupper( substr( md5( $lic_serial . microtime( true ) ), 0, 8 ) );
        $wpdb->update( $t_lic, array(
            'pending_transfer_at'      => current_time( 'mysql' ),
            'pending_transfer_reason'  => $reason ?: 'درخواست انتقال از پنل سرور مشتری',
            'pending_transfer_fp'      => $new_fp,
            'pending_transfer_factors' => is_array( $factors ) ? wp_json_encode( $factors ) : null,
            'updated_at'               => current_time( 'mysql' ),
        ), array( 'id' => (int) $lic['id'] ) );

        EMSLM_DB::log_audit( 'HARDWARE_TRANSFER_REQUESTED', 'warn', 'license', $lic_serial, 'درخواست انتقال سخت‌افزار (' . $ticket . ') از سرور مشتری ثبت شد: ' . $reason );
        $lic_for_hook = $lic;
        self::defer_after_response( static function () use ( $lic_for_hook, $ticket, $reason ) {
            do_action( 'emslm_transfer_requested', $lic_for_hook, $ticket, $reason );
        } );

        return new WP_REST_Response( array(
            'ok'       => true,
            'ticketId' => $ticket,
            'used'     => (int) $lic['transfer_count'],
            'max'      => (int) ( $lic['max_transfers'] ?? 2 ),
            'message'  => 'درخواست انتقال سخت‌افزار با شناسه ' . $ticket . ' در پیشخوان yektap.ir ثبت شد. پس از تایید مدیر، با همگام‌سازی فوری لایسنس جدید دریافت می‌شود.',
        ), 200 );
    }

    /* ---------------------------------------------------------------------
     * Query Helpers
     * ------------------------------------------------------------------- */

    public static function get_license_by_id( $id ) {
        global $wpdb;
        $t = EMSLM_DB::table( 'licenses' );
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE id = %d", (int) $id ), ARRAY_A );
    }

    public static function get_customer_by_id( $id ) {
        if ( (int) $id <= 0 ) {
            return null;
        }
        global $wpdb;
        $t = EMSLM_DB::table( 'customers' );
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE id = %d", (int) $id ), ARRAY_A );
    }

    /**
     * Inline Admin License Editor (CRM 360 & Licenses Studio):
     * Updates tier, max_users, status, expires_at, offline_grace_days, max_transfers, modules, and re-signs the Ed25519 envelope.
     */
    public static function update_license_details( $license_id, array $args ) {
        global $wpdb;
        $lic = self::get_license_by_id( $license_id );
        if ( ! $lic ) {
            return new WP_Error( 'emslm_not_found', 'لایسنس موردنظر یافت نشد.' );
        }

        $tier_id       = sanitize_key( (string) ( $args['tier'] ?? $lic['tier'] ) );
        $max_users     = max( 1, (int) ( $args['max_users'] ?? $lic['max_users'] ) );
        $allowed_st    = array( 'active', 'pending_bind', 'suspended', 'revoked' );
        $status        = sanitize_key( (string) ( $args['status'] ?? $lic['status'] ) );
        if ( ! in_array( $status, $allowed_st, true ) ) {
            $status = (string) $lic['status'];
        }
        $offline_grace = max( 1, (int) ( $args['offline_grace_days'] ?? $lic['offline_grace_days'] ) );
        $max_transfers = max( 1, (int) ( $args['max_transfers'] ?? $lic['max_transfers'] ) );
        $raw_modules   = isset( $args['modules'] ) && is_array( $args['modules'] )
            ? $args['modules']
            : ( json_decode( (string) $lic['modules_json'], true ) ?: array() );
        $modules       = EMSLM_Manifest::normalize_modules( $raw_modules, $tier_id === 'trial' ? 'engineering' : $tier_id );

        $expires_sql = $lic['expires_at'];
        if ( array_key_exists( 'expires_at', $args ) ) {
            $exp_raw = trim( (string) $args['expires_at'] );
            if ( $exp_raw === '' ) {
                $expires_sql = null;
            } else {
                $ts = strtotime( $exp_raw );
                if ( $ts !== false ) {
                    $expires_sql = gmdate( 'Y-m-d H:i:s', $ts );
                }
            }
        }

        $notes     = array_key_exists( 'notes', $args ) ? sanitize_textarea_field( (string) $args['notes'] ) : (string) $lic['notes'];
        $now_mysql = current_time( 'mysql' );

        $upd = array(
            'tier'               => $tier_id,
            'max_users'          => $max_users,
            'status'             => $status,
            'offline_grace_days' => $offline_grace,
            'max_transfers'      => $max_transfers,
            'modules_json'       => wp_json_encode( $modules ),
            'expires_at'         => $expires_sql,
            'notes'              => $notes,
            'reissue_required'   => 1,
            'updated_at'         => $now_mysql,
        );

        $key_row = EMSLM_DB::get_active_key();
        if ( $key_row && ! empty( $key_row['private_key_b64'] ) ) {
            $customer      = self::get_customer_by_id( (int) $lic['customer_id'] );
            $cust_name     = $customer ? ( $customer['company_name'] ?: $customer['full_name'] ) : 'سازمان مشترک';
            $bound_factors = json_decode( (string) $lic['hardware_factors_json'], true ) ?: array();
            $signed        = self::sign_license_envelope( array(
                'serial'               => $lic['serial'],
                'tier'                 => $tier_id,
                'customer_name'        => $cust_name,
                'license_mode'         => (string) $lic['activation_mode'],
                'max_users'            => $max_users,
                'entitlements'         => $modules,
                'is_trial'             => (int) $lic['is_trial'] === 1 || $tier_id === 'trial',
                'issued_at_ms'         => strtotime( (string) $lic['issued_at'] ) * 1000,
                'expires_at_ms'        => ! empty( $expires_sql ) ? strtotime( (string) $expires_sql ) * 1000 : 0,
                'offline_grace_days'   => $offline_grace,
                'hardware_fingerprint' => (string) $lic['hardware_fingerprint'],
                'factor_digests'       => $bound_factors,
                'install_token_id'     => (string) $lic['install_token_id'],
            ), $key_row['private_key_b64'] );
            if ( ! is_wp_error( $signed ) ) {
                $upd['last_compact']       = $signed['compact'];
                $upd['last_envelope_json'] = $signed['envelope_json'];
            }
        }

        $wpdb->update( EMSLM_DB::table( 'licenses' ), $upd, array( 'id' => (int) $lic['id'] ) );
        EMSLM_DB::log_audit(
            'LICENSE_UPDATED',
            'info',
            'license',
            (string) $lic['serial'],
            sprintf( 'لایسنس %s در CRM ویرایش و مجدداً امضا شد (پله: %s | سقف کاربر: %d | وضعیت: %s | ماژول‌ها: %s).', $lic['serial'], $tier_id, $max_users, $status, implode( ',', $modules ) )
        );
        return self::get_license_by_id( $license_id );
    }

    /**
     * Revokes an Add-on Grant (EPIC-MOD-V1) and recalculates parent license modules if linked.
     */
    public static function revoke_addon_grant( $grant_row_id ) {
        global $wpdb;
        $t_addon = EMSLM_DB::table( 'addon_grants' );
        $grant   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_addon} WHERE id = %d", (int) $grant_row_id ), ARRAY_A );
        if ( ! $grant ) {
            return new WP_Error( 'emslm_not_found', 'توکن ماژول افزایشی یافت نشد.' );
        }
        $wpdb->update( $t_addon, array( 'status' => 'revoked' ), array( 'id' => (int) $grant['id'] ) );

        $removed_mods = json_decode( (string) $grant['modules_json'], true ) ?: array();
        $parent_id    = (int) ( $grant['license_id'] ?? 0 );
        if ( $parent_id > 0 && ! empty( $removed_mods ) ) {
            $parent_lic = self::get_license_by_id( $parent_id );
            if ( $parent_lic ) {
                $existing = json_decode( (string) $parent_lic['modules_json'], true ) ?: array();
                $next     = array_values( array_diff( $existing, $removed_mods ) );
                $merged   = EMSLM_Manifest::normalize_modules( $next, (string) $parent_lic['tier'] );
                $wpdb->update(
                    EMSLM_DB::table( 'licenses' ),
                    array(
                        'modules_json'     => wp_json_encode( $merged ),
                        'reissue_required' => 1,
                        'updated_at'       => current_time( 'mysql' ),
                    ),
                    array( 'id' => $parent_id )
                );
            }
        }

        EMSLM_DB::log_audit( 'ADDON_REVOKED', 'warn', 'addon_grant', (string) $grant['grant_id'], 'ماژول افزایشی ' . $grant['grant_id'] . ' ابطال شد.' );
        return true;
    }

    public static function get_dashboard_metrics() {
        global $wpdb;
        $t_lic  = EMSLM_DB::table( 'licenses' );
        $t_cust = EMSLM_DB::table( 'customers' );
        $t_inst = EMSLM_DB::table( 'install_tokens' );
        $t_crl  = EMSLM_DB::table( 'crl' );

        $now_plus_14 = gmdate( 'Y-m-d H:i:s', time() + ( 14 * 86400 ) );
        $now_mysql   = gmdate( 'Y-m-d H:i:s' );
        $stale_48h   = gmdate( 'Y-m-d H:i:s', time() - ( 48 * 3600 ) );

        return array(
            'total_licenses'    => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t_lic}" ),
            'active_online'     => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t_lic} WHERE status = 'active' AND activation_mode = 'online'" ),
            'active_offline'    => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t_lic} WHERE status = 'active' AND activation_mode = 'offline'" ),
            'trial_count'       => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t_lic} WHERE is_trial = 1" ),
            'drift_alerts'      => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t_lic} WHERE hardware_drift_warning = 1 AND status != 'revoked'" ),
            'pending_transfers' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t_lic} WHERE pending_transfer_at IS NOT NULL" ),
            'expiring_soon'     => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t_lic} WHERE expires_at IS NOT NULL AND expires_at BETWEEN %s AND %s AND status != 'revoked'", $now_mysql, $now_plus_14 ) ),
            'stale_heartbeat'   => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t_lic} WHERE status = 'active' AND activation_mode = 'online' AND last_heartbeat_at IS NOT NULL AND last_heartbeat_at < %s", $stale_48h ) ),
            'customers_count'   => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t_cust}" ),
            'unused_tokens'     => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t_inst} WHERE is_used = 0" ),
            'revoked_count'     => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t_crl}" ),
        );
    }
}
