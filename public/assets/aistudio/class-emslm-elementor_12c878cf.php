<?php
/**
 * Native Elementor Pro Integration & Shortcodes for EMSLM:
 *  - Custom Elementor Widget Category: "سیستم مدیریتی اپیک (EMSLM)"
 *  - 3 Fully Customizable Native Elementor Widgets:
 *      1. EMSLM Pricing Grid (5 Tiers with customizable badges, colors, typography & Buy CTA)
 *      2. EMSLM Add-ons Showcase (5 Paid Modules with instant cart links)
 *      3. EMSLM Product Specs Card (for Elementor Pro Single Product Theme Builder!)
 *  - Elementor Pro Dynamic Tags exposing all specialized fields directly to ANY Elementor widget!
 *  - Clean Shortcodes ([emslm_pricing_grid], [emslm_addons_grid], [emslm_product_specs], [emslm_changelog])
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class EMSLM_Elementor {

    public static function init() {
        // Shortcodes (work with Elementor, Gutenberg, and Classic Editor)
        add_shortcode( 'emslm_pricing_grid', array( __CLASS__, 'shortcode_pricing_grid' ) );
        add_shortcode( 'emslm_addons_grid', array( __CLASS__, 'shortcode_addons_grid' ) );
        add_shortcode( 'emslm_product_specs', array( __CLASS__, 'shortcode_product_specs' ) );
        add_shortcode( 'emslm_changelog', array( __CLASS__, 'shortcode_changelog' ) );

        // Elementor & Elementor Pro Hooks
        add_action( 'elementor/elements/categories_registered', array( __CLASS__, 'register_category' ) );
        add_action( 'elementor/widgets/register', array( __CLASS__, 'register_widgets' ) );
        add_action( 'elementor/dynamic_tags/register', array( __CLASS__, 'register_dynamic_tags' ) );
    }

    public static function register_category( $elements_manager ) {
        $elements_manager->add_category( 'emslm-epic', array(
            'title' => 'سیستم مدیریتی اپیک (EMSLM)',
            'icon'  => 'fa fa-shield',
        ) );
    }

    public static function register_widgets( $widgets_manager ) {
        if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
            return;
        }
        self::define_elementor_widget_classes();
        $classes = array(
            'EMSLM_El_Widget_Pricing_Grid',
            'EMSLM_El_Widget_Addons_Grid',
            'EMSLM_El_Widget_Product_Specs',
            'EMSLM_El_Widget_Product_Hero_Buy',
            'EMSLM_El_Widget_Editorial_Statement',
            'EMSLM_El_Widget_Radial_Benefits',
            'EMSLM_El_Widget_Technical_Schematic',
            'EMSLM_El_Widget_Addon_Bundle',
            'EMSLM_El_Widget_Product_FAQ',
            'EMSLM_El_Widget_Sticky_Buy_Bar',
            'EMSLM_El_Widget_Executive_Hero',
            'EMSLM_El_Widget_Smart_Recommender',
            'EMSLM_El_Widget_Timeline_Changelog',
            'EMSLM_El_Widget_Demo_Consult_Hub',
        );
        foreach ( $classes as $cls ) {
            if ( class_exists( $cls ) ) {
                $widgets_manager->register( new $cls() );
            }
        }
    }

    public static function register_dynamic_tags( $dynamic_tags_manager ) {
        if ( ! class_exists( '\Elementor\Core\DynamicTags\Tag' ) ) {
            return;
        }
        $dynamic_tags_manager->register_group( 'emslm-dynamic', array(
            'title' => 'فیلدهای تخصصی اپیک (EMSLM)',
        ) );
        self::define_elementor_dynamic_tag_class();
        if ( class_exists( 'EMSLM_El_Dynamic_Field_Tag' ) ) {
            $dynamic_tags_manager->register( new EMSLM_El_Dynamic_Field_Tag() );
        }
    }

    /* ---------------------------------------------------------------------
     * Shared Front-End Renderers (Used by BOTH Shortcodes & Elementor)
     * ------------------------------------------------------------------- */

    public static function render_pricing_grid_html( array $opts = array() ) {
        $items        = EMSLM_Catalog::list_catalog_items( 'tier' );
        $cols         = max( 1, min( 5, (int) ( $opts['columns'] ?? 3 ) ) );
        $show_hw      = ! isset( $opts['show_hardware'] ) || (bool) $opts['show_hardware'];
        $show_sla     = ! isset( $opts['show_sla'] ) || (bool) $opts['show_sla'];
        $show_version = ! isset( $opts['show_version'] ) || (bool) $opts['show_version'];
        $custom_cta   = trim( (string) ( $opts['cta_override'] ?? '' ) );
        $btn_bg       = sanitize_hex_color( (string) ( $opts['button_bg'] ?? '' ) );

        if ( empty( $items ) ) {
            return '<div class="emslm-empty-box" dir="rtl">هنوز پله‌های فروش در ووکامرس همگام‌سازی نشده‌اند. از پیشخوان افزونه دکمه «ساخت و همگام‌سازی محصولات» را بزنید.</div>';
        }

        ob_start();
        echo '<div class="emslm-fe-grid emslm-cols-' . $cols . '" dir="rtl">';
        foreach ( $items as $it ) {
            $accent   = esc_attr( $it['accent_color'] ?: '#2563eb' );
            $is_hot   = ( $it['slug'] === 'engineering' || $it['slug'] === 'enterprise' );
            $price    = is_numeric( $it['price'] ) && (float) $it['price'] > 0
                ? EMSLM_Calendar::fa_digits( number_format( (float) $it['price'] ) ) . ' تومان'
                : 'تماس برای استعلام';
            $wc_id    = (int) $it['linked_product_id'];
            $url      = $wc_id > 0 ? get_permalink( $wc_id ) : get_permalink( $it['post_id'] );
            $cart_url = ( $wc_id > 0 && function_exists( 'wc_get_cart_url' ) ) ? add_query_arg( 'add-to-cart', $wc_id, wc_get_cart_url() ) : $url;
            $cta      = $custom_cta ?: ( $it['cta_label'] ?: 'سفارش و خرید' );
            $hl_lines = array_filter( array_map( 'trim', explode( "\n", (string) $it['plain_highlights'] ) ) );

            echo '<div class="emslm-plan-card' . ( $is_hot ? ' is-featured' : '' ) . '" style="--emslm-accent:' . $accent . ';">';
            if ( ! empty( $it['badge_text'] ) ) {
                echo '<div class="emslm-card-badge">' . esc_html( $it['badge_text'] ) . '</div>';
            }
            echo '<h3 class="emslm-card-title"><a href="' . esc_url( $url ) . '">' . esc_html( $it['title'] ) . '</a></h3>';
            if ( ! empty( $it['subtitle'] ) ) {
                echo '<p class="emslm-card-sub">' . esc_html( $it['subtitle'] ) . '</p>';
            }
            echo '<div class="emslm-card-price-box">';
            echo '<div class="emslm-card-price">' . esc_html( $price ) . '</div>';
            echo '<div class="emslm-card-users">ظرفیت تا <strong>' . esc_html( EMSLM_Calendar::fa_digits( number_format( (int) $it['max_users'] ) ) ) . '</strong> کاربر فعال</div>';
            echo '</div>';
            if ( $show_version ) {
                echo '<div class="emslm-card-ver">نسخه سامانه: <strong>v' . esc_html( $it['version'] ) . '</strong> | انتقال سرور: ' . esc_html( EMSLM_Calendar::fa_digits( (string) $it['max_transfers'] ) ) . ' بار</div>';
            }
            if ( ! empty( $hl_lines ) ) {
                echo '<ul class="emslm-card-list">';
                foreach ( $hl_lines as $line ) {
                    echo '<li>' . esc_html( $line ) . '</li>';
                }
                echo '</ul>';
            }
            if ( $show_hw && ! empty( $it['hardware_summary'] ) ) {
                echo '<div class="emslm-card-meta-line"><strong>سرور پیشنهادی:</strong> ' . esc_html( $it['hardware_summary'] ) . '</div>';
            }
            if ( $show_sla && ! empty( $it['support_sla'] ) ) {
                echo '<div class="emslm-card-meta-line"><strong>پشتیبانی:</strong> ' . esc_html( $it['support_sla'] ) . '</div>';
            }
            $btn_style = $btn_bg ? ' style="background:' . esc_attr( $btn_bg ) . ';"' : '';
            echo '<div class="emslm-card-actions">';
            echo '<a href="' . esc_url( $cart_url ) . '" class="emslm-cta-btn"' . $btn_style . '>' . esc_html( $cta ) . '</a>';
            echo '<a href="' . esc_url( $url ) . '" class="emslm-detail-link">مشاهده جزئیات کامل</a>';
            echo '</div>';
            echo '</div>';
        }
        echo '</div>';
        return ob_get_clean();
    }

    public static function render_addons_grid_html( array $opts = array() ) {
        $items = EMSLM_Catalog::list_catalog_items( 'addon' );
        $cols  = max( 1, min( 4, (int) ( $opts['columns'] ?? 3 ) ) );

        if ( empty( $items ) ) {
            return '<div class="emslm-empty-box" dir="rtl">ماژول‌های افزایشی هنوز همگام‌سازی نشده‌اند.</div>';
        }

        ob_start();
        echo '<div class="emslm-fe-grid emslm-cols-' . $cols . '" dir="rtl">';
        foreach ( $items as $it ) {
            $accent   = esc_attr( $it['accent_color'] ?: '#7c3aed' );
            $price    = is_numeric( $it['price'] ) && (float) $it['price'] > 0
                ? EMSLM_Calendar::fa_digits( number_format( (float) $it['price'] ) ) . ' تومان'
                : 'تماس برای استعلام';
            $wc_id    = (int) $it['linked_product_id'];
            $url      = $wc_id > 0 ? get_permalink( $wc_id ) : get_permalink( $it['post_id'] );
            $cart_url = ( $wc_id > 0 && function_exists( 'wc_get_cart_url' ) ) ? add_query_arg( 'add-to-cart', $wc_id, wc_get_cart_url() ) : $url;
            $hl_lines = array_slice( array_filter( array_map( 'trim', explode( "\n", (string) $it['plain_highlights'] ) ) ), 0, 4 );

            echo '<div class="emslm-plan-card emslm-addon-card" style="--emslm-accent:' . $accent . ';">';
            if ( ! empty( $it['badge_text'] ) ) {
                echo '<div class="emslm-card-badge">' . esc_html( $it['badge_text'] ) . '</div>';
            }
            echo '<h3 class="emslm-card-title"><a href="' . esc_url( $url ) . '">' . esc_html( $it['title'] ) . '</a></h3>';
            echo '<p class="emslm-card-sub">' . esc_html( $it['subtitle'] ) . '</p>';
            echo '<div class="emslm-card-price-box"><div class="emslm-card-price">' . esc_html( $price ) . '</div><div class="emslm-card-users">نسخه ماژول: v' . esc_html( $it['version'] ) . '</div></div>';
            if ( ! empty( $hl_lines ) ) {
                echo '<ul class="emslm-card-list">';
                foreach ( $hl_lines as $line ) {
                    echo '<li>' . esc_html( $line ) . '</li>';
                }
                echo '</ul>';
            }
            echo '<div class="emslm-card-actions">';
            echo '<a href="' . esc_url( $cart_url ) . '" class="emslm-cta-btn">' . esc_html( $it['cta_label'] ?: 'افزودن ماژول' ) . '</a>';
            echo '<a href="' . esc_url( $url ) . '" class="emslm-detail-link">مشاهده امکانات</a>';
            echo '</div></div>';
        }
        echo '</div>';
        return ob_get_clean();
    }

    public static function render_product_specs_html( $post_id = 0, array $opts = array() ) {
        if ( $post_id <= 0 ) {
            $post_id = get_the_ID();
        }
        $d = EMSLM_Catalog::get_item_data( $post_id );
        if ( ! $d || empty( $d['slug'] ) ) {
            return '';
        }

        $accent   = esc_attr( $opts['accent_override'] ?? $d['accent_color'] ?: '#2563eb' );
        $hl_lines = array_filter( array_map( 'trim', explode( "\n", (string) $d['plain_highlights'] ) ) );
        $is_tier  = ( $d['kind'] === 'tier' );

        ob_start();
        echo '<div class="emslm-specs-showcase" dir="rtl" style="--emslm-accent:' . $accent . ';">';
        echo '<div class="emslm-specs-head">';
        echo '<div>';
        if ( ! empty( $d['badge_text'] ) ) {
            echo '<span class="emslm-card-badge" style="position:static;display:inline-block;margin-bottom:8px;">' . esc_html( $d['badge_text'] ) . '</span>';
        }
        echo '<h3>مشخصات تخصصی و امکانات این بسته</h3>';
        if ( ! empty( $d['subtitle'] ) ) {
            echo '<p>' . esc_html( $d['subtitle'] ) . '</p>';
        }
        echo '</div>';
        echo '<div class="emslm-specs-kpis">';
        echo '<div class="emslm-skpi"><span>نسخه سامانه</span><strong>v' . esc_html( $d['version'] ) . '</strong></div>';
        if ( $is_tier ) {
            echo '<div class="emslm-skpi"><span>سقف کاربران</span><strong>' . esc_html( EMSLM_Calendar::fa_digits( number_format( (int) $d['max_users'] ) ) ) . '</strong></div>';
        }
        echo '<div class="emslm-skpi"><span>انتقال سرور</span><strong>' . esc_html( EMSLM_Calendar::fa_digits( (string) $d['max_transfers'] ) ) . ' بار</strong></div>';
        echo '<div class="emslm-skpi"><span>مهلت آفلاین</span><strong>' . esc_html( EMSLM_Calendar::fa_digits( (string) $d['offline_grace'] ) ) . ' روز</strong></div>';
        echo '</div></div>';

        if ( ! empty( $d['target_audience'] ) ) {
            echo '<div class="emslm-specs-banner"><strong>مناسب برای:</strong> ' . esc_html( $d['target_audience'] ) . '</div>';
        }

        if ( ! empty( $hl_lines ) ) {
            echo '<div class="emslm-specs-grid-2">';
            foreach ( $hl_lines as $h ) {
                echo '<div class="emslm-specs-check">' . esc_html( $h ) . '</div>';
            }
            echo '</div>';
        }

        echo '<div class="emslm-specs-footer-cards">';
        if ( ! empty( $d['hardware_summary'] ) ) {
            echo '<div class="emslm-sf-card"><strong>سرور پیشنهادی</strong><p>' . esc_html( $d['hardware_summary'] ) . '</p></div>';
        }
        if ( ! empty( $d['support_sla'] ) ) {
            echo '<div class="emslm-sf-card"><strong>پشتیبانی و به‌روزرسانی</strong><p>' . esc_html( $d['support_sla'] ) . '</p></div>';
        }
        if ( ! empty( $d['delivery_summary'] ) ) {
            echo '<div class="emslm-sf-card"><strong>تحویل آنی پس از خرید</strong><p>' . esc_html( $d['delivery_summary'] ) . '</p></div>';
        }
        echo '</div>';

        if ( ! empty( $d['changelog_summary'] ) && ( ! isset( $opts['show_changelog'] ) || (bool) $opts['show_changelog'] ) ) {
            echo '<div class="emslm-specs-cl"><strong>تازه‌های نسخه v' . esc_html( $d['version'] ) . ':</strong> ' . esc_html( $d['changelog_summary'] ) . '</div>';
        }

        echo self::render_dual_layer_section_html( $d['kind'], $d['slug'], $d['version'] );

        echo '</div>';
        return ob_get_clean();
    }

    /**
     * Renders the Dual-Layer Executive ROI + 4-Column Competitor Comparison + Real-World Use Cases + IT/DevOps Checklist.
     */
    public static function render_dual_layer_section_html( $kind = 'executive', $slug = '', $version = '' ) {
        if ( ! class_exists( 'EMSLM_Showcase_Data' ) ) {
            return '';
        }
        $dual   = EMSLM_Showcase_Data::get_dual_layer_executive_data( $kind, $slug );
        $ver_fa = EMSLM_Calendar::fa_digits( (string) ( $version ?: EMSLM_VERSION ) );

        ob_start();
        ?>
        <div class="emslm-dual-layer-wrap" dir="rtl" style="margin-top:28px;display:flex;flex-direction:column;gap:22px;">
            <?php if ( ! empty( $dual['roi_cards'] ) ) : ?>
                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:16px;padding:22px;">
                    <div style="font-size:12px;font-weight:700;color:#F97316;margin-bottom:6px;">لایه اول // توجیه اقتصادی و بازگشت سرمایه مدیران (Executive ROI)</div>
                    <h4 style="margin:0 0 14px;font-size:19px;color:#0F294A;">چرا این سرمایه‌گذاری در کمتر از چند ماه هزینه خود را برمی‌گرداند؟</h4>
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;">
                        <?php foreach ( $dual['roi_cards'] as $rc ) : ?>
                            <div style="background:#ffffff;border:1px solid #e2e8f0;border-top:3px solid #F97316;border-radius:12px;padding:16px;">
                                <div style="font-size:20px;font-weight:800;color:#0F294A;margin-bottom:4px;"><?php echo esc_html( $rc['metric'] ); ?></div>
                                <div style="font-size:13.5px;font-weight:700;color:#1e293b;margin-bottom:6px;"><?php echo esc_html( $rc['label'] ); ?></div>
                                <p style="margin:0;font-size:12.5px;line-height:1.75;color:#475569;"><?php echo esc_html( $rc['note'] ); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ( ! empty( $dual['use_cases'] ) ) : ?>
                <div style="background:#ffffff;border:1px solid #e2e8f0;border-radius:16px;padding:22px;">
                    <div style="font-size:12px;font-weight:700;color:#0891b2;margin-bottom:6px;">سناریوهای واقعی استقرار در سازمان‌های ایرانی</div>
                    <h4 style="margin:0 0 14px;font-size:19px;color:#0F294A;">کاربردهای عملیاتی اثبات‌شده در هلدینگ‌ها، کارخانه‌ها و شرکت‌های مهندسی</h4>
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px;">
                        <?php foreach ( $dual['use_cases'] as $uc ) : ?>
                            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:15px;">
                                <span style="display:inline-block;background:#0F294A;color:#ffffff;font-size:11px;font-weight:700;padding:3px 9px;border-radius:99px;margin-bottom:8px;"><?php echo esc_html( $uc['badge'] ); ?></span>
                                <div style="font-size:14px;font-weight:700;color:#0F294A;margin-bottom:6px;"><?php echo esc_html( $uc['title'] ); ?></div>
                                <p style="margin:0;font-size:12.5px;line-height:1.8;color:#334155;"><?php echo esc_html( $uc['result'] ); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ( ! empty( $dual['comparison_rows'] ) ) : ?>
                <div style="background:#ffffff;border:1px solid #e2e8f0;border-radius:16px;padding:22px;overflow-x:auto;">
                    <div style="font-size:12px;font-weight:700;color:#F97316;margin-bottom:6px;">جدول مقایسه شفاف مدیریتی و امنیتی</div>
                    <h4 style="margin:0 0 14px;font-size:19px;color:#0F294A;">مقایسه سیستم جامع اپیک نسخه <?php echo esc_html( $ver_fa ); ?> با راهکارهای جایگزین</h4>
                    <table style="width:100%;min-width:680px;border-collapse:collapse;font-size:13px;">
                        <thead>
                            <tr style="background:#0F294A;color:#ffffff;">
                                <th style="padding:11px 12px;text-align:right;border-radius:0 8px 0 0;">معیار تصمیم‌گیری</th>
                                <th style="padding:11px 12px;text-align:right;background:#F97316;">سیستم جامع اپیک v<?php echo esc_html( $ver_fa ); ?></th>
                                <th style="padding:11px 12px;text-align:right;">تلگرام / واتساپ</th>
                                <th style="padding:11px 12px;text-align:right;">ابری خارجی (Slack/Teams)</th>
                                <th style="padding:11px 12px;text-align:right;border-radius:8px 0 0 0;">اتوماسیون سنتی</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ( $dual['comparison_rows'] as $i => $row ) :
                                $bg = ( $i % 2 === 0 ) ? '#ffffff' : '#f8fafc';
                                ?>
                                <tr style="background:<?php echo esc_attr( $bg ); ?>;border-bottom:1px solid #e2e8f0;">
                                    <td style="padding:10px 12px;font-weight:700;color:#0F294A;"><?php echo esc_html( $row['criteria'] ); ?></td>
                                    <td style="padding:10px 12px;font-weight:700;color:#065f46;background:rgba(16,185,129,0.08);">✓ <?php echo esc_html( $row['epic'] ); ?></td>
                                    <td style="padding:10px 12px;color:#64748b;"><?php echo esc_html( $row['public'] ); ?></td>
                                    <td style="padding:10px 12px;color:#64748b;"><?php echo esc_html( $row['cloud'] ); ?></td>
                                    <td style="padding:10px 12px;color:#64748b;"><?php echo esc_html( $row['legacy'] ); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <?php if ( ! empty( $dual['it_checklist'] ) ) : ?>
                <div style="background:linear-gradient(135deg,#0B1F3A 0%,#13335C 100%);color:#f8fafc;border-radius:16px;padding:22px;">
                    <div style="font-size:12px;font-weight:700;color:#FDBA74;margin-bottom:6px;">لایه دوم // چک‌لیست فنی مدیران فناوری اطلاعات و DevOps (نسخه <?php echo esc_html( $ver_fa ); ?>)</div>
                    <h4 style="margin:0 0 14px;font-size:18px;color:#ffffff;">معماری مهندسی، استانداردهای امنیتی و تضمین نگهداری بدون وقفه</h4>
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:10px;">
                        <?php foreach ( $dual['it_checklist'] as $chk ) : ?>
                            <div style="background:rgba(255,255,255,0.07);border:1px solid rgba(255,255,255,0.14);border-radius:10px;padding:12px 14px;font-size:12.5px;line-height:1.8;color:#e2e8f0;">
                                <span style="color:#34d399;font-weight:800;margin-left:6px;">✓</span><?php echo esc_html( $chk ); ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    public static function shortcode_pricing_grid( $atts ) {
        $a = shortcode_atts( array( 'columns' => 3, 'show_hardware' => 1, 'show_sla' => 1, 'show_version' => 1 ), $atts );
        return self::render_pricing_grid_html( $a );
    }

    public static function shortcode_addons_grid( $atts ) {
        $a = shortcode_atts( array( 'columns' => 3 ), $atts );
        return self::render_addons_grid_html( $a );
    }

    public static function shortcode_product_specs( $atts ) {
        $a = shortcode_atts( array( 'id' => 0, 'show_changelog' => 1 ), $atts );
        return self::render_product_specs_html( (int) $a['id'], $a );
    }

    public static function shortcode_changelog() {
        $cl = EMSLM_Manifest::get_changelog();
        ob_start();
        echo '<div class="emslm-cl-public" dir="rtl">';
        foreach ( $cl as $entry ) {
            echo '<div class="emslm-specs-cl" style="margin-bottom:12px;">';
            echo '<h4>نسخه v' . esc_html( $entry['version'] ) . ' — ' . esc_html( $entry['dateJalali'] . ' (' . $entry['dateGregorian'] . ')' ) . '</h4>';
            echo '<p>' . esc_html( $entry['plainSummaryFa'] ?? $entry['summaryFa'] ) . '</p>';
            echo '<ul>';
            foreach ( (array) ( $entry['globalChangesFa'] ?? array() ) as $g ) {
                echo '<li>' . esc_html( $g ) . '</li>';
            }
            echo '</ul></div>';
        }
        echo '</div>';
        return ob_get_clean();
    }

    /* ---------------------------------------------------------------------
     * Native Elementor Pro Widget & Dynamic Tag Class Definitions
     * (Defined lazily only when Elementor is active!)
     * ------------------------------------------------------------------- */

    private static function define_elementor_widget_classes() {
        require_once EMSLM_PLUGIN_DIR . 'includes/class-emslm-elementor-widgets.php';
    }

    private static function define_elementor_dynamic_tag_class() {
        require_once EMSLM_PLUGIN_DIR . 'includes/class-emslm-elementor-widgets.php';
    }
}
