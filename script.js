const themeBtn = document.getElementById('themeBtn');
let savedTheme = null;

try {
    savedTheme = localStorage.getItem('theme');
} catch (error) {
    savedTheme = null;
}

function applyTheme(theme) {
    const isDark = theme === 'dark';

    document.body.classList.toggle('dark', isDark);
    themeBtn.textContent = isDark ? '☀️' : '🌙';
    themeBtn.setAttribute('aria-label', isDark ? 'Switch to light theme' : 'Switch to dark theme');
}

applyTheme(savedTheme === 'dark' ? 'dark' : 'light');

themeBtn.addEventListener('click', function () {
    const nextTheme = document.body.classList.contains('dark') ? 'light' : 'dark';

    applyTheme(nextTheme);

    try {
        localStorage.setItem('theme', nextTheme);
    } catch (error) {
        // The theme still works for this page view if storage is unavailable.
    }
});

const menuBtn = document.getElementById('menuBtn');
const navLinks = document.getElementById('navLinks');

function setMenuOpen(isOpen) {
    navLinks.classList.toggle('open', isOpen);
    menuBtn.textContent = isOpen ? '✕' : '☰';
    menuBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    menuBtn.setAttribute('aria-label', isOpen ? 'Close navigation menu' : 'Open navigation menu');
}

menuBtn.addEventListener('click', () => {
    setMenuOpen(!navLinks.classList.contains('open'));
});

document.querySelectorAll('.nav-links a').forEach(link => {
    link.addEventListener('click', () => {
        setMenuOpen(false);
    });
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && navLinks.classList.contains('open')) {
        setMenuOpen(false);
        menuBtn.focus();
    }
});

document.addEventListener('click', (event) => {
    if (
        navLinks.classList.contains('open') &&
        !navLinks.contains(event.target) &&
        !menuBtn.contains(event.target)
    ) {
        setMenuOpen(false);
    }
});

window.addEventListener('resize', () => {
    if (window.innerWidth > 700 && navLinks.classList.contains('open')) {
        setMenuOpen(false);
    }
});

const yearEl = document.getElementById('year');

if (yearEl) {
    yearEl.textContent = String(new Date().getFullYear());
}
