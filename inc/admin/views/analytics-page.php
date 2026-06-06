<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

global $wpdb;
$table = $wpdb->prefix . 'pls_analytics';

// Get averages for the last 7 days
$stats = $wpdb->get_row("
    SELECT
        AVG(ttfb) as avg_ttfb,
        AVG(fcp) as avg_fcp,
        AVG(lcp) as avg_lcp,
        AVG(cls) as avg_cls,
        AVG(dom_nodes) as avg_dom,
        COUNT(*) as total_samples
    FROM $table
    WHERE created_at >= NOW() - INTERVAL 7 DAY
    AND ttfb IS NOT NULL
");

$avg_ttfb = $stats->avg_ttfb ? round($stats->avg_ttfb) : 0;
$avg_fcp = $stats->avg_fcp ? round($stats->avg_fcp / 1000, 2) : 0;
$avg_lcp = $stats->avg_lcp ? round($stats->avg_lcp / 1000, 2) : 0;
$avg_cls = $stats->avg_cls ? round($stats->avg_cls, 3) : 0;
$avg_dom = $stats->avg_dom ? round($stats->avg_dom) : 0;

// Calculate a simple performance score (0-100)
$score = 100;
if ($avg_ttfb > 800) $score -= 10;
if ($avg_ttfb > 1800) $score -= 15;
if ($avg_lcp > 2.5) $score -= 20;
if ($avg_lcp > 4) $score -= 20;
if ($avg_cls > 0.1) $score -= 15;
if ($avg_cls > 0.25) $score -= 10;
if ($avg_dom > 1500) $score -= 5;
if ($avg_dom > 3000) $score -= 5;
$score = max(0, $score);

$score_color = '#10b981'; // Green
if ($score < 90) $score_color = '#f59e0b'; // Orange
if ($score < 50) $score_color = '#ef4444'; // Red

?>
<div class="pls-analytics-wrap">
    <div class="pls-analytics-header" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:30px; background:#fff; padding:20px; border-radius:12px; border:1px solid #e5e7eb;">
        <div>
            <h2 style="margin:0; font-size:20px;"><?php _e('Performance Real-User Monitoring', 'pls-optimize'); ?></h2>
            <p style="margin:5px 0 0; color:#6b7280;"><?php printf(__('Based on %s recent page visits (Last 7 days)', 'pls-optimize'), number_format_i18n($stats->total_samples)); ?></p>
        </div>
        <div class="pls-score-badge" style="background:<?php echo $score_color; ?>; color:#fff; padding:10px 20px; border-radius:30px; font-weight:bold; font-size:18px;">
            <?php echo esc_html( sprintf( __( '%s/100 Health', 'pls-optimize' ), $score ) ); ?>
        </div>
    </div>

    <div class="pls-gauges-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px;">
        <!-- TTFB Gauge -->
        <div class="pls-gauge-card" style="background:#fff; padding:20px; border-radius:12px; border:1px solid #e5e7eb; text-align:center;">
            <h3 style="margin-top:0; font-size:14px; color:#4b5563;"><?php esc_html_e( 'TTFB (Server Response)', 'pls-optimize' ); ?></h3>
            <div style="height:150px; position:relative;">
                <canvas id="gauge-ttfb"></canvas>
                <div style="position:absolute; bottom:15px; left:0; right:0; font-size:24px; font-weight:bold;"><?php echo esc_html( sprintf( __( '%sms', 'pls-optimize' ), $avg_ttfb ) ); ?></div>
            </div>
            <div style="font-size:12px; color:#9ca3af; margin-top:10px;"><?php esc_html_e( 'Good: < 800ms', 'pls-optimize' ); ?></div>
        </div>

        <!-- LCP Gauge -->
        <div class="pls-gauge-card" style="background:#fff; padding:20px; border-radius:12px; border:1px solid #e5e7eb; text-align:center;">
            <h3 style="margin-top:0; font-size:14px; color:#4b5563;"><?php esc_html_e( 'LCP (Largest Content)', 'pls-optimize' ); ?></h3>
            <div style="height:150px; position:relative;">
                <canvas id="gauge-lcp"></canvas>
                <div style="position:absolute; bottom:15px; left:0; right:0; font-size:24px; font-weight:bold;"><?php echo esc_html( sprintf( __( '%ss', 'pls-optimize' ), $avg_lcp ) ); ?></div>
            </div>
            <div style="font-size:12px; color:#9ca3af; margin-top:10px;"><?php esc_html_e( 'Good: < 2.5s', 'pls-optimize' ); ?></div>
        </div>

        <!-- CLS Gauge -->
        <div class="pls-gauge-card" style="background:#fff; padding:20px; border-radius:12px; border:1px solid #e5e7eb; text-align:center;">
            <h3 style="margin-top:0; font-size:14px; color:#4b5563;"><?php esc_html_e( 'CLS (Visual Stability)', 'pls-optimize' ); ?></h3>
            <div style="height:150px; position:relative;">
                <canvas id="gauge-cls"></canvas>
                <div style="position:absolute; bottom:15px; left:0; right:0; font-size:24px; font-weight:bold;"><?php echo esc_html( $avg_cls ); ?></div>
            </div>
            <div style="font-size:12px; color:#9ca3af; margin-top:10px;"><?php esc_html_e( 'Good: < 0.1', 'pls-optimize' ); ?></div>
        </div>

        <!-- DOM Gauge -->
        <div class="pls-gauge-card" style="background:#fff; padding:20px; border-radius:12px; border:1px solid #e5e7eb; text-align:center;">
            <h3 style="margin-top:0; font-size:14px; color:#4b5563;"><?php esc_html_e( 'DOM Nodes (Depth)', 'pls-optimize' ); ?></h3>
            <div style="height:150px; position:relative;">
                <canvas id="gauge-dom"></canvas>
                <div style="position:absolute; bottom:15px; left:0; right:0; font-size:24px; font-weight:bold;"><?php echo esc_html( number_format_i18n( $avg_dom ) ); ?></div>
            </div>
            <div style="font-size:12px; color:#9ca3af; margin-top:10px;"><?php esc_html_e( 'Good: < 1,500', 'pls-optimize' ); ?></div>
        </div>
    </div>

    <div class="pls-perf-hints" style="margin-top:30px; display:grid; grid-template-columns: 1fr 1fr; gap:20px;">
        <div style="background:#f9fafb; padding:20px; border-radius:12px; border:1px solid #e5e7eb;">
            <h4 style="margin-top:0; color:#1f2937;"><span class="dashicons dashicons-lightbulb" style="color:#f59e0b"></span> <?php esc_html_e( 'Optimization Tips', 'pls-optimize' ); ?></h4>
            <ul style="margin:10px 0 0; padding-left:20px; color:#4b5563; line-height:1.6;">
                <?php if ($avg_ttfb > 800): ?>
                    <li><strong><?php esc_html_e( 'Improve TTFB:', 'pls-optimize' ); ?></strong> <?php esc_html_e( 'Consider enabling "Disk Page Cache" and "REST API Cache".', 'pls-optimize' ); ?></li>
                <?php endif; ?>
                <?php if ($avg_lcp > 2.5): ?>
                    <li><strong><?php esc_html_e( 'Optimize LCP:', 'pls-optimize' ); ?></strong> <?php esc_html_e( 'Ensure "Preload Featured Image" and "Optimize LCP Image" are active.', 'pls-optimize' ); ?></li>
                <?php endif; ?>
                <?php if ($avg_cls > 0.1): ?>
                    <li><strong><?php esc_html_e( 'Reduce CLS:', 'pls-optimize' ); ?></strong> <?php esc_html_e( 'Use "Auto Image Dimensions" and check for fonts without display:swap.', 'pls-optimize' ); ?></li>
                <?php endif; ?>
                <?php if ($avg_dom > 1500): ?>
                    <li><strong><?php esc_html_e( 'Simplify DOM:', 'pls-optimize' ); ?></strong> <?php esc_html_e( 'Use "DOM Smart Strip" to remove redundant wrapper divs.', 'pls-optimize' ); ?></li>
                <?php endif; ?>
                <li><?php esc_html_e( 'Track these metrics daily to see the impact of your optimizations.', 'pls-optimize' ); ?></li>
            </ul>
        </div>
        <div style="background:#f9fafb; padding:20px; border-radius:12px; border:1px solid #e5e7eb;">
            <h4 style="margin-top:0; color:#1f2937;"><span class="dashicons dashicons-chart-area" style="color:#3b82f6"></span> <?php esc_html_e( 'Metric Definitions', 'pls-optimize' ); ?></h4>
            <div style="font-size:13px; color:#6b7280;">
                <p><strong><?php esc_html_e( 'TTFB:', 'pls-optimize' ); ?></strong> <?php esc_html_e( 'Time to First Byte. How fast your server responds.', 'pls-optimize' ); ?></p>
                <p><strong><?php esc_html_e( 'LCP:', 'pls-optimize' ); ?></strong> <?php esc_html_e( 'Largest Contentful Paint. When the main content is visible.', 'pls-optimize' ); ?></p>
                <p><strong><?php esc_html_e( 'CLS:', 'pls-optimize' ); ?></strong> <?php esc_html_e( 'Cumulative Layout Shift. How much the page jumps around during load.', 'pls-optimize' ); ?></p>
                <p><strong><?php esc_html_e( 'DOM Nodes:', 'pls-optimize' ); ?></strong> <?php esc_html_e( 'Total number of HTML elements. Too many nodes slow down rendering.', 'pls-optimize' ); ?></p>
            </div>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    if (typeof Chart === 'undefined') return;

    const createGauge = (id, val, max, ranges) => {
        const canvas = document.getElementById(id);
        const ctx = canvas.getContext('2d');

        // Create linear gradient for gauge color
        const gradient = ctx.createLinearGradient(0, 0, 0, 100);
        let colorStart = '#ef4444'; // Red
        let colorEnd = '#f87171';
        if (val <= ranges.good) {
            colorStart = '#10b981'; // Green
            colorEnd = '#34d399';
        } else if (val <= ranges.neutral) {
            colorStart = '#f59e0b'; // Orange
            colorEnd = '#fbbf24';
        }
        gradient.addColorStop(0, colorStart);
        gradient.addColorStop(1, colorEnd);

        new Chart(ctx, {
            type: 'doughnut',
            data: {
                datasets: [{
                    data: [val, max - val],
                    backgroundColor: [gradient, '#f1f5f9'],
                    borderWidth: 0,
                    circumference: 180,
                    rotation: 270,
                    cutout: '80%',
                    borderRadius: 10
                }]
            },
            options: {
                aspectRatio: 1.5,
                plugins: {
                    legend: { display: false },
                    tooltip: { enabled: false }
                },
                responsive: true,
                maintainAspectRatio: false
            }
        });
    };

    // TTFB: Max 3000ms, Good 800, Neutral 1800
    createGauge('gauge-ttfb', <?php echo min($avg_ttfb, 3000); ?>, 3000, {good: 800, neutral: 1800});

    // LCP: Max 10s, Good 2.5, Neutral 4
    createGauge('gauge-lcp', <?php echo min($avg_lcp, 10); ?>, 10, {good: 2.5, neutral: 4});

    // CLS: Max 1.0, Good 0.1, Neutral 0.25
    createGauge('gauge-cls', <?php echo min($avg_cls, 1); ?>, 1, {good: 0.1, neutral: 0.25});

    // DOM: Max 5000, Good 1500, Neutral 3000
    createGauge('gauge-dom', <?php echo min($avg_dom, 5000); ?>, 5000, {good: 1500, neutral: 3000});
});
</script>
