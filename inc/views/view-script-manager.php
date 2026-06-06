<div id="pls-script-manager-overlay">
    <div id="pls-script-manager-panel">
        <div class="pls-sm-header">
            <h2 class="pls-sm-title"><?php _e('Script Manager', 'pls-optimize'); ?></h2>
            <button id="pls-sm-close">&times;</button>
        </div>

        <div class="pls-sm-toolbar">
            <input type="text" id="pls-sm-search" placeholder="<?php esc_attr_e('Search scripts...', 'pls-optimize'); ?>" class="pls-sm-search">
            <select id="pls-sm-filter" class="pls-sm-filter">
                <option value="all"><?php _e('All', 'pls-optimize'); ?></option>
                <option value="css"><?php _e('CSS', 'pls-optimize'); ?></option>
                <option value="js"><?php _e('JS', 'pls-optimize'); ?></option>
            </select>
        </div>

        <div class="pls-sm-content">
            <?php foreach ( $assets as $group_name => $items ) : ?>
            <div class="pls-sm-group">
                <div class="pls-sm-group-header">
                    <span class="pls-sm-group-title"><?php echo esc_html($group_name); ?></span>
                    <span class="pls-sm-group-count"><?php echo count($items); ?></span>
                </div>
                <div class="pls-sm-group-body">
                    <?php foreach ( $items as $item ) :
                        $handle = $item['handle'];
                        $is_global_off = isset($db_settings[$handle]['status']) && $db_settings[$handle]['status'] === 'off';

                        $is_current_checked = false;
                        if ($is_global_off) {
                            // If Global Off, check if Current URL is in exceptions (Enable on this page)
                            if (isset($db_settings[$handle]['exceptions']) && is_array($db_settings[$handle]['exceptions']) && in_array($clean_url, $db_settings[$handle]['exceptions'])) {
                                 $is_current_checked = true;
                            }
                        } else {
                            // If Global On, check if Current URL is in disable list
                            if (isset($db_settings[$handle]['urls']) && is_array($db_settings[$handle]['urls']) && in_array($clean_url, $db_settings[$handle]['urls'])) {
                                 $is_current_checked = true;
                            }
                        }

                        $current_label = $is_global_off ? __('Enable on this page', 'pls-optimize') : __('Disable on this page', 'pls-optimize');
                        $current_style = $is_global_off ? 'color:#16a34a; font-weight:600;' : '';
                    ?>
                    <div class="pls-sm-item" data-handle="<?php echo esc_attr($item['handle']); ?>" data-type="<?php echo esc_attr($item['type']); ?>">
                        <div class="pls-sm-item-header">
                            <div>
                                <span class="pls-sm-handle"><?php echo esc_html($item['handle']); ?></span>
                                <span class="pls-sm-type <?php echo esc_attr($item['type']); ?>"><?php echo strtoupper($item['type']); ?></span>
                            </div>
                            <span class="pls-sm-size"><?php echo esc_html($item['size']); ?></span>
                        </div>
                        <div class="pls-sm-controls">
                            <label class="pls-control-option">
                                <input type="checkbox" class="pls-disable-everywhere" name="pls_disable_global[<?php echo esc_attr($item['handle']); ?>]" value="1" <?php checked($is_global_off); ?>>
                                <span style="font-weight: 500; color: #dc2626;"><?php _e('Disable everywhere', 'pls-optimize'); ?></span>
                            </label>
                            <label class="pls-control-option" style="<?php echo $current_style; ?>">
                                <input type="checkbox" class="pls-disable-current" name="pls_disable_url[<?php echo esc_attr($item['handle']); ?>]" value="1" <?php checked($is_current_checked); ?>>
                                <span class="pls-current-label"><?php echo esc_html($current_label); ?></span>
                            </label>
                        </div>
                        <div style="font-size:10px; color:#9ca3af; margin-top:3px; word-break:break-all;">
                            <?php echo esc_url($item['src']); ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="pls-sm-footer">
            <button id="pls-sm-cancel" class="pls-btn pls-btn-secondary"><?php _e('Cancel', 'pls-optimize'); ?></button>
            <button id="pls-sm-save" class="pls-btn pls-btn-primary"><?php _e('Save Changes', 'pls-optimize'); ?></button>
        </div>
    </div>
</div>
