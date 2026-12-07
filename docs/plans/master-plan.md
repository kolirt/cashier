# План: нова мастер-система «Panda Cashier» (cashier-new)

## Goal

Побудувати з нуля мультибрендову мастер-систему для бізнесу доставки їжі: створення магазинів «на льоту», повний менеджмент каталогу й контенту, промо-рушій (акції/знижки/промокоди/сертифікати/мультибонусні системи), storefront API під доменом кожного магазину, кол-центр, інтеграції Frontpad / Checkbox / Glovo (з абстракцією під інші агрегатори) / Wayforpay / TurboSMS. Система замінює стару `cashier`; перепідключення трьох існуючих сайтів — окремі наступні проєкти.

Критерії успіху:
- [ ] Через адмінку створюється магазин і повністю налаштовується (регіони, гео, кухні, зони, доставка, оплата, каталог, промо, контент) без участі розробника
- [ ] `api.{домен-магазину}` віддає каталог/контент/конфіг і приймає checkout — магазин визначається за Host
- [ ] Промо-рушій відтворює всі старі механіки (N+1, happy hours за розкладом, ручні знижки оператора) + промокоди, сертифікати, мультибонусні системи
- [ ] Замовлення проходить повний цикл: checkout → (оплата Wayforpay) → Frontpad → callback статусу → фіскалізація Checkbox (глобальні каси + умови) → SMS/email з чеком → сторінка чека на домені магазину
- [ ] Замовлення Glovo (вебхук) трансформується по кодах у внутрішнє замовлення і проходить той самий цикл
- [ ] Вхідний дзвінок (вебхук АТС) → картка клієнта в оператора через Reverb → оформлення замовлення з панелі кол-центру
- [ ] Доступи CRM-користувачів працюють у розрізі і функціоналу, і магазинів/регіонів
- [ ] Довідники мігровано зі старих БД у НОВІ структури (без копіювання старих схем)
- [ ] План збережено в репозиторії як документ

## Довідка: шляхи всіх проєктів (для звернень на етапі виконання)

| Проєкт | Шлях | Роль |
|---|---|---|
| Новий проєкт | `/var/www/kolirt/panda/cashier-new` | ціль (backend/ + app/) |
| Стара мастер-система | `/var/www/kolirt/panda/cashier` | еталон поведінки інтеграцій |
| Сайт Origami (+ старий crm/admin фронт мастера) | `/var/www/kolirt/panda/origami` | кол-центр, знижки, адмінка |
| Сайт Panda Sushi | `/var/www/kolirt/panda/panda-sushi` | каталог для міграції, знижки |
| Сайт Sushishtat | `/var/www/kolirt/panda/sushishtat` | каталог для міграції |
| Розпочата нова система (бек) | `/var/www/kolirt/panda/cashier-back` | еталон схеми БД |
| Розпочата нова система (фронт) | `/var/www/kolirt/panda/cashier-front` | не використовується (застарілий каркас) |
| Еталон бекенд-архітектури | `/var/www/limope/arcbase/arcbase.back` | 4-шаровий DDD |
| Еталон фронт-архітектури | `/var/www/limope/arcbase/arcbase.mono/apps/app` | FSD-конвенції |
| Донор pages + файлів | `/var/www/kolirt/swipex/medis.backend` | контент-сторінки, Cloudflare-фото |

## Context

### Рішення інтерв'ю

