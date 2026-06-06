<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Single full-page output buffer. Modules register transforms on the
 * 'pls_html_pipeline' filter (by priority); each runs inside try/catch (fail-open).
 *
 * Rollback: define('PLS_USE_LEGACY_BUFFER', true) in wp-config to keep old per-module buffers.
 * Safe mode: ?pls_safe_mode=1 skips the entire pipeline.
 */
class PLS_Html_Pipeline {

    public function __construct() {
        if ( defined( 'PLS_USE_LEGACY_BUFFER' ) && PLS_USE_LEGACY_BUFFER ) {
            return;
        }
        if ( $this->is_safe_mode() ) {
            return;
        }
        add_action( 'template_redirect', array( $this, 'start' ), 0 );
    }

    private function is_safe_mode() {
        return isset( $_GET['pls_safe_mode'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['pls_safe_mode'] ) );
    }

    public function start() {
        if ( is_admin() || is_feed() || is_embed() ) {
            return;
        }
        // REST/AJAX/cron are not template_redirect contexts, but guard anyway.
        if ( ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || wp_doing_ajax() ) {
            return;
        }
        ob_start( array( $this, 'process' ) );
    }

    public function process( $html ) {
        if ( '' === trim( (string) $html ) ) {
            return $html;
        }
        return apply_filters( 'pls_html_pipeline', $html );
    }

    /**
     * Helper for modules: register a transform with try/catch fail-open.
     *
     * @param callable $callback function( string $html ): string
     * @param int      $priority
     */
    public static function add_transform( $callback, $priority = 10 ) {
        add_filter( 'pls_html_pipeline', function( $html ) use ( $callback ) {
            try {
                $out = call_user_func( $callback, $html );
                return is_string( $out ) ? $out : $html;
            } catch ( \Throwable $e ) {
                if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
                    error_log( '[PLS Pipeline] transform error: ' . $e->getMessage() );
                }
                return $html;
            }
        }, $priority );
    }
}
