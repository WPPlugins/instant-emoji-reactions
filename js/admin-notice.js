jQuery(document).ready(function($) {
    $(document).on('click', '.instant-emoji-reactions-notice .notice-dismiss', function() {
        $.ajax({
            url: instantEmojiAdmin.ajax_url,
            type: 'POST',
            data: {
                action: 'dismiss_instant_emoji_reactions_notice',
                nonce: instantEmojiAdmin.nonce
            },
            success: function(response) {
                // Notice dismissed successfully
            }
        });
    });
});
