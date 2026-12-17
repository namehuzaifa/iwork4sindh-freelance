# iWork4Sindh Freelancing

A marketplace where clients hire freelancers from Sindh and beyond. Laravel 13, MySQL, Blade, plain CSS and JavaScript. There is no build step: the files in `public/assets` are served as they are.

## Set up

Needs PHP 8.3+ (with `gd` and `pdo_mysql`), Composer and MySQL 8.

```sh
# 1. Create an empty database called iwork4sindh_freelance (utf8mb4)
# 2. Check the DB_ lines in .env (copied from .env.example by the next command)
composer setup
php artisan admin:create "Your Name" you@example.com   # prints the admin password once
php artisan serve
```

- Website: http://localhost:8000
- Admin panel: http://localhost:8000/admin
- Sample accounts, for development only: `php artisan db:seed --class=DemoSeeder` (`ali@demo.test`, `mehran@demo.test` and others, password `password1`)

### Email

`MAIL_MAILER=log` writes every email, sign-up codes included, to `storage/logs/mail.log`. For real email set `MAIL_MAILER=smtp` and fill in the host, port, username and password.

### Google sign-in

Set `GOOGLE_CLIENT_ID`, and add every address of the site in Google Cloud console under Clients > Authorized JavaScript origins.

## Tests

Create an empty database called `iwork4sindh_freelance_test`, then run `php artisan test`. The tests never touch the main database.

## Where things are

| Path | What |
|---|---|
| `routes/web.php`, `routes/admin.php` | Website and admin panel addresses |
| `config/marketplace.php` | Lists and limits (experience levels, currencies, exchange rates, upload counts, code expiry) |
| `app/Services` | Sign-up codes, Google check, image storage, profile strength, project search |
| `app/Support/ProfileRules.php` | Validation shared by the profile wizard and editor |
| `resources/views/layouts` | Page shells: `app` (home, profiles, dashboards), `site` (contact, FAQ, legal pages), `auth`, `admin`, all on `base` |
| `public/assets` | CSS, JavaScript, images |
| `freelance/` | The original HTML prototype. Reference only, not served |

Users and admins are separate: two tables, two logins (`web` and `admin` guards).

## Modules

| # | Module | Status |
|---|---|---|
| 0 | Setup | Done |
| 1 | Sign up, log in, email code, Google, password reset | Done |
| 2 | Freelancer and client profiles | Done |
| 3 | Admin panel | Done. Identity checks (KYC) come later |
| 4 | Projects: post, browse, search, save | Done |
| 5 | Find talent, saved talent, invites | Next |
| 6 | Proposals | |
| 7 | Offers and contracts | |
| 8 | Project workspace | |
| 9 | Messages (Pusher) | |
| 10 | Dashboards, notifications, settings | |
| 11 | Remaining admin screens, launch | |

Screens of later modules show a "coming soon" page for now. The platform does not handle payments.

## Before launch

- `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` set to the real HTTPS address, `SESSION_SECURE_COOKIE=true`
- Real SMTP settings, and the domain added in Google Cloud console
- Do not run `DemoSeeder`
- PHP upload limits: `upload_max_filesize` at least 25M and `post_max_size` at least 32M (project attachments)
- Update the exchange rates (`pkr`) in `config/marketplace.php` now and then. They are only used to compare budgets in the Find Work filter
- Settle the rights of the hero photo (see `freelance/assets/images/home/CREDITS.txt`)
