<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PLS_Module_DB {

    private $options;

    public function __construct() {
        $this->options = get_option( 'pls_opt_settings' );

        if ( ! empty( $this->options['limit_revisions'] ) ) {
            add_filter( 'wp_revisions_to_keep', [ $this, 'limit_revisions' ], 10, 2 );
        }

        if ( ! empty( $this->options['autosave_control'] ) ) {
            add_action( 'admin_init', [ $this, 'disable_autosave' ] );
        }

        // Object Cache Bridge (v1.3.4) — DISABLED in 1.3.9.
        // The query-filter bridge never actually skipped the DB (always returned the
        // query unchanged) while adding file I/O per SELECT, i.e. net-negative. We no
        // longer hook the 'query' filter. The clear hooks remain so any stale cache
        // files from older versions get purged.
        if ( ! empty( $this->options['object_cache_bridge'] ) ) {
            add_action( 'save_post', [ $this, 'clear_object_cache' ] );
            add_action( 'comment_post', [ $this, 'clear_object_cache' ] );
            add_action( 'update_option', [ $this, 'clear_object_cache' ] );
        }

        // Cron Hook
        add_action( 'pls_scheduled_cleanup', [ $this, 'perform_cleanup' ] );
        add_action( 'pls_weekly_cleanup_event', [ $this, 'perform_cleanup' ] );

        // AJAX handlers (Xử lý AJAX)
        add_action( 'wp_ajax_pls_db_scan', [ $this, 'ajax_scan' ] );
        add_action( 'wp_ajax_pls_db_clean', [ $this, 'ajax_clean' ] );

        // Enqueue admin script for DB tab (Nạp script admin cho tab DB)
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_scripts' ] );
    }

    // --- Object Cache Bridge (v1.3.4) ---
    /**
     * Deprecated no-op (since 1.3.9). The file-based query bridge never skipped the DB
     * and only added I/O overhead, so it is no longer hooked. Kept as a no-op to avoid
     * fatal errors from any lingering references.
     *
     * @param string $query
     * @return string Unchanged query.
     */
    public function object_cache_bridge_query( $query ) {
        return $query;
    }

    public function clear_object_cache() {
        $cache_dir = WP_CONTENT_DIR . '/uploads/pls-cache/object-cache/';
        if ( is_dir( $cache_dir ) ) {
            $files = glob( $cache_dir . '*.php' );
            foreach ( $files as $file ) {
                @unlink( $file );
            }
        }
    }

    public function enqueue_admin_scripts() {
        // Enqueue only on relevant pages
        if ( isset($_GET['page']) && $_GET['page'] === 'pls-optimize' ) {
            wp_localize_script( 'pls-admin-script', 'pls_db_vars', [
                'nonce' => wp_create_nonce( 'pls_db_nonce' )
            ]);
        }
    }

    /**
     * Add indexes to optimize performance
     * Hooked to plugin activation
     */
    public static function add_performance_indexes() {
        global $wpdb;

        // 1. wp_options(autoload)
        // Check if index exists
        $index_exists = $wpdb->get_var( "SHOW INDEX FROM $wpdb->options WHERE Key_name = 'autoload'" );
        if ( ! $index_exists ) {
            $wpdb->query( "ALTER TABLE $wpdb->options ADD INDEX autoload (autoload)" );
        }

        // 2. wp_postmeta(post_id) - Usually exists, but good to check if we wanted to be thorough.
        // WP core adds post_id index. We won't touch it to be safe.
        // However, a composite index (post_id, meta_key) can be faster for some queries.
        // For V1.2.0 let's stick to autoload as it's the biggest win.
    }

    public function limit_revisions( $num, $post ) {
        return 5;
    }

    public function disable_autosave() {
        if ( ! defined( 'AUTOSAVE_INTERVAL' ) ) {
            define( 'AUTOSAVE_INTERVAL', 86400 );
        }
    }

    public function perform_cleanup() {
        // Check if cleanup is enabled
        $opts = get_option( 'pls_opt_settings' );
        if ( empty( $opts['schedule_cleanup'] ) ) return;

        // Perform safe cleanup
        $this->clean_revisions();
        $this->clean_trashed_comments();
        $this->clean_transients();
        $this->clean_auto_drafts();

        // Log cleanup time
        update_option('pls_last_db_cleanup', current_time('mysql'));
    }

    // AJAX Scan Handler (Xử lý quét qua AJAX)
    public function ajax_scan() {
        check_ajax_referer( 'pls_db_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error();

        $type = isset($_POST['type']) ? sanitize_text_field($_POST['type']) : '';
        $count = 0;

        switch($type) {
            case 'revisions': $count = $this->count_revisions(); break;
            case 'auto_drafts': $count = $this->count_auto_drafts(); break;
            case 'trashed_comments': $count = $this->count_trashed_comments(); break;
            case 'spam_comments': $count = $this->count_spam_comments(); break; // NEW (MỚI)
            case 'pending_comments': $count = $this->count_pending_comments(); break; // NEW (MỚI)
            case 'trashed_posts': $count = $this->count_trashed_posts(); break; // NEW (MỚI)
            case 'transients': $count = $this->count_transients(); break;
            case 'optimize_tables': $count = $this->count_overhead_tables(); break;
            case 'orphan_meta': $count = $this->count_orphan_meta(); break; // NEW (MỚI)
        }

        wp_send_json_success(['count' => $count]);
    }

    // AJAX Clean Handler (Xử lý dọn dẹp qua AJAX)
    public function ajax_clean() {
        check_ajax_referer( 'pls_db_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error();

        $type = isset($_POST['type']) ? sanitize_text_field($_POST['type']) : '';

        switch($type) {
            case 'revisions': $this->clean_revisions(); break;
            case 'auto_drafts': $this->clean_auto_drafts(); break;
            case 'trashed_comments': $this->clean_trashed_comments(); break;
            case 'spam_comments': $this->clean_spam_comments(); break; // NEW (MỚI)
            case 'pending_comments': $this->clean_pending_comments(); break; // NEW (MỚI)
            case 'trashed_posts': $this->clean_trashed_posts(); break; // NEW (MỚI)
            case 'transients': $this->clean_transients(); break;
            case 'optimize_tables': $this->optimize_tables(); break;
            case 'orphan_meta': $this->clean_orphan_meta(); break; // NEW (MỚI)
        }

        // Update stats counter (Cập nhật bộ đếm thống kê)
        $current_stats = get_option('pls_db_cleaned_count', 0);
        update_option('pls_db_cleaned_count', $current_stats + 1); // Simple increment for now (Tăng đơn giản cho hiện tại)

        wp_send_json_success();
    }

    // --- Helper Functions (Hàm hỗ trợ) ---

    private function count_revisions() {
        global $wpdb;
        return $wpdb->get_var( "SELECT COUNT(*) FROM $wpdb->posts WHERE post_type = 'revision'" );
    }

    private function clean_revisions() {
        global $wpdb;
        $wpdb->query( "DELETE FROM $wpdb->posts WHERE post_type = 'revision'" );
    }

    private function count_auto_drafts() {
        global $wpdb;
        return $wpdb->get_var( "SELECT COUNT(*) FROM $wpdb->posts WHERE post_status = 'auto-draft'" );
    }

    private function clean_auto_drafts() {
        global $wpdb;
        $wpdb->query( "DELETE FROM $wpdb->posts WHERE post_status = 'auto-draft'" );
    }

    private function count_trashed_comments() {
        global $wpdb;
        return $wpdb->get_var( "SELECT COUNT(*) FROM $wpdb->comments WHERE comment_approved = 'trash'" );
    }

    private function clean_trashed_comments() {
        global $wpdb;
        $wpdb->query( "DELETE FROM $wpdb->comments WHERE comment_approved = 'trash'" );
    }

    private function count_spam_comments() {
        global $wpdb;
        return $wpdb->get_var( "SELECT COUNT(*) FROM $wpdb->comments WHERE comment_approved = 'spam'" );
    }

    private function clean_spam_comments() {
        global $wpdb;
        $wpdb->query( "DELETE FROM $wpdb->comments WHERE comment_approved = 'spam'" );
    }

    private function count_pending_comments() {
        global $wpdb;
        return $wpdb->get_var( "SELECT COUNT(*) FROM $wpdb->comments WHERE comment_approved = '0'" );
    }

    private function clean_pending_comments() {
        global $wpdb;
        $wpdb->query( "DELETE FROM $wpdb->comments WHERE comment_approved = '0'" );
    }

    private function count_trashed_posts() {
        global $wpdb;
        return $wpdb->get_var( "SELECT COUNT(*) FROM $wpdb->posts WHERE post_status = 'trash'" );
    }

    private function clean_trashed_posts() {
        global $wpdb;
        $wpdb->query( "DELETE FROM $wpdb->posts WHERE post_status = 'trash'" );
    }

    private function count_transients() {
        global $wpdb;
        return $wpdb->get_var( "SELECT COUNT(*) FROM $wpdb->options WHERE option_name LIKE '_transient_%'" );
    }

    private function clean_transients() {
        global $wpdb;
        $time = time();
        // Clean only expired transients safely
        $sql = "DELETE a, b FROM $wpdb->options a, $wpdb->options b
                WHERE a.option_name LIKE %s
                AND a.option_name NOT LIKE %s
                AND b.option_name = CONCAT( '_transient_timeout_', SUBSTRING( a.option_name, 12 ) )
                AND b.option_value < %d";
        $wpdb->query( $wpdb->prepare( $sql, '_transient_%', '_transient_timeout_%', $time ) );

        // Also delete the timeouts themselves
        $wpdb->query( $wpdb->prepare( "DELETE FROM $wpdb->options WHERE option_name LIKE %s AND option_value < %d", '_transient_timeout_%', $time ) );
    }

    // NEW: Orphan Meta
    private function count_orphan_meta() {
        global $wpdb;
        $post_meta = $wpdb->get_var( "SELECT COUNT(*) FROM $wpdb->postmeta pm LEFT JOIN $wpdb->posts p ON p.ID = pm.post_id WHERE p.ID IS NULL" );
        return (int)$post_meta;
    }

    private function clean_orphan_meta() {
        global $wpdb;
        $wpdb->query( "DELETE pm FROM $wpdb->postmeta pm LEFT JOIN $wpdb->posts p ON p.ID = pm.post_id WHERE p.ID IS NULL" );
    }

    private function count_overhead_tables() {
        global $wpdb;
        $tables = $wpdb->get_results( "SHOW TABLE STATUS WHERE Data_free > 0" );
        return count($tables);
    }

    private function optimize_tables() {
        global $wpdb;
        $tables = $wpdb->get_results( "SHOW TABLE STATUS WHERE Data_free > 0" );
        if ( empty($tables) ) return;

        foreach ( $tables as $table ) {
            $table_name = $table->Name;
            $wpdb->query( "OPTIMIZE TABLE `$table_name`" );
        }
    }
}
