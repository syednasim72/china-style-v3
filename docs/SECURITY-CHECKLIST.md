# CHINA STYLE — Security Checklist

## Built into the code

| Protection | How it is implemented |
|---|---|
| SQL injection | Every query uses PDO prepared statements with emulated prepares off (`app/db.php`). |
| XSS | All output goes through `e()` (htmlspecialchars). JSON embedded in pages uses hex-escaped `js_json()`. The JS cart escapes all text with `esc()`. |
| CSRF | Session token on every admin form and every admin POST (`admin/_inc/init.php`). Order and newsletter APIs require an `X-CSRF-Token` header. Session cookie is `SameSite=Lax`. |
| Admin authentication | `password_hash()` / `password_verify()` (bcrypt, auto re-hash). Session ID regenerated at login, logout and password change. HttpOnly cookie, Secure on HTTPS, strict session mode. 2-hour idle timeout. |
| Brute force | 5 failed attempts per username / 10 per IP → 15-minute block. Unknown usernames take the same time to check as real ones. |
| No default password | The installer forces you to choose a password (10+ characters, letters + numbers), rejects the username `admin` and rejects the password published in the old demo. |
| Admin access | Every admin page and export starts with `require_admin()`. The admin API returns 401 when signed out. There is no unauthenticated admin endpoint. |
| Price tampering | The browser sends only product ID, option ID and quantity. Prices, delivery charge and totals are calculated on the server from the database. |
| Stock integrity | Orders run in a transaction with `SELECT … FOR UPDATE` row locks. Tested: 6 simultaneous buyers for 1 item → exactly 1 order. |
| Duplicate orders | Each checkout carries a unique idempotency key (stored with a UNIQUE index). The button disables while submitting. |
| Order privacy | Confirmation pages need a 128-bit secret token. Order tracking needs order number **and** phone. Tracking is rate-limited (20 / 10 min per IP) and shows only the district, not the full address. |
| File uploads | Extension whitelist (jpg/png/webp), MIME check with `finfo`, `getimagesize` check, 5 MB and 40-megapixel limits. **Every image is re-encoded with GD**, which removes hidden code. Files get random names and are stored in dated folders. |
| Upload folder | `uploads/.htaccess` turns off PHP and blocks script, HTML and SVG files. Tested: a `.php` file placed there returns 403 and does not run. |
| Private folders | `app/`, `config/`, `storage/`, `docs/`, `admin/_inc/`, dot-files and `.sql/.md/.log` files return 403 (root `.htaccess` plus a deny `.htaccess` in each folder). |
| Database credentials | Only in `config/config.php` (chmod 640, blocked from the web). Never sent to the browser. |
| Installer | Locks itself once `config/config.php` exists. The dashboard reminds you to delete `/install`. |
| Password reset | Works only while `storage/RESET_PASSWORD` exists (only possible with cPanel access) and deletes that file after use. |
| CSV export | Cells beginning with `= + - @` are prefixed to prevent spreadsheet formula injection. |
| Security headers | `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy`, `Permissions-Policy`, HSTS on HTTPS. Admin pages are `no-store` and `noindex`. |
| Errors | `display_errors` is off in production. Errors go to `storage/logs/php-error.log`. |
| Spam | Newsletter has a honeypot field and rate limit. Orders are limited to 15 per hour per IP. |

## Your go-live checklist

- [ ] Installer finished, and the **`install/` folder deleted**
- [ ] **SSL active** (AutoSSL) and the force-HTTPS lines in `.htaccess` un-commented
- [ ] Admin password is unique (not used on Facebook, email, etc.)
- [ ] Each staff member has their own admin account
- [ ] `config/config.php` has `'debug' => false`
- [ ] Sample products deleted and real products added
- [ ] WhatsApp, phone, delivery charges and policies filled in Settings
- [ ] Placed one real test order end to end (checkout → admin → Delivered), then cancelled it
- [ ] Weekly database backup scheduled (cPanel → Backup)
- [ ] PHP version kept up to date in cPanel (8.2+ recommended)
- [ ] Sitemap submitted in Google Search Console

## Known limits (by design)

- bKash/Nagad are **manual** (customer sends money and enters the TrxID; you verify it). There is no automatic payment gateway, because that needs a merchant account and API keys.
- No automatic SMS or email is sent when an order is placed. Check the dashboard (the Orders badge shows Pending count) or ask a developer to add SMS (e.g. an SSL Wireless or BulkSMSBD API) later.
- The inside-Dhaka rate applies to **Dhaka district**. Edit the delivery charge on an individual order if a Dhaka-district address needs the outside rate (e.g. Savar or Keraniganj, if your courier charges more).
