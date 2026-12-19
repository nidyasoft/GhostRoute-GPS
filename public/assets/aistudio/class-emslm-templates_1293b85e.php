<?php
/**
 * EMSLM v4.1.0 Template Engine, Elementor Library Auto-Installer, Interactive SVG Renderers,
 * FAQ + FAQPage JSON-LD Schema, Executive CEO Landing Page & AJAX Commerce/Leads Handlers.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class EMSLM_Templates {

    const OPT_PRODUCT_TPL_ID   = 'emslm_elementor_product_template_id';
    const OPT_EXEC_PAGE_ID     = 'emslm_executive_landing_page_id';
    const OPT_ENABLE_OVERRIDE  = 'emslm_enable_custom_product_template';
    const META_TPL_KEY         = '_emslm_template_key';

    public static function init() {
        // Targeted template override STRICTLY for `emslm_license` products
        add_filter( 'template_include', array( __CLASS__, 'maybe_override_license_product_template' ), 99 );

        // Enqueue front-end CSS + interactive JS with localized AJAX endpoints
        add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_showcase_assets' ), 20 );

        // Shortcodes for every new v4.1.0 section (work in Elementor, Gutenberg & Classic)
        add_shortcode( 'emslm_product_hero_buy', array( __CLASS__, 'sc_product_hero_buy' ) );
        add_shortcode( 'emslm_editorial_statement', array( __CLASS__, 'sc_editorial_statement' ) );
        add_shortcode( 'emslm_radial_benefits', array( __CLASS__, 'sc_radial_benefits' ) );
        add_shortcode( 'emslm_technical_schematic', array( __CLASS__, 'sc_technical_schematic' ) );
        add_shortcode( 'emslm_addon_bundle', array( __CLASS__, 'sc_addon_bundle' ) );
        add_shortcode( 'emslm_product_faq', array( __CLASS__, 'sc_product_faq' ) );
        add_shortcode( 'emslm_sticky_buy_bar', array( __CLASS__, 'sc_sticky_buy_bar' ) );
        add_shortcode( 'emslm_executive_hero', array( __CLASS__, 'sc_executive_hero' ) );
        add_shortcode( 'emslm_smart_recommender', array( __CLASS__, 'sc_smart_recommender' ) );
        add_shortcode( 'emslm_timeline_changelog', array( __CLASS__, 'sc_timeline_changelog' ) );
        add_shortcode( 'emslm_demo_consult_hub', array( __CLASS__, 'sc_demo_consult_hub' ) );

        // Public AJAX: Multi-item bundle Add-to-Cart + Rate-limited Executive Demo/Consultation Lead Form
        add_action( 'wp_ajax_emslm_add_bundle_to_cart', array( __CLASS__, 'ajax_add_bundle_to_cart' ) );
        add_action( 'wp_ajax_nopriv_emslm_add_bundle_to_cart', array( __CLASS__, 'ajax_add_bundle_to_cart' ) );
        add_action( 'wp_ajax_emslm_submit_demo_lead', array( __CLASS__, 'ajax_submit_demo_lead' ) );
        add_action( 'wp_ajax_nopriv_emslm_submit_demo_lead', array( __CLASS__, 'ajax_submit_demo_lead' ) );

        // Editable MetaBox on the Executive Landing Page so CEO copy is editable from WP Page Edit too!
        add_action( 'add_meta_boxes', array( __CLASS__, 'register_executive_page_metabox' ) );
        add_action( 'save_post_page', array( __CLASS__, 'save_executive_page_meta' ), 20, 2 );
    }

    public static function enqueue_showcase_assets() {
        $brand = EMSLM_Showcase_Data::get_brand_settings();
        wp_enqueue_style( 'emslm-frontend', EMSLM_PLUGIN_URL . 'assets/frontend.css', array(), EMSLM_VERSION );
        $inline_vars = sprintf(
            ':root{--emslm-primary:%s;--emslm-accent:%s;}',
            esc_attr( $brand['primary_color'] ),
            esc_attr( $brand['accent_color'] )
        );
        wp_add_inline_style( 'emslm-frontend', $inline_vars );

        wp_enqueue_script( 'emslm-frontend-js', EMSLM_PLUGIN_URL . 'assets/frontend.js', array(), EMSLM_VERSION, true );
        wp_localize_script( 'emslm-frontend-js', 'EMSLM_FE', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'emslm_fe_public' ),
            'cartUrl' => function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' ),
        ) );
    }

    /**
     * Intercepts ONLY WooCommerce products whose product type is strictly `emslm_license`.
     */
    public static function maybe_override_license_product_template( $template ) {
        if ( get_option( self::OPT_ENABLE_OVERRIDE, '1' ) === '0' ) {
            return $template;
        }
        if ( ! is_singular( 'product' ) ) {
            return $template;
        }
        $pid = get_queried_object_id();
        if ( ! $pid ) {
            return $template;
        }
        $is_emslm = false;
        if ( function_exists( 'wc_get_product' ) ) {
            $p = wc_get_product( $pid );
            if ( $p && $p->get_type() === EMSLM_Catalog::PRODUCT_TYPE ) {
                $is_emslm = true;
            }
        }
        if ( ! $is_emslm ) {
            $terms = wp_get_post_terms( $pid, 'product_type', array( 'fields' => 'slugs' ) );
            if ( is_array( $terms ) && in_array( EMSLM_Catalog::PRODUCT_TYPE, $terms, true ) ) {
                $is_emslm = true;
            }
        }
        if ( ! $is_emslm ) {
            return $template;
        }

        // Prevent duplicate auto-specs block from legacy hook
        if ( ! defined( 'EMSLM_ELEMENTOR_RENDERED_SPECS' ) ) {
            define( 'EMSLM_ELEMENTOR_RENDERED_SPECS', true );
        }
        $custom = EMSLM_PLUGIN_DIR . 'templates/single-emslm-license.php';
        return file_exists( $custom ) ? $custom : $template;
    }

    /**
     * Renders the Single `emslm_license` Product Page using:
     *  1) The installed Elementor Library template (if Elementor is active & template exists), OR
     *  2) The independent built-in Rennsport 7-chapter renderer with identical fidelity.
     */
    public static function render_single_license_product_page( $product_id ) {
        $tpl_id = (int) get_option( self::OPT_PRODUCT_TPL_ID, 0 );
        $use_el = (
            $tpl_id > 0
            && get_post_status( $tpl_id ) === 'publish'
            && class_exists( '\Elementor\Plugin' )
            && isset( \Elementor\Plugin::$instance->frontend )
        );

        if ( $use_el ) {
            $html = \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $tpl_id, true );
            if ( is_string( $html ) && trim( $html ) !== '' ) {
                return $html;
            }
        }

        // Independent fallback rendering all 7 Rennsport chapters cleanly
        return self::render_product_hero_buy_html( $product_id )
            . self::render_editorial_statement_html( $product_id )
            . self::render_radial_benefits_html( array( 'mode' => 'product', 'post_id' => $product_id ) )
            . self::render_technical_schematic_html( array( 'mode' => 'product', 'post_id' => $product_id ) )
            . EMSLM_Elementor::render_product_specs_html( $product_id )
            . self::render_addon_bundle_html( $product_id )
            . self::render_product_faq_html( $product_id )
            . self::render_sticky_buy_bar_html( $product_id );
    }

    /* ---------------------------------------------------------------------
     * Auto-Provisioner: Elementor Library Templates + Executive CEO Page
     * ------------------------------------------------------------------- */

    public static function ensure_all_templates_and_pages( $force_reset_layout = false ) {
        if ( ! did_action( 'init' ) || empty( $GLOBALS['wp_rewrite'] ) || ! is_object( $GLOBALS['wp_rewrite'] ) ) {
            return array( 'deferred' => true );
        }

        // Ensure all 11 bespoke PNG assets are imported cleanly into Media Library
        EMSLM_Catalog::import_all_bundled_assets();

        $tpl_id  = self::ensure_elementor_product_template( $force_reset_layout );
        $page_id = self::ensure_executive_landing_page( $force_reset_layout );

        if ( get_option( self::OPT_ENABLE_OVERRIDE, null ) === null ) {
            update_option( self::OPT_ENABLE_OVERRIDE, '1' );
        }

        return array(
            'product_template_id' => $tpl_id,
            'executive_page_id'   => $page_id,
        );
    }

    private static function make_el_id( $seed ) {
        return substr( md5( $seed ), 0, 7 );
    }

    private static function build_product_elementor_json() {
        $widgets = array(
            array( 'w' => 'emslm_product_hero_buy', 's' => array() ),
            array( 'w' => 'emslm_editorial_statement', 's' => array() ),
            array( 'w' => 'emslm_radial_benefits', 's' => array( 'mode' => 'product' ) ),
            array( 'w' => 'emslm_technical_schematic', 's' => array( 'mode' => 'product' ) ),
            array( 'w' => 'emslm_product_specs', 's' => array( 'show_changelog' => 'yes' ) ),
            array( 'w' => 'emslm_addon_bundle', 's' => array() ),
            array( 'w' => 'emslm_product_faq', 's' => array( 'show_schema' => 'yes' ) ),
            array( 'w' => 'emslm_sticky_buy_bar', 's' => array() ),
        );
        return self::wrap_widgets_as_elementor_sections( $widgets, 'emslm-prod-tpl' );
    }

    private static function build_executive_elementor_json() {
        $widgets = array(
            array( 'w' => 'emslm_executive_hero', 's' => array() ),
            array( 'w' => 'emslm_radial_benefits', 's' => array( 'mode' => 'executive' ) ),
            array( 'w' => 'emslm_smart_recommender', 's' => array() ),
            array( 'w' => 'emslm_technical_schematic', 's' => array( 'mode' => 'executive' ) ),
            array( 'w' => 'emslm_timeline_changelog', 's' => array() ),
            array( 'w' => 'emslm_demo_consult_hub', 's' => array() ),
        );
        return self::wrap_widgets_as_elementor_sections( $widgets, 'emslm-exec-page' );
    }

    private static function wrap_widgets_as_elementor_sections( array $widgets, $prefix ) {
        $sections = array();
        foreach ( $widgets as $idx => $item ) {
            $sections[] = array(
                'id'       => self::make_el_id( $prefix . '-sec-' . $idx ),
                'elType'   => 'section',
                'isInner'  => false,
                'settings' => array(
                    'layout'  => 'full_width',
                    'gap'     => 'no',
                    'padding' => array( 'unit' => 'px', 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => true ),
                ),
                'elements' => array(
                    array(
                        'id'       => self::make_el_id( $prefix . '-col-' . $idx ),
                        'elType'   => 'column',
                        'isInner'  => false,
                        'settings' => array( '_column_size' => 100 ),
                        'elements' => array(
                            array(
                                'id'         => self::make_el_id( $prefix . '-wid-' . $idx . '-' . $item['w'] ),
                                'elType'     => 'widget',
                                'widgetType' => $item['w'],
                                'settings'   => $item['s'],
                                'elements'   => array(),
                            ),
                        ),
                    ),
                ),
            );
        }
        return wp_json_encode( $sections, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
    }

    public static function ensure_elementor_product_template( $force_reset = false ) {
        $existing_id = (int) get_option( self::OPT_PRODUCT_TPL_ID, 0 );
        if ( $existing_id <= 0 || get_post_status( $existing_id ) === false ) {
            $found = get_posts( array(
                'post_type'      => 'elementor_library',
                'post_status'    => array( 'publish', 'draft' ),
                'posts_per_page' => 1,
                'fields'         => 'ids',
                'meta_query'     => array(
                    array( 'key' => self::META_TPL_KEY, 'value' => 'single_emslm_license' ),
                ),
            ) );
            $existing_id = ! empty( $found ) ? (int) $found[0] : 0;
        }

        $tpl_type = defined( 'ELEMENTOR_PRO_VERSION' ) ? 'single-product' : 'section';
        $el_json  = self::build_product_elementor_json();

        if ( $existing_id <= 0 ) {
            $existing_id = wp_insert_post( array(
                'post_title'   => 'EMSLM — قالب اختصاصی محصول لایسنس اپیک',
                'post_status'  => 'publish',
                'post_type'    => 'elementor_library',
                'post_content' => '[emslm_product_hero_buy][emslm_editorial_statement][emslm_radial_benefits mode="product"][emslm_technical_schematic mode="product"][emslm_product_specs][emslm_addon_bundle][emslm_product_faq][emslm_sticky_buy_bar]',
            ) );
            if ( ! $existing_id || is_wp_error( $existing_id ) ) {
                return 0;
            }
            $force_reset = true;
        }

        if ( $force_reset ) {
            update_post_meta( $existing_id, self::META_TPL_KEY, 'single_emslm_license' );
            update_post_meta( $existing_id, '_elementor_edit_mode', 'builder' );
            update_post_meta( $existing_id, '_elementor_template_type', $tpl_type );
            update_post_meta( $existing_id, '_elementor_version', defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : '3.25.0' );
            update_post_meta( $existing_id, '_elementor_data', wp_slash( $el_json ) );
            if ( taxonomy_exists( 'elementor_library_type' ) ) {
                wp_set_object_terms( $existing_id, $tpl_type, 'elementor_library_type' );
            }
            delete_post_meta( $existing_id, '_elementor_css' );
        }

        update_option( self::OPT_PRODUCT_TPL_ID, (int) $existing_id );
        return (int) $existing_id;
    }

    public static function ensure_executive_landing_page( $force_reset = false ) {
        $defs        = EMSLM_Showcase_Data::get_executive_page_defaults();
        $existing_id = (int) get_option( self::OPT_EXEC_PAGE_ID, 0 );
        if ( $existing_id <= 0 || get_post_status( $existing_id ) === false ) {
            $by_meta = get_posts( array(
                'post_type'      => 'page',
                'post_status'    => array( 'publish', 'draft' ),
                'posts_per_page' => 1,
                'fields'         => 'ids',
                'meta_query'     => array(
                    array( 'key' => self::META_TPL_KEY, 'value' => 'executive_landing' ),
                ),
            ) );
            if ( ! empty( $by_meta ) ) {
                $existing_id = (int) $by_meta[0];
            } else {
                $by_slug = get_page_by_path( $defs['slug'] );
                if ( $by_slug ) {
                    $existing_id = (int) $by_slug->ID;
                }
            }
        }

        $fallback_content = '[emslm_executive_hero][emslm_radial_benefits mode="executive"][emslm_smart_recommender][emslm_technical_schematic mode="executive"][emslm_timeline_changelog][emslm_demo_consult_hub]';
        $el_json          = self::build_executive_elementor_json();

        if ( $existing_id <= 0 ) {
            $existing_id = wp_insert_post( array(
                'post_title'   => $defs['page_title'],
                'post_name'    => $defs['slug'],
                'post_status'  => 'publish',
                'post_type'    => 'page',
                'post_content' => $fallback_content,
            ) );
            if ( ! $existing_id || is_wp_error( $existing_id ) ) {
                return 0;
            }
            $force_reset = true;
        }

        $hero_img_id = EMSLM_Catalog::import_bundled_asset_to_media( 'executive:hero' );
        if ( $hero_img_id > 0 && ( $force_reset || ! has_post_thumbnail( $existing_id ) ) ) {
            set_post_thumbnail( $existing_id, $hero_img_id );
        }

        if ( $force_reset ) {
            update_post_meta( $existing_id, self::META_TPL_KEY, 'executive_landing' );
            update_post_meta( $existing_id, '_wp_page_template', 'elementor_header_footer' );
            update_post_meta( $existing_id, '_elementor_edit_mode', 'builder' );
            update_post_meta( $existing_id, '_elementor_template_type', 'wp-page' );
            update_post_meta( $existing_id, '_elementor_version', defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : '3.25.0' );
            update_post_meta( $existing_id, '_elementor_data', wp_slash( $el_json ) );
            delete_post_meta( $existing_id, '_elementor_css' );

            // Seed editable CEO page meta fields
            update_post_meta( $existing_id, '_emslm_exec_eyebrow', $defs['hero_eyebrow'] );
            update_post_meta( $existing_id, '_emslm_exec_headline', $defs['hero_headline'] );
            update_post_meta( $existing_id, '_emslm_exec_subheadline', $defs['hero_subheadline'] );
            update_post_meta( $existing_id, '_emslm_exec_quote', $defs['editorial_quote'] );
            update_post_meta( $existing_id, '_emslm_exec_story', $defs['editorial_story'] );
            update_post_meta( $existing_id, '_emslm_exec_roi_json', wp_json_encode( $defs['roi_pillars'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
            update_post_meta( $existing_id, '_emslm_exec_timeline_json', wp_json_encode( $defs['timeline'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
        }

        update_option( self::OPT_EXEC_PAGE_ID, (int) $existing_id );
        return (int) $existing_id;
    }

    public static function get_executive_page_data( $page_id = 0 ) {
        if ( $page_id <= 0 ) {
            $page_id = (int) get_option( self::OPT_EXEC_PAGE_ID, 0 );
        }
        $defs = EMSLM_Showcase_Data::get_executive_page_defaults();
        $roi  = $defs['roi_pillars'];
        $tl   = $defs['timeline'];
        if ( $page_id > 0 ) {
            $r_raw = get_post_meta( $page_id, '_emslm_exec_roi_json', true );
            $r_arr = is_string( $r_raw ) ? json_decode( $r_raw, true ) : null;
            if ( is_array( $r_arr ) && ! empty( $r_arr ) ) {
                $roi = $r_arr;
            }
            $t_raw = get_post_meta( $page_id, '_emslm_exec_timeline_json', true );
            $t_arr = is_string( $t_raw ) ? json_decode( $t_raw, true ) : null;
            if ( is_array( $t_arr ) && ! empty( $t_arr ) ) {
                $tl = $t_arr;
            }
        }
        $hero_img = $page_id > 0 ? (string) get_the_post_thumbnail_url( $page_id, 'full' ) : '';
        if ( $hero_img === '' ) {
            $hero_img = EMSLM_PLUGIN_URL . 'assets/images/executive-hero.png';
        }
        return array(
            'page_id'          => $page_id,
            'hero_eyebrow'     => (string) ( ( $page_id ? get_post_meta( $page_id, '_emslm_exec_eyebrow', true ) : '' ) ?: $defs['hero_eyebrow'] ),
            'hero_headline'    => (string) ( ( $page_id ? get_post_meta( $page_id, '_emslm_exec_headline', true ) : '' ) ?: $defs['hero_headline'] ),
            'hero_subheadline' => (string) ( ( $page_id ? get_post_meta( $page_id, '_emslm_exec_subheadline', true ) : '' ) ?: $defs['hero_subheadline'] ),
            'editorial_quote'  => (string) ( ( $page_id ? get_post_meta( $page_id, '_emslm_exec_quote', true ) : '' ) ?: $defs['editorial_quote'] ),
            'editorial_story'  => (string) ( ( $page_id ? get_post_meta( $page_id, '_emslm_exec_story', true ) : '' ) ?: $defs['editorial_story'] ),
            'kpis'             => $defs['kpis'],
            'roi_pillars'      => $roi,
            'timeline'         => $tl,
            'hero_image_url'   => $hero_img,
        );
    }

    /* ---------------------------------------------------------------------
     * Editable MetaBox on the Executive Landing Page (WP Page Edit Screen)
     * ------------------------------------------------------------------- */

    public static function register_executive_page_metabox() {
        global $post;
        $exec_id = (int) get_option( self::OPT_EXEC_PAGE_ID, 0 );
        if ( ! $post || ( (int) $post->ID !== $exec_id && get_post_meta( $post->ID, self::META_TPL_KEY, true ) !== 'executive_landing' ) ) {
            return;
        }
        add_meta_box(
            'emslm_exec_page_box',
            'تنظیمات و متن‌های برگه معرفی مدیرعامل اپیک (EMSLM)',
            function ( $p ) {
                $d = self::get_executive_page_data( $p->ID );
                wp_nonce_field( 'emslm_save_exec_page', 'emslm_exec_nonce' );
                $roi_lines = array();
                foreach ( $d['roi_pillars'] as $r ) {
                    $roi_lines[] = ( $r['title'] ?? '' ) . ' | ' . implode( ' | ', (array) ( $r['bullets'] ?? array() ) );
                }
                ?>
                <div dir="rtl">
                    <p><label><strong>برچسب بالای هیرو</strong></label><br><input type="text" name="emslm_exec_eyebrow" value="<?php echo esc_attr( $d['hero_eyebrow'] ); ?>" style="width:100%;"></p>
                    <p><label><strong>تیتر اصلی مدیرعامل</strong></label><br><input type="text" name="emslm_exec_headline" value="<?php echo esc_attr( $d['hero_headline'] ); ?>" style="width:100%;"></p>
                    <p><label><strong>زیرتیتر هیرو</strong></label><br><textarea name="emslm_exec_subheadline" rows="2" style="width:100%;"><?php echo esc_textarea( $d['hero_subheadline'] ); ?></textarea></p>
                    <p><label><strong>بیانیه ادیتوریال</strong></label><br><textarea name="emslm_exec_quote" rows="2" style="width:100%;"><?php echo esc_textarea( $d['editorial_quote'] ); ?></textarea></p>
                    <p><label><strong>داستان و ارزش تجاری</strong></label><br><textarea name="emslm_exec_story" rows="2" style="width:100%;"><?php echo esc_textarea( $d['editorial_story'] ); ?></textarea></p>
                    <p><label><strong>۴ محور اینفوگرافیک ROI (قالب هر خط: عنوان | نکته۱ | نکته۲ | نکته۳)</strong></label><br><textarea name="emslm_exec_roi_lines" rows="4" style="width:100%;"><?php echo esc_textarea( implode( "\n", $roi_lines ) ); ?></textarea></p>
                </div>
                <?php
            },
            'page',
            'normal',
            'high'
        );
    }

    public static function save_executive_page_meta( $post_id, $post ) {
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        if ( ! isset( $_POST['emslm_exec_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['emslm_exec_nonce'] ) ), 'emslm_save_exec_page' ) ) {
            return;
        }
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }
        $fields = array(
            'emslm_exec_eyebrow'     => '_emslm_exec_eyebrow',
            'emslm_exec_headline'    => '_emslm_exec_headline',
            'emslm_exec_subheadline' => '_emslm_exec_subheadline',
            'emslm_exec_quote'       => '_emslm_exec_quote',
            'emslm_exec_story'       => '_emslm_exec_story',
        );
        foreach ( $fields as $pk => $mk ) {
            if ( isset( $_POST[ $pk ] ) ) {
                update_post_meta( $post_id, $mk, sanitize_textarea_field( wp_unslash( $_POST[ $pk ] ) ) );
            }
        }
        if ( isset( $_POST['emslm_exec_roi_lines'] ) ) {
            $raw  = (string) wp_unslash( $_POST['emslm_exec_roi_lines'] );
            $rads = array();
            $idx  = 0;
            foreach ( array_filter( array_map( 'trim', explode( "\n", $raw ) ) ) as $ln ) {
                $parts = array_map( 'trim', explode( '|', $ln ) );
                if ( ! empty( $parts[0] ) ) {
                    $bullets = array();
                    for ( $i = 1; $i < count( $parts ); $i++ ) {
                        if ( $parts[ $i ] !== '' ) {
                            $bullets[] = sanitize_text_field( $parts[ $i ] );
                        }
                    }
                    $rads[] = array(
                        'title'   => sanitize_text_field( $parts[0] ),
                        'icon'    => $idx % 2 === 0 ? 'bolt' : 'shield',
                        'color'   => $idx % 2 === 0 ? '#0F294A' : '#F97316',
                        'bullets' => $bullets,
                    );
                    $idx++;
                }
            }
            if ( ! empty( $rads ) ) {
                update_post_meta( $post_id, '_emslm_exec_roi_json', wp_json_encode( $rads, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
            }
        }
    }

    /* ---------------------------------------------------------------------
     * Helper: Resolve Active Product (Live Post OR Preview Sample in Elementor Editor!)
     * ------------------------------------------------------------------- */

    private static function resolve_product_data( $post_id = 0 ) {
        if ( $post_id <= 0 ) {
            $post_id = get_the_ID();
        }
        $d = $post_id > 0 ? EMSLM_Catalog::get_item_data( $post_id ) : null;
        if ( $d && ! empty( $d['slug'] ) ) {
            return $d;
        }
        // In Elementor Template Editor preview, load Engineering tier so designer sees live rich preview!
        $items = EMSLM_Catalog::list_catalog_items( 'tier' );
        foreach ( $items as $it ) {
            if ( $it['slug'] === 'engineering' ) {
                return $it;
            }
        }
        return ! empty( $items ) ? $items[0] : null;
    }

    /* ---------------------------------------------------------------------
     * CHAPTER 01: Rennsport Deep-Navy Hero + Live WooCommerce Commerce Card
     * ------------------------------------------------------------------- */

    public static function render_product_hero_buy_html( $post_id = 0, array $opts = array() ) {
        $d = self::resolve_product_data( $post_id );
        if ( ! $d ) {
            return '';
        }
        $brand     = EMSLM_Showcase_Data::get_brand_settings();
        $wc_id     = (int) ( $d['linked_product_id'] ?: $d['post_id'] );
        $wc_prod   = ( function_exists( 'wc_get_product' ) && $wc_id > 0 ) ? wc_get_product( $wc_id ) : null;
        $price_htm = $wc_prod ? $wc_prod->get_price_html() : ( is_numeric( $d['price'] ) && (float) $d['price'] > 0 ? EMSLM_Calendar::fa_digits( number_format( (float) $d['price'] ) ) . ' تومان' : 'تماس برای استعلام' );
        $cta_label = ! empty( $opts['cta_override'] ) ? $opts['cta_override'] : ( $d['cta_label'] ?: 'افزودن به سبد خرید و دریافت آنی' );
        $gallery   = $wc_prod ? $wc_prod->get_gallery_image_ids() : array();
        $eyebrow   = ! empty( $opts['eyebrow_override'] ) ? $opts['eyebrow_override'] : $d['hero_eyebrow'];
        $headline  = ! empty( $opts['headline_override'] ) ? $opts['headline_override'] : $d['hero_headline'];
        $subhead   = ! empty( $opts['subheadline_override'] ) ? $opts['subheadline_override'] : $d['hero_subheadline'];
        $ver_fa    = EMSLM_Calendar::fa_digits( $d['version'] );

        ob_start();
        ?>
        <section class="emslm-r-hero" id="emslmHeroSection" dir="rtl">
            <div class="emslm-r-container">
                <div class="emslm-r-hero-top">
                    <div class="emslm-r-brand-bar">
                        <img src="<?php echo esc_url( $brand['logo_url'] ); ?>" alt="Yektap Brand Logo" class="emslm-r-logo" loading="eager">
                        <span class="emslm-r-sep"></span>
                        <span class="emslm-r-eyebrow" dir="auto"><?php echo esc_html( $eyebrow ); ?></span>
                    </div>
                    <div class="emslm-r-meta-pills">
                        <?php if ( ! empty( $d['badge_text'] ) ) : ?>
                            <span class="emslm-r-pill is-accent"><?php echo esc_html( $d['badge_text'] ); ?></span>
                        <?php endif; ?>
                        <span class="emslm-r-pill">نسخه <?php echo esc_html( $ver_fa ); ?></span>
                    </div>
                </div>

                <div class="emslm-r-hero-grid">
                    <div class="emslm-r-hero-copy">
                        <h1 class="emslm-r-h1"><?php echo esc_html( $headline ); ?></h1>
                        <p class="emslm-r-lead"><?php echo esc_html( $subhead ); ?></p>

                        <?php if ( ! empty( $d['hero_kpis'] ) ) : ?>
                            <div class="emslm-r-kpi-strip">
                                <?php foreach ( array_slice( $d['hero_kpis'], 0, 4 ) as $k ) : ?>
                                    <div class="emslm-r-kpi">
                                        <span><?php echo esc_html( $k['label'] ?? '' ); ?></span>
                                        <strong><?php echo esc_html( $k['value'] ?? '' ); ?></strong>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <div class="emslm-r-commerce-card">
                            <div class="emslm-r-price-row">
                                <div>
                                    <span class="emslm-r-price-label">سرمایه‌گذاری سازمانی (لایسنس اصلی)</span>
                                    <div class="emslm-r-price-val"><?php echo wp_kses_post( $price_htm ); ?></div>
                                </div>
                                <span class="emslm-r-stock-badge">تحویل آنی لایسنس + نصب یک‌کلیک</span>
                            </div>

                            <?php
                            if ( $wc_prod && $wc_prod->is_purchasable() && $wc_prod->is_in_stock() ) :
                                do_action( 'woocommerce_before_add_to_cart_form' );
                                ?>
                                <form class="cart emslm-r-cart-form" action="<?php echo esc_url( apply_filters( 'woocommerce_add_to_cart_form_action', $wc_prod->get_permalink() ) ); ?>" method="post" enctype="multipart/form-data">
                                    <?php do_action( 'woocommerce_before_add_to_cart_button' ); ?>
                                    <button type="submit" name="add-to-cart" value="<?php echo esc_attr( (string) $wc_prod->get_id() ); ?>" class="single_add_to_cart_button button alt emslm-r-btn-primary">
                                        <span><?php echo esc_html( $cta_label ); ?></span>
                                        <span class="emslm-r-arrow">←</span>
                                    </button>
                                    <a href="#emslmConsultAnchor" class="emslm-r-btn-ghost">درخواست مشاوره و دمو</a>
                                    <?php do_action( 'woocommerce_after_add_to_cart_button' ); ?>
                                </form>
                                <?php
                                do_action( 'woocommerce_after_add_to_cart_form' );
                            else :
                                ?>
                                <div class="emslm-r-cart-form">
                                    <a href="#emslmConsultAnchor" class="emslm-r-btn-primary"><?php echo esc_html( $brand['consult_cta_text'] ); ?> ←</a>
                                    <a href="<?php echo esc_url( $brand['consult_whatsapp'] ); ?>" target="_blank" rel="noopener" class="emslm-r-btn-ghost">گفتگو در واتساپ</a>
                                </div>
                            <?php endif; ?>

                            <div class="emslm-r-trust-row">
                                <span>✓ ۱۰۰٪ اجرا در سرور داخلی شما</span>
                                <span>✓ <?php echo esc_html( EMSLM_Calendar::fa_digits( (string) $d['max_transfers'] ) ); ?> بار انتقال سخت‌افزار</span>
                                <span>✓ <?php echo esc_html( EMSLM_Calendar::fa_digits( (string) $d['offline_grace'] ) ); ?> روز مهلت آفلاین</span>
                            </div>
                        </div>
                    </div>

                    <div class="emslm-r-hero-visual">
                        <div class="emslm-r-art-frame">
                            <img src="<?php echo esc_url( $d['thumb_url'] ); ?>" alt="<?php echo esc_attr( $d['title'] ); ?>" class="emslm-r-main-img emslm-js-lightbox" data-full="<?php echo esc_url( $d['thumb_url'] ); ?>">
                            <?php if ( ! empty( $d['en_tagline'] ) ) : ?>
                                <div class="emslm-r-art-caption" dir="ltr"><?php echo esc_html( $d['en_tagline'] ); ?></div>
                            <?php endif; ?>
                        </div>
                        <?php if ( ! empty( $gallery ) ) : ?>
                            <div class="emslm-r-gallery-thumbs">
                                <?php foreach ( array_slice( $gallery, 0, 4 ) as $gid ) :
                                    $g_thumb = wp_get_attachment_image_url( $gid, 'thumbnail' );
                                    $g_full  = wp_get_attachment_image_url( $gid, 'full' );
                                    if ( ! $g_thumb ) { continue; }
                                    ?>
                                    <button type="button" class="emslm-r-thumb-btn emslm-js-swap-img" data-full="<?php echo esc_url( $g_full ); ?>">
                                        <img src="<?php echo esc_url( $g_thumb ); ?>" alt="Gallery preview">
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>
        <?php
        return ob_get_clean();
    }

    /* ---------------------------------------------------------------------
     * CHAPTER 02: Rennsport Editorial Statement (Clean White Canvas)
     * ------------------------------------------------------------------- */

    public static function render_editorial_statement_html( $post_id = 0, array $opts = array() ) {
        $d     = self::resolve_product_data( $post_id );
        $quote = ! empty( $opts['quote_override'] ) ? $opts['quote_override'] : ( $d['editorial_quote'] ?? '' );
        $story = ! empty( $opts['story_override'] ) ? $opts['story_override'] : ( $d['editorial_story'] ?? '' );
        $aud   = $d['target_audience'] ?? '';
        if ( $quote === '' && $story === '' ) {
            return '';
        }

        ob_start();
        ?>
        <section class="emslm-r-section emslm-r-editorial" dir="rtl">
            <div class="emslm-r-container">
                <div class="emslm-r-chapter-head">
                    <span class="emslm-r-ch-num">۰۲</span>
                    <span class="emslm-r-ch-label">چرا این انتخاب برای سازمان شما استراتژیک است</span>
                </div>
                <div class="emslm-r-editorial-grid">
                    <blockquote class="emslm-r-quote">«<?php echo esc_html( $quote ); ?>»</blockquote>
                    <div class="emslm-r-story-col">
                        <p class="emslm-r-story"><?php echo esc_html( $story ); ?></p>
                        <?php if ( $aud !== '' ) : ?>
                            <div class="emslm-r-audience-pill">
                                <strong>مناسب برای:</strong> <?php echo esc_html( $aud ); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>
        <?php
        return ob_get_clean();
    }

    /* ---------------------------------------------------------------------
     * CHAPTER 03: Radial 4-Pillar Business Infographic (Inspired by Ref Image 1)
     * ------------------------------------------------------------------- */

    public static function render_radial_benefits_html( array $opts = array() ) {
        $mode = ( $opts['mode'] ?? 'product' ) === 'executive' ? 'executive' : 'product';
        if ( $mode === 'executive' ) {
            $ed       = self::get_executive_page_data( (int) ( $opts['post_id'] ?? 0 ) );
            $pillars  = $ed['roi_pillars'];
            $title    = ! empty( $opts['heading'] ) ? $opts['heading'] : 'مزایای استراتژیک و بازگشت سرمایه برای مدیرعامل';
            $subtitle = ! empty( $opts['subheading'] ) ? $opts['subheading'] : 'چهار تحول ملموس که بلافاصله پس از استقرار سیستم جامع مدیریتی اپیک در سازمان رقم می‌خورد';
            $center   = $ed['hero_image_url'];
            $ch_num   = '۰۲';
        } else {
            $d        = self::resolve_product_data( (int) ( $opts['post_id'] ?? 0 ) );
            if ( ! $d ) {
                return '';
            }
            $pillars  = $d['radial_benefits'];
            $title    = ! empty( $opts['heading'] ) ? $opts['heading'] : 'چهار مزیت کلیدی و ارزش تجاری این بسته';
            $subtitle = ! empty( $opts['subheading'] ) ? $opts['subheading'] : 'خلاصه شفاف دستاوردهایی که مدیران و تیم شما از روز اول تجربه می‌کنند';
            $center   = $d['thumb_url'];
            $ch_num   = '۰۳';
        }

        if ( empty( $pillars ) ) {
            return '';
        }
        $pillars = array_slice( array_values( $pillars ), 0, 4 );
        $left    = array_slice( $pillars, 0, 2 );
        $right   = array_slice( $pillars, 2, 2 );

        ob_start();
        ?>
        <section class="emslm-r-section emslm-r-radial-sec" dir="rtl">
            <div class="emslm-r-container">
                <div class="emslm-r-chapter-head">
                    <span class="emslm-r-ch-num"><?php echo esc_html( $ch_num ); ?></span>
                    <span class="emslm-r-ch-label">اینفوگرافیک مزایا و ارزش افزوده</span>
                </div>
                <div class="emslm-r-sec-intro">
                    <h2><?php echo esc_html( $title ); ?></h2>
                    <p><?php echo esc_html( $subtitle ); ?></p>
                </div>

                <div class="emslm-r-radial-layout">
                    <div class="emslm-r-radial-col">
                        <?php foreach ( $left as $idx => $p ) : echo self::render_radial_card( $p, $idx + 1 ); endforeach; ?>
                    </div>

                    <div class="emslm-r-radial-hub">
                        <svg class="emslm-r-hub-ring" viewBox="0 0 320 320" aria-hidden="true">
                            <circle cx="160" cy="160" r="146" fill="none" stroke="#0F294A" stroke-width="5" stroke-dasharray="190 36" stroke-linecap="round"/>
                            <circle cx="160" cy="160" r="146" fill="none" stroke="#F97316" stroke-width="5" stroke-dasharray="150 310" stroke-dashoffset="-110" stroke-linecap="round"/>
                            <circle cx="160" cy="160" r="126" fill="none" stroke="#E2E8F0" stroke-width="1.5" stroke-dasharray="4 6"/>
                            <circle cx="24" cy="105" r="8" fill="#0F294A"/>
                            <circle cx="296" cy="105" r="8" fill="#F97316"/>
                            <circle cx="24" cy="215" r="8" fill="#F97316"/>
                            <circle cx="296" cy="215" r="8" fill="#0F294A"/>
                        </svg>
                        <div class="emslm-r-hub-core">
                            <img src="<?php echo esc_url( $center ); ?>" alt="Epic Managing System Core">
                            <span class="emslm-r-hub-badge" dir="ltr">EPIC CORE</span>
                        </div>
                    </div>

                    <div class="emslm-r-radial-col">
                        <?php foreach ( $right as $idx => $p ) : echo self::render_radial_card( $p, $idx + 3 ); endforeach; ?>
                    </div>
                </div>
            </div>
        </section>
        <?php
        return ob_get_clean();
    }

    private static function render_radial_card( array $p, $num ) {
        $clr = ! empty( $p['color'] ) ? sanitize_hex_color( $p['color'] ) : ( $num % 2 === 1 ? '#0F294A' : '#F97316' );
        $num_fa = EMSLM_Calendar::fa_digits( '0' . (int) $num );
        ob_start();
        ?>
        <article class="emslm-r-benefit-card" style="--emslm-node-color:<?php echo esc_attr( $clr ?: '#0F294A' ); ?>;">
            <div class="emslm-r-bcard-head">
                <span class="emslm-r-bcard-num"><?php echo esc_html( $num_fa ); ?></span>
                <h3><?php echo esc_html( $p['title'] ?? '' ); ?></h3>
            </div>
            <ul class="emslm-r-bcard-list">
                <?php foreach ( (array) ( $p['bullets'] ?? array() ) as $b ) : ?>
                    <li><?php echo esc_html( $b ); ?></li>
                <?php endforeach; ?>
            </ul>
        </article>
        <?php
        return ob_get_clean();
    }

    /* ---------------------------------------------------------------------
     * CHAPTER 04: Interactive Dark-Navy Technical Schematic SVG (Ref Image 2)
     * ------------------------------------------------------------------- */

    public static function render_technical_schematic_html( array $opts = array() ) {
        $mode = ( $opts['mode'] ?? 'product' ) === 'executive' ? 'executive' : 'product';
        if ( $mode === 'executive' ) {
            $title    = 'SOVEREIGN ENTERPRISE ARCHITECTURE';
            $subtitle = 'نقشه تصویری ارتباط یکپارچه پرسنل، مدیران و سرور اختصاصی داخل سازمان';
            $caption  = 'تمام دستگاه‌های پرسنل (اندروید و مرورگر وب) از طریق دروازه رمزنگاری‌شده مستقیماً به سرور اختصاصی داخل سازمان شما متصل می‌شوند — بدون عبور داده‌ها از ابرهای خارجی.';
            $active   = array( 'clients', 'gateway', 'core_messenger', 'office_basic', 'office_full', 'bpms_ece_pro', 'multi_company_holding', 'ai_gateway', 'tracking_antispoof', 'livekit_ptt', 'enterprise_iam_siem_dlp', 'smartconnect_proxy', 'sayad_cheque_pro', 'vault' );
            $ch_num   = '۰۴';
        } else {
            $d = self::resolve_product_data( (int) ( $opts['post_id'] ?? 0 ) );
            if ( ! $d ) {
                return '';
            }
            $title    = $d['schematic_title'] ?: 'ON-PREMISE ENTERPRISE ARCHITECTURE';
            $subtitle = $d['schematic_subtitle'] ?: 'شماتیک معماری فنی و لایه‌های فعال در این بسته';
            $caption  = $d['schematic_caption'] ?: '';
            $active   = (array) $d['schematic_layers'];
            $ch_num   = '۰۴';
        }

        $is_on = function ( $k ) use ( $active ) {
            return in_array( $k, $active, true );
        };

        $mod_nodes = array(
            array( 'id' => 'core_messenger',          'en' => 'Core Messenger & RBAC',  'fa' => 'پیام‌رسان و ماتریس ۱۶ ماژولی', 'x' => 54,  'y' => 318, 'w' => 176 ),
            array( 'id' => 'office_basic',            'en' => 'Secretariat Basic',      'fa' => 'دبیرخانه و امضای دیجیتال',      'x' => 242, 'y' => 318, 'w' => 176 ),
            array( 'id' => 'office_full',             'en' => 'Office Full + DMS',      'fa' => 'اتوماسیون جامع و کانبان',       'x' => 430, 'y' => 318, 'w' => 176 ),
            array( 'id' => 'bpms_ece_pro',            'en' => 'BPMS · OCR · PKI · ERP', 'fa' => 'BPMS، OCR آفلاین و راهکاران',   'x' => 618, 'y' => 318, 'w' => 176 ),
            array( 'id' => 'multi_company_holding',   'en' => 'Multi-Company Holding',  'fa' => 'هلدینگ چندشرکتی',              'x' => 806, 'y' => 318, 'w' => 176 ),
            array( 'id' => 'ai_gateway',              'en' => 'Offline AI & RAG',       'fa' => 'نامه‌یار و RAG آفلاین',         'x' => 54,  'y' => 412, 'w' => 176 ),
            array( 'id' => 'tracking_antispoof',      'en' => 'Free Maps & GPS 6L',     'fa' => 'نقشه رایگان + ضدتقلب',         'x' => 242, 'y' => 412, 'w' => 176 ),
            array( 'id' => 'livekit_ptt',             'en' => 'LiveKit SFU & PTT',      'fa' => 'تماس گروهی و PTT',             'x' => 430, 'y' => 412, 'w' => 176 ),
            array( 'id' => 'enterprise_iam_siem_dlp', 'en' => 'AD · SIEM · DLP',        'fa' => 'امنیت حراستی و DLP',           'x' => 618, 'y' => 412, 'w' => 176 ),
            array( 'id' => 'smartconnect_proxy',      'en' => 'SmartConnect 307/Proxy', 'fa' => 'اتصال بدون آی‌پی ثابت',         'x' => 806, 'y' => 412, 'w' => 176 ),
        );

        ob_start();
        ?>
        <section class="emslm-r-schematic-sec" dir="rtl">
            <div class="emslm-r-container">
                <div class="emslm-r-chapter-head is-dark">
                    <span class="emslm-r-ch-num"><?php echo esc_html( $ch_num ); ?></span>
                    <span class="emslm-r-ch-label">شماتیک معماری و لایه‌های فنی</span>
                </div>
                <div class="emslm-r-schem-header">
                    <div>
                        <div class="emslm-r-schem-en" dir="ltr"><?php echo esc_html( $title ); ?></div>
                        <h2><?php echo esc_html( $subtitle ); ?></h2>
                    </div>
                    <div class="emslm-r-schem-legend">
                        <span><i class="emslm-dot is-active"></i> فعال در این بسته</span>
                        <span><i class="emslm-dot is-optional"></i> قابل افزودن آنی با توکن</span>
                    </div>
                </div>

                <div class="emslm-r-svg-wrap" dir="ltr">
                    <svg viewBox="0 0 1036 590" class="emslm-r-schem-svg" role="img" aria-label="<?php echo esc_attr( $title ); ?>">
                        <defs>
                            <linearGradient id="emslmGradBg" x1="0" y1="0" x2="1" y2="1">
                                <stop offset="0%" stop-color="#0B1F3A"/>
                                <stop offset="100%" stop-color="#13335C"/>
                            </linearGradient>
                            <linearGradient id="emslmGradOrange" x1="0" y1="0" x2="1" y2="0">
                                <stop offset="0%" stop-color="#F97316"/>
                                <stop offset="100%" stop-color="#FB923C"/>
                            </linearGradient>
                            <marker id="emslmArrow" viewBox="0 0 10 10" refX="7" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
                                <path d="M 0 1 L 10 5 L 0 9 z" fill="#F97316"/>
                            </marker>
                        </defs>

                        <rect x="0" y="0" width="1036" height="590" rx="18" fill="url(#emslmGradBg)"/>
                        <!-- Subtle engineering grid -->
                        <g stroke="rgba(255,255,255,0.04)" stroke-width="1">
                            <line x1="0" y1="100" x2="1036" y2="100"/><line x1="0" y1="200" x2="1036" y2="200"/>
                            <line x1="0" y1="300" x2="1036" y2="300"/><line x1="0" y1="400" x2="1036" y2="400"/>
                            <line x1="0" y1="500" x2="1036" y2="500"/>
                        </g>

                        <!-- LAYER 1: END-USER CLIENTS -->
                        <text x="54" y="34" fill="#94A3B8" font-size="11" font-family="monospace" letter-spacing="2">01 // END-USER &amp; MANAGEMENT CLIENTS</text>
                        <rect x="54" y="48" width="280" height="56" rx="10" fill="#1E3A5F" stroke="#38BDF8" stroke-width="1.5"/>
                        <text x="194" y="72" text-anchor="middle" fill="#FFFFFF" font-size="14" font-weight="700">Android App (R8 Signed)</text>
                        <text x="194" y="92" text-anchor="middle" fill="#BAE6FD" font-size="11">epicmanaging.yektap.ir · LAN/WAN</text>

                        <rect x="378" y="48" width="280" height="56" rx="10" fill="#1E3A5F" stroke="#38BDF8" stroke-width="1.5"/>
                        <text x="518" y="72" text-anchor="middle" fill="#FFFFFF" font-size="14" font-weight="700">Web Workspace Client</text>
                        <text x="518" y="92" text-anchor="middle" fill="#BAE6FD" font-size="11">Zero-Install Browser Portal</text>

                        <rect x="702" y="48" width="280" height="56" rx="10" fill="#1E3A5F" stroke="#F97316" stroke-width="1.5"/>
                        <text x="842" y="72" text-anchor="middle" fill="#FFFFFF" font-size="14" font-weight="700">SuperAdmin Command</text>
                        <text x="842" y="92" text-anchor="middle" fill="#FED7AA" font-size="11">Governance · Backups · License</text>

                        <!-- Connectors 1 -> 2 -->
                        <line x1="194" y1="104" x2="194" y2="144" stroke="#F97316" stroke-width="2" marker-end="url(#emslmArrow)"/>
                        <line x1="518" y1="104" x2="518" y2="144" stroke="#F97316" stroke-width="2" marker-end="url(#emslmArrow)"/>
                        <line x1="842" y1="104" x2="842" y2="144" stroke="#F97316" stroke-width="2" marker-end="url(#emslmArrow)"/>

                        <!-- LAYER 2: ACCESS & SECURITY GATEWAY -->
                        <rect x="54" y="148" width="928" height="114" rx="14" fill="rgba(15,41,74,0.9)" stroke="#F97316" stroke-width="2"/>
                        <text x="74" y="174" fill="#FDBA74" font-size="12" font-family="monospace" font-weight="700" letter-spacing="1.5">02 // SOVEREIGN ACCESS &amp; CRYPTO SECURITY GATEWAY</text>

                        <rect x="74" y="190" width="210" height="54" rx="8" fill="#16355E" stroke="rgba(255,255,255,0.2)"/>
                        <text x="179" y="213" text-anchor="middle" fill="#FFFFFF" font-size="13" font-weight="700">TLS 1.3 + TOFU Pin</text>
                        <text x="179" y="231" text-anchor="middle" fill="#CBD5E1" font-size="11">Reverse Proxy &amp; Socket.IO</text>

                        <rect x="302" y="190" width="210" height="54" rx="8" fill="#16355E" stroke="rgba(255,255,255,0.2)"/>
                        <text x="407" y="213" text-anchor="middle" fill="#FFFFFF" font-size="13" font-weight="700">E2EE + Audit Split</text>
                        <text x="407" y="231" text-anchor="middle" fill="#CBD5E1" font-size="11">Curve25519 + Double Ratchet</text>

                        <rect x="530" y="190" width="210" height="54" rx="8" fill="#16355E" stroke="rgba(255,255,255,0.2)"/>
                        <text x="635" y="213" text-anchor="middle" fill="#FFFFFF" font-size="13" font-weight="700">TOTP 2FA &amp; RBAC</text>
                        <text x="635" y="231" text-anchor="middle" fill="#CBD5E1" font-size="11">Offline Auth + Biometrics</text>

                        <rect x="758" y="190" width="204" height="54" rx="8" fill="#16355E" stroke="#F97316" stroke-width="1.5"/>
                        <text x="860" y="213" text-anchor="middle" fill="#FFFFFF" font-size="13" font-weight="700">Ed25519 License Guard</text>
                        <text x="860" y="231" text-anchor="middle" fill="#FDBA74" font-size="11">Hardware Lock + 10d Offline</text>

                        <!-- Connector 2 -> 3 -->
                        <line x1="518" y1="262" x2="518" y2="296" stroke="#F97316" stroke-width="2" marker-end="url(#emslmArrow)"/>

                        <!-- LAYER 3: MODULAR CAPABILITY ENGINE -->
                        <rect x="38" y="298" width="960" height="190" rx="14" fill="rgba(255,255,255,0.03)" stroke="rgba(255,255,255,0.18)" stroke-dasharray="6 5"/>
                        <text x="54" y="311" fill="#94A3B8" font-size="10.5" font-family="monospace" letter-spacing="1.8">03 // MODULAR ENTERPRISE ENGINE (ACTIVE LAYERS HIGHLIGHTED)</text>

                        <?php foreach ( $mod_nodes as $mn ) :
                            $on     = $is_on( $mn['id'] );
                            $fill   = $on ? '#1B3F6E' : 'rgba(15,41,74,0.45)';
                            $stroke = $on ? '#F97316' : 'rgba(148,163,184,0.3)';
                            $sw     = $on ? '2' : '1';
                            $cx     = $mn['x'] + ( $mn['w'] / 2 );
                            ?>
                            <g class="emslm-schem-node <?php echo $on ? 'is-on' : 'is-off'; ?>">
                                <rect x="<?php echo (int) $mn['x']; ?>" y="<?php echo (int) $mn['y']; ?>" width="<?php echo (int) $mn['w']; ?>" height="68" rx="10" fill="<?php echo esc_attr( $fill ); ?>" stroke="<?php echo esc_attr( $stroke ); ?>" stroke-width="<?php echo esc_attr( $sw ); ?>"/>
                                <?php if ( $on ) : ?>
                                    <rect x="<?php echo (int) $mn['x']; ?>" y="<?php echo (int) $mn['y']; ?>" width="<?php echo (int) $mn['w']; ?>" height="5" rx="2" fill="url(#emslmGradOrange)"/>
                                <?php endif; ?>
                                <text x="<?php echo (int) $cx; ?>" y="<?php echo (int) ( $mn['y'] + 31 ); ?>" text-anchor="middle" fill="<?php echo $on ? '#FFFFFF' : '#94A3B8'; ?>" font-size="12.5" font-weight="700"><?php echo esc_html( $mn['en'] ); ?></text>
                                <text x="<?php echo (int) $cx; ?>" y="<?php echo (int) ( $mn['y'] + 52 ); ?>" text-anchor="middle" fill="<?php echo $on ? '#FDBA74' : '#64748B'; ?>" font-size="11"><?php echo esc_html( $mn['fa'] ); ?></text>
                            </g>
                        <?php endforeach; ?>

                        <!-- Connector 3 -> 4 -->
                        <line x1="518" y1="488" x2="518" y2="514" stroke="#F97316" stroke-width="2" marker-end="url(#emslmArrow)"/>

                        <!-- LAYER 4: ON-PREMISE DATA VAULT -->
                        <rect x="54" y="518" width="446" height="52" rx="10" fill="#102C52" stroke="#22C55E" stroke-width="1.5"/>
                        <text x="277" y="541" text-anchor="middle" fill="#FFFFFF" font-size="13.5" font-weight="700">PostgreSQL 16 On-Premise Vault</text>
                        <text x="277" y="558" text-anchor="middle" fill="#86EFAC" font-size="11">100% Private Data · Auto-Rollback Migrations</text>

                        <rect x="536" y="518" width="446" height="52" rx="10" fill="#102C52" stroke="#F97316" stroke-width="1.5"/>
                        <text x="759" y="541" text-anchor="middle" fill="#FFFFFF" font-size="13.5" font-weight="700">SHA-256 Verified Backups &amp; Antivirus Media</text>
                        <text x="759" y="558" text-anchor="middle" fill="#FED7AA" font-size="11">Windows Server &amp; Ubuntu LTS · Zero Cloud Dependency</text>
                    </svg>
                </div>

                <?php if ( $caption !== '' ) : ?>
                    <p class="emslm-r-schem-caption"><?php echo esc_html( $caption ); ?></p>
                <?php endif; ?>
            </div>
        </section>
        <?php
        return ob_get_clean();
    }

    /* ---------------------------------------------------------------------
     * CHAPTER 05B: Interactive Companion Add-ons Bundle Selector + AJAX Cart
     * ------------------------------------------------------------------- */

    public static function render_addon_bundle_html( $post_id = 0 ) {
        $d = self::resolve_product_data( $post_id );
        if ( ! $d ) {
            return '';
        }
        $wc_id      = (int) ( $d['linked_product_id'] ?: $d['post_id'] );
        $base_price = is_numeric( $d['price'] ) ? (float) $d['price'] : 0;
        $companions = (array) ( $d['companion_addons'] ?? array() );
        if ( empty( $companions ) ) {
            return '';
        }

        $all_addons = EMSLM_Catalog::list_catalog_items( 'addon' );
        $matched    = array();
        foreach ( $all_addons as $a ) {
            if ( in_array( $a['slug'], $companions, true ) ) {
                $matched[] = $a;
            }
        }
        if ( empty( $matched ) ) {
            return '';
        }

        ob_start();
        ?>
        <section class="emslm-r-section emslm-r-bundle-sec" dir="rtl">
            <div class="emslm-r-container">
                <div class="emslm-r-chapter-head">
                    <span class="emslm-r-ch-num">۰۵</span>
                    <span class="emslm-r-ch-label">شخصی‌سازی بسته با ماژول‌های اختیاری همراه</span>
                </div>
                <div class="emslm-r-bundle-box" data-base-id="<?php echo (int) $wc_id; ?>" data-base-price="<?php echo esc_attr( (string) $base_price ); ?>">
                    <div class="emslm-r-bundle-head">
                        <div>
                            <h3>ماژول‌های پیشنهادی قابل افزودن هم‌زمان</h3>
                            <p>هر ماژول را که انتخاب کنید همراه با بسته اصلی در یک سبد خرید ثبت و بلافاصله پس از تسویه، توکن فعال‌سازی آن صادر می‌شود.</p>
                        </div>
                        <div class="emslm-r-bundle-total-wrap">
                            <span>جمع کل برآوردی:</span>
                            <strong class="emslm-js-bundle-total"><?php echo esc_html( $base_price > 0 ? EMSLM_Calendar::fa_digits( number_format( $base_price ) ) . ' تومان' : 'بر اساس استعلام' ); ?></strong>
                        </div>
                    </div>

                    <div class="emslm-r-bundle-grid">
                        <?php foreach ( $matched as $ad ) :
                            $ap   = is_numeric( $ad['price'] ) ? (float) $ad['price'] : 0;
                            $awid = (int) ( $ad['linked_product_id'] ?: $ad['post_id'] );
                            ?>
                            <label class="emslm-r-bundle-item">
                                <input type="checkbox" class="emslm-js-addon-chk" value="<?php echo (int) $awid; ?>" data-price="<?php echo esc_attr( (string) $ap ); ?>">
                                <img src="<?php echo esc_url( $ad['thumb_url'] ); ?>" alt="<?php echo esc_attr( $ad['title'] ); ?>">
                                <div class="emslm-r-bundle-info">
                                    <strong><?php echo esc_html( $ad['title'] ); ?></strong>
                                    <span><?php echo esc_html( $ad['subtitle'] ); ?></span>
                                    <em><?php echo esc_html( $ap > 0 ? '+ ' . EMSLM_Calendar::fa_digits( number_format( $ap ) ) . ' تومان' : 'استعلام قیمت' ); ?></em>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>

                    <div class="emslm-r-bundle-actions">
                        <button type="button" class="emslm-r-btn-primary emslm-js-bundle-buy">افزودن بسته انتخابی به سبد خرید ←</button>
                        <span class="emslm-js-bundle-status"></span>
                    </div>
                </div>
            </div>
        </section>
        <?php
        return ob_get_clean();
    }

    /* ---------------------------------------------------------------------
     * CHAPTER 06: Per-Product Interactive FAQ + Automatic FAQPage JSON-LD
     * ------------------------------------------------------------------- */

    public static function render_product_faq_html( $post_id = 0, array $opts = array() ) {
        $d    = self::resolve_product_data( $post_id );
        $faqs = $d ? (array) ( $d['faqs'] ?? array() ) : array();
        if ( empty( $faqs ) ) {
            return '';
        }
        $show_schema = ! isset( $opts['show_schema'] ) || $opts['show_schema'] === true || $opts['show_schema'] === 'yes' || $opts['show_schema'] === '1';

        $cats = array( 'همه' );
        foreach ( $faqs as $f ) {
            $c = trim( (string) ( $f['cat'] ?? 'مدیریتی' ) );
            if ( $c !== '' && ! in_array( $c, $cats, true ) ) {
                $cats[] = $c;
            }
        }

        ob_start();
        ?>
        <section class="emslm-r-section emslm-r-faq-sec" id="emslmFaqSection" dir="rtl">
            <div class="emslm-r-container">
                <div class="emslm-r-chapter-head">
                    <span class="emslm-r-ch-num">۰۶</span>
                    <span class="emslm-r-ch-label">پرسش‌های متداول و پاسخ‌های شفاف</span>
                </div>
                <div class="emslm-r-faq-top">
                    <div>
                        <h2>سوالات پرتکرار مدیران درباره «<?php echo esc_html( $d['title'] ); ?>»</h2>
                        <p>پاسخ مستقیم به مهم‌ترین دغدغه‌های امنیتی، نصب، مالی و توسعه آینده پیش از تصمیم‌گیری.</p>
                    </div>
                    <div class="emslm-r-faq-controls">
                        <input type="search" class="emslm-r-faq-search emslm-js-faq-search" placeholder="جستجو در پرسش‌ها...">
                        <div class="emslm-r-faq-cats">
                            <?php foreach ( $cats as $ci => $cat_label ) : ?>
                                <button type="button" class="emslm-r-faq-cat<?php echo $ci === 0 ? ' is-active' : ''; ?> emslm-js-faq-cat" data-cat="<?php echo esc_attr( $cat_label ); ?>"><?php echo esc_html( $cat_label ); ?></button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="emslm-r-faq-list">
                    <?php foreach ( $faqs as $idx => $f ) :
                        $cat = (string) ( $f['cat'] ?? 'مدیریتی' );
                        $q   = (string) ( $f['q'] ?? '' );
                        $a   = (string) ( $f['a'] ?? '' );
                        if ( $q === '' ) { continue; }
                        ?>
                        <div class="emslm-r-faq-item<?php echo $idx === 0 ? ' is-open' : ''; ?>" data-cat="<?php echo esc_attr( $cat ); ?>">
                            <button type="button" class="emslm-r-faq-q emslm-js-faq-toggle" aria-expanded="<?php echo $idx === 0 ? 'true' : 'false'; ?>">
                                <span class="emslm-r-faq-badge"><?php echo esc_html( $cat ); ?></span>
                                <span class="emslm-r-faq-qtext"><?php echo esc_html( $q ); ?></span>
                                <span class="emslm-r-faq-icon" aria-hidden="true">+</span>
                            </button>
                            <div class="emslm-r-faq-a">
                                <p><?php echo esc_html( $a ); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php
        if ( $show_schema ) {
            $entities = array();
            foreach ( $faqs as $f ) {
                if ( ! empty( $f['q'] ) && ! empty( $f['a'] ) ) {
                    $entities[] = array(
                        '@type'          => 'Question',
                        'name'           => $f['q'],
                        'acceptedAnswer' => array(
                            '@type' => 'Answer',
                            'text'  => $f['a'],
                        ),
                    );
                }
            }
            if ( ! empty( $entities ) ) {
                $schema = array(
                    '@context'   => 'https://schema.org',
                    '@type'      => 'FAQPage',
                    'mainEntity' => $entities,
                );
                echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>';
            }
        }
        return ob_get_clean();
    }

    /* ---------------------------------------------------------------------
     * CHAPTER 07: Sticky Purchase & Consultation Bar + Consultation Anchor
     * ------------------------------------------------------------------- */

    public static function render_sticky_buy_bar_html( $post_id = 0 ) {
        $d = self::resolve_product_data( $post_id );
        if ( ! $d || empty( $d['sticky_bar_enabled'] ) ) {
            return '';
        }
        $brand     = EMSLM_Showcase_Data::get_brand_settings();
        $wc_id     = (int) ( $d['linked_product_id'] ?: $d['post_id'] );
        $wc_prod   = ( function_exists( 'wc_get_product' ) && $wc_id > 0 ) ? wc_get_product( $wc_id ) : null;
        $price_htm = $wc_prod ? $wc_prod->get_price_html() : ( is_numeric( $d['price'] ) && (float) $d['price'] > 0 ? EMSLM_Calendar::fa_digits( number_format( (float) $d['price'] ) ) . ' تومان' : 'تماس برای استعلام' );
        $cart_url  = ( $wc_id > 0 && function_exists( 'wc_get_cart_url' ) ) ? add_query_arg( 'add-to-cart', $wc_id, wc_get_cart_url() ) : '#emslmHeroSection';

        ob_start();
        // Embedded compact Demo/Consult section right above footer so `#emslmConsultAnchor` always resolves
        echo self::render_demo_consult_hub_html( array( 'interest_slug' => $d['slug'], 'compact' => true ) );
        ?>
        <div class="emslm-r-sticky-bar emslm-js-sticky-bar" dir="rtl" aria-label="نوار خرید سریع">
            <div class="emslm-r-container emslm-r-sticky-inner">
                <div class="emslm-r-sticky-info">
                    <img src="<?php echo esc_url( $d['thumb_url'] ); ?>" alt="" class="emslm-r-sticky-thumb">
                    <div>
                        <strong><?php echo esc_html( $d['title'] ); ?></strong>
                        <span class="emslm-r-sticky-price"><?php echo wp_kses_post( $price_htm ); ?></span>
                    </div>
                </div>
                <div class="emslm-r-sticky-actions">
                    <a href="<?php echo esc_url( $brand['consult_whatsapp'] ); ?>" target="_blank" rel="noopener" class="emslm-r-btn-ghost is-sm">مشاوره واتساپ</a>
                    <a href="<?php echo esc_url( $cart_url ); ?>" class="emslm-r-btn-primary is-sm"><?php echo esc_html( $d['cta_label'] ?: 'افزودن به سبد خرید' ); ?> ←</a>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /* ---------------------------------------------------------------------
     * EXECUTIVE CEO LANDING PAGE RENDERERS (`/epic-managing-system/`)
     * ------------------------------------------------------------------- */

    public static function render_executive_hero_html( array $opts = array() ) {
        $ed    = self::get_executive_page_data( (int) ( $opts['post_id'] ?? 0 ) );
        $brand = EMSLM_Showcase_Data::get_brand_settings();
        $eyebrow  = ! empty( $opts['eyebrow_override'] ) ? $opts['eyebrow_override'] : $ed['hero_eyebrow'];
        $headline = ! empty( $opts['headline_override'] ) ? $opts['headline_override'] : $ed['hero_headline'];
        $subhead  = ! empty( $opts['subheadline_override'] ) ? $opts['subheadline_override'] : $ed['hero_subheadline'];

        ob_start();
        ?>
        <section class="emslm-r-hero is-executive" dir="rtl">
            <div class="emslm-r-container">
                <div class="emslm-r-hero-top">
                    <div class="emslm-r-brand-bar">
                        <img src="<?php echo esc_url( $brand['logo_url'] ); ?>" alt="Yektap Brand Logo" class="emslm-r-logo">
                        <span class="emslm-r-sep"></span>
                        <span class="emslm-r-eyebrow" dir="ltr"><?php echo esc_html( $eyebrow ); ?></span>
                    </div>
                    <div class="emslm-r-meta-pills">
                        <span class="emslm-r-pill is-accent">نسخه رسمی <?php echo esc_html( EMSLM_Calendar::fa_digits( EMSLM_VERSION ) ); ?></span>
                        <span class="emslm-r-pill">مالکیت ۱۰۰٪ داخلی</span>
                    </div>
                </div>

                <div class="emslm-r-exec-grid">
                    <div>
                        <h1 class="emslm-r-h1"><?php echo esc_html( $headline ); ?></h1>
                        <p class="emslm-r-lead"><?php echo esc_html( $subhead ); ?></p>
                        <div class="emslm-r-cart-form" style="margin:24px 0;">
                            <a href="#emslmRecommender" class="emslm-r-btn-primary">یافتن پله مناسب سازمان من ←</a>
                            <a href="#emslmConsultAnchor" class="emslm-r-btn-ghost"><?php echo esc_html( $brand['consult_cta_text'] ); ?></a>
                        </div>
                        <div class="emslm-r-kpi-strip">
                            <?php foreach ( $ed['kpis'] as $k ) : ?>
                                <div class="emslm-r-kpi">
                                    <span><?php echo esc_html( $k['label'] ); ?></span>
                                    <strong><?php echo esc_html( $k['value'] ); ?></strong>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="emslm-r-art-frame">
                        <img src="<?php echo esc_url( $ed['hero_image_url'] ); ?>" alt="Epic Managing System Executive Showcase" class="emslm-r-main-img emslm-js-lightbox" data-full="<?php echo esc_url( $ed['hero_image_url'] ); ?>">
                        <div class="emslm-r-art-caption" dir="ltr">EPIC MANAGING SYSTEM · SOVEREIGN ENTERPRISE COMMAND</div>
                    </div>
                </div>
            </div>
        </section>

        <section class="emslm-r-section emslm-r-editorial" dir="rtl">
            <div class="emslm-r-container">
                <div class="emslm-r-chapter-head">
                    <span class="emslm-r-ch-num">۰۱</span>
                    <span class="emslm-r-ch-label">چرا مدیران عامل سامانه اپیک را انتخاب می‌کنند</span>
                </div>
                <div class="emslm-r-editorial-grid">
                    <blockquote class="emslm-r-quote">«<?php echo esc_html( $ed['editorial_quote'] ); ?>»</blockquote>
                    <div class="emslm-r-story-col">
                        <p class="emslm-r-story"><?php echo esc_html( $ed['editorial_story'] ); ?></p>
                    </div>
                </div>
            </div>
        </section>
        <?php
        return ob_get_clean();
    }

    /**
     * Interactive 5-Tier Comparison & Smart Seat-Based Recommender for CEOs.
     */
    public static function render_smart_recommender_html() {
        $tiers = EMSLM_Catalog::list_catalog_items( 'tier' );
        $json_tiers = array();
        foreach ( $tiers as $t ) {
            $wc_id = (int) ( $t['linked_product_id'] ?: $t['post_id'] );
            $url   = $wc_id > 0 ? get_permalink( $wc_id ) : '#';
            $cart  = ( $wc_id > 0 && function_exists( 'wc_get_cart_url' ) ) ? add_query_arg( 'add-to-cart', $wc_id, wc_get_cart_url() ) : $url;
            $json_tiers[ $t['slug'] ] = array(
                'slug'     => $t['slug'],
                'title'    => $t['title'],
                'maxUsers' => (int) $t['max_users'],
                'price'    => is_numeric( $t['price'] ) && (float) $t['price'] > 0 ? EMSLM_Calendar::fa_digits( number_format( (float) $t['price'] ) ) . ' تومان' : 'تماس برای استعلام',
                'hardware' => $t['hardware_summary'],
                'subtitle' => $t['subtitle'],
                'url'      => $url,
                'cartUrl'  => $cart,
                'thumb'    => $t['thumb_url'],
            );
        }

        ob_start();
        ?>
        <section class="emslm-r-section emslm-r-rec-sec" id="emslmRecommender" dir="rtl">
            <div class="emslm-r-container">
                <div class="emslm-r-chapter-head">
                    <span class="emslm-r-ch-num">۰۳</span>
                    <span class="emslm-r-ch-label">پیشنهادگر هوشمند پله فروش و مقایسه ۵ نسخه</span>
                </div>
                <div class="emslm-r-sec-intro">
                    <h2>در ۱۵ ثانیه دقیق‌ترین نسخه مناسب سازمان خود را پیدا کنید</h2>
                    <p>تعداد پرسنل و نیازهای اصلی سازمان را مشخص کنید تا بهترین پله بدون پرداخت هزینه اضافی پیشنهاد شود.</p>
                </div>

                <div class="emslm-r-rec-card emslm-js-recommender" data-tiers="<?php echo esc_attr( wp_json_encode( $json_tiers, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ); ?>">
                    <div class="emslm-r-rec-controls">
                        <div class="emslm-r-slider-box">
                            <div class="emslm-r-slider-head">
                                <span>تعداد پرسنل فعال سازمان:</span>
                                <strong class="emslm-js-rec-seats-lbl">۲۵۰ نفر</strong>
                            </div>
                            <input type="range" min="1" max="5" step="1" value="2" class="emslm-r-range emslm-js-rec-slider">
                            <div class="emslm-r-range-marks">
                                <span>تا ۱۰۰</span><span>تا ۳۰۰</span><span>تا ۱٬۰۰۰</span><span>تا ۵٬۰۰۰</span><span>بالای ۵٬۰۰۰</span>
                            </div>
                        </div>

                        <div class="emslm-r-needs-grid">
                            <label><input type="checkbox" class="emslm-js-rec-need" value="office_basic" checked> دبیرخانه و امضای دیجیتال</label>
                            <label><input type="checkbox" class="emslm-js-rec-need" value="office_full"> کانبان، فرم‌ساز و بایگانی اسناد (DMS)</label>
                            <label><input type="checkbox" class="emslm-js-rec-need" value="bpms_ece_pro"> BPMS 2.0، ۲۲ فرم، OCR آفلاین، PKI/USB و ERP راهکاران</label>
                            <label><input type="checkbox" class="emslm-js-rec-need" value="multi_company_holding"> هلدینگ چندشرکتی و چنددبیرخانه‌ای</label>
                            <label><input type="checkbox" class="emslm-js-rec-need" value="ai_gateway"> هوش مصنوعی، نامه‌یار و خلاصه‌ساز نامه</label>
                            <label><input type="checkbox" class="emslm-js-rec-need" value="tracking_antispoof"> ردیابی میدانی GPS ضدتقلب</label>
                            <label><input type="checkbox" class="emslm-js-rec-need" value="livekit_ptt"> تماس گروهی و بی‌سیم PTT</label>
                            <label><input type="checkbox" class="emslm-js-rec-need" value="iam_dlp"> اتصال Active Directory، SIEM و ضدنشت داده</label>
                            <label><input type="checkbox" class="emslm-js-rec-need" value="sayad_cheque_pro"> استعلام چک صیادی اپیک (۱۹۶۸۹ · ۲۴۰۹۰ · پیچک ۲۲۰۳۶ — ماژول مستقل)</label>
                        </div>
                    </div>

                    <div class="emslm-r-rec-result">
                        <span class="emslm-r-pill is-accent">پیشنهاد هوشمند برای سازمان شما</span>
                        <h3 class="emslm-js-rec-title">نسخه اقتصادی (Economic)</h3>
                        <p class="emslm-js-rec-sub"></p>
                        <div class="emslm-r-rec-meta">
                            <div><span>سرمایه‌گذاری:</span><strong class="emslm-js-rec-price">—</strong></div>
                            <div><span>سرور پیشنهادی:</span><strong class="emslm-js-rec-hw">—</strong></div>
                        </div>
                        <div class="emslm-r-cart-form">
                            <a href="#" class="emslm-r-btn-primary emslm-js-rec-url">مشاهده صفحه اختصاصی این نسخه ←</a>
                            <a href="#" class="emslm-r-btn-ghost emslm-js-rec-cart">افزودن مستقیم به سبد</a>
                        </div>
                    </div>
                </div>

                <div style="margin-top:36px;">
                    <?php echo EMSLM_Elementor::render_pricing_grid_html( array( 'columns' => 3 ) ); ?>
                </div>

                <div style="margin-top:48px;">
                    <div class="emslm-r-sec-intro">
                        <span class="emslm-r-pill is-accent">۸ ماژول افزایشی پولی · فعال‌سازی آنی با توکن</span>
                        <h2 style="margin-top:10px;">ماژول‌های تخصصی قابل افزودن روی هر پله فروش</h2>
                        <p>تمامی ماژول‌ها از اتوماسیون جامع، BPMS 2.0/OCR آفلاین/راهکاران و هلدینگ چندشرکتی تا ردیابی میدانی و دروازه اتصال بدون آی‌پی ثابت (Epic SmartConnect) بدون نصب مجدد قابل فعال‌سازی هستند.</p>
                    </div>
                    <?php echo EMSLM_Elementor::render_addons_grid_html( array( 'columns' => 3 ) ); ?>
                </div>

                <div style="margin-top:36px;background:linear-gradient(135deg,#0B1F3A 0%,#0E4A6B 100%);color:#ffffff;border-radius:18px;padding:24px 28px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:18px;">
                    <div style="max-width:680px;">
                        <span style="display:inline-block;background:#F97316;color:#ffffff;font-size:11px;font-weight:700;padding:4px 10px;border-radius:99px;margin-bottom:8px;">جدید در نسخه ۵.۰.۰ // مشاور هوشمند نیازسنجی و پیکربندی آنلاین</span>
                        <h3 style="margin:0 0 8px;font-size:20px;color:#ffffff;">نمی‌دانید کدام پله و کدام یک از ۸ ماژول دقیقاً مناسب سازمان شماست؟</h3>
                        <p style="margin:0;font-size:13.5px;line-height:1.85;color:#cbd5e1;">ویزارد الگوریتمی نیازسنجی مدیران عامل، اداری و IT در ۳ دقیقه بسته دقیق شما (به‌همراه برآورد تومانی، وضعیت رایگان هلدینگ چندشرکتی، اتصال راهکاران و SmartConnect بدون آی‌پی ثابت) را محاسبه می‌کند.</p>
                    </div>
                    <div style="display:flex;flex-wrap:wrap;gap:10px;">
                        <a href="<?php echo esc_url( home_url( '/epic-advisor/' ) ); ?>" class="emslm-r-btn-primary">شروع مشاور هوشمند نیازسنجی ←</a>
                        <a href="<?php echo esc_url( home_url( '/epic-campaign/' ) ); ?>" class="emslm-r-btn-ghost" style="color:#fff;border-color:rgba(255,255,255,0.4);">پیکربندی آنلاین قیمت</a>
                    </div>
                </div>

                <div style="margin-top:40px;">
                    <?php echo EMSLM_Elementor::render_dual_layer_section_html( 'executive', '', EMSLM_VERSION ); ?>
                </div>
            </div>
        </section>
        <?php
        return ob_get_clean();
    }

    /**
     * 4-Day Executive Rollout Timeline + Live v4.1.0 Release Changelog.
     */
    public static function render_timeline_changelog_html() {
        $ed = self::get_executive_page_data();
        $cl = EMSLM_Manifest::get_changelog();
        $latest = ! empty( $cl ) ? $cl[0] : null;

        ob_start();
        ?>
        <section class="emslm-r-section emslm-r-timeline-sec" dir="rtl">
            <div class="emslm-r-container">
                <div class="emslm-r-chapter-head">
                    <span class="emslm-r-ch-num">۰۵</span>
                    <span class="emslm-r-ch-label">مسیر استقرار سریع ۴ روزه و آخرین تغییرات نسخه</span>
                </div>
                <div class="emslm-r-timeline-grid">
                    <?php foreach ( $ed['timeline'] as $st ) : ?>
                        <div class="emslm-r-tl-card">
                            <span class="emslm-r-tl-step"><?php echo esc_html( $st['step'] ); ?></span>
                            <h3><?php echo esc_html( $st['title'] ); ?></h3>
                            <p><?php echo esc_html( $st['desc'] ); ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if ( $latest ) : ?>
                    <div class="emslm-r-live-release">
                        <div class="emslm-r-live-rel-head">
                            <div>
                                <span class="emslm-r-pill is-accent">آخرین نسخه منتشرشده: v<?php echo esc_html( $latest['version'] ); ?></span>
                                <h3>تازه‌های نسخه <?php echo esc_html( EMSLM_Calendar::fa_digits( $latest['version'] ) ); ?> (<?php echo esc_html( $latest['dateJalali'] ); ?>)</h3>
                            </div>
                        </div>
                        <p><?php echo esc_html( $latest['plainSummaryFa'] ?? $latest['summaryFa'] ?? '' ); ?></p>
                        <ul class="emslm-r-rel-bullets">
                            <?php foreach ( array_slice( (array) ( $latest['globalChangesFa'] ?? array() ), 0, 5 ) as $gc ) : ?>
                                <li><?php echo esc_html( $gc ); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        </section>
        <?php
        return ob_get_clean();
    }

    /**
     * Direct Executive Demo & Consultation Hub (WhatsApp + Phone + AJAX Lead Form).
     */
    public static function render_demo_consult_hub_html( array $opts = array() ) {
        $brand    = EMSLM_Showcase_Data::get_brand_settings();
        $interest = sanitize_key( (string) ( $opts['interest_slug'] ?? '' ) );
        $compact  = ! empty( $opts['compact'] );

        ob_start();
        ?>
        <section class="emslm-r-consult-sec<?php echo $compact ? ' is-compact' : ''; ?>" id="emslmConsultAnchor" dir="rtl">
            <div class="emslm-r-container">
                <div class="emslm-r-consult-grid">
                    <div class="emslm-r-consult-copy">
                        <span class="emslm-r-pill is-accent">جلسه دمو و مشاوره اختصاصی مدیران</span>
                        <h2>آماده انتقال ارتباطات و اتوماسیون سازمان به سرور اختصاصی خودتان هستید؟</h2>
                        <p>کارشناسان استقرار ما در یک جلسه ۱۵ دقیقه‌ای سامانه را زنده نمایش می‌دهند، سخت‌افزار فعلی شما را رایگان بررسی می‌کنند و دقیق‌ترین پله را پیشنهاد می‌دهند.</p>
                        <div class="emslm-r-direct-btns">
                            <a href="<?php echo esc_url( $brand['consult_whatsapp'] ); ?>" target="_blank" rel="noopener" class="emslm-r-btn-primary">گفتگوی مستقیم در واتساپ ←</a>
                            <a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $brand['consult_phone'] ) ); ?>" class="emslm-r-btn-ghost">تماس تلفنی: <?php echo esc_html( EMSLM_Calendar::fa_digits( $brand['consult_phone'] ) ); ?></a>
                        </div>
                    </div>

                    <form class="emslm-r-lead-form emslm-js-lead-form">
                        <input type="hidden" name="interest_slug" value="<?php echo esc_attr( $interest ); ?>">
                        <input type="hidden" name="source_page" value="<?php echo esc_attr( get_the_title() ?: 'website' ); ?>">
                        <div class="emslm-r-fgrid">
                            <input type="text" name="full_name" required placeholder="نام و نام خانوادگی *">
                            <input type="text" name="organization" required placeholder="نام شرکت یا سازمان *">
                            <input type="tel" name="phone" required placeholder="شماره تماس / موبایل *">
                            <input type="text" name="staff_count" placeholder="تعداد تقریبی پرسنل (مثلاً ۲۵۰ نفر)">
                        </div>
                        <textarea name="message" rows="2" placeholder="توضیح کوتاه یا زمان پیشنهادی برای جلسه دمو (اختیاری)"></textarea>
                        <button type="submit" class="emslm-r-btn-primary" style="width:100%;">ثبت درخواست دمو و تماس کارشناس ←</button>
                        <div class="emslm-js-lead-msg" role="status"></div>
                    </form>
                </div>
            </div>
        </section>
        <?php
        return ob_get_clean();
    }

    /* ---------------------------------------------------------------------
     * Public AJAX Handlers (Secure Nonce + Sanitization + Rate Limiting)
     * ------------------------------------------------------------------- */

    public static function ajax_add_bundle_to_cart() {
        check_ajax_referer( 'emslm_fe_public', 'nonce' );
        if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
            wp_send_json_error( array( 'message' => 'سبد خرید ووکامرس در دسترس نیست.' ) );
        }
        $ids_raw = isset( $_POST['product_ids'] ) ? (array) wp_unslash( $_POST['product_ids'] ) : array();
        $added   = 0;
        foreach ( $ids_raw as $rid ) {
            $pid = (int) $rid;
            if ( $pid > 0 && get_post_type( $pid ) === 'product' ) {
                if ( WC()->cart->add_to_cart( $pid, 1 ) ) {
                    $added++;
                }
            }
        }
        if ( $added === 0 ) {
            wp_send_json_error( array( 'message' => 'امکان افزودن محصول به سبد خرید فراهم نشد.' ) );
        }
        wp_send_json_success( array(
            'added'    => $added,
            'cart_url' => wc_get_cart_url(),
            'message'  => sprintf( '%d مورد با موفقیت به سبد خرید اضافه شد. در حال انتقال...', $added ),
        ) );
    }

    public static function ajax_submit_demo_lead() {
        check_ajax_referer( 'emslm_fe_public', 'nonce' );
        $ip      = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
        $rl_key  = 'emslm_lead_rl_' . md5( $ip );
        $hits    = (int) get_transient( $rl_key );
        if ( $hits >= 5 ) {
            wp_send_json_error( array( 'message' => 'تعداد درخواست‌های شما زیاد بوده است؛ لطفاً چند دقیقه دیگر تلاش کنید.' ) );
        }

        $name  = sanitize_text_field( (string) wp_unslash( $_POST['full_name'] ?? '' ) );
        $org   = sanitize_text_field( (string) wp_unslash( $_POST['organization'] ?? '' ) );
        $phone = sanitize_text_field( (string) wp_unslash( $_POST['phone'] ?? '' ) );
        if ( $name === '' || $phone === '' ) {
            wp_send_json_error( array( 'message' => 'لطفاً نام و شماره تماس معتبر وارد کنید.' ) );
        }

        $id = EMSLM_DB::insert_lead( array(
            'full_name'     => $name,
            'organization'  => $org,
            'phone'         => $phone,
            'email'         => sanitize_email( (string) wp_unslash( $_POST['email'] ?? '' ) ),
            'staff_count'   => sanitize_text_field( (string) wp_unslash( $_POST['staff_count'] ?? '' ) ),
            'interest_slug' => sanitize_key( (string) wp_unslash( $_POST['interest_slug'] ?? '' ) ),
            'message'       => sanitize_textarea_field( (string) wp_unslash( $_POST['message'] ?? '' ) ),
            'source_page'   => sanitize_text_field( (string) wp_unslash( $_POST['source_page'] ?? '' ) ),
        ) );

        set_transient( $rl_key, $hits + 1, 15 * MINUTE_IN_SECONDS );

        // Instant email alert to site admin
        $admin_email = get_option( 'admin_email' );
        if ( $admin_email ) {
            $subj = 'درخواست دمو و مشاوره جدید اپیک — ' . ( $org ?: $name );
            $body = "درخواست جدید ثبت شد:\nنام: {$name}\nسازمان: {$org}\nتلفن: {$phone}\nپرسنل: " . sanitize_text_field( (string) wp_unslash( $_POST['staff_count'] ?? '-' ) );
            @wp_mail( $admin_email, $subj, $body );
        }

        wp_send_json_success( array(
            'id'      => $id,
            'message' => 'درخواست شما با موفقیت ثبت شد. کارشناسان ما در کوتاه‌ترین زمان با شما تماس می‌گیرند.',
        ) );
    }

    /* Shortcode wrappers */
    public static function sc_product_hero_buy( $atts ) {
        $a = shortcode_atts( array( 'id' => 0 ), $atts );
        return self::render_product_hero_buy_html( (int) $a['id'] );
    }
    public static function sc_editorial_statement( $atts ) {
        $a = shortcode_atts( array( 'id' => 0 ), $atts );
        return self::render_editorial_statement_html( (int) $a['id'] );
    }
    public static function sc_radial_benefits( $atts ) {
        $a = shortcode_atts( array( 'mode' => 'product', 'id' => 0 ), $atts );
        return self::render_radial_benefits_html( array( 'mode' => $a['mode'], 'post_id' => (int) $a['id'] ) );
    }
    public static function sc_technical_schematic( $atts ) {
        $a = shortcode_atts( array( 'mode' => 'product', 'id' => 0 ), $atts );
        return self::render_technical_schematic_html( array( 'mode' => $a['mode'], 'post_id' => (int) $a['id'] ) );
    }
    public static function sc_addon_bundle( $atts ) {
        $a = shortcode_atts( array( 'id' => 0 ), $atts );
        return self::render_addon_bundle_html( (int) $a['id'] );
    }
    public static function sc_product_faq( $atts ) {
        $a = shortcode_atts( array( 'id' => 0, 'show_schema' => 'yes' ), $atts );
        return self::render_product_faq_html( (int) $a['id'], array( 'show_schema' => $a['show_schema'] ) );
    }
    public static function sc_sticky_buy_bar( $atts ) {
        $a = shortcode_atts( array( 'id' => 0 ), $atts );
        return self::render_sticky_buy_bar_html( (int) $a['id'] );
    }
    public static function sc_executive_hero( $atts ) {
        $a = shortcode_atts( array( 'id' => 0 ), $atts );
        return self::render_executive_hero_html( array( 'post_id' => (int) $a['id'] ) );
    }
    public static function sc_smart_recommender() {
        return self::render_smart_recommender_html();
    }
    public static function sc_timeline_changelog() {
        return self::render_timeline_changelog_html();
    }
    public static function sc_demo_consult_hub( $atts ) {
        $a = shortcode_atts( array( 'interest' => '' ), $atts );
        return self::render_demo_consult_hub_html( array( 'interest_slug' => $a['interest'] ) );
    }
}
