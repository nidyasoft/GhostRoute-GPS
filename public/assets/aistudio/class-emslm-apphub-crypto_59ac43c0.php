<?php
/**
 * Per-App Cryptographic Engine for EMSLM AppHub:
 *  - Isolated Ed25519 keypair generation, private key/seed import, and key rotation per app
 *  - Encrypted private key rest storage bound to WordPress AUTH_KEY / wp_salt('auth')
 *  - ELM-compatible Ed25519 compact token & offline .lic signing + signed API responses
 *  - Nonce/Timestamp anti-replay verification & sliding-window Rate Limiter
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class EMSLM_AppHub_Crypto {

    public static function has_sodium() {
        return function_exists( 'sodium_crypto_sign_detached' )
            && function_exists( 'sodium_crypto_sign_verify_detached' )
            && function_exists( 'sodium_crypto_sign_keypair' );
    }

    public static function base64url_encode( $raw ) {
        return rtrim( strtr( base64_encode( (string) $raw ), '+/', '-_' ), '=' );
    }

    public static function base64url_decode( $b64 ) {
        $b64 = strtr( trim( (string) $b64 ), '-_', '+/' );
        $pad = strlen( $b64 ) % 4;
        if ( $pad > 0 ) {
            $b64 .= str_repeat( '=', 4 - $pad );
        }
        $decoded = base64_decode( $b64, true );
        return ( $decoded === false ) ? '' : $decoded;
    }

    private static function storage_master_key() {
        $salt = function_exists( 'wp_salt' ) ? wp_salt( 'auth' ) : ( defined( 'AUTH_KEY' ) ? AUTH_KEY : 'emslm_apphub_fallback_key' );
        return hash( 'sha256', 'EMSLM_APPHUB_PRIV_WRAP|' . $salt, true );
    }

    public static function seal_private_key( $private_b64 ) {
        $private_b64 = trim( (string) $private_b64 );
        if ( $private_b64 === '' ) {
            return '';
        }
        if ( function_exists( 'openssl_encrypt' ) && in_array( 'aes-256-gcm', openssl_get_cipher_methods(), true ) ) {
            $key = self::storage_master_key();
            $iv  = random_bytes( 12 );
            $tag = '';
            $ct  = openssl_encrypt( $private_b64, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, 'APPHUB-SK-V1', 16 );
            if ( $ct !== false ) {
                return 'encgcm:' . base64_encode( $iv ) . ':' . base64_encode( $tag ) . ':' . base64_encode( $ct );
            }
        }
        return 'plainb64:' . base64_encode( $private_b64 );
    }

    public static function unseal_private_key( $stored ) {
        $stored = trim( (string) $stored );
        if ( $stored === '' ) {
            return '';
        }
        if ( strpos( $stored, 'encgcm:' ) === 0 ) {
            $parts = explode( ':', substr( $stored, 7 ), 3 );
            if ( count( $parts ) !== 3 ) {
                return '';
            }
            $iv  = base64_decode( $parts[0], true );
            $tag = base64_decode( $parts[1], true );
            $ct  = base64_decode( $parts[2], true );
            if ( $iv === false || $tag === false || $ct === false ) {
                return '';
            }
            $pt = openssl_decrypt( $ct, 'aes-256-gcm', self::storage_master_key(), OPENSSL_RAW_DATA, $iv, $tag, 'APPHUB-SK-V1' );
            return $pt !== false ? $pt : '';
        }
        if ( strpos( $stored, 'plainb64:' ) === 0 ) {
            $dec = base64_decode( substr( $stored, 9 ), true );
            return $dec !== false ? $dec : '';
        }
        return $stored;
    }

    public static function normalize_public_key( $raw_input ) {
        $clean = trim( (string) $raw_input );
        if ( $clean === '' || stripos( $clean, 'UNSET_' ) === 0 ) {
            return new WP_Error( 'apphub_empty_pubkey', 'کلید عمومی Ed25519 خالی یا تنظیم‌نشده است.' );
        }
        if ( preg_match( '/^[a-fA-F0-9]{64}$/', $clean ) ) {
            $bin = hex2bin( strtolower( $clean ) );
            return array(
                'public_hex' => strtolower( $clean ),
                'public_b64' => base64_encode( $bin ),
            );
        }
        $dec = base64_decode( $clean, true );
        if ( $dec !== false && strlen( $dec ) === SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES ) {
            return array(
                'public_hex' => bin2hex( $dec ),
                'public_b64' => base64_encode( $dec ),
            );
        }
        return new WP_Error( 'apphub_bad_pubkey', 'فرمت کلید عمومی Ed25519 نامعتبر است (باید ۶۴ کاراکتر Hex یا ۳۲ بایت Base64 باشد).' );
    }

    public static function generate_keypair( $seed_hex = '' ) {
        if ( class_exists( 'EMSLM_Crypto' ) ) {
            return EMSLM_Crypto::generate_keypair( $seed_hex );
        }
        if ( ! self::has_sodium() ) {
            return new WP_Error( 'apphub_no_sodium', 'افزونه PHP Libsodium فعال نیست.' );
        }
        $seed_hex = strtolower( preg_replace( '/[^a-fA-F0-9]/', '', (string) $seed_hex ) );
        if ( $seed_hex !== '' ) {
            if ( strlen( $seed_hex ) !== 64 ) {
                return new WP_Error( 'apphub_bad_seed', 'طول Seed باید دقیقاً ۶۴ کاراکتر Hex باشد.' );
            }
            $kp = sodium_crypto_sign_seed_keypair( hex2bin( $seed_hex ) );
        } else {
            $kp = sodium_crypto_sign_keypair();
        }
        $pk = sodium_crypto_sign_publickey( $kp );
        $sk = sodium_crypto_sign_secretkey( $kp );
        return array(
            'public_b64'  => base64_encode( $pk ),
            'public_hex'  => bin2hex( $pk ),
            'private_b64' => base64_encode( $sk ),
        );
    }

    public static function parse_secret_key( $raw_input ) {
        if ( class_exists( 'EMSLM_Crypto' ) ) {
            return EMSLM_Crypto::parse_secret_key( $raw_input );
        }
        return new WP_Error( 'apphub_no_crypto', 'ماژول EMSLM_Crypto در دسترس نیست.' );
    }

    public static function get_active_key( $app_id ) {
        global $wpdb;
        $t_keys = EMSLM_AppHub_DB::table( 'app_keys' );
        $row    = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$t_keys} WHERE app_id = %d AND is_active = 1 ORDER BY key_version DESC, id DESC LIMIT 1",
            (int) $app_id
        ), ARRAY_A );
        if ( ! $row ) {
            return null;
        }
        $row['private_key_b64'] = self::unseal_private_key( $row['private_key_enc'] ?? '' );
        return $row;
    }

    public static function get_all_public_keys( $app_id ) {
        global $wpdb;
        $t_keys = EMSLM_AppHub_DB::table( 'app_keys' );
        $rows   = $wpdb->get_results( $wpdb->prepare(
            "SELECT id, key_version, label, public_key_b64, public_key_hex, source, is_active, created_at, rotated_at,
                    (CASE WHEN private_key_enc != '' THEN 1 ELSE 0 END) AS has_private
             FROM {$t_keys} WHERE app_id = %d ORDER BY key_version DESC, id DESC",
            (int) $app_id
        ), ARRAY_A );
        return is_array( $rows ) ? $rows : array();
    }

    public static function store_new_keypair( $app_id, array $kp, $label = 'کلید امضای Ed25519', $source = 'generated' ) {
        global $wpdb;
        $t_apps = EMSLM_AppHub_DB::table( 'apps' );
        $t_keys = EMSLM_AppHub_DB::table( 'app_keys' );
        $now    = current_time( 'mysql' );
        $app_id = (int) $app_id;

        $max_ver = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(MAX(key_version), 0) FROM {$t_keys} WHERE app_id = %d", $app_id ) );
        $new_ver = $max_ver + 1;

        // If replacing an active public-only key of same public_key_hex without private key, update in-place cleanly
        $existing_pub_only = $wpdb->get_row( $wpdb->prepare(
            "SELECT id, key_version FROM {$t_keys} WHERE app_id = %d AND public_key_hex = %s AND private_key_enc = '' LIMIT 1",
            $app_id,
            strtolower( (string) $kp['public_hex'] )
        ), ARRAY_A );

        $sealed_sk = ! empty( $kp['private_b64'] ) ? self::seal_private_key( $kp['private_b64'] ) : '';

        if ( $existing_pub_only && $sealed_sk !== '' ) {
            $wpdb->update( $t_keys, array(
                'label'           => sanitize_text_field( $label ),
                'private_key_enc' => $sealed_sk,
                'source'          => sanitize_key( $source ),
                'is_active'       => 1,
            ), array( 'id' => (int) $existing_pub_only['id'] ) );
            $key_id  = (int) $existing_pub_only['id'];
            $new_ver = (int) $existing_pub_only['key_version'];
        } else {
            $wpdb->query( $wpdb->prepare(
                "UPDATE {$t_keys} SET is_active = 0, rotated_at = %s WHERE app_id = %d AND is_active = 1",
                $now,
                $app_id
            ) );
            $wpdb->insert( $t_keys, array(
                'app_id'          => $app_id,
                'key_version'     => $new_ver,
                'label'           => sanitize_text_field( $label ),
                'public_key_b64'  => (string) ( $kp['public_b64'] ?? '' ),
                'public_key_hex'  => strtolower( (string) ( $kp['public_hex'] ?? '' ) ),
                'private_key_enc' => $sealed_sk,
                'source'          => sanitize_key( $source ),
                'is_active'       => 1,
                'created_at'      => $now,
                'rotated_at'      => null,
            ) );
            $key_id = (int) $wpdb->insert_id;
        }

        $wpdb->update( $t_apps, array( 'active_key_id' => $key_id, 'updated_at' => $now ), array( 'id' => $app_id ) );
        EMSLM_AppHub_DB::audit( $app_id, 'key_stored', 'app_key', $key_id, array(
            'key_version' => $new_ver,
            'public_hex'  => strtolower( (string) ( $kp['public_hex'] ?? '' ) ),
            'source'      => $source,
            'has_private' => $sealed_sk !== '',
        ) );

        return array( 'id' => $key_id, 'key_version' => $new_ver, 'public_hex' => strtolower( (string) ( $kp['public_hex'] ?? '' ) ) );
    }

    public static function sign_for_app( $app_id, $prefix, array $payload ) {
        $key = self::get_active_key( $app_id );
        if ( ! $key || empty( $key['private_key_b64'] ) ) {
            return new WP_Error( 'apphub_missing_privkey', 'کلید خصوصی Ed25519 برای این اپلیکیشن ثبت نشده است. در تب «اپ‌ها و کلیدها» کلید خصوصی را ایمپورت یا جفت‌کلید جدید تولید کنید.' );
        }
        $payload['key_ver'] = (int) $key['key_version'];
        if ( class_exists( 'EMSLM_Crypto' ) ) {
            $signed = EMSLM_Crypto::sign_payload( $prefix, $payload, $key['private_key_b64'] );
        } else {
            return new WP_Error( 'apphub_no_crypto', 'ماژول رمزنگاری یافت نشد.' );
        }
        if ( is_wp_error( $signed ) ) {
            return $signed;
        }
        $signed['key_version'] = (int) $key['key_version'];
        $signed['public_hex']  = (string) $key['public_key_hex'];
        return $signed;
    }

    public static function sign_api_response_envelope( $app_id, array $body ) {
        $key = self::get_active_key( $app_id );
        if ( ! $key || empty( $key['private_key_b64'] ) || ! self::has_sodium() ) {
            return array( 'data' => $body, 'signature' => '', 'key_version' => 0 );
        }
        $sk = base64_decode( $key['private_key_b64'], true );
        if ( $sk === false || strlen( $sk ) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES ) {
            return array( 'data' => $body, 'signature' => '', 'key_version' => 0 );
        }
        $canonical = self::base64url_encode( wp_json_encode( $body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
        $sig       = self::base64url_encode( sodium_crypto_sign_detached( $canonical, $sk ) );
        return array(
            'data'        => $body,
            'canonical'   => $canonical,
            'signature'   => $sig,
            'key_version' => (int) $key['key_version'],
        );
    }

    public static function verify_compact_for_app( $app_id, $compact ) {
        $keys = self::get_all_public_keys( $app_id );
        foreach ( $keys as $k ) {
            if ( ! empty( $k['public_key_hex'] ) && class_exists( 'EMSLM_Crypto' ) && EMSLM_Crypto::verify_compact( $compact, $k['public_key_hex'] ) ) {
                return true;
            }
        }
        return false;
    }

    /**
     * Anti-replay nonce/timestamp validator. Rejects stale or replayed nonces within window.
     */
    public static function check_replay_guard( $nonce, $timestamp, $window_seconds = 300 ) {
        $nonce = trim( (string) $nonce );
        $ts    = (int) $timestamp;
        if ( $nonce === '' && $ts === 0 ) {
            // Legacy minimal ELM clients may omit headers unless strict replay is turned on per-app
            return array( 'checked' => false, 'ok' => true );
        }
        $now = time();
        if ( $ts <= 0 || abs( $now - $ts ) > max( 30, (int) $window_seconds ) ) {
            return array( 'checked' => true, 'ok' => false, 'code' => 'apphub_stale_timestamp', 'message' => 'اختلاف زمان درخواست بیش از بازه مجاز است.' );
        }
        if ( strlen( $nonce ) < 8 ) {
            return array( 'checked' => true, 'ok' => false, 'code' => 'apphub_bad_nonce', 'message' => 'Nonce امنیتی نامعتبر است.' );
        }
        $cache_key = 'apphub_nonce_' . md5( $nonce . '|' . $ts );
        if ( get_transient( $cache_key ) ) {
            return array( 'checked' => true, 'ok' => false, 'code' => 'apphub_replay_detected', 'message' => 'درخواست تکراری (Replay) مسدود شد.' );
        }
        set_transient( $cache_key, 1, max( 60, (int) $window_seconds + 30 ) );
        return array( 'checked' => true, 'ok' => true );
    }

    /**
     * Sliding-window IP + key rate limiter.
     */
    public static function check_rate_limit( $bucket_key, $limit_per_min = 60 ) {
        $limit = max( 5, (int) $limit_per_min );
        $tkey  = 'apphub_rl_' . md5( $bucket_key );
        $cur   = get_transient( $tkey );
        if ( ! is_array( $cur ) ) {
            set_transient( $tkey, array( 'count' => 1, 'reset' => time() + 60 ), 65 );
            return true;
        }
        if ( (int) $cur['count'] >= $limit ) {
            return false;
        }
        $ttl = max( 5, (int) $cur['reset'] - time() );
        set_transient( $tkey, array( 'count' => (int) $cur['count'] + 1, 'reset' => (int) $cur['reset'] ), $ttl );
        return true;
    }

    public static function random_code( $prefix, $groups = 4, $len = 4 ) {
        if ( class_exists( 'EMSLM_Crypto' ) ) {
            return EMSLM_Crypto::random_token_code( $prefix, $groups, $len );
        }
        return strtoupper( $prefix ) . '-' . strtoupper( substr( bin2hex( random_bytes( 12 ) ), 0, 16 ) );
    }
}