1. Повна заміна старої `cashier`; сайти перемикаються в окремих наступних проєктах (стара живе до їх міграції)
2. Міграція даних — лише довідники. **Важливо: це НЕ копіювання структур старих БД** — нові структури проєктуються з нуля (за потреби — інакші), а команди міграції трансформують старі дані в нові структури
3. Бекенд — буквально за arcbase.back: повний 4-шаровий DDD (шари `01-Shared/02-Domain/03-Application/04-Infrastructure`, включно з Domain-шаром)
4. Тенант storefront API — за доменом: сайт `origami.lviv.ua` шле запити на `api.origami.lviv.ua`, мастер резолвить магазин по Host. Піддомени направляються на сервер мастера на рівні Cloudflare (proxy + TLS там)
5. Конфігурація магазину = дерево сутностей-нащадків (Region/Kitchen/Zone/PaymentMethod створюються під кожен магазин)
6. Доступи CRM-користувачів — у розрізі **і функціоналу, і магазинів/регіонів**: наприклад, адміну можна дати доступ до товарів магазину, але не до кухонь і зон
7. Кол-центр у v1, із софтфоном. Це **розділ адмінки, який головний адмін видає користувачам**: оператор кол-центру має доступ лише до інтерфейсу кол-центру (прийом замовлень по брендах + обробка дзвінків)
8. Wayforpay у v1: мастер формує payload платежу (фронт лише редіректить на платіжку), вебхуки статусу приходять на `api.{shop}` і відмічають оплату в замовленні
9. Клієнтські акаунти у v1. Способи авторизації **налаштовуються під кожен магазин**: телефон+OTP (SMS — дорого), email+пароль, Google OAuth
10. Промо-рушій у v1 повний: акції/знижки (всі старі механіки), промокоди, **сертифікати**, **мультибонусні системи** (кілька програм лояльності з окремими рахунками клієнта)
11. Контент у v1 повний: каталог + промо + сторінки (механізм pages з medis)
12. Мультимовність контенту у v1 (мови задаються per-магазин)
13. Агрегатори доставки: Glovo v1 — лише прийом замовлень; архітектура має передбачати підключення інших агрегаторів (наприклад Bolt Food)
14. Фото — механізм із medis, віддача через Cloudflare
15. Стек підтверджено: MySQL 8, Redis, pm2, nginx, Laravel Octane (RoadRunner)

### Структура проєкту

Корінь `/var/www/kolirt/panda/cashier-new`:
- `backend/` — PHP 8.4 + Laravel 12, Octane (RoadRunner), Horizon, Reverb, Sanctum (SPA-сесії)
- `app/` — Vue 3 + Vite + TS, адмінка (включно з розділом кол-центру)

### Еталони (обов'язкове читання перед реалізацією)

**Бекенд:** `/var/www/limope/arcbase/arcbase.back/CLAUDE.md` — шари `01-Shared/02-Domain/03-Application/04-Infrastructure` (кастомний PSR-4 + `useAppPath()`), потік `Route → Controller → FormRequest → UseCase → Repository/Context → DtoResponse → api()->render()`, binary ULID (`{Entity}Id extends Ulid`), Eloquent-моделі окремо від Domain Entities (`toEntity()`), Criteria-патерн, `TransactionInterface` (події після коміту), централізовані винятки в `bootstrap/app.php`, тонкі middleware, генератори `make:use-case`/`make:domain-entity`, Pest 4-suite, Pint.

**Фронт:** `/var/www/limope/arcbase/arcbase.mono/apps/app/CLAUDE.md` + per-layer `CONVENTIONS.md` — FSD `01-app…07-shared`, стори без Pinia (module-reactive + окремі експортовані мутатори), TanStack Query + `@lukemorales/query-key-factory` (суфікси `Query`/`Action`/`Store`), `@kolirt/vue-validation-kit`, `@kolirt/vue-modal`, reka-ui + Tailwind 4 + CVA, http-request wrapper (HTTP тільки в `06-entities/*/api/`), роутинг через `page()`/`group()`, enum `RouteNames`/`Layouts`, middleware-файли. Відтворити хаб CLAUDE.md + CONVENTIONS.md у новому проєкті. Під час будь-якої Vue-роботи — спершу invoke скіл `vue-work`. Для будь-якої UI/фронт-роботи (компоненти, сторінки, лейаути, дизайн) — обов'язково використовувати скіли `frontend-design:frontend-design` і `ui-ux-pro-max:ui-ux-pro-max`. Усі інтерфейси адмінки — УКРАЇНСЬКОЮ мовою (вимога користувача, 2026-07-02): тексти компонентів, повідомлення валідації (бекенд — APP_LOCALE=uk), тости, модалки.

