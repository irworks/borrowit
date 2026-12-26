<p><a href="https://oktobyte.com" target="_blank"><img src="https://oktobyte.com/resources/images/borrow-it-logo.svg" width="400" alt="Laravel Logo"></a></p>

## BorrowIt

BorrowIt is a web based application built for rental management of items. It supports the following concepts: 

- Reservations - users can reserve in advance
- Item Stacks - reserve and book larger quantities  
- Permissions - guest, user, manager and admin roles
- QR Code Scanning - items are marked as "booked", when their QR code has been scanned

BorrowIt is built for non-profits and can be used for all kind of items.

## Deployment

BorrowIt can be deployed in two ways:

- [Docker](#docker-deployment) – recommended. Uses the provided `Dockerfile` and `docker-compose.yml` (nginx, PHP-FPM, MySQL).
- [Bare metal](#bare-metal-deployment) – PHP-FPM and a web server installed directly on the host.

Both ways share the same [configuration](#configuration) and [first admin account](#creating-the-first-admin-account) steps.

### Configuration

All app settings are are defined `.env` file, admin-user facing settings are stored in the `settings` table and controllable from the admin UI. 
To start from the template copy the example environment file:

```bash
cp .env.example .env
```

The most important variables:

| Variable | Description |
|---|---|
| `APP_URL` | Public URL of the application, e.g. `https://borrowit.example.com`. Used for links in e-mails. |
| `APP_ENV` / `APP_DEBUG` | Use `production` and `false` in production. |
| `APP_TIMEZONE` | Timezone for opening hours and reservations (default `Europe/Berlin`). |
| `APP_DEFAULT_LOCALE` | Default UI language, `de` or `en` (default `de`). Users can change it in the UI. |
| `APP_LOGO` | Logo shown in the navigation bar. |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | MySQL connection. With Docker Compose, `DB_HOST` must be `mysql`. |
| `MAIL_*` | SMTP server for e-mail verification, password resets and reservation e-mails. |
| `REGISTRATION_ALLOWED` | Enables self-registration. |
| `REGISTRATION_RESTRICTED_DOMAINS` | If `true`, only e-mail addresses of the domains configured in the admin settings can register. |
| `QR_BASE_URL` | Base URL encoded in the item QR codes (default: `APP_URL`). |
| `QR_LOGO_SHOW`, `QR_SUBTITLE_SHOW`, `QR_LOGO_PATH` | Default QR code design. Can be overridden in the admin settings. |
| `TRUSTED_PROXIES` | Comma-separated list of trusted reverse proxies (default `*`). |
| `PUBLIC_PORT` | Docker only: host port the web server is published on. |

Other settings such as the opening hours, the e-mail address for reservation requests, allowed registration domains and the QR code logo are configured at runtime in the admin settings (`/settings`).

### Docker deployment

#### Requirements

- Docker Engine with the Compose plugin (`docker compose`)
- A reverse proxy that terminates TLS in front of the published port (recommended)

#### Setup

1. Get the code and create the configuration:

   ```bash
   git clone <repository-url> borrowit
   cd borrowit
   cp .env.example .env
   ```

2. Edit `.env`. For the bundled MySQL container, set:

   ```dotenv
   DB_HOST=mysql
   DB_DATABASE=borrowit
   DB_USERNAME=borrowit
   DB_PASSWORD=<a-strong-password>
   PUBLIC_PORT=8080
   ```

   The MySQL container uses `DB_PASSWORD` for both the application user and the root user.

3. Create the folders for uploaded files, build the images and start the containers. `UID`/`GID` set the user the containers run as; use the IDs of the host user that owns the folders, so the containers can write to them:

   ```bash
   mkdir -p uploads storage-app
   UID=$(id -u) GID=$(id -g) docker compose build
   docker compose up -d
   ```

4. Generate the application key, write it to `APP_KEY` in `.env` and recreate the backend container so it picks up the new value:

   ```bash
   docker compose exec -u laravel backend php artisan key:generate --show
   # copy the output into APP_KEY=... in .env, then:
   docker compose up -d --force-recreate backend
   ```

5. Run the database migrations and cache the configuration:

   ```bash
   docker compose exec -u laravel backend php artisan migrate --force
   docker compose exec -u laravel backend php artisan config:cache
   docker compose exec -u laravel backend php artisan view:cache
   ```

6. [Create the first admin account](#creating-the-first-admin-account) (prefix the command with `docker compose exec -u laravel backend`).

The application is now available on `http://<host>:<PUBLIC_PORT>`. Point your reverse proxy to this port.

Run artisan commands as the `laravel` user (`-u laravel`), so that cached and generated files stay writable for PHP-FPM. After changing `.env`, recreate the backend container (`docker compose up -d --force-recreate backend`) and run `config:cache` again.

#### Persistent data

| Data | Location |
|---|---|
| Database | Docker volume `mysql` |
| Item images | `./uploads` on the host (mounted into both containers) |
| Custom QR code logo | `./storage-app` on the host (mounted to `storage/app` in the backend container) |

Back up the `mysql` volume (e.g. with `docker compose exec mysql mysqldump ...`) and the `uploads` and `storage-app` folders.

Secrets are never part of the images: `.dockerignore` excludes `.env`, and the backend container receives its configuration via `env_file` at runtime.

#### Updating

```bash
git pull
UID=$(id -u) GID=$(id -g) docker compose build
docker compose up -d
docker compose exec -u laravel backend php artisan migrate --force
docker compose exec -u laravel backend php artisan config:cache
docker compose exec -u laravel backend php artisan view:cache
```

### Bare metal deployment

#### Requirements

- PHP 8.3 or newer with PHP-FPM and the extensions `pdo_mysql`, `gd` (with FreeType, JPEG and WebP support), `zip`, `mbstring`, `xml`, `curl`, `bcmath` and `fileinfo`
- [Composer](https://getcomposer.org/) 2
- Node.js 20.19+ or 22.12+ with npm (only needed to build the frontend assets; can also be done on another machine)
- MySQL 8 (or MariaDB 10.6+)
- nginx (or another web server that can pass requests to PHP-FPM)
- An SMTP server for outgoing e-mails

On Debian/Ubuntu, the PHP part can be installed with, for example:

```bash
apt install php-fpm php-mysql php-gd php-zip php-mbstring php-xml php-curl php-bcmath
```

#### Setup

1. Create the database and a user:

   ```sql
   CREATE DATABASE borrowit CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'borrowit'@'localhost' IDENTIFIED BY '<a-strong-password>';
   GRANT ALL PRIVILEGES ON borrowit.* TO 'borrowit'@'localhost';
   ```

2. Get the code, e.g. into `/var/www/borrowit`, and install the dependencies:

   ```bash
   git clone <repository-url> /var/www/borrowit
   cd /var/www/borrowit
   composer install --no-dev --optimize-autoloader
   npm ci
   npm run build
   ```

3. Configure the application:

   ```bash
   cp .env.example .env
   # edit .env: APP_URL, DB_*, MAIL_*, ...
   php artisan key:generate
   # after every later change of .env, run config:cache again
   php artisan migrate --force
   php artisan config:cache
   php artisan view:cache
   ```

4. Give the PHP-FPM user (here `www-data`) write access to the folders the application writes to:

   ```bash
   mkdir -p public/uploads
   chown -R www-data:www-data storage bootstrap/cache public/uploads
   chmod -R ug+rwX storage bootstrap/cache public/uploads
   ```

5. Configure nginx. The document root must be the `public` folder. Adjust the PHP-FPM socket to your PHP version:

   ```nginx
   server {
       listen 80;
       server_name borrowit.example.com;
       root /var/www/borrowit/public;
       index index.php;

       charset utf-8;
       client_max_body_size 10M;

       add_header X-Frame-Options "SAMEORIGIN";
       add_header X-Content-Type-Options "nosniff";

       location / {
           try_files $uri $uri/ /index.php?$query_string;
       }

       location = /favicon.ico { access_log off; log_not_found off; }
       location = /robots.txt  { access_log off; log_not_found off; }

       error_page 404 /index.php;

       location ~ \.php$ {
           include fastcgi_params;
           fastcgi_pass unix:/run/php/php8.3-fpm.sock;
           fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
       }

       location ~ /\.(?!well-known).* {
           deny all;
       }
   }
   ```

   Enable HTTPS, e.g. with [Certbot](https://certbot.eff.org/), and reload nginx.

6. [Create the first admin account](#creating-the-first-admin-account).

#### Persistent data

Back up the database, `public/uploads` (item images), `storage/app` (custom QR code logo) and the `.env` file.

#### Updating

```bash
cd /var/www/borrowit
php artisan down
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan config:cache
php artisan view:cache
php artisan up
```

### Creating the first admin account

New accounts are created with the role *user* and need a verified e-mail address. If registration is restricted to certain domains, no domain is allowed yet on a fresh installation. Create the first admin account on the command line instead (Docker: prefix the command with `docker compose exec -u laravel backend`):

```bash
php artisan create:user --email=admin@example.org --name=Admin --phone=0123456789 --role=3
```

The command asks for a password; leave it empty to have one generated and printed. Values you leave out are asked for as well, except the role, which defaults to `1`. The e-mail address is marked as verified.

Log in with this account and configure the application in the admin settings (`/settings`): opening hours, e-mail address for reservation requests, allowed registration domains and QR code design. Further users can be promoted to manager or admin in the user overview (`/users`).

Roles: `1` = user, `2` = manager (handles reservations, bookings and returns), `3` = admin (additionally manages users, organisations, inventory and settings).

## AI Notice
Since commit `e7850a83b30659059ed99f5e9abd58a0d79e685a` Claude Code has been used to transform the MVP I've built myself into a "1.0 release". I've built this project in my spare time and would never be able to find the time to finally complete it otherwise.

## License

BorrowIt is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
