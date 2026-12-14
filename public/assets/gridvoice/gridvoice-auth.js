(() => {
    const form = document.querySelector('#gv-login-form');
    if (!form) return;
    const username = document.querySelector('#gv-username');
    const password = document.querySelector('#gv-password');
    const toggle = document.querySelector('#gv-password-toggle');
    const status = document.querySelector('#gv-auth-status');
    const previewLink = document.querySelector('#gv-auth-preview-link');
    const fields = [username, password];
    function validate(field) {
        const valid = field === username ? field.value.trim().length > 0 : field.value.length > 0;
        field.setAttribute('aria-invalid', String(!valid));
        document.getElementById(field.getAttribute('aria-describedby')).hidden = valid;
        return valid;
    }
    function announce(message) { status.textContent = message; status.hidden = false; }
    toggle.addEventListener('click', () => {
        const shown = password.type === 'password';
        password.type = shown ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', String(shown));
        toggle.setAttribute('aria-label', shown ? 'Hide password' : 'Show password');
    });
    fields.forEach(field => field.addEventListener('input', () => {
        if (field.hasAttribute('aria-invalid')) validate(field);
        status.hidden = true; previewLink.hidden = true;
    }));
    form.addEventListener('submit', event => {
        const invalid = fields.filter(field => !validate(field));
        if (invalid.length) { event.preventDefault(); status.hidden = true; previewLink.hidden = true; invalid[0].focus(); return; }
        if (form.dataset.preview === 'true') {
            event.preventDefault();
            announce('Form validation passed. This is a frontend preview; no authentication request was sent.');
            previewLink.hidden = false;
        }
    });
    document.querySelectorAll('[data-auth-next]').forEach(link => link.addEventListener('click', event => {
        event.preventDefault(); previewLink.hidden = true;
        announce(link.dataset.authNext + ' is scheduled for the next frontend stage.');
    }));
})();
