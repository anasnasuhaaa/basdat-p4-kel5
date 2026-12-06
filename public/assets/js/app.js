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

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-flash-toast]').forEach((element) => {
        element.addEventListener('hidden.bs.toast', () => { element.remove(); }, { once: true });
        bootstrap.Toast.getOrCreateInstance(element).show();
    });
    document.querySelectorAll('[data-reopen]').forEach((dialog) => {
        bootstrap.Modal.getOrCreateInstance(dialog).show();
    });

    document.querySelectorAll('[data-detail-editor]').forEach((editor) => {
        const list = editor.querySelector('[data-detail-list]');
        const template = editor.querySelector('[data-detail-template]');
        const add = editor.querySelector('[data-add-detail]');
        let nextIndex = list.children.length;
        const updateControls = () => {
            const count = list.children.length;
            add.disabled = count >= 50;
            list.querySelectorAll('[data-remove-detail]').forEach((button) => { button.disabled = count <= 1; });
        };
        updateControls();
        add.addEventListener('click', () => {
            if (list.children.length >= 50) return;
            list.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(nextIndex++)));
            list.lastElementChild.querySelector('select, input').focus();
            updateControls();
        });
        list.addEventListener('click', (event) => {
            const button = event.target.closest('[data-remove-detail]');
            if (!button || list.children.length <= 1) return;
            const row = button.closest('[data-detail-row]');
            const adjacent = row.nextElementSibling || row.previousElementSibling;
            row.remove();
            adjacent?.querySelector('select, input')?.focus();
            updateControls();
        });
    });

    document.getElementById('record-editor')?.addEventListener('show.bs.modal', (event) => {
        const button = event.relatedTarget;
        if (!button) return;
        const form = event.target.querySelector('form');
        const record = button.dataset.editRecord ? JSON.parse(button.dataset.editRecord) : null;
        if (record || form.elements.namedItem('_action').value === 'edit') {
            const values = record ?? JSON.parse(form.dataset.createValues);
            Object.entries(values).forEach(([key, value]) => {
                const field = form.elements.namedItem(key);
                if (field) {
                    field.value = value ?? '';
                    field.classList.remove('is-invalid');
                    field.removeAttribute('aria-invalid');
                    field.removeAttribute('aria-describedby');
                }
            });
            form.querySelectorAll('[data-record-error], .field-grid .invalid-feedback').forEach((error) => error.remove());
        }
        form.elements.namedItem('_action').value = record ? 'edit' : 'create';
        form.elements.namedItem('_id').value = button.dataset.id ?? '';
        event.target.querySelector('.modal-title').textContent = button.dataset.title;
    });

    document.getElementById('confirm-record')?.addEventListener('show.bs.modal', (event) => {
        const button = event.relatedTarget;
        if (!button) return;
        const form = event.target.querySelector('form');
        const removing = button.dataset.operation === 'delete';
        form.elements.namedItem('_id').value = button.dataset.id;
        form.elements.namedItem('_action').value = button.dataset.operation;
        form.querySelector('[data-confirm-message]').textContent = removing
            ? 'Hapus data master ini? Data yang sudah dipakai tetap dilindungi oleh PostgreSQL.'
            : 'Batalkan transaksi ini? Stok dan buku keuangan yang berkaitan akan disesuaikan.';
        form.querySelector('[data-confirm-label]').textContent = removing ? 'Hapus data' : 'Batalkan transaksi';
    });
});

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-period-filter]').forEach((form) => {
        const period = form.elements.namedItem('period');
        form.querySelectorAll('input[type="date"]').forEach((input) => {
            input.addEventListener('change', () => { period.value = 'custom'; });
        });
    });
    document.querySelectorAll('select[data-finance-category]').forEach((select) => {
        const type = select.form.elements.namedItem('tipe');
        const matchType = () => {
            for (const option of select.options) {
                if (!option.dataset.type) continue;
                option.hidden = option.dataset.type !== type.value;
                option.disabled = option.hidden;
            }
            const choice = select.selectedOptions[0];
            if (choice?.disabled) select.value = '';
        };
        type.addEventListener('change', matchType);
        matchType();
    });
    document.querySelectorAll('[data-print]').forEach((button) => {
        button.addEventListener('click', () => { window.print(); });
    });
});
