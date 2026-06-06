<div class="pls-wizard-wrap">
    <div class="pls-wizard-header">
        <div class="pls-logo">
            <img src="<?php echo esc_url( PLS_OPT_URL . 'assets/img/mascot.webp' ); ?>" alt="<?php esc_attr_e( 'PLS Optimize', 'pls-optimize' ); ?>" width="50">
            <span><?php esc_html_e( 'PLS Optimize Setup', 'pls-optimize' ); ?></span>
        </div>
        <ul class="pls-wizard-steps">
            <li class="active" data-step="welcome"><?php esc_html_e( '1. Welcome', 'pls-optimize' ); ?></li>
            <li data-step="scan"><?php esc_html_e( '2. Server Check', 'pls-optimize' ); ?></li>
            <li data-step="optimize"><?php esc_html_e( '3. Auto Optimize', 'pls-optimize' ); ?></li>
            <li data-step="finish"><?php esc_html_e( '4. Finish', 'pls-optimize' ); ?></li>
        </ul>
    </div>

    <div class="pls-wizard-content">
        <!-- Step 1: Welcome -->
        <div class="wizard-step active" id="step-welcome">
            <h1><?php esc_html_e( 'Welcome to PLS Optimize! 🚀', 'pls-optimize' ); ?></h1>
            <p><?php esc_html_e( 'Our focused performance plugin helps your website run faster right away.', 'pls-optimize' ); ?></p>
            <p><?php esc_html_e( 'It only takes 2 minutes to apply a recommended baseline configuration.', 'pls-optimize' ); ?></p>
            <div class="wizard-actions">
                <button class="button button-primary button-hero next-step" data-next="scan"><?php esc_html_e( 'Start Now', 'pls-optimize' ); ?></button>
            </div>
        </div>

        <!-- Step 2: Server Scan -->
        <div class="wizard-step" id="step-scan">
            <h1><?php esc_html_e( 'Server Health Check 🏥', 'pls-optimize' ); ?></h1>
            <div class="scan-results">
                <div class="scan-item">
                    <span class="label"><?php esc_html_e( 'PHP Version:', 'pls-optimize' ); ?></span>
                    <span class="value" id="scan-php"><?php esc_html_e( 'Checking...', 'pls-optimize' ); ?></span>
                </div>
                <div class="scan-item">
                    <span class="label"><?php esc_html_e( 'Memory Limit:', 'pls-optimize' ); ?></span>
                    <span class="value" id="scan-memory"><?php esc_html_e( 'Checking...', 'pls-optimize' ); ?></span>
                </div>
                <div class="scan-item">
                    <span class="label"><?php esc_html_e( 'WebP Support:', 'pls-optimize' ); ?></span>
                    <span class="value" id="scan-webp"><?php esc_html_e( 'Checking...', 'pls-optimize' ); ?></span>
                </div>
            </div>
            <div class="wizard-actions">
                <button class="button button-secondary prev-step" data-prev="welcome"><?php esc_html_e( 'Back', 'pls-optimize' ); ?></button>
                <button class="button button-primary button-hero next-step" data-next="optimize"><?php esc_html_e( 'Continue', 'pls-optimize' ); ?></button>
            </div>
        </div>

        <!-- Step 3: Optimize -->
        <div class="wizard-step" id="step-optimize">
            <h1><?php esc_html_e( 'Automatic Optimization Setup ⚡', 'pls-optimize' ); ?></h1>
            <p><?php esc_html_e( 'What type of website are you running?', 'pls-optimize' ); ?></p>
            <div class="site-type-selector">
                <label class="type-card selected">
                    <input type="radio" name="site_type" value="blog" checked>
                    <div class="card-content">
                        <h3><?php esc_html_e( '📝 Blog / News', 'pls-optimize' ); ?></h3>
                        <p><?php esc_html_e( 'Optimizes caching, image compression, and lazy loading.', 'pls-optimize' ); ?></p>
                    </div>
                </label>
                <label class="type-card">
                    <input type="radio" name="site_type" value="shop">
                    <div class="card-content">
                        <h3><?php esc_html_e( '🛒 WooCommerce Shop', 'pls-optimize' ); ?></h3>
                        <p><?php esc_html_e( 'Optimizes cart fragments and redundant assets while preserving checkout stability.', 'pls-optimize' ); ?></p>
                    </div>
                </label>
            </div>
            <div class="optimization-summary">
                <h4><?php esc_html_e( 'The following modules will be enabled:', 'pls-optimize' ); ?></h4>
                <ul id="modules-list">
                    <li>✅ <?php esc_html_e( 'Core Tweaks', 'pls-optimize' ); ?></li>
                    <li>✅ <?php esc_html_e( 'Frontend Optimization', 'pls-optimize' ); ?></li>
                    <li>✅ <?php esc_html_e( 'Media Optimization', 'pls-optimize' ); ?></li>
                    <li>✅ <?php esc_html_e( 'Database Cleaner', 'pls-optimize' ); ?></li>
                </ul>
            </div>
            <div class="wizard-actions">
                <button class="button button-secondary prev-step" data-prev="scan"><?php esc_html_e( 'Back', 'pls-optimize' ); ?></button>
                <button class="button button-primary button-hero next-step" id="btn-apply-optimize" data-next="finish"><?php esc_html_e( 'Apply Optimization', 'pls-optimize' ); ?></button>
            </div>
        </div>

        <!-- Step 4: Finish -->
        <div class="wizard-step" id="step-finish">
            <h1><?php esc_html_e( 'All Set! 🎉', 'pls-optimize' ); ?></h1>
            <p><?php esc_html_e( 'Your website now has a baseline performance optimization profile.', 'pls-optimize' ); ?></p>
            <p><?php esc_html_e( 'Open the Dashboard Command Center to monitor and fine-tune performance.', 'pls-optimize' ); ?></p>
            <div class="wizard-actions">
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=pls-optimize' ) ); ?>" class="button button-primary button-hero"><?php esc_html_e( 'Go to Dashboard', 'pls-optimize' ); ?></a>
            </div>
        </div>
    </div>
</div>
