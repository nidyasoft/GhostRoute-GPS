<?php
/**
 * Non-Destructive Legacy wp_elm_* Migration Wizard for EMSLM AppHub.
 * Imports legacy ELM apps & licenses (strictly EXCLUDING `epic-managing-system`) without deleting legacy tables.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class EMSLM_AppHub_Migration {

    public static function scan_legacy_elm() {
        global $wpdb;
        $t_apps = $wpdb->prefix . 'elm_apps';
        $t_lics = $wpdb->prefix . 'elm_licenses';

        $has_apps = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t_apps ) ) === $t_apps;
        $has_lics = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t_lics ) ) === $t_lics;

        if ( ! $has_apps && ! $has_lics ) {
            return array( 'available' => false, 'apps' => array(), 'license_count' => 0 );
        }

        $apps = array();
        if ( $has_apps ) {
            $rows = $wpdb->get_results( "SELECT * FROM {$t_apps} WHERE app_slug != 'epic-managing-system' ORDER BY id ASC", ARRAY_A );
            $apps = is_array( $rows ) ? $rows : array();
        }
        $lic_count = 0;
        if ( $has_lics ) {
            $lic_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t_lics}" );
        }

        return array(
            'available'     => true,
            'apps'          => $apps,
            'license_count' => $lic_count,
        );
    }

    public static function run_import( $only_app_slug = '' ) {
        global $wpdb;
        $scan = self::scan_legacy_elm();
        if ( ! $scan['available'] ) {
            return new WP_Error( 'apphub_no_legacy', 'جداول قدیمی wp_elm_* در پایگاه‌داده یافت نشد.' );
        }

        $t_legacy_apps = $wpdb->prefix . 'elm_apps';
        $t_legacy_lics = $wpdb->prefix . 'elm_licenses';
        $t_apps        = EMSLM_AppHub_DB::table( 'apps' );
        $t_lics        = EMSLM_AppHub_DB::table( 'app_licenses' );

        $imported_apps = 0;
        $imported_lics = 0;
        $now           = current_time( 'mysql' );
        $app_map       = array();

        foreach ( $scan['apps'] as $la ) {
            $slug = sanitize_title( (string) ( $la['app_slug'] ?? '' ) );
            if ( $slug === '' || $slug === 'epic-managing-system' ) {
                continue;
            }
            if ( $only_app_slug !== '' && $only_app_slug !== $slug ) {
                continue;
            }
            $existing_app = EMSLM_AppHub_Engine::get_app_by_slug_or_id( $slug );
            if ( ! $existing_app ) {
                $wpdb->insert( $t_apps, array(
                    'app_slug'             => $slug,
                    'app_name'             => sanitize_text_field( (string) ( $la['app_name'] ?? $slug ) ),
                    'package_name'         => sanitize_text_field( (string) ( $la['package_name'] ?? '' ) ),
                    'description'          => 'ایمپورت غیرتخریبی از جدول قدیمی wp_elm_apps',
                    'default_channel'      => 'DIRECT_WEBSITE',
                    'api_base_url'         => home_url(),
                    'token_prefix'         => 'ELM-V1',
                    'channels_config_json' => wp_json_encode( array( 'DIRECT_WEBSITE' => array( 'enabled' => true ) ) ),
                    'security_config_json' => wp_json_encode( array( 'rate_limit_per_min' => 60, 'require_signed_response' => true ) ),
                    'status'               => 'active',
                    'created_at'           => $now,
                    'updated_at'           => $now,
                ) );
                $new_app_id = (int) $wpdb->insert_id;
                $imported_apps++;
                if ( ! empty( $la['public_key'] ) ) {
                    $norm = EMSLM_AppHub_Crypto::normalize_public_key( $la['public_key'] );
                    if ( ! is_wp_error( $norm ) ) {
                        EMSLM_AppHub_Crypto::store_new_keypair( $new_app_id, array(
                            'public_hex'  => $norm['public_hex'],
                            'public_b64'  => $norm['public_b64'],
                            'private_b64' => '',
                        ), 'کلید عمومی مهاجرت‌یافته ELM', 'legacy_elm_import' );
                    }
                }
            } else {
                $new_app_id = (int) $existing_app['id'];
            }
            $app_map[ (int) $la['id'] ] = $new_app_id;
        }

        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t_legacy_lics ) ) === $t_legacy_lics ) {
            $rows = $wpdb->get_results( "SELECT * FROM {$t_legacy_lics} ORDER BY id ASC LIMIT 5000", ARRAY_A );
            foreach ( (array) $rows as $ll ) {
                $legacy_app_id = (int) ( $ll['app_id'] ?? 0 );
                if ( ! isset( $app_map[ $legacy_app_id ] ) ) {
                    continue;
                }
                $lkey = trim( (string) ( $ll['license_key'] ?? '' ) );
                if ( $lkey === '' ) {
                    continue;
                }
                $already = $wpdb->get_var( $wpdb->prepare(
                    "SELECT id FROM {$t_lics} WHERE legacy_elm_id = %d OR license_key = %s LIMIT 1",
                    (int) $ll['id'],
                    $lkey
                ) );
                if ( $already ) {
                    continue;
                }
                $serial = ! empty( $ll['serial'] ) ? $ll['serial'] : EMSLM_AppHub_Crypto::random_code( 'ELM', 3, 4 );
                $wpdb->insert( $t_lics, array(
                    'app_id'        => $app_map[ $legacy_app_id ],
                    'plan_id'       => 0,
                    'serial'        => $serial,
                    'license_key'   => $lkey,
                    'wp_user_id'    => (int) ( $ll['user_id'] ?? 0 ),
                    'order_id'      => (int) ( $ll['order_id'] ?? 0 ),
                    'channel'       => 'DIRECT_WEBSITE',
                    'license_model' => ! empty( $ll['expires_at'] ) ? 'subscription' : 'perpetual',
                    'status'        => sanitize_key( (string) ( $ll['status'] ?? 'active' ) ),
                    'max_devices'   => max( 1, (int) ( $ll['max_activations'] ?? 1 ) ),
                    'legacy_elm_id' => (int) $ll['id'],
                    'notes'         => 'ایمپورت‌شده از wp_elm_licenses',
                    'issued_at'     => $ll['created_at'] ?? $now,
                    'expires_at'    => ! empty( $ll['expires_at'] ) ? $ll['expires_at'] : null,
                    'updated_at'    => $now,
                ) );
                if ( $wpdb->insert_id ) {
                    $imported_lics++;
                }
            }
        }

        EMSLM_AppHub_DB::audit( 0, 'legacy_elm_imported', 'migration', 'wp_elm', array(
            'apps'     => $imported_apps,
            'licenses' => $imported_lics,
        ) );

        return array( 'apps' => $imported_apps, 'licenses' => $imported_lics );
    }
}
