# Project Status

Last updated: 2026-12-31

## Current phase
Phase 2 — Custom modules. Marketplace is finished and in `main` (2026-12-30). `B2B_BulkOrder` (FR-4): built and tested on desktop 2026-12-31, not committed yet.

## Done (short)
- Requirements v1.0 (`docs/REQUIREMENTS.md`); Phase 1 foundation: Retail + Wholesale websites, one catalog, MSI sources/stocks, customer groups. Done — 2026-12.
- `B2B_WholesaleCustomer` B1–B7: `approval_status`, `company_name`, `business_phone`, `business_type`; Pending on registration; Approve/Reject in grid; approval/rejection emails (Mailpit); Pending/Rejected cannot sign in. Tested. Done — 2026-12-17.
- Themes: `B2B/retail` (Luma child, `_extend.less`) and `B2B/wholesale` (inherits retail). Done — 2026-12-18.
- `B2B_HomeWidgets`: Category Tiles, Featured Products slider (infinite loop, badges), Customer Reviews widget. Done — 2026-12-21/22/23.
- `B2B_WholesalePricing`: 30% wholesale price (Catalog Price Rule ID 2), min qty 10 (cart/checkout charge retail below it), free-shipping message. Tested on Laptop Pro 15. Done — 2026-12-21. Guests on Wholesale now also see the min-qty notice in the cart (`AddRetailPriceNotice`); tested as a guest, in `main`. Done — 2026-12-28.
- `B2B_ReviewAutoApprove` + `profile_photo` attribute (`b2bphoto/view/index/id/<id>`). Done — 2026-12-23.
- Home page (ID 2, one shared page): hero slider, category tiles, featured products, promo banner (`promo_banner`, one block per store view), why-choose-us (IDs 22/23), reviews, "Brands we sell" strip (`brand_strip` ID 24; backup `docs/brand_strip.html`). Done — 2026-12-24.
- Footer restyle + light colour scheme (footer `#C9D3DF`, navy headings, white input, navy button, navy copyright bar). Approved by the user — 2026-12-24. Old dark values are in the earlier rules of `_extend.less`; tidy later (optional).
- New header — 2026-12-24, desktop tested by the user. One blue-grey row (`#C9D3DF`, same on the category row), logo unchanged. Logged in: "Deliver to {city}" (= default shipping address, picked in the header, no new attribute), heart, cart, "Welcome, name" dropdown. Guest: profile dropdown (Sign In + Create Account / Apply for Wholesale). Wholesale dropdown: Dashboard, My Orders, Sign Out.
  Files: `B2B_WholesaleCustomer` (`etc/frontend/{routes,di,sections}.xml`, `Plugin/AddDeliveryLocationToSection.php`, `Controller/Location/Select.php`); theme `Magento_Theme/layout/default.xml` (retail + wholesale), `templates/html/b2b-header.phtml`, `web/js/b2b-header.js`; LESS blocks at the end of `_extend.less`.
- Hero banners 2048×512 (4:1), text at x=259 (12.66%) to match the logo line; desktop height `25vw`. Files `laptop-banner-aligned.jpg`, `laptop-banner-2-aligned.jpg` in `pub/media/wysiwyg`. Done — 2026-12-24.
- Shipping: Flat Rate, free above ₹5,000 (Cart Price Rule ID 2, Retailer + NOT LOGGED IN). Guest checkout off. Done — 2026-12-22.

