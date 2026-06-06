<div class="pls-modules-grid">
    <?php
    $modules = array(
        'core' => array(
            'icon' => 'dashicons-admin-generic',
            'name' => __( 'Core Tweaks', 'pls-optimize' ),
            'desc' => __( 'Emoji, Embeds, Heartbeat', 'pls-optimize' ),
            'tab' => 'pls_opt_core'
        ),
        'frontend' => array(
            'icon' => 'dashicons-layout',
            'name' => __( 'Frontend', 'pls-optimize' ),
            'desc' => __( 'Lazyload, Preload, Delay JS', 'pls-optimize' ),
            'tab' => 'pls_opt_frontend'
        ),
        'media' => array(
            'icon' => 'dashicons-format-image',
            'name' => __( 'Media', 'pls-optimize' ),
            'desc' => __( 'WebP, Resize, Dimensions', 'pls-optimize' ),
            'tab' => 'pls_opt_media'
        ),
        'db' => array(
            'icon' => 'dashicons-database-export',
            'name' => __( 'Database', 'pls-optimize' ),
            'desc' => __( 'Cleaner, Revisions, Scheduler', 'pls-optimize' ),
            'tab' => 'pls_opt_db'
        ),
        'analytics' => array(
            'icon' => 'dashicons-chart-bar',
            'name' => __( 'Analytics', 'pls-optimize' ),
            'desc' => __( 'Local tracking, Privacy-first', 'pls-optimize' ),
            'tab' => 'pls_opt_analytics'
        ),
        'critical_css' => array(
            'icon' => 'dashicons-art',
            'name' => __( 'Critical CSS', 'pls-optimize' ),
            'desc' => __( 'Eliminate Render-blocking', 'pls-optimize' ),
            'tab' => 'pls_opt_cache'
        ),
    );

    foreach ($modules as $key => $mod) :
        // For now status is mock or we can check specific options
        $is_active = true;
        $settings_url = admin_url('admin.php?page=pls-optimize&tab=' . $mod['tab']);
    ?>
    <div class="pls-module-card <?php echo $is_active ? 'active' : ''; ?>">
        <div class="module-icon">
            <span class="dashicons <?php echo $mod['icon']; ?>"></span>
        </div>
        <div class="module-info">
            <h3><a href="<?php echo esc_url( $settings_url ); ?>"><?php echo esc_html( $mod['name'] ); ?></a></h3>
            <p><?php echo esc_html( $mod['desc'] ); ?></p>
        </div>
        <div class="module-action">
            <a href="<?php echo esc_url( $settings_url ); ?>" class="button button-small module-settings-btn" title="<?php esc_attr_e( 'Configure', 'pls-optimize' ); ?>">
                <span class="dashicons dashicons-admin-settings"></span>
            </a>
            <!-- Temporarily hide switch as it implies global on/off which is complex -->
            <!--
            <label class="pls-switch">
                <input type="checkbox" checked>
                <span class="pls-slider"></span>
            </label>
            -->
        </div>
    </div>
    <?php endforeach; ?>
</div>

