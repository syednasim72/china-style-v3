# CHINA STYLE — E-commerce Website + Admin Panel

Production-ready online store for **chinastylebd.com** (bags, sunglasses and watches, Bangladesh).

- **Storefront**: mobile-first CHINA STYLE design with the official logo, Inter + Poppins fonts (self-hosted), colour swatches that switch to each colour's real photos, "You May Also Like" recommendations, and a floating WhatsApp button.
- **Backend**: PHP 8.1+ with MySQL/MariaDB through PDO prepared statements.
- **Admin panel**: `/admin` — orders, products with image uploads, categories, customers, reviews, newsletter subscribers, settings, admin accounts.
- **Hosting**: standard cPanel shared hosting. There is no build step, and you don't need Node.js, SSH or a terminal.

---

## Updating a live store (already installed) — version 4

Same steps as below. Push to GitHub, open the site once, and the database upgrades itself. Version 4 adds:

- **Orange top bar.** Up to 3 messages take turns. Each can link to the Hot Deals page, a category or any page, and the bar also has WhatsApp and Facebook buttons. A bigger black bag button shows an orange count. Edit everything in **Admin → Settings → Orange top bar**.
- **Hot Deals.** Tick **Offer product (Hot Deals)** on a product. It then appears on `/offers`, in the orange category card and in the home page rail, with a DEAL badge.
- **Minimum order rule.** Set the amount in **Admin → Settings → Hot Deals & offer rules** (empty = off).
  - A bag with an offer product needs at least that product total. Delivery doesn't count; regular products do.
  - The bag shows a progress bar and suggestions.
  - The server refuses orders that don't meet the rule.
  - All messages are editable with `{min}` / `{need}`.
- **Buttons.**
  - Offer items: Add to Cart only. Order Now appears once the bag would reach the minimum.
  - Regular items: Add to Cart + Order Now (product page and desktop cards).
  - Add to Cart opens the bag with a Checkout button.
- **Simpler checkout.** Mobile number first, then Inside / Outside Dhaka (sets the delivery charge), address, and an optional note. District and thana are no longer asked. Old orders keep their district.

## Updating from version 2 to version 3

Your products, customers, orders and settings stay exactly as they are. **Do not run the installer again.**

1. Copy the new files over your project (or extract `chinastyle-update-v3.zip` into your project folder). **Keep your `config/config.php`.** The update ZIP doesn't contain it.
2. Push to GitHub (`git add . && git commit -m "v3 update" && git push`). The GitHub Action uploads the files to cPanel, the same way as last time.
   Without GitHub: in cPanel → File Manager → `public_html`, upload `chinastyle-update-v3.zip` and choose **Extract**. Overwrite the existing files when asked.
3. Open the website once. The database upgrades itself automatically on the first visit. It only *adds* things:
   - a "which colour" link on product photos;
   - an optional SKU per colour/option;
   - a "recommended products" table;
   - your contact details (WhatsApp/phone 01794706173, admin@chinastylebd.com, address, Facebook page), filled in only where the setting was empty.
4. Press Ctrl+F5 (or clear the LiteSpeed cache in cPanel if you use it) to see the new design.
5. In **Admin → Products → Edit**, upload each colour's photos in its own row (see the Admin Guide, "Colour photos").

If anything goes wrong, the error is written to `storage/logs/php-error.log`. The site keeps working even if the upgrade can't run.

---

## 1. What you need

| Requirement | Where to check in cPanel |
|---|---|
| PHP **8.1 or newer** (8.2 / 8.3 recommended) | *Select PHP Version* or *MultiPHP Manager* |
| PHP extensions: `pdo_mysql`, `gd`, `fileinfo`, `mbstring` | *Select PHP Version → Extensions* (they are on by default on most hosts) |
| MySQL 5.7+ or MariaDB 10.3+ | *MySQL® Databases* |
| Apache with `.htaccess` (mod_rewrite) | Standard on cPanel / LiteSpeed |

The installer checks all of these for you before installing.

---

## 2. Installing on cPanel (step by step)

1. **Upload the ZIP**
   cPanel → **File Manager** → open `public_html` → **Upload** → choose `chinastyle-ecommerce.zip`.

2. **Extract it**
   Right-click the ZIP → **Extract** → extract into `public_html`. Files like `index.php`, `admin/` and `app/` must sit directly inside `public_html`, not in an extra sub-folder. Delete the ZIP afterwards.
   *Tip:* the ZIP contains hidden `.htaccess` files. In File Manager → *Settings* tick **Show Hidden Files** to see them. They are required.

3. **Create the database**
   cPanel → **MySQL® Databases**:
   - *Create New Database*, e.g. `chinastyle` (cPanel turns it into `cpuser_chinastyle`).
   - *Add New User*, e.g. `csuser`, with a strong password (use the generator). Save the password.
   - *Add User To Database* → choose the user and database → tick **ALL PRIVILEGES** → *Make Changes*.

4. **Open the installer**
   Visit `https://chinastylebd.com/install/` (use `http://` if SSL is not active yet).

5. **Enter database details**
   Enter the full database name and user with the prefix (e.g. `cpuser_chinastyle`, `cpuser_csuser`) and the password. The host is normally `localhost`.

6. **Create your admin account**
   Choose a username (anything except `admin`) and a password of at least 10 characters with letters and numbers. **No default password exists**: only the password you choose here works.

