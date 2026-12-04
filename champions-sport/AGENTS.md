# AGENTS.md

Champions Sport is a Laravel 11 / PHP 8.2 app for a sports shop in Gowa, Indonesia: a public catalog plus an admin area for POS (kasir), stock, stringing orders, sales reports, and receivables. UI text and most comments are Indonesian; keep user-facing copy in Indonesian.

## Commands

- Setup: `composer install`, `npm install`, copy `.env.example` to `.env`, `php artisan key:generate`, configure MySQL, `php artisan migrate --seed`, `php artisan storage:link`.
- Run: `php artisan serve`. Static frontend assets are already in `public/assets`, so Vite is not required for normal UI work.
- Tests: `php artisan test`; single test: `php artisan test --filter=ExampleTest`.
- Format PHP: `vendor/bin/pint`. There is no lint or typecheck script.

## Important quirks

- **Frontend assets are not built by Vite.** Blade pages link `public/assets/css/*.css` and `public/assets/js/*.js` with `asset()`. Edit those files directly. `resources/css`, `resources/js`, Tailwind, and Vite are scaffold/unused by the current UI.
- **Admin routes use only `auth` middleware**, not a role check. `users.role` (`pembeli` / `admin` / `keluarga`) only changes the post-login redirect and labels. Do not assume `/admin` is protected by role.
- **Use MySQL.** The dashboard uses MySQL-only raw SQL (`HOUR()`, `DATE()`), while `config/database.php` defaults to SQLite and `.env.example` suggests SQLite. SQLite will break dashboard queries.
- **Tests are not database-isolated.** `phpunit.xml` leaves the SQLite/in-memory overrides commented out, so DB-touching tests use the configured database. Only Laravel example tests exist.
- Seeders are not idempotent; use `php artisan migrate:fresh --seed` to reseed. `AdminSeeder` creates `admin@champions.com` / `password123`.

## Domain and data rules

- Product types: `barang` (physical, has variants/stock), `paket` (bundle of `barang` variants), `jasa` (service, no stock; `is_visible` is forced false). Kasir creates a helper `Standar` variant for `jasa`/`paket`.
- Stock lives in `product_variants.stock`. Every change must also write a `stock_mutations` row (`initial`, `in`, `sale`, `package`, `opname`); do not update stock without recording the mutation.
- `product_package_items` maps `package_id` to `variant_id` (not `component_id`) with `quantity`.
- `Product` is soft-deleted. Historical reports and receivables read products through `ProductVariant::productWithTrashed()`; preserve that relation. Slugs stay unique even across deleted products.
- Sales use invoice numbers `INV-YYYYMMDD-NNN`, generated with retry on unique conflicts. Stock/sales/debt writes run inside `DB::transaction` with `lockForUpdate`.
- Product type cannot be changed on edit. The product form does not edit existing variant names/stocks; stock changes belong on the Stok page.
- App timezone is `Asia/Makassar` (`config/app.php`). String-order estimates arrive as ISO/UTC and are converted to app timezone before saving.

## API/response conventions

- Most admin AJAX endpoints return custom 422 JSON `{ "message": "..." }` (see `tolak()` helpers); Kasir and Piutang also use `{ "success": bool }`. Keep these shapes because the vanilla JS reads them directly.
- Each admin Blade injects data via inline `window.*` or JSON, then the matching script in `public/assets/js` performs `fetch` calls with the CSRF token. Read both the Blade and its page script when changing behavior.
