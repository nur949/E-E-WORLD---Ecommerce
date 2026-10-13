<div align="center">

<img src="public/uploads/seed/logo.png" alt="E&E World" width="96">

# E&E World

**Premium headwear storefront, made in Bangladesh.**

A complete Laravel e-commerce site for a cap brand: a fast, editorial storefront built with Alpine.js,<br>
a Tabler admin panel, cash on delivery and bKash checkout, and a mobile experience that feels like an app.

[Live site](https://eande.marketleadbd.com) &nbsp;·&nbsp; [Features](#features) &nbsp;·&nbsp; [Getting started](#getting-started) &nbsp;·&nbsp; [Deployment](#deployment)

<br>

![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.3-777BB4?style=flat-square&logo=php&logoColor=white)
![Alpine.js](https://img.shields.io/badge/Alpine.js-3-8BC0D0?style=flat-square&logo=alpinedotjs&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-MariaDB-4479A1?style=flat-square&logo=mysql&logoColor=white)
![Tabler](https://img.shields.io/badge/Admin-Tabler-206BC4?style=flat-square)

</div>

<br>

<img src="docs/screens/home-desktop.jpg" alt="E&E World home page" width="100%">

<table>
  <tr>
    <td width="33%"><img src="docs/screens/mobile-home.jpg" alt="Mobile home"></td>
    <td width="33%"><img src="docs/screens/mobile-shop.jpg" alt="Mobile shop"></td>
    <td width="33%"><img src="docs/screens/mobile-product.jpg" alt="Mobile product page"></td>
  </tr>
</table>

---

## Features

### Storefront

| | |
|---|---|
| **Shop and filters** | Collection chips, colour, price, stock, sale and limited filters. Every control reads the URL, so filters combine, survive the back button and never wipe each other out. Load more, no page reloads. |
| **Predictive search** | Opens with `/` or `Ctrl K`. Recent and popular searches, grouped results, highlighted matches, keyboard navigation, cached and cancellable requests. |
| **Product pages** | Gallery with zoom, colour and size options, quantity, buy now, size guide, sticky add to bag bar, restock alerts, customer reviews with ratings. |
| **Quick view and cart drawer** | Add to bag from any card without leaving the page. The drawer updates quantities in place and shows progress to free delivery. |
| **Buy more, save more** | Quantity tiers (for example 5% off two caps, 10% off three) applied across cart, checkout, order and invoice. |
| **Checkout** | Inside or outside Dhaka delivery, coupons, cash on delivery and bKash send money with transaction ID. Stock is locked while the order is placed. |
| **Customer accounts** | Sign in with mobile number or email, order history with status timeline, saved address for faster checkout. Guest checkout still works. |
| **After the sale** | Track order by number and phone, return and exchange requests, wishlist and recently viewed on the device. |
| **Mobile first** | Portrait hero art, swipe gestures, app-style bottom bar, compact footer and filters in a drawer. Tested from 320px up. |

### Admin panel

- Dashboard with sales, order status, low stock and best sellers
- Orders: filters, CSV export, printable invoice, status changes that return or take stock automatically
- Products, collections, coupons, hero slides, reviews, restock alerts, returns, store locations, pages and FAQs
- Settings for delivery charges, payment methods, promotions, home page sections, SEO and tracking
- Every image, heading and section on the storefront is editable; nothing is hard-coded

---

## Tech stack

| Layer | Choice |
|---|---|
| Framework | Laravel 13, PHP 8.3 |
| Database | MySQL or MariaDB |
| Storefront | Blade, Alpine.js (CSP build), vanilla CSS, no build step |
| Admin | Tabler, Quill editor, ApexCharts |
| Security | Strict Content-Security-Policy with nonces, rate limits, sanitised rich text, separate guards for admins and customers |

---

## Getting started

**Requirements:** PHP 8.3 with `pdo_mysql`, `gd`, `intl`, `zip`; Composer; MySQL or MariaDB.

```bash
git clone https://github.com/nur949/E-E-WORLD---Ecommerce.git
cd E-E-WORLD---Ecommerce

composer install
cp .env.example .env
php artisan key:generate
```

Set your database and the first admin password in `.env`:

```env
DB_DATABASE=eeworld
DB_USERNAME=root
DB_PASSWORD=

APP_TIMEZONE=Asia/Dhaka
ADMIN_PATH=admin
SEED_ADMIN_PASSWORD=choose-a-strong-password
```

Create the tables, load the demo catalogue and start the server:

```bash
php artisan migrate --seed
php artisan serve
```

Open `http://127.0.0.1:8000` for the store and `http://127.0.0.1:8000/admin` for the panel.
Sign in as `admin@eeworld.com.bd` with the `SEED_ADMIN_PASSWORD` you chose.

---

## Project structure

```
app/
  Http/Controllers/        Storefront, cart, checkout, accounts, engagement
  Http/Controllers/Admin/  Orders, dashboard and the generic resource CRUD
  Models/                  Product, Order, Customer, Coupon, Review and more
  Support/Cart.php         Session cart, delivery fees and quantity tiers
config/
  admin.php                Admin resources: fields, columns, filters
  settings.php             Admin settings tabs
public/assets/site/
  site.css                 Storefront styles
  ui.js                    Alpine components: shell, sliders, filters, search
resources/views/
  site/                    Storefront pages and partials
  admin/                   Admin panel views
```

Adding a manageable content type is mostly configuration: declare it in `config/admin.php` and the list, create and edit screens are generated for you.

---

## Deployment

The store runs on shared cPanel hosting. The application lives outside the web root and `public_html` holds only public assets:

```
/home/<user>/eeworld        Laravel application
/home/<user>/public_html    index.php, assets, uploads
```

`public_html/index.php` points at the application and calls `$app->usePublicPath(__DIR__)` so uploads land where they are served. After changing PHP files, clear OPcache and rebuild the caches:

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Before going live, set `APP_ENV=production`, `APP_DEBUG=false`, a real mail driver for order notifications, and change the admin password.

---

<div align="center">

Developed by [Fara IT Fusion Ltd.](https://faraitltd.com)

</div>
