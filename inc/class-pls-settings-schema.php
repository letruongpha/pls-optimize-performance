<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Single source of truth for settings keys and tab mapping.
 * Used by sanitize, wizard, presets, and JS (via localize).
 */
class PLS_Settings_Schema {

    /**
     * All boolean checkbox option keys stored in pls_opt_settings.
     */
    public static function checkbox_keys() {
        return array(
            'disable_emoji',
            'disable_embeds',
            'heartbeat_control',
            'advanced_compat_override',
            'guardrail_debug',
            'lazyload_iframe',
            'preload_fonts',
            'auto_font_display',
            'delay_js',
            'preload_featured_image',
            'optimize_lcp',
            'instant_page',
            'local_google_fonts',
            'auto_variable_fonts',
            'youtube_placeholder',
            'speculation_rules',
            'js_priority_loader',
            'rest_api_cache',
            'script_strategy_async',
            'enable_page_cache',
            'fragment_cache',
            'object_cache_bridge',
            'remove_ver',
            'critical_css',
            'webp_upload',
            'avif_upload',
            'disable_big_images',
            'auto_img_dimensions',
            'video_lazyload',
            'limit_revisions',
            'autosave_control',
            'schedule_cleanup',
            'unload_cf7',
            'unload_woo_scripts',
            'disable_gutenberg_css',
            'dom_smart_strip',
            'dom_monitor_heatmap',
            'lazyload_css_bg',
            'auto_add_alt',
            'bg_cdn_rewrite',
            'adaptive_images',
            'webp_adaptive',
            'lossy_compression',
            'srcset_pro',
            'disable_xmlrpc',
            'disable_rest_api',
            'enable_browser_cache',
            'heartbeat_frontend',
            'php_error_monitor',
            'object_cache_flush',
            'disable_self_pingbacks',
            'limit_post_search',
            'disable_cart_fragments',
            'disable_woo_widgets',
        );
    }

    /**
     * Map of settings section key => content tab DOM id.
     * Used to deep-link from dashboard cards and by admin.js tab switching.
     */
    public static function tab_map() {
        return array(
            'pls_opt_core'      => '#tab-core',
            'pls_opt_frontend'  => '#tab-frontend',
            'pls_opt_cache'     => '#tab-cache',
            'pls_opt_assets'    => '#tab-assets',
            'pls_opt_media'     => '#tab-media',
            'pls_opt_adv_media' => '#tab-media',
            'pls_opt_db'        => '#tab-db',
            'pls_opt_server'    => '#tab-db',
            'pls_opt_security'  => '#tab-security',
            'pls_opt_analytics' => '#tab-analytics',
            'pls_opt_system'    => '#tab-system',
            'pls_opt_changelog' => '#tab-changelog',
            'pls_opt_woo'       => '#tab-woo',
        );
    }
}
