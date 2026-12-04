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

// Підтвердження перед небезпечною дією (видалення, архівування).
// Форма з атрибутом data-confirm надсилається, лише якщо користувач натиснув «OK».
document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});

// Попередній перегляд вибраного зображення (фото заїзду, аватарка) ще до збереження.
// Поле файлу має атрибут data-preview з id тегу <img>, у якому показати картинку.
// Файл усе одно перевіряє сервер, а перегляд лише допомагає людині.
document.querySelectorAll('input[type="file"][data-preview]').forEach((input) => {
    const preview = document.getElementById(input.dataset.preview);

    input.addEventListener('change', () => {
        const file = input.files[0];

        if (file && preview) {
            preview.src = URL.createObjectURL(file);
            preview.classList.remove('hidden');
        }
    });
});