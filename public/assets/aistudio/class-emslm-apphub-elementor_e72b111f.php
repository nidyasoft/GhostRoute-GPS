<?php
/**
 * Dedicated Native Elementor Pro & Shortcode Integration for AppHub (`apphub_app`).
 * Completely independent from EMSLM Core (`emslm_license`) Elementor widgets:
 *  - Category: "اپ‌لایسنس هاب (AppHub)" (`apphub-epic`)
 *  - 5 Modular Widgets + Dynamic Field Tags + Shortcodes
 *  - Strict Empty-Field Rule: Any field left blank is completely omitted from rendered HTML.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class EMSLM_AppHub_Elementor {

    public static function init() {
        add_shortcode( 'apphub_app_showcase', array( __CLASS__, 'shortcode_showcase' ) );
        add_shortcode( 'apphub_app_plans', array( __CLASS__, 'shortcode_plans' ) );
        add_shortcode( 'apphub_app_field', array( __CLASS__, 'shortcode_field' ) );
        add_shortcode( 'apphub_app_specs', array( __CLASS__, 'shortcode_specs' ) );
        add_shortcode( 'apphub_app_privacy', array( __CLASS__, 'shortcode_privacy' ) );

        add_action( 'elementor/elements/categories_registered', array( __CLASS__, 'register_category' ) );
        add_action( 'elementor/widgets/register', array( __CLASS__, 'register_widgets' ) );
        add_action( 'elementor/dynamic_tags/register', array( __CLASS__, 'register_dynamic_tags' ) );
    }

    public static function register_category( $elements_manager ) {
        $elements_manager->add_category( 'apphub-epic', array(
            'title' => 'اپ‌لایسنس هاب (AppHub)',
            'icon'  => 'fa fa-mobile',
        ) );
    }

    public static function resolve_product_id( $explicit_id = 0 ) {
        $pid = (int) $explicit_id;
        if ( $pid > 0 ) {
            return $pid;
        }
        $cur = get_the_ID();
        if ( $cur && get_post_type( $cur ) === 'product' ) {
            return (int) $cur;
        }
        // Check if global product is set
        global $product;
        if ( is_object( $product ) && method_exists( $product, 'get_id' ) ) {
            return (int) $product->get_id();
        }
        // Fallback: latest apphub_app product for preview in Elementor editor
        $found = get_posts( array(
            'post_type'      => 'product',
            'post_status'    => array( 'publish', 'draft', 'private' ),
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'meta_query'     => array(
                array( 'key' => '_emslm_apphub_app_id', 'compare' => 'EXISTS' ),
            ),
        ) );
        return ! empty( $found ) ? (int) $found[0] : 0;
    }

    public static function get_field_value( $key, $product_id = 0 ) {
        $pid = self::resolve_product_id( $product_id );
        if ( $pid <= 0 ) {
            return '';
        }
        $linked_id = (int) get_post_meta( $pid, '_emslm_apphub_app_id', true );
        $app       = $linked_id > 0 ? EMSLM_AppHub_Engine::get_app_by_slug_or_id( $linked_id ) : null;
        $bundle    = EMSLM_AppHub_Product_Package::get_showcase_for_product( $pid, $app );
        $sc        = $bundle['showcase'] ?? array();
        $sp        = $bundle['special'] ?? array();

        $map = array(
            'english_name'     => (string) ( $sp['english_name'] ?? '' ),
            'persian_name'     => (string) ( $sp['persian_name'] ?? '' ),
            'short_desc_fa'    => (string) ( $sp['short_desc_fa'] ?? '' ),
            'short_desc_en'    => (string) ( $sp['short_desc_en'] ?? '' ),
            'version'          => (string) ( $sp['version'] ?? '' ),
            'badge_text'       => (string) ( $sp['badge_text'] ?? '' ),
            'accent_color'     => (string) ( $sp['accent_color'] ?? '' ),
            'target_audience'  => (string) ( $sp['target_audience'] ?? '' ),
            'hardware_summary' => (string) ( $sp['hardware_summary'] ?? '' ),
            'support_sla'      => (string) ( $sp['support_sla'] ?? '' ),
            'delivery_summary' => (string) ( $sp['delivery_summary'] ?? '' ),
            'changelog_summary'=> (string) ( $sp['changelog_summary'] ?? '' ),
            'cta_label'        => (string) ( $sp['cta_label'] ?? '' ),
            'icon_url'         => (string) ( $sp['icon_url'] ?? '' ),
            'privacy_url'      => (string) ( $sp['privacy_url'] ?? '' ),
            'free_features'    => implode( "\n", (array) ( $sp['free_features'] ?? array() ) ),
            'pro_features'     => implode( "\n", (array) ( $sp['pro_features'] ?? array() ) ),
            'plain_highlights' => implode( "\n", (array) ( $sp['plain_highlights'] ?? array() ) ),
            'package_name'     => (string) ( $app['package_name'] ?? '' ),
            'app_slug'         => (string) ( $app['app_slug'] ?? '' ),
            'min_android'      => (string) ( $bundle['min_android'] ?? '' ),
            'apk_url'          => (string) ( $bundle['apk_url'] ?? '' ),
            'bazaar_url'       => (string) ( $bundle['bazaar_url'] ?? '' ),
            'eyebrow'          => (string) ( $sc['eyebrow'] ?? '' ),
            'headline'         => (string) ( $sc['headline'] ?? '' ),
            'subtitle'         => (string) ( $sc['subtitle'] ?? '' ),
            'quote_text'       => (string) ( $sc['quote_text'] ?? '' ),
            'story_title'      => (string) ( $sc['story_title'] ?? '' ),
            'story_body'       => (string) ( $sc['story_body'] ?? '' ),
        );

        return trim( (string) ( $map[ sanitize_key( $key ) ] ?? '' ) );
    }

    public static function render_specs_card_html( $product_id = 0 ) {
        $pid = self::resolve_product_id( $product_id );
        if ( $pid <= 0 ) {
            return '';
        }
        $linked_id = (int) get_post_meta( $pid, '_emslm_apphub_app_id', true );
        $app       = $linked_id > 0 ? EMSLM_AppHub_Engine::get_app_by_slug_or_id( $linked_id ) : null;
        $bundle    = EMSLM_AppHub_Product_Package::get_showcase_for_product( $pid, $app );
        $sp        = $bundle['special'] ?? array();

        $free_list = array_values( array_filter( array_map( 'trim', (array) ( $sp['free_features'] ?? array() ) ) ) );
        $pro_list  = array_values( array_filter( array_map( 'trim', (array) ( $sp['pro_features'] ?? array() ) ) ) );
        $hl_list   = array_values( array_filter( array_map( 'trim', (array) ( $sp['plain_highlights'] ?? array() ) ) ) );
        $cards     = array();
        if ( ! empty( $sp['target_audience'] ) ) {
            $cards[] = array( 'label' => 'مناسب برای', 'value' => $sp['target_audience'] );
        }
        if ( ! empty( $sp['hardware_summary'] ) ) {
            $cards[] = array( 'label' => 'پیشنهاد سیستمی و سازگاری', 'value' => $sp['hardware_summary'] );
        }
        if ( ! empty( $sp['support_sla'] ) ) {
            $cards[] = array( 'label' => 'پشتیبانی و به‌روزرسانی', 'value' => $sp['support_sla'] );
        }
        if ( ! empty( $sp['delivery_summary'] ) ) {
            $cards[] = array( 'label' => 'تحویل و فعال‌سازی', 'value' => $sp['delivery_summary'] );
        }

        if ( empty( $free_list ) && empty( $pro_list ) && empty( $hl_list ) && empty( $cards ) && empty( $sp['changelog_summary'] ) ) {
            return '';
        }

        wp_enqueue_style( 'emslm-apphub-front', EMSLM_PLUGIN_URL . 'assets/apphub-front.css', array(), EMSLM_VERSION );
        ob_start();
        ?>
        <div class="apphub-s-specs-block" dir="rtl">
            <?php if ( ! empty( $free_list ) || ! empty( $pro_list ) ) : ?>
                <div class="apphub-s-tiers-compare">
                    <?php if ( ! empty( $free_list ) ) : ?>
                        <div class="apphub-s-tier-col is-free">
                            <h4>✨ امکانات نسخه رایگان</h4>
                            <ul class="apphub-s-bullets">
                                <?php foreach ( $free_list as $item ) : ?>
                                    <li><?php echo esc_html( $item ); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                    <?php if ( ! empty( $pro_list ) ) : ?>
                        <div class="apphub-s-tier-col is-pro">
                            <h4>👑 امکانات نسخه حرفه‌ای (Pro)</h4>
                            <ul class="apphub-s-bullets">
                                <?php foreach ( $pro_list as $item ) : ?>
                                    <li><?php echo esc_html( $item ); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ( ! empty( $hl_list ) ) : ?>
                <div class="apphub-s-highlights-grid">
                    <?php foreach ( $hl_list as $hl ) : ?>
                        <div class="apphub-s-hl-item">✓ <?php echo esc_html( $hl ); ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ( ! empty( $cards ) ) : ?>
                <div class="apphub-s-specs-cards">
                    <?php foreach ( $cards as $c ) : ?>
                        <div class="apphub-s-spec-card">
                            <strong><?php echo esc_html( $c['label'] ); ?></strong>
                            <p><?php echo esc_html( $c['value'] ); ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ( ! empty( $sp['changelog_summary'] ) ) : ?>
                <div class="apphub-s-changelog-bar">
                    <strong>تازه‌های این نسخه<?php echo ! empty( $sp['version'] ) ? ' (v' . esc_html( $sp['version'] ) . ')' : ''; ?>:</strong>
                    <?php echo esc_html( $sp['changelog_summary'] ); ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    public static function render_plans_selector_html( $product_id = 0 ) {
        $pid = self::resolve_product_id( $product_id );
        if ( $pid <= 0 ) {
            return '';
        }
        wp_enqueue_style( 'emslm-apphub-front', EMSLM_PLUGIN_URL . 'assets/apphub-front.css', array(), EMSLM_VERSION );
        wp_enqueue_script( 'emslm-apphub-front-js', EMSLM_PLUGIN_URL . 'assets/apphub-front.js', array(), EMSLM_VERSION, true );
        wp_localize_script( 'emslm-apphub-front-js', 'APPHUB_FE', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'emslm_apphub_public' ),
            'cartUrl' => function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' ),
        ) );

        ob_start();
        EMSLM_AppHub_Showcase::render_commerce_box_only( $pid, true );
        return ob_get_clean();
    }

    public static function shortcode_showcase( $atts ) {
        $a   = shortcode_atts( array( 'product_id' => 0 ), $atts );
        $pid = self::resolve_product_id( (int) $a['product_id'] );
        if ( $pid <= 0 ) {
            return '';
        }
        wp_enqueue_style( 'emslm-apphub-front', EMSLM_PLUGIN_URL . 'assets/apphub-front.css', array(), EMSLM_VERSION );
        wp_enqueue_script( 'emslm-apphub-front-js', EMSLM_PLUGIN_URL . 'assets/apphub-front.js', array(), EMSLM_VERSION, true );
        wp_localize_script( 'emslm-apphub-front-js', 'APPHUB_FE', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'emslm_apphub_public' ),
            'cartUrl' => function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' ),
        ) );
        ob_start();
        EMSLM_AppHub_Showcase::render_single_app_product_page( $pid );
        return ob_get_clean();
    }

    public static function shortcode_plans( $atts ) {
        $a = shortcode_atts( array( 'product_id' => 0 ), $atts );
        return self::render_plans_selector_html( (int) $a['product_id'] );
    }

    public static function shortcode_specs( $atts ) {
        $a = shortcode_atts( array( 'product_id' => 0 ), $atts );
        return self::render_specs_card_html( (int) $a['product_id'] );
    }

    public static function shortcode_field( $atts ) {
        $a   = shortcode_atts( array( 'key' => '', 'product_id' => 0 ), $atts );
        $val = self::get_field_value( $a['key'], (int) $a['product_id'] );
        return $val !== '' ? esc_html( $val ) : '';
    }

    public static function shortcode_privacy( $atts ) {
        return EMSLM_AppHub_Showcase::render_ghost_privacy_body_html();
    }

    public static function register_widgets( $widgets_manager ) {
        if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
            return;
        }
        self::define_classes();
        $list = array(
            'EMSLM_AppHub_El_Showcase',
            'EMSLM_AppHub_El_Plans_Selector',
            'EMSLM_AppHub_El_Specs_Card',
            'EMSLM_AppHub_El_Channels',
            'EMSLM_AppHub_El_Privacy_Notice',
        );
        foreach ( $list as $cls ) {
            if ( class_exists( $cls ) ) {
                $widgets_manager->register( new $cls() );
            }
        }
    }

    public static function register_dynamic_tags( $dynamic_tags_manager ) {
        if ( ! class_exists( '\Elementor\Core\DynamicTags\Tag' ) ) {
            return;
        }
        $dynamic_tags_manager->register_group( 'apphub-dynamic', array(
            'title' => 'فیلدهای اپلیکیشن AppHub',
        ) );
        self::define_classes();
        if ( class_exists( 'EMSLM_AppHub_El_Dynamic_Field_Tag' ) ) {
            $dynamic_tags_manager->register( new EMSLM_AppHub_El_Dynamic_Field_Tag() );
        }
    }

    private static function define_classes() {
        require_once EMSLM_PLUGIN_DIR . 'includes/apphub/class-emslm-apphub-elementor-widgets.php';
    }
}
