<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PLS_Module_Frontend {

    use PLS_Guardrail_Aware;

    private const LCP_RATE_LIMIT_MAX_REQUESTS = 10;
    private const LCP_RATE_LIMIT_WINDOW_SECONDS = 600;
    private const LCP_RATE_LIMIT_LOCK_TTL_SECONDS = 5;
    private const LCP_RATE_LIMIT_LOCK_BACKOFF_MS = array( 50, 100, 200 );

    private $options;
    private $delay_guardrail_adjustments = array();
    private $prefetch_mode = 'normal';
    private $allow_prefetch_features = true;
    private $allow_lcp_learning_write = true;

    public function __construct() {
        $this->options = get_option( 'pls_opt_settings' );

        // Safe Mode Check (v1.3.1) (Kiểm tra Chế độ an toàn v1.3.1)
        if ( PLS_Util::is_safe_mode() ) {
            return;
        }

        $delay_guardrail = $this->get_guardrail_decision( 'delay_js' );
        if ( 'deny' === $delay_guardrail['decision'] ) {
            $this->options['delay_js'] = 0;
            $this->options['js_priority_loader'] = 0;
        } elseif ( ! empty( $delay_guardrail['adjustments'] ) && is_array( $delay_guardrail['adjustments'] ) ) {
            $this->delay_guardrail_adjustments = $delay_guardrail['adjustments'];
        }

        $prefetch_guardrail = $this->get_guardrail_decision( 'speculation_prefetch' );
        if ( 'deny' === $prefetch_guardrail['decision'] ) {
            $this->allow_prefetch_features = false;
            $this->options['instant_page'] = 0;
            $this->options['speculation_rules'] = 0;
        } else {
            if ( ! empty( $prefetch_guardrail['adjustments']['prefetch_mode'] ) ) {
                $this->prefetch_mode = sanitize_key( $prefetch_guardrail['adjustments']['prefetch_mode'] );
            }
        }

        $lcp_guardrail = $this->get_guardrail_decision( 'lcp_learning_write' );
        if ( 'deny' === $lcp_guardrail['decision'] ) {
            $this->allow_lcp_learning_write = false;
        }

        if ( ! empty( $this->options['lazyload_iframe'] ) ) {
            add_filter( 'the_content', [ $this, 'lazyload_iframe' ], 20 );
        }

        if ( ! empty( $this->options['preload_fonts'] ) ) {
            add_action( 'wp_head', [ $this, 'preload_google_fonts' ], 0 );
            add_filter( 'style_loader_src', [ $this, 'google_fonts_display_swap' ], 10, 2 );
        }

        if ( ! empty( $this->options['auto_font_display'] ) ) {
            if ( defined( 'PLS_USE_LEGACY_BUFFER' ) && PLS_USE_LEGACY_BUFFER ) {
                add_action( 'wp_head', [ $this, 'start_font_display_buffer' ], 0 );
            } else {
                PLS_Html_Pipeline::add_transform( [ $this, 'font_display_swap_callback' ], 40 );
            }
        }

        if ( ! empty( $this->options['preload_custom_fonts'] ) ) {
            add_action( 'wp_head', [ $this, 'preload_custom_fonts' ], 5 );
        }

        if ( ! empty( $this->options['delay_js'] ) ) {
            add_filter( 'script_loader_tag', [ $this, 'delay_non_critical_js' ], 10, 3 );
            add_action( 'wp_footer', [ $this, 'print_delay_js_runner' ], 99999 ); // Late priority
        }

        if ( ! empty( $this->options['optimize_lcp'] ) ) {
            add_filter( 'the_content', [ $this, 'optimize_lcp_in_content' ], PHP_INT_MAX );
        }

        if ( ! empty( $this->options['preload_featured_image'] ) ) {
            add_action( 'wp_head', [ $this, 'preload_featured_image' ], 1 );
        }

        if ( $this->allow_prefetch_features && ! empty( $this->options['instant_page'] ) ) {
            add_action( 'wp_footer', [ $this, 'print_instant_page_script' ] );
        }

        if ( $this->allow_prefetch_features && ! empty( $this->options['speculation_rules'] ) ) {
            add_action( 'wp_head', [ $this, 'print_speculation_rules' ] );
        }

        if ( ! empty( $this->options['optimize_lcp'] ) ) {
            add_action( 'wp_head', [ $this, 'print_device_hint_script' ], 1 );
            add_action( 'wp_footer', [ $this, 'print_lcp_detector_script' ] );
            add_action( 'wp_ajax_pls_save_lcp', [ $this, 'ajax_save_lcp' ] );
            add_action( 'wp_ajax_nopriv_pls_save_lcp', [ $this, 'ajax_save_lcp' ] );
            add_action( 'wp_head', [ $this, 'output_lcp_preload' ], 2 );
        }

        if ( ! empty( $this->options['guardrail_debug'] ) ) {
            add_action( 'wp_ajax_pls_clear_guardrail_logs', [ $this, 'ajax_clear_guardrail_logs' ] );
        }

        if ( ! empty( $this->options['localize_external_scripts'] ) ) {
            add_filter( 'script_loader_src', [ $this, 'localize_scripts_filter' ], 10, 2 );
            add_action( 'admin_init', [ $this, 'handle_manual_script_update' ] );
            add_action( 'pls_daily_script_refresh', [ $this, 'refresh_localized_scripts' ] );

            if ( ! wp_next_scheduled( 'pls_daily_script_refresh' ) ) {
                wp_schedule_event( time(), 'daily', 'pls_daily_script_refresh' );
            }
        }

        if ( ! empty( $this->options['youtube_placeholder'] ) ) {
            add_filter( 'the_content', [ $this, 'replace_youtube_with_placeholder' ], 20 );
            add_action( 'wp_footer', [ $this, 'print_youtube_placeholder_script' ] );
        }

        // Script Manager (v1.3.1)
        add_action( 'wp_enqueue_scripts', [ $this, 'asset_manager_logic' ], 9999 );

        if ( ! empty( $this->options['dom_smart_strip'] ) ) {
            add_filter( 'the_content', [ $this, 'dom_smart_strip_content' ], 99 );
            if ( defined( 'PLS_USE_LEGACY_BUFFER' ) && PLS_USE_LEGACY_BUFFER ) {
                add_action( 'template_redirect', [ $this, 'start_output_buffer_cleanup' ], 0 );
            } else {
                PLS_Html_Pipeline::add_transform( [ $this, 'output_buffer_cleanup_callback' ], 50 );
            }
        }

        if ( ! empty( $this->options['dom_monitor_heatmap'] ) ) {
            add_action( 'wp_footer', [ $this, 'print_dom_heatmap_script' ] );
            add_action( 'admin_bar_menu', [ $this, 'add_dom_stats_to_admin_bar' ], 999 );
        }

        // Performance Vitals Tracking (v1.3.6)
        add_action( 'wp_footer', [ $this, 'print_performance_tracking_script' ], 9999 );

        if ( ! empty( $this->options['auto_variable_fonts'] ) ) {
            add_filter( 'style_loader_src', [ $this, 'convert_google_fonts_to_variable' ], 20, 2 );
        }
    }

    public function print_speculation_rules() {
        if ( is_admin() || is_user_logged_in() || ! $this->allow_prefetch_features ) return;

        $eagerness = 'moderate';
        if ( 'conservative' === $this->prefetch_mode ) {
            $eagerness = 'conservative';
        }
        ?>
        <script>
        // Check for Speculation Rules support
        if (HTMLScriptElement.supports && HTMLScriptElement.supports('speculationrules')) {
            const specScript = document.createElement('script');
            specScript.type = 'speculationrules';
            specScript.textContent = JSON.stringify({
                "prerender": [
                    {
                        "where": {
                            "and": [
                                { "href_matches": "/*" },
                                { "not": { "href_matches": ["/wp-admin/*", "/*\\?*", "/*logout*", "/*cart*", "/*checkout*"] } },
                                { "not": { "selector_matches": ".no-prerender" } }
                            ]
                        },
                        "eagerness": "<?php echo esc_js( $eagerness ); ?>"
                    }
                ]
            });
            document.head.appendChild(specScript);
        }
        </script>
        <?php
    }

    // Legacy only (PLS_USE_LEGACY_BUFFER) — remove after staging sign-off of PLS_Html_Pipeline.
    public function start_font_display_buffer() {
        ob_start( [ $this, 'font_display_swap_callback' ] );
    }

    public function font_display_swap_callback( $buffer ) {
        return preg_replace( '/@font-face\s*{([^}]*)}/i', '@font-face {$1 font-display: swap;}', $buffer );
    }

    // Legacy only (PLS_USE_LEGACY_BUFFER) — remove after staging sign-off of PLS_Html_Pipeline.
    public function start_output_buffer_cleanup() {
        if ( is_admin() ) return;
        ob_start( [ $this, 'output_buffer_cleanup_callback' ] );
    }

    public function output_buffer_cleanup_callback( $buffer ) {
        if ( empty( $buffer ) ) return $buffer;

        // 1. Strip Empty Nodes (Medium Strip - includes tags with attributes if they are empty)
        // We exclude common script placeholders or specialized tags
        $buffer = preg_replace('/<(div|span|p)[^>]*>\s*<\/\1>/i', '', $buffer);

        // 2. Strip HTML Comments (except IE conditional comments)
        $buffer = preg_replace('/<!--(?!\s*\[if\s+[^\]]+\])[^>]*-->/s', '', $buffer);

        return $buffer;
    }

    public function dom_smart_strip_content( $content ) {
        if ( is_admin() ) return $content;

        // Content-specific strip (redundant wrappers)
        $content = preg_replace('/<div[^>]*>\s*<div>\s*<div>\s*(.*?)\s*<\/div>\s*<\/div>\s*<\/div>/is', '<div>$1</div>', $content);

        return $content;
    }

    public function print_dom_heatmap_script() {
        if ( ! current_user_can( 'manage_options' ) ) return;
        ?>
        <script id="pls-dom-heatmap">
        (function() {
            window.addEventListener('load', function() {
                const nodes = document.getElementsByTagName('*');
                const totalNodes = nodes.length;
                let maxDepth = 0;

                function getDepth(el) {
                    let depth = 0;
                    while (el.parentNode) {
                        el = el.parentNode;
                        depth++;
                    }
                    return depth;
                }

                // Calculate max depth
                for (let i = 0; i < nodes.length; i++) {
                    const depth = getDepth(nodes[i]);
                    if (depth > maxDepth) maxDepth = depth;
                }

                // Update Admin Bar if exists
                const nodeItem = document.getElementById('wp-admin-bar-pls-dom-stats');
                const domLabel = <?php echo wp_json_encode( __( 'DOM', 'pls-optimize' ) ); ?>;
                const depthLabel = <?php echo wp_json_encode( __( 'Depth', 'pls-optimize' ) ); ?>;
                if (nodeItem) {
                    const color = totalNodes > 3000 ? '#ef4444' : (totalNodes > 1500 ? '#f59e0b' : '#10b981');
                    nodeItem.innerHTML = `<span class="ab-icon dashicons-performance"></span><span class="ab-label" style="color:${color} !important">${domLabel}: ${totalNodes.toLocaleString()} | ${depthLabel}: ${maxDepth}</span>`;
                }

                // Heatmap logic (Find containers with most children)
                const heatmap = [];
                const containers = document.querySelectorAll('div, section, article, header, footer');
                containers.forEach(c => {
                    const count = c.getElementsByTagName('*').length;
                    if (count > 100) {
                        heatmap.push({
                            tag: c.tagName.toLowerCase(),
                            id: c.id ? '#' + c.id : '',
                            class: c.className ? '.' + c.className.split(' ').join('.') : '',
                            count: count
                        });
                    }
                });

                heatmap.sort((a, b) => b.count - a.count);
                window.pls_dom_heatmap = heatmap.slice(0, 5);
            });
        })();
        </script>
        <?php
    }

    public function add_dom_stats_to_admin_bar( $wp_admin_bar ) {
        if ( is_admin() || ! current_user_can( 'manage_options' ) ) return;

        $wp_admin_bar->add_node([
            'id'    => 'pls-dom-stats',
            'title' => '<span class="ab-icon dashicons-performance"></span><span class="ab-label">' . __( 'Calculating DOM...', 'pls-optimize' ) . '</span>',
            'href'  => '#',
            'meta'  => [ 'class' => 'pls-dom-stats-node' ]
        ]);

        $wp_admin_bar->add_node([
            'id'     => 'pls-dom-heatmap-list',
            'parent' => 'pls-dom-stats',
            'title'  => __( 'Heaviest Containers:', 'pls-optimize' ),
        ]);
    }

    public function print_performance_tracking_script() {
        if ( is_admin() ) return;
        ?>
        <script id="pls-perf-tracker">
        (function() {
            if (!window.PerformanceObserver || !window.pls_view_id) return;

            const metrics = {
                id: window.pls_view_id,
                ttfb: 0,
                fcp: 0,
                lcp: 0,
                cls: 0,
                dom_nodes: document.getElementsByTagName('*').length
            };

            // TTFB
            const navEntry = performance.getEntriesByType('navigation')[0];
            if (navEntry) {
                metrics.ttfb = Math.round(navEntry.responseStart - navEntry.requestStart);
            }

            // FCP & LCP & CLS
            const observer = new PerformanceObserver((list) => {
                list.getEntries().forEach((entry) => {
                    if (entry.name === 'first-contentful-paint') {
                        metrics.fcp = Math.round(entry.startTime);
                    }
                    if (entry.entryType === 'largest-contentful-paint') {
                        metrics.lcp = Math.round(entry.startTime);
                    }
                    if (entry.entryType === 'layout-shift' && !entry.hadRecentInput) {
                        metrics.cls += entry.value;
                    }
                });
            });

            observer.observe({ type: 'paint', buffered: true });
            observer.observe({ type: 'largest-contentful-paint', buffered: true });
            observer.observe({ type: 'layout-shift', buffered: true });

            // Send data on visibility change or before unload
            let sent = false;
            const sendMetrics = () => {
                if (sent) return;
                sent = true;

                const body = new URLSearchParams({
                    action: 'pls_save_perf_metrics',
                    nonce: '<?php echo esc_js( wp_create_nonce( 'pls_perf_metrics_nonce' ) ); ?>',
                    id: metrics.id,
                    ttfb: metrics.ttfb,
                    fcp: metrics.fcp,
                    lcp: metrics.lcp,
                    cls: metrics.cls.toFixed(4),
                    dom_nodes: metrics.dom_nodes
                });

                if (navigator.sendBeacon) {
                    navigator.sendBeacon('<?php echo esc_url( admin_url('admin-ajax.php') ); ?>', body);
                } else {
                    fetch('<?php echo esc_url( admin_url('admin-ajax.php') ); ?>', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: body,
                        keepalive: true
                    });
                }
            };

            window.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'hidden') sendMetrics();
            });
            window.addEventListener('pagehide', sendMetrics);
        })();
        </script>
        <?php
    }

    public function convert_google_fonts_to_variable( $src, $handle ) {
        if ( strpos( $src, 'fonts.googleapis.com/css' ) !== false ) {
            // Check if already v2
            if ( strpos( $src, 'css2' ) === false ) {
                // Map v1 to v2 Variable
                // Example: family=Montserrat:400,700 -> family=Montserrat:wght@100..900
                preg_match( '/family=([^&:]+)/i', $src, $m );
                if ( isset($m[1]) ) {
                    $family = $m[1];
                    // Pre-defined list of common fonts that support Variable
                    $variable_safe = ['Montserrat', 'Roboto', 'Open+Sans', 'Lato', 'Oswald', 'Source+Sans+Pro', 'Raleway', 'Inter'];
                    if ( in_array( str_replace('+', ' ', $family), array_map(function($f){ return str_replace('+', ' ', $f); }, $variable_safe) ) ) {
                        return "https://fonts.googleapis.com/css2?family={$family}:wght@100..900&display=swap";
                    }
                }
            }
        }
        return $src;
    }

    /**
     * Asset Manager Logic: Capture and Dequeue (v1.3.1)
     */
    public function asset_manager_logic() {
        if ( is_admin() ) return;

        $settings = get_option( 'pls_opt_script_manager_settings', [] );
        if ( empty( $settings ) && ! current_user_can( 'manage_options' ) ) return;

        // 1. Dequeue logic
        foreach ( $settings as $handle => $data ) {
            if ( isset( $data['status'] ) && $data['status'] === 'off' ) {
                if ( isset( $data['type'] ) && $data['type'] === 'style' ) {
                    wp_dequeue_style( $handle );
                    wp_deregister_style( $handle );
                } else {
                    wp_dequeue_script( $handle );
                    wp_deregister_script( $handle );
                }
            }
        }

        // 2. Capture logic (only for admins to populate the list)
        if ( current_user_can( 'manage_options' ) ) {
            add_action( 'wp_footer', [ $this, 'capture_enqueued_assets' ], 9999 );
        }
    }

    public function capture_enqueued_assets() {
        global $wp_scripts, $wp_styles;

        $captured = get_option( 'pls_opt_captured_assets', [] );
        $new_captured = $captured;

        // Helper to determine source
        $get_source = function( $src ) {
            if ( strpos( $src, 'wp-content/plugins/' ) !== false ) {
                preg_match( '/plugins\/([^\/]+)/', $src, $m );
                return 'plugin:' . ( isset( $m[1] ) ? $m[1] : 'unknown' );
            }
            if ( strpos( $src, 'wp-content/themes/' ) !== false ) {
                return 'theme';
            }
            return 'core';
        };

        // Scripts
        foreach ( $wp_scripts->done as $handle ) {
            if ( ! isset( $wp_scripts->registered[$handle] ) ) continue;
            $src = $wp_scripts->registered[$handle]->src;
            if ( ! $src ) continue;

            $new_captured[$handle] = [
                'type'   => 'script',
                'src'    => $src,
                'source' => $get_source( $src )
            ];
        }

        // Styles
        foreach ( $wp_styles->done as $handle ) {
            if ( ! isset( $wp_styles->registered[$handle] ) ) continue;
            $src = $wp_styles->registered[$handle]->src;
            if ( ! $src ) continue;

            $new_captured[$handle] = [
                'type'   => 'style',
                'src'    => $src,
                'source' => $get_source( $src )
            ];
        }

        if ( $new_captured !== $captured ) {
            update_option( 'pls_opt_captured_assets', $new_captured );
        }
    }

    public function optimize_lcp_in_content( $content ) {
        if ( is_admin() ) {
            return $content;
        }

        $device = isset($_COOKIE['pls_device']) ? sanitize_key( wp_unslash( $_COOKIE['pls_device'] ) ) : (wp_is_mobile() ? 'mobile' : 'desktop');
        $data = get_post_meta(get_the_ID(), '_pls_lcp_data', true);

        $lcp_url = '';
        if (is_array($data) && !empty($data[$device])) {
            $lcp_url = $data[$device];
        }

        $selector = isset( $this->options['lcp_selector'] ) ? trim( $this->options['lcp_selector'] ) : '';
        $found = false;

        $content = preg_replace_callback( '/<img([^>]*)>/i', function( $matches ) use ( $selector, $lcp_url, &$found ) {
            if ( $found ) {
                return $matches[0];
            }

            $attrs = $matches[1];
            $is_target = false;

            if ($lcp_url) {
                if (strpos($attrs, $lcp_url) !== false) {
                    $is_target = true;
                }
            } elseif ( empty( $selector ) ) {
                $is_target = true; // First image
            } else {
                // Simple check: if selector key exists in attributes
                $clean_selector = ltrim( $selector, '.#' );
                if ( strpos( $attrs, $clean_selector ) !== false ) {
                    $is_target = true;
                }
            }

            if ( $is_target ) {
                $found = true;

                // Handle self-closing slash
                $attrs = rtrim( $attrs );
                $closing_slash = '';
                if ( substr( $attrs, -1 ) === '/' ) {
                    $attrs = substr( $attrs, 0, -1 );
                    $closing_slash = ' /';
                }

                // Clean existing attributes to avoid duplicates or messy HTML
                $attrs = preg_replace( '/\s+loading=[\'"]lazy[\'"]/i', '', $attrs );
                $attrs = preg_replace( '/\s+fetchpriority=[\'"][^\'"]+[\'"]/i', '', $attrs );
                $attrs = preg_replace( '/\s+decoding=[\'"][^\'"]+[\'"]/i', '', $attrs );

                // Add new attributes with proper spacing
                $attrs .= ' fetchpriority="high" loading="eager" decoding="async"';

                return '<img ' . ltrim($attrs) . $closing_slash . '>';
            }

            return $matches[0];
        }, $content );

        return $content;
    }

    public function lazyload_iframe( $content ) {
        if ( false === strpos( $content, '<iframe' ) ) {
            return $content;
        }
        // Add loading="lazy" if not present
        // Add decoding="async" to images if present within content too? (Just focused on iframe as per function name)
        $content = preg_replace_callback( '/<iframe([^>]*)>/i', function( $matches ) {
            $attrs = $matches[1];
            if ( stripos( $attrs, 'loading=' ) === false ) {
                $attrs .= ' loading="lazy"';
            }
            return '<iframe' . $attrs . '>';
        }, $content );

        return $content;
    }

    public function preload_google_fonts() {
        if ( is_admin() ) {
            return;
        }
        echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
        echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
    }

    public function preload_custom_fonts() {
        if ( is_admin() || empty( $this->options['preload_custom_fonts'] ) ) {
            return;
        }

        $fonts = explode( "\n", $this->options['preload_custom_fonts'] );
        foreach ( $fonts as $font ) {
            $font = trim( $font );
            if ( empty( $font ) ) continue;

            // Determine mime type based on extension
            $ext = pathinfo( $font, PATHINFO_EXTENSION );
            $mime = 'font/woff2'; // Default
            if ( $ext === 'woff' ) $mime = 'font/woff';
            if ( $ext === 'ttf' ) $mime = 'font/ttf';
            if ( $ext === 'otf' ) $mime = 'font/otf';

            echo '<link rel="preload" href="' . esc_url( $font ) . '" as="font" type="' . $mime . '" crossorigin>' . "\n";
        }
    }

    public function google_fonts_display_swap( $src, $handle ) {
        if ( strpos( $src, 'fonts.googleapis.com' ) !== false && strpos( $src, 'display=' ) === false ) {
            return add_query_arg( 'display', 'swap', $src );
        }
        return $src;
    }

    /**
     * Client-side Device Hint (v1.3.1)
     * Drops a cookie so PHP can know if it's mobile or desktop on the next hit
     */
    public function print_device_hint_script() {
        ?>
        <script id="pls-device-hint">
        (function() {
            var device = window.innerWidth < 768 ? 'mobile' : 'desktop';
            if (document.cookie.indexOf('pls_device=' + device) === -1) {
                document.cookie = "pls_device=" + device + ";path=/;max-age=2592000;SameSite=Lax";
            }
        })();
        </script>
        <?php
    }

    public function delay_non_critical_js( $tag, $handle, $src ) {
        if ( is_admin() || isset( $_GET['ux_builder'] ) || isset( $_GET['elementor-preview'] ) ) {
            return $tag;
        }

        // Get user settings
        $delay_list_raw = isset( $this->options['delay_js_list'] ) ? $this->options['delay_js_list'] : '';
        $exclude_list_raw = isset( $this->options['delay_js_exclusions'] ) ? $this->options['delay_js_exclusions'] : '';

        // Process lists
        $user_delay_patterns = array_filter( array_map( 'trim', explode( "\n", $delay_list_raw ) ) );
        $user_exclude_patterns = array_filter( array_map( 'trim', explode( "\n", $exclude_list_raw ) ) );

        // Default exclusions (ALWAYS exclude these to prevent breakage)
        $default_exclusions = [
            'jquery.min.js', 'jquery.js', 'jquery-migrate',
            'wc-cart-fragments', 'wc-add-to-cart', 'cart-fragments',
            'elementor', 'elementor-pro' // Exclude page builders core
        ];

        $guardrail_exclusions = array();
        if ( ! empty( $this->delay_guardrail_adjustments['exempt_handles'] ) && is_array( $this->delay_guardrail_adjustments['exempt_handles'] ) ) {
            $guardrail_exclusions = array_map( 'trim', $this->delay_guardrail_adjustments['exempt_handles'] );
        }

        $exclusions = array_merge( $default_exclusions, $user_exclude_patterns, $guardrail_exclusions );

        // Check exclusions first
        foreach ( $exclusions as $ex ) {
             if ( strpos( $src, $ex ) !== false || strpos( $handle, $ex ) !== false ) { return $tag; }
        }

        // Default patterns to delay
        $default_patterns = [
            'youtube.com', 'youtu.be', 'facebook.net', 'connect.facebook.net',
            'google-analytics.com', 'googletagmanager.com', 'zalo.me', 'recaptcha',
            'fbevents.js', 'pixel', 'chat', 'livechat', 'tiktok', 'hotjar', 'drift'
        ];

        $patterns = array_merge( $default_patterns, $user_delay_patterns );

        $match = false;
        foreach ( $patterns as $p ) {
            if ( empty($p) ) continue;
            if ( strpos( $src, $p ) !== false || strpos( $handle, $p ) !== false ) {
                $match = true;
                break;
            }
        }

        if ( $match ) {
            $src_esc = esc_url( $src );
            // Use a custom type to prevent execution
            // We store it in a way that preserves order somewhat, but we'll use a smarter loader
            return '<script type="text/pls-delayed" data-pls-src="' . $src_esc . '"></script>';
        }

        return $tag;
    }

    public function print_delay_js_runner() {
        if ( is_admin() || isset( $_GET['ux_builder'] ) ) {
            return;
        }

        $priority_mode = ! empty( $this->options['js_priority_loader'] );
        $essential_keywords = ['nav', 'toggle', 'menu', 'search', 'dropdown', 'mobile'];
        if ( ! empty( $this->options['js_essential_keywords'] ) ) {
            $user_keywords = array_filter( array_map( 'trim', explode( "\n", $this->options['js_essential_keywords'] ) ) );
            $essential_keywords = array_merge( $essential_keywords, $user_keywords );
        }
        $essential_json = json_encode( $essential_keywords );
        ?>
        <script>
        (function() {
            var loaded = false;
            var scripts = document.querySelectorAll('script[type="text/pls-delayed"]');
            var isPriority = <?php echo $priority_mode ? 'true' : 'false'; ?>;
            var essentialKeys = <?php echo $essential_json; ?>;

            function loadDelayedScripts() {
                if (loaded) return;
                loaded = true;

                var scriptList = Array.from(scripts);
                var essential = [];
                var background = [];

                if (isPriority) {
                    scriptList.forEach(function(s) {
                        var src = s.getAttribute('data-pls-src') || '';
                        var isEssential = essentialKeys.some(function(k) { return src.toLowerCase().includes(k.toLowerCase()); });
                        if (isEssential) essential.push(s);
                        else background.push(s);
                    });
                } else {
                    essential = scriptList;
                }

                function loadNextScript(list, index, callback) {
                    if (index >= list.length) {
                        if (callback) callback();
                        return;
                    }

                    var s = list[index];
                    var src = s.getAttribute('data-pls-src');

                    if (!src) {
                        loadNextScript(list, index + 1, callback);
                        return;
                    }

                    var n = document.createElement('script');
                    n.src = src;
                    n.async = false;

                    n.onload = function() {
                        loadNextScript(list, index + 1, callback);
                    };

                    n.onerror = function() {
                        console.error('PLS Optimize: Failed to load ' + src);
                        loadNextScript(list, index + 1, callback);
                    };

                    document.body.appendChild(n);
                    if(s.parentNode) s.parentNode.removeChild(s);
                }

                // Phase 1: Essential
                loadNextScript(essential, 0, function() {
                    var event = new Event('pls_essential_loaded');
                    window.dispatchEvent(event);

                    if (isPriority && background.length > 0) {
                        // Phase 2: Background (Delay 2.5s)
                        setTimeout(function() {
                            loadNextScript(background, 0, function() {
                                var event = new Event('pls_scripts_loaded');
                                window.dispatchEvent(event);
                            });
                        }, 2500);
                    } else {
                        var event = new Event('pls_scripts_loaded');
                        window.dispatchEvent(event);
                    }
                });

                // Remove listeners
                var events = ['mousemove', 'touchstart', 'scroll', 'keydown', 'click'];
                events.forEach(function(e) {
                    window.removeEventListener(e, loadDelayedScripts, {passive: true});
                });
            }

            var events = ['mousemove', 'touchstart', 'scroll', 'keydown', 'click'];
            events.forEach(function(e) {
                window.addEventListener(e, loadDelayedScripts, {passive: true});
            });

            setTimeout(loadDelayedScripts, 9000);
        })();
        </script>
        <?php
    }

    public function preload_featured_image() {
        // 1. Manual Preload Images (Prioritize these)
        if ( ! empty( $this->options['preload_manual_images'] ) ) {
            $manual_images = explode( "\n", $this->options['preload_manual_images'] );
            foreach ( $manual_images as $img_url ) {
                $img_url = trim( $img_url );
                if ( ! empty( $img_url ) ) {
                    echo '<link rel="preload" as="image" href="' . esc_url( $img_url ) . '">' . "\n";
                }
            }
        }

        // 2. Featured Image (Single Post/Page)
        if ( is_singular() ) {
            global $post;
            $image_id = 0;

            if ( has_post_thumbnail( $post->ID ) ) {
                $image_id = get_post_thumbnail_id( $post->ID );
            } else {
                // Try to find first image in content if no featured image
                if ( preg_match( '/<img.+src=[\'"]([^\'"]+)[\'"].*>/i', $post->post_content, $matches ) ) {
                    // This is just a URL, so we can only preload the src, no srcset magic here
                    echo '<link rel="preload" as="image" href="' . esc_url( $matches[1] ) . '" fetchpriority="high">' . "\n";
                    return;
                }
            }

            if ( $image_id ) {
                $image_src = wp_get_attachment_image_src( $image_id, 'full' );
                $image_srcset = wp_get_attachment_image_srcset( $image_id, 'full' );
                $image_sizes = wp_get_attachment_image_sizes( $image_id, 'full' );

                if ( $image_src ) {
                    echo '<link rel="preload" as="image" href="' . esc_url( $image_src[0] ) . '" fetchpriority="high"';
                    if ( $image_srcset ) {
                        echo ' imagesrcset="' . esc_attr( $image_srcset ) . '"';
                    }
                    if ( $image_sizes ) {
                        echo ' imagesizes="' . esc_attr( $image_sizes ) . '"';
                    }
                    echo '>' . "\n";

                    // Disable Lazyload for this image
                    add_filter( 'wp_get_attachment_image_attributes', function( $attr, $attachment, $size ) use ( $image_id ) {
                        if ( $attachment->ID == $image_id ) {
                            $attr['loading'] = 'eager'; // Force eager loading
                            $attr['fetchpriority'] = 'high'; // Add priority
                            // Remove any lazyload classes if plugins add them via filters
                            if ( isset( $attr['class'] ) ) {
                                $attr['class'] = str_replace( 'lazy', '', $attr['class'] );
                            }
                        }
                        return $attr;
                    }, 99, 3 );
                }
            }
        }
    }

    public function print_instant_page_script() {
        if ( is_admin() || is_user_logged_in() || ! $this->allow_prefetch_features ) {
            return;
        }
        ?>
        <script>
        (function() {
            var links = document.querySelectorAll('a');
            var timer;

            function prefetch(href) {
                if (!href) return;
                var id = 'prefetch-' + href;
                if (!document.getElementById(id)) {
                    var linkTag = document.createElement('link');
                    linkTag.id = id;
                    linkTag.rel = 'prefetch';
                    linkTag.href = href;
                    document.head.appendChild(linkTag);
                }
            }

            links.forEach(function(link) {
                link.addEventListener('mouseenter', function() {
                    var href = link.getAttribute('href');

                    // Basic checks
                    if (!href || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:')) return;
                    if (link.origin !== window.location.origin) return; // Only internal links

                    // Exclude admin, logout, and file extensions
                    if (href.indexOf('/wp-admin') !== -1 || href.indexOf('logout') !== -1) return;
                    if (href.match(/\.(jpg|jpeg|png|gif|webp|pdf|zip|rar)$/i)) return;

                    timer = setTimeout(function() {
                        prefetch(href);
                    }, 65);
                });

                link.addEventListener('mouseleave', function() {
                    clearTimeout(timer);
                });

                // Instant Click (v1.3.0)
                link.addEventListener('mousedown', function() {
                    var href = link.getAttribute('href');
                    if (!href || href.startsWith('#') || link.origin !== window.location.origin) return;
                    prefetch(href);
                }, {passive: true});
            });
        })();
        </script>
        <?php
    }

    public function replace_youtube_with_placeholder( $content ) {
        if ( is_admin() || isset( $_GET['ux_builder'] ) || isset( $_GET['elementor-preview'] ) ) {
            return $content;
        }

        // Regex to find Youtube iframes
        // This is a basic implementation. A robust one would handle various iframe formats.
        if ( preg_match_all( '/<iframe[^>]+src=[\'"](?:https?:)?\/\/(?:www\.)?(?:youtube\.com\/embed\/|youtu\.be\/)([\w\-]+)[\'"][^>]*><\/iframe>/i', $content, $matches ) ) {
            foreach ( $matches[0] as $key => $iframe ) {
                $video_id = $matches[1][$key];
                $thumbnail = "https://i.ytimg.com/vi/$video_id/hqdefault.jpg";

                // Extract width and height if present
                $width = '560';
                $height = '315';
                if ( preg_match( '/width=[\'"](\d+)[\'"]/', $iframe, $w_match ) ) $width = $w_match[1];
                if ( preg_match( '/height=[\'"](\d+)[\'"]/', $iframe, $h_match ) ) $height = $h_match[1];

                $placeholder = '<div class="pls-yt-placeholder" data-id="' . $video_id . '" style="width:' . $width . 'px; height:' . $height . 'px; background-image:url(' . $thumbnail . '); position:relative; cursor:pointer; background-size:cover; background-position:center;">';
                $placeholder .= '<div style="position:absolute; top:50%; left:50%; transform:translate(-50%, -50%); width:68px; height:48px; background:rgba(33,33,33,0.8); border-radius:12px; display:flex; align-items:center; justify-content:center;">';
                $placeholder .= '<div style="width:0; height:0; border-top:10px solid transparent; border-bottom:10px solid transparent; border-left:15px solid #fff;"></div>';
                $placeholder .= '</div></div>';

                $content = str_replace( $iframe, $placeholder, $content );
            }
        }
        return $content;
    }

    public function print_youtube_placeholder_script() {
        ?>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            var placeholders = document.querySelectorAll('.pls-yt-placeholder');
            placeholders.forEach(function(p) {
                p.addEventListener('click', function() {
                    var id = p.getAttribute('data-id');
                    var width = p.style.width;
                    var height = p.style.height;
                    var iframe = document.createElement('iframe');
                    iframe.setAttribute('src', 'https://www.youtube.com/embed/' + id + '?autoplay=1');
                    iframe.setAttribute('width', width);
                    iframe.setAttribute('height', height);
                    iframe.setAttribute('frameborder', '0');
                    iframe.setAttribute('allow', 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture');
                    iframe.setAttribute('allowfullscreen', '');
                    p.parentNode.replaceChild(iframe, p);
                });
            });
        });
        </script>
        <?php
    }

    public function print_lcp_detector_script() {
        if ( ! is_singular() || ! $this->allow_lcp_learning_write ) return;

        ?>
        <script>
        (function() {
            if (!window.PerformanceObserver) return;

            const observer = new PerformanceObserver((list) => {
                const entries = list.getEntries();
                const lastEntry = entries[entries.length - 1];
                if (lastEntry && lastEntry.url) {
                    var device = window.innerWidth < 768 ? 'mobile' : 'desktop';

                    // Send LCP URL to server
                    fetch('<?php echo esc_url( admin_url('admin-ajax.php') ); ?>', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: new URLSearchParams({
                            action: 'pls_save_lcp',
                            post_id: '<?php echo (int) get_the_ID(); ?>',
                            lcp_url: lastEntry.url,
                            device: device,
                            nonce: '<?php echo esc_js( wp_create_nonce( 'pls_lcp_nonce' ) ); ?>'
                        })
                    })
                    .then(function(response) {
                        return response.json().catch(function() { return null; });
                    })
                    .then(function(payload) {
                        if (!payload || payload.success !== false || !payload.data || payload.data.code !== 'pls_rate_limited') {
                            return;
                        }

                        var retryAfter = parseInt(payload.data.retry_after, 10);
                        if (!retryAfter || retryAfter < 1) {
                            retryAfter = 1;
                        }

                        console.warn('[PLS Optimize] LCP submit rate limited', payload.data.code, 'retry_after=' + retryAfter + 's');
                    })
                    .catch(function() {});
                    observer.disconnect();
                }
            });
            observer.observe({ type: 'largest-contentful-paint', buffered: true });
        })();
        </script>
        <?php
    }

    public function ajax_save_lcp() {
        if ( ! $this->allow_lcp_learning_write ) {
            wp_send_json_error( __( 'LCP learning disabled by guardrail', 'pls-optimize' ), 403 );
        }

        if ( ! check_ajax_referer( 'pls_lcp_nonce', 'nonce', false ) ) {
            wp_send_json_error( __( 'Invalid nonce', 'pls-optimize' ), 403 );
        }

        $post_id = isset( $_POST['post_id'] ) ? intval( $_POST['post_id'] ) : 0;
        $lcp_url = isset( $_POST['lcp_url'] ) ? esc_url_raw( wp_unslash( $_POST['lcp_url'] ) ) : '';
        $device  = isset( $_POST['device'] ) ? sanitize_key( wp_unslash( $_POST['device'] ) ) : 'desktop';

        if ( ! in_array( $device, array( 'desktop', 'mobile' ), true ) ) {
            $device = 'desktop';
        }

        if ( ! $post_id || empty( $lcp_url ) ) {
            wp_send_json_error( __( 'Missing required data', 'pls-optimize' ), 400 );
        }

        if ( ! filter_var( $lcp_url, FILTER_VALIDATE_URL ) ) {
            wp_send_json_error( __( 'Invalid URL', 'pls-optimize' ), 400 );
        }

        if ( ! get_post_status( $post_id ) ) {
            wp_send_json_error( __( 'Invalid post', 'pls-optimize' ), 404 );
        }

        $rate_limit = $this->evaluate_lcp_rate_limit( $post_id, $device );
        if ( ! $rate_limit['allowed'] ) {
            wp_send_json_error(
                array(
                    'code'        => 'pls_rate_limited',
                    'message'     => __( 'Too many LCP submissions. Please retry later.', 'pls-optimize' ),
                    'retry_after' => max( 1, intval( $rate_limit['retry_after'] ) ),
                ),
                429
            );
        }

        $data = get_post_meta( $post_id, '_pls_lcp_data', true );
        if ( ! is_array( $data ) ) {
            // Migrate old format if exists
            $old_val = get_post_meta( $post_id, '_pls_lcp_image_url', true );
            $data = $old_val ? array( 'desktop' => $old_val, 'mobile' => $old_val ) : array();
        }

        $data[ $device ] = $lcp_url;
        update_post_meta( $post_id, '_pls_lcp_data', $data );

        // Cleanup old meta
        delete_post_meta( $post_id, '_pls_lcp_image_url' );

        wp_send_json_success();
    }

    private function evaluate_lcp_rate_limit( $post_id, $device ) {
        $source   = $this->build_lcp_rate_limit_source( $post_id, $device );
        $lock_key = $this->get_lcp_rate_limit_lock_key( $source );

        if ( ! $this->acquire_lcp_rate_limit_lock( $lock_key ) ) {
            return array(
                'allowed'     => false,
                'retry_after' => 1,
            );
        }

        try {
            $bucket_key = $this->get_lcp_rate_limit_bucket_key( $source );
            $bucket     = $this->get_lcp_rate_limit_bucket( $bucket_key );
            $now        = time();

            if ( $bucket['reset_at'] <= $now ) {
                $bucket = array(
                    'count'    => 0,
                    'reset_at' => $now + self::LCP_RATE_LIMIT_WINDOW_SECONDS,
                );
            }

            if ( $bucket['count'] >= self::LCP_RATE_LIMIT_MAX_REQUESTS ) {
                return array(
                    'allowed'     => false,
                    'retry_after' => max( 1, $bucket['reset_at'] - $now ),
                );
            }

            $bucket['count']++;
            $ttl = max( 1, $bucket['reset_at'] - $now );
            $this->set_lcp_rate_limit_bucket( $bucket_key, $bucket, $ttl );

            return array(
                'allowed'     => true,
                'retry_after' => 0,
            );
        } finally {
            $this->release_lcp_rate_limit_lock( $lock_key );
        }
    }

    private function build_lcp_rate_limit_source( $post_id, $device ) {
        return $this->get_lcp_client_ip() . '|' . intval( $post_id ) . '|' . sanitize_key( $device );
    }

    private function get_lcp_client_ip() {
        return PLS_Util::get_client_ip();
    }

    private function get_lcp_rate_limit_bucket_key( $source ) {
        return 'pls_lcp_rl_' . md5( $source );
    }

    private function get_lcp_rate_limit_lock_key( $source ) {
        return 'pls_lcp_rl_lock_' . md5( $source );
    }

    private function get_lcp_rate_limit_bucket( $bucket_key ) {
        $bucket = get_transient( $bucket_key );
        if ( ! is_array( $bucket ) ) {
            return array(
                'count'    => 0,
                'reset_at' => 0,
            );
        }

        return array(
            'count'    => max( 0, intval( $bucket['count'] ?? 0 ) ),
            'reset_at' => max( 0, intval( $bucket['reset_at'] ?? 0 ) ),
        );
    }

    private function set_lcp_rate_limit_bucket( $bucket_key, $bucket, $ttl ) {
        set_transient(
            $bucket_key,
            array(
                'count'    => max( 0, intval( $bucket['count'] ?? 0 ) ),
                'reset_at' => max( 0, intval( $bucket['reset_at'] ?? 0 ) ),
            ),
            max( 1, intval( $ttl ) )
        );
    }

    private function acquire_lcp_rate_limit_lock( $lock_key ) {
        $now = time();

        if ( add_option( $lock_key, $now, '', 'no' ) ) {
            return true;
        }

        foreach ( self::LCP_RATE_LIMIT_LOCK_BACKOFF_MS as $delay_ms ) {
            $created_at = intval( get_option( $lock_key, 0 ) );
            if ( $created_at > 0 && ( $now - $created_at ) > self::LCP_RATE_LIMIT_LOCK_TTL_SECONDS ) {
                delete_option( $lock_key );
                if ( add_option( $lock_key, $now, '', 'no' ) ) {
                    return true;
                }
            }

            try {
                $jitter_ms = random_int( 0, 20 );
            } catch ( Exception $e ) {
                $jitter_ms = 0;
            }

            $sleep_ms = max( 1, intval( $delay_ms ) + $jitter_ms );
            usleep( $sleep_ms * 1000 );
            $now = time();

            if ( add_option( $lock_key, $now, '', 'no' ) ) {
                return true;
            }
        }

        return false;
    }

    private function release_lcp_rate_limit_lock( $lock_key ) {
        delete_option( $lock_key );
    }

    public function output_lcp_preload() {
        if ( ! is_singular() ) return;

        $device = isset($_COOKIE['pls_device']) ? sanitize_key( wp_unslash( $_COOKIE['pls_device'] ) ) : (wp_is_mobile() ? 'mobile' : 'desktop');
        $data = get_post_meta(get_the_ID(), '_pls_lcp_data', true);

        $lcp_url = '';
        if (is_array($data) && !empty($data[$device])) {
            $lcp_url = $data[$device];
        }

        if ($lcp_url) {
            echo '<link rel="preload" as="image" href="' . esc_url($lcp_url) . '" fetchpriority="high">' . "\n";
        }
    }

    public function localize_scripts_filter( $src, $handle ) {
        if ( is_admin() || empty( $this->options['localize_external_scripts'] ) ) {
            return $src;
        }

        $list = array_filter( array_map( 'trim', explode( "\n", $this->options['localize_external_scripts'] ) ) );
        if ( empty( $list ) ) return $src;

        foreach ( $list as $url ) {
            if ( strpos( $src, $url ) !== false ) {
                $filename = md5( $url ) . '.js';
                $local_path = WP_CONTENT_DIR . '/uploads/pls-scripts/' . $filename;
                $local_url = content_url( '/uploads/pls-scripts/' . $filename );

                if ( file_exists( $local_path ) ) {
                    return $local_url;
                } else {
                    // Try to download on the fly or wait for manual update
                    // For now, return original but trigger a download if possible
                    $this->download_external_script( $url, $local_path );
                }
            }
        }

        return $src;
    }

    private function download_external_script( $url, $path ) {
        $dir = dirname( $path );
        if ( ! is_dir( $dir ) ) {
            wp_mkdir_p( $dir );
        }

        $response = wp_remote_get( $url );
        if ( is_wp_error( $response ) ) return false;

        if ( 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
            return false;
        }

        $content = wp_remote_retrieve_body( $response );
        if ( empty( $content ) ) return false;

        return file_put_contents( $path, $content );
    }

    public function handle_manual_script_update() {
        if ( isset( $_GET['pls_action'] ) && $_GET['pls_action'] === 'update_local_scripts' ) {
            check_admin_referer( 'pls_update_local_scripts' );
            $this->refresh_localized_scripts();
            wp_redirect( remove_query_arg( [ 'pls_action', '_wpnonce' ] ) );
            exit;
        }
    }

    public function refresh_localized_scripts() {
        if ( ! empty( $this->options['localize_external_scripts'] ) ) {
            $list = array_filter( array_map( 'trim', explode( "\n", $this->options['localize_external_scripts'] ) ) );
            foreach ( $list as $url ) {
                $filename = md5( $url ) . '.js';
                $local_path = WP_CONTENT_DIR . '/uploads/pls-scripts/' . $filename;
                $this->download_external_script( $url, $local_path );
            }
        }
    }

    public function ajax_clear_guardrail_logs() {
        check_ajax_referer( 'pls_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __( 'Forbidden', 'pls-optimize' ), 403 );
        }

        if ( class_exists( 'PLS_Guardrail_Debug' ) ) {
            PLS_Guardrail_Debug::clear();
        }

        wp_send_json_success();
    }
}
