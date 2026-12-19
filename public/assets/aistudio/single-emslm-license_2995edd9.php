<?php
/**
 * Dedicated Full-Bleed Template exclusively for WooCommerce `emslm_license` products.
 *  - Preserves site header, footer, theme font & WooCommerce notices/hooks.
 *  - Renders the installed editable Elementor Template when Elementor is active,
 *    or falls back seamlessly to the independent built-in Rennsport showcase layout.
 *  - Never affects any regular WooCommerce product on the site.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header( 'shop' );

while ( have_posts() ) :
    the_post();
    $emslm_product_id = get_the_ID();
    ?>
    <main id="emslm-license-product-<?php echo (int) $emslm_product_id; ?>" <?php wc_product_class( 'emslm-editorial-page emslm-single-license-canvas', $emslm_product_id ); ?> dir="rtl">
        <?php if ( function_exists( 'wc_print_notices' ) ) : ?>
            <div class="emslm-wc-notices-wrap">
                <?php wc_print_notices(); ?>
            </div>
        <?php endif; ?>

        <?php
        echo EMSLM_Templates::render_single_license_product_page( $emslm_product_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        ?>
    </main>
    <?php
endwhile;

get_footer( 'shop' );
