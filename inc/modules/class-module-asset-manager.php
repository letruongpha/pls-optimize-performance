<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PLS_Module_Asset_Manager {

    use PLS_Guardrail_Aware;

    private $options;
    private $guardrail_exempt_handles = array();

    public function __construct() {
        $this->options = get_option( 'pls_opt_settings' );

        $guardrail = $this->get_guardrail_decision( 'asset_unload' );
        if ( 'deny' === $guardrail['decision'] ) {
            return;
        }

        if ( ! empty( $guardrail['adjustments']['exempt_handles'] ) && is_array( $guardrail['adjustments']['exempt_handles'] ) ) {
            $this->guardrail_exempt_handles = array_values(
                array_unique( array_map( 'sanitize_key', $guardrail['adjustments']['exempt_handles'] ) )
            );
        }

        if ( ! empty( $this->options['unload_cf7'] ) ) {
            add_action( 'wp_enqueue_scripts', [ $this, 'unload_cf7_scripts' ], 99 );
        }

        if ( ! empty( $this->options['unload_woo_scripts'] ) ) {
            add_action( 'wp_enqueue_scripts', [ $this, 'unload_woo_scripts' ], 99 );
        }

        if ( ! empty( $this->options['disable_gutenberg_css'] ) ) {
            add_action( 'wp_enqueue_scripts', [ $this, 'disable_gutenberg_css' ], 100 );
        }
    }

    private function should_exempt_handle( $handle ) {
        if ( empty( $this->guardrail_exempt_handles ) ) {
            return false;
        }

        foreach ( $this->guardrail_exempt_handles as $needle ) {
            if ( false !== strpos( sanitize_key( $handle ), $needle ) ) {
                return true;
            }
        }

        return false;
    }

    public function unload_cf7_scripts() {
        if ( $this->should_exempt_handle( 'contact-form-7' ) ) {
            return;
        }

        // Only load CF7 on pages with contact form
        // Check for shortcode existence in post content
        global $post;
        if ( ! is_a( $post, 'WP_Post' ) ) {
            return;
        }

        if ( ! has_shortcode( $post->post_content, 'contact-form-7' ) ) {
            wp_dequeue_script( 'contact-form-7' );
            wp_dequeue_style( 'contact-form-7' );
        }
    }

    public function unload_woo_scripts() {
        if ( ! class_exists( 'WooCommerce' ) ) {
            return;
        }

        if ( $this->should_exempt_handle( 'woocommerce' ) || $this->should_exempt_handle( 'wc-' ) ) {
            return;
        }

        // Keep scripts/styles on Woo specific pages
        if ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() ) {
            return;
        }

        // Keep Woo styles when mini-cart widgets/blocks are active to avoid header/cart UI breakage.
        if ( function_exists( 'is_active_widget' ) && is_active_widget( false, false, 'woocommerce_widget_cart', true ) ) {
            return;
        }

        if ( function_exists( 'has_block' ) && is_singular() ) {
            if ( has_block( 'woocommerce/mini-cart' ) || has_block( 'woocommerce/cart-link' ) ) {
                return;
            }
        }

        // Keep core Woo scripts for cross-theme compatibility on non-shop pages.
        // Only dequeue Woo frontend styles here.
        wp_dequeue_style( 'woocommerce-general' );
        wp_dequeue_style( 'woocommerce-layout' );
        wp_dequeue_style( 'woocommerce-smallscreen' );
    }

    public function disable_gutenberg_css() {
        if ( $this->should_exempt_handle( 'wp-block-library' ) || $this->should_exempt_handle( 'wc-block-style' ) ) {
            return;
        }

        wp_dequeue_style( 'wp-block-library' );
        wp_dequeue_style( 'wp-block-library-theme' );
        wp_dequeue_style( 'wc-block-style' ); // Woo Blocks
    }
}
