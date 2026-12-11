// Tech News front-end behaviour (jQuery). No inline JS in the views.
$(function () {
    // Confirm before destructive actions: <form data-confirm="Message?">
    $('form[data-confirm]').on('submit', function () {
        return confirm($(this).data('confirm'));
    });

    // Post comments with AJAX and add them to the list without a page reload.
    $('#comment-form').on('submit', function (e) {
        e.preventDefault();
        var $form = $(this);
        var $msg = $('#comment-msg');
        var $btn = $form.find('button[type=submit]');

        $btn.prop('disabled', true);
        $msg.removeClass('nt-error nt-flash').text('');

        $.ajax({
            url: $form.attr('action') || window.location.href,
            method: 'POST',
            data: $form.serialize() + '&add_comment=1',
            dataType: 'json'
        }).done(function (res) {
            var c = res.data;
            var $item = $('<div class="comment">')
                .append($('<span class="comment-author">').text(c.author_name))
                .append(' (' + $('<span>').text(c.created_at).html() + '):<br>')
                .append($('<span>').text(c.body));
            $('#comment-list').prepend($item);
            $('#comment-count').text(res.count);
            $form.find('textarea').val('');
            $msg.addClass('nt-flash').text('Comment added.');
        }).fail(function (xhr) {
            var text = (xhr.responseJSON && xhr.responseJSON.message) || 'Could not post comment.';
            $msg.addClass('nt-error').text(text);
        }).always(function () {
            $btn.prop('disabled', false);
        });
    });
});
