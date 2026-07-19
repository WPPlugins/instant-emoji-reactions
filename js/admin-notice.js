jQuery(document).ready(function ($) {
    $(document).on('click', '.instant-emoji-reactions-notice .notice-dismiss', function () {
        var $notice = $(this).closest('.instant-emoji-reactions-notice');
        var noticeType = $notice.data('notice') || 'review';

        $.ajax({
            url: instantEmojiAdmin.ajax_url,
            type: 'POST',
            data: {
                action: 'dismiss_instant_emoji_reactions_notice',
                notice: noticeType,
                nonce: instantEmojiAdmin.nonce
            }
        });
    });

    // Same perpetual countdown as the Pro landing page / Freemius Upgrade page:
    // 3d 5h → resets when 1 day remains, from a fixed epoch.
    (function initOfferCountdown() {
        var START_MS = ((3 * 24) + 5) * 60 * 60 * 1000;
        var RESET_AT_MS = 1 * 24 * 60 * 60 * 1000;
        var CYCLE_MS = START_MS - RESET_AT_MS;
        var EPOCH = Date.UTC(2026, 6, 18, 0, 0, 0);

        function pad(n) {
            return n < 10 ? '0' + n : String(n);
        }

        function getRemainingMs() {
            var now = Date.now();
            var elapsed = ((now - EPOCH) % CYCLE_MS + CYCLE_MS) % CYCLE_MS;
            return START_MS - elapsed;
        }

        function partsFromMs(ms) {
            var total = Math.max(0, Math.floor(ms / 1000));
            return {
                days: Math.floor(total / 86400),
                hours: Math.floor((total % 86400) / 3600),
                minutes: Math.floor((total % 3600) / 60),
                seconds: total % 60
            };
        }

        function renderCountdown() {
            var p = partsFromMs(getRemainingMs());
            var roots = document.querySelectorAll('[data-ier-countdown]');
            if (!roots.length) {
                return;
            }

            roots.forEach(function (root) {
                var days = root.querySelector('[data-cd="days"]');
                var hours = root.querySelector('[data-cd="hours"]');
                var minutes = root.querySelector('[data-cd="minutes"]');
                var seconds = root.querySelector('[data-cd="seconds"]');
                if (days) days.textContent = String(p.days);
                if (hours) hours.textContent = pad(p.hours);
                if (minutes) minutes.textContent = pad(p.minutes);
                if (seconds) seconds.textContent = pad(p.seconds);
            });
        }

        renderCountdown();
        setInterval(renderCountdown, 1000);
    })();
});
