<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PLS_Module_UIUX {

    private $options;

    public function __construct() {
        $this->options = get_option( 'pls_opt_settings' );

        if ( ! empty( $this->options['disable_self_pingbacks'] ) ) {
            add_action( 'pre_ping', [ $this, 'no_self_ping' ] );
        }

        if ( ! empty( $this->options['limit_post_search'] ) ) {
            add_filter( 'pre_get_posts', [ $this, 'search_filter' ] );
        }
    }

    public function no_self_ping( &$links ) {
        $home = get_option( 'home' );
        foreach ( $links as $l => $link )
            if ( 0 === strpos( $link, $home ) )
                unset($links[$l]);
    }

    public function search_filter( $query ) {
        if ( $query->is_search && !is_admin() ) {
            $query->set( 'post_type', array( 'post', 'product' ) );
        }
        return $query;
    }
}
