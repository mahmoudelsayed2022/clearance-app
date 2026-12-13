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
| T02 Roles and permissions | Done |
| T03 User management | Done |
| T04/T05 Departments and clearance items (seeded from the clearance form) | Done |
| T06 Workflow configuration (versions, order, assigned users) | Done |
| T07/T09 Submit to manager with workflow snapshot | Done |
| T08 HR request form (drafts, numbering, list, details) | Done |
| T10 Manager approvals queue and approve/reject | Done |
| Printable clearance report (HR and admin) | Done |
| T12 Department clearance screen (Cleared / N/A / Issue Found per item) | Done |
| T13 HR issue review (resolve or return) | Done |
| T14 Automatic completion | Done |
| T18 Audit log (read-only, survives deletions) | Done |
| Admin delete of one or all requests | Done |
| T15 Request details and timeline | Done |
| T16 Dashboard (status tiles, department statistics, filters) | Done |
| T17 Notifications: bell + e-mail with the request number and a direct link | Done |
| Cancel a request (HR and admin, with reason) | Done |
| T19 Feature tests (145 tests, incl. a full screen-driven demo scenario) | Done |
| Arabic / English interface (RTL, Arabic e-mails, Arabic department and item names) | Done |
| T20 Security pass (headers, no-cache, login throttle, `app:create-admin`) and demo script | Done |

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

Open http://localhost:8000 and sign in with one of the demo accounts
(all use the password `password`; they are not created in production):

| Email | Role | Used for |
| --- | --- | --- |
| admin@example.com | System Administrator | Runs the system, creates and submits requests |
| hr@example.com | HR User + Department User | HR custody items, issue review, printing reports |
| finance@example.com | Department User | Finance custody items |
| it@example.com | Department User | IT custody items |
| manager@example.com | Reporting Manager | Manager of every department |

Demo workflow after the reporting manager: Finance → IT → HR.

Roles and permissions are defined in `app/Support/Access.php` and created by
`RolesAndPermissionsSeeder`. Code checks permissions, never role names.
After changing that file, run `php artisan db:seed --class=RolesAndPermissionsSeeder`.

Screens not built yet open a "coming in Txx" page (`routes/placeholders.php`),
so each role can already see its own menu.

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

## Demo script (password for every demo user: `password`)

1. **admin@example.com**: Clearance Requests → New Request, choose the employee's department (its manager is filled in), save, then **Submit to manager**.
2. **manager@example.com**: the bell and the dashboard show the waiting request → Manager Approvals → Approve (handover Yes).
3. **finance@example.com**: My Department Tasks → open the request, mark one item **Issue Found** with a note, submit.
4. **hr@example.com**: Issue Review → open the issue → **Return to department** with a comment.
5. **finance@example.com**: the bell shows the return → clear every item and submit.
6. **it@example.com**, then **hr@example.com** (HR custody): clear and submit.
7. The request becomes **Completed** by itself. HR/admin open it and press **Print report**; admin checks Audit Log.

## E-mail

Every person who has to act gets an e-mail with the request number and a button that opens the request directly.
With `MAIL_MAILER=log` the e-mails are written to `storage/logs/laravel.log`. For real delivery set
`MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION`, `MAIL_FROM_ADDRESS`,
and set `APP_URL` to the address users open, because the links in the e-mail are built from it.
`MAIL_NOTIFICATIONS=false` keeps only the in-app bell.

## Languages

Every screen, message and e-mail is in English and Arabic. The **العربية / English** button in the top bar
(and on the sign-in page) switches the language; the choice is saved on the user, and e-mails go out in the
recipient's saved language. Departments and clearance items have an Arabic name next to the English one
(Departments screen). Translations live in `lang/ar.json` and `lang/ar/*.php`; a test fails if any text in
the code has no Arabic translation.

## Production first admin

Demo users are not seeded when `APP_ENV=production`. Create the first administrator with:

```
php artisan app:create-admin
```

## Notes

- Password reset emails use the mail driver in `.env` (`MAIL_MAILER=log` writes them to `storage/logs/laravel.log`).
- Submit buttons disable themselves on click to prevent double posts; the server-side protection comes with the workflow engine.
