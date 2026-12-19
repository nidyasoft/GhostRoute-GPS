<?php
/**
 * Bootstrap Loader for the isolated EMSLM AppHub subsystem.
 * Safely initializes all AppHub modules without altering Epic Managing System core behavior.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$apphub_dir = __DIR__ . '/';

require_once $apphub_dir . 'class-emslm-apphub-db.php';
require_once $apphub_dir . 'class-emslm-apphub-crypto.php';
require_once $apphub_dir . 'class-emslm-apphub-manifest.php';
require_once $apphub_dir . 'class-emslm-apphub-stores.php';
require_once $apphub_dir . 'class-emslm-apphub-engine.php';
require_once $apphub_dir . 'class-emslm-apphub-rest.php';
require_once $apphub_dir . 'class-emslm-apphub-wc-product.php';
require_once $apphub_dir . 'class-emslm-apphub-wc.php';
require_once $apphub_dir . 'class-emslm-apphub-product-package.php';
require_once $apphub_dir . 'class-emslm-apphub-showcase.php';
require_once $apphub_dir . 'class-emslm-apphub-elementor.php';
require_once $apphub_dir . 'class-emslm-apphub-backup.php';
require_once $apphub_dir . 'class-emslm-apphub-migration.php';
require_once $apphub_dir . 'class-emslm-apphub-admin-views.php';
require_once $apphub_dir . 'class-emslm-apphub-admin.php';

class EMSLM_AppHub_Loader {

    public static function boot() {
        add_action( 'init', array( 'EMSLM_AppHub_DB', 'maybe_install' ), 5 );
        EMSLM_AppHub_Rest::init();
        EMSLM_AppHub_WC::init();
        EMSLM_AppHub_Showcase::init();
        EMSLM_AppHub_Elementor::init();
        EMSLM_AppHub_Admin::init();
    }
}
