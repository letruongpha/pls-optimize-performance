<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// System Info
$php_ver = phpversion();
$mysql_ver = $GLOBALS['wpdb']->db_version();
$memory_limit = ini_get('memory_limit');

$score_color = '#ef4444'; // Red
$score_msg = __( 'Optimization needed', 'pls-optimize' );

if($score > 50) { $score_color = '#eab308'; $score_msg = __( 'Getting better', 'pls-optimize' ); } // Yellow
if($score > 80) { $score_color = '#22c55e'; $score_msg = __( 'Excellent!', 'pls-optimize' ); } // Green
?>
<div class="pls-dashboard-header">
    <div class="pls-health-card">
        <div class="pls-score-circle" style="background: conic-gradient(<?php echo $score_color; ?> <?php echo $score; ?>%, #e5e7eb 0);">
            <div class="pls-score-inner">
                <span class="pls-score-val"><?php echo $score; ?></span>
                <span class="pls-score-label"><?php _e( 'Health Score', 'pls-optimize' ); ?></span>
            </div>
        </div>
        <div class="pls-health-info">
            <h3><?php echo $score_msg; ?></h3>
            <p><?php _e( 'Current optimization level based on enabled modules.', 'pls-optimize' ); ?></p>
        </div>
    </div>

    <div class="pls-presets-card">
        <h3><?php _e( 'Quick Optimization Presets', 'pls-optimize' ); ?></h3>
        <div class="pls-preset-buttons">
            <button type="button" class="pls-preset-btn basic" data-preset="basic">
                <span class="dashicons dashicons-shield"></span>
                <strong><?php _e( 'Basic', 'pls-optimize' ); ?></strong>
                <small><?php _e( 'Safe & Stable', 'pls-optimize' ); ?></small>
            </button>
            <button type="button" class="pls-preset-btn advanced" data-preset="advanced">
                <span class="dashicons dashicons-performance"></span>
                <strong><?php _e( 'Advanced', 'pls-optimize' ); ?></strong>
                <small><?php _e( 'Recommended', 'pls-optimize' ); ?></small>
            </button>
            <button type="button" class="pls-preset-btn promax" data-preset="promax">
                <span class="dashicons dashicons-superhero"></span>
                <strong><?php _e( 'Pro Max', 'pls-optimize' ); ?></strong>
                <small><?php _e( 'Max Speed', 'pls-optimize' ); ?></small>
            </button>
        </div>
    </div>
</div>

<div class="pls-dashboard-grid">
    <!-- Stats Column -->
    <div class="pls-col-left">
        <h3 class="pls-grid-title"><?php _e( 'Impact Statistics', 'pls-optimize' ); ?></h3>
        <div class="pls-stats-grid">
            <div class="pls-stat-card">
                <span class="dashicons dashicons-database"></span>
                <div class="pls-stat-data">
                    <strong><?php echo esc_html( sprintf( __( '%s Items', 'pls-optimize' ), number_format_i18n( $stats['db_clean'] ) ) ); ?></strong>
                    <small><?php _e( 'Database Cleaned', 'pls-optimize' ); ?></small>
                </div>
            </div>
            <div class="pls-stat-card">
                <span class="dashicons dashicons-images-alt2"></span>
                <div class="pls-stat-data">
                    <strong><?php echo number_format_i18n($stats['img_opt']); ?></strong>
                    <small><?php _e( 'Images Optimized', 'pls-optimize' ); ?></small>
                </div>
            </div>
            <div class="pls-stat-card">
                <span class="dashicons dashicons-editor-code"></span>
                <div class="pls-stat-data">
                    <strong><?php echo $stats['scripts']; ?></strong>
                    <small><?php _e( 'Scripts Blocked', 'pls-optimize' ); ?></small>
                </div>
            </div>
        </div>

        <div class="pls-chart-container">
            <canvas id="pls-db-chart"></canvas>
        </div>
    </div>

    <!-- Monitor Column -->
    <div class="pls-col-right">
        <h3 class="pls-grid-title"><?php _e( 'System Monitor', 'pls-optimize' ); ?></h3>
        <table class="pls-specs-table">
            <tr>
                <td><?php _e( 'PHP Version', 'pls-optimize' ); ?></td>
                <td><span class="pls-badge-gray"><?php echo $php_ver; ?></span></td>
            </tr>
            <tr>
                <td><?php _e( 'MySQL Version', 'pls-optimize' ); ?></td>
                <td><span class="pls-badge-gray"><?php echo $mysql_ver; ?></span></td>
            </tr>
            <tr>
                <td><?php _e( 'Memory Limit', 'pls-optimize' ); ?></td>
                <td><span class="pls-badge-gray"><?php echo $memory_limit; ?></span></td>
            </tr>
        </table>

        <div class="pls-error-monitor">
            <h4><span class="dashicons dashicons-warning"></span> <?php _e( 'PHP Error Watchdog', 'pls-optimize' ); ?></h4>
            <?php
            $log_file = WP_CONTENT_DIR . '/debug.log';
            if ( file_exists( $log_file ) ) {
                $filesize = size_format( filesize( $log_file ) );
                echo '<div class="pls-log-status error" style="color:#ef4444; font-weight:600; margin-bottom:8px;">' . sprintf( __( 'Log found: %s', 'pls-optimize' ), $filesize ) . '</div>';
                ?>
                <div class="pls-log-terminal">
                    <div class="pls-log-terminal-header">
                        <span class="pls-log-terminal-dot"></span>
                        <span class="pls-log-terminal-dot"></span>
                        <span class="pls-log-terminal-dot"></span>
                        <span class="pls-log-terminal-title"><?php _e( 'debug.log console', 'pls-optimize' ); ?></span>
                    </div>
                    <div class="pls-log-terminal-body">
                        <code><?php
                        $lines = array_slice( file( $log_file ), -3 );
                        foreach ( $lines as $line ) {
                            echo esc_html( $line );
                        }
                        ?></code>
                    </div>
                </div>
                <?php
            } else {
                echo '<div class="pls-log-status success" style="color:#10b981; font-weight:600; display:flex; align-items:center; gap:6px;"><span class="dashicons dashicons-yes"></span> ' . __( 'No debug.log found (Good!)', 'pls-optimize' ) . '</div>';
            }
            ?>
        </div>
    </div>
</div>
