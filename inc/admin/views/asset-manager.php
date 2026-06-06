<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// Calculate quick stats for Visual Script Manager (New Premium Feature)
$total_assets = 0;
$active_assets = 0;
$disabled_assets = 0;
foreach ( $groups as $group_id => $assets ) {
    if ( empty($assets) ) continue;
    $total_assets += count($assets);
    foreach ( $assets as $asset ) {
        if ( $asset['status'] === 'off' ) {
            $disabled_assets++;
        } else {
            $active_assets++;
        }
    }
}
?>
<div class="pls-asset-manager">
    <!-- Header -->
    <div class="pls-asset-header">
        <div class="pls-asset-intro">
            <h3 style="margin:0 0 5px 0; font-size:18px; font-weight:700; color:#1e293b;"><?php _e( 'Visual Script Manager', 'pls-optimize' ); ?></h3>
            <p class="description">
                <?php _e( 'Deactivate redundant files (JS/CSS) dynamically to lighten page payload and achieve maximum loading speeds.', 'pls-optimize' ); ?>
            </p>
        </div>
        <div class="pls-asset-actions">
            <button type="button" id="pls-refresh-assets" class="button button-secondary">
                <span class="dashicons dashicons-update"></span> <?php _e( 'Reset & Recapture', 'pls-optimize' ); ?>
            </button>
        </div>
    </div>

    <!-- Script Manager Stats Banner (New Premium UI Component) -->
    <div class="pls-asset-stats-banner">
        <div class="pls-asset-stat-box">
            <span class="dashicons dashicons-media-code"></span>
            <div class="pls-asset-stat-info">
                <strong><?php echo $total_assets; ?></strong>
                <small><?php _e( 'Total Captured', 'pls-optimize' ); ?></small>
            </div>
        </div>
        <div class="pls-asset-stat-box active">
            <span class="dashicons dashicons-yes"></span>
            <div class="pls-asset-stat-info">
                <strong><?php echo $active_assets; ?></strong>
                <small><?php _e( 'Active Scripts', 'pls-optimize' ); ?></small>
            </div>
        </div>
        <div class="pls-asset-stat-box disabled">
            <span class="dashicons dashicons-no"></span>
            <div class="pls-asset-stat-info">
                <strong><?php echo $disabled_assets; ?></strong>
                <small><?php _e( 'Disabled Scripts', 'pls-optimize' ); ?></small>
            </div>
        </div>
        <div class="pls-asset-stat-box savings">
            <span class="dashicons dashicons-dashboard"></span>
            <div class="pls-asset-stat-info">
                <strong><?php echo $disabled_assets * 35; ?> KB</strong>
                <small><?php _e( 'Est. Size Saved', 'pls-optimize' ); ?></small>
            </div>
        </div>
    </div>

    <!-- Asset Search & Filter Bar -->
    <div class="pls-asset-search-bar">
        <div class="pls-asset-search-input-wrap">
            <span class="dashicons dashicons-search"></span>
            <input type="search" id="pls-assets-search" class="pls-asset-search-input" placeholder="<?php esc_attr_e( 'Type handle name or script URL to filter...', 'pls-optimize' ); ?>">
        </div>
        <div class="pls-asset-filters-wrap">
            <select id="pls-asset-filter-type" class="pls-asset-filter-select">
                <option value="all"><?php esc_html_e( 'All Types', 'pls-optimize' ); ?></option>
                <option value="script"><?php esc_html_e( 'JS (Scripts)', 'pls-optimize' ); ?></option>
                <option value="style"><?php esc_html_e( 'CSS (Styles)', 'pls-optimize' ); ?></option>
            </select>
            <select id="pls-asset-filter-source" class="pls-asset-filter-select">
                <option value="all"><?php esc_html_e( 'All Sources', 'pls-optimize' ); ?></option>
                <option value="core"><?php esc_html_e( 'Core', 'pls-optimize' ); ?></option>
                <option value="theme"><?php esc_html_e( 'Theme', 'pls-optimize' ); ?></option>
                <option value="plugin"><?php esc_html_e( 'Plugins', 'pls-optimize' ); ?></option>
            </select>
        </div>
    </div>

    <div class="pls-asset-tree">
        <?php foreach ( $groups as $group_id => $assets ) : if ( empty($assets) ) continue; ?>
            <div class="pls-asset-group" data-group="<?php echo esc_attr($group_id); ?>">
                <div class="pls-asset-group-header">
                    <span class="dashicons dashicons-arrow-down-alt2"></span>
                    <?php $group_title = isset( $group_labels[ $group_id ] ) ? $group_labels[ $group_id ] : ucfirst( $group_id ); ?>
                    <strong class="group-title"><?php echo esc_html( $group_title ); ?></strong>
                    <span class="pls-count"><?php echo count($assets); ?></span>
                    
                    <div class="pls-asset-group-actions">
                        <a class="pls-group-bulk-toggle" data-action="enable-all"><?php esc_html_e( 'Enable All', 'pls-optimize' ); ?></a>
                        <span style="color:#cbd5e1; margin:0 2px;">|</span>
                        <a class="pls-group-bulk-toggle" data-action="disable-all"><?php esc_html_e( 'Disable All', 'pls-optimize' ); ?></a>
                    </div>
                </div>
                
                <div class="pls-asset-list">
                    <?php foreach ( $assets as $asset ) :
                        $is_script = $asset['type'] === 'script';
                        $source_icon = 'admin-generic';
                        if ( $asset['source'] === 'theme' ) $source_icon = 'admin-appearance';
                        elseif ( strpos($asset['source'], 'plugin') !== false ) $source_icon = 'admin-plugins';
                    ?>
                        <div class="pls-asset-item <?php echo $asset['status'] === 'off' ? 'is-disabled' : ''; ?>" data-handle="<?php echo esc_attr($asset['handle']); ?>" data-type="<?php echo esc_attr($asset['type']); ?>">
                            <div class="pls-asset-status-indicator"></div>
                            <div class="pls-asset-info">
                                <div class="pls-asset-main">
                                    <span class="dashicons dashicons-<?php echo $source_icon; ?> asset-source-icon"></span>
                                    <span class="asset-handle"><?php echo esc_html($asset['handle']); ?></span>
                                    <span class="asset-type-badge <?php echo $is_script ? 'type-js' : 'type-css'; ?>">
                                        <?php echo $is_script ? esc_html__( 'JS', 'pls-optimize' ) : esc_html__( 'CSS', 'pls-optimize' ); ?>
                                    </span>
                                </div>
                                <div class="pls-asset-url">
                                    <code><?php echo esc_html($asset['src']); ?></code>
                                </div>
                            </div>
                            <div class="pls-asset-control">
                                <label class="pls-switch">
                                    <input type="checkbox" class="pls-asset-toggle" <?php checked( $asset['status'], 'on' ); ?>>
                                    <span class="pls-slider round"></span>
                                </label>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>

        <?php if ( empty($groups['core']) && empty($groups['theme']) && empty($groups['plugin']) ) : ?>
            <div class="pls-notice pls-notice-info">
                <span class="dashicons dashicons-info"></span>
                <p><?php _e( 'No assets captured yet. Please visit your homepage as an admin to populate this list.', 'pls-optimize' ); ?></p>
            </div>
        <?php endif; ?>
    </div>
</div>
