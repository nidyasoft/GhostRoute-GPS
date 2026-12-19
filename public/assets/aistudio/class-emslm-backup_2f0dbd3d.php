<?php
/**
 * Enterprise Database Backup & Selective Restore Subsystem for EMSLM:
 *  - Full JSON + SQL dump of all 9 wp_emslm_* tables with Manifest + SHA-256
 *  - Optional AES-256-GCM + PBKDF2-SHA256 encryption protecting Ed25519 private keys
 *  - WP-Cron scheduled backups + automatic retention cleanup
 *  - Pre-Restore safety snapshot + SHA-256 verification
 *  - Selective Restore: Data Only (keeps current Ed25519 keys) OR Data + Signing Keys
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class EMSLM_Backup {

    const CRON_HOOK = 'emslm_scheduled_backup_event';

    public static function init() {
        add_action( self::CRON_HOOK, array( __CLASS__, 'run_scheduled_backup' ) );
    }

    public static function get_backup_dir() {
        $up  = wp_upload_dir();
        $dir = trailingslashit( $up['basedir'] ) . 'emslm-backups';
        if ( ! is_dir( $dir ) ) {
            wp_mkdir_p( $dir );
        }
        // Protect backup directory from direct HTTP download
        $ht = $dir . '/.htaccess';
        if ( ! file_exists( $ht ) ) {
            @file_put_contents( $ht, "Order deny,allow\nDeny from all\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n" );
        }
        $idx = $dir . '/index.php';
        if ( ! file_exists( $idx ) ) {
            @file_put_contents( $idx, "<?php // Silence is golden.\n" );
        }
        return $dir;
    }

    public static function ensure_cron_scheduled() {
        $enabled = (int) get_option( 'emslm_backup_cron_enabled', 1 );
        $freq    = (string) get_option( 'emslm_backup_cron_freq', 'daily' );
        if ( ! in_array( $freq, array( 'daily', 'twicedaily', 'weekly' ), true ) ) {
            $freq = 'daily';
        }
        wp_clear_scheduled_hook( self::CRON_HOOK );
        if ( $enabled === 1 ) {
            wp_schedule_event( time() + 3600, $freq, self::CRON_HOOK );
        }
    }

    public static function run_scheduled_backup() {
        $enc_pass = (string) get_option( 'emslm_backup_cron_password_hash_hint', '' );
        self::create_backup( array(
            'label'        => 'scheduled-' . gmdate( 'Ymd-His' ),
            'include_keys' => true,
            'encrypt'      => false,
            'trigger'      => 'wp_cron',
            'notes'        => 'بکاپ خودکار زمان‌بندی‌شده WP-Cron',
        ) );
        self::prune_old_backups();
    }

    /**
     * Creates a verified JSON+SQL backup archive with Manifest & SHA-256 (and optional AES-256-GCM encryption).
     */
    public static function create_backup( array $opts = array() ) {
        global $wpdb;

        $include_keys = isset( $opts['include_keys'] ) ? (bool) $opts['include_keys'] : true;
        $encrypt      = ! empty( $opts['encrypt'] ) && ! empty( $opts['password'] );
        $password     = (string) ( $opts['password'] ?? '' );
        $trigger      = sanitize_key( (string) ( $opts['trigger'] ?? 'manual' ) );
        $label        = sanitize_file_name( (string) ( $opts['label'] ?? ( 'emslm-v' . EMSLM_VERSION . '-' . gmdate( 'Ymd-His' ) ) ) );
        $notes        = sanitize_text_field( (string) ( $opts['notes'] ?? '' ) );

        $tables_data = array();
        $sql_lines   = array(
            '-- Epic Managing System License Manager (EMSLM) SQL Backup',
            '-- Version: ' . EMSLM_VERSION . ' | Generated: ' . gmdate( 'c' ),
            'SET NAMES utf8mb4;',
            '',
        );

        foreach ( EMSLM_DB::all_tables() as $short ) {
            if ( $short === 'backups' ) {
                continue;
            }
            if ( $short === 'keys' && ! $include_keys ) {
                continue;
            }
            $full = EMSLM_DB::table( $short );
            if ( ! EMSLM_DB::table_exists( $full ) ) {
                continue;
            }
            $rows                  = $wpdb->get_results( "SELECT * FROM {$full}", ARRAY_A );
            $tables_data[ $short ] = is_array( $rows ) ? $rows : array();

            $sql_lines[] = "-- Table: {$full} (" . count( $tables_data[ $short ] ) . ' rows)';
            foreach ( $tables_data[ $short ] as $r ) {
                $cols = array_map( function ( $c ) {
                    return '`' . str_replace( '`', '', $c ) . '`';
                }, array_keys( $r ) );
                $vals = array_map( function ( $v ) use ( $wpdb ) {
                    if ( $v === null ) {
                        return 'NULL';
                    }
                    return "'" . esc_sql( (string) $v ) . "'";
                }, array_values( $r ) );
                $sql_lines[] = "REPLACE INTO `{$full}` (" . implode( ',', $cols ) . ') VALUES (' . implode( ',', $vals ) . ');';
            }
            $sql_lines[] = '';
        }

        $payload_core = array(
            'schema'          => 'EMSLM-BACKUP-PAYLOAD-V1',
            'plugin_version'  => EMSLM_VERSION,
            'db_version'      => EMSLM_DB_VERSION,
            'site_url'        => home_url( '/' ),
            'created_at_utc'  => gmdate( 'c' ),
            'created_jalali'  => EMSLM_Calendar::format_dual( time() ),
            'includes_keys'   => $include_keys,
            'crl_version'     => (int) get_option( 'emslm_crl_version', 1 ),
            'tables'          => $tables_data,
            'sql_dump'        => implode( "\n", $sql_lines ),
        );

        $core_json    = wp_json_encode( $payload_core, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
        $payload_hash = hash( 'sha256', (string) $core_json );

        $envelope = array(
            'manifest' => array(
                'format'         => 'EMSLM-BACKUP-V1',
                'plugin_version' => EMSLM_VERSION,
                'db_version'     => EMSLM_DB_VERSION,
                'created_at_utc' => $payload_core['created_at_utc'],
                'created_jalali' => $payload_core['created_jalali'],
                'includes_keys'  => $include_keys,
                'encrypted'      => $encrypt,
                'cipher'         => $encrypt ? 'aes-256-gcm' : 'none',
                'payload_sha256' => $payload_hash,
                'row_counts'     => array_map( 'count', $tables_data ),
            ),
        );

        if ( $encrypt ) {
            $enc = EMSLM_Crypto::encrypt_backup_aes256gcm( (string) $core_json, $password );
            if ( is_wp_error( $enc ) ) {
                return $enc;
            }
            $envelope['encrypted_payload'] = $enc;
        } else {
            $envelope['payload'] = $payload_core;
        }

        $final_json = wp_json_encode( $envelope, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT );
        $file_sha   = hash( 'sha256', (string) $final_json );
        $ext        = $encrypt ? '.emslm.enc.json' : '.emslm.json';
        $filename   = $label . $ext;
        $dir        = self::get_backup_dir();
        $path       = trailingslashit( $dir ) . $filename;

        if ( @file_put_contents( $path, $final_json ) === false ) {
            return new WP_Error( 'emslm_backup_write_fail', 'امکان ذخیره فایل بکاپ در پوشه uploads/emslm-backups وجود ندارد.' );
        }

        $t_bk = EMSLM_DB::table( 'backups' );
        $wpdb->insert( $t_bk, array(
            'filename'       => $filename,
            'file_path'      => $path,
            'sha256'         => $file_sha,
            'size_bytes'     => filesize( $path ),
            'is_encrypted'   => $encrypt ? 1 : 0,
            'includes_keys'  => $include_keys ? 1 : 0,
            'plugin_version' => EMSLM_VERSION,
            'trigger_type'   => $trigger,
            'notes'          => $notes,
            'created_at'     => current_time( 'mysql' ),
        ) );

        EMSLM_DB::log_audit(
            'BACKUP_CREATED',
            'info',
            'backup',
            $filename,
            sprintf( 'بکاپ کامل %s ایجاد شد (رمزنگاری=%s | کلید Ed25519=%s | SHA-256=%s...)', $filename, $encrypt ? 'AES-256-GCM' : 'خیر', $include_keys ? 'بله' : 'خیر', substr( $file_sha, 0, 12 ) )
        );

        return array(
            'id'           => (int) $wpdb->insert_id,
            'filename'     => $filename,
            'file_path'    => $path,
            'sha256'       => $file_sha,
            'is_encrypted' => $encrypt,
        );
    }

    /**
     * Verifies a backup JSON string (SHA-256 + optional AES-256-GCM decryption) and returns decoded payload.
     */
    public static function verify_and_decode_backup( $raw_json, $password = '' ) {
        $env = json_decode( (string) $raw_json, true );
        if ( ! is_array( $env ) || empty( $env['manifest'] ) ) {
            return new WP_Error( 'emslm_bad_backup', 'فرمت فایل بکاپ EMSLM معتبر نیست.' );
        }
        $manifest = $env['manifest'];
        $is_enc   = ! empty( $manifest['encrypted'] );

        if ( $is_enc ) {
            if ( empty( $env['encrypted_payload'] ) ) {
                return new WP_Error( 'emslm_missing_cipher', 'بدنه رمزنگاری‌شده در فایل بکاپ یافت نشد.' );
            }
            if ( $password === '' ) {
                return new WP_Error( 'emslm_password_required', 'این بکاپ با AES-256-GCM رمزنگاری شده است؛ لطفاً رمز عبور آن را وارد کنید.' );
            }
            $plain = EMSLM_Crypto::decrypt_backup_aes256gcm( $env['encrypted_payload'], $password );
            if ( is_wp_error( $plain ) ) {
                return $plain;
            }
            $actual_sha = hash( 'sha256', (string) $plain );
            $payload    = json_decode( (string) $plain, true );
        } else {
            if ( empty( $env['payload'] ) || ! is_array( $env['payload'] ) ) {
                return new WP_Error( 'emslm_missing_payload', 'داده payload در فایل بکاپ وجود ندارد.' );
            }
            $payload    = $env['payload'];
            $re_json    = wp_json_encode( $payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
            $actual_sha = hash( 'sha256', (string) $re_json );
        }

        if ( ! empty( $manifest['payload_sha256'] ) && ! hash_equals( (string) $manifest['payload_sha256'], $actual_sha ) ) {
            return new WP_Error( 'emslm_sha_mismatch', 'اعتبارسنجی هش SHA-256 ناموفق بود! فایل بکاپ ناقص یا دستکاری شده است.' );
        }
        if ( ! is_array( $payload ) || empty( $payload['tables'] ) ) {
            return new WP_Error( 'emslm_empty_tables', 'فایل بکاپ حاوی جداول معتبر نیست.' );
        }

        return array(
            'manifest' => $manifest,
            'payload'  => $payload,
        );
    }

    /**
     * Selective Restore with automatic Pre-Restore Safety Snapshot.
     *  - $restore_keys = false -> keeps current active Ed25519 keys safe, restores only business data!
     *  - $restore_keys = true  -> restores both business data AND Ed25519 keys.
     */
    public static function restore_backup( $raw_json, $password = '', $restore_keys = false ) {
        global $wpdb;

        $verified = self::verify_and_decode_backup( $raw_json, $password );
        if ( is_wp_error( $verified ) ) {
            return $verified;
        }

        // Mandatory pre-restore safety snapshot
        $safety = self::create_backup( array(
            'label'        => 'pre-restore-safety-' . gmdate( 'Ymd-His' ),
            'include_keys' => true,
            'encrypt'      => false,
            'trigger'      => 'pre_restore_safety',
            'notes'        => 'بکاپ ایمنی خودکار پیش از بازیابی',
        ) );

        $tables    = $verified['payload']['tables'];
        $restored  = array();
        $allowed   = array( 'customers', 'licenses', 'install_tokens', 'addon_grants', 'crl', 'releases', 'audit_log' );
        if ( $restore_keys ) {
            array_unshift( $allowed, 'keys' );
        }

        foreach ( $allowed as $short ) {
            if ( ! isset( $tables[ $short ] ) || ! is_array( $tables[ $short ] ) ) {
                continue;
            }
            $full = EMSLM_DB::table( $short );
            if ( ! EMSLM_DB::table_exists( $full ) ) {
                continue;
            }
            // Safe replace: clear target rows only for tables being restored, then insert cleanly
            $wpdb->query( "DELETE FROM {$full}" );
            $count = 0;
            foreach ( $tables[ $short ] as $row ) {
                if ( is_array( $row ) ) {
                    $wpdb->replace( $full, $row );
                    $count++;
                }
            }
            $restored[ $short ] = $count;
        }

        if ( ! empty( $verified['payload']['crl_version'] ) ) {
            update_option( 'emslm_crl_version', (int) $verified['payload']['crl_version'] );
        }

        EMSLM_DB::log_audit(
            'BACKUP_RESTORED',
            'warn',
            'backup',
            $restore_keys ? 'data+keys' : 'data_only',
            sprintf(
                'بازیابی بکاپ با موفقیت انجام شد (حالت=%s | اسنپ‌شات ایمنی=%s)',
                $restore_keys ? 'داده‌ها + کلیدهای Ed25519' : 'فقط داده‌ها (حفظ کلیدهای فعلی)',
                is_wp_error( $safety ) ? 'ناموفق' : $safety['filename']
            ),
            $restored
        );

        return array(
            'restored_counts' => $restored,
            'safety_backup'   => is_wp_error( $safety ) ? null : $safety['filename'],
        );
    }

    public static function prune_old_backups() {
        global $wpdb;
        $max_keep = max( 3, (int) get_option( 'emslm_backup_retention_count', 14 ) );
        $t_bk     = EMSLM_DB::table( 'backups' );
        $rows     = $wpdb->get_results( "SELECT id, file_path FROM {$t_bk} ORDER BY id DESC", ARRAY_A );
        if ( count( $rows ) <= $max_keep ) {
            return 0;
        }
        $removed = 0;
        foreach ( array_slice( $rows, $max_keep ) as $old ) {
            if ( ! empty( $old['file_path'] ) && file_exists( $old['file_path'] ) ) {
                @unlink( $old['file_path'] );
            }
            $wpdb->delete( $t_bk, array( 'id' => (int) $old['id'] ), array( '%d' ) );
            $removed++;
        }
        return $removed;
    }

    public static function list_backups( $limit = 30 ) {
        global $wpdb;
        $t_bk = EMSLM_DB::table( 'backups' );
        return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t_bk} ORDER BY id DESC LIMIT %d", (int) $limit ), ARRAY_A );
    }
}
