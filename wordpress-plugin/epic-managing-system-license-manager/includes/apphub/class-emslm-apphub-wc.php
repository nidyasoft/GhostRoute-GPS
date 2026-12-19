<?php
/**
 * HPOS-Compatible WooCommerce Integration & My Account App Licenses Dashboard for EMSLM AppHub.
 * Uses dedicated endpoint `epic-app-licenses` & `_emslm_apphub_*` meta — ZERO interference with `emslm-licenses`.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class EMSLM_AppHub_WC {

    const ENDPOINT = 'epic-app-licenses';

    private static $is_syncing = false;

    public static function init() {
        add_action( 'init', array( __CLASS__, 'add_my_account_endpoint' ) );
        add_filter( 'woocommerce_get_query_vars', array( __CLASS__, 'add_query_vars' ), 20 );
        add_filter( 'woocommerce_account_menu_items', array( __CLASS__, 'add_my_account_menu_item' ), 30 );
        add_action( 'woocommerce_account_' . self::ENDPOINT . '_endpoint', array( __CLASS__, 'render_my_account_page' ) );
        add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_frontend_assets' ) );

        // Cart & HPOS Order Item meta for self-service AppHub renewal, upgrade, and VIP conversion
        add_filter( 'woocommerce_add_cart_item_data', array( __CLASS__, 'capture_cart_item_data' ), 10, 3 );
        add_filter( 'woocommerce_get_item_data', array( __CLASS__, 'display_cart_item_data' ), 10, 2 );
        add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'save_order_item_meta' ), 10, 4 );

        // HPOS-safe order lifecycle
        add_action( 'woocommerce_order_status_processing', array( __CLASS__, 'fulfill_order' ), 15, 1 );
        add_action( 'woocommerce_order_status_completed', array( __CLASS__, 'fulfill_order' ), 15, 1 );
        add_action( 'woocommerce_payment_complete', array( __CLASS__, 'fulfill_order' ), 15, 1 );
        add_action( 'woocommerce_order_refunded', array( __CLASS__, 'on_order_refunded' ), 15, 2 );
        add_action( 'woocommerce_email_after_order_table', array( __CLASS__, 'render_order_email_section' ), 15, 4 );

        // Bi-directional 2-way Sync: AppHub Plan <-> WooCommerce Variation
        add_action( 'emslm_apphub_plan_saved', array( __CLASS__, 'on_plan_saved_sync_wc' ), 10, 3 );
        add_action( 'woocommerce_save_product_variation', array( __CLASS__, 'on_wc_variation_saved_sync_plan' ), 25, 2 );
        add_action( 'woocommerce_update_product_variation', array( __CLASS__, 'on_wc_variation_update_sync_plan' ), 25, 1 );

        // Customer AJAX actions in My Account & Direct Cart Action for variable apphub_app plans
        add_action( 'wp_ajax_emslm_apphub_customer_transfer', array( __CLASS__, 'ajax_customer_transfer' ) );
        add_action( 'wp_ajax_emslm_apphub_customer_offline_sign', array( __CLASS__, 'ajax_customer_offline_sign' ) );
        add_action( 'wp_ajax_emslm_apphub_add_to_cart', array( __CLASS__, 'ajax_add_to_cart' ) );
        add_action( 'wp_ajax_nopriv_emslm_apphub_add_to_cart', array( __CLASS__, 'ajax_add_to_cart' ) );
    }

    public static function capture_cart_item_data( $cart_item_data, $product_id, $variation_id ) {
        $upgrade_serial = isset( $_REQUEST['apphub_upgrade_serial'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['apphub_upgrade_serial'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $renew_serial   = isset( $_REQUEST['apphub_renew_serial'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['apphub_renew_serial'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

        if ( $upgrade_serial !== '' ) {
            $lic = EMSLM_AppHub_Engine::get_license_by_key_or_serial( $upgrade_serial );
            if ( $lic && $lic['status'] !== 'revoked' ) {
                if ( ! is_user_logged_in() || (int) $lic['wp_user_id'] === 0 || (int) $lic['wp_user_id'] === get_current_user_id() || current_user_can( 'manage_options' ) ) {
                    $cart_item_data['_emslm_apphub_upgrade_serial'] = (string) $lic['serial'];
                    $cart_item_data['unique_key']                   = md5( 'apphub_upg_' . $lic['serial'] . '_' . $product_id . '_' . $variation_id );
                    return $cart_item_data;
                }
            }
        }
        if ( $renew_serial !== '' ) {
            $lic = EMSLM_AppHub_Engine::get_license_by_key_or_serial( $renew_serial );
            if ( $lic && $lic['status'] !== 'revoked' ) {
                if ( ! is_user_logged_in() || (int) $lic['wp_user_id'] === 0 || (int) $lic['wp_user_id'] === get_current_user_id() || current_user_can( 'manage_options' ) ) {
                    $cart_item_data['_emslm_apphub_renew_serial'] = (string) $lic['serial'];
                    $cart_item_data['unique_key']                 = md5( 'apphub_ren_' . $lic['serial'] . '_' . $product_id . '_' . $variation_id );
                    return $cart_item_data;
                }
            }
        }
        return $cart_item_data;
    }

    public static function display_cart_item_data( $item_data, $cart_item ) {
        if ( ! empty( $cart_item['_emslm_apphub_upgrade_serial'] ) ) {
            $item_data[] = array(
                'key'   => 'ارتقای لایسنس / تبدیل VIP',
                'value' => sanitize_text_field( (string) $cart_item['_emslm_apphub_upgrade_serial'] ),
            );
        } elseif ( ! empty( $cart_item['_emslm_apphub_renew_serial'] ) ) {
            $item_data[] = array(
                'key'   => 'تمدید لایسنس اپلیکیشن',
                'value' => sanitize_text_field( (string) $cart_item['_emslm_apphub_renew_serial'] ),
            );
        }
        return $item_data;
    }

    public static function save_order_item_meta( $item, $cart_item_key, $values, $order ) {
        if ( ! empty( $values['_emslm_apphub_upgrade_serial'] ) ) {
            $item->add_meta_data( '_emslm_apphub_upgrade_serial', sanitize_text_field( (string) $values['_emslm_apphub_upgrade_serial'] ), true );
        }
        if ( ! empty( $values['_emslm_apphub_renew_serial'] ) ) {
            $item->add_meta_data( '_emslm_apphub_renew_serial', sanitize_text_field( (string) $values['_emslm_apphub_renew_serial'] ), true );
        }
    }

    public static function ajax_add_to_cart() {
        check_ajax_referer( 'emslm_apphub_public', 'nonce' );
        if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
            wp_send_json_error( array( 'message' => 'سبد خرید ووکامرس در دسترس نیست.' ), 500 );
        }
        $product_id     = (int) ( $_POST['product_id'] ?? 0 );
        $variation_id   = (int) ( $_POST['variation_id'] ?? 0 );
        $qty            = max( 1, (int) ( $_POST['quantity'] ?? 1 ) );
        $renew_serial   = sanitize_text_field( wp_unslash( $_POST['renew_serial'] ?? '' ) );
        $upgrade_serial = sanitize_text_field( wp_unslash( $_POST['upgrade_serial'] ?? '' ) );

        if ( $product_id <= 0 ) {
            wp_send_json_error( array( 'message' => 'محصول معتبر انتخاب نشده است.' ), 400 );
        }
        $var_attrs = array();
        if ( $variation_id > 0 && function_exists( 'wc_get_product' ) ) {
            $var = wc_get_product( $variation_id );
            if ( $var && method_exists( $var, 'get_variation_attributes' ) ) {
                $var_attrs = $var->get_variation_attributes();
            }
        }
        $cart_meta = array();
        if ( $upgrade_serial !== '' ) {
            $cart_meta['_emslm_apphub_upgrade_serial'] = $upgrade_serial;
            $cart_meta['unique_key']                   = md5( 'apphub_upg_' . $upgrade_serial . '_' . $product_id . '_' . $variation_id );
        } elseif ( $renew_serial !== '' ) {
            $cart_meta['_emslm_apphub_renew_serial'] = $renew_serial;
            $cart_meta['unique_key']                 = md5( 'apphub_ren_' . $renew_serial . '_' . $product_id . '_' . $variation_id );
        }

        $key = WC()->cart->add_to_cart( $product_id, $qty, $variation_id, $var_attrs, $cart_meta );
        if ( ! $key ) {
            wp_send_json_error( array( 'message' => 'امکان افزودن این پلن به سبد خرید وجود نداشت.' ), 400 );
        }
        wp_send_json_success( array(
            'cart_url' => function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' ),
            'message'  => 'با موفقیت به سبد خرید اضافه شد.',
        ) );
    }

    public static function add_my_account_endpoint() {
        add_rewrite_endpoint( self::ENDPOINT, EP_ROOT | EP_PAGES );
    }

    public static function add_query_vars( $vars ) {
        $vars[ self::ENDPOINT ] = self::ENDPOINT;
        return $vars;
    }

    public static function add_my_account_menu_item( $items ) {
        $out      = array();
        $inserted = false;
        foreach ( $items as $k => $v ) {
            $out[ $k ] = $v;
            if ( $k === 'emslm-licenses' || $k === 'orders' ) {
                if ( $k === 'emslm-licenses' ) {
                    $out[ self::ENDPOINT ] = 'لایسنس اپلیکیشن‌ها';
                    $inserted              = true;
                }
            }
        }
        if ( ! $inserted ) {
            $logout = $out['customer-logout'] ?? null;
            unset( $out['customer-logout'] );
            $out[ self::ENDPOINT ] = 'لایسنس اپلیکیشن‌ها';
            if ( $logout !== null ) {
                $out['customer-logout'] = $logout;
            }
        }
        return $out;
    }

    public static function enqueue_frontend_assets() {
        if ( function_exists( 'is_account_page' ) && is_account_page() ) {
            wp_enqueue_style( 'emslm-apphub-front', EMSLM_PLUGIN_URL . 'assets/apphub-front.css', array(), EMSLM_VERSION );
        }
    }

    /**
     * Auto-creates or updates Simple / Variable WooCommerce product(s) mapped to an app's active plans.
     */
    public static function sync_wc_product_for_app( $app_id, $mode = 'variable' ) {
        if ( ! class_exists( 'WC_Product_Variable' ) || ! class_exists( 'WC_Product_Simple' ) ) {
            return new WP_Error( 'apphub_no_wc', 'افزونه ووکامرس روی سایت فعال نیست.' );
        }
        global $wpdb;
        $app     = EMSLM_AppHub_Engine::get_app_by_slug_or_id( $app_id );
        $t_plans = EMSLM_AppHub_DB::table( 'app_plans' );
        $plans   = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$t_plans} WHERE app_id = %d AND is_active = 1 AND price_toman >= 0 ORDER BY sort_order ASC",
            (int) $app_id
        ), ARRAY_A );
        if ( ! $app || empty( $plans ) ) {
            return new WP_Error( 'apphub_no_plans', 'اپلیکیشن یا پلن فعالی برای ساخت محصول یافت نشد.' );
        }

        if ( $mode === 'simple' ) {
            $created_ids = array();
            foreach ( $plans as $pl ) {
                $pid = (int) $pl['wc_product_id'];
                $p   = $pid > 0 ? wc_get_product( $pid ) : null;
                if ( ! $p || $p->get_type() !== 'simple' ) {
                    $p = new WC_Product_Simple();
                }
                $p->set_name( $app['app_name'] . ' — ' . $pl['title'] );
                $p->set_status( 'publish' );
                $p->set_catalog_visibility( 'visible' );
                $p->set_virtual( true );
                $p->set_regular_price( (string) $pl['price_toman'] );
                $p->set_description( (string) $app['description'] );
                $p->update_meta_data( '_emslm_apphub_app_id', (int) $app['id'] );
                $p->update_meta_data( '_emslm_apphub_plan_id', (int) $pl['id'] );
                $new_id = $p->save();
                $wpdb->update( $t_plans, array( 'wc_product_id' => $new_id, 'wc_variation_id' => 0 ), array( 'id' => (int) $pl['id'] ) );
                $created_ids[] = $new_id;
            }
            return array( 'mode' => 'simple', 'product_ids' => $created_ids );
        }

        // Dedicated Variable AppHub Product mode: WC_Product_AppHub_App (`apphub_app`)
        if ( class_exists( 'EMSLM_AppHub_Showcase' ) ) {
            EMSLM_AppHub_Showcase::load_custom_product_class();
        }
        $parent_id = 0;
        foreach ( $plans as $pl ) {
            if ( (int) $pl['wc_product_id'] > 0 && (int) $pl['wc_variation_id'] > 0 ) {
                $parent_id = (int) $pl['wc_product_id'];
                break;
            }
        }
        if ( $parent_id <= 0 ) {
            $found_parents = get_posts( array(
                'post_type'      => 'product',
                'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
                'posts_per_page' => 1,
                'fields'         => 'ids',
                'meta_query'     => array(
                    array( 'key' => '_emslm_apphub_app_id', 'value' => (int) $app['id'] ),
                ),
            ) );
            if ( ! empty( $found_parents ) ) {
                $parent_id = (int) $found_parents[0];
            }
        }

        $target_class = class_exists( 'WC_Product_AppHub_App' ) ? 'WC_Product_AppHub_App' : 'WC_Product_Variable';
        $parent       = $parent_id > 0 ? wc_get_product( $parent_id ) : null;
        if ( $parent && $parent_id > 0 && ! in_array( $parent->get_type(), array( 'apphub_app', 'variable' ), true ) ) {
            $parent = null;
            $parent_id = 0;
        }
        if ( $parent_id > 0 && $parent && $parent->get_type() === 'variable' && class_exists( 'WC_Product_AppHub_App' ) ) {
            wp_set_object_terms( $parent_id, 'apphub_app', 'product_type' );
            $parent = new WC_Product_AppHub_App( $parent_id );
        } elseif ( ! $parent ) {
            $parent = new $target_class();
        }

        $parent->set_name( 'لایسنس رسمی ' . $app['app_name'] );
        $parent->set_status( 'publish' );
        $parent->set_catalog_visibility( 'visible' );
        $parent->set_virtual( true );
        if ( ! empty( $app['description'] ) ) {
            $parent->set_description( (string) $app['description'] );
        }
        $parent->update_meta_data( '_emslm_apphub_app_id', (int) $app['id'] );
        $parent->update_meta_data( '_emslm_apphub_app_slug', (string) $app['app_slug'] );

        $attr = new WC_Product_Attribute();
        $attr->set_name( 'پلن لایسنس' );
        $attr->set_options( array_map( static function ( $pl ) {
            return ! empty( $pl['variation_code'] ) ? (string) $pl['variation_code'] : (string) $pl['title'];
        }, $plans ) );
        $attr->set_visible( true );
        $attr->set_variation( true );
        $parent->set_attributes( array( $attr ) );

        // Attach bundled Ghost GPS icon (or app icon) to Media Library if thumbnail missing
        if ( (int) $parent->get_image_id() <= 0 && $app['app_slug'] === 'epic-ghost-gps' ) {
            $thumb_id = self::ensure_media_attachment_from_plugin(
                'assets/images/epic-ghost-gps-icon.png',
                'epic-ghost-gps-icon',
                'آیکون رسمی اپلیکیشن Epic Ghost GPS'
            );
            if ( $thumb_id > 0 ) {
                $parent->set_image_id( $thumb_id );
            }
        }

        $parent_id = $parent->save();
        if ( class_exists( 'WC_Product_AppHub_App' ) ) {
            wp_set_object_terms( $parent_id, 'apphub_app', 'product_type' );
        }

        self::$is_syncing = true;
        $var_ids          = array();
        try {
            foreach ( $plans as $pl ) {
                $vid = (int) $pl['wc_variation_id'];
                $var = $vid > 0 ? wc_get_product( $vid ) : null;
                if ( ! $var || $var->get_type() !== 'variation' ) {
                    $var = new WC_Product_Variation();
                    $var->set_parent_id( $parent_id );
                }
                $var_label = ! empty( $pl['variation_code'] ) ? (string) $pl['variation_code'] : (string) $pl['title'];
                $var->set_attributes( array( sanitize_title( 'پلن لایسنس' ) => $var_label ) );
                $var->set_regular_price( (string) $pl['price_toman'] );
                $var->set_virtual( true );
                $var->set_status( 'publish' );
                $var->update_meta_data( '_emslm_apphub_app_id', (int) $app['id'] );
                $var->update_meta_data( '_emslm_apphub_plan_id', (int) $pl['id'] );
                $var->update_meta_data( '_emslm_apphub_license_prefix', (string) ( $pl['license_prefix'] ?? '' ) );
                $var->update_meta_data( '_emslm_apphub_store_billing_type', (string) ( $pl['store_billing_type'] ?? 'auto' ) );
                $saved_vid = $var->save();
                $wpdb->update( $t_plans, array( 'wc_product_id' => $parent_id, 'wc_variation_id' => $saved_vid ), array( 'id' => (int) $pl['id'] ) );
                $var_ids[] = $saved_vid;
            }
            WC_Product_Variable::sync( $parent_id );
        } finally {
            self::$is_syncing = false;
        }
        return array( 'mode' => 'apphub_app', 'product_id' => $parent_id, 'variation_ids' => $var_ids );
    }

    /**
     * Sideloads a bundled plugin asset image once into the WordPress Media Library (idempotent by _apphub_media_slug).
     */
    public static function ensure_media_attachment_from_plugin( $rel_path, $media_slug, $title ) {
        $existing = get_posts( array(
            'post_type'      => 'attachment',
            'post_status'    => 'inherit',
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'meta_query'     => array(
                array( 'key' => '_apphub_media_slug', 'value' => sanitize_key( $media_slug ) ),
            ),
        ) );
        if ( ! empty( $existing ) ) {
            return (int) $existing[0];
        }
        $src = trailingslashit( EMSLM_PLUGIN_DIR ) . ltrim( $rel_path, '/' );
        if ( ! file_exists( $src ) || ! function_exists( 'wp_upload_bits' ) ) {
            return 0;
        }
        $bytes  = @file_get_contents( $src );
        if ( $bytes === false ) {
            return 0;
        }
        $fname  = basename( $src );
        $upload = wp_upload_bits( $fname, null, $bytes );
        if ( ! empty( $upload['error'] ) || empty( $upload['file'] ) ) {
            return 0;
        }
        $wp_filetype = wp_check_filetype( $fname, null );
        $attach_id   = wp_insert_attachment( array(
            'post_mime_type' => $wp_filetype['type'] ?: 'image/png',
            'post_title'     => sanitize_text_field( $title ),
            'post_content'   => '',
            'post_status'    => 'inherit',
        ), $upload['file'] );
        if ( is_wp_error( $attach_id ) || ! $attach_id ) {
            return 0;
        }
        if ( file_exists( ABSPATH . 'wp-admin/includes/image.php' ) ) {
            require_once ABSPATH . 'wp-admin/includes/image.php';
            $meta = wp_generate_attachment_metadata( $attach_id, $upload['file'] );
            wp_update_attachment_metadata( $attach_id, $meta );
        }
        update_post_meta( $attach_id, '_apphub_media_slug', sanitize_key( $media_slug ) );
        return (int) $attach_id;
    }

    /**
     * Hook: AppHub Plan saved -> push price/attribute/meta to linked WooCommerce Variation (recursion-guarded).
     */
    public static function on_plan_saved_sync_wc( $plan_id, $app_id = 0, $fields = array() ) {
        if ( self::$is_syncing ) {
            return;
        }
        self::sync_plan_to_wc_variation( $plan_id );
    }

    public static function sync_plan_to_wc_variation( $plan_id ) {
        if ( self::$is_syncing || ! function_exists( 'wc_get_product' ) ) {
            return false;
        }
        $plan = EMSLM_AppHub_Engine::get_plan( $plan_id );
        if ( ! $plan ) {
            return false;
        }
        self::$is_syncing = true;
        try {
            $vid = (int) $plan['wc_variation_id'];
            $pid = (int) $plan['wc_product_id'];
            if ( $vid > 0 ) {
                $var = wc_get_product( $vid );
                if ( $var && $var->get_type() === 'variation' ) {
                    $var->set_regular_price( (string) $plan['price_toman'] );
                    $var->update_meta_data( '_emslm_apphub_app_id', (int) $plan['app_id'] );
                    $var->update_meta_data( '_emslm_apphub_plan_id', (int) $plan['id'] );
                    $var->update_meta_data( '_emslm_apphub_license_prefix', (string) ( $plan['license_prefix'] ?? '' ) );
                    $var->update_meta_data( '_emslm_apphub_store_billing_type', (string) ( $plan['store_billing_type'] ?? 'auto' ) );
                    if ( ! empty( $plan['variation_code'] ) ) {
                        $attrs = $var->get_attributes();
                        if ( is_array( $attrs ) && ! empty( $attrs ) ) {
                            $first_key          = array_key_first( $attrs );
                            $attrs[ $first_key ] = (string) $plan['variation_code'];
                            $var->set_attributes( $attrs );
                        }
                    }
                    $var->save();
                    $parent_id = $var->get_parent_id();
                    if ( $parent_id > 0 && class_exists( 'WC_Product_Variable' ) ) {
                        WC_Product_Variable::sync( $parent_id );
                    }
                    return true;
                }
            } elseif ( $pid > 0 ) {
                $prod = wc_get_product( $pid );
                if ( $prod && $prod->get_type() === 'simple' ) {
                    $prod->set_regular_price( (string) $plan['price_toman'] );
                    $prod->update_meta_data( '_emslm_apphub_app_id', (int) $plan['app_id'] );
                    $prod->update_meta_data( '_emslm_apphub_plan_id', (int) $plan['id'] );
                    $prod->save();
                    return true;
                }
            }
        } finally {
            self::$is_syncing = false;
        }
        return false;
    }

    /**
     * Hook: WC Variation edited in WooCommerce Admin -> sync price/label/meta back into wp_emslm_apphub_app_plans.
     */
    public static function on_wc_variation_saved_sync_plan( $variation_id, $loop = 0 ) {
        self::on_wc_variation_update_sync_plan( $variation_id );
    }

    public static function on_wc_variation_update_sync_plan( $variation_id ) {
        if ( self::$is_syncing || ! function_exists( 'wc_get_product' ) ) {
            return;
        }
        global $wpdb;
        $t_plans = EMSLM_AppHub_DB::table( 'app_plans' );
        $vid     = (int) $variation_id;
        if ( $vid <= 0 ) {
            return;
        }
        $plan = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_plans} WHERE wc_variation_id = %d LIMIT 1", $vid ), ARRAY_A );
        if ( ! $plan ) {
            $meta_pid = (int) get_post_meta( $vid, '_emslm_apphub_plan_id', true );
            if ( $meta_pid > 0 ) {
                $plan = EMSLM_AppHub_Engine::get_plan( $meta_pid );
            }
        }
        if ( ! $plan ) {
            return;
        }
        $var = wc_get_product( $vid );
        if ( ! $var ) {
            return;
        }
        self::$is_syncing = true;
        try {
            $reg_price = $var->get_regular_price();
            $attrs     = method_exists( $var, 'get_attributes' ) ? $var->get_attributes() : array();
            $first_lbl = is_array( $attrs ) && ! empty( $attrs ) ? trim( (string) reset( $attrs ) ) : '';
            $upd       = array(
                'wc_product_id'   => (int) $var->get_parent_id(),
                'wc_variation_id' => $vid,
                'updated_at'      => current_time( 'mysql' ),
            );
            if ( $reg_price !== '' && is_numeric( $reg_price ) ) {
                $upd['price_toman'] = max( 0, (int) round( (float) $reg_price ) );
            }
            if ( $first_lbl !== '' ) {
                $upd['variation_code'] = sanitize_text_field( $first_lbl );
            }
            $lp = (string) get_post_meta( $vid, '_emslm_apphub_license_prefix', true );
            if ( $lp !== '' ) {
                $upd['license_prefix'] = strtoupper( preg_replace( '/[^A-Za-z0-9\-]/', '', $lp ) );
            }
            $bt = (string) get_post_meta( $vid, '_emslm_apphub_store_billing_type', true );
            if ( in_array( $bt, array( 'auto', 'subscription', 'inapp' ), true ) ) {
                $upd['store_billing_type'] = $bt;
            }
            $wpdb->update( $t_plans, $upd, array( 'id' => (int) $plan['id'] ) );
            EMSLM_AppHub_DB::audit( (int) $plan['app_id'], 'wc_variation_synced_to_plan', 'plan', (string) $plan['id'], array(
                'variation_id' => $vid,
                'price_toman'  => $upd['price_toman'] ?? $plan['price_toman'],
            ) );
        } finally {
            self::$is_syncing = false;
        }
    }

    /**
     * Lists existing WooCommerce variable / apphub_app products for the Admin Existing-Product Linker.
     */
    public static function list_existing_wc_variable_products() {
        if ( ! function_exists( 'wc_get_product' ) ) {
            return array();
        }
        $posts = get_posts( array(
            'post_type'      => 'product',
            'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
            'posts_per_page' => 150,
            'orderby'        => 'ID',
            'order'          => 'DESC',
            'fields'         => 'ids',
        ) );
        $out = array();
        foreach ( (array) $posts as $pid ) {
            $prod = wc_get_product( $pid );
            if ( ! $prod ) {
                continue;
            }
            $type = $prod->get_type();
            if ( ! in_array( $type, array( 'variable', 'apphub_app', 'simple' ), true ) ) {
                continue;
            }
            $children = method_exists( $prod, 'get_children' ) ? $prod->get_children() : array();
            $out[]    = array(
                'id'              => (int) $pid,
                'title'           => $prod->get_name(),
                'type'            => $type,
                'status'          => $prod->get_status(),
                'variation_count' => is_array( $children ) ? count( $children ) : 0,
                'linked_app_id'   => (int) get_post_meta( $pid, '_emslm_apphub_app_id', true ),
                'permalink'       => get_permalink( $pid ),
            );
        }
        return $out;
    }

    public static function get_wc_product_variations_detail( $wc_product_id ) {
        if ( ! function_exists( 'wc_get_product' ) || $wc_product_id <= 0 ) {
            return array();
        }
        $prod = wc_get_product( (int) $wc_product_id );
        if ( ! $prod || ! method_exists( $prod, 'get_children' ) ) {
            return array();
        }
        $out = array();
        foreach ( (array) $prod->get_children() as $vid ) {
            $v = wc_get_product( $vid );
            if ( ! $v ) {
                continue;
            }
            $attrs = method_exists( $v, 'get_attributes' ) ? $v->get_attributes() : array();
            $label = implode( ' / ', array_filter( array_map( 'strval', (array) $attrs ) ) );
            if ( $label === '' ) {
                $label = $v->get_name();
            }
            $out[] = array(
                'id'             => (int) $vid,
                'label'          => $label,
                'price'          => $v->get_regular_price(),
                'sku'            => $v->get_sku(),
                'linked_plan_id' => (int) get_post_meta( $vid, '_emslm_apphub_plan_id', true ),
            );
        }
        return $out;
    }

    /**
     * Links an existing WooCommerce product (variable, apphub_app, or simple) to an AppHub app with full 2-way plan/variation mapping.
     */
    public static function link_existing_wc_product( $app_id, $wc_product_id, array $var_to_plan_map = array(), $convert_to_apphub_app = true, $import_unmapped = false, $create_missing_variations = false ) {
        if ( ! function_exists( 'wc_get_product' ) ) {
            return new WP_Error( 'apphub_no_wc', 'ووکامرس فعال نیست.' );
        }
        global $wpdb;
        $t_plans = EMSLM_AppHub_DB::table( 'app_plans' );
        $app     = EMSLM_AppHub_Engine::get_app_by_slug_or_id( (int) $app_id );
        $prod    = wc_get_product( (int) $wc_product_id );
        if ( ! $app || ! $prod ) {
            return new WP_Error( 'apphub_bad_link', 'اپلیکیشن یا محصول ووکامرس انتخاب‌شده معتبر نیست.' );
        }

        $pid = (int) $wc_product_id;
        update_post_meta( $pid, '_emslm_apphub_app_id', (int) $app['id'] );
        update_post_meta( $pid, '_emslm_apphub_app_slug', (string) $app['app_slug'] );

        if ( $convert_to_apphub_app && $prod->get_type() === 'variable' ) {
            wp_set_object_terms( $pid, 'apphub_app', 'product_type' );
        }

        $mapped_count  = 0;
        $imported_cnt  = 0;
        $created_cnt   = 0;
        $linked_pids   = array();

        foreach ( $var_to_plan_map as $vid => $plan_id ) {
            $vid     = (int) $vid;
            $plan_id = (int) $plan_id;
            if ( $vid <= 0 ) {
                continue;
            }
            if ( $plan_id > 0 ) {
                $plan = EMSLM_AppHub_Engine::get_plan( $plan_id );
                if ( $plan && (int) $plan['app_id'] === (int) $app['id'] ) {
                    $wpdb->update( $t_plans, array(
                        'wc_product_id'   => $pid,
                        'wc_variation_id' => $vid,
                        'updated_at'      => current_time( 'mysql' ),
                    ), array( 'id' => $plan_id ) );
                    update_post_meta( $vid, '_emslm_apphub_app_id', (int) $app['id'] );
                    update_post_meta( $vid, '_emslm_apphub_plan_id', $plan_id );
                    update_post_meta( $vid, '_emslm_apphub_license_prefix', (string) ( $plan['license_prefix'] ?? '' ) );
                    update_post_meta( $vid, '_emslm_apphub_store_billing_type', (string) ( $plan['store_billing_type'] ?? 'auto' ) );
                    $linked_pids[] = $plan_id;
                    $mapped_count++;
                }
            } elseif ( $import_unmapped ) {
                $v = wc_get_product( $vid );
                if ( $v ) {
                    $attrs = method_exists( $v, 'get_attributes' ) ? $v->get_attributes() : array();
                    $label = trim( implode( ' ', array_filter( array_map( 'strval', (array) $attrs ) ) ) ) ?: $v->get_name();
                    $new_p = EMSLM_AppHub_Engine::save_plan( (int) $app['id'], array(
                        'plan_slug'       => 'wc_var_' . $vid,
                        'title'           => $label,
                        'variation_code'  => $label,
                        'price_toman'     => (int) round( (float) $v->get_regular_price() ),
                        'duration_days'   => 30,
                        'license_model'   => 'subscription',
                        'wc_product_id'   => $pid,
                        'wc_variation_id' => $vid,
                    ) );
                    if ( ! is_wp_error( $new_p ) && ! empty( $new_p['id'] ) ) {
                        update_post_meta( $vid, '_emslm_apphub_app_id', (int) $app['id'] );
                        update_post_meta( $vid, '_emslm_apphub_plan_id', (int) $new_p['id'] );
                        $linked_pids[] = (int) $new_p['id'];
                        $imported_cnt++;
                    }
                }
            }
        }

        if ( $create_missing_variations && in_array( $prod->get_type(), array( 'variable', 'apphub_app' ), true ) ) {
            $all_plans = $wpdb->get_results( $wpdb->prepare(
                "SELECT * FROM {$t_plans} WHERE app_id = %d AND is_active = 1 ORDER BY sort_order ASC",
                (int) $app['id']
            ), ARRAY_A );
            // Find existing attribute key on parent
            $attrs_parent = $prod->get_attributes();
            $attr_slug    = 'پلن لایسنس';
            if ( is_array( $attrs_parent ) && ! empty( $attrs_parent ) ) {
                $first_attr = reset( $attrs_parent );
                if ( is_object( $first_attr ) && method_exists( $first_attr, 'get_name' ) ) {
                    $attr_slug = $first_attr->get_name();
                }
            }
            self::$is_syncing = true;
            try {
                foreach ( (array) $all_plans as $pl ) {
                    if ( (int) $pl['wc_variation_id'] > 0 && in_array( (int) $pl['id'], $linked_pids, true ) ) {
                        continue;
                    }
                    if ( (int) $pl['wc_product_id'] === $pid && (int) $pl['wc_variation_id'] > 0 ) {
                        continue;
                    }
                    $var = new WC_Product_Variation();
                    $var->set_parent_id( $pid );
                    $lbl = ! empty( $pl['variation_code'] ) ? (string) $pl['variation_code'] : (string) $pl['title'];
                    $var->set_attributes( array( sanitize_title( $attr_slug ) => $lbl ) );
                    $var->set_regular_price( (string) $pl['price_toman'] );
                    $var->set_virtual( true );
                    $var->set_status( 'publish' );
                    $var->update_meta_data( '_emslm_apphub_app_id', (int) $app['id'] );
                    $var->update_meta_data( '_emslm_apphub_plan_id', (int) $pl['id'] );
                    $new_vid = $var->save();
                    $wpdb->update( $t_plans, array( 'wc_product_id' => $pid, 'wc_variation_id' => $new_vid ), array( 'id' => (int) $pl['id'] ) );
                    $created_cnt++;
                }
                if ( $created_cnt > 0 ) {
                    WC_Product_Variable::sync( $pid );
                }
            } finally {
                self::$is_syncing = false;
            }
        }

        EMSLM_AppHub_DB::audit( (int) $app['id'], 'wc_existing_product_linked', 'product', (string) $pid, array(
            'mapped'   => $mapped_count,
            'imported' => $imported_cnt,
            'created'  => $created_cnt,
        ) );

        return array(
            'product_id' => $pid,
            'mapped'     => $mapped_count,
            'imported'   => $imported_cnt,
            'created'    => $created_cnt,
        );
    }

    /**
     * HPOS-Safe Order Fulfillment: auto-issue, renew, or in-place upgrade AppHub licenses.
     */
    public static function fulfill_order( $order_id ) {
        if ( ! function_exists( 'wc_get_order' ) ) {
            return;
        }
        $order = wc_get_order( $order_id );
        if ( ! $order || $order->get_meta( '_emslm_apphub_fulfilled' ) === 'yes' ) {
            return;
        }

        global $wpdb;
        $t_plans         = EMSLM_AppHub_DB::table( 'app_plans' );
        $issued_licenses = array();

        foreach ( $order->get_items() as $item ) {
            $pid = $item->get_product_id();
            $vid = $item->get_variation_id();
            $qty = max( 1, (int) $item->get_quantity() );

            $plan = null;
            if ( $vid > 0 ) {
                $plan = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_plans} WHERE wc_variation_id = %d LIMIT 1", $vid ), ARRAY_A );
            }
            if ( ! $plan && $pid > 0 ) {
                $plan = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_plans} WHERE wc_product_id = %d AND wc_variation_id = 0 LIMIT 1", $pid ), ARRAY_A );
            }
            if ( ! $plan ) {
                $target_pid = $vid > 0 ? $vid : $pid;
                $meta_plan  = (int) get_post_meta( $target_pid, '_emslm_apphub_plan_id', true );
                if ( $meta_plan > 0 ) {
                    $plan = EMSLM_AppHub_Engine::get_plan( $meta_plan );
                }
            }
            if ( ! $plan ) {
                continue;
            }

            $renew_serial   = sanitize_text_field( (string) ( $item->get_meta( '_emslm_apphub_renew_serial' ) ?: $order->get_meta( '_emslm_apphub_renew_serial' ) ) );
            $upgrade_serial = sanitize_text_field( (string) ( $item->get_meta( '_emslm_apphub_upgrade_serial' ) ?: $order->get_meta( '_emslm_apphub_upgrade_serial' ) ) );

            if ( $upgrade_serial !== '' ) {
                $existing = EMSLM_AppHub_Engine::get_license_by_key_or_serial( $upgrade_serial, (int) $plan['app_id'] );
                if ( $existing ) {
                    $upd = EMSLM_AppHub_Engine::upgrade_license( (int) $existing['id'], (int) $plan['id'] );
                    if ( ! is_wp_error( $upd ) ) {
                        $issued_licenses[] = $upd;
                        continue;
                    }
                }
            }

            if ( $renew_serial !== '' ) {
                $existing = EMSLM_AppHub_Engine::get_license_by_key_or_serial( $renew_serial, (int) $plan['app_id'] );
                if ( $existing ) {
                    $ren = EMSLM_AppHub_Engine::renew_license( (int) $existing['id'], max( 1, (int) $plan['duration_days'] ) * $qty );
                    if ( ! is_wp_error( $ren ) ) {
                        $issued_licenses[] = $ren;
                        continue;
                    }
                }
            }

            for ( $i = 0; $i < $qty; $i++ ) {
                $lic = EMSLM_AppHub_Engine::issue_license( array(
                    'app_id'         => (int) $plan['app_id'],
                    'plan_id'        => (int) $plan['id'],
                    'wp_user_id'     => (int) $order->get_user_id(),
                    'customer_email' => $order->get_billing_email(),
                    'customer_phone' => $order->get_billing_phone(),
                    'order_id'       => (int) $order_id,
                    'channel'        => 'DIRECT_WEBSITE',
                    'notes'          => sprintf( 'صادرشده خودکار از سفارش ووکامرس #%d', (int) $order_id ),
                ) );
                if ( ! is_wp_error( $lic ) ) {
                    $issued_licenses[] = $lic;
                }
            }
        }

        if ( empty( $issued_licenses ) ) {
            return;
        }

        $order->update_meta_data( '_emslm_apphub_fulfilled', 'yes' );
        $order->update_meta_data( '_emslm_apphub_licenses', wp_json_encode( array_map( static function ( $l ) { return $l['serial']; }, $issued_licenses ) ) );
        $order->save();

        if ( function_exists( 'do_action' ) ) {
            do_action( 'emslm_apphub_wc_order_fulfilled', (int) $order_id, $issued_licenses, $order );
        }
    }

    public static function on_order_refunded( $order_id, $refund_id ) {
        if ( ! function_exists( 'wc_get_order' ) ) {
            return;
        }
        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            return;
        }
        // Only revoke automatically on full refund or explicit refunded status
        $remaining = (float) $order->get_remaining_refund_amount();
        if ( $remaining > 0.01 && $order->get_status() !== 'refunded' ) {
            return;
        }
        global $wpdb;
        $t_lics = EMSLM_AppHub_DB::table( 'app_licenses' );
        $rows   = $wpdb->get_results( $wpdb->prepare( "SELECT id FROM {$t_lics} WHERE order_id = %d AND status != 'revoked'", (int) $order_id ), ARRAY_A );
        foreach ( (array) $rows as $r ) {
            EMSLM_AppHub_Engine::revoke_license( (int) $r['id'], sprintf( 'استرداد وجه سفارش #%d (Refund #%d)', (int) $order_id, (int) $refund_id ) );
        }
    }

    public static function render_order_email_section( $order, $sent_to_admin, $plain_text, $email ) {
        if ( ! $order instanceof WC_Order ) {
            return;
        }
        global $wpdb;
        $t_lics  = EMSLM_AppHub_DB::table( 'app_licenses' );
        $t_apps  = EMSLM_AppHub_DB::table( 'apps' );
        $serials = json_decode( (string) $order->get_meta( '_emslm_apphub_licenses' ), true );
        $rows    = array();
        if ( is_array( $serials ) && ! empty( $serials ) ) {
            $placeholders = implode( ',', array_fill( 0, count( $serials ), '%s' ) );
            $args         = array_merge( array( (int) $order->get_id() ), array_map( 'strval', $serials ) );
            $rows         = $wpdb->get_results( $wpdb->prepare(
                "SELECT l.*, a.app_name FROM {$t_lics} l LEFT JOIN {$t_apps} a ON a.id = l.app_id WHERE l.order_id = %d OR l.serial IN ({$placeholders}) ORDER BY l.id ASC",
                $args
            ), ARRAY_A );
        } else {
            $rows = $wpdb->get_results( $wpdb->prepare(
                "SELECT l.*, a.app_name FROM {$t_lics} l LEFT JOIN {$t_apps} a ON a.id = l.app_id WHERE l.order_id = %d ORDER BY l.id ASC",
                (int) $order->get_id()
            ), ARRAY_A );
        }
        if ( empty( $rows ) ) {
            return;
        }
        $acc_url = function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( self::ENDPOINT ) : home_url( '/my-account/' );
        if ( $plain_text ) {
            echo "\n=== لایسنس اپلیکیشن‌های شما ===\n";
            foreach ( $rows as $r ) {
                echo $r['app_name'] . ' | کلید: ' . $r['license_key'] . ' | سریال: ' . $r['serial'] . "\n";
            }
            echo "پیشخوان لایسنس‌ها: " . $acc_url . "\n";
            return;
        }
        echo '<div style="margin:20px 0;padding:16px;border:1px solid #cbd5e1;border-radius:12px;background:#f8fafc;direction:rtl;text-align:right;">';
        echo '<h3 style="margin:0 0 10px;color:#0f172a;">🔑 لایسنس اپلیکیشن‌های سفارش شما</h3>';
        foreach ( $rows as $r ) {
            echo '<div style="padding:10px;background:#fff;border:1px solid #e2e8f0;border-radius:8px;margin-bottom:8px;">';
            echo '<div><strong>' . esc_html( $r['app_name'] ) . '</strong></div>';
            echo '<div>کلید لایسنس: <code dir="ltr">' . esc_html( $r['license_key'] ) . '</code> | سریال: <code dir="ltr">' . esc_html( $r['serial'] ) . '</code></div>';
            echo '</div>';
        }
        echo '<p style="margin:8px 0 0;"><a href="' . esc_url( $acc_url ) . '">مدیریت دستگاه‌ها، دریافت فایل آفلاین (.lic) و مشاهده جزئیات در حساب کاربری</a></p></div>';
    }

    public static function render_my_account_page() {
        $uid = get_current_user_id();
        if ( ! $uid ) {
            echo '<p>لطفاً ابتدا وارد حساب کاربری خود شوید.</p>';
            return;
        }
        global $wpdb;
        $t_lics  = EMSLM_AppHub_DB::table( 'app_licenses' );
        $t_apps  = EMSLM_AppHub_DB::table( 'apps' );
        $t_plans = EMSLM_AppHub_DB::table( 'app_plans' );
        $t_devs  = EMSLM_AppHub_DB::table( 'app_devices' );
        $user    = get_userdata( $uid );
        $email   = $user ? (string) $user->user_email : '';

        $licenses = $wpdb->get_results( $wpdb->prepare(
            "SELECT l.*, a.app_name, a.app_slug, p.title AS plan_title
             FROM {$t_lics} l
             LEFT JOIN {$t_apps} a ON a.id = l.app_id
             LEFT JOIN {$t_plans} p ON p.id = l.plan_id
             WHERE l.wp_user_id = %d OR (%s != '' AND l.customer_email = %s)
             ORDER BY l.id DESC",
            $uid,
            $email,
            $email
        ), ARRAY_A );

        $ajax_nonce   = wp_create_nonce( 'emslm_apphub_cust' );
        $public_nonce = wp_create_nonce( 'emslm_apphub_public' );
        $ajax_url     = admin_url( 'admin-ajax.php' );
        $tickets_url  = function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( 'club-tickets' ) : '#';

        // Group active paid plans per app_id for Renew / Upgrade / VIP Lifetime self-service CTAs
        $plans_by_app = array();
        if ( ! empty( $licenses ) ) {
            $app_ids = array_values( array_unique( array_filter( array_map( static function ( $l ) { return (int) $l['app_id']; }, $licenses ) ) ) );
            if ( ! empty( $app_ids ) ) {
                $in_apps  = implode( ',', $app_ids );
                $all_pl   = $wpdb->get_results( "SELECT * FROM {$t_plans} WHERE app_id IN ({$in_apps}) AND is_active = 1 ORDER BY sort_order ASC, price_toman ASC", ARRAY_A );
                foreach ( (array) $all_pl as $pl ) {
                    $plans_by_app[ (int) $pl['app_id'] ][] = $pl;
                }
            }
        }
        ?>
        <div class="emslm-apphub-front">
            <div class="apphub-f-head">
                <div>
                    <h3>لایسنس اپلیکیشن‌ها و دستگاه‌های متصل</h3>
                    <p>تمدید خودکار، ارتقای پله، تبدیل به نسخه دائمی VIP، انتقال دستگاه و دریافت فایل آفلاین <code>.lic</code></p>
                </div>
                <a class="apphub-f-btn-sec" href="<?php echo esc_url( $tickets_url ); ?>">🎫 پشتیبانی تخصصی اپلیکیشن</a>
            </div>

            <?php if ( empty( $licenses ) ) : ?>
                <div class="apphub-f-empty">هنوز لایسنس اپلیکیشنی برای حساب شما ثبت نشده است.</div>
            <?php else : foreach ( $licenses as $lic ) :
                $devs = $wpdb->get_results( $wpdb->prepare(
                    "SELECT * FROM {$t_devs} WHERE license_id = %d ORDER BY last_heartbeat_at DESC",
                    (int) $lic['id']
                ), ARRAY_A );
                $st_map     = array( 'active' => 'فعال', 'expired' => 'منقضی', 'suspended' => 'معلق', 'revoked' => 'باطل‌شده' );
                $app_plans  = $plans_by_app[ (int) $lic['app_id'] ] ?? array();
                $cur_plan   = null;
                $vip_plan   = null;
                $upg_plans  = array();
                foreach ( $app_plans as $ap ) {
                    if ( (int) $ap['id'] === (int) $lic['plan_id'] ) {
                        $cur_plan = $ap;
                    } elseif ( (int) $ap['wc_product_id'] > 0 && $ap['license_model'] !== 'trial' ) {
                        $upg_plans[] = $ap;
                        if ( $ap['license_model'] === 'perpetual' && ! $vip_plan ) {
                            $vip_plan = $ap;
                        }
                    }
                }
                $exp_ts    = ! empty( $lic['expires_at'] ) ? strtotime( (string) $lic['expires_at'] ) : 0;
                $days_left = $exp_ts > 0 ? (int) ceil( ( $exp_ts - time() ) / 86400 ) : null;
                ?>
                <div class="apphub-f-card" data-lic-id="<?php echo (int) $lic['id']; ?>">
                    <div class="apphub-f-card-top">
                        <div>
                            <span class="apphub-f-app"><?php echo esc_html( $lic['app_name'] ?: $lic['app_slug'] ); ?></span>
                            <span class="apphub-f-plan"><?php echo esc_html( $lic['plan_title'] ?: $lic['license_model'] ); ?></span>
                            <?php if ( $lic['license_model'] === 'perpetual' ) : ?>
                                <span class="apphub-f-vip-badge">VIP مادام‌العمر</span>
                            <?php endif; ?>
                        </div>
                        <span class="apphub-f-badge is-<?php echo esc_attr( $lic['status'] ); ?>">
                            <?php echo esc_html( $st_map[ $lic['status'] ] ?? $lic['status'] ); ?>
                        </span>
                    </div>

                    <div class="apphub-f-meta-grid">
                        <div>
                            <label>کلید لایسنس</label>
                            <div class="apphub-f-copy-row">
                                <code dir="ltr"><?php echo esc_html( $lic['license_key'] ); ?></code>
                                <button type="button" class="apphub-f-copy" data-copy="<?php echo esc_attr( $lic['license_key'] ); ?>">کپی</button>
                            </div>
                        </div>
                        <div>
                            <label>سریال / کانال / انقضا</label>
                            <div>
                                <code dir="ltr"><?php echo esc_html( $lic['serial'] ); ?></code>
                                · <?php echo esc_html( $lic['channel'] ); ?>
                                · <?php echo $lic['expires_at'] ? esc_html( date_i18n( 'Y/m/d', strtotime( $lic['expires_at'] ) ) ) : 'مادام‌العمر (دائمی)'; ?>
                                <?php if ( $days_left !== null ) : ?>
                                    <span style="font-size:11px;color:<?php echo $days_left > 0 ? '#047857' : '#b91c1c'; ?>;">
                                        (<?php echo $days_left > 0 ? (int) $days_left . ' روز باقیمانده' : 'منقضی'; ?>)
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div>
                            <label>سهمیه انتقال / دستگاه‌ها</label>
                            <div><?php echo (int) $lic['transfers_used'] . ' از ' . (int) $lic['max_transfers']; ?> انتقال · سقف <?php echo (int) $lic['max_devices']; ?> دستگاه</div>
                        </div>
                    </div>

                    <?php if ( $lic['status'] !== 'revoked' && ( ( $cur_plan && (int) $cur_plan['wc_product_id'] > 0 && $lic['license_model'] !== 'perpetual' ) || ! empty( $upg_plans ) ) ) : ?>
                        <div class="apphub-f-lifecycle-bar">
                            <?php if ( $cur_plan && (int) $cur_plan['wc_product_id'] > 0 && $lic['license_model'] !== 'perpetual' && (int) $cur_plan['duration_days'] > 0 ) : ?>
                                <button type="button" class="apphub-f-btn apphub-cart-action-btn"
                                    data-pid="<?php echo (int) $cur_plan['wc_product_id']; ?>"
                                    data-vid="<?php echo (int) $cur_plan['wc_variation_id']; ?>"
                                    data-renew="<?php echo esc_attr( $lic['serial'] ); ?>">
                                    تمدید دوره فعلی (+<?php echo (int) $cur_plan['duration_days']; ?> روز) — <?php echo esc_html( number_format( (int) $cur_plan['price_toman'] ) ); ?> تومان
                                </button>
                            <?php endif; ?>

                            <?php if ( $lic['license_model'] !== 'perpetual' && $vip_plan ) : ?>
                                <button type="button" class="apphub-f-btn-vip apphub-cart-action-btn"
                                    data-pid="<?php echo (int) $vip_plan['wc_product_id']; ?>"
                                    data-vid="<?php echo (int) $vip_plan['wc_variation_id']; ?>"
                                    data-upgrade="<?php echo esc_attr( $lic['serial'] ); ?>">
                                    تبدیل به نسخه دائمی VIP — <?php echo esc_html( number_format( (int) $vip_plan['price_toman'] ) ); ?> تومان
                                </button>
                            <?php endif; ?>

                            <?php if ( ! empty( $upg_plans ) ) : ?>
                                <div class="apphub-f-upgrade-group">
                                    <select class="apphub-f-upgrade-select">
                                        <?php foreach ( $upg_plans as $up ) : ?>
                                            <option value="<?php echo (int) $up['wc_product_id'] . ':' . (int) $up['wc_variation_id']; ?>">
                                                <?php echo esc_html( $up['title'] . ' (' . number_format( (int) $up['price_toman'] ) . ' تومان)' ); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="button" class="apphub-f-btn-sec apphub-upgrade-go-btn" data-upgrade="<?php echo esc_attr( $lic['serial'] ); ?>">ارتقای پله</button>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ( ! empty( $lic['compact_token'] ) ) : ?>
                        <details class="apphub-f-details">
                            <summary>مشاهده توکن امضاشده Ed25519 و ابزار آفلاین (.req / .lic)</summary>
                            <div style="margin-top:10px;">
                                <textarea readonly dir="ltr" rows="3" class="apphub-f-token"><?php echo esc_textarea( $lic['compact_token'] ); ?></textarea>
                                <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px;">
                                    <button type="button" class="apphub-f-copy" data-copy="<?php echo esc_attr( $lic['compact_token'] ); ?>">کپی توکن امضاشده</button>
                                    <input type="text" class="apphub-f-hwid" placeholder="شناسه سخت‌افزاری دستگاه (Android ID) برای صدور .lic" dir="ltr" style="flex:1;min-width:220px;">
                                    <button type="button" class="apphub-f-btn apphub-dl-lic" data-app="<?php echo esc_attr( $lic['app_slug'] ); ?>" data-key="<?php echo esc_attr( $lic['license_key'] ); ?>">دریافت فایل .lic</button>
                                </div>
                            </div>
                        </details>
                    <?php endif; ?>

                    <div class="apphub-f-devices">
                        <strong>دستگاه‌های متصل (<?php echo count( (array) $devs ); ?>):</strong>
                        <?php if ( empty( $devs ) ) : ?>
                            <span style="color:#64748b;">هنوز دستگاهی فعال نشده است.</span>
                        <?php else : ?>
                            <table class="apphub-f-table">
                                <thead><tr><th>مدل / سیستم</th><th>شناسه دستگاه</th><th>وضعیت</th><th>آخرین بررسی</th><th>عملیات</th></tr></thead>
                                <tbody>
                                <?php foreach ( $devs as $d ) : ?>
                                    <tr>
                                        <td><?php echo esc_html( ( $d['device_model'] ?: 'Android' ) . ' ' . $d['os_version'] ); ?></td>
                                        <td><code dir="ltr"><?php echo esc_html( substr( $d['hardware_id'] ?: $d['device_hash'], 0, 14 ) . '...' ); ?></code></td>
                                        <td><?php echo $d['status'] === 'active' ? 'متصل' : 'آزادشده'; ?></td>
                                        <td><?php echo esc_html( date_i18n( 'Y/m/d H:i', strtotime( $d['last_heartbeat_at'] ) ) ); ?></td>
                                        <td>
                                            <?php if ( $d['status'] === 'active' && $lic['status'] === 'active' ) : ?>
                                                <button type="button" class="apphub-f-btn-danger apphub-unbind-btn"
                                                    data-app="<?php echo esc_attr( $lic['app_slug'] ); ?>"
                                                    data-key="<?php echo esc_attr( $lic['license_key'] ); ?>"
                                                    data-hwid="<?php echo esc_attr( $d['device_hash'] ); ?>">آزادسازی و انتقال</button>
                                            <?php else : ?>
                                                —
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; endif; ?>
        </div>
        <script>
        (function(){
            var ajaxUrl = <?php echo wp_json_encode( $ajax_url ); ?>;
            var nonce = <?php echo wp_json_encode( $ajax_nonce ); ?>;
            var pubNonce = <?php echo wp_json_encode( $public_nonce ); ?>;
            function sendAppHubCart(pid, vid, renewSerial, upgradeSerial, btn) {
                var oldText = btn.textContent;
                btn.disabled = true;
                btn.textContent = 'در حال انتقال به سبد خرید...';
                var fd = new FormData();
                fd.append('action', 'emslm_apphub_add_to_cart');
                fd.append('nonce', pubNonce);
                fd.append('product_id', pid);
                fd.append('variation_id', vid || '0');
                if (renewSerial) fd.append('renew_serial', renewSerial);
                if (upgradeSerial) fd.append('upgrade_serial', upgradeSerial);
                fetch(ajaxUrl, {method:'POST', body:fd}).then(function(r){ return r.json(); }).then(function(res){
                    if (res && res.success && res.data && res.data.cart_url) {
                        window.location.href = res.data.cart_url;
                    } else {
                        alert((res && res.data && res.data.message) || 'خطا در اتصال به سبد خرید');
                        btn.disabled = false;
                        btn.textContent = oldText;
                    }
                }).catch(function(){
                    btn.disabled = false;
                    btn.textContent = oldText;
                });
            }
            document.querySelectorAll('.apphub-cart-action-btn').forEach(function(btn){
                btn.addEventListener('click', function(){
                    sendAppHubCart(btn.getAttribute('data-pid'), btn.getAttribute('data-vid'), btn.getAttribute('data-renew') || '', btn.getAttribute('data-upgrade') || '', btn);
                });
            });
            document.querySelectorAll('.apphub-upgrade-go-btn').forEach(function(btn){
                btn.addEventListener('click', function(){
                    var group = btn.closest('.apphub-f-upgrade-group');
                    var sel = group ? group.querySelector('.apphub-f-upgrade-select') : null;
                    if (!sel || !sel.value) return;
                    var parts = sel.value.split(':');
                    sendAppHubCart(parts[0], parts[1] || '0', '', btn.getAttribute('data-upgrade') || '', btn);
                });
            });
            document.querySelectorAll('.apphub-f-copy').forEach(function(btn){
                btn.addEventListener('click', function(){
                    navigator.clipboard && navigator.clipboard.writeText(btn.getAttribute('data-copy') || '');
                    var old = btn.textContent; btn.textContent = 'کپی شد ✓';
                    setTimeout(function(){ btn.textContent = old; }, 1500);
                });
            });
            document.querySelectorAll('.apphub-unbind-btn').forEach(function(btn){
                btn.addEventListener('click', function(){
                    if (!confirm('آیا از آزادسازی این دستگاه و ثبت یک نوبت انتقال مطمئن هستید؟')) return;
                    var fd = new FormData();
                    fd.append('action', 'emslm_apphub_customer_transfer');
                    fd.append('nonce', nonce);
                    fd.append('app_slug', btn.getAttribute('data-app'));
                    fd.append('license_key', btn.getAttribute('data-key'));
                    fd.append('old_hwid', btn.getAttribute('data-hwid'));
                    fetch(ajaxUrl, {method:'POST', body:fd}).then(r=>r.json()).then(function(res){
                        alert(res.data && res.data.message ? res.data.message : (res.success ? 'انجام شد' : 'خطا'));
                        if (res.success) location.reload();
                    });
                });
            });
            document.querySelectorAll('.apphub-dl-lic').forEach(function(btn){
                btn.addEventListener('click', function(){
                    var wrap = btn.closest('div');
                    var hwid = wrap ? wrap.querySelector('.apphub-f-hwid').value.trim() : '';
                    if (!hwid) { alert('لطفاً شناسه سخت‌افزاری دستگاه را وارد کنید.'); return; }
                    var fd = new FormData();
                    fd.append('action', 'emslm_apphub_customer_offline_sign');
                    fd.append('nonce', nonce);
                    fd.append('app_slug', btn.getAttribute('data-app'));
                    fd.append('license_key', btn.getAttribute('data-key'));
                    fd.append('hardware_id', hwid);
                    fetch(ajaxUrl, {method:'POST', body:fd}).then(r=>r.json()).then(function(res){
                        if (!res.success) { alert((res.data && res.data.message) || 'خطا'); return; }
                        var blob = new Blob([JSON.stringify(res.data, null, 2)], {type:'application/json'});
                        var a = document.createElement('a');
                        a.href = URL.createObjectURL(blob);
                        a.download = (res.data.serial || 'license') + '.lic';
                        a.click();
                    });
                });
            });
        })();
        </script>
        <?php
    }

    public static function ajax_customer_transfer() {
        check_ajax_referer( 'emslm_apphub_cust', 'nonce' );
        $uid = get_current_user_id();
        if ( ! $uid ) {
            wp_send_json_error( array( 'message' => 'ابتدا وارد حساب کاربری شوید.' ), 401 );
        }
        $app_slug = sanitize_title( wp_unslash( $_POST['app_slug'] ?? '' ) );
        $key      = sanitize_text_field( wp_unslash( $_POST['license_key'] ?? '' ) );
        $old_hwid = sanitize_text_field( wp_unslash( $_POST['old_hwid'] ?? '' ) );

        $app = EMSLM_AppHub_Engine::get_app_by_slug_or_id( $app_slug );
        $lic = $app ? EMSLM_AppHub_Engine::get_license_by_key_or_serial( $key, (int) $app['id'] ) : null;
        if ( ! $lic || (int) $lic['wp_user_id'] !== $uid ) {
            wp_send_json_error( array( 'message' => 'دسترسی به این لایسنس مجاز نیست.' ), 403 );
        }
        $res = EMSLM_AppHub_Engine::transfer_device( $app, $key, $old_hwid, '', false, $uid );
        if ( is_wp_error( $res ) ) {
            wp_send_json_error( array( 'message' => $res->get_error_message() ), 400 );
        }
        wp_send_json_success( array( 'message' => 'دستگاه با موفقیت آزاد شد. اکنون می‌توانید روی دستگاه جدید فعال‌سازی کنید.' ) );
    }

    public static function ajax_customer_offline_sign() {
        check_ajax_referer( 'emslm_apphub_cust', 'nonce' );
        $uid = get_current_user_id();
        if ( ! $uid ) {
            wp_send_json_error( array( 'message' => 'ابتدا وارد حساب کاربری شوید.' ), 401 );
        }
        $app_slug = sanitize_title( wp_unslash( $_POST['app_slug'] ?? '' ) );
        $key      = sanitize_text_field( wp_unslash( $_POST['license_key'] ?? '' ) );
        $hwid     = sanitize_text_field( wp_unslash( $_POST['hardware_id'] ?? '' ) );

        $app = EMSLM_AppHub_Engine::get_app_by_slug_or_id( $app_slug );
        $lic = $app ? EMSLM_AppHub_Engine::get_license_by_key_or_serial( $key, (int) $app['id'] ) : null;
        if ( ! $lic || (int) $lic['wp_user_id'] !== $uid ) {
            wp_send_json_error( array( 'message' => 'دسترسی به این لایسنس مجاز نیست.' ), 403 );
        }
        $res = EMSLM_AppHub_Engine::sign_offline_request( $app, array(
            'license_key' => $key,
            'hardware_id' => $hwid,
        ) );
        if ( is_wp_error( $res ) ) {
            wp_send_json_error( array( 'message' => $res->get_error_message() ), 400 );
        }
        wp_send_json_success( $res );
    }
}
