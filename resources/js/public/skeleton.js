/**
 * Soft-navigation skeleton overlay.
 * Shows a layout-matching skeleton only while leaving the current page
 * (next HTML is not ready yet). Never hides already-rendered SSR content.
 */
(function () {
    'use strict';

    var overlay = document.getElementById('kpaSkOverlay');
    if (!overlay) return;

    var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var armed = false;

    function panelForUrl(url) {
        try {
            var path = new URL(url, window.location.origin).pathname.replace(/\/+$/, '') || '/';
            if (path === '/' || path === '') return 'home';
            if (path.indexOf('/products/rahkaran') === 0) return 'rahkaran';
            if (path.indexOf('/shop') === 0 || path.indexOf('/store') === 0) return 'shop';
            if (path.indexOf('/products') === 0 || path.indexOf('/pricing') === 0) return 'shop';
            return 'default';
        } catch (e) {
            return 'default';
        }
    }

    function hideAllPanels() {
        overlay.querySelectorAll('[data-kpa-sk-panel]').forEach(function (el) {
            el.hidden = true;
        });
    }

    function show(url) {
        if (reduced) return;
        var name = panelForUrl(url);
        hideAllPanels();
        var panel = overlay.querySelector('[data-kpa-sk-panel="' + name + '"]')
            || overlay.querySelector('[data-kpa-sk-panel="default"]');
        if (panel) panel.hidden = false;
        overlay.hidden = false;
        overlay.classList.add('is-active');
        overlay.setAttribute('aria-hidden', 'false');
        overlay.setAttribute('aria-busy', 'true');
        armed = true;
    }

    function hide() {
        if (!armed && overlay.hidden) return;
        overlay.classList.remove('is-active');
        overlay.hidden = true;
        overlay.setAttribute('aria-hidden', 'true');
        overlay.setAttribute('aria-busy', 'false');
        hideAllPanels();
        armed = false;
    }

    function isModifiedClick(event) {
        return event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0;
    }

    function shouldHandle(anchor) {
        if (!anchor || !anchor.href) return false;
        if (anchor.target && anchor.target !== '_self') return false;
        if (anchor.hasAttribute('download')) return false;
        if (anchor.dataset.kpaSk === 'off') return false;
        if (anchor.getAttribute('href')?.charAt(0) === '#') return false;

        var url;
        try {
            url = new URL(anchor.href, window.location.href);
        } catch (e) {
            return false;
        }

        if (url.origin !== window.location.origin) return false;
        if (url.pathname === window.location.pathname && url.search === window.location.search) return false;

        return true;
    }

    document.addEventListener('click', function (event) {
        var anchor = event.target.closest && event.target.closest('a[href]');
        if (!anchor || isModifiedClick(event) || !shouldHandle(anchor)) return;
        show(anchor.href);
    }, true);

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form || form.tagName !== 'FORM') return;
        if (form.method && form.method.toLowerCase() === 'post') return;
        if (form.target && form.target !== '_self') return;
        try {
            var action = form.getAttribute('action') || window.location.href;
            show(action);
        } catch (e) {}
    }, true);

    window.addEventListener('pageshow', hide);
    window.addEventListener('pagehide', function () {
        /* keep overlay visible while unloading */
    });
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible') hide();
    });
})();
