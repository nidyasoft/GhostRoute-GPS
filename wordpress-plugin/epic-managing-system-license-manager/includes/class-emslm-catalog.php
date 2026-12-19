<?php
/**
 * Specialized Commercial Products, Custom Post Type (`emslm_catalog`),
 * Custom WooCommerce Product Type (`emslm_license`), Plain-Language Copy Engine,
 * Previous-Version Product Detection, and True Bidirectional Sync!
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class EMSLM_Catalog {

    const CPT_SLUG     = 'emslm_catalog';
    const PRODUCT_TYPE = 'emslm_license';

    private static $is_syncing = false;

    /**
     * All specialized meta keys synced bidirectionally between:
     *   - EMSLM Admin Studio ("محصولات و کاتالوگ" tab)
     *   - WooCommerce Product (type: emslm_license / simple / variable)
     *   - Custom Post Type (emslm_catalog) — Elementor Pro enabled!
     */
    public static function meta_keys() {
        return array(
            '_emslm_item_kind',         // tier | addon | variable_parent
            '_emslm_item_slug',         // basic | economic | engineering | enterprise | premium_plus | office_full | ai_gateway | ...
            '_emslm_version',           // e.g. 4.0.0
            '_emslm_subtitle',          // Plain-language persuasive subtitle
            '_emslm_badge_text',        // Highlight badge
            '_emslm_accent_color',      // Hex accent color
            '_emslm_max_users',         // User cap (for tiers)
            '_emslm_duration_days',     // Subscription days (365 / 0)
            '_emslm_offline_grace_days',// Offline grace days (10)
            '_emslm_max_transfers',     // Hardware transfer quota (2)
            '_emslm_install_token_ttl', // Pre-install token TTL hours (72)
            '_emslm_included_modules',  // Comma-separated module slugs
            '_emslm_target_audience',   // Plain-language target audience
            '_emslm_plain_highlights',  // Line-separated plain-language highlights (non-technical!)
            '_emslm_hardware_summary',  // Plain-language server recommendation
            '_emslm_support_sla',       // Support & update warranty
            '_emslm_delivery_summary',  // What customer gets immediately after payment
            '_emslm_changelog_summary', // Plain-language latest changelog
            '_emslm_cta_label',         // Custom Buy button text
            '_emslm_auto_sync_copy',    // 1 = auto-refresh description/version on release update
        );
    }

    public static function init() {
        add_action( 'init', array( __CLASS__, 'register_post_type' ), 5 );
        add_action( 'init', array( __CLASS__, 'register_custom_wc_product_class' ), 6 );

        // Custom WooCommerce Product Type (`emslm_license`)
        add_filter( 'product_type_selector', array( __CLASS__, 'add_product_type_selector' ) );
        add_filter( 'woocommerce_product_class', array( __CLASS__, 'map_wc_product_class' ), 10, 2 );
        add_action( 'woocommerce_emslm_license_add_to_cart', array( __CLASS__, 'render_add_to_cart_button' ) );

        // WooCommerce Product Data Panel & Tabs
        add_filter( 'woocommerce_product_data_tabs', array( __CLASS__, 'add_wc_product_data_tab' ) );
        add_action( 'woocommerce_product_data_panels', array( __CLASS__, 'render_wc_product_data_panel' ) );
        add_action( 'woocommerce_process_product_meta', array( __CLASS__, 'save_wc_product_meta' ), 20 );
        add_action( 'admin_footer', array( __CLASS__, 'wc_product_type_admin_js' ) );

        // Variable Product Variation Binding (supports variable parent product with 5 tiers too)
        add_action( 'woocommerce_product_after_variable_attributes', array( __CLASS__, 'render_variation_fields' ), 10, 3 );
        add_action( 'woocommerce_save_product_variation', array( __CLASS__, 'save_variation_fields' ), 10, 2 );

        // Meta Box on `emslm_catalog` CPT
        add_action( 'add_meta_boxes', array( __CLASS__, 'register_catalog_metabox' ) );
        add_action( 'save_post_' . self::CPT_SLUG, array( __CLASS__, 'save_catalog_post_meta' ), 20, 2 );

        // Enable Elementor Pro on `emslm_catalog` and `product`
        add_action( 'elementor/init', array( __CLASS__, 'ensure_elementor_cpt_support' ) );

        // Run deferred first-install / version-bump product sync safely after WP_Rewrite & WooCommerce init
        add_action( 'init', array( __CLASS__, 'maybe_run_deferred_sync' ), 99 );
    }

    public static function maybe_run_deferred_sync() {
        if ( get_option( 'emslm_pending_catalog_sync', '' ) !== '1' ) {
            return;
        }
        if ( empty( $GLOBALS['wp_rewrite'] ) || ! is_object( $GLOBALS['wp_rewrite'] ) ) {
            return;
        }
        // Clear flag first so it can never trigger a repeated loop
        delete_option( 'emslm_pending_catalog_sync' );
        self::provision_or_sync_all_products( false, false );
        if ( class_exists( 'EMSLM_SmartConnect_UI' ) ) {
            EMSLM_SmartConnect_UI::ensure_wc_products_and_page( false );
        }
        if ( class_exists( 'EMSLM_Templates' ) ) {
            EMSLM_Templates::ensure_all_templates_and_pages( false );
        }
        if ( class_exists( 'EMSLM_Growth' ) ) {
            EMSLM_Growth::ensure_all_growth_content( false );
        }
        update_option( 'emslm_catalog_provisioned_v1', EMSLM_VERSION );
    }

    /**
     * Imports a bundled bespoke PNG from assets/images/ into WordPress Media Library (idempotent / zero duplicates).
     */
    public static function import_bundled_asset_to_media( $asset_key ) {
        $map = EMSLM_Showcase_Data::get_asset_map();
        if ( empty( $map[ $asset_key ] ) ) {
            return 0;
        }
        // Check if already imported
        $existing = get_posts( array(
            'post_type'      => 'attachment',
            'post_status'    => 'inherit',
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'meta_query'     => array(
                array( 'key' => '_emslm_asset_key', 'value' => $asset_key ),
            ),
        ) );
        if ( ! empty( $existing ) ) {
            return (int) $existing[0];
        }

        $src_path = EMSLM_PLUGIN_DIR . 'assets/images/' . $map[ $asset_key ]['file'];
        if ( ! file_exists( $src_path ) ) {
            return 0;
        }

        $upload = wp_upload_dir();
        if ( ! empty( $upload['error'] ) ) {
            return 0;
        }
        $target_dir  = trailingslashit( $upload['path'] );
        $filename    = wp_unique_filename( $target_dir, 'emslm-' . $map[ $asset_key ]['file'] );
        $target_path = $target_dir . $filename;
        if ( ! @copy( $src_path, $target_path ) ) {
            return 0;
        }

        $filetype   = wp_check_filetype( $filename, null );
        $attachment = array(
            'guid'           => trailingslashit( $upload['url'] ) . $filename,
            'post_mime_type' => $filetype['type'] ?: 'image/png',
            'post_title'     => $map[ $asset_key ]['title'],
            'post_content'   => '',
            'post_status'    => 'inherit',
        );
        $attach_id = wp_insert_attachment( $attachment, $target_path );
        if ( ! $attach_id || is_wp_error( $attach_id ) ) {
            return 0;
        }

        if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
            require_once ABSPATH . 'wp-admin/includes/image.php';
        }
        $meta = @wp_generate_attachment_metadata( $attach_id, $target_path );
        if ( is_array( $meta ) ) {
            wp_update_attachment_metadata( $attach_id, $meta );
        }
        update_post_meta( $attach_id, '_emslm_asset_key', $asset_key );
        update_post_meta( $attach_id, '_wp_attachment_image_alt', $map[ $asset_key ]['title'] );
        return (int) $attach_id;
    }

    public static function import_all_bundled_assets() {
        $ids = array();
        foreach ( array_keys( EMSLM_Showcase_Data::get_asset_map() ) as $k ) {
            $ids[ $k ] = self::import_bundled_asset_to_media( $k );
        }
        return $ids;
    }

    public static function write_showcase_defaults_if_empty( $post_id, $kind, $slug, $force = false ) {
        $sc = EMSLM_Showcase_Data::get_item_showcase( $kind, $slug );
        if ( ! $sc ) {
            return;
        }
        $asset_key = $kind . ':' . $slug;
        $attach_id = self::import_bundled_asset_to_media( $asset_key );
        if ( $attach_id > 0 && ( $force || ! has_post_thumbnail( $post_id ) ) ) {
            set_post_thumbnail( $post_id, $attach_id );
        }
        update_post_meta( $post_id, '_emslm_asset_key', $asset_key );

        $defaults = array(
            '_emslm_hero_eyebrow'          => $sc['hero_eyebrow'],
            '_emslm_hero_headline'         => $sc['hero_headline'],
            '_emslm_hero_subheadline'      => $sc['hero_subheadline'],
            '_emslm_en_tagline'            => $sc['en_tagline'],
            '_emslm_hero_kpis_json'        => wp_json_encode( $sc['kpis'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
            '_emslm_editorial_quote'       => $sc['editorial_quote'],
            '_emslm_editorial_story'       => $sc['editorial_story'],
            '_emslm_radial_benefits_json'  => wp_json_encode( $sc['radial_benefits'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
            '_emslm_schematic_title'       => $sc['schematic_title'],
            '_emslm_schematic_subtitle'    => $sc['schematic_subtitle'],
            '_emslm_schematic_caption'     => $sc['schematic_caption'],
            '_emslm_schematic_layers_json' => wp_json_encode( $sc['active_layers'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
            '_emslm_companion_addons_json' => wp_json_encode( $sc['companion_addons'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
            '_emslm_faq_json'              => wp_json_encode( $sc['faqs'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
            '_emslm_sticky_bar_enabled'    => '1',
        );
        foreach ( $defaults as $mk => $mv ) {
            if ( $force || get_post_meta( $post_id, $mk, true ) === '' ) {
                update_post_meta( $post_id, $mk, $mv );
            }
        }
    }

    public static function register_post_type() {
        register_post_type( self::CPT_SLUG, array(
            'labels' => array(
                'name'               => 'کاتالوگ محصولات اپیک',
                'singular_name'      => 'محصول کاتالوگ اپیک',
                'add_new'            => 'افزودن محصول اپیک',
                'add_new_item'       => 'افزودن محصول جدید اپیک',
                'edit_item'          => 'ویرایش محصول کاتالوگ اپیک',
                'view_item'          => 'مشاهده صفحه محصول',
                'all_items'          => 'همه پله‌ها و ماژول‌ها',
                'search_items'       => 'جستجو در کاتالوگ اپیک',
                'menu_name'          => 'کاتالوگ اپیک',
            ),
            'public'              => true,
            'publicly_queryable'  => true,
            'show_ui'             => true,
            'show_in_menu'        => 'emslm-studio',
            'show_in_rest'        => true,
            'has_archive'         => 'epic-plans',
            'rewrite'             => array( 'slug' => 'epic-plan' ),
            'menu_icon'           => 'dashicons-awards',
            'supports'            => array( 'title', 'editor', 'thumbnail', 'excerpt', 'custom-fields', 'elementor' ),
            'capability_type'     => 'post',
            'map_meta_cap'        => true,
        ) );

        add_post_type_support( self::CPT_SLUG, 'elementor' );
    }

    public static function ensure_elementor_cpt_support() {
        $supported = get_option( 'elementor_cpt_support', array( 'page', 'post' ) );
        if ( ! is_array( $supported ) ) {
            $supported = array( 'page', 'post' );
        }
        $changed = false;
        foreach ( array( self::CPT_SLUG, 'product' ) as $pt ) {
            if ( ! in_array( $pt, $supported, true ) ) {
                $supported[] = $pt;
                $changed     = true;
            }
        }
        if ( $changed ) {
            update_option( 'elementor_cpt_support', $supported );
        }
    }

    public static function register_custom_wc_product_class() {
        if ( ! class_exists( 'WC_Product_Simple' ) || class_exists( 'WC_Product_Emslm_License' ) ) {
            return;
        }
        require_once EMSLM_PLUGIN_DIR . 'includes/class-emslm-wc-product.php';
    }

    public static function add_product_type_selector( $types ) {
        $types[ self::PRODUCT_TYPE ] = 'لایسنس و ماژول سازمانی اپیک (EMSLM)';
        return $types;
    }

    public static function map_wc_product_class( $classname, $product_type ) {
        if ( $product_type === self::PRODUCT_TYPE && class_exists( 'WC_Product_Emslm_License' ) ) {
            return 'WC_Product_Emslm_License';
        }
        return $classname;
    }

    public static function render_add_to_cart_button() {
        if ( function_exists( 'woocommerce_simple_add_to_cart' ) ) {
            woocommerce_simple_add_to_cart();
        }
    }

    public static function wc_product_type_admin_js() {
        $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        if ( ! $screen || $screen->id !== 'product' ) {
            return;
        }
        ?>
        <script>
        jQuery(function($){
            $('.options_group.pricing').addClass('show_if_emslm_license');
            $('.general_options.general_tab').addClass('show_if_emslm_license');
            $('select#product-type').on('change', function(){
                if ($(this).val() === 'emslm_license') {
                    $('.show_if_emslm_license').show();
                    $('#_virtual').prop('checked', true);
                }
            }).trigger('change');
        });
        </script>
        <?php
    }

    /* ---------------------------------------------------------------------
     * Plain-Language Customer-Friendly Description Builder (Non-Technical!)
     * ------------------------------------------------------------------- */

    public static function build_default_item_spec( $kind, $slug ) {
        $m  = EMSLM_Manifest::get_data();
        $cl = EMSLM_Manifest::get_latest_changelog();
        $ver = (string) $m['version'];
        $plain_cl = (string) ( $cl['plainSummaryFa'] ?? $cl['summaryFa'] ?? '' );

        if ( $kind === 'tier' ) {
            $t = EMSLM_Manifest::get_tier( $slug );
            if ( ! $t ) {
                return null;
            }
            $delivery = 'بلافاصله پس از پرداخت: کلید لایسنس رسمی، کد فعال‌سازی اولیه ۷۲ ساعته (قابل تمدید از پنل کاربری)، لینک دانلود بسته نصاب ویندوز/اوبونتو، اپلیکیشن اندروید و دفترچه راهنمای فارسی.';
            return array(
                'kind'             => 'tier',
                'slug'             => $slug,
                'sku'              => 'EMSLM-TIER-' . strtoupper( $slug ),
                'title'            => 'سیستم جامع مدیریتی اپیک — ' . $t['titleFa'],
                'price'            => (int) ( $t['defaultPriceToman'] ?? 0 ),
                'version'          => $ver,
                'subtitle'         => (string) ( $t['subtitleFa'] ?? '' ),
                'badge_text'       => (string) ( $t['badgeFa'] ?? '' ),
                'accent_color'     => (string) ( $t['accentColor'] ?? '#2563eb' ),
                'max_users'        => (int) $t['maxUsers'],
                'duration_days'    => 365,
                'offline_grace'    => 10,
                'max_transfers'    => 2,
                'token_ttl'        => 72,
                'included_modules' => implode( ',', $t['defaultEntitlements'] ),
                'target_audience'  => (string) ( $t['targetAudienceFa'] ?? '' ),
                'plain_highlights' => implode( "\n", $t['plainHighlightsFa'] ?? array() ),
                'hardware_summary' => (string) ( $t['recommendedHardwareFa'] ?? '' ),
                'support_sla'      => (string) ( $t['supportSlaFa'] ?? '' ),
                'delivery_summary' => $delivery,
                'changelog_summary'=> $plain_cl,
                'cta_label'        => 'سفارش و دریافت آنی ' . ( $t['shortNameFa'] ?? '' ),
            );
        }

        if ( $kind === 'addon' ) {
            $mods = EMSLM_Manifest::get_addon_modules();
            if ( ! isset( $mods[ $slug ] ) ) {
                return null;
            }
            $mod = $mods[ $slug ];
            $delivery = 'بلافاصله پس از پرداخت: کد فعال‌سازی اختصاصی ماژول در حساب کاربری و ایمیل شما ثبت می‌شود. کافی است آن را در پنل مدیریت سرور فعلی خود وارد کنید تا ماژول در همان لحظه بدون نیاز به نصب مجدد فعال شود.';
            return array(
                'kind'             => 'addon',
                'slug'             => $slug,
                'sku'              => 'EMSLM-ADDON-' . strtoupper( $slug ),
                'title'            => $mod['titleFa'],
                'price'            => (int) ( $mod['defaultPriceToman'] ?? 0 ),
                'version'          => (string) ( $mod['version'] ?? $ver ),
                'subtitle'         => (string) ( $mod['subtitleFa'] ?? '' ),
                'badge_text'       => (string) ( $mod['badgeFa'] ?? 'ماژول افزایشی' ),
                'accent_color'     => (string) ( $mod['accentColor'] ?? '#7c3aed' ),
                'max_users'        => 0,
                'duration_days'    => 365,
                'offline_grace'    => 10,
                'max_transfers'    => 2,
                'token_ttl'        => 72,
                'included_modules' => ( $slug === 'office_full' ) ? 'office_basic,office_full' : $slug,
                'target_audience'  => (string) ( $mod['targetAudienceFa'] ?? '' ),
                'plain_highlights' => implode( "\n", $mod['plainHighlightsFa'] ?? array() ),
                'hardware_summary' => (string) ( $mod['hardwareNoteFa'] ?? '' ),
                'support_sla'      => 'پشتیبانی نصب و راه‌اندازی ماژول + ۱ سال به‌روزرسانی هماهنگ با نسخه سامانه',
                'delivery_summary' => $delivery,
                'changelog_summary'=> $plain_cl,
                'cta_label'        => 'افزودن ماژول به سبد خرید',
            );
        }

        return null;
    }

    /**
     * Generates clean, plain-Persian HTML content (zero scary technical jargon) for WooCommerce/CPT description.
     */
    public static function render_plain_product_description( array $spec ) {
        $highlights = array_filter( array_map( 'trim', explode( "\n", (string) ( $spec['plain_highlights'] ?? '' ) ) ) );
        $li_html    = '';
        foreach ( $highlights as $h ) {
            $li_html .= '<li>' . esc_html( $h ) . '</li>' . "\n";
        }

        $is_tier  = ( ( $spec['kind'] ?? 'tier' ) === 'tier' );
        $slug     = (string) ( $spec['slug'] ?? '' );
        $ver_fa   = EMSLM_Calendar::fa_digits( (string) ( $spec['version'] ?? EMSLM_VERSION ) );
        $users_fa = $is_tier ? EMSLM_Calendar::fa_digits( number_format( (int) ( $spec['max_users'] ?? 100 ) ) ) . ' کاربر فعال' : 'هماهنگ با ظرفیت نسخه اصلی سرور شما';
        $dual     = class_exists( 'EMSLM_Showcase_Data' ) ? EMSLM_Showcase_Data::get_dual_layer_executive_data( $spec['kind'] ?? 'tier', $slug ) : array();

        $html  = '<div class="emslm-wc-plain-desc" dir="rtl">';
        $html .= '<p><strong>' . esc_html( $spec['subtitle'] ?? '' ) . '</strong></p>';

        // Layer 1: Executive ROI & Strategic Value
        if ( ! empty( $spec['target_audience'] ) ) {
            $html .= '<h3>لایه اول (مدیریتی و ROI) — این بسته مناسب چه سازمان‌هایی است؟</h3>';
            $html .= '<p>' . esc_html( $spec['target_audience'] ) . '</p>';
        }
        if ( ! empty( $dual['roi_cards'] ) ) {
            $html .= '<ul>';
            foreach ( $dual['roi_cards'] as $rc ) {
                $html .= '<li><strong>' . esc_html( $rc['metric'] ) . ' — ' . esc_html( $rc['label'] ) . ':</strong> ' . esc_html( $rc['note'] ) . '</li>';
            }
            $html .= '</ul>';
        }
        $html .= '<h3>امکانات و مزایای کلیدی نسخه ' . esc_html( $ver_fa ) . '</h3>';
        $html .= '<ul>' . $li_html . '</ul>';

        if ( ! empty( $dual['use_cases'] ) ) {
            $html .= '<h3>سناریوهای واقعی کاربرد در سازمان‌های ایرانی</h3><ul>';
            foreach ( $dual['use_cases'] as $uc ) {
                $html .= '<li><strong>' . esc_html( $uc['title'] ) . ':</strong> ' . esc_html( $uc['result'] ) . '</li>';
            }
            $html .= '</ul>';
        }

        if ( ! empty( $dual['comparison_rows'] ) ) {
            $html .= '<h3>مقایسه شفاف با پیام‌رسان‌های عمومی، سرویس‌های ابری خارجی و اتوماسیون‌های سنتی</h3>';
            $html .= '<table style="width:100%;border-collapse:collapse;"><thead><tr><th>معیار تصمیم‌گیری</th><th>سیستم جامع اپیک v' . esc_html( $ver_fa ) . '</th><th>تلگرام / واتساپ</th><th>ابری خارجی (Slack/Teams)</th><th>اتوماسیون سنتی</th></tr></thead><tbody>';
            foreach ( $dual['comparison_rows'] as $row ) {
                $html .= '<tr><td><strong>' . esc_html( $row['criteria'] ) . '</strong></td><td>' . esc_html( $row['epic'] ) . '</td><td>' . esc_html( $row['public'] ) . '</td><td>' . esc_html( $row['cloud'] ) . '</td><td>' . esc_html( $row['legacy'] ) . '</td></tr>';
            }
            $html .= '</tbody></table>';
        }

        // Layer 2: Technical IT & DevOps Specifications
        $html .= '<h3>لایه دوم (فنی و زیرساخت IT) — مشخصات استقرار و خدمات همراه</h3>';
        $html .= '<ul>';
        $html .= '<li><strong>نسخه فعلی سامانه:</strong> نسخه ' . esc_html( $ver_fa ) . '</li>';
        $html .= '<li><strong>ظرفیت کاربران:</strong> ' . esc_html( $users_fa ) . '</li>';
        if ( ! empty( $spec['hardware_summary'] ) ) {
            $html .= '<li><strong>سرور پیشنهادی:</strong> ' . esc_html( $spec['hardware_summary'] ) . '</li>';
        }
        if ( ! empty( $spec['support_sla'] ) ) {
            $html .= '<li><strong>پشتیبانی و به‌روزرسانی:</strong> ' . esc_html( $spec['support_sla'] ) . '</li>';
        }
        $html .= '<li><strong>امکان جابه‌جایی سرور:</strong> تا ' . esc_html( EMSLM_Calendar::fa_digits( (string) ( $spec['max_transfers'] ?? 2 ) ) ) . ' بار انتقال ایمن به سرور جدید (بدون از دست رفتن لایسنس)</li>';
        if ( ! empty( $dual['it_checklist'] ) ) {
            foreach ( $dual['it_checklist'] as $chk ) {
                $html .= '<li>' . esc_html( $chk ) . '</li>';
            }
        }
        $html .= '</ul>';

        if ( ! empty( $spec['delivery_summary'] ) ) {
            $html .= '<h3>تحویل آنی پس از تکمیل سفارش</h3>';
            $html .= '<p>' . esc_html( $spec['delivery_summary'] ) . '</p>';
        }
        if ( ! empty( $spec['changelog_summary'] ) ) {
            $html .= '<h3>تازه‌های نسخه ' . esc_html( $ver_fa ) . '</h3>';
            $html .= '<p>' . esc_html( $spec['changelog_summary'] ) . '</p>';
        }
        $html .= '</div>';
        return $html;
    }

    public static function render_plain_short_description( array $spec ) {
        $ver_fa = EMSLM_Calendar::fa_digits( (string) ( $spec['version'] ?? EMSLM_VERSION ) );
        $line   = (string) ( $spec['subtitle'] ?? '' );
        if ( ( $spec['kind'] ?? 'tier' ) === 'tier' ) {
            $u = EMSLM_Calendar::fa_digits( number_format( (int) ( $spec['max_users'] ?? 100 ) ) );
            return $line . ' — ظرفیت تا ' . $u . ' کاربر | نسخه ' . $ver_fa . ' | تحویل آنی لایسنس و راهنمای نصب.';
        }
        return $line . ' — نسخه ' . $ver_fa . ' | فعال‌سازی فوری روی سرور فعلی بدون نصب مجدد.';
    }

    /* ---------------------------------------------------------------------
     * Auto-Provisioning + Detection of Existing Previous-Version Products
     * ------------------------------------------------------------------- */

    /**
     * Finds an existing WooCommerce product matching (kind, slug) — including legacy ELM products!
     */
    public static function find_existing_wc_product( $kind, $slug ) {
        if ( ! post_type_exists( 'product' ) ) {
            return 0;
        }
        // 1. Direct EMSLM meta match
        $q = get_posts( array(
            'post_type'      => 'product',
            'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'meta_query'     => array(
                array( 'key' => '_emslm_item_slug', 'value' => $slug ),
                array( 'key' => '_emslm_item_kind', 'value' => $kind ),
            ),
        ) );
        if ( ! empty( $q ) ) {
            return (int) $q[0];
        }

        // 2. SKU match
        $sku = ( $kind === 'tier' ? 'EMSLM-TIER-' : 'EMSLM-ADDON-' ) . strtoupper( $slug );
        if ( function_exists( 'wc_get_product_id_by_sku' ) ) {
            $by_sku = (int) wc_get_product_id_by_sku( $sku );
            if ( $by_sku > 0 ) {
                return $by_sku;
            }
        }

        // 3. Legacy ELM meta detection (products created by previous plugin version!)
        $legacy_key = ( $kind === 'tier' ) ? '_elm_tier' : '_elm_addon_slug';
        $q_leg = get_posts( array(
            'post_type'      => 'product',
            'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'meta_query'     => array(
                array( 'key' => $legacy_key, 'value' => $slug ),
            ),
        ) );
        return ! empty( $q_leg ) ? (int) $q_leg[0] : 0;
    }

    public static function find_existing_catalog_post( $kind, $slug ) {
        $q = get_posts( array(
            'post_type'      => self::CPT_SLUG,
            'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'meta_query'     => array(
                array( 'key' => '_emslm_item_slug', 'value' => $slug ),
                array( 'key' => '_emslm_item_kind', 'value' => $kind ),
            ),
        ) );
        return ! empty( $q ) ? (int) $q[0] : 0;
    }

    /**
     * Provisions all 5 Tier products + 5 Add-on Module products in BOTH `emslm_catalog` CPT
     * and WooCommerce (`emslm_license` custom product type), detecting & upgrading any previous-version products!
     */
    public static function provision_or_sync_all_products( $force_refresh_copy = false, $also_create_variable_bundle = false ) {
        $stats = array(
            'created_wc'      => 0,
            'updated_wc'      => 0,
            'created_catalog' => 0,
            'updated_catalog' => 0,
            'items'           => array(),
        );

        // Safety guard: never call wp_insert_post / wp_update_post before `init` & $wp_rewrite are ready
        if ( ! did_action( 'init' ) || empty( $GLOBALS['wp_rewrite'] ) || ! is_object( $GLOBALS['wp_rewrite'] ) ) {
            update_option( 'emslm_pending_catalog_sync', '1', false );
            $stats['deferred'] = true;
            return $stats;
        }

        $queue = array();
        foreach ( array_keys( EMSLM_Manifest::get_tiers() ) as $tid ) {
            $queue[] = array( 'kind' => 'tier', 'slug' => $tid );
        }
        foreach ( array_keys( EMSLM_Manifest::get_addon_modules() ) as $mid ) {
            $queue[] = array( 'kind' => 'addon', 'slug' => $mid );
        }

        // Ensure WooCommerce categories exist
        $cat_tiers  = self::ensure_product_category( 'نسخه‌های سیستم مدیریتی اپیک', 'epic-managing-tiers' );
        $cat_addons = self::ensure_product_category( 'ماژول‌های افزایشی سیستم اپیک', 'epic-managing-addons' );

        self::$is_syncing = true;
        try {
            foreach ( $queue as $row ) {
                $spec = self::build_default_item_spec( $row['kind'], $row['slug'] );
                if ( ! $spec ) {
                    continue;
                }

                $wc_id  = self::find_existing_wc_product( $row['kind'], $row['slug'] );
                $cat_id = self::find_existing_catalog_post( $row['kind'], $row['slug'] );

                $desc_html  = self::render_plain_product_description( $spec );
                $short_desc = self::render_plain_short_description( $spec );

                // 1. WooCommerce Product (if WooCommerce active)
                if ( post_type_exists( 'product' ) ) {
                    if ( $wc_id === 0 ) {
                        $wc_id = wp_insert_post( array(
                            'post_title'   => $spec['title'],
                            'post_content' => $desc_html,
                            'post_excerpt' => $short_desc,
                            'post_status'  => 'publish',
                            'post_type'    => 'product',
                        ) );
                        if ( $wc_id && ! is_wp_error( $wc_id ) ) {
                            wp_set_object_terms( $wc_id, self::PRODUCT_TYPE, 'product_type' );
                            update_post_meta( $wc_id, '_virtual', 'yes' );
                            update_post_meta( $wc_id, '_sku', $spec['sku'] );
                            update_post_meta( $wc_id, '_regular_price', (string) $spec['price'] );
                            update_post_meta( $wc_id, '_price', (string) $spec['price'] );
                            update_post_meta( $wc_id, '_manage_stock', 'no' );
                            update_post_meta( $wc_id, '_stock_status', 'instock' );
                            update_post_meta( $wc_id, '_emslm_auto_sync_copy', '1' );
                            $cat_term = ( $row['kind'] === 'tier' ) ? $cat_tiers : $cat_addons;
                            if ( $cat_term > 0 ) {
                                wp_set_object_terms( $wc_id, array( $cat_term ), 'product_cat' );
                            }
                            self::write_spec_meta( $wc_id, $spec );
                            $stats['created_wc']++;
                        }
                    } else {
                        $auto_sync = get_post_meta( $wc_id, '_emslm_auto_sync_copy', true );
                        if ( $force_refresh_copy || $auto_sync === '' || $auto_sync === '1' ) {
                            wp_update_post( array(
                                'ID'           => $wc_id,
                                'post_content' => $desc_html,
                                'post_excerpt' => $short_desc,
                            ) );
                        }
                        update_post_meta( $wc_id, '_emslm_version', $spec['version'] );
                        update_post_meta( $wc_id, '_emslm_changelog_summary', $spec['changelog_summary'] );
                        if ( ! get_post_meta( $wc_id, '_emslm_item_slug', true ) ) {
                            self::write_spec_meta( $wc_id, $spec );
                        }
                        $stats['updated_wc']++;
                    }
                }

                // 2. Custom Post Type (`emslm_catalog`) — Elementor Pro enabled!
                if ( $cat_id === 0 ) {
                    $cat_id = wp_insert_post( array(
                        'post_title'   => $spec['title'],
                        'post_content' => $desc_html,
                        'post_excerpt' => $short_desc,
                        'post_status'  => 'publish',
                        'post_type'    => self::CPT_SLUG,
                    ) );
                    if ( $cat_id && ! is_wp_error( $cat_id ) ) {
                        update_post_meta( $cat_id, '_emslm_auto_sync_copy', '1' );
                        update_post_meta( $cat_id, '_emslm_price', (string) $spec['price'] );
                        self::write_spec_meta( $cat_id, $spec );
                        $stats['created_catalog']++;
                    }
                } else {
                    $auto_sync = get_post_meta( $cat_id, '_emslm_auto_sync_copy', true );
                    if ( $force_refresh_copy || $auto_sync === '' || $auto_sync === '1' ) {
                        wp_update_post( array(
                            'ID'           => $cat_id,
                            'post_content' => $desc_html,
                            'post_excerpt' => $short_desc,
                        ) );
                    }
                    update_post_meta( $cat_id, '_emslm_version', $spec['version'] );
                    update_post_meta( $cat_id, '_emslm_changelog_summary', $spec['changelog_summary'] );
                    $stats['updated_catalog']++;
                }

                // Cross-link WC Product <-> CPT Catalog for true bidirectional sync + seed v4.1.0 visuals & FAQs
                if ( $wc_id > 0 ) {
                    self::write_showcase_defaults_if_empty( $wc_id, $row['kind'], $row['slug'], $force_refresh_copy );
                }
                if ( $cat_id > 0 ) {
                    self::write_showcase_defaults_if_empty( $cat_id, $row['kind'], $row['slug'], $force_refresh_copy );
                }
                if ( $wc_id > 0 && $cat_id > 0 ) {
                    update_post_meta( $wc_id, '_emslm_linked_catalog_id', $cat_id );
                    update_post_meta( $cat_id, '_emslm_linked_product_id', $wc_id );
                }

                $stats['items'][] = array(
                    'kind'       => $row['kind'],
                    'slug'       => $row['slug'],
                    'wc_id'      => $wc_id,
                    'catalog_id' => $cat_id,
                );
            }

            // Optional Variable Parent Product combining all 5 tiers as selectable variations
            if ( $also_create_variable_bundle && class_exists( 'WC_Product_Variable' ) ) {
                self::provision_variable_tiers_product( $cat_tiers );
            }
        } finally {
            self::$is_syncing = false;
        }

        EMSLM_DB::log_audit(
            'CATALOG_PROVISIONED',
            'info',
            'catalog',
            EMSLM_VERSION,
            sprintf( 'همگام‌سازی کاتالوگ محصولات انجام شد: ووکامرس جدید=%d | بروزرسانی=%d | کاتالوگ CPT جدید=%d', $stats['created_wc'], $stats['updated_wc'], $stats['created_catalog'] )
        );

        return $stats;
    }

    public static function sync_existing_products_on_version_bump() {
        self::provision_or_sync_all_products( false, false );
    }

    private static function provision_variable_tiers_product( $cat_term_id = 0 ) {
        $existing = self::find_existing_wc_product( 'variable_parent', 'epic-managing-system-tiers' );
        $m        = EMSLM_Manifest::get_data();
        $cl       = EMSLM_Manifest::get_latest_changelog();
        $ver_fa   = EMSLM_Calendar::fa_digits( (string) $m['version'] );
        $title    = 'سیستم جامع مدیریتی اپیک (انتخاب نسخه از پایه تا پریمیوم پلاس)';
        $desc     = '<div dir="rtl"><p><strong>یک پلتفرم کامل ارتباطات امن، دبیرخانه، اتوماسیون اداری، هوش مصنوعی و مدیریت تیم‌های میدانی — متناسب با اندازه سازمان شما.</strong></p><p>نسخه فعلی سامانه: ' . esc_html( $ver_fa ) . '. کافی است پله متناسب با تعداد کاربران سازمان خود را انتخاب کنید؛ هر زمان نیز بدون نیاز به نصب مجدد می‌توانید ظرفیت یا ماژول‌های آن را ارتقا دهید.</p><p>' . esc_html( $cl['plainSummaryFa'] ?? '' ) . '</p></div>';

        if ( $existing > 0 ) {
            wp_update_post( array( 'ID' => $existing, 'post_content' => $desc ) );
            update_post_meta( $existing, '_emslm_version', $m['version'] );
            return $existing;
        }

        $product = new WC_Product_Variable();
        $product->set_name( $title );
        $product->set_status( 'publish' );
        $product->set_sku( 'EMSLM-VAR-TIERS' );
        $product->set_description( $desc );
        $product->set_short_description( 'انتخاب آنلاین نسخه مناسب سازمان (از ۱۰۰ تا ۱۰۰٬۰۰۰ کاربر) با تحویل آنی لایسنس و راهنمای نصب فارسی.' );
        if ( $cat_term_id > 0 ) {
            $product->set_category_ids( array( $cat_term_id ) );
        }

        $attr = new WC_Product_Attribute();
        $attr->set_name( 'نسخه سامانه' );
        $tier_names = array();
        foreach ( EMSLM_Manifest::get_tiers() as $t ) {
            $tier_names[] = $t['titleFa'];
        }
        $attr->set_options( $tier_names );
        $attr->set_visible( true );
        $attr->set_variation( true );
        $product->set_attributes( array( $attr ) );
        $parent_id = $product->save();

        update_post_meta( $parent_id, '_emslm_item_kind', 'variable_parent' );
        update_post_meta( $parent_id, '_emslm_item_slug', 'epic-managing-system-tiers' );
        update_post_meta( $parent_id, '_emslm_version', $m['version'] );

        foreach ( EMSLM_Manifest::get_tiers() as $tid => $t ) {
            $var = new WC_Product_Variation();
            $var->set_parent_id( $parent_id );
            $var->set_attributes( array( sanitize_title( 'نسخه سامانه' ) => $t['titleFa'] ) );
            $var->set_virtual( true );
            $var->set_regular_price( (string) ( $t['defaultPriceToman'] ?? 0 ) );
            $var->set_sku( 'EMSLM-VAR-' . strtoupper( $tid ) );
            $var->set_description( (string) ( $t['subtitleFa'] ?? '' ) . ' — ظرفیت تا ' . EMSLM_Calendar::fa_digits( number_format( (int) $t['maxUsers'] ) ) . ' کاربر.' );
            $vid = $var->save();
            update_post_meta( $vid, '_emslm_item_kind', 'tier' );
            update_post_meta( $vid, '_emslm_item_slug', $tid );
            update_post_meta( $vid, '_emslm_max_users', (int) $t['maxUsers'] );
            update_post_meta( $vid, '_emslm_included_modules', implode( ',', $t['defaultEntitlements'] ) );
        }
        return $parent_id;
    }

    private static function ensure_product_category( $name, $slug ) {
        if ( ! taxonomy_exists( 'product_cat' ) ) {
            return 0;
        }
        $term = get_term_by( 'slug', $slug, 'product_cat' );
        if ( $term && ! is_wp_error( $term ) ) {
            return (int) $term->term_id;
        }
        $created = wp_insert_term( $name, 'product_cat', array( 'slug' => $slug ) );
        return ( is_array( $created ) && ! empty( $created['term_id'] ) ) ? (int) $created['term_id'] : 0;
    }

    private static function write_spec_meta( $post_id, array $spec ) {
        update_post_meta( $post_id, '_emslm_item_kind', $spec['kind'] );
        update_post_meta( $post_id, '_emslm_item_slug', $spec['slug'] );
        update_post_meta( $post_id, '_emslm_version', $spec['version'] );
        update_post_meta( $post_id, '_emslm_subtitle', $spec['subtitle'] );
        update_post_meta( $post_id, '_emslm_badge_text', $spec['badge_text'] );
        update_post_meta( $post_id, '_emslm_accent_color', $spec['accent_color'] );
        update_post_meta( $post_id, '_emslm_max_users', (int) $spec['max_users'] );
        update_post_meta( $post_id, '_emslm_duration_days', (int) $spec['duration_days'] );
        update_post_meta( $post_id, '_emslm_offline_grace_days', (int) $spec['offline_grace'] );
        update_post_meta( $post_id, '_emslm_max_transfers', (int) $spec['max_transfers'] );
        update_post_meta( $post_id, '_emslm_install_token_ttl', (int) $spec['token_ttl'] );
        update_post_meta( $post_id, '_emslm_included_modules', $spec['included_modules'] );
        update_post_meta( $post_id, '_emslm_target_audience', $spec['target_audience'] );
        update_post_meta( $post_id, '_emslm_plain_highlights', $spec['plain_highlights'] );
        update_post_meta( $post_id, '_emslm_hardware_summary', $spec['hardware_summary'] );
        update_post_meta( $post_id, '_emslm_support_sla', $spec['support_sla'] );
        update_post_meta( $post_id, '_emslm_delivery_summary', $spec['delivery_summary'] );
        update_post_meta( $post_id, '_emslm_changelog_summary', $spec['changelog_summary'] );
        update_post_meta( $post_id, '_emslm_cta_label', $spec['cta_label'] );
    }

    /* ---------------------------------------------------------------------
     * TRUE Bidirectional Sync Engine (Plugin Panel <-> WC Product <-> CPT)
     * ------------------------------------------------------------------- */

    public static function get_item_data( $post_id ) {
        $post = get_post( $post_id );
        if ( ! $post ) {
            return null;
        }
        $is_wc = ( $post->post_type === 'product' );
        $price = $is_wc
            ? get_post_meta( $post_id, '_regular_price', true )
            : get_post_meta( $post_id, '_emslm_price', true );
        $sale  = $is_wc ? get_post_meta( $post_id, '_sale_price', true ) : '';

        $kind = (string) get_post_meta( $post_id, '_emslm_item_kind', true );
        $slug = (string) get_post_meta( $post_id, '_emslm_item_slug', true );
        $sc   = ( $kind && $slug ) ? EMSLM_Showcase_Data::get_item_showcase( $kind, $slug ) : null;

        $decode_arr = function ( $raw, $fallback ) {
            if ( is_string( $raw ) && trim( $raw ) !== '' ) {
                $arr = json_decode( $raw, true );
                if ( is_array( $arr ) && ! empty( $arr ) ) {
                    return $arr;
                }
            }
            return is_array( $fallback ) ? $fallback : array();
        };

        $thumb_id  = (int) get_post_thumbnail_id( $post_id );
        $thumb_url = $thumb_id > 0 ? (string) wp_get_attachment_image_url( $thumb_id, 'large' ) : '';
        if ( $thumb_url === '' && $kind && $slug ) {
            $amap = EMSLM_Showcase_Data::get_asset_map();
            if ( ! empty( $amap[ $kind . ':' . $slug ]['file'] ) ) {
                $thumb_url = EMSLM_PLUGIN_URL . 'assets/images/' . $amap[ $kind . ':' . $slug ]['file'];
            }
        }

        return array(
            'post_id'            => (int) $post_id,
            'post_type'          => $post->post_type,
            'title'              => $post->post_title,
            'short_description'  => $post->post_excerpt,
            'description'        => $post->post_content,
            'price'              => $price,
            'sale_price'         => $sale,
            'linked_product_id'  => $is_wc ? (int) $post_id : (int) get_post_meta( $post_id, '_emslm_linked_product_id', true ),
            'linked_catalog_id'  => $is_wc ? (int) get_post_meta( $post_id, '_emslm_linked_catalog_id', true ) : (int) $post_id,
            'kind'               => $kind,
            'slug'               => $slug,
            'version'            => (string) ( get_post_meta( $post_id, '_emslm_version', true ) ?: EMSLM_VERSION ),
            'subtitle'           => (string) get_post_meta( $post_id, '_emslm_subtitle', true ),
            'badge_text'         => (string) get_post_meta( $post_id, '_emslm_badge_text', true ),
            'accent_color'       => (string) ( get_post_meta( $post_id, '_emslm_accent_color', true ) ?: '#F97316' ),
            'max_users'          => (int) get_post_meta( $post_id, '_emslm_max_users', true ),
            'duration_days'      => (int) ( get_post_meta( $post_id, '_emslm_duration_days', true ) ?: 365 ),
            'offline_grace'      => (int) ( get_post_meta( $post_id, '_emslm_offline_grace_days', true ) ?: 10 ),
            'max_transfers'      => (int) ( get_post_meta( $post_id, '_emslm_max_transfers', true ) ?: 2 ),
            'token_ttl'          => (int) ( get_post_meta( $post_id, '_emslm_install_token_ttl', true ) ?: 72 ),
            'included_modules'   => (string) get_post_meta( $post_id, '_emslm_included_modules', true ),
            'target_audience'    => (string) get_post_meta( $post_id, '_emslm_target_audience', true ),
            'plain_highlights'   => (string) get_post_meta( $post_id, '_emslm_plain_highlights', true ),
            'hardware_summary'   => (string) get_post_meta( $post_id, '_emslm_hardware_summary', true ),
            'support_sla'        => (string) get_post_meta( $post_id, '_emslm_support_sla', true ),
            'delivery_summary'   => (string) get_post_meta( $post_id, '_emslm_delivery_summary', true ),
            'changelog_summary'  => (string) get_post_meta( $post_id, '_emslm_changelog_summary', true ),
            'cta_label'          => (string) get_post_meta( $post_id, '_emslm_cta_label', true ),
            'auto_sync_copy'     => get_post_meta( $post_id, '_emslm_auto_sync_copy', true ) !== '0',
            // v4.1.0 Rennsport Showcase + Visuals + FAQ fields
            'thumb_id'           => $thumb_id,
            'thumb_url'          => $thumb_url,
            'hero_eyebrow'       => (string) ( get_post_meta( $post_id, '_emslm_hero_eyebrow', true ) ?: ( $sc['hero_eyebrow'] ?? '' ) ),
            'hero_headline'      => (string) ( get_post_meta( $post_id, '_emslm_hero_headline', true ) ?: ( $sc['hero_headline'] ?? $post->post_title ) ),
            'hero_subheadline'   => (string) ( get_post_meta( $post_id, '_emslm_hero_subheadline', true ) ?: ( $sc['hero_subheadline'] ?? '' ) ),
            'en_tagline'         => (string) ( get_post_meta( $post_id, '_emslm_en_tagline', true ) ?: ( $sc['en_tagline'] ?? '' ) ),
            'hero_kpis'          => $decode_arr( get_post_meta( $post_id, '_emslm_hero_kpis_json', true ), $sc['kpis'] ?? array() ),
            'editorial_quote'    => (string) ( get_post_meta( $post_id, '_emslm_editorial_quote', true ) ?: ( $sc['editorial_quote'] ?? '' ) ),
            'editorial_story'    => (string) ( get_post_meta( $post_id, '_emslm_editorial_story', true ) ?: ( $sc['editorial_story'] ?? '' ) ),
            'radial_benefits'    => $decode_arr( get_post_meta( $post_id, '_emslm_radial_benefits_json', true ), $sc['radial_benefits'] ?? array() ),
            'schematic_title'    => (string) ( get_post_meta( $post_id, '_emslm_schematic_title', true ) ?: ( $sc['schematic_title'] ?? '' ) ),
            'schematic_subtitle' => (string) ( get_post_meta( $post_id, '_emslm_schematic_subtitle', true ) ?: ( $sc['schematic_subtitle'] ?? '' ) ),
            'schematic_caption'  => (string) ( get_post_meta( $post_id, '_emslm_schematic_caption', true ) ?: ( $sc['schematic_caption'] ?? '' ) ),
            'schematic_layers'   => $decode_arr( get_post_meta( $post_id, '_emslm_schematic_layers_json', true ), $sc['active_layers'] ?? array() ),
            'companion_addons'   => $decode_arr( get_post_meta( $post_id, '_emslm_companion_addons_json', true ), $sc['companion_addons'] ?? array() ),
            'faqs'               => $decode_arr( get_post_meta( $post_id, '_emslm_faq_json', true ), $sc['faqs'] ?? array() ),
            'sticky_bar_enabled' => get_post_meta( $post_id, '_emslm_sticky_bar_enabled', true ) !== '0',
        );
    }

    /**
     * Saves edited fields from Plugin Studio OR Product Editor OR CPT MetaBox and syncs BOTH linked posts!
     */
    public static function save_and_sync_bidirectional( $source_post_id, array $fields, $regenerate_plain_copy = false ) {
        if ( self::$is_syncing ) {
            return;
        }
        $source_post = get_post( $source_post_id );
        if ( ! $source_post ) {
            return;
        }

        self::$is_syncing = true;
        try {
            $is_wc  = ( $source_post->post_type === 'product' );
            $wc_id  = $is_wc ? (int) $source_post_id : (int) get_post_meta( $source_post_id, '_emslm_linked_product_id', true );
            $cat_id = $is_wc ? (int) get_post_meta( $source_post_id, '_emslm_linked_catalog_id', true ) : (int) $source_post_id;

            $targets = array_values( array_unique( array_filter( array( $wc_id, $cat_id ) ) ) );

            $sanitized = array(
                '_emslm_item_kind'          => sanitize_key( (string) ( $fields['kind'] ?? get_post_meta( $source_post_id, '_emslm_item_kind', true ) ) ),
                '_emslm_item_slug'          => sanitize_key( (string) ( $fields['slug'] ?? get_post_meta( $source_post_id, '_emslm_item_slug', true ) ) ),
                '_emslm_version'            => sanitize_text_field( (string) ( $fields['version'] ?? EMSLM_VERSION ) ),
                '_emslm_subtitle'           => sanitize_text_field( (string) ( $fields['subtitle'] ?? '' ) ),
                '_emslm_badge_text'         => sanitize_text_field( (string) ( $fields['badge_text'] ?? '' ) ),
                '_emslm_accent_color'       => sanitize_hex_color( (string) ( $fields['accent_color'] ?? '#2563eb' ) ) ?: '#2563eb',
                '_emslm_max_users'          => max( 0, (int) ( $fields['max_users'] ?? 0 ) ),
                '_emslm_duration_days'      => max( 0, (int) ( $fields['duration_days'] ?? 365 ) ),
                '_emslm_offline_grace_days' => max( 1, (int) ( $fields['offline_grace'] ?? 10 ) ),
                '_emslm_max_transfers'      => max( 1, (int) ( $fields['max_transfers'] ?? 2 ) ),
                '_emslm_install_token_ttl'  => max( 12, (int) ( $fields['token_ttl'] ?? 72 ) ),
                '_emslm_included_modules'   => sanitize_text_field( (string) ( $fields['included_modules'] ?? '' ) ),
                '_emslm_target_audience'    => sanitize_textarea_field( (string) ( $fields['target_audience'] ?? '' ) ),
                '_emslm_plain_highlights'   => sanitize_textarea_field( (string) ( $fields['plain_highlights'] ?? '' ) ),
                '_emslm_hardware_summary'   => sanitize_text_field( (string) ( $fields['hardware_summary'] ?? '' ) ),
                '_emslm_support_sla'        => sanitize_text_field( (string) ( $fields['support_sla'] ?? '' ) ),
                '_emslm_delivery_summary'   => sanitize_textarea_field( (string) ( $fields['delivery_summary'] ?? '' ) ),
                '_emslm_changelog_summary'  => sanitize_textarea_field( (string) ( $fields['changelog_summary'] ?? '' ) ),
                '_emslm_cta_label'          => sanitize_text_field( (string) ( $fields['cta_label'] ?? '' ) ),
                '_emslm_auto_sync_copy'     => ! empty( $fields['auto_sync_copy'] ) ? '1' : '0',
            );

            // Optional v4.1.0 Rennsport Showcase & FAQ fields (only overwrite when provided in request)
            $opt_text = array(
                'hero_eyebrow'       => '_emslm_hero_eyebrow',
                'hero_headline'      => '_emslm_hero_headline',
                'hero_subheadline'   => '_emslm_hero_subheadline',
                'en_tagline'         => '_emslm_en_tagline',
                'editorial_quote'    => '_emslm_editorial_quote',
                'editorial_story'    => '_emslm_editorial_story',
                'schematic_title'    => '_emslm_schematic_title',
                'schematic_subtitle' => '_emslm_schematic_subtitle',
                'schematic_caption'  => '_emslm_schematic_caption',
            );
            foreach ( $opt_text as $fk => $mk ) {
                if ( array_key_exists( $fk, $fields ) ) {
                    $sanitized[ $mk ] = sanitize_textarea_field( (string) $fields[ $fk ] );
                }
            }
            if ( array_key_exists( 'sticky_bar_enabled', $fields ) ) {
                $sanitized['_emslm_sticky_bar_enabled'] = ! empty( $fields['sticky_bar_enabled'] ) ? '1' : '0';
            }
            if ( isset( $fields['hero_kpis_lines'] ) && trim( (string) $fields['hero_kpis_lines'] ) !== '' ) {
                $kpis = array();
                foreach ( array_filter( array_map( 'trim', explode( "\n", (string) $fields['hero_kpis_lines'] ) ) ) as $ln ) {
                    $parts = array_map( 'trim', explode( '|', $ln, 2 ) );
                    if ( count( $parts ) === 2 && $parts[0] !== '' ) {
                        $kpis[] = array( 'label' => sanitize_text_field( $parts[0] ), 'value' => sanitize_text_field( $parts[1] ) );
                    }
                }
                if ( ! empty( $kpis ) ) {
                    $sanitized['_emslm_hero_kpis_json'] = wp_json_encode( $kpis, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
                }
            }
            if ( isset( $fields['radial_benefits_lines'] ) && trim( (string) $fields['radial_benefits_lines'] ) !== '' ) {
                $rads = array();
                $idx  = 0;
                foreach ( array_filter( array_map( 'trim', explode( "\n", (string) $fields['radial_benefits_lines'] ) ) ) as $ln ) {
                    $parts = array_map( 'trim', explode( '|', $ln ) );
                    if ( ! empty( $parts[0] ) ) {
                        $bullets = array();
                        for ( $bi = 1; $bi < count( $parts ); $bi++ ) {
                            if ( $parts[ $bi ] !== '' ) {
                                $bullets[] = sanitize_text_field( $parts[ $bi ] );
                            }
                        }
                        $rads[] = array(
                            'title'   => sanitize_text_field( $parts[0] ),
                            'icon'    => $idx % 2 === 0 ? 'shield' : 'bolt',
                            'color'   => $idx % 2 === 0 ? '#0F294A' : '#F97316',
                            'bullets' => $bullets,
                        );
                        $idx++;
                    }
                }
                if ( ! empty( $rads ) ) {
                    $sanitized['_emslm_radial_benefits_json'] = wp_json_encode( $rads, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
                }
            }
            if ( isset( $fields['faq_lines'] ) && trim( (string) $fields['faq_lines'] ) !== '' ) {
                $faqs = array();
                foreach ( array_filter( array_map( 'trim', explode( "\n", (string) $fields['faq_lines'] ) ) ) as $ln ) {
                    $parts = array_map( 'trim', explode( '|', $ln, 3 ) );
                    if ( count( $parts ) >= 2 ) {
                        if ( count( $parts ) === 3 ) {
                            $faqs[] = array( 'cat' => sanitize_text_field( $parts[0] ), 'q' => sanitize_text_field( $parts[1] ), 'a' => sanitize_textarea_field( $parts[2] ) );
                        } else {
                            $faqs[] = array( 'cat' => 'مدیریتی', 'q' => sanitize_text_field( $parts[0] ), 'a' => sanitize_textarea_field( $parts[1] ) );
                        }
                    }
                }
                if ( ! empty( $faqs ) ) {
                    $sanitized['_emslm_faq_json'] = wp_json_encode( $faqs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
                }
            }

            $spec_for_copy = array(
                'kind'              => $sanitized['_emslm_item_kind'],
                'version'           => $sanitized['_emslm_version'],
                'subtitle'          => $sanitized['_emslm_subtitle'],
                'max_users'         => $sanitized['_emslm_max_users'],
                'max_transfers'     => $sanitized['_emslm_max_transfers'],
                'target_audience'   => $sanitized['_emslm_target_audience'],
                'plain_highlights'  => $sanitized['_emslm_plain_highlights'],
                'hardware_summary'  => $sanitized['_emslm_hardware_summary'],
                'support_sla'       => $sanitized['_emslm_support_sla'],
                'delivery_summary'  => $sanitized['_emslm_delivery_summary'],
                'changelog_summary' => $sanitized['_emslm_changelog_summary'],
            );

            $new_title = isset( $fields['title'] ) && trim( (string) $fields['title'] ) !== '' ? sanitize_text_field( (string) $fields['title'] ) : null;
            $new_price = isset( $fields['price'] ) && $fields['price'] !== '' ? preg_replace( '/[^0-9.]/', '', (string) $fields['price'] ) : null;
            $new_sale  = isset( $fields['sale_price'] ) ? preg_replace( '/[^0-9.]/', '', (string) $fields['sale_price'] ) : null;

            foreach ( $targets as $tid ) {
                foreach ( $sanitized as $mk => $mv ) {
                    update_post_meta( $tid, $mk, $mv );
                }

                $post_update = array( 'ID' => $tid );
                if ( $new_title !== null ) {
                    $post_update['post_title'] = $new_title;
                }
                if ( $regenerate_plain_copy ) {
                    $post_update['post_content'] = self::render_plain_product_description( $spec_for_copy );
                    $post_update['post_excerpt'] = self::render_plain_short_description( $spec_for_copy );
                }
                if ( count( $post_update ) > 1 ) {
                    wp_update_post( $post_update );
                }

                $t_type = get_post_type( $tid );
                if ( $t_type === 'product' && $new_price !== null ) {
                    update_post_meta( $tid, '_regular_price', $new_price );
                    if ( $new_sale !== null ) {
                        update_post_meta( $tid, '_sale_price', $new_sale );
                        update_post_meta( $tid, '_price', $new_sale !== '' ? $new_sale : $new_price );
                    } else {
                        $cur_sale = get_post_meta( $tid, '_sale_price', true );
                        update_post_meta( $tid, '_price', $cur_sale !== '' ? $cur_sale : $new_price );
                    }
                    if ( function_exists( 'wc_delete_product_transients' ) ) {
                        wc_delete_product_transients( $tid );
                    }
                } elseif ( $t_type === self::CPT_SLUG && $new_price !== null ) {
                    update_post_meta( $tid, '_emslm_price', $new_price );
                }
            }

            EMSLM_DB::log_audit( 'PRODUCT_BIDIRECTIONAL_SYNC', 'info', 'catalog', $sanitized['_emslm_item_slug'], 'فیلدهای تخصصی محصول «' . ( $new_title ?: $source_post->post_title ) . '» به‌صورت دوطرفه بین افزونه، کاتالوگ CPT و ووکامرس همگام شد.' );
        } finally {
            self::$is_syncing = false;
        }
    }

    /**
     * Lists all provisioned tiers & add-ons for Plugin Studio & Elementor Widgets.
     */
    public static function list_catalog_items( $kind_filter = '' ) {
        $args = array(
            'post_type'      => post_type_exists( 'product' ) ? 'product' : self::CPT_SLUG,
            'post_status'    => array( 'publish', 'draft' ),
            'posts_per_page' => 50,
            'orderby'        => 'menu_order ID',
            'order'          => 'ASC',
            'meta_query'     => array(
                array(
                    'key'     => '_emslm_item_slug',
                    'compare' => 'EXISTS',
                ),
            ),
        );
        if ( $kind_filter !== '' ) {
            $args['meta_query'][] = array(
                'key'   => '_emslm_item_kind',
                'value' => sanitize_key( $kind_filter ),
            );
        } else {
            $args['meta_query'][] = array(
                'key'     => '_emslm_item_kind',
                'value'   => array( 'tier', 'addon' ),
                'compare' => 'IN',
            );
        }

        $posts = get_posts( $args );
        $order_map = array(
            'basic' => 1, 'economic' => 2, 'engineering' => 3, 'enterprise' => 4, 'premium_plus' => 5,
            'office_full' => 11, 'ai_gateway' => 12, 'tracking_antispoof' => 13, 'livekit_ptt' => 14, 'enterprise_iam_siem_dlp' => 15, 'smartconnect_proxy' => 16, 'bpms_ece_pro' => 17, 'multi_company_holding' => 18, 'sayad_cheque_pro' => 19,
            'bpms_workflow_engine' => 20, 'ai_ocr_speech_pack' => 21, 'pki_usb_token_pack' => 22, 'ece_erp_connector' => 23, 'bulk_migration_suite' => 24,
        );
        $items = array();
        foreach ( $posts as $p ) {
            $d = self::get_item_data( $p->ID );
            if ( $d ) {
                $d['_sort'] = $order_map[ $d['slug'] ] ?? 99;
                $items[]    = $d;
            }
        }
        usort( $items, function ( $a, $b ) {
            return $a['_sort'] <=> $b['_sort'];
        } );
        return $items;
    }

    /* ---------------------------------------------------------------------
     * WooCommerce Product Data Tab & CPT MetaBox (Bidirectional Editing)
     * ------------------------------------------------------------------- */

    public static function add_wc_product_data_tab( $tabs ) {
        $tabs['emslm_license_tab'] = array(
            'label'    => 'تنظیمات تخصصی اپیک (EMSLM)',
            'target'   => 'emslm_license_product_data',
            'class'    => array( 'show_if_emslm_license', 'show_if_simple', 'show_if_variable' ),
            'priority' => 25,
        );
        return $tabs;
    }

    public static function render_wc_product_data_panel() {
        global $post;
        $d = self::get_item_data( $post->ID );
        wp_nonce_field( 'emslm_save_product_meta', 'emslm_product_nonce' );
        echo '<div id="emslm_license_product_data" class="panel woocommerce_options_panel" dir="rtl" style="padding:14px;">';
        self::render_shared_meta_fields_html( $d );
        echo '</div>';
    }

    public static function register_catalog_metabox() {
        add_meta_box(
            'emslm_catalog_specs_box',
            'فیلدهای تخصصی محصول اپیک (همگام دوطرفه با ووکامرس و المنتور پرو)',
            function ( $post ) {
                $d = self::get_item_data( $post->ID );
                wp_nonce_field( 'emslm_save_product_meta', 'emslm_product_nonce' );
                echo '<div dir="rtl">';
                self::render_shared_meta_fields_html( $d, true );
                echo '</div>';
            },
            self::CPT_SLUG,
            'normal',
            'high'
        );
    }

    private static function render_shared_meta_fields_html( array $d, $show_price = false ) {
        $tiers  = EMSLM_Manifest::get_tiers();
        $addons = EMSLM_Manifest::get_addon_modules();
        ?>
        <p class="description" style="background:#eff6ff;border-right:4px solid #2563eb;padding:10px 12px;border-radius:6px;margin-bottom:14px;">
            <strong>همگام‌سازی دوطرفه فعال است:</strong> هر تغییری در این فیلدها ذخیره کنید، به‌صورت آنی در افزونه مدیریت لایسنس، محصول ووکامرس، کاتالوگ CPT و ابزارک‌های <strong>المنتور پرو</strong> منعکس می‌شود.
        </p>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;">
            <p>
                <label><strong>نوع محصول اپیک</strong></label><br>
                <select name="emslm_kind" style="width:100%;">
                    <option value="">— محصول عادی (غیرلایسنسی) —</option>
                    <option value="tier" <?php selected( $d['kind'], 'tier' ); ?>>پله فروش سازمانی (Tier)</option>
                    <option value="addon" <?php selected( $d['kind'], 'addon' ); ?>>ماژول افزایشی پولی (Add-on)</option>
                </select>
            </p>
            <p>
                <label><strong>شناسه پله یا ماژول</strong></label><br>
                <select name="emslm_slug" style="width:100%;">
                    <option value="">— انتخاب کنید —</option>
                    <optgroup label="۵ پله فروش اصلی">
                        <?php foreach ( $tiers as $tid => $t ) : ?>
                            <option value="<?php echo esc_attr( $tid ); ?>" <?php selected( $d['slug'], $tid ); ?>><?php echo esc_html( $t['titleFa'] ); ?></option>
                        <?php endforeach; ?>
                    </optgroup>
                    <optgroup label="۵ ماژول افزایشی پولی">
                        <?php foreach ( $addons as $mid => $m ) : ?>
                            <option value="<?php echo esc_attr( $mid ); ?>" <?php selected( $d['slug'], $mid ); ?>><?php echo esc_html( $m['shortTitleFa'] ); ?></option>
                        <?php endforeach; ?>
                    </optgroup>
                </select>
            </p>
            <?php if ( $show_price ) : ?>
            <p>
                <label><strong>قیمت (تومان / ارز فروشگاه)</strong></label><br>
                <input type="text" name="emslm_price" value="<?php echo esc_attr( $d['price'] ); ?>" style="width:100%;">
            </p>
            <?php endif; ?>
            <p>
                <label><strong>نسخه سامانه</strong></label><br>
                <input type="text" name="emslm_version" value="<?php echo esc_attr( $d['version'] ); ?>" style="width:100%;">
            </p>
            <p>
                <label><strong>برچسب ویژه (Badge)</strong></label><br>
                <input type="text" name="emslm_badge_text" value="<?php echo esc_attr( $d['badge_text'] ); ?>" style="width:100%;">
            </p>
            <p>
                <label><strong>رنگ شاخص کارت در فرانت‌اند</strong></label><br>
                <input type="color" name="emslm_accent_color" value="<?php echo esc_attr( $d['accent_color'] ); ?>" style="width:70px;height:34px;">
            </p>
            <p>
                <label><strong>سقف کاربران مجاز</strong></label><br>
                <input type="number" name="emslm_max_users" value="<?php echo esc_attr( (string) $d['max_users'] ); ?>" style="width:100%;">
            </p>
            <p>
                <label><strong>مدت اعتبار (روز | ۰ = دائمی)</strong></label><br>
                <input type="number" name="emslm_duration_days" value="<?php echo esc_attr( (string) $d['duration_days'] ); ?>" style="width:100%;">
            </p>
            <p>
                <label><strong>سقف انتقال سخت‌افزار</strong></label><br>
                <input type="number" name="emslm_max_transfers" value="<?php echo esc_attr( (string) $d['max_transfers'] ); ?>" style="width:100%;">
            </p>
            <p>
                <label><strong>اعتبار توکن پیش‌نصب (ساعت)</strong></label><br>
                <input type="number" name="emslm_token_ttl" value="<?php echo esc_attr( (string) $d['token_ttl'] ); ?>" style="width:100%;">
            </p>
            <p>
                <label><strong>متن دکمه خرید (CTA)</strong></label><br>
                <input type="text" name="emslm_cta_label" value="<?php echo esc_attr( $d['cta_label'] ); ?>" style="width:100%;">
            </p>
            <p>
                <label><strong>ماژول‌های فعال همراه (کدها با کاما)</strong></label><br>
                <input type="text" name="emslm_included_modules" value="<?php echo esc_attr( $d['included_modules'] ); ?>" dir="ltr" style="width:100%;">
            </p>
        </div>
        <p>
            <label><strong>زیرعنوان تبلیغاتی ساده (نمایش در کارت و المنتور)</strong></label><br>
            <input type="text" name="emslm_subtitle" value="<?php echo esc_attr( $d['subtitle'] ); ?>" style="width:100%;">
        </p>
        <p>
            <label><strong>مناسب برای چه سازمان‌هایی (زبان ساده و غیرفنی)</strong></label><br>
            <textarea name="emslm_target_audience" rows="2" style="width:100%;"><?php echo esc_textarea( $d['target_audience'] ); ?></textarea>
        </p>
        <p>
            <label><strong>لیست امکانات کلیدی به زبان ساده (هر مورد در یک خط)</strong></label><br>
            <textarea name="emslm_plain_highlights" rows="5" style="width:100%;"><?php echo esc_textarea( $d['plain_highlights'] ); ?></textarea>
        </p>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
            <p>
                <label><strong>سرور پیشنهادی به زبان ساده</strong></label><br>
                <input type="text" name="emslm_hardware_summary" value="<?php echo esc_attr( $d['hardware_summary'] ); ?>" style="width:100%;">
            </p>
            <p>
                <label><strong>سطح پشتیبانی و گارانتی</strong></label><br>
                <input type="text" name="emslm_support_sla" value="<?php echo esc_attr( $d['support_sla'] ); ?>" style="width:100%;">
            </p>
        </div>
        <p>
            <label><strong>اقلام تحویلی بلافاصله پس از خرید</strong></label><br>
            <textarea name="emslm_delivery_summary" rows="2" style="width:100%;"><?php echo esc_textarea( $d['delivery_summary'] ); ?></textarea>
        </p>
        <p>
            <label><strong>خلاصه تغییرات نسخه به زبان ساده</strong></label><br>
            <textarea name="emslm_changelog_summary" rows="2" style="width:100%;"><?php echo esc_textarea( $d['changelog_summary'] ); ?></textarea>
        </p>
        <hr style="margin:18px 0;border:none;border-top:2px solid #e2e8f0;">
        <h4 style="margin:0 0 10px;color:#0F294A;">فیلدهای نمایشگاهی قالب اختصاصی المنتور (هیرو، اینفوگرافیک، شماتیک و FAQ)</h4>
        <?php
        $kpi_lines = array();
        foreach ( (array) ( $d['hero_kpis'] ?? array() ) as $k ) {
            $kpi_lines[] = ( $k['label'] ?? '' ) . ' | ' . ( $k['value'] ?? '' );
        }
        $rad_lines = array();
        foreach ( (array) ( $d['radial_benefits'] ?? array() ) as $r ) {
            $rad_lines[] = ( $r['title'] ?? '' ) . ' | ' . implode( ' | ', (array) ( $r['bullets'] ?? array() ) );
        }
        $faq_lines = array();
        foreach ( (array) ( $d['faqs'] ?? array() ) as $fq ) {
            $faq_lines[] = ( $fq['cat'] ?? 'مدیریتی' ) . ' | ' . ( $fq['q'] ?? '' ) . ' | ' . ( $fq['a'] ?? '' );
        }
        ?>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
            <p>
                <label><strong>برچسب بالای هیرو (Eyebrow)</strong></label><br>
                <input type="text" name="emslm_hero_eyebrow" value="<?php echo esc_attr( $d['hero_eyebrow'] ?? '' ); ?>" style="width:100%;">
            </p>
            <p>
                <label><strong>شعار انگلیسی روی گرافیک</strong></label><br>
                <input type="text" name="emslm_en_tagline" value="<?php echo esc_attr( $d['en_tagline'] ?? '' ); ?>" dir="ltr" style="width:100%;">
            </p>
        </div>
        <p>
            <label><strong>تیتر نمایشگاهی هیرو (مخصوص مدیرعامل)</strong></label><br>
            <input type="text" name="emslm_hero_headline" value="<?php echo esc_attr( $d['hero_headline'] ?? '' ); ?>" style="width:100%;">
        </p>
        <p>
            <label><strong>زیرتیتر هیرو</strong></label><br>
            <textarea name="emslm_hero_subheadline" rows="2" style="width:100%;"><?php echo esc_textarea( $d['hero_subheadline'] ?? '' ); ?></textarea>
        </p>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
            <p>
                <label><strong>بیانیه ادیتوریال (نقل‌قول برجسته)</strong></label><br>
                <textarea name="emslm_editorial_quote" rows="2" style="width:100%;"><?php echo esc_textarea( $d['editorial_quote'] ?? '' ); ?></textarea>
            </p>
            <p>
                <label><strong>داستان و توضیح مدیریتی محصول</strong></label><br>
                <textarea name="emslm_editorial_story" rows="2" style="width:100%;"><?php echo esc_textarea( $d['editorial_story'] ?? '' ); ?></textarea>
            </p>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
            <p>
                <label><strong>۴ شاخص تله‌متری هیرو (قالب: عنوان | مقدار در هر خط)</strong></label><br>
                <textarea name="emslm_hero_kpis_lines" rows="4" style="width:100%;"><?php echo esc_textarea( implode( "\n", $kpi_lines ) ); ?></textarea>
            </p>
            <p>
                <label><strong>۴ گره اینفوگرافیک دایره‌ای (قالب: عنوان | نکته۱ | نکته۲ | نکته۳)</strong></label><br>
                <textarea name="emslm_radial_benefits_lines" rows="4" style="width:100%;"><?php echo esc_textarea( implode( "\n", $rad_lines ) ); ?></textarea>
            </p>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
            <p>
                <label><strong>عنوان انگلیسی شماتیک فنی</strong></label><br>
                <input type="text" name="emslm_schematic_title" value="<?php echo esc_attr( $d['schematic_title'] ?? '' ); ?>" dir="ltr" style="width:100%;">
            </p>
            <p>
                <label><strong>زیرعنوان فارسی شماتیک فنی</strong></label><br>
                <input type="text" name="emslm_schematic_subtitle" value="<?php echo esc_attr( $d['schematic_subtitle'] ?? '' ); ?>" style="width:100%;">
            </p>
        </div>
        <p>
            <label><strong>توضیح زیر نمودار شماتیک</strong></label><br>
            <textarea name="emslm_schematic_caption" rows="2" style="width:100%;"><?php echo esc_textarea( $d['schematic_caption'] ?? '' ); ?></textarea>
        </p>
        <p>
            <label><strong>پرسش و پاسخ‌های متداول محصول (FAQ + اسکیما سئو — قالب هر خط: دسته | پرسش | پاسخ)</strong></label><br>
            <textarea name="emslm_faq_lines" rows="8" style="width:100%;"><?php echo esc_textarea( implode( "\n", $faq_lines ) ); ?></textarea>
        </p>
        <p>
            <label>
                <input type="checkbox" name="emslm_sticky_bar_enabled" value="1" <?php checked( ! empty( $d['sticky_bar_enabled'] ) ); ?>>
                نمایش نوار چسبان خرید و مشاوره هنگام اسکرول
            </label>
            &nbsp;&nbsp;|&nbsp;&nbsp;
            <label>
                <input type="checkbox" name="emslm_auto_sync_copy" value="1" <?php checked( $d['auto_sync_copy'] ); ?>>
                همگام‌سازی خودکار توضیحات و نسخه هنگام انتشار نسخه‌های بعدی سامانه
            </label>
            &nbsp;&nbsp;|&nbsp;&nbsp;
            <label>
                <input type="checkbox" name="emslm_regen_copy_now" value="1">
                بازتولید توضیحات کامل محصول از روی همین فیلدها پس از ذخیره
            </label>
        </p>
        <?php
    }

    public static function save_wc_product_meta( $post_id ) {
        if ( ! isset( $_POST['emslm_product_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['emslm_product_nonce'] ) ), 'emslm_save_product_meta' ) ) {
            return;
        }
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }
        $fields = self::extract_fields_from_post();
        if ( empty( $fields['slug'] ) ) {
            return;
        }
        $fields['title'] = get_the_title( $post_id );
        if ( isset( $_POST['_regular_price'] ) ) {
            $fields['price'] = sanitize_text_field( wp_unslash( $_POST['_regular_price'] ) );
        }
        if ( isset( $_POST['_sale_price'] ) ) {
            $fields['sale_price'] = sanitize_text_field( wp_unslash( $_POST['_sale_price'] ) );
        }
        self::save_and_sync_bidirectional( $post_id, $fields, ! empty( $_POST['emslm_regen_copy_now'] ) );
    }

    public static function save_catalog_post_meta( $post_id, $post ) {
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        if ( ! isset( $_POST['emslm_product_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['emslm_product_nonce'] ) ), 'emslm_save_product_meta' ) ) {
            return;
        }
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }
        $fields          = self::extract_fields_from_post();
        $fields['title'] = $post->post_title;
        if ( isset( $_POST['emslm_price'] ) ) {
            $fields['price'] = sanitize_text_field( wp_unslash( $_POST['emslm_price'] ) );
        }
        self::save_and_sync_bidirectional( $post_id, $fields, ! empty( $_POST['emslm_regen_copy_now'] ) );
    }

    private static function extract_fields_from_post() {
        $g = function ( $k, $def = '' ) {
            return isset( $_POST[ $k ] ) ? wp_unslash( $_POST[ $k ] ) : $def;
        };
        return array(
            'kind'              => $g( 'emslm_kind' ),
            'slug'              => $g( 'emslm_slug' ),
            'version'           => $g( 'emslm_version', EMSLM_VERSION ),
            'subtitle'          => $g( 'emslm_subtitle' ),
            'badge_text'        => $g( 'emslm_badge_text' ),
            'accent_color'      => $g( 'emslm_accent_color', '#2563eb' ),
            'max_users'         => (int) $g( 'emslm_max_users', 0 ),
            'duration_days'     => (int) $g( 'emslm_duration_days', 365 ),
            'offline_grace'     => (int) $g( 'emslm_offline_grace', 10 ),
            'max_transfers'     => (int) $g( 'emslm_max_transfers', 2 ),
            'token_ttl'         => (int) $g( 'emslm_token_ttl', 72 ),
            'included_modules'  => $g( 'emslm_included_modules' ),
            'target_audience'   => $g( 'emslm_target_audience' ),
            'plain_highlights'  => $g( 'emslm_plain_highlights' ),
            'hardware_summary'  => $g( 'emslm_hardware_summary' ),
            'support_sla'       => $g( 'emslm_support_sla' ),
            'delivery_summary'  => $g( 'emslm_delivery_summary' ),
            'changelog_summary' => $g( 'emslm_changelog_summary' ),
            'cta_label'             => $g( 'emslm_cta_label' ),
            'auto_sync_copy'        => ! empty( $_POST['emslm_auto_sync_copy'] ),
            'hero_eyebrow'          => $g( 'emslm_hero_eyebrow' ),
            'hero_headline'         => $g( 'emslm_hero_headline' ),
            'hero_subheadline'      => $g( 'emslm_hero_subheadline' ),
            'en_tagline'            => $g( 'emslm_en_tagline' ),
            'editorial_quote'       => $g( 'emslm_editorial_quote' ),
            'editorial_story'       => $g( 'emslm_editorial_story' ),
            'hero_kpis_lines'       => $g( 'emslm_hero_kpis_lines' ),
            'radial_benefits_lines' => $g( 'emslm_radial_benefits_lines' ),
            'schematic_title'       => $g( 'emslm_schematic_title' ),
            'schematic_subtitle'    => $g( 'emslm_schematic_subtitle' ),
            'schematic_caption'     => $g( 'emslm_schematic_caption' ),
            'faq_lines'             => $g( 'emslm_faq_lines' ),
            'sticky_bar_enabled'    => ! empty( $_POST['emslm_sticky_bar_enabled'] ),
        );
    }

    public static function render_variation_fields( $loop, $variation_data, $variation ) {
        $kind = get_post_meta( $variation->ID, '_emslm_item_kind', true );
        $slug = get_post_meta( $variation->ID, '_emslm_item_slug', true );
        $maxu = get_post_meta( $variation->ID, '_emslm_max_users', true );
        ?>
        <div class="form-row form-row-full" dir="rtl" style="background:#f8fafc;padding:10px;border:1px solid #e2e8f0;border-radius:6px;margin:8px 0;">
            <strong>اتصال این متغیر به سیستم لایسنس اپیک (EMSLM):</strong>
            <div style="display:flex;gap:10px;margin-top:6px;flex-wrap:wrap;">
                <select name="emslm_var_kind[<?php echo (int) $loop; ?>]">
                    <option value="">— غیرفعال —</option>
                    <option value="tier" <?php selected( $kind, 'tier' ); ?>>پله فروش (Tier)</option>
                    <option value="addon" <?php selected( $kind, 'addon' ); ?>>ماژول افزایشی (Add-on)</option>
                </select>
                <select name="emslm_var_slug[<?php echo (int) $loop; ?>]">
                    <option value="">— شناسه —</option>
                    <?php foreach ( EMSLM_Manifest::get_tiers() as $tid => $t ) : ?>
                        <option value="<?php echo esc_attr( $tid ); ?>" <?php selected( $slug, $tid ); ?>><?php echo esc_html( $t['titleFa'] ); ?></option>
                    <?php endforeach; ?>
                    <?php foreach ( EMSLM_Manifest::get_addon_modules() as $mid => $m ) : ?>
                        <option value="<?php echo esc_attr( $mid ); ?>" <?php selected( $slug, $mid ); ?>><?php echo esc_html( $m['shortTitleFa'] ); ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="number" name="emslm_var_max_users[<?php echo (int) $loop; ?>]" value="<?php echo esc_attr( (string) $maxu ); ?>" placeholder="سقف کاربر (اختیاری)" style="width:140px;">
            </div>
        </div>
        <?php
    }

    public static function save_variation_fields( $variation_id, $loop ) {
        if ( isset( $_POST['emslm_var_kind'][ $loop ] ) ) {
            update_post_meta( $variation_id, '_emslm_item_kind', sanitize_key( wp_unslash( $_POST['emslm_var_kind'][ $loop ] ) ) );
        }
        if ( isset( $_POST['emslm_var_slug'][ $loop ] ) ) {
            update_post_meta( $variation_id, '_emslm_item_slug', sanitize_key( wp_unslash( $_POST['emslm_var_slug'][ $loop ] ) ) );
        }
        if ( isset( $_POST['emslm_var_max_users'][ $loop ] ) ) {
            update_post_meta( $variation_id, '_emslm_max_users', (int) $_POST['emslm_var_max_users'][ $loop ] );
        }
    }
}
