<?php
/**
 * Plugin Name: Epic Managing System License Manager
 * Plugin URI:  https://yektap.ir/
 * Description: زیرساخت تخصصی و مستقل مدیریت لایسنس سازمانی (Ed25519)، توکن پیش‌نصب، ماژول‌های افزایشی، امضای آفلاین (.lic)، کاتالوگ محصولات تخصصی ووکامرس + المنتور پرو، مرکز انتشار و بکاپ رمزنگاری‌شده AES-256-GCM با سازگاری کامل با فایروال All-In-One Security (AIOS).
 * Version:     5.3.2
 * Author:      Yektap / Epic Managing System Engineering
 * Author URI:  https://yektap.ir/
 * Text Domain: emslm
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * WC requires at least: 7.0
 * WC tested up to: 9.8
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! defined( 'EMSLM_VERSION' ) ) {
    define( 'EMSLM_VERSION', '5.3.2' );
}
if ( ! defined( 'EMSLM_DB_VERSION' ) ) {
    define( 'EMSLM_DB_VERSION', '5.3.2' );
}
if ( ! defined( 'EMSLM_CATALOG_SYNC_REV' ) ) {
    define( 'EMSLM_CATALOG_SYNC_REV', '5.2.0-sayad-epic-r2' );
}
if ( ! defined( 'EMSLM_PRODUCT_SLUG' ) ) {
    define( 'EMSLM_PRODUCT_SLUG', 'epic-managing-system' );
}
if ( ! defined( 'EMSLM_PLUGIN_FILE' ) ) {
    define( 'EMSLM_PLUGIN_FILE', __FILE__ );
}
if ( ! defined( 'EMSLM_PLUGIN_DIR' ) ) {
    define( 'EMSLM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
}
if ( ! defined( 'EMSLM_PLUGIN_URL' ) ) {
    define( 'EMSLM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
}
if ( ! defined( 'EMSLM_DEFAULT_PUBKEY_HEX' ) ) {
    define( 'EMSLM_DEFAULT_PUBKEY_HEX', 'c8c62e595295f30e2f5466cdc577708d78ebc1ae80c908cfbb8ab4623713d38b' );
}

require_once EMSLM_PLUGIN_DIR . 'includes/class-emslm-manifest.php';
require_once EMSLM_PLUGIN_DIR . 'includes/class-emslm-calendar.php';
require_once EMSLM_PLUGIN_DIR . 'includes/class-emslm-crypto.php';
require_once EMSLM_PLUGIN_DIR . 'includes/class-emslm-db.php';
require_once EMSLM_PLUGIN_DIR . 'includes/class-emslm-aios-compat.php';
require_once EMSLM_PLUGIN_DIR . 'includes/class-emslm-backup.php';
require_once EMSLM_PLUGIN_DIR . 'includes/class-emslm-xlsx.php';
require_once EMSLM_PLUGIN_DIR . 'includes/class-emslm-enterprise.php';
require_once EMSLM_PLUGIN_DIR . 'includes/class-emslm-showcase-data.php';
require_once EMSLM_PLUGIN_DIR . 'includes/class-emslm-catalog.php';
require_once EMSLM_PLUGIN_DIR . 'includes/class-emslm-woocommerce.php';
require_once EMSLM_PLUGIN_DIR . 'includes/class-emslm-elementor.php';
require_once EMSLM_PLUGIN_DIR . 'includes/class-emslm-templates.php';
require_once EMSLM_PLUGIN_DIR . 'includes/class-emslm-smartconnect.php';
require_once EMSLM_PLUGIN_DIR . 'includes/class-emslm-smartconnect-proxy.php';
require_once EMSLM_PLUGIN_DIR . 'includes/class-emslm-smartconnect-ui.php';
require_once EMSLM_PLUGIN_DIR . 'includes/class-emslm-growth.php';
require_once EMSLM_PLUGIN_DIR . 'includes/class-emslm-admin.php';
if ( file_exists( EMSLM_PLUGIN_DIR . 'includes/apphub/class-emslm-apphub-loader.php' ) ) {
    require_once EMSLM_PLUGIN_DIR . 'includes/apphub/class-emslm-apphub-loader.php';
}

/**
 * Declare WooCommerce High-Performance Order Storage (HPOS) compatibility.
 */
