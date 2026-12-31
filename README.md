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
- Sample accounts, for development only: `php artisan db:seed --class=DemoSeeder` (`ali@demo.test`, `mehran@demo.test` and others, password `password1`).
  Mehran has proposals to review and a contract with Sana, whose first milestone is waiting for review; Ali has a bid with milestones and an invitation to answer

### Email

`MAIL_MAILER=log` writes every email, sign-up codes included, to `storage/logs/mail.log`. For real email set `MAIL_MAILER=smtp` and fill in the host, port, username and password.

### Live chat (Pusher)

Messages work without any setup: an open chat page asks for new messages every few seconds. For instant delivery create a Channels app at pusher.com, then set `BROADCAST_CONNECTION=pusher` and fill in `PUSHER_APP_ID`, `PUSHER_APP_KEY`, `PUSHER_APP_SECRET` and `PUSHER_APP_CLUSTER` (`ap2` is Mumbai, the nearest to Pakistan). Pusher only carries a "new message" signal: the text itself never leaves the site. The browser library is in `public/assets/vendor/pusher`.

### Google sign-in

Set `GOOGLE_CLIENT_ID`, and add every address of the site in Google Cloud console under Clients > Authorized JavaScript origins.

## Tests

Create an empty database called `iwork4sindh_freelance_test`, then run `php artisan test`. The tests never touch the main database.

## Where things are

| Path | What |
|---|---|
| `routes/web.php`, `routes/admin.php` | Website and admin panel addresses |
| `config/site.php` | Everything a super admin can change under Website in the admin panel, with its original value |
| `config/undertaking.php` | The undertaking both sides sign, by version and language |
| `config/marketplace.php` | Lists and limits (experience levels, currencies, exchange rates, upload counts, code expiry) |
| `app/Services` | Sign-up codes, Google check, image storage, profile strength, project, talent and service search |
| `app/Services/Admin` | The numbers of the admin panel: people, earnings, dashboard |
| `app/Support` | Validation shared between forms (`ProfileRules`, `FileRules` for attachments), `Notify` (who is told about what) and small helpers for money, months and phone numbers |
| `resources/views/layouts` | Page shells: `app` (home, profiles, dashboards), `site` (contact, FAQ, legal pages), `auth`, `admin`, all on `base` |
| `resources/views/components` | Shared pieces of pages. Filters: `filters` (search bar and panel), `filter-group`, `filter-pills`, `country-filter`; the numbers in them come from `App\Support\FilterCounts`. Admin lists use `admin/search` |
| `public/assets` | CSS, JavaScript, images |
| `freelance/` | The original HTML prototype. Reference only, not served |

Users and admins are separate: two tables, two logins (`web` and `admin` guards).

## Modules

| # | Module | Status |
|---|---|---|
| 0 | Setup | Done |
| 1 | Sign up, log in, email code, Google, password reset | Done |
| 2 | Freelancer and client profiles | Done |
| 3 | Admin panel | Done |
| 4 | Projects: post, browse, search, save | Done |
| 5 | Find talent, saved talent, invites | Done |
| 6 | Proposals: apply, review, shortlist, withdraw | Done |
| 7 | Contracts: the client accepts a bid | Done |
| 8 | Project workspace: milestones, files, activity, ending a contract with feedback | Done |
| 9 | Messages, live with Pusher | Done |
| 10 | Notifications (on the site and by email), settings, two-step login, reviews on profiles | Done |
| 11 | Admin contracts and reviews, security review, launch preparation | Done. Going live needs the server details |
| 12 | Services: fixed-price packages that clients order | Done |
| 13 | Identity verification (KYC), checked by admins | Done. Starts as optional |

**Admin panel.**

- *People*: freelancers and clients, each with a list to search and sort by bids, contracts, milestones and money, and one page per person with tabs for all of it. Tabs above the lists show who is online, suspended, or has not finished signing up. Suspend, reactivate, "mark email as verified" and the public profile are buttons in the list and on the person's page (`<x-admin.person-actions>`).
- *Work*: projects (with the freelancer that was hired), bids, contracts, earnings, milestones & payments, services. A super admin can read a contract's chat to settle a complaint; each read is logged.
- *Earnings* (`App\Services\Admin\Earnings`) lists what each project earned, with a total, per project, freelancer or client, and between two dates. "Earned" is the sum of approved milestones: the website moves no money. Hourly contracts have no milestones, so nothing is recorded for them. Totals over several currencies are also shown in rupees, using the exchange rates of the settings.
- Amounts of several currencies are shown as one number in rupees, with the original amounts in small print under it (`Money::total()` and `Money::parts()`).
- *Light or dark*: the moon in the top bar, here and on the website for logged-in people. One choice for everything, in the cookie `fl_theme` that `Theme::isDark()` reads; `app.js` applies it again after "Back" and in other open tabs. The colours are other values for the tokens of `main.css`, in `dark.css`; what belongs only to the panel is at the end of `admin.css`. A new style with a fixed colour needs a dark version there.
- *Trust*: reports, reviews (hide one with a reason), contact messages.
- *Website*: settings, SEO, custom code, categories, skills. *Admins* and the activity log.
- *Activity log*: what freelancers and clients do (logins, profile changes, projects, bids, milestones, services, reports) and, in a second tab, what admins do. Code records a step with `UserActivity::record()` or `AdminActivity::record()`; the steps of a contract come from `Contract::record()`. Chat messages are not in it. Entries of users are deleted after a year (Site settings > Marketplace); those of admins stay.

