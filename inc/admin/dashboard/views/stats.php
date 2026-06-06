<div class="pls-stats-grid">
    <div class="pls-stat-card">
        <span class="dashicons dashicons-database"></span>
        <div class="pls-stat-data">
            <strong><?php echo number_format_i18n($stats['db_cleaned']); ?></strong>
            <small><?php esc_html_e( 'Rows Cleaned', 'pls-optimize' ); ?></small>
        </div>
    </div>
    <div class="pls-stat-card">
        <span class="dashicons dashicons-images-alt2"></span>
        <div class="pls-stat-data">
            <strong><?php echo number_format_i18n($stats['media_optimized']); ?></strong>
            <small><?php esc_html_e( 'Images Optimized', 'pls-optimize' ); ?></small>
        </div>
    </div>
    <div class="pls-stat-card">
        <span class="dashicons dashicons-chart-area"></span>
        <div class="pls-stat-data">
            <strong><?php echo number_format_i18n($stats['today_views']); ?></strong>
            <small><?php esc_html_e( 'Today\'s Views', 'pls-optimize' ); ?></small>
        </div>
    </div>
</div>
