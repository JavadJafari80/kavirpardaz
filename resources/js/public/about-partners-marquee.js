/**
 * Infinite partner marquee.
 * Root cause previously: RTL parent + transform made the strip empty;
 * and CSS/JS loop width didn't match the real chain.
 *
 * Approach: force LTR strip, keep two identical groups, animate -50%.
 * If one group is narrower than the viewport, duplicate cards inside
 * each group until it fills the screen so the strip never looks empty.
 */
(() => {
    const root = document.querySelector('[data-partners-marquee]');
    if (!root) return;

    const track = root.querySelector('.kab-partners__track');
    const groups = Array.from(root.querySelectorAll('.kab-partners__group'));
    if (!track || groups.length < 2) return;

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const primary = groups[0];
    const mirror = groups[1];

    const seedCards = () => Array.from(primary.querySelectorAll('[data-partner-item]'));

    const syncMirrorFromPrimary = () => {
        mirror.innerHTML = '';
        Array.from(primary.children).forEach((node) => {
            const clone = node.cloneNode(true);
            clone.removeAttribute('data-partner-item');
            clone.setAttribute('aria-hidden', 'true');
            if (clone.tagName === 'A') clone.setAttribute('tabindex', '-1');
            clone.querySelectorAll('img').forEach((img) => {
                img.setAttribute('alt', '');
            });
            mirror.appendChild(clone);
        });
    };

    const fillGroups = () => {
        const seeds = seedCards();
        if (seeds.length === 0) return;

        // Reset primary to original seed cards only
        const originals = seeds.map((el) => el.cloneNode(true));
        primary.innerHTML = '';
        originals.forEach((el) => primary.appendChild(el));

        const viewport = Math.max(root.clientWidth, 1);
        let guard = 0;
        while (primary.scrollWidth < viewport + 48 && guard < 12) {
            originals.forEach((el) => {
                const extra = el.cloneNode(true);
                extra.removeAttribute('data-partner-item');
                extra.setAttribute('data-partner-fill', '1');
                extra.setAttribute('aria-hidden', 'true');
                if (extra.tagName === 'A') extra.setAttribute('tabindex', '-1');
                primary.appendChild(extra);
            });
            guard += 1;
        }

        syncMirrorFromPrimary();
        root.classList.toggle('is-static', reduceMotion.matches);
    };

    let resizeTimer = 0;
    const onResize = () => {
        window.clearTimeout(resizeTimer);
        resizeTimer = window.setTimeout(fillGroups, 100);
    };

    window.addEventListener('resize', onResize, { passive: true });
    reduceMotion.addEventListener?.('change', fillGroups);

    const boot = () => fillGroups();
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot, { once: true });
    } else {
        boot();
    }

    window.addEventListener('load', fillGroups, { once: true });
    document.fonts?.ready?.then(fillGroups).catch(() => {});
})();
