<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>

# Проєкт GridSlot

Курсова з WEB-програмування на Laravel: «Розроблення WEB-застосунку "GridSlot" для реєстрації на любительські автоперегони». Адміністратор публікує заїзди, гонщики подають заявки на вільні місця. Повні вимоги лежать у `docs/vymohy-kursovoi.md`, їх треба перечитувати перед кожним етапом. В інтерфейсі об'єкт називається «заїзд», у коді `Item` / `items`.

## Середовище

- Windows, PowerShell. PHP 8.5 і Composer стоять через Laravel Herd: у PowerShell вони є, у Git Bash їх немає.
- Laravel 13, Tailwind 4 через Vite. Без стартових пакетів: Breeze, Jetstream і подібні заборонені.
- MySQL у DBngin: база `gridslot`, користувач root без пароля.
- `php artisan serve` і `npm run dev` уже запущені в терміналах користувача. Не запускати їх.
- Демо-дані відтворюються командою `php artisan migrate:fresh --seed`.
- `php artisan serve` у Windows не передає серверу PHP змінні TEMP і TMP, тому завантаження файлів падало (UPLOAD_ERR 6). `AppServiceProvider::boot` додає їх у `ServeCommand::$passthroughVariables`. Після змін у провайдерах serve треба перезапустити (просити користувача).
- Тести працюють на sqlite у пам'яті (налаштовано в `phpunit.xml`).

## Стан

Готові всі етапи 1–12 і додаткові етапи 13 (допуск учасників), 14 (результати і рейтинг) і 15 (сторінка гонщика), на кожен є коміт. Далі користувач сам готує пояснювальну записку і презентацію (скриншоти робить сам).

Тести: `php artisan test`, 76 Feature-тестів (371 перевірка) у `tests/Feature`, усі проходять. Підсумок для записки: `docs/pidsumok-proektu.md` (оновлювати разом із кодом). Після змін у коді запускати їх.

## Що вже зроблено (етапи 1–4)

