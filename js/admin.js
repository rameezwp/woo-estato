jQuery(document).ready(function($) {
    var list = $('.we-packages');

    // Orders for products that are not virtual and downloadable need to be completed by hand.
    function check(pkg) {
        pkg.toggleClass('we-manual', pkg.find('.woo_product option:selected').data('auto') == 0);
    }
    list.find('.we-package').each(function() { check($(this)); });
    list.on('change', '.woo_product', function() { check($(this).closest('.we-package')); });

    $('.add-field').on('click', function() {
        var pkg = $($('#we-new-package').prop('content')).find('.we-package').clone();
        list.append(pkg);
        check(pkg);
        pkg.find('.woo_product').trigger('focus');
    });

    list.on('click', '.delete-field', function() {
        $(this).closest('.we-package').remove();
    });

    list.on('click', '.we-up', function() {
        var pkg = $(this).closest('.we-package');
        pkg.prevAll('.we-package').first().before(pkg);
        $(this).trigger('focus');
    });

    $('#rem-woo-form').on('submit', function(event) {
        event.preventDefault();
        var status = $('.we-status').removeClass('is-error').text(rem_woo_vars.saving);
        var packages = list.children('.we-package').map(function() {
            return {
                count: $(this).find('.count').val(),
                woo_product_id: $(this).find('.woo_product').val(),
                description: $(this).find('.description-text').val(),
                features: $(this).find('.features').val(),
                highlight: $(this).find('.highlight').is(':checked') ? 'yes' : ''
            };
        }).get();
        $.post(ajaxurl, {
            action: 'wcp_rem_save_woo_estato',
            nonce: rem_woo_vars.nonce,
            subscription_type: $('#subscription_type').val(),
            free_listings: $('#free_listings').val(),
            pricing_page: $('#pricing_page').val(),
            login_page: $('#login_page').val(),
            packages: packages
        }, null, 'json').done(function(resp) {
            status.text(resp.message);
        }).fail(function() {
            status.addClass('is-error').text(rem_woo_vars.failed);
        });
    });

    $('.we-assign').on('submit', function() {
        return $(this).find('select').val() !== 'remove' || window.confirm(rem_woo_vars.confirm_remove);
    });
});
