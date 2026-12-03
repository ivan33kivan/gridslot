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

// Попередній перегляд фото у формі заїзду: показуємо вибраний файл ще до збереження.
// Файл усе одно перевіряє сервер, а перегляд лише допомагає адміністратору.
const imageInput = document.getElementById('image');
const imagePreview = document.getElementById('image-preview');

if (imageInput && imagePreview) {
    imageInput.addEventListener('change', () => {
        const file = imageInput.files[0];

        if (file) {
            imagePreview.src = URL.createObjectURL(file);
            imagePreview.classList.remove('hidden');
        }
    });
}