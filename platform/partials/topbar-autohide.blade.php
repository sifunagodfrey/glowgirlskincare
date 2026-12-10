{{-- -------------------
     Mobile top bar auto-hide (manage, store and POS portals)
     Below the lg breakpoint, scrolling down inside the main content
     slides the top bar out of view and scrolling back up brings it
     back. Desktop is untouched. Nothing here needs a CSS rebuild.

     Ignored on purpose: scrolling inside the sidebar drawer, inputs,
     and small scroll boxes (dropdowns, search results) - only large
     content panes count. Add data-no-autohide to any element whose
     scrolling should never move the bar.
------------------- --}}
<style>
    @media (max-width: 1023.98px) {
        .topbar-autohide {
            transition: margin-top .25s ease;
            will-change: margin-top;
            position: relative;
            z-index: 40;
        }
        .topbar-autohide.topbar-hidden {
            margin-top: calc(-1 * var(--topbar-h, 4rem));
        }
    }
    @media (prefers-reduced-motion: reduce) {
        .topbar-autohide { transition: none; }
    }
</style>

<script>
    (function () {
        var header = document.querySelector('header.admin-topbar');
        var wrap   = header && header.parentElement;
        if (!wrap) return;

        wrap.classList.add('topbar-autohide');

        var mq          = window.matchMedia('(max-width: 1023.98px)');
        var last        = new WeakMap();
        var THRESHOLD   = 6;     // px of movement before reacting
        var MIN_TOP     = 24;    // never hide while near the top of the pane
        var EDGE        = 4;     // px from the bottom treated as the bounce zone
        var SETTLE_MS   = 350;   // a little longer than the 0.25s CSS transition
        var lockedUntil = 0;
        var settleTimer = null;

        // ---------------
        // Show / hide the bar, then ignore scroll events caused by the
        // resulting layout change until the transition has settled
        // ---------------
        function setHidden(state, el) {
            if (wrap.classList.contains('topbar-hidden') === state) return;

            if (state) wrap.style.setProperty('--topbar-h', header.offsetHeight + 'px');
            wrap.classList.toggle('topbar-hidden', state);

            lockedUntil = Date.now() + SETTLE_MS;
            clearTimeout(settleTimer);
            if (el) {
                settleTimer = setTimeout(function () { last.set(el, el.scrollTop); }, SETTLE_MS);
            }
        }

        function show(el) { setHidden(false, el); }
        function hide(el) { setHidden(true, el); }

        // Large content panes only; skip the drawer, form fields and dropdowns.
        function isContentPane(el) {
            if (!el || el.nodeType !== 1) return false;
            if (el.closest('aside, [data-no-autohide], textarea, input, select')) return false;
            return el.clientHeight >= window.innerHeight * 0.4;
        }

        document.addEventListener('scroll', function (e) {
            if (!mq.matches) { show(); return; }

            var el = e.target;
            if (!isContentPane(el)) return;

            // ---------------
            // Skip scroll events triggered by our own resize
            // ---------------
            if (Date.now() < lockedUntil) return;

            // ---------------
            // Clamp to the real range so overscroll bounce is ignored
            // ---------------
            var max  = el.scrollHeight - el.clientHeight;
            var top  = Math.min(Math.max(el.scrollTop, 0), max);
            var prev = last.has(el) ? last.get(el) : top;
            var diff = top - prev;

            if (top <= MIN_TOP) {
                show(el);
            } else if (top >= max - EDGE) {
                // Bottom bounce zone: keep the current state
            } else if (diff > THRESHOLD) {
                // ---------------
                // Hiding makes the pane taller, so only hide when there is
                // enough scroll room left to avoid the browser clamping it
                // ---------------
                if (max - top > header.offsetHeight + 40) hide(el);
            } else if (diff < -THRESHOLD) {
                show(el);
            }

            if (Math.abs(diff) > THRESHOLD || top <= MIN_TOP) last.set(el, top);
        }, true);

        // Leaving mobile width (rotate / resize) always restores the bar.
        var restore = function () { if (!mq.matches) show(); };
        if (mq.addEventListener) mq.addEventListener('change', restore);
        else if (mq.addListener) mq.addListener(restore);
    })();
</script>