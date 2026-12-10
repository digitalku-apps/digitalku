# 30 — E-commerce (online store + point of sale)

Status: draft · 2026-12-05 (the default decisions in §16 — not yet confirmed by the owner)

App: `apps/app-ecommerce`. An online store similar to WooCommerce **plus** a point of sale (POS) with the same stock.
It is not a WooCommerce integration. Free, single-tenant, a ready-to-install zip release (the same as Siakad).
Uses all core features + the Phase 2 modules, `module-payment` (Midtrans, already exists) and
`module-shipping` (new, §9).

Code identifiers (order statuses, table names, routes, permissions) are Indonesian where the product uses them; they are glossed in English where first mentioned.

---

## 1. MVP scope (1.0)

| Area | Contents |
|---|---|
| Catalogue | categories (nested), brands, simple & variable products (attributes → variants), SKU, barcode, weight & dimensions, gallery (module-media), strikethrough price, digital products (downloads) |
| Stock | stock per variant, manage/do not manage stock, low-stock threshold, movement history (in, out, adjustment, sale, return), stock opname |
| Online store | home page, catalogue + filters (category, price, brand, attributes), search, product detail, cart, checkout (guest or account), order status check |
| Customers | self registration (email + verification), login, saved addresses, order history, wishlist, digital product downloads |
| Orders | statuses (§7), online payment (Midtrans) or manual transfer + receipt confirmation, PDF invoice, notes, cancellation & stock return, manual refund |
| Shipping | `module-shipping`: manual rates (flat, per zone, per weight, store pickup) + an optional API driver (Biteship); tracking number & tracking |
| Promotions | coupons (percent/amount, free shipping, minimum purchase, total & per-customer usage limit, period, specific products/categories) |
| Tax | optional VAT/PPN (prices including/excluding tax), one global rate in the MVP |
| POS | full screen, barcode scanning, product search, cart, discount per line/total, optional customer, pay by cash/QRIS/transfer/card (recorded), change, 58/80 mm thermal receipt, shift open/close + cash deposit, returns |
| Reports | sales per day/product/category/channel (online vs POS), stock, coupons, cash per shift; export (module-import-export) |
| Frontend | 3 bundled themes (`classic`, `modern`, `minimal`) in `themes/theme-ecommerce/`; the data contract is in the theme README |
| Installer | store identity, currency (IDR), shipping origin address, demo data (sample products) |

Outside the MVP: multiple warehouses/branches, multi-seller marketplace, subscriptions/recurring products,
points/loyalty, photo product reviews, per-region tax rates, multiple currencies, marketplace sync.

## 2. Code structure

The same as Siakad: the domain code lives inside the app (`app/Shop/...`, namespace `App\Shop\...`), per area
`Katalog`, `Stok`, `Pelanggan`, `Keranjang`, `Pesanan`, `Promo`, `Kasir`, `Laporan`, `Support`.

- Tables: prefix `shop_` (e.g. `shop_products`, `shop_orders`).
- Permissions: `shop.{resource}.{action}`, e.g. `shop.products.update`, `shop.pos.sell`.
- Admin routes `/admin/shop/*` (named `dk.shop.admin.*`); the frontend goes through themes (§12).
- Language: `app/Shop/lang/{id,en,ar}/shop.php`, with exactly the same keys in all three languages.
- `module-shipping` is a separate package (to be used by other apps later); it depends only on core + the contract.

## 3. Roles

| Role | Summary |
|---|---|
| `super-admin`, `admin` | from core |
| `manajer-toko` (store manager) | catalogue, stock, orders, promotions, reports, store settings |
| `staf-gudang` (warehouse staff) | stock, opname, process & ship orders (tracking number) |
| `kasir` (cashier) | POS: sell, returns (limited), open/close their own shift |
| `cs` (customer service) | view orders & customers, limited status changes, notes |

Customers are **not** admin users (§6).

## 4. Catalogue

