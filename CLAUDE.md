# iWork4Sindh Freelancing

Laravel 13, MySQL, Blade, plain CSS and JavaScript. Read `README.md` for setup, structure and the module list.

- The site is built module by module. `freelance/` is the original HTML prototype: copy its design and wording, never edit it.
- KYC (identity checks) is postponed. Do not build it until the owner asks.
- No React and no build step. Assets live in `public/assets` and are linked with `asset_v()`.
- Users (`web` guard, role `freelancer` or `client`) and admins (`admin` guard) are separate. In shared views use `auth('web')` when the page can also be seen by an admin.
- Never put contact details (email, phone) on a public page.
- Profile items are always looked up through their owner, never by id alone.
- Give every `throttle:` its own name, e.g. `throttle:10,10,contact`. Without one Laravel counts all forms together.
- In Blade, put an array in a `@php` variable before `@json($var)`: commas inside `@json([...])` break the page.
- Screens of later modules are the `pages.coming-soon` routes at the end of `routes/web.php`. Replace the route when its module is built.
- Before finishing: `php artisan test` and `vendor/bin/pint`.
