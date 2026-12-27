# CHINA STYLE — Admin Guide

A plain-language guide for running the shop day to day. Sign in at **https://chinastylebd.com/admin/**.

---

## Daily routine (5 minutes)

1. Open **Dashboard**. The orange number next to **Orders** shows how many new (Pending) orders are waiting.
2. Open each Pending order → **Call customer** (or **WhatsApp**) to confirm → set status to **Confirmed**.
3. When you pack it → **Packed**. When the courier takes it → **Shipped** (put the courier tracking number in the note box).
4. When the customer receives it → **Delivered**. Cash on Delivery orders are marked **Paid** automatically.
5. Check **Low Stock** on the dashboard and restock.

---

## Orders

**Orders** lists every order, newest first.

- **Search** by order number (e.g. `CS26-00012`), customer name or phone number.
- **Filter** by status, payment status or date range (From / To).
- **⬇ Export CSV** downloads the orders you are currently viewing. The file opens in Excel or Google Sheets and works for courier bulk-upload sheets.

Open an order to:

| Task | How |
|---|---|
| Change status | *Order status* box → choose → **Update status**. Add an optional note (shown in the history). |
| Cancel an order | Status → **Cancelled**. Stock goes back automatically. |
| Customer returned it | Status → **Returned**. Stock goes back automatically (only once). |
| Verify a bKash/Nagad payment | *Payment* box → **Paid** → enter the TrxID → **Save payment**. |
| Fix the address or phone | *Edit customer & charges* → **Save details**. |
| Give a discount / change delivery charge | Same form. The total updates automatically: subtotal + delivery − discount. |
| Leave a private note | *Internal notes*. Only admins see these. |
| Print an invoice / packing slip | **Print invoice** (choose “Save as PDF” to keep a copy). |

**Order statuses:** Pending → Confirmed → Processing → Packed → Shipped → Delivered (also Cancelled, Returned).

Customers can follow these steps on **Track Order** using their order number and phone number.

> Prices inside an order never change, even if you edit or delete the product later.

---

## Products

**Products → + Add Product**

1. **Name, category, SKU** (product code; a suggestion is filled in), description and details/care.
2. **Prices**: *Regular price* is the normal price. *Sale price* is optional and must be lower; the discount badge appears automatically.
3. **Stock quantity**: it goes down automatically with each order. Set *Stock status* to **Out of stock** to stop sales without changing the number.
4. **Options** (colours, sizes, finishes):
   - Set *Option title* (e.g. “Color”).
   - Click **+ Add option** for each choice (e.g. “Jet Black”, “Tortoise Brown”).
   - *Price difference*: e.g. `100` makes that option ৳100 more expensive. Leave `0` for the same price.
   - *Own stock* (optional): a separate stock count for that option.
   - For colour + size, add one option per combination, e.g. “Black / M”.
   - Untick *Active* to hide an option temporarily; tick *Delete* to remove it.
   - *Option SKU* (optional): a separate code for that colour, e.g. `CS-BAG-01-BLK`. It shows on the product page and in the order when that colour is bought. Leave it empty to use the product SKU.
   - **Colour photos** — *Photos of this option*: choose the real photos of that colour (e.g. all the black bag photos in the “Black” row) and save. Then:
     - the first photo becomes the round colour swatch on the product page;
     - when a customer taps **Black**, the gallery shows only the black photos; when they tap **White**, only the white ones;
     - the chosen colour and its photo go into the cart, checkout and the order.
     A colour with no photos of its own shows the general photos.
   - Already-uploaded gallery photos have a **Shows for** menu. Pick a colour to link the photo to it, or *All options* to show it for every colour.
   - You can upload up to 20 photos per save.
5. **Main image**: square photos look best. JPG, PNG or WEBP up to 5 MB. Big photos are resized automatically.
6. **Gallery images**: add several extra photos at once. To remove one later, tick *Del*. To reorder, change the small number.
7. **Visibility**:
   - *Published*: visible in the shop. Untick to keep it as a hidden draft.
   - *Featured*: shown as “Featured Look” on the homepage hero.
   - *New arrival*: shown in New Arrivals.
   - *Best seller*: shown in Best Sellers.
