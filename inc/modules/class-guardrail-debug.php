<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PLS_Guardrail_Debug {

    public static function log( $feature, $decision, $reason, $context = array(), $adjustments = array(), $options = array() ) {
        if ( empty( $options ) || ! is_array( $options ) ) {
            $options = get_option( 'pls_opt_settings', array() );
        }

        if ( empty( $options['guardrail_debug'] ) ) {
            return;
        }

        $sample_rate = isset( $options['guardrail_log_sample_rate'] ) ? intval( $options['guardrail_log_sample_rate'] ) : 100;
        $sample_rate = max( 0, min( 100, $sample_rate ) );
        if ( 0 === $sample_rate ) {
            return;
        }

        if ( $sample_rate < 100 && mt_rand( 1, 100 ) > $sample_rate ) {
            return;
        }

        $logs = get_option( 'pls_opt_guardrail_logs', array() );
        if ( ! is_array( $logs ) ) {
            $logs = array();
        }

        $logs[] = array(
            'time'         => current_time( 'mysql' ),
            'feature'      => sanitize_key( $feature ),
            'decision'     => sanitize_text_field( $decision ),
            'reason'       => sanitize_text_field( $reason ),
            'request_uri'  => isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '',
            'context'      => array(
                'request_type'  => isset( $context['request_type'] ) ? sanitize_text_field( $context['request_type'] ) : 'unknown',
                'template_type' => isset( $context['template_type'] ) ? sanitize_text_field( $context['template_type'] ) : 'unknown',
                'is_logged_in'  => ! empty( $context['is_logged_in'] ) ? 1 : 0,
                'is_preview'    => ! empty( $context['is_preview'] ) ? 1 : 0,
            ),
            'adjustments'  => is_array( $adjustments ) ? $adjustments : array(),
        );

        $retention = isset( $options['guardrail_log_retention'] ) ? intval( $options['guardrail_log_retention'] ) : 200;
        $retention = max( 20, min( 1000, $retention ) );

        if ( count( $logs ) > $retention ) {
            $logs = array_slice( $logs, -1 * $retention );
        }

        update_option( 'pls_opt_guardrail_logs', $logs, false );
    }

    public static function get_logs( $limit = 20 ) {
        $logs = get_option( 'pls_opt_guardrail_logs', array() );
        if ( ! is_array( $logs ) || empty( $logs ) ) {
            return array();
        }

        $logs = array_reverse( $logs );
        return array_slice( $logs, 0, max( 1, intval( $limit ) ) );
    }

    public static function clear() {
        delete_option( 'pls_opt_guardrail_logs' );
    }
}
