# Backend

This directory is the Laravel project root. Install dependencies and run Artisan commands from here. `.env`, Composer files, `vendor/`, the Laravel source directories, and writable `storage/` all belong to this project root.

`legacy/` contains older PHP pages and endpoints. The root `.htaccess` routes their existing public URLs here without exposing this backend directory directly. New web controllers, API controllers, middleware, requests, Eloquent models, services, and Blade views belong in their Laravel directories.
