<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PLS_Module_Critical_CSS {

    private $options;

    public function __construct() {
        $this->options = get_option( 'pls_opt_settings' );

        if ( ! empty( $this->options['critical_css'] ) ) {
            add_action( 'wp_head', array( $this, 'print_critical_css' ), 1 );
            add_action( 'wp_enqueue_scripts', array( $this, 'init_defer' ), 9999 );
        }
    }

    public function print_critical_css() {
        $css = isset( $this->options['custom_critical_css'] ) ? $this->options['custom_critical_css'] : '';

        // Auto-generate basic critical CSS if empty (Fallback)
        if ( empty( $css ) ) {
            $css = 'body{margin:0;padding:0;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}.site-header{padding:10px 0}img{max-width:100%;height:auto;display:block}';
        }

        echo '<style id="pls-critical-css">' . wp_strip_all_tags( $css ) . '</style>';
    }

    public function init_defer() {
        if ( is_admin() ) return;
        add_filter( 'style_loader_tag', array( $this, 'async_css_loader' ), 10, 4 );
    }

    public function async_css_loader( $html, $handle, $href, $media ) {
        if ( is_admin() ) {
            return $html;
        }

        // 1. Check User Defined List (Smart Mode)
        $async_list_raw = isset( $this->options['async_css_list'] ) ? $this->options['async_css_list'] : '';
        if ( ! empty( $async_list_raw ) ) {
            $async_handles = array_map( 'trim', explode( "\n", $async_list_raw ) );
            // If list is provided, ONLY async matches. Everything else is normal.
            if ( ! in_array( $handle, $async_handles ) ) {
                return $html;
            }
        } else {
            // 2. Default Mode (Async All except Critical) - Only runs if list is empty
            // List of handles to EXCLUDE from async (Critical ones)
            $exclude_handles = array( 'admin-bar', 'wp-block-library', 'global-styles', 'woocommerce-inline' );
            if ( in_array( $handle, $exclude_handles ) ) {
                return $html;
            }
        }

        // Only convert standard tags
        if ( strpos( $html, "rel='stylesheet'" ) === false && strpos( $html, 'rel="stylesheet"' ) === false ) {
            return $html;
        }

        // Replace media='all' or no media with media='print' onload='this.media="all"'
        // This is the standard pattern for async CSS loading
        $replaced = false;
        if ( strpos( $html, 'media=\'all\'' ) !== false ) {
            $html = str_replace( 'media=\'all\'', 'media=\'print\' onload="this.media=\'all\'"', $html );
            $replaced = true;
        } elseif ( strpos( $html, 'media="all"' ) !== false ) {
            $html = str_replace( 'media="all"', 'media="print" onload="this.media=\'all\'"', $html );
            $replaced = true;
        } elseif ( strpos( $html, 'media=' ) === false ) {
            // No media attribute, assume all
            $html = str_replace( '<link ', '<link media="print" onload="this.media=\'all\'" ', $html );
            $replaced = true;
        }

        if ( $replaced ) {
            $html .= '<noscript><link rel="stylesheet" href="' . esc_url($href) . '"></noscript>';
        }

        return $html;
    }
}
