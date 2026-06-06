<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PLS_Module_Analytics {

    private $table_name;

    public function __construct() {
        global $wpdb;
        $this->table_name = $wpdb->prefix . 'pls_analytics';

        // Init Hooks
        add_action( 'init', array( $this, 'init_tracking' ) );
        add_action( 'pls_daily_cleanup_event', array( $this, 'cleanup_old_data' ) );
        add_action( 'admin_init', array( $this, 'create_table' ) ); // Check table on admin init to be safe
    }

    public function create_table() {
        global $wpdb;
        if ( get_option( 'pls_analytics_db_version' ) === PLS_OPT_VERSION ) {
            return;
        }

        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE $this->table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            page_url varchar(255) NOT NULL,
            page_title varchar(255) NOT NULL,
            referrer varchar(255) DEFAULT '',
            user_ip varchar(64) DEFAULT '',
            device_type varchar(20) DEFAULT 'desktop',
            ttfb int(11) DEFAULT NULL,
            fcp int(11) DEFAULT NULL,
            lcp int(11) DEFAULT NULL,
            cls float DEFAULT NULL,
            dom_nodes int(11) DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY created_at (created_at),
            KEY page_url (page_url)
        ) $charset_collate;";

        require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
        dbDelta( $sql );

        update_option( 'pls_analytics_db_version', PLS_OPT_VERSION );
    }

    public function init_tracking() {
        // Register AJAX handler for performance metrics
        add_action( 'wp_ajax_pls_save_perf_metrics', array( $this, 'ajax_save_perf_metrics' ) );
        add_action( 'wp_ajax_nopriv_pls_save_perf_metrics', array( $this, 'ajax_save_perf_metrics' ) );

        if ( is_admin() || is_robots() || is_feed() || is_trackback() ) {
            return;
        }

        // Hook earlier than shutdown to be able to inject scripts into footer
        add_action( 'template_redirect', array( $this, 'record_view' ) );
    }

    public function record_view() {
        global $wpdb;

        // Privacy: Anonymize IP
        $ip = PLS_Util::get_client_ip();
        $packed = @inet_pton( $ip );
        $mask = @inet_pton( '255.255.255.0' );
        $anonymized_ip = ( $packed && $mask ) ? inet_ntop( $packed & $mask ) : 'unknown';
        if ( ! $anonymized_ip ) { $anonymized_ip = 'unknown'; }

        $data = array(
            'page_url' => esc_url_raw( $_SERVER['REQUEST_URI'] ),
            'page_title' => get_the_title() ? get_the_title() : __( 'Home/Unknown', 'pls-optimize' ),
            'referrer' => isset($_SERVER['HTTP_REFERER']) ? esc_url_raw($_SERVER['HTTP_REFERER']) : '',
            'user_ip' => $anonymized_ip,
            'device_type' => wp_is_mobile() ? 'mobile' : 'desktop',
            'created_at' => current_time( 'mysql' )
        );

        $wpdb->insert( $this->table_name, $data );

        // Pass the ID to the frontend to update this record with performance metrics later
        $last_id = $wpdb->insert_id;
        add_action('wp_footer', function() use ($last_id) {
            echo "<script>window.pls_view_id = $last_id;</script>";
        });
    }

    public function ajax_save_perf_metrics() {
        if ( ! check_ajax_referer( 'pls_perf_metrics_nonce', 'nonce', false ) ) {
            wp_send_json_error( __( 'Invalid nonce', 'pls-optimize' ), 403 );
        }

        global $wpdb;
        $id = isset( $_POST['id'] ) ? intval( $_POST['id'] ) : 0;
        if ( ! $id ) {
            wp_send_json_error( __( 'Invalid ID', 'pls-optimize' ), 400 );
        }

        $data = array(
            'ttfb'      => isset( $_POST['ttfb'] ) ? intval( $_POST['ttfb'] ) : null,
            'fcp'       => isset( $_POST['fcp'] ) ? intval( $_POST['fcp'] ) : null,
            'lcp'       => isset( $_POST['lcp'] ) ? intval( $_POST['lcp'] ) : null,
            'cls'       => isset( $_POST['cls'] ) ? floatval( $_POST['cls'] ) : null,
            'dom_nodes' => isset( $_POST['dom_nodes'] ) ? intval( $_POST['dom_nodes'] ) : null,
        );

        // Filter out nulls
        $data = array_filter( $data, function( $v ) { return ! is_null( $v ); } );

        if ( ! empty( $data ) ) {
            $wpdb->update( $this->table_name, $data, array( 'id' => $id ) );
        }

        wp_send_json_success();
    }

    public function cleanup_old_data() {
        global $wpdb;
        // Keep 30 days of data
        $wpdb->query( "DELETE FROM $this->table_name WHERE created_at < NOW() - INTERVAL 30 DAY" );
    }

    /**
     * Get Analytics Stats for Dashboard
     */
    public static function get_stats($period = 'today') {
        global $wpdb;
        $table = $wpdb->prefix . 'pls_analytics';

        $where = "DATE(created_at) = CURDATE()";
        if($period === 'week') $where = "created_at >= NOW() - INTERVAL 7 DAY";
        if($period === 'month') $where = "created_at >= NOW() - INTERVAL 30 DAY";

        $pageviews = $wpdb->get_var("SELECT COUNT(*) FROM $table WHERE $where");
        $visitors = $wpdb->get_var("SELECT COUNT(DISTINCT user_ip) FROM $table WHERE $where");

        return array(
            'pageviews' => $pageviews ? $pageviews : 0,
            'visitors' => $visitors ? $visitors : 0
        );
    }
}
