# Panda Cashier — деплой і міграція довідників (етап 15)

Документ описує (1) розгортання нової мастер-системи на сервері і (2) порядок
міграції старих довідників у нові структури. Ops-кроки (DNS/TLS на Cloudflare,
системний nginx, реальний прогін міграції на проді) виконує адміністратор.

## Компоненти

| Сервіс | Порт | Запуск |
|---|---|---|
| Octane (RoadRunner) | 127.0.0.1:8000 | `backend/pm2.config.cjs` → `cashier-new-octane` |
| Reverb (WebSocket) | 0.0.0.0:8080 | `cashier-new-reverb` |
| Horizon (черги) | — | `cashier-new-horizon` |
| Адмінка (Vue SPA) | статика | `app/dist` через nginx |

Черги Horizon: `default`, `frontpad`, `checkbox`, `glovo`, `notifications`
(Redis). Розклад (`ScheduleServiceProvider`): `orders:retry-frontpad` (5 хв),
`checkbox:sign-receipts` (5 хв), `checkbox:close-shifts` (щодня, вікно з
`SystemSettings`), `aggregators:retry` (2 хв). Потрібен системний cron:
`* * * * * php artisan schedule:run`.

## Домени

- `cashier.example.com` — адмінка (статичний SPA, `noindex`).
- `api.cashier.example.com` — CRM API (`config('app.url')`) + Reverb WS.
- `api.{домен-магазину}` — storefront API кожного магазину (резолв за Host
  через `ShopByHostMiddleware`, який знімає префікс `api.`).

**Cloudflare**: DNS-записи (включно з wildcard `api.*` → сервер), proxied, TLS
режим «Full». Origin-nginx — `docs/deploy/nginx.conf.example`.

## Розгортання (по кроках)

1. **Бекенд**
   - `composer install --no-dev --optimize-autoloader`
   - `.env` з `.env.example`: `APP_ENV=production`, `APP_URL=https://api.cashier.example.com`,
     `OCTANE_SERVER=roadrunner`, `QUEUE_CONNECTION=redis`, `BROADCAST_CONNECTION=reverb`,
     `REVERB_*` (host=api.cashier.example.com, port=443, scheme=https на проді через CF),
     реальні креденшели інтеграцій (див. нижче).
   - **`SANCTUM_STATEFUL_DOMAINS`** — додати домен адмінки (`cashier.example.com`) і,
     за потреби сесійних storefront-викликів, домени магазинів. `SESSION_DOMAIN`
     виставити під спільний батьківський домен, якщо треба.
   - `php artisan key:generate` (якщо новий), `php artisan migrate --force`
   - `php artisan config:cache route:cache event:cache`
   - `php artisan crm:sync-permissions`
2. **Фронтенд**
   - `app/.env.production`: `VITE_API_URL=https://api.cashier.example.com`,
     `VITE_APP_ORIGIN=https://cashier.example.com`, `VITE_REVERB_*`
     (host=api.cashier.example.com, port=443, scheme=https).
   - `cd app && yarn install && yarn build:prod` → артефакт у `app/dist`.
3. **nginx**: взяти `docs/deploy/nginx.conf.example`, підставити реальні домени,
   додати `ssl_certificate*` за потреби (або лишити origin-HTTP за Cloudflare),
   `nginx -t && systemctl reload nginx`.
4. **pm2**: `cd backend && pm2 start pm2.config.cjs && pm2 save`. Перевірити
   `pm2 list` (octane/horizon/reverb online).
5. **Cron**: додати `schedule:run` (вище).
6. **Health-check**: `curl https://api.cashier.example.com/api/health` (або наявний
   health-роут); логін в адмінці; тестова подія Reverb.

## Реальні креденшели (заповнити у проді — у dev усе на Fake/заглушках)

- **Wayforpay**: `merchant_account`/`secret` — у `PaymentMethod` (per-магазин, encrypted).
- **Frontpad**: глобальний токен у `SystemSettings` (`frontpad.secret`) або `FRONTPAD_SECRET`.
- **Checkbox**: логін/пароль/ліцензійний ключ — на кожній касі (`CashRegister`,
  encrypted, write-only); `is_production` перемикає prod/dev API Checkbox.
- **Privat24**: токен+проксі на касі.
- **TurboSMS**: наразі `LogSmsSender` (заглушка) — підключити реальний адаптер
  `SmsSenderInterface` + креденшели.
- **Glovo**: секрет вебхука — `SoftphoneController`/`{aggregator}` `verifySignature`
  наразі лише логує; реалізувати перевірку підпису.
- **АТС (softphone)**: секрет вебхука `POST /api/callback/softphone` — так само
  `verifySignature` заглушка. `crm_users.softphone_login` задає адмін у формі
  користувача (визначає, які дзвінки надходять оператору).

## Міграція довідників old→new

Старі БД (локально доступні для тесту; на проді — реальні копії): див.
`legacy_*` з'єднання в `config/database.php`. Команди трансформації —
ідемпотентні, підтримують `--dry-run`.

**Порядок реального прогону** (для кожного бренду→магазину):

1. Створити цільовий **магазин + регіон + кухні** в адмінці (нова система
   мультитенантна; старі БД однобрендові — треба явно призначити, який старий
   бренд у який новий магазин).
2. `php artisan legacy:migrate-catalog {connection} {shop_id} --dry-run` →
   переглянути, потім без `--dry-run`.
3. `php artisan legacy:migrate-zones {connection} {shop_id} --dry-run` → потім
   реально (полігони з `zones.paths`/`kitchen_areas.paths`).
4. (за наявності) `legacy:migrate-kitchen-frontpad {connection} {shop_id}`.

**Мапінг бренд→БД** (рішення адміністратора):

| Старий бренд | legacy-з'єднання | БД |
|---|---|---|
| Origami | `legacy_origami` | `panda-origami` |
| Sushishtat | `legacy_sushishtat` | `sushishtat` |
| Panda Sushi | `legacy_panda_sushi` | `panda-panda_sushi` (каталог майже порожній локально) |
| стара мастер (еталон) | `legacy_cashier` / `legacy_origami_cashier` | `cashier` / `origami-cashier` |

**Обмеження джерел**: літеральних старих таблиць `cashiers`/`cashier_conditions`/
`glovo_stores`/`frontpad_goods`/`stores` у доступних БД немає — каси, умови
фіскалізації та Glovo-мапінги налаштовуються вручну в адмінці або мігруються з
реальних прод-БД, якщо вони інші за локальні копії.

## Фінальний смоук (ops, після деплою й міграції)

1. `composer dev`/pm2 піднялися, health-check відповідає.
2. Мігрований магазин відкривається в адмінці; каталог/зони на місці.
3. HTTP-checkout з тестового домену (`curl -H "Host: api.{shop}" .../api/web/checkout`)
   → знижки/бонуси пораховані; Wayforpay-payload повертається; вебхук оплати
   позначає замовлення оплаченим.
4. Frontpad-джоба відправляється (тестовий акаунт), callback приймається, чек
   фіскалізується на тестовій касі Checkbox.
5. Тестовий Glovo-вебхук → внутрішнє замовлення → пайплайн.
6. Симульований АТС-дзвінок → Reverb-подія оператору → замовлення з ручною знижкою.
