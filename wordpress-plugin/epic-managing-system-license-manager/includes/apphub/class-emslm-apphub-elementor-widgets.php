<?php
/**
 * Native Elementor Pro Widget & Dynamic Tag Classes for AppHub (`apphub_app`).
 * Declared at file top level (never nested inside another class/method) and
 * loaded lazily only when Elementor is active.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( class_exists( '\Elementor\Widget_Base' ) && ! class_exists( 'EMSLM_AppHub_El_Showcase' ) ) {

    class EMSLM_AppHub_El_Showcase extends \Elementor\Widget_Base {
        public function get_name() { return 'apphub_full_showcase'; }
        public function get_title() { return 'ویترین کامل محصول اپلیکیشن (AppHub)'; }
        public function get_icon() { return 'eicon-single-product'; }
        public function get_categories() { return array( 'apphub-epic' ); }

        protected function register_controls() {
            $this->start_controls_section( 'sec', array( 'label' => 'تنظیمات محصول AppHub' ) );
            $this->add_control( 'product_id', array(
                'label'   => 'شناسه محصول (خالی = محصول جاری)',
                'type'    => \Elementor\Controls_Manager::NUMBER,
                'default' => 0,
            ) );
            $this->end_controls_section();
        }

        protected function render() {
            $s = $this->get_settings_for_display();
            echo EMSLM_AppHub_Elementor::shortcode_showcase( array( 'product_id' => (int) ( $s['product_id'] ?? 0 ) ) );
        }
    }

    class EMSLM_AppHub_El_Plans_Selector extends \Elementor\Widget_Base {
        public function get_name() { return 'apphub_plans_selector'; }
        public function get_title() { return 'انتخابگر متغیر پلن‌ها و خرید AppHub'; }
        public function get_icon() { return 'eicon-price-table'; }
        public function get_categories() { return array( 'apphub-epic' ); }

        protected function register_controls() {
            $this->start_controls_section( 'sec', array( 'label' => 'تنظیمات انتخابگر پلن' ) );
            $this->add_control( 'product_id', array( 'label' => 'شناسه محصول (۰ = جاری)', 'type' => \Elementor\Controls_Manager::NUMBER, 'default' => 0 ) );
            $this->end_controls_section();
        }

        protected function render() {
            $s = $this->get_settings_for_display();
            echo EMSLM_AppHub_Elementor::render_plans_selector_html( (int) ( $s['product_id'] ?? 0 ) );
        }
    }

    class EMSLM_AppHub_El_Specs_Card extends \Elementor\Widget_Base {
        public function get_name() { return 'apphub_specs_card'; }
        public function get_title() { return 'کارت امکانات رایگان/پرو و مشخصات تخصصی AppHub'; }
        public function get_icon() { return 'eicon-product-info'; }
        public function get_categories() { return array( 'apphub-epic' ); }

        protected function register_controls() {
            $this->start_controls_section( 'sec', array( 'label' => 'تنظیمات کارت مشخصات' ) );
            $this->add_control( 'product_id', array( 'label' => 'شناسه محصول (۰ = جاری)', 'type' => \Elementor\Controls_Manager::NUMBER, 'default' => 0 ) );
            $this->end_controls_section();
        }

        protected function render() {
            $s = $this->get_settings_for_display();
            echo EMSLM_AppHub_Elementor::render_specs_card_html( (int) ( $s['product_id'] ?? 0 ) );
        }
    }

    class EMSLM_AppHub_El_Channels extends \Elementor\Widget_Base {
        public function get_name() { return 'apphub_channels_compare'; }
        public function get_title() { return 'مقایسه کانال توزیع مستقیم و کافه‌بازار'; }
        public function get_icon() { return 'eicon-tabs'; }
        public function get_categories() { return array( 'apphub-epic' ); }

        protected function register_controls() {
            $this->start_controls_section( 'sec', array( 'label' => 'تنظیمات کانال‌ها' ) );
            $this->add_control( 'product_id', array( 'label' => 'شناسه محصول (۰ = جاری)', 'type' => \Elementor\Controls_Manager::NUMBER, 'default' => 0 ) );
            $this->end_controls_section();
        }

        protected function render() {
            $s   = $this->get_settings_for_display();
            $pid = EMSLM_AppHub_Elementor::resolve_product_id( (int) ( $s['product_id'] ?? 0 ) );
            if ( $pid > 0 ) {
                echo EMSLM_AppHub_Showcase::render_channels_section_only( $pid );
            }
        }
    }

    class EMSLM_AppHub_El_Privacy_Notice extends \Elementor\Widget_Base {
        public function get_name() { return 'apphub_privacy_notice'; }
        public function get_title() { return 'سیاست حریم خصوصی دوزبانه Epic Ghost GPS'; }
        public function get_icon() { return 'eicon-lock-user'; }
        public function get_categories() { return array( 'apphub-epic' ); }

        protected function render() {
            echo EMSLM_AppHub_Showcase::render_ghost_privacy_body_html();
        }
    }
}

if ( class_exists( '\Elementor\Core\DynamicTags\Tag' ) && ! class_exists( 'EMSLM_AppHub_El_Dynamic_Field_Tag' ) ) {

    class EMSLM_AppHub_El_Dynamic_Field_Tag extends \Elementor\Core\DynamicTags\Tag {
        public function get_name() { return 'apphub-dynamic-field'; }
        public function get_title() { return 'فیلد تخصصی اپلیکیشن (AppHub)'; }
        public function get_group() { return 'apphub-dynamic'; }
        public function get_categories() {
            return array(
                \Elementor\Modules\DynamicTags\Module::TEXT_CATEGORY,
                \Elementor\Modules\DynamicTags\Module::URL_CATEGORY,
            );
        }

        protected function register_controls() {
            $this->add_control( 'field_key', array(
                'label'   => 'انتخاب فیلد AppHub',
                'type'    => \Elementor\Controls_Manager::SELECT,
                'default' => 'headline',
                'options' => array(
                    'persian_name'      => 'نام فارسی اپلیکیشن',
                    'english_name'      => 'نام انگلیسی اپلیکیشن',
                    'short_desc_fa'     => 'توضیح کوتاه فارسی',
                    'short_desc_en'     => 'توضیح کوتاه انگلیسی',
                    'headline'          => 'تیتر اصلی ویترین',
                    'subtitle'          => 'زیرتیتر توضیحی',
                    'badge_text'        => 'نشان / برچسب ویژه',
                    'version'           => 'نسخه اپلیکیشن',
                    'min_android'       => 'حداقل نسخه اندروید',
                    'package_name'      => 'شناسه بسته (Package Name)',
                    'target_audience'   => 'مناسب برای (مخاطب هدف)',
                    'hardware_summary'  => 'نیازمندی سخت‌افزاری / سیستمی',
                    'support_sla'       => 'پشتیبانی و به‌روزرسانی',
                    'delivery_summary'  => 'خلاصه تحویل لایسنس',
                    'changelog_summary' => 'تازه‌های نسخه',
                    'cta_label'         => 'متن دکمه خرید',
                    'apk_url'           => 'لینک مستقیم APK',
                    'bazaar_url'        => 'لینک کافه‌بازار',
                    'privacy_url'       => 'لینک سیاست حریم خصوصی',
                    'icon_url'          => 'لینک آیکون اپلیکیشن',
                    'quote_text'        => 'نقل‌قول برجسته',
                    'story_title'       => 'عنوان روایت محصول',
                    'story_body'        => 'متن روایت محصول',
                ),
            ) );
        }

        public function render() {
            $key = (string) $this->get_settings( 'field_key' );
            $val = EMSLM_AppHub_Elementor::get_field_value( $key, 0 );
            if ( $val !== '' ) {
                echo esc_html( $val );
            }
        }
    }
}