## In progress
- Marketplace (branch `b2b_marketplace`) — 2026-12-29: module enabled. Checked as a guest on desktop: grid (both sites), list view (Wholesale), search page content, sign-in popup. Coding standard check passed. Done — 2026-12-29: signed-in tests passed on both sites (tested by the user). Decided: improve the existing All Products page, no `/marketplace` page. New module `B2B_Marketplace` (depends on `B2B_HomeWidgets`, `B2B_WholesalePricing`): product card with quantity box (starts at 10 on Wholesale, 1 on Retail), "You save %" (Wholesale), stock label, heart, category chips, sign-in popup for guests; Compare removed. Applies to all category pages and search results. Styles at the end of `_extend.less`. Low stock limit: Stores > Configuration > Catalog > Catalog > Marketplace (default 10). Wholesale "All Products" category created (ID 56, not in the menu).
- Marketplace additions — 2026-12-29: Done — 2026-12-29: tested by the user with real customers on both sites. Heart on the cards adds without leaving the page and shows a short message (`wishlist-toast.js`); wishlist count on the header heart (`b2b-header.phtml/js`, both sites); Wholesale home banner changes to "Shop Now" → All Products for signed-in customers (`wholesale-banner.js`, text in `wholesale-banner.phtml`, page path in Stores > Configuration > Catalog > Catalog > Marketplace). Heart on the cards fills with colour and a second click removes the product (plugin `AddItemsToWishlistSection` sends all wishlist items to the browser); Product page heart still opens the Wish List page.
- Decided 2026-12-29: guests are NOT blocked from All Products on Wholesale (replaces the 2026-12-24 "approved customers only" idea). They can look; buying still needs an approved account.
- Wholesale price filter and price sorting — 2026-12-29: they used the retail price for guests; plugin `UseWholesalePriceInFilter`. Done — 2026-12-29: tested as a guest on both sites (bands and sorting).
- Min / Max price boxes instead of price bands — 2026-12-29: both sites, category pages (`ViewModel/PriceRange.php`, `price-range.js`, theme `Magento_LayeredNavigation/templates/layer/view.phtml`). Done — 2026-12-29: tested as a guest in a desktop browser. Also works on the search page since `price` was switched on in admin.
- Brand checkboxes (several brands at once, `brand=212,216`) — 2026-12-29: both sites, category and search pages; all list-type filters use them (`Model/Layer/Filter/{MultiSelect,MultiSelectItem,OptionCounter}.php`, `etc/frontend/di.xml`, theme `layer/filter.phtml`). Done — 2026-12-29: tested as a guest on desktop with price, sorting and paging. Also tested on the search page, and by the user as a signed-in wholesale customer. Admin setting (database, not in Git): "Use in Search Results Layered Navigation" = Yes for `price` and `brand`, then `cache:clean config full_page`.
- All Products on phones — 2026-12-29: compact cards with the quantity box and Add to Cart side by side (stacked only on very narrow phones), price boxes inside the "Shop By" panel (`_extend.less`, max-width 767px only). Done — 2026-12-29: tested at 320 and 375 px in a simulated phone browser, both sites; desktop unchanged. The other phone work stays in Later.
- Home page Featured Products cards — 2026-12-29: no longer cut off at the bottom; old price above the new price, clear of the cart button (`_extend.less`). Done — 2026-12-29: checked on both sites at 375–1440 px.
- Marketplace Stage 1 — 2026-12-29: Stock and rating filters, quick filter chips (a chip without products is hidden), "Newest" sorting, pale sold-out cards. "Display Out of Stock Products" = Yes (database). Done — 2026-12-29: filters tested as a guest on both sites; sold-out card tested by the user as a signed-in wholesale customer. Open: "Best seller" needs Reports > Refresh Statistics and a Catalog Search reindex.
- Old Magento sample products (IDs 1–2040) — disabled in admin, not deleted. Done — 2026-12-29: only our 11 products (IDs 2043–2053) show on both sites. To undo: Catalog > Products, filter ID 1–2040, Change status > Enable.
- Notify me and sold-out improvements — 2026-12-29: "Notify me" button on sold-out cards (`Controller/Alert/Toggle.php`, `CustomerData/StockAlerts.php`, `notify-me.js`; saves Magento's own stock alert), heart works on sold-out cards, "N in cart, now out of stock" label, pale sold-out products on the Wish List page, clearer cart messages (theme `i18n/en_US.csv`), "Top rated" chip, stars in the rating filter. Done — 2026-12-29: tested by the user as a signed-in wholesale customer; also on both sites at desktop and phone size with a simulated login. Setting (database): "Allow Alert When Product Comes Back in Stock" = Yes, sent daily at 00:00 by cron. Email: Done — 2026-12-30: sent on both sites (Mailpit), Wholesale shows ₹14 (was ₹20), Retail ₹20. New in `B2B_WholesalePricing`: `Model/AlertEmailState.php`, `Plugin/MarkAlertEmailSending.php`, `Plugin/WholesalePriceInAlertEmail.php` (work only while alert emails are sent; guest prices of all 11 products compared before/after: same). Retail email photo fixed 2026-12-30 (`B2B_Marketplace/Plugin/LoadThemeForAlertEmail.php`: Magento loaded no theme for the default store in the background); Done — 2026-12-30: photo is in the real Retail email. `notify-me.js` now refreshes an old "We'll email you" button. Done — 2026-12-30: checked by the user.
- Featured Products slider shows only in-stock products (`B2B_HomeWidgets/Block/Widget/FeaturedProducts.php`). Done — 2026-12-29: tested as a guest on both sites. A restocked product comes back after the page cache refreshes.
- Sold-out rows in the cart are pale with an "Out of stock" label (`layout/checkout_cart_index.xml`, `templates/cart/sold-out-label.phtml`, `_extend.less`) — 2026-12-29: look tested with a mock row on desktop and phone. Fixed 2026-12-30: the label never showed in a real cart, because `isSaleable()` stays "yes" on cart products; new `ViewModel/CartItemStock.php` asks the inventory instead. Label tested with a script on two real carts (both sites); look in the browser still to be checked by the user.
- Sorting list — 2026-12-29: Featured / Best match, Price Low to High, Price High to Low, Name A to Z, Name Z to A; the arrow is gone (theme `Magento_Catalog/templates/product/list/toolbar/sorter.phtml`, `sort-select.js`). Tested as a guest on both sites. "Newest" was added in Stage 1.
- Add to Cart on the cards — 2026-12-29: green message and "✓ N in cart" label with the real cart quantity, both sites (`cart-feedback.js`, `toast.js`). Decided: the product stays in the Wish List; only Add to Cart on the Wish List page moves it. Done — 2026-12-29: tested by the user on both sites.
- DevOps (`docs/DEVOPS_PLAN.md`): Step 1 Git and Step 2 Docker done (2026-12-28). Project is now `~/Magento/b2b-docker/src`; start with `docker compose up -d` in `b2b-docker/src` (Docker files moved there 2026-12-28); sites on port 8002, Mailpit on 8026; run Magento with `docker compose exec -u www-data web php bin/magento ...`. Docker checks done 2026-12-29. Docker files and cron are in `main` (2026-12-28). `setup.sh`, `README.md` and the Claude setup (Step 3) are in `main`; `setup.sh` is NOT tested. Step 4 CI (`.github/workflows/ci.yml`) is in `main` and tested on GitHub. Left: see "Later" below.
- Phone hero banner: Done — 2026-12-25: 800×625 phone images (Mobile Image on each slide), height `78.125vw`, phone-only "Shop Now" slide button; user confirmed it looks fine. Button position of the first slide is tied to slide order (`_extend.less`).
- Still to check: "Shop Now" opens Laptops on both websites; desktop painted "Shop Now" / "Explore More" work through the slide Link.
- Decisions 2026-12-24 (`docs/SHOP_MARKETPLACE_DISCUSSION.md`): no custom Marketplace page or dashboard. Marketplace = existing All Products page with small changes (qty box, stock label, wholesale price + struck retail, Bulk Search link). Guests see wholesale prices (option A). Brand attribute and filter later.
- Orders: user is placing orders with existing Retail/Wholesale customers, then Reports > Refresh Statistics.

## Next task (start here)
0. **Start here: `B2B_BulkOrder`** on branch `b2b_bulk_order`. Plan, design and file list approved by the user 2026-12-31. Code written 2026-12-31; `setup:upgrade` done (module is on in `app/etc/config.php`). Partly tested, see below.
   - Design: https://claude.ai/artifact/QVSxK2AbXBVfnaxfPbKJ7U (private to the user).
   - Bulk Search: button on All Products (Wholesale); the customer writes names and quantities (`wireless mouse, 20`), SKUs also work. It opens `/bulkorder` with the rows filled in. A guest signs in first.
   - Bulk Order page: add by name, paste a list, "Order again" (last bought products), one button adds the good rows; rows with a problem stay with the reason. Below 10 pieces: retail price with a note (replaces the "error" in FR-4 point 3).
   - Links: header button, account dropdown, My Account menu, phone menu. Retail: no page (404) and no links.
   - Limits: 100 rows; simple and virtual products without options. CSV upload: not in v1.
   - Tested 2026-12-31: guest access on both sites (Retail 404, no links); the logic as the Wholesale group (names, SKUs, unclear names, limits); prices equal to the cart at 5 and 10 pieces on 3 products; Bulk Search box and page script in a browser with sample answers, 375 to 1280 px; coding standard without errors.
   - Signed in: the page opens with the list, names and prices are right (seen by the user 2026-12-31). Fixed 2026-12-31: a new Bulk Search list replaces the old rows (it was added to them, so quantities doubled); the same unclear name twice is one row; sign out clears the saved rows; the login page says why it opened.
   - Decided 2026-12-31 (user): a part of a name with one match is picked automatically ("laptop air" = Laptop Air 13); with several matches the customer chooses. Keep it.
   - Large catalog, 2026-12-31: best matches first, real number of matches, the name can be changed in the row, choices show SKU and price. One pass over the names for all lines (`ProductFinder`). Measured with made-up names, without the real product tables: 100 lines take about 1 s with 10,000 names and 5 s with 50,000. Above about 50,000 products: move the search to OpenSearch.
   - Done — 2026-12-31: tested by the user, signed in on Wholesale: Bulk Search, choosing between matches, retail price note, a real order (20 x Laptop Pro 15) and "Order again".
   - Phone menu link (Wholesale) and Retail header (375 to 1920 px, no Bulk Order links): Done — 2026-12-31, checked in a browser with a simulated login. Next: commit, PR, wait for SonarQube, merge to `main`.
   - Seen 2026-12-31 on the Retail home page at 375 px: the "Shop Now" button covers a part of the banner text. Not from this module; belongs to the phone layout work in "Later".
   - Open: guests on Wholesale have no clear link to All Products (option: "Include in Menu" for category 56, admin).
   - Marketplace merge: Done — 2026-12-30: PR #6, then a second PR with 5 SonarQube reliability fixes (`price-range.js`, `list-loader.js`, `b2b-header.js`, minicart `default.html`); quality gate passed. Tested as a guest on both sites. In new code use `Number.parseInt` / `Number.parseFloat`, and wait for SonarQube before merging.

Marketplace details (finished, for reference):
   - Wholesale free shipping — 2026-12-30: Cart Price Rule ID 6 (Wholesale website and group): products with 10 or more pieces must add up to ₹10,000; then the whole cart ships free. A single expensive item bought below 10 pieces does not count. Cart message: `ViewModel/FreeShippingProgress.php`, `free-shipping-message.phtml` (`B2B_WholesalePricing`); Retail counts the whole cart as before. Done — 2026-12-30: cart tested by the user, signed in, on both sites; Wholesale checkout also shows ₹0.
   - Admin settings for it (database, not in Git): Free Shipping > Minimum Order Amount = 10000 on the Wholesale website (method stays off; used only for the message); CMS block ID 25 `top_announcement` for Wholesale EN (block 18 stays for Retail). If the minimum quantity (10) or the amount changes, change rule 6, this setting and block 25 too.
   - Spec filters — 2026-12-30: dropdown attributes `ram_size` (8, 16, 32 GB) and `storage_capacity` (64, 256, 512 GB, 1 TB) in attribute set Default; admin only, no code, so they are in the database and not in Git. Filled in on 6 products (LAP-001, LAP-002, COM-001, STO-001, STO-002, STO-003); RAM, and storage of the laptops and desktop, are example values. Done — 2026-12-30: tested as a guest on category and search pages, both sites, 320–1880 px; guest prices unchanged. Signed in: confirmed by the user, 2026-12-30. Open: on category pages Storage and RAM show above Brand (all have Position 0).
   - Quick view — 2026-12-30: button on every card (mouse-over on desktop, always on phones); popup with photo, price, stock, quantity, Add to Cart, heart, Notify me, "View full details". `Controller/Product/Quickview.php`, `js/quick-view.js`, `templates/quick-view.phtml`; the product is drawn by `product/list.phtml` (`is_quick_view`). `Model/CardProducts.php` and `js/card-response.js` are shared with Recently viewed. Done — 2026-12-30: tested as a guest at 320–1880 px.
   - Signed-in Add to Cart and heart in the popup: confirmed by the user, 2026-12-30. Still to check: Notify me in the popup with a real sold-out product. Laptop Pro 15 and Wireless Mouse have no short description, so the popup leaves it out (optional: add the text in admin).
   - If Recently viewed stays empty after pulling: delete `generated/code/B2B/Marketplace/Controller/Recent/Index/Interceptor.php` (old copy), then `cache:flush`.
   - Recently viewed — 2026-12-30: one-row slider, up to 10 products, newest first, hidden below 2; product pages and All Products, both sites. The browser keeps only product IDs for 30 days (`recent-storage.js`), cleared on sign out; `Controller/Recent/Index.php` sends the cards with today's price and stock, not cached; same card template (`product/list.phtml`); styles `.b2b-recent`. Done — 2026-12-30: tested as a guest at 375–1880 px.
   - Signed in: confirmed by the user, 2026-12-30. Not tested: a sold-out card in the row.
   - Rating filter, wide layout, sticky filters, list without reload: Done — 2026-12-30: committed (542497b). Rating uses index field `b2b_stars` (3 stars = 3.0 to 3.9); after pulling: `cache:clean`, then `indexer:reindex catalogsearch_fulltext`. List scripts: `js/list-loader.js`, `js/ajax-list.js`.
   - Still to test: post a 3-star review, approve it in admin; the "3 stars" checkbox must work without a reindex (`Plugin/ReindexAfterRatingChange.php`).
1. Header links still missing (modules not built): Bulk Order button, My Quotes, Company Profile, Dashboard restyle.
2. Marketplace. Done — 2026-12-30: all stages, both sites, merged to `main`. Details above.
3. Brand attribute `brand`. Done — 2026-12-29: 7 brands on the 11 products (example brands for test data), Brand filter tested on both sites. Option IDs in this database: Dell 212, Lenovo 213, HP 214, Samsung 215, Acer 216, Asus 217, Portronics 218. Logos in CMS block `brand_strip` (ID 24) link to `/all-products.html?brand=<ID>`. Done — 2026-12-29: all 7 tested on both sites. The IDs belong to this database, so check the links again on another server.
4. Banner by login state. Done — 2026-12-29: tested by the user.
5. FR-12 (Marketplace) and section 1 wording in `docs/REQUIREMENTS.md`. Done — 2026-12-29. Still to write (needs user OK): FR-13 (dashboard = restyled My Account), FR-14 (Brands), FR-9 shipping wording.
6. Step D `B2B_BulkOrder`: see point 0; later Quotes (Phase 3), Wallet (Phase 4).
7. Optional: rename "Pheripherals" → "Peripherals" (admin); real social icons in CMS block 19; Welcome Text "Default welcome msg!"; delete `docs/brand_strip.html`.

## Later (do not forget)
- [ ] Marketplace, small checks: a new 3-star review and the "3 stars" filter; "Notify me" in Quick view and the Recently viewed row with a real sold-out product.
- [ ] Optional (admin): Brand above RAM and Storage on category pages: Position 1 for `ram_size`, 2 for `storage_capacity`, then refresh Page Cache.
- [ ] Before going live: replace the example RAM and Storage values with the real ones.
- "Notify me" email, before going live: LUMA logo and sender "Owner" are Magento defaults (admin settings).
- [ ] Marketplace, remaining features (user wants all of them, on phones too, 2026-12-29). Details: `docs/REQUIREMENTS.md` FR-12.
  - Stage 1: Stock filter, quick filter chips, "Newest" sorting, rating filter. Done — 2026-12-29.
  - Stage 2: Recently viewed (Done — 2026-12-30), Quick view (Done — 2026-12-30).
  - Stage 3: Back in stock email. Done — 2026-12-30: button and email. SMS / WhatsApp messages: later (needs a paid service).
  - Stage 4 (admin work): spec filters RAM and Storage (Done — 2026-12-30: tested as a guest on both sites); Wholesale free shipping rule (Done — 2026-12-30: free from ₹10,000, only products with 10 or more pieces count).
  - Bulk Search link: with `B2B_BulkOrder`.
- [ ] Coding standard: `B2B_HomeWidgets/Block/Widget/CustomerReviews.php` line 205 uses `md5()`, which the check forbids (found 2026-12-29, older code).
- [ ] Test `setup.sh` (merged to `main` untested, 2026-12-28). The first developer who pulls the project will test it.
- [x] On 2026-12-30, check that Wholesale prices still show (Laptop Air 13 = ₹525). Done — 2026-12-30.
- [x] Finish the Docker checks: customer login, one order, email, admin.
  Done — 2026-12-29: pages, images, search, login, one order, email and admin all work in Docker (tested by the user).
- [x] Claude setup: rules, skills, settings (`docs/DEVOPS_PLAN.md` Step 3).
  Done — 2026-12-28: in `main`; PHP hook skipped.
- [x] CI: automatic checks on each Pull Request (`docs/DEVOPS_PLAN.md` Step 4).
  Done — 2026-12-28: PHP syntax, XML syntax and Magento coding standard on changed files; in `main` (PR #4). A PR with a deliberate PHP error turned red (PR #5, closed).
- [ ] Protect `main` on GitHub: require a PR and a green "PHP and XML checks" before merging.
- [ ] CI: static analysis (needs Magento keys in GitHub Secrets) and Claude PR review (optional).
- [ ] Before a real server: fix the SonarCloud security warnings in the Docker files.
- [ ] Mobile / tablet responsive layout on both websites. Postponed by the user, 2026-12-29.
  - To do: Re-check mobile after cache clear (header guest + logged in, strip, ☰ menu with Home, footer, Retail and Wholesale, 360–430 px and tablet 768–1024). Fix what is off, starting with the account icon dropping to a second row under the phone header (seen on Wholesale, 2026-12-25).
  - Mobile / responsive — 2026-12-24: NOT OK yet (user: "responsive is not okay"). Written in `_extend.less` (all inside `max-width: 767px`, desktop untouched): blue-grey header, account icon floated left of search + cart (header block moved to `after="-"` in `Magento_Theme/layout/default.xml`), outline cart, full-width "Deliver to" row when logged in, top strip as one fading line (3 messages, 9 s loop), "Home" link at the top of the slide-out menu (`b2b-mobile-home.phtml`), footer as one column (Quick Links in 2 columns, full-width newsletter). User saw the first compile: icons overlapped (fixed in code, not re-checked), footer not aligned (fixed in code, not re-checked), banner cut. Everything after the first compile is UNTESTED.
  - 2026-12-25: fixed "My Account" bar hidden under the phone header (header gap now removed on home only, `_extend.less`). UNTESTED.
  - 2026-12-25: phone "Deliver to" picker moved into the ☰ menu (`b2b-header.js`, `_extend.less`). UNTESTED.
  - 2026-12-25: phone account icon that dropped below the header is now placed at the right of the logo row (`_extend.less`). UNTESTED on both websites.

## Open errors
- Responsive (phone) not OK yet; hero banner "Shop Now" button not working (see In progress; mobile notes are in Later). Wholesale cart price tested 2026-12-29 (630 at qty 10, 900 at qty 5). Untested: special-price/configurable products; min-qty notice at checkout; `ShowWholesalePriceToVisitors` plugin; location picker with real addresses.

## Commands the user still needs to run
- For the header plugin and route: `bin/magento setup:di:compile` (or `sudo rm -rf generated/code generated/metadata`), then `bin/magento cache:flush`.
- After LESS or JS changes also delete `pub/static/deployed_version.txt`: Magento then makes a new version number, so browsers stop using old cached files (found 2026-12-29).
- After LESS changes: `rm -rf pub/static/frontend/B2B var/view_preprocessed/pub/static/frontend/B2B`, then `bin/magento cache:flush`.
- New modules or patches only: `bin/magento setup:upgrade`.

## Open questions
- Retail payment gateway; second language/currency; quote counter-offers; warehouse names and source priority.
- Quick filters and mobile layout of All Products.
