# Laravel Admin Starter Kit

A clean Laravel 11 admin panel to copy when starting a new project. It comes with:

- Session login and logout
- Dashboard
- User management: list, create and delete, with roles `Super Admin`, `Admin` and `Staff`
- Profile page: name, email, password and avatar
- A Bootstrap admin theme with demo pages (UI kit, forms, tables, charts, icons, maps) served from `resources/views/<folder>/<page>.blade.php`

## Start a new project from this kit

```bash
# 1. Copy this folder and rename it, then inside the new folder:
composer install
npm install

# 2. Environment
cp .env.example .env
php artisan key:generate
# edit .env: APP_NAME, DB_DATABASE, DB_USERNAME, DB_PASSWORD

# 3. Database
php artisan migrate --seed

# 4. Run
composer run dev        # or: php artisan serve  +  npm run dev
```

Default login (created by `DatabaseSeeder`): **admin@example.com** / **password**. Change it right after the first login.

## Make it yours

| What | Where |
| --- | --- |
| App name (title, footer) | `APP_NAME` in `.env` |
| Logos / favicon | `public/images/logo-dark.png`, `logo-light.png`, `logo-sm.png`, `favicon.png` |
| Sidebar menu | `resources/views/layouts/partials/sidebar.blade.php` |
| User roles | `User::TYPES` in `app/Models/User.php` |
| Routes | `routes/web.php` |

## Routes

| Method | URI | Name |
| --- | --- | --- |
| GET/POST | `/login` | `login` / `login.post` (guests only) |
| POST | `/logout` | `logout` |
| GET | `/` | `root` (dashboard) |
| GET | `/admin/users` | `admin.users.index` |
| GET | `/admin/users/create` | `admin.users.create` |
| POST | `/admin/users` | `admin.users.store` |
| DELETE | `/admin/users/{user}` | `admin.users.destroy` |
| GET/POST | `/admin/profile` | `admin.profile.edit` / `admin.profile.update` |
| GET | `/{first}/{second?}/{third?}` | demo-page catch-all (keep it last) |

Every route except login needs you to be signed in. Put new routes **above** the catch-all block in `routes/web.php`.
