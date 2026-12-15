# NTTH Hotel

The project is separated into `frontend/` for browser assets and `backend/` for the Laravel application and server-side code. The standalone HTML pages remain in the existing `Interface/` folder and are intentionally not moved.

- `frontend/assets/` contains the shared CSS, JavaScript, and images used by the standalone HTML pages and the retained PHP pages.
- `backend/` is the Laravel project root. It contains `app/`, `bootstrap/`, `config/`, `database/`, `public/`, `resources/`, `routes/`, `storage/`, `tests/`, Composer files, `.env`, and `vendor/`.
- `backend/legacy/` holds the older customer, staff, include, and PHP endpoint files while the remaining features are migrated.
- The root `.htaccess` keeps existing browser URLs working, maps static assets to their new folders, and blocks direct web access to the backend source tree.

Laravel's documented structure uses `app`, `bootstrap`, `config`, `database`, `public`, `resources`, `routes`, `storage`, `tests`, and `vendor`; it allows application classes to be organized differently as long as Composer autoloading is configured. See the [Laravel directory structure](https://laravel.com/docs/12.x/structure) and [deployment guidance](https://laravel.com/docs/12.x/deployment).

For XAMPP, keep this project directory as the web root so the root rewrite rules can dispatch Laravel, legacy URLs, and `Interface/` pages. Run Composer or Artisan commands from `backend/`, for example `php artisan route:list`.