- `layouts/app.blade.php`: `@yield('title')` і `@yield('content')`, меню з `@auth` / `@guest` (адмін бачить «Адмінпанель» через `auth()->user()->role === 'admin'`), flash-повідомлення `session('success')` і `session('error')`, футер. Мобільне меню відкривається скриптом у `resources/js/app.js`.
- Тема «Асфальт»: фон `bg-zinc-950`, картки `bg-zinc-900 border-zinc-800`, акцент `red-600`. Нові сторінки робити в цьому ж стилі.
- Компонент `x-item-card`, сторінки `home`, `items/index`, `items/show`, `errors/404`. У каталозі є форма пошуку (`q`, `category` за slug, `date_from`, `date_to`), але поки вона нічого не фільтрує.
- `HomeController`: 6 найближчих опублікованих заїздів. `ItemController`: `index` показує опубліковані з `withActiveCount`, `show` отримує `Item` через прив'язку моделі, чернетка дає 404 для всіх, крім адміна.
- Міграції: `users.role` enum(user, admin) default user; `categories` (name, slug unique); `items` (category_id і created_by з restrictOnDelete, title, description, starts_at, ends_at, capacity, image_path nullable, status enum(draft, published, archived) default draft); `applications` (user_id cascade, item_id restrictOnDelete, status enum(active, cancelled), unique(user_id, item_id); з етапу 13 ще admission, admission_note, admission_decided_at). Етап 14: `results` (id, item_id restrictOnDelete, user_id cascadeOnDelete, position unsigned smallint nullable = «не фінішував», best_lap_ms unsigned int nullable, timestamps, unique(item_id, user_id), unique(item_id, position)). Для ER-діаграми: items 1:N results, users 1:N results. Етап 15, нові поля `users`: racing_number unsigned smallint nullable unique (1–999), city string(100) nullable, vehicle string(100) nullable, bio text nullable, birth_date date nullable, show_age boolean default false, profile_public boolean default true (крім них у users ще avatar_path з доопрацювання кабінету).
- Моделі. `Item`: зв'язки category, author, applications, activeApplications; scopes published, upcoming, withActiveCount; атрибути `active_count` (shouldCache) і `free_places`. `User`: role НЕ входить у Fillable, `$attributes` ставить role=user, є `items()`, `applications()`, `isAdmin()`. Також `Category` і `Application`.
- Сідери: admin@gridslot.test, oleksandr@gridslot.test, maria@gridslot.test (у всіх пароль `password`) і ще 14 випадкових гонщиків (усього 17 користувачів); 4 категорії; 19 заїздів (15 published, з них 3 минулі; 2 archived; 2 draft); 55 активних заявок (50 допущені, 5 на розгляді) і 5 скасованих (з них 2 відхилені адміністратором: Олександр на «Парний дрифт», ще один гонщик на «Нічний ралі-спринт»). «Дрифт-тренування для новачків» заповнений повністю (4 з 4). «Ралі-спринт «Кар'єр»»: 20 місць і 15 активних заявок (контрольний приклад етапу 8). У Марії: активна заявка на повний дрифт, скасована на «Вечірній спринт», на «Кар'єр» заявки немає. Олександр має всі три стани допуску: дрифт допущено, «Кар'єр» на розгляді, «Парний дрифт» відхилено з причиною. На минулий і архівний заїзди всі активні заявки допущені. Id заїздів після `migrate:fresh --seed` сталі: 4 повний дрифт, 7 «Кар'єр», 13 минулий, 14 архівний, 15–16 чернетки, 17 «Літній ралі-спринт» (−120 днів, published, 8 учасників, перемагає Марія), 18 «Літній командний ендуранс» (−75 днів, published, 7 учасників, один не фінішував), 19 «Картинг-кубок 2025» (−400 днів, archived, 6 учасників, перемагає Олександр). Нові заїзди додавати лише в кінець масиву `ItemSeeder`. `ResultSeeder` (після `ApplicationSeeder`): 27 результатів для заїздів 13, 14 (дрифт, без часу кола), 17, 18, 19; сезони 2026 і 2025. Олександр і Марія мають результати в трьох категоріях. Профілі гонщиків (етап 15): Олександр #27, Київ, вік показує (1998-05-14); Марія #7, Львів, вік приховує (2001-09-03); ще 6 випадкових гонщиків з номерами 11, 33, 44, 55, 1, 88. Лідер сезону 2026 (id 10) має номер 1 і публічну сторінку. Гонщик #33 (id 5) приховав сторінку, тому в рейтингу він без посилання. Імена випадкових гонщиків Faker міняє при кожному `migrate:fresh --seed`, тому орієнтуватися треба на id і номери. Решта випадкових без профілю. Адмін має id 1, Олександр 2, Марія 3. Фото з `database/seeders/images` копіюються на диск public у папку `items`, `storage:link` зроблено.

## Прийняті рішення

