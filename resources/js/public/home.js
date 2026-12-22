(function () {
    'use strict';

    var tabs = document.querySelectorAll('[data-hw-filter]');
    if (!tabs.length) return;

    tabs.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var cat = btn.getAttribute('data-hw-filter') || 'all';

            tabs.forEach(function (tab) {
                var active = tab === btn;
                tab.classList.toggle('is-active', active);
                tab.classList.toggle('bg-brand-dark', active);
                tab.classList.toggle('text-white', active);
                tab.classList.toggle('bg-brand-bg', !active);
                tab.classList.toggle('text-brand-text', !active);
            });

            document.querySelectorAll('.hw-item').forEach(function (card) {
                var cats = (card.getAttribute('data-category') || '').split(/\s+/).filter(Boolean);
                card.hidden = !(cat === 'all' || cats.indexOf(cat) !== -1);
            });

            var rail = document.getElementById('hw-products-grid');
            if (rail) rail.scrollLeft = 0;
        });
    });
})();
