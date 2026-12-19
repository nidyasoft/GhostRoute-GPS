<?php
/**
 * Native Elementor Pro Widget & Dynamic Tag Classes for EMSLM v4.1.0.
 * 14 Modular Widgets (3 Catalog + 7 Single License Product Chapters + 4 Executive CEO Showcase Widgets)
 * + Expanded Elementor Pro Dynamic Field Tags.
 * Loaded safely only when Elementor is active.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( class_exists( '\Elementor\Widget_Base' ) && ! class_exists( 'EMSLM_El_Widget_Pricing_Grid' ) ) {

    class EMSLM_El_Widget_Pricing_Grid extends \Elementor\Widget_Base {
        public function get_name() { return 'emslm_pricing_grid'; }
        public function get_title() { return 'جدول ۵ پله فروش اپیک'; }
        public function get_icon() { return 'eicon-price-table'; }
        public function get_categories() { return array( 'emslm-epic' ); }

        protected function register_controls() {
            $this->start_controls_section( 'sec_content', array( 'label' => 'تنظیمات جدول پله‌ها' ) );
            $this->add_control( 'columns', array(
                'label'   => 'تعداد ستون‌ها',
                'type'    => \Elementor\Controls_Manager::SELECT,
                'default' => '3',
                'options' => array( '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵' ),
            ) );
            $this->add_control( 'show_hardware', array( 'label' => 'نمایش سرور پیشنهادی', 'type' => \Elementor\Controls_Manager::SWITCHER, 'default' => 'yes' ) );
            $this->add_control( 'show_sla', array( 'label' => 'نمایش سطح پشتیبانی', 'type' => \Elementor\Controls_Manager::SWITCHER, 'default' => 'yes' ) );
            $this->add_control( 'show_version', array( 'label' => 'نمایش شماره نسخه', 'type' => \Elementor\Controls_Manager::SWITCHER, 'default' => 'yes' ) );
            $this->add_control( 'cta_override', array( 'label' => 'متن دلخواه دکمه خرید (اختیاری)', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => '' ) );
            $this->end_controls_section();

            $this->start_controls_section( 'sec_style', array( 'label' => 'استایل و رنگ‌بندی', 'tab' => \Elementor\Controls_Manager::TAB_STYLE ) );
            $this->add_control( 'button_bg', array( 'label' => 'رنگ اختصاصی دکمه خرید', 'type' => \Elementor\Controls_Manager::COLOR, 'default' => '' ) );
            $this->end_controls_section();
        }

        protected function render() {
            $s = $this->get_settings_for_display();
            echo EMSLM_Elementor::render_pricing_grid_html( array(
                'columns'       => (int) $s['columns'],
                'show_hardware' => $s['show_hardware'] === 'yes',
                'show_sla'      => $s['show_sla'] === 'yes',
                'show_version'  => $s['show_version'] === 'yes',
                'cta_override'  => $s['cta_override'],
                'button_bg'     => $s['button_bg'],
            ) );
        }
    }

    class EMSLM_El_Widget_Addons_Grid extends \Elementor\Widget_Base {
        public function get_name() { return 'emslm_addons_grid'; }
        public function get_title() { return 'ویترین ۵ ماژول افزایشی اپیک'; }
        public function get_icon() { return 'eicon-apps'; }
        public function get_categories() { return array( 'emslm-epic' ); }

        protected function register_controls() {
            $this->start_controls_section( 'sec_content', array( 'label' => 'تنظیمات ویترین ماژول‌ها' ) );
            $this->add_control( 'columns', array(
                'label'   => 'تعداد ستون‌ها',
                'type'    => \Elementor\Controls_Manager::SELECT,
                'default' => '3',
                'options' => array( '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴' ),
            ) );
            $this->end_controls_section();
        }

        protected function render() {
            $s = $this->get_settings_for_display();
            echo EMSLM_Elementor::render_addons_grid_html( array( 'columns' => (int) $s['columns'] ) );
        }
    }

    class EMSLM_El_Widget_Product_Specs extends \Elementor\Widget_Base {
        public function get_name() { return 'emslm_product_specs'; }
        public function get_title() { return 'مشخصات تخصصی محصول اپیک'; }
        public function get_icon() { return 'eicon-product-info'; }
        public function get_categories() { return array( 'emslm-epic' ); }

        protected function register_controls() {
            $this->start_controls_section( 'sec_content', array( 'label' => 'تنظیمات کارت مشخصات' ) );
            $this->add_control( 'show_changelog', array( 'label' => 'نمایش خلاصه تغییرات نسخه', 'type' => \Elementor\Controls_Manager::SWITCHER, 'default' => 'yes' ) );
            $this->add_control( 'accent_override', array( 'label' => 'رنگ شاخص اختصاصی (اختیاری)', 'type' => \Elementor\Controls_Manager::COLOR, 'default' => '' ) );
            $this->end_controls_section();
        }

        protected function render() {
            if ( ! defined( 'EMSLM_ELEMENTOR_RENDERED_SPECS' ) ) {
                define( 'EMSLM_ELEMENTOR_RENDERED_SPECS', true );
            }
            $s = $this->get_settings_for_display();
            echo EMSLM_Elementor::render_product_specs_html( get_the_ID(), array(
                'show_changelog'  => $s['show_changelog'] === 'yes',
                'accent_override' => $s['accent_override'],
            ) );
        }
    }

    /* ---------------------------------------------------------------------
     * v4.1.0 Rennsport Single License Product Modular Widgets
     * ------------------------------------------------------------------- */

    class EMSLM_El_Widget_Product_Hero_Buy extends \Elementor\Widget_Base {
        public function get_name() { return 'emslm_product_hero_buy'; }
        public function get_title() { return 'هیرو و کارت خرید زنده اپیک (Rennsport)'; }
        public function get_icon() { return 'eicon-single-product'; }
        public function get_categories() { return array( 'emslm-epic' ); }

        protected function register_controls() {
            $this->start_controls_section( 'sec_content', array( 'label' => 'سفارشی‌سازی هیرو محصول' ) );
            $this->add_control( 'eyebrow_override', array( 'label' => 'برچسب بالای عنوان (اختیاری)', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => '' ) );
            $this->add_control( 'headline_override', array( 'label' => 'تیتر اصلی اختصاصی (اختیاری)', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => '' ) );
            $this->add_control( 'subheadline_override', array( 'label' => 'زیرعنوان اختصاصی (اختیاری)', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => '' ) );
            $this->add_control( 'cta_override', array( 'label' => 'متن دکمه افزودن به سبد (اختیاری)', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => '' ) );
            $this->end_controls_section();
        }

        protected function render() {
            $s = $this->get_settings_for_display();
            echo EMSLM_Templates::render_product_hero_buy_html( get_the_ID(), array(
                'eyebrow_override'     => $s['eyebrow_override'],
                'headline_override'    => $s['headline_override'],
                'subheadline_override' => $s['subheadline_override'],
                'cta_override'         => $s['cta_override'],
            ) );
        }
    }

    class EMSLM_El_Widget_Editorial_Statement extends \Elementor\Widget_Base {
        public function get_name() { return 'emslm_editorial_statement'; }
        public function get_title() { return 'بیانیه ادیتوریال محصول اپیک'; }
        public function get_icon() { return 'eicon-blockquote'; }
        public function get_categories() { return array( 'emslm-epic' ); }

        protected function register_controls() {
            $this->start_controls_section( 'sec_content', array( 'label' => 'محتوای بیانیه' ) );
            $this->add_control( 'quote_override', array( 'label' => 'جمله کلیدی اختصاصی (اختیاری)', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => '' ) );
            $this->add_control( 'story_override', array( 'label' => 'توضیح تکمیلی اختصاصی (اختیاری)', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => '' ) );
            $this->end_controls_section();
        }

        protected function render() {
            $s = $this->get_settings_for_display();
            echo EMSLM_Templates::render_editorial_statement_html( get_the_ID(), array(
                'quote_override' => $s['quote_override'],
                'story_override' => $s['story_override'],
            ) );
        }
    }

    class EMSLM_El_Widget_Radial_Benefits extends \Elementor\Widget_Base {
        public function get_name() { return 'emslm_radial_benefits'; }
        public function get_title() { return 'اینفوگرافیک دایره‌ای ۴ مزیت اپیک'; }
        public function get_icon() { return 'eicon-circle-o'; }
        public function get_categories() { return array( 'emslm-epic' ); }

        protected function register_controls() {
            $this->start_controls_section( 'sec_content', array( 'label' => 'تنظیمات اینفوگرافیک' ) );
            $this->add_control( 'mode', array(
                'label'   => 'حالت نمایش داده',
                'type'    => \Elementor\Controls_Manager::SELECT,
                'default' => 'product',
                'options' => array(
                    'product'   => 'خودکار بر اساس محصول جاری',
                    'executive' => 'بازگشت سرمایه مدیرعامل (برگه معرفی)',
                ),
            ) );
            $this->add_control( 'heading', array( 'label' => 'عنوان بخش (اختیاری)', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => '' ) );
            $this->add_control( 'subheading', array( 'label' => 'زیرعنوان بخش (اختیاری)', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => '' ) );
            $this->end_controls_section();
        }

        protected function render() {
            $s = $this->get_settings_for_display();
            echo EMSLM_Templates::render_radial_benefits_html( array(
                'mode'       => $s['mode'],
                'post_id'    => get_the_ID(),
                'heading'    => $s['heading'],
                'subheading' => $s['subheading'],
            ) );
        }
    }

    class EMSLM_El_Widget_Technical_Schematic extends \Elementor\Widget_Base {
        public function get_name() { return 'emslm_technical_schematic'; }
        public function get_title() { return 'شماتیک تعاملی معماری فنی اپیک (SVG)'; }
        public function get_icon() { return 'eicon-sitemap'; }
        public function get_categories() { return array( 'emslm-epic' ); }

        protected function register_controls() {
            $this->start_controls_section( 'sec_content', array( 'label' => 'تنظیمات شماتیک معماری' ) );
            $this->add_control( 'mode', array(
                'label'   => 'حالت نمایش لایه‌ها',
                'type'    => \Elementor\Controls_Manager::SELECT,
                'default' => 'product',
                'options' => array(
                    'product'   => 'لایه‌های فعال محصول جاری',
                    'executive' => 'معماری جامع کل سامانه',
                ),
            ) );
            $this->end_controls_section();
        }

        protected function render() {
            $s = $this->get_settings_for_display();
            echo EMSLM_Templates::render_technical_schematic_html( array(
                'mode'    => $s['mode'],
                'post_id' => get_the_ID(),
            ) );
        }
    }

    class EMSLM_El_Widget_Addon_Bundle extends \Elementor\Widget_Base {
        public function get_name() { return 'emslm_addon_bundle'; }
        public function get_title() { return 'انتخابگر هوشمند ماژول‌های همراه (AJAX)'; }
        public function get_icon() { return 'eicon-cart-solid'; }
        public function get_categories() { return array( 'emslm-epic' ); }

        protected function render() {
            echo EMSLM_Templates::render_addon_bundle_html( get_the_ID() );
        }
    }

    class EMSLM_El_Widget_Product_FAQ extends \Elementor\Widget_Base {
        public function get_name() { return 'emslm_product_faq'; }
        public function get_title() { return 'پرسش و پاسخ هوشمند محصول + Schema'; }
        public function get_icon() { return 'eicon-help-o'; }
        public function get_categories() { return array( 'emslm-epic' ); }

        protected function register_controls() {
            $this->start_controls_section( 'sec_content', array( 'label' => 'تنظیمات FAQ و سئو' ) );
            $this->add_control( 'show_schema', array(
                'label'   => 'خروجی خودکار FAQPage JSON-LD برای سئو گوگل',
                'type'    => \Elementor\Controls_Manager::SWITCHER,
                'default' => 'yes',
            ) );
            $this->end_controls_section();
        }

        protected function render() {
            $s = $this->get_settings_for_display();
            echo EMSLM_Templates::render_product_faq_html( get_the_ID(), array(
                'show_schema' => $s['show_schema'] === 'yes',
            ) );
        }
    }

    class EMSLM_El_Widget_Sticky_Buy_Bar extends \Elementor\Widget_Base {
        public function get_name() { return 'emslm_sticky_buy_bar'; }
        public function get_title() { return 'نوار خرید شناور و مشاوره سریع اپیک'; }
        public function get_icon() { return 'eicon-call-to-action'; }
        public function get_categories() { return array( 'emslm-epic' ); }

        protected function render() {
            echo EMSLM_Templates::render_sticky_buy_bar_html( get_the_ID() );
        }
    }

    /* ---------------------------------------------------------------------
     * v4.1.0 Executive CEO Showcase Landing Page Widgets
     * ------------------------------------------------------------------- */

    class EMSLM_El_Widget_Executive_Hero extends \Elementor\Widget_Base {
        public function get_name() { return 'emslm_executive_hero'; }
        public function get_title() { return 'هیرو معرفی ویژه مدیران عامل (CEO)'; }
        public function get_icon() { return 'eicon-banner'; }
        public function get_categories() { return array( 'emslm-epic' ); }

        protected function register_controls() {
            $this->start_controls_section( 'sec_content', array( 'label' => 'سفارشی‌سازی هیرو مدیرعامل' ) );
            $this->add_control( 'eyebrow_override', array( 'label' => 'برچسب بالا (اختیاری)', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => '' ) );
            $this->add_control( 'headline_override', array( 'label' => 'تیتر اصلی (اختیاری)', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => '' ) );
            $this->add_control( 'subheadline_override', array( 'label' => 'زیرعنوان (اختیاری)', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => '' ) );
            $this->end_controls_section();
        }

        protected function render() {
            $s = $this->get_settings_for_display();
            echo EMSLM_Templates::render_executive_hero_html( array(
                'post_id'              => get_the_ID(),
                'eyebrow_override'     => $s['eyebrow_override'],
                'headline_override'    => $s['headline_override'],
                'subheadline_override' => $s['subheadline_override'],
            ) );
        }
    }

    class EMSLM_El_Widget_Smart_Recommender extends \Elementor\Widget_Base {
        public function get_name() { return 'emslm_smart_recommender'; }
        public function get_title() { return 'پیشنهادگر هوشمند پله فروش بر اساس پرسنل'; }
        public function get_icon() { return 'eicon-slider-push'; }
        public function get_categories() { return array( 'emslm-epic' ); }

        protected function render() {
            echo EMSLM_Templates::render_smart_recommender_html();
        }
    }

    class EMSLM_El_Widget_Timeline_Changelog extends \Elementor\Widget_Base {
        public function get_name() { return 'emslm_timeline_changelog'; }
        public function get_title() { return 'تایم‌لاین استقرار ۴ روزه و تغییرات نسخه'; }
        public function get_icon() { return 'eicon-time-line'; }
        public function get_categories() { return array( 'emslm-epic' ); }

        protected function render() {
            echo EMSLM_Templates::render_timeline_changelog_html();
        }
    }

    class EMSLM_El_Widget_Demo_Consult_Hub extends \Elementor\Widget_Base {
        public function get_name() { return 'emslm_demo_consult_hub'; }
        public function get_title() { return 'فرم درخواست دمو، واتساپ و مشاوره اپیک'; }
        public function get_icon() { return 'eicon-form-horizontal'; }
        public function get_categories() { return array( 'emslm-epic' ); }

        protected function register_controls() {
            $this->start_controls_section( 'sec_content', array( 'label' => 'تنظیمات فرم مشاوره' ) );
            $this->add_control( 'interest_slug', array( 'label' => 'شناسه پله/ماژول مرتبط (اختیاری)', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => '' ) );
            $this->end_controls_section();
        }

        protected function render() {
            $s = $this->get_settings_for_display();
            echo EMSLM_Templates::render_demo_consult_hub_html( array(
                'interest_slug' => $s['interest_slug'],
            ) );
        }
    }
}

