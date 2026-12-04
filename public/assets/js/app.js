document.addEventListener('click', (event) => {
    const passwordControl = event.target.closest('[data-toggle-password]');
    if (passwordControl) {
        const input = document.getElementById(passwordControl.dataset.togglePassword);
        const showing = input.type === 'password';
        input.type = showing ? 'text' : 'password';
        passwordControl.setAttribute('aria-pressed', String(showing));
        passwordControl.setAttribute('aria-label', showing ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
    }
});

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!form.matches('[data-once]')) return;
    if (form.dataset.submitted) {
        event.preventDefault();
        return;
    }
    form.dataset.submitted = 'true';
    if (event.submitter) queueMicrotask(() => { event.submitter.disabled = true; });
});

window.addEventListener('pageshow', (event) => {
    if (!event.persisted) return;
    document.querySelectorAll('form[data-submitted]').forEach((form) => {
        delete form.dataset.submitted;
        form.querySelectorAll('[type="submit"]').forEach((button) => { button.disabled = false; });
    });
});
