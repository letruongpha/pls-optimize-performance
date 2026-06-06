<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PLS_Module_Cache {

    use PLS_Guardrail_Aware;

    private $options;
    private $cache_dir;

    public function __construct() {
        $this->options = get_option( 'pls_opt_settings' );
        $this->cache_dir = WP_CONTENT_DIR . '/cache/pls-optimize/';

        // 1. Remove Version Query Strings (Xóa chuỗi truy vấn phiên bản)
        if ( ! empty( $this->options['remove_ver'] ) ) {
            add_filter( 'style_loader_src', [ $this, 'remove_ver_cssjs' ], 9999 );
            add_filter( 'script_loader_src', [ $this, 'remove_ver_cssjs' ], 9999 );
        }

        // 2. Disk Page Cache System (Hệ thống Cache trang trên đĩa)
        if ( ! empty( $this->options['enable_page_cache'] ) ) {
            // Serve Cache (Try to serve as early as possible) (Phục vụ Cache - Cố gắng phục vụ càng sớm càng tốt)
            add_action( 'init', [ $this, 'serve_cache' ], 0 );

            // Start Buffer (Capture output) (Bắt đầu Buffer - Ghi lại đầu ra)
            // Store the FULLY-transformed HTML: in pipeline mode this runs at priority 90,
            // after CDN/fonts/strip transforms, so the cached file matches the served page.
            if ( defined( 'PLS_USE_LEGACY_BUFFER' ) && PLS_USE_LEGACY_BUFFER ) {
                add_action( 'template_redirect', [ $this, 'start_buffer' ], 0 );
            } else {
                PLS_Html_Pipeline::add_transform( [ $this, 'pipeline_cache_store' ], 90 );
            }

            // Clear Cache Actions (Các hành động xóa Cache)
            add_action( 'save_post', [ $this, 'clear_cache_on_save' ], 10, 2 );
            add_action( 'comment_post', [ $this, 'clear_cache_home' ] );
            add_action( 'wp_trash_post', [ $this, 'clear_cache_home' ] );
            add_action( 'switch_theme', [ $this, 'clear_all_cache' ] );

            // Add Toolbar Button (Thêm nút vào thanh công cụ)
            add_action( 'admin_bar_menu', [ $this, 'add_toolbar_cache_menu' ], 100 );

            // Handle Toolbar Action (Xử lý hành động từ thanh công cụ)
            if ( isset( $_GET['pls_action'] ) && $_GET['pls_action'] === 'clear_page_cache' ) {
                add_action( 'init', [ $this, 'handle_manual_clear' ] );
            }
        }

        // 3. Fragment Cache Invalidation (v1.3.4) (Xóa Fragment Cache v1.3.4)
        if ( ! empty( $this->options['fragment_cache'] ) ) {
            add_action( 'save_post', [ $this, 'clear_fragment_cache' ] );
            add_action( 'wp_update_nav_menu', [ $this, 'clear_fragment_cache' ] );
        }

        // 4. Scheduled purge of stale disk page-cache files (register unconditionally so
        //    leftover files are cleaned even if page cache was just disabled).
        add_action( 'pls_scheduled_cleanup', [ $this, 'purge_expired_cache' ] );
    }

    // --- Fragment Cache (v1.3.4) ---
    public function clear_fragment_cache() {
        $frag_dir = WP_CONTENT_DIR . '/uploads/pls-cache/fragments/';
        if ( is_dir( $frag_dir ) ) {
            $this->recursive_delete( $frag_dir );
        }
    }

    // --- Version Removal ---
    public function remove_ver_cssjs( $src ) {
        if ( strpos( $src, 'ver=' ) !== false ) {
            $src = remove_query_arg( 'ver', $src );
        }
        return $src;
    }

    // --- Page Cache System ---

    public function serve_cache() {
        $decision = $this->get_guardrail_decision( 'page_cache_serve' );
        if ( $this->is_guardrail_denied( $decision ) ) {
            return;
        }

        if ( $this->can_cache() ) {
            $cache_file = $this->get_cache_file_path();

            if ( file_exists( $cache_file ) && ( time() - filemtime( $cache_file ) < 86400 ) ) { // 24h expiry default
                // Add header to indicate cache hit
                header( 'X-PLS-Cache: HIT' );
                readfile( $cache_file );
                exit;
            }
        }
    }

    // Legacy only (PLS_USE_LEGACY_BUFFER) — remove after staging sign-off of PLS_Html_Pipeline.
    public function start_buffer() {
        $decision = $this->get_guardrail_decision( 'page_cache_store' );
        if ( $this->is_guardrail_denied( $decision ) ) {
            return;
        }

        if ( $this->can_cache() ) {
            ob_start( [ $this, 'cache_callback' ] );
        }
    }

    /**
     * Pipeline transform (priority 90): store the fully-transformed HTML to disk.
     * Applies the same guardrail + can_cache gating as start_buffer() before writing,
     * then returns the buffer unchanged (it only has a side effect of writing the file).
     */
    public function pipeline_cache_store( $html ) {
        $decision = $this->get_guardrail_decision( 'page_cache_store' );
        if ( $this->is_guardrail_denied( $decision ) ) {
            return $html;
        }

        if ( ! $this->can_cache() ) {
            return $html;
        }

        return $this->cache_callback( $html );
    }

    public function cache_callback( $buffer ) {
        // Don't cache if buffer is empty or too short (error page?)
        if ( strlen( $buffer ) < 255 ) {
            return $buffer;
        }

        // Don't cache 404s or search results usually? (User preference, but let's be safe)
        if ( is_404() || is_search() ) {
            return $buffer;
        }

        $cache_file = $this->get_cache_file_path();

        // Ensure directory exists
        $dir = dirname( $cache_file );
        if ( ! file_exists( $dir ) ) {
            wp_mkdir_p( $dir );
        }

        // Add footer signature
        $timestamp = date( 'Y-m-d H:i:s' );
        $signature = "\n<!-- Cached by PLS Optimize Performance on {$timestamp} - HIT -->";
        $final_content = $buffer . $signature;

        // Write file
        file_put_contents( $cache_file, $final_content );

        return $buffer . "\n<!-- Cached by PLS Optimize Performance on {$timestamp} - MISS (Stored) -->";
    }

    // --- Helpers ---

    private function can_cache() {
        // 1. Logged in users
        if ( is_user_logged_in() ) return false;

        // 2. POST requests
        if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' === strtoupper( $_SERVER['REQUEST_METHOD'] ) ) return false;

        // 3. Query Strings (Except allowed tracking params)
        if ( ! empty( $_GET ) ) {
            // Very strict: If ANY query param exists, don't cache.
            // Better for stability than trying to guess specific params.
            return false;
        }

        // 4. Admin
        if ( is_admin() ) return false;

        // 5. WooCommerce specific pages
        if ( function_exists( 'is_woocommerce' ) ) {
            if ( is_cart() || is_checkout() || is_account_page() ) return false;
        }

        return true;
    }

    private function get_cache_file_path() {
        $host = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : 'localhost';
        $uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
        $url = ( isset( $_SERVER['HTTPS'] ) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://' ) . $host . $uri;
        $path = parse_url( $url, PHP_URL_PATH );

        // Handle root
        if ( empty( $path ) || $path === '/' ) {
            $path = '/index';
        }

        // Ensure .html extension
        // Structure: .../cache/pls-optimize/path/to/page/index.html
        // OR: .../cache/pls-optimize/path-to-page.html

        // Better structure for pretty permalinks: directory based
        // /about/ -> /cache/about/index.html

        $path = untrailingslashit( $path );
        if ( empty( $path ) ) { // Homepage
            $file_path = $this->cache_dir . 'index.html';
        } else {
            $file_path = $this->cache_dir . $path . '/index.html';
        }

        return $file_path;
    }

    // --- Clearing Logic ---

    public function clear_cache_on_save( $post_id, $post ) {
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
        if ( $post->post_status !== 'publish' ) return;

        // 1. Clear Home
        $this->clear_cache_file( $this->cache_dir . 'index.html' );

        // 2. Clear This Post
        $url = get_permalink( $post_id );
        if ( $url ) {
            $path = parse_url( $url, PHP_URL_PATH );
            $path = untrailingslashit( $path );
            if ( !empty($path) ) {
                $this->clear_cache_file( $this->cache_dir . $path . '/index.html' );
            }
        }

        // 3. Clear Blog/Archive pages (Partial clear is hard, maybe clear all if simple?)
        // For simplicity in v1.1.1: Clear Homepage is usually enough for new posts showing up.
    }

    public function clear_cache_home() {
        $this->clear_cache_file( $this->cache_dir . 'index.html' );
    }

    private function clear_cache_file( $path ) {
        if ( file_exists( $path ) ) {
            unlink( $path );
        }
    }

    public function clear_all_cache() {
        // Recursive delete
        $this->recursive_delete( $this->cache_dir );
    }

    /**
     * Delete page-cache files older than PLS_PAGE_CACHE_TTL.
     * Walks the cache dir recursively because cache files are nested by URL path.
     */
    public function purge_expired_cache() {
        if ( empty( $this->cache_dir ) || ! is_dir( $this->cache_dir ) ) {
            return;
        }

        $ttl = defined( 'PLS_PAGE_CACHE_TTL' ) ? (int) PLS_PAGE_CACHE_TTL : 12 * HOUR_IN_SECONDS;
        $now = time();

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator( $this->cache_dir, FilesystemIterator::SKIP_DOTS ),
            RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ( $iterator as $file ) {
            if ( $file->isFile() && ( $now - $file->getMTime() ) > $ttl ) {
                @unlink( $file->getPathname() );
            }
        }
    }

    private function recursive_delete( $dir ) {
        if ( ! is_dir( $dir ) ) return;
        $files = array_diff( scandir( $dir ), array( '.', '..' ) );
        foreach ( $files as $file ) {
            ( is_dir( "$dir/$file" ) ) ? $this->recursive_delete( "$dir/$file" ) : unlink( "$dir/$file" );
        }
        // Don't remove the root cache dir itself, just content
        if ( $dir !== $this->cache_dir ) {
            rmdir( $dir );
        }
    }

    // --- Admin Toolbar ---

    public function add_toolbar_cache_menu( $wp_admin_bar ) {
        if ( ! current_user_can( 'manage_options' ) ) return;

        $wp_admin_bar->add_node( [
            'id'    => 'pls_clear_cache',
            'title' => __( 'Clear Cache', 'pls-optimize' ),
            'href'  => wp_nonce_url( add_query_arg( 'pls_action', 'clear_page_cache' ), 'pls_clear_page_cache' ),
            'parent' => 'top-secondary'
        ] );
    }

    public function handle_manual_clear() {
        if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( $_GET['_wpnonce'], 'pls_clear_page_cache' ) ) {
            return;
        }

        if ( ! current_user_can( 'manage_options' ) ) return;

        $this->clear_all_cache();

        wp_redirect( remove_query_arg( ['pls_action', '_wpnonce'] ) );
        exit;
    }
}
