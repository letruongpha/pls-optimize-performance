<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PLS_Module_Fonts {

    private $options;
    private $fonts_folder;
    private $fonts_url;

    public function __construct() {
        $this->options = get_option( 'pls_opt_settings' );

        $upload_dir = wp_upload_dir();
        $this->fonts_folder = $upload_dir['basedir'] . '/pls-fonts/';
        $this->fonts_url    = $upload_dir['baseurl'] . '/pls-fonts/';

        if ( ! empty( $this->options['local_google_fonts'] ) ) {
            if ( defined( 'PLS_USE_LEGACY_BUFFER' ) && PLS_USE_LEGACY_BUFFER ) {
                add_action( 'wp_head', [ $this, 'buffer_start' ], 1 );
                add_action( 'wp_footer', [ $this, 'buffer_end' ], 9999 );
            } else {
                PLS_Html_Pipeline::add_transform( [ $this, 'process_fonts' ], 30 );
            }
        }
    }

    // Legacy only (PLS_USE_LEGACY_BUFFER) — remove after staging sign-off of PLS_Html_Pipeline.
    public function buffer_start() {
        ob_start( [ $this, 'process_fonts' ] );
    }

    // Legacy only (PLS_USE_LEGACY_BUFFER) — remove after staging sign-off of PLS_Html_Pipeline.
    public function buffer_end() {
        if ( ob_get_level() > 0 ) {
            ob_end_flush();
        }
    }

    public function process_fonts( $content ) {
        // Find Google Fonts links
        if ( preg_match_all( '/<link[^>]+href=[\'"](https:\/\/fonts\.googleapis\.com\/css[^"\']+)[\'"][^>]*>/i', $content, $matches ) ) {
            foreach ( $matches[1] as $key => $url ) {
                $css_file_name = md5( $url ) . '.css';
                $local_css_path = $this->fonts_folder . $css_file_name;
                $local_css_url  = $this->fonts_url . $css_file_name;

                if ( ! file_exists( $local_css_path ) ) {
                    $this->download_fonts( $url, $local_css_path );
                }

                if ( file_exists( $local_css_path ) ) {
                    $replacement = str_replace( $url, $local_css_url, $matches[0][$key] );
                    $content = str_replace( $matches[0][$key], $replacement, $content );
                }
            }
        }
        return $content;
    }

    private function download_fonts( $url, $local_css_path ) {
        if ( ! file_exists( $this->fonts_folder ) ) {
            wp_mkdir_p( $this->fonts_folder );
        }

        // Get CSS content from Google
        $response = wp_remote_get( $url, array(
            'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/90.0.4430.93 Safari/537.36'
        ));

        if ( is_wp_error( $response ) ) {
            return;
        }

        $css_content = wp_remote_retrieve_body( $response );

        // Find font files (woff2)
        if ( preg_match_all( '/url\(([^)]+)\)/', $css_content, $font_matches ) ) {
            foreach ( $font_matches[1] as $font_url ) {
                $font_url = trim( $font_url, "'\"" );
                $font_name = basename( parse_url( $font_url, PHP_URL_PATH ) );
                $local_font_path = $this->fonts_folder . $font_name;
                $local_font_url  = $this->fonts_url . $font_name;

                if ( ! file_exists( $local_font_path ) ) {
                    $font_response = wp_remote_get( $font_url );
                    if ( ! is_wp_error( $font_response ) ) {
                        file_put_contents( $local_font_path, wp_remote_retrieve_body( $font_response ) );
                    }
                }

                $css_content = str_replace( $font_url, $local_font_url, $css_content );
            }
        }

        file_put_contents( $local_css_path, $css_content );
    }
}
