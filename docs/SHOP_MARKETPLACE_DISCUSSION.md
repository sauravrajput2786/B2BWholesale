# Shop / Marketplace Page — Discussion Notes

Written: 2026-12-23 (end of day). Status: **DISCUSSION ONLY. Nothing is built yet.**
Next session: read this file, then continue with "Open questions" below. Do not build before the user confirms the answers.

## Why this exists
- The Wholesale home banner "Apply for Wholesale" (CMS block ID 21, identifier `promo_banner`, Wholesale store view) links to `/customer/account/create/`.
- A logged-in customer who clicks it is sent by Magento to My Account. This is normal Magento behaviour, not a code bug.
- The user wants a logged-in customer to go to a **shop page** instead. We have no "All Products" page yet, so the user wants to design the shop first (look and functionality), then fix the button.
- Banner button options (pending, decide after the shop exists): A) leave as is, B) logged-in customers go to the shop (small theme script), C) hide the banner for logged-in customers. Logged-out visitors must keep going to the signup form.

## Reference the user shared
A marketplace for an SEO service (linkpublishers.com). We do not sell SEO; we copy the **pattern** only, built for real functionality:
- Left filter sidebar: foldable groups, min/max boxes, search inside a filter, "show more".
- Top bar: search box, **Bulk Search**, **Sort By**, **Quick Filters**.
- Dense rows: each item shows its key numbers in columns, a heart (wishlist) and a big **+ Add** button.
- Top right: balance, cart, account menu.
- Dark theme colours are already copied into the home "Customer Reviews" section (navy to forest green).

## Decisions already made (do not re-ask)
- Two websites: Retail (`localhost:8001`, store view `Retail EN`, store ID 1) and Wholesale (`wholesale.localhost:8001`, `Wholesale EN`, store ID 2). Same catalog, per-website accounts and prices.
- Same email can register on both sites (separate accounts, no shared login).
- Wholesale prices are public on the Wholesale site; buying needs a logged-in **approved** account. Guest checkout is off.
- Wholesale price = 30% off (Catalog Price Rule ID 2). Minimum quantity per product = 10 (config, Wholesale website). Below it the cart charges the retail price.
- Shipping: Flat Rate, free above ₹5,000 (Cart Price Rule ID 2, groups Retailer + NOT LOGGED IN).
- Customer groups: Wholesale (approved), Pending, Rejected, Retailer (Retail default group, set in admin by the user), General (Magento default), NOT LOGGED IN.
- Only Wholesale requires approval. Admin approves in Customers grid (filter Approval Status = Pending, then Approve / Reject).
- Returns module will be built later (Phase 3), 30-day window.
- Theme colours: navy `#0f172a`, forest `#1b4332` / `#143326`, accent green `#5b8a68`, border `#e2e8f0`, surface `#f8fafc`, muted `#64748b`. Wholesale theme inherits Retail.

## Proposal discussed (user has not confirmed every point)
Map of the reference to our store:

| Reference feature | Our version |
|---|---|
| Filters | Magento layered navigation, restyled. Price min/max box needs a small custom block. |
| Bulk Search | Paste many SKUs or names; links to the Bulk Order page (Step D). |
| Quick Filters | In stock, Best seller, New, On offer. |
| Row columns | Image, name, SKU, stock, wholesale price and retail price, minimum quantity. |
| + Add | Quantity box starting at the minimum (10) with a minimum-quantity check. |
| Balance / Add Funds | Not needed. Show cart total and free-shipping progress instead. |

Retail vs Wholesale (same code, different default):
- Retail: grid of cards (like Featured Products), one "Add to Cart".
- Wholesale: list view by default with a quantity box per row, switch to grid, "Request Quote" link for big orders, later "Reorder from past orders".
- Guests on Wholesale see prices; "+ Add" asks them to sign in (same popup as Featured Products).

Proposed build order:
1. Shop page layout and styled filters, both sites.
2. Wholesale list view with quantity box and minimum-quantity check.
3. Bulk Search with the Bulk Order page (`B2B_BulkOrder`, Step D), then Quotes (`QuoteManagement`).

