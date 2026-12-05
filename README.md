# Royal Touch Cosmetics — Admin Panel

The back-office for Royal Touch Cosmetics: buying, stock, online orders, wholesale, shop billing (POS), expenses and reports. It shares one database with the customer website, which reads it through the JSON API below.

Laravel 11 · PHP 8.2 · MySQL/MariaDB · Bootstrap admin theme · Excel (maatwebsite/excel) · PDF (barryvdh/laravel-dompdf)

## Setup

```bash
composer install
cp .env.example .env          # set DB_DATABASE, DB_USERNAME, DB_PASSWORD
php artisan key:generate
php artisan migrate --seed    # tables + owner login + default settings + expense categories
php artisan serve
```

Optional sample data to try things out (products, purchases, 30 days of orders and sales):

```bash
php artisan migrate:fresh --seed
php artisan db:seed --class=DemoDataSeeder
```

**Owner login:** `admin@example.com` / `password` — change it on first login (My profile).
Demo staff (only with DemoDataSeeder): `cashier@example.com`, `stock@example.com`, `orders@example.com`, all `password`.

Front-end assets are pre-built in `public/build`. Project styles and scripts that need no build step live in `public/css/royal-touch.css` and `public/js/admin.js`.

Tests use in-memory SQLite and never touch your MySQL data: `php artisan test`

## What's in the admin panel

| Area | What it does |
| --- | --- |
| **Products** | Products with brand, category, photos, and sizes/shades. Each size/shade has its own SKU, barcode, retail price, wholesale price and low-stock alert. Opening stock can be entered when adding a product. |
| **Buying** | Suppliers and purchases. Saving a purchase adds stock as a batch with its cost, batch no. and expiry date. Track what is owed to each supplier and record payments. |
| **Stock** | Stock levels and value, low-stock list, expiring batches, full stock history, and manual adjustments (damaged, expired, count corrections). |
| **Online orders** | Orders from the website (arrive automatically), WhatsApp, Facebook, Instagram, TikTok and phone. Pending → Confirmed → Packed → Dispatched → Delivered, plus Cancelled / Returned. Courier + tracking no., COD collection, packing slip, one-click WhatsApp to the customer. |
| **Wholesale** | Wholesale customers with credit limit and opening balance, invoices at wholesale prices (PDF), payments (auto-applied to oldest invoices), overdue alerts. |
| **Shop billing (POS)** | Barcode billing (scanner types + Enter), cash/card/transfer, change calculation, bill discount, 80 mm thermal receipt, void by a manager. Keys: F2 scan, F9 pay. |
| **Expenses** | Daily expenses by category with receipt photo. |
| **Reports** | Sales by day, profit & loss, top products, stock value, payments due, expiring stock, expenses — each downloadable as Excel or PDF. |
| **Staff logins** | Roles (Super Admin, Manager, Cashier, Stock Keeper, Order Handler, Accountant, Staff) with per-person ticks for which areas they can open. Switched-off logins cannot sign in. |
| **Settings** | Business name, logo, phone, address, WhatsApp number, currency, delivery fee, low-stock and expiry alert defaults, receipt/invoice text. |

### How stock works

- All stock changes go through `App\Services\InventoryService`, which writes a `stock_movements` row and keeps `product_variants.stock_qty` in sync.
- Stock is held in **batches** (`stock_batches`), one per purchase line, each with its cost and expiry date.
- Selling takes from the batch that **expires first** (then the oldest), so the profit report uses the real cost of what was sold.
- Online orders take stock when **confirmed** (pending orders do not hold stock) and put it back if cancelled or returned. Voiding a POS sale or wholesale invoice also puts stock back.
- A purchase can only be deleted while none of its stock has been used.

## Customer website API

Public, no login. Base URL: `{APP_URL}/api`. Only active, published products with stock are returned; cost and wholesale prices are never exposed.

| Method | Endpoint | Notes |
| --- | --- | --- |
| GET | `/settings` | Business name, phone, address, `whatsapp_number` (digits only, for `https://wa.me/{number}`), currency symbol, delivery fee, logo URL |
| GET | `/brands` | Brands that have products in stock |
| GET | `/categories` | Categories with `parent_id` and product counts |
| GET | `/products` | Paginated. Filters: `search`, `brand` (slug), `category` (slug, includes sub-categories), `min_price`, `max_price`, `featured=1`, `sort=newest\|price_asc\|price_desc\|name`, `per_page` (max 60) |
| GET | `/products/{slug}` | Full product: description, images, `variants[]` with `id`, `name`, `price`, `max_qty` |
| POST | `/orders` | Place an order. Body: `customer_name`, `customer_phone`, `shipping_address`, `city`, optional `customer_email`, `customer_note`, `payment_method` (`cod`\|`bank_transfer`), `items: [{variant_id, quantity}]`. Prices come from the database, not the request. Returns `201 {order_no, total, message}` or `422` if something is out of stock. Rate-limited to 10/min per IP. |

Example order:

```json
POST /api/orders
{
  "customer_name": "Dilini Perera",
  "customer_phone": "0771234567",
  "shipping_address": "12 Temple Road",
  "city": "Colombo 05",
  "items": [{ "variant_id": 3, "quantity": 2 }]
}
```

The order appears in **Online orders** as *Pending* with source *Website*.

### Images (fast WebP copies)

Every uploaded picture (JPG, PNG, GIF, BMP) also gets a WebP copy with the same name, e.g. `…/abc123.jpg` → `…/abc123.webp`. The copy is resized to at most 1600 px on its longest side, at quality 80, so it is usually 60–90% smaller. The API returns both:

| Field | WebP field |
| --- | --- |
| `settings.logo` | `logo_webp` |
| `brands[].logo` | `logo_webp` |
| `categories[].image` | `image_webp` |
| `products[].image` | `image_webp` |
| `products/{slug}.images[]` | `images_webp[]` (same order; `null` where there is no copy) |

On the website, use the WebP and keep the original as the fallback:

```html
<picture>
  <source srcset="{image_webp}" type="image/webp">
  <img src="{image}" alt="{name}" loading="lazy" decoding="async" width="600" height="600">
</picture>
```

To create WebP copies for pictures uploaded before this existed: `php artisan images:webp` (add `--force` to remake them all).

## Where things are

| What | Where |
| --- | --- |
| Routes | `routes/web.php` (admin, each area guarded by `module:<name>`), `routes/api.php` (website) |
| Roles & areas | `User::MODULES`, `User::ROLE_DEFAULTS` in `app/Models/User.php` |
| Stock logic | `app/Services/InventoryService.php` |
| Order logic | `app/Services/OrderService.php` |
| Reports | `app/Services/ReportService.php` |
| Sidebar | `resources/views/layouts/partials/sidebar.blade.php` |
| Uploads | `public/uploads/{products,brands,categories,expenses,users,branding}` |
# royal-touch-be