- **Categories**: name (translatable), slug, parent, image, order, active.
- **Brands**: name, slug, logo.
- Global **attributes** (Colour, Size) with values; a variable product picks attributes → variant combinations.
- **Products**: type `sederhana` (simple) | `bervariasi` (variable) | `digital`; name, slug, description (Tiptap, translatable),
  summary, categories (many), brand, status (`draf` draft, `terbit` published, `arsip` archived), featured, SEO (module-seo).
- **Variants** (a simple product = 1 default variant): a unique SKU, a unique barcode, price, strikethrough price,
  cost price (for profit), weight (grams), dimensions, stock, manage stock yes/no, allow ordering when out of stock.
- **Digital products**: a private file (a non-public disk) or URL; a download limit & link validity;
  a signed link per order item.
- Product & stock import/export (Excel/CSV) through module-import-export.

## 5. Stock

- Movements are recorded in `shop_stock_movements` (variant, ± amount, type, order/opname/return reference, user).
  A variant's stock = the result of movements; it is never changed directly without a movement.
- Stock is **reserved** when an order is created (status `menunggu-bayar`, awaiting payment), and released automatically if the order expires
  (the default payment limit is 24 hours, a setting) or is cancelled.
- The POS reduces stock when a transaction is completed.
- Low stock → a notification to the manager & a dashboard widget.
- Stock opname: count physically per variant → the difference becomes an `penyesuaian` (adjustment) movement.
- Row locking (`lockForUpdate`) at checkout so stock does not go negative on simultaneous purchases.

## 6. Customers

- A `shop_customers` table + a separate `customer` guard (session), login at `/akun/masuk`.
- Self registration with email + email verification; forgot password; can be turned off in settings (guests only).
- Guest checkout is allowed (a setting); a guest order can be linked to the account when registering with the same email.
- Saved addresses (many, one primary), order history, wishlist, downloads.
- Admin: a customer list, detail (orders, total spend), deactivate an account, export.
- Personal data: a customer can delete their account (the orders remain with anonymised data).

## 7. Cart, checkout & orders

- The cart is in the session (guest) / DB (logged-in customer), merged at login.
- Checkout: address → shipping method (§9) → coupon → payment method → summary → create the order.
- Prices, shipping, discounts & tax are recalculated on the server when the order is created; the order stores a copy
  (product name, SKU, price) so it does not change if the product is edited.
- Order number: `INV/{YYYYMMDD}/{sequence}` (the format is in settings).
- **Statuses**: `menunggu-bayar` (awaiting payment) → `dibayar` (paid) → `diproses` (processing) → `dikirim` (shipped) → `selesai` (completed);
  branches: `dibatalkan` (cancelled), `kedaluwarsa` (expired), `dikembalikan` (returned). Digital/store-pickup products skip `dikirim`.
  Every change is recorded (history + audit) and triggers an email to the customer.
- Cancellation by the customer only while `menunggu-bayar`; by an admin at any time before `selesai` (stock returns).
- A PDF invoice/receipt (the dompdf already used by core/Siakad).
- Order status check for guests: order number + email.

## 8. Payment

- **Online**: `module-payment` (Midtrans Snap). The app registers the `shop.order` resolver:
  access = the order owner (a logged-in customer) or the order's secret token (a guest); the amount = the unpaid total;
  `paid()` → status `dibayar`; `failed()`/expiry → release stock.
- **Manual transfer**: a list of bank accounts in settings; the customer uploads a receipt; an admin verifies → `dibayar`.
- **COD**: optional (a setting), paid at `selesai`.
- The POS records payments in the POS transaction (not through a gateway); dynamic QRIS through Midtrans is optional.

## 9. `module-shipping` (a new package)

A general contract so other apps can use it:

- `ShippingDriver` (interface): `rates(Origin, Destination, Parcel): list<Rate>`, optional
  `CreatesShipments` (create a shipment → tracking number) and `TracksShipments` (track a tracking number).
- Built-in drivers:
  - **Manual** (always present): flat, per zone (province/city), per weight (multiples of kg), free above an amount,
    **store pickup**.
  - **Biteship** (optional, active when the API key is filled in; sandbox mode): shipping rates from many couriers, create an order + tracking number, tracking.
