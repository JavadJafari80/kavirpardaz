{{-- Keep logout CSRF in sync with Livewire-refreshed meta token. --}}
<script>
(function () {
    function csrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : null;
    }

    function syncFormToken(form) {
        if (!form) return;
        var token = csrfToken();
        if (!token) return;
        var input = form.querySelector('input[name="_token"]');
        if (input) {
            input.value = token;
        } else {
            input = document.createElement('input');
            input.type = 'hidden';
            input.name = '_token';
            input.value = token;
            form.appendChild(input);
        }
    }

    window.kpLogout = function (formId) {
        var form = typeof formId === 'string' ? document.getElementById(formId) : formId;
        if (!form) return false;
        syncFormToken(form);
        HTMLFormElement.prototype.submit.call(form);
        return false;
    };

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (!form.matches('form[data-kp-logout]')) return;
        syncFormToken(form);
    }, true);

    document.addEventListener('livewire:navigated', function () {
        var token = csrfToken();
        if (!token) return;
        document.querySelectorAll('form[data-kp-logout] input[name="_token"]').forEach(function (input) {
            input.value = token;
        });
    });
})();
</script>