Moderators see everything except settings, SEO, custom code, admins, the activity log, the downloads and chats.

**Website settings.** Name, contact details, notice bar, logo, colours, fonts, texts of the home page, FAQ, terms, privacy, exchange rates and limits are changed in the admin panel, not in files. `config/site.php` describes each setting and holds its original value; the table `site_settings` only has what an admin changed. Read one with `site('key')`, a picture with `app(App\Support\Site::class)->image('key')`. A new line in `config/site.php` is enough for a new field. A setting with `config` replaces that config value on every request, so it also works after `php artisan optimize`.

- *Colours and fonts* (`App\Support\Theme`) become CSS variables on the page. A main colour on which white text cannot be read is refused.
- *SEO* (`App\Support\Seo`): title, description and "show in search engines" of every page, templates for profiles, projects and services, Google and Bing verification, Analytics, `robots.txt` and `sitemap.xml`. A page made from what people enter calls `Seo::with([...])` at the top of its view.
- *Custom code* (`App\Support\CustomCode`): CSS, JavaScript and tags for the whole website. Saving asks for the password, the version before is kept, and none of it loads in the admin panel, so a mistake can always be undone there.

Freelancers choose who can see their profile (`visibility`: everyone, signed-in users only, or only the clients they work with or sent a bid to). The introduction video is a YouTube link, not an upload. A portfolio project has its own page and its own editor (`public/assets/js/portfolio.js`): details, preview, thumbnail; the server cuts the thumbnail (`ImageStore::thumbnail()`). Linked accounts are only links the freelancer typed: the site does not check them, and says so.

A "Pakistan only" project (`talent_scope`) is shown only to freelancers whose profile says they are based in Pakistan, and to its client. Every list of projects uses `Project::open()->shownTo($viewer)` and every single project `isVisibleTo($viewer)`. The country is what the freelancer entered; who checks an identity sees it next to the document.

A project with a hired freelancer is open only to its client and that freelancer (`Project::isVisibleTo()`). Everyone else is sent to Find Work.

**Services.** A freelancer describes work they do often, with 1 to 3 packages (price, delivery days, revisions), pictures and questions (`App\Models\Service`). Services belong to the profile: the freelancer manages them under Edit profile, and clients see them in a section of the profile. A separate list of all services (`/services`, the menu, the home page) is a switch in Site settings, off by default. When a client orders a package, `ServiceOrderController` posts a project that is reserved for that freelancer (`projects.for_freelancer_id`) and sends an invitation. From there it is the normal flow: the freelancer answers with a bid that is already filled in, the client accepts it, both sign, and only then the contract and the chat start. The project keeps a copy of the package as it was ordered (`Project::isReserved()`), so later changes to the service do not touch it. Nobody else sees a reserved project. If the freelancer says no, the client can open it to all freelancers. Lists of open projects must leave reserved ones out (`whereNull('for_freelancer_id')`).

**Numbers on a freelancer.** Jobs done, rating and "Top rated" come from finished contracts and visible reviews, never from what the freelancer typed: `FreelancerProfile::withStats()` for lists and `App\Services\FreelancerFacts` for the profile page. The limits for "Top rated" are in `config/marketplace.php`. The home page shows freelancers rated 4 and up, in full rows of three, once there are at least three; until then the most complete profiles.

**Undertaking.** The freelancer signs the "Freelancing User Undertaking" with a bid, the client when accepting it; contracts from before it existed ask each side to sign. The text (English, Urdu, Sindhi) is in `config/undertaking.php`. Never edit a version that people have signed: add a new one and set `current`. The form is `<x-undertaking>`, a signature is drawn (saved as the lines of an SVG path) or typed, and the date is the server's. Both sides and admins can open it as one A4 page to print or save as PDF; a signature is never shown to anyone else.

**Identity verification (KYC).** Freelancers and clients send a CNIC (both sides) or a passport, the details on it and a selfie from the camera at `/identity`; an admin compares them under Trust > Identity checks and approves or says what to correct. Site settings > Marketplace has the switch, and `App\Support\Identity` is the only place that reads it:

- *Off*: nothing about it is shown.
- *Optional* (the start): a verified person gets the “Identity verified” badge, nothing else changes.
- *Required*: a freelancer has to send the documents before the first bid, and a contract starts only when both sides are verified. Running contracts are never stopped.

Super admins can open documents, and moderators only when "Identity documents" is switched on for them on the Admins page. Opening them is written in the activity log. The same document on another account is shown to the admin, and one that belongs to a suspended account cannot be approved. The name on the account cannot be changed while documents are being checked or after they were approved. The check is done by people: it cannot tell whether NADRA really issued a card.

