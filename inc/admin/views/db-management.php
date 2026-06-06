<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="pls-db-cards-wrapper">
    <div class="pls-db-grid-cards">
        
        <div class="pls-db-card" data-type="revisions">
            <div class="pls-db-card-header">
                <span class="dashicons dashicons-backup pls-db-card-icon"></span>
                <h3 class="pls-db-card-title"><?php _e( 'Post Revisions', 'pls-optimize' ); ?></h3>
            </div>
            <p class="pls-db-card-desc"><?php _e( 'Old post drafts and auto-saved revisions that can be cleaned safely.', 'pls-optimize' ); ?></p>
            <div class="pls-db-card-footer">
                <span class="pls-db-card-count pls-db-count"><?php _e( 'Unknown', 'pls-optimize' ); ?></span>
                <div class="pls-db-card-actions">
                    <button class="button pls-db-scan" data-type="revisions"><?php _e( 'Scan', 'pls-optimize' ); ?></button>
                    <button class="button button-primary pls-db-clean" data-type="revisions" style="display:none;"><?php _e( 'Clean', 'pls-optimize' ); ?></button>
                </div>
            </div>
        </div>

        <div class="pls-db-card" data-type="auto_drafts">
            <div class="pls-db-card-header">
                <span class="dashicons dashicons-edit pls-db-card-icon"></span>
                <h3 class="pls-db-card-title"><?php _e( 'Auto Drafts', 'pls-optimize' ); ?></h3>
            </div>
            <p class="pls-db-card-desc"><?php _e( 'Unsaved auto drafts in trash that are no longer needed.', 'pls-optimize' ); ?></p>
            <div class="pls-db-card-footer">
                <span class="pls-db-card-count pls-db-count"><?php _e( 'Unknown', 'pls-optimize' ); ?></span>
                <div class="pls-db-card-actions">
                    <button class="button pls-db-scan" data-type="auto_drafts"><?php _e( 'Scan', 'pls-optimize' ); ?></button>
                    <button class="button button-primary pls-db-clean" data-type="auto_drafts" style="display:none;"><?php _e( 'Clean', 'pls-optimize' ); ?></button>
                </div>
            </div>
        </div>

        <div class="pls-db-card" data-type="trashed_comments">
            <div class="pls-db-card-header">
                <span class="dashicons dashicons-trash pls-db-card-icon"></span>
                <h3 class="pls-db-card-title"><?php _e( 'Trashed Comments', 'pls-optimize' ); ?></h3>
            </div>
            <p class="pls-db-card-desc"><?php _e( 'Comments that have been moved to trash and are waiting deletion.', 'pls-optimize' ); ?></p>
            <div class="pls-db-card-footer">
                <span class="pls-db-card-count pls-db-count"><?php _e( 'Unknown', 'pls-optimize' ); ?></span>
                <div class="pls-db-card-actions">
                    <button class="button pls-db-scan" data-type="trashed_comments"><?php _e( 'Scan', 'pls-optimize' ); ?></button>
                    <button class="button button-primary pls-db-clean" data-type="trashed_comments" style="display:none;"><?php _e( 'Clean', 'pls-optimize' ); ?></button>
                </div>
            </div>
        </div>

        <div class="pls-db-card" data-type="spam_comments">
            <div class="pls-db-card-header">
                <span class="dashicons dashicons-admin-comments pls-db-card-icon"></span>
                <h3 class="pls-db-card-title"><?php _e( 'Spam Comments', 'pls-optimize' ); ?></h3>
            </div>
            <p class="pls-db-card-desc"><?php _e( 'Spam comments identified by Akismet or marked manually.', 'pls-optimize' ); ?></p>
            <div class="pls-db-card-footer">
                <span class="pls-db-card-count pls-db-count"><?php _e( 'Unknown', 'pls-optimize' ); ?></span>
                <div class="pls-db-card-actions">
                    <button class="button pls-db-scan" data-type="spam_comments"><?php _e( 'Scan', 'pls-optimize' ); ?></button>
                    <button class="button button-primary pls-db-clean" data-type="spam_comments" style="display:none;"><?php _e( 'Clean', 'pls-optimize' ); ?></button>
                </div>
            </div>
        </div>

        <div class="pls-db-card" data-type="pending_comments">
            <div class="pls-db-card-header">
                <span class="dashicons dashicons-admin-comments pls-db-card-icon"></span>
                <h3 class="pls-db-card-title"><?php _e( 'Pending Comments', 'pls-optimize' ); ?></h3>
            </div>
            <p class="pls-db-card-desc"><?php _e( 'Comments waiting for moderation. Review before cleaning!', 'pls-optimize' ); ?></p>
            <div class="pls-db-card-footer">
                <span class="pls-db-card-count pls-db-count"><?php _e( 'Unknown', 'pls-optimize' ); ?></span>
                <div class="pls-db-card-actions">
                    <button class="button pls-db-scan" data-type="pending_comments"><?php _e( 'Scan', 'pls-optimize' ); ?></button>
                    <button class="button button-primary pls-db-clean" data-type="pending_comments" style="display:none;"><?php _e( 'Clean', 'pls-optimize' ); ?></button>
                </div>
            </div>
        </div>

        <div class="pls-db-card" data-type="trashed_posts">
            <div class="pls-db-card-header">
                <span class="dashicons dashicons-post-status pls-db-card-icon"></span>
                <h3 class="pls-db-card-title"><?php _e( 'Trashed Posts', 'pls-optimize' ); ?></h3>
            </div>
            <p class="pls-db-card-desc"><?php _e( 'Articles or pages currently in the WordPress trash bin.', 'pls-optimize' ); ?></p>
            <div class="pls-db-card-footer">
                <span class="pls-db-card-count pls-db-count"><?php _e( 'Unknown', 'pls-optimize' ); ?></span>
                <div class="pls-db-card-actions">
                    <button class="button pls-db-scan" data-type="trashed_posts"><?php _e( 'Scan', 'pls-optimize' ); ?></button>
                    <button class="button button-primary pls-db-clean" data-type="trashed_posts" style="display:none;"><?php _e( 'Clean', 'pls-optimize' ); ?></button>
                </div>
            </div>
        </div>

        <div class="pls-db-card" data-type="transients">
            <div class="pls-db-card-header">
                <span class="dashicons dashicons-clock pls-db-card-icon"></span>
                <h3 class="pls-db-card-title"><?php _e( 'Transients', 'pls-optimize' ); ?></h3>
            </div>
            <p class="pls-db-card-desc"><?php _e( 'Expired transient options used by plugins for temporary caching.', 'pls-optimize' ); ?></p>
            <div class="pls-db-card-footer">
                <span class="pls-db-card-count pls-db-count"><?php _e( 'Unknown', 'pls-optimize' ); ?></span>
                <div class="pls-db-card-actions">
                    <button class="button pls-db-scan" data-type="transients"><?php _e( 'Scan', 'pls-optimize' ); ?></button>
                    <button class="button button-primary pls-db-clean" data-type="transients" style="display:none;"><?php _e( 'Clean', 'pls-optimize' ); ?></button>
                </div>
            </div>
        </div>

        <div class="pls-db-card" data-type="optimize_tables">
            <div class="pls-db-card-header">
                <span class="dashicons dashicons-performance pls-db-card-icon"></span>
                <h3 class="pls-db-card-title"><?php _e( 'Optimize Tables', 'pls-optimize' ); ?></h3>
            </div>
            <p class="pls-db-card-desc"><?php _e( 'Defragment and optimize Database tables to reduce overhead.', 'pls-optimize' ); ?></p>
            <div class="pls-db-card-footer">
                <span class="pls-db-card-count pls-db-count"><?php _e( 'Unknown', 'pls-optimize' ); ?></span>
                <div class="pls-db-card-actions">
                    <button class="button pls-db-scan" data-type="optimize_tables"><?php _e( 'Scan', 'pls-optimize' ); ?></button>
                    <button class="button button-primary pls-db-clean" data-type="optimize_tables" style="display:none;"><?php _e( 'Run Optimize', 'pls-optimize' ); ?></button>
                </div>
            </div>
        </div>

    </div>
</div>
