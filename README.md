# Вебсистема обліку та керування заявками сервісного центру

Курсова робота з дисципліни «Веб-технології та веб-дизайн», варіант 7. Laravel-застосунок: ролі «клієнт», «приймальник», «виконавець»;
повний цикл заявки (переходи T1–T9); історія статусів; розрахунок вартості; **оптимістичне блокування** (поле `version`, відповідь 409).

## Вимоги
PHP ≥ 8.2 (розширення mbstring, xml, pdo_mysql), Composer 2, MySQL 8 або MariaDB 10.6+, Node.js 20+ (лише для `npm ci`/Vite; сторінки використовують Bootstrap із CDN).

## Запуск
```bash
git clone <адреса-вашого-репозиторію> kr-service && cd kr-service
composer install
cp .env.example .env          # вкажіть DB_USERNAME / DB_PASSWORD; секрети в репозиторій не потрапляють
php artisan key:generate
# створіть порожню базу kr_service (utf8mb4), потім:
php artisan migrate --seed
php artisan serve             # http://127.0.0.1:8000
php artisan test              # Unit + Feature
```
Локальний стенд: XAMPP (PHP + MariaDB) або будь-який інший.

## Демонстраційні облікові записи (синтетичні дані; пароль для всіх — `demo-password-2026!`)
| Роль | Пошта |
|---|---|
| Приймальник | receptionist@example.test |
| Виконавець | executor1@example.test, executor2@example.test |
| Клієнт | client1@example.test, client2@example.test, client3@example.test |

Seeder створює 33 заявки в усіх статусах через ті самі сервіси, що й застосунок (узгоджені історія, версії, суми).

## Структура
`app/Services` — бізнес-правила (`StatusTransitionGuard`, `RequestStateService`, `RequestService`, `AssignmentService`, `DiagnosisService`, `ApprovalService`, `CompletionService`, `StatusHistoryRecorder`);
`app/Policies` — права доступу (404 для чужого об’єкта, 403 для забороненої дії, 409 для конфлікту версій);
`app/Support` — `Money` (цілі копійки), `Status`; `app/Exceptions` — винятки предметної області;
`app/Http` — контролери й `FormRequest`; `database/` — міграції, фабрики, seeder; `resources/views` — Blade;
`tests/Unit`, `tests/Feature` — перевірки; `tests/Load/k6-requests-list.js` — навантажувальний сценарій;
`docs/` — діаграми (`docs/diagrams`, вихідні тексти в `source/`), макети (`docs/mockups`), контракт маршрутів (`docs/requests.http`), докази (`docs/EVIDENCE.md`).

## Докази для звіту
```bash
php scripts/code_metrics.php app          # метрики коду (розділ 4.7)
phpunit --no-configuration --bootstrap tests/standalone_bootstrap.php tests/Unit   # модульні тести без Laravel
php artisan test --coverage               # потрібен pcov або Xdebug
k6 run -e VUS=10 tests/Load/k6-requests-list.js   # розділ 5.6
git rev-list --count main && git branch -a | wc -l   # метрики репозиторію (таблиця 4.3)
```
GitHub Actions (`.github/workflows/ci.yml`) виконує міграції на MySQL, тести з покриттям і метрики та зберігає звіт як артефакт.

## Що перевірено до публікації
Див. `docs/EVIDENCE.md`: що виконано фактично, а що ще потрібно запустити на вашому комп’ютері.

## Ліцензія
MIT (файл `LICENSE`); за потреби замініть на ліцензію, погоджену з керівником.
