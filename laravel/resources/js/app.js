const KEY = 'sclass-theme';

function applyTheme(t) {
    document.documentElement.setAttribute('data-theme', t);
}

applyTheme(localStorage.getItem(KEY) || 'light');

document.addEventListener('click', (e) => {
    const t = e.target.closest('[data-action="theme"]');
    if (t) {
        const next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
        localStorage.setItem(KEY, next);
        applyTheme(next);
    }
    const b = e.target.closest('[data-action="nav-toggle"]');
    if (b) document.getElementById('sidebar')?.classList.toggle('open');
    const s = e.target.closest('[data-action="nav-close"]');
    if (s) document.getElementById('sidebar')?.classList.remove('open');
});