add_action( 'before_woocommerce_init', function () {
    if ( class_exists( '\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil' ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
    }
} );

/**
 * Plugin Activation:
 *  - Creates additive wp_emslm_* tables (never touches wp_elm_* or drops data).
 *  - Seeds default release payload and Ed25519 key placeholder/auto-import check.
 *  - Installs AIOS-safe MU-Plugin bridge.
 *  - Schedules automatic DB backup cron.
 *  - Provisions specialized catalog & WooCommerce products on first install (non-destructive).
 */
register_activation_hook( __FILE__, function () {
    EMSLM_DB::install_or_upgrade( true );
    EMSLM_AIOS_Compat::ensure_mu_bridge();
    EMSLM_Backup::ensure_cron_scheduled();
    EMSLM_Catalog::register_post_type();
    if ( ! get_option( 'emslm_catalog_provisioned_v1', false ) ) {
        // Defer product & CPT provisioning to `init` (priority 99) when $wp_rewrite & WooCommerce taxonomies are ready.
        update_option( 'emslm_pending_catalog_sync', '1', false );
    }
    update_option( 'emslm_installed_version', EMSLM_VERSION );
    EMSLM_WooCommerce::add_my_account_endpoint();
    flush_rewrite_rules();
} );

/**
 * Plugin Deactivation:
 *  - Strictly preserves all wp_emslm_* tables, keys, licenses, and products (Zero-Data-Loss).
 *  - Clears only scheduled cron hook to avoid orphaned events.
 */
register_deactivation_hook( __FILE__, function () {
    wp_clear_scheduled_hook( EMSLM_Backup::CRON_HOOK );
    wp_clear_scheduled_hook( EMSLM_SmartConnect::CRON_HOOK );
    flush_rewrite_rules();
} );

/**
 * Boot plugin subsystems after plugins_loaded.
 */
add_action( 'plugins_loaded', function () {
    // Safe additive upgrade check on plugin file update (auto-snapshot before schema upgrade)
    $installed_db  = (string) get_option( 'emslm_db_version', '' );
    $installed_ver = (string) get_option( 'emslm_installed_version', '' );
    $catalog_rev   = (string) get_option( 'emslm_catalog_sync_rev', '' );
    if ( $installed_db !== EMSLM_DB_VERSION || $installed_ver !== EMSLM_VERSION ) {
        if ( ! empty( $installed_db ) ) {
            // Auto pre-upgrade safety backup before modifying schema
            EMSLM_Backup::create_backup( array(
                'label'        => 'auto-pre-upgrade-' . sanitize_file_name( $installed_ver ?: 'prev' ) . '-to-' . sanitize_file_name( EMSLM_VERSION ),
                'include_keys' => true,
                'encrypt'      => false,
                'trigger'      => 'auto_upgrade',
            ) );
        }
        EMSLM_DB::install_or_upgrade( false );
        EMSLM_AIOS_Compat::ensure_mu_bridge();
        // Defer product/CPT sync until `init` (priority 99) because $wp_rewrite is null during plugins_loaded.
        update_option( 'emslm_pending_catalog_sync', '1', false );
        update_option( 'emslm_installed_version', EMSLM_VERSION );
        update_option( 'emslm_catalog_sync_rev', EMSLM_CATALOG_SYNC_REV, false );
    } elseif ( $catalog_rev !== EMSLM_CATALOG_SYNC_REV ) {
        update_option( 'emslm_pending_catalog_sync', '1', false );
        update_option( 'emslm_catalog_sync_rev', EMSLM_CATALOG_SYNC_REV, false );
    }

    EMSLM_AIOS_Compat::init();
    EMSLM_Enterprise::init();
    EMSLM_Backup::init();
    EMSLM_Catalog::init();
    EMSLM_WooCommerce::init();
    EMSLM_Elementor::init();
    EMSLM_Templates::init();
    EMSLM_SmartConnect::init();
    EMSLM_SmartConnect_Proxy::init();
    EMSLM_SmartConnect_UI::init();
    EMSLM_Growth::init();
    EMSLM_Admin::init();
    if ( class_exists( 'EMSLM_AppHub_Loader' ) ) {
        EMSLM_AppHub_Loader::boot();
    }
}, 15 );