**Схема даних (відправна точка, не догма):** міграції `/var/www/kolirt/panda/cashier-back/database/migrations/` (28 шт.) + Blueprint-макроси з `cashier-back/app/Modules/Core/Providers/BlueprintServiceProvider.php` (`frontpad()`, `glovo()`, `cents()`, `coordinates()`, `isActive()`, `sortOrder()`) — переносяться в arcbase-стилі (binary ULID), з виправленнями, виявленими розвідкою (див. «Промо-рушій» і «Фіскалізація» нижче).

**Поведінка старої системи:** `/var/www/kolirt/panda/cashier`:
- `app/Modules/Api/Services/Order/StoreService.php` — прийом замовлень
- `app/Modules/Api/Listeners/SendToFrontpadListener.php` + `app/Console/Commands/SendOrdersToFrontpadCommand.php` — Frontpad + ретраї
- `app/Modules/Api/Listeners/CreateReceiptListener.php`, `SendOrdersToCasheris.php`, `CloseShifts.php`, `OpenCashierShiftJob.php`, `DepositToShifJob.php` — Checkbox: підписання, зміни, інкасація
- `app/Modules/Api/Services/GlovoOrder/GlovoOrderService.php` + `Controllers/CallbackController.php` — Glovo
- `app/Modules/Api/Services/Receipt/ReceiptService.php` — sell/return чеки
- `app/Helpers/Privat24/Privat24.php` + `CashierController@balances/@transactions` — виписки Приват24 per каса

**Кол-центр:** `/var/www/kolirt/panda/origami/backend/app/Modules/Crm/*` (`CallbackController@softphone`, `CallStartEvent`, `CartController@prepareCart` — розрахунок знижок) — контракт АТС і механіки відтворюються звідти.

**Pages:** `/var/www/kolirt/swipex/medis.backend` — `app/Modules/Core/Models/{Page,PageAddition,File}.php`, `app/Modules/Core/Helpers/Page/PageAdditionStructure.php`, `app/Modules/Core/Enums/Page/*`, `app/Modules/Crm/Services/PageService.php`, `app/Modules/Crm/Http/Controllers/Resources/PageController.php`, `database/seeders/PageSeeder.php`. Сторінка + блоки (`page_additions`) з JSON-схемою полів (`label/type/rules/cast`), динамічна генерація Laravel-валідації, фронт рендерить форму по `type`.

**Фото:** з medis — поліморфна таблиця `files` (PK uuid), завантаження через `kolirt/laravel-master-model` (авто-обробка `UploadedFile` при `save()`), роздача `GET /file/{uuid}.{ext}` (`FileController`), ресайз/варіанти через Cloudflare `/cdn-cgi/image/{options}`.

### Промо-рушій: каталог механік (з розвідки старого коду)

Розрахункова модель старої CRM (`origami/backend/app/Modules/Crm/Controllers/CartController.php@prepareCart`): рахуються **паралельні кандидати знижки, перемагає МАКСИМАЛЬНИЙ** (не стекаються); ручна знижка оператора вимикає автоматику. Механіки, які нова система має покривати конфігурацією (не кодом під бренд):

1. **«Кожен N-й товар зі знижкою X%»** — по категоріях або по всьому кошику; сортування за ціною спадно; приклади: Origami 3+1 (БД-таблиця `shares`), Panda 3+1 і «-50% на другу страву» (хардкод), Uzetut 4+1 (весь кошик)
2. **Комбінування кількох акцій в один конкуруючий кандидат** — Yakuza: «3+1 піца» + «5+1 роли» складаються в одну суму, що конкурує з іншими кандидатами
3. **Happy hours: % на категорії за розкладом** — Origami «-75% на кожну третю страву, щодня 10:00–22:00» (`Helpers/Cart/CartDiscountOrigami.php`, налаштування `discounts25.{день_тижня}.{schedule[], category_ids[], discount_percent_value}`)
4. **Ручні знижки оператора** — `personal_sale` (% персональна), `sale` (%), `sale_amount` (фіксована сума) — з фіксацією причини/автора
5. **Фіксована акційна ціна SKU у вікні дат** — `discounts` у cashier-back (`price` cents, `start_at`/`end_at`, `quantity`)
6. **Промокоди** — за дизайном cashier-back (`promocodes`): типи FreeDelivery/OrderDiscount/ProductDiscount/CategoryDiscount, percent/amount, `is_for_all_related`, `can_used_with_promotions` (стекування з акціями), `is_used_once`, `is_personal` (M2M clients), `used`/`limit`, `started_at`/`expired_at`. Додати: мінімальна сума замовлення, стеля знижки, «лише перше замовлення»
7. **Сертифікати** — нова сутність (у старих системах не існували): код, номінал, баланс, термін дії, погашення на checkout, випуск з адмінки
8. **Мультибонусні системи** — за дизайном cashier-back: `balance_types` (кілька програм лояльності per регіон: `name`, `code`, `order_reward_percent`, `withdraw_rate`, `is_active`), `Client hasMany Balance` (окремий рахунок під кожен тип), `transactions` (ledger зі знімком балансу). Рушій нарахування/списання проєктується (в cashier-back його немає): v1 — % від суми замовлення + ручне нарахування; схема закладає майбутні тригери (реєстрація, відгук, реферал, конкретний товар — TODO-коментарі в міграції cashier-back); списання при checkout (поля на orders)

