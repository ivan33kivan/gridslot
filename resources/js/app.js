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

// Картка гонщика в адмінці: з'являється при наведенні на ім'я або фокусі з клавіатури.
// Картка має position: fixed, тому її не обрізає таблиця з прокручуванням.
// Координати рахуємо від імені: під ним, а якщо внизу не вистачає місця, то над ним.
const userCards = document.querySelectorAll('[data-user-card]');

userCards.forEach((wrapper) => {
    const trigger = wrapper.querySelector('a');
    const card = wrapper.querySelector('[data-user-card-popup]');
    let hideTimer;

    const show = () => {
        clearTimeout(hideTimer);
        card.classList.remove('hidden');

        const rect = trigger.getBoundingClientRect();
        const gap = 8;
        let top = rect.bottom + gap;

        if (top + card.offsetHeight > window.innerHeight - gap) {
            top = rect.top - card.offsetHeight - gap;
        }

        card.style.top = `${Math.max(gap, top)}px`;
        card.style.left = `${Math.min(Math.max(gap, rect.left), window.innerWidth - card.offsetWidth - gap)}px`;
    };

    // Невелика затримка, щоб мишка встигла перейти з імені на саму картку
    const hide = () => {
        hideTimer = setTimeout(() => card.classList.add('hidden'), 150);
    };

    wrapper.addEventListener('mouseenter', show);
    wrapper.addEventListener('mouseleave', hide);
    trigger.addEventListener('focus', show);
    trigger.addEventListener('blur', hide);
});

// Під час прокручування або після Escape ховаємо всі картки, щоб вони не висіли не на своєму місці
const hideUserCards = () => {
    document.querySelectorAll('[data-user-card-popup]').forEach((card) => card.classList.add('hidden'));
};

if (userCards.length) {
    window.addEventListener('scroll', hideUserCards, { passive: true });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            hideUserCards();
        }
    });
}
