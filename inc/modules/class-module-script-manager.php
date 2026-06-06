<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PLS_Module_Script_Manager {

    private $settings;

    public function __construct() {
        $this->settings = get_option( 'pls_opt_script_manager_settings', [] );

        // Admin Bar Hook
        add_action( 'admin_bar_menu', [ $this, 'add_admin_bar_menu' ], 999 );

        // Asset Loading for Overlay
        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_assets' ] );

        // Print Manager Overlay (Footer)
        add_action( 'wp_footer', [ $this, 'print_manager_overlay' ], 99999 );

        // AJAX Save
        add_action( 'wp_ajax_pls_save_script_manager', [ $this, 'ajax_save_settings' ] );

        // Core Logic: Dequeue Scripts
        add_action( 'wp_enqueue_scripts', [ $this, 'enforce_settings' ], 9999 );
        add_action( 'wp_print_scripts', [ $this, 'enforce_settings' ], 9999 );
        add_action( 'wp_print_footer_scripts', [ $this, 'enforce_settings' ], 9999 );
    }

    public function add_admin_bar_menu( $wp_admin_bar ) {
        if ( ! is_admin() && current_user_can( 'manage_options' ) ) {
            $wp_admin_bar->add_node( [
                'id'    => 'pls_script_manager',
                'title' => '<span class="ab-icon dashicons dashicons-performance"></span> ' . __( 'Script Manager', 'pls-optimize' ),
                'href'  => '#',
                'meta'  => [ 'class' => 'pls-script-manager-trigger' ]
            ] );
        }
    }

    public function enqueue_assets() {
        if ( current_user_can( 'manage_options' ) && ! is_admin() ) {
            wp_enqueue_style( 'pls-sm-style', PLS_OPT_URL . 'assets/css/script-manager.css', [], PLS_OPT_VERSION . '.3' );
            wp_enqueue_script( 'pls-sm-script', PLS_OPT_URL . 'assets/js/script-manager.js', ['jquery'], PLS_OPT_VERSION . '.3', true );

            wp_localize_script( 'pls-sm-script', 'pls_sm_vars', [
                'ajax_url' => admin_url( 'admin-ajax.php' ),
                'nonce'    => wp_create_nonce( 'pls_sm_nonce' ),
                'strings'  => [
                    'enable_on_this_page'        => __( 'Enable on this page', 'pls-optimize' ),
                    'disable_on_this_page'       => __( 'Disable on this page', 'pls-optimize' ),
                    'saving'                     => __( 'Saving...', 'pls-optimize' ),
                    'saved_reload'               => __( 'Settings saved! Reloading page...', 'pls-optimize' ),
                    'save_error'                 => __( 'Error saving settings.', 'pls-optimize' ),
                    'server_error'               => __( 'Server error.', 'pls-optimize' ),
                    'save_changes'               => __( 'Save Changes', 'pls-optimize' )
                ]
            ] );
        }
    }

    public function print_manager_overlay() {
        if ( ! current_user_can( 'manage_options' ) ) return;

        global $wp_scripts, $wp_styles;

        // Optimizing: Do not read settings here, they are read in JS via Ajax or when saving.
        // We only need to display current assets.

        $assets = [];

        // Process Styles
        foreach ( $wp_styles->queue as $handle ) {
            $obj = $wp_styles->registered[$handle];
            $group = $this->detect_group( $obj->src );
            $assets[$group][] = [
                'handle' => $handle,
                'type' => 'css',
                'src' => $obj->src,
                'size' => $this->get_file_size( $obj->src )
            ];
        }

        // Process Scripts
        foreach ( $wp_scripts->queue as $handle ) {
            $obj = $wp_scripts->registered[$handle];
            $group = $this->detect_group( $obj->src );
            $assets[$group][] = [
                'handle' => $handle,
                'type' => 'js',
                'src' => $obj->src,
                'size' => $this->get_file_size( $obj->src )
            ];
        }

        ksort($assets);

        // Get current settings for this URL
        $current_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";

        // Clean URL for matching (remove query params)
        $clean_url = strtok($current_url, '?');

        // Pass db_settings to view for initial state
        $db_settings = get_option( 'pls_opt_script_manager_settings', [] );

        include PLS_OPT_PATH . 'inc/views/view-script-manager.php';
    }

    private function detect_group( $src ) {
        if ( strpos( $src, '/themes/' ) !== false ) {
            preg_match( '/\/themes\/([^\/]+)\//', $src, $matches );
            return isset($matches[1]) ? __('Theme: ', 'pls-optimize') . ucfirst($matches[1]) : __('Theme', 'pls-optimize');
        }
        if ( strpos( $src, '/plugins/' ) !== false ) {
            preg_match( '/\/plugins\/([^\/]+)\//', $src, $matches );
            return isset($matches[1]) ? __('Plugin: ', 'pls-optimize') . ucfirst(str_replace('-', ' ', $matches[1])) : __('Plugins', 'pls-optimize');
        }
        if ( strpos( $src, '/wp-includes/' ) !== false ) return __('WordPress Core', 'pls-optimize');
        if ( strpos( $src, '/wp-admin/' ) !== false ) return __('WordPress Admin', 'pls-optimize');

        return __('External / Others', 'pls-optimize');
    }

    private function get_file_size( $src ) {
        // Optimization: Cache remote/local checks?
        // For now, keep it simple but skip remote requests to avoid timeouts
        if ( strpos( $src, '//' ) === 0 || strpos( $src, 'http' ) === 0 ) {
             return __('Remote', 'pls-optimize');
        }
        $path = ABSPATH . str_replace( home_url('/'), '', $src );
        if ( file_exists( $path ) ) {
            return size_format( filesize( $path ) );
        }
        return __('Local', 'pls-optimize');
    }

    public function ajax_save_settings() {
        check_ajax_referer( 'pls_sm_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __('Permission denied', 'pls-optimize') );
        }

        $new_settings = isset( $_POST['settings'] ) ? $_POST['settings'] : [];
        $current_url = isset( $_POST['current_url'] ) ? esc_url_raw( $_POST['current_url'] ) : '';
        $clean_url = strtok($current_url, '?');

        $db_settings = get_option( 'pls_opt_script_manager_settings', [] );

        foreach ( $new_settings as $handle => $config ) {
            // Initialize arrays
            if ( !isset($db_settings[$handle]) ) {
                $db_settings[$handle] = ['status' => 'on', 'urls' => [], 'exceptions' => []];
            }
            if ( !isset($db_settings[$handle]['urls']) ) $db_settings[$handle]['urls'] = [];
            if ( !isset($db_settings[$handle]['exceptions']) ) $db_settings[$handle]['exceptions'] = [];

            if ( $config['everywhere'] == 1 ) {
                // Global OFF
                $db_settings[$handle]['status'] = 'off';
                $db_settings[$handle]['urls'] = []; // Clear disable URLs since global is off

                // Logic: If "Current URL" is CHECKED while Global is OFF -> It is an EXCEPTION (Enable here)
                if ( $config['current_url'] == 1 ) {
                    if ( !in_array($clean_url, $db_settings[$handle]['exceptions']) ) {
                        $db_settings[$handle]['exceptions'][] = $clean_url;
                    }
                } else {
                    // Remove from exceptions if unchecked
                    $db_settings[$handle]['exceptions'] = array_diff( $db_settings[$handle]['exceptions'], [$clean_url] );
                }
            } else {
                // Global ON
                $db_settings[$handle]['status'] = 'on';
                $db_settings[$handle]['exceptions'] = []; // Clear exceptions since global is on

                // Logic: If "Current URL" is CHECKED while Global is ON -> Disable HERE
                if ( $config['current_url'] == 1 ) {
                     if ( !in_array($clean_url, $db_settings[$handle]['urls']) ) {
                         $db_settings[$handle]['urls'][] = $clean_url;
                     }
                } else {
                    $db_settings[$handle]['urls'] = array_diff( $db_settings[$handle]['urls'], [$clean_url] );
                }
            }

            // Cleanup empty arrays
            // Re-index arrays to prevent json object encoding with gaps
            $db_settings[$handle]['urls'] = array_values($db_settings[$handle]['urls']);
            $db_settings[$handle]['exceptions'] = array_values($db_settings[$handle]['exceptions']);

            if ( empty($db_settings[$handle]['urls']) && empty($db_settings[$handle]['exceptions']) && $db_settings[$handle]['status'] === 'on' ) {
                unset($db_settings[$handle]);
            }
        }

        update_option( 'pls_opt_script_manager_settings', $db_settings );
        wp_send_json_success();
    }

    public function enforce_settings() {
        // Allow in admin only if not performing ajax action unrelated to frontend
        if ( is_admin() || ( defined('DOING_AJAX') && DOING_AJAX ) ) return;

        // Logged in users: Option to disable for testing? For now, skip for safety so admins don't lock themselves out easily
        if ( is_user_logged_in() && !isset($_GET['pls_test_mode']) ) return;

        $db_settings = get_option( 'pls_opt_script_manager_settings', [] );
        if ( empty( $db_settings ) ) return;

        $current_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";

        // IMPORTANT: We use the raw URL (with query params) for Regex matching sometimes,
        // but for legacy exact match we used clean_url.
        // Let's stick to clean_url for standard checks, but keep full url in mind if we add regex support later.
        $clean_url = strtok($current_url, '?');
        $request_uri = $_SERVER['REQUEST_URI']; // For faster matching (relative)

        foreach ( $db_settings as $handle => $config ) {
            $should_disable = false;

            // Check Global Disable
            if ( isset($config['status']) && $config['status'] === 'off' ) {
                $should_disable = true;

                // Check Exception (Enable on this page)
                if ( isset($config['exceptions']) && is_array($config['exceptions']) ) {
                    foreach ( $config['exceptions'] as $pattern ) {
                        if ( $this->match_url( $pattern, $clean_url, $request_uri ) ) {
                            $should_disable = false;
                            break;
                        }
                    }
                }
            }
            // Check Specific URL Disable (Only if Global is ON)
            else {
                 if ( isset($config['urls']) && is_array($config['urls']) ) {
                     foreach ( $config['urls'] as $pattern ) {
                         if ( $this->match_url( $pattern, $clean_url, $request_uri ) ) {
                             $should_disable = true;
                             break;
                         }
                     }
                }
            }

            if ( $should_disable ) {
                wp_dequeue_script( $handle );
                wp_deregister_script( $handle );
                wp_dequeue_style( $handle );
                wp_deregister_style( $handle );
            }
        }
    }

    /**
     * Match URL pattern against current URL
     * Supports:
     * 1. Exact match: https://site.com/page/
     * 2. Wildcard: https://site.com/product/* or /product/*
     * 3. Regex: regex:#/product/([a-z]+)#
     */
    private function match_url( $pattern, $current_url, $current_uri ) {
        // 1. Regex Match
        if ( strpos( $pattern, 'regex:' ) === 0 ) {
            $regex = substr( $pattern, 6 ); // Remove 'regex:'
            return @preg_match( $regex, $current_url ) || @preg_match( $regex, $current_uri );
        }

        // 2. Wildcard Match (*)
        if ( strpos( $pattern, '*' ) !== false ) {
            $pattern_safe = preg_quote( $pattern, '#' );
            $pattern_safe = str_replace( '\*', '.*', $pattern_safe ); // Convert * to .*
            return @preg_match( "#^$pattern_safe$#", $current_url ) || @preg_match( "#^$pattern_safe$#", $current_uri );
        }

        // 3. Exact Match (Legacy & Simple)
        // Check both full URL and URI to be safe
        if ( $pattern === $current_url || $pattern === $current_uri ) {
            return true;
        }

        // Sometimes users save without trailing slash or vice versa
        $pattern_slash = untrailingslashit( $pattern );
        $current_slash = untrailingslashit( $current_url );
        if ( $pattern_slash === $current_slash ) {
            return true;
        }

        return false;
    }
}