Виправлення дизайну cashier-back (виявлені розвідкою): злити дубльовані `shares` і `promotions` в одну сутність Promotion з типізованим `schedule` (дні тижня + інтервали); вирівняти рівень прив'язки (акції — Region, як каталог); додати трасування знижок на позиціях замовлення (`order_products` → джерело знижки); транзакції бонусів — з типом і посиланням на джерело (не лише вільний `note`); дата народження клієнта (під майбутню механіку «-15% на день народження», зараз існує лише в маркетингу).

### Фіскалізація: модель (з розвідки старого коду, підтверджена гіпотеза власника)

- **Каси — ГЛОБАЛЬНІ сутності** (не належать магазину): `login/password/license_key` Checkbox, `is_production` (prod/dev API Checkbox), `enable_cash`, `enable_email/sms_notification`, `proxy`, `privat24_token` (encrypted). Одна каса підписує чеки різних магазинів. Прив'язка до магазину — лише довідкова (nullable)
- **Умови фіскалізації** — матриця «магазин × спосіб оплати × frontpad-статус (+ `only_if_need_client`) → каса». У старій системі немає unique-констрейнта і матчинг `first()` без orderBy — у новій додати унікальність `(shop, payment_type, frontpad_status)`
- **Життєвий цикл**: чек створюється по callback Frontpad при збігу умови (без умови — не фіскалізується); підписання джобами (кожні 5 хв, черга `checkbox`); ліниве відкриття зміни за потребою + депозит готівки при `enable_cash`; щоденне закриття всіх змін з інкасацією за розкладом (часове вікно — налаштування каси, не хардкод; дубль крону зі старої системи не переносимо); повернення (RETURN-чек)
- **Нотифікації чека**: креденшели SMTP/SMS — на магазині; enable-прапорці — AND (каса && магазин); email-шаблон — шаблонізація per магазин (замість PHP-класів per бренд у старій)
- **Сторінка чека** — на домені магазину, налаштовується під магазин (брендування/шлях), замість 5 захардкоджених URL
- **Тестовий режим** (переноситься як фіча): `is_production` на касі (dev API Checkbox) + тестові телефони як налаштування системи/магазину (замовлення з них пропускають фіскалізацію — для QA на проді)
- **Приват24**: перегляд виписок/балансів по касах в адмінці (токен на касі)

### Секрети й налаштування інтеграцій

Всі секрети зі старої системи **переносяться в нову** — у БД (encrypted casts) або системний конфіг, ніколи в код:
- **Frontpad-токен — один на систему** (глобальне налаштування)
- Checkbox — на касах; Wayforpay — на магазині/методі оплати; TurboSMS і SMTP — на магазині; Google Geocoding (якщо знадобиться) — системне налаштування

### Легасі-виправлення (принципи нового коду)

- Жодних захардкоджених id сутностей (magic `store_id`) — все через конфігурацію сутностей
- GPS-полігони — тільки в БД (`zones.paths`); полігони, захардкоджені в PHP старих проєктів (`cashier/app/Helpers/Kitchens/YakuzaKitchen.php`, `panda-sushi/app/Jobs/NewOrderJob.php`), конвертуються в записи зон при міграції
- Службові Frontpad-позиції Glovo (доставка/доплата/сервісний збір) — налаштування магазину, не константи

