# Implementation Plan

Rules for this file:
- Only the **active phase** is detailed. Other phases stay one line.
- When a phase is finished, add `Done — <date>: <summary>` under it and shrink it to one line. Then expand the next phase.
- Business rules live in `docs/REQUIREMENTS.md`. Current state lives in `docs/PROJECT_STATUS.md`.

## Phase 1 — Foundation
Done — 2026-12: two websites, stores, domains, root categories, groups, MSI, catalog. Basic theme moved to Phase 2, Step A.

## Phase 2 — Custom modules (ACTIVE)
Goal: a pending customer is approved, sees wholesale prices and places a bulk order.

Order rule: build backend logic first, frontend screens last. Backend does not wait for the design or the theme.

### Step A — Decisions (before any frontend file)
- [x] A1. Choose Luma or Hyvä
  - Done — 2026-12-17: Luma (decided for v1).
- [x] A2. Local mail catcher, so emails can be checked
  - Done — 2026-12-17: Mailpit (SMTP `localhost:1025`, UI `http://localhost:8025`), set in the admin at Default scope. Forgot-password email tested.
- [x] A3. Basic child themes for Retail and Wholesale
  - Done — 2026-12-18: empty Luma child themes `B2B/retail` and `B2B/wholesale` (`theme.xml`, `registration.php`) created, assigned per store view in the admin. Both sites load styled; home page content is still empty (to be filled with Page Builder).
  - Done — 2026-12-18: theme styling applied (`B2B/retail` `_extend.less` + `Magento_Theme/layout/default.xml`); `B2B/wholesale` now has parent `B2B/retail`. Tip: after LESS changes delete `pub/static/frontend/B2B` and `var/view_preprocessed/pub/static/frontend/B2B`, then `cache:clean` (always as `www-data`).
  - Done — 2026-12-18: compact header, CMS blocks `top_announcement` (ID 18) and `footer_links` (ID 19), footer restyled (brand, Quick Links, newsletter), copyright set to "© 2026 B2B Junction". Logo uploaded in Design Configuration. Same look on Wholesale. Home page content (Page Builder) still to do.
  - Final design supplied 2026-12-18 (brand "B2B Junction", navy `#0f172a`, forest `#1b4332`, accent `#5b8a68`, Inter font). Banners are added by the user in the admin.
  - Done — 2026-12-18: home hero slider (Page Builder, class `b2b-hero`, full width, 3:1 banners 1920×640) on the Retail home page, with LESS in `B2B/retail`.
  - Done — 2026-12-21: widget "B2B Category Tiles" (module `B2B_HomeWidgets`, 5 files): top-level categories of the store root as image tiles; installed and shown on the Retail home page, works on both sites.
  - Done — 2026-12-22: Featured Products slider tested and restyled on Retail; cart button with guest "create an account" popup; guest checkout disabled in config.
  - Done — 2026-12-22: promo banner via two CMS blocks `promo_banner` (Retail / Wholesale store view) on the shared home page (ID 2). Pattern for any section that differs per site. Still to do: why-choose, reviews.
  - Earlier note: Featured Products slider widget (best seller first, newest second, then 5-star products, with badges and star rating). Code written 2026-12-21 in `B2B_HomeWidgets`; browser test pending. Remaining home sections (promo, why-choose, reviews) and the Wholesale home page still to do in Page Builder.
  - Earlier design note, 2026-12-17: Retail home (catalog layout, blue) and Wholesale home (same layout, green, tier prices, bulk order, quote, approval steps). Design artifact boards "Retail shop home" and "Wholesale shop home".

### Step B — B2B_WholesaleCustomer (backend)
- [x] B1. Module skeleton
- [x] B2. `approval_status` attribute (Pending / Approved / Rejected)
- [x] B3. Registration attributes: company name, business phone, business type (Tax ID reuses `taxvat`)
  - Done — 2026-12-17: Data Patch `AddWholesaleRegistrationAttributes` and source model `BusinessType`. All three fields show on the admin customer form.
- [x] B4. New wholesale signups become Pending, in the Pending group
  - Done — 2026-12-17: plugin `SetPendingOnRegistration`, `di.xml`, config "Require Approval for New Customers" (per website, default No). Wholesale signup tested: Pending.
- [x] B5. Admin approve / reject actions (approved moves the customer to the Wholesale group)
  - Done — 2026-12-17: grid actions Approve / Reject (`MassApprove`, `MassReject`, `routes.xml`, `customer_listing.xml`). Group follows the status automatically (plugin), also when the status is edited by hand. Needs the "Rejected" customer group (created manually).
- [x] B6. Approval and rejection emails (needs A2)
  - Done — 2026-12-17: `ApprovalEmailSender`, `email_templates.xml`, two templates, config for sender and templates. Approval and rejection emails both tested in Mailpit. Wholesale welcome email replaced via admin ("Wholesale - Application Received").
- [x] B7. Pending and Rejected customers cannot sign in
  - Done — 2026-12-17: plugin `BlockLoginUntilApproved` + `di.xml`. Pending sign-in shows "awaiting approval". Auto-login after signup also skipped (`SkipAutoLoginUntilApproved`): signup shows the thank-you message and redirects to the login page. Tested.

