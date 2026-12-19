<?php
/**
 * Multi-Format App Manifest & Config Analyzer for EMSLM AppHub.
 * Supports:
 *  1. .env / .env.example (GhostRoute-GPS format: DISTRIBUTION_CHANNEL, BAZAAR_RSA_PUBLIC_KEY, ELM_*)
 *  2. Standard elm-app-manifest.json
 *  3. Android build.gradle / build.gradle.kts & AndroidManifest.xml
 *  4. Ready-to-paste .env & Kotlin AppLicenseConfig.kt code generators
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class EMSLM_AppHub_Manifest {

    public static function get_ghostroute_env_sample() {
        return <<<'ENV'
# DISTRIBUTION_CHANNEL: Controls store-specific compliance and payment behavior.
# Valid values:
#   CAFE_BAZAAR    -> Uses Poolakey 2.2.0 in-app billing, Bazaar rate/share links,
#                     and disables external payment/APK export links.
#   DIRECT_WEBSITE -> Direct distribution via yektap.ir with ELM license & APK share.
DISTRIBUTION_CHANNEL=DIRECT_WEBSITE

# BAZAAR_RSA_PUBLIC_KEY: Base64 RSA Public Key from Cafe Bazaar Developer Panel
# (Pishkhan -> In-App Billing -> RSA Key). Used by Poolakey SecurityCheck.Enable.
BAZAAR_RSA_PUBLIC_KEY=UNSET_BAZAAR_RSA_PUBLIC_KEY

# ELM_API_BASE_URL: Base HTTPS URL for Epic License Manager (WordPress/WooCommerce).
ELM_API_BASE_URL=https://yektap.ir

# ELM_PRODUCT_SLUG: Product slug configured in Epic License Manager on yektap.ir.
ELM_PRODUCT_SLUG=epic-ghost-gps

# ELM_ED25519_PUBLIC_KEY: Base64 or Hex Ed25519 public key issued by ELM for
# offline cryptographic verification of signed license tokens.
ELM_ED25519_PUBLIC_KEY=f2de472428e9378c6fa0b9936ab235e2f93bc919ecdcd8ed8ac2c0f0a1edfffb
ENV;
    }

    public static function get_music_player_manifest_sample() {
        return <<<'JSON'
{
  "schema_version": "1.0",
  "app_slug": "epic-music-player",
  "app_name": "Epic Music Player",
  "platform": "android",
  "license_mode": "method2_trial",
  "trial_days": 30,
  "offline_grace_days": 5,
  "api_base": "https://yektap.ir/wp-json/elm/v1",
  "fallback_base": "https://yektap.ir/?rest_route=/elm/v1",
  "purchase_url": "https://yektap.ir/?product=%d9%84%d8%a7%db%8c%d8%b3%d9%86%d8%b3-%d9%85%d9%88%d8%b2%db%8c%da%a9-%d9%be%d9%84%db%8c%d8%b1-%d8%a7%d9%be%db%8c%da%a9-epic-music-player",
  "gated_features": [
    "MusicCutterScreen",
    "HiddenSongs",
    "EqualizerScreen",
    "AdvancedFeaturesScreen"
  ],
  "signing_alg": "ed25519",
  "public_key_hex": "77715c15aaff120a4e096b6c81c2896896e609ad7081e3781a3b1e18ef64b5ea",
  "public_key_b64": "d3FcFar/EgpOCWtsgcKJaJbmCa1wgeN4GjseGO9kteo="
}
JSON;
    }

    /**
     * Parses any supplied format (.env, json, gradle, xml, or auto-detect) and validates keys/URLs.
     */
    public static function analyze( $raw_text, $format = 'auto' ) {
        $raw_text = trim( (string) $raw_text );
        if ( $raw_text === '' ) {
            return new WP_Error( 'apphub_empty_manifest', 'محتوای مانیفست یا فایل پیکربندی خالی است.' );
        }

        if ( $format === 'auto' ) {
            $first = substr( ltrim( $raw_text ), 0, 1 );
            if ( $first === '{' || $first === '[' ) {
                $format = 'json';
            } elseif ( strpos( $raw_text, '<manifest' ) !== false || strpos( $raw_text, 'xmlns:android' ) !== false ) {
                $format = 'android_manifest';
            } elseif ( strpos( $raw_text, 'applicationId' ) !== false || strpos( $raw_text, 'buildConfigField' ) !== false ) {
                $format = 'gradle';
            } else {
                $format = 'env';
            }
        }

        $out = array(
            'detected_format'  => $format,
            'app_name'         => '',
            'app_slug'         => '',
            'package_name'     => '',
            'description'      => '',
            'default_channel'  => 'DIRECT_WEBSITE',
            'api_base_url'     => '',
            'ed25519_pub_raw'  => '',
            'ed25519_pub_hex'  => '',
            'ed25519_pub_b64'  => '',
            'bazaar_rsa_pub'   => '',
            'myket_rsa_pub'    => '',
            'version_name'     => '',
            'version_code'     => 1,
            'channels'         => array(),
            'plans'            => array(),
            'warnings'         => array(),
            'errors'           => array(),
        );

        switch ( $format ) {
            case 'json':
                self::parse_json_manifest( $raw_text, $out );
                break;
            case 'gradle':
                self::parse_gradle( $raw_text, $out );
                break;
            case 'android_manifest':
                self::parse_android_manifest( $raw_text, $out );
                break;
            default:
                self::parse_env( $raw_text, $out );
                break;
        }

        self::validate_extracted( $out );
        return $out;
    }

    private static function parse_env( $raw, array &$out ) {
        $vars  = array();
        $lines = preg_split( '/\r?\n/', $raw );
        foreach ( $lines as $line ) {
            $line = trim( $line );
            if ( $line === '' || strpos( $line, '#' ) === 0 ) {
                continue;
            }
            if ( preg_match( '/^([A-Za-z0-9_]+)\s*=\s*(.*)$/', $line, $m ) ) {
                $k = strtoupper( $m[1] );
                $v = trim( $m[2] );
                if ( ( substr( $v, 0, 1 ) === '"' && substr( $v, -1 ) === '"' ) || ( substr( $v, 0, 1 ) === "'" && substr( $v, -1 ) === "'" ) ) {
                    $v = substr( $v, 1, -1 );
                }
                $vars[ $k ] = $v;
            }
        }

        if ( ! empty( $vars['DISTRIBUTION_CHANNEL'] ) ) {
            $ch = strtoupper( $vars['DISTRIBUTION_CHANNEL'] );
            $out['default_channel'] = $ch;
            $out['channels'][]      = $ch;
        }
        if ( ! empty( $vars['ELM_PRODUCT_SLUG'] ) ) {
            $out['app_slug'] = sanitize_title( $vars['ELM_PRODUCT_SLUG'] );
            $out['app_name'] = ucwords( str_replace( array( '-', '_' ), ' ', $out['app_slug'] ) );
        }
        if ( ! empty( $vars['ELM_APP_NAME'] ) ) {
            $out['app_name'] = sanitize_text_field( $vars['ELM_APP_NAME'] );
        }
        if ( ! empty( $vars['ANDROID_PACKAGE_NAME'] ) || ! empty( $vars['APPLICATION_ID'] ) ) {
            $out['package_name'] = sanitize_text_field( $vars['ANDROID_PACKAGE_NAME'] ?? $vars['APPLICATION_ID'] );
        }
        if ( ! empty( $vars['ELM_API_BASE_URL'] ) ) {
            $out['api_base_url'] = esc_url_raw( $vars['ELM_API_BASE_URL'] );
        }
        if ( ! empty( $vars['ELM_ED25519_PUBLIC_KEY'] ) ) {
            $out['ed25519_pub_raw'] = trim( $vars['ELM_ED25519_PUBLIC_KEY'] );
        }
        if ( ! empty( $vars['BAZAAR_RSA_PUBLIC_KEY'] ) ) {
            $val = trim( $vars['BAZAAR_RSA_PUBLIC_KEY'] );
            if ( stripos( $val, 'UNSET_' ) !== 0 ) {
                $out['bazaar_rsa_pub'] = $val;
            } else {
                $out['warnings'][] = 'مقدار BAZAAR_RSA_PUBLIC_KEY روی مقدار پیش‌فرض تنظیم‌نشده (UNSET) قرار دارد.';
            }
            if ( ! in_array( 'CAFE_BAZAAR', $out['channels'], true ) ) {
                $out['channels'][] = 'CAFE_BAZAAR';
            }
        }
        if ( ! empty( $vars['MYKET_RSA_PUBLIC_KEY'] ) && stripos( $vars['MYKET_RSA_PUBLIC_KEY'], 'UNSET_' ) !== 0 ) {
            $out['myket_rsa_pub'] = trim( $vars['MYKET_RSA_PUBLIC_KEY'] );
            $out['channels'][]    = 'MYKET';
        }
        if ( ! in_array( 'DIRECT_WEBSITE', $out['channels'], true ) ) {
            $out['channels'][] = 'DIRECT_WEBSITE';
        }
    }

    private static function parse_json_manifest( $raw, array &$out ) {
        $data = json_decode( $raw, true );
        if ( ! is_array( $data ) ) {
            $out['errors'][] = 'فایل JSON معتبر نیست.';
            return;
        }
        $out['app_slug']        = sanitize_title( (string) ( $data['app_slug'] ?? $data['slug'] ?? $data['product_slug'] ?? '' ) );
        $out['app_name']        = sanitize_text_field( (string) ( $data['app_name'] ?? $data['name'] ?? '' ) );
        $out['package_name']    = sanitize_text_field( (string) ( $data['package_name'] ?? $data['applicationId'] ?? '' ) );
        $out['description']     = sanitize_textarea_field( (string) ( $data['description'] ?? '' ) );
        $out['default_channel'] = strtoupper( sanitize_key( (string) ( $data['default_channel'] ?? 'DIRECT_WEBSITE' ) ) );

        // Parse ELM v1.0 manifest format (`api_base`, `fallback_base`, `public_key_hex`, `public_key_b64`, `gated_features`, `purchase_url`)
        $raw_api = (string) ( $data['api_base_url'] ?? $data['elm_api_base_url'] ?? $data['api_base'] ?? '' );
        if ( $raw_api !== '' && preg_match( '#^(https?://[^/]+)#i', $raw_api, $m_host ) ) {
            // Strip /wp-json/... suffix for root base URL while keeping explicit URL if custom
            if ( strpos( $raw_api, '/wp-json/' ) !== false ) {
                $raw_api = $m_host[1];
            }
        }
        $out['api_base_url']    = esc_url_raw( $raw_api );
        $out['ed25519_pub_raw'] = trim( (string) ( $data['ed25519_public_key'] ?? $data['public_key'] ?? $data['public_key_hex'] ?? $data['public_key_b64'] ?? '' ) );
        $out['bazaar_rsa_pub']  = trim( (string) ( $data['bazaar_rsa_public_key'] ?? ( $data['channels']['CAFE_BAZAAR']['rsa_public_key'] ?? '' ) ) );
        $out['myket_rsa_pub']   = trim( (string) ( $data['myket_rsa_public_key'] ?? ( $data['channels']['MYKET']['rsa_public_key'] ?? '' ) ) );
        $out['version_name']    = sanitize_text_field( (string) ( $data['version_name'] ?? '1.0.0' ) );
        $out['version_code']    = max( 1, (int) ( $data['version_code'] ?? 1 ) );
        $out['purchase_url']    = esc_url_raw( (string) ( $data['purchase_url'] ?? '' ) );
        $out['license_mode']    = sanitize_key( (string) ( $data['license_mode'] ?? '' ) );
        $out['gated_features']  = is_array( $data['gated_features'] ?? null ) ? array_map( 'sanitize_text_field', $data['gated_features'] ) : array();

        if ( ! empty( $data['channels'] ) && is_array( $data['channels'] ) ) {
            foreach ( $data['channels'] as $k => $v ) {
                $ch = is_string( $k ) ? strtoupper( $k ) : strtoupper( (string) $v );
                if ( $ch !== '' ) {
                    $out['channels'][] = $ch;
                }
            }
        }
        if ( ! empty( $data['plans'] ) && is_array( $data['plans'] ) ) {
            foreach ( $data['plans'] as $p ) {
                if ( ! is_array( $p ) || empty( $p['slug'] ?? $p['plan_slug'] ) ) {
                    continue;
                }
                $out['plans'][] = array(
                    'plan_slug'          => sanitize_title( (string) ( $p['plan_slug'] ?? $p['slug'] ) ),
                    'title'              => sanitize_text_field( (string) ( $p['title'] ?? $p['name'] ?? $p['slug'] ) ),
                    'license_model'      => sanitize_key( (string) ( $p['license_model'] ?? $p['model'] ?? 'subscription' ) ),
                    'duration_days'      => max( 1, (int) ( $p['duration_days'] ?? 30 ) ),
                    'max_devices'        => max( 1, (int) ( $p['max_devices'] ?? 1 ) ),
                    'max_transfers'      => max( 0, (int) ( $p['max_transfers'] ?? 2 ) ),
                    'offline_grace_days' => max( 0, (int) ( $p['offline_grace_days'] ?? 7 ) ),
                    'quota_limit'        => max( 0, (int) ( $p['quota_limit'] ?? 0 ) ),
                    'feature_flags'      => is_array( $p['feature_flags'] ?? null ) ? $p['feature_flags'] : ( is_array( $p['features'] ?? null ) ? $p['features'] : array() ),
                    'skus'               => is_array( $p['store_skus'] ?? null ) ? $p['store_skus'] : ( is_array( $p['skus'] ?? null ) ? $p['skus'] : array() ),
                    'price_toman'        => max( 0, (int) ( $p['price_toman'] ?? 0 ) ),
                    'club_points'        => max( 0, (int) ( $p['club_points'] ?? 0 ) ),
                );
            }
        } elseif ( ! empty( $data['gated_features'] ) || ! empty( $data['license_mode'] ) ) {
            // Auto-synthesize standard Trial + Pro plan stubs for elm-manifest.json v1.0
            $flags = array();
            foreach ( $out['gated_features'] as $gf ) {
                $flags[ $gf ] = true;
            }
            $grace = max( 1, (int) ( $data['offline_grace_days'] ?? 5 ) );
            $trial = max( 1, (int) ( $data['trial_days'] ?? 30 ) );
            $out['plans'][] = array(
                'plan_slug'          => 'pro_yearly',
                'title'              => 'لایسنس رسمی ' . ( $out['app_name'] ?: $out['app_slug'] ) . ' (یک‌ساله)',
                'license_model'      => 'subscription',
                'duration_days'      => 365,
                'max_devices'        => 1,
                'max_transfers'      => 2,
                'offline_grace_days' => $grace,
                'quota_limit'        => 0,
                'feature_flags'      => $flags,
                'skus'               => array(),
                'price_toman'        => 190000,
                'club_points'        => 100,
            );
            $out['plans'][] = array(
                'plan_slug'          => 'pro_lifetime',
                'title'              => 'نسخه دائمی Pro (مادام‌العمر — ' . $trial . ' روز تست)',
                'license_model'      => 'perpetual',
                'duration_days'      => 36500,
                'max_devices'        => 2,
                'max_transfers'      => 4,
                'offline_grace_days' => max( 14, $grace ),
                'quota_limit'        => 0,
                'feature_flags'      => $flags,
                'skus'               => array(),
                'price_toman'        => 390000,
                'club_points'        => 250,
            );
        }
    }

    private static function parse_gradle( $raw, array &$out ) {
        if ( preg_match( '/applicationId\s*=?\s*["\']([^"\']+)["\']/', $raw, $m ) ) {
            $out['package_name'] = sanitize_text_field( $m[1] );
        }
        if ( preg_match( '/versionName\s*=?\s*["\']([^"\']+)["\']/', $raw, $m ) ) {
            $out['version_name'] = sanitize_text_field( $m[1] );
        }
        if ( preg_match( '/versionCode\s*=?\s*(\d+)/', $raw, $m ) ) {
            $out['version_code'] = max( 1, (int) $m[1] );
        }
        // Extract buildConfigField values
        if ( preg_match_all( '/buildConfigField\s*\(?\s*["\'][^"\']+["\']\s*,\s*["\']([A-Za-z0-9_]+)["\']\s*,\s*["\']([^"\']+)["\']/', $raw, $matches, PREG_SET_ORDER ) ) {
            $env_lines = array();
            foreach ( $matches as $bm ) {
                $val = str_replace( array( '\\"', '"' ), '', $bm[2] );
                $env_lines[] = $bm[1] . '=' . $val;
            }
            if ( ! empty( $env_lines ) ) {
                self::parse_env( implode( "\n", $env_lines ), $out );
            }
        }
        if ( $out['app_slug'] === '' && $out['package_name'] !== '' ) {
            $parts = explode( '.', $out['package_name'] );
            $out['app_slug'] = sanitize_title( end( $parts ) );
            $out['app_name'] = ucwords( str_replace( '-', ' ', $out['app_slug'] ) );
        }
    }

    private static function parse_android_manifest( $raw, array &$out ) {
        if ( preg_match( '/package\s*=\s*["\']([^"\']+)["\']/', $raw, $m ) ) {
            $out['package_name'] = sanitize_text_field( $m[1] );
        }
        if ( preg_match( '/android:versionName\s*=\s*["\']([^"\']+)["\']/', $raw, $m ) ) {
            $out['version_name'] = sanitize_text_field( $m[1] );
        }
        if ( preg_match( '/android:versionCode\s*=\s*["\'](\d+)["\']/', $raw, $m ) ) {
            $out['version_code'] = max( 1, (int) $m[1] );
        }
        if ( preg_match( '/<application[^>]*android:label\s*=\s*["\']([^"@][^"\']*)["\']/', $raw, $m ) ) {
            $out['app_name'] = sanitize_text_field( $m[1] );
        }
        if ( preg_match_all( '/<meta-data[^>]*android:name\s*=\s*["\']([^"\']+)["\'][^>]*android:value\s*=\s*["\']([^"\']+)["\']/', $raw, $metas, PREG_SET_ORDER ) ) {
            foreach ( $metas as $meta ) {
                $n = strtolower( $meta[1] );
                $v = trim( $meta[2] );
                if ( strpos( $n, 'elm_product_slug' ) !== false ) {
                    $out['app_slug'] = sanitize_title( $v );
                } elseif ( strpos( $n, 'elm_ed25519' ) !== false ) {
                    $out['ed25519_pub_raw'] = $v;
                } elseif ( strpos( $n, 'bazaar_rsa' ) !== false ) {
                    $out['bazaar_rsa_pub'] = $v;
                } elseif ( strpos( $n, 'elm_api' ) !== false ) {
                    $out['api_base_url'] = esc_url_raw( $v );
                }
            }
        }
        if ( $out['app_slug'] === '' && $out['package_name'] !== '' ) {
            $parts = explode( '.', $out['package_name'] );
            $out['app_slug'] = sanitize_title( end( $parts ) );
        }
    }

    private static function validate_extracted( array &$out ) {
        if ( $out['app_slug'] === '' ) {
            $out['errors'][] = 'اسلاگ اپلیکیشن (ELM_PRODUCT_SLUG) شناسایی نشد.';
        }
        if ( $out['api_base_url'] !== '' && strpos( $out['api_base_url'], 'https://' ) !== 0 ) {
            $out['warnings'][] = 'توصیه می‌شود ELM_API_BASE_URL حتماً با HTTPS تنظیم شود.';
        }
        if ( $out['ed25519_pub_raw'] !== '' ) {
            if ( stripos( $out['ed25519_pub_raw'], 'UNSET_' ) === 0 ) {
                $out['warnings'][] = 'کلید عمومی Ed25519 روی مقدار تنظیم‌نشده است؛ هنگام ذخیره می‌توانید جفت‌کلید جدید بسازید.';
            } else {
                $norm = EMSLM_AppHub_Crypto::normalize_public_key( $out['ed25519_pub_raw'] );
                if ( is_wp_error( $norm ) ) {
                    $out['errors'][] = $norm->get_error_message();
                } else {
                    $out['ed25519_pub_hex'] = $norm['public_hex'];
                    $out['ed25519_pub_b64'] = $norm['public_b64'];
                }
            }
        }
        if ( $out['bazaar_rsa_pub'] !== '' ) {
            $rsa_ok = self::validate_rsa_public_key_b64( $out['bazaar_rsa_pub'] );
            if ( ! $rsa_ok ) {
                $out['errors'][] = 'فرمت BAZAAR_RSA_PUBLIC_KEY معتبر نیست (باید کلید عمومی X.509 به فرمت Base64 استاندارد باشد).';
            }
        }
        $out['channels'] = array_values( array_unique( array_filter( $out['channels'] ) ) );
    }

    public static function validate_rsa_public_key_b64( $b64 ) {
        $clean = preg_replace( '/\s+/', '', trim( (string) $b64 ) );
        $raw   = base64_decode( $clean, true );
        if ( $raw === false || strlen( $raw ) < 96 ) {
            return false;
        }
        if ( function_exists( 'openssl_pkey_get_public' ) ) {
            $pem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split( $clean, 64, "\n" ) . "-----END PUBLIC KEY-----\n";
            $res = @openssl_pkey_get_public( $pem );
            return $res !== false;
        }
        return true;
    }

    /**
     * Generates ready-to-paste .env content for a registered app & channel (zero private secrets included).
     */
    public static function generate_env_output( array $app, array $active_key = null, $channel = '' ) {
        $ch       = $channel !== '' ? strtoupper( $channel ) : ( $app['default_channel'] ?: 'DIRECT_WEBSITE' );
        $channels = json_decode( (string) ( $app['channels_config_json'] ?? '' ), true ) ?: array();
        $rsa      = ! empty( $channels['CAFE_BAZAAR']['rsa_public_key'] ) ? $channels['CAFE_BAZAAR']['rsa_public_key'] : 'UNSET_BAZAAR_RSA_PUBLIC_KEY';
        $pub_hex  = ! empty( $active_key['public_key_hex'] ) ? $active_key['public_key_hex'] : 'UNSET_ELM_ED25519_PUBLIC_KEY';
        $api_url  = ! empty( $app['api_base_url'] ) ? untrailingslashit( $app['api_base_url'] ) : untrailingslashit( home_url() );

        $lines = array(
            '# Auto-generated by Epic AppHub for ' . $app['app_name'],
            'DISTRIBUTION_CHANNEL=' . $ch,
            'BAZAAR_RSA_PUBLIC_KEY=' . $rsa,
            'ELM_API_BASE_URL=' . $api_url,
            'ELM_PRODUCT_SLUG=' . $app['app_slug'],
            'ELM_ED25519_PUBLIC_KEY=' . $pub_hex,
        );
        return implode( "\n", $lines );
    }

    /**
     * Generates ready-to-paste Kotlin config object tailored to the selected app.
     */
    public static function generate_kotlin_snippet( array $app, array $active_key = null ) {
        $channels = json_decode( (string) ( $app['channels_config_json'] ?? '' ), true ) ?: array();
        $rsa      = ! empty( $channels['CAFE_BAZAAR']['rsa_public_key'] ) ? $channels['CAFE_BAZAAR']['rsa_public_key'] : '';
        $pub_hex  = ! empty( $active_key['public_key_hex'] ) ? $active_key['public_key_hex'] : '';
        $api_url  = ! empty( $app['api_base_url'] ) ? untrailingslashit( $app['api_base_url'] ) : untrailingslashit( home_url() );
        $prefix   = ! empty( $app['token_prefix'] ) ? $app['token_prefix'] : 'ELM-V1';

        return <<<KOTLIN
package ir.yektap.apphub.generated

object AppHubGeneratedConfig {
    const val PRODUCT_SLUG = "{$app['app_slug']}"
    const val API_BASE_URL = "{$api_url}"
    const val REST_NAMESPACE = "elm-app/v1"
    const val AIOS_FALLBACK_QUERY = "elm_app_api"
    const val TOKEN_PREFIX = "{$prefix}"
    const val DEFAULT_CHANNEL = "{$app['default_channel']}"
    const val ED25519_PUBLIC_KEY_HEX = "{$pub_hex}"
    const val BAZAAR_RSA_PUBLIC_KEY = "{$rsa}"
}
KOTLIN;
    }
}
