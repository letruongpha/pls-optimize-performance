<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PLS_Module_Woo {

    private $options;

    public function __construct() {
        $this->options = get_option( 'pls_opt_settings' );

        if ( ! empty( $this->options['disable_cart_fragments'] ) ) {
            add_action( 'wp_enqueue_scripts', [ $this, 'disable_cart_fragments' ], 99 );
        }

        if ( ! empty( $this->options['disable_woo_widgets'] ) ) {
            add_action( 'widgets_init', [ $this, 'disable_woo_widgets' ], 99 );
        }
    }

    public function disable_cart_fragments() {
        if ( function_exists( 'is_woocommerce' ) ) {
            wp_dequeue_script( 'wc-cart-fragments' );
        }
    }

    public function disable_woo_widgets() {
        if ( class_exists( 'WC_Widget_Products' ) ) {
            unregister_widget( 'WC_Widget_Products' );
            unregister_widget( 'WC_Widget_Product_Categories' );
            unregister_widget( 'WC_Widget_Product_Tag_Cloud' );
            unregister_widget( 'WC_Widget_Cart' );
            unregister_widget( 'WC_Widget_Layered_Nav' );
            unregister_widget( 'WC_Widget_Layered_Nav_Filters' );
            unregister_widget( 'WC_Widget_Price_Filter' );
            unregister_widget( 'WC_Widget_Product_Search' );
            unregister_widget( 'WC_Widget_Recently_Viewed' );
            unregister_widget( 'WC_Widget_Recent_Reviews' );
            unregister_widget( 'WC_Widget_Top_Rated_Products' );
            unregister_widget( 'WC_Widget_Rating_Filter' );
        }
    }
}
