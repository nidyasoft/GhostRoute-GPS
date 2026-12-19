<?php
/**
 * Database Layer for EMSLM (wp_emslm_* dedicated tables):
 *  - 9 isolated tables created exclusively via additive dbDelta (zero destructive table removal).
 *  - Immutable Audit Log.
 *  - One-click Non-Destructive Migration Wizard from legacy wp_elm_* tables.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class EMSLM_DB {

    public static function table( $short ) {
        global $wpdb;
        return $wpdb->prefix . 'emslm_' . $short;
    }

    public static function all_tables() {
        return array(
            'keys',
            'customers',
            'licenses',
            'install_tokens',
            'addon_grants',
            'crl',
            'releases',
            'audit_log',
            'backups',
            'leads',
            'smartconnect_tunnels',
            'smartconnect_ip_history',
            'smartconnect_events',
            'smartconnect_nonces',
        );
    }

    /**
     * Additive schema installation / upgrade using dbDelta. Never drops tables.
     */
    public static function install_or_upgrade( $is_activation = false ) {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset = $wpdb->get_charset_collate();

        $t_keys     = self::table( 'keys' );
        $t_cust     = self::table( 'customers' );
        $t_lic      = self::table( 'licenses' );
        $t_inst     = self::table( 'install_tokens' );
        $t_addon    = self::table( 'addon_grants' );
        $t_crl      = self::table( 'crl' );
        $t_rel      = self::table( 'releases' );
        $t_audit    = self::table( 'audit_log' );
        $t_backups  = self::table( 'backups' );
        $t_leads    = self::table( 'leads' );
        $t_sc_tun   = self::table( 'smartconnect_tunnels' );
        $t_sc_iph   = self::table( 'smartconnect_ip_history' );
        $t_sc_evt   = self::table( 'smartconnect_events' );
        $t_sc_nonce = self::table( 'smartconnect_nonces' );

        $sql = array();

        $sql[] = "CREATE TABLE {$t_keys} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            app_slug VARCHAR(100) NOT NULL DEFAULT 'epic-managing-system',
            label VARCHAR(191) NOT NULL DEFAULT 'کلید اصلی امضای Ed25519',
            public_key_b64 TEXT NOT NULL,
            public_key_hex VARCHAR(128) NOT NULL DEFAULT '',
            private_key_b64 TEXT NOT NULL,
            key_version INT UNSIGNED NOT NULL DEFAULT 1,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            source VARCHAR(40) NOT NULL DEFAULT 'manual',
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            KEY app_slug (app_slug),
            KEY is_active (is_active)
        ) {$charset};";

        $sql[] = "CREATE TABLE {$t_cust} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            wp_user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            full_name VARCHAR(191) NOT NULL,
            company_name VARCHAR(191) NOT NULL DEFAULT '',
            mobile VARCHAR(60) NOT NULL DEFAULT '',
            email VARCHAR(191) NOT NULL DEFAULT '',
            national_or_reg_id VARCHAR(80) NOT NULL DEFAULT '',
            city VARCHAR(100) NOT NULL DEFAULT '',
            contract_code VARCHAR(80) NOT NULL DEFAULT '',
            notes TEXT NULL,
            legacy_elm_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            KEY wp_user_id (wp_user_id),
            KEY email (email),
            KEY legacy_elm_id (legacy_elm_id)
        ) {$charset};";

        $sql[] = "CREATE TABLE {$t_lic} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            serial VARCHAR(80) NOT NULL,
            license_key VARCHAR(80) NOT NULL,
            app_slug VARCHAR(100) NOT NULL DEFAULT 'epic-managing-system',
            customer_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            order_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            tier VARCHAR(40) NOT NULL DEFAULT 'engineering',
            max_users INT UNSIGNED NOT NULL DEFAULT 1000,
            modules_json LONGTEXT NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'pending_bind',
            activation_mode VARCHAR(20) NOT NULL DEFAULT 'online',
            is_trial TINYINT(1) NOT NULL DEFAULT 0,
            offline_grace_days INT UNSIGNED NOT NULL DEFAULT 10,
            issued_at DATETIME NOT NULL,
            activated_at DATETIME NULL,
            expires_at DATETIME NULL,
            hardware_fingerprint VARCHAR(191) NOT NULL DEFAULT '',
            hardware_factors_json LONGTEXT NULL,
            host_summary_json LONGTEXT NULL,
            hardware_match_score INT NULL,
            hardware_drift_warning TINYINT(1) NOT NULL DEFAULT 0,
            hardware_drift_details TEXT NULL,
            transfer_count INT UNSIGNED NOT NULL DEFAULT 0,
            max_transfers INT UNSIGNED NOT NULL DEFAULT 2,
            pending_transfer_at DATETIME NULL,
            pending_transfer_reason TEXT NULL,
            pending_transfer_fp VARCHAR(191) NOT NULL DEFAULT '',
            pending_transfer_factors LONGTEXT NULL,
            reissue_required TINYINT(1) NOT NULL DEFAULT 0,
            active_users INT UNSIGNED NOT NULL DEFAULT 0,
            last_heartbeat_at DATETIME NULL,
            high_water_ms BIGINT UNSIGNED NOT NULL DEFAULT 0,
            install_token_id VARCHAR(80) NOT NULL DEFAULT '',
            last_compact LONGTEXT NULL,
            last_envelope_json LONGTEXT NULL,
            consolidated_from_ids TEXT NULL,
            replaced_by_license_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            superseded_deactivated_at DATETIME NULL,
            notes TEXT NULL,
            legacy_elm_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY serial (serial),
            UNIQUE KEY license_key (license_key),
            KEY app_slug (app_slug),
            KEY customer_id (customer_id),
            KEY order_id (order_id),
            KEY status (status)
        ) {$charset};";

        $sql[] = "CREATE TABLE {$t_inst} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            token_id VARCHAR(80) NOT NULL,
            app_slug VARCHAR(100) NOT NULL DEFAULT 'epic-managing-system',
            customer_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            license_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            order_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            tier VARCHAR(40) NOT NULL DEFAULT 'engineering',
            max_users INT UNSIGNED NOT NULL DEFAULT 1000,
            modules_json LONGTEXT NULL,
            ttl_hours INT UNSIGNED NOT NULL DEFAULT 72,
            expires_at DATETIME NOT NULL,
            compact_token LONGTEXT NULL,
            envelope_json LONGTEXT NULL,
            is_used TINYINT(1) NOT NULL DEFAULT 0,
            used_at DATETIME NULL,
            bound_hardware_fingerprint VARCHAR(191) NOT NULL DEFAULT '',
            renewal_count INT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY token_id (token_id),
            KEY customer_id (customer_id),
            KEY license_id (license_id),
            KEY order_id (order_id)
        ) {$charset};";

        $sql[] = "CREATE TABLE {$t_addon} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            grant_id VARCHAR(80) NOT NULL,
            app_slug VARCHAR(100) NOT NULL DEFAULT 'epic-managing-system',
            customer_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            license_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            order_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            modules_json LONGTEXT NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'active',
            expires_at DATETIME NULL,
            compact_token LONGTEXT NULL,
            envelope_json LONGTEXT NULL,
            issued_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY grant_id (grant_id),
            KEY customer_id (customer_id),
            KEY license_id (license_id),
            KEY order_id (order_id)
        ) {$charset};";

        $sql[] = "CREATE TABLE {$t_crl} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            serial VARCHAR(80) NOT NULL,
            app_slug VARCHAR(100) NOT NULL DEFAULT 'epic-managing-system',
            reason VARCHAR(80) NOT NULL DEFAULT 'revoked_by_admin',
            crl_version INT UNSIGNED NOT NULL DEFAULT 1,
            notes TEXT NULL,
            revoked_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY serial_app (serial, app_slug),
            KEY app_slug (app_slug)
        ) {$charset};";

        $sql[] = "CREATE TABLE {$t_rel} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            version VARCHAR(40) NOT NULL,
            android_version_code INT UNSIGNED NOT NULL DEFAULT 40000,
            android_application_id VARCHAR(120) NOT NULL DEFAULT 'epicmanaging.yektap.ir',
            min_supported_android VARCHAR(40) NOT NULL DEFAULT '4.0.0',
            release_date_jalali VARCHAR(40) NOT NULL DEFAULT '',
            release_date_gregorian VARCHAR(40) NOT NULL DEFAULT '',
            android_rebuild_required TINYINT(1) NOT NULL DEFAULT 0,
            android_rebuild_reason TEXT NULL,
            deliverables_json LONGTEXT NULL,
            modules_json LONGTEXT NULL,
            changelog_json LONGTEXT NULL,
            raw_payload_json LONGTEXT NULL,
            is_current TINYINT(1) NOT NULL DEFAULT 0,
            imported_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY version (version),
            KEY is_current (is_current)
        ) {$charset};";

        $sql[] = "CREATE TABLE {$t_audit} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            event_type VARCHAR(80) NOT NULL,
            severity VARCHAR(20) NOT NULL DEFAULT 'info',
            actor_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            actor_name VARCHAR(120) NOT NULL DEFAULT 'system',
            ip_address VARCHAR(64) NOT NULL DEFAULT '',
            target_type VARCHAR(40) NOT NULL DEFAULT '',
            target_id VARCHAR(100) NOT NULL DEFAULT '',
            summary TEXT NOT NULL,
            details_json LONGTEXT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            KEY event_type (event_type),
            KEY created_at (created_at)
        ) {$charset};";

        $sql[] = "CREATE TABLE {$t_backups} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            filename VARCHAR(191) NOT NULL,
            file_path VARCHAR(500) NOT NULL,
            sha256 VARCHAR(128) NOT NULL DEFAULT '',
            size_bytes BIGINT UNSIGNED NOT NULL DEFAULT 0,
            is_encrypted TINYINT(1) NOT NULL DEFAULT 0,
            includes_keys TINYINT(1) NOT NULL DEFAULT 1,
            plugin_version VARCHAR(40) NOT NULL DEFAULT '4.1.0',
            trigger_type VARCHAR(30) NOT NULL DEFAULT 'manual',
            notes VARCHAR(255) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            KEY created_at (created_at)
        ) {$charset};";

        $sql[] = "CREATE TABLE {$t_leads} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            full_name VARCHAR(191) NOT NULL,
            organization VARCHAR(191) NOT NULL DEFAULT '',
            phone VARCHAR(60) NOT NULL DEFAULT '',
            email VARCHAR(191) NOT NULL DEFAULT '',
            staff_count VARCHAR(60) NOT NULL DEFAULT '',
            interest_slug VARCHAR(100) NOT NULL DEFAULT '',
            message TEXT NULL,
            source_page VARCHAR(191) NOT NULL DEFAULT '',
            ip_address VARCHAR(64) NOT NULL DEFAULT '',
            status VARCHAR(30) NOT NULL DEFAULT 'new',
            created_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            KEY status (status),
            KEY created_at (created_at)
        ) {$charset};";

        $sql[] = "CREATE TABLE {$t_sc_tun} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            tunnel_uid VARCHAR(40) NOT NULL,
            slug VARCHAR(64) NOT NULL,
            label VARCHAR(191) NOT NULL DEFAULT '',
            app_kind VARCHAR(30) NOT NULL DEFAULT 'epic',
            license_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            customer_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            wp_user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            order_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            plan_slug VARCHAR(40) NOT NULL DEFAULT 'org_monthly',
            is_trial TINYINT(1) NOT NULL DEFAULT 0,
            transport_mode VARCHAR(30) NOT NULL DEFAULT 'direct_reverse_proxy',
            routing_mode VARCHAR(30) NOT NULL DEFAULT 'reverse_proxy',
            hmac_secret VARCHAR(128) NOT NULL,
            current_ip VARCHAR(64) NOT NULL DEFAULT '',
            observed_ip VARCHAR(64) NOT NULL DEFAULT '',
            lan_origin VARCHAR(120) NOT NULL DEFAULT '',
            ip_source VARCHAR(30) NOT NULL DEFAULT '',
            internal_port INT UNSIGNED NOT NULL DEFAULT 8443,
            internal_protocol VARCHAR(10) NOT NULL DEFAULT 'https',
            pinned_cert_sha256 VARCHAR(128) NOT NULL DEFAULT '',
            poll_interval_sec INT UNSIGNED NOT NULL DEFAULT 10,
            status VARCHAR(24) NOT NULL DEFAULT 'active',
            iran_only_geo TINYINT(1) NOT NULL DEFAULT 0,
            cgnat_detected TINYINT(1) NOT NULL DEFAULT 0,
            cgnat_reason VARCHAR(255) NOT NULL DEFAULT '',
            traffic_quota_gb INT UNSIGNED NOT NULL DEFAULT 250,
            traffic_bytes_month BIGINT UNSIGNED NOT NULL DEFAULT 0,
            traffic_month_key VARCHAR(10) NOT NULL DEFAULT '',
            uptime_ok_count BIGINT UNSIGNED NOT NULL DEFAULT 0,
            uptime_fail_count BIGINT UNSIGNED NOT NULL DEFAULT 0,
            avg_latency_ms INT UNSIGNED NOT NULL DEFAULT 0,
            last_heartbeat_at DATETIME NULL,
            last_health_check_at DATETIME NULL,
            last_health_json LONGTEXT NULL,
            agent_version VARCHAR(40) NOT NULL DEFAULT '',
            agent_platform VARCHAR(40) NOT NULL DEFAULT '',
            failed_hmac_count INT UNSIGNED NOT NULL DEFAULT 0,
            locked_until DATETIME NULL,
            grace_notified_at DATETIME NULL,
            ess_alert_sent_at DATETIME NULL,
            expires_at DATETIME NULL,
            notes TEXT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY tunnel_uid (tunnel_uid),
            UNIQUE KEY slug (slug),
            KEY license_id (license_id),
            KEY customer_id (customer_id),
            KEY wp_user_id (wp_user_id),
            KEY status (status),
            KEY expires_at (expires_at)
        ) {$charset};";

        $sql[] = "CREATE TABLE {$t_sc_iph} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            tunnel_id BIGINT UNSIGNED NOT NULL,
            old_ip VARCHAR(64) NOT NULL DEFAULT '',
            new_ip VARCHAR(64) NOT NULL,
            observed_ip VARCHAR(64) NOT NULL DEFAULT '',
            source VARCHAR(30) NOT NULL DEFAULT 'upnp',
            cgnat_flag TINYINT(1) NOT NULL DEFAULT 0,
            changed_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            KEY tunnel_id (tunnel_id),
            KEY changed_at (changed_at)
        ) {$charset};";

        $sql[] = "CREATE TABLE {$t_sc_evt} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            tunnel_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            event_type VARCHAR(50) NOT NULL,
            severity VARCHAR(20) NOT NULL DEFAULT 'info',
            source_ip VARCHAR(64) NOT NULL DEFAULT '',
            message TEXT NOT NULL,
            meta_json LONGTEXT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            KEY tunnel_id (tunnel_id),
            KEY event_type (event_type),
            KEY created_at (created_at)
        ) {$charset};";

        $sql[] = "CREATE TABLE {$t_sc_nonce} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            tunnel_id BIGINT UNSIGNED NOT NULL,
            nonce_hash VARCHAR(64) NOT NULL,
            expires_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY tunnel_nonce (tunnel_id, nonce_hash),
            KEY expires_at (expires_at)
        ) {$charset};";

        foreach ( $sql as $q ) {
            dbDelta( $q );
        }

        update_option( 'emslm_db_version', EMSLM_DB_VERSION );
        if ( ! get_option( 'emslm_crl_version' ) ) {
            update_option( 'emslm_crl_version', 1 );
        }
        if ( get_option( 'emslm_enable_elm_compat_routes', null ) === null ) {
            update_option( 'emslm_enable_elm_compat_routes', 1 );
        }

        // Seed current release from bundled manifest/payload if releases table is empty
        self::seed_default_release_if_needed();

        // Auto-detect & silently preserve key info if wp_emslm_keys is empty and wp_elm_apps has epic-managing-system
        self::ensure_initial_key_record();

        if ( $is_activation ) {
            self::log_audit( 'PLUGIN_ACTIVATED', 'info', 'system', EMSLM_VERSION, 'افزونه Epic Managing System License Manager v' . EMSLM_VERSION . ' فعال شد (جداول wp_emslm_* با موفقیت بررسی/ایجاد شدند).' );
        }
    }

    /**
     * Safe idempotent additive column check for sites already on DB v5.3.1 (strictly additive).
     */
    public static function maybe_ensure_schema_extensions() {
        if ( get_option( 'emslm_schema_531_consolidation', '' ) === '1' ) {
            return;
        }
        global $wpdb;
        $t_lic = self::table( 'licenses' );
        if ( ! self::table_exists( $t_lic ) ) {
            return;
        }
        $cols = array(
            'consolidated_from_ids'     => 'TEXT NULL AFTER last_envelope_json',
            'replaced_by_license_id'    => 'BIGINT UNSIGNED NOT NULL DEFAULT 0 AFTER consolidated_from_ids',
            'superseded_deactivated_at' => 'DATETIME NULL AFTER replaced_by_license_id',
        );
        foreach ( $cols as $col => $def ) {
            $has = $wpdb->get_var( $wpdb->prepare( "SHOW COLUMNS FROM {$t_lic} LIKE %s", $col ) );
            if ( empty( $has ) ) {
                $wpdb->query( "ALTER TABLE {$t_lic} ADD COLUMN {$col} {$def}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            }
        }
        update_option( 'emslm_schema_531_consolidation', '1', false );
    }

    /**
     * Ensures there is at least an active key row; auto-copies from legacy wp_elm_apps if present and matching.
     */
    public static function ensure_initial_key_record() {
        global $wpdb;
        $t_keys = self::table( 'keys' );
        $exists = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t_keys} WHERE app_slug = %s", EMSLM_PRODUCT_SLUG ) );
        if ( $exists > 0 ) {
            return;
        }

        // Try non-destructive read from legacy wp_elm_apps
        $legacy_apps = $wpdb->prefix . 'elm_apps';
        if ( self::table_exists( $legacy_apps ) ) {
            $row = $wpdb->get_row(
                $wpdb->prepare( "SELECT public_key, public_key_hex, private_key FROM {$legacy_apps} WHERE app_slug = %s LIMIT 1", EMSLM_PRODUCT_SLUG ),
                ARRAY_A
            );
            if ( $row && ! empty( $row['private_key'] ) ) {
                $now = current_time( 'mysql' );
                $pub_hex = ! empty( $row['public_key_hex'] ) ? strtolower( trim( $row['public_key_hex'] ) ) : bin2hex( base64_decode( (string) $row['public_key'] ) );
                $wpdb->insert( $t_keys, array(
                    'app_slug'        => EMSLM_PRODUCT_SLUG,
                    'label'           => 'کلید Ed25519 منتقل‌شده خودکار از افزونه قبلی yektap.ir',
                    'public_key_b64'  => (string) $row['public_key'],
                    'public_key_hex'  => $pub_hex,
                    'private_key_b64' => (string) $row['private_key'],
                    'key_version'     => 1,
                    'is_active'       => 1,
                    'source'          => 'auto_import_elm',
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ) );
                self::log_audit( 'KEY_AUTO_IMPORTED', 'info', 'key', $pub_hex, 'جفت‌کلید Ed25519 فعلی yektap.ir به‌صورت خودکار و بدون تغییر از جدول قبلی wp_elm_apps ایمپورت شد.' );
                return;
            }
        }
    }

    public static function get_active_key() {
        global $wpdb;
        $t_keys = self::table( 'keys' );
        return $wpdb->get_row(
            $wpdb->prepare( "SELECT * FROM {$t_keys} WHERE app_slug = %s AND is_active = 1 ORDER BY id DESC LIMIT 1", EMSLM_PRODUCT_SLUG ),
            ARRAY_A
        );
    }

    public static function save_active_key( $public_b64, $public_hex, $private_b64, $label = '', $source = 'manual' ) {
        global $wpdb;
        $t_keys = self::table( 'keys' );
        $now    = current_time( 'mysql' );

        $wpdb->update(
            $t_keys,
            array( 'is_active' => 0, 'updated_at' => $now ),
            array( 'app_slug' => EMSLM_PRODUCT_SLUG ),
            array( '%d', '%s' ),
            array( '%s' )
        );

        $ver = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(MAX(key_version), 0) FROM {$t_keys} WHERE app_slug = %s", EMSLM_PRODUCT_SLUG ) ) + 1;

        $wpdb->insert( $t_keys, array(
            'app_slug'        => EMSLM_PRODUCT_SLUG,
            'label'           => $label ?: 'کلید امضای Ed25519 نسخه ' . $ver,
            'public_key_b64'  => $public_b64,
            'public_key_hex'  => strtolower( trim( $public_hex ) ),
            'private_key_b64' => $private_b64,
            'key_version'     => $ver,
            'is_active'       => 1,
            'source'          => sanitize_key( $source ),
            'created_at'      => $now,
            'updated_at'      => $now,
        ) );

        self::log_audit( 'KEY_SAVED', 'warn', 'key', strtolower( trim( $public_hex ) ), 'کلید امضای دیجیتال Ed25519 ثبت/به‌روزرسانی شد (منبع: ' . $source . ').' );
        return (int) $wpdb->insert_id;
    }

    public static function seed_default_release_if_needed() {
        global $wpdb;
        $t_rel = self::table( 'releases' );
        $m     = EMSLM_Manifest::get_data();

        $payload_file = EMSLM_PLUGIN_DIR . 'assets/default-release-payload.json';
        if ( file_exists( $payload_file ) ) {
            $raw = file_get_contents( $payload_file );
            $dec = json_decode( (string) $raw, true );
            if ( is_array( $dec ) && ! empty( $dec['version'] ) ) {
                $existing = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t_rel} WHERE version = %s", $dec['version'] ) );
                if ( ! $existing ) {
                    self::import_release_payload( $dec, 'bundled_default' );
                }
                return;
            }
        }

        $existing = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t_rel} WHERE version = %s", $m['version'] ) );
        if ( ! $existing ) {
            self::import_release_payload( array(
                'app_slug'                    => $m['productSlug'],
                'version'                     => $m['version'],
                'android_version_code'        => $m['androidVersionCode'],
                'android_application_id'      => $m['androidApplicationId'],
                'min_supported_android_version' => $m['minSupportedAndroid'],
                'release_date_jalali'         => $m['releaseDateJalali'],
                'release_date_gregorian'      => $m['releaseDateGregorian'],
                'android_rebuild_required'    => $m['androidRebuildRequired'],
                'android_rebuild_reason_fa'   => $m['androidRebuildReasonFa'],
                'deliverables'                => array(),
                'modules'                     => array_values( array_map( function ( $mod ) {
                    return array( 'id' => $mod['id'], 'version' => $mod['version'], 'category' => $mod['category'] );
                }, $m['modules'] ) ),
                'changelog_latest'            => EMSLM_Manifest::get_latest_changelog(),
            ), 'manifest_seed' );
        }
    }

    public static function import_release_payload( array $payload, $source = 'admin_upload' ) {
        global $wpdb;
        $t_rel   = self::table( 'releases' );
        $version = sanitize_text_field( (string) ( $payload['version'] ?? '' ) );
        if ( ! preg_match( '/^\d+\.\d+\.\d+$/', $version ) ) {
            return new WP_Error( 'emslm_bad_version', 'شماره نسخه داخل فایل JSON معتبر نیست (قالب مجاز: X.Y.Z).' );
        }

        $now = current_time( 'mysql' );
        $wpdb->update( $t_rel, array( 'is_current' => 0 ), array( 'is_current' => 1 ), array( '%d' ), array( '%d' ) );

        $data = array(
            'version'                  => $version,
            'android_version_code'     => (int) ( $payload['android_version_code'] ?? 40000 ),
            'android_application_id'   => sanitize_text_field( (string) ( $payload['android_application_id'] ?? 'epicmanaging.yektap.ir' ) ),
            'min_supported_android'    => sanitize_text_field( (string) ( $payload['min_supported_android_version'] ?? $version ) ),
            'release_date_jalali'      => sanitize_text_field( (string) ( $payload['release_date_jalali'] ?? '' ) ),
            'release_date_gregorian'   => sanitize_text_field( (string) ( $payload['release_date_gregorian'] ?? '' ) ),
            'android_rebuild_required' => ! empty( $payload['android_rebuild_required'] ) ? 1 : 0,
            'android_rebuild_reason'   => sanitize_textarea_field( (string) ( $payload['android_rebuild_reason_fa'] ?? '' ) ),
            'deliverables_json'        => wp_json_encode( $payload['deliverables'] ?? array(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
            'modules_json'             => wp_json_encode( $payload['modules'] ?? array(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
            'changelog_json'           => wp_json_encode( $payload['changelog_latest'] ?? array(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
            'raw_payload_json'         => wp_json_encode( $payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
            'is_current'               => 1,
            'imported_at'              => $now,
        );

        $existing_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t_rel} WHERE version = %s", $version ) );
        if ( $existing_id > 0 ) {
            $wpdb->update( $t_rel, $data, array( 'id' => $existing_id ) );
        } else {
            $wpdb->insert( $t_rel, $data );
        }

        self::log_audit( 'RELEASE_IMPORTED', 'info', 'release', $version, 'اطلاعات انتشار نسخه v' . $version . ' در مرکز انتشار ثبت شد (منبع: ' . $source . ').' );
        return true;
    }

    public static function get_current_release() {
        global $wpdb;
        $t_rel = self::table( 'releases' );
        return $wpdb->get_row( "SELECT * FROM {$t_rel} WHERE is_current = 1 ORDER BY id DESC LIMIT 1", ARRAY_A );
    }

    public static function table_exists( $full_table_name ) {
        global $wpdb;
        $found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $full_table_name ) );
        return ( $found === $full_table_name );
    }

    /**
     * Inspects legacy wp_elm_* tables without modifying them.
     */
    public static function inspect_legacy_elm_tables() {
        global $wpdb;
        $prefix = $wpdb->prefix . 'elm_';
        $info   = array(
            'available'      => false,
            'has_key'        => false,
            'pubkey_hex'     => '',
            'customers'      => 0,
            'licenses'       => 0,
            'install_tokens' => 0,
            'addon_grants'   => 0,
            'crl'            => 0,
        );

        if ( self::table_exists( $prefix . 'apps' ) ) {
            $info['available'] = true;
            $app = $wpdb->get_row(
                $wpdb->prepare( "SELECT public_key_hex, private_key FROM {$prefix}apps WHERE app_slug = %s LIMIT 1", EMSLM_PRODUCT_SLUG ),
                ARRAY_A
            );
            if ( $app && ! empty( $app['private_key'] ) ) {
                $info['has_key']    = true;
                $info['pubkey_hex'] = (string) ( $app['public_key_hex'] ?? '' );
            }
        }
        if ( self::table_exists( $prefix . 'customers' ) ) {
            $info['available'] = true;
            $info['customers'] = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$prefix}customers" );
        }
        if ( self::table_exists( $prefix . 'enterprise_licenses' ) ) {
            $info['available'] = true;
            $info['licenses']  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$prefix}enterprise_licenses WHERE app_slug = %s", EMSLM_PRODUCT_SLUG ) );
        }
        if ( self::table_exists( $prefix . 'install_tokens' ) ) {
            $info['install_tokens'] = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$prefix}install_tokens WHERE app_slug = %s", EMSLM_PRODUCT_SLUG ) );
        }
        if ( self::table_exists( $prefix . 'addon_grants' ) ) {
            $info['addon_grants'] = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$prefix}addon_grants WHERE app_slug = %s", EMSLM_PRODUCT_SLUG ) );
        }
        if ( self::table_exists( $prefix . 'crl' ) ) {
            $info['crl'] = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$prefix}crl WHERE app_slug = %s", EMSLM_PRODUCT_SLUG ) );
        }
        return $info;
    }

    /**
     * One-Click Non-Destructive Migration Wizard from wp_elm_* -> wp_emslm_*.
     * NEVER deletes, drops, or modifies any record inside wp_elm_*.
     */
    public static function migrate_from_legacy_elm( $import_key = true ) {
        global $wpdb;
        $prefix = $wpdb->prefix . 'elm_';
        $stats  = array(
            'key_imported'   => false,
            'customers'      => 0,
            'licenses'       => 0,
            'install_tokens' => 0,
            'addon_grants'   => 0,
            'crl'            => 0,
            'skipped'        => 0,
        );

        // 1. Keypair
        if ( $import_key && self::table_exists( $prefix . 'apps' ) ) {
            $app = $wpdb->get_row(
                $wpdb->prepare( "SELECT public_key, public_key_hex, private_key FROM {$prefix}apps WHERE app_slug = %s LIMIT 1", EMSLM_PRODUCT_SLUG ),
                ARRAY_A
            );
            if ( $app && ! empty( $app['private_key'] ) ) {
                $pub_hex = ! empty( $app['public_key_hex'] ) ? strtolower( trim( $app['public_key_hex'] ) ) : bin2hex( base64_decode( (string) $app['public_key'] ) );
                self::save_active_key( (string) $app['public_key'], $pub_hex, (string) $app['private_key'], 'کلید مهاجرت‌یافته از wp_elm_apps', 'elm_migration' );
                $stats['key_imported'] = true;
            }
        }

        // 2. Customers (map legacy_id -> new_id)
        $cust_map = array();
        $t_cust   = self::table( 'customers' );
        if ( self::table_exists( $prefix . 'customers' ) ) {
            $rows = $wpdb->get_results( "SELECT * FROM {$prefix}customers ORDER BY id ASC", ARRAY_A );
            foreach ( $rows as $r ) {
                $existing_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t_cust} WHERE legacy_elm_id = %d LIMIT 1", (int) $r['id'] ) );
                if ( ! $existing_id && ! empty( $r['email'] ) ) {
                    $existing_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t_cust} WHERE email = %s LIMIT 1", (string) $r['email'] ) );
                }
                if ( $existing_id > 0 ) {
                    $cust_map[ (int) $r['id'] ] = $existing_id;
                    $stats['skipped']++;
                    continue;
                }
                $wpdb->insert( $t_cust, array(
                    'wp_user_id'         => (int) ( $r['wp_user_id'] ?? 0 ),
                    'full_name'          => (string) ( $r['full_name'] ?? 'مشتری منتقل‌شده' ),
                    'company_name'       => (string) ( $r['company_name'] ?? '' ),
                    'mobile'             => (string) ( $r['mobile'] ?? '' ),
                    'email'              => (string) ( $r['email'] ?? '' ),
                    'national_or_reg_id' => (string) ( $r['national_or_reg_id'] ?? '' ),
                    'city'               => (string) ( $r['city'] ?? '' ),
                    'notes'              => (string) ( $r['notes'] ?? '' ),
                    'legacy_elm_id'      => (int) $r['id'],
                    'created_at'         => (string) ( $r['created_at'] ?: current_time( 'mysql' ) ),
                    'updated_at'         => (string) ( $r['updated_at'] ?: current_time( 'mysql' ) ),
                ) );
                $cust_map[ (int) $r['id'] ] = (int) $wpdb->insert_id;
                $stats['customers']++;
            }
        }

        // 3. Enterprise Licenses (map legacy_id -> new_id)
        $lic_map = array();
        $t_lic   = self::table( 'licenses' );
        if ( self::table_exists( $prefix . 'enterprise_licenses' ) ) {
            $rows = $wpdb->get_results(
                $wpdb->prepare( "SELECT * FROM {$prefix}enterprise_licenses WHERE app_slug = %s ORDER BY id ASC", EMSLM_PRODUCT_SLUG ),
                ARRAY_A
            );
            foreach ( $rows as $r ) {
                $existing_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t_lic} WHERE serial = %s OR license_key = %s LIMIT 1", (string) $r['serial'], (string) $r['license_key'] ) );
                if ( $existing_id > 0 ) {
                    $lic_map[ (int) $r['id'] ] = $existing_id;
                    $stats['skipped']++;
                    continue;
                }
                $new_cust = $cust_map[ (int) ( $r['customer_id'] ?? 0 ) ] ?? 0;
                $now      = current_time( 'mysql' );
                $wpdb->insert( $t_lic, array(
                    'serial'                  => (string) $r['serial'],
                    'license_key'             => (string) $r['license_key'],
                    'app_slug'                => EMSLM_PRODUCT_SLUG,
                    'customer_id'             => $new_cust,
                    'order_id'                => (int) ( $r['order_id'] ?? 0 ),
                    'tier'                    => (string) ( $r['tier'] ?? 'engineering' ),
                    'max_users'               => (int) ( $r['max_users'] ?? 1000 ),
                    'modules_json'            => (string) ( $r['modules_json'] ?? '[]' ),
                    'status'                  => (string) ( $r['status'] ?? 'active' ),
                    'activation_mode'         => (string) ( $r['activation_mode'] ?? 'online' ),
                    'is_trial'                => (int) ( $r['is_trial'] ?? 0 ),
                    'offline_grace_days'      => (int) ( $r['offline_grace_days'] ?? 10 ),
                    'issued_at'               => (string) ( $r['issued_at'] ?: $now ),
                    'activated_at'            => $r['activated_at'] ?? null,
                    'expires_at'              => $r['expires_at'] ?? null,
                    'hardware_fingerprint'    => (string) ( $r['hardware_fingerprint'] ?? '' ),
                    'hardware_factors_json'   => $r['hardware_factors_json'] ?? null,
                    'host_summary_json'       => $r['host_summary_json'] ?? null,
                    'hardware_match_score'    => isset( $r['hardware_match_score'] ) ? (int) $r['hardware_match_score'] : null,
                    'hardware_drift_warning'  => (int) ( $r['hardware_drift_warning'] ?? 0 ),
                    'hardware_drift_details'  => $r['hardware_drift_details'] ?? null,
                    'transfer_count'          => (int) ( $r['transfer_count'] ?? 0 ),
                    'max_transfers'           => 2,
                    'pending_transfer_at'     => $r['pending_transfer_at'] ?? null,
                    'pending_transfer_reason' => $r['pending_transfer_reason'] ?? null,
                    'reissue_required'        => (int) ( $r['reissue_required'] ?? 0 ),
                    'active_users'            => (int) ( $r['active_users'] ?? 0 ),
                    'last_heartbeat_at'       => $r['last_heartbeat_at'] ?? null,
                    'high_water_ms'           => (int) ( $r['high_water_ms'] ?? 0 ),
                    'install_token_id'        => (string) ( $r['install_token_id'] ?? '' ),
                    'last_compact'            => $r['last_compact'] ?? null,
                    'last_envelope_json'      => $r['last_envelope_json'] ?? null,
                    'notes'                   => $r['notes'] ?? null,
                    'legacy_elm_id'           => (int) $r['id'],
                    'created_at'              => (string) ( $r['issued_at'] ?: $now ),
                    'updated_at'              => $now,
                ) );
                $lic_map[ (int) $r['id'] ] = (int) $wpdb->insert_id;
                $stats['licenses']++;
            }
        }

        // 4. Install Tokens
        $t_inst = self::table( 'install_tokens' );
        if ( self::table_exists( $prefix . 'install_tokens' ) ) {
            $rows = $wpdb->get_results(
                $wpdb->prepare( "SELECT * FROM {$prefix}install_tokens WHERE app_slug = %s ORDER BY id ASC", EMSLM_PRODUCT_SLUG ),
                ARRAY_A
            );
            foreach ( $rows as $r ) {
                $ex = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t_inst} WHERE token_id = %s LIMIT 1", (string) $r['token_id'] ) );
                if ( $ex > 0 ) {
                    $stats['skipped']++;
                    continue;
                }
                $wpdb->insert( $t_inst, array(
                    'token_id'                   => (string) $r['token_id'],
                    'app_slug'                   => EMSLM_PRODUCT_SLUG,
                    'customer_id'                => $cust_map[ (int) ( $r['customer_id'] ?? 0 ) ] ?? 0,
                    'order_id'                   => (int) ( $r['order_id'] ?? 0 ),
                    'tier'                       => (string) ( $r['tier'] ?? 'engineering' ),
                    'max_users'                  => (int) ( $r['max_users'] ?? 1000 ),
                    'modules_json'               => (string) ( $r['modules_json'] ?? '[]' ),
                    'ttl_hours'                  => (int) ( $r['ttl_hours'] ?? 72 ),
                    'expires_at'                 => (string) ( $r['expires_at'] ?: current_time( 'mysql' ) ),
                    'compact_token'              => $r['compact_token'] ?? null,
                    'envelope_json'              => $r['envelope_json'] ?? null,
                    'is_used'                    => (int) ( $r['is_used'] ?? 0 ),
                    'used_at'                    => $r['used_at'] ?? null,
                    'bound_hardware_fingerprint' => (string) ( $r['bound_hardware_fingerprint'] ?? '' ),
                    'created_at'                 => (string) ( $r['created_at'] ?: current_time( 'mysql' ) ),
                ) );
                $stats['install_tokens']++;
            }
        }

        // 5. Add-on Grants
        $t_addon = self::table( 'addon_grants' );
        if ( self::table_exists( $prefix . 'addon_grants' ) ) {
            $rows = $wpdb->get_results(
                $wpdb->prepare( "SELECT * FROM {$prefix}addon_grants WHERE app_slug = %s ORDER BY id ASC", EMSLM_PRODUCT_SLUG ),
                ARRAY_A
            );
            foreach ( $rows as $r ) {
                $ex = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t_addon} WHERE grant_id = %s LIMIT 1", (string) $r['grant_id'] ) );
                if ( $ex > 0 ) {
                    $stats['skipped']++;
                    continue;
                }
                $wpdb->insert( $t_addon, array(
                    'grant_id'      => (string) $r['grant_id'],
                    'app_slug'      => EMSLM_PRODUCT_SLUG,
                    'customer_id'   => $cust_map[ (int) ( $r['customer_id'] ?? 0 ) ] ?? 0,
                    'license_id'    => $lic_map[ (int) ( $r['license_id'] ?? 0 ) ] ?? 0,
                    'order_id'      => (int) ( $r['order_id'] ?? 0 ),
                    'modules_json'  => (string) ( $r['modules_json'] ?? '[]' ),
                    'status'        => 'active',
                    'expires_at'    => $r['expires_at'] ?? null,
                    'compact_token' => $r['compact_token'] ?? null,
                    'envelope_json' => $r['envelope_json'] ?? null,
                    'issued_at'     => (string) ( $r['issued_at'] ?: current_time( 'mysql' ) ),
                ) );
                $stats['addon_grants']++;
            }
        }

        // 6. CRL
        $t_crl = self::table( 'crl' );
        if ( self::table_exists( $prefix . 'crl' ) ) {
            $rows = $wpdb->get_results(
                $wpdb->prepare( "SELECT * FROM {$prefix}crl WHERE app_slug = %s ORDER BY id ASC", EMSLM_PRODUCT_SLUG ),
                ARRAY_A
            );
            foreach ( $rows as $r ) {
                $ex = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t_crl} WHERE serial = %s AND app_slug = %s LIMIT 1", (string) $r['serial'], EMSLM_PRODUCT_SLUG ) );
                if ( $ex > 0 ) {
                    $stats['skipped']++;
                    continue;
                }
                $wpdb->insert( $t_crl, array(
                    'serial'      => (string) $r['serial'],
                    'app_slug'    => EMSLM_PRODUCT_SLUG,
                    'reason'      => (string) ( $r['reason'] ?? 'migrated_revocation' ),
                    'crl_version' => (int) ( $r['crl_version'] ?? 1 ),
                    'notes'       => (string) ( $r['notes'] ?? '' ),
                    'revoked_at'  => (string) ( $r['revoked_at'] ?: current_time( 'mysql' ) ),
                ) );
                $stats['crl']++;
            }
        }

        self::log_audit(
            'LEGACY_ELM_MIGRATED',
            'info',
            'migration',
            'wp_elm_to_wp_emslm',
            sprintf(
                'مهاجرت غیرتخریبی از جداول wp_elm_* انجام شد: کلید=%s | مشتریان=%d | لایسنس‌ها=%d | توکن پیش‌نصب=%d | افزونه‌ها=%d | CRL=%d',
                $stats['key_imported'] ? 'بله' : 'خیر',
                $stats['customers'],
                $stats['licenses'],
                $stats['install_tokens'],
                $stats['addon_grants'],
                $stats['crl']
            ),
            $stats
        );

        return $stats;
    }

    /**
     * Appends an immutable entry to wp_emslm_audit_log.
     */
    public static function log_audit( $event_type, $severity, $target_type, $target_id, $summary, $details = array() ) {
        global $wpdb;
        $t_audit = self::table( 'audit_log' );
        $user    = function_exists( 'wp_get_current_user' ) ? wp_get_current_user() : null;
        $uid     = ( $user && ! empty( $user->ID ) ) ? (int) $user->ID : 0;
        $uname   = ( $user && ! empty( $user->user_login ) ) ? $user->user_login : 'system';
        $ip      = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

        $wpdb->insert( $t_audit, array(
            'event_type'   => sanitize_text_field( (string) $event_type ),
            'severity'     => sanitize_key( (string) $severity ),
            'actor_id'     => $uid,
            'actor_name'   => $uname,
            'ip_address'   => $ip,
            'target_type'  => sanitize_key( (string) $target_type ),
            'target_id'    => sanitize_text_field( (string) $target_id ),
            'summary'      => sanitize_text_field( (string) $summary ),
            'details_json' => ! empty( $details ) ? wp_json_encode( $details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) : null,
            'created_at'   => current_time( 'mysql' ),
        ) );
    }

    /**
     * Inserts a consultation / executive demo request into wp_emslm_leads.
     */
    public static function insert_lead( array $data ) {
        global $wpdb;
        $t_leads = self::table( 'leads' );
        $ip      = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
        $row_data = array(
            'full_name'     => sanitize_text_field( (string) ( $data['full_name'] ?? '' ) ),
            'organization'  => sanitize_text_field( (string) ( $data['organization'] ?? '' ) ),
            'phone'         => sanitize_text_field( (string) ( $data['phone'] ?? '' ) ),
            'email'         => sanitize_email( (string) ( $data['email'] ?? '' ) ),
            'staff_count'   => sanitize_text_field( (string) ( $data['staff_count'] ?? '' ) ),
            'interest_slug' => sanitize_key( (string) ( $data['interest_slug'] ?? '' ) ),
            'message'       => sanitize_textarea_field( (string) ( $data['message'] ?? '' ) ),
            'source_page'   => sanitize_text_field( (string) ( $data['source_page'] ?? '' ) ),
            'ip_address'    => $ip,
            'status'        => 'new',
            'created_at'    => current_time( 'mysql' ),
        );
        $wpdb->insert( $t_leads, $row_data );
        $id = (int) $wpdb->insert_id;
        if ( $id > 0 ) {
            self::log_audit( 'DEMO_LEAD_SUBMITTED', 'info', 'lead', (string) $id, 'درخواست دمو/مشاوره جدید ثبت شد: ' . sanitize_text_field( (string) ( $data['organization'] ?: $data['full_name'] ) ) );
            $row_data['id'] = $id;
            do_action( 'emslm_lead_created', $id, $row_data );
        }
        return $id;
    }

    public static function list_leads( $limit = 60 ) {
        global $wpdb;
        $t_leads = self::table( 'leads' );
        $limit   = max( 1, min( 200, (int) $limit ) );
        return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t_leads} ORDER BY id DESC LIMIT %d", $limit ), ARRAY_A );
    }

    public static function update_lead_status( $lead_id, $status ) {
        global $wpdb;
        $allowed = array( 'new', 'contacted', 'demo_scheduled', 'converted', 'archived' );
        $status  = in_array( $status, $allowed, true ) ? $status : 'contacted';
        $wpdb->update(
            self::table( 'leads' ),
            array( 'status' => $status ),
            array( 'id' => (int) $lead_id ),
            array( '%s' ),
            array( '%d' )
        );
        do_action( 'emslm_lead_status_updated', (int) $lead_id, $status );
    }
}
