<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PLS_Dashboard_UI {

    public function __construct() {
        // Logic to calculate stats can go here or in a separate helper
    }

    public function render() {
        $stats = $this->get_stats();
        $system_health = $this->get_system_health();
        $guardrail_logs = class_exists( 'PLS_Guardrail_Debug' ) ? PLS_Guardrail_Debug::get_logs( 10 ) : array();
        $admin_nonce = wp_create_nonce( 'pls_admin_nonce' );

        include PLS_OPT_PATH . 'inc/admin/dashboard/views/main.php';
    }

    private function get_stats() {
        // Get DB stats
        $db_stats = get_option('pls_db_cleaned_count', 0);

        // Get Media stats
        $media_stats = get_option('pls_media_optimized_count', 0);

        // Mock PageView stats (until Analytics module is ready)
        $analytics_stats = 0;
        global $wpdb;
        if($wpdb->get_var("SHOW TABLES LIKE 'wp_pls_analytics'") == 'wp_pls_analytics') {
            $analytics_stats = $wpdb->get_var("SELECT COUNT(*) FROM wp_pls_analytics WHERE DATE(created_at) = CURDATE()");
        }

        return array(
            'db_cleaned' => $db_stats,
            'media_optimized' => $media_stats,
            'today_views' => $analytics_stats
        );
    }

    private function get_system_health() {
        return array(
            'php_version' => phpversion(),
            'memory_limit' => ini_get('memory_limit'),
            'server_software' => isset( $_SERVER['SERVER_SOFTWARE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) : 'Unknown',
            'max_execution_time' => ini_get('max_execution_time')
        );
    }
}
