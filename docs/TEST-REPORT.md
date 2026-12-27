# CHINA STYLE — Test Report

**Date:** 20 December 2026
**Environment:** Ubuntu 24.04, Apache 2.4 with `.htaccess` (AllowOverride All, mod_rewrite), PHP 8.3 (mod_php), MariaDB 10.11. This matches a typical cPanel stack.
**Method:** each run started from an empty database with a fresh installation via the web installer. Automated HTTP tests (curl + Python) and real-browser tests (headless Chromium, desktop 1440 px and mobile 390 px).

**Result:** all checks passed. No PHP errors or warnings were logged, and no JavaScript errors appeared in the browser.

## Installation
| Test | Result |
|---|---|
| Server requirement check (PHP, pdo_mysql, gd, fileinfo, mbstring, writable folders) | ✅ |
| Weak password and username `admin` rejected | ✅ |
| Install with sample data creates 14 tables, 14 sample products, admin account and config | ✅ |
| Installer locks itself after install | ✅ |
| Installation in a sub-folder (`/sub`): links, assets, sitemap and admin redirects use the sub-folder | ✅ |

## Storefront
| Test | Result |
|---|---|
| Home, shop, category, new arrivals, best sellers, product, checkout, track, policy pages → 200 | ✅ |
| Unknown product / category / page → 404 page | ✅ |
| Search (`/shop?q=`), price filter, sort, live search API | ✅ |
| sitemap.xml lists home, categories, products and policies; robots.txt blocks admin/checkout | ✅ |
| Product page: gallery, option selection, quantity, stock message, Product + Breadcrumb JSON-LD | ✅ |
| Cart drawer: add, change quantity, remove, server-priced subtotal | ✅ |
| Checkout in browser → order placed → confirmation page → cart emptied | ✅ |
| Customer details remembered for next checkout | ✅ |
| Mobile layout (390 px): header, drawer, checkout, sticky buy bar | ✅ |
| Desktop layout matches original editorial design | ✅ |

## Checkout and order processing
| Test | Result |
|---|---|
| Browser-sent price ignored; server price used (৳890 × 2 + ৳70 = ৳1,850) | ✅ |
| Delivery fee from district (Dhaka → inside, Sylhet → outside) | ✅ |
| Validation: name, BD phone (01…, +880… normalised), district, area, address | ✅ |
| Product with options requires an option | ✅ |
| bKash shown only when a bKash number is set in Settings | ✅ |
| Order without CSRF token → 403 | ✅ |
| Double submit with the same key → one order only | ✅ |
| Ordering more than stock → clear “Only N left” message | ✅ |
| **6 simultaneous buyers for the last item → exactly 1 order, stock 0** | ✅ |
| Stock reduced after order | ✅ |
| Confirmation page needs a secret token (wrong token → 404) | ✅ |
| Customer note with `<script>` shown as text (escaped) | ✅ |
| Track order: correct number + phone shows status; wrong phone shows nothing | ✅ |

## Admin panel (64 automated checks, all passed)
| Area | Tests |
|---|---|
| Access control | 5 admin pages + a delete POST redirect to login when signed out |
| Login | wrong password message; lockout after 5 failures; login without CSRF → 403; session ID changes at login; logout ends session |
| Dashboard | KPIs, recent orders, best sellers, low stock, setup reminders |
| Product create | text fields, prices, stock, 2 options (one with price difference and own stock), main image + 2 gallery images (JPG + PNG) |
| Images | stored in `uploads/products/YYYY/MM`, small version created, resized to ≤1600 px, served publicly |
| Validation | duplicate SKU rejected; sale price ≥ regular rejected |
| Upload security | `.php` upload rejected; fake JPG with script rejected; **real JPG with PHP appended is re-encoded and the code removed**; a PHP file placed in `/uploads` returns 403 and does not run |
| Publishing | unpublished product → 404 for public, preview banner for admin; publish/unpublish toggle |
| Delete | refused without CSRF; deletes product and its image files; “Delete all sample products” |
| History | past orders keep product name and price after the product is edited or deleted |
| Orders | Cancel → stock back; Cancelled → Returned does not double-restock; re-open → stock taken again; Delivered COD → Paid; status history; internal notes (escaped); edit address + discount → total recalculated |
| Search and export | filter by status + name; search by phone; date range; CSV export with headers |
| Customers | list, search, history page |
| Settings | save; announcement, WhatsApp button and hero image appear live; new delivery fee used at checkout; `javascript:` link rejected |
| Reviews | published review appears on homepage (HTML escaped); section hidden when no reviews |
| Newsletter | subscribe API + admin list |
| Account | weak new password rejected |
| Password reset | page 404 without flag file; with flag file resets the password, deletes the flag and closes the page; new password works |

