<?php
/**
 * Cryptographic Core for EMSLM:
 *  1. Ed25519 Libsodium Signing & Verification (100% compatible with Epic Node.js server)
 *  2. AES-256-GCM + PBKDF2-SHA256 Authenticated Encryption for Database Backups
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class EMSLM_Crypto {

    public static function has_sodium() {
        return function_exists( 'sodium_crypto_sign_detached' )
            && function_exists( 'sodium_crypto_sign_verify_detached' )
            && function_exists( 'sodium_crypto_sign_keypair' );
    }

    public static function has_openssl_gcm() {
        return function_exists( 'openssl_encrypt' )
            && in_array( 'aes-256-gcm', openssl_get_cipher_methods(), true );
    }

    public static function base64url_encode( $raw ) {
        return rtrim( strtr( base64_encode( $raw ), '+/', '-_' ), '=' );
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

    /**
     * Generates a fresh Ed25519 keypair (or deterministic from 64-hex seed).
     * Returns ['public_b64', 'public_hex', 'private_b64']
     */
    public static function generate_keypair( $seed_hex = '' ) {
        if ( ! self::has_sodium() ) {
            return new WP_Error( 'emslm_no_sodium', 'افزونه PHP Libsodium روی این سرور فعال نیست.' );
        }
        $seed_hex = strtolower( preg_replace( '/[^a-fA-F0-9]/', '', (string) $seed_hex ) );
        if ( ! empty( $seed_hex ) ) {
            if ( strlen( $seed_hex ) !== 64 ) {
                return new WP_Error( 'emslm_bad_seed', 'طول Seed باید دقیقاً ۶۴ کاراکتر Hex (۳۲ بایت) باشد.' );
            }
            $seed = hex2bin( $seed_hex );
            $kp   = sodium_crypto_sign_seed_keypair( $seed );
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

    /**
     * Imports a 64-byte secret key (Base64 or 128-hex) OR 32-byte seed (64-hex) and derives its public key.
     */
    public static function parse_secret_key( $raw_input ) {
        if ( ! self::has_sodium() ) {
            return new WP_Error( 'emslm_no_sodium', 'افزونه PHP Libsodium روی این سرور فعال نیست.' );
        }
        $clean = trim( (string) $raw_input );
        $hex   = strtolower( preg_replace( '/[^a-fA-F0-9]/', '', $clean ) );

        // Case 1: 64-char hex seed (32 bytes)
        if ( strlen( $hex ) === 64 && strlen( $clean ) === 64 ) {
            return self::generate_keypair( $hex );
        }

        // Case 2: 128-char hex full Ed25519 secret key (64 bytes)
        if ( strlen( $hex ) === 128 && strlen( $clean ) === 128 ) {
            $sk = hex2bin( $hex );
            $pk = sodium_crypto_sign_publickey_from_secretkey( $sk );
            return array(
                'public_b64'  => base64_encode( $pk ),
                'public_hex'  => bin2hex( $pk ),
                'private_b64' => base64_encode( $sk ),
            );
        }

        // Case 3: Base64 encoded 64-byte secret key (or 32-byte seed)
        $raw = base64_decode( $clean, true );
        if ( $raw !== false ) {
            if ( strlen( $raw ) === SODIUM_CRYPTO_SIGN_SECRETKEYBYTES ) {
                $pk = sodium_crypto_sign_publickey_from_secretkey( $raw );
                return array(
                    'public_b64'  => base64_encode( $pk ),
                    'public_hex'  => bin2hex( $pk ),
                    'private_b64' => base64_encode( $raw ),
                );
            }
            if ( strlen( $raw ) === SODIUM_CRYPTO_SIGN_SEEDBYTES ) {
                $kp = sodium_crypto_sign_seed_keypair( $raw );
                $pk = sodium_crypto_sign_publickey( $kp );
                $sk = sodium_crypto_sign_secretkey( $kp );
                return array(
                    'public_b64'  => base64_encode( $pk ),
                    'public_hex'  => bin2hex( $pk ),
                    'private_b64' => base64_encode( $sk ),
                );
            }
        }

        return new WP_Error( 'emslm_invalid_key', 'فرمت کلید خصوصی نامعتبر است. فرمت مجاز: کلید ۶۴ بایتی Base64، کلید ۱۲۸ کاراکتری Hex یا Seed ۶۴ کاراکتری Hex.' );
    }

    /**
     * Signs a payload array using the EXACT contract expected by Epic Node.js server:
     *   canonicalB64 = base64url(json(payload))
     *   sigRaw       = sodium_crypto_sign_detached(canonicalB64, secretKey64Bytes)
     *   compact      = PREFIX.canonicalB64.base64url(sigRaw)
     *   envelope     = { format, canonicalPayloadB64, signature, payload }
     */
    public static function sign_payload( $prefix, array $payload, $private_b64 ) {
        if ( ! self::has_sodium() ) {
            return new WP_Error( 'emslm_no_sodium', 'افزونه PHP Libsodium برای امضای Ed25519 فعال نیست.' );
        }
        $sk = base64_decode( trim( (string) $private_b64 ), true );
        if ( $sk === false || strlen( $sk ) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES ) {
            return new WP_Error( 'emslm_missing_privkey', 'کلید خصوصی معتبر Ed25519 ثبت نشده است. ابتدا در تب تنظیمات کلید را ایمپورت یا تولید کنید.' );
        }

        $json = wp_json_encode( $payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
        if ( ! is_string( $json ) || $json === '' ) {
            return new WP_Error( 'emslm_json_error', 'خطا در تبدیل ساختار لایسنس به JSON.' );
        }

        $canonical_b64 = self::base64url_encode( $json );
        $sig_raw       = sodium_crypto_sign_detached( $canonical_b64, $sk );
        $sig_b64       = self::base64url_encode( $sig_raw );
        $compact       = $prefix . '.' . $canonical_b64 . '.' . $sig_b64;

        $envelope = array(
            'format'              => $prefix,
            'canonicalPayloadB64' => $canonical_b64,
            'signature'           => $sig_b64,
            'payload'             => $payload,
        );

        return array(
            'compact'       => $compact,
            'envelope'      => $envelope,
            'envelope_json' => wp_json_encode( $envelope, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ),
        );
    }

    /**
     * Verifies a compact token ("PREFIX.canonicalB64.sigB64") against a 64-hex public key.
     */
    public static function verify_compact( $compact, $public_hex ) {
        if ( ! self::has_sodium() ) {
            return false;
        }
        $parts = explode( '.', trim( (string) $compact ) );
        if ( count( $parts ) !== 3 ) {
            return false;
        }
        $pk = @hex2bin( strtolower( trim( (string) $public_hex ) ) );
        if ( $pk === false || strlen( $pk ) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES ) {
            return false;
        }
        $sig_raw = self::base64url_decode( $parts[2] );
        if ( strlen( $sig_raw ) !== SODIUM_CRYPTO_SIGN_BYTES ) {
            return false;
        }
        return sodium_crypto_sign_verify_detached( $sig_raw, $parts[1], $pk );
    }

    /**
     * Encrypts backup JSON using AES-256-GCM + PBKDF2-SHA256 (120,000 iterations).
     */
    public static function encrypt_backup_aes256gcm( $plaintext, $password ) {
        if ( ! self::has_openssl_gcm() ) {
            return new WP_Error( 'emslm_no_openssl', 'افزونه PHP OpenSSL با پشتیبانی AES-256-GCM فعال نیست.' );
        }
        $password = (string) $password;
        if ( strlen( $password ) < 8 ) {
            return new WP_Error( 'emslm_weak_pass', 'رمز عبور رمزنگاری بکاپ باید حداقل ۸ کاراکتر باشد.' );
        }

        $salt       = random_bytes( 16 );
        $iv         = random_bytes( 12 );
        $iterations = 120000;
        $key        = hash_pbkdf2( 'sha256', $password, $salt, $iterations, 32, true );
        $tag        = '';
        $ciphertext = openssl_encrypt( $plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, 'EMSLM-BACKUP-V1', 16 );

        if ( $ciphertext === false ) {
            return new WP_Error( 'emslm_encrypt_fail', 'خطا در رمزنگاری بکاپ با الگوریتم AES-256-GCM.' );
        }

        return array(
            'format'     => 'EMSLM-ENCRYPTED-BACKUP-V1',
            'cipher'     => 'aes-256-gcm',
            'kdf'        => 'pbkdf2-sha256',
            'iterations' => $iterations,
            'salt_b64'   => base64_encode( $salt ),
            'iv_b64'     => base64_encode( $iv ),
            'tag_b64'    => base64_encode( $tag ),
            'aad'        => 'EMSLM-BACKUP-V1',
            'data_b64'   => base64_encode( $ciphertext ),
            'sha256_enc' => hash( 'sha256', $ciphertext ),
        );
    }

    /**
     * Decrypts an AES-256-GCM encrypted backup wrapper.
     */
    public static function decrypt_backup_aes256gcm( array $wrapper, $password ) {
        if ( ! self::has_openssl_gcm() ) {
            return new WP_Error( 'emslm_no_openssl', 'افزونه PHP OpenSSL با پشتیبانی AES-256-GCM فعال نیست.' );
        }
        if ( empty( $wrapper['salt_b64'] ) || empty( $wrapper['iv_b64'] ) || empty( $wrapper['tag_b64'] ) || empty( $wrapper['data_b64'] ) ) {
            return new WP_Error( 'emslm_bad_enc', 'ساختار فایل بکاپ رمزنگاری‌شده ناقص است.' );
        }

        $salt       = base64_decode( $wrapper['salt_b64'], true );
        $iv         = base64_decode( $wrapper['iv_b64'], true );
        $tag        = base64_decode( $wrapper['tag_b64'], true );
        $ciphertext = base64_decode( $wrapper['data_b64'], true );
        $iterations = max( 10000, (int) ( $wrapper['iterations'] ?? 120000 ) );
        $aad        = (string) ( $wrapper['aad'] ?? 'EMSLM-BACKUP-V1' );

        if ( ! empty( $wrapper['sha256_enc'] ) && ! hash_equals( $wrapper['sha256_enc'], hash( 'sha256', $ciphertext ) ) ) {
            return new WP_Error( 'emslm_tampered_enc', 'هش SHA-256 بدنه رمزنگاری‌شده بکاپ مطابقت ندارد (فایل خراب یا دستکاری شده است).' );
        }

        $key       = hash_pbkdf2( 'sha256', (string) $password, $salt, $iterations, 32, true );
        $plaintext = openssl_decrypt( $ciphertext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, $aad );

        if ( $plaintext === false ) {
            return new WP_Error( 'emslm_wrong_pass', 'رمز عبور نادرست است یا فایل بکاپ دستکاری شده است (خطای GCM Auth Tag).' );
        }
        return $plaintext;
    }

    /**
     * Helper to generate secure serials and license keys.
     */
    public static function random_token_code( $prefix, $groups = 4, $group_len = 4 ) {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $max      = strlen( $alphabet ) - 1;
        $parts    = array();
        for ( $g = 0; $g < $groups; $g++ ) {
            $seg = '';
            for ( $i = 0; $i < $group_len; $i++ ) {
                $seg .= $alphabet[ random_int( 0, $max ) ];
            }
            $parts[] = $seg;
        }
        return strtoupper( $prefix ) . '-' . implode( '-', $parts );
    }
}
