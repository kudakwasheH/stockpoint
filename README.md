# StockPoint

Multi-tenant inventory, point of sale and analytics for retail shops.

Laravel 13 · PHP 8.3+ · MySQL 8 or MariaDB 10.11 · Blade, Tailwind CSS 4, Alpine.js, Chart.js · Pest

## Requirements

- PHP 8.3+ with `bcmath`, `mbstring`, `pdo_mysql` (and `pdo_sqlite` to run the tests)
- Composer 2
- Node.js 22+ and npm (to build assets)
- MySQL 8 or MariaDB 10.11, InnoDB, `utf8mb4`

## Install

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Create the database, set the `DB_*` values in `.env`, then:

```bash
mysql -u root -p -e "CREATE DATABASE stock_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
php artisan migrate --seed     # leave out --seed for an empty system
npm run build
php artisan serve
```

Open http://localhost:8000. A new business signs up at `/register`.

### Demo shop (from `--seed`)

Shop code `DEMO22`, password `Password123` for `owner`, `manager`, `cashier`, `cashier2`, `clerk`.
It holds 30 products, two branches and 90 days of sales. The seeder refuses to run when `APP_ENV=production`.

## Settings (`.env`)

| Key | Default | Purpose |
| --- | --- | --- |
| `APP_TIMEZONE` | `Africa/Harare` | The one time zone all timestamps are stored in. Do not change it once there is data. |
| `DB_*` | | MySQL/MariaDB connection |
| `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` | `database` | Use `redis` for higher volume |
| `DB_QUEUE_RETRY_AFTER` | set to `660` | Must exceed the 600 s export job, or a long export runs twice |
| `SESSION_SECURE_COOKIE` | on in production | HTTPS-only cookies |
| `TRUSTED_PROXIES` | | Set when TLS ends at a load balancer, e.g. `*` |
| `POS_DISCOUNT_LIMIT` | `10` | Largest line discount (%) without `sales.discount_unlimited` |
| `POS_ALLOW_NEGATIVE_STOCK` | `false` | Allow selling below zero |
| `POS_DEAD_STOCK_DAYS` | `60` | Days without a sale before stock counts as dead |
| `POS_DASHBOARD_CACHE_SECONDS` | `60` | Dashboard cache lifetime |
| `POS_EXPORT_QUEUE_THRESHOLD` | `20000` | Sales in a period above which CSV export is queued |
| `POS_EXPORT_DISK` | `local` | Use a shared disk (e.g. `s3`) with more than one app server |

Roles and their permissions are in [`config/pos.php`](config/pos.php).

## Background processes

**Scheduler** (hourly sales summaries). Add one cron entry:

```cron
* * * * * cd /var/www/stockpoint && php artisan schedule:run >> /dev/null 2>&1
```

On Windows use Task Scheduler to run `php artisan schedule:run` every minute, or `php artisan schedule:work` while developing.

**Queue worker** (large CSV exports), kept alive by Supervisor or systemd:

```ini
[program:stockpoint-queue]
command=php /var/www/stockpoint/artisan queue:work --tries=1 --timeout=600 --max-time=3600
autostart=true
autorestart=true
stopwaitsecs=610
```

**Backfill summaries** after importing history, or if the scheduler was down:

```bash
php artisan pos:summarize --from=2026-01-01 --to=2026-12-31
```

## Deployment

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize
php artisan queue:restart
```

- Set `APP_ENV=production`, `APP_DEBUG=false`, an `https://` `APP_URL` and a database user that is not `root`.
- Point the web server at `public/` and serve over HTTPS only.
- App servers keep no state: sessions, cache and queue live in the database or Redis. With several servers use a shared export disk; the scheduled task is already limited to one server.
- Back up the database. The stock ledger and audit trail are the record of who did what.
- Health check: `GET /up`.

## Tests

```bash
php artisan test                      # in-memory SQLite
```

To run them against MySQL/MariaDB (use a throwaway database, it is wiped):

```bash
DB_CONNECTION=mysql DB_DATABASE=stock_management_test php artisan test
```

## How it works

**Tenancy.** One database; every business table has `shop_id`. The `BelongsToShop` trait filters reads and fills `shop_id`
on create. `SetTenant` runs before route-model binding, so another shop's ID returns 404. `exists`/`unique` rules use
`App\Support\TenantRule`. Queries made with `DB::table()` bypass the trait and must filter `shop_id` themselves.

**Stock.** `StockService::move()` is the only code that changes stock. It locks the balance row and writes an immutable
ledger line in the same transaction. Stock, till and numbering transactions lock the shop row first, which prevents
deadlock cycles and keeps `SAL-` and `PO-` numbers gap-free. The trade-off is that writes within one shop run one at a time.

**Money.** `DECIMAL` columns; arithmetic in integer cents (`App\Support\Money`). For tax-inclusive shops the line total
is shelf price × quantity − discount and tax is extracted from it. The server re-prices every sale.

**Audit.** `audit_logs` and `login_activities` are append-only in the application: there are no update or delete routes and
the models refuse both. Someone with direct database access can still change rows; restrict that access.

**Behaviour worth knowing**

- A cash sale voided after its till has closed does not change that closed shift's figures.
- Deleting a product keeps its history; its SKU and barcode cannot be reused.
- Changing a shop's currency relabels amounts and does not convert them.
- Purchase unit costs are taken as entered; no input tax is split out.
- There is no email password reset. A manager or owner resets staff passwords; a locked-out owner needs a database administrator.
