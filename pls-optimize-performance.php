<?php
/**
 * Plugin Name: PLS Optimize Performance
 * Plugin URI:  https://phalesolution.com
 * Description: Plugin tối ưu hiệu suất "Ngon - Gọn - Tập trung". Module hóa các tính năng tối ưu Core, Frontend, Media, DB, Nén hình ảnh.
 * Version:     1.4.0
 * Author:      Pha Le Solution
 * Author URI:  https://phalesolution.com
 * License:     GPLv2 or later
 * Text Domain: pls-optimize
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'PLS_OPT_VERSION', '1.4.0' );
define( 'PLS_OPT_PATH', plugin_dir_path( __FILE__ ) );
define( 'PLS_OPT_URL', plugin_dir_url( __FILE__ ) );

if ( ! defined( 'PLS_PAGE_CACHE_TTL' ) ) {
    define( 'PLS_PAGE_CACHE_TTL', 12 * HOUR_IN_SECONDS );
}

require_once PLS_OPT_PATH . 'inc/class-pls-settings-schema.php';
require_once PLS_OPT_PATH . 'inc/class-pls-util.php';
require_once PLS_OPT_PATH . 'inc/lib/class-pls-image-converter.php';

// Autoload Modules
require_once PLS_OPT_PATH . 'inc/admin/class-pls-admin.php';
require_once PLS_OPT_PATH . 'inc/admin/wizard/class-setup-wizard.php';

// Compatibility Guardrail Core
require_once PLS_OPT_PATH . 'inc/modules/trait-guardrail-aware.php';
require_once PLS_OPT_PATH . 'inc/modules/class-request-context.php';
require_once PLS_OPT_PATH . 'inc/modules/class-guardrail-rules.php';
require_once PLS_OPT_PATH . 'inc/modules/class-guardrail-debug.php';
require_once PLS_OPT_PATH . 'inc/modules/class-compatibility-guardrail.php';

require_once PLS_OPT_PATH . 'inc/modules/class-html-pipeline.php';

require_once PLS_OPT_PATH . 'inc/modules/class-module-core.php';
require_once PLS_OPT_PATH . 'inc/modules/class-module-frontend.php';
require_once PLS_OPT_PATH . 'inc/modules/class-module-cache.php';
require_once PLS_OPT_PATH . 'inc/modules/class-module-media.php';
require_once PLS_OPT_PATH . 'inc/modules/class-module-db.php';
require_once PLS_OPT_PATH . 'inc/modules/class-module-fonts.php';
require_once PLS_OPT_PATH . 'inc/modules/class-module-asset-manager.php';
require_once PLS_OPT_PATH . 'inc/modules/class-module-server.php';
require_once PLS_OPT_PATH . 'inc/modules/class-module-security.php';
require_once PLS_OPT_PATH . 'inc/modules/class-module-woo.php';
require_once PLS_OPT_PATH . 'inc/modules/class-module-critical-css.php';
require_once PLS_OPT_PATH . 'inc/modules/class-module-system.php';
require_once PLS_OPT_PATH . 'inc/modules/class-module-uiux.php';
require_once PLS_OPT_PATH . 'inc/modules/class-module-script-manager.php';
require_once PLS_OPT_PATH . 'inc/modules/class-module-analytics.php';

// Initialize Plugin
function pls_opt_init() {
    // Custom Language Switcher
    $options = get_option('pls_opt_settings');
    $lang = isset($options['plugin_language']) ? $options['plugin_language'] : '';

    // Auto Detect Language if empty
    if ( ! $lang ) {
        $locale = get_locale();
        if ( strpos( $locale, 'vi' ) !== false ) {
            $lang = 'vi';
        } else {
            $lang = 'en_US';
        }
    }

    if ( $lang ) {
        add_filter( 'plugin_locale', function( $locale, $domain ) use ( $lang ) {
            if ( 'pls-optimize' === $domain ) {
                return $lang;
            }
            return $locale;
        }, 10, 2 );
    }

    // Load Text Domain
    load_plugin_textdomain( 'pls-optimize', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );

    new PLS_Admin();
    // Setup Wizard initialized in its own file

    // Single full-page output pipeline. Instantiated BEFORE the transform-providing
    // modules so their PLS_Html_Pipeline::add_transform() calls register on the
    // 'pls_html_pipeline' filter. Define PLS_USE_LEGACY_BUFFER to fall back to the
    // old per-module ob_start buffers.
    new PLS_Html_Pipeline();

    new PLS_Module_Core();
    new PLS_Module_Frontend();
    new PLS_Module_Cache();
    new PLS_Module_Media();
    new PLS_Module_DB();
    new PLS_Module_Fonts();
    new PLS_Module_Asset_Manager();
    new PLS_Module_Server();
    new PLS_Module_Security();
    new PLS_Module_Woo();
    new PLS_Module_Critical_CSS();
    new PLS_Module_System();
    new PLS_Module_UIUX();
    new PLS_Module_Script_Manager();
    new PLS_Module_Analytics();
}
add_action( 'plugins_loaded', 'pls_opt_init' );

// Activation Hook
register_activation_hook( __FILE__, 'pls_opt_activate' );
function pls_opt_activate() {
    // 1. Add DB Indexes (Performance)
    PLS_Module_DB::add_performance_indexes();

    // Schedule generic cleanup
    if ( ! wp_next_scheduled( 'pls_scheduled_cleanup' ) ) {
        wp_schedule_event( time(), 'daily', 'pls_scheduled_cleanup' );
    }

    // Schedule analytics cleanup
    if ( ! wp_next_scheduled( 'pls_daily_cleanup_event' ) ) {
        wp_schedule_event( time(), 'daily', 'pls_daily_cleanup_event' );
    }

    // Legacy support for old cleanup hook consumers
    if ( ! wp_next_scheduled( 'pls_weekly_cleanup_event' ) ) {
        wp_schedule_event( time(), 'weekly', 'pls_weekly_cleanup_event' );
    }

    // Schedule localized script refresh when feature is enabled
    $options = get_option( 'pls_opt_settings', array() );
    if ( ! empty( $options['localize_external_scripts'] ) && ! wp_next_scheduled( 'pls_daily_script_refresh' ) ) {
        wp_schedule_event( time(), 'daily', 'pls_daily_script_refresh' );
    }

    // Set flag for wizard redirect
    add_option('pls_opt_do_activation_redirect', true);
}

// Deactivation Hook
register_deactivation_hook( __FILE__, 'pls_opt_deactivate' );
function pls_opt_deactivate() {
    wp_clear_scheduled_hook( 'pls_scheduled_cleanup' );
    wp_clear_scheduled_hook( 'pls_weekly_cleanup_event' );
    wp_clear_scheduled_hook( 'pls_daily_cleanup_event' );
    wp_clear_scheduled_hook( 'pls_daily_script_refresh' );
}

// Redirect to Wizard on Activation
add_action('admin_init', 'pls_opt_redirect_wizard');
function pls_opt_redirect_wizard() {
    if (get_option('pls_opt_do_activation_redirect', false)) {
        delete_option('pls_opt_do_activation_redirect');
        if(!isset($_GET['activate-multi'])) {
            wp_safe_redirect(admin_url('index.php?page=pls-setup-wizard'));
            exit;
        }
    }
}
