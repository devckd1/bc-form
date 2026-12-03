(function ($) {
    'use strict';

    function initLoadMore(button) {
        var $button = $(button);
        var $container = $($button.data('container'));
        var $loading = $($button.data('loading'));
        var $end = $($button.data('end'));
        var offset = parseInt($button.attr('data-offset'), 10) || 0;
        var limit = parseInt($button.attr('data-limit'), 10) || 10;
        var loading = false;
        var hasMore = true;

        if (!$container.length || !$button.data('url')) return;

        $button.on('click', function () {
            if (loading || !hasMore) return;

            loading = true;
            $button.prop('disabled', true).hide();
            $loading.show();

            $.ajax({
                url: $button.data('url'),
                type: 'GET',
                dataType: 'json',
                data: {
                    limit: limit,
                    offset: offset,
                    date: $button.attr('data-date') || ''
                }
            }).done(function (response) {
                if (!response || response.success !== true) {
                    var message = (response && response.message) || 'Respons server tidak valid.';
                    if (window.Swal) {
                        Swal.fire('Gagal', message, 'error');
                    } else {
                        alert(message);
                    }
                    $button.prop('disabled', false).show();
                    return;
                }

                if (response.html) {
                    $container.append(response.html);
                }

                offset = parseInt(response.next_offset, 10);
                if (isNaN(offset)) offset += limit;
                $button.attr('data-offset', offset);

                hasMore = response.has_more === true;
                if (hasMore) {
                    $button.prop('disabled', false).show();
                } else {
                    $end.show();
                }
            }).fail(function (xhr) {
                var message = 'Gagal memuat data. Silakan coba kembali.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                if (window.Swal) {
                    Swal.fire('Gagal', message, 'error');
                } else {
                    alert(message);
                }
                $button.prop('disabled', false).show();
            }).always(function () {
                loading = false;
                $loading.hide();
            });
        });
    }

    $(function () {
        $('[data-load-more]').each(function () {
            initLoadMore(this);
        });
    });
})(jQuery);
