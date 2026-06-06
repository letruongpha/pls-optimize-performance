<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PLS_Module_System {

    private $options;

    public function __construct() {
        $this->options = get_option( 'pls_opt_settings' );

        if ( ! empty( $this->options['php_error_monitor'] ) ) {
            // Very basic error check for admin dashboard
            add_action( 'admin_notices', [ $this, 'check_php_errors' ] );
        }

        if ( ! empty( $this->options['object_cache_flush'] ) ) {
            add_action( 'admin_bar_menu', [ $this, 'add_toolbar_link' ], 999 );
            add_action( 'init', [ $this, 'process_flush_cache' ] );
        }

        // Self Check Tool (AJAX)
        add_action( 'wp_ajax_pls_run_self_check', [ $this, 'run_self_check' ] );
    }

    public function check_php_errors() {
        $error_file = ini_get('error_log');
        if ( file_exists( $error_file ) && filesize( $error_file ) > 0 ) {
            // Check if file was modified recently (e.g., last hour)
            if ( time() - filemtime( $error_file ) < 3600 ) {
                echo '<div class="notice notice-warning is-dismissible"><p><strong>' . __( 'PLS Optimize Warning:', 'pls-optimize' ) . '</strong> ' . __( 'PHP Error Log has recent entries. Check your server logs.', 'pls-optimize' ) . '</p></div>';
            }
        }
    }

    public function add_toolbar_link( $wp_admin_bar ) {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $args = array(
            'id'    => 'pls_flush_cache',
            'title' => __( 'Flush Object Cache', 'pls-optimize' ),
            'href'  => wp_nonce_url( add_query_arg( 'pls_action', 'flush_cache' ), 'pls_flush_cache' ),
            'meta'  => array( 'class' => 'pls-flush-cache' )
        );
        $wp_admin_bar->add_node( $args );
    }

    public function process_flush_cache() {
        if ( isset( $_GET['pls_action'] ) && $_GET['pls_action'] == 'flush_cache' && isset( $_GET['_wpnonce'] ) ) {
            if ( ! wp_verify_nonce( $_GET['_wpnonce'], 'pls_flush_cache' ) ) {
                return;
            }

            wp_cache_flush();

            // Redirect back to current page without query args to avoid re-submission
            wp_safe_redirect( remove_query_arg( ['pls_action', '_wpnonce'] ) );
            exit;
        }
    }

    /**
     * Run Self-Check (System Health)
     */
    public function run_self_check() {
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error();

        // Security Nonce Check would be here if passed, currently simplistic for V1.2
        // We assume it's triggered from Admin UI with usual admin cookie.

        $checks = [];

        // 1. PHP Version
        $checks[] = [
            'label' => __( 'PHP Version', 'pls-optimize' ),
            'status' => version_compare( PHP_VERSION, '7.4', '>=' ) ? 'pass' : 'fail',
            'message' => PHP_VERSION
        ];

        // 2. File Permissions (wp-config.php)
        $config_file = ABSPATH . 'wp-config.php';
        $is_writable = is_writable( $config_file );
        $checks[] = [
            'label' => __( 'wp-config.php', 'pls-optimize' ),
            'status' => $is_writable ? 'warn' : 'pass', // Warn if writable (security risk)
            'message' => $is_writable ? __( 'Writable (Should be Read-Only)', 'pls-optimize' ) : __( 'Read-Only (Secure)', 'pls-optimize' )
        ];

        // 3. Database Tables
        global $wpdb;
        $table = $wpdb->prefix . 'pls_analytics';
        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table'") == $table;
        $checks[] = [
            'label' => __( 'Analytics Table', 'pls-optimize' ),
            'status' => $table_exists ? 'pass' : 'fail',
            'message' => $table_exists ? __( 'Exists', 'pls-optimize' ) : __( 'Missing (Re-activate plugin)', 'pls-optimize' )
        ];

        // 4. Object Cache
        $checks[] = [
            'label' => __( 'Object Cache', 'pls-optimize' ),
            'status' => wp_using_ext_object_cache() ? 'pass' : 'info',
            'message' => wp_using_ext_object_cache() ? __( 'External (Redis/Memcached)', 'pls-optimize' ) : __( 'Standard (File/None)', 'pls-optimize' )
        ];

        wp_send_json_success( $checks );
    }
}
