jQuery(document).ready(
    function () {
        jQuery('input[name=registration]').on('click', function() {
            if (jQuery('#registration3:checked').length > 0 || jQuery('#registration4:checked').length > 0) {
                jQuery('#sitewide_privacy_signup_options_yes').parent().parent().parent().show();
            } else {
                jQuery('#sitewide_privacy_signup_options_no').parent().parent().parent().hide();
            }
        });
        jQuery('input[name=sitewide_privacy_signup_options]').on('click', function() {
            if (jQuery('#sitewide_privacy_signup_options_yes:checked').length > 0) {
                jQuery('#sitewide_privacy_pro_only_row').hide();
            } else {
                jQuery('#sitewide_privacy_pro_only_row').show();
            }
        });
        if (jQuery('#registration3:checked').length > 0 || jQuery('#registration4:checked').length > 0) {
            jQuery('#sitewide_privacy_signup_options_yes').parent().parent().parent().show();
        } else {
            jQuery('#sitewide_privacy_signup_options_no').parent().parent().parent().hide();
        }
        if (jQuery('#sitewide_privacy_signup_options_yes:checked').length > 0) {
            jQuery('#sitewide_privacy_pro_only_row').hide();
        } else {
            jQuery('#sitewide_privacy_pro_only_row').show();
        }
    }
);

(function () {
    'use strict';
    var panel = document.getElementById('ps-privacy-stats');
    if (!panel) {
        return;
    }
    var button = document.getElementById('ps-privacy-stats-load');
    var message = document.getElementById('ps-privacy-stats-message');
    var results = document.getElementById('ps-privacy-stats-results');

    button.addEventListener('click', function () {
        var counts = { '1': 0, '0': 0, '-1': 0, '-2': 0, '-3': 0, '-4': 0, other: 0 };
        var offset = 0;
        button.disabled = true;
        results.hidden = true;
        message.textContent = panel.dataset.loading;

        function loadBatch() {
            var body = new URLSearchParams({
                action: 'ps_privacy_stats_batch',
                nonce: panel.dataset.nonce,
                offset: String(offset)
            });
            fetch(ajaxurl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                body: body
            }).then(function (response) {
                if (!response.ok) {
                    throw new Error('Statistics request failed');
                }
                return response.json();
            }).then(function (response) {
                if (!response.success || !response.data || !response.data.counts) {
                    throw new Error('Invalid statistics response');
                }
                Object.keys(counts).forEach(function (level) {
                    counts[level] += response.data.counts[level];
                });
                offset += response.data.processed;
                if (response.data.more) {
                    message.textContent = panel.dataset.loading + ' (' + offset + ')';
                    loadBatch();
                    return;
                }
                Object.keys(counts).forEach(function (level) {
                    results.querySelector('[data-level="' + level + '"]').textContent = counts[level].toLocaleString();
                });
                results.querySelector('[data-level="total"]').textContent = offset.toLocaleString();
                results.hidden = false;
                message.textContent = '';
                button.disabled = false;
            }).catch(function () {
                message.textContent = panel.dataset.error;
                button.disabled = false;
            });
        }
        loadBatch();
    });
})();