if ( class_exists( '\Elementor\Core\DynamicTags\Tag' ) && ! class_exists( 'EMSLM_El_Dynamic_Field_Tag' ) ) {

    class EMSLM_El_Dynamic_Field_Tag extends \Elementor\Core\DynamicTags\Tag {
        public function get_name() { return 'emslm-dynamic-field'; }
        public function get_title() { return 'فیلد تخصصی محصول اپیک'; }
        public function get_group() { return 'emslm-dynamic'; }
        public function get_categories() { return array( \Elementor\Modules\DynamicTags\Module::TEXT_CATEGORY ); }

        protected function register_controls() {
            $this->add_control( 'field_key', array(
                'label'   => 'انتخاب فیلد تخصصی',
                'type'    => \Elementor\Controls_Manager::SELECT,
                'default' => 'max_users',
                'options' => array(
                    'version'           => 'نسخه سامانه (vX.Y.Z)',
                    'max_users'         => 'سقف کاربران مجاز',
                    'subtitle'          => 'زیرعنوان فروش ساده',
                    'badge_text'        => 'برچسب ویژه (Badge)',
                    'hero_eyebrow'      => 'برچسب بالای هیرو (Eyebrow)',
                    'hero_headline'     => 'تیتر اصلی هیرو (Rennsport)',
                    'hero_subheadline'  => 'زیرتیتر هیرو',
                    'en_tagline'        => 'شعار فنی انگلیسی روی بنر',
                    'editorial_quote'   => 'جمله کلیدی ادیتوریال',
                    'editorial_story'   => 'توضیح ارزش تجاری ادیتوریال',
                    'schematic_title'   => 'عنوان شماتیک معماری',
                    'schematic_caption' => 'توضیح شماتیک معماری',
                    'target_audience'   => 'مناسب برای چه سازمان‌هایی',
                    'hardware_summary'  => 'سرور پیشنهادی',
                    'support_sla'       => 'سطح پشتیبانی و گارانتی',
                    'delivery_summary'  => 'اقلام تحویلی پس از خرید',
                    'changelog_summary' => 'تغییرات نسخه به زبان ساده',
                    'max_transfers'     => 'سقف انتقال سخت‌افزار',
                    'cta_label'         => 'متن دکمه خرید',
                ),
            ) );
        }

        public function render() {
            $key = $this->get_settings( 'field_key' );
            $d   = EMSLM_Catalog::get_item_data( get_the_ID() );
            if ( ! $d || ! isset( $d[ $key ] ) ) {
                return;
            }
            $val = (string) $d[ $key ];
            if ( $key === 'max_users' ) {
                $val = EMSLM_Calendar::fa_digits( number_format( (int) $val ) ) . ' کاربر';
            } elseif ( $key === 'version' ) {
                $val = 'v' . $val;
            }
            echo esc_html( $val );
        }
    }
}
