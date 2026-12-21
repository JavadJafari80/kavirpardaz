(function () {
    var FA = '۰۱۲۳۴۵۶۷۸۹';
    var AR = '٠١٢٣٤٥٦٧٨٩';

    function toEnglish(value) {
        return String(value || '').replace(/[۰-۹٠-٩]/g, function (digit) {
            var fa = FA.indexOf(digit);
            if (fa !== -1) return String(fa);
            var ar = AR.indexOf(digit);
            return ar !== -1 ? String(ar) : digit;
        });
    }

    function sanitize(value) {
        var raw = toEnglish(value).replace(/[^\d.]/g, '');
        var firstDot = raw.indexOf('.');
        if (firstDot !== -1) {
            raw = raw.slice(0, firstDot + 1) + raw.slice(firstDot + 1).replace(/\./g, '');
        }
        return raw;
    }

    function formatAmount(value) {
        var raw = sanitize(value);
        if (!raw) return '';
        var parts = raw.split('.');
        var integer = parts[0].replace(/^0+(?=\d)/, '');
        if (integer === '') integer = parts.length > 1 ? '0' : '';
        var grouped = integer.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        if (parts.length === 1) return grouped;
        return grouped + '.' + parts[1].slice(0, 2);
    }

    function digitsBeforeCaret(value, caret) {
        return toEnglish(String(value).slice(0, caret)).replace(/\D/g, '').length;
    }

    function caretFromDigits(formatted, digitCount) {
        if (digitCount <= 0) return 0;
        var seen = 0;
        for (var i = 0; i < formatted.length; i += 1) {
            if (/\d/.test(formatted.charAt(i))) {
                seen += 1;
                if (seen >= digitCount) return i + 1;
            }
        }
        return formatted.length;
    }

    function applyFormat(input, preserveCaret) {
        var start = input.selectionStart;
        var digits = preserveCaret ? digitsBeforeCaret(input.value, start == null ? input.value.length : start) : 0;
        var formatted = formatAmount(input.value);
        if (input.value !== formatted) {
            input.value = formatted;
        }
        if (preserveCaret && typeof input.setSelectionRange === 'function' && document.activeElement === input) {
            var pos = caretFromDigits(formatted, digits);
            input.setSelectionRange(pos, pos);
        }
    }

    function isAmountInput(el) {
        return el && el.matches && el.matches('[data-kp-amount]');
    }

    document.addEventListener('input', function (event) {
        if (!isAmountInput(event.target)) return;
        applyFormat(event.target, true);
    });

    document.addEventListener('blur', function (event) {
        if (!isAmountInput(event.target)) return;
        applyFormat(event.target, false);
    }, true);

    function formatAll() {
        document.querySelectorAll('[data-kp-amount]').forEach(function (input) {
            applyFormat(input, document.activeElement === input);
        });
    }

    document.addEventListener('DOMContentLoaded', formatAll);
    document.addEventListener('livewire:init', function () {
        if (!window.Livewire || !Livewire.hook) return;
        Livewire.hook('morph.updated', function () {
            formatAll();
        });
        Livewire.hook('commit', function (_ref) {
            var succeed = _ref.succeed;
            succeed(function () {
                queueMicrotask(formatAll);
            });
        });
    });
    document.addEventListener('livewire:navigated', formatAll);

    var observer = new MutationObserver(function () {
        formatAll();
    });
    observer.observe(document.documentElement, { childList: true, subtree: true });
})();
