<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PLS_Request_Context {

    public static function collect( $overrides = array() ) {
        $request_type = 'frontend';

        if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) {
            $request_type = 'ajax';
        } elseif ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
            $request_type = 'rest';
        } elseif ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() ) {
            $request_type = 'cron';
        } elseif ( is_admin() ) {
            $request_type = 'admin';
        }

        $template_type = 'other';
        if ( 'frontend' === $request_type ) {
            if ( function_exists( 'is_front_page' ) && function_exists( 'is_home' ) && ( is_front_page() || is_home() ) ) {
                $template_type = 'home';
            } elseif ( function_exists( 'is_singular' ) && is_singular() ) {
                $template_type = 'single';
            } elseif ( function_exists( 'is_archive' ) && is_archive() ) {
                $template_type = 'archive';
            } elseif ( function_exists( 'is_search' ) && is_search() ) {
                $template_type = 'search';
            } elseif ( function_exists( 'is_404' ) && is_404() ) {
                $template_type = '404';
            }
        }

        $active_theme = '';
        if ( function_exists( 'wp_get_theme' ) ) {
            $theme = wp_get_theme();
            if ( $theme ) {
                $active_theme = (string) $theme->get_stylesheet();
            }
        }

        $script_handles = array();
        if ( isset( $GLOBALS['wp_scripts'] ) && is_object( $GLOBALS['wp_scripts'] ) ) {
            $queued = ( isset( $GLOBALS['wp_scripts']->queue ) && is_array( $GLOBALS['wp_scripts']->queue ) ) ? $GLOBALS['wp_scripts']->queue : array();
            $done   = ( isset( $GLOBALS['wp_scripts']->done ) && is_array( $GLOBALS['wp_scripts']->done ) ) ? $GLOBALS['wp_scripts']->done : array();
            $script_handles = array_values( array_unique( array_merge( $queued, $done ) ) );
        }

        $context = array(
            'request_type'  => $request_type,
            'is_logged_in'  => is_user_logged_in(),
            'has_admin_bar' => function_exists( 'is_admin_bar_showing' ) ? is_admin_bar_showing() : false,
            'is_preview'    => function_exists( 'is_preview' ) ? is_preview() : false,
            'is_customizer' => function_exists( 'is_customize_preview' ) ? is_customize_preview() : false,
            'is_feed'       => function_exists( 'is_feed' ) ? is_feed() : false,
            'is_search'     => function_exists( 'is_search' ) ? is_search() : false,
            'template_type' => $template_type,
            'active_theme'  => $active_theme,
            'script_handles'=> $script_handles,
        );

        if ( is_array( $overrides ) && ! empty( $overrides ) ) {
            $context = array_merge( $context, $overrides );
        }

        return apply_filters( 'pls_guardrail_collect_context', $context );
    }
}
