<?php
/**
 * Custom WooCommerce Product Class: `emslm_license`
 * Loaded safely only when WooCommerce (`WC_Product_Simple`) is available.
 */

if ( ! defined( 'ABSPATH' ) || ! class_exists( 'WC_Product_Simple' ) ) {
    exit;
}

if ( ! class_exists( 'WC_Product_Emslm_License' ) ) {
    class WC_Product_Emslm_License extends WC_Product_Simple {
        public function get_type() {
            return 'emslm_license';
        }

        public function is_virtual() {
            return true;
        }

        public function is_purchasable() {
            return true;
        }
    }
}
