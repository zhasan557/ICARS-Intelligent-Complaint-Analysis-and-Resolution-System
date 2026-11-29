/*
 * ICARS.validate: client-side validation driven by data-rules="required|email|min:8".
 * Mirrors includes/validation.php. Client checks are for UX only; the server ALWAYS re-validates.
 */
(function (ICARS) {
    'use strict';

    const passwordMin = () => parseInt(document.querySelector('meta[name="password-min"]')?.content || '8', 10);
    const byteLen = (v) => new TextEncoder().encode(v).length;

    const RULES = {
        required: (v) => (v.trim() !== '' ? null : 'This field is required.'),
        email:    (v) => (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) ? null : 'Enter a valid email address.'),
        min:      (v, a) => (v.length >= +a ? null : 'Must be at least ' + a + ' characters.'),
        max:      (v, a) => (v.length <= +a ? null : 'Must not exceed ' + a + ' characters.'),
        max_bytes:(v, a) => (byteLen(v) <= +a ? null : 'Value is too long.'),
        name:     (v) => (/^[\p{L}\p{M}\s.'-]+$/u.test(v) ? null : "Only letters, spaces, . ' and - are allowed."),
        phone:    (v) => (/^\+?[0-9\s-]{7,20}$/.test(v) ? null : 'Enter a valid phone number (7-20 digits).'),
        password: (v) => {
            if (v.length < passwordMin()) return 'Password must be at least ' + passwordMin() + ' characters.';
            if (!/[A-Za-z]/.test(v) || !/\d/.test(v)) return 'Password must contain a letter and a number.';
            return null;
        },
        same:     (v, a, form) => (v === (form.elements[a]?.value ?? '') ? null : 'Does not match.'),
        in:       (v, a) => (a.split(',').includes(v) ? null : 'Invalid value.'),
    };

    function feedbackEl(input) {
        let fb = input.parentElement.querySelector('.invalid-feedback');
        if (!fb) {
            fb = document.createElement('div');
            fb.className = 'invalid-feedback';
            input.after(fb);
        }
        return fb;
    }

    function setError(input, message) {
        input.classList.toggle('is-invalid', !!message);
        input.classList.toggle('is-valid', !message && input.value !== '');
        if (message) feedbackEl(input).textContent = message;
    }

    /** Validate one field. Returns the error message or null. */
    function field(input, form) {
        const spec = (input.dataset.rules || '').trim();
        if (!spec || input.disabled || input.closest('.d-none')) { setError(input, null); return null; }

        const value = input.value;
        for (const rule of spec.split('|')) {
            const [name, arg] = [rule.split(':')[0], rule.includes(':') ? rule.slice(rule.indexOf(':') + 1) : undefined];
            if (name === 'required') {
                const err = RULES.required(value);
                if (err) { setError(input, err); return err; }
                continue;
            }
            if (value.trim() === '') continue;           // other rules apply only to non-empty values
            const err = RULES[name]?.(value, arg, form) ?? null;
            if (err) { setError(input, err); return err; }
        }
        setError(input, null);
        return null;
    }

    /** Validate every field in a form; focuses the first invalid one. Also arms live re-validation. */
    function validateForm(form) {
        const inputs = [...form.querySelectorAll('[data-rules]')];
        let first = null;
        inputs.forEach((i) => { if (field(i, form) && !first) first = i; });

        if (!form.dataset.liveValidation) {
            form.dataset.liveValidation = '1';
            form.addEventListener('input', (e) => {
                if (e.target.matches('[data-rules]')) {
                    field(e.target, form);
                    // keep dependent "same:" fields in sync
                    form.querySelectorAll('[data-rules*="same:' + e.target.name + '"]').forEach((d) => { if (d.value) field(d, form); });
                }
            });
        }
        first?.focus();
        return first === null;
    }

    /** Show errors returned by the server ({field: message}); 'form' key goes to the alert box. */
    function showServerErrors(form, errors = {}, alertEl = null) {
        Object.entries(errors).forEach(([name, message]) => {
            const input = form.elements[name];
            if (input && name !== 'form') setError(input, message);
            else if (alertEl) { alertEl.textContent = message; alertEl.classList.remove('d-none'); }
        });
    }

    function reset(form) {
        form.querySelectorAll('.is-invalid,.is-valid').forEach((i) => i.classList.remove('is-invalid', 'is-valid'));
    }

    ICARS.validate = { field, form: validateForm, showServerErrors, reset };
})(window.ICARS);
