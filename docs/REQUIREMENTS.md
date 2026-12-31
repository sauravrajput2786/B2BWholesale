# B2B Wholesale Platform: Business Requirements (v1.0)

## 1. Purpose and scope

An electronics and computer accessories store on Magento 2. Retail and wholesale buyers use **two separate websites** that share one product catalog.

Goals:
- Deliver a working B2B and retail store.
- Practise Magento development: multi-website scope, custom modules, service contracts, plugins and observers, UI components, REST and GraphQL, cron jobs and message queues.

**Out of scope for v1:** ERP integration, multi-vendor marketplace (outside sellers), mobile app. The "Marketplace" in FR-12 is our own All Products page.

**In scope (added):** multi-warehouse inventory using Magento MSI (see FR-6).

## 2. Actors

| Actor | Access |
|---|---|
| Guest | Browses the retail site. Can register on either site. |
| Retail customer | Retail site. Auto-approved on registration. Retail prices. |
| Wholesale customer | Wholesale site. Needs admin approval. Wholesale prices, bulk order, quotes. |
| Admin / Sales | Approves customers and quotes. Manages catalog, prices, stock, orders and reports. |
| Developer | Configures scope, config and modules. |

## 3. Store structure

| Level | Retail | Wholesale |
|---|---|---|
| Website | `retail` (the default website) | `wholesale` |
| Store | Retail Store | Wholesale Store |
| Root category | Retail Catalog | Wholesale Catalog |
| Store view | `retail_en` | `wholesale_en` (a second language or currency view is optional) |
| Domain | `retail.b2b.test` (placeholder) | `wholesale.b2b.test` (placeholder) |
| Customer group | General / Retail | Wholesale (plus Pending) |
| Registration | Open and auto-approved | Requires admin approval |
| Payment | Online gateway | Purchase Order, Bank Transfer, optional Net 30 |
| Shipping | Flat or table rate, free above a threshold | Table rate by weight and region |

Rules:
- Customer accounts are scoped **per website**: `customer/account_share/scope = Per Website`.
- Price scope is set to **Website**.
- Products are assigned to one or both websites.
- Config that differs by site (thresholds, emails, minimum order) is saved at website scope.

## 4. Functional requirements

### FR-1 Customer management: `WholesaleCustomer`
1. The wholesale registration form has extra fields: company name, tax ID, phone and business type. The retail form is unchanged.
2. A wholesale registration is saved as **Pending**. A pending customer cannot log in as an approved buyer and sees no wholesale prices.
   Done — 2026-12-17: signups become Pending, and Pending or Rejected customers cannot sign in. Hiding prices from guests is still open (step C2).
   Changed — 2026-12-22: decision (option B): on the Wholesale website the Wholesale price is shown to everyone, including guests, Pending and Retail users, so visitors see the real offer. Prices are not hidden. Buying needs an account: guest checkout is off and a guest sees a Sign In / Create Account popup on the cart button. Only logged-in, approved customers can place orders. Replaces the earlier "Pending customers see no wholesale prices" rule.
3. Admin can **Approve** or **Reject** in the customer grid, singly or as a mass action, with an optional rejection reason.
   Done — 2026-12-17: Approve / Reject grid actions work. The optional rejection reason is not built yet.
4. Approval moves the customer to the Wholesale group and emails them. Rejection emails the reason.
   Done — 2026-12-17: approval moves the group and sends the email (tested). The rejection email is sent and tested, but has no reason text.
5. Admin is emailed on new wholesale registrations. The recipient is set in config at website scope.
6. Customer status is stored as a customer attribute, created by a Data Patch.
7. Approval goes through a service contract and repository, with a REST endpoint behind ACL.
8. A logged-in customer sees a Welcome name in the header with My Account and Sign Out, on both websites. (Added 2026-12-22: was missing from the docs; Sign Out not found by the user on Wholesale. Not done yet.)
   Done — 2026-12-23: header arrow next to "Welcome, name!" fixed (LESS colour override on `.action.switch:before/:after` in `B2B/retail` `_extend.less`); tested on Retail, Sign Out works.