7. **Sample products (optional)**
   Leave *Add the 14 sample products* ticked if you want to test the shop first. They are labelled **SAMPLE** in the admin panel and can be removed with one button.

8. **Click “Install CHINA STYLE”**
   The installer creates all tables, saves `config/config.php` and **locks itself**: it refuses to run again while `config/config.php` exists.

9. **Delete the installer**
   File Manager → delete the `public_html/install` folder.

10. **Turn on HTTPS**
    cPanel → **SSL/TLS Status** → *Run AutoSSL*. Once the certificate is active, open `public_html/.htaccess` and remove the `#` in front of the two “force HTTPS” lines.

11. **Configure the shop**
    Go to `https://chinastylebd.com/admin/` → **Settings**. Fill in your WhatsApp number, phone, delivery charges, social links, policies and (optionally) bKash/Nagad numbers, Meta Pixel and GA4.

12. **Add your products**
    Admin → **Products → + Add Product**. When your real products are in, click **Delete all sample products**.

### Installing in a sub-folder
Extract into e.g. `public_html/shop` and enter `https://chinastylebd.com/shop` as the Site URL in the installer. All links adapt automatically.

### Folder permissions
cPanel's defaults (folders 755, files 644) are correct. If the installer reports a folder is not writable, set `config/`, `uploads/` and `storage/` to **755** in File Manager → *Permissions*.

---

## 3. Website addresses

| Page | URL |
|---|---|
| Home | `/` |
| All products / search | `/shop`, `/shop?q=watch` |
| Category | `/category/sunglasses`, `/category/watches` |
| New arrivals / Best sellers | `/new-arrivals`, `/best-sellers` |
| Product | `/product/classic-black-cat-eye` |
| Checkout | `/checkout` |
| Order confirmation | `/order/CS26-00012?t=…` (private link with a secret token) |
| Track order | `/track` (order number **and** phone number required) |
| Policies | `/page/shipping`, `/page/returns`, `/page/privacy`, `/page/terms` |
| Sitemap / robots | `/sitemap.xml`, `/robots.txt` |
| Admin | `/admin/` |

Submit `https://chinastylebd.com/sitemap.xml` in Google Search Console. It updates itself whenever you add products.

---

## 4. Reset a lost admin password (no terminal needed)

1. cPanel → File Manager → open `public_html/storage/` → **+ File** → name it exactly `RESET_PASSWORD` (no extension).
2. Visit `https://chinastylebd.com/admin/reset-password.php`, enter your username and a new password.
3. The `RESET_PASSWORD` file is deleted automatically and the page is closed again.

Without that file the reset page returns “Not found”, so nobody else can use it.

---

## 5. Backups

- **Database**: cPanel → *Backup* → *Download a MySQL Database Backup*, or phpMyAdmin → *Export*. Do this weekly.
- **Files**: download `public_html/uploads/` (product photos) and `public_html/config/config.php`.

To move to a new server, restore the database and the full `public_html`. `config/config.php` holds the database login, so edit it if the database name, user or password change.

---

## 6. Project structure

```
index.php              Storefront router (clean URLs)
.htaccess              URL rewriting + blocks private folders
api/                   cart.php, order.php, search.php, newsletter.php (JSON endpoints)
admin/                 Admin panel pages (every page checks the login)
  _inc/                Admin layout + guards (not web-accessible)
app/                   Application code (not web-accessible)
  bootstrap.php        Loads config, DB, sessions, security headers
  security.php         CSRF, sessions, login, rate limiting
  catalog.php          Product queries
  orders.php           Cart pricing, order creation, stock, status changes
  upload.php           Secure image uploads (validation + re-encoding)
  settings.php         Store settings with defaults
  views/               Storefront templates
assets/css/app.css     Pre-built stylesheet (Tailwind, no CDN, no build needed)
assets/js/store.js     Cart, product page, checkout, search
assets/js/admin.js     Admin helpers (confirmations, previews, option rows)
config/                config.php (created by installer) + config.sample.php
install/               Installer, schema.sql, sample data — delete after install
uploads/               Uploaded images (scripts can never run here)
storage/logs/          PHP error log (not web-accessible)
docs/                  Admin guide, security checklist, test report
```

### For developers
- All SQL uses PDO prepared statements (`db_one`, `db_all`, `db_exec` in `app/db.php`).
- All output is escaped with `e()`.
- Prices are integers in taka. Order totals are always calculated on the server (`order_create()` in `app/orders.php`).
- Order items store their own copy of name, SKU, option and unit price, so editing or deleting a product never changes past orders.
- Stock is reduced inside a transaction with row locks (`SELECT … FOR UPDATE`). Cancelled or Returned orders put stock back exactly once.
- Changing styles: the Tailwind source is `assets/css/src.css`. Rebuild with
  `npx tailwindcss@3 -c tailwind.config.js -i assets/css/src.css -o assets/css/app.css --minify`. You only need this if you add new Tailwind classes; it is not needed for deployment.
- Debug mode: set `'debug' => true` in `config/config.php` **only temporarily** on a test copy. Errors are logged to `storage/logs/php-error.log`.

See `docs/ADMIN-GUIDE.md`, `docs/SECURITY-CHECKLIST.md` and `docs/TEST-REPORT.md`.
