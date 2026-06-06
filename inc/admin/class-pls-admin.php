<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PLS_Admin {

    private $option_group = 'pls_opt_settings_group';
    private $option_name = 'pls_opt_settings';

    public function __construct() {
        add_action( 'admin_menu', [ $this, 'add_plugin_page' ] );
        add_action( 'admin_init', [ $this, 'register_settings' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'admin_scripts' ] );
        add_action( 'wp_ajax_pls_apply_preset', [ $this, 'ajax_apply_preset' ] );
        add_action( 'wp_ajax_pls_save_asset_settings', [ $this, 'ajax_save_asset_settings' ] );
        add_action( 'wp_ajax_pls_reset_captured_assets', [ $this, 'ajax_reset_captured_assets' ] );
        add_action( 'update_option_pls_opt_settings', [ $this, 'store_rollback_point' ], 10, 2 );
        add_action( 'admin_init', [ $this, 'handle_rollback_action' ] );
        add_action( 'admin_notices', [ $this, 'render_competitor_conflict_notice' ] );
    }

    /**
     * Store last 3 configurations for rollback (v1.3.1)
     */
    public function store_rollback_point( $old_value, $new_value ) {
        if ( $old_value === $new_value ) return;

        $rollbacks = get_option( 'pls_opt_rollbacks', [] );

        // Add current (soon to be old) value as a rollback point
        array_unshift( $rollbacks, [
            'time' => time(),
            'data' => $old_value
        ] );

        // Keep only last 3
        $rollbacks = array_slice( $rollbacks, 0, 3 );
        update_option( 'pls_opt_rollbacks', $rollbacks );
    }

    public function handle_rollback_action() {
        if ( isset( $_GET['pls_action'] ) && $_GET['pls_action'] === 'rollback' ) {
            check_admin_referer( 'pls_rollback_nonce' );
            if ( ! current_user_can( 'manage_options' ) ) return;

            $index = isset( $_GET['index'] ) ? intval( $_GET['index'] ) : -1;
            $rollbacks = get_option( 'pls_opt_rollbacks', [] );

            if ( isset( $rollbacks[$index] ) ) {
                update_option( $this->option_name, $rollbacks[$index]['data'] );

                // Optional: Remove this rollback point after use or keep it?
                // Let's keep it but maybe rotating them is better.

                wp_redirect( add_query_arg( [ 'page' => 'pls-optimize', 'tab' => 'pls_opt_core', 'rollback' => 'success' ], admin_url( 'admin.php' ) ) );
                exit;
            }
        }
    }

    public function admin_scripts( $hook ) {
        if ( 'toplevel_page_pls-optimize' !== $hook ) {
            return;
        }

        // Enqueue dedicated CSS/JS
        wp_enqueue_style( 'pls-admin-style', PLS_OPT_URL . 'assets/css/admin.css', [], PLS_OPT_VERSION );
        wp_enqueue_script( 'chart-js', 'https://cdn.jsdelivr.net/npm/chart.js', [], '4.4.1', true );
        wp_enqueue_script( 'pls-admin-script', PLS_OPT_URL . 'assets/js/admin.js', ['jquery', 'chart-js'], PLS_OPT_VERSION, true );

        wp_localize_script( 'pls-admin-script', 'pls_admin_vars', [
            'nonce' => wp_create_nonce( 'pls_admin_nonce' ),
            'tab_map' => PLS_Settings_Schema::tab_map(),
            'stats' => $this->get_stats(),
            'strings' => [
                'confirm_preset' => __( 'Apply this preset? Current settings will be overwritten.', 'pls-optimize' ),
                'error_preset' => __( 'Error applying preset', 'pls-optimize' ),
                'scanning' => __( 'Scanning...', 'pls-optimize' ),
                'cleaning' => __( 'Cleaning...', 'pls-optimize' ),
                'cleaned' => __( 'Cleaned! (0 items)', 'pls-optimize' ),
                'confirm_clean' => __( 'Are you sure you want to delete these items? This cannot be undone.', 'pls-optimize' ),
                'error' => __( 'Error!', 'pls-optimize' ),
                'server_error' => __( 'Server Error', 'pls-optimize' ),
                'scan_images' => __( 'Scan Images', 'pls-optimize' ),
                'load_more' => __( 'Load More Images', 'pls-optimize' ),
                'scanning_library' => __( 'Scanning library...', 'pls-optimize' ),
                'no_images' => __( 'No images found matching criteria.', 'pls-optimize' ),
                'scan_failed' => __( 'Scan failed.', 'pls-optimize' ),
                'server_error_scan' => __( 'Server error during scan.', 'pls-optimize' ),
                'convert_count' => __( 'Convert %s Images', 'pls-optimize' ),
                'start_optimization' => __( 'Start Optimization', 'pls-optimize' ),
                'processing' => __( 'Processing...', 'pls-optimize' ),
                'completion_msg' => __( 'Successfully processed %s images.', 'pls-optimize' ),
                'done' => __( 'Done', 'pls-optimize' ),
                'applying' => __( 'Applying...', 'pls-optimize' ),
                'error_saving_settings' => __( 'Error saving settings', 'pls-optimize' ),
                'apply' => __( 'Apply', 'pls-optimize' ),
                'items_suffix' => __( ' items', 'pls-optimize' ),
                'scan' => __( 'Scan', 'pls-optimize' ),
                'cleaning_progress' => __( 'Cleaning...', 'pls-optimize' ),
                'cleaned_short' => __( 'Cleaned!', 'pls-optimize' ),
                'checking' => __( 'Checking...', 'pls-optimize' ),
                'error_running_checks' => __( 'Error running checks', 'pls-optimize' ),
                'request_failed' => __( 'Request failed', 'pls-optimize' ),
                'run_health_check' => __( 'Run Health Check', 'pls-optimize' ),
                'no_images_found' => __( 'No images found.', 'pls-optimize' ),
                'unknown_error' => __( 'Unknown error', 'pls-optimize' ),
                'scan_failed_with_reason' => __( 'Scan failed: %s', 'pls-optimize' ),
                'scan_request_failed' => __( 'Scan request failed.', 'pls-optimize' ),
                'total_images' => __( 'Total: %d images', 'pls-optimize' ),
                'status_original' => __( 'Original', 'pls-optimize' ),
                'status_webp' => __( 'WebP', 'pls-optimize' ),
                'status_avif' => __( 'AVIF', 'pls-optimize' ),
                'edit' => __( 'Edit', 'pls-optimize' ),
                'selected_suffix' => __( ' selected', 'pls-optimize' ),
                'optimizing' => __( 'Optimizing...', 'pls-optimize' ),
                'status_done' => __( 'Done', 'pls-optimize' ),
                'status_error' => __( 'Error', 'pls-optimize' ),
                'refresh_assets_confirm' => __( 'This will clear the captured list. You need to visit your homepage to recapture. Continue?', 'pls-optimize' ),
                'database_cleaned' => __( 'Database Cleaned', 'pls-optimize' ),
                'images_optimized' => __( 'Images Optimized', 'pls-optimize' ),
                'scripts_blocked' => __( 'Scripts Blocked', 'pls-optimize' ),
                'supported' => __( 'Supported', 'pls-optimize' ),
                'not_supported' => __( 'Not supported', 'pls-optimize' ),
                'woo_tweaks' => __( 'WooCommerce Tweaks', 'pls-optimize' ),
                'cart_fragments_fix' => __( 'Cart Fragments Fix', 'pls-optimize' ),
                'database_cleaner' => __( 'Database Cleaner', 'pls-optimize' ),
                'media_optimization' => __( 'Media Optimization', 'pls-optimize' ),
                'core_tweaks' => __( 'Core Tweaks', 'pls-optimize' ),
                'frontend_optimization' => __( 'Frontend Optimization', 'pls-optimize' ),
                'loading_short' => __( '...', 'pls-optimize' )
            ]
        ]);
    }

    private function get_stats() {
        global $wpdb;
        $db_clean_count = get_option('pls_db_clean_count', 0);
        $img_opt_count = get_option('pls_img_opt_count', 0);

        $script_settings = get_option( 'pls_opt_script_manager_settings', [] );
        $blocked_scripts = 0;
        foreach($script_settings as $s) {
            if(isset($s['status']) && $s['status'] === 'off') $blocked_scripts++;
        }

        return [
            'db_clean' => $db_clean_count,
            'img_opt' => $img_opt_count,
            'scripts' => $blocked_scripts
        ];
    }

    private function calculate_health_score() {
        $options = get_option( $this->option_name, [] );
        $score = 0;
        $total_checks = 0;

        // Key features that impact score
        $checks = [
            'disable_emoji', 'disable_embeds', 'heartbeat_control', // Core
            'lazyload_iframe', 'delay_js', 'preload_featured_image', // Frontend
            'webp_upload', 'disable_big_images', // Media
            'remove_ver', // Cache
            'schedule_cleanup', 'limit_revisions', // DB
            'disable_xmlrpc', 'disable_rest_api' // Security
        ];

        foreach($checks as $key) {
            $total_checks++;
            if(!empty($options[$key])) $score++;
        }

        if($total_checks === 0) return 0;
        return round(($score / $total_checks) * 100);
    }

    public function render_language_field() {
        $options = get_option( $this->option_name );
        $val = isset( $options['plugin_language'] ) ? $options['plugin_language'] : '';
        ?>
        <div class="pls-field-row">
            <div class="pls-field-info">
                <label class="pls-field-label" for="plugin_language"><?php _e( 'Plugin Language', 'pls-optimize' ); ?></label>
                <p class="pls-field-desc"><?php _e( 'Select plugin interface language.', 'pls-optimize' ); ?></p>
            </div>
            <div class="pls-field-control">
                <select id="plugin_language" name="<?php echo $this->option_name . '[plugin_language]'; ?>">
                    <option value="" <?php selected( $val, '' ); ?>><?php _e( 'Auto (WordPress Default)', 'pls-optimize' ); ?></option>
                    <option value="vi" <?php selected( $val, 'vi' ); ?>><?php esc_html_e( 'Vietnamese', 'pls-optimize' ); ?></option>
                    <option value="en_US" <?php selected( $val, 'en_US' ); ?>><?php esc_html_e( 'English', 'pls-optimize' ); ?></option>
                </select>
            </div>
        </div>
        <?php
    }

    public function add_plugin_page() {
        add_menu_page(
            __( 'PLS Optimize', 'pls-optimize' ),
            __( 'PLS Optimize', 'pls-optimize' ),
            'manage_options',
            'pls-optimize',
            [ $this, 'create_admin_page' ],
            'dashicons-performance',
            80
        );
    }


    public function register_settings() {
        register_setting( $this->option_group, $this->option_name, [ $this, 'sanitize_settings' ] );

        // Module A: Core
        add_settings_section( 'pls_opt_core', '', null, 'pls_opt_core' );

        // Language Field
        add_settings_field(
            'plugin_language',
            __( 'Plugin Language', 'pls-optimize' ),
            [ $this, 'render_language_field' ],
            'pls_opt_core',
            'pls_opt_core'
        );

        $this->add_field( 'disable_emoji', __( 'Disable Emoji', 'pls-optimize' ), 'pls_opt_core', __( 'Disable default WordPress Emojis to reduce script load.', 'pls-optimize' ) );
        $this->add_field( 'disable_embeds', __( 'Disable Embeds', 'pls-optimize' ), 'pls_opt_core', __( 'Prevent embedding content from other sites, improve security and speed.', 'pls-optimize' ) );
        $this->add_field( 'heartbeat_control', __( 'Heartbeat Control', 'pls-optimize' ), 'pls_opt_core', __( 'Reduce Heartbeat frequency to 60s to reduce CPU load.', 'pls-optimize' ) );
        $this->add_field( 'compatibility_profile', __( 'Compatibility Profile', 'pls-optimize' ), 'pls_opt_core', __( 'Safe: conservative, Balanced: recommended default for new installs, Aggressive: higher speed with higher compatibility risk.', 'pls-optimize' ), 'select' );
        $this->add_field( 'advanced_compat_override', __( 'Allow Advanced Compatibility Override', 'pls-optimize' ), 'pls_opt_core', __( 'Allow user override rules to bypass baseline compatibility layer (hard safety rules still apply).', 'pls-optimize' ) );
        $this->add_field( 'guardrail_debug', __( 'Enable Guardrail Decision Logs', 'pls-optimize' ), 'pls_opt_core', __( 'Store decision logs for compatibility troubleshooting in admin.', 'pls-optimize' ) );
        $this->add_field( 'guardrail_log_sample_rate', __( 'Guardrail Log Sample Rate (%)', 'pls-optimize' ), 'pls_opt_core', __( 'Sampling rate for guardrail logs. 100 = log all, 10 = log roughly 1/10 requests.', 'pls-optimize' ), 'number' );
        $this->add_field( 'guardrail_log_retention', __( 'Guardrail Log Retention', 'pls-optimize' ), 'pls_opt_core', __( 'Maximum stored guardrail log entries (20-1000).', 'pls-optimize' ), 'number' );
        $this->add_field( 'guardrail_feature_overrides', __( 'Guardrail Feature Overrides', 'pls-optimize' ), 'pls_opt_core', __( 'Optional manual overrides, one per line. Format: feature=allow|deny|adjust. Example: delay_js=adjust', 'pls-optimize' ), 'textarea' );

        // Module B: Frontend
        add_settings_section( 'pls_opt_frontend', '', null, 'pls_opt_frontend' );
        $this->add_field( 'lazyload_iframe', __( 'Lazyload Iframe', 'pls-optimize' ), 'pls_opt_frontend', __( 'Add loading="lazy" to iframes (Youtube, Maps) for faster page load.', 'pls-optimize' ) );
        $this->add_field( 'preload_fonts', __( 'Font Preconnect/Swap', 'pls-optimize' ), 'pls_opt_frontend', __( 'Add preconnect and font-display:swap for faster font display.', 'pls-optimize' ) );
        $this->add_field( 'auto_font_display', __( 'Auto Font-Display: Swap', 'pls-optimize' ), 'pls_opt_frontend', __( 'Automatically inject font-display: swap into all @font-face declarations.', 'pls-optimize' ) );
        $this->add_field( 'preload_custom_fonts', __( 'Preload Custom Fonts', 'pls-optimize' ), 'pls_opt_frontend', __( 'Enter font URLs to preload (e.g. /wp-content/themes/flatsome/assets/css/icons/fl-icons.woff2). One per line.', 'pls-optimize' ), 'textarea' );
        $this->add_field( 'delay_js', __( 'Delay Non-critical JS', 'pls-optimize' ), 'pls_opt_frontend', __( 'Delay non-critical JS (FB, Analytics, Zalo...) until user interaction.', 'pls-optimize' ) );
        $this->add_field( 'delay_js_list', __( 'Delay JS Keywords', 'pls-optimize' ), 'pls_opt_frontend', __( 'Enter keywords or filenames to delay (one per line).', 'pls-optimize' ), 'textarea' );
        $this->add_field( 'delay_js_exclusions', __( 'Delay JS Exclusions', 'pls-optimize' ), 'pls_opt_frontend', __( 'Enter JS keywords to EXCLUDE from delay (one per line).', 'pls-optimize' ), 'textarea' );
        $this->add_field( 'preload_featured_image', __( 'Preload Featured Image', 'pls-optimize' ), 'pls_opt_frontend', __( 'Preload featured images to improve LCP score.', 'pls-optimize' ) );
        $this->add_field( 'optimize_lcp', __( 'Optimize LCP Image (Auto)', 'pls-optimize' ), 'pls_opt_frontend', __( 'Auto add fetchpriority="high" to the first image in content.', 'pls-optimize' ) );
        $this->add_field( 'lcp_selector', __( 'Custom LCP Selector', 'pls-optimize' ), 'pls_opt_frontend', __( 'CSS Selector for LCP Image (e.g. .custom-logo, #hero-img). Overrides auto detection.', 'pls-optimize' ), 'text' );
        $this->add_field( 'preload_manual_images', __( 'Preload Specific Images', 'pls-optimize' ), 'pls_opt_frontend', __( 'Enter image URLs to preload (Logo, Banner...). One per line.', 'pls-optimize' ), 'textarea' );
        $this->add_field( 'instant_page', __( 'Instant Page', 'pls-optimize' ), 'pls_opt_frontend', __( 'Preload page content on hover for instant navigation.', 'pls-optimize' ) );
        $this->add_field( 'local_google_fonts', __( 'Localize Google Fonts', 'pls-optimize' ), 'pls_opt_frontend', __( 'Localize Google Fonts for speed and GDPR compliance.', 'pls-optimize' ) );
        $this->add_field( 'auto_variable_fonts', __( 'Auto Variable Fonts', 'pls-optimize' ), 'pls_opt_frontend', __( 'Automatically upgrade Google Fonts to Variable versions (Google Fonts v2) to reduce requests.', 'pls-optimize' ) );
        $this->add_field( 'localize_external_scripts', __( 'Localize External Scripts', 'pls-optimize' ), 'pls_opt_frontend', __( 'Enter external script URLs to localize (one per line).', 'pls-optimize' ), 'textarea' );
        add_settings_field(
            'pls_update_local_scripts',
            __( 'Update Local Scripts', 'pls-optimize' ),
            [ $this, 'render_update_local_scripts_button' ],
            'pls_opt_frontend',
            'pls_opt_frontend'
        );
        $this->add_field( 'youtube_placeholder', __( 'Smart YouTube Placeholder', 'pls-optimize' ), 'pls_opt_frontend', __( 'Replace YouTube iframe with static image (Huge speed boost).', 'pls-optimize' ) );
        $this->add_field( 'speculation_rules', __( 'Speculation Rules (Prerender)', 'pls-optimize' ), 'pls_opt_frontend', __( 'Enable modern Speculation Rules API for near-instant page prerendering (Chrome 121+).', 'pls-optimize' ) );
        $this->add_field( 'js_priority_loader', __( 'JS Priority Loading', 'pls-optimize' ), 'pls_opt_frontend', __( 'Enable 2-Phase JS loading (Essential vs Background) to improve INP.', 'pls-optimize' ) );
        $this->add_field( 'js_essential_keywords', __( 'JS Essential Keywords', 'pls-optimize' ), 'pls_opt_frontend', __( 'Enter script handles or keywords for Phase 1 (Essential) execution (one per line).', 'pls-optimize' ), 'textarea' );
        $this->add_field( 'rest_api_cache', __( 'REST API Cache', 'pls-optimize' ), 'pls_opt_server', __( 'Enable caching for high-frequency REST API endpoints.', 'pls-optimize' ) );
        $this->add_field( 'rest_api_cache_endpoints', __( 'Cache Endpoints', 'pls-optimize' ), 'pls_opt_server', __( 'Enter REST API endpoints to cache (e.g. /wp/v2/posts, one per line).', 'pls-optimize' ), 'textarea' );
        $this->add_field( 'script_strategy_async', __( 'Load Scripts Async', 'pls-optimize' ), 'pls_opt_frontend', __( 'Load non-critical scripts asynchronously (Beta).', 'pls-optimize' ) );

        // Module C: Cache
        add_settings_section( 'pls_opt_cache', '', null, 'pls_opt_cache' );
        $this->add_field( 'enable_page_cache', __( 'Enable Disk Page Cache', 'pls-optimize' ), 'pls_opt_cache', __( 'Cache pages to HTML files for lightning fast delivery (TTFB < 200ms).', 'pls-optimize' ) );
        $this->add_field( 'fragment_cache', __( 'Enable Fragment Cache', 'pls-optimize' ), 'pls_opt_cache', __( 'Cache specific HTML blocks (Menu, Sidebar) into files for high-dynamic sites.', 'pls-optimize' ) );
        $this->add_field( 'object_cache_bridge', __( 'Object Cache Bridge (Beta)', 'pls-optimize' ), 'pls_opt_cache', __( 'Experimental and currently disabled — the file-based bridge added overhead without caching. Use a real Redis/Memcached object cache drop-in instead.', 'pls-optimize' ) );

        // Add Clear Cache Button
        add_settings_field(
            'pls_clear_cache_btn',
            __( 'Clear Page Cache', 'pls-optimize' ),
            [ $this, 'render_clear_cache_button' ],
            'pls_opt_cache',
            'pls_opt_cache'
        );

        $this->add_field( 'remove_ver', __( 'Remove Query Strings', 'pls-optimize' ), 'pls_opt_cache', __( 'Remove ?ver= from CSS/JS to improve caching.', 'pls-optimize' ) );
        $this->add_field( 'critical_css', __( 'Generate Critical CSS', 'pls-optimize' ), 'pls_opt_cache', __( 'Enable Critical CSS features (Inline & Async).', 'pls-optimize' ) );
        $this->add_field( 'async_css_list', __( 'Async CSS Handles', 'pls-optimize' ), 'pls_opt_cache', __( 'Enter CSS handles to load asynchronously (e.g. flatsome-main, contact-form-7). Leave empty to Async ALL (Risky!).', 'pls-optimize' ), 'textarea' );
        $this->add_field( 'custom_critical_css', __( 'Custom Critical CSS', 'pls-optimize' ), 'pls_opt_cache', __( 'Enter custom CSS to inline in header.', 'pls-optimize' ), 'textarea' );

        // Module D: Media
        add_settings_section( 'pls_opt_media', '', null, 'pls_opt_media' );
        $this->add_field( 'webp_upload', __( 'WebP on Upload', 'pls-optimize' ), 'pls_opt_media', __( 'Automatically create WebP version on upload.', 'pls-optimize' ) );
        $this->add_field( 'avif_upload', __( 'AVIF on Upload', 'pls-optimize' ), 'pls_opt_media', __( 'Automatically create AVIF version on upload (Requires PHP 8.1+ & GD with AVIF support).', 'pls-optimize' ) );
        $this->add_field( 'disable_big_images', __( 'Disable Big Images', 'pls-optimize' ), 'pls_opt_media', __( 'Prevent WordPress from generating large image sizes (1536x, 2048x).', 'pls-optimize' ) );
        $this->add_field( 'auto_img_dimensions', __( 'Auto Image Dimensions', 'pls-optimize' ), 'pls_opt_media', __( 'Automatically add width/height to images to avoid CLS.', 'pls-optimize' ) );
        $this->add_field( 'video_lazyload', __( 'Lazyload Videos', 'pls-optimize' ), 'pls_opt_media', __( 'Replace YouTube/Vimeo iframes with preview image (Click to play).', 'pls-optimize' ) );

        // Module E: DB/Editor
        add_settings_section( 'pls_opt_db', '', null, 'pls_opt_db' );

        // Add Manual DB Management Table (Custom Field)
        add_settings_field(
            'pls_db_management_table',
            __( 'Manual Database Cleanup', 'pls-optimize' ),
            [ $this, 'render_db_management_table' ],
            'pls_opt_db',
            'pls_opt_db'
        );

        $this->add_field( 'limit_revisions', __( 'Limit Revisions', 'pls-optimize' ), 'pls_opt_db', __( 'Limit maximum 5 revisions per post.', 'pls-optimize' ) );
        $this->add_field( 'autosave_control', __( 'Autosave Control', 'pls-optimize' ), 'pls_opt_db', __( 'Reduce autosave frequency to reduce database load.', 'pls-optimize' ) );
        $this->add_field( 'schedule_cleanup', __( 'Weekly Database Cleanup', 'pls-optimize' ), 'pls_opt_db', __( 'Automatically clean database trash (transients, spam...) weekly.', 'pls-optimize' ) );

        // Module F: Asset Manager
        add_settings_section( 'pls_opt_assets', '', null, 'pls_opt_assets' );

        // Visual Tree Asset Manager (v1.3.1)
        add_settings_field(
            'pls_asset_manager_visual',
            __( 'Visual Asset Manager', 'pls-optimize' ),
            [ $this, 'render_asset_manager_visual' ],
            'pls_opt_assets',
            'pls_opt_assets'
        );

        $this->add_field( 'unload_cf7', __( 'Unload Contact Form 7', 'pls-optimize' ), 'pls_opt_assets', __( 'Only load Contact Form 7 on pages with form shortcode.', 'pls-optimize' ) );
        $this->add_field( 'unload_woo_scripts', __( 'Unload WooCommerce Scripts', 'pls-optimize' ), 'pls_opt_assets', __( 'Only load WooCommerce scripts on shop/cart/checkout pages.', 'pls-optimize' ) );
        $this->add_field( 'disable_gutenberg_css', __( 'Disable Gutenberg CSS', 'pls-optimize' ), 'pls_opt_assets', __( 'Disable default Gutenberg Block Editor CSS (useful for other Page Builders).', 'pls-optimize' ) );
        $this->add_field( 'dom_smart_strip', __( 'DOM Smart Strip', 'pls-optimize' ), 'pls_opt_assets', __( 'Automatically strip redundant wrapper divs and empty containers to reduce DOM size.', 'pls-optimize' ) );
        $this->add_field( 'dom_monitor_heatmap', __( 'DOM Heatmap Monitor', 'pls-optimize' ), 'pls_opt_assets', __( 'Show DOM size & depth in Admin Bar with section-by-section node counting.', 'pls-optimize' ) );

        // Module G: Advanced Media
        add_settings_section( 'pls_opt_adv_media', '', null, 'pls_opt_adv_media' );
        $this->add_field( 'lazyload_css_bg', __( 'Lazyload CSS Background', 'pls-optimize' ), 'pls_opt_adv_media', __( 'Enable lazyload for background images in inline CSS.', 'pls-optimize' ) );
        $this->add_field( 'auto_add_alt', __( 'Auto Fix Missing Alt', 'pls-optimize' ), 'pls_opt_adv_media', __( 'Automatically add missing Alt tags based on post title.', 'pls-optimize' ) );
        $this->add_field( 'cdn_rewrite', __( 'CDN Rewrite URL', 'pls-optimize' ), 'pls_opt_adv_media', __( 'Enter CDN URL to replace (e.g. https://cdn.example.com). Leave empty to disable.', 'pls-optimize' ), 'text' );
        $this->add_field( 'bg_cdn_rewrite', __( 'Background CDN Rewrite', 'pls-optimize' ), 'pls_opt_adv_media', __( 'Rewrite CDN URLs for background images in CSS (Experimental).', 'pls-optimize' ) );
        $this->add_field( 'adaptive_images', __( 'Adaptive Images (Srcset)', 'pls-optimize' ), 'pls_opt_adv_media', __( 'Serve smaller images for mobile devices automatically.', 'pls-optimize' ) );
        $this->add_field( 'webp_adaptive', __( 'Adaptive WebP Delivery', 'pls-optimize' ), 'pls_opt_adv_media', __( 'Use &lt;picture&gt; tag to serve WebP only to supported browsers.', 'pls-optimize' ) );
        $this->add_field( 'lossy_compression', __( 'Lossy Compression', 'pls-optimize' ), 'pls_opt_adv_media', __( 'Apply aggressive compression to images on upload (Quality 60%).', 'pls-optimize' ) );
        $this->add_field( 'srcset_pro', __( 'Automated Srcset Pro', 'pls-optimize' ), 'pls_opt_adv_media', __( 'Automatically optimize srcset and sizes attributes based on actual layout width.', 'pls-optimize' ) );


        // Module H: Security Hardening (tab Security)
        add_settings_section( 'pls_opt_security', '', null, 'pls_opt_security' );
        $this->add_field( 'disable_xmlrpc', __( 'Disable XML-RPC', 'pls-optimize' ), 'pls_opt_security', __( 'Disable XML-RPC to improve security and prevent DDoS.', 'pls-optimize' ) );
        $this->add_field( 'disable_rest_api', __( 'Disable REST API', 'pls-optimize' ), 'pls_opt_security', __( 'Only allow Admin to use REST API, block anonymous requests.', 'pls-optimize' ) );
        $this->add_field( 'disable_self_pingbacks', __( 'Disable Self Pingbacks', 'pls-optimize' ), 'pls_opt_security', __( 'Disable self-pingbacks for internal links.', 'pls-optimize' ) );

        // Module H2: Server & API (tab DB & Server)
        add_settings_section( 'pls_opt_server', '', null, 'pls_opt_server' );
        $this->add_field( 'enable_browser_cache', __( 'Add Browser Cache Rules', 'pls-optimize' ), 'pls_opt_server', __( 'Add efficient cache rules (Expires/Cache-Control) to .htaccess.', 'pls-optimize' ) );
        $this->add_field( 'heartbeat_frontend', __( 'Disable Heartbeat Frontend', 'pls-optimize' ), 'pls_opt_server', __( 'Completely disable Heartbeat on frontend.', 'pls-optimize' ) );
        $this->add_field( 'php_error_monitor', __( 'PHP Error Monitor', 'pls-optimize' ), 'pls_opt_server', __( 'Alert when PHP errors occur in log file.', 'pls-optimize' ) );
        $this->add_field( 'object_cache_flush', __( 'Flush Object Cache Button', 'pls-optimize' ), 'pls_opt_server', __( 'Add Flush Object Cache button to Admin Bar.', 'pls-optimize' ) );
        $this->add_field( 'limit_post_search', __( 'Limit Search to Posts', 'pls-optimize' ), 'pls_opt_server', __( 'Limit search to Posts/Products only, ignore trash post types.', 'pls-optimize' ) );

        // Module I: WooCommerce
        add_settings_section( 'pls_opt_woo', '', null, 'pls_opt_woo' );
        $this->add_field( 'disable_cart_fragments', __( 'Disable Cart Fragments', 'pls-optimize' ), 'pls_opt_woo', __( 'Disable cart fragments AJAX globally (Significant speed boost).', 'pls-optimize' ) );
        $this->add_field( 'disable_woo_widgets', __( 'Disable Woo Widgets', 'pls-optimize' ), 'pls_opt_woo', __( 'Disable WooCommerce Widgets if not used.', 'pls-optimize' ) );
    }

    private function add_field( $id, $title, $section, $desc = '', $type = 'checkbox' ) {
        add_settings_field(
            $id,
            $title,
            [ $this, 'render_field' ],
            $section, // Pass section ID directly for do_settings_sections to work per tab
            $section,
            [ 'id' => $id, 'desc' => $desc, 'type' => $type ]
        );
    }

    public function render_field( $args ) {
        $option_name = $this->option_name;
        $options = get_option( $this->option_name );
        include PLS_OPT_PATH . 'inc/admin/views/settings-field.php';
    }

    public function render_clear_cache_button() {
        $url = wp_nonce_url( add_query_arg( 'pls_action', 'clear_page_cache' ), 'pls_clear_page_cache' );
        echo '<a href="' . esc_url( $url ) . '" class="button button-secondary" style="color: #ef4444; border-color: #ef4444;">' . __( 'Clear All Cache Now', 'pls-optimize' ) . '</a>';
        echo '<p class="description" style="margin-top: 5px;">' . __( 'Delete all cached HTML files.', 'pls-optimize' ) . '</p>';
    }

    public function render_update_local_scripts_button() {
        $url = wp_nonce_url( add_query_arg( 'pls_action', 'update_local_scripts' ), 'pls_update_local_scripts' );
        echo '<div class="pls-field-row">';
        echo '<div class="pls-field-info"></div>';
        echo '<div class="pls-field-control">';
        echo '<a href="' . esc_url( $url ) . '" class="button button-secondary">' . __( 'Refresh Local Scripts Now', 'pls-optimize' ) . '</a>';
        echo '</div>';
        echo '</div>';
    }

    public function render_db_management_table() {
        include PLS_OPT_PATH . 'inc/admin/views/db-management.php';
    }

    public function render_asset_manager_visual() {
        $captured = get_option( 'pls_opt_captured_assets', [] );
        $settings = get_option( 'pls_opt_script_manager_settings', [] );

        // Group by source
        $groups = [
            'core'   => [],
            'theme'  => [],
            'plugin' => []
        ];

        $group_labels = [
            'core'   => __( 'Core', 'pls-optimize' ),
            'theme'  => __( 'Theme', 'pls-optimize' ),
            'plugin' => __( 'Plugin', 'pls-optimize' ),
        ];

        foreach ( $captured as $handle => $data ) {
            $source = $data['source'];
            $type = explode( ':', $source );
            $group_key = $type[0];

            if ( ! isset( $groups[$group_key] ) ) $groups[$group_key] = [];

            $data['handle'] = $handle;
            $data['status'] = isset( $settings[$handle]['status'] ) ? $settings[$handle]['status'] : 'on';
            $groups[$group_key][] = $data;
        }

        include PLS_OPT_PATH . 'inc/admin/views/asset-manager.php';
    }

    public function create_admin_page() {
        // Load New Dashboard UI if no tab is selected
        if ( empty( $_GET['tab'] ) ) {
            require_once PLS_OPT_PATH . 'inc/admin/dashboard/class-dashboard-ui.php';
            $dashboard = new PLS_Dashboard_UI();
            $dashboard->render();
            return;
        }

        $option_group = $this->option_group;
        $conflict_report = $this->get_competitor_conflict_report();
        include PLS_OPT_PATH . 'inc/admin/views/main-page.php';
    }

    private function get_competitor_signatures() {
        return array(
            'autoptimize/autoptimize.php' => array(
                'plugin_name'       => 'Autoptimize',
                'overlap_features'  => array( 'delay_js', 'script_manager', 'asset_unload' ),
                'severity'          => 'medium',
                'recommendation'    => __( 'Potential overlap detected. Keep one optimizer as source of truth for JS/CSS optimization paths.', 'pls-optimize' ),
            ),
            'wp-asset-clean-up/wpacu.php' => array(
                'plugin_name'       => 'Asset CleanUp',
                'overlap_features'  => array( 'asset_unload', 'script_manager' ),
                'severity'          => 'medium',
                'recommendation'    => __( 'Potential overlap detected. Review script/style unload rules to avoid duplicate disable logic.', 'pls-optimize' ),
            ),
        );
    }

    private function get_active_plugin_slugs() {
        $active_plugins = get_option( 'active_plugins', array() );
        if ( ! is_array( $active_plugins ) ) {
            $active_plugins = array();
        }

        if ( is_multisite() ) {
            $network_active = get_site_option( 'active_sitewide_plugins', array() );
            if ( is_array( $network_active ) ) {
                $active_plugins = array_merge( $active_plugins, array_keys( $network_active ) );
            }
        }

        $active_plugins = array_map( 'strval', $active_plugins );
        $active_plugins = array_filter( $active_plugins );

        return array_values( array_unique( $active_plugins ) );
    }

    public function get_competitor_conflict_report() {
        $items      = array();
        $active     = $this->get_active_plugin_slugs();
        $signatures = $this->get_competitor_signatures();

        foreach ( $active as $slug ) {
            if ( ! isset( $signatures[ $slug ] ) ) {
                continue;
            }

            $signature = $signatures[ $slug ];
            $items[] = array(
                'plugin_slug'      => $slug,
                'plugin_name'      => $signature['plugin_name'],
                'status'           => 'active',
                'overlap_features' => $signature['overlap_features'],
                'severity'         => $signature['severity'],
                'recommendation'   => $signature['recommendation'],
            );
        }

        return array(
            'detected_at' => time(),
            'items'       => $items,
        );
    }

    private function is_pls_admin_screen() {
        if ( ! is_admin() ) {
            return false;
        }

        if ( ! function_exists( 'get_current_screen' ) ) {
            return false;
        }

        $screen = get_current_screen();
        if ( ! $screen ) {
            return false;
        }

        if ( ! in_array( $screen->id, array( 'toplevel_page_pls-optimize', 'admin_page_pls-optimize' ), true ) ) {
            return false;
        }

        return isset( $_GET['page'] ) && 'pls-optimize' === sanitize_key( wp_unslash( $_GET['page'] ) );
    }

    public function render_competitor_conflict_notice() {
        if ( ! current_user_can( 'manage_options' ) || ! $this->is_pls_admin_screen() ) {
            return;
        }

        $report = $this->get_competitor_conflict_report();
        if ( empty( $report['items'] ) || ! is_array( $report['items'] ) ) {
            return;
        }

        $plugin_names = array();
        foreach ( $report['items'] as $item ) {
            if ( ! empty( $item['plugin_name'] ) ) {
                $plugin_names[] = $item['plugin_name'];
            }
        }

        if ( empty( $plugin_names ) ) {
            return;
        }

        $plugin_names = array_unique( $plugin_names );
        $target_url   = admin_url( 'admin.php?page=pls-optimize#tab-core' );
        $fallback_url = admin_url( 'admin.php?page=pls-optimize' );

        echo '<div class="notice notice-warning is-dismissible">';
        echo '<p>';
        echo esc_html__( 'Potential conflict detected with active optimization plugins:', 'pls-optimize' ) . ' <strong>' . esc_html( implode( ', ', $plugin_names ) ) . '</strong>. ';
        echo '<a href="' . esc_url( $target_url ) . '" data-fallback-url="' . esc_url( $fallback_url ) . '">' . esc_html__( 'Review compatibility details', 'pls-optimize' ) . '</a>';
        echo '</p>';
        echo '</div>';
    }

    public function render_dashboard_tab() {
        $stats = $this->get_stats();
        $score = $this->calculate_health_score();
        include PLS_OPT_PATH . 'inc/admin/views/dashboard.php';
    }

    public function ajax_apply_preset() {
        check_ajax_referer('pls_admin_nonce', 'nonce');
        if(!current_user_can('manage_options')) wp_send_json_error();

        $preset = sanitize_text_field($_POST['preset']);
        $current = get_option($this->option_name, []);

        // Reset all first to ensure clean state
        $default_options = [];
        $all_keys = [
            'disable_emoji', 'disable_embeds', 'limit_revisions', 'autosave_control', 'schedule_cleanup',
            'lazyload_iframe', 'preload_fonts', 'preload_featured_image', 'webp_upload', 'disable_big_images',
            'remove_ver', 'disable_xmlrpc', 'disable_rest_api', 'delay_js',
            'instant_page', 'youtube_placeholder', 'script_strategy_async', 'heartbeat_control',
            'heartbeat_frontend', 'disable_cart_fragments', 'local_google_fonts', 'lazyload_css_bg',
            'auto_add_alt', 'disable_self_pingbacks', 'limit_post_search', 'disable_woo_widgets',
            'unload_cf7', 'unload_woo_scripts', 'disable_gutenberg_css',
            'video_lazyload', 'bg_cdn_rewrite', 'adaptive_images', 'webp_adaptive', 'lossy_compression',
            'advanced_compat_override', 'guardrail_debug',
            'compatibility_profile', 'guardrail_log_sample_rate', 'guardrail_log_retention', 'guardrail_feature_overrides'
        ];

        foreach($all_keys as $key) {
            $default_options[$key] = 0;
        }

        $default_options['compatibility_profile'] = 'balanced';
        $default_options['guardrail_log_sample_rate'] = 100;
        $default_options['guardrail_log_retention'] = 200;
        $default_options['guardrail_feature_overrides'] = '';

        // Base config for all
        $new = [
            'disable_emoji' => 1,
            'disable_embeds' => 1,
            'limit_revisions' => 1,
            'autosave_control' => 1,
            'schedule_cleanup' => 1
        ];

        if($preset === 'advanced' || $preset === 'promax') {
            $new['lazyload_iframe'] = 1;
            $new['preload_fonts'] = 1;
            $new['preload_featured_image'] = 1;
            $new['webp_upload'] = 1;
            $new['disable_big_images'] = 1;
            $new['remove_ver'] = 1;
            $new['disable_xmlrpc'] = 1;
            $new['disable_rest_api'] = 1;
            // Safe delay JS list
            $new['delay_js'] = 1;
        }

        if($preset === 'promax') {
            $new['instant_page'] = 1;
            $new['youtube_placeholder'] = 1;
            $new['script_strategy_async'] = 1;
            $new['heartbeat_control'] = 1;
            $new['heartbeat_frontend'] = 1;
            $new['disable_cart_fragments'] = 1;
            $new['video_lazyload'] = 1;
            $new['adaptive_images'] = 1;
            $new['webp_adaptive'] = 1;
        }

        // Merge defaults with new preset settings, preserving other unrelated settings if any
        $final = array_merge($current, $default_options, $new);

        // Preserve guardrail defaults for new installs while not forcing old behavior changes
        if ( empty( $current['compatibility_profile'] ) ) {
            $final['compatibility_profile'] = 'balanced';
        }
        if ( ! isset( $final['guardrail_log_sample_rate'] ) ) {
            $final['guardrail_log_sample_rate'] = 100;
        }
        if ( ! isset( $final['guardrail_log_retention'] ) ) {
            $final['guardrail_log_retention'] = 200;
        }
        if ( ! isset( $final['guardrail_feature_overrides'] ) ) {
            $final['guardrail_feature_overrides'] = '';
        }

        update_option($this->option_name, $final);

        wp_send_json_success( __( 'Preset applied! Reloading...', 'pls-optimize' ) );
    }

    public function ajax_save_asset_settings() {
        check_ajax_referer('pls_admin_nonce', 'nonce');
        if(!current_user_can('manage_options')) wp_send_json_error();

        $settings = isset($_POST['settings']) ? $_POST['settings'] : [];
        update_option( 'pls_opt_script_manager_settings', $settings );
        wp_send_json_success();
    }

    public function ajax_reset_captured_assets() {
        check_ajax_referer('pls_admin_nonce', 'nonce');
        if(!current_user_can('manage_options')) wp_send_json_error();

        delete_option( 'pls_opt_captured_assets' );
        wp_send_json_success();
    }
    /**
     * Helper to render fields for a specific section manually
     * replacing do_settings_sections() to have full control over layout
     */
    private function render_section_fields( $page ) {
        global $wp_settings_fields;

        if ( ! isset( $wp_settings_fields[ $page ] ) ) {
            return;
        }

        foreach ( $wp_settings_fields[ $page ] as $section ) {
            foreach ( $section as $field ) {
                call_user_func( $field['callback'], $field['args'] );
            }
        }
    }

    public function sanitize_settings( $input ) {
        $current = get_option( $this->option_name, array() );
        $input = is_array( $input ) ? $input : array();
        $sanitized = array_merge( is_array( $current ) ? $current : array(), $input );

        $checkbox_fields = PLS_Settings_Schema::checkbox_keys();

        foreach ( $checkbox_fields as $field ) {
            $sanitized[ $field ] = ! empty( $input[ $field ] ) ? 1 : 0;
        }

        $allowed_profiles = array( 'safe', 'balanced', 'aggressive' );
        $profile = isset( $input['compatibility_profile'] ) ? sanitize_key( $input['compatibility_profile'] ) : '';

        if ( '' === $profile ) {
            if ( isset( $current['compatibility_profile'] ) ) {
                $profile = sanitize_key( $current['compatibility_profile'] );
            } else {
                $profile = 'balanced';
            }
        }

        if ( ! in_array( $profile, $allowed_profiles, true ) ) {
            $profile = 'balanced';
        }
        $sanitized['compatibility_profile'] = $profile;

        $sample_rate = isset( $input['guardrail_log_sample_rate'] ) ? intval( $input['guardrail_log_sample_rate'] ) : ( isset( $current['guardrail_log_sample_rate'] ) ? intval( $current['guardrail_log_sample_rate'] ) : 100 );
        $sanitized['guardrail_log_sample_rate'] = max( 0, min( 100, $sample_rate ) );

        $retention = isset( $input['guardrail_log_retention'] ) ? intval( $input['guardrail_log_retention'] ) : ( isset( $current['guardrail_log_retention'] ) ? intval( $current['guardrail_log_retention'] ) : 200 );
        $sanitized['guardrail_log_retention'] = max( 20, min( 1000, $retention ) );

        if ( isset( $input['guardrail_feature_overrides'] ) ) {
            $sanitized['guardrail_feature_overrides'] = sanitize_textarea_field( $input['guardrail_feature_overrides'] );
        } elseif ( ! isset( $sanitized['guardrail_feature_overrides'] ) ) {
            $sanitized['guardrail_feature_overrides'] = '';
        }

        return $sanitized;
    }
}
