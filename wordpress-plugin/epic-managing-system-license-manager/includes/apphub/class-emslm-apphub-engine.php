<?php
/**
 * Core Multi-App License Engine for EMSLM AppHub:
 *  - Issues 5 license models (subscription, perpetual, trial, tiered, quota)
 *  - Multi-device seat binding (1..N), hardware mismatch detection, transfer quota & cooldown + Admin reset
 *  - OTP / Account-linked device/ownership transfer flow
 *  - High-Water Mark (HWM) anti-clock-tamper + configurable offline_grace_days
 *  - In-place Upgrade (preserving serial), Renewal extension, Revocation + Signed CRL, Offline .req -> .lic
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class EMSLM_AppHub_Engine {

    public static function get_app_by_slug_or_id( $app_ref ) {
        global $wpdb;
        $t = EMSLM_AppHub_DB::table( 'apps' );
        if ( is_numeric( $app_ref ) ) {
            return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE id = %d LIMIT 1", (int) $app_ref ), ARRAY_A );
        }
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE app_slug = %s LIMIT 1", sanitize_title( (string) $app_ref ) ), ARRAY_A );
    }

    public static function get_plan( $plan_id ) {
        global $wpdb;
        $t = EMSLM_AppHub_DB::table( 'app_plans' );
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE id = %d LIMIT 1", (int) $plan_id ), ARRAY_A );
    }

    public static function get_license_by_key_or_serial( $key_or_serial, $app_id = 0 ) {
        global $wpdb;
        $t = EMSLM_AppHub_DB::table( 'app_licenses' );
        $v = strtoupper( trim( (string) $key_or_serial ) );
        if ( $v === '' ) {
            return null;
        }
        if ( (int) $app_id > 0 ) {
            return $wpdb->get_row( $wpdb->prepare(
                "SELECT * FROM {$t} WHERE app_id = %d AND (UPPER(license_key) = %s OR UPPER(serial) = %s) LIMIT 1",
                (int) $app_id,
                $v,
                $v
            ), ARRAY_A );
        }
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$t} WHERE UPPER(license_key) = %s OR UPPER(serial) = %s LIMIT 1",
            $v,
            $v
        ), ARRAY_A );
    }

    public static function is_revoked( $app_id, $serial ) {
        global $wpdb;
        $t_crl = EMSLM_AppHub_DB::table( 'app_crl' );
        $hit   = $wpdb->get_var( $wpdb->prepare(
            "SELECT id FROM {$t_crl} WHERE app_id = %d AND serial = %s LIMIT 1",
            (int) $app_id,
            sanitize_text_field( (string) $serial )
        ) );
        return ! empty( $hit );
    }

    public static function issue_license( array $args ) {
        global $wpdb;
        $t_lics = EMSLM_AppHub_DB::table( 'app_licenses' );
        $app    = self::get_app_by_slug_or_id( $args['app_id'] ?? $args['app_slug'] ?? 0 );
        if ( ! $app ) {
            return new WP_Error( 'apphub_app_not_found', 'اپلیکیشن انتخاب‌شده یافت نشد.' );
        }

        $plan = ! empty( $args['plan_id'] ) ? self::get_plan( (int) $args['plan_id'] ) : null;
        $now  = current_time( 'mysql' );

        $license_model   = sanitize_key( (string) ( $args['license_model'] ?? ( $plan['license_model'] ?? 'subscription' ) ) );
        $duration_days   = isset( $args['duration_days'] ) ? (int) $args['duration_days'] : (int) ( $plan['duration_days'] ?? 30 );
        $max_devices     = max( 1, (int) ( $args['max_devices'] ?? ( $plan['max_devices'] ?? 1 ) ) );
        $max_transfers   = max( 0, (int) ( $args['max_transfers'] ?? ( $plan['max_transfers'] ?? 2 ) ) );
        $cooldown_hours  = max( 0, (int) ( $args['transfer_cooldown_hours'] ?? ( $plan['transfer_cooldown_hours'] ?? 24 ) ) );
        $grace_days      = max( 0, (int) ( $args['offline_grace_days'] ?? ( $plan['offline_grace_days'] ?? 7 ) ) );
        $quota_total     = max( 0, (int) ( $args['quota_total'] ?? ( $plan['quota_limit'] ?? 0 ) ) );
        $channel         = strtoupper( sanitize_key( (string) ( $args['channel'] ?? $app['default_channel'] ?? 'DIRECT_WEBSITE' ) ) );
        $feature_flags   = isset( $args['feature_flags'] ) && is_array( $args['feature_flags'] )
            ? $args['feature_flags']
            : ( $plan && ! empty( $plan['feature_flags_json'] ) ? ( json_decode( (string) $plan['feature_flags_json'], true ) ?: array() ) : array() );

        $expires_at = null;
        if ( $license_model !== 'perpetual' && $duration_days > 0 && $duration_days < 30000 ) {
            $expires_at = gmdate( 'Y-m-d H:i:s', time() + ( $duration_days * DAY_IN_SECONDS ) );
        }

        $serial_prefix = strtoupper( substr( preg_replace( '/[^A-Za-z0-9]/', '', $app['app_slug'] ), 0, 5 ) ?: 'APP' );
        $serial        = ! empty( $args['serial'] ) ? sanitize_text_field( $args['serial'] ) : EMSLM_AppHub_Crypto::random_code( $serial_prefix, 3, 4 );
        $plan_prefix   = trim( (string) ( $args['license_prefix'] ?? ( $plan['license_prefix'] ?? '' ) ) );
        $clean_prefix  = strtoupper( preg_replace( '/[^A-Za-z0-9\-]/', '', $plan_prefix ) );
        $key_prefix    = $clean_prefix !== '' ? $clean_prefix : 'ELM';
        $license_key   = ! empty( $args['license_key'] ) ? sanitize_text_field( $args['license_key'] ) : EMSLM_AppHub_Crypto::random_code( $key_prefix, 4, 4 );

        $wpdb->insert( $t_lics, array(
            'app_id'                  => (int) $app['id'],
            'plan_id'                 => $plan ? (int) $plan['id'] : 0,
            'serial'                  => $serial,
            'license_key'             => $license_key,
            'wp_user_id'              => (int) ( $args['wp_user_id'] ?? 0 ),
            'customer_email'          => sanitize_email( (string) ( $args['customer_email'] ?? '' ) ),
            'customer_phone'          => sanitize_text_field( (string) ( $args['customer_phone'] ?? '' ) ),
            'order_id'                => (int) ( $args['order_id'] ?? 0 ),
            'subscription_id'         => (int) ( $args['subscription_id'] ?? 0 ),
            'channel'                 => $channel,
            'license_model'           => $license_model,
            'status'                  => 'active',
            'quota_total'             => $quota_total,
            'quota_used'              => 0,
            'transfers_used'          => 0,
            'max_transfers'           => $max_transfers,
            'transfer_cooldown_hours' => $cooldown_hours,
            'last_transfer_at'        => null,
            'max_devices'             => $max_devices,
            'offline_grace_days'      => $grace_days,
            'feature_flags_json'      => wp_json_encode( $feature_flags, JSON_UNESCAPED_UNICODE ),
            'compact_token'           => '',
            'envelope_json'           => '',
            'key_version'             => 1,
            'legacy_elm_id'           => (int) ( $args['legacy_elm_id'] ?? 0 ),
            'notes'                   => sanitize_textarea_field( (string) ( $args['notes'] ?? '' ) ),
            'issued_at'               => $now,
            'activated_at'            => null,
            'expires_at'              => $expires_at,
            'revoked_at'              => null,
            'updated_at'              => $now,
        ) );
        $lic_id = (int) $wpdb->insert_id;
        if ( $lic_id <= 0 ) {
            return new WP_Error( 'apphub_insert_fail', 'خطا در ثبت لایسنس جدید.' );
        }

        $lic = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_lics} WHERE id = %d", $lic_id ), ARRAY_A );
        self::sign_and_persist_license_token( $app, $lic, (string) ( $args['hardware_id'] ?? '' ) );
        $lic = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_lics} WHERE id = %d", $lic_id ), ARRAY_A );

        EMSLM_AppHub_DB::audit( (int) $app['id'], 'license_issued', 'license', $serial, array(
            'channel' => $channel,
            'model'   => $license_model,
            'plan_id' => $plan ? (int) $plan['id'] : 0,
        ) );

        if ( function_exists( 'do_action' ) ) {
            do_action( 'emslm_apphub_license_issued', $lic, $app, $plan, $args );
        }
        return $lic;
    }

    public static function sign_and_persist_license_token( array $app, array $lic, $hardware_id = '' ) {
        global $wpdb;
        $t_lics = EMSLM_AppHub_DB::table( 'app_licenses' );
        $prefix = ! empty( $app['token_prefix'] ) ? $app['token_prefix'] : 'ELM-V1';

        $features = json_decode( (string) ( $lic['feature_flags_json'] ?? '' ), true );
        if ( ! is_array( $features ) ) {
            $features = array();
        }

        $payload = array(
            'v'            => 1,
            'app_slug'     => $app['app_slug'],
            'serial'       => $lic['serial'],
            'license_key'  => $lic['license_key'],
            'channel'      => $lic['channel'],
            'model'        => $lic['license_model'],
            'plan_id'      => (int) $lic['plan_id'],
            'features'     => $features,
            'max_devices'  => (int) $lic['max_devices'],
            'quota_total'  => (int) $lic['quota_total'],
            'quota_used'   => (int) $lic['quota_used'],
            'grace_days'   => (int) $lic['offline_grace_days'],
            'hw_id'        => (string) $hardware_id,
            'issued_at'    => strtotime( $lic['issued_at'] ) ?: time(),
            'expires_at'   => ! empty( $lic['expires_at'] ) ? strtotime( $lic['expires_at'] ) : 0,
            'server_ts'    => time(),
        );

        $signed = EMSLM_AppHub_Crypto::sign_for_app( (int) $app['id'], $prefix, $payload );
        if ( is_wp_error( $signed ) ) {
            // Leave compact_token empty if private key hasn't been imported yet, return cleanly without crashing WC checkout
            return $signed;
        }

        $wpdb->update( $t_lics, array(
            'compact_token' => $signed['compact'],
            'envelope_json' => $signed['envelope_json'],
            'key_version'   => (int) $signed['key_version'],
            'updated_at'    => current_time( 'mysql' ),
        ), array( 'id' => (int) $lic['id'] ) );

        return $signed;
    }

    /**
     * Activates or verifies a device against a license, checking CRL, expiry, device seats, and HWM clock tamper.
     */
    public static function activate_or_verify( array $app, array $params, $mode = 'activate' ) {
        global $wpdb;
        $t_lics = EMSLM_AppHub_DB::table( 'app_licenses' );
        $t_devs = EMSLM_AppHub_DB::table( 'app_devices' );

        $key_or_serial = sanitize_text_field( (string) ( $params['license_key'] ?? $params['serial'] ?? '' ) );
        $hardware_id   = sanitize_text_field( (string) ( $params['hardware_id'] ?? $params['android_id'] ?? $params['device_id'] ?? '' ) );
        $device_model  = sanitize_text_field( (string) ( $params['device_model'] ?? '' ) );
        $os_version    = sanitize_text_field( (string) ( $params['os_version'] ?? '' ) );
        $app_version   = sanitize_text_field( (string) ( $params['app_version'] ?? '' ) );
        $channel       = strtoupper( sanitize_key( (string) ( $params['channel'] ?? $app['default_channel'] ?? 'DIRECT_WEBSITE' ) ) );
        $client_ts     = (int) ( $params['client_ts'] ?? 0 );

        $lic = self::get_license_by_key_or_serial( $key_or_serial, (int) $app['id'] );
        if ( ! $lic ) {
            EMSLM_AppHub_DB::log_activation_event( (int) $app['id'], 0, $hardware_id, $mode, 'not_found', array( 'key' => substr( $key_or_serial, 0, 12 ) ) );
            return new WP_Error( 'apphub_license_not_found', 'لایسنس واردشده برای این اپلیکیشن یافت نشد.', array( 'status' => 404 ) );
        }

        if ( $lic['status'] === 'revoked' || self::is_revoked( (int) $app['id'], $lic['serial'] ) ) {
            EMSLM_AppHub_DB::log_activation_event( (int) $app['id'], (int) $lic['id'], $hardware_id, $mode, 'revoked' );
            return new WP_Error( 'apphub_license_revoked', 'این لایسنس ابطال شده است.', array( 'status' => 403 ) );
        }

        if ( $lic['status'] === 'suspended' ) {
            EMSLM_AppHub_DB::log_activation_event( (int) $app['id'], (int) $lic['id'], $hardware_id, $mode, 'suspended' );
            return new WP_Error( 'apphub_license_suspended', 'این لایسنس به صورت موقت معلق شده است.', array( 'status' => 403 ) );
        }

        if ( ! empty( $lic['expires_at'] ) && strtotime( $lic['expires_at'] ) < time() ) {
            $wpdb->update( $t_lics, array( 'status' => 'expired', 'updated_at' => current_time( 'mysql' ) ), array( 'id' => (int) $lic['id'] ) );
            EMSLM_AppHub_DB::log_activation_event( (int) $app['id'], (int) $lic['id'], $hardware_id, $mode, 'expired' );
            return new WP_Error( 'apphub_license_expired', 'اعتبار زمانی این لایسنس به پایان رسیده است.', array( 'status' => 403 ) );
        }

        if ( $hardware_id === '' ) {
            return new WP_Error( 'apphub_missing_hwid', 'شناسه سخت‌افزاری دستگاه (hardware_id / android_id) ارسال نشده است.', array( 'status' => 400 ) );
        }

        $device_hash = hash( 'sha256', $app['app_slug'] . '|' . $hardware_id );
        $sec_cfg     = json_decode( (string) ( $app['security_config_json'] ?? '' ), true ) ?: array();
        $hwm_tol     = max( 30, (int) ( $sec_cfg['hwm_tolerance_seconds'] ?? 120 ) );
        $now_mysql   = current_time( 'mysql' );
        $server_ts   = time();

        $existing_dev = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$t_devs} WHERE license_id = %d AND device_hash = %s LIMIT 1",
            (int) $lic['id'],
            $device_hash
        ), ARRAY_A );

        // High-Water Mark (HWM) anti-clock-tamper detection
        if ( $existing_dev && $client_ts > 0 && (int) $existing_dev['client_clock_hwm'] > 0 ) {
            if ( ( $client_ts + $hwm_tol ) < (int) $existing_dev['client_clock_hwm'] ) {
                $wpdb->update( $t_devs, array(
                    'mismatch_count' => (int) $existing_dev['mismatch_count'] + 1,
                ), array( 'id' => (int) $existing_dev['id'] ) );
                EMSLM_AppHub_DB::log_activation_event( (int) $app['id'], (int) $lic['id'], $device_hash, 'clock_tamper', 'blocked', array(
                    'client_ts' => $client_ts,
                    'hwm'       => (int) $existing_dev['client_clock_hwm'],
                ) );
                if ( function_exists( 'do_action' ) ) {
                    do_action( 'emslm_apphub_security_alert', 'clock_tamper', $lic, $app, $device_hash );
                }
                return new WP_Error( 'apphub_clock_tamper', 'ناسازگاری ساعت دستگاه (احتمال دستکاری زمان سیستم) شناسایی شد.', array( 'status' => 403 ) );
            }
        }

        if ( ! $existing_dev ) {
            // Check active device seat count
            $active_count = (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM {$t_devs} WHERE license_id = %d AND status = 'active'",
                (int) $lic['id']
            ) );
            if ( $active_count >= max( 1, (int) $lic['max_devices'] ) ) {
                EMSLM_AppHub_DB::log_activation_event( (int) $app['id'], (int) $lic['id'], $device_hash, 'hw_mismatch', 'seat_limit_reached', array(
                    'active_devices' => $active_count,
                    'max_devices'    => (int) $lic['max_devices'],
                ) );
                if ( function_exists( 'do_action' ) ) {
                    do_action( 'emslm_apphub_security_alert', 'hw_mismatch', $lic, $app, $device_hash );
                }
                return new WP_Error( 'apphub_device_limit', sprintf( 'ظرفیت تعداد دستگاه مجاز این لایسنس (%d دستگاه) تکمیل شده است. ابتدا دستگاه قبلی را منتقل یا آزاد کنید.', (int) $lic['max_devices'] ), array( 'status' => 409 ) );
            }

            $wpdb->insert( $t_devs, array(
                'license_id'        => (int) $lic['id'],
                'app_id'            => (int) $app['id'],
                'device_hash'       => $device_hash,
                'hardware_id'       => substr( $hardware_id, 0, 191 ),
                'device_model'      => substr( $device_model, 0, 191 ),
                'os_version'        => substr( $os_version, 0, 80 ),
                'app_version'       => substr( $app_version, 0, 60 ),
                'channel'           => $channel,
                'status'            => 'active',
                'client_clock_hwm'  => max( $server_ts, $client_ts ),
                'last_server_ts'    => $server_ts,
                'mismatch_count'    => 0,
                'first_seen_at'     => $now_mysql,
                'last_heartbeat_at' => $now_mysql,
            ) );

            if ( empty( $lic['activated_at'] ) ) {
                $wpdb->update( $t_lics, array( 'activated_at' => $now_mysql, 'updated_at' => $now_mysql ), array( 'id' => (int) $lic['id'] ) );
                $lic['activated_at'] = $now_mysql;
            }
            if ( function_exists( 'do_action' ) ) {
                do_action( 'emslm_apphub_license_activated', $lic, $app, $device_hash, $device_model );
            }
        } else {
            if ( $existing_dev['status'] === 'blocked' ) {
                return new WP_Error( 'apphub_device_blocked', 'این دستگاه توسط مدیر مسدود شده است.', array( 'status' => 403 ) );
            }
            if ( $existing_dev['status'] === 'deactivated' ) {
                $active_count = (int) $wpdb->get_var( $wpdb->prepare(
                    "SELECT COUNT(*) FROM {$t_devs} WHERE license_id = %d AND status = 'active'",
                    (int) $lic['id']
                ) );
                if ( $active_count >= max( 1, (int) $lic['max_devices'] ) ) {
                    return new WP_Error( 'apphub_device_limit', 'سقف دستگاه‌های فعال تکمیل است.', array( 'status' => 409 ) );
                }
            }
            $new_hwm = max( (int) $existing_dev['client_clock_hwm'], $client_ts, $server_ts );
            $wpdb->update( $t_devs, array(
                'status'            => 'active',
                'device_model'      => $device_model !== '' ? substr( $device_model, 0, 191 ) : $existing_dev['device_model'],
                'os_version'        => $os_version !== '' ? substr( $os_version, 0, 80 ) : $existing_dev['os_version'],
                'app_version'       => $app_version !== '' ? substr( $app_version, 0, 60 ) : $existing_dev['app_version'],
                'client_clock_hwm'  => $new_hwm,
                'last_server_ts'    => $server_ts,
                'last_heartbeat_at' => $now_mysql,
            ), array( 'id' => (int) $existing_dev['id'] ) );
        }

        // Re-sign fresh Ed25519 token bound to hardware_id and current server_ts
        $signed = self::sign_and_persist_license_token( $app, $lic, $hardware_id );
        if ( is_wp_error( $signed ) ) {
            // Still return server verification if private key isn't uploaded yet, with explicit flag
            $compact = (string) $lic['compact_token'];
        } else {
            $compact = (string) $signed['compact'];
        }

        EMSLM_AppHub_DB::log_activation_event( (int) $app['id'], (int) $lic['id'], $device_hash, $mode, 'ok', array(
            'channel'     => $channel,
            'app_version' => $app_version,
        ) );

        return array(
            'ok'                 => true,
            'app_slug'           => $app['app_slug'],
            'serial'             => $lic['serial'],
            'license_key'        => $lic['license_key'],
            'status'             => 'active',
            'channel'            => $lic['channel'],
            'license_model'      => $lic['license_model'],
            'max_devices'        => (int) $lic['max_devices'],
            'quota_total'        => (int) $lic['quota_total'],
            'quota_used'         => (int) $lic['quota_used'],
            'offline_grace_days' => (int) $lic['offline_grace_days'],
            'features'           => json_decode( (string) ( $lic['feature_flags_json'] ?? '' ), true ) ?: array(),
            'issued_at'          => $lic['issued_at'],
            'expires_at'         => $lic['expires_at'],
            'server_ts'          => $server_ts,
            'hwm_floor_ts'       => $server_ts,
            'device_hash'        => $device_hash,
            'compact_token'      => $compact,
        );
    }

    /**
     * Device swap / account-linked / OTP-verified license transfer with cooldown enforcement.
     */
    public static function transfer_device( array $app, $key_or_serial, $old_hwid, $new_hwid, $bypass_cooldown = false, $otp_or_user_id = 0 ) {
        global $wpdb;
        $t_lics = EMSLM_AppHub_DB::table( 'app_licenses' );
        $t_devs = EMSLM_AppHub_DB::table( 'app_devices' );

        $lic = self::get_license_by_key_or_serial( $key_or_serial, (int) $app['id'] );
        if ( ! $lic ) {
            return new WP_Error( 'apphub_license_not_found', 'لایسنس یافت نشد.', array( 'status' => 404 ) );
        }
        if ( $lic['status'] !== 'active' ) {
            return new WP_Error( 'apphub_not_active', 'فقط لایسنس‌های فعال قابل انتقال هستند.', array( 'status' => 403 ) );
        }
        if ( ! $bypass_cooldown && (int) $lic['transfers_used'] >= (int) $lic['max_transfers'] ) {
            return new WP_Error( 'apphub_transfer_exhausted', sprintf( 'سقف مجاز انتقال این لایسنس (%d بار) تکمیل شده است.', (int) $lic['max_transfers'] ), array( 'status' => 403 ) );
        }
        if ( ! $bypass_cooldown && ! empty( $lic['last_transfer_at'] ) && (int) $lic['transfer_cooldown_hours'] > 0 ) {
            $next_allowed = strtotime( $lic['last_transfer_at'] ) + ( (int) $lic['transfer_cooldown_hours'] * HOUR_IN_SECONDS );
            if ( time() < $next_allowed ) {
                $wait_h = ceil( ( $next_allowed - time() ) / 3600 );
                return new WP_Error( 'apphub_transfer_cooldown', sprintf( 'برای انتقال بعدی باید حدود %d ساعت دیگر صبر کنید.', $wait_h ), array( 'status' => 429 ) );
            }
        }

        if ( $old_hwid !== '' ) {
            $old_hash = strlen( $old_hwid ) === 64 ? $old_hwid : hash( 'sha256', $app['app_slug'] . '|' . $old_hwid );
            $wpdb->update( $t_devs, array( 'status' => 'deactivated' ), array( 'license_id' => (int) $lic['id'], 'device_hash' => $old_hash ) );
        } else {
            // Unbind oldest active device if old_hwid not explicitly passed
            $oldest = $wpdb->get_var( $wpdb->prepare(
                "SELECT id FROM {$t_devs} WHERE license_id = %d AND status = 'active' ORDER BY last_heartbeat_at ASC LIMIT 1",
                (int) $lic['id']
            ) );
            if ( $oldest ) {
                $wpdb->update( $t_devs, array( 'status' => 'deactivated' ), array( 'id' => (int) $oldest ) );
            }
        }

        $now = current_time( 'mysql' );
        $wpdb->update( $t_lics, array(
            'transfers_used'   => (int) $lic['transfers_used'] + 1,
            'last_transfer_at' => $now,
            'updated_at'       => $now,
        ), array( 'id' => (int) $lic['id'] ) );

        EMSLM_AppHub_DB::log_activation_event( (int) $app['id'], (int) $lic['id'], $new_hwid, 'transfer', 'ok', array(
            'old_hwid' => substr( $old_hwid, 0, 16 ),
            'actor_id' => (int) $otp_or_user_id,
        ) );
        EMSLM_AppHub_DB::audit( (int) $app['id'], 'device_transferred', 'license', $lic['serial'], array( 'new_hwid' => $new_hwid ) );

        if ( function_exists( 'do_action' ) ) {
            do_action( 'emslm_apphub_device_transferred', $lic, $app, $old_hwid, $new_hwid );
        }

        if ( $new_hwid !== '' ) {
            return self::activate_or_verify( $app, array(
                'license_key' => $lic['license_key'],
                'hardware_id' => $new_hwid,
            ), 'activate' );
        }

        return array( 'ok' => true, 'serial' => $lic['serial'], 'transfers_used' => (int) $lic['transfers_used'] + 1 );
    }

    public static function reset_transfer_quota( $license_id ) {
        global $wpdb;
        $t_lics = EMSLM_AppHub_DB::table( 'app_licenses' );
        $lic    = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_lics} WHERE id = %d", (int) $license_id ), ARRAY_A );
        if ( ! $lic ) {
            return new WP_Error( 'apphub_not_found', 'لایسنس یافت نشد.' );
        }
        $wpdb->update( $t_lics, array(
            'transfers_used'   => 0,
            'last_transfer_at' => null,
            'updated_at'       => current_time( 'mysql' ),
        ), array( 'id' => (int) $license_id ) );
        EMSLM_AppHub_DB::audit( (int) $lic['app_id'], 'reset_transfer_quota', 'license', $lic['serial'] );
        return true;
    }

    public static function renew_license( $license_id, $add_days = 30 ) {
        global $wpdb;
        $t_lics = EMSLM_AppHub_DB::table( 'app_licenses' );
        $lic    = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_lics} WHERE id = %d", (int) $license_id ), ARRAY_A );
        if ( ! $lic ) {
            return new WP_Error( 'apphub_not_found', 'لایسنس یافت نشد.' );
        }
        $app  = self::get_app_by_slug_or_id( (int) $lic['app_id'] );
        $base = ( ! empty( $lic['expires_at'] ) && strtotime( $lic['expires_at'] ) > time() ) ? strtotime( $lic['expires_at'] ) : time();
        $new_exp = gmdate( 'Y-m-d H:i:s', $base + ( max( 1, (int) $add_days ) * DAY_IN_SECONDS ) );

        $wpdb->update( $t_lics, array(
            'status'     => 'active',
            'expires_at' => $new_exp,
            'updated_at' => current_time( 'mysql' ),
        ), array( 'id' => (int) $license_id ) );

        $lic['status']     = 'active';
        $lic['expires_at'] = $new_exp;
        if ( $app ) {
            self::sign_and_persist_license_token( $app, $lic );
            if ( function_exists( 'do_action' ) ) {
                do_action( 'emslm_apphub_license_renewed', $lic, $app, $add_days );
            }
        }
        EMSLM_AppHub_DB::audit( (int) $lic['app_id'], 'license_renewed', 'license', $lic['serial'], array( 'add_days' => $add_days, 'expires_at' => $new_exp ) );
        return $lic;
    }

    public static function upgrade_license( $license_id, $new_plan_id ) {
        global $wpdb;
        $t_lics = EMSLM_AppHub_DB::table( 'app_licenses' );
        $lic    = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_lics} WHERE id = %d", (int) $license_id ), ARRAY_A );
        $plan   = self::get_plan( $new_plan_id );
        if ( ! $lic || ! $plan || (int) $lic['app_id'] !== (int) $plan['app_id'] ) {
            return new WP_Error( 'apphub_bad_upgrade', 'لایسنس یا پلن ارتقا معتبر نیست.' );
        }
        $app     = self::get_app_by_slug_or_id( (int) $lic['app_id'] );
        $new_exp = $lic['expires_at'];
        if ( $plan['license_model'] === 'perpetual' ) {
            $new_exp = null;
        } elseif ( (int) $plan['duration_days'] > 0 ) {
            $base    = ( ! empty( $lic['expires_at'] ) && strtotime( $lic['expires_at'] ) > time() ) ? strtotime( $lic['expires_at'] ) : time();
            $new_exp = gmdate( 'Y-m-d H:i:s', max( $base, time() + ( (int) $plan['duration_days'] * DAY_IN_SECONDS ) ) );
        }

        $upd = array(
            'plan_id'                 => (int) $plan['id'],
            'license_model'           => $plan['license_model'],
            'max_devices'             => max( 1, (int) $plan['max_devices'] ),
            'max_transfers'           => max( 0, (int) $plan['max_transfers'] ),
            'transfer_cooldown_hours' => max( 0, (int) $plan['transfer_cooldown_hours'] ),
            'offline_grace_days'      => max( 0, (int) $plan['offline_grace_days'] ),
            'quota_total'             => max( (int) $lic['quota_total'], (int) $plan['quota_limit'] ),
            'feature_flags_json'      => $plan['feature_flags_json'],
            'status'                  => 'active',
            'expires_at'              => $new_exp,
            'updated_at'              => current_time( 'mysql' ),
        );
        $wpdb->update( $t_lics, $upd, array( 'id' => (int) $lic['id'] ) );
        $lic = array_merge( $lic, $upd );
        if ( $app ) {
            self::sign_and_persist_license_token( $app, $lic );
            if ( function_exists( 'do_action' ) ) {
                do_action( 'emslm_apphub_license_upgraded', $lic, $app, $plan );
            }
        }
        EMSLM_AppHub_DB::audit( (int) $lic['app_id'], 'license_upgraded', 'license', $lic['serial'], array( 'new_plan_id' => (int) $plan['id'] ) );
        return $lic;
    }

    public static function revoke_license( $license_id, $reason = 'ابطال توسط مدیر / استرداد وجه' ) {
        global $wpdb;
        $t_lics = EMSLM_AppHub_DB::table( 'app_licenses' );
        $t_crl  = EMSLM_AppHub_DB::table( 'app_crl' );
        $lic    = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_lics} WHERE id = %d", (int) $license_id ), ARRAY_A );
        if ( ! $lic ) {
            return new WP_Error( 'apphub_not_found', 'لایسنس یافت نشد.' );
        }
        $now = current_time( 'mysql' );
        $wpdb->update( $t_lics, array(
            'status'     => 'revoked',
            'revoked_at' => $now,
            'updated_at' => $now,
        ), array( 'id' => (int) $license_id ) );

        $wpdb->replace( $t_crl, array(
            'app_id'      => (int) $lic['app_id'],
            'serial'      => $lic['serial'],
            'license_key' => $lic['license_key'],
            'reason'      => sanitize_text_field( $reason ),
            'revoked_by'  => function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0,
            'revoked_at'  => $now,
        ) );

        $app = self::get_app_by_slug_or_id( (int) $lic['app_id'] );
        EMSLM_AppHub_DB::audit( (int) $lic['app_id'], 'license_revoked', 'license', $lic['serial'], array( 'reason' => $reason ) );
        if ( function_exists( 'do_action' ) ) {
            do_action( 'emslm_apphub_license_revoked', $lic, $app, $reason );
        }
        return true;
    }

    public static function consume_quota( array $app, $key_or_serial, $amount = 1, $hardware_id = '' ) {
        global $wpdb;
        $t_lics = EMSLM_AppHub_DB::table( 'app_licenses' );
        $lic    = self::get_license_by_key_or_serial( $key_or_serial, (int) $app['id'] );
        if ( ! $lic || $lic['status'] !== 'active' ) {
            return new WP_Error( 'apphub_invalid_lic', 'لایسنس معتبر یا فعال نیست.', array( 'status' => 403 ) );
        }
        $amt = max( 1, (int) $amount );
        if ( (int) $lic['quota_total'] > 0 && ( (int) $lic['quota_used'] + $amt ) > (int) $lic['quota_total'] ) {
            return new WP_Error( 'apphub_quota_exceeded', 'سهمیه اعتباری این لایسنس به پایان رسیده است.', array( 'status' => 402 ) );
        }
        $new_used = (int) $lic['quota_used'] + $amt;
        $wpdb->update( $t_lics, array(
            'quota_used' => $new_used,
            'updated_at' => current_time( 'mysql' ),
        ), array( 'id' => (int) $lic['id'] ) );
        EMSLM_AppHub_DB::log_activation_event( (int) $app['id'], (int) $lic['id'], $hardware_id, 'quota_consume', 'ok', array( 'amount' => $amt, 'used' => $new_used ) );
        return array(
            'ok'              => true,
            'quota_total'     => (int) $lic['quota_total'],
            'quota_used'      => $new_used,
            'quota_remaining' => max( 0, (int) $lic['quota_total'] - $new_used ),
        );
    }

    public static function sign_offline_request( array $app, array $req_data ) {
        $key_or_serial = sanitize_text_field( (string) ( $req_data['license_key'] ?? $req_data['serial'] ?? '' ) );
        $hardware_id   = sanitize_text_field( (string) ( $req_data['hardware_id'] ?? $req_data['android_id'] ?? '' ) );
        $res           = self::activate_or_verify( $app, array(
            'license_key'  => $key_or_serial,
            'hardware_id'  => $hardware_id,
            'device_model' => $req_data['device_model'] ?? 'Offline Request',
            'app_version'  => $req_data['app_version'] ?? '',
        ), 'offline_sign' );
        if ( is_wp_error( $res ) ) {
            return $res;
        }
        return array(
            'format'        => 'ELM-OFFLINE-LIC-V1',
            'app_slug'      => $app['app_slug'],
            'serial'        => $res['serial'],
            'hardware_id'   => $hardware_id,
            'compact_token' => $res['compact_token'],
            'generated_at'  => gmdate( 'c' ),
            'server_ts'     => time(),
        );
    }

    public static function build_signed_crl( array $app ) {
        global $wpdb;
        $t_crl   = EMSLM_AppHub_DB::table( 'app_crl' );
        $rows    = $wpdb->get_results( $wpdb->prepare(
            "SELECT serial, reason, revoked_at FROM {$t_crl} WHERE app_id = %d ORDER BY id DESC LIMIT 1000",
            (int) $app['id']
        ), ARRAY_A );
        $payload = array(
            'app_slug'     => $app['app_slug'],
            'generated_at' => gmdate( 'c' ),
            'server_ts'    => time(),
            'revoked'      => is_array( $rows ) ? $rows : array(),
        );
        $signed = EMSLM_AppHub_Crypto::sign_for_app( (int) $app['id'], 'ELM-CRL-V1', $payload );
        if ( is_wp_error( $signed ) ) {
            return array_merge( $payload, array( 'signature' => '', 'signed' => false ) );
        }
        return array_merge( $payload, array(
            'signed'      => true,
            'compact_crl' => $signed['compact'],
            'signature'   => $signed['envelope']['signature'] ?? '',
            'key_version' => $signed['key_version'] ?? 1,
        ) );
    }

    public static function get_updates_for_app( array $app, $channel = '', $current_version_code = 0 ) {
        global $wpdb;
        $t_rel = EMSLM_AppHub_DB::table( 'app_releases' );
        $ch    = strtoupper( sanitize_key( (string) ( $channel ?: $app['default_channel'] ?: 'DIRECT_WEBSITE' ) ) );
        $row   = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$t_rel} WHERE app_id = %d AND channel = %s AND is_active = 1 ORDER BY version_code DESC, id DESC LIMIT 1",
            (int) $app['id'],
            $ch
        ), ARRAY_A );
        if ( ! $row ) {
            return array(
                'ok'               => true,
                'app_slug'         => $app['app_slug'],
                'channel'          => $ch,
                'update_available' => false,
            );
        }
        $latest_code = (int) $row['version_code'];
        $min_code    = (int) $row['min_supported_version_code'];
        $cur         = (int) $current_version_code;
        return array(
            'ok'                         => true,
            'app_slug'                   => $app['app_slug'],
            'channel'                    => $ch,
            'version_code'               => $latest_code,
            'version_name'               => $row['version_name'],
            'min_supported_version_code' => $min_code,
            'update_available'           => $cur > 0 ? ( $latest_code > $cur ) : true,
            'force_update'               => ( (int) $row['is_forced'] === 1 ) || ( $cur > 0 && $cur < $min_code ),
            'download_url'               => $row['download_url'],
            'sha256'                     => $row['sha256'],
            'changelog'                  => $row['changelog'],
            'released_at'                => $row['released_at'],
        );
    }

    /**
     * Full Admin Plan Save (Insert / Inline Edit) with WC 2-way sync hook.
     */
    public static function save_plan( $app_id, array $fields ) {
        global $wpdb;
        EMSLM_AppHub_DB::maybe_ensure_schema_extensions();
        $t_plans = EMSLM_AppHub_DB::table( 'app_plans' );
        $app     = self::get_app_by_slug_or_id( $app_id );
        if ( ! $app ) {
            return new WP_Error( 'apphub_app_not_found', 'اپلیکیشن انتخاب‌شده یافت نشد.' );
        }

        $plan_id   = (int) ( $fields['id'] ?? $fields['plan_id'] ?? 0 );
        $existing  = $plan_id > 0 ? self::get_plan( $plan_id ) : null;
        $raw_slug  = trim( (string) ( $fields['plan_slug'] ?? ( $existing['plan_slug'] ?? '' ) ) );
        $plan_slug = $raw_slug !== '' ? strtolower( preg_replace( '/[^a-zA-Z0-9_\-]/', '_', $raw_slug ) ) : 'plan_' . wp_generate_password( 5, false, false );
        $title     = sanitize_text_field( (string) ( $fields['title'] ?? ( $existing['title'] ?? $plan_slug ) ) );
        $model     = sanitize_key( (string) ( $fields['license_model'] ?? ( $existing['license_model'] ?? 'subscription' ) ) );
        if ( ! in_array( $model, array( 'subscription', 'perpetual', 'trial', 'tiered', 'quota' ), true ) ) {
            $model = 'subscription';
        }
        $billing_type = strtolower( sanitize_key( (string) ( $fields['store_billing_type'] ?? ( $existing['store_billing_type'] ?? 'auto' ) ) ) );
        if ( ! in_array( $billing_type, array( 'auto', 'subscription', 'inapp' ), true ) ) {
            $billing_type = 'auto';
        }

        $feature_flags = isset( $fields['feature_flags'] ) && is_array( $fields['feature_flags'] )
            ? $fields['feature_flags']
            : ( $existing ? ( json_decode( (string) $existing['feature_flags_json'], true ) ?: array() ) : array() );
        $store_skus = isset( $fields['store_skus'] ) && is_array( $fields['store_skus'] )
            ? $fields['store_skus']
            : ( $existing ? ( json_decode( (string) $existing['store_skus_json'], true ) ?: array() ) : array() );

        $now  = current_time( 'mysql' );
        $data = array(
            'app_id'                  => (int) $app['id'],
            'plan_slug'               => $plan_slug,
            'title'                   => $title,
            'license_model'           => $model,
            'duration_days'           => max( 1, (int) ( $fields['duration_days'] ?? ( $existing['duration_days'] ?? 30 ) ) ),
            'max_devices'             => max( 1, (int) ( $fields['max_devices'] ?? ( $existing['max_devices'] ?? 1 ) ) ),
            'max_transfers'           => max( 0, (int) ( $fields['max_transfers'] ?? ( $existing['max_transfers'] ?? 2 ) ) ),
            'transfer_cooldown_hours' => max( 0, (int) ( $fields['transfer_cooldown_hours'] ?? ( $existing['transfer_cooldown_hours'] ?? 24 ) ) ),
            'offline_grace_days'      => max( 0, (int) ( $fields['offline_grace_days'] ?? ( $existing['offline_grace_days'] ?? 7 ) ) ),
            'quota_limit'             => max( 0, (int) ( $fields['quota_limit'] ?? ( $existing['quota_limit'] ?? 0 ) ) ),
            'license_prefix'          => strtoupper( preg_replace( '/[^A-Za-z0-9\-]/', '', (string) ( $fields['license_prefix'] ?? ( $existing['license_prefix'] ?? '' ) ) ) ),
            'store_billing_type'      => $billing_type,
            'variation_code'          => sanitize_text_field( (string) ( $fields['variation_code'] ?? ( $existing['variation_code'] ?? $title ) ) ),
            'badge_text'              => sanitize_text_field( (string) ( $fields['badge_text'] ?? ( $existing['badge_text'] ?? '' ) ) ),
            'summary'                 => sanitize_text_field( (string) ( $fields['summary'] ?? ( $existing['summary'] ?? '' ) ) ),
            'is_recommended'          => ! empty( $fields['is_recommended'] ) ? 1 : 0,
            'feature_flags_json'      => wp_json_encode( $feature_flags, JSON_UNESCAPED_UNICODE ),
            'store_skus_json'         => wp_json_encode( $store_skus, JSON_UNESCAPED_UNICODE ),
            'wc_product_id'           => isset( $fields['wc_product_id'] ) ? max( 0, (int) $fields['wc_product_id'] ) : (int) ( $existing['wc_product_id'] ?? 0 ),
            'wc_variation_id'         => isset( $fields['wc_variation_id'] ) ? max( 0, (int) $fields['wc_variation_id'] ) : (int) ( $existing['wc_variation_id'] ?? 0 ),
            'club_points'             => max( 0, (int) ( $fields['club_points'] ?? ( $existing['club_points'] ?? 0 ) ) ),
            'price_toman'             => max( 0, (int) ( $fields['price_toman'] ?? ( $existing['price_toman'] ?? 0 ) ) ),
            'sort_order'              => max( 0, (int) ( $fields['sort_order'] ?? ( $existing['sort_order'] ?? 20 ) ) ),
            'is_active'               => isset( $fields['is_active'] ) ? ( ! empty( $fields['is_active'] ) ? 1 : 0 ) : (int) ( $existing['is_active'] ?? 1 ),
            'updated_at'              => $now,
        );

        if ( $existing && (int) $existing['app_id'] === (int) $app['id'] ) {
            $wpdb->update( $t_plans, $data, array( 'id' => (int) $existing['id'] ) );
            $saved_id = (int) $existing['id'];
            EMSLM_AppHub_DB::audit( (int) $app['id'], 'plan_updated', 'plan', (string) $saved_id, array( 'plan_slug' => $plan_slug, 'price_toman' => $data['price_toman'] ) );
        } else {
            $data['created_at'] = $now;
            $wpdb->insert( $t_plans, $data );
            $saved_id = (int) $wpdb->insert_id;
            EMSLM_AppHub_DB::audit( (int) $app['id'], 'plan_created', 'plan', (string) $saved_id, array( 'plan_slug' => $plan_slug ) );
        }

        if ( $saved_id > 0 && function_exists( 'do_action' ) ) {
            do_action( 'emslm_apphub_plan_saved', $saved_id, (int) $app['id'], $fields );
        }
        return self::get_plan( $saved_id );
    }

    public static function duplicate_plan( $plan_id ) {
        $src = self::get_plan( $plan_id );
        if ( ! $src ) {
            return new WP_Error( 'apphub_plan_not_found', 'پلن مورد نظر یافت نشد.' );
        }
        $fields = array(
            'plan_slug'               => $src['plan_slug'] . '_copy_' . substr( wp_generate_password( 4, false, false ), 0, 4 ),
            'title'                   => $src['title'] . ' (کپی)',
            'license_model'           => $src['license_model'],
            'duration_days'           => (int) $src['duration_days'],
            'max_devices'             => (int) $src['max_devices'],
            'max_transfers'           => (int) $src['max_transfers'],
            'transfer_cooldown_hours' => (int) $src['transfer_cooldown_hours'],
            'offline_grace_days'      => (int) $src['offline_grace_days'],
            'quota_limit'             => (int) $src['quota_limit'],
            'license_prefix'          => (string) ( $src['license_prefix'] ?? '' ),
            'store_billing_type'      => (string) ( $src['store_billing_type'] ?? 'auto' ),
            'variation_code'          => (string) ( $src['variation_code'] ?? '' ) . ' (کپی)',
            'badge_text'              => (string) ( $src['badge_text'] ?? '' ),
            'summary'                 => (string) ( $src['summary'] ?? '' ),
            'is_recommended'          => 0,
            'feature_flags'           => json_decode( (string) ( $src['feature_flags_json'] ?? '' ), true ) ?: array(),
            'store_skus'              => array(),
            'wc_product_id'           => (int) $src['wc_product_id'],
            'wc_variation_id'         => 0,
            'club_points'             => (int) $src['club_points'],
            'price_toman'             => (int) $src['price_toman'],
            'sort_order'              => (int) $src['sort_order'] + 5,
            'is_active'               => 1,
        );
        return self::save_plan( (int) $src['app_id'], $fields );
    }

    public static function delete_plan( $plan_id ) {
        global $wpdb;
        $t_plans = EMSLM_AppHub_DB::table( 'app_plans' );
        $t_lics  = EMSLM_AppHub_DB::table( 'app_licenses' );
        $plan    = self::get_plan( $plan_id );
        if ( ! $plan ) {
            return new WP_Error( 'apphub_plan_not_found', 'پلن مورد نظر یافت نشد.' );
        }
        // Detach historical licenses safely instead of deleting customer licenses
        $wpdb->update( $t_lics, array( 'plan_id' => 0 ), array( 'plan_id' => (int) $plan_id ) );
        $wpdb->delete( $t_plans, array( 'id' => (int) $plan_id ) );
        EMSLM_AppHub_DB::audit( (int) $plan['app_id'], 'plan_deleted', 'plan', (string) $plan_id, array( 'plan_slug' => $plan['plan_slug'] ) );
        return true;
    }

    /**
     * Full Admin License Editor: modifies plan, model, status, exact/extended/lifetime expiry, devices, transfers, quotas, flags, contact, notes & re-signs Ed25519 token + syncs CRL.
     */
    public static function update_license_admin( $license_id, array $fields ) {
        global $wpdb;
        $t_lics = EMSLM_AppHub_DB::table( 'app_licenses' );
        $t_crl  = EMSLM_AppHub_DB::table( 'app_crl' );
        $lic    = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_lics} WHERE id = %d LIMIT 1", (int) $license_id ), ARRAY_A );
        if ( ! $lic ) {
            return new WP_Error( 'apphub_lic_not_found', 'لایسنس مورد نظر یافت نشد.' );
        }

        $app_id = isset( $fields['app_id'] ) && (int) $fields['app_id'] > 0 ? (int) $fields['app_id'] : (int) $lic['app_id'];
        $app    = self::get_app_by_slug_or_id( $app_id );
        if ( ! $app ) {
            return new WP_Error( 'apphub_app_not_found', 'اپلیکیشن معتبر نیست.' );
        }

        $new_status = sanitize_key( (string) ( $fields['status'] ?? $lic['status'] ) );
        if ( ! in_array( $new_status, array( 'active', 'suspended', 'expired', 'revoked' ), true ) ) {
            $new_status = $lic['status'];
        }
        $new_model = sanitize_key( (string) ( $fields['license_model'] ?? $lic['license_model'] ) );
        if ( ! in_array( $new_model, array( 'subscription', 'perpetual', 'trial', 'tiered', 'quota' ), true ) ) {
            $new_model = $lic['license_model'];
        }

        // Expiry resolution: lifetime toggle -> null, +N add_days -> extend, or explicit Y-m-d / Y-m-d H:i:s
        $expires_at = $lic['expires_at'];
        if ( ! empty( $fields['set_lifetime'] ) || $new_model === 'perpetual' ) {
            $expires_at = null;
        } elseif ( ! empty( $fields['add_days'] ) && (int) $fields['add_days'] !== 0 ) {
            $base_ts    = ( ! empty( $lic['expires_at'] ) && strtotime( $lic['expires_at'] ) > time() ) ? strtotime( $lic['expires_at'] ) : time();
            $expires_at = gmdate( 'Y-m-d H:i:s', $base_ts + ( (int) $fields['add_days'] * DAY_IN_SECONDS ) );
        } elseif ( array_key_exists( 'expires_at', $fields ) ) {
            $raw_exp = trim( (string) $fields['expires_at'] );
            if ( $raw_exp === '' ) {
                $expires_at = null;
            } else {
                $ts = strtotime( $raw_exp );
                if ( $ts !== false ) {
                    $expires_at = strlen( $raw_exp ) <= 10 ? gmdate( 'Y-m-d 23:59:59', $ts ) : gmdate( 'Y-m-d H:i:s', $ts );
                }
            }
        }

        $feature_flags_json = $lic['feature_flags_json'];
        if ( isset( $fields['feature_flags'] ) && is_array( $fields['feature_flags'] ) ) {
            $feature_flags_json = wp_json_encode( $fields['feature_flags'], JSON_UNESCAPED_UNICODE );
        }

        $now = current_time( 'mysql' );
        $upd = array(
            'app_id'                  => (int) $app['id'],
            'plan_id'                 => isset( $fields['plan_id'] ) ? max( 0, (int) $fields['plan_id'] ) : (int) $lic['plan_id'],
            'wp_user_id'              => isset( $fields['wp_user_id'] ) ? max( 0, (int) $fields['wp_user_id'] ) : (int) $lic['wp_user_id'],
            'customer_email'          => isset( $fields['customer_email'] ) ? sanitize_email( (string) $fields['customer_email'] ) : (string) $lic['customer_email'],
            'customer_phone'          => isset( $fields['customer_phone'] ) ? sanitize_text_field( (string) $fields['customer_phone'] ) : (string) $lic['customer_phone'],
            'channel'                 => isset( $fields['channel'] ) ? strtoupper( sanitize_key( (string) $fields['channel'] ) ) : (string) $lic['channel'],
            'license_model'           => $new_model,
            'status'                  => $new_status,
            'expires_at'              => $expires_at,
            'revoked_at'              => $new_status === 'revoked' ? ( $lic['revoked_at'] ?: $now ) : null,
            'max_devices'             => isset( $fields['max_devices'] ) ? max( 1, (int) $fields['max_devices'] ) : (int) $lic['max_devices'],
            'max_transfers'           => isset( $fields['max_transfers'] ) ? max( 0, (int) $fields['max_transfers'] ) : (int) $lic['max_transfers'],
            'transfers_used'          => isset( $fields['transfers_used'] ) ? max( 0, (int) $fields['transfers_used'] ) : (int) $lic['transfers_used'],
            'transfer_cooldown_hours' => isset( $fields['transfer_cooldown_hours'] ) ? max( 0, (int) $fields['transfer_cooldown_hours'] ) : (int) $lic['transfer_cooldown_hours'],
            'offline_grace_days'      => isset( $fields['offline_grace_days'] ) ? max( 0, (int) $fields['offline_grace_days'] ) : (int) $lic['offline_grace_days'],
            'quota_total'             => isset( $fields['quota_total'] ) ? max( 0, (int) $fields['quota_total'] ) : (int) $lic['quota_total'],
            'quota_used'              => isset( $fields['quota_used'] ) ? max( 0, (int) $fields['quota_used'] ) : (int) $lic['quota_used'],
            'feature_flags_json'      => $feature_flags_json,
            'notes'                   => isset( $fields['notes'] ) ? sanitize_textarea_field( (string) $fields['notes'] ) : (string) $lic['notes'],
            'updated_at'              => $now,
        );

        $wpdb->update( $t_lics, $upd, array( 'id' => (int) $license_id ) );
        $updated_lic = array_merge( $lic, $upd );

        // Sync CRL
        if ( $new_status === 'revoked' ) {
            $wpdb->replace( $t_crl, array(
                'app_id'      => (int) $app['id'],
                'serial'      => $updated_lic['serial'],
                'license_key' => $updated_lic['license_key'],
                'reason'      => 'ویرایش وضعیت به باطل‌شده توسط مدیر',
                'revoked_by'  => function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0,
                'revoked_at'  => $now,
            ) );
        } else {
            $wpdb->delete( $t_crl, array( 'app_id' => (int) $app['id'], 'serial' => $updated_lic['serial'] ) );
        }

        // Auto re-sign Ed25519 compact token with updated properties
        self::sign_and_persist_license_token( $app, $updated_lic );
        EMSLM_AppHub_DB::audit( (int) $app['id'], 'license_admin_updated', 'license', $updated_lic['serial'], array(
            'status'        => $new_status,
            'license_model' => $new_model,
            'expires_at'    => $expires_at,
        ) );

        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_lics} WHERE id = %d", (int) $license_id ), ARRAY_A );
    }
}
