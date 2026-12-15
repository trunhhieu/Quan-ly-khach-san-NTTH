# Transitional legacy code

These classes use global PHP names and direct PDO access. They remain here temporarily so existing customer/staff pages and the Laravel authentication adapter can keep working while their behavior is migrated.

- `Controllers/`: controller used by the legacy authentication adapter.
- `Models/`: PDO models used by legacy authentication and staff code. Laravel Eloquent models are in `app/Models`.
- `Services/`: legacy booking, email, pricing, and staff business logic. New Laravel services belong in `app/Services`.

Do not add new application features here. Move behavior into namespaced Laravel classes and update the compatibility callers before removing any of these files.
