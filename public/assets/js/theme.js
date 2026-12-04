(() => {
    const media = window.matchMedia('(prefers-color-scheme: dark)');
    const read = (key) => {
        try { return localStorage.getItem(key); } catch { return null; }
    };
    const write = (key, value) => {
        try { localStorage.setItem(key, value); } catch { /* Use the current page preference. */ }
    };
    let preference = read('farmtech.theme');
    if (!['light', 'dark', 'system'].includes(preference)) preference = 'system';
    const update = () => {
        document.documentElement.dataset.bsTheme = preference === 'system' ? (media.matches ? 'dark' : 'light') : preference;
        document.querySelector('[data-sidebar]')?.setAttribute('aria-expanded',
            String(!document.documentElement.classList.contains('sidebar-collapsed')));
        document.querySelectorAll('[data-theme-choice]').forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset.themeChoice === preference));
        });
        document.dispatchEvent(new Event('farmtech-theme'));
    };
    if (read('farmtech.sidebar') === 'collapsed') document.documentElement.classList.add('sidebar-collapsed');
    media.addEventListener('change', update);
    document.addEventListener('DOMContentLoaded', update);
    document.addEventListener('click', (event) => {
        const option = event.target.closest('[data-theme-choice]');
        if (option) {
            preference = option.dataset.themeChoice;
            write('farmtech.theme', preference);
            update();
        }
        const sidebar = event.target.closest('[data-sidebar]');
        if (sidebar) {
            const collapsed = document.documentElement.classList.toggle('sidebar-collapsed');
            write('farmtech.sidebar', collapsed ? 'collapsed' : 'open');
            sidebar.setAttribute('aria-expanded', String(!collapsed));
        }
    });
    update();
})();