### FR-2 Product management (configuration, minimal code)
1. Categories include Laptops, Computers, Accessories, Storage, Networking and Peripherals.
2. Attributes include brand, warranty, model, key specs, and minimum order quantity for wholesale.
3. Configurable products cover options such as color and capacity, with simple products underneath.
4. The retail and wholesale root categories can differ. Products are assigned per website.

### FR-3 Wholesale pricing: `WholesalePricing`
1. Base price scope is Website.
2. Group price and tier price cover the Retail and Wholesale groups.
   Done — 2026-12-21: wholesale price is a Catalog Price Rule (30% off for the Wholesale group on the Wholesale website). Below a minimum quantity per product (default 10, per-website config) the cart charges the retail price and shows a notice.
   Done — 2026-12-28: guests on the Wholesale website also see a cart notice (minimum quantity, and sign in with an approved account to get the wholesale price).
3. Customer-specific price override table: customer, product, price, valid-from, valid-to, website.
4. Price priority is customer-specific, then group or tier, then base.
5. Admin manages overrides with a UI component grid and form. Import is optional.
6. Prices are cached properly: the price calculation plugin is lightweight, with no loading inside loops.
7. Wholesale prices are visible only to approved, logged-in customers.
   Changed — 2026-12-22: no longer required. Wholesale prices are shown to all visitors of the Wholesale website (see Requirement 2 under approval). Ordering still needs a logged-in, approved account.

### FR-4 Bulk ordering: `BulkOrder`
1. A bulk order page on the **wholesale site only**, for approved customers only.
2. A table of SKU and quantity rows. Rows can be added and removed. Optional CSV upload.
3. Per-row validation: SKU exists, is on this website, is in stock, meets minimum quantity and increments.
4. Valid rows are added to the cart in one action. Invalid rows show an error and are skipped.
5. Needs form key and customer checks.
   Done — 2026-12-31: points 1 to 5, tested by the user on Wholesale (desktop). Changed: rows also accept product names; below the minimum quantity a row is not an error, it gets the retail price and a note. CSV upload is not in v1. Added: "Order again".

### FR-5 Quote management: `QuoteManagement`
1. A wholesale customer clicks **Request Quote** from the cart or a product. A quote has items, quantities and a note.
   Changed 2026-12-31: a customer needs at least 50 pieces of a product to ask for a price (admin setting). From 10 pieces they get the wholesale price without a quote.
2. Status: Submitted → Under Review → Approved / Rejected / Countered → Accepted / Declined / Expired → Converted.
3. Admin edits quoted prices, adds comments and sets an expiry date.
4. The customer sees "My Quotes" in the account area. They can accept or decline, and can only see their own quotes.
5. An accepted quote converts to a cart at the approved prices.
6. Emails go out on submission and on each status change, sent through a message queue.
7. A cron job expires old quotes.
   Done — 2026-12-31: points 1 to 5, tested on Wholesale and in the admin. Points 6 and 7: Done — 2026-12-31: tested with Mailpit; the customer gets no quote email when an order closes the quote, only Magento's order email.

### FR-6 Inventory and low-stock alerts: `StockAlert`
1. Stock is managed by Magento's own inventory (MSI) with **multiple warehouses**:
   - Sources (physical warehouses), e.g. `main_warehouse`, `wholesale_warehouse`, `regional_warehouse`.
   - Stocks, one per website: `Retail Stock` and `Wholesale Stock`, each linked to its website as a sales channel.
   - Each stock is assigned the sources that can fulfil it. A source can belong to more than one stock.
   - Per-source quantity is set on each product. Salable quantity is calculated per stock.
2. Order fulfilment: Magento's Source Selection Algorithm (priority or distance) picks the source or sources when a shipment is created. Admin can change the source manually.
3. Config: global low-stock threshold, per-product override, and recipient emails. Alerts are checked **per source** and the email names the source.
4. A cron job collects low-stock items and sends one summary email.
5. An item is not alerted again until it has been restocked.
6. Optional admin grid of low-stock products, filterable by source and website.
7. Bulk order and quote validation (FR-4, FR-5) check **salable quantity for the current website's stock**, not total quantity.