### Step C — B2B_WholesalePricing
- [x] C1. Wholesale tier prices per quantity, Website scope
  - Done — 2026-12-21: built as a Catalog Price Rule (ID 2: 30% off, Wholesale website + group, shows everywhere) plus module `B2B_WholesalePricing` (plugin `RetailPriceBelowMinQty`, observer `AddRetailPriceNotice`, config "Wholesale Minimum Quantity" per website, default 10). Below the minimum the cart charges the retail price and shows a notice. Cart Price Rule ID 5 is off. Tested on Laptop Pro 15 (qty 1 = retail price, notice shown). Still to check: qty 10 price, special-price and configurable products, notice at checkout.
  - Done — 2026-12-28: the cart notice is also shown to guests on the Wholesale website (`AddRetailPriceNotice`); tested as a guest at qty 1 and 10, and no notice on Retail.
- [ ] C2. Prices visible only to approved Wholesale customers (needs B5)
  - Changed — 2026-12-22: replaced by "show Wholesale prices to everyone on the Wholesale website, require an account to buy". Prices are no longer hidden. Done so far: Featured Products slider reads the Wholesale group price from `catalogrule_product_price` for every visitor on a "Require Approval" website; guest checkout is off. Done — 2026-12-22 (code written, not yet tested): plugin `ShowWholesalePriceToVisitors` (after `CatalogRulePrice::getValue`, in `etc/frontend/di.xml`) shows the Wholesale rule price to visitors outside the Wholesale group on product, category and search pages; uses the existing per-website "Wholesale Customer Group" setting (`MinQtyRule::getWholesaleGroupId`). Still to do: an optional plugin to show the sign-in popup when a guest adds to cart on a product page.

### Step D — B2B_BulkOrder (backend)
Plan and design approved 2026-12-31. Details in `docs/PROJECT_STATUS.md`, "Next task".
- [x] D1. Parse name or SKU and quantity rows (CSV upload is not in v1)
- [x] D2. Validate against salable quantity
- [x] D3. Add valid rows to the cart, return errors for the rest
  Done — 2026-12-31: module `B2B_BulkOrder`, tested by the user with a real order on Wholesale (desktop); merged to `main`.

### Step E — Frontend screens (needs A1, A3 and the designs)
- [ ] E1. Wholesale registration form and the pending-approval message
- [x] E2. Bulk order page
  Done — 2026-12-31: `/bulkorder`, with "Order again", and Bulk Search on All Products.
- [ ] E3. Logged-in header: Welcome name, My Account and Sign Out visible and working on both sites (added 2026-12-22)
  Done — 2026-12-23: header arrow next to "Welcome, name!" fixed (LESS colour override on `.action.switch:before/:after` in `B2B/retail` `_extend.less`); tested on Retail, Sign Out works.
  - Found 2026-12-22: the Luma arrow (`.customer-welcome .action.switch`, white) was invisible on the white header panel. LESS fix written in `B2B/retail` `_extend.less`, not yet tested.
- [x] E4. Home page "Why Choose Us" static CMS block `why_choose_us` (one per store view, Retail and Wholesale text); styles `.b2b-why` in `B2B/retail` `_extend.less`. LESS written 2026-12-23; blocks and the home page directive still to add in admin (added 2026-12-23)
  Done — 2026-12-23: CMS blocks `why_choose_us` created (ID 22 Retail EN, ID 23 Wholesale EN), shown under the promo banner on both sites via the existing home page directive; hover tested.
- [x] E5. Home page customer reviews slider, review auto-approve and customer profile photo (added 2026-12-23)
  Done — 2026-12-23: customer reviews on both sites, tested. Module `B2B_ReviewAutoApprove` (logged-in customers only; 5-star = auto-approved, other stars stay Pending), widget "B2B Customer Reviews" (dark section, continuous slider, per store view, registered customers only, photo or initial, Verified Buyer / Verified Customer tag), simple review form, customer attribute `profile_photo` (admin + My Account upload, served by `b2bphoto/view/index/id/<id>`). Photos must be JPG/PNG under 2 MB (server limit). Default customer group on Retail = Retailer (set in admin).
- [ ] E6. Shop / marketplace page for Retail and Wholesale (filters, search and Bulk Search, sort, quick filters, grid and list view, quantity box with minimum quantity). Design discussion in progress, see `docs/SHOP_MARKETPLACE_DISCUSSION.md` (added 2026-12-23)
  - 2026-12-29: decided to improve the existing All Products page on both sites. Done — 2026-12-29: module `B2B_Marketplace` tested by the user on both sites (desktop). Bulk Search comes with Step D; quick filters and mobile later. Bulk Order (Step D) comes after it.
/home/elsner/Magento/B2BWholesale/generated/code/Symfony
Updating modules:
The "config.php" deployment config file isn't writable.
elsner@LP0211:~/Magento/B2BWholesale$ 

Done when: the Phase 2 acceptance test in `REQUIREMENTS.md` section 7 passes.

