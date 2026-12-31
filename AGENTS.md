# iWork4Sindh Freelancing

Laravel 13, MySQL, Blade, plain CSS and JavaScript. Read `README.md` for setup, structure and the module list.

- The site is built module by module. `freelance/` is the original HTML prototype: copy its design and wording, never edit it.
- Identity checks (KYC): the rules (off, optional, required) are in `App\Support\Identity`; ask it, never `identity_verified_at` alone. Documents are encrypted (`IdentityFiles`), opened only on the admin page that logs it, never emailed, never on a public page, and deleted by `identity:purge`.
- No React and no build step. Assets live in `public/assets` and are linked with `asset_v()`.
- Users (`web` guard, role `freelancer` or `client`) and admins (`admin` guard) are separate. In shared views use `auth('web')` when the page can also be seen by an admin.
- Never put contact details (email, phone) on a public page.
- Profile items are always looked up through their owner, never by id alone. Proposals, offers and contracts likewise: through the signed-in user who sent, received or owns them.
- Give every `throttle:` its own name, e.g. `throttle:10,10,contact`. Without one Laravel counts all forms together.
- In Blade, put an array in a `@php` variable before `@json($var)`: commas inside `@json([...])` break the page.
- Forms that a script sends (`<form>` without `method`) need `onsubmit="return false"`, or a click before the script loads reloads the page and loses the text. Normal forms with passwords or files get `data-keep`: sent in the background, mistakes appear under the fields.
- Names, texts, colours and limits that the owner can change come from `site('key')` (`config/site.php`), never typed into a view. Colours in CSS use the variables (`--primary-500`), not fixed blues. A shape filled with a colour uses `--fill` with `--on-fill` for its text: in dark mode (`dark.css`) `--white` is a dark card and `--primary-500` is light text.
- The undertaking text is in `config/undertaking.php`. Never edit a signed version; add a new one.
- Tell people about events through `App\Support\Notify`, never `notify()` directly: it saves the notice on the site, emails only when the person's settings allow, and never lets a failed email stop the action.
- Do not set `$model->timestamps = false` to keep `updated_at`: it also stops `created_at` and `updated_at` being read as dates. Use a query `update()` instead.
- Every upload field takes its rules from `App\Support\FileRules` (it looks inside the file) and saves through `PrivateFile` or `ImageStore`, never `$file->store()`: that can name a file `.php`.
- Inline scripts are `<script nonce="{{ csp_nonce() }}">`; no `onclick="…"` attributes, browsers refuse both (`App\Support\Csp`). A script from another website has to be added there too.
- Raw SQL takes values only as `?`. In a GET address a list (`?q[]=x`) is dropped, except on the pages named in `DropLists`.
- A contract ends only through `App\Services\EndContract`.
- Before finishing: `php artisan test` and `vendor/bin/pint`.