## Approach

Моноліт у стилі arcbase з bounded contexts у `02-Domain`:
- **ShopManagement** — Shop (type Web/Glovo, домени, мови, налаштування auth-методів), Region, City/Street, Kitchen (frontpad affiliate/point), Zone (полігони), DeliveryMethod, PaymentMethod (Wayforpay-конфіг, checkbox-мітки)
- **Catalog** — Category, Product, ProductVariation (`frontpad_id`, зовнішні коди агрегаторів, ціни в копійках), Ingredient, Option, Tag
- **Promo** — Promotion (уніфікована N-й товар + happy hours + розклад + групування кандидатів), Discount (акційна ціна SKU), Promocode, Certificate, ManualDiscount (ручна знижка оператора)
- **Loyalty** — BalanceType (мультибонусні програми), Balance, Transaction (ledger з типом і джерелом)
- **Clients** — Client per-shop (окремий guard, birth_date), auth-методи per-shop (OTP/email+пароль/Google), Address, Receiver
- **Orders** — Order, OrderProduct (з трасуванням знижок), checkout-рушій (зони по гео, промо-кандидати, промокоди, сертифікати, бонуси)
- **Fiscal** — CashRegister (глобальні каси), FiscalCondition (матриця по магазинах), OrderReceipt, зміни/інкасація
- **DeliveryAggregators** — абстракція агрегатора (порт + адаптери): Glovo — перша реалізація, Bolt Food тощо — майбутні
- **Content** — Page/PageAddition per-shop (з medis)
- **UserManagement** — CrmUser, доступи «функціонал × магазини/регіони»

Мультимовність — Value Object `TranslatableString` (JSON `{локаль: значення}`); список мов — з Shop.

Presentation: `api/crm` (адмінка, сесійний guard), `api/web` (storefront, тенант по Host через тонкий `ResolveShopMiddleware`), `api/callback` (вебхуки: frontpad, glovo, wayforpay, softphone). Черги Horizon: `default`, `frontpad`, `checkbox`, `glovo`, `notifications`. Reverb: канали операторів (дзвінки), канал магазину (замовлення/статуси).

Відхилена альтернатива: полегшений варіант (UseCase-и поверх Eloquent, без окремого Domain-шару) — відхилено, беремо повну 4-шарову архітектуру arcbase, у якій Domain-шар є її ядром. Також відхилено: токенний резолв тенанта (обрано домен); окремий застосунок для кол-центру (це розділ тієї ж адмінки, що видається доступом).

## Як користуватись цим планом (процес розробки)

Це мастер-план: він фіксує scope, архітектурні рішення, доменну модель, еталони й порядок робіт — цього достатньо, щоб почати розробку з етапу 1 вже зараз. Він свідомо **не містить** пофайлової деталізації етапів 2–15: вона виготовляється безпосередньо перед кожним етапом, коли видно фактичний стан коду.

Цикл кожного етапу:
1. Нова сесія → на вхід цей документ + номер етапу → скласти детальний план етапу (конкретні файли/сутності/ендпоінти; звірка з еталонами з розділу «Довідка» — читати їх код напряму)
2. Реалізація (`implement`), для Vue-роботи — спершу скіл `vue-work`; для будь-якої UI/фронт-роботи — обов'язково скіли `frontend-design:frontend-design` і `ui-ux-pro-max:ui-ux-pro-max`
3. Верифікація за критерієм «Перевірка» етапу; ручні перевірки — за користувачем
4. Коміт — лише за явною командою користувача

Етап 1 деталізовано нижче до рівня, з якого можна починати без додаткового планування.

## Етапи

Порядок визначають залежності. Етапи, що не залежать один від одного, виконуються ПАРАЛЕЛЬНО (вимога користувача, 2026-07-02): наприклад, каркас app (3) — паралельно з backend-етапами; файловий механізм (2) — паралельно з каркасом app.

