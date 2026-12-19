<?php
/**
 * HPOS-Compatible WooCommerce Automation & Customer Dashboard for EMSLM:
 *  - Auto-issues Commercial License + 72h Pre-Install Token on Tier order completion
 *  - Auto-issues Add-on Token (EPIC-MOD-V1) on Add-on product order completion
 *  - Sends branded Persian HTML Order Email with keys, tokens & quick setup link
 *  - My Account Dashboard (`emslm-licenses`) with Copy Chips & One-Click 72h Token Renewal AJAX
 *  - Clean Front-End Single Product Showcase (automatically styled for non-Elementor themes too)
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class EMSLM_WooCommerce {

    const ENDPOINT = 'emslm-licenses';

    public static function init() {
        add_action( 'init', array( __CLASS__, 'add_my_account_endpoint' ) );
        add_filter( 'woocommerce_account_menu_items', array( __CLASS__, 'add_my_account_menu_item' ) );
        add_action( 'woocommerce_account_' . self::ENDPOINT . '_endpoint', array( __CLASS__, 'render_my_account_page' ) );

        // Order Fulfillment (HPOS safe — configurable processing / completed / both trigger)
        add_action( 'woocommerce_order_status_processing', array( __CLASS__, 'on_order_processing' ), 10, 1 );
        add_action( 'woocommerce_order_status_completed', array( __CLASS__, 'on_order_completed' ), 10, 1 );
        add_action( 'woocommerce_payment_complete', array( __CLASS__, 'on_payment_complete' ), 10, 1 );

        // Cart & HPOS Order Item meta for self-service license renewal
        add_filter( 'woocommerce_add_cart_item_data', array( __CLASS__, 'capture_renewal_cart_item_data' ), 10, 3 );
        add_filter( 'woocommerce_get_item_data', array( __CLASS__, 'display_renewal_cart_item_data' ), 10, 2 );
        add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'save_renewal_order_item_meta' ), 10, 4 );

        // Customer AJAX: 72h Pre-Install Token Renewal & Multi-Module Consolidation ESS Ticket
        add_action( 'wp_ajax_emslm_customer_renew_token', array( __CLASS__, 'ajax_customer_renew_token' ) );
        add_action( 'wp_ajax_emslm_customer_request_consolidation', array( __CLASS__, 'ajax_customer_request_consolidation' ) );

        // Front-end styling & single-product rich specs block
        add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_frontend_assets' ) );
        add_action( 'woocommerce_after_single_product_summary', array( __CLASS__, 'render_single_product_specs_auto' ), 8 );
    }

    public static function capture_renewal_cart_item_data( $cart_item_data, $product_id, $variation_id ) {
        $renew_serial = isset( $_REQUEST['emslm_renew_serial'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['emslm_renew_serial'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $renew_id     = isset( $_REQUEST['emslm_renew_license_id'] ) ? (int) $_REQUEST['emslm_renew_license_id'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( $renew_serial === '' && $renew_id <= 0 ) {
            return $cart_item_data;
        }
        global $wpdb;
        $t_lic = EMSLM_DB::table( 'licenses' );
        $lic   = $renew_id > 0
            ? EMSLM_Enterprise::get_license_by_id( $renew_id )
            : $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_lic} WHERE serial = %s OR license_key = %s LIMIT 1", $renew_serial, $renew_serial ), ARRAY_A );
        if ( ! $lic || $lic['status'] === 'revoked' ) {
            return $cart_item_data;
        }
        if ( is_user_logged_in() ) {
            $cust = EMSLM_Enterprise::get_customer_by_id( (int) $lic['customer_id'] );
            $user = wp_get_current_user();
            if ( $cust && (int) $cust['wp_user_id'] > 0 && (int) $cust['wp_user_id'] !== (int) $user->ID && ! current_user_can( 'manage_options' ) ) {
                return $cart_item_data;
            }
        }
        $cart_item_data['_emslm_renew_license_id'] = (int) $lic['id'];
        $cart_item_data['_emslm_renew_serial']     = (string) $lic['serial'];
        $cart_item_data['unique_key']              = md5( 'emslm_renew_' . $lic['id'] . '_' . $product_id . '_' . $variation_id );
        return $cart_item_data;
    }

    public static function display_renewal_cart_item_data( $item_data, $cart_item ) {
        if ( ! empty( $cart_item['_emslm_renew_serial'] ) ) {
            $item_data[] = array(
                'key'   => 'تمدید لایسنس فعلی',
                'value' => sanitize_text_field( (string) $cart_item['_emslm_renew_serial'] ),
            );
        }
        return $item_data;
    }

    public static function save_renewal_order_item_meta( $item, $cart_item_key, $values, $order ) {
        if ( ! empty( $values['_emslm_renew_license_id'] ) ) {
            $item->add_meta_data( '_emslm_renew_license_id', (int) $values['_emslm_renew_license_id'], true );
        }
        if ( ! empty( $values['_emslm_renew_serial'] ) ) {
            $item->add_meta_data( '_emslm_renew_serial', sanitize_text_field( (string) $values['_emslm_renew_serial'] ), true );
        }
    }

    public static function get_fulfillment_trigger() {
        $val = sanitize_key( (string) get_option( 'emslm_wc_fulfillment_trigger', 'both' ) );
        return in_array( $val, array( 'processing', 'completed', 'both' ), true ) ? $val : 'both';
    }

    public static function on_order_processing( $order_id ) {
        $trigger = self::get_fulfillment_trigger();
        if ( $trigger === 'processing' || $trigger === 'both' ) {
            self::fulfill_order( $order_id );
        }
    }

    public static function on_order_completed( $order_id ) {
        $trigger = self::get_fulfillment_trigger();
        if ( $trigger === 'completed' || $trigger === 'both' ) {
            self::fulfill_order( $order_id );
        }
    }

    public static function on_payment_complete( $order_id ) {
        $trigger = self::get_fulfillment_trigger();
        if ( $trigger === 'processing' || $trigger === 'both' ) {
            self::fulfill_order( $order_id );
        }
    }

    public static function add_my_account_endpoint() {
        add_rewrite_endpoint( self::ENDPOINT, EP_ROOT | EP_PAGES );
    }

    public static function add_my_account_menu_item( $items ) {
        $out = array();
        foreach ( $items as $k => $v ) {
            $out[ $k ] = $v;
            if ( $k === 'orders' ) {
                $out[ self::ENDPOINT ] = 'لایسنس‌های سیستم اپیک';
            }
        }
        if ( ! isset( $out[ self::ENDPOINT ] ) ) {
            $out[ self::ENDPOINT ] = 'لایسنس‌های سیستم اپیک';
        }
        return $out;
    }

    public static function enqueue_frontend_assets() {
        wp_enqueue_style( 'emslm-frontend', EMSLM_PLUGIN_URL . 'assets/frontend.css', array(), EMSLM_VERSION );
    }

    /**
     * Automatically renders sleek visual specs card on single WooCommerce product page
     * (skipped if Elementor Pro Theme Builder already renders the `emslm_product_specs` widget).
     */
    public static function render_single_product_specs_auto() {
        global $product;
        if ( ! $product || ! is_object( $product ) ) {
            return;
        }
        $pid  = $product->get_id();
        $slug = get_post_meta( $pid, '_emslm_item_slug', true );
        if ( empty( $slug ) ) {
            return;
        }
        if ( defined( 'EMSLM_ELEMENTOR_RENDERED_SPECS' ) ) {
            return;
        }
        echo do_shortcode( '[emslm_product_specs id="' . (int) $pid . '"]' );
    }

    /**
     * Automatic Order Fulfillment (Idempotent — safe across payment_complete & status_completed).
     */
    public static function fulfill_order( $order_id ) {
        if ( ! function_exists( 'wc_get_order' ) ) {
            return;
        }
        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            return;
        }
        if ( $order->get_meta( '_emslm_fulfilled' ) === 'yes' ) {
            return;
        }

        $issued_licenses = array();
        $issued_tokens   = array();
        $issued_addons   = array();
        $issued_tunnels  = array();

        $wp_user_id = (int) $order->get_user_id();
        $full_name  = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
        $company    = trim( (string) $order->get_billing_company() );
        $email      = sanitize_email( (string) $order->get_billing_email() );
        $mobile     = sanitize_text_field( (string) $order->get_billing_phone() );

        $customer_id = 0;

        foreach ( $order->get_items() as $item ) {
            $product_id   = (int) $item->get_product_id();
            $variation_id = (int) $item->get_variation_id();
            $target_id    = $variation_id > 0 ? $variation_id : $product_id;

            $kind = (string) get_post_meta( $target_id, '_emslm_item_kind', true );
            $slug = (string) get_post_meta( $target_id, '_emslm_item_slug', true );

            // Fallback to parent product meta or legacy ELM meta
            if ( $slug === '' && $variation_id > 0 ) {
                $kind = (string) get_post_meta( $product_id, '_emslm_item_kind', true );
                $slug = (string) get_post_meta( $product_id, '_emslm_item_slug', true );
            }
            if ( $slug === '' ) {
                $leg_tier  = (string) get_post_meta( $target_id, '_elm_tier', true );
                $leg_addon = (string) get_post_meta( $target_id, '_elm_addon_slug', true );
                if ( $leg_tier !== '' ) {
                    $kind = 'tier';
                    $slug = $leg_tier;
                } elseif ( $leg_addon !== '' ) {
                    $kind = 'addon';
                    $slug = $leg_addon;
                }
            }

            if ( $slug === '' || ! in_array( $kind, array( 'tier', 'addon', 'smartconnect' ), true ) ) {
                continue;
            }

            if ( $customer_id === 0 ) {
                $customer_id = EMSLM_Enterprise::upsert_customer( array(
                    'wp_user_id'     => $wp_user_id,
                    'full_name'      => $full_name ?: 'خریدار ووکامرس',
                    'company_name'   => $company,
                    'email'          => $email,
                    'mobile'         => $mobile,
                    'notes'          => 'ایجاد خودکار از سفارش ووکامرس #' . $order_id,
                    'merge_existing' => true,
                ) );
            }

            $qty = max( 1, (int) $item->get_quantity() );
            $renew_lic_id = (int) ( $item->get_meta( '_emslm_renew_license_id' ) ?: $order->get_meta( '_emslm_renew_license_id' ) );
            $renew_serial = sanitize_text_field( (string) ( $item->get_meta( '_emslm_renew_serial' ) ?: $order->get_meta( '_emslm_renew_serial' ) ) );

            if ( $kind === 'tier' && ( $renew_lic_id > 0 || $renew_serial !== '' ) ) {
                global $wpdb;
                $t_lic = EMSLM_DB::table( 'licenses' );
                $target_lic = $renew_lic_id > 0
                    ? EMSLM_Enterprise::get_license_by_id( $renew_lic_id )
                    : $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_lic} WHERE serial = %s OR license_key = %s LIMIT 1", $renew_serial, $renew_serial ), ARRAY_A );
                if ( $target_lic && $target_lic['status'] !== 'revoked' && ( (int) $target_lic['customer_id'] === $customer_id || (int) $target_lic['customer_id'] === 0 ) ) {
                    $duration = (int) ( get_post_meta( $target_id, '_emslm_duration_days', true ) ?: 365 );
                    $renewed  = EMSLM_Enterprise::renew_license_subscription( (int) $target_lic['id'], $duration > 0 ? $duration * $qty : 0, (int) $order_id );
                    if ( ! is_wp_error( $renewed ) && is_array( $renewed ) ) {
                        $renewed['_is_renewal'] = true;
                        $issued_licenses[]      = $renewed;
                        continue;
                    }
                }
            }

            for ( $i = 0; $i < $qty; $i++ ) {
                if ( $kind === 'tier' ) {
                    $tier_meta = EMSLM_Manifest::get_tier( $slug );
                    $max_users = (int) get_post_meta( $target_id, '_emslm_max_users', true );
                    if ( $max_users <= 0 && $tier_meta ) {
                        $max_users = (int) $tier_meta['maxUsers'];
                    }
                    $duration  = (int) ( get_post_meta( $target_id, '_emslm_duration_days', true ) ?: 365 );
                    $grace     = (int) ( get_post_meta( $target_id, '_emslm_offline_grace_days', true ) ?: 10 );
                    $max_trf   = (int) ( get_post_meta( $target_id, '_emslm_max_transfers', true ) ?: 2 );
                    $ttl_hours = (int) ( get_post_meta( $target_id, '_emslm_install_token_ttl', true ) ?: 72 );
                    $mods_raw  = (string) get_post_meta( $target_id, '_emslm_included_modules', true );
                    $modules   = $mods_raw !== '' ? array_map( 'trim', explode( ',', $mods_raw ) ) : array();

                    $lic = EMSLM_Enterprise::create_license( array(
                        'customer_id'        => $customer_id,
                        'order_id'           => $order_id,
                        'tier'               => $slug,
                        'max_users'          => $max_users,
                        'duration_days'      => $duration,
                        'offline_grace_days' => $grace,
                        'max_transfers'      => $max_trf,
                        'modules'            => $modules,
                        'activation_mode'    => 'online',
                        'notes'              => 'صدور خودکار از سفارش ووکامرس #' . $order_id,
                    ) );

                    if ( ! is_wp_error( $lic ) && is_array( $lic ) ) {
                        $issued_licenses[] = $lic;
                        $tok = EMSLM_Enterprise::create_install_token( array(
                            'customer_id' => $customer_id,
                            'license_id'  => (int) $lic['id'],
                            'order_id'    => $order_id,
                            'tier'        => $slug,
                            'max_users'   => $max_users,
                            'modules'     => $modules,
                            'ttl_hours'   => $ttl_hours,
                        ) );
                        if ( ! is_wp_error( $tok ) && is_array( $tok ) ) {
                            $issued_tokens[] = $tok;
                        }
                    }
                } elseif ( $kind === 'addon' ) {
                    // Find customer's latest active Epic license to link add-on
                    global $wpdb;
                    $t_lic = EMSLM_DB::table( 'licenses' );
                    $parent_lic_id = (int) $wpdb->get_var(
                        $wpdb->prepare( "SELECT id FROM {$t_lic} WHERE customer_id = %d AND status != 'revoked' ORDER BY id DESC LIMIT 1", $customer_id )
                    );
                    $duration = (int) ( get_post_meta( $target_id, '_emslm_duration_days', true ) ?: 365 );
                    $grant = EMSLM_Enterprise::create_addon_grant( array(
                        'customer_id'   => $customer_id,
                        'license_id'    => $parent_lic_id,
                        'order_id'      => $order_id,
                        'modules'       => array( $slug ),
                        'duration_days' => $duration,
                    ) );
                    if ( ! is_wp_error( $grant ) && is_array( $grant ) ) {
                        $issued_addons[] = $grant;
                    }
                } elseif ( $kind === 'smartconnect' && class_exists( 'EMSLM_SmartConnect' ) ) {
                    global $wpdb;
                    $t_lic = EMSLM_DB::table( 'licenses' );
                    $parent_lic_id = (int) $wpdb->get_var(
                        $wpdb->prepare( "SELECT id FROM {$t_lic} WHERE customer_id = %d AND status != 'revoked' ORDER BY id DESC LIMIT 1", $customer_id )
                    );
                    $duration = (int) ( get_post_meta( $target_id, '_emslm_duration_days', true ) ?: 30 );
                    $quota_gb = (int) ( get_post_meta( $target_id, '_emslm_traffic_quota_gb', true ) ?: 250 );
                    $tun = EMSLM_SmartConnect::create_or_extend_tunnel( array(
                        'customer_id'      => $customer_id,
                        'wp_user_id'       => $wp_user_id,
                        'license_id'       => $parent_lic_id,
                        'order_id'         => $order_id,
                        'label'            => $company ?: ( $full_name ?: 'سرویس SmartConnect #' . $order_id ),
                        'plan_slug'        => $slug,
                        'days'             => $duration,
                        'traffic_quota_gb' => $quota_gb,
                    ) );
                    if ( is_array( $tun ) ) {
                        $issued_tunnels[] = $tun;
                    }
                }
            }
        }

        if ( empty( $issued_licenses ) && empty( $issued_addons ) && empty( $issued_tunnels ) ) {
            return;
        }

        $account_url = function_exists( 'wc_get_account_endpoint_url' )
            ? wc_get_account_endpoint_url( self::ENDPOINT )
            : home_url( '/my-account/' );

        $fulfillment_payload = array(
            'order_id'         => (int) $order_id,
            'wp_user_id'       => $wp_user_id,
            'customer_id'      => $customer_id,
            'customer_name'    => $full_name ?: ( $company ?: 'مشتری گرامی' ),
            'company_name'     => $company,
            'email'            => $email,
            'mobile'           => $mobile,
            'account_url'      => $account_url,
            'licenses'         => $issued_licenses,
            'tokens'           => $issued_tokens,
            'addons'           => $issued_addons,
            'create_ess_ticket'=> (int) get_option( 'emslm_wc_auto_ess_ticket', 1 ) === 1,
            'send_telegram'    => (int) get_option( 'emslm_wc_auto_telegram', 1 ) === 1,
            'send_sms_alert'   => (int) get_option( 'emslm_wc_auto_sms_alert', 1 ) === 1,
        );

        // 1. Auto-create ESS Support Ticket (if ESS plugin active & enabled) so its ticket code is included in Email & Alert-Only SMS
        $ess_ticket = null;
        if ( $fulfillment_payload['create_ess_ticket'] ) {
            $ess_ticket = apply_filters( 'emslm_create_fulfillment_ess_ticket', null, (int) $order_id, $fulfillment_payload );
        }
        $ticket_id   = is_array( $ess_ticket ) ? (int) ( $ess_ticket['ticket_id'] ?? 0 ) : 0;
        $ticket_code = is_array( $ess_ticket ) ? (string) ( $ess_ticket['public_code'] ?? '' ) : '';
        $ticket_url  = is_array( $ess_ticket ) ? (string) ( $ess_ticket['ticket_url'] ?? $account_url ) : $account_url;
        $fulfillment_payload['ess_ticket_id']   = $ticket_id;
        $fulfillment_payload['ess_ticket_code'] = $ticket_code;
        $fulfillment_payload['ess_ticket_url']  = $ticket_url;

        $order->update_meta_data( '_emslm_fulfilled', 'yes' );
        $order->update_meta_data( '_emslm_customer_id', $customer_id );
        if ( $ticket_id > 0 ) {
            $order->update_meta_data( '_emslm_ess_ticket_id', $ticket_id );
            $order->update_meta_data( '_emslm_ess_ticket_code', $ticket_code );
        }
        $order->add_order_note( sprintf(
            'سیستم لایسنس اپیک (EMSLM v%s): %d لایسنس اصلی، %d توکن پیش‌نصب، %d ماژول افزایشی و %d دروازه SmartConnect صادر/تمدید شد.%s',
            EMSLM_VERSION,
            count( $issued_licenses ),
            count( $issued_tokens ),
            count( $issued_addons ),
            count( $issued_tunnels ),
            $ticket_code !== '' ? ' تیکت پشتیبانی ESS: ' . $ticket_code . '.' : ''
        ) );
        $order->save();

        // 2. Full HTML Email with license keys, pre-install tokens, add-on tokens, SmartConnect credentials & ESS ticket link
        if ( $email !== '' ) {
            self::send_fulfillment_email( $email, $full_name ?: $company, $order_id, $issued_licenses, $issued_tokens, $issued_addons, $ticket_code, $ticket_url, $issued_tunnels );
        }

        // 3. Notify ESS Bridge for Telegram Bot delivery + Alert-Only SMS (NEVER raw keys in SMS) + Site notification
        do_action( 'emslm_order_fulfilled', (int) $order_id, $fulfillment_payload );
    }

    private static function send_fulfillment_email( $to, $name, $order_id, array $licenses, array $tokens, array $addons, $ticket_code = '', $ticket_url = '', array $tunnels = array() ) {
        $account_url = function_exists( 'wc_get_account_endpoint_url' )
            ? wc_get_account_endpoint_url( self::ENDPOINT )
            : home_url( '/my-account/' );

        $subject = 'لایسنس و توکن نصب سیستم مدیریتی اپیک — سفارش #' . $order_id;
        $body    = '<div dir="rtl" style="font-family:Tahoma,Arial,sans-serif;max-width:680px;margin:0 auto;background:#f8fafc;padding:24px;border-radius:12px;color:#0f172a;">';
        $body   .= '<div style="background:#0f172a;color:#fff;padding:20px 24px;border-radius:10px;margin-bottom:20px;">';
        $body   .= '<h2 style="margin:0 0 6px;">سیستم جامع مدیریتی اپیک (Epic Managing System)</h2>';
        $body   .= '<p style="margin:0;opacity:.85;font-size:13px;">سفارش #' . (int) $order_id . ' با موفقیت پردازش شد — تحویل آنی لایسنس</p></div>';
        $body   .= '<p>سلام ' . esc_html( $name ?: 'مشتری گرامی' ) . '،</p>';
        $body   .= '<p>از انتخاب <strong>سیستم جامع مدیریتی اپیک</strong> سپاسگزاریم. اطلاعات لایسنس و نصب شما آماده استفاده است:</p>';

        if ( $ticket_code !== '' ) {
            $body .= '<div style="background:#ecfdf5;border:1px solid #6ee7b7;border-radius:8px;padding:12px 14px;margin:12px 0;font-size:13px;">';
            $body .= '<strong>تیکت اختصاصی پشتیبانی و تحویل لایسنس (ESS):</strong> <code dir="ltr">' . esc_html( $ticket_code ) . '</code>';
            if ( $ticket_url !== '' ) {
                $body .= ' — <a href="' . esc_url( $ticket_url ) . '" style="color:#047857;font-weight:bold;">مشاهده تیکت در سایت</a>';
            }
            $body .= '</div>';
        }

        foreach ( $licenses as $lic ) {
            $body .= '<div style="background:#fff;border:1px solid #cbd5e1;border-right:4px solid #2563eb;border-radius:8px;padding:14px;margin:12px 0;">';
            $body .= '<div><strong>کلید لایسنس تجاری:</strong> <code dir="ltr" style="background:#eff6ff;padding:3px 8px;border-radius:4px;font-size:14px;">' . esc_html( $lic['license_key'] ) . '</code></div>';
            $body .= '<div style="margin-top:6px;"><strong>سریال:</strong> <code>' . esc_html( $lic['serial'] ) . '</code> | <strong>پله:</strong> ' . esc_html( $lic['tier'] ) . ' | <strong>سقف کاربران:</strong> ' . (int) $lic['max_users'] . '</div>';
            $body .= '</div>';
        }
        foreach ( $tokens as $tok ) {
            $body .= '<div style="background:#fff;border:1px solid #cbd5e1;border-right:4px solid #0d9488;border-radius:8px;padding:14px;margin:12px 0;">';
            $body .= '<div><strong>توکن پیش‌نصب یکبارمصرف (معتبر تا ۷۲ ساعت):</strong></div>';
            $body .= '<div style="margin-top:6px;word-break:break-all;direction:ltr;font-family:monospace;font-size:11px;background:#f1f5f9;padding:8px;border-radius:6px;">' . esc_html( $tok['compact_token'] ) . '</div>';
            $body .= '<div style="margin-top:6px;font-size:12px;color:#475569;">در صورت تاخیر در نصب، در هر زمان می‌توانید از حساب کاربری خود دکمه «تمدید ۷۲ ساعته توکن» را بزنید.</div>';
            $body .= '</div>';
        }
        foreach ( $addons as $ad ) {
            $body .= '<div style="background:#fff;border:1px solid #cbd5e1;border-right:4px solid #7c3aed;border-radius:8px;padding:14px;margin:12px 0;">';
            $body .= '<div><strong>کد فعال‌سازی ماژول افزایشی (' . esc_html( $ad['grant_id'] ) . '):</strong></div>';
            $body .= '<div style="margin-top:6px;word-break:break-all;direction:ltr;font-family:monospace;font-size:11px;background:#f5f3ff;padding:8px;border-radius:6px;">' . esc_html( $ad['compact_token'] ) . '</div>';
            $body .= '</div>';
        }
        foreach ( $tunnels as $sc ) {
            $sc_url = class_exists( 'EMSLM_SmartConnect' ) ? EMSLM_SmartConnect::get_tunnel_url( $sc['slug'] ) : home_url( '/' . $sc['slug'] . '/' );
            $body .= '<div style="background:#fff;border:1px solid #cbd5e1;border-right:4px solid #059669;border-radius:8px;padding:14px;margin:12px 0;">';
            $body .= '<div><strong>دروازه اتصال هوشمند Epic SmartConnect (' . esc_html( $sc['tunnel_uid'] ) . '):</strong></div>';
            $body .= '<div style="margin-top:6px;">لینک اختصاصی HTTPS: <code dir="ltr" style="background:#ecfdf5;padding:3px 8px;border-radius:4px;">' . esc_html( $sc_url ) . '</code></div>';
            $body .= '<div style="margin-top:6px;font-size:12px;color:#475569;">برای کپی کلید محرمانه HMAC، دانلود Agent ویندوز/لینوکس و اجرای تست سلامت به حساب کاربری خود در yektap.ir مراجعه کنید.</div>';
            $body .= '</div>';
        }

        $body .= '<p style="margin-top:20px;"><a href="' . esc_url( $account_url ) . '" style="display:inline-block;background:#2563eb;color:#fff;padding:10px 22px;border-radius:8px;text-decoration:none;font-weight:bold;">ورود به داشبورد لایسنس‌ها و دانلود فایل‌های نصاب</a></p>';
        $body .= '</div>';

        wp_mail( $to, $subject, $body, array( 'Content-Type: text/html; charset=UTF-8' ) );
    }

    /**
     * Customer My Account Dashboard (`emslm-licenses`).
     */
    public static function render_my_account_page() {
        if ( ! is_user_logged_in() ) {
            echo '<p>لطفاً ابتدا وارد حساب کاربری خود شوید.</p>';
            return;
        }
        global $wpdb;
        $user   = wp_get_current_user();
        $t_cust = EMSLM_DB::table( 'customers' );
        $cust_ids = $wpdb->get_col(
            $wpdb->prepare( "SELECT id FROM {$t_cust} WHERE wp_user_id = %d OR (email != '' AND email = %s)", (int) $user->ID, (string) $user->user_email )
        );

        echo '<div class="emslm-account-wrap" dir="rtl">';
        echo '<div class="emslm-account-header">';
        echo '<h3>لایسنس‌ها و توکن‌های سیستم جامع مدیریتی اپیک</h3>';
        echo '<p>تمامی کلیدهای فعال‌سازی، توکن‌های پیش‌نصب ۷۲ ساعته و کدهای ماژول‌های خریداری‌شده در این بخش در دسترس شماست.</p>';
        echo '</div>';

        if ( empty( $cust_ids ) ) {
            echo '<div class="emslm-empty-box">هنوز هیچ لایسنس سازمانی اصلی به حساب کاربری شما متصل نشده است.</div>';
            if ( class_exists( 'EMSLM_SmartConnect_UI' ) ) {
                EMSLM_SmartConnect_UI::render_my_account_section( $user, array() );
            }
            echo '</div>';
            return;
        }

        $in_clause = implode( ',', array_map( 'intval', $cust_ids ) );
        $t_lic     = EMSLM_DB::table( 'licenses' );
        $t_inst    = EMSLM_DB::table( 'install_tokens' );
        $t_addon   = EMSLM_DB::table( 'addon_grants' );

        $licenses = $wpdb->get_results( "SELECT * FROM {$t_lic} WHERE customer_id IN ({$in_clause}) ORDER BY id DESC", ARRAY_A );
        $tokens   = $wpdb->get_results( "SELECT * FROM {$t_inst} WHERE customer_id IN ({$in_clause}) ORDER BY id DESC", ARRAY_A );
        $addons   = $wpdb->get_results( "SELECT * FROM {$t_addon} WHERE customer_id IN ({$in_clause}) ORDER BY id DESC", ARRAY_A );

        $nonce = wp_create_nonce( 'emslm_customer_renew' );

        if ( ! empty( $licenses ) ) {
            $non_revoked_count = 0;
            foreach ( $licenses as $chk ) {
                if ( $chk['status'] !== 'revoked' ) {
                    $non_revoked_count++;
                }
            }
            echo '<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin:14px 0 8px;">';
            echo '<h4 class="emslm-sec-title" style="margin:0;">لایسنس‌های سازمانی فعال</h4>';
            if ( $non_revoked_count > 1 || ( $non_revoked_count >= 1 && ! empty( $addons ) ) ) {
                echo '<button type="button" class="emslm-btn-sm is-accent" onclick="document.getElementById(\'emslmConsolidateModal\').style.display=\'flex\';">تجمیع ماژول‌ها و یکپارچه‌سازی در یک لایسنس (ESS)</button>';
            }
            echo '</div>';

            $cart_base = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' );

            foreach ( $licenses as $lic ) {
                $tier_meta = EMSLM_Manifest::get_tier( (string) $lic['tier'] );
                $tier_name = $tier_meta ? $tier_meta['titleFa'] : $lic['tier'];
                $used_trf  = (int) $lic['transfer_count'];
                $max_trf   = max( 1, (int) ( $lic['max_transfers'] ?? 2 ) );
                $exp_ts    = ! empty( $lic['expires_at'] ) ? strtotime( (string) $lic['expires_at'] ) : 0;
                $days_left = $exp_ts > 0 ? (int) ceil( ( $exp_ts - time() ) / 86400 ) : null;
                $replaced_by = (int) ( $lic['replaced_by_license_id'] ?? 0 );
                $cons_from   = json_decode( (string) ( $lic['consolidated_from_ids'] ?? '[]' ), true );

                $wc_prod_id = class_exists( 'EMSLM_Catalog' ) ? EMSLM_Catalog::find_existing_wc_product( 'tier', (string) $lic['tier'] ) : 0;
                $renew_url  = $wc_prod_id > 0
                    ? add_query_arg( array( 'add-to-cart' => $wc_prod_id, 'emslm_renew_serial' => $lic['serial'] ), $cart_base )
                    : '';

                echo '<div class="emslm-acc-card">';
                echo '<div class="emslm-acc-card-top">';
                echo '<div><strong>' . esc_html( $tier_name ) . '</strong> <span class="emslm-pill">' . esc_html( $lic['status'] ) . '</span>';
                if ( is_array( $cons_from ) && ! empty( $cons_from ) ) {
                    echo ' <span class="emslm-pill is-ok">لایسنس یکپارچه‌شده (' . (int) count( $cons_from ) . ' ماژول)</span>';
                }
                if ( $replaced_by > 0 && $lic['status'] !== 'revoked' ) {
                    echo ' <span class="emslm-pill is-warn">در انتظار فعال‌سازی لایسنس جایگزین</span>';
                }
                echo '</div>';
                echo '<div>سقف کاربران: <strong>' . esc_html( EMSLM_Calendar::fa_digits( number_format( (int) $lic['max_users'] ) ) ) . '</strong> | سهمیه انتقال سرور: <strong>' . esc_html( EMSLM_Calendar::fa_digits( $used_trf . ' از ' . $max_trf ) ) . '</strong></div>';
                echo '</div>';
                echo '<div class="emslm-copy-row"><span>کلید لایسنس:</span><code dir="ltr">' . esc_html( $lic['license_key'] ) . '</code><button type="button" class="emslm-copy-btn" onclick="navigator.clipboard.writeText(\'' . esc_js( $lic['license_key'] ) . '\');this.innerText=\'کپی شد!\';">کپی کلید</button></div>';
                echo '<div class="emslm-acc-meta">سریال: <code>' . esc_html( $lic['serial'] ) . '</code> | تاریخ انقضا: ' . esc_html( ! empty( $lic['expires_at'] ) ? EMSLM_Calendar::format_dual( $lic['expires_at'], false ) : 'دائمی' );
                if ( $days_left !== null ) {
                    echo $days_left > 0
                        ? ' <span class="emslm-pill is-ok">(' . esc_html( EMSLM_Calendar::fa_digits( $days_left . ' روز باقیمانده' ) ) . ' — با تمدید اضافه می‌شود)</span>'
                        : ' <span class="emslm-pill is-warn">(منقضی‌شده)</span>';
                }
                echo '</div>';
                if ( $lic['status'] !== 'revoked' && $replaced_by === 0 && $renew_url !== '' && ! empty( $lic['expires_at'] ) && (int) $lic['is_trial'] === 0 ) {
                    echo '<div class="emslm-acc-actions" style="margin-top:10px;">';
                    echo '<a href="' . esc_url( $renew_url ) . '" class="emslm-btn-sm is-accent" style="text-decoration:none;display:inline-block;">تمدید اعتبار و افزودن به زمان باقی‌مانده 🛒</a>';
                    echo '</div>';
                }
                echo '</div>';
            }
        }

        if ( ! empty( $tokens ) ) {
            echo '<h4 class="emslm-sec-title">توکن‌های پیش‌نصب (EPIC-INST-V1)</h4>';
            foreach ( $tokens as $tok ) {
                $is_used = (int) $tok['is_used'] === 1;
                $expired = ! $is_used && strtotime( (string) $tok['expires_at'] ) < time();
                echo '<div class="emslm-acc-card">';
                echo '<div class="emslm-acc-card-top">';
                echo '<div><strong>توکن ' . esc_html( $tok['token_id'] ) . '</strong> (' . esc_html( $tok['tier'] ) . ')</div>';
                echo '<div>' . ( $is_used ? '<span class="emslm-pill is-ok">مصرف‌شده روی سرور</span>' : ( $expired ? '<span class="emslm-pill is-warn">منقضی‌شده — قابل تمدید</span>' : '<span class="emslm-pill is-ok">معتبر تا ' . esc_html( EMSLM_Calendar::format_dual( $tok['expires_at'] ) ) . '</span>' ) ) . '</div>';
                echo '</div>';
                echo '<div class="emslm-token-box" dir="ltr" id="emslm-tok-' . (int) $tok['id'] . '">' . esc_html( $tok['compact_token'] ) . '</div>';
                echo '<div class="emslm-acc-actions">';
                echo '<button type="button" class="emslm-btn-sm" onclick="navigator.clipboard.writeText(document.getElementById(\'emslm-tok-' . (int) $tok['id'] . '\').innerText);this.innerText=\'کپی شد!\';">کپی توکن پیش‌نصب</button>';
                if ( ! $is_used ) {
                    echo '<button type="button" class="emslm-btn-sm is-accent" onclick="emslmRenewToken(' . (int) $tok['id'] . ', this)">تمدید ۷۲ ساعته توکن</button>';
                }
                echo '</div></div>';
            }
        }

        if ( ! empty( $addons ) ) {
            echo '<h4 class="emslm-sec-title">کدهای فعال‌سازی ماژول‌های افزایشی (EPIC-MOD-V1)</h4>';
            foreach ( $addons as $ad ) {
                $mods = json_decode( (string) $ad['modules_json'], true ) ?: array();
                echo '<div class="emslm-acc-card">';
                echo '<div class="emslm-acc-card-top"><strong>' . esc_html( $ad['grant_id'] ) . '</strong><span>ماژول‌ها: ' . esc_html( implode( '، ', $mods ) ) . '</span></div>';
                echo '<div class="emslm-token-box" dir="ltr" id="emslm-ad-' . (int) $ad['id'] . '">' . esc_html( $ad['compact_token'] ) . '</div>';
                echo '<div class="emslm-acc-actions"><button type="button" class="emslm-btn-sm" onclick="navigator.clipboard.writeText(document.getElementById(\'emslm-ad-' . (int) $ad['id'] . '\').innerText);this.innerText=\'کپی شد!\';">کپی کد ماژول</button></div>';
                echo '</div>';
            }
        }

        // Consolidation ESS Ticket Modal
        if ( ! empty( $licenses ) ) : ?>
            <div id="emslmConsolidateModal" style="display:none;position:fixed;inset:0;background:rgba(9,27,51,.75);z-index:99999;align-items:center;justify-content:center;padding:16px;" dir="rtl">
                <div style="background:#fff;border-radius:16px;max-width:600px;width:100%;padding:24px;box-shadow:0 20px 50px rgba(0,0,0,.35);max-height:90vh;overflow-y:auto;">
                    <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid #e2e8f0;padding-bottom:12px;margin-bottom:14px;">
                        <h4 style="margin:0;color:#0F294A;">درخواست تجمیع ماژول‌ها و صدور لایسنس یکپارچه (ESS)</h4>
                        <button type="button" onclick="document.getElementById('emslmConsolidateModal').style.display='none';" style="border:0;background:#f1f5f9;border-radius:8px;padding:6px 10px;cursor:pointer;">✕</button>
                    </div>
                    <p style="font-size:13px;color:#475569;margin-top:0;">اگر چند لایسنس یا ماژول افزایشی را جداگانه خریداری کرده‌اید، موارد زیر را انتخاب کنید تا تیکت اختصاصی در سیستم پشتیبانی اپیک ثبت شود. لایسنس‌های فعلی شما تا زمان فعال‌سازی لایسنس یکپارچه در پنل سوپرادمین فعال باقی می‌مانند.</p>
                    <form id="emslmConsolidateForm" onsubmit="return emslmSubmitConsolidation(event);">
                        <div style="margin-bottom:12px;">
                            <strong style="display:block;margin-bottom:6px;font-size:13px;">لایسنس‌های سازمانی جهت تجمیع:</strong>
                            <?php foreach ( $licenses as $cl ) : if ( $cl['status'] === 'revoked' ) continue; ?>
                                <label style="display:flex;align-items:center;gap:8px;padding:6px 8px;border:1px solid #e2e8f0;border-radius:8px;margin-bottom:6px;font-size:13px;">
                                    <input type="checkbox" name="license_ids[]" value="<?php echo (int) $cl['id']; ?>" checked>
                                    <span><code><?php echo esc_html( $cl['serial'] ); ?></code> — <?php echo esc_html( $cl['tier'] ); ?> (تا <?php echo (int) $cl['max_users']; ?> کاربر)</span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <?php if ( ! empty( $addons ) ) : ?>
                        <div style="margin-bottom:12px;">
                            <strong style="display:block;margin-bottom:6px;font-size:13px;">ماژول‌های افزایشی (EPIC-MOD-V1):</strong>
                            <?php foreach ( $addons as $ca ) :
                                $cmods = json_decode( (string) $ca['modules_json'], true ) ?: array(); ?>
                                <label style="display:flex;align-items:center;gap:8px;padding:6px 8px;border:1px solid #e2e8f0;border-radius:8px;margin-bottom:6px;font-size:13px;">
                                    <input type="checkbox" name="addon_ids[]" value="<?php echo (int) $ca['id']; ?>" checked>
                                    <span><code><?php echo esc_html( $ca['grant_id'] ); ?></code> — <?php echo esc_html( implode( '، ', $cmods ) ); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                        <div style="margin-bottom:14px;">
                            <label style="display:block;font-weight:600;margin-bottom:6px;font-size:13px;">توضیحات، تعداد کاربران یا مدت تمدید موردنظر:</label>
                            <textarea name="notes" rows="3" style="width:100%;border:1px solid #cbd5e1;border-radius:8px;padding:8px;" placeholder="مثلاً لطفاً تمام ماژول‌های ما را به همراه تمدید یک‌ساله در یک لایسنس یکپارچه ادغام فرمایید."></textarea>
                        </div>
                        <div id="emslmConsMsg" style="margin-bottom:10px;font-size:13px;"></div>
                        <button type="submit" id="emslmConsBtn" class="emslm-btn-sm is-accent" style="padding:10px 18px;font-size:14px;">ثبت تیکت یکپارچه‌سازی در پشتیبانی اپیک</button>
                    </form>
                </div>
            </div>
        <?php endif;

        if ( class_exists( 'EMSLM_SmartConnect_UI' ) ) {
            EMSLM_SmartConnect_UI::render_my_account_section( $user, $cust_ids );
        }

        ?>
        <script>
        function emslmRenewToken(tokenId, btn) {
            btn.disabled = true;
            btn.innerText = 'در حال تمدید ۷۲ ساعته...';
            var fd = new FormData();
            fd.append('action', 'emslm_customer_renew_token');
            fd.append('nonce', '<?php echo esc_js( $nonce ); ?>');
            fd.append('token_id', tokenId);
            fetch('<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', { method: 'POST', body: fd })
                .then(function(r){ return r.json(); })
                .then(function(res){
                    if (res && res.success) {
                        var el = document.getElementById('emslm-tok-' + tokenId);
                        if (el) el.innerText = res.data.compact_token;
                        btn.innerText = 'تمدید شد (معتبر تا ' + res.data.expires_dual + ')';
                    } else {
                        alert((res && res.data && res.data.message) ? res.data.message : 'خطا در تمدید توکن');
                        btn.disabled = false;
                        btn.innerText = 'تمدید ۷۲ ساعته توکن';
                    }
                })
                .catch(function(){
                    btn.disabled = false;
                    btn.innerText = 'تمدید ۷۲ ساعته توکن';
                });
        }
        function emslmSubmitConsolidation(ev) {
            ev.preventDefault();
            var form = document.getElementById('emslmConsolidateForm');
            var btn = document.getElementById('emslmConsBtn');
            var msg = document.getElementById('emslmConsMsg');
            btn.disabled = true;
            btn.innerText = 'در حال ثبت تیکت...';
            var fd = new FormData(form);
            fd.append('action', 'emslm_customer_request_consolidation');
            fd.append('nonce', '<?php echo esc_js( $nonce ); ?>');
            fetch('<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', { method: 'POST', body: fd })
                .then(function(r){ return r.json(); })
                .then(function(res){
                    btn.disabled = false;
                    btn.innerText = 'ثبت تیکت یکپارچه‌سازی در پشتیبانی اپیک';
                    if (res && res.success) {
                        msg.innerHTML = '<div style="background:#dcfce7;color:#166534;padding:10px;border-radius:8px;">' + res.data.message + (res.data.ticket_url ? ' <a href="' + res.data.ticket_url + '" style="font-weight:700;text-decoration:underline;">مشاهده تیکت</a>' : '') + '</div>';
                    } else {
                        msg.innerHTML = '<div style="background:#fee2e2;color:#991b1b;padding:10px;border-radius:8px;">' + ((res && res.data && res.data.message) ? res.data.message : 'خطا در ثبت تیکت') + '</div>';
                    }
                })
                .catch(function(){
                    btn.disabled = false;
                    btn.innerText = 'ثبت تیکت یکپارچه‌سازی در پشتیبانی اپیک';
                });
            return false;
        }
        </script>
        <?php
        echo '</div>';
    }

    public static function ajax_customer_renew_token() {
        check_ajax_referer( 'emslm_customer_renew', 'nonce' );
        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => 'ابتدا وارد حساب کاربری شوید.' ) );
        }
        $tid = (int) ( $_POST['token_id'] ?? 0 );
        $res = EMSLM_Enterprise::renew_install_token( $tid, 72, get_current_user_id() );
        if ( is_wp_error( $res ) ) {
            wp_send_json_error( array( 'message' => $res->get_error_message() ) );
        }
        wp_send_json_success( array(
            'compact_token' => $res['compact_token'],
            'expires_dual'  => EMSLM_Calendar::format_dual( $res['expires_at'] ),
        ) );
    }

    public static function ajax_customer_request_consolidation() {
        check_ajax_referer( 'emslm_customer_renew', 'nonce' );
        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => 'ابتدا وارد حساب کاربری شوید.' ) );
        }
        global $wpdb;
        $user   = wp_get_current_user();
        $t_cust = EMSLM_DB::table( 'customers' );
        $cust_ids = $wpdb->get_col(
            $wpdb->prepare( "SELECT id FROM {$t_cust} WHERE wp_user_id = %d OR (email != '' AND email = %s)", (int) $user->ID, (string) $user->user_email )
        );
        if ( empty( $cust_ids ) ) {
            wp_send_json_error( array( 'message' => 'حساب مشتری سازمانی متصل به این کاربر یافت نشد.' ) );
        }
        $in_clause   = implode( ',', array_map( 'intval', $cust_ids ) );
        $req_lic_ids = isset( $_POST['license_ids'] ) ? array_map( 'intval', (array) wp_unslash( $_POST['license_ids'] ) ) : array();
        $req_ad_ids  = isset( $_POST['addon_ids'] ) ? array_map( 'intval', (array) wp_unslash( $_POST['addon_ids'] ) ) : array();
        $notes       = sanitize_textarea_field( wp_unslash( $_POST['notes'] ?? '' ) );

        $t_lic   = EMSLM_DB::table( 'licenses' );
        $t_addon = EMSLM_DB::table( 'addon_grants' );
        $sel_lics = array();
        if ( ! empty( $req_lic_ids ) ) {
            $id_in    = implode( ',', $req_lic_ids );
            $sel_lics = (array) $wpdb->get_results( "SELECT id, serial, tier, max_users, expires_at, modules_json, status FROM {$t_lic} WHERE id IN ({$id_in}) AND customer_id IN ({$in_clause})", ARRAY_A );
        }
        $sel_addons = array();
        if ( ! empty( $req_ad_ids ) ) {
            $ad_in      = implode( ',', $req_ad_ids );
            $sel_addons = (array) $wpdb->get_results( "SELECT id, grant_id, modules_json, expires_at FROM {$t_addon} WHERE id IN ({$ad_in}) AND customer_id IN ({$in_clause})", ARRAY_A );
        }
        if ( empty( $sel_lics ) && empty( $sel_addons ) ) {
            wp_send_json_error( array( 'message' => 'حداقل یک لایسنس یا ماژول را برای تجمیع انتخاب کنید.' ) );
        }

        $payload = array(
            'wp_user_id'    => (int) $user->ID,
            'customer_name' => $user->display_name ?: $user->user_login,
            'email'         => (string) $user->user_email,
            'licenses'      => $sel_lics,
            'addons'        => $sel_addons,
            'notes'         => $notes,
            'admin_url'     => admin_url( 'admin.php?page=emslm-studio&tab=licenses' ),
        );

        $ticket = apply_filters( 'emslm_create_consolidation_ess_ticket', null, $payload );
        EMSLM_DB::log_audit(
            'CONSOLIDATION_TICKET_REQUESTED',
            'info',
            'customer',
            (string) $user->ID,
            sprintf( 'درخواست تجمیع %d لایسنس و %d ماژول ثبت شد.', count( $sel_lics ), count( $sel_addons ) ),
            $payload
        );

        if ( is_array( $ticket ) && ! empty( $ticket['public_code'] ) ) {
            wp_send_json_success( array(
                'ticket_code' => $ticket['public_code'],
                'ticket_url'  => $ticket['ticket_url'] ?? '',
                'message'     => sprintf( 'تیکت یکپارچه‌سازی با کد %s در پشتیبانی اپیک ثبت شد.', esc_html( $ticket['public_code'] ) ),
            ) );
        }
        wp_send_json_success( array(
            'message' => 'درخواست تجمیع با موفقیت در پیشخوان ثبت شد و توسط تیم فنی yektap.ir پیگیری می‌شود.',
        ) );
    }
}
