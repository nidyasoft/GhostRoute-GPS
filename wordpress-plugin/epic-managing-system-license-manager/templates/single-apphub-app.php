<?php
/**
 * Dedicated WooCommerce Single Product Template for `apphub_app` Product Type.
 * Completely independent from theme WooCommerce single-product layouts while inheriting
 * site header/footer (`get_header('shop')` / `get_footer('shop')`) and theme typography.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header( 'shop' );

while ( have_posts() ) :
    the_post();
    if ( function_exists( 'wc_print_notices' ) ) {
        echo '<div class="apphub-s-notices-wrap">';
        wc_print_notices();
        echo '</div>';
    }
    EMSLM_AppHub_Showcase::render_single_app_product_page( get_the_ID() );
endwhile;

get_footer( 'shop' );