1. **Каркас backend** — фундамент, з якого стартує розробка:
   - 1.1. `backend/`: Laravel 12, PHP 8.4; кастомний PSR-4 (`App\Shared → app/01-Shared`, `App\Domain → app/02-Domain`, `App\Application → app/03-Application`, `App\Infrastructure → app/04-Infrastructure`) + `useAppPath('app/04-Infrastructure')` у `bootstrap/app.php`; міграції в `app/04-Infrastructure/Persistence/Migrations/` (усе — за зразком `arcbase.back/composer.json` і `bootstrap/app.php`)
   - 1.2. Пакети: `laravel/octane` + `spiral/roadrunner-http`, `laravel/horizon`, `laravel/reverb`, `laravel/sanctum`, `kolirt/laravel-api-response`, `kolirt/laravel-master-model`, `symfony/uid`; dev: `pestphp/pest` + plugin-laravel, `laravel/pint` (preset laravel), ide-helper
   - 1.3. `01-Shared`: базовий VO `Ulid` (fromString/fromBinary/generate, binary 16 байт), `DtoQuery` (fromArray + parseEnum/parsePage/parsePerPage), `DtoResponse`, трейти `HasProperties`/`HasDomainEvents`, базові винятки `DomainException`/`EntityNotFoundException`
   - 1.4. `04-Infrastructure` бази: `ModelWithUlid`, `EloquentRepository` + Criteria-патерн, `Transaction` (реалізація `TransactionInterface`), `EventDispatcher` (dispatch + audit-джоб `LogDomainEventJob`), `BlueprintServiceProvider` з макросами (`binaryUlid`, `foreignBinaryUlid`, `sortOrder`, `isActive` з arcbase + `frontpad`, `cents`, `coordinates`, `weight`, `quantity` з cashier-back), `ScheduleServiceProvider`
   - 1.5. `bootstrap/app.php`: централізований `withExceptions` (мапінг DomainException/EntityNotFound/Validation/Auth → `api()->error()`, за arcbase); роут-групи: `Core` (health, file), `Crm` (`api/crm`, guard crm), `Web` (`api/web`), `Callback` (`api/callback`); guard-механізм за зразком arcbase `SetGuardMiddleware`
   - 1.6. Генератори `make:use-case` / `make:domain-entity` — порт із `arcbase.back/app/04-Infrastructure/Console/Commands/`
   - 1.7. Конфіги: Horizon-супервізори під черги `default`/`frontpad`/`checkbox`/`glovo`/`notifications` (зразок — `cashier-back/config/horizon.php`), Octane (roadrunner), Reverb
   - 1.8. `composer dev` (octane --watch + horizon + pail через concurrently), `pm2.config.cjs` (octane + horizon + reverb), `.env.example`, `CLAUDE.md` бекенду з описом шарів (за зразком arcbase)
   - 1.9. Pest: 4 сюїти (Shared/Domain/Application/Infrastructure), Domain/Shared — без контейнера; один наскрізний приклад: тестова доменна сутність + use-case + контролер, що проходить весь потік
   - Перевірка: `composer dev` піднімається, health-check відповідає, приклад use-case проходить Pest, Pint чистий.