## Phase 3 — Business logic
`QuoteManagement`, `StockAlert` (reuse core low-quantity notification), returns (custom Returns module, confirmed 2026-12-23; return window 30 days in config).

`QuoteManagement`, started 2026-12-31 (details in `docs/PROJECT_STATUS.md`, "Next task"):
- [x] Q1. Tables, Request a Quote, My Quotes, quote page.
  Done — 2026-12-31: tested signed in on Wholesale; the offer buttons are tested on the site after Q2.
- [x] Q2. Admin list and answer page
  Done — 2026-12-31: list, filters, answer and accept tested in a browser.
- [x] Q3. Quoted prices in the cart, link to the order
  Done — 2026-12-31: popup, fixed prices and quantities, order; quotes start at 50 pieces per product; tested in a browser.
- [x] Q4. Emails through a queue, daily expiry
  Done — 2026-12-31: 6 emails, daily expiry job, quote number in the order comments, Sales Team Email setting; tested with Mailpit.

`StockAlert` and returns: not started.

## Phase 4 — Integration
Payment and shipping per website, REST and GraphQL with ACL. Not started.

## Phase 5 — Testing
Unit, integration, security, performance tests, `OrderAnalytics`. Not started.

## Later (do not forget)
- [ ] Before going live: set the email logo (it is LUMA now) in Content > Design > Configuration for each store view, and the real Sales Team Email under Wholesale Quotes.
- "Notify me" email, before going live: LUMA logo and sender "Owner" are Magento defaults (admin settings).
DevOps and checks, also listed in `docs/PROJECT_STATUS.md`. Tick both files when done.
- [ ] Coding standard: `md5()` in `B2B_HomeWidgets/Block/Widget/CustomerReviews.php` line 205 (found 2026-12-29).
- [ ] Marketplace, remaining features (user wants all of them, on phones too, 2026-12-29). Details: `docs/REQUIREMENTS.md` FR-12.
  - Stage 1: Stock filter, quick filter chips, "Newest" sorting, rating filter.
    Done — 2026-12-29: both sites; sold-out products are shown pale.
  - Stage 2: Recently viewed, Quick view.
    Recently viewed: Done — 2026-12-30: slider on product pages and All Products, both sites; tested as a guest. Signed in: confirmed by the user, 2026-12-30. Not tested: a sold-out card in the row.
    Quick view: Done — 2026-12-30: button on every product card and a popup, both sites; tested as a guest. Signed-in Add to Cart and heart: confirmed by the user, 2026-12-30. A real sold-out product: not tested.
  - Stage 3: Back in stock email. "Notify me" button Done — 2026-12-29: tested by the user. Done — 2026-12-30: email tested on both sites.
  - Stage 4 (admin work): spec filters RAM and Storage (Done — 2026-12-30: tested as a guest on both sites); Wholesale free shipping rule (Done — 2026-12-30: free from ₹10,000, only products with 10 or more pieces count).
  - Merged to `main`: Done — 2026-12-30: PR #6 and a small PR with SonarQube fixes.
  - Bulk Search link: with `B2B_BulkOrder`.
- [ ] Marketplace, small checks: a new 3-star review and the "3 stars" filter; "Notify me" in Quick view and the Recently viewed row with a real sold-out product.
- [ ] Optional (admin): Brand above RAM and Storage on category pages (attribute Position).
- [ ] Before going live: replace the example RAM and Storage values with the real ones.
- [ ] Test `setup.sh` (merged to `main` untested, 2026-12-28). The first developer who pulls the project will test it.
- [x] On 2026-12-30, check that Wholesale prices still show (Laptop Air 13 = ₹525).
  Done — 2026-12-30: ₹525 shows.
- [x] Finish the Docker checks: customer login, one order, email, admin.
  Done — 2026-12-29: pages, images, search, login, one order, email and admin all work in Docker (tested by the user).
- [x] Claude setup: rules, skills, settings (`docs/DEVOPS_PLAN.md` Step 3).
  Done — 2026-12-28: in `main`; PHP hook skipped.
- [x] CI: automatic checks on each Pull Request (`docs/DEVOPS_PLAN.md` Step 4).
  Done — 2026-12-28: PHP syntax, XML syntax and Magento coding standard on changed files; in `main` (PR #4). A PR with a deliberate PHP error turned red (PR #5, closed).
- [ ] Protect `main` on GitHub: require a PR and a green "PHP and XML checks" before merging.
- [ ] CI: static analysis (needs Magento keys in GitHub Secrets) and Claude PR review (optional).
- [ ] Before a real server: fix the SonarCloud security warnings in the Docker files.
- [ ] Mobile / tablet responsive layout on both websites. Postponed by the user, 2026-12-29. Notes and untested fixes: `docs/PROJECT_STATUS.md`, "Later".

## Risks
1. ~~Pending customers must never see wholesale prices~~ Changed 2026-12-22: wholesale prices are public on the Wholesale website. Ordering is protected by login and approval instead.
2. Frontend files written before A1 may need rewriting.
3. Designs still missing: wholesale registration, pending approval, bulk order, quote.