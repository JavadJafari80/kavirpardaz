/**
 * تعاملات صفحه اصلی کویر پرداز ارگ:
 * FAQ آکاردئون (یک آیتم باز در هر لحظه) — بدون وابستگی خارجی.
 */
(function () {
    'use strict';

    document.querySelectorAll('[data-kph-faq] .kph-faq').forEach(function (item) {
        var button = item.querySelector('.kph-faq-q');
        var panel = item.querySelector('.kph-faq-a');

        if (!button || !panel) {
            return;
        }

        button.addEventListener('click', function () {
            var isOpen = item.classList.contains('is-open');

            // بستن بقیه آیتم‌ها
            item.closest('[data-kph-faq]').querySelectorAll('.kph-faq.is-open').forEach(function (openItem) {
                openItem.classList.remove('is-open');
                var openPanel = openItem.querySelector('.kph-faq-a');
                if (openPanel) {
                    openPanel.style.maxHeight = '0px';
                }
                var openButton = openItem.querySelector('.kph-faq-q');
                if (openButton) {
                    openButton.setAttribute('aria-expanded', 'false');
                }
            });

            if (!isOpen) {
                item.classList.add('is-open');
                panel.style.maxHeight = panel.scrollHeight + 'px';
                button.setAttribute('aria-expanded', 'true');
            }
        });
    });
})();
