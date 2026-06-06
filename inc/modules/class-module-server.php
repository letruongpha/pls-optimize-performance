<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PLS_Module_Server {

    private $options;

    public function __construct() {
        $this->options = get_option( 'pls_opt_settings' );

        // Legacy: API Hardening logic has been moved to PLS_Module_Security.
        // Di sản: Logic thắt chặt API đã được chuyển sang PLS_Module_Security.
        // We keep the settings keys same so old settings still work, but logic is handled there if that module is active.
        // Chúng tôi giữ nguyên các khóa cài đặt để các cài đặt cũ vẫn hoạt động, nhưng logic được xử lý ở đó nếu module đó hoạt động.
        // To avoid double execution, we remove logic here.
        // Để tránh thực thi hai lần, chúng tôi loại bỏ logic ở đây.
        // Or better: We keep this module just for Heartbeat if API logic is moved.
        // Hoặc tốt hơn: Chúng tôi giữ module này chỉ cho Heartbeat nếu logic API được chuyển đi.

        if ( ! empty( $this->options['heartbeat_frontend'] ) ) {
            add_action( 'init', [ $this, 'disable_heartbeat_frontend' ], 1 );
        }

        if ( ! empty( $this->options['rest_api_cache'] ) ) {
            add_filter( 'rest_pre_dispatch', [ $this, 'get_rest_api_cache' ], 10, 3 );
            add_filter( 'rest_post_dispatch', [ $this, 'set_rest_api_cache' ], 10, 3 );
        }

        add_action( 'update_option_pls_opt_settings', [ $this, 'update_htaccess_rules' ], 10, 2 );
    }

    public function get_rest_api_cache( $result, $server, $request ) {
        if ( $request->get_method() !== 'GET' || is_user_logged_in() ) return $result;

        $endpoints = isset($this->options['rest_api_cache_endpoints']) ? array_filter(array_map('trim', explode("\n", $this->options['rest_api_cache_endpoints']))) : [];
        if ( empty($endpoints) ) return $result;

        $path = $request->get_route();
        $match = false;
        foreach ( $endpoints as $e ) {
            if ( strpos($path, $e) !== false ) {
                $match = true; break;
            }
        }

        if ( $match ) {
            $cache_key = 'pls_rest_cache_' . md5( $path . serialize($request->get_params()) );
            $cached = get_transient( $cache_key );
            if ( $cached ) {
                return unserialize( $cached );
            }
        }

        return $result;
    }

    public function set_rest_api_cache( $response, $server, $request ) {
        if ( $request->get_method() !== 'GET' || is_user_logged_in() || is_wp_error($response) ) return $response;

        $endpoints = isset($this->options['rest_api_cache_endpoints']) ? array_filter(array_map('trim', explode("\n", $this->options['rest_api_cache_endpoints']))) : [];
        if ( empty($endpoints) ) return $response;

        $path = $request->get_route();
        $match = false;
        foreach ( $endpoints as $e ) {
            if ( strpos($path, $e) !== false ) {
                $match = true; break;
            }
        }

        if ( $match ) {
            $cache_key = 'pls_rest_cache_' . md5( $path . serialize($request->get_params()) );
            set_transient( $cache_key, serialize($response), 300 ); // 5 minutes
        }

        return $response;
    }

    public function update_htaccess_rules( $old_value, $new_value ) {
        $enable = ! empty( $new_value['enable_browser_cache'] );
        $this->write_htaccess( $enable );
    }

    public function write_htaccess( $enable ) {
        $htaccess_file = ABSPATH . '.htaccess';
        if ( ! file_exists( $htaccess_file ) || ! is_writable( $htaccess_file ) ) {
            return;
        }

        $content = file_get_contents( $htaccess_file );
        $marker_start = '# BEGIN PLS Optimize Browser Cache';
        $marker_end = '# END PLS Optimize Browser Cache';

        // Remove existing block
        $pattern = '/' . preg_quote( $marker_start, '/' ) . '.*?' . preg_quote( $marker_end, '/' ) . '/s';
        $content = preg_replace( $pattern, '', $content );
        $content = trim( $content );

        if ( $enable ) {
            $rules = "\n" . $marker_start . "\n";
            $rules .= "<IfModule mod_expires.c>\n";
            $rules .= "  ExpiresActive On\n";
            $rules .= "  ExpiresDefault \"access plus 1 month\"\n";
            $rules .= "  ExpiresByType text/css \"access plus 1 year\"\n";
            $rules .= "  ExpiresByType application/javascript \"access plus 1 year\"\n";
            $rules .= "  ExpiresByType image/jpeg \"access plus 1 year\"\n";
            $rules .= "  ExpiresByType image/png \"access plus 1 year\"\n";
            $rules .= "  ExpiresByType image/webp \"access plus 1 year\"\n";
            $rules .= "  ExpiresByType image/gif \"access plus 1 year\"\n";
            $rules .= "  ExpiresByType image/x-icon \"access plus 1 year\"\n";
            $rules .= "  ExpiresByType image/svg+xml \"access plus 1 year\"\n";
            $rules .= "  ExpiresByType font/woff2 \"access plus 1 year\"\n";
            $rules .= "  ExpiresByType font/woff \"access plus 1 year\"\n";
            $rules .= "  ExpiresByType font/ttf \"access plus 1 year\"\n";
            $rules .= "</IfModule>\n";
            $rules .= "<IfModule mod_headers.c>\n";
            $rules .= "  <FilesMatch \"\.(js|css|xml|gz|html|png|jpeg|jpg|gif|ico|woff|woff2|ttf|svg|webp)$\">\n";
            $rules .= "    Header append Cache-Control \"public\"\n";
            $rules .= "  </FilesMatch>\n";
            $rules .= "</IfModule>\n";
            $rules .= $marker_end . "\n";

            $content .= $rules;
        }

        file_put_contents( $htaccess_file, $content );
    }

    public function disable_heartbeat_frontend() {
        if ( is_admin() ) {
            return;
        }
        // If not in admin, disable heartbeat
        wp_deregister_script( 'heartbeat' );
    }
}
