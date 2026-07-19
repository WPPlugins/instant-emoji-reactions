/**
 * Freemius Pricing page: offer countdown + sale price decoration + coupon on checkout links.
 */
(function () {
    'use strict';

    var coupon = (window.ierFsPromo && ierFsPromo.coupon) ? String(ierFsPromo.coupon) : 'WELCOME60';
    var percent = (window.ierFsPromo && ierFsPromo.percent) ? Number(ierFsPromo.percent) : 60;
    var saleLabel = (window.ierFsPromo && ierFsPromo.saleLabel) ? String(ierFsPromo.saleLabel) : ('Limited-Time: ' + percent + '% OFF');

    // Match the public Pro landing page: 3d 5h → resets when 1 day remains.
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

        document.querySelectorAll('[data-ier-countdown]').forEach(function (root) {
            var days = root.querySelector('[data-cd="days"]');
            var hours = root.querySelector('[data-cd="hours"]');
            var minutes = root.querySelector('[data-cd="minutes"]');
            var seconds = root.querySelector('[data-cd="seconds"]');
            if (days) days.textContent = String(p.days);
            if (hours) hours.textContent = pad(p.hours);
            if (minutes) minutes.textContent = pad(p.minutes);
            if (seconds) seconds.textContent = pad(p.seconds);
        });

        document.querySelectorAll('[data-ier-countdown-inline]').forEach(function (root) {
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

    function withCoupon(url) {
        if (!url || url.indexOf('coupon=') !== -1) {
            return url;
        }
        try {
            var u = new URL(url, window.location.origin);
            u.searchParams.set('coupon', coupon);
            return u.toString();
        } catch (e) {
            return url + (url.indexOf('?') === -1 ? '?' : '&') + 'coupon=' + encodeURIComponent(coupon);
        }
    }

    function decorateCheckoutLinks(root) {
        var scope = root || document;
        scope.querySelectorAll('a[href*="checkout"], a[href*="freemius.com"]').forEach(function (link) {
            var href = link.getAttribute('href');
            if (!href) {
                return;
            }
            var next = withCoupon(href);
            if (next !== href) {
                link.setAttribute('href', next);
            }
        });
    }

    function parseMoney(text) {
        if (!text) {
            return null;
        }
        var cleaned = String(text).replace(/[^\d.]/g, '');
        if (!cleaned) {
            return null;
        }
        var value = parseFloat(cleaned);
        return isNaN(value) ? null : value;
    }

    function formatMoney(value, sample) {
        var hasCents = /\.\d/.test(sample || '') || (Math.round(value * 100) % 100 !== 0);
        if (hasCents) {
            return value.toFixed(2);
        }
        return String(Math.round(value));
    }

    function decoratePackagePrices(root) {
        var packages = (root || document).querySelectorAll('.fs-package');
        if (!packages.length) {
            return;
        }

        packages.forEach(function (pkg) {
            if (pkg.getAttribute('data-ier-sale-decorated') === '1') {
                return;
            }

            var priceEl =
                pkg.querySelector('.fs-price .fs-amount, .fs-plan-price .fs-amount, .fs-amount, [class*="price"] .fs-amount') ||
                pkg.querySelector('.fs-price, .fs-plan-price');

            if (!priceEl) {
                return;
            }

            var originalText = (priceEl.textContent || '').trim();
            var amount = parseMoney(originalText);
            if (amount === null || amount <= 0) {
                return;
            }

            var sale = amount * (1 - percent / 100);
            var currencyMatch = originalText.match(/^[^\d\s]+/);
            var currency = currencyMatch ? currencyMatch[0] : '$';
            var saleText = currency + formatMoney(sale, originalText);

            var wrap = document.createElement('div');
            wrap.className = 'ier-fs-inline-sale';

            var was = document.createElement('div');
            was.className = 'ier-fs-inline-was';
            was.textContent = originalText;

            var now = document.createElement('div');
            now.className = 'ier-fs-inline-now';
            now.textContent = saleText;

            var badge = document.createElement('span');
            badge.className = 'ier-fs-inline-badge';
            badge.textContent = saleLabel;

            wrap.appendChild(badge);
            wrap.appendChild(was);
            wrap.appendChild(now);

            priceEl.style.display = 'none';
            priceEl.parentNode.insertBefore(wrap, priceEl.nextSibling);
            pkg.setAttribute('data-ier-sale-decorated', '1');
        });
    }

    function refreshPricingUi(root) {
        decoratePackagePrices(root);
        decorateCheckoutLinks(root);
    }

    function observePricing() {
        var target = document.getElementById('fs_pricing_wrapper') || document.getElementById('fs_pricing');
        if (!target || typeof MutationObserver === 'undefined') {
            refreshPricingUi(document);
            return;
        }

        var timer = null;
        var observer = new MutationObserver(function () {
            if (timer) {
                clearTimeout(timer);
            }
            timer = setTimeout(function () {
                refreshPricingUi(target);
            }, 120);
        });

        observer.observe(target, { childList: true, subtree: true });
        refreshPricingUi(target);
    }

    document.addEventListener('click', function (event) {
        var link = event.target.closest ? event.target.closest('a[href]') : null;
        if (!link) {
            return;
        }
        var href = link.getAttribute('href') || '';
        if (href.indexOf('checkout') === -1 && href.indexOf('freemius.com') === -1) {
            return;
        }
        var next = withCoupon(href);
        if (next !== href) {
            link.setAttribute('href', next);
        }
    }, true);

    renderCountdown();
    setInterval(renderCountdown, 1000);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', observePricing);
    } else {
        observePricing();
    }
})();