The platform does not handle payments: a bid and its contract only record the agreed amount, and "earnings" on the freelancer dashboard are the milestones clients approved.

## Security

- **Uploads:** every file field uses `App\Support\FileRules`. `App\Rules\SafeFile` looks inside the file: the content must be what the name says, without PHP code, macros or programs, also inside a ZIP. Files are kept outside `public` under a random name with an ending from our own list, and only the site hands them out. Pictures on public pages are drawn again (`ImageStore`). It is not a virus scanner; ClamAV on the server would add that.
- **SQL:** all queries go through Eloquent or have `?` for values. Sorting and columns are chosen from fixed lists, never taken from the address.
- **Scripts:** the `Content-Security-Policy` header (`App\Support\Csp`) lets browsers run only our own scripts. JavaScript or HTML under Website > Custom code, or Google Tag Manager, switches that rule off on the public pages.
- **Logins:** limits per person, address and account, email codes (optional) for users and admins, and other browsers are logged out when the password changes. An admin who cannot get in: `php artisan admin:create "Name" email --reset` prints a new password.
- **Identity documents:** pictures and details are encrypted with `APP_KEY` (`App\Services\IdentityFiles`), so a copy of the files or the database alone shows nothing. Without that key they cannot be read again: keep a copy of it, apart from the backups. `identity:purge` deletes pictures, name, number and date of birth 30 days after the decision (`identity_days` in Site settings) and keeps the result, the last 4 characters and a code that recognises the same document.
- `tests/Feature/SecurityTest.php` tries these attacks. `composer audit` lists known weaknesses in packages; run it every month.

## Going live

Any host with PHP 8.3+, MySQL 8 and SSH works: a VPS, or shared hosting (cPanel) that allows Composer and a cron job. Point the domain's web root at the `public` folder, never at the project folder.

```sh
git clone https://github.com/namehuzaifa/iwork4sindh-freelance.git && cd iwork4sindh-freelance
composer install --no-dev --optimize-autoloader
cp .env.example .env && php artisan key:generate      # then fill in .env, see below
php artisan migrate --force
php artisan db:seed --force                           # categories, skills, countries and cities (not DemoSeeder)
php artisan storage:link
php artisan admin:create "Your Name" you@example.com  # prints the admin password once
php artisan optimize
php artisan launch:check                              # lists anything still missing
```

In `.env`:

- `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://your-domain`, `SESSION_SECURE_COOKIE=true`
- `DB_` lines for the live database
- `MAIL_MAILER=smtp` with the mail server's host, port, username and password, and `MAIL_FROM_ADDRESS` on your domain
- `QUEUE_CONNECTION=database`, so pages do not wait for the mail server
- `GOOGLE_CLIENT_ID`, with the live address added in Google Cloud console under Authorized JavaScript origins
- The `PUSHER_` keys and `BROADCAST_CONNECTION=pusher` for instant chat (optional)
- `TRUSTED_PROXIES` only when the site sits behind Cloudflare or a load balancer: its addresses, or `*`. Without it the limits on logins and forms count every visitor as the proxy

One cron job, every minute, sends queued emails, ends finished contracts (`contracts:end-finished`, every hour: all milestones approved a week ago, `auto_end_days` in Site settings > Marketplace) and runs the daily jobs: old email codes, activity of users after a year, notifications of users and admins after 10 days (`notifications_keep_days`), freelancers whose "Not available until" date has come (`freelancers:available-again`), identity documents 30 days after the decision (`identity:purge`), and the messages and chat files of a contract's chat 30 days after the contract ended (`chats:purge`; both sides see the date in the closed chat, and `chat_keep_days` in `config/marketplace.php` sets the days). Without the cron, emails stay in the queue and old chats are never deleted:

```
* * * * * cd /path/to/iwork4sindh-freelance && php artisan schedule:run >> /dev/null 2>&1
```

Also:

- The web server needs to write to `storage` and `bootstrap/cache`
- PHP upload limits: `upload_max_filesize` at least 25M and `post_max_size` at least 32M (project, proposal, workspace and chat attachments)
- MySQL listens to the server itself only (`bind-address = 127.0.0.1`), or the firewall closes port 3306
- On nginx, add `location ~* ^/storage/.*\.(php|phtml|phar) { deny all; }`: it does not read the `.htaccess` files that do this on Apache and LiteSpeed
- HTTPS certificate (Let's Encrypt is free). On HTTPS the site tells browsers to use it for a year (`Strict-Transport-Security`)
- Back up the database and `storage/app` every day
- Never run `DemoSeeder` on the live site: its accounts share a public password

To update the live site later:

```sh
git pull && composer install --no-dev --optimize-autoloader && php artisan migrate --force && php artisan optimize
```

Now and then:

- Update the exchange rates in the admin panel, under Site settings > Marketplace. They are only used to compare amounts in different currencies: the budget filter of Find Work, the rate filter and sorting of Find Talent, and the rupee totals of the admin panel
- Settle the rights of the hero photo before launch (see `freelance/assets/images/home/CREDITS.txt`)
