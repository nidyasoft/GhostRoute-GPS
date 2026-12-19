<?php
/**
 * Independent AES-256-GCM Encrypted Backup & Restore Manager strictly for AppHub tables & keys.
 * Completely isolated from Epic Managing System enterprise backups.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class EMSLM_AppHub_Backup {

    public static function get_backup_dir() {
        $up  = wp_upload_dir();
        $dir = trailingslashit( $up['basedir'] ) . 'emslm-apphub-backups';
        if ( ! is_dir( $dir ) ) {
            @wp_mkdir_p( $dir );
            @file_put_contents( $dir . '/.htaccess', "Deny from all\n" );
            @file_put_contents( $dir . '/index.php', "<?php // Silence is golden\n" );
        }
        return $dir;
    }

    public static function export_tables_snapshot() {
        global $wpdb;
        $tables = array();
        $counts = array();
        foreach ( EMSLM_AppHub_DB::all_tables() as $short ) {
            if ( $short === 'app_backups' ) {
                continue;
            }
            $t = EMSLM_AppHub_DB::table( $short );
            if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t ) ) === $t ) {
                $rows             = $wpdb->get_results( "SELECT * FROM {$t} ORDER BY id ASC", ARRAY_A );
                $tables[ $short ] = is_array( $rows ) ? $rows : array();
                $counts[ $short ] = count( $tables[ $short ] );
            }
        }
        return array(
            'format'     => 'EMSLM-APPHUB-BACKUP-V1',
            'created_at' => gmdate( 'c' ),
            'site_url'   => home_url( '/' ),
            'counts'     => $counts,
            'tables'     => $tables,
        );
    }

    public static function create_backup( $label = 'manual', $password = '' ) {
        global $wpdb;
        $snap     = self::export_tables_snapshot();
        $json     = wp_json_encode( $snap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
        $encrypt  = trim( (string) $password ) !== '';
        $out_body = $json;

        if ( $encrypt ) {
            if ( ! class_exists( 'EMSLM_Crypto' ) ) {
                return new WP_Error( 'apphub_no_crypto', 'ماژول EMSLM_Crypto یافت نشد.' );
            }
            $enc = EMSLM_Crypto::encrypt_backup_aes256gcm( $json, $password );
            if ( is_wp_error( $enc ) ) {
                return $enc;
            }
            $out_body = wp_json_encode( $enc, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
        }

        $safe_lbl = sanitize_file_name( $label ?: 'apphub-backup' );
        $ext      = $encrypt ? '.apphub.enc.json' : '.apphub.json';
        $filename = $safe_lbl . '-' . gmdate( 'Ymd-His' ) . $ext;
        $path     = trailingslashit( self::get_backup_dir() ) . $filename;
        $written  = @file_put_contents( $path, $out_body );
        if ( $written === false ) {
            return new WP_Error( 'apphub_write_fail', 'نوشتن فایل بکاپ در سرور ناموفق بود.' );
        }

        $t_bkp = EMSLM_AppHub_DB::table( 'app_backups' );
        $wpdb->insert( $t_bkp, array(
            'label'             => sanitize_text_field( $label ),
            'filename'          => $filename,
            'is_encrypted'      => $encrypt ? 1 : 0,
            'size_bytes'        => (int) filesize( $path ),
            'sha256'            => hash_file( 'sha256', $path ),
            'table_counts_json' => wp_json_encode( $snap['counts'] ),
            'created_by'        => function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0,
            'created_at'        => current_time( 'mysql' ),
        ) );

        EMSLM_AppHub_DB::audit( 0, 'backup_created', 'backup', $filename, array( 'encrypted' => $encrypt, 'counts' => $snap['counts'] ) );
        return array(
            'id'        => (int) $wpdb->insert_id,
            'filename'  => $filename,
            'path'      => $path,
            'encrypted' => $encrypt,
            'counts'    => $snap['counts'],
        );
    }

    /**
     * Generates a ready-to-download plain JSON backup string (no AES password required).
     */
    public static function export_plain_json_string() {
        $snap = self::export_tables_snapshot();
        return wp_json_encode( $snap, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
    }

    public static function restore_from_json_string( $raw_content, $password = '', $merge_duplicate_plans = true ) {
        global $wpdb;
        EMSLM_AppHub_DB::maybe_ensure_schema_extensions();
        $decoded = json_decode( (string) $raw_content, true );
        if ( ! is_array( $decoded ) ) {
            return new WP_Error( 'apphub_bad_bkp', 'فایل بکاپ JSON معتبر نیست.' );
        }

        if ( isset( $decoded['format'] ) && $decoded['format'] === 'EMSLM-ENCRYPTED-BACKUP-V1' ) {
            if ( ! class_exists( 'EMSLM_Crypto' ) ) {
                return new WP_Error( 'apphub_no_crypto', 'ماژول EMSLM_Crypto یافت نشد.' );
            }
            $pt = EMSLM_Crypto::decrypt_backup_aes256gcm( $decoded, $password );
            if ( is_wp_error( $pt ) ) {
                return $pt;
            }
            $decoded = json_decode( $pt, true );
        }

        if ( ! is_array( $decoded ) || ( $decoded['format'] ?? '' ) !== 'EMSLM-APPHUB-BACKUP-V1' || empty( $decoded['tables'] ) ) {
            return new WP_Error( 'apphub_bad_schema', 'ساختار بکاپ متعلق به AppHub نیست.' );
        }

        $restored = array();
        foreach ( $decoded['tables'] as $short => $rows ) {
            if ( ! in_array( $short, EMSLM_AppHub_DB::all_tables(), true ) || ! is_array( $rows ) ) {
                continue;
            }
            $t     = EMSLM_AppHub_DB::table( $short );
            $cols  = $wpdb->get_col( "SHOW COLUMNS FROM {$t}", 0 );
            $count = 0;
            foreach ( $rows as $row ) {
                if ( ! is_array( $row ) || empty( $row ) ) {
                    continue;
                }
                if ( is_array( $cols ) && ! empty( $cols ) ) {
                    $row = array_intersect_key( $row, array_flip( $cols ) );
                }
                if ( $wpdb->replace( $t, $row ) !== false ) {
                    $count++;
                }
            }
            $restored[ $short ] = $count;
        }
        if ( $merge_duplicate_plans ) {
            EMSLM_AppHub_DB::consolidate_ghostroute_exact_skus( true );
        }
        EMSLM_AppHub_DB::audit( 0, 'backup_restored', 'backup', 'manual', $restored );
        return $restored;
    }
}