8. **“You May Also Like” products** (optional): tick up to 12 products to show first under this product. Use the search box to find them. If you tick none, the store automatically shows products from the same category, then best sellers. The product itself is never shown.
9. **Offer product (Hot Deals)** in the Visibility box: tick it to put the product on the Hot Deals page with a DEAL badge. It then follows the minimum order rule (see Settings).
10. **Save Product**, or **Save & Preview** to see the product page. Admins can preview hidden drafts; customers cannot see them.

On the products list you can **Publish/Unpublish**, **Delete** (asks for confirmation), or tick several products and use **With selected**.

**Sample products** from the installer are labelled **SAMPLE**. Remove them all with **Delete all sample products**.

---

## Categories

**Categories** lets you rename Sunglasses and Watches, add new ones (e.g. “Bags”), change the order, set the homepage image and hide a category. A category can only be deleted when it has no products.

---

## Customers

A customer record is created automatically from the phone number at checkout. **Customers** shows each customer's total orders, total spent and last order date. Open a customer to see their full order history and keep private notes.

---

## Reviews

The homepage reviews section appears only when you publish at least one review. Add **genuine** customer feedback (from Facebook, WhatsApp, etc.) under **Reviews → Add a review**. Do not invent reviews: it is misleading to customers and against Facebook/Google advertising rules.

---

## Subscribers

Emails collected from the homepage “Stay in Style” box. **⬇ Export CSV** to import them into an email tool such as Mailchimp or Brevo.

---

## Hot Deals (offers) — how it works

1. Give the product a **Sale price** (for the discount badge) and tick **Offer product (Hot Deals)**.
2. In **Settings → Hot Deals & offer rules**, set **Minimum order for offer products**, e.g. `1000`. Leave it empty to have no minimum.
3. Optional: **Max of each offer item per order**, e.g. `2`, so one customer can't buy all the discounted stock.
4. Customers adding only offer items see "আরও ৳৭০১ এর প্রোডাক্ট যোগ করুন" with a progress bar and suggested products. Checkout opens once the bag reaches the minimum.
   - Regular products count toward the minimum; delivery charge doesn't.
   - A bag with only regular products never has a minimum.
5. You can change every message. Write `{min}` for the minimum and `{need}` for the amount still missing. Amounts appear in Bangla digits in Bangla messages.

Point the orange top bar at the deals: in **Settings → Orange top bar**, write a message (e.g. "ডিসকাউন্ট প্রোডাক্ট দেখতে ক্লিক করুন →") and set its link to `/offers`.

## Settings

| Section | What it changes |
|---|---|
| Orange top bar | Up to 3 rotating messages, each with an optional link (`/offers`, `/category/bags`, or an https:// address) |
| Hot Deals & offer rules | Minimum order for offer products, max per item, offer page title/subtitle and all offer messages |
| Store & contact | Store name, logo (the China Style logo is built in; upload only to replace it), WhatsApp number + greeting message (floating WhatsApp button), phone, email, address, support hours |
| Delivery charges | Inside Dhaka / Outside Dhaka rates and optional free-delivery minimum. Dhaka district = inside rate; all other districts = outside rate. |
| Payment methods | Fill in a bKash or Nagad number to offer manual Send Money at checkout. Leave empty to hide it. Cash on Delivery is always on. |
| Homepage hero | Badge, heading, description, hero photo |
| Promotional banner | Turn on/off, label, heading, text, button text and link, photo |
| Social media | Facebook, Instagram, TikTok links (footer) |
| Search engines & tracking | Homepage title/description, **Meta Pixel ID**, **Google Analytics 4 ID**. Tracking loads only when an ID is entered. It sends PageView, ViewContent, AddToCart, InitiateCheckout and Purchase (Purchase only after the order is saved). |
| Policies | Shipping, returns, privacy and terms pages |

Click **Save & Publish Settings**. Changes appear on the website immediately.

---

## Admin accounts

- **Change your password** at any time. Use at least 10 characters with letters and numbers.
- **Add admin**: give staff their own login rather than sharing yours. Remove it when they leave.
- After 5 wrong passwords for a username, sign-in is blocked for 15 minutes.
- You are signed out automatically after 2 hours without activity.
- Lost password? See “Reset a lost admin password” in `README.md`.
