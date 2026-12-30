# JASFIT — Premium Fitness Supplements eCommerce

Core PHP + MySQL eCommerce storefront and admin panel for **JSFIT**.

Currency: **PKR** · Country default: **Pakistan** · Stack: PHP 8, PDO, MySQL, GSAP, Fetch API

## Requirements

- XAMPP (Apache + MySQL + PHP 8+)
- mod_rewrite enabled (for pretty URLs)

## Installation

1. Place the project at `C:\xampp\htdocs\jsfit` (already the intended path).
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open **http://localhost/jsfit/setup.php**
4. Confirm DB credentials (default XAMPP: user `root`, empty password).
5. Click **Install Database & Seed**.
6. Delete `setup.php` after a successful install.

### Manual database import (optional)

1. Create database `jsfit_db` in phpMyAdmin.
2. Import `database/database.sql`.
3. Run setup once (or update password hashes) so admin/customer passwords are correct.

## Default Logins (after setup)

| Role | Email | Password |
|------|-------|----------|
| Admin | `admin@jsfit.com` | `Admin@123` |
| Customer | `customer@jsfit.com` | `Customer@123` |

Admin URL: **http://localhost/jsfit/admin/**

Storefront: **http://localhost/jsfit/**

## Configuration

- App/DB/Razorpay settings live in `.env` (see `.env.example`).
- Store content, shipping, payments toggles, hero, announcement, and SEO defaults are managed under **Admin → Settings**.
- Never put Razorpay secrets in public PHP/JS files.

### Razorpay

1. Add keys to `.env`:
   - `RAZORPAY_KEY_ID`
   - `RAZORPAY_KEY_SECRET`
2. Enable Razorpay in **Admin → Settings**.
3. Until configured, checkout shows a clear “not configured” state. Online payment success is **not** faked.

COD, UPI reference, and bank transfer work without a gateway.

## Catalog notes

- Starter catalog includes identifiable popular product names for development.
- Product details are catalog-level and instruct users to verify labels.
- Full large-catalog import is available via **Admin → Products → CSV Import**.
- Sample file: `database/sample-products.csv`
- Category banners and packshot-style visuals are original SVG assets in `assets/images/`.

## How to add products

1. Login to admin.
2. Go to **Products → Add Product**.
3. Set prices in PKR, stock, category, brand, SEO, flags (featured/bestseller/deal).
4. Add variants (size/flavor) with separate stock/price.
5. Upload main + gallery images.

## How to manage orders

1. **Admin → Orders**
2. Filter by status or search order number/customer.
3. Open an order to update status, payment status, tracking number.
4. Print invoice or export CSV.

Stock decreases automatically when an order is placed.

## Key features

- Homepage (hero, categories, bestsellers, deals countdown, brands, reviews, newsletter)
- Shop filters/sorting/pagination
- Product details with variants/gallery/reviews
- AJAX cart + coupons
- Checkout (COD/UPI/Bank/Razorpay-ready)
- Customer accounts, wishlist, order tracking
- Full admin CRUD for catalog, content, coupons, inventory, reviews, settings
- CSRF, PDO prepared statements, password hashing, upload checks, rate-limited login

## Project structure

```
jsfit/
  admin/          Admin dashboard
  api/            AJAX endpoints
  assets/         CSS, JS, images
  config/         App + DB config
  database/       SQL + CSV sample
  includes/       Bootstrap + helpers
  models/         Domain services
  uploads/        User uploads
  views/          Storefront templates
```

## Pretty URLs

With Apache rewrite:

- `/jsfit/shop/`
- `/jsfit/category/whey-protein/`
- `/jsfit/product/optimum-gold-standard-whey/`

Query-string URLs (`shop.php`, `product.php?slug=...`) also work.

## Security checklist

- Change default admin password after first login
- Delete `setup.php`
- Keep `.env` private
- Use HTTPS in production
- Configure real mail delivery for password resets (local setup shows reset link on screen)



Live: https://jasfit.pk/
