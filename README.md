# KernelMe

Personal portfolio and blog of Tommaso Venza, built with Laravel.
Live at [tommasovenza.com](https://tommasovenza.com).

It includes:

-   **Home**: introduction, tech stack and projects
-   **Blog**: posts written from a small admin area (login required)
-   **Music**: a photo gallery with a lightbox
-   **Listens**: a dashboard of recent tracks, top artists and top albums from Last.fm, with artist pictures from the Deezer API
-   **Contacts**: a contact form with honeypot and rate limiting; messages are saved to the database and sent by email

---

## Tech stack

| Area     | Tools                                                                  |
| -------- | ---------------------------------------------------------------------- |
| Backend  | PHP 8.2+, Laravel 12, MySQL 8                                          |
| Frontend | Blade, vanilla JavaScript, SCSS, Tailwind CSS 4, Alpine.js, Font Awesome |
| Build    | Vite 7 (Node.js 20.19+ or 22.12+)                                      |
| APIs     | Last.fm, Deezer                                                        |
| Dev env  | Docker Compose (PHP, MySQL, phpMyAdmin)                                |

Alpine.js and Font Awesome are installed with npm and bundled by Vite (no CDN).

---

## Quick start

There are two ways to run the project locally. Pick one:

-   **[Option A — Docker](#option-a--docker)**: you only need Docker and Node.js. PHP and MySQL run in containers.
-   **[Option B — Local PHP and MySQL](#option-b--local-php-and-mysql)**: you need PHP, Composer, MySQL and Node.js installed on your machine.

In both cases Vite (CSS and JS) runs on your machine, not in a container.

### Already set up? Daily commands

| What                      | Docker                                    | Local                    |
| ------------------------- | ----------------------------------------- | ------------------------ |
| Start the app             | `docker compose up -d`                    | `php artisan serve`      |
| Compile CSS/JS (watch)    | `npm run dev`                             | `npm run dev`            |
| Open the site             | http://localhost:8888                     | http://localhost:8000    |
| Open phpMyAdmin           | http://localhost:8081                     | —                        |
| Run an artisan command    | `docker compose exec app php artisan ...` | `php artisan ...`        |
| Stop everything           | `docker compose down`                     | `Ctrl+C` in each terminal |

`docker compose down` keeps the database: data lives in the `dbdata` volume.
Only `docker compose down -v` deletes it.

---

## Option A — Docker

### Requirements

-   Docker with the Compose plugin
-   Node.js 20.19+ (or 22.12+) and npm

### What runs in Docker

| Service      | What it is                                 | Port on your machine |
| ------------ | ------------------------------------------ | -------------------- |
| `app`        | PHP 8.2 running `php artisan serve`        | 8888                 |
| `db`         | MySQL 8.0, database `kernelme`, user `root`, password `root` | 3307 |
| `phpmyadmin` | phpMyAdmin connected to `db`               | 8081                 |

### First setup

```bash
# 1. Clone
git clone https://github.com/tommasovenza/KernelMe.git
cd KernelMe

# 2. Create the env file
cp .env.example .env
```

Open `.env` and set the database for Docker:

```dotenv
DB_HOST=db
DB_PORT=3306
DB_USERNAME=root
DB_PASSWORD=root
```

Then fill in the other values you need (see [Environment variables](#environment-variables)).

```bash
# 3. Start the containers (the first time it builds the PHP image)
docker compose up -d --build

# 4. Install PHP dependencies inside the container
docker compose exec app composer install

# 5. Generate the app key, create the tables and add the starting data
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed

# 6. Make uploaded images public (blog featured images)
docker compose exec app php artisan storage:link

# 7. Install JS dependencies and start Vite (on your machine)
npm install
npm run dev
```

Open http://localhost:8888.

> **Linux user ID.** In `docker-compose.yml` the `app` service runs as `user: "1004:1004"` so that files created in the container belong to you.
> If your user ID is different (check with `id -u` and `id -g`), change that line, otherwise you may get permission errors on `storage/` and `vendor/`.

> **MySQL from your machine.** The database is reachable from your host at `127.0.0.1:3307` (for example with DBeaver or TablePlus).
> Inside Docker, the app reaches it at `db:3306`.

---

## Option B — Local PHP and MySQL

### Requirements

-   PHP 8.2+ with the `pdo_mysql`, `mbstring`, `xml`, `curl` and `zip` extensions
-   Composer 2
-   MySQL 8 (or MariaDB)
-   Node.js 20.19+ (or 22.12+) and npm

### First setup

```bash
# 1. Clone
git clone https://github.com/tommasovenza/KernelMe.git
cd KernelMe

# 2. Install dependencies
composer install
npm install

# 3. Create the env file and the app key
cp .env.example .env
php artisan key:generate
```

Create an empty database called `kernelme` in MySQL, then set the connection in `.env`:

```dotenv
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=kernelme
DB_USERNAME=your_user
DB_PASSWORD=your_password
```

Fill in the other values you need (see [Environment variables](#environment-variables)), then:

```bash
# 4. Create the tables and add the starting data
php artisan migrate --seed

# 5. Make uploaded images public
php artisan storage:link
```

### Run it

In two terminals:

```bash
php artisan serve     # http://localhost:8000
npm run dev           # Vite, recompiles CSS/JS when you save
```

Or in a single terminal, with Laravel's combined script (server, queue, logs and Vite together):

```bash
composer dev
```

> **Switching from Docker to local.** If `public/storage` was created inside the container, it points to `/var/www/...` and does not work on your machine.
> Delete it and run `php artisan storage:link` again.

---

## Environment variables

Besides the standard Laravel values, the project uses these:

| Variable                | Used for                                                                   | Required?                        |
| ----------------------- | -------------------------------------------------------------------------- | -------------------------------- |
| `DB_*`                  | Database connection                                                        | Yes                              |
| `LAST_FM_KEY`           | Last.fm API key for the Listens page ([get one here](https://www.last.fm/api/account/create)) | Only for the Listens page |
| `LAST_FM_SHARED_SECRET` | Last.fm shared secret (not used yet by the code)                           | No                               |
| `ADMIN_PASSWORD`        | Password of the admin user created by `UserSeeder`                         | Yes, before `migrate --seed`     |
| `MAIL_*`                | SMTP server for the contact form                                           | No: with `MAIL_MAILER=log` emails are written to `storage/logs/laravel.log` |

Note: the Last.fm username is set in `app/Http/Controllers/LastFmController.php` (`$user`), not in `.env`.

---

## Admin and blog

There is no registration page. The admin user is created by the seeder:

-   the email is set in `database/seeders/UserSeeder.php`
-   the password is `ADMIN_PASSWORD` from `.env`

Log in at `/login`. Once logged in, the Blog page shows an **Add new** button, and each post shows a **Delete** button.

`PostSeeder` adds a starting post.

---

## Useful commands

```bash
# Reset the database and seed it again (deletes all data!)
php artisan migrate:fresh --seed

# Production build of CSS/JS (output in public/build)
npm run build

# Clear cached config, routes and views
php artisan optimize:clear

# Run the tests
php artisan test

# Watch the logs
tail -f storage/logs/laravel.log
```

With Docker, put `docker compose exec app` before the `php artisan` commands.

---

## Project structure

```
app/
  Http/Controllers/   PostController, ContactController, UserController, LastFmController
  Models/             Post, User, EmailReceived
  Mail/               ContactMail
database/
  migrations/         users, cache, jobs, posts, emails_received
  seeders/            UserSeeder, PostSeeder
resources/
  views/layout/       pages (home, music, contacts, blog/, lastfm/, ...)
  views/components/   banner (flash messages)
  scss/               app.scss + one partial per page
  js/partials/        menu, dark/light mode, music gallery, Last.fm dashboard
routes/web.php        all routes
public/images/        static images (projects, music, tech logos)
```

---

## Troubleshooting

| Problem                                              | Likely cause and fix                                                              |
| ---------------------------------------------------- | --------------------------------------------------------------------------------- |
| Page without styles, or `Vite manifest not found`    | Vite is not running: start `npm run dev`, or run `npm run build` once.            |
| `SQLSTATE[HY000] [2002] Connection refused`          | Wrong `DB_HOST`: `db` with Docker, `127.0.0.1` locally. Check that MySQL is up.   |
| The Listens page shows a JSON error                  | `LAST_FM_KEY` is missing or wrong. Look at `storage/logs/laravel.log`.            |
| Blog images are not shown                            | Run `php artisan storage:link` (see the note on switching from Docker).           |
| `Permission denied` on `storage/` with Docker        | The user ID in `docker-compose.yml` does not match yours (`id -u`).               |
| Changes to `.env` are ignored                        | Run `php artisan config:clear`.                                                   |