## Open questions (continue here tomorrow)
1. **Stock display on Wholesale:** exact units, or only "In stock / Low stock"? (Asked, not answered yet.) Wholesale stock = Main + Wholesale sources.
2. **New page or restyle?** A new custom "Shop" page (e.g. `/shop`) listing all products, or restyle the existing category and search result pages? We have no "All Products" category yet.
3. Which filters do we really need? Brand and SKU data may not exist on the 10 products, so we may add attributes first.
4. Should the Wholesale default be list view, with Retail grid, as proposed?
5. Quantity box on each row for Retail too, or Wholesale only?
6. Quick Filters: which ones?
7. Wishlist heart and Compare in the rows: keep or drop?
8. Which first features from the Wholesale-only list: Bulk Search, CSV upload, Reorder, Request Quote?
9. Mobile layout of the list rows.
10. Where should the logged-in "Apply for Wholesale" banner button point (see "Why this exists")?

## Where the project stands (so nothing needs the old session)
- Done 2026-12-23: header arrow fix, Why Choose Us blocks (ID 22 Retail, 23 Wholesale), customer reviews (module `B2B_ReviewAutoApprove`, widget "B2B Customer Reviews", simple review form, `profile_photo` attribute with a public photo address `b2bphoto/view/index/id/<id>`). Both sites tested by the user.
- Review rules: logged-in customers only; 5-star = auto-approved, other stars Pending; slider shows approved 5-star reviews of registered customers per store view. Photos must be JPG/PNG under 2 MB (server `upload_max_filesize` = 2M). Tag says "Verified Buyer" only with a real order, else "Verified Customer".
- In progress: the user is placing orders with existing customers, then Reports > Refresh Statistics (Best Seller badge in Featured Products, Verified Buyer tag).
- Optional later: admin email when someone registers on Wholesale; clear the cached home page when a customer saves a new photo; rename category "Pheripherals" to "Peripherals"; trim `PROJECT_STATUS.md` (over 60 lines).
- Then Step D: `B2B_BulkOrder`.

## Decisions — 2026-12-24 (user confirmed; supersedes the proposal above where different)
- Name: **Marketplace**, URL `/marketplace` (not "Shop"). New custom page, not a restyle.
- Wholesale: Marketplace is for **logged-in approved customers only**. Guests (and Pending, who cannot log in) use the normal category pages and see Wholesale prices (option A, no buying). A guest opening `/marketplace` goes to login, then back.
- Retail: unchanged. "Shop Now" goes to all products, guests can look but not buy. Keep as is.
- Wholesale banner button by state: logged out = "Apply for Wholesale" (signup form); approved = "Browse Marketplace" (`/marketplace`). Must be done with JS/customer-data (Full Page Cache). Not built.
- Stock display: In stock / Low stock only. Default view: grid on both, list switch. Quantity box on both sites (Retail starts at 1, Wholesale at minimum). Wishlist heart only, no Compare.
- Dashboard: restyle Magento My Account (sidebar like the reference); no separate Wholesaler/Retailer modules. Wholesale extra items: Company profile, Bulk Order, My Quotes.
- Filters: sidebar = category, price range, stock (brand only if attribute added); quick-filter chips (In stock, New, On offer, Best seller) to be finalised later.
- CSV upload: skipped for v1. Bulk Search / Bulk Order page by pasted SKU + qty. Reorder = Magento's built-in button. Request Quote = Phase 3.
- Wallet (store credit): later, Phase 4. Keep a place for it in the dashboard design.
- Still open: Quick Filters final list, mobile layout, after-login landing (Dashboard or Marketplace), design of each screen.

## Rules to keep (from CLAUDE.md)
- Ask before running any command, before creating `di.xml`, `routes.xml`, layout XML, `db_schema.xml`, or editing sensitive files. No git commands. No `bin/magento` commands run by Claude.
- Keep `docs/PROJECT_STATUS.md` up to date at the end of each task.
