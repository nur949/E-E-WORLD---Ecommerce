# E&E World storefront

Laravel 13 (PHP 8.3, `C:\php83\php.exe`) e-commerce site for a Bangladeshi premium cap brand.
Design reference: `C:\Users\nurja\OneDrive\Desktop\E&E WORLD\PRODUCT CAT RED MARKED.jpeg`.

## Run locally
- MySQL via XAMPP, database `eeworld` (root, no password).
- `php artisan migrate:fresh --seed` then `php artisan serve --port=8010`.
- Admin: `/admin`, `admin@eeworld.com.bd`. Set the seed password with `SEED_ADMIN_PASSWORD` in `.env` before seeding.

## Structure
- Storefront: `ShopController` (home, shop, collection, product, search suggest), `CartController` (session cart, coupon), `CheckoutController` (COD + manual bKash, order complete, track order), `PageController` (CMS pages, contact, FAQ, newsletter, sitemap).
- Cart logic: `app/Support/Cart.php` (lines keyed `productId|colour|size`, prices always read live).
- Orders: `app/Models/Order.php::changeStatus()` keeps stock in sync (cancel/return puts stock back, reopening takes it again). Checkout locks product rows while decrementing stock.
- Admin (Tabler): generic CRUD from `config/admin.php` via `Admin\ResourceController`; settings tabs from `config/settings.php`; orders in `Admin\OrderController` (filters, CSV export, printable invoice).
- Uploads go to `public/uploads` (`App\Support\Uploader`); `uploads/seed` holds placeholder images cropped from the design reference. Replace with real product photos.
- Frontend: `public/assets/site/site.css` + `ui.js` (Alpine.js CSP build in `public/assets/vendor/alpine-csp.min.js`, no build step). All components are `Alpine.data()` in ui.js; templates use plain property/method names only (CSP build has no inline expressions or x-html). In methods use `this.$root`, never `this.$el` (that is the clicked element), and never store DOM nodes on component state (Alpine proxies them and native calls throw Illegal invocation).
- AJAX endpoints: home tabs `products/tab/{key}`, quick view `product/{slug}/quick`, wishlist/recent `products/by-ids`, shop `?ajax=1` (JSON html/next/label), reviews, restock alerts, return requests (`EngageController`).
- Promotions (flash sale countdown, buy-more tiers in `Cart::tiers()`, marquee, size guide) live in Settings > Promotions. Product placeholder colourways in uploads/seed/p-*.jpg are recoloured from our own photos.
- Admin CSS: `public/assets/admin/admin.css`.

## Rules
- Follow the team rules in the global CLAUDE.md: no emojis, no em dashes, Dhaka timezone, footer credit, favicon from the logo setting.
- Inline scripts need `nonce="{{ $cspNonce ?? '' }}"` (strict CSP in `SecurityHeaders`).
