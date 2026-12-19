<?php
/**
 * Epic SmartConnect Streaming HTTPS Reverse Proxy Engine
 *
 * - Routes https://yektap.ir/epic-c-<8hex>/* seamlessly to the customer's live dynamic modem IP & port
 * - Strict SEO/Privacy Shield: X-Robots-Tag: noindex, nofollow + robots.txt Disallow + Sitemap exclusion + origin IP hiding
 * - Preserves sessions, cookies (Path & Domain rewritten), Authorization/Bearer/CSRF headers & Location redirects
 * - Streaming upload & download support via PHP cURL callbacks (no RAM bloat on large attachments)
 * - Injects Base Path + SmartConnect Long-Polling flag into HTML responses so Web/Admin SPAs work on shared PHP hosting
 * - Enforces Pinned TLS SHA-256 verification, SSRF block, optional Iran Geo-IP filter, Kill Switch & monthly traffic cap
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class EMSLM_SmartConnect_Proxy {

    public static function init() {
        // Intercept /epic-c-<slug>/* at earliest safe WordPress stage before theme rendering
        add_action( 'init', array( __CLASS__, 'maybe_dispatch_proxy' ), 1 );

        // Block search engine indexing in robots.txt and WordPress sitemaps
        add_filter( 'robots_txt', array( __CLASS__, 'filter_robots_txt' ), 99, 2 );
    }

    public static function filter_robots_txt( $output, $public ) {
        $block = "\n# Epic SmartConnect Private Customer Gateways\nDisallow: /epic-c-\n";
        if ( strpos( (string) $output, 'Disallow: /epic-c-' ) === false ) {
            $output = rtrim( (string) $output ) . "\n" . $block;
        }
        return $output;
    }

    public static function maybe_dispatch_proxy() {
        $req_uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
        $parsed  = wp_parse_url( $req_uri );
        $path    = isset( $parsed['path'] ) ? (string) $parsed['path'] : '';

        if ( ! preg_match( '#^/(epic-c-[a-z0-9]{6,24})(/.*)?$#i', $path, $m ) ) {
            return;
        }

        $slug    = strtolower( $m[1] );
        $subpath = isset( $m[2] ) && $m[2] !== '' ? $m[2] : '/';
        $query   = isset( $parsed['query'] ) && $parsed['query'] !== '' ? ( '?' . $parsed['query'] ) : '';

        // Redirect bare /epic-c-xxxx without trailing slash to /epic-c-xxxx/ so relative browser assets resolve cleanly
        if ( empty( $m[2] ) && strtoupper( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) === 'GET' ) {
            header( 'X-Robots-Tag: noindex, nofollow, noarchive, nosnippet' );
            wp_safe_redirect( home_url( '/' . $slug . '/' . $query ), 301 );
            exit;
        }

        self::serve_proxy( $slug, $subpath, $query );
        exit;
    }

    private static function disable_host_caching() {
        if ( ! defined( 'DONOTCACHEPAGE' ) ) {
            define( 'DONOTCACHEPAGE', true );
        }
        if ( ! defined( 'DONOTCACHEOBJECT' ) ) {
            define( 'DONOTCACHEOBJECT', true );
        }
        if ( ! defined( 'DONOTCACHEDB' ) ) {
            define( 'DONOTCACHEDB', true );
        }
        if ( ! defined( 'LSCACHE_NO_CACHE' ) ) {
            define( 'LSCACHE_NO_CACHE', true );
        }
        if ( ! defined( 'DONOTMINIFY' ) ) {
            define( 'DONOTMINIFY', true );
        }
        if ( ! defined( 'DONOTCDN' ) ) {
            define( 'DONOTCDN', true );
        }
        if ( function_exists( 'nocache_headers' ) ) {
            nocache_headers();
        }
        header( 'Cache-Control: no-store, no-cache, must-revalidate, private, max-age=0' );
        header( 'Pragma: no-cache' );
        header( 'Expires: 0' );
        header( 'X-LiteSpeed-Cache-Control: no-cache' );
        header( 'X-Accel-Expires: 0' );
        header( 'CDN-Cache-Control: no-store' );
        header( 'Cloudflare-CDN-Cache-Control: no-store' );
        header( 'Surrogate-Control: no-store' );
    }

    private static function is_immutable_static_asset( $subpath ) {
        return (bool) preg_match( '#/(assets|fonts)/[^/]+\.(m?js|css|woff2?|ttf|otf|png|jpe?g|svg|webp|ico|wasm)$#i', (string) $subpath );
    }

    private static function serve_proxy( $slug, $subpath, $query ) {
        if ( function_exists( 'set_time_limit' ) ) {
            @set_time_limit( 180 );
        }
        if ( function_exists( 'ini_set' ) ) {
            @ini_set( 'zlib.output_compression', '0' );
        }
        while ( ob_get_level() > 0 ) {
            ob_end_clean();
        }
        $is_static_asset = self::is_immutable_static_asset( $subpath );
        if ( ! $is_static_asset ) {
            self::disable_host_caching();
        }
        header( 'X-Robots-Tag: noindex, nofollow, noarchive, nosnippet' );
        header( 'X-Epic-SmartConnect: 1' );

        $tunnel = EMSLM_SmartConnect::get_tunnel_by_slug( $slug );
        if ( ! $tunnel ) {
            self::render_status_page( 404, 'دروازه اتصال یافت نشد', 'آدرس درخواستی معتبر نیست یا حذف شده است.', false );
            return;
        }

        // 0. Lightweight CORS-safe JSON IP Resolver for Web/Admin/Android automatic reconnect (`?sc_resolve=1`)
        if ( isset( $_GET['sc_resolve'] ) && (string) $_GET['sc_resolve'] === '1' ) {
            self::serve_resolve_json( $tunnel );
            return;
        }

        // 1. Lifecycle Status Enforcement
        $st = (string) $tunnel['status'];
        if ( $st === 'killed' ) {
            self::render_status_page( 503, 'اتصال توسط مدیر متوقف شده است (Kill Switch)', 'دسترسی به این دروازه به‌طور اضطراری توسط مدیر مسدود شده است.', false );
            return;
        }
        if ( $st === 'paused' ) {
            self::render_status_page( 503, 'دروازه به‌صورت موقت متوقف شده است', 'صاحب سرویس این دروازه را موقتاً در حالت توقف (Pause) قرار داده است.', false );
            return;
        }
        if ( $st === 'suspended' ) {
            self::render_status_page( 402, 'اشتراک Epic SmartConnect منقضی شده است', 'مهلت ارفاقی ۳ روزه به پایان رسیده است. تمامی اطلاعات و لینک اختصاصی شما محفوظ بوده و بلافاصله پس از تمدید مجدداً متصل خواهد شد.', true );
            return;
        }

        // 2. Optional Iran-Only Geo-IP Restriction (applies to BOTH 307 Redirect and Reverse Proxy)
        if ( (int) $tunnel['iran_only_geo'] === 1 ) {
            $cc = strtoupper( (string) ( $_SERVER['HTTP_CF_IPCOUNTRY'] ?? ( $_SERVER['GEOIP_COUNTRY_CODE'] ?? ( $_SERVER['HTTP_X_COUNTRY_CODE'] ?? '' ) ) ) );
            if ( $cc !== '' && $cc !== 'IR' && $cc !== 'XX' ) {
                self::render_status_page( 403, 'دسترسی محدود به داخل ایران', 'مدیر این سازمان دسترسی به دروازه SmartConnect را فقط برای آی‌پی‌های داخل ایران مجاز کرده است.', false );
                return;
            }
        }

        // 3. Strict SSRF & CGNAT Guard
        $routing_mode = ! empty( $tunnel['routing_mode'] ) ? (string) $tunnel['routing_mode'] : 'reverse_proxy';
        $ip = (string) $tunnel['current_ip'];
        if ( ! EMSLM_SmartConnect::is_routable_public_ipv4( $ip ) ) {
            if ( $routing_mode === 'instant_307' ) {
                self::render_smart_reconnect_page( $tunnel, $subpath, $query, false );
                return;
            }
            $msg = (int) $tunnel['cgnat_detected'] === 1
                ? 'اینترنت سرور داخلی مشتری پشت CGNAT قرار دارد و از بیرون قابل دسترس نیست. لطفاً در پنل حساب کاربری، نتیجه Health Check و راهنمای خروج از CGNAT را مشاهده کنید.'
                : 'سرور داخلی مشتری هنوز آنلاین نشده یا آی‌پی عمومی معتبری گزارش نکرده است. حداکثر تا ۱۰ ثانیه پس از اتصال اینترنت سرور مجدداً تلاش کنید.';
            self::render_status_page( 503, 'در انتظار اتصال سرور داخلی سازمان', $msg, false );
            return;
        }

        $port   = max( 1, min( 65535, (int) $tunnel['internal_port'] ) );
        $proto  = ( $tunnel['internal_protocol'] === 'http' ) ? 'http' : 'https';
        $method = strtoupper( (string) ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) );

        // 4. Instant 307 Redirect Mode (Economy Unlimited Plan or Pro switched to 307)
        // v5.1.0: Smart 3-path NAT Hairpin / SSL resilience!
        // - If ?sc_force_proxy=1 or cookie epic_sc_mode=proxy is active (and not ?sc_direct=1), fall through to HTTPS reverse proxy seamlessly!
        // - For interactive browser GET landing, serve the ultra-light 3-path probe racing (1) Public IP, (2) LAN IP (beats NAT loopback block), (3) Auto fallback to HTTPS Proxy!
        // - For Android / API / ?sc_direct=1 requests, preserve zero-overhead HTTP 307 redirect.
        $cookie_name = 'epic_sc_mode_' . preg_replace( '/[^a-z0-9]/i', '', $slug );
        $force_proxy = ( isset( $_GET['sc_force_proxy'] ) && (string) $_GET['sc_force_proxy'] === '1' )
            || ( ! empty( $_SERVER['HTTP_X_EPIC_FORCE_PROXY'] ) && (string) $_SERVER['HTTP_X_EPIC_FORCE_PROXY'] === '1' )
            || ( ! empty( $_COOKIE[ $cookie_name ] ) && (string) $_COOKIE[ $cookie_name ] === 'proxy' );
        if ( isset( $_GET['sc_direct'] ) && (string) $_GET['sc_direct'] === '1' ) {
            $force_proxy = false;
            @setcookie( $cookie_name, '', time() - 3600, '/' . $slug . '/', '', true, true );
        } elseif ( isset( $_GET['sc_force_proxy'] ) && (string) $_GET['sc_force_proxy'] === '1' ) {
            @setcookie( $cookie_name, 'proxy', time() + ( 12 * HOUR_IN_SECONDS ), '/' . $slug . '/', '', true, true );
        }

        if ( $routing_mode === 'instant_307' && ! $force_proxy ) {
            self::disable_host_caching();
            if ( isset( $_GET['sc_ui'] ) && (string) $_GET['sc_ui'] === '1' ) {
                self::render_smart_reconnect_page( $tunnel, $subpath, $query, true );
                return;
            }
            $accept_hdr = strtolower( (string) ( $_SERVER['HTTP_ACCEPT'] ?? '' ) );
            $is_api_or_app = ( strpos( $subpath, '/api/' ) === 0 )
                || $is_static_asset
                || ! empty( $_SERVER['HTTP_X_EPIC_CLIENT'] )
                || ( strpos( $accept_hdr, 'application/json' ) !== false && strpos( $accept_hdr, 'text/html' ) === false );
            $wants_direct = isset( $_GET['sc_direct'] ) && (string) $_GET['sc_direct'] === '1';

            if ( $method === 'GET' && ! $is_api_or_app && ! $wants_direct ) {
                self::render_smart_307_launcher_page( $tunnel, $subpath, $query );
                return;
            }

            $gateway_url = EMSLM_SmartConnect::get_tunnel_url( $slug );
            $target_query = $query;
            // On interactive GET landing (Web & SuperAdmin), pass gateway hint so SPAs remember yektap.ir for automatic IP-change reconnect
            if ( $method === 'GET' && strpos( $target_query, 'sc_gw=' ) === false && strpos( $subpath, '/api/' ) !== 0 ) {
                $sep = ( $target_query === '' ) ? '?' : '&';
                $target_query .= $sep . 'sc_gw=' . rawurlencode( $gateway_url );
            }
            $redirect_url = $proto . '://' . $ip . ':' . $port . $subpath . $target_query;
            status_header( 307 );
            header( 'Location: ' . $redirect_url, true, 307 );
            header( 'X-Robots-Tag: noindex, nofollow, noarchive, nosnippet' );
            header( 'X-Epic-SmartConnect: 1' );
            header( 'X-Epic-SmartConnect-Mode: instant_307' );
            return;
        }

        // 5. Monthly Bandwidth Quota Enforcement (Reverse Proxy mode only; 307 Redirect is unlimited)
        $quota_gb = (int) $tunnel['traffic_quota_gb'];
        $used_bytes = (int) $tunnel['traffic_bytes_month'];
        if ( $quota_gb > 0 && $used_bytes >= ( $quota_gb * 1024 * 1024 * 1024 ) ) {
            self::render_status_page( 429, 'سقف ترافیک ماهانه دروازه تکمیل شده است', 'ترافیک ماهانه پلن این سرویس به پایان رسیده است. برای افزایش سقف یا ارتقای پلن از حساب کاربری yektap.ir اقدام کنید.', true );
            return;
        }

        if ( ! function_exists( 'curl_init' ) ) {
            self::render_status_page( 500, 'ماژول cURL روی سرور میزبان فعال نیست', 'لطفاً افزونه PHP cURL را روی هاست فعال کنید.', false );
            return;
        }

        $target = $proto . '://' . $ip . ':' . $port . $subpath . $query;
        $host   = (string) ( $_SERVER['HTTP_HOST'] ?? wp_parse_url( home_url(), PHP_URL_HOST ) );
        $prefix = '/' . $slug;

        // Forward safe request headers (preserving Authorization, Cookie, CSRF, Range, Accept)
        // Compression strategy:
        // - Immutable static assets (/assets/*, /fonts/*): forward client's br/gzip Accept-Encoding and stream raw compressed bytes end-to-end (5-8x faster over residential modem links, zero CPU overhead on yektap.ir).
        // - HTML & API responses: let cURL negotiate gzip with upstream Node and auto-decompress transparently so HTML base-path rewriting works on plain text while modem transfer stays 5x smaller.
        $req_headers = array(
            'X-Forwarded-Proto: https',
            'X-Forwarded-Host: ' . $host,
            'X-Forwarded-Prefix: ' . $prefix,
            'X-Forwarded-For: ' . EMSLM_SmartConnect::detect_client_ip(),
            'X-Epic-SmartConnect: 1',
        );
        $client_accept_enc = strtolower( (string) ( $_SERVER['HTTP_ACCEPT_ENCODING'] ?? '' ) );
        $static_passthrough_enc = '';
        if ( $is_static_asset ) {
            if ( strpos( $client_accept_enc, 'br' ) !== false && strpos( $client_accept_enc, 'gzip' ) !== false ) {
                $static_passthrough_enc = 'br, gzip';
            } elseif ( strpos( $client_accept_enc, 'gzip' ) !== false ) {
                $static_passthrough_enc = 'gzip';
            } elseif ( strpos( $client_accept_enc, 'br' ) !== false ) {
                $static_passthrough_enc = 'br';
            } else {
                $static_passthrough_enc = 'identity';
            }
            $req_headers[] = 'Accept-Encoding: ' . $static_passthrough_enc;
        }
        $pass_map = array(
            'HTTP_AUTHORIZATION'          => 'Authorization',
            'REDIRECT_HTTP_AUTHORIZATION' => 'Authorization',
            'HTTP_COOKIE'                 => 'Cookie',
            'CONTENT_TYPE'                => 'Content-Type',
            'HTTP_ACCEPT'                 => 'Accept',
            'HTTP_ACCEPT_LANGUAGE'        => 'Accept-Language',
            'HTTP_X_CSRF_TOKEN'           => 'X-CSRF-Token',
            'HTTP_X_REQUESTED_WITH'       => 'X-Requested-With',
            'HTTP_RANGE'                  => 'Range',
        );
        // Only forward conditional cache headers for immutable static assets, NEVER for HTML/SPA shells (prevents un-rewritten 304)
        if ( $is_static_asset ) {
            $pass_map['HTTP_IF_NONE_MATCH']     = 'If-None-Match';
            $pass_map['HTTP_IF_MODIFIED_SINCE'] = 'If-Modified-Since';
        }
        $seen_auth = false;
        foreach ( $pass_map as $srv_key => $hdr_name ) {
            if ( ! empty( $_SERVER[ $srv_key ] ) ) {
                if ( $hdr_name === 'Authorization' ) {
                    if ( $seen_auth ) {
                        continue;
                    }
                    $seen_auth = true;
                }
                $val = str_replace( array( "\r", "\n" ), '', (string) $_SERVER[ $srv_key ] );
                $req_headers[] = $hdr_name . ': ' . $val;
            }
        }

        // Prepare cURL request
        $ch = curl_init( $target );
        $in_stream = null;
        $bytes_in  = 0;

        $curl_opts = array(
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_HTTPHEADER     => $req_headers,
            CURLOPT_CONNECTTIMEOUT => 12,
            CURLOPT_TIMEOUT        => 120,
            CURLOPT_LOW_SPEED_LIMIT => 1024,
            CURLOPT_LOW_SPEED_TIME => 45,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_CERTINFO       => true,
            CURLOPT_RETURNTRANSFER => false,
        );
        if ( ! $is_static_asset ) {
            // Request gzip from Node and auto-decompress in libcurl for clean HTML rewriting & API streaming
            $curl_opts[ CURLOPT_ENCODING ] = 'gzip';
        }
        curl_setopt_array( $ch, $curl_opts );

        if ( in_array( $method, array( 'POST', 'PUT', 'PATCH', 'DELETE' ), true ) ) {
            $content_len = isset( $_SERVER['CONTENT_LENGTH'] ) ? (int) $_SERVER['CONTENT_LENGTH'] : 0;
            $bytes_in    = max( 0, $content_len );
            if ( $content_len > 2 * 1024 * 1024 ) {
                // Stream large uploads directly without buffering into PHP RAM
                $in_stream = fopen( 'php://input', 'rb' );
                if ( $in_stream ) {
                    curl_setopt( $ch, CURLOPT_UPLOAD, true );
                    curl_setopt( $ch, CURLOPT_INFILE, $in_stream );
                    curl_setopt( $ch, CURLOPT_INFILESIZE, $content_len );
                }
            } else {
                $raw_in = file_get_contents( 'php://input' );
                $bytes_in = strlen( (string) $raw_in );
                curl_setopt( $ch, CURLOPT_POSTFIELDS, (string) $raw_in );
            }
        }

        // Capture upstream response headers & decide whether to buffer (HTML) or stream directly (files/API/media)
        $resp_headers   = array();
        $status_code    = 200;
        $content_type   = '';
        $is_html        = false;
        $headers_sent   = false;
        $html_buffer    = '';
        $bytes_out      = 0;
        $pinned_sha     = strtolower( (string) $tunnel['pinned_cert_sha256'] );
        $pin_checked    = false;
        $pin_failed     = false;

        $flush_headers = function () use ( &$headers_sent, &$status_code, &$resp_headers, &$is_html, $is_static_asset, $slug, $host, $ip, $port ) {
            if ( $headers_sent ) {
                return;
            }
            $headers_sent = true;
            status_header( $status_code );
            header( 'X-Robots-Tag: noindex, nofollow, noarchive, nosnippet' );
            header( 'X-Epic-SmartConnect: 1' );

            $passthrough_static = ( $is_static_asset && ! $is_html );
            $skip = array(
                'transfer-encoding',
                'connection',
                'keep-alive',
                'server',
                'x-powered-by',
                'strict-transport-security',
            );
            if ( ! $passthrough_static ) {
                $skip[] = 'content-length';
                $skip[] = 'content-encoding';
                $skip[] = 'etag';
                $skip[] = 'last-modified';
                $skip[] = 'cache-control';
                $skip[] = 'expires';
                $skip[] = 'pragma';
            }
            $has_vary = false;
            foreach ( $resp_headers as $h ) {
                $pos = strpos( $h, ':' );
                if ( $pos === false ) {
                    continue;
                }
                $name  = trim( substr( $h, 0, $pos ) );
                $value = trim( substr( $h, $pos + 1 ) );
                $lower = strtolower( $name );
                if ( in_array( $lower, $skip, true ) ) {
                    continue;
                }
                if ( $lower === 'vary' ) {
                    $has_vary = true;
                }
                if ( $lower === 'set-cookie' ) {
                    $rewritten = self::rewrite_set_cookie( $value, '/' . $slug . '/', $host );
                    header( 'Set-Cookie: ' . $rewritten, false );
                } elseif ( $lower === 'location' ) {
                    $rewritten = self::rewrite_location_header( $value, '/' . $slug, $host, $ip, $port );
                    header( 'Location: ' . $rewritten, true );
                } else {
                    header( $name . ': ' . $value, false );
                }
            }
            if ( $passthrough_static ) {
                if ( ! $has_vary ) {
                    header( 'Vary: Accept-Encoding', true );
                }
                if ( $status_code === 200 || $status_code === 304 ) {
                    header( 'Cache-Control: public, max-age=31536000, immutable', true );
                } else {
                    header( 'Cache-Control: no-store, max-age=0', true );
                }
            } else {
                header( 'Cache-Control: no-store, no-cache, must-revalidate, private, max-age=0', true );
                header( 'Pragma: no-cache', true );
                header( 'Expires: 0', true );
                header( 'X-LiteSpeed-Cache-Control: no-cache', true );
                header( 'CDN-Cache-Control: no-store', true );
                header( 'Cloudflare-CDN-Cache-Control: no-store', true );
            }
        };

        curl_setopt( $ch, CURLOPT_HEADERFUNCTION, function ( $curl, $header_line ) use ( &$resp_headers, &$status_code, &$content_type, &$is_html ) {
            $len = strlen( $header_line );
            $trimmed = trim( $header_line );
            if ( stripos( $trimmed, 'HTTP/' ) === 0 ) {
                $parts = explode( ' ', $trimmed );
                if ( isset( $parts[1] ) && is_numeric( $parts[1] ) ) {
                    $status_code = (int) $parts[1];
                }
                $resp_headers = array();
                return $len;
            }
            if ( $trimmed !== '' ) {
                $resp_headers[] = $trimmed;
                if ( stripos( $trimmed, 'content-type:' ) === 0 ) {
                    $content_type = strtolower( trim( substr( $trimmed, 13 ) ) );
                    $is_html = ( strpos( $content_type, 'text/html' ) !== false );
                }
            }
            return $len;
        } );

        curl_setopt( $ch, CURLOPT_WRITEFUNCTION, function ( $curl, $chunk ) use (
            &$is_html, &$html_buffer, &$bytes_out, &$pin_checked, &$pin_failed,
            $pinned_sha, $proto, $flush_headers
        ) {
            if ( ! $pin_checked ) {
                $pin_checked = true;
                if ( $proto === 'https' && $pinned_sha !== '' ) {
                    $certinfo = curl_getinfo( $curl, CURLINFO_CERTINFO );
                    if ( is_array( $certinfo ) && ! empty( $certinfo[0]['Cert'] ) ) {
                        $clean = preg_replace( '/-----BEGIN CERTIFICATE-----|-----END CERTIFICATE-----|\s+/', '', (string) $certinfo[0]['Cert'] );
                        $der   = base64_decode( (string) $clean, true );
                        if ( $der !== false && ! hash_equals( $pinned_sha, strtolower( hash( 'sha256', $der ) ) ) ) {
                            $pin_failed = true;
                            return 0; // Abort immediately on certificate mismatch
                        }
                    }
                }
            }

            $len = strlen( $chunk );
            $bytes_out += $len;

            if ( $is_html && strlen( $html_buffer ) + $len <= 2 * 1024 * 1024 ) {
                $html_buffer .= $chunk;
                return $len;
            }

            if ( $html_buffer !== '' ) {
                $flush_headers();
                echo $html_buffer;
                $html_buffer = '';
            }
            $flush_headers();
            echo $chunk;
            if ( function_exists( 'flush' ) ) {
                @flush();
            }
            return $len;
        } );

        $ok = curl_exec( $ch );
        $curl_err = curl_error( $ch );
        curl_close( $ch );

        if ( $in_stream ) {
            fclose( $in_stream );
        }

        // Update monthly bandwidth counter
        self::add_traffic_usage( (int) $tunnel['id'], $bytes_in + $bytes_out );

        if ( $pin_failed ) {
            EMSLM_SmartConnect::log_event( (int) $tunnel['id'], 'TLS_PIN_MISMATCH', 'critical', $ip, 'عدم تطابق اثر انگشت گواهی TLS سرور مشتری هنگام پروکسی!' );
            self::render_status_page( 502, 'خطای تطابق گواهی امنیتی (TLS Pin)', 'اثر انگشت گواهی TLS سرور داخلی با کلید پین‌شده همخوانی ندارد. اتصال برای حفظ امنیت متوقف شد.', false );
            return;
        }

        if ( ! $ok && ! $headers_sent ) {
            self::render_status_page( 502, 'عدم پاسخ از سرور داخلی سازمان', 'پروکسی نتوانست به سرور داخلی متصل شود (احتمال تغییر IP مودم در لحظه جاری یا قطعی برق/اینترنت). لطفاً ۱۰ ثانیه دیگر صفحه را تازه‌سازی کنید.', false );
            return;
        }

        if ( $is_html && ! $headers_sent ) {
            $rewritten_html = self::rewrite_html_for_proxy( $html_buffer, '/' . $slug, $subpath );
            $flush_headers();
            echo $rewritten_html;
        } elseif ( ! $headers_sent ) {
            $flush_headers();
        }
    }

    public static function rewrite_set_cookie( $cookie_header, $new_path, $new_host ) {
        $parts = array_map( 'trim', explode( ';', (string) $cookie_header ) );
        $out = array();
        $has_path = false;
        $has_secure = false;

        foreach ( $parts as $idx => $part ) {
            if ( $part === '' ) {
                continue;
            }
            if ( $idx === 0 ) {
                $out[] = $part;
                continue;
            }
            if ( stripos( $part, 'path=' ) === 0 ) {
                $out[] = 'Path=' . $new_path;
                $has_path = true;
            } elseif ( stripos( $part, 'domain=' ) === 0 ) {
                // Scope cookie strictly to yektap.ir host (strip upstream IP domain)
                $clean_host = preg_replace( '/:\d+$/', '', (string) $new_host );
                $out[] = 'Domain=' . $clean_host;
            } elseif ( strcasecmp( $part, 'secure' ) === 0 ) {
                $out[] = 'Secure';
                $has_secure = true;
            } else {
                $out[] = $part;
            }
        }
        if ( ! $has_path ) {
            $out[] = 'Path=' . $new_path;
        }
        if ( ! $has_secure ) {
            $out[] = 'Secure';
        }
        return implode( '; ', $out );
    }

    public static function rewrite_location_header( $location, $prefix, $host, $upstream_ip, $upstream_port ) {
        $loc = trim( (string) $location );
        if ( $loc === '' ) {
            return $prefix . '/';
        }
        // Root-relative redirect like /web/ or /login -> /epic-c-xxxx/web/
        if ( strpos( $loc, '/' ) === 0 && strpos( $loc, '//' ) !== 0 ) {
            if ( strpos( $loc, $prefix . '/' ) === 0 || $loc === $prefix ) {
                return $loc;
            }
            return $prefix . $loc;
        }
        // Absolute redirect pointing back to upstream modem IP -> rewrite to https://yektap.ir/epic-c-xxxx/...
        $parsed = wp_parse_url( $loc );
        if ( is_array( $parsed ) && ! empty( $parsed['host'] ) && $parsed['host'] === $upstream_ip ) {
            $p = isset( $parsed['path'] ) ? $parsed['path'] : '/';
            $q = isset( $parsed['query'] ) ? '?' . $parsed['query'] : '';
            return 'https://' . $host . $prefix . $p . $q;
        }
        return $loc;
    }

    public static function rewrite_html_for_proxy( $html, $prefix, $subpath = '/' ) {
        $clean_prefix = '/' . trim( (string) $prefix, '/' );
        $base_path    = $clean_prefix . '/';
        $admin_base   = null;

        // If the proxied route is the SuperAdmin panel (/panel-xxxx/...), keep its directory as <base href>
        if ( preg_match( '#^(/panel-[a-z0-9_-]+)(?:/|$)#i', (string) $subpath, $am ) ) {
            $admin_base = $clean_prefix . $am[1];
            $base_path  = $admin_base . '/';
        }

        // Strip any existing upstream <base ...> tags so there is strictly one authoritative <base href>
        $html = preg_replace( '/<base\b[^>]*>/i', '', (string) $html );

        $base_href = esc_attr( $base_path );
        $js_prefix = wp_json_encode( $clean_prefix );
        $head_top  = '<meta name="robots" content="noindex, nofollow">'
            . '<base href="' . $base_href . '">';

        $override_js = 'window.__EPIC_BASE_PATH__=' . $js_prefix . ';window.__EPIC_PROXY_MODE__="smartconnect";';
        if ( $admin_base !== null ) {
            $override_js .= 'window.__ADMIN_BASE__=' . wp_json_encode( $admin_base ) . ';';
        }
        $head_end_script = '<script data-epic-smartconnect="1">' . $override_js . '</script>';

        if ( preg_match( '/<head\b[^>]*>/i', $html ) ) {
            $html = preg_replace( '/(<head\b[^>]*>)/i', '$1' . $head_top, $html, 1 );
        } else {
            $html = $head_top . $html;
        }

        // Inject SmartConnect globals right before </head> so upstream <head> scripts can NEVER overwrite __EPIC_BASE_PATH__
        if ( stripos( $html, '</head>' ) !== false ) {
            $html = preg_replace( '/<\/head>/i', $head_end_script . '</head>', $html, 1 );
        } else {
            $html = $head_end_script . $html;
        }

        // Rewrite root-relative src/href/action attributes (e.g. src="/assets/..." -> src="/epic-c-xxxx/assets/...")
        $html = preg_replace_callback(
            '/\b(src|href|action)=(["\'])\/(?!\/|' . preg_quote( ltrim( $clean_prefix, '/' ), '/' ) . '\/)/i',
            function ( $m ) use ( $clean_prefix ) {
                return $m[1] . '=' . $m[2] . $clean_prefix . '/';
            },
            $html
        );

        return $html;
    }

    private static function add_traffic_usage( $tunnel_id, $bytes ) {
        if ( $bytes <= 0 ) {
            return;
        }
        global $wpdb;
        $t = EMSLM_DB::table( 'smartconnect_tunnels' );
        $month = gmdate( 'Y-m' );
        $wpdb->query( $wpdb->prepare(
            "UPDATE {$t} SET traffic_bytes_month = IF(traffic_month_key = %s, traffic_bytes_month + %d, %d), traffic_month_key = %s WHERE id = %d",
            $month,
            (int) $bytes,
            (int) $bytes,
            $month,
            (int) $tunnel_id
        ) );
    }

    private static function render_status_page( $code, $title, $desc, $show_renew ) {
        status_header( (int) $code );
        header( 'Content-Type: text/html; charset=utf-8' );
        header( 'X-Robots-Tag: noindex, nofollow, noarchive, nosnippet' );
        $renew_url = function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( EMSLM_WooCommerce::ENDPOINT ) : home_url( '/my-account/' );
        $btn_html  = $show_renew
            ? '<a href="' . esc_url( $renew_url ) . '" style="display:inline-block;margin-top:18px;padding:12px 24px;border-radius:12px;background:#2563eb;color:#fff;text-decoration:none;font-weight:700;">ورود به حساب کاربری و تمدید اشتراک</a>'
            : '<button type="button" onclick="location.reload()" style="margin-top:18px;padding:11px 22px;border-radius:12px;background:#0f172a;color:#fff;border:1px solid #334155;cursor:pointer;font-weight:700;">تلاش مجدد</button>';

        echo '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="robots" content="noindex, nofollow"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'
            . esc_html( $title ) . ' — Epic SmartConnect</title></head><body style="margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#0f172a,#1e293b);font-family:Vazirmatn,Tahoma,sans-serif;color:#f8fafc;padding:24px;">'
            . '<div style="max-width:520px;width:100%;background:rgba(15,23,42,0.92);border:1px solid rgba(148,163,184,0.25);border-radius:20px;padding:32px;text-align:center;box-shadow:0 24px 60px rgba(0,0,0,0.45);">'
            . '<div style="display:inline-block;padding:6px 14px;border-radius:999px;background:rgba(37,99,235,0.2);color:#93c5fd;font-size:12px;font-weight:700;margin-bottom:14px;">Epic SmartConnect Gateway</div>'
            . '<h1 style="margin:0 0 12px;font-size:21px;line-height:1.5;">' . esc_html( $title ) . '</h1>'
            . '<p style="margin:0;font-size:14px;line-height:1.85;color:#cbd5e1;">' . esc_html( $desc ) . '</p>'
            . $btn_html
            . '<div style="margin-top:22px;font-size:11.5px;color:#64748b;">دروازه امن اتصال هوشمند · yektap.ir</div>'
            . '</div></body></html>';
    }

    /**
     * Lightweight CORS-safe JSON resolver (`GET /epic-c-<slug>/?sc_resolve=1`)
     * Enables Web, Admin Web, and Android clients to discover the new modem IP automatically after IP rotation.
     */
    private static function serve_resolve_json( array $tunnel ) {
        $routing_mode = ! empty( $tunnel['routing_mode'] ) ? (string) $tunnel['routing_mode'] : 'reverse_proxy';
        $st = (string) $tunnel['status'];
        $ip = (string) $tunnel['current_ip'];
        $port = max( 1, min( 65535, (int) $tunnel['internal_port'] ) );
        $proto = ( $tunnel['internal_protocol'] === 'http' ) ? 'http' : 'https';
        $ip_ok = EMSLM_SmartConnect::is_routable_public_ipv4( $ip );
        $hb = ! empty( $tunnel['last_heartbeat_at'] ) ? strtotime( $tunnel['last_heartbeat_at'] ) : 0;
        $online = $hb > 0 && ( current_time( 'timestamp' ) - $hb ) <= max( 90, (int) $tunnel['poll_interval_sec'] * 4 );
        $active_ok = in_array( $st, array( 'active', 'grace' ), true );

        // Only expose direct target IP when routing_mode is instant_307/smart_hybrid; in strict reverse_proxy keep origin IP hidden!
        $expose_direct = ( $routing_mode !== 'reverse_proxy' ) && $active_ok && $ip_ok;
        $target_origin = $expose_direct ? ( $proto . '://' . $ip . ':' . $port ) : '';

        status_header( 200 );
        header( 'Content-Type: application/json; charset=utf-8' );
        header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' );
        header( 'Pragma: no-cache' );
        header( 'X-Robots-Tag: noindex, nofollow, noarchive, nosnippet' );
        header( 'Access-Control-Allow-Origin: *' );
        header( 'Access-Control-Allow-Methods: GET, OPTIONS' );

        $lan_origin = isset( $tunnel['lan_origin'] ) ? EMSLM_SmartConnect::sanitize_lan_origin( (string) $tunnel['lan_origin'] ) : '';

        echo wp_json_encode( array(
            'ok'             => $active_ok && ( $routing_mode === 'reverse_proxy' ? true : $ip_ok ),
            'status'         => $st,
            'routing_mode'   => $routing_mode,
            'online'         => $online,
            'gateway_url'    => EMSLM_SmartConnect::get_tunnel_url( $tunnel['slug'] ),
            'target_origin'  => $target_origin,
            'lan_origin'     => $expose_direct ? $lan_origin : '',
            'target_url'     => $target_origin !== '' ? ( $target_origin . '/' ) : '',
            'cert_sha256'    => $expose_direct ? (string) $tunnel['pinned_cert_sha256'] : '',
            'cgnat_detected' => (bool) (int) $tunnel['cgnat_detected'],
            'cgnat_reason'   => (string) $tunnel['cgnat_reason'],
            'poll_sec'       => max( 5, min( 60, (int) $tunnel['poll_interval_sec'] ) ),
            'checked_at'     => time(),
        ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
    }

    /**
     * v5.1.0 Smart 3-Path 307 Launcher:
     * Solves NAT Loopback (Hairpin) block on office Wi-Fi/LAN and Self-Signed SSL blockers automatically:
     * 1) Races Public Direct IP vs LAN Direct IP (2.6s timeout).
     * 2) External / mobile SIM -> Public IP wins instantly (zero host traffic).
     * 3) Office Wi-Fi / LAN -> LAN IP wins instantly (zero NAT hairpin timeout).
     * 4) Both unreachable / SSL rejected -> automatically activates `?sc_force_proxy=1` HTTPS reverse proxy on yektap.ir!
     */
    private static function render_smart_307_launcher_page( array $tunnel, $subpath, $query ) {
        status_header( 200 );
        header( 'Content-Type: text/html; charset=utf-8' );
        header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' );
        header( 'Pragma: no-cache' );
        header( 'X-Robots-Tag: noindex, nofollow, noarchive, nosnippet' );
        header( 'X-Epic-SmartConnect-Mode: instant_307_smart_launcher' );

        $slug        = (string) $tunnel['slug'];
        $gateway_url = EMSLM_SmartConnect::get_tunnel_url( $slug );
        $ip          = (string) $tunnel['current_ip'];
        $port        = max( 1, min( 65535, (int) $tunnel['internal_port'] ) );
        $proto       = ( $tunnel['internal_protocol'] === 'http' ) ? 'http' : 'https';
        $pub_origin  = $proto . '://' . $ip . ':' . $port;
        $lan_origin  = isset( $tunnel['lan_origin'] ) ? EMSLM_SmartConnect::sanitize_lan_origin( (string) $tunnel['lan_origin'] ) : '';

        $clean_sub   = '/' . ltrim( (string) $subpath, '/' );
        $clean_q     = (string) $query;
        $gw_param    = 'sc_gw=' . rawurlencode( $gateway_url );
        $dest_query  = ( $clean_q === '' ) ? ( '?' . $gw_param ) : ( strpos( $clean_q, 'sc_gw=' ) === false ? ( $clean_q . '&' . $gw_param ) : $clean_q );
        $pub_dest    = $pub_origin . $clean_sub . $dest_query;
        $lan_dest    = $lan_origin !== '' ? ( $lan_origin . $clean_sub . $dest_query ) : '';
        $proxy_dest  = rtrim( $gateway_url, '/' ) . $clean_sub . ( $clean_q === '' ? '?sc_force_proxy=1' : ( $clean_q . '&sc_force_proxy=1' ) );

        echo '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="robots" content="noindex, nofollow"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>اتصال هوشمند — Epic SmartConnect 307</title>'
            . '<style>body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:radial-gradient(circle at top,#1e293b,#090d16 70%);font-family:Vazirmatn,Tahoma,sans-serif;color:#f8fafc;padding:20px}'
            . '.card{max-width:520px;width:100%;background:rgba(15,23,42,.95);border:1px solid rgba(148,163,184,.25);border-radius:20px;padding:28px;box-shadow:0 24px 60px rgba(0,0,0,.5)}'
            . '.pill{display:inline-flex;align-items:center;gap:8px;padding:5px 12px;border-radius:999px;background:rgba(20,184,166,.18);color:#5eead4;font-size:12px;font-weight:700}'
            . '.spin{width:14px;height:14px;border:2px solid rgba(94,234,212,.3);border-top-color:#5eead4;border-radius:50%;animation:s .8s linear infinite}@keyframes s{to{transform:rotate(360deg)}}'
            . '.btns{display:flex;flex-direction:column;gap:10px;margin-top:18px}'
            . '.btn{display:block;text-align:center;padding:12px 16px;border-radius:12px;text-decoration:none;font-weight:700;font-size:13.5px;border:1px solid rgba(148,163,184,.25)}'
            . '.btn-primary{background:#0d9488;color:#fff;border-color:#14b8a6}.btn-proxy{background:#2563eb;color:#fff;border-color:#3b82f6}.btn-ghost{background:rgba(255,255,255,.06);color:#e2e8f0}'
            . '.hint{margin-top:14px;font-size:12px;color:#94a3b8;line-height:1.8}</style></head><body><div class="card">'
            . '<div class="pill"><span class="spin"></span><span>Epic SmartConnect · انتخاب هوشمند مسیر</span></div>'
            . '<h1 style="margin:14px 0 8px;font-size:19px;">' . esc_html( $tunnel['label'] ?: 'دروازه اتصال هوشمند سازمانی' ) . '</h1>'
            . '<p id="sc-msg" style="margin:0;font-size:13.5px;color:#cbd5e1;line-height:1.85;">در حال سنجش سریع‌ترین مسیر اتصال (اینترنت مستقیم / شبکه داخلی LAN / پروکسی امن HTTPS)...</p>'
            . '<div class="btns">'
            . '<a class="btn btn-primary" href="' . esc_url( $pub_dest ) . '">ورود مستقیم اینترنتی (307 · بدون مصرف ترافیک هاست)</a>'
            . ( $lan_dest !== '' ? '<a class="btn btn-ghost" href="' . esc_url( $lan_dest ) . '">ورود از شبکه داخلی سازمان (LAN · رفع محدودیت NAT Loopback)</a>' : '' )
            . '<a class="btn btn-proxy" href="' . esc_url( $proxy_dest ) . '">ورود با پروکسی امن HTTPS (SSL سبز دائمی yektap.ir)</a>'
            . '</div>'
            . '<div class="hint">اگر در شبکه وای‌فای/داخلی سازمان هستید و مودم NAT Loopback را مسدود کرده باشد، سامانه به‌صورت خودکار مسیر شبکه داخلی یا پروکسی امن HTTPS را فعال می‌کند.</div>'
            . '</div><script>(function(){'
            . 'var pubOrigin=' . wp_json_encode( $pub_origin ) . ';'
            . 'var pubDest=' . wp_json_encode( $pub_dest ) . ';'
            . 'var lanOrigin=' . wp_json_encode( $lan_origin ) . ';'
            . 'var lanDest=' . wp_json_encode( $lan_dest ) . ';'
            . 'var proxyDest=' . wp_json_encode( $proxy_dest ) . ';'
            . 'var done=false;'
            . 'function go(url,label){if(done)return;done=true;var el=document.getElementById("sc-msg");if(el)el.textContent=label;window.location.replace(url);}'
            . 'function probe(origin,dest,label){if(!origin)return Promise.reject();var c=new AbortController();var t=setTimeout(function(){c.abort();},2400);'
            . 'return fetch(origin+"/health",{mode:"no-cors",cache:"no-store",signal:c.signal}).then(function(){clearTimeout(t);go(dest,label);});}'
            . 'var tasks=[probe(pubOrigin,pubDest,"مسیر مستقیم اینترنتی تایید شد · در حال انتقال...")];'
            . 'if(lanOrigin&&lanDest){tasks.push(probe(lanOrigin,lanDest,"مسیر سریع شبکه داخلی (LAN) تایید شد · در حال انتقال..."));}'
            . 'Promise.allSettled(tasks).then(function(){if(!done){go(proxyDest,"دسترسی مستقیم مسدود یا نیازمند SSL است · انتقال خودکار به پروکسی امن HTTPS...");}});'
            . 'setTimeout(function(){if(!done){go(proxyDest,"انتقال خودکار به پروکسی امن HTTPS (SSL سبز yektap.ir)...");}},2700);'
            . '})();</script></body></html>';
    }

    /**
     * Smart Reconnect & SSL/CA/DDNS Guidance Page on yektap.ir for Instant 307 Redirect mode.
     * Auto-polls `?sc_resolve=1` every 3 seconds and smoothly redirects users to the live IP once ready.
     */
    private static function render_smart_reconnect_page( array $tunnel, $subpath, $query, $is_ready ) {
        status_header( $is_ready ? 200 : 503 );
        header( 'Content-Type: text/html; charset=utf-8' );
        header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' );
        header( 'Pragma: no-cache' );
        header( 'X-Robots-Tag: noindex, nofollow, noarchive, nosnippet' );

        $gateway_url = EMSLM_SmartConnect::get_tunnel_url( $tunnel['slug'] );
        $resolve_url = add_query_arg( 'sc_resolve', '1', $gateway_url );
        $ip          = (string) $tunnel['current_ip'];
        $port        = max( 1, min( 65535, (int) $tunnel['internal_port'] ) );
        $proto       = ( $tunnel['internal_protocol'] === 'http' ) ? 'http' : 'https';
        $direct_url  = $is_ready ? ( $proto . '://' . $ip . ':' . $port . $subpath ) : '';
        $cgnat_msg   = (int) $tunnel['cgnat_detected'] === 1 ? (string) $tunnel['cgnat_reason'] : '';
        $showcase    = home_url( '/epic-smartconnect/' );

        echo '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="robots" content="noindex, nofollow"><meta name="viewport" content="width=device-width,initial-scale=1"><title>اتصال هوشمند به سرور سازمان — Epic SmartConnect 307</title></head>'
            . '<body style="margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#0f172a 0%,#1e293b 55%,#0f766e 100%);font-family:Vazirmatn,Tahoma,sans-serif;color:#f8fafc;padding:24px;">'
            . '<div style="max-width:600px;width:100%;background:rgba(15,23,42,0.94);border:1px solid rgba(148,163,184,0.28);border-radius:22px;padding:30px;box-shadow:0 26px 64px rgba(0,0,0,0.48);">'
            . '<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:14px;">'
            . '<span style="display:inline-block;padding:5px 12px;border-radius:999px;background:rgba(13,148,136,0.24);color:#5eead4;font-size:12px;font-weight:700;">Epic SmartConnect · Instant 307</span>'
            . '<span id="sc-live-badge" style="font-size:12px;color:#fbbf24;font-weight:700;">' . ( $is_ready ? 'آماده انتقال فوری' : 'در حال پایش اتصال سرور (هر ۳ ثانیه)...' ) . '</span>'
            . '</div>'
            . '<h1 style="margin:0 0 10px;font-size:21px;line-height:1.5;">' . esc_html( $tunnel['label'] ?: 'دروازه اتصال هوشمند سازمانی' ) . '</h1>'
            . '<p id="sc-status-text" style="margin:0 0 16px;font-size:13.5px;line-height:1.85;color:#cbd5e1;">'
            . ( $cgnat_msg !== ''
                ? esc_html( 'هشدار CGNAT: ' . $cgnat_msg )
                : ( $is_ready ? 'سرور سازمان شما آنلاین است و با سرعت مستقیم (ترافیک نامحدود و WebSocket کامل) متصل می‌شود.' : 'در حال شناسایی آی‌پی جدید مودم سرور داخلی شما... به محض دریافت پالس آنلاین، به‌صورت خودکار منتقل می‌شوید.' ) )
            . '</p>';

        if ( $is_ready && $direct_url !== '' ) {
            $with_gw = $direct_url . ( strpos( $direct_url, '?' ) === false ? '?' : '&' ) . 'sc_gw=' . rawurlencode( $gateway_url );
            echo '<div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:18px;">'
                . '<a id="sc-go-btn" href="' . esc_url( $with_gw ) . '" style="padding:12px 22px;border-radius:12px;background:#0d9488;color:#fff;text-decoration:none;font-weight:800;font-size:14px;">ورود فوری به سرور سازمان</a>'
                . '<a href="' . esc_url( $showcase ) . '" style="padding:12px 18px;border-radius:12px;background:rgba(255,255,255,0.08);color:#e2e8f0;text-decoration:none;font-weight:600;font-size:13px;">ارتقا به پروکسی HTTPS با SSL سبز دائمی</a>'
                . '</div>';
        }

        echo '<div style="background:rgba(30,41,59,0.85);border:1px solid rgba(148,163,184,0.22);border-radius:14px;padding:16px;font-size:12.5px;line-height:1.85;color:#cbd5e1;">'
            . '<strong style="color:#93c5fd;display:block;margin-bottom:6px;">راهنمای سریع گواهی امنیتی (SSL) و اتصال بدون وقفه در حالت 307:</strong>'
            . '<ul style="margin:0;padding-right:18px;">'
            . '<li><strong>اپلیکیشن اندروید اپیک:</strong> به‌صورت خودکار گواهی سرور شما را از طریق TOFU پین کرده و هنگام تغییر آی‌پی مودم، بدون خروج از حساب به آی‌پی جدید متصل می‌شود.</li>'
            . '<li><strong>مرورگر وب (دسکتاپ/موبایل):</strong> اگر هشدار گواهی Self-Signed روی آی‌پی نمایش داده شد، یک‌بار فایل گواهی <code>Epic Root CA</code> را از مدیر شبکه دریافت و نصب کنید (یا برای SSL سبز خودکار بدون هشدار، به پلن <strong>پرو پروکسی HTTPS</strong> ارتقا دهید).</li>'
            . '<li><strong>گزینه دامنه اختصاصی (DDNS):</strong> در صورت داشتن ساب‌دامین اختصاصی با گواهی Let\'s Encrypt، آی‌پی مودم به‌صورت لحظه‌ای بدون هیچ خطای SSL در مرورگر باز می‌شود.</li>'
            . '</ul></div>'
            . '<script>'
            . '(function(){var resolveUrl=' . wp_json_encode( $resolve_url ) . ';var sub=' . wp_json_encode( $subpath ) . ';var gw=' . wp_json_encode( $gateway_url ) . ';var isReady=' . ( $is_ready ? 'true' : 'false' ) . ';'
            . 'function poll(){fetch(resolveUrl,{cache:"no-store"}).then(function(r){return r.json();}).then(function(d){'
            . 'if(d&&d.ok&&d.target_origin){var dest=d.target_origin+sub+(sub.indexOf("?")===-1?"?":"&")+"sc_gw="+encodeURIComponent(gw);'
            . 'document.getElementById("sc-live-badge").innerText="سرور آنلاین شد · در حال انتقال...";'
            . 'window.location.replace(dest);}'
            . '}).catch(function(){});}'
            . 'if(!isReady){setInterval(poll,3000);setTimeout(poll,1200);}'
            . '})();</script>'
            . '<div style="margin-top:18px;font-size:11px;color:#64748b;text-align:center;">Epic SmartConnect Smart Reconnect · yektap.ir</div>'
            . '</div></body></html>';
    }
}
