# Offer Verse BD — online store

A Bangla e-commerce store with an admin panel, built for Facebook-ad traffic and cash-on-delivery orders in Bangladesh.

**Stack:** Laravel 12, Filament 3 (admin), Blade + Bootstrap 5 (storefront), MySQL or SQLite. No Node build step — CSS, JS and fonts are self-hosted in `public/`.

## What it does

**Storefront**
- Home (banners, categories, hot deals, featured, new arrivals), category pages, search, product pages, static pages (about, delivery, return, warranty, privacy).
- Cart and one-page checkout: name, phone, address, inside/outside Dhaka. Cash on delivery by default; bKash and Nagad (with TrxID) can be switched on in Settings.
- **Bundle offers** per product (e.g. 1 pc ৳490, 2 pcs ৳890 free delivery, 3 pcs ৳1250).
- **Ad landing pages** at `/lp/{product-slug}`: headline, feature cards, specs, FAQ and an order form on the same page. Turn on per product in the admin's "Landing page" tab.
- Order tracking (order number + phone), thank-you page.
- Facebook Pixel and Google Tag Manager: PageView, ViewContent, AddToCart, InitiateCheckout, Purchase (once per order).
- Phone numbers are cleaned automatically (`+880 1712-345678`, Bangla digits → `01712345678`). Double-taps on "order" don't create duplicate orders. Order forms are rate-limited per IP.
- Old Quick Shop links (`/public/...`) redirect to the new URLs, so existing ads and shares keep working.

**Admin (`/admin`)**
- Dashboard: today's orders and sales, pending count, 14-day chart, top products, latest orders.
- Orders: status tabs, change status from the list, call / WhatsApp the customer, print invoices (single or bulk), export a courier CSV (Steadfast format), create phone orders by hand.
- Products with bundle offers, landing page content and SEO; categories, banners, pages, admin users.
- Settings: store name, phone, WhatsApp, delivery charges, free-delivery minimum, bKash/Nagad numbers, Pixel ID, GTM ID, new-order email alert.

## Free hosting: GitHub Pages + Google Sheet (current setup)

The live website is the static copy in `docs/`, served free by GitHub Pages. Orders go to a Google Apps Script, which saves them in a Google Sheet (your order admin) and emails you.

| Part | Where | Cost |
|---|---|---|
| Website | GitHub Pages, from `docs/` on `main` | free |
| Orders, alerts, tracking | Google Apps Script + Google Sheet (`apps-script/`) | free |
| Product editor | this Laravel admin, run on your own PC | free |

**Turn it on (once):**
1. GitHub repo → **Settings → Pages** → Source: **Deploy from a branch** → Branch **main**, folder **/docs** → Save. After a minute or two the site is at `https://podenapata-sys.github.io/offer-varsebd/`.
2. Set up the order Sheet: follow [`apps-script/README.md`](apps-script/README.md), then paste the Web app URL into `docs/js/config.js`.

**Changing products, prices or settings:**
1. Run the admin locally (see below), log in at `http://127.0.0.1:8000/admin`, and make your changes.
2. Run `php artisan site:export` to rebuild `docs/`.
3. Commit and push `docs/` (`git add docs && git commit -m "Update products" && git push`). The site updates within about a minute, and order prices within 5 minutes.

Small text fixes can also be made straight in `docs/` on GitHub, but the next export overwrites them, so make lasting changes in the admin.

**Own domain later:** buy the domain, set **Admin → Settings → Website address** to `https://yourdomain.com`, export again (this writes `docs/CNAME`), then point the domain's DNS to GitHub Pages (GitHub → Settings → Pages → Custom domain). Change `SITE_URL` in the Apps Script to match.

## Run it locally

Needs PHP 8.2+ (with the `sqlite3`, `mbstring` and `intl` extensions) and Composer.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Store: http://127.0.0.1:8000 · Admin: http://127.0.0.1:8000/admin
Seeding prints the admin email and password. Locally the password is `password` unless you set `ADMIN_PASSWORD` in `.env`.

Seeding imports the 220 products, 41 categories, product images and banners from the old site.

Tests: `php artisan test`

## Alternative: deploy to cPanel (paid hosting)

1. **Database:** cPanel → MySQL Databases → create a database and user, give the user all privileges.
2. **Upload:** zip the project (without `vendor/`, `.env`, `database/database.sqlite`) and extract it to e.g. `~/offerversebd`. Run `composer install --no-dev --optimize-autoloader` there (cPanel Terminal), or upload `vendor/` from your machine.
3. **Point the domain** to `~/offerversebd/public` (cPanel → Domains → Document Root). If your host can't change it, put the whole project inside `public_html` instead: the `.htaccess` in the project root sends visitors into `public/` and blocks `.env`, `vendor/` and `storage/`.
4. **`.env`:**
   ```
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://yourdomain.com
   DB_CONNECTION=mysql
   DB_HOST=localhost
   DB_DATABASE=...
   DB_USERNAME=...
   DB_PASSWORD=...
   ADMIN_EMAIL=you@yourdomain.com
   ADMIN_PASSWORD=a-long-unique-password
   MAIL_MAILER=smtp   # plus your cPanel email account's SMTP details, for order alerts
   ```
5. Run once:
   ```bash
   php artisan key:generate
   php artisan migrate --seed --force
   php artisan storage:link
   php artisan optimize
   ```
6. Log in at `/admin`, then **Settings**: real phone, WhatsApp, bKash/Nagad, delivery charges, Pixel ID. Remove `ADMIN_PASSWORD` from `.env` afterwards.

If `storage:link` is blocked by the host, create the symlink `public/storage → ../storage/app/public` in File Manager, or ask support.

After changing `.env` or code on the server, run `php artisan optimize` again.

## Deploy without a cPanel Terminal

Use the ready-made upload package (project + `vendor/` + images + `offerversebd-database.sql`):

1. cPanel → **MySQL Databases**: create a database and a user, add the user to the database with ALL PRIVILEGES.
2. cPanel → **phpMyAdmin** → select the new database → **Import** → choose `offerversebd-database.sql` → Go.
3. cPanel → **File Manager** → `public_html` → **Upload** the zip → right-click → **Extract**. (Files must sit directly in `public_html`, not in a subfolder.)
4. Edit `public_html/.env` (enable "Show hidden files" in File Manager settings): fill `APP_URL`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`. `PUBLIC_STORAGE_IN_PUBLIC=true` is already set, so no `storage:link` is needed.
5. cPanel → **Select PHP Version** / MultiPHP Manager: PHP **8.2 or 8.3**, with `pdo_mysql`, `mbstring`, `intl`, `fileinfo` enabled.
6. Open the site, then `/admin`, log in, and change the admin password (top-right avatar → Users).

## Security notes

- Never seed a live server without `ADMIN_PASSWORD` set — without it a random one is generated and printed once.
- Keep `APP_DEBUG=false` in production.
- Product descriptions and page content are cleaned of scripts before display.