### FR-7 Order management
1. Customers see their order history and tracking. Admin can cancel before shipment.
2. Returns: a custom return request (customer submits, admin approves, credit memo issued) on Open Source. Adobe Commerce could use native RMA.
   Confirmed 2026-12-23: the returns module will be built (custom module). The home page "Why Choose Us" text says "Easy Returns, within 30 days", so the return window must match (config).
3. Order status emails use Magento's default flow.

### FR-8 Payment
1. Retail: one online gateway (to be chosen, e.g. PayPal or Stripe), or sandbox mode for development.
2. Wholesale: Purchase Order and Bank Transfer. Net 30 is an optional later add-on.
3. Methods are enabled per website using config scope.

### FR-9 Shipping
1. Retail: flat rate and free shipping above a threshold.
2. Wholesale: table rates by weight and destination, plus free shipping above a higher threshold.
3. Rates are configured per website. Optional later carrier integration.

### FR-10 Reports and analytics: `OrderAnalytics`
1. Admin dashboard with date-range and website filters.
2. Metrics: total sales, order count, average order value, top products, top customers, orders by status, and retail vs wholesale split.
3. CSV export.
4. Magento's built-in sales, orders and customer reports are also enabled.
5. Heavy aggregation uses a cron-built summary table or indexer, not live queries on the order table.

### FR-11 API
1. REST endpoints through service contracts and `webapi.xml` for: customer approval, quotes, and price overrides.
2. GraphQL (optional) for the customer's quote list and approval status.
3. All endpoints have ACL, and customer endpoints check ownership.

### FR-12 Marketplace (All Products page): `Marketplace`
The Marketplace is the existing All Products page, improved on both websites, together with the category and search pages. There is no separate `/marketplace` page. (Added 2026-12-29.)

1. Grid and list view with category chips. Guests can look; buying needs an account (Wholesale: an approved one).
2. Each card shows the stock label, a quantity box (Retail starts at 1, Wholesale at the minimum quantity), Add to Cart with a "✓ N in cart" label, and a Wish List heart. No Compare.
3. Wholesale cards show the wholesale price, the struck-out retail price and the saving.
4. Sorting: Featured / Best match, price up and down, name A–Z and Z–A.
5. Price filter with Min and Max boxes, both included in the range. Each website uses its own prices.
6. Brand filter with checkboxes; several brands at once. Other list-type attributes work the same way.
7. On phones: compact cards, and all filters inside the "Shop By" panel.
   Done — 2026-12-29: points 1 to 7, both websites. Brand and price filters also tested by the user as a signed-in wholesale customer.
8. Stock filter: show only products that are in stock. Sold-out products stay visible but pale.
   Done — 2026-12-29: filter and sold-out cards, both websites.
9. Quick filter chips above the products: In stock, New, On offer, Best seller, Top rated. A chip without products is hidden.
   Done — 2026-12-29: On offer is for Retail only. Best seller shows after Reports > Refresh Statistics and a Catalog Search reindex. "Top rated" (4 stars and up) tested on both sites.
10. "Newest" sorting and a rating filter.
   Done — 2026-12-29: both websites.
11. Recently viewed products and Quick view.
    Recently viewed: Done — 2026-12-30: slider on product pages and All Products, both sites; tested as a guest. Signed in: confirmed by the user, 2026-12-30. Not tested: a sold-out card in the row.
    Quick view: Done — 2026-12-30: button on every product card and a popup, both sites; tested as a guest. Signed-in Add to Cart and heart: confirmed by the user, 2026-12-30. A real sold-out product: not tested.
12. Back in stock email for sold-out products: a "Notify me" button on the card, for signed-in customers. Uses Magento's own stock alert, sent once a day. The Wish List heart also works on sold-out products.
   Button, heart, Wish List page and cart messages: Done — 2026-12-29, tested by the user on Wholesale. The email itself is not tested yet.
   Sold-out rows in the cart are pale too, and the Featured Products slider shows only in-stock products (2026-12-29).
