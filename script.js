
const themeBtn = document.getElementById('themeBtn');
const savedTheme = localStorage.getItem('theme');


if (savedTheme === 'dark') {
    document.body.classList.add('dark');
    themeBtn.textContent = '☀️';
} else {
    document.body.classList.remove('dark');
    themeBtn.textContent = '🌙';
}


themeBtn.addEventListener('click', function () {


    document.body.classList.toggle('dark');

    if (document.body.classList.contains('dark')) {

        localStorage.setItem('theme', 'dark');
        themeBtn.textContent = '☀️';

    } else {

        localStorage.setItem('theme', 'light');
        themeBtn.textContent = '🌙';

    }

});

const menuBtn = document.getElementById('menuBtn');
const navLinks = document.getElementById('navLinks');

menuBtn.addEventListener('click', () => {
    navLinks.classList.toggle('open');

    if (navLinks.classList.contains('open')) {
        menuBtn.textContent = '✕';
    } else {
        menuBtn.textContent = '☰';
    }
});


document.querySelectorAll('.nav-links a').forEach(link => {
    link.addEventListener('click', () => {
        navLinks.classList.remove('open');
        menuBtn.textContent = '☰';
    });
});