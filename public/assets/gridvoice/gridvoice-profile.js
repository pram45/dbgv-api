(() => {
    const form = document.querySelector('#gv-password-form');
    if (!form || form.dataset.ready) return;
    form.dataset.ready = 'true';
    const pass = document.querySelector('#gv-new-password');
    const repeat = document.querySelector('#gv-repeat-password');
    const result = document.querySelector('#gv-password-result');
    const save = document.querySelector('#gv-password-save');
    const fields = [pass, repeat];
    const touched = new Set();
    const error = (field, message) => {
        const el = document.querySelector(field === pass ? '#gv-new-error' : '#gv-repeat-error');
        el.textContent = message;
        el.hidden = !message;
        field.setAttribute('aria-invalid', String(Boolean(message)));
    };
    function validate(force = false) {
        const long = pass.value.length >= 6 && pass.value.trim().length > 0;
        const same = repeat.value.length > 0 && pass.value === repeat.value;
        document.querySelector('#gv-check-length').classList.toggle('is-met', long);
        document.querySelector('#gv-check-match').classList.toggle('is-met', same);
        error(pass, (force || touched.has(pass)) ? (!pass.value.trim() ? 'Enter a new password.' : !long ? 'Password must contain at least 6 characters.' : '') : '');
        error(repeat, (force || touched.has(repeat)) ? (!repeat.value ? 'Repeat your new password.' : !same ? 'Passwords do not match.' : '') : '');
        return long && same;
    }
    function setVisibility(button, visible) {
        const input = document.getElementById(button.dataset.gvEye);
        input.type = visible ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(visible));
        button.setAttribute('aria-label', (visible ? 'Hide ' : 'Show ') + (input === pass ? 'new password' : 'confirmation password'));
        button.querySelector('.gv-eye-slash').toggleAttribute('hidden', !visible);
    }
    document.querySelectorAll('[data-gv-eye]').forEach(button => button.addEventListener('click', () => setVisibility(button, button.getAttribute('aria-pressed') !== 'true')));
    fields.forEach(field => {
        field.addEventListener('input', () => { result.hidden = true; validate(); });
        field.addEventListener('blur', () => { touched.add(field); validate(); });
    });
    form.addEventListener('submit', event => {
        event.preventDefault();
        result.hidden = true;
        if (!validate(true)) { fields.find(field => field.getAttribute('aria-invalid') === 'true')?.focus(); return; }
        // UI demo: never store, log, or send passwords.
        form.reset(); touched.clear();
        document.querySelectorAll('[data-gv-eye]').forEach(button => setVisibility(button, false));
        validate();
        result.textContent = 'Validation passed. Password change simulated — no account data was updated.';
        result.hidden = false;
    });
    save.disabled = false;
    validate();
})();