13. Spec filters such as RAM and storage. Needs product attributes and values in admin. Done — 2026-12-30: RAM (`ram_size`) and Storage (`storage_capacity`), made in admin, no code; tested as a guest on both sites.
14. Wholesale free shipping with its own rule and amount (see FR-9). Done — 2026-12-30: free from ₹10,000; only products with 10 or more pieces count, all of them added together.
15. Bulk Search link to the bulk order page (FR-4). Comes with `BulkOrder`. Done — 2026-12-31: a box for names and quantities on All Products, Wholesale.
16. Points 8 to 15 must also work on phones and tablets.

## 5. Non-functional requirements
- **Performance:** Full Page Cache stays on. Personalised prices load through customer-data sections or AJAX. No model loads inside loops.
- **Security:** Form keys on POST actions, ACL on admin controllers, input validation, escaped output, no IDOR, and no personal data in logs.
- **Standards:** PSR-12, Magento Coding Standard, strict types, constructor DI, no `ObjectManager`, and plugins before observers before preferences.
- **Schema:** `db_schema.xml` and the whitelist, Data Patches only, idempotent.
- **Testing:** Unit tests for services, integration tests for repositories and flows, security and performance checks.
- **Environment:** Local only, never production.

## 6. Module map

| Module | Depends on |
|---|---|
| `WholesaleCustomer` | Customer |
| `WholesalePricing` | Catalog, `WholesaleCustomer` |
| `Marketplace` | Catalog, CatalogSearch, Wishlist, Inventory, `HomeWidgets`, `WholesaleCustomer`, `WholesalePricing` |
| `BulkOrder` | Checkout, `WholesaleCustomer` |
| `QuoteManagement` | Quote, `WholesalePricing`, `WholesaleCustomer` |
| `StockAlert` | Inventory |
| `OrderAnalytics` | Sales |

Vendor namespace: `B2B` (decided 2026-12).

## 7. Roadmap with acceptance criteria

| Phase | Deliverables | Done when |
|---|---|---|
| **1. Foundation** | Two websites, stores, store views and domains. Root categories. Customer groups. Price scope, account scope, base catalog and a basic theme. MSI sources, stocks and sales channels per website. | Both domains load their own catalog. A customer registered on one site cannot log into the other. Each site shows stock from its own stock only. |
| **2. Custom modules** | `WholesaleCustomer`, `WholesalePricing`, `BulkOrder` | A pending customer is approved, sees wholesale prices and places a bulk order. |
| **3. Business logic** | `QuoteManagement`, `StockAlert`, returns | A quote goes from request to approved to order. A low-stock email is sent once. |
| **4. Integration** | Payment, shipping, REST and GraphQL | Each website shows its own payment and shipping methods. API calls return correct data under ACL. |
| **5. Testing** | Unit, integration, security, performance, `OrderAnalytics` polish | Tests pass, coding standard is clean, and no known security issues remain. |

Done — 2026-12: Phase 1 (all except the basic theme, which is tracked in `docs/IMPLEMENTATION_PLAN.md`).

## 8. Assumptions and open items

Assumptions:
- Magento 2 Open Source, Luma theme, MSI enabled (required for multi-warehouse).
- Multiple warehouses (at least 2 to 3 sources), single currency (USD) for v1.
- Local development.

Still to decide:
1. ~~Luma or Hyvä~~ — Done: Luma for v1. (Edition: Open Source 2.4.6-p14.)
2. ~~Vendor namespace~~ — Done: `B2B`.
3. ~~Local environment and domains~~ — Done: Apache on port 8001, `localhost:8001` (Retail) and `wholesale.localhost:8001` (Wholesale).
4. Payment gateway for the retail site.
5. Whether the wholesale site gets a second language or currency store view.
6. ~~Whether quotes allow customer counter-offers~~ — Done, 2026-12-31: not in v1. The customer asks a price for each product and accepts or declines the whole offer.
7. How many warehouses, their names and locations, and which website each one serves.
8. Source selection rule: by priority or by distance (distance needs a geocoding provider).
