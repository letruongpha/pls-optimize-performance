<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PLS_Module_Security {

    private $options;

    public function __construct() {
        $this->options = get_option( 'pls_opt_settings' );

        // API Hardening (Moved from Server Module)
        if ( ! empty( $this->options['disable_xmlrpc'] ) ) {
            add_filter( 'xmlrpc_enabled', '__return_false' );
            add_filter( 'wp_headers', [ $this, 'remove_x_pingback' ] );
        }

        if ( ! empty( $this->options['disable_rest_api'] ) ) {
            add_filter( 'rest_authentication_errors', [ $this, 'disable_rest_api_logic' ] );
        }

        // Limit Login Attempts (New)
        if ( ! empty( $this->options['limit_login_attempts'] ) ) {
            add_filter( 'authenticate', [ $this, 'check_login_attempts' ], 30, 3 );
            add_action( 'wp_login_failed', [ $this, 'log_failed_attempt' ] );
        }
    }

    // --- API Hardening ---

    public function remove_x_pingback( $headers ) {
        unset( $headers['X-Pingback'] );
        return $headers;
    }

    public function disable_rest_api_logic( $result ) {
        if ( ! empty( $result ) ) {
            return $result;
        }

        if ( ! is_user_logged_in() ) {
            return new WP_Error( 'rest_disabled', __( 'REST API disabled for non-authenticated users.', 'pls-optimize' ), array( 'status' => 401 ) );
        }

        return $result;
    }

    // --- Limit Login Attempts ---

    public function check_login_attempts( $user, $username, $password ) {
        $ip = $this->get_ip();
        $transient_name = 'pls_login_limit_' . md5($ip);
        $attempts = get_transient( $transient_name );

        if ( $attempts && $attempts >= 5 ) {
            return new WP_Error( 'too_many_attempts', __( 'Too many failed login attempts. Please try again in 30 minutes.', 'pls-optimize' ) );
        }

        return $user;
    }

    public function log_failed_attempt( $username ) {
        $ip = $this->get_ip();
        $transient_name = 'pls_login_limit_' . md5($ip);
        $attempts = get_transient( $transient_name );

        if ( ! $attempts ) {
            $attempts = 0;
        }

        $attempts++;

        // Lockout for 30 mins if limit reached, otherwise store for 15 mins window
        $expiration = ( $attempts >= 5 ) ? 30 * MINUTE_IN_SECONDS : 15 * MINUTE_IN_SECONDS;

        set_transient( $transient_name, $attempts, $expiration );
    }

    private function get_ip() {
        if ( ! empty( $_SERVER['HTTP_CLIENT_IP'] ) ) {
            $ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CLIENT_IP'] ) );
        } elseif ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
            $ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) );
        } else {
            $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
        }
        return $ip;
    }
}
