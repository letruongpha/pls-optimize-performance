<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PLS_Setup_Wizard {

    public function __construct() {
        if ( is_admin() ) {
            add_action( 'admin_menu', array( $this, 'admin_menus' ) );
            add_action( 'admin_init', array( $this, 'setup_wizard' ) );
            add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
            add_action( 'wp_ajax_pls_save_wizard', array( $this, 'save_wizard_steps' ) );
        }
    }

    public function admin_menus() {
        add_dashboard_page(
            '',
            '',
            'manage_options',
            'pls-setup-wizard',
            ''
        );
    }

    public function setup_wizard() {
        if ( empty( $_GET['page'] ) || 'pls-setup-wizard' !== $_GET['page'] ) {
            return;
        }

        // This runs on admin_init, which fires BEFORE admin_enqueue_scripts. Since we
        // exit at the end of this method, admin_enqueue_scripts never fires — so we must
        // register/enqueue the wizard assets ourselves here before printing them.
        $this->enqueue_scripts();

        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="utf-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title><?php esc_html_e( 'PLS Optimize Setup', 'pls-optimize' ); ?></title>
            <?php wp_print_styles( array( 'pls-wizard-css' ) ); ?>
        </head>
        <body class="pls-wizard-body" style="background: #f3f4f6; margin: 0; padding: 0;">
            <?php $this->render_wizard(); ?>
            <?php wp_print_scripts( array( 'jquery', 'pls-wizard-js' ) ); ?>
        </body>
        </html>
        <?php
        exit;
    }

    public function enqueue_scripts() {
        if ( empty( $_GET['page'] ) || 'pls-setup-wizard' !== $_GET['page'] ) {
            return;
        }

        wp_enqueue_style( 'pls-wizard-css', PLS_OPT_URL . 'assets/css/admin.css', array(), PLS_OPT_VERSION );
        wp_enqueue_script( 'pls-wizard-js', PLS_OPT_URL . 'assets/js/admin.js', array( 'jquery' ), PLS_OPT_VERSION, true );

        wp_localize_script( 'pls-wizard-js', 'pls_wizard_params', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'pls_wizard_nonce' ),
            'redirect' => admin_url( 'admin.php?page=pls-optimize' ),
            'php_ver'  => phpversion(),
            'memory'   => ini_get( 'memory_limit' ),
            'webp'     => function_exists( 'imagewebp' ) ? __( 'Supported', 'pls-optimize' ) : __( 'Not supported', 'pls-optimize' ),
        ));
    }

    public function render_wizard() {
        include PLS_OPT_PATH . 'inc/admin/wizard/views/wrapper.php';
    }

    public function save_wizard_steps() {
        check_ajax_referer( 'pls_wizard_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __( 'Permission denied', 'pls-optimize' ) );
        }

        $step = isset($_POST['step']) ? sanitize_text_field($_POST['step']) : '';
        $data = isset($_POST['data']) ? $_POST['data'] : array();

        // Save settings logic here based on steps
        $current_options = get_option('pls_opt_settings', array());

        if ($step === 'optimize') {
            $allowed = PLS_Settings_Schema::checkbox_keys();
            if ( is_array( $data ) ) {
                foreach ( $data as $key => $value ) {
                    $key = sanitize_key( $key );
                    if ( in_array( $key, $allowed, true ) ) {
                        $current_options[ $key ] = empty( $value ) ? 0 : 1;
                    }
                }
            }
            update_option('pls_opt_settings', $current_options);
            update_option('pls_opt_wizard_completed', true);
        }

        wp_send_json_success();
    }
}
new PLS_Setup_Wizard();