- Сторінка архівного заїзду відкрита для всіх, але без кнопки заявки. Чернетка для всіх, крім адміна, повертає 404.
- Видалити можна лише заїзд, на який немає жодної заявки (навіть скасованої). Інакше його можна тільки перевести в archived. На архівні заїзди нові заявки заборонені.
- Сторінки адмінки: `/admin` (навігація і короткі цифри), `/admin/items` (таблиця і CRUD-кнопки), `/admin/items/create`, `/admin/items/{item}/edit`, `/admin/items/{item}` (інформація про заїзд і таблиця заявок на нього: ім'я користувача, дата, статус), `/admin/stats`. Кабінет: `/cabinet`.
- Етап 5. Новий заїзд завжди створюється як draft. Статус змінюють окремі кнопки «Опублікувати» (з draft або archived) і «В архів» (з published), маршрути `PATCH admin/items/{item}/publish` і `/archive`. У формі редагування статусу немає.
- Етап 5. Кнопка «Видалити» є в кожного заїзду, а заборону для заїзду із заявками перевіряє `Admin\ItemController@destroy` і повертає flash `error`. Разом із заїздом видаляється його фото з диска public. Підтвердження робить `resources/js/app.js` для будь-якої форми з атрибутом `data-confirm`.
- Етап 5. Адмін-маршрути мають імена `admin.*` і в шаблонах адмінки використовується `route()`. Спільні компоненти: `x-admin.nav`, `x-admin.item-actions`, `x-status-badge` (підписи статусів заїздів і заявок).
- Етап 6. `UpdateItemRequest` наслідує `StoreItemRequest` і змінює два правила: незмінену дату старту (рядок у форматі `Y-m-d\TH:i` збігається з поточним) можна зберегти без `after:now`; для місткості є closure-правило «не менше активних заявок». Українські тексти помилок стоять у `messages()` самого Form Request, файлів `lang/` немає. Нові форми (реєстрація, вхід) теж мають мати власні `messages()`.
- Етап 6. Фото: `mimetypes:image/jpeg,image/png,image/webp` (тип за вмістом файлу) і `max:2048`; зберігається через `store('items', 'public')`, при заміні і видаленні заїзду старий файл видаляється. У шаблонах адреса фото береться з атрибута `Item::image_url` (`Storage::disk('public')->url()`). Окремої кнопки «прибрати фото» немає. Попередній перегляд вибраного файлу робить `resources/js/app.js`.
- Етап 7. `Auth\RegisterController` і `Auth\LoginController` з `RegisterRequest` / `LoginRequest` (власні `messages()`). Реєстрація передає в `User::create` лише name, email і `Hash::make(password)`, тому `role` з запиту ігнорується. Після входу `redirect()->intended()`: адмін за замовчуванням іде на `/admin`, решта в `/cabinet`; після реєстрації в `/cabinet`. Є «Запам'ятати мене».
- Етап 7. Middleware `EnsureUserIsAdmin` (alias `admin`) робить `abort(403, 'текст')`, а `errors/403.blade.php` показує цей текст. Для чужих заявок на етапі 9 так само `abort(403, '...')`. `/login` і `/register` у групі `guest`, `/logout` під `auth`, адмінка під `auth` + `admin`. `created_by` = `$request->user()->id`.
- Етап 8. `ApplicationController@store` (POST `/items/{item}/apply`, ім'я `applications.store`): усі перевірки і запис у `DB::transaction` після `lockForUpdate` на рядку заїзду; кожна гілка повертає пару [тип flash, текст]. Повторне подання активує стару заявку. `cancel` (PATCH `/applications/{application}/cancel`, ім'я `applications.cancel`): лише власна заявка (`$application->user()->is($user)`, інакше 403), лише активна, лише на опублікований заїзд (заявки на архівний заморожені) і лише до старту. Обидва маршрути в групі `auth` разом із `/logout`.
- Етап 8. На детальній сторінці кнопку «Подати заявку» бачить і гість: middleware auth відправляє його на вхід, а після входу `intended` повертає на сторінку заїзду. Якщо є активна заявка, замість подання показується «Скасувати заявку» (з `data-confirm`). `created_at` заявки при повторній активації не змінюється.
- Етап 9. `CabinetController@index` (GET `/cabinet`, ім'я `cabinet`, група `auth`) бере заявки через `$user->applications()->with('item.category')->latest()`, тому чужих там бути не може. Кнопка «Скасувати» лише для активної заявки на заїзд, що ще не почався; сама дія йде через `applications.cancel` з перевіркою власника (403). «Дата подання» = `created_at`.
- Етап 10. `ItemController@index`: параметри з адреси проходять через `Validator::make(...)->valid()` (неправильні, наприклад зіпсована дата, ігноруються), фільтри додаються через `when()`: `q` (LIKE по title), `category` (`whereRelation('category', 'slug', ...)`), `date_from` / `date_to` (`whereDate`, включно). `paginate(9)->withQueryString()`, посилання сторінок малює власний шаблон `partials/pagination` (`$items->links('partials.pagination')`). У MySQL пошук не залежить від регістру; у sqlite (тести етапу 12) LIKE ігнорує регістр лише для латиниці, тож у тестах шукати тим самим регістром, що в назві.
- Пізніше в каталозі в кінці списку категорій (після неактивного роздільника) додано пункт «Завершені заїзди»: `category=finished` (константа `ItemController::FINISHED`). Це не запис у `categories`, а умова `ends_at < now()`; заїзди показуються від найсвіжішого. Архівні туди не потрапляють, бо каталог показує лише опубліковані. `x-item-card` для заїзду, що закінчився, замість вільних місць показує кількість учасників і «Завершено».
- Етап 11. `Admin\StatsController` (GET `/admin/stats`, ім'я `admin.stats`): картки «усього заїздів», «опубліковано», «зареєстрованих користувачів» (лише role = user), «активних заявок»; топ-5 = `withActiveCount()->whereHas('activeApplications')->orderByDesc('active_count')->take(5)`, у таблиці смужка заповненості з підписаним відсотком. Перегляд заявок на конкретний заїзд зроблено ще на етапі 5 (`/admin/items/{item}`), зі статистики туди веде назва заїзду.
- Етап 12. Фабрики `CategoryFactory`, `ItemFactory` (стани `draft`, `archived`, `past`), `ApplicationFactory` (`cancelled`), у `UserFactory` стан `admin()`; моделі Category, Item, Application мають `HasFactory`. Тести: `PublicPagesTest`, `AuthTest`, `ApplicationTest`, `AdminItemTest`, `CabinetAndStatsTest`, усі з `RefreshDatabase`. Стандартні ExampleTest і `welcome.blade.php` видалено. `.env.example` налаштовано під MySQL (`gridslot`, root без пароля) і локаль uk. README українською. Після дії з flash-повідомленням текст flash видно на наступній сторінці, тож у тестах каталогу перевіряти `assertViewHas('items', ...)`, а не `assertDontSee`.
- Після етапу 12 кабінет доопрацьовано: `users.avatar_path` (міграція 2026_12_04), `ProfileController` (`/cabinet/profile`, `PUT /cabinet/profile`, `DELETE /cabinet/avatar`, `PUT /cabinet/password`), `UpdateProfileRequest` (email унікальний, крім власного), `UpdatePasswordRequest` (правило `current_password`). `avatar_path` не в Fillable, присвоювати напряму. Компонент `x-avatar` (фото або ініціали з `User::initials`), аватарка є в меню. Кабінет ділить заявки через `partition()` на майбутні (активні, старт попереду) та історію; для скасованої заявки на відкритий заїзд з місцями є «Подати знову». Попередній перегляд фото в `app.js` спільний: поле файлу з `data-preview="id-тегу-img"`. `UserSeeder` чистить папку `avatars`.
- Після входу Laravel видає новий CSRF-токен (`session()->regenerate()`), тому в curl-перевірках токен треба брати знову після входу чи реєстрації. У curl не ставити `-X POST` разом із `-L`: тоді й редирект піде POST-ом і flash загубиться, досить `--data`.
- Заявку на заїзд в архіві скасувати не можна (заявки заморожені): `ApplicationController@cancel` перевіряє `status === 'published'`, у кабінеті така заявка йде в історію.
- Етап 13 (допуск учасників). Міграція 2026_12_04_000002: `applications.admission` enum(pending, admitted, rejected) default pending, `admission_note` string(255) nullable, `admission_decided_at` timestamp nullable. `status` і його логіка не змінилися: pending і admitted займають місце, тому контрольний приклад 20/15 і сценарії розділу 7 працюють як раніше. Поля допуску не у Fillable, присвоюються напряму; у моделі `$attributes` admission = pending, методи `isPending/isAdmitted/isRejected`.
- Етап 13. `Admin\ApplicationController`: `admit` (лише pending) і `reject` (pending або admitted, ставить rejected + cancelled, причина з `RejectApplicationRequest`: nullable, max:255). Спільні умови в `decisionError()`: заявка active, заїзд published (архів заморожений), старт попереду. Маршрути `PATCH admin/applications/{application}/admit|reject` (`admin.applications.admit|reject`). `ApplicationController@store` блокує повторну заявку після відхилення («Адміністратор відхилив вашу заявку на цей заїзд»), повторна активація скидає допуск у pending.
- Етап 13. `/admin/items/{item}`: підсумок «на розгляді / допущено / відхилено» (перші два лише серед активних), колонка «Допуск», кнопки «Допустити» і «Відхилити» з полем причини і `data-confirm`, помилка причини один раз над таблицею. Біля гонщика `finished_races_count` (withCount: заявка active + admitted, `item.ends_at` минув). `/admin`: картка «Заявок на розгляді» (лише published і upcoming) і список таких заїздів із посиланнями. Кабінет і сторінка заїзду показують допуск; для відхиленої причина і без кнопки подання. `x-status-badge` знає pending/admitted/rejected. Фабрика: стани `admitted()`, `rejected($reason)`. Тести: `AdmissionTest` (9).
- Після етапу 13: профіль гонщика для адміна `/admin/users/{user}` (`Admin\UserController@show`, ім'я `admin.users.show`, група auth + admin). Лічильники в `User::scopeWithRacingStats` (withCount: `applications_count`, `finished_races_count`, `upcoming_count`, `self_cancelled_count`, `rejected_count`), той самий scope підтягує гонщиків у `Admin\ItemController@show`. Компонент `x-admin.user-card`: ім'я-посилання на профіль і прихована картка з даними, яку `app.js` показує при наведенні або фокусі (`position: fixed`, щоб не обрізала таблиця з прокручуванням; ховається при прокручуванні та Escape). Компонент `x-admission` (бейдж допуску, причина, дата з `with-date`) спільний для адмінки, профілю і кабінету. Тести: `RacerProfileTest` (3).
- Етап 14. Модель `Result`: константа `POINTS` (25, 18, 15, 12, 10, 8, 6, 4, 2, 1), атрибути `points` (не в базі, рахується з місця) і `best_lap` («1:23.456»), статичні `formatLap()` і `lapToMs()`. `Item`: `results()`, `admittedApplications()` (active + admitted), `acceptsResults()` (ends_at минув і status published або archived). `User::results()`.
- Етап 14. `Admin\ResultController` (`GET/PUT admin/items/{item}/results`, `admin.items.results.edit|update`): незавершений заїзд перенаправляє на `/admin/items/{item}` з flash error (перевірка в контролері). Збереження в `DB::transaction`: старі результати заїзду видаляються, нові записуються, бо `unique(item_id, position)` не дає міняти місця по одному рядку. `SaveResultsRequest`: у `prepareForValidation` відкидає ключі `results[id]` недопущених; `position` nullable integer `between:1,кількість учасників` `distinct`; `best_lap` regex `^\d{1,2}:[0-5]\d\.\d{3}$`; метод `results()` дає рядок на кожного допущеного (порожнє місце = не фінішував, час у мс). Кнопка «Результати» в `x-admin.item-actions` лише при `acceptsResults()`.
- Етап 14. `App\Support\Leaderboard`: `seasons()` (роки з результатами, новіші першими), `standings($category, $season)` (рахунок у PHP через колекції; порядок: очки, перемоги, подіуми, ім'я), `lapRecords()` (найшвидше коло кожного заїзду). Сезон фільтрується `whereBetween` по датах року, без `YEAR()` (немає в sqlite). `LeaderboardController` (`/leaderboard`, ім'я `leaderboard`): параметри `category` (slug) і `season` (рік або `all`) через `Validator::valid()`, за замовчуванням останній сезон із результатами. Пункт меню «Рейтинг».
- Етап 14. Публічно email гонщиків не показується. `x-results-table` (сторінка завершеного заїзду: місце, x-avatar, коло, очки, найшвидше коло фіолетове, «не фінішував» у кінці). `x-racer-results` (результати одного гонщика з сумою; `item-route` задає, куди веде назва) у кабінеті («Мої результати») і на `/admin/users/{user}`. Головна: «Лідери сезону» (топ-3 останнього сезону). Фабрика `ResultFactory` (перше місце в минулому заїзді). Тести: `ResultTest` (8).
- Етап 15. Поля профілю гонщика в Fillable (role і avatar_path ні), касти birth_date date, show_age і profile_public boolean, у `$attributes` show_age=false, profile_public=true. `User`: атрибути `age` (`birth_date?->age`) і `member_since` («грудня 2026», місяць у родовому через `getTranslatedMonthName('D MMMM')`), `hasPublicPage()` (не адмін і profile_public), `racerPageVisibleTo($viewer)` (адмін-сторінки немає; приховану бачать власник і адмін). UserFactory нові поля не заповнює.
- Етап 15. Налаштування: окрема форма «Профіль гонщика» на `/cabinet/profile`, `PUT /cabinet/racer` (`profile.racer`, `ProfileController@updateRacer`), `UpdateRacerProfileRequest` (у `prepareForValidation` відсутні галочки стають false через `boolean()`; номер `between:1,999` + unique з ignore власного; city і vehicle max:100; bio max:500; birth_date `before:today`, `after_or_equal:1920-01-01`; адміну 403 з українським текстом через `failedAuthorization`). Для адміна блоку немає.
- Етап 15. `RacerController@show` (`/racers/{user}`, `racers.show`, публічний, whereNumber): `abort_unless(racerPageVisibleTo, 404)`. Статистика через `Leaderboard::summarize()` (спільний з рейтингом) за поточний календарний рік і весь час, найкраще місце, улюблена категорія (найбільше результатів, при рівності за назвою). Історія через `x-racer-results`. `App\Support\Achievements::for($results)`: 7 досягнень масивом [назва, підказка, умова], «Рекорд кола» порівнює час гонщика з MIN(best_lap_ms) його заїздів. Email і дата народження публічно не виводяться, вік лише при show_age, bio через `{{ }}` з `whitespace-pre-line`.
- Етап 15. `x-racer-name` (ім'я + #номер, посилання лише якщо `hasPublicPage()`) у рейтингу, рекордах кіл, `x-results-table`, «Лідерах сезону». Адмінка: `x-admin.user-card` і `/admin/users/{user}` показують номер, вік з датою народження, місто, авто, посилання на сторінку гонщика (і чи прихована); у таблиці заявок `/admin/items/{item}` під іменем номер і вік. Кабінет: кнопка «Моя сторінка гонщика». Тести: `RacerPageTest` (10).
- Після етапу 15: номер 1 лише для лідера рейтингу. `Leaderboard::leader()` = перший у `standings(null, останній сезон)`. `UpdateRacerProfileRequest`: closure-правило не дає обрати 1 тому, хто не лідер; колишній власник номера 1 може зберігати профіль з ним, поки новий лідер його не забере; `leaderTakesNumberOne()` (рахується раз за запит) вимикає для лідера правило unique. `ProfileController@updateRacer` у `DB::transaction` знімає номер 1 у попереднього власника і зберігає профіль лідера. У налаштуваннях підказка біля поля номера називає поточного лідера.

## Що залишилося (строго по порядку)

- Етап 5. `Admin\ItemController` (resource): таблиця всіх заїздів, створення, перегляд, редагування з поточними значеннями, видалення з підтвердженням (confirm у JS) за правилом вище, публікація і архівування, flash-повідомлення про успіх або помилку. `created_by` = поточний користувач (до етапу 7 тимчасово адмін із бази).
- Етап 6. `StoreItemRequest` і `UpdateItemRequest`. Назва обов'язкова, 5–150 символів; опис обов'язковий, 20–5000; категорія обов'язкова і має існувати; дата початку в майбутньому для нового заїзду; завершення пізніше початку; місць ціле число від 1 до 10000; зображення jpeg/png/webp до 2 МБ (MIME перевіряється на сервері). При редагуванні можна зберегти незмінені дати минулого заїзду, але місткість не може бути меншою за кількість активних заявок. Повідомлення про помилки українською під полями, `old()` зберігає введене. Фото через Storage (диск public, папка items), при заміні старий файл видаляється. Фото видно в каталозі і на детальній сторінці.
- Етап 7. Власні реєстрація, вхід і вихід (Hash, `Auth::attempt`, regenerate сесії), маршрут входу з ім'ям `login`. Роль нового користувача завжди user, через форму її не змінити. Middleware `admin` (alias у `bootstrap/app.php`): не адмін отримує 403. Гостей `auth` перенаправляє на вхід. Усі адмін-маршрути в групі `auth` + `admin`.
- Етап 8. `ApplicationController`: подання і скасування. Перевірки: користувач увійшов, заїзд published, старт ще не настав, є вільні місця, немає активної заявки. Перевірку місць і запис робити в `DB::transaction` з `lockForUpdate` на рядку заїзду. Повторне подання після скасування активує стару заявку (без нового запису). Скасування звільняє місце. Якщо в користувача є активна заявка, на детальній сторінці замість кнопки подання показувати «Скасувати заявку». Контрольний приклад: 20 місць і 15 активних заявок дають 5 вільних, після подання 4.
- Етап 9. `CabinetController`, `/cabinet`: ім'я, email, таблиця власних заявок через Eloquent-зв'язки (назва заїзду з посиланням, дата подання, статус, кнопка скасування активної), повідомлення, якщо заявок немає. Чужі заявки недоступні (перевірка на сервері).
- Етап 10. Каталог: пошук за назвою, фільтр за категорією, діапазон дат старту, усе працює одночасно; `paginate(9)->withQueryString()`; кнопка скидання; повідомлення «нічого не знайдено».
- Етап 11. `/admin/stats`: усього заїздів, опублікованих, зареєстрованих користувачів, активних заявок; топ-5 заїздів за кількістю активних заявок; інформаційні картки і таблиця. Перегляд заявок на конкретний заїзд.
- Етап 12. Feature-тести основних сценаріїв: сторінки відкриваються, у каталозі лише опубліковані, пошук, реєстрація дає role=user, вхід, подання заявки, дублікат не створюється, скасування і повторна активація, ліміт місць блокує, звичайний користувач отримує 403 в адмінці, неіснуючий заїзд дає 404, CRUD і заборона видалення заїзду із заявками, валідація, завантаження фото через `Storage::fake`. Тести на окремій базі (sqlite у пам'яті через phpunit.xml). README українською з інструкцією встановлення, запуску і даними для входу. `npm run build`. Перевірка адаптивності.
- Етап 13 (додатковий, поза завданням). Допуск учасників: адміністратор допускає або відхиляє заявки (з причиною), відхилена звільняє місце і не подається знову, повторна після власного скасування знову на розгляді. Рішення лише для активних заявок на опублікований заїзд до старту. Стан допуску в кабінеті, на сторінці заїзду і в адмінці, картка «Заявок на розгляді» на `/admin`, `AdmissionTest`.
- Етап 14 (додатковий). Результати заїздів (адмін вносить після завершення, лише допущеним) і рейтинг `/leaderboard` з очками Формули-1, фільтрами категорії й сезону, рекордами кіл; «Лідери сезону» на головній, «Мої результати» в кабінеті, `ResultTest`.
- Етап 15 (додатковий). Публічна сторінка гонщика `/racers/{user}`: нові поля users (racing_number, city, vehicle, bio, birth_date, show_age, profile_public), блок «Профіль гонщика» в налаштуваннях, статистика й досягнення (`app/Support/Achievements.php`), посилання з рейтингу, результатів і «Лідерів сезону», вік і номер в адмінці, `RacerPageTest`.

## Правила роботи

- Права перевіряються на сервері (middleware, перевірки в контролерах). Сховати кнопку замало.
- Код простий і читабельний. Короткі коментарі українською там, де логіка неочевидна. Усі тексти інтерфейсу українською.
- Один етап за раз. В кінці етапу: запустити міграції, сідери і тести, якщо треба; коротко (2–4 речення) написати, що зроблено і які файли головні, щоб студент міг пояснити це на захисті; дати короткий список найголовнішого для ручної перевірки в браузері (3–5 пунктів, без дрібниць); зробити коміт з повідомленням українською «Етап N: ...». Потім зупинитися і чекати, поки користувач напише «далі».
- Після кожного етапу оновлювати тут розділи «Стан» і «Прийняті рішення».
- Без скриншотів і без тимчасових тестів (автотести пишуться тільки на етапі 12). Наприкінці етапу одна коротка перевірка головного сценарію curl-ом на запущеному сервері. Кирилицю в curl передавати з UTF-8 файлів (`--data-urlencode name@C:/...`, `-F "name=<C:/..."`), шляхи писати у вигляді C:/...
- Скриншоти для пояснювальної записки і презентації користувач робить сам. Перелік потрібних скриншотів дати один раз, у самому кінці, коли все буде готово.
- Писати простою людською мовою, без канцеляриту і штампів.
