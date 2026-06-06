jQuery(document).ready(function($) {
    // --- Health Score Circular Meter Animation ---
    var $scoreVal = $('.pls-score-val');
    if ($scoreVal.length) {
        var targetScore = parseInt($scoreVal.text(), 10) || 0;
        var currentScore = 0;
        var intervalTime = 15;
        var step = Math.ceil(targetScore / 40) || 1;

        var $circle = $('.pls-score-circle');
        var color = '#ef4444';
        if (targetScore > 50) color = '#eab308';
        if (targetScore > 80) color = '#22c55e';

        var scoreInterval = setInterval(function() {
            currentScore += step;
            if (currentScore >= targetScore) {
                currentScore = targetScore;
                clearInterval(scoreInterval);
            }
            $scoreVal.text(currentScore);
            $circle.css('background', 'conic-gradient(' + color + ' ' + currentScore + '%, #e5e7eb 0)');
        }, intervalTime);
    }

    var i18n = (typeof pls_admin_vars !== 'undefined' && pls_admin_vars.strings) ? pls_admin_vars.strings : {};
    function t(key, fallback) {
        return Object.prototype.hasOwnProperty.call(i18n, key) ? i18n[key] : fallback;
    }
    function tf(key, fallback, value) {
        var template = t(key, fallback);
        if (typeof value === 'undefined') {
            return template;
        }
        if (template.indexOf('%s') !== -1) {
            return template.replace('%s', value);
        }
        if (template.indexOf('%d') !== -1) {
            return template.replace('%d', value);
        }
        return template + ' ' + value;
    }
    // --- Tab Switching Logic ---
    $('.pls-tab-link').click(function(e) {
        e.preventDefault();
        $('.pls-tab-link').removeClass('active');
        $(this).addClass('active');
        $('.pls-tab-content').removeClass('active');
        var target = $(this).attr('href');
        $(target).addClass('active');
        localStorage.setItem('pls_active_tab', target);
    });

    // Handle URL "tab" parameter for direct linking from Dashboard
    const urlParams = new URLSearchParams(window.location.search);
    const tabParam = urlParams.get('tab');
    const tabMap = (typeof pls_admin_vars !== 'undefined' && pls_admin_vars.tab_map) ? pls_admin_vars.tab_map : {};

    if (tabParam && tabMap[tabParam] && $(tabMap[tabParam]).length) {
        $('.pls-tab-link[href="' + tabMap[tabParam] + '"]').click();
    } else {
        var activeTab = localStorage.getItem('pls_active_tab');
        if (activeTab && $(activeTab).length) {
            $('.pls-tab-link[href="' + activeTab + '"]').click();
        } else {
            $('.pls-tab-link:first').click();
        }
    }

    // --- Dashboard Chart (Legacy/Stats) ---
    if(document.getElementById('pls-db-chart')) {
        var ctx = document.getElementById('pls-db-chart').getContext('2d');
        var stats = (typeof pls_admin_vars !== 'undefined' && pls_admin_vars.stats) ? pls_admin_vars.stats : {db_clean:0, img_opt:0, scripts:0};

        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: [t('database_cleaned', 'Database Cleaned'), t('images_optimized', 'Images Optimized'), t('scripts_blocked', 'Scripts Blocked')],
                datasets: [{
                    data: [stats.db_clean, stats.img_opt, stats.scripts],
                    backgroundColor: ['#3b82f6', '#10b981', '#f59e0b'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '70%',
                plugins: { legend: { position: 'bottom' } }
            }
        });
    }

    // --- Setup Wizard Logic ---
    $('.wizard-actions .next-step').click(function(e) {
        e.preventDefault();
        var nextStep = $(this).data('next');
        var currentStep = $(this).closest('.wizard-step').attr('id').replace('step-', '');

        if (currentStep === 'optimize') {
            saveWizardSettings();
            return;
        }
        goToStep(nextStep);
    });

    $('.wizard-actions .prev-step').click(function(e) {
        e.preventDefault();
        var prevStep = $(this).data('prev');
        goToStep(prevStep);
    });

    function goToStep(step) {
        $('.wizard-step').removeClass('active');
        $('#step-' + step).addClass('active');
        $('.pls-wizard-steps li').removeClass('active');
        $('.pls-wizard-steps li[data-step="' + step + '"]').addClass('active');
        if (step === 'scan') runServerScan();
    }

    function runServerScan() {
        if(typeof pls_wizard_params === 'undefined') return;
        setTimeout(function() { $('#scan-php').html('<span style="color:green">✔ ' + (pls_wizard_params.php_ver || '7.4+') + '</span>'); }, 500);
        setTimeout(function() { $('#scan-memory').html('<span style="color:green">✔ ' + (pls_wizard_params.memory || '256M') + '</span>'); }, 1000);
        setTimeout(function() { $('#scan-webp').html('<span style="color:green">✔ ' + (pls_wizard_params.webp || t('supported', 'Supported')) + '</span>'); }, 1500);
    }

    function saveWizardSettings() {
        var $btn = $('#btn-apply-optimize');
        $btn.addClass('loading').prop('disabled', true).text(t('applying', 'Applying...'));
        var siteType = $('input[name="site_type"]:checked').val();
        var settings = {};

        if (siteType === 'shop') {
             settings = {
                 'disable_cart_fragments': '1',
                 'disable_emoji': '1',
                 'lazyload_iframe': '1',
                 'schedule_cleanup': '1'
             };
        } else {
             settings = {
                 'disable_emoji': '1',
                 'disable_embeds': '1',
                 'lazyload_iframe': '1',
                 'delay_js': '1',
                 'webp_upload': '1'
             };
        }

        $.ajax({
            url: pls_wizard_params.ajax_url,
            type: 'POST',
            data: {
                action: 'pls_save_wizard',
                nonce: pls_wizard_params.nonce,
                step: 'optimize',
                data: settings
            },
            success: function(res) {
                if(res.success) {
                    goToStep('finish');
                } else {
                    alert(t('error_saving_settings', 'Error saving settings'));
                }
            },
            complete: function() {
                $btn.removeClass('loading').prop('disabled', false).text(t('apply', 'Apply'));
            }
        });
    }

    $('input[name="site_type"]').change(function() {
        var type = $(this).val();
        var list = '';
        if(type === 'shop') {
            list = '<li>✅ ' + t('woo_tweaks', 'WooCommerce Tweaks') + '</li><li>✅ ' + t('cart_fragments_fix', 'Cart Fragments Fix') + '</li><li>✅ ' + t('database_cleaner', 'Database Cleaner') + '</li><li>✅ ' + t('media_optimization', 'Media Optimization') + '</li>';
        } else {
            list = '<li>✅ ' + t('core_tweaks', 'Core Tweaks') + '</li><li>✅ ' + t('frontend_optimization', 'Frontend Optimization') + '</li><li>✅ ' + t('media_optimization', 'Media Optimization') + '</li><li>✅ ' + t('database_cleaner', 'Database Cleaner') + '</li>';
        }
        $('#modules-list').html(list);
    });

    // --- DB Management ---
    $(document).on('click', '.pls-db-scan', function(e) {
        e.preventDefault();
        var $btn = $(this);
        var type = $btn.data('type');
        var $row = $btn.closest('.pls-db-card');
        var $count = $row.find('.pls-db-count');

        $btn.prop('disabled', true).text(t('loading_short', '...'));

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'pls_db_scan',
                type: type,
                nonce: pls_db_vars.nonce
            },
            success: function(response) {
                if(response.success) {
                    var count = parseInt(response.data.count, 10) || 0;
                    $count.text(count + t('items_suffix', ' items'));
                    if(count > 0) {
                        $count.addClass('has-items').removeClass('cleaned');
                        $row.find('.pls-db-clean').show();
                    } else {
                        $count.removeClass('has-items').addClass('cleaned').text('0 ' + t('items_suffix', ' items'));
                        $row.find('.pls-db-clean').hide();
                    }
                }
            },
            complete: function() { $btn.prop('disabled', false).text(t('scan', 'Scan')); }
        });
    });

    $(document).on('click', '.pls-db-clean', function(e) {
        e.preventDefault();
        if(!confirm(pls_admin_vars.strings.confirm_clean)) return;

        var $btn = $(this);
        var type = $btn.data('type');
        var $row = $btn.closest('.pls-db-card');
        var $count = $row.find('.pls-db-count');

        $btn.prop('disabled', true).text(t('cleaning_progress', 'Cleaning...'));

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'pls_db_clean',
                type: type,
                nonce: pls_db_vars.nonce
            },
            success: function(response) {
                if(response.success) {
                    $count.html('<span style="color:green">' + t('cleaned_short', 'Cleaned!') + '</span>').addClass('cleaned').removeClass('has-items');
                    $btn.hide();
                }
            },
            complete: function() { $btn.prop('disabled', false); }
        });
    });

    // --- Presets ---
    $('.pls-preset-btn').click(function(e) {
        e.preventDefault();
        if(!confirm(pls_admin_vars.strings.confirm_preset)) return;
        var $btn = $(this);
        var preset = $btn.data('preset');
        $btn.css('opacity', 0.5);

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'pls_apply_preset',
                preset: preset,
                nonce: pls_admin_vars.nonce
            },
            success: function(res) {
                if(res.success) location.reload();
            }
        });
    });

    // --- Self-Check Tool ---
    $('#pls-run-check').click(function(e) {
        e.preventDefault();
        var $btn = $(this);
        var $results = $('#pls-check-results');

        $btn.prop('disabled', true).text(t('checking', 'Checking...'));
        $results.slideUp();

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'pls_run_self_check'
            },
            success: function(res) {
                if(res.success) {
                    var html = '<table class="widefat striped" style="border:none;">';
                    res.data.forEach(function(item) {
                        var color = item.status === 'pass' ? 'green' : (item.status === 'warn' ? 'orange' : 'red');
                        var icon = item.status === 'pass' ? 'dashicons-yes' : (item.status === 'warn' ? 'dashicons-warning' : 'dashicons-no');

                        html += '<tr>';
                        html += '<td style="width: 200px; font-weight: 500;">' + item.label + '</td>';
                        html += '<td style="color:' + color + '"><span class="dashicons ' + icon + '"></span> ' + item.message + '</td>';
                        html += '</tr>';
                    });
                    html += '</table>';
                    $results.html(html).slideDown();
                } else {
                    alert(t('error_running_checks', 'Error running checks'));
                }
            },
            error: function() {
                alert(t('request_failed', 'Request failed'));
            },
            complete: function() {
                $btn.prop('disabled', false).text(t('run_health_check', 'Run Health Check'));
            }
        });
    });

    // --- Asset Manager Visual Tree (v1.3.1) & Interactive Filtering ---
    $('.pls-asset-group-header').click(function(e) {
        if ($(e.target).hasClass('pls-group-bulk-toggle')) {
            return;
        }
        $(this).next('.pls-asset-list').slideToggle();
        $(this).find('.dashicons').toggleClass('dashicons-arrow-down-alt2 dashicons-arrow-right-alt2');
    });

    // Bulk toggle enable/disable all inside a group
    $('.pls-group-bulk-toggle').click(function(e) {
        e.preventDefault();
        e.stopPropagation();
        var $group = $(this).closest('.pls-asset-group');
        var action = $(this).data('action');
        var isChecked = action === 'enable-all';

        $group.find('.pls-asset-toggle').each(function() {
            if ($(this).is(':checked') !== isChecked) {
                $(this).prop('checked', isChecked).trigger('change');
            }
        });
    });

    // Live search and filter assets
    function filterAssets() {
        var query = $('#pls-assets-search').val().toLowerCase().trim();
        var typeFilter = $('#pls-asset-filter-type').val(); // 'all', 'script', 'style'
        var sourceFilter = $('#pls-asset-filter-source').val(); // 'all', 'core', 'theme', 'plugin'

        $('.pls-asset-group').each(function() {
            var $group = $(this);
            var groupKey = $group.data('group'); // 'core', 'theme', 'plugin'
            var groupMatchesSource = (sourceFilter === 'all' || sourceFilter === groupKey);
            var visibleItemsInGroup = 0;

            $group.find('.pls-asset-item').each(function() {
                var $item = $(this);
                var handle = $item.data('handle').toLowerCase();
                var type = $item.data('type'); // 'script' or 'style'
                var src = $item.find('.pls-asset-url code').text().toLowerCase();

                var matchesSearch = !query || handle.indexOf(query) !== -1 || src.indexOf(query) !== -1;
                var matchesType = (typeFilter === 'all' || typeFilter === type);

                if (matchesSearch && matchesType && groupMatchesSource) {
                    $item.removeClass('pls-search-hidden').show();
                    visibleItemsInGroup++;
                } else {
                    $item.addClass('pls-search-hidden').hide();
                }
            });

            // Show group header if it contains matches and source filter matches
            if (visibleItemsInGroup > 0 && groupMatchesSource) {
                $group.show();
                if (query.length > 0) {
                    $group.find('.pls-asset-list').slideDown();
                    $group.find('.pls-asset-group-header .dashicons').removeClass('dashicons-arrow-right-alt2').addClass('dashicons-arrow-down-alt2');
                }
            } else {
                $group.hide();
            }
        });
    }

    $('#pls-assets-search').on('input', filterAssets);
    $('#pls-asset-filter-type, #pls-asset-filter-source').on('change', filterAssets);

    $('.pls-asset-toggle').change(function() {
        var $item = $(this).closest('.pls-asset-item');
        var status = $(this).is(':checked') ? 'on' : 'off';

        if (status === 'off') {
            $item.addClass('is-disabled');
        } else {
            $item.removeClass('is-disabled');
        }

        saveAssetSettings();
    });

    function saveAssetSettings() {
        var settings = {};
        $('.pls-asset-item').each(function() {
            var handle = $(this).data('handle');
            var type = $(this).data('type');
            var status = $(this).find('.pls-asset-toggle').is(':checked') ? 'on' : 'off';
            settings[handle] = { type: type, status: status };
        });

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'pls_save_asset_settings',
                nonce: pls_admin_vars.nonce,
                settings: settings
            }
        });
    }

    $('#pls-refresh-assets').click(function() {
        if(!confirm(t('refresh_assets_confirm', 'This will clear the captured list. You need to visit your homepage to recapture. Continue?'))) return;
        var $btn = $(this);
        $btn.prop('disabled', true);

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'pls_reset_captured_assets',
                nonce: pls_admin_vars.nonce
            },
            success: function(res) {
                if(res.success) location.reload();
            }
        });
    });

    // --- Settings Search (admin.php?page=pls-optimize) ---
    var isSettingsPage = window.location.search.indexOf('page=pls-optimize') !== -1;
    var $searchInput = $('#pls-settings-search');
    var $searchClear = $('#pls-settings-search-clear');
    var $searchEmpty = $('#pls-settings-search-empty');
    var $tabContents = $('.pls-content-area .pls-tab-content');

    if (isSettingsPage && $searchInput.length && $tabContents.length) {
        var searchRows = [];

        function normalizeText(value) {
            return (value || '').toString().toLowerCase().replace(/\s+/g, ' ').trim();
        }

        function getSectionTitleText($row) {
            var $tab = $row.closest('.pls-tab-content');
            if (!$tab.length) return '';
            return normalizeText($tab.find('.pls-section-title:first').text());
        }

        function buildRowIndex() {
            searchRows = [];

            $tabContents.each(function() {
                var $tab = $(this);
                var tabId = $tab.attr('id') || '';

                $tab.find('.pls-field-row').each(function() {
                    var $row = $(this);
                    var sectionText = getSectionTitleText($row);
                    var labelText = normalizeText($row.find('.pls-field-label:first').text());
                    var descText = normalizeText($row.find('.pls-field-desc:first').text());
                    var combined = normalizeText(sectionText + ' ' + labelText + ' ' + descText);

                    searchRows.push({
                        $row: $row,
                        tabId: tabId,
                        text: combined
                    });
                });
            });
        }

        function getActiveTabId() {
            var $activeTab = $('.pls-tab-content.active').first();
            return $activeTab.length ? ($activeTab.attr('id') || '') : '';
        }

        function showTabById(tabId) {
            if (!tabId) return;
            var selector = '.pls-tab-link[href="#' + tabId + '"]';
            var $tabLink = $(selector);
            if ($tabLink.length) {
                $tabLink.trigger('click');
            }
        }

        function resetSearchState() {
            for (var i = 0; i < searchRows.length; i++) {
                searchRows[i].$row.removeClass('pls-search-hidden');
            }
            $searchEmpty.hide();
        }

        function getQueryTokens(query) {
            if (!query) return [];
            return query.split(/\s+/).filter(Boolean);
        }

        function rowMatchesTokens(text, tokens) {
            for (var i = 0; i < tokens.length; i++) {
                if (text.indexOf(tokens[i]) === -1) {
                    return false;
                }
            }
            return true;
        }

        function applySearch(rawQuery) {
            var query = normalizeText(rawQuery);
            if (query.length === 0) {
                resetSearchState();
                return;
            }

            if (query.length === 1) {
                resetSearchState();
                return;
            }

            var tokens = getQueryTokens(query);
            var matchCount = 0;
            var tabMatches = {};

            for (var i = 0; i < searchRows.length; i++) {
                var row = searchRows[i];
                var matched = rowMatchesTokens(row.text, tokens);

                if (matched) {
                    row.$row.removeClass('pls-search-hidden');
                    matchCount++;
                    if (row.tabId) {
                        tabMatches[row.tabId] = (tabMatches[row.tabId] || 0) + 1;
                    }
                } else {
                    row.$row.addClass('pls-search-hidden');
                }
            }

            if (matchCount === 0) {
                $searchEmpty.show();
                return;
            }

            $searchEmpty.hide();

            var activeTabId = getActiveTabId();
            if (activeTabId && tabMatches[activeTabId]) {
                return;
            }

            for (var j = 0; j < $tabContents.length; j++) {
                var tabId = $($tabContents[j]).attr('id') || '';
                if (tabId && tabMatches[tabId]) {
                    showTabById(tabId);
                    break;
                }
            }
        }

        buildRowIndex();

        $searchInput.on('input', function() {
            applySearch($(this).val());
        });

        $searchClear.on('click', function() {
            $searchInput.val('');
            resetSearchState();
            $searchInput.trigger('focus');
        });
    }
});
