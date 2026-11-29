/* ICARS.ui: alerts, form validation wiring, loading buttons, confirm dialogs. */
(function (ICARS) {
    'use strict';

    function showAlert(type, message) {
        const area = document.getElementById('js-alert-area');
        if (!area) return;
        const el = document.createElement('div');
        el.className = 'alert alert-' + type + ' alert-dismissible';
        el.setAttribute('role', 'alert');
        el.textContent = message;                       // textContent => XSS-safe
        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'btn-close';
        close.setAttribute('aria-label', 'Close');
        close.addEventListener('click', () => el.remove());
        el.appendChild(close);
        area.appendChild(el);
    }

    function initFormValidation() {
        document.querySelectorAll('form.needs-validation').forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (!ICARS.validate.form(form)) {
                    event.preventDefault();
                    event.stopPropagation();
                    return;
                }
                // Disable the submit button to prevent double submission.
                const btn = form.querySelector('[type="submit"][data-loading-text]');
                if (btn) {
                    // Defer so the form value still submits.
                    setTimeout(() => { btn.disabled = true; btn.textContent = btn.dataset.loadingText; }, 0);
                }
            });
        });
    }

    function initConfirm() {
        document.addEventListener('submit', (event) => {
            const msg = event.target.dataset?.confirm;
            if (msg && !window.confirm(msg)) event.preventDefault();
        });
    }

    function initAutoDismiss() {
        document.querySelectorAll('[data-auto-dismiss].alert-success, [data-auto-dismiss].alert-info').forEach((el) => {
            setTimeout(() => el.remove(), 6000);
        });
    }

    function initDismissButtons() {
        document.addEventListener('click', (event) => {
            const button = event.target.closest('[data-dismiss="alert"]');
            if (button) button.closest('.alert')?.remove();
        });
    }

    ICARS.ui = {
        showAlert,
        init() { initFormValidation(); initConfirm(); initAutoDismiss(); initDismissButtons(); },
    };
})(window.ICARS);