2. **Файловий механізм** — порт із medis: `File` (poly, uuid), `FileService`, `FileController` `/file/{uuid}.{ext}`, обробка `UploadedFile` через master-model, білдер Cloudflare-URL (`/cdn-cgi/image/`). Перевірка: завантаження/заміна/видалення файлу.
3. **Каркас app** — Vite + Vue 3 + TS у `app/`, FSD-скелет, хаб CLAUDE.md/CONVENTIONS.md, http-request, query-обгортки TanStack, групи модалок, validation-kit, layouts, router `page()`/`group()`, entity `session` + логін проти `api/crm`. SPA без SSR (адмінка, noindex). Перевірка: логін/логаут end-to-end.
4. **Користувачі й доступи** — CrmUser CRUD, модель доступів **«функціонал × магазини/регіони»**: permission-матриця по розділах/діях (товари, кухні, зони, замовлення, кол-центр…) × прив'язка до магазинів/регіонів; enforcement у UseCase-guards (не в middleware); `crm:sync-permissions`; UI керування. Розділ кол-центру — окремий видаваний доступ (оператор бачить лише його). Перевірка: користувач з доступом «товари магазину А» не бачить ні кухонь А, ні магазину Б (API + UI).
5. **ShopManagement** — CRUD магазинів (type Web/Glovo, домени, мови, auth-методи клієнтів), регіонів, міст/вулиць, кухонь (frontpad affiliate/point), зон із редактором полігонів на карті, методів доставки й оплати (Wayforpay-конфіг). UI розділів. Перевірка: новий магазин створюється й повністю конфігурується з адмінки.
6. **Каталог** — сутності каталогу з перекладами (`TranslatableString`) і фото, опції/інгредієнти/варіації, теги. UI розділів. Перевірка: товар з варіаціями, фото, перекладами створюється з адмінки.
7. **Промо-рушій** — Promotion (уніфікація N-й товар + happy hours: категорії/весь кошик, типізований розклад по днях тижня + інтервалах, групування кількох акцій в один кандидат), Discount (акційна ціна SKU), Promocode (типи/ліміти/персональні + min сума/стеля/перше замовлення), Certificate (випуск, погашення), ManualDiscount; розрахунковий сервіс кандидатів «перемагає максимум, промокод — окреме джерело за `can_used_with_promotions`»; трасування на позиціях. UI розділів. Перевірка: Pest-кейси на кожну стару механіку (3+1 Origami, 4+1 весь кошик, Yakuza-комбо, happy hours 75%, ручні знижки) + промокод + сертифікат.
8. **Контент-сторінки** — порт pages-механізму з medis + `shop_id` + переклади `object_data`/`array_data` по локалях; типи полів під магазини; сідер системних сторінок. UI редактора (рендер форми по `type`). Перевірка: «головна» магазину редагується і віддається публічним API.
9. **Клієнти + лояльність + повідомлення** — Client (окремий guard, birth_date), налаштовувані per-shop методи входу: телефон+OTP (TurboSMS), email+пароль, Google OAuth (Socialite); адреси/отримувачі; мультибонусні системи: BalanceType CRUD, рахунки клієнта per тип, ledger-транзакції з джерелом, нарахування % від замовлення + ручне, списання при checkout. SMTP per-shop. UI розділів. Перевірка: реєстрація кожним методом (згідно з налаштуваннями магазину), дві бонусні програми з окремими рахунками, нарахування/списання.
10. **Storefront API + checkout + Wayforpay** — `ResolveShopMiddleware` по Host (`api.{домен}`), ендпоінти: конфіг магазину, каталог/меню, зони+розрахунок доставки по гео, сторінки, клієнтський кабінет; checkout-рушій (зона/мінімалка, промо-рушій, промокоди, сертифікати, бонуси, створення Order); Wayforpay: генерація payload при checkout, вебхук статусу на `api.{shop}` → позначка оплати. Перевірка: повний checkout по HTTP з тестового домену, оплата симулюється вебхуком.
11. **Frontpad + пайплайн замовлень** — Frontpad-клієнт (порт/переписання `kolirt/frontpad.ru-sdk` під PHP 8.4; токен — одне глобальне налаштування системи), білдер payload із каталогу, відправка джобом + ретрай-шедулер, callback статусів, дошка замовлень в адмінці з Reverb-оновленнями. Перевірка: замовлення досягає Frontpad (тестовий акаунт), статус повертається.
12. **Фіскалізація Checkbox** — глобальні каси (CashRegister) + матриця умов (FiscalCondition з unique-констрейнтом), створення SELL/RETURN чеків (порт/переписання `kolirt/checkbox.in.ua-sdk`), ліниве відкриття змін + депозит, щоденне закриття з інкасацією (вікно — налаштування), нотифікації SMS/email (креди на магазині, enable-прапорці AND каса+магазин), сторінка чека на домені магазину (налаштовувана), тестовий режим (is_production + тестові телефони як налаштування), виписки Приват24 по касах. UI розділів. Перевірка: чек фіскалізується на тестовій касі Checkbox; одна каса підписує чеки двох магазинів.
13. **Агрегатори доставки (Glovo)** — абстракція агрегатора (порт + адаптери, готовність до Bolt Food); Glovo-магазин як окремий Shop зі своєю логікою каталогу: товари створюються і прив'язуються до кодів Glovo, вхідне замовлення (вебхук `api/callback/glovo/{shop}`) трансформується по кодах у внутрішнє замовлення → стандартний пайплайн (Frontpad + фіскалізація); службові позиції (доставка/доплата/збір) — налаштування магазину. UI мапінгу кодів. Перевірка: тестовий вебхук проходить до Frontpad-payload.
14. **Кол-центр** — вебхук АТС (контракт зі старого `CallbackController@softphone`), Reverb-канал операторів, спливаюча картка клієнта (історія, адреси, бонуси), робоче місце оператора: вибір магазину/регіону, кошик з промо-рушієм (включно з ручними знижками оператора), оформлення в стандартний пайплайн. Доступ — лише користувачам з виданим розділом кол-центру. Перевірка: симульований дзвінок → картка → замовлення зі знижкою 3+1.
15. **Міграція довідників + деплой + документ плану** — консольні команди трансформації старих даних у нові структури (каталоги origami/panda-sushi/sushishtat, `stores`→shops, `cashiers`→каси + `cashier_conditions`→умови, `glovo_stores`/`frontpad_goods`→мапінг кодів, GPS-полігони з PHP-коду→зони, секрети→налаштування); pm2 + nginx (wildcard `api.*` → Octane; TLS/DNS — на Cloudflare); збереження цього плану в `/var/www/kolirt/panda/cashier-new/docs/plans/master-plan.md`. Перевірка: смоук повного циклу на мігрованому магазині.