- Indonesian region data (province/city/district/postal code) for addresses & zones: from the API driver if active,
  and a built-in region table (an open dataset, packaged in the module) for manual rates.
- Settings: origin address, couriers shown, API key (encrypted, never in logs), shipping markup.
- An order stores the courier, service, shipping cost, tracking number; a tracking page for customers.

## 10. Promotions

- Coupons: code, type (percent / amount / free shipping), value, maximum discount, minimum purchase,
  the products/categories that apply or are excluded, total & per-customer usage limit, period, active.
- One coupon per order in the MVP. Re-validated when the order is created.
- A strikethrough price per variant (with an optional period).

## 11. POS (point of sale)

- A full-screen page in the admin (`/admin/shop/kasir`), optimised for keyboard + barcode scanner
  (a scanner = keyboard input), touch screens, and tablets.
- A shift must be opened (opening cash) before selling; closing a shift: count the physical cash → the difference is recorded.
- Transaction: add items (scan/search), change qty, discount per line/total (a % limit per role), optional customer,
  mixed payment (cash + non-cash), change.
- Receipt: printed through the browser print dialog (58/80 mm CSS), the receipt logo & footer from settings; reprint.
- POS returns: choose a transaction → items → stock returns + cash out (requires the `shop.pos.refund` permission).
- POS transactions are recorded as orders on the `kasir` channel (status immediately `selesai`) so reports are unified.
- Full offline is **not** in the MVP (it needs a connection to the server).

## 12. Frontend & themes

- The `themes/theme-ecommerce/` package contains `classic`, `modern`, `minimal` (presentation-only, spec 05).
- Pages: home (banner, categories, featured/latest products), catalogue, category, search, product detail,
  cart, checkout, order status, account (login, register, addresses, orders, wishlist, downloads),
  static pages, contact.
- A theme receives ready-to-use data (a view model) — it does not query itself; the contract is in the theme README.
- SEO: product & category meta/OG, sitemap, `Product` structured data (JSON-LD).
- The attribution footer comes from core (not removed/obscured).

## 13. Notifications

- Customer: order created, awaiting payment (a reminder), paid, shipped (tracking number), completed, cancelled.
- Admin/manager: a new order, a transfer receipt received, low stock.
- Email (core SMTP); other channels follow.

## 14. Settings → Store

Store identity (name, address, phone, email), currency & format, tax, payment limit, guest checkout,
customer registration, transfer bank accounts, COD, order number format, POS receipt (logo, footer, width),
POS discount limit, default low stock.

## 15. Installer & demo data

Installer steps: store identity, shipping origin address, demo data (about 20 sample products with variants,
categories, coupons, sample customers & orders) that can be deleted (spec 07).

## 16. Default decisions (need confirmation)

1. Customers: a separate table & guard (`shop_customers`, guard `customer`), self registration + guest checkout.
2. Shipping: manual rates are always present + an optional **Biteship** API driver; other drivers can be added.
3. The MVP includes the **POS**, **coupons**, **digital products**. Multiple warehouses/branches are outside the MVP.
4. IDR only in the MVP; one global tax rate.
5. The domain code lives in the app (`App\Shop`, tables `shop_`), not a module; `module-shipping` is a separate module.

## 17. Build order

1. The `apps/app-ecommerce` skeleton (copy the app-siakad-kampus pattern: core, modules, CI matrix, split) + roles & settings.
2. Catalogue (categories, brands, attributes, products & variants, media) + stock & movements.
3. Customers (guard, registration, verification, addresses).
4. Cart & checkout + orders + manual transfer.
5. `module-shipping` (manual + regions) → checkout integration; the Biteship driver.
6. Online payment (the `shop.order` resolver).
7. Coupons & tax.
8. The POS (shift, transaction, receipt, returns).
9. Reports & dashboard.
10. The `classic`/`modern`/`minimal` themes + installer & demo data.
11. Release `app-ecommerce-v1.0.0`.
