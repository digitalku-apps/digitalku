# Online Store guide (e-commerce + cashier)

This guide is for **store owners, managers, warehouse staff, cashiers, customer service** and **shoppers**
who use the **Online Store** app (`app-ecommerce`). The general admin features (signing in, 2FA, profile, users,
roles & permissions, general settings, themes, media, backup, updates, system health) are **not repeated here**.
See the [General admin guide](00-general-admin.md).

![Sales dashboard](https://raw.githubusercontent.com/digitalku-apps/app-ecommerce/main/docs/screenshots/admin-dasbor.png)

## Contents

1. [Introduction](#1-introduction)
2. [Built-in roles](#2-built-in-roles)
3. [Getting started](#3-getting-started)
4. [Guide per menu](#4-guide-per-menu)
5. [Main workflows](#5-main-workflows)
6. [The shopper side of the site](#6-the-shopper-side-of-the-site)
7. [Store-specific settings](#7-store-specific-settings)
8. [Notifications](#8-notifications)
9. [FAQ & common problems](#9-faq--common-problems)

---

## 1. Introduction

The Online Store combines an **online store** (the site where shoppers place orders) and a **cashier** (POS, for
direct sales in a physical shop). Both use the **same catalogue and stock**, so goods sold at the cashier immediately reduce the
stock shown on the site, and vice versa.

What you can do:

- Manage the catalogue: nested categories, brands, attributes (e.g. Colour, Size), simple products,
  variable products, and digital products (downloadable files).
- Manage stock per variant, with a history of every change.
- Receive online orders by **bank transfer** (the shopper uploads a receipt), **cash on delivery (COD)**,
  or **online payment** (VA, QRIS, e-wallet, card through Midtrans).
- Calculate shipping (store rates per area/weight, store pickup, or couriers through Biteship).
- Promo coupons, tax (e.g. VAT), PDF invoices.
- A full-screen cashier: shifts, barcode scanning, discounts, split payments, thermal receipts, returns.
- Sales, product, category, coupon, cash-per-shift and stock reports, exportable to Excel.

The store menus in the admin are divided into three groups:

| Menu group | Contents |
|---|---|
| **Sales** | Cashier, Orders, Coupons, Customers |
| **Catalog** | Products, Categories, Brands, Attributes, Stock, Stock history |
| **Store reports** | Reports |

Two other menus come from supporting modules: **Payment transactions** (the Payment/Midtrans module) and
**Shipping rates** (the Shipping module). A menu only appears when your role has its permission.

---

## 2. Built-in roles

The app adds four roles. The core roles `super-admin` and `admin` have all store permissions.
Roles can be changed or added in the Roles menu (see the [General admin guide](00-general-admin.md)).

| Role | What it can do |
|---|---|
| **Store manager** | All store features: catalogue (add/edit/delete/export), stock, orders (including cancelling & marking returned), coupons, customers (including deactivating), cashier (including unlimited discounts and returns), reports & export, and **Settings → Store**. |
| **Warehouse staff** | See products & categories; see and change stock (in, out, adjustment) and export it; see orders and change their status (process, ship, fill in the tracking number, internal notes). Cannot cancel orders. |
| **Cashier** | Use the Cashier screen (open/close a shift, sell, cash in/out); see products, stock and orders. Discounts are limited to the percentage in the settings. Cannot make returns. |
| **Customer service** | See products, stock, customers and orders; change order status, check transfer receipts, write internal notes. Cannot cancel orders and cannot deactivate customer accounts. |

Important notes from the permission rules:

- **Cancelling** an order and marking it **Refunded** need the "cancel orders" permission (default: manager, admin).
- A **return at the cashier** needs the cashier-return permission (default: manager, admin).
- An **unlimited cashier discount** needs the cashier-discount permission (default: manager, admin); other roles are limited by the
  **Cashier discount limit (%)**.
- Anyone who may change orders (including warehouse staff and customer service) can
  **accept/reject transfer receipts**. If you want only managers to verify payments,
  adjust those roles' permissions.
- The **Payment transactions** and **Shipping rates** menus, and **Settings → Payment** and
  **Settings → Shipping**, are by default only for admins. The Store manager does not get them
  automatically; add the permissions in the Roles menu if needed.
- **Customers** (shoppers) are not admin users. They have their own account on the site and cannot sign in to the admin.

---

## 3. Getting started

### 3.1 During installation

The installer shows two store-specific steps:

1. **Store**: Store phone, Store email, WhatsApp number, Transfer accounts, and the **Storefront look**
   (Classic, Modern, Minimal, Atelier, Voltage, Pasar, Bloom or Nest). All can be changed later in Settings.
2. **Shipping address**: the origin address of parcels for calculating courier shipping. It may be skipped and filled in
   later in **Settings → Shipping**.

The installer also offers **demo data** (sample products with variants, categories, brands, the `DEMO10` coupon,
sample customers and orders). Good for learning; delete it before the store opens (see the demo-data section
in the [General admin guide](00-general-admin.md)).

### Setup order after installation

| No | Step | Where |
|---|---|---|
| 1 | The store's name, address, phone, email | Settings → General → Identity |
| 2 | Logo (also used on invoices & receipts) | Settings → Branding |
| 3 | WhatsApp & opening hours | Settings → Store → Store contact |
| 4 | Payment methods: bank transfer accounts, COD, online payment | Settings → Store → Payment (and Settings → Payment for Midtrans) |
| 5 | Payment time limit, guest checkout, customer registration, number formats | Settings → Store → Orders & checkout |
| 6 | Tax (if the store charges VAT) | Settings → Store → Tax |
| 7 | Origin address, store pickup, Biteship | Settings → Shipping |
| 8 | Shipping rates per area/weight | The **Shipping rates** menu |
| 9 | Categories | Catalog → Categories |
| 10 | Brands (optional) | Catalog → Brands |
| 11 | Variant attributes (if there are variable products) | Catalog → Attributes |
| 12 | Products, variants, images | Catalog → Products |
| 13 | Opening stock & adjustments | Catalog → Stock |
| 14 | Low-stock threshold | Settings → Store → Stock |
| 15 | Receipt & cashier discount limit (if using the cashier) | Settings → Store → Cashier |
| 16 | Staff accounts and their roles | The Users menu (see the general guide) |

> Important: the **Shipping** module is active by default. While this module is active, shipping at checkout comes from the
> **Shipping rates** menu (an initial "Regular" rate of Rp15,000/kg for all areas, estimated 2–5 days),
> the store-pickup option, and Biteship. The **Settings → Store → Shipping** card (a fixed rate) is only used when the
> Shipping module is disabled.

> Unpaid orders are cancelled automatically by a scheduled task (every 5 minutes). Make sure the server's cron/scheduler
> is running (see the System section of the [General admin guide](00-general-admin.md)).

---

## 4. Guide per menu

### 4.1 Dashboard

The admin dashboard shows three store widgets (according to permission):

- **Store sales**: Sales today (and the number of transactions), a comparison with Yesterday, and the number of online orders
  **Awaiting payment**, **Transfer receipts** not yet checked, **To process** (status Paid), and
  **To ship** (status Processing).
- **Sales, last 14 days**: a chart of daily sales.
- **Low stock (n)**: the five variants with the lowest stock; if there are none, it says "All stock is OK."

### 4.2 Categories

**Purpose:** grouping products. Categories can be nested (have a parent).

Adding a category:

1. Open **Catalog → Categories**, click **Add category**.
2. Fill in the **Name**. If this is a sub-category, choose the **Parent category**.
3. The **Slug (address)** may be left empty; it will be generated from the name.
4. Fill in the **Description**, **Image**, **Order** and **Active** if needed, then save.

Rules:

- A category that **still has sub-categories** or **is still used by products** cannot be deleted.
- An inactive category is not shown on the site.

### 4.3 Brands

**Purpose:** product brands (optional), which shoppers can use to filter the catalogue.

1. **Catalog → Brands → Add brand**.
2. Fill in the **Name**, **Slug (address)** (may be empty) and **Logo**, then save.

A brand that is still used by products cannot be deleted.

### 4.4 Attributes

**Purpose:** variant axes such as Colour or Size together with their values. They must be created first before setting up
variable products.

1. **Catalog → Attributes → Add attribute**.
2. Fill in the **Name** (e.g. Size). The **Code** may be left empty.
3. Fill in the **Values**, **one value per line** (e.g. S, M, L, XL), set the **Order**, then save.

Rules:

- A value that is **still used by a variant** cannot be removed from the list.
- An attribute that is still used by products cannot be deleted.

### 4.5 Products & variants

![Manage products](https://raw.githubusercontent.com/digitalku-apps/app-ecommerce/main/docs/screenshots/admin-produk.png)

**Purpose:** the catalogue used by the online store and the cashier. Three product types:

| Type | When to use |
|---|---|
| **Simple** | One price and one stock. |
| **Variable** | Several variants (e.g. colour × size), each with its own SKU, price and stock. |
| **Digital** | A file or link that the shopper downloads after paying. Stock is not counted. |

**Adding a simple or digital product**

1. Open **Catalog → Products**, click **Add product**.
2. Choose the **Type**.
3. Fill in the **Product name**, **Category** (more than one is allowed), **Brand**.
4. Fill in the **SKU** (may be empty, generated from the name) and **Price**. For a simple product also fill in the **Weight (grams)**
   (for shipping) and the **Opening stock**.
5. Fill in the **Summary**, **Description** and **Main image** (JPG/PNG/WebP, max. 3 MB).
6. Choose the **Status**: **Draft** (not shown), **Published** (shown on the site) or **Archived**.
   Turn on **Featured product** to highlight it on the home page.
7. Save. You are taken straight to the product page.

**Adding a variable product**

1. Create the product with the Type **Variable** (the steps above; the SKU/price/stock fields do not appear).
2. On the product page, in the **Set up variants** card: tick the attribute values that are sold (e.g. Red, Blue; S, M, L).
3. Click **Create / update variants**. One variant is created for every combination.
4. In the **Variants** card, click **Edit record** on each variant to fill in the **SKU**, **Barcode**, **Price**,
   **Compare-at price**, **Cost price**, **Weight (grams)**, dimensions, **Track stock**, **Allow orders when out of stock** and **Active**.
5. Fill in each variant's stock with the **Change stock** button (see 4.6).

Variant rules:

- At most **200 combinations** per product.
- A new variant copies the price of the first existing variant. At the first creation the price is **Rp0**,
  so always check the prices after creating variants.
- Combinations that are no longer ticked are **deleted**, or **deactivated** if that variant already has a stock history.
- The **Compare-at price** must be higher than the price. The **Cost price** is only for reports and is not shown to shoppers.
- The **Barcode** is used for scanning at the cashier. SKUs and barcodes must be unique.
- Turn off **Track stock** for goods whose stock is not counted (shown as "∞"). **Allow orders when out of stock**
  allows negative stock (pre-order).

The **product page** also contains:

- A summary of price, stock, the number of **Active variants**, and the status.
- **Gallery**: upload up to 12 extra images, **Make main**, or **Delete**.
- **Download file** (digital products only): upload a **File** (stored privately, max. 50 MB) **or** fill in a
  **link**, then the **Download limit** (empty = unlimited) and **Valid for (days)** (empty = forever).
  The download limit is multiplied by the quantity bought; the validity period counts from when the order is paid.
- **Latest stock changes** (the last 10) with a link to the Stock history.
- The **Edit product** button at the top right to change the name, slug, categories, description, image and status.

Tips:

- In the product list, use the **Status**, **Type**, **Category** and **Brand** filters.
- A deleted product does not disappear from old orders; orders keep a copy of the name, SKU and price.

### 4.6 Stock

![Stock per variant](https://raw.githubusercontent.com/digitalku-apps/app-ecommerce/main/docs/screenshots/admin-stok.png)

**Purpose:** viewing and changing each variant's stock. Stock **only changes through recording**, it cannot be
typed in directly, so every change leaves a trail.

The **Condition** column: **Out of stock** (stock 0 or less), **Low** (equal to or below the low-stock threshold),
**OK**, or **Not tracked**.

Changing stock:

1. Open **Catalog → Stock**. Filter by **Condition**, **Category** or **Active** if needed.
2. Click **Change stock** on the variant's row.
3. Choose the **Type**:
   - **In**: goods arrive, fill in the **Quantity**.
   - **Out**: goods damaged/lost/used, fill in the **Quantity**.
   - **Adjustment** (stocktake): fill in the **Counted quantity** from the warehouse count. The system records the difference.
4. Fill in a **Note** (e.g. a delivery-note number), then save.

Rules:

- Stock cannot be reduced below zero, unless the variant is allowed **Allow orders when out of stock**
  (message: "Insufficient stock …").
- An online order **reserves stock immediately** when it is created. Stock returns if the order is cancelled, expires,
  or is returned.
- The low-stock notification is sent **once**, when stock drops past the threshold (see section 8).

### 4.7 Stock history

**Catalog → Stock history** shows all stock changes: **Time**, SKU, product, **Type**
(Opening stock, In, Out, Adjustment, Sale, Return, Order cancelled), **Quantity**, **Stock after**,
**Note** and **By**. The history **cannot be changed or deleted**. Filter by Type, SKU or date;
export it if you have the stock-export permission.

### 4.8 Orders

**Purpose:** all orders, from both the online store and the cashier, newest on top.

The order list can be filtered by **Status**, **Channel** (Online store / Cashier), **Payment**, date,
and **Receipt pending** (a transfer that needs checking). Click the number or **Open** to see the details.

**Order statuses**

| Status | Meaning | Can change to |
|---|---|---|
| Awaiting payment | The order was created, not yet paid. Stock is reserved. | Paid, Cancelled (Expired only by the system) |
| Paid | Payment received. | Processing, Cancelled, Done (only orders without shipping) |
| Processing | Being prepared/packed. | Shipped, Cancelled, Done (only orders without shipping) |
| Shipped | The parcel has been handed to the courier. | Done, Refunded |
| Done | The order is complete. | Refunded |
| Cancelled / Expired / Refunded | A final status. Stock is returned. | — |

Status rules:

- Only the valid next statuses appear in the **New status** choice.
- An order that is shipped to an address must pass through **Shipped** before **Done**. **Store pickup** orders
  and orders containing only digital products do not need to be shipped.
- Changing to **Shipped** on an order that has an address **requires a Tracking number**.
- An order containing only digital products automatically becomes **Done** as soon as it is paid.
- A **COD** order is **Processing** as soon as it is created; it is considered paid when it is marked **Done**.
- **Cancelled** and **Refunded** return the stock; cancellation/expiry also returns the coupon allowance.
  A refund to the shopper is done **manually** outside the system.

**The order details page** contains:

- A summary of **Status**, **Total**, **Paid**, **Payment**.
- The **Items** breakdown, shipping cost, discount (with the coupon code), tax, total.
- **Transfer receipts** (transfer orders), **Online payment status** (online-payment orders), or the **Cashier** card
  (cashier transactions, with a **Print receipt** link).
- The **History** of every status change, who did it (shopper, admin, system), and its note.
- **Change status**, **Buyer** (a link to the customer record if registered), **Shipping** (address, weight, tracking number,
  tracking), and **Internal note**.
- The **Download invoice (PDF)** button at the top right.

**Verifying a transfer receipt**

1. Filter **Receipt pending** in the order list, then open the order.
2. In the **Transfer receipts** card, click **View receipt** to download the photo/PDF.
3. Match it against the **bank statement**: sender name, amount, date. If the amount differs from
   the bill, the **Differs from the bill** marker appears.
4. Click **Accept** (confirm) if it matches. The order becomes **Paid**.
5. If it does not match, fill in the **Reason for rejection** then click **Reject**. The shopper receives an email and can upload again.

**Shipping an order and filling in the tracking number**

1. Open an order with the status **Paid**, choose **New status: Processing**, click **Save status**.
2. When the parcel is ready, choose **Shipped**, fill in the **Tracking number**, then **Save status**.
3. If you use Biteship and the courier supports it, the **Book waybill** button appears in the Shipping card.
   This button books the shipment with the courier (the cost is billed by the shipping provider) and fills in the tracking number.
4. If the tracking number can be tracked, the Shipping card shows **Track shipment**.
5. After the parcel is received, change it to **Done**.

Tips:

- The **Note to the buyer** when changing status is included in the notification email.
- The **Internal note** is only visible to staff; the tracking number can also be saved/corrected from this card.

### 4.9 Customers

**Purpose:** the list of shopper accounts registered on the site.

- Columns: Name, Email, Phone, email-verification status, Status (Active/Disabled), number of Addresses,
  Last login, Registered. Filter by status and verification.
- **Open** shows a summary of **Orders**, **Total spent**, **Average order**, **Last order**
  (calculated from paid orders, including the cashier), the 20 latest orders, addresses, wishlist and downloads.
- **Deactivate** blocks the customer's login; orders and other data stay. **Activate** opens it again.
- Export the customer list if you have the export permission. Use it for marketing only according to the customers' consent.

### 4.10 Coupons

**Purpose:** promo codes for a price discount or free shipping. One coupon per order, only in the online store
(the cashier does not use coupons).

1. **Sales → Coupons → New coupon**.
2. Fill in the **Coupon code** (letters, digits, `-`, `_`; stored in capitals) and **Notes** (shown to the shopper).
3. Choose the **Type**:
   - **Percent**: fill in a **Value** of 1–100; limit it with **Maximum discount** if needed.
   - **Fixed amount**: fill in the **Value** in rupiah.
   - **Free shipping**: covers the shipping cost; **Maximum discount** = the limit of shipping covered.
4. Optional: **Minimum spend**, **Only products**, **Only categories** (including subcategories),
   **Except products**, **Except categories**, **Total usage limit**, **Limit per customer**,
   **Starts**, **Ends**.
5. Make sure **Active** is on, then save.

Rules:

- The minimum spend is calculated **only from the products it applies to**.
- The limit per customer is counted per account, or per email for guests.
- A cancelled/expired order returns the usage allowance.
- A free-shipping coupon only applies to shipped orders (not store pickup).
- A coupon that **has been used** cannot be deleted; deactivate it instead.
- The Status column: **Active**, **Disabled**, **Scheduled** (not yet started), **Ended**.

### 4.11 Tax

Tax is set in **Settings → Store → Tax** (see section 7). One rate applies to all products,
in both the online store and the cashier. Every order stores the rate at the time it was created, so changing the rate does not change
old orders. The tax line appears at checkout, on invoices, receipts and order details, e.g. "VAT 11% (included)".

### 4.12 Cashier

**Purpose:** a full-screen view for direct sales, optimised for the keyboard, barcode scanners and touch screens.
Open it from the **Sales → Cashier** menu. The arrow at the top left (**Back to admin**) returns to the Orders page.

**Opening a shift**

1. Count the money in the drawer as the starting float.
2. Fill in the **Opening cash**, click **Open shift**. Each user can only have one open shift.

**Making a transaction**

1. Scan a barcode or type a name/SKU in the search box then press **Enter**. An exact barcode/SKU goes straight into
   the cart; if the search finds just one result, it also goes straight in. Or click a product card in the search results.
2. Change the quantity with the − / + buttons or type the number; click ✕ to delete a line.
3. Optional: fill in a **Discount** per line and/or an **Order discount** (rupiah).
4. Optional: find a registered customer (name/email/phone). Without a customer, the transaction is in the name of "Walk-in customer".
5. Fill in the payment: choose the method (**Cash**, **QRIS**, **Bank transfer**, **Debit/credit card**) and the amount.
   **Exact cash** fills the cash amount with the total. **+ Another method** adds a row for split payments.
   For non-cash you can fill in a **Reference** (e.g. an approval number).
6. Check the **Change** (or **Remaining** if it is not enough), write a note if needed, click **Pay now (F9)**.
7. The receipt window opens and the print dialog appears automatically.

Shortcuts: **F2** = search, **Enter** = add, **F9** = pay.

Rules:

- A non-cash payment must not exceed the total; **change is given only from cash**.
- The discount (lines + order) is limited by the **Cashier discount limit (%)** of the subtotal, except for roles with the free-discount permission.
- QRIS/card/transfer payments at the cashier are **only recorded**, not processed through a gateway.
- A cashier transaction is recorded as an order with the **Cashier** channel and the status **Done**, numbered according to the cashier format
  (default `POS/{Ymd}/{urut}`), and it reduces stock immediately.

**History & reprinting receipts:** the **History** button shows the last 30 transactions of this shift with a **Print** link.
A receipt can also be reprinted from the order details (the Cashier card → **Print receipt**).

**Cash in/out:** the **Cash** button, choose **Cash in**, **Cash out** or **Cash drop**, fill in the **Amount** and
**Note**, click **Save**. Cash out and drops must not exceed the cash that should be in the drawer.

**Returns** (if you have the return permission):

1. Click **Return**, type the transaction number (POS/...), click **Search**.
2. Fill in the quantity returned per item (at most the remainder not yet returned).
3. Choose the refund method and fill in the **Return reason**, click **Save return**.

Return rules: only for cashier transactions with the status Done; stock returns; the return value is calculated proportionally
(including discounts); a cash return comes out of your shift's drawer (it must be sufficient). If all items are returned, the transaction
becomes **Refunded**.

**Closing a shift**

1. Click **Close shift**. A summary appears: Opening cash, Transactions, the total per method, Change, cash movements, and **Expected cash**.
2. Count the money in the drawer, fill in the **Counted cash**, and add a note if there is a difference.
3. Click **Close shift** and confirm. The system shows the **Cash difference**. The next sales need a new shift.

### 4.13 Reports

**Purpose:** **Store reports → Reports** contains six tabs: **Sales**, **Products**, **Categories**, **Coupons**,
**Cash per shift**, **Stock**.

1. Choose the period with **From**/**To** or the quick buttons **Today**, **7 days**, **30 days**, **This month**, **Last month**.
2. Choose the **Channel**: All channels, Online store, or Cashier.
3. Open the tab you want. **Export XLSX** downloads the tab that is currently open (needs the report-export permission).

How figures are calculated:

- Calculated from paid orders (Paid through Done) by **order date**.
  Cancelled, expired, unpaid and fully refunded orders are not counted.
- **Net sales** = sales − cashier returns.
- The Products tab: best-selling products by sales after returns. The Categories tab: a product in several categories is counted in each of them.
- The Cash per shift tab: shifts opened in that period together with the cash difference.
- The Stock tab: the **current** stock condition and the stock value based on the cost price.
- The default period is the last 30 days, at most one year.

### 4.14 Payment transactions (Payment module)

**Purpose:** a list of all online payments through Midtrans: Time, Order ID, Type (store orders are shown as
"Store order"), Amount, Status (Pending, Paid, Expired, Failed, and others), Method.

- Open the details to see the breakdown, status history, and the last notification from Midtrans.
- **Re-check status** asks Midtrans for the latest status and applies it. Once paid, the order automatically
  becomes **Paid**.
- The Midtrans keys and mode are set in **Settings → Payment** (section 7).

### 4.15 Shipping rates (Shipping module)

**Purpose:** the store's own rates per area and weight, used while the Shipping module is active.

1. Open the **Shipping rates** menu, click **Add rate**.
2. Fill in the **Service name** (shown to the shopper, e.g. "Regular") and the **Service code** (lowercase letters/digits/hyphens).
3. Choose the **Province** and **Regency/city** (leave empty for all areas or a whole province).
4. Fill in the **Fixed fee**, **Fee per kg** (weight is rounded up per kg, minimum 1 kg), **Free from order total**
   (leave empty if there is none), **Estimate**, **Order** and **Active**.

Rule: rates with the **same code** are treated as one service for different zones; for one code, the one used is the
**most specific** zone that matches (city → province → all areas). Example: the code `reguler` for all areas
Rp20,000/kg, plus the code `reguler` for your city at Rp8,000/kg.

---

## 5. Main workflows

### 5.1 An online order with manual transfer

1. The shopper checks out choosing **Bank transfer**. The order is created with the status **Awaiting payment**,
   stock is reserved, and the shopper receives an email with the account list and the payment time limit.
2. Staff receive the **New order placed** notification.
3. The shopper transfers, then on the order page fills in the **Upload transfer receipt** form and clicks **Send receipt**.
4. Staff receive the **Transfer receipt uploaded** notification, check the bank statement, then **Accept** or **Reject** (4.8).
5. After **Paid**: change to **Processing** → **Shipped** (fill in the tracking number) → **Done**. The shopper gets an email at every change.
6. If the shopper does not pay by the time limit, the order automatically becomes **Expired** and the stock is released.
   Orders whose receipt is **still being checked** are not expired.

### 5.2 An online order with online payment (Midtrans)

1. The shopper chooses **Pay online (VA, QRIS, e-wallet, card)** then **Place order**; they are sent straight to the Midtrans page.
2. If the payment page fails to open, the shopper returns to the order page and can press **Pay now** later.
3. After it is paid, the status automatically becomes **Paid** and staff receive the **Online payment received** notification.
4. Continue as in the transfer flow: Processing → Shipped → Done.
5. If money arrives **after** the order expired/was cancelled, the system records it in the order history and
   notifies staff ("needs follow-up"). Refund the money or handle it manually.

### 5.3 COD and store-pickup orders

- **COD**: the order is **Processing** straight away; ship it (Shipped + tracking number) then **Done** when the money is received.
- **Store pickup**: no shipping cost and no address. After it is paid, change to **Processing**, then **Done** when it is collected.

### 5.4 Sales at the cashier

Open a shift → scan goods → discount (if needed) → pay → print receipt → repeat → close the shift with a cash count (4.12).

### 5.5 Returns

- **Cashier transactions**: do it from the Cashier screen → **Return** (4.12). Stock returns and the money out is recorded in the shift.
- **Online orders**: a manager changes the status to **Refunded** (from Shipped or Done). Stock returns automatically;
  the refund to the shopper is done manually. For orders not yet shipped, use **Cancelled**.

### 5.6 Low stock

1. When a variant's stock drops to the **Low-stock threshold** or below, staff who manage stock receive the
   **Low stock** (or "Out of stock") notification.
2. The **Low stock** widget on the dashboard shows the list; in **Catalog → Stock**, filter **Condition: Low/Out of stock**.
3. After the goods arrive, record **Change stock → In**.

---

## 6. The shopper side of the site

![Store home (Classic theme)](https://raw.githubusercontent.com/digitalku-apps/app-ecommerce/main/docs/screenshots/home.png)

### 6.1 Browsing products

- **Home**: featured products, new products, categories.
- **Products** (the catalogue): search, **Sort by** (Newest, Lowest price, Highest price, Name A–Z), and **Filters**
  brand, Min/Max price, **In stock only**.
- A category page shows the products in that category.

![Catalogue with filters](https://raw.githubusercontent.com/digitalku-apps/app-ecommerce/main/docs/screenshots/katalog.png)

- The product page: gallery, price (and compare-at price), **Choose a variant**, **Quantity**, **Add to cart**,
  **Save to wishlist**, description, related products.

![Product page](https://raw.githubusercontent.com/digitalku-apps/app-ecommerce/main/docs/screenshots/produk.png)

### 6.2 Registering and signing in

1. Click **Register**, fill in Full name, Email, Phone number, Password, and tick agreement to the terms & conditions.
2. Open the email and click **Verify email**. The account, wishlist and downloads pages can only be opened after the email is verified.
3. Sign in through **Sign in**. Forgot your password: **Forgot password** → **Send link** → create a new password.

Notes:

- Registration can be turned off by the store (Settings → Store → Orders & checkout).
- After the email is verified, earlier orders made as a guest with the same email automatically join the account.
- A cart filled as a guest is merged into the account when signing in.
- In **My account** shoppers can edit their profile (changing the email needs re-verification), **Change password**,
  manage addresses (maximum 20, one **Main address**), and **Delete account**.

### 6.3 Cart and checkout

1. In the **Cart**, change the quantity then **Update cart**, or **Remove** an item. Click **Proceed to checkout**.
2. Fill in the **Buyer details** (name, email for guests, phone number).
3. **Shipping**: fill in the **Shipping address** (or choose a saved address), press **Calculate shipping** to see
   the courier options and rates, then choose one. The store-pickup option needs no address.
4. **Coupon**: type the code then **Apply**; **Remove** to cancel.
5. Choose the **Payment**: Bank transfer, Cash on delivery (COD) or Pay online (whichever are available according to the store settings).
6. Fill in a **Note to the seller** if needed, check the **Order summary**, click **Place order**.
7. The order page opens. **Keep this page's address**: anyone who has the link can see the order.

If guest checkout is turned off, the shopper is asked to sign in or register first. Prices, shipping, discounts and tax are recalculated
by the system when the order is created.

### 6.4 The order page and tracking an order

The order page shows the status, details, history, tracking number & tracking, and buttons according to the situation:

- **How to pay** and the **Upload transfer receipt** form (transfer orders awaiting payment). A receipt is a photo/PDF,
  max. 4 MB; a next receipt can only be sent after the previous one has been checked.
- **Pay now** (online-payment orders not yet paid and not past the time limit).
- **Cancel order**: only while the status is still **Awaiting payment**.
- **Download invoice (PDF)**.
- The **Downloads** list for digital products that have been paid.

Lost the link? Open **Track order**, fill in the **Order number** and the email used when ordering.
Shoppers with an account can also open **My account → Orders**.

### 6.5 Wishlist and downloads

- **Wishlist**: click **Save to wishlist** on the product page; see it in **My account → Wishlist**. Only for signed-in shoppers.
- **Downloads**: **My account → Downloads** (or the order page) contains a **Download** button with the remaining quota and validity period.
  The status can be **Download limit reached**, **Download period ended** or **Not available** (the order is unpaid,
  cancelled, or the file was deleted).

### 6.6 Appearance choices (themes)

There are three themes, which can be chosen during installation or changed any time in **Settings → Appearance**:

| Theme | Style |
|---|---|
| **Classic** (`classic`) | A department store: a dark top bar, a large search box, a brand-coloured category bar, bordered cards. |
| **Modern** (`modern`) | A sticky header, a brand-gradient hero, rounded controls, cards with soft shadows. |
| **Minimal** (`minimal`) | Black-and-white and airy, the store name centred, hairlines, large typography. |
| **Atelier** (`atelier`) | Fashion: a centred wordmark, an oversized serif headline beside one portrait product, categories as a typographic index, tall unframed photos. Porcelain, aubergine and oxblood. |
| **Voltage** (`voltage`) | Tech and gadgets: a dark header with a wide search bar, a hero spotlighting one product on grid paper, categories as a filter bar, spec-sheet cards. Graphite, signal blue and amber. |
| **Pasar** (`pasar`) | Food and everyday goods: a green sticker-style hero, round photo categories, the price on a yellow tag on each photo. Leaf green, chilli and turmeric. |
| **Bloom** (`bloom`) | Beauty and skincare: soft pastels, the featured product in an arch frame, tinted category pills, arch-topped cards with centred text. Plum, mulberry and sage. |
| **Nest** (`nest`) | Home and furniture: a showroom hero with a gallery-style tag, room-tile categories, landscape cards with a short description. Concrete, walnut and brass. |

Options shared by all themes: **Hero title**, **Hero tagline**, **Hero image** (a 4:3 ratio is recommended),
**Show store highlights**, **Show announcement bar** and **Announcement text**. All themes support phone view.

![Phone view](https://raw.githubusercontent.com/digitalku-apps/app-ecommerce/main/docs/screenshots/mobile.png)

---

## 7. Store-specific settings

### 7.1 Settings → Store

Needs the "Store settings" permission (default: store manager, admin).

| Card | Fields | Meaning |
|---|---|---|
| **Store contact** | WhatsApp number, Opening hours | WhatsApp for the **Chat on WhatsApp** button on the site (e.g. +6281234567890). Opening hours one line per day/range. The name, address, phone and email come from General → Identity. |
| **Orders & checkout** | Payment time limit (hours) | Default 24 (1–720). An order unpaid after this limit is cancelled automatically (Expired) and its stock released. |
| | Allow guest checkout | On by default. Shoppers can order without an account. |
| | Allow customers to register | On by default. Shoppers can create their own account (with email verification). |
| | Order number format | Default `INV/{Ymd}/{urut}`. `{Ymd}` = the date, `{urut}` = the daily sequence number (required). |
| **Payment** | Transfer accounts | One account per line, e.g. "BCA 1234567890 a.n. Toko Contoh". **Leave empty to turn off manual transfer.** |
| | Cash on delivery (COD) | Off by default. A COD order is processed immediately. |
| | Online payment | On by default, but it only appears at checkout when the Payment module is active and Midtrans has been set up. |
| **Tax** | Charge tax, Tax name, Rate (%) | Off by default; the name "PPN" (VAT), rate 11 (decimals allowed). |
| | Product prices already include tax | On: the tax is shown without adding to the total. Off: the tax is added on top of the price. |
| | Shipping is also taxed | If on, shipping (after discounts) is part of the tax base. |
| **Cashier** | Cashier transaction number format | Default `POS/{Ymd}/{urut}`. |
| | Cashier discount limit (%) | Default 10, of the subtotal. Roles with the free-discount permission are not limited. |
| | Receipt paper width | 58 mm or 80 mm. |
| | Logo on the receipt | Uses the document logo from Branding. |
| | Receipt top text, Receipt bottom text | E.g. address, a thank-you, the return policy. |
| **Shipping** | Ship to an address (fixed rate), Fixed rate (Rp), Free shipping from (Rp), Store pickup | **Only used when the Shipping module is not active.** A fixed rate per order (default Rp15,000); free shipping 0 = none. |
| **Stock** | Low-stock threshold | Default 5. Variants with stock equal to or below this number are marked low. |

### 7.2 Settings → Payment (Midtrans)

The **Midtrans** card: **Enable online payment**, **Mode** (Sandbox for testing, Production for real money),
**Merchant ID**, **Client key**, **Server key**, **Payment time limit (hours)**, and **Allowed payment methods**
(empty = all methods active on the Midtrans account).

- The keys are taken from the Midtrans dashboard and **entered in Settings**; the server key is stored encrypted and is not shown again.
- Copy the **Notification URL** shown on the card into the Midtrans dashboard so payment status is updated automatically.
- Make Midtrans's payment time limit match the **Payment time limit (hours)** in Orders & checkout so shoppers are not confused.

### 7.3 Settings → Shipping

| Card | Fields |
|---|---|
| **Origin address** | Sender name, Sender phone, Address, Province, Regency/city, Sub-district, Postal code (5 digits, required for Biteship). |
| **Store rates** | **Offer store pickup** (no shipping cost and no address) and **Name of the pickup option**. Rates per zone are set in the **Shipping rates** menu. |
| **Biteship** | **Enable Biteship**, **API key** (entered in Settings, stored encrypted; a test key = sandbox mode), **Couriers shown** (codes separated by commas, default jne,jnt,sicepat,anteraja,pos). |
| **General** | **Courier rate surcharge (Rp)**: added to every Biteship courier rate (not store rates), e.g. a packaging fee. |

### 7.4 Other related settings

- **General → Identity**: the store's name, address, phone, email (shown on the site, invoices, receipts).
- **Branding**: the logo and brand colours (used by themes, invoices, receipts).
- **Appearance**: the store theme and its options (6.6).
- **Email**: SMTP so emails to shoppers and staff are delivered.

---

## 8. Notifications

### 8.1 For staff (in the app and/or by email)

| Type | When | Recipients (default) |
|---|---|---|
| **New order placed** | An online order is created | Users who may change orders: admin, store manager, warehouse staff, customer service |
| **Transfer receipt uploaded** | A shopper uploads a receipt | Same as above |
| **Online payment received** | Midtrans reports it paid (including a warning if late) | Same as above |
| **Low stock** | A variant's stock drops past the low-stock threshold (titled "Out of stock" once it has run out) | Users who may change stock: admin, store manager, warehouse staff |

The delivery channels (the bell in the app or email) follow the notification settings; see the
[General admin guide](00-general-admin.md).

### 8.2 For shoppers (email)

- **Order :nomor received**: when the order is created, with the item list, total, and (for transfers) the accounts and time limit.
- **Order :nomor: (status)**: every time the status changes (Paid, Processing, Shipped with the tracking number, Done,
  Cancelled, Expired, Refunded), including the staff's note.
- A **transfer receipt rejected** notice with the reason.
- **Verify account email** and **Reset your account password**.

Order emails are only for online-store orders that have an email; cashier transactions do not send email.

---

## 9. FAQ & common problems

**A shopper sees "No payment method available. Contact the store."**
No method is active. Fill in the **Transfer accounts**, or turn on **COD**, or enable Midtrans
(Settings → Payment) and **Online payment** in Settings → Store → Payment.

**The "Pay online" choice does not appear.**
Make sure the Payment module is active, **Enable online payment** is on, the server key is filled in, and
**Online payment** in the Store → Payment card is on.

**Shipping does not appear or "Choose an available shipping method." appears.**
The shopper must fill in the address then press **Calculate shipping**. Check the **Shipping rates** menu: is there an active rate
for that area (or for all areas)? Also enable store pickup or Biteship if needed.

**I changed the rate in Settings → Store → Shipping but checkout did not change.**
That card only applies when the Shipping module is disabled. While the module is active, change rates in the **Shipping rates** menu.

**Orders never expire automatically.**
The scheduled task is not running. Make sure the server's cron calls the scheduler (see the general guide, System section).
Orders with a transfer receipt still being checked are indeed held until checked.

**Emails to shoppers are not delivered.**
Check Settings → Email (SMTP). An email failure does not cancel the order.

**A shopper lost the order link.**
Direct them to **Track order** with the order number and email.

**A customer cannot sign in.**
The account may be **Disabled** (activate it in the Customers menu), or the email/password is wrong. A customer who has not
verified can sign in but is sent to the verification page; ask them to click **Resend link**.

**A category, brand, attribute or coupon cannot be deleted.**
It is still used by products/sub-categories/variants, or the coupon has been used. For a coupon, just deactivate it.

**After "Create / update variants" the variant price is Rp0.**
A new variant copies the first variant's price; at the first creation there is no reference. Fill in the prices through **Edit record** on each variant.

**Cashier: "Discount exceeds the limit …%".**
The total discount (lines + order) exceeds the **Cashier discount limit (%)**. Ask a manager to process it, or change the limit.

**Cashier: "Not enough cash in the drawer."**
A cash out, drop or cash return exceeds the expected cash. Use a non-cash method for the return or check the cash records.

**Cashier: the receipt does not appear.**
The browser is blocking the pop-up window. Allow pop-ups for the admin address, or print from **History → Print**.

**"Insufficient stock … (… left)".**
The variant's stock is not enough. Add stock (**In**) or turn on **Allow orders when out of stock** for pre-orders.

**A shopper cannot download a digital product.**
The order must already be paid. Also check the **Download file** on the product page (a file or link is filled in),
the download limit and the validity period.

**There is an online-payment notification "needs follow-up".**
Money arrived after the order expired/was cancelled. Contact the shopper: refund through Midtrans/bank account, or
create a new order manually.
