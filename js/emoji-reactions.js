jQuery(document).ready(function ($) {
    function applyState($container, state) {
        var $reactions = $container.find('.emoji-reaction');

        $reactions.removeClass('active inactive');

        if (state.user_reaction) {
            $reactions.filter('[data-reaction-id="' + state.user_reaction + '"]').addClass('active');
            $reactions.not('[data-reaction-id="' + state.user_reaction + '"]').addClass('inactive');
        } else {
            $reactions.addClass('inactive');
        }

        $.each(state.reaction_counts || {}, function (reaction_id, count) {
            $container.find('[data-reaction-id="' + reaction_id + '"] .reaction-count').text(count);
        });
    }

    // Cached pages ship stale counts and a possibly expired nonce; fetch the
    // real state (and a fresh nonce) once the page has loaded.
    function refreshState() {
        var $containers = $('.emoji-reactions-container');
        if (!$containers.length) {
            return;
        }

        var ids = [];
        $containers.each(function () {
            var id = $(this).find('.emoji-reaction').first().data('post-id');
            if (id && ids.indexOf(String(id)) === -1) {
                ids.push(String(id));
            }
        });

        if (!ids.length) {
            return;
        }

        $.ajax({
            url: emojiReactions.ajax_url,
            type: 'POST',
            data: {
                action: 'get_instant_emoji_reactions_state',
                post_ids: ids.join(',')
            },
            success: function (response) {
                if (!response.success || !response.data) {
                    return;
                }

                if (response.data.nonce) {
                    emojiReactions.nonce = response.data.nonce;
                }

                var items = response.data.items || {};
                $containers.each(function () {
                    var $container = $(this);
                    var postId = String($container.find('.emoji-reaction').first().data('post-id'));
                    if (items[postId]) {
                        applyState($container, items[postId]);
                    }
                });
            }
            // Keep the server-rendered (cached) state on failure.
        });
    }

    refreshState();

    // When a reaction is clicked
    $(document).on('click', '.emoji-reaction', function () {
        const $button = $(this);
        const postID = $button.data('post-id');
        const reactionID = $button.data('reaction-id');
        const nonce = emojiReactions.nonce;

        // AJAX request to store the reaction
        $.ajax({
            url: emojiReactions.ajax_url,
            type: 'POST',
            data: {
                action: 'store_instant_emoji_reaction',
                post_id: postID,
                reaction_id: reactionID,
                nonce: nonce
            },
            success: function (response) {
                if (response.success) {
                    // Reset classes for all reactions to make sure they are clickable
                    $('.emoji-reaction').removeClass('active inactive');

                    // Add 'active' class to the clicked emoji and 'inactive' to the others
                    $button.addClass('active');
                    $('.emoji-reaction').not($button).addClass('inactive');

                    // Update the reaction counts dynamically
                    $.each(response.data.reaction_counts, function(reaction_id, count) {
                        // Update the count for each emoji
                        $('[data-reaction-id="' + reaction_id + '"] .reaction-count').text(count);
                    });
                } else {
                    alert('Failed to save reaction.');
                    // Revert to the initial state if the AJAX request fails
                    $('.emoji-reaction').removeClass('active inactive');
                }
            },
            error: function () {
                alert('An error occurred. Please try again.');
                // Reset all reactions if there's an error
                $('.emoji-reaction').removeClass('active inactive');
            }
        });
    });
});