## Security spot checks (HTTP)
`/config/config.php`, `/config/`, `/app/bootstrap.php`, `/app/views/home.php`, `/storage/logs/`, `/install/schema.sql`, `/docs/`, `/.htaccess`, `/uploads/`, `/admin/_inc/layout.php` → all **403 Forbidden**.

## Not tested here
- Live hosting with LiteSpeed or PHP-FPM. The `.htaccess` uses only standard directives with `IfModule` guards, so it should behave the same, but confirm after upload by opening `/config/config.php` (it must show 403).
- External images and fonts (Unsplash sample photos, Google Fonts) were blocked in the test environment, so placeholders and system fonts were shown. They load normally on the internet.
- Real Meta Pixel / GA4 delivery needs your real IDs. Use Meta Events Manager → *Test events* after entering the Pixel ID.

---

## Version 3 — UI/UX enhancement (December 2026)

Tested on Apache + PHP 8.3 + MariaDB, Chromium at 390×844 (phone) and 1366×860 (desktop).

**Upgrade of an existing database.** Started from a v2 database that had orders: the new columns and table were removed, `db_version` was deleted, and the address was set to the old default. On the first page load (3 visitors at the same time):
- the schema was upgraded once;
- order and product counts were unchanged;
- empty contact settings were filled in;
- an existing Instagram URL was kept.

**Colour photos / option SKU / recommendations (41/41 checks).** Tested through the real admin form:
- a product with Black and White options and 2 photos uploaded in each row;
- option SKUs saved and uppercased;
- photos linked to the right colour; the "Shows for" menu re-links them;
- recommendations saved in order.

On the product page:
- Black shows only black photos and White only white;
- each swatch uses the colour's first photo;
- price and SKU update per colour;
- the product is never recommended to itself.

In cart and checkout, the White photo and name appear. The order item stores "White", `CS-BAG-01-WHT`, ৳1,999 and the white photo, and White's own stock dropped from 3 to 2. The admin order page shows the colour and SKU. Deleting an option keeps its photos (ON DELETE SET NULL).

**Brand, contact and speed.**
- Logo and favicons (ico, 32px, Apple touch, 192/512 manifest) are served.
- There are no Google Fonts requests: Inter and Poppins are self-hosted and preloaded.
- Footer phone uses `tel:`, email uses `mailto:`, and the Facebook link is correct.
- The WhatsApp link is `wa.me/8801794706173` with the requested greeting.

**Regression.** The full original suite passes:
- install, installer lock, order, duplicate ignored, server-side total, CSRF 403;
- 6 parallel buyers for 1 item → exactly 1 order;
- 64/64 admin checks;
- no PHP errors.

**Mobile.**
- No horizontal overflow on the home page or checkout at 390px.
- The sticky Add to Cart / Order Now bar doesn't cover the WhatsApp button (raised above it), and the button is hidden on the phone checkout so it can't cover Confirm Order.
- There were no JavaScript errors. The only console messages were sample photos from Unsplash, which the test machine can't reach.


---

## Version 4 — orange header, Hot Deals, minimum order rule, simpler checkout (December 2026)

**Hot Deals and offer rules (31/31 checks).**
- Admin settings: a top-bar link like `javascript:` is rejected, and settings save.
- The Offer product tick box saves.
- The top-bar message links to `/offers`; WhatsApp and Facebook buttons are present.
- The Hot Deals card ("UP TO 35%"), menu item, home rail and bold bag button all render.
- `/offers` lists only offer products, with the notice in Bangla digits (৳১,০০০).
- Offer cards have no Order Now; regular desktop cards do.

Bag and checkout:
- A ৳299 offer item alone shows "need ৳701" (Bangla message ৳৭০১), the button "Add ৳701 more to order", and regular-product suggestions.
- The server refuses the order (422).
- Offer + regular ≥ minimum is accepted.
- A regular-only cart has no minimum.
- The delivery area is required. Outside Dhaka is stored as "Outside Dhaka", fee ৳130, no thana.
- The admin order shows the address cleanly.

Rule settings:
- Max-per-item is enforced, and the cart clamps the quantity.
- An empty minimum turns the rule off.
- A custom English notice uses English digits.

Product page: Order Now is hidden for an offer item below the minimum and appears once the bag would reach it. It stays visible for regular items.

**Upgrade.** Started from a v2 database: the offer column was added, the old announcement became top-bar message 2, and orders were unchanged.

**Regression.**
- Install, CSRF, duplicate-order, server-total and race tests pass.
- 64/64 admin checks.
- 41/41 colour-photo checks.
- No PHP errors.

**Mobile (390px).**
- No horizontal overflow.
- On product pages, WhatsApp moves into the sticky buy bar, so the floating bubble never covers buttons.
- Checkout shows the locked box and disables Confirm Order until the minimum is met.
- No JavaScript errors.
