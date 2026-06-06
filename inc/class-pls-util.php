<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Small shared utilities used across modules.
 */
class PLS_Util {

    /**
     * Whether the request opted into safe mode via ?pls_safe_mode=1.
     */
    public static function is_safe_mode() {
        return isset( $_GET['pls_safe_mode'] )
            && '1' === sanitize_text_field( wp_unslash( $_GET['pls_safe_mode'] ) );
    }

    /**
     * Sanitized client IP from REMOTE_ADDR (no proxy headers).
     * Use for analytics/rate-limiting. Falls back to 0.0.0.0.
     */
    public static function get_client_ip() {
        if ( isset( $_SERVER['REMOTE_ADDR'] ) ) {
            $ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
            if ( '' !== $ip ) {
                return $ip;
            }
        }
        return '0.0.0.0';
    }
}
