<?php
/**
 * Isolated Database Layer for EMSLM AppHub (wp_emslm_apphub_* dedicated tables).
 * Strictly additive schema via dbDelta — ZERO impact on Epic Managing System tables.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class EMSLM_AppHub_DB {

    const DB_VERSION = '1.1.0';

    public static function table( $short ) {
        global $wpdb;
        return $wpdb->prefix . 'emslm_apphub_' . $short;
    }

    public static function all_tables() {
        return array(
            'apps',
            'app_keys',
            'app_plans',
            'app_licenses',
            'app_devices',
            'app_store_receipts',
            'app_releases',
            'app_crl',
            'app_activations_log',
            'app_audit',
            'app_backups',
        );
    }

    public static function maybe_install() {
        $installed = (string) get_option( 'emslm_apphub_db_version', '' );
        if ( $installed !== self::DB_VERSION ) {
            self::install_or_upgrade();
        } else {
            self::maybe_ensure_schema_extensions();
            if ( get_option( 'emslm_apphub_ghost_sku_v2_done', '' ) !== '1' ) {
                self::consolidate_ghostroute_exact_skus( false );
            }
        }
    }

    public static function maybe_ensure_schema_extensions() {
        global $wpdb;
        $t_plans = self::table( 'app_plans' );
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t_plans ) ) !== $t_plans ) {
            return;
        }
        $cols = $wpdb->get_col( "SHOW COLUMNS FROM {$t_plans}", 0 );
        if ( ! is_array( $cols ) ) {
            return;
        }
        $add = array(
            'license_prefix'     => "ALTER TABLE {$t_plans} ADD COLUMN license_prefix VARCHAR(40) NOT NULL DEFAULT '' AFTER quota_limit",
            'store_billing_type' => "ALTER TABLE {$t_plans} ADD COLUMN store_billing_type VARCHAR(20) NOT NULL DEFAULT 'auto' AFTER license_prefix",
            'variation_code'     => "ALTER TABLE {$t_plans} ADD COLUMN variation_code VARCHAR(80) NOT NULL DEFAULT '' AFTER store_billing_type",
            'badge_text'         => "ALTER TABLE {$t_plans} ADD COLUMN badge_text VARCHAR(80) NOT NULL DEFAULT '' AFTER variation_code",
            'summary'            => "ALTER TABLE {$t_plans} ADD COLUMN summary VARCHAR(255) NOT NULL DEFAULT '' AFTER badge_text",
            'is_recommended'     => "ALTER TABLE {$t_plans} ADD COLUMN is_recommended TINYINT(1) NOT NULL DEFAULT 0 AFTER summary",
        );
        foreach ( $add as $col_name => $ddl ) {
            if ( ! in_array( $col_name, $cols, true ) ) {
                $wpdb->query( $ddl );
            }
        }
    }

    public static function install_or_upgrade() {
        global $wpdb;
        if ( file_exists( ABSPATH . 'wp-admin/includes/upgrade.php' ) ) {
            require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        }
        $charset = $wpdb->get_charset_collate();

        $t_apps     = self::table( 'apps' );
        $t_keys     = self::table( 'app_keys' );
        $t_plans    = self::table( 'app_plans' );
        $t_lics     = self::table( 'app_licenses' );
        $t_devs     = self::table( 'app_devices' );
        $t_receipts = self::table( 'app_store_receipts' );
        $t_rel      = self::table( 'app_releases' );
        $t_crl      = self::table( 'app_crl' );
        $t_log      = self::table( 'app_activations_log' );
        $t_audit    = self::table( 'app_audit' );
        $t_backups  = self::table( 'app_backups' );

        $sql = array();

        $sql[] = "CREATE TABLE {$t_apps} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            app_slug VARCHAR(100) NOT NULL,
            app_name VARCHAR(191) NOT NULL,
            package_name VARCHAR(191) NOT NULL DEFAULT '',
            description TEXT NULL,
            default_channel VARCHAR(40) NOT NULL DEFAULT 'DIRECT_WEBSITE',
            api_base_url VARCHAR(255) NOT NULL DEFAULT '',
            token_prefix VARCHAR(30) NOT NULL DEFAULT 'ELM-V1',
            active_key_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            channels_config_json LONGTEXT NULL,
            security_config_json LONGTEXT NULL,
            manifest_raw LONGTEXT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY app_slug (app_slug),
            KEY status (status)
        ) {$charset};";

        $sql[] = "CREATE TABLE {$t_keys} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            app_id BIGINT UNSIGNED NOT NULL,
            key_version INT UNSIGNED NOT NULL DEFAULT 1,
            label VARCHAR(191) NOT NULL DEFAULT 'کلید اصلی Ed25519',
            public_key_b64 VARCHAR(128) NOT NULL DEFAULT '',
            public_key_hex VARCHAR(128) NOT NULL DEFAULT '',
            private_key_enc TEXT NOT NULL,
            source VARCHAR(40) NOT NULL DEFAULT 'generated',
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL,
            rotated_at DATETIME NULL,
            PRIMARY KEY  (id),
            KEY app_id (app_id),
            KEY is_active (is_active)
        ) {$charset};";

        $sql[] = "CREATE TABLE {$t_plans} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            app_id BIGINT UNSIGNED NOT NULL,
            plan_slug VARCHAR(100) NOT NULL,
            title VARCHAR(191) NOT NULL,
            license_model VARCHAR(30) NOT NULL DEFAULT 'subscription',
            duration_days INT UNSIGNED NOT NULL DEFAULT 30,
            max_devices INT UNSIGNED NOT NULL DEFAULT 1,
            max_transfers INT UNSIGNED NOT NULL DEFAULT 2,
            transfer_cooldown_hours INT UNSIGNED NOT NULL DEFAULT 24,
            offline_grace_days INT UNSIGNED NOT NULL DEFAULT 7,
            quota_limit INT UNSIGNED NOT NULL DEFAULT 0,
            license_prefix VARCHAR(40) NOT NULL DEFAULT '',
            store_billing_type VARCHAR(20) NOT NULL DEFAULT 'auto',
            variation_code VARCHAR(80) NOT NULL DEFAULT '',
            badge_text VARCHAR(80) NOT NULL DEFAULT '',
            summary VARCHAR(255) NOT NULL DEFAULT '',
            is_recommended TINYINT(1) NOT NULL DEFAULT 0,
            feature_flags_json LONGTEXT NULL,
            store_skus_json LONGTEXT NULL,
            wc_product_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            wc_variation_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            club_points INT UNSIGNED NOT NULL DEFAULT 0,
            price_toman BIGINT UNSIGNED NOT NULL DEFAULT 0,
            sort_order INT UNSIGNED NOT NULL DEFAULT 10,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            KEY app_id (app_id),
            KEY plan_slug (plan_slug),
            KEY wc_product_id (wc_product_id)
        ) {$charset};";

        $sql[] = "CREATE TABLE {$t_lics} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            app_id BIGINT UNSIGNED NOT NULL,
            plan_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            serial VARCHAR(80) NOT NULL,
            license_key VARCHAR(80) NOT NULL,
            wp_user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            customer_email VARCHAR(191) NOT NULL DEFAULT '',
            customer_phone VARCHAR(60) NOT NULL DEFAULT '',
            order_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            subscription_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            channel VARCHAR(40) NOT NULL DEFAULT 'DIRECT_WEBSITE',
            license_model VARCHAR(30) NOT NULL DEFAULT 'subscription',
            status VARCHAR(30) NOT NULL DEFAULT 'active',
            quota_total INT UNSIGNED NOT NULL DEFAULT 0,
            quota_used INT UNSIGNED NOT NULL DEFAULT 0,
            transfers_used INT UNSIGNED NOT NULL DEFAULT 0,
            max_transfers INT UNSIGNED NOT NULL DEFAULT 2,
            transfer_cooldown_hours INT UNSIGNED NOT NULL DEFAULT 24,
            last_transfer_at DATETIME NULL,
            max_devices INT UNSIGNED NOT NULL DEFAULT 1,
            offline_grace_days INT UNSIGNED NOT NULL DEFAULT 7,
            feature_flags_json LONGTEXT NULL,
            compact_token LONGTEXT NULL,
            envelope_json LONGTEXT NULL,
            key_version INT UNSIGNED NOT NULL DEFAULT 1,
            legacy_elm_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            notes TEXT NULL,
            issued_at DATETIME NOT NULL,
            activated_at DATETIME NULL,
            expires_at DATETIME NULL,
            revoked_at DATETIME NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY serial (serial),
            UNIQUE KEY license_key (license_key),
            KEY app_id (app_id),
            KEY wp_user_id (wp_user_id),
            KEY order_id (order_id),
            KEY status (status)
        ) {$charset};";

        $sql[] = "CREATE TABLE {$t_devs} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            license_id BIGINT UNSIGNED NOT NULL,
            app_id BIGINT UNSIGNED NOT NULL,
            device_hash VARCHAR(128) NOT NULL,
            hardware_id VARCHAR(191) NOT NULL DEFAULT '',
            device_model VARCHAR(191) NOT NULL DEFAULT '',
            os_version VARCHAR(80) NOT NULL DEFAULT '',
            app_version VARCHAR(60) NOT NULL DEFAULT '',
            channel VARCHAR(40) NOT NULL DEFAULT 'DIRECT_WEBSITE',
            status VARCHAR(30) NOT NULL DEFAULT 'active',
            client_clock_hwm BIGINT UNSIGNED NOT NULL DEFAULT 0,
            last_server_ts BIGINT UNSIGNED NOT NULL DEFAULT 0,
            mismatch_count INT UNSIGNED NOT NULL DEFAULT 0,
            first_seen_at DATETIME NOT NULL,
            last_heartbeat_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY lic_dev (license_id, device_hash),
            KEY app_id (app_id),
            KEY status (status)
        ) {$charset};";

        $sql[] = "CREATE TABLE {$t_receipts} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            app_id BIGINT UNSIGNED NOT NULL,
            store_type VARCHAR(40) NOT NULL DEFAULT 'CAFE_BAZAAR',
            sku VARCHAR(120) NOT NULL,
            package_name VARCHAR(191) NOT NULL DEFAULT '',
            purchase_token_hash VARCHAR(128) NOT NULL,
            purchase_token_masked VARCHAR(120) NOT NULL DEFAULT '',
            order_id_store VARCHAR(120) NOT NULL DEFAULT '',
            purchase_state INT NOT NULL DEFAULT 0,
            consumption_state INT NOT NULL DEFAULT 0,
            verified_via VARCHAR(40) NOT NULL DEFAULT 'bazaar_api',
            license_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            wp_user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            api_response_json LONGTEXT NULL,
            verified_at DATETIME NOT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY store_token (store_type, purchase_token_hash),
            KEY app_id (app_id),
            KEY license_id (license_id)
        ) {$charset};";

        $sql[] = "CREATE TABLE {$t_rel} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            app_id BIGINT UNSIGNED NOT NULL,
            channel VARCHAR(40) NOT NULL DEFAULT 'DIRECT_WEBSITE',
            version_code INT UNSIGNED NOT NULL DEFAULT 1,
            version_name VARCHAR(60) NOT NULL,
            min_supported_version_code INT UNSIGNED NOT NULL DEFAULT 1,
            is_forced TINYINT(1) NOT NULL DEFAULT 0,
            download_url VARCHAR(500) NOT NULL DEFAULT '',
            sha256 VARCHAR(128) NOT NULL DEFAULT '',
            changelog LONGTEXT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            released_at DATETIME NOT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            KEY app_channel (app_id, channel)
        ) {$charset};";

        $sql[] = "CREATE TABLE {$t_crl} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            app_id BIGINT UNSIGNED NOT NULL,
            serial VARCHAR(80) NOT NULL,
            license_key VARCHAR(80) NOT NULL DEFAULT '',
            reason VARCHAR(255) NOT NULL DEFAULT '',
            revoked_by BIGINT UNSIGNED NOT NULL DEFAULT 0,
            revoked_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY app_serial (app_id, serial),
            KEY app_id (app_id)
        ) {$charset};";

        $sql[] = "CREATE TABLE {$t_log} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            app_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            license_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            device_hash VARCHAR(128) NOT NULL DEFAULT '',
            event_type VARCHAR(50) NOT NULL,
            ip_address VARCHAR(80) NOT NULL DEFAULT '',
            status VARCHAR(30) NOT NULL DEFAULT 'ok',
            detail_json LONGTEXT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            KEY app_event (app_id, event_type),
            KEY license_id (license_id),
            KEY created_at (created_at)
        ) {$charset};";

        $sql[] = "CREATE TABLE {$t_audit} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            app_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            actor_user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            action VARCHAR(80) NOT NULL,
            target_type VARCHAR(50) NOT NULL DEFAULT '',
            target_id VARCHAR(100) NOT NULL DEFAULT '',
            detail_json LONGTEXT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            KEY app_id (app_id),
            KEY action (action),
            KEY created_at (created_at)
        ) {$charset};";

        $sql[] = "CREATE TABLE {$t_backups} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            label VARCHAR(191) NOT NULL,
            filename VARCHAR(255) NOT NULL,
            is_encrypted TINYINT(1) NOT NULL DEFAULT 1,
            size_bytes BIGINT UNSIGNED NOT NULL DEFAULT 0,
            sha256 VARCHAR(128) NOT NULL DEFAULT '',
            table_counts_json LONGTEXT NULL,
            created_by BIGINT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            PRIMARY KEY  (id)
        ) {$charset};";

        if ( function_exists( 'dbDelta' ) ) {
            foreach ( $sql as $q ) {
                dbDelta( $q );
            }
        }

        self::maybe_ensure_schema_extensions();
        update_option( 'emslm_apphub_db_version', self::DB_VERSION, false );
        self::seed_ghostroute_gps_profile();
        self::consolidate_ghostroute_exact_skus( false );
    }

    /**
     * Returns canonical 4-plan matrix for Epic Ghost GPS (matching CafeBazaar exact SKUs).
     */
    public static function get_ghostroute_canonical_plans() {
        return array(
            array(
                'plan_slug'               => 'epic_ghost_sub_1m',
                'legacy_slugs'            => array( 'trial-3d', 'pro-monthly', 'ghost-monthly-1m', 'monthly-1m' ),
                'title'                   => 'اشتراک حرفه‌ای ۱ ماهه',
                'license_model'           => 'subscription',
                'store_billing_type'      => 'subscription',
                'license_prefix'          => 'EGG-1M',
                'variation_code'          => 'اشتراک ۱ ماهه',
                'badge_text'              => 'اقتصادی',
                'summary'                 => 'دسترسی کامل به امکانات شبیه‌ساز حرفه‌ای برای یک ماه',
                'is_recommended'          => 0,
                'duration_days'           => 30,
                'max_devices'             => 1,
                'max_transfers'           => 2,
                'transfer_cooldown_hours' => 24,
                'offline_grace_days'      => 7,
                'quota_limit'             => 0,
                'feature_flags'           => array( 'mock_gps' => true, 'gpx_route' => true, 'stealth_mode' => true, 'anti_detect' => true ),
                'skus'                    => array( 'CAFE_BAZAAR' => 'epic_ghost_sub_1m' ),
                'club_points'             => 50,
                'price_toman'             => 190000,
                'sort_order'              => 10,
            ),
            array(
                'plan_slug'               => 'epic_ghost_sub_3m',
                'legacy_slugs'            => array( 'ghost-quarterly-3m', 'pro-quarterly', 'quarterly-3m' ),
                'title'                   => 'اشتراک حرفه‌ای ۳ ماهه',
                'license_model'           => 'subscription',
                'store_billing_type'      => 'subscription',
                'license_prefix'          => 'EGG-3M',
                'variation_code'          => 'اشتراک ۳ ماهه',
                'badge_text'              => 'پیشنهادی',
                'summary'                 => 'به‌صرفه‌ترین انتخاب برای پروژه‌های تست و شبیه‌سازی میان‌مدت',
                'is_recommended'          => 1,
                'duration_days'           => 90,
                'max_devices'             => 1,
                'max_transfers'           => 3,
                'transfer_cooldown_hours' => 24,
                'offline_grace_days'      => 10,
                'quota_limit'             => 0,
                'feature_flags'           => array( 'mock_gps' => true, 'gpx_route' => true, 'stealth_mode' => true, 'anti_detect' => true, 'joystick_pro' => true ),
                'skus'                    => array( 'CAFE_BAZAAR' => 'epic_ghost_sub_3m' ),
                'club_points'             => 150,
                'price_toman'             => 490000,
                'sort_order'              => 20,
            ),
            array(
                'plan_slug'               => 'epic_ghost_sub_1y',
                'legacy_slugs'            => array( 'pro-yearly', 'ghost-yearly-1y', 'yearly-1y' ),
                'title'                   => 'اشتراک حرفه‌ای ۱ ساله',
                'license_model'           => 'subscription',
                'store_billing_type'      => 'subscription',
                'license_prefix'          => 'EGG-1Y',
                'variation_code'          => 'اشتراک ۱ ساله',
                'badge_text'              => '۲ دستگاه هم‌زمان',
                'summary'                 => 'پوشش یک‌ساله با امکان استفاده هم‌زمان روی ۲ دستگاه و اولویت پشتیبانی',
                'is_recommended'          => 0,
                'duration_days'           => 365,
                'max_devices'             => 2,
                'max_transfers'           => 4,
                'transfer_cooldown_hours' => 12,
                'offline_grace_days'      => 14,
                'quota_limit'             => 0,
                'feature_flags'           => array( 'mock_gps' => true, 'gpx_route' => true, 'stealth_mode' => true, 'anti_detect' => true, 'joystick_pro' => true ),
                'skus'                    => array( 'CAFE_BAZAAR' => 'epic_ghost_sub_1y' ),
                'club_points'             => 400,
                'price_toman'             => 1290000,
                'sort_order'              => 30,
            ),
            array(
                'plan_slug'               => 'epic_ghost_pro_lifetime',
                'legacy_slugs'            => array( 'vip-lifetime', 'ghost-vip-lifetime', 'pro-lifetime' ),
                'title'                   => 'نسخه دائمی Pro (مادام‌العمر)',
                'license_model'           => 'perpetual',
                'store_billing_type'      => 'inapp',
                'license_prefix'          => 'EGG-PRO',
                'variation_code'          => 'نسخه دائمی Pro (مادام‌العمر)',
                'badge_text'              => 'دائمی VIP',
                'summary'                 => 'خرید غیرمصرفی دائمی (پرداخت یک‌بار برای همیشه بدون نیاز به تمدید)',
                'is_recommended'          => 0,
                'duration_days'           => 36500,
                'max_devices'             => 3,
                'max_transfers'           => 6,
                'transfer_cooldown_hours' => 12,
                'offline_grace_days'      => 30,
                'quota_limit'             => 0,
                'feature_flags'           => array( 'mock_gps' => true, 'gpx_route' => true, 'stealth_mode' => true, 'anti_detect' => true, 'joystick_pro' => true, 'vip_support' => true ),
                'skus'                    => array( 'CAFE_BAZAAR' => 'epic_ghost_pro_lifetime' ),
                'club_points'             => 1000,
                'price_toman'             => 2900000,
                'sort_order'              => 40,
            ),
        );
    }

    /**
     * Non-destructive idempotent seed for Epic Ghost GPS (compatible with GhostRoute-GPS .env & CafeBazaar exact 4 SKUs).
     */
    public static function seed_ghostroute_gps_profile() {
        global $wpdb;
        $t_apps  = self::table( 'apps' );
        $t_keys  = self::table( 'app_keys' );
        $t_plans = self::table( 'app_plans' );

        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t_apps ) ) !== $t_apps ) {
            return;
        }

        $exists = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_apps} WHERE app_slug = %s LIMIT 1", 'epic-ghost-gps' ), ARRAY_A );
        $now    = current_time( 'mysql' );
        $pubHex = 'f2de472428e9378c6fa0b9936ab235e2f93bc919ecdcd8ed8ac2c0f0a1edfffb';
        $pubBin = @hex2bin( $pubHex );
        $pubB64 = $pubBin !== false ? base64_encode( $pubBin ) : '';

        if ( ! $exists ) {
            $channels = array(
                'DIRECT_WEBSITE' => array( 'enabled' => true, 'label' => 'توزیع مستقیم وب‌سایت (yektap.ir)' ),
                'CAFE_BAZAAR'    => array( 'enabled' => true, 'label' => 'کافه‌بازار (Poolakey + API)', 'rsa_public_key' => '' ),
                'MYKET'          => array( 'enabled' => false, 'label' => 'مایکت', 'rsa_public_key' => '' ),
                'GOOGLE_PLAY'    => array( 'enabled' => false, 'label' => 'گوگل‌پلی' ),
                'ENTERPRISE_B2B' => array( 'enabled' => true, 'label' => 'فروش سازمانی / دستی' ),
            );
            $security = array(
                'rate_limit_per_min'      => 60,
                'require_signed_response' => true,
                'enforce_replay_window'   => 300,
                'hwm_tolerance_seconds'   => 120,
            );
            $wpdb->insert( $t_apps, array(
                'app_slug'             => 'epic-ghost-gps',
                'app_name'             => 'Epic Ghost GPS',
                'package_name'         => 'ir.yektap.ghostroute',
                'description'          => 'شبیه‌ساز موقعیت مکانی و مسیر GPS برای تست برنامه‌ها و ناوبری آزمایشی (بدون نیاز به Root)',
                'default_channel'      => 'DIRECT_WEBSITE',
                'api_base_url'         => function_exists( 'home_url' ) ? untrailingslashit( home_url() ) : 'https://yektap.ir',
                'token_prefix'         => 'ELM-V1',
                'active_key_id'        => 0,
                'channels_config_json' => wp_json_encode( $channels, JSON_UNESCAPED_UNICODE ),
                'security_config_json' => wp_json_encode( $security, JSON_UNESCAPED_UNICODE ),
                'manifest_raw'         => '',
                'status'               => 'active',
                'created_at'           => $now,
                'updated_at'           => $now,
            ) );
            $app_id = (int) $wpdb->insert_id;

            if ( $app_id > 0 ) {
                $wpdb->insert( $t_keys, array(
                    'app_id'          => $app_id,
                    'key_version'     => 1,
                    'label'           => 'کلید عمومی ایمپورت‌شده GhostRoute-GPS (نیاز به ثبت کلید خصوصی جهت امضا)',
                    'public_key_b64'  => $pubB64,
                    'public_key_hex'  => $pubHex,
                    'private_key_enc' => '',
                    'source'          => 'env_public_only',
                    'is_active'       => 1,
                    'created_at'      => $now,
                    'rotated_at'      => null,
                ) );
                $key_id = (int) $wpdb->insert_id;
                $wpdb->update( $t_apps, array( 'active_key_id' => $key_id ), array( 'id' => $app_id ) );

                foreach ( self::get_ghostroute_canonical_plans() as $pl ) {
                    $wpdb->insert( $t_plans, array(
                        'app_id'                  => $app_id,
                        'plan_slug'               => $pl['plan_slug'],
                        'title'                   => $pl['title'],
                        'license_model'           => $pl['license_model'],
                        'duration_days'           => $pl['duration_days'],
                        'max_devices'             => $pl['max_devices'],
                        'max_transfers'           => $pl['max_transfers'],
                        'transfer_cooldown_hours' => $pl['transfer_cooldown_hours'],
                        'offline_grace_days'      => $pl['offline_grace_days'],
                        'quota_limit'             => $pl['quota_limit'],
                        'license_prefix'          => $pl['license_prefix'],
                        'store_billing_type'      => $pl['store_billing_type'],
                        'variation_code'          => $pl['variation_code'],
                        'badge_text'              => $pl['badge_text'],
                        'summary'                 => $pl['summary'],
                        'is_recommended'          => $pl['is_recommended'],
                        'feature_flags_json'      => wp_json_encode( $pl['feature_flags'], JSON_UNESCAPED_UNICODE ),
                        'store_skus_json'         => wp_json_encode( $pl['skus'], JSON_UNESCAPED_UNICODE ),
                        'wc_product_id'           => 0,
                        'wc_variation_id'         => 0,
                        'club_points'             => $pl['club_points'],
                        'price_toman'             => $pl['price_toman'],
                        'sort_order'              => $pl['sort_order'],
                        'is_active'               => 1,
                        'created_at'              => $now,
                        'updated_at'              => $now,
                    ) );
                }
                update_option( 'emslm_apphub_ghost_sku_v2_done', '1', false );
            }
        }
    }

    /**
     * Consolidates legacy/duplicate Ghost GPS plans into exact 4 canonical plans while preserving WC variations & issued license references.
     */
    public static function consolidate_ghostroute_exact_skus( $force = false ) {
        global $wpdb;
        if ( ! $force && get_option( 'emslm_apphub_ghost_sku_v2_done', '' ) === '1' ) {
            return array( 'skipped' => true );
        }
        $t_apps  = self::table( 'apps' );
        $t_plans = self::table( 'app_plans' );
        $t_lics  = self::table( 'app_licenses' );
        $app     = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_apps} WHERE app_slug = %s LIMIT 1", 'epic-ghost-gps' ), ARRAY_A );
        if ( ! $app ) {
            return array( 'skipped' => true );
        }
        self::maybe_ensure_schema_extensions();
        $app_id   = (int) $app['id'];
        $existing = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t_plans} WHERE app_id = %d ORDER BY id ASC", $app_id ), ARRAY_A );
        $by_slug  = array();
        foreach ( (array) $existing as $row ) {
            $by_slug[ $row['plan_slug'] ][] = $row;
        }

        $now        = current_time( 'mysql' );
        $merged     = 0;
        $inserted   = 0;
        $updated    = 0;
        $canonical  = self::get_ghostroute_canonical_plans();
        $keep_ids   = array();

        foreach ( $canonical as $spec ) {
            $candidates = array();
            if ( ! empty( $by_slug[ $spec['plan_slug'] ] ) ) {
                foreach ( $by_slug[ $spec['plan_slug'] ] as $r ) {
                    $candidates[] = $r;
                }
            }
            foreach ( $spec['legacy_slugs'] as $ls ) {
                if ( ! empty( $by_slug[ $ls ] ) ) {
                    foreach ( $by_slug[ $ls ] as $r ) {
                        $candidates[] = $r;
                    }
                }
            }

            // Pick best row to keep (prefer one with existing wc_variation_id > 0 or canonical plan_slug)
            $keeper   = null;
            $wc_pid   = 0;
            $wc_vid   = 0;
            foreach ( $candidates as $cand ) {
                if ( (int) $cand['wc_product_id'] > 0 ) {
                    $wc_pid = (int) $cand['wc_product_id'];
                }
                if ( (int) $cand['wc_variation_id'] > 0 ) {
                    $wc_vid = (int) $cand['wc_variation_id'];
                }
                if ( $keeper === null ) {
                    $keeper = $cand;
                } elseif ( $cand['plan_slug'] === $spec['plan_slug'] && (int) $cand['wc_variation_id'] > 0 ) {
                    $keeper = $cand;
                } elseif ( (int) $keeper['wc_variation_id'] === 0 && (int) $cand['wc_variation_id'] > 0 ) {
                    $keeper = $cand;
                }
            }

            $payload = array(
                'app_id'                  => $app_id,
                'plan_slug'               => $spec['plan_slug'],
                'title'                   => $spec['title'],
                'license_model'           => $spec['license_model'],
                'duration_days'           => $spec['duration_days'],
                'max_devices'             => $spec['max_devices'],
                'max_transfers'           => $spec['max_transfers'],
                'transfer_cooldown_hours' => $spec['transfer_cooldown_hours'],
                'offline_grace_days'      => $spec['offline_grace_days'],
                'quota_limit'             => $spec['quota_limit'],
                'license_prefix'          => $spec['license_prefix'],
                'store_billing_type'      => $spec['store_billing_type'],
                'variation_code'          => $spec['variation_code'],
                'badge_text'              => $spec['badge_text'],
                'summary'                 => $spec['summary'],
                'is_recommended'          => $spec['is_recommended'],
                'feature_flags_json'      => wp_json_encode( $spec['feature_flags'], JSON_UNESCAPED_UNICODE ),
                'store_skus_json'         => wp_json_encode( $spec['skus'], JSON_UNESCAPED_UNICODE ),
                'wc_product_id'           => $wc_pid,
                'wc_variation_id'         => $wc_vid,
                'club_points'             => $spec['club_points'],
                'price_toman'             => $keeper && (int) $keeper['price_toman'] > 0 && $keeper['plan_slug'] !== 'trial-3d' ? (int) $keeper['price_toman'] : (int) $spec['price_toman'],
                'sort_order'              => $spec['sort_order'],
                'is_active'               => 1,
                'updated_at'              => $now,
            );

            if ( $keeper ) {
                $keeper_id = (int) $keeper['id'];
                $wpdb->update( $t_plans, $payload, array( 'id' => $keeper_id ) );
                $updated++;
            } else {
                $payload['created_at'] = $now;
                $wpdb->insert( $t_plans, $payload );
                $keeper_id = (int) $wpdb->insert_id;
                $inserted++;
            }
            $keep_ids[] = $keeper_id;

            // Remap licenses & delete absorbed legacy duplicate rows
            foreach ( $candidates as $cand ) {
                $cid = (int) $cand['id'];
                if ( $cid > 0 && $cid !== $keeper_id ) {
                    $wpdb->update( $t_lics, array( 'plan_id' => $keeper_id ), array( 'plan_id' => $cid ) );
                    $wpdb->delete( $t_plans, array( 'id' => $cid ) );
                    $merged++;
                }
            }
        }

        // Map orphan app_licenses (plan_id=0) on epic-ghost-gps cleanly if they correspond by model
        update_option( 'emslm_apphub_ghost_sku_v2_done', '1', false );
        self::audit( $app_id, 'plans_consolidated', 'app', (string) $app_id, array(
            'inserted' => $inserted,
            'updated'  => $updated,
            'merged'   => $merged,
        ) );
        return array( 'inserted' => $inserted, 'updated' => $updated, 'merged' => $merged );
    }

    public static function audit( $app_id, $action, $target_type = '', $target_id = '', $detail = array() ) {
        global $wpdb;
        $t = self::table( 'app_audit' );
        $wpdb->insert( $t, array(
            'app_id'        => (int) $app_id,
            'actor_user_id' => function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0,
            'action'        => sanitize_key( (string) $action ),
            'target_type'   => sanitize_key( (string) $target_type ),
            'target_id'     => sanitize_text_field( (string) $target_id ),
            'detail_json'   => wp_json_encode( $detail, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
            'created_at'    => current_time( 'mysql' ),
        ) );
    }

    public static function log_activation_event( $app_id, $license_id, $device_hash, $event_type, $status = 'ok', $detail = array() ) {
        global $wpdb;
        $t  = self::table( 'app_activations_log' );
        $ip = '';
        if ( ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) {
            $ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) );
        } elseif ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
            $ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
        }
        $wpdb->insert( $t, array(
            'app_id'      => (int) $app_id,
            'license_id'  => (int) $license_id,
            'device_hash' => substr( sanitize_text_field( (string) $device_hash ), 0, 128 ),
            'event_type'  => sanitize_key( (string) $event_type ),
            'ip_address'  => substr( $ip, 0, 80 ),
            'status'      => sanitize_key( (string) $status ),
            'detail_json' => wp_json_encode( $detail, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
            'created_at'  => current_time( 'mysql' ),
        ) );
    }
}