## Verification (end-to-end, після етапу 15)

1. `composer dev` (Octane + Horizon + Reverb) піднімається; health-check відповідає
2. Створити магазин з адмінки, налаштувати регіон/кухню/зону/оплату/auth-методи, додати товар, налаштувати акцію 3+1 і happy hours, промокод, бонусну програму
3. HTTP-checkout з тестового домену (`curl -H "Host: api.test-shop.local"`) → знижки пораховані правильно (перемагає максимальний кандидат), бонуси нараховані
4. Вебхук Wayforpay (симуляція) → замовлення оплачене
5. Джоба Frontpad відправляється (тестовий акаунт), callback приймається
6. Фіскалізація на тестовій касі Checkbox (одна каса — два магазини) → чек створено, сторінка чека на домені магазину відкривається
7. Тестовий Glovo-вебхук → трансформація по кодах → пайплайн
8. Симульований вебхук АТС → Reverb-подія → замовлення з кол-центру під оператором з обмеженим доступом
9. Команди міграції відпрацьовують на копіях старих БД; полігони з PHP-коду з'явились як зони
10. Pest-сюїти зелені (включно з кейсами промо-механік); `vue-tsc` + lint фронта чисті

## Out of scope

- Перепідключення фронтів трьох сайтів на storefront API (окремі наступні проєкти; стара `cashier` і старий кол-центр в origami працюють до їх міграції)
- Публікація меню в Glovo (Menu API) та інші агрегатори крім Glovo (лише абстракція під них)
- Міграція історії замовлень/чеків старих брендів
- SSR для адмінки (закрита система, noindex)

## Risks / open questions

- **SDK Frontpad і Checkbox** (`kolirt/*`, епохи PHP 7.3) — майже напевно доведеться переписувати під PHP 8.4; закласти час на етапах 11–12
- **Контракт АТС** — відтворюється зі старого коду; якщо АТС зміниться, етап 14 потребує уточнення payload
- **Wayforpay-вебхуки** — зараз ніде не обробляються, формат підтвердити з документацією Wayforpay на етапі 10
- **Мультимовність pages** — у medis її немає; розширення `object_data`/`array_data` по локалях проєктується на етапі 8
- **Семантика промо-рушія** — правила конкуренції кандидатів відтворюються зі старої CRM (MAX, ручна вимикає автоматику, промокод стекується за прапорцем); будь-які зміни бізнес-правил узгоджувати з власником на етапі 7
- **Бонусний рушій** — у cashier-back лише схема; правила нарахування (коли саме: при створенні чи при виконанні замовлення) уточнити на етапі 9
