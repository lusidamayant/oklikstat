# OklikStat

OklikStat is the public statistics and PST service directory for BPS Kabupaten Blitar. It uses Laravel 13, Blade, Livewire 4, Filament 5, Spatie Laravel Permission, Filament Shield, Tailwind CSS 4 and Vite 8.

## Local installation after cloning

Open a terminal in the cloned `oklikstat-web` directory containing `artisan`, `composer.json` and `package.json`. These instructions create a **new local SQLite database** with the bundled content. A clone does not include existing accounts, editorial changes or production revision history.

### 1. Check prerequisites

Use PHP 8.4.1 or newer in the 8.4 series, Composer 2, Node.js 22.13+ (or 24 LTS) and npm. Enable PDO SQLite in the PHP CLI. Allow internet access for package installation and the Poppins font download during the Vite build.

```sh
php -v
composer --version
node -v
npm -v
php -r "print_r(PDO::getAvailableDrivers());"
```

The driver list should include `sqlite`. On Windows, run `where.exe php` and `php --ini` if your terminal picks up an older XAMPP installation instead of Herd.

### 2. Install dependencies and configure Laravel

Run each command separately and stop if one fails. These commands work in PowerShell, Command Prompt and Unix shells.

```sh
php -r "file_exists('.env') || copy('.env.example', '.env');"
composer install
composer check-platform-reqs
npm ci
```

In `.env`, set these values. Keep `DB_DATABASE` commented out so Laravel uses `database/database.sqlite`.

```dotenv
APP_NAME=OklikStat
APP_ENV=local
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=sqlite
```

Generate a key **only for a new environment with an empty APP_KEY**. Keep the original key when restoring an existing environment. Never commit `.env`.

```sh
php artisan key:generate
```

### 3. Create and populate the database

Confirm the connection points to a new local database before continuing.

```sh
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan migrate --seed
```

Migrations create the tables, built-in roles and permissions. The seeder loads the website directory, Asisten PST and settings. No separate Shield generation command is needed.

If you already ran `composer setup` on a fresh clone, it runs migrations but skips content seeding. Run `php artisan db:seed` on that empty installation, then continue below. Avoid rerunning `composer setup` on an existing environment because it regenerates the application key.

### 4. Create the first administrator

Replace the example email with your own. Run this in an interactive terminal.

```sh
php artisan oklikstat:admin admin@example.com
```

Enter a password of at least 12 characters at the hidden prompt. This command only works when no administrator exists. Manage additional accounts under **Pengaturan → Akun** in the admin panel.

### 5. Build assets and start the site

```sh
npm run build
php artisan serve --host=127.0.0.1 --port=8000
```

Keep the server running and open the [public website](http://127.0.0.1:8000/) or [admin panel](http://127.0.0.1:8000/admin). Sign in with the account from step 4.

For live CSS and JavaScript updates, run `npm run dev` in a second terminal alongside `php artisan serve`. Continue browsing the Laravel URL. Press Ctrl+C in each terminal to stop the servers.

### 6. Verify the installation

Run these read-only checks in another terminal from the project directory.

```sh
php artisan migrate:status
php artisan oklikstat:verify-website-states
php artisan oklikstat:verify-assistant-states
php artisan oklikstat:verify-settings-states
```

With the current seed data, expect all migrations to show **Ran**, 24 draft and 20 published Website states, five assistant categories and three social media entries in both settings states. On the homepage, search for `penduduk` and confirm **Kependudukan** appears.

## Troubleshooting

| Symptom | Action |
| --- | --- |
| Composer reports an incompatible PHP version or extension | Check `php -v` and `php --ini` in the same terminal. Enable the reported extension in the CLI configuration and retry `composer install`. |
| SQLite reports “could not find driver” | Enable `pdo_sqlite` in the active PHP configuration and repeat the driver check. |
| Laravel still uses a previous database connection | Run `php artisan config:clear` and verify the database settings before migrating. |
| Missing Vite manifest or unstyled homepage | Run `npm ci` and `npm run build`. Check access to Bunny Fonts if the font download fails. |
| Missing Filament styles or scripts | Run `php artisan filament:upgrade` to republish the panel assets normally installed by Composer. |

## Updating an existing installation

Back up the database before applying migrations. After pulling changes, keep the existing `.env`, application key and database. Run `composer install`, `npm ci`, `php artisan migrate` and `npm run build`. Skip initial seeding and first-admin creation. Avoid `migrate:fresh` on a database you want to keep because it drops the tables.
