// Відкриття і закриття меню на вузьких екранах (телефон)
const toggle = document.getElementById('menu-toggle');
const menu = document.getElementById('main-menu');

if (toggle && menu) {
    toggle.addEventListener('click', () => {
        menu.classList.toggle('hidden');
        menu.classList.toggle('flex');
        toggle.setAttribute('aria-expanded', menu.classList.contains('hidden') ? 'false' : 'true');
    });
}