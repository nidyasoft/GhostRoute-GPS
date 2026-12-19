<?php
/**
 * Custom WooCommerce Variable Product Class: `apphub_app`
 * Independent from EMSLM Core `emslm_license` (`EMSLM_Catalog::PRODUCT_TYPE`).
 * Safely loaded only when WooCommerce (`WC_Product_Variable`) is available.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( class_exists( 'WC_Product_Variable' ) && ! class_exists( 'WC_Product_AppHub_App' ) ) {
    class WC_Product_AppHub_App extends WC_Product_Variable {
        public function get_type() {
            return 'apphub_app';
        }

        public function is_virtual() {
            return true;
        }

        public function is_purchasable() {
            return true;
        }
    }
}
