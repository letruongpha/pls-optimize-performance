<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="wrap pls-wrap">
    <!-- Header with Quick Actions -->
    <div class="pls-header">
        <div class="pls-brand-container">
            <div class="pls-mascot">
                <img src="<?php echo esc_url( PLS_OPT_URL . 'assets/img/mascot.webp' ); ?>" alt="<?php esc_attr_e( 'Mascot', 'pls-optimize' ); ?>">
            </div>
            <div class="pls-brand">
                <h1><?php echo esc_html( sprintf( __( 'PLS Optimize v%s', 'pls-optimize' ), PLS_OPT_VERSION ) ); ?></h1>
                <p><?php _e( 'Comprehensive WordPress Speed Optimization Plugin', 'pls-optimize' ); ?></p>
            </div>
        </div>
        <div class="pls-meta" style="display:flex; gap: 10px; align-items:center;">
             <!-- Quick Actions -->
             <a href="<?php echo wp_nonce_url( add_query_arg( 'pls_action', 'clear_page_cache' ), 'pls_clear_page_cache' ); ?>" class="button button-secondary" style="color: #ef4444; border-color: #ef4444;">
                 <span class="dashicons dashicons-trash" style="line-height:1.3"></span> <?php _e( 'Clear Cache', 'pls-optimize' ); ?>
            </a>
            <a href="<?php echo admin_url('admin.php?page=pls-optimize'); ?>" class="button button-primary">
                 <span class="dashicons dashicons-dashboard" style="line-height:1.3"></span> <?php _e( 'Back to Dashboard', 'pls-optimize' ); ?>
            </a>
        </div>
    </div>

    <form method="post" action="options.php">
        <?php settings_fields( $option_group ); ?>

        <div class="pls-container">
            <!-- Sidebar Navigation -->
            <div class="pls-nav">
                <!-- Group 1: General & Frontend -->
                <a href="#tab-core" class="pls-tab-link active">
                    <span class="dashicons dashicons-admin-generic"></span> <?php _e( 'Core Tweaks', 'pls-optimize' ); ?>
                </a>
                <a href="#tab-frontend" class="pls-tab-link">
                    <span class="dashicons dashicons-layout"></span> <?php _e( 'Frontend', 'pls-optimize' ); ?>
                </a>
                <a href="#tab-cache" class="pls-tab-link">
                    <span class="dashicons dashicons-database"></span> <?php _e( 'Cache & CSS', 'pls-optimize' ); ?>
                </a>
                <a href="#tab-assets" class="pls-tab-link">
                    <span class="dashicons dashicons-list-view"></span> <?php _e( 'Asset Manager', 'pls-optimize' ); ?>
                </a>

                <!-- Group 2: Media -->
                <a href="#tab-media" class="pls-tab-link">
                    <span class="dashicons dashicons-format-image"></span> <?php _e( 'Media', 'pls-optimize' ); ?>
                </a>

                <!-- Group 3: Backend & Security -->
                <a href="#tab-db" class="pls-tab-link">
                    <span class="dashicons dashicons-networking"></span> <?php _e( 'DB & Server', 'pls-optimize' ); ?>
                </a>
                <a href="#tab-security" class="pls-tab-link">
                    <span class="dashicons dashicons-shield"></span> <?php _e( 'Security', 'pls-optimize' ); ?>
                </a>

                <!-- Group 4: Specific Features -->
                <a href="#tab-woo" class="pls-tab-link">
                    <span class="dashicons dashicons-cart"></span> <?php _e( 'WooCommerce', 'pls-optimize' ); ?>
                </a>
                <a href="#tab-analytics" class="pls-tab-link">
                    <span class="dashicons dashicons-chart-bar"></span> <?php _e( 'Analytics', 'pls-optimize' ); ?>
                </a>

                <!-- Group 5: System -->
                <a href="#tab-system" class="pls-tab-link">
                    <span class="dashicons dashicons-admin-tools"></span> <?php _e( 'System Tools', 'pls-optimize' ); ?>
                </a>
                <a href="#tab-changelog" class="pls-tab-link">
                    <span class="dashicons dashicons-megaphone"></span> <?php _e( 'Changelog', 'pls-optimize' ); ?>
                </a>
            </div>

            <!-- Content Area -->
            <div class="pls-content-area">
                <div class="pls-settings-search-wrap">
                    <input type="search" id="pls-settings-search" class="pls-settings-search-input" placeholder="<?php echo esc_attr__( 'Search settings by name or description...', 'pls-optimize' ); ?>" autocomplete="off">
                    <button type="button" id="pls-settings-search-clear" class="button button-secondary"><?php esc_html_e( 'Clear', 'pls-optimize' ); ?></button>
                </div>
                <p id="pls-settings-search-empty" class="pls-settings-search-empty" style="display:none;"><?php esc_html_e( 'No settings found for this search query.', 'pls-optimize' ); ?></p>

                <!-- 1. Core Tweaks -->
                <div id="tab-core" class="pls-tab-content active">
                    <h2 class="pls-section-title"><?php _e( 'Core Tweaks', 'pls-optimize' ); ?></h2>
                    <?php if ( ! empty( $conflict_report['items'] ) && is_array( $conflict_report['items'] ) ) : ?>
                        <div class="pls-conflict-panel">
                            <h3 class="pls-conflict-title"><?php esc_html_e( 'Potential Plugin Conflicts', 'pls-optimize' ); ?></h3>
                            <p class="pls-conflict-desc"><?php esc_html_e( 'The plugins below may overlap with some optimization modules. Review before enabling overlapping settings.', 'pls-optimize' ); ?></p>
                            <div class="pls-conflict-table-wrap">
                                <table class="widefat striped pls-conflict-table">
                                    <thead>
                                        <tr>
                                            <th><?php esc_html_e( 'Plugin', 'pls-optimize' ); ?></th>
                                            <th><?php esc_html_e( 'Overlap Features', 'pls-optimize' ); ?></th>
                                            <th><?php esc_html_e( 'Severity', 'pls-optimize' ); ?></th>
                                            <th><?php esc_html_e( 'Recommendation', 'pls-optimize' ); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ( $conflict_report['items'] as $item ) : ?>
                                            <tr>
                                                <td><strong><?php echo esc_html( $item['plugin_name'] ?? '' ); ?></strong></td>
                                                <td><?php echo esc_html( implode( ', ', (array) ( $item['overlap_features'] ?? array() ) ) ); ?></td>
                                                <td><?php echo esc_html( ucfirst( (string) ( $item['severity'] ?? 'low' ) ) ); ?></td>
                                                <td><?php echo esc_html( $item['recommendation'] ?? '' ); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endif; ?>
                    <?php $this->render_section_fields( 'pls_opt_core' ); ?>
                </div>

                <!-- 2. Frontend -->
                <div id="tab-frontend" class="pls-tab-content">
                    <h2 class="pls-section-title"><?php _e( 'Frontend Optimization', 'pls-optimize' ); ?></h2>
                    <?php $this->render_section_fields( 'pls_opt_frontend' ); ?>
                </div>

                <!-- 3. Cache & CSS -->
                <div id="tab-cache" class="pls-tab-content">
                    <h2 class="pls-section-title"><?php _e( 'Cache & Critical CSS', 'pls-optimize' ); ?></h2>
                    <?php $this->render_section_fields( 'pls_opt_cache' ); ?>
                </div>

                <!-- 4. Asset Manager -->
                <div id="tab-assets" class="pls-tab-content">
                    <h2 class="pls-section-title"><?php _e( 'Asset Manager', 'pls-optimize' ); ?></h2>
                    <?php $this->render_section_fields( 'pls_opt_assets' ); ?>
                </div>

                <!-- 5. Media (Merged) -->
                <div id="tab-media" class="pls-tab-content">
                    <h2 class="pls-section-title"><?php _e( 'Media Optimization', 'pls-optimize' ); ?></h2>
                    <?php $this->render_section_fields( 'pls_opt_media' ); ?>

                    <div style="margin: 30px 0; border-top: 1px solid #e5e7eb;"></div>

                    <h3 class="pls-section-subtitle" style="font-size:1.1em; font-weight:600; margin-bottom:15px;"><?php _e( 'Advanced Media', 'pls-optimize' ); ?></h3>
                    <div style="background: #f9fafb; padding: 20px; border-radius: 8px; border: 1px solid #e5e7eb;">
                        <?php $this->render_section_fields( 'pls_opt_adv_media' ); ?>
                    </div>
                </div>

                <!-- 8. DB & Server -->
                <div id="tab-db" class="pls-tab-content">
                    <h2 class="pls-section-title"><?php _e( 'Database & Editor', 'pls-optimize' ); ?></h2>
                    <?php $this->render_section_fields( 'pls_opt_db' ); ?>

                    <div style="margin: 30px 0; border-top: 1px solid #e5e7eb;"></div>
                    <h3 class="pls-section-subtitle" style="font-size:1.1em; font-weight:600; margin-bottom:15px;"><?php _e( 'Server & API', 'pls-optimize' ); ?></h3>
                    <?php $this->render_section_fields( 'pls_opt_server' ); ?>
                </div>

                <!-- 9. Security -->
                <div id="tab-security" class="pls-tab-content">
                     <h2 class="pls-section-title"><?php _e( 'Security Hardening', 'pls-optimize' ); ?></h2>
                     <?php $this->render_section_fields( 'pls_opt_security' ); ?>
                </div>

                <!-- 10. WooCommerce -->
                <div id="tab-woo" class="pls-tab-content">
                    <h2 class="pls-section-title"><?php _e( 'WooCommerce Optimization', 'pls-optimize' ); ?></h2>
                    <?php $this->render_section_fields( 'pls_opt_woo' ); ?>
                </div>

                <!-- 11. Analytics -->
                <div id="tab-analytics" class="pls-tab-content">
                    <?php include PLS_OPT_PATH . 'inc/admin/views/analytics-page.php'; ?>
                </div>

                <!-- 12. System Tools -->
                <div id="tab-system" class="pls-tab-content">
                    <h2 class="pls-section-title"><?php _e( 'System Health & Tools', 'pls-optimize' ); ?></h2>

                    <?php
                    $rollbacks = get_option( 'pls_opt_rollbacks', [] );
                    if ( ! empty( $rollbacks ) ) :
                    ?>
                    <div class="pls-card" style="padding: 20px; background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; margin-bottom: 20px;">
                        <h3 style="margin-top:0; color:#ef4444;"><span class="dashicons dashicons-undo"></span> <?php _e( 'Configuration Rollback', 'pls-optimize' ); ?></h3>
                        <p class="description"><?php _e( 'Restore a previous configuration if something went wrong.', 'pls-optimize' ); ?></p>
                        <table class="widefat striped" style="margin-top:15px; border:none;">
                            <thead>
                                <tr>
                                    <th><?php _e( 'Date & Time', 'pls-optimize' ); ?></th>
                                    <th><?php _e( 'Action', 'pls-optimize' ); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ( $rollbacks as $index => $point ) : ?>
                                <tr>
                                    <td><?php echo date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $point['time'] ); ?></td>
                                    <td>
                                        <a href="<?php echo wp_nonce_url( add_query_arg( [ 'pls_action' => 'rollback', 'index' => $index ], admin_url( 'admin.php' ) ), 'pls_rollback_nonce' ); ?>" class="button button-small" onclick="return confirm('<?php _e( 'Are you sure you want to rollback to this version?', 'pls-optimize' ); ?>');">
                                            <?php _e( 'Restore', 'pls-optimize' ); ?>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>

                    <div class="pls-card" style="padding: 20px; background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 8px;">
                        <h3><?php _e( 'Self-Check Tool', 'pls-optimize' ); ?></h3>
                        <p><?php _e( 'Run a quick diagnostic to ensure everything is configured correctly.', 'pls-optimize' ); ?></p>
                        <button type="button" id="pls-run-check" class="button button-primary" style="margin-top:10px;">
                            <?php _e( 'Run Health Check', 'pls-optimize' ); ?>
                        </button>

                        <div id="pls-check-results" style="margin-top: 20px; display:none;">
                            <!-- Results populated by JS -->
                        </div>
                    </div>
                </div>

                <!-- 13. Changelog -->
                <div id="tab-changelog" class="pls-tab-content">
                    <h2 class="pls-section-title"><?php _e( 'Changelog', 'pls-optimize' ); ?></h2>
                    <div class="pls-field-row" style="margin-top: 20px; background: #fff; border-left: 4px solid #10b981;">
                        <div class="pls-field-info" style="width: 100%;">
                            <label class="pls-field-label" style="display:flex; align-items:center; gap:8px;">
                                <span class="dashicons dashicons-megaphone" style="color:#10b981"></span>
                                <?php echo esc_html( sprintf( __( 'What\'s New in v%s', 'pls-optimize' ), PLS_OPT_VERSION ) ); ?>
                            </label>
                            <div class="pls-changelog-content" style="margin-top: 15px; font-size: 13px; color: #4b5563; line-height: 1.6;">
                                <?php
                                $readme_path = PLS_OPT_PATH . 'README.md';
                                if ( file_exists( $readme_path ) ) {
                                    $readme_content = file_get_contents( $readme_path );
                                    // Extract changelog for current version
                                    // Matches "### 1.2.0" ... until next "###" or end of file
                                    if ( preg_match( '/###\s+' . preg_quote( PLS_OPT_VERSION, '/' ) . '.*?\n(.*?)(?:\n###|\Z)/s', $readme_content, $matches ) ) {
                                        $changelog = trim($matches[1]);
                                        // Basic Markdown parsing for display
                                        $changelog = preg_replace( '/\*\*(.*?)\*\*/', '<strong>$1</strong>', $changelog );
                                        $changelog = preg_replace( '/^\*\s+(.*?)$/m', '<div style="margin-bottom:4px; display:flex; align-items:flex-start;"><span style="margin-right:6px; color:#10b981">•</span> <span>$1</span></div>', $changelog );
                                        // Handle nested lists (indentation)
                                        $changelog = preg_replace( '/^\s{4}\*\s+(.*?)$/m', '<div style="margin-left:20px; margin-bottom:2px; font-size:95%; color:#6b7280;">- $1</div>', $changelog );

                                        echo $changelog;
                                    } else {
                                        printf(
                                            wp_kses_post( __( 'Check <a href="%s" target="_blank" rel="noopener noreferrer">pha.vn</a> for details.', 'pls-optimize' ) ),
                                            esc_url( 'https://pha.vn' )
                                        );
                                    }
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pls-save-bar">
                    <button type="submit" name="submit" id="submit" class="pls-btn-primary">
                        <span class="dashicons dashicons-saved" style="margin-right: 5px; line-height: 1.3;"></span> <?php _e( 'Save Changes', 'pls-optimize' ); ?>
                    </button>
                </div>

            </div>
        </div>
    </form>
</div>
