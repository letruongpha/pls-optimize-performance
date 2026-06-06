jQuery(document).ready(function($) {
    var smI18n = (typeof pls_sm_vars !== 'undefined' && pls_sm_vars.strings) ? pls_sm_vars.strings : {};
    function smt(key, fallback) {
        return Object.prototype.hasOwnProperty.call(smI18n, key) ? smI18n[key] : fallback;
    }
    var $overlay = $('#pls-script-manager-overlay');
    var $saveBtn = $('#pls-sm-save');
    var $closeBtn = $('#pls-sm-close, #pls-sm-cancel');
    var $searchInput = $('#pls-sm-search');
    var $filterSelect = $('#pls-sm-filter');

    // Toggle Overlay
    $(document).on('click', '#wp-admin-bar-pls_script_manager .ab-item', function(e) {
        e.preventDefault();
        $overlay.addClass('open');
        $('body').css('overflow', 'hidden'); // Prevent scrolling
    });

    $closeBtn.on('click', function() {
        $overlay.removeClass('open');
        $('body').css('overflow', '');
    });

    // Filtering
    function filterItems() {
        var term = $searchInput.val().toLowerCase();
        var type = $filterSelect.val();

        $('.pls-sm-item').each(function() {
            var $item = $(this);
            var handle = $item.data('handle').toLowerCase();
            var itemType = $item.data('type');
            var show = true;

            if (term && handle.indexOf(term) === -1) show = false;
            if (type !== 'all' && itemType !== type) show = false;

            if (show) $item.show();
            else $item.hide();
        });

        // Hide empty groups
        $('.pls-sm-group').each(function() {
            var visibleItems = $(this).find('.pls-sm-item:visible').length;
            if (visibleItems === 0) $(this).hide();
            else $(this).show();
        });
    }

    $searchInput.on('keyup', filterItems);
    $filterSelect.on('change', filterItems);

    // Accordion
    $('.pls-sm-group-header').on('click', function() {
        $(this).next('.pls-sm-group-body').slideToggle(200);
    });

    // Dynamic Labels for Exceptions
    $(document).on('change', '.pls-disable-everywhere', function() {
        var $row = $(this).closest('.pls-sm-controls');
        var $currentLabel = $row.find('.pls-current-label');
        var $currentOption = $row.find('.pls-disable-current').parent();

        if($(this).is(':checked')) {
            $currentLabel.text(smt('enable_on_this_page', 'Enable on this page'));
            $currentOption.css({'color': '#16a34a', 'font-weight': '600'});
        } else {
            $currentLabel.text(smt('disable_on_this_page', 'Disable on this page'));
            $currentOption.css({'color': '', 'font-weight': ''});
        }
    });

    // Save Settings
    $saveBtn.on('click', function() {
        var settings = {};

        $('.pls-sm-item').each(function() {
            var handle = $(this).data('handle');

            // Luôn gửi setting cho tất cả các item hiển thị trên trang
            // Để server biết mà reset nếu người dùng bỏ tích
            settings[handle] = {
                status: 'disabled', // Tham số này thực ra server tự tính toán lại
                everywhere: $(this).find('.pls-disable-everywhere').is(':checked') ? 1 : 0,
                current_url: $(this).find('.pls-disable-current').is(':checked') ? 1 : 0
            };
        });

        $saveBtn.text(smt('saving', 'Saving...')).prop('disabled', true);

        $.ajax({
            url: pls_sm_vars.ajax_url,
            type: 'POST',
            data: {
                action: 'pls_save_script_manager',
                nonce: pls_sm_vars.nonce,
                settings: settings,
                current_url: window.location.href
            },
            success: function(response) {
                if (response.success) {
                    alert(smt('saved_reload', 'Settings saved! Reloading page...'));
                    location.reload();
                } else {
                    alert(smt('save_error', 'Error saving settings.'));
                    $saveBtn.text(smt('save_changes', 'Save Changes')).prop('disabled', false);
                }
            },
            error: function() {
                alert(smt('server_error', 'Server error.'));
                $saveBtn.text(smt('save_changes', 'Save Changes')).prop('disabled', false);
            }
        });
    });
});
