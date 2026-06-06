<?php
$options = get_option( 'pls_opt_settings', array() );
$guardrail_debug_enabled = ! empty( $options['guardrail_debug'] );
?>
<div class="pls-wrap">
    <!-- Header -->
    <div class="pls-header">
        <div class="pls-brand-container">
            <div class="pls-mascot">
                <img src="<?php echo esc_url( PLS_OPT_URL . 'assets/img/mascot.webp' ); ?>" alt="<?php esc_attr_e( 'PLS Optimize Mascot', 'pls-optimize' ); ?>">
            </div>
            <div class="pls-brand">
                <h1><?php echo esc_html( sprintf( __( 'PLS Optimize Performance Pro v%s', 'pls-optimize' ), PLS_OPT_VERSION ) ); ?></h1>
                <p><?php esc_html_e( 'Command Center - Performance optimization control center.', 'pls-optimize' ); ?></p>
            </div>
        </div>
        <div class="pls-meta">
            <a href="https://pha.vn" target="_blank" class="button button-secondary"><?php esc_html_e( 'Homepage', 'pls-optimize' ); ?></a>
            <a href="https://pha.vn/docs" target="_blank" class="button button-secondary"><?php esc_html_e( 'Documentation', 'pls-optimize' ); ?></a>
        </div>
    </div>

    <!-- Main Grid -->
    <div class="pls-dashboard-grid">
        <!-- Left Column: Stats & Modules -->
        <div class="pls-col-left">
            <!-- Quick Stats -->
            <?php include PLS_OPT_PATH . 'inc/admin/dashboard/views/stats.php'; ?>

            <h2 class="pls-section-title"><?php esc_html_e( 'Modules Manager', 'pls-optimize' ); ?></h2>
            <!-- Modules Grid -->
            <?php include PLS_OPT_PATH . 'inc/admin/dashboard/views/modules-grid.php'; ?>
        </div>

        <!-- Right Column: System Health & Actions -->
        <div class="pls-col-right">
            <!-- System Health Card -->
            <div class="pls-health-card">
                <div class="pls-score-circle">
                    <div class="pls-score-inner">
                        <span class="pls-score-val">100</span>
                        <span class="pls-score-label"><?php esc_html_e( 'Health', 'pls-optimize' ); ?></span>
                    </div>
                </div>
                <div class="pls-health-info">
                    <h3><?php esc_html_e( 'System Status', 'pls-optimize' ); ?></h3>
                    <p><?php echo esc_html( sprintf( __( 'PHP: %s', 'pls-optimize' ), $system_health['php_version'] ) ); ?></p>
                    <p><?php echo esc_html( sprintf( __( 'Memory: %s', 'pls-optimize' ), $system_health['memory_limit'] ) ); ?></p>
                    <p><?php echo esc_html( sprintf( __( 'Server: %s', 'pls-optimize' ), str_replace( 'nginx/', 'Nginx ', str_replace( 'Apache/', 'Apache ', $system_health['server_software'] ) ) ) ); ?></p>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="pls-presets-card" style="margin-top: 24px;">
                <h3><?php esc_html_e( 'Quick Actions', 'pls-optimize' ); ?></h3>
                <div class="pls-quick-actions">
                    <button class="button button-primary" style="width:100%; margin-bottom:10px;"><?php esc_html_e( 'Clear All Cache', 'pls-optimize' ); ?></button>
                    <button class="button button-secondary" style="width:100%;"><?php esc_html_e( 'Optimize Database', 'pls-optimize' ); ?></button>
                </div>
            </div>

            <?php if ( $guardrail_debug_enabled ) : ?>
                <div class="pls-presets-card" style="margin-top: 24px;">
                    <h3><?php esc_html_e( 'Guardrail Decision Logs', 'pls-optimize' ); ?></h3>
                    <?php if ( ! empty( $guardrail_logs ) ) : ?>
                        <div style="max-height: 260px; overflow: auto; border: 1px solid #e5e7eb; border-radius: 8px; background: #fff;">
                            <table style="width:100%; border-collapse: collapse; font-size: 12px;">
                                <thead>
                                    <tr>
                                        <th style="text-align:left; padding:8px; border-bottom:1px solid #eee;"><?php esc_html_e( 'Time', 'pls-optimize' ); ?></th>
                                        <th style="text-align:left; padding:8px; border-bottom:1px solid #eee;"><?php esc_html_e( 'Feature', 'pls-optimize' ); ?></th>
                                        <th style="text-align:left; padding:8px; border-bottom:1px solid #eee;"><?php esc_html_e( 'Decision', 'pls-optimize' ); ?></th>
                                        <th style="text-align:left; padding:8px; border-bottom:1px solid #eee;"><?php esc_html_e( 'Reason', 'pls-optimize' ); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ( $guardrail_logs as $log ) : ?>
                                        <tr>
                                            <td style="padding:8px; border-bottom:1px solid #f5f5f5;"><?php echo esc_html( isset( $log['time'] ) ? $log['time'] : '' ); ?></td>
                                            <td style="padding:8px; border-bottom:1px solid #f5f5f5;"><?php echo esc_html( isset( $log['feature'] ) ? $log['feature'] : '' ); ?></td>
                                            <td style="padding:8px; border-bottom:1px solid #f5f5f5;"><?php echo esc_html( isset( $log['decision'] ) ? $log['decision'] : '' ); ?></td>
                                            <td style="padding:8px; border-bottom:1px solid #f5f5f5;"><?php echo esc_html( isset( $log['reason'] ) ? $log['reason'] : '' ); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <p style="margin-top:8px;">
                            <button type="button" class="button button-secondary" id="pls-clear-guardrail-logs" data-nonce="<?php echo esc_attr( $admin_nonce ); ?>">
                                <?php esc_html_e( 'Clear Guardrail Logs', 'pls-optimize' ); ?>
                            </button>
                        </p>
                        <script>
                        (function() {
                            var btn = document.getElementById('pls-clear-guardrail-logs');
                            if (!btn) return;
                            btn.addEventListener('click', function() {
                                var form = new URLSearchParams();
                                form.append('action', 'pls_clear_guardrail_logs');
                                form.append('nonce', btn.getAttribute('data-nonce'));
                                fetch('<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                                    body: form.toString()
                                }).then(function(response) {
                                    if (!response.ok) {
                                        throw new Error('<?php echo esc_js( __( 'Failed to clear logs', 'pls-optimize' ) ); ?>');
                                    }
                                    window.location.reload();
                                }).catch(function() {
                                    alert('<?php echo esc_js( __( 'Unable to clear guardrail logs.', 'pls-optimize' ) ); ?>');
                                });
                            });
                        })();
                        </script>
                    <?php else : ?>
                        <p><?php esc_html_e( 'No guardrail logs yet.', 'pls-optimize' ); ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
