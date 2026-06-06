<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PLS_Module_Core {

    private $options;

    public function __construct() {
        $this->options = get_option( 'pls_opt_settings' );

        if ( ! empty( $this->options['disable_emoji'] ) ) {
            add_action( 'init', [ $this, 'disable_emoji' ] );
        }

        if ( ! empty( $this->options['disable_embeds'] ) ) {
            add_action( 'wp_footer', [ $this, 'disable_embeds' ] );
        }

        if ( ! empty( $this->options['heartbeat_control'] ) ) {
            add_filter( 'heartbeat_settings', [ $this, 'heartbeat_control' ] );
        }
    }

    public function disable_emoji() {
        remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
        remove_action( 'wp_print_styles', 'print_emoji_styles' );
        remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
        remove_action( 'admin_print_styles', 'print_emoji_styles' );
        remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
        remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
        remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );

        // Remove from TinyMCE
        add_filter( 'tiny_mce_plugins', function( $plugins ) {
            if ( is_array( $plugins ) ) {
                return array_diff( $plugins, array( 'wpemoji' ) );
            } else {
                return array();
            }
        });

        // Remove DNS prefetch
        add_filter( 'emoji_svg_url', '__return_false' );
    }

    public function disable_embeds() {
        if ( ! is_admin() ) {
            wp_dequeue_script( 'wp-embed' );
        }
    }

    public function heartbeat_control( $settings ) {
        $interval = 60;

        // Dynamic Heartbeat (v1.3.1) (Heartbeat động v1.3.1)
        // If server load is high (detected via simple check), slow it down even more
        // Nếu tải máy chủ cao (phát hiện qua kiểm tra đơn giản), hãy làm chậm nó hơn nữa
        if ( function_exists( 'sys_getloadavg' ) ) {
            $load = sys_getloadavg();
            if ( $load[0] > 2.0 ) { // If 1-min load avg > 2.0 (Nếu tải trung bình 1 phút > 2.0)
                $interval = 120;
            }
        }

        $settings['interval'] = $interval;
        return $settings;
    }
}

/**
 * Fragment Cache Helper (v1.3.4) (Hỗ trợ Fragment Cache v1.3.4)
 * Global function to wrap expensive HTML blocks.
 * Hàm toàn cục để bao bọc các khối HTML tốn kém tài nguyên.
 */
function pls_fragment_cache( $key, $callback, $ttl = 3600 ) {
    $options = get_option( 'pls_opt_settings' );
    if ( empty( $options['fragment_cache'] ) || is_user_logged_in() || is_admin() ) {
        return call_user_func( $callback );
    }

    $cache_dir = WP_CONTENT_DIR . '/uploads/pls-cache/fragments/';
    if ( ! file_exists( $cache_dir ) ) {
        wp_mkdir_p( $cache_dir );
    }

    $file = $cache_dir . md5( $key ) . '.php';

    if ( file_exists( $file ) && ( time() - filemtime( $file ) < $ttl ) ) {
        // Use output buffering to capture included content
        ob_start();
        include $file;
        $content = ob_get_clean();
        // Remove security die() header if present
        return str_replace( '<?php die(); ?>', '', $content );
    }

    $content = call_user_func( $callback );

    // Security: Add die() to prevent direct access to cached HTML
    $stored_content = '<?php die(); ?>' . $content;
    file_put_contents( $file, $stored_content );

    return $content;
}
