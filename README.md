# Employee Clearance Management System

Laravel 13 application that digitises the employee clearance (إخلاء طرف) process:
HR raises a request, the reporting manager approves it, and the request then moves
through the configured departments one at a time until it completes automatically.

Architecture and the full task plan live in the project doc
"Employee Clearance Management System – Phase 1 Architecture".

## Status

| Task | Status |
| --- | --- |
| T01 Project setup (Laravel 13, auth, Bootstrap 5 layout) | Done |
| T02 Roles and permissions | Next |

## Requirements

- PHP 8.3 or newer with `pdo_mysql`, `mbstring`, `intl`, `xml`, `zip`
- Composer 2
- Node.js 20+ and npm
- MySQL 8

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate

# Create an empty MySQL database called "clearance", then set DB_* in .env
php artisan migrate --seed

npm install
npm run build        # or: npm run dev  (while developing)

php artisan serve
```

Open http://localhost:8000 and sign in with:

- Email: `admin@example.com`
- Password: `password`

Change this password right away from the user menu (top right) → Change password.

## Running the tests

```bash
php artisan test
```

Tests run on an in-memory SQLite database, so they never touch your MySQL data.

## What T01 contains

| Area | Files |
| --- | --- |
| Authentication (Laravel Fortify: login, logout, password reset, change password; registration disabled) | `config/fortify.php`, `app/Providers/FortifyServiceProvider.php`, `resources/views/auth/*` |
| App shell (sidebar, top bar, flash messages, responsive offcanvas menu) | `resources/views/layouts/*` |
| Sidebar built from config, hidden until each route exists and filtered by permission | `config/navigation.php`, `app/Support/Navigation.php` |
| Bootstrap 5 + Bootstrap Icons via Vite and Sass | `resources/scss/app.scss`, `resources/js/app.js`, `vite.config.js` |
| Placeholder dashboard and change-password page | `app/Http/Controllers/*`, `resources/views/dashboard.blade.php`, `resources/views/profile/password.blade.php` |
| Seeder for the first administrator | `database/seeders/DatabaseSeeder.php` |
| Feature tests (10) | `tests/Feature/Auth/AuthenticationTest.php` |

## Notes

- Password reset emails use the mail driver in `.env` (`MAIL_MAILER=log` writes them to `storage/logs/laravel.log`).
- Submit buttons disable themselves on click to prevent double posts; the server-side protection comes with the workflow engine.
