-- JASFIT eCommerce Database
-- Import into MySQL/MariaDB via phpMyAdmin or: mysql -u root < database/database.sql

CREATE DATABASE IF NOT EXISTS jsfit_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE jsfit_db;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS coupon_usage;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS cart_items;
DROP TABLE IF EXISTS carts;
DROP TABLE IF EXISTS wishlists;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS inventory_logs;
DROP TABLE IF EXISTS product_images;
DROP TABLE IF EXISTS product_variants;
DROP TABLE IF EXISTS product_attributes;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS brands;
DROP TABLE IF EXISTS coupons;
DROP TABLE IF EXISTS addresses;
DROP TABLE IF EXISTS password_resets;
DROP TABLE IF EXISTS customers;
DROP TABLE IF EXISTS admins;
DROP TABLE IF EXISTS banners;
DROP TABLE IF EXISTS website_settings;
DROP TABLE IF EXISTS newsletter_subscribers;
DROP TABLE IF EXISTS pages;
DROP TABLE IF EXISTS deals;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE admins (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role VARCHAR(50) NOT NULL DEFAULT 'admin',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  last_login_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE customers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  phone VARCHAR(30) NULL,
  password VARCHAR(255) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  email_verified_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_customers_email (email)
) ENGINE=InnoDB;

CREATE TABLE password_resets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL,
  token VARCHAR(255) NOT NULL,
  expires_at DATETIME NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_password_resets_email (email),
  INDEX idx_password_resets_token (token)
) ENGINE=InnoDB;

CREATE TABLE brands (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  slug VARCHAR(150) NOT NULL UNIQUE,
  logo VARCHAR(255) NULL,
  description TEXT NULL,
  website VARCHAR(255) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  parent_id INT UNSIGNED NULL,
  name VARCHAR(120) NOT NULL,
  slug VARCHAR(150) NOT NULL UNIQUE,
  description TEXT NULL,
  image VARCHAR(255) NULL,
  banner VARCHAR(255) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  meta_title VARCHAR(255) NULL,
  meta_description VARCHAR(500) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_categories_parent FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL,
  INDEX idx_categories_parent (parent_id)
) ENGINE=InnoDB;

CREATE TABLE products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  brand_id INT UNSIGNED NULL,
  category_id INT UNSIGNED NULL,
  name VARCHAR(255) NOT NULL,
  slug VARCHAR(255) NOT NULL UNIQUE,
  sku VARCHAR(100) NULL,
  short_description VARCHAR(500) NULL,
  description LONGTEXT NULL,
  ingredients LONGTEXT NULL,
  nutrition_info LONGTEXT NULL,
  usage_info LONGTEXT NULL,
  specifications LONGTEXT NULL,
  regular_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  sale_price DECIMAL(12,2) NULL,
  cost_price DECIMAL(12,2) NULL,
  stock INT NOT NULL DEFAULT 0,
  low_stock_threshold INT NOT NULL DEFAULT 5,
  image VARCHAR(255) NULL,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  is_bestseller TINYINT(1) NOT NULL DEFAULT 0,
  is_new TINYINT(1) NOT NULL DEFAULT 0,
  is_deal TINYINT(1) NOT NULL DEFAULT 0,
  is_visible TINYINT(1) NOT NULL DEFAULT 1,
  rating_avg DECIMAL(3,2) NOT NULL DEFAULT 0,
  rating_count INT NOT NULL DEFAULT 0,
  sold_count INT NOT NULL DEFAULT 0,
  meta_title VARCHAR(255) NULL,
  meta_description VARCHAR(500) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_products_brand FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE SET NULL,
  CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
  INDEX idx_products_category (category_id),
  INDEX idx_products_brand (brand_id),
  INDEX idx_products_flags (is_featured, is_bestseller, is_deal, is_visible),
  INDEX idx_products_price (regular_price, sale_price)
) ENGINE=InnoDB;

CREATE TABLE product_images (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  image_path VARCHAR(255) NOT NULL,
  alt_text VARCHAR(255) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_product_images_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE product_variants (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  sku VARCHAR(100) NULL,
  label VARCHAR(120) NOT NULL,
  flavor VARCHAR(120) NULL,
  size VARCHAR(80) NULL,
  regular_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  sale_price DECIMAL(12,2) NULL,
  stock INT NOT NULL DEFAULT 0,
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_product_variants_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  INDEX idx_variants_product (product_id)
) ENGINE=InnoDB;

CREATE TABLE product_attributes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  attr_name VARCHAR(120) NOT NULL,
  attr_value VARCHAR(255) NOT NULL,
  CONSTRAINT fk_product_attributes_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE carts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id INT UNSIGNED NULL,
  session_id VARCHAR(128) NULL,
  coupon_code VARCHAR(50) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_carts_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
  INDEX idx_carts_session (session_id),
  INDEX idx_carts_customer (customer_id)
) ENGINE=InnoDB;

CREATE TABLE cart_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cart_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  variant_id INT UNSIGNED NULL,
  quantity INT NOT NULL DEFAULT 1,
  unit_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_cart_items_cart FOREIGN KEY (cart_id) REFERENCES carts(id) ON DELETE CASCADE,
  CONSTRAINT fk_cart_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  CONSTRAINT fk_cart_items_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE SET NULL,
  UNIQUE KEY uniq_cart_product_variant (cart_id, product_id, variant_id)
) ENGINE=InnoDB;

CREATE TABLE wishlists (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_wishlists_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
  CONSTRAINT fk_wishlists_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  UNIQUE KEY uniq_wishlist (customer_id, product_id)
) ENGINE=InnoDB;

CREATE TABLE addresses (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id INT UNSIGNED NOT NULL,
  full_name VARCHAR(120) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  address_line1 VARCHAR(255) NOT NULL,
  address_line2 VARCHAR(255) NULL,
  city VARCHAR(100) NOT NULL,
  state VARCHAR(100) NOT NULL,
  pincode VARCHAR(20) NOT NULL,
  country VARCHAR(100) NOT NULL DEFAULT 'Pakistan',
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_addresses_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE coupons (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(50) NOT NULL UNIQUE,
  type ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
  value DECIMAL(12,2) NOT NULL,
  min_cart_value DECIMAL(12,2) NOT NULL DEFAULT 0,
  max_discount DECIMAL(12,2) NULL,
  usage_limit INT NULL,
  used_count INT NOT NULL DEFAULT 0,
  starts_at DATETIME NULL,
  expires_at DATETIME NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE coupon_usage (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  coupon_id INT UNSIGNED NOT NULL,
  customer_id INT UNSIGNED NULL,
  order_id INT UNSIGNED NULL,
  discount_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_coupon_usage_coupon FOREIGN KEY (coupon_id) REFERENCES coupons(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE orders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_number VARCHAR(40) NOT NULL UNIQUE,
  customer_id INT UNSIGNED NULL,
  guest_email VARCHAR(190) NULL,
  status ENUM('pending','confirmed','processing','shipped','delivered','cancelled','refunded') NOT NULL DEFAULT 'pending',
  payment_status ENUM('pending','paid','failed','refunded','cod') NOT NULL DEFAULT 'pending',
  payment_method VARCHAR(50) NOT NULL,
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
  discount DECIMAL(12,2) NOT NULL DEFAULT 0,
  shipping_fee DECIMAL(12,2) NOT NULL DEFAULT 0,
  tax DECIMAL(12,2) NOT NULL DEFAULT 0,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  coupon_code VARCHAR(50) NULL,
  shipping_name VARCHAR(120) NOT NULL,
  shipping_email VARCHAR(190) NOT NULL,
  shipping_phone VARCHAR(30) NOT NULL,
  shipping_address TEXT NOT NULL,
  shipping_city VARCHAR(100) NOT NULL,
  shipping_state VARCHAR(100) NOT NULL,
  shipping_pincode VARCHAR(20) NOT NULL,
  shipping_country VARCHAR(100) NOT NULL DEFAULT 'Pakistan',
  tracking_number VARCHAR(120) NULL,
  notes TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
  INDEX idx_orders_status (status),
  INDEX idx_orders_customer (customer_id)
) ENGINE=InnoDB;

CREATE TABLE order_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NULL,
  variant_id INT UNSIGNED NULL,
  product_name VARCHAR(255) NOT NULL,
  variant_label VARCHAR(150) NULL,
  sku VARCHAR(100) NULL,
  unit_price DECIMAL(12,2) NOT NULL,
  quantity INT NOT NULL,
  line_total DECIMAL(12,2) NOT NULL,
  CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  method VARCHAR(50) NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  status VARCHAR(50) NOT NULL DEFAULT 'pending',
  transaction_id VARCHAR(190) NULL,
  gateway_response TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_payments_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE inventory_logs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NULL,
  variant_id INT UNSIGNED NULL,
  change_qty INT NOT NULL,
  reason VARCHAR(255) NULL,
  reference_type VARCHAR(50) NULL,
  reference_id INT UNSIGNED NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_inventory_logs_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE reviews (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  customer_id INT UNSIGNED NULL,
  reviewer_name VARCHAR(120) NOT NULL,
  rating TINYINT NOT NULL,
  title VARCHAR(190) NULL,
  comment TEXT NOT NULL,
  status ENUM('pending','approved','rejected','hidden') NOT NULL DEFAULT 'pending',
  is_demo TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_reviews_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  CONSTRAINT fk_reviews_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE banners (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(190) NOT NULL,
  subtitle VARCHAR(255) NULL,
  image VARCHAR(255) NULL,
  link_url VARCHAR(255) NULL,
  button_text VARCHAR(80) NULL,
  placement VARCHAR(80) NOT NULL DEFAULT 'home_hero',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  starts_at DATETIME NULL,
  ends_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE deals (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(190) NOT NULL,
  ends_at DATETIME NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE newsletter_subscribers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL UNIQUE,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE pages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(120) NOT NULL UNIQUE,
  title VARCHAR(190) NOT NULL,
  content LONGTEXT NULL,
  meta_title VARCHAR(255) NULL,
  meta_description VARCHAR(500) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE website_settings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  setting_key VARCHAR(120) NOT NULL UNIQUE,
  setting_value TEXT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Seed admin (password: Admin@123)
INSERT INTO admins (name, email, password, role) VALUES
('JASFIT Admin', 'admin@jsfit.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'superadmin');
-- Note: default hash above is Laravel's "password" demo hash; we update via installer.
-- Real hash for Admin@123 will be set by setup script.

INSERT INTO brands (name, slug, description, is_active, sort_order) VALUES
('Optimum Nutrition', 'optimum-nutrition', 'Popular sports nutrition brand known for whey protein formulas.', 1, 1),
('MuscleTech', 'muscletech', 'Performance-focused supplements for strength and recovery.', 1, 2),
('BSN', 'bsn', 'Sports nutrition brand offering protein and pre-workout products.', 1, 3),
('BPI Sports', 'bpi-sports', 'Fitness supplements spanning protein, aminos, and fat burners.', 1, 4),
('Nutrex Research', 'nutrex-research', 'Hardcore sports nutrition line.', 1, 5),
('Kevin Levrone', 'kevin-levrone', 'Athlete-inspired supplement range.', 1, 6),
('Dymatize', 'dymatize', 'Protein and performance nutrition brand.', 1, 7),
('Universal Nutrition', 'universal-nutrition', 'Classic bodybuilding supplement brand.', 1, 8),
('JASFIT Essentials', 'jsfit-essentials', 'JASFIT curated essentials collection for everyday training.', 1, 9);

INSERT INTO categories (id, parent_id, name, slug, description, image, is_active, sort_order, meta_title) VALUES
(1, NULL, 'Protein', 'protein', 'Build and recover with premium protein formulas.', 'assets/images/categories/protein.svg', 1, 1, 'Protein Supplements | JASFIT'),
(2, NULL, 'Performance', 'performance', 'Train harder with creatine, aminos and pre-workouts.', 'assets/images/categories/performance.svg', 1, 2, 'Performance Supplements | JASFIT'),
(3, NULL, 'Weight Management', 'weight-management', 'Support your body composition goals.', 'assets/images/categories/weight.svg', 1, 3, 'Weight Management | JASFIT'),
(4, NULL, 'Vitamins & Health', 'vitamins-health', 'Daily wellness essentials for active lifestyles.', 'assets/images/categories/vitamins.svg', 1, 4, 'Vitamins & Health | JASFIT'),
(5, NULL, 'Gym Accessories', 'gym-accessories', 'Shakers and training accessories.', 'assets/images/categories/accessories.svg', 1, 5, 'Gym Accessories | JASFIT'),
(6, NULL, 'Deals of the Week', 'deals-of-the-week', 'Limited-time offers curated weekly.', 'assets/images/categories/deals.svg', 1, 6, 'Deals of the Week | JASFIT'),
(7, NULL, 'Best Sellers', 'best-sellers', 'Most loved JASFIT products.', 'assets/images/categories/bestsellers.svg', 1, 7, 'Best Sellers | JASFIT'),
(8, NULL, 'New Arrivals', 'new-arrivals', 'Fresh stock just landed.', 'assets/images/categories/new.svg', 1, 8, 'New Arrivals | JASFIT'),
(9, NULL, 'Clearance Sale', 'clearance-sale', 'Clearance pricing while stocks last.', 'assets/images/categories/clearance.svg', 1, 9, 'Clearance Sale | JASFIT');

INSERT INTO categories (parent_id, name, slug, description, is_active, sort_order) VALUES
(1, 'Whey Protein', 'whey-protein', 'Everyday whey protein concentrates and blends.', 1, 1),
(1, 'Whey Protein Isolate', 'whey-protein-isolate', 'Higher protein, lower lactose isolate formulas.', 1, 2),
(1, 'Hydrolyzed Whey Protein', 'hydrolyzed-whey-protein', 'Fast-digesting hydrolyzed whey options.', 1, 3),
(1, 'Casein Protein', 'casein-protein', 'Slow-release casein for overnight recovery.', 1, 4),
(1, 'Beef Protein', 'beef-protein', 'Dairy-free beef protein alternatives.', 1, 5),
(1, 'Protein Bars', 'protein-bars', 'Convenient high-protein bars.', 1, 6),
(2, 'Creatine', 'creatine', 'Creatine monohydrate and advanced creatine formulas.', 1, 1),
(2, 'BCAA', 'bcaa', 'Branched-chain amino acids for training support.', 1, 2),
(2, 'EAA', 'eaa', 'Essential amino acid blends.', 1, 3),
(2, 'Amino Acids', 'amino-acids', 'Individual and blended amino formulas.', 1, 4),
(2, 'Pre-Workout', 'pre-workout', 'Energy and focus formulas for training.', 1, 5),
(2, 'L-Arginine', 'l-arginine', 'Arginine-based performance support.', 1, 6),
(2, 'L-Glutamine', 'l-glutamine', 'Glutamine for recovery routines.', 1, 7),
(2, 'Testosterone Booster', 'testosterone-booster', 'Natural testosterone support blends.', 1, 8),
(3, 'Weight Gainer', 'weight-gainer', 'High-calorie mass gainer formulas.', 1, 1),
(3, 'Fat Burner', 'fat-burner', 'Thermogenic and stimulant fat burner options.', 1, 2),
(3, 'CLA', 'cla', 'Conjugated linoleic acid softgels.', 1, 3),
(3, 'Carnitine', 'carnitine', 'L-Carnitine liquids and capsules.', 1, 4),
(3, 'Weight Management', 'weight-management-products', 'General weight management essentials.', 1, 5),
(4, 'Multivitamins', 'multivitamins', 'Daily multi formulas for athletes.', 1, 1),
(4, 'Fish Oil', 'fish-oil', 'Fish oil softgels.', 1, 2),
(4, 'Omega 3', 'omega-3', 'Omega-3 essential fatty acids.', 1, 3),
(4, 'ZMA', 'zma', 'Zinc, magnesium and vitamin B6 blends.', 1, 4),
(4, 'Collagen', 'collagen', 'Collagen peptides for joints and recovery.', 1, 5),
(4, 'Gummies', 'gummies', 'Convenient vitamin gummies.', 1, 6),
(5, 'Shaker Bottles', 'shaker-bottles', 'Leak-resistant shaker bottles.', 1, 1),
(5, 'Gym Accessories', 'gym-accessories-items', 'Lifting accessories and training tools.', 1, 2);

INSERT INTO website_settings (setting_key, setting_value) VALUES
('store_name', 'JASFIT'),
('store_tagline', 'Train Harder. Recover Faster. Live Stronger.'),
('store_email', 'support@jsfit.com'),
('store_phone', '+92 300 1234567'),
('store_whatsapp', '+923001234567'),
('store_address', 'Shop 12, MM Alam Road, Gulberg III, Lahore, Pakistan'),
('store_country', 'Pakistan'),
('currency', 'PKR'),
('currency_symbol', 'PKR'),
('tax_percent', '0'),
('shipping_fee', '250'),
('free_shipping_threshold', '4999'),
('announcement_text', 'Free shipping on orders above PKR 4,999 · New arrivals weekly · Support: +92 300 1234567'),
('hero_heading', 'FUEL YOUR FITNESS. UNLOCK YOUR POTENTIAL.'),
('hero_text', 'Premium sports nutrition and performance supplements to support your fitness journey across Pakistan.'),
('hero_btn1_text', 'Shop Supplements'),
('hero_btn1_link', 'shop.php'),
('hero_btn2_text', 'Explore Best Sellers'),
('hero_btn2_link', 'shop.php?sort=popularity'),
('hero_image', 'assets/images/banners/hero-products.svg'),
('footer_about', 'JASFIT is a premium fitness supplements store in Pakistan focused on quality sports nutrition, convenient shopping, and reliable customer support.'),
('facebook_url', '#'),
('instagram_url', '#'),
('youtube_url', '#'),
('twitter_url', '#'),
('payment_cod', '1'),
('payment_upi', '1'),
('payment_razorpay', '0'),
('payment_bank', '1'),
('upi_id', 'jsfit@jazzcash'),
('bank_details', 'Account Name: JASFIT\nBank: HBL (Habib Bank Limited)\nA/C: 000000000000\nIBAN: PK00HABB0000000000000000\nBranch: Gulberg, Lahore'),
('seo_default_title', 'JASFIT | Premium Fitness Supplements Pakistan'),
('seo_default_description', 'Shop premium whey protein, creatine, pre-workout and fitness essentials at JASFIT Pakistan. Secure checkout in PKR.'),
('logo_path', 'logo.png'),
('favicon_path', 'logo.png');

INSERT INTO deals (title, ends_at, is_active) VALUES
('Deals of the Week', DATE_ADD(NOW(), INTERVAL 7 DAY), 1);

INSERT INTO banners (title, subtitle, image, link_url, button_text, placement, is_active, sort_order) VALUES
('Fuel Your Fitness', 'Premium sports nutrition for every goal', 'assets/images/banners/hero-products.svg', 'shop.php', 'Shop Now', 'home_hero', 1, 1),
('Protein Essentials', 'Whey, isolate and casein formulas', 'assets/images/banners/protein-banner.svg', 'category.php?slug=whey-protein', 'Shop Protein', 'promo', 1, 2);

INSERT INTO pages (slug, title, content, meta_title) VALUES
('about-us', 'About Us', '<p>JASFIT is built for athletes and everyday fitness enthusiasts across Pakistan who want a clean, premium shopping experience for sports nutrition essentials.</p><p>We focus on curated product selection, transparent pricing in PKR, secure checkout, and responsive customer support from Lahore.</p>', 'About JASFIT'),
('shipping-policy', 'Shipping Policy', '<p>Orders are typically processed within 1–2 business days. Delivery timelines vary by city across Pakistan (Lahore, Karachi, Islamabad, and nationwide).</p><p>Free shipping applies automatically when your cart meets the free shipping threshold shown at checkout.</p>', 'Shipping Policy | JASFIT'),
('return-policy', 'Return Policy', '<p>Unopened products in original packaging may be eligible for return within 7 days of delivery, subject to inspection.</p><p>Please contact support with your order number to initiate a return request.</p>', 'Return Policy | JASFIT'),
('privacy-policy', 'Privacy Policy', '<p>JASFIT collects only the information needed to process orders and improve your shopping experience. We do not sell personal data.</p>', 'Privacy Policy | JASFIT'),
('terms', 'Terms & Conditions', '<p>By using the JASFIT website you agree to our store policies, pricing, and checkout terms. Product availability and pricing may change without notice. Prices are listed in Pakistani Rupees (PKR).</p>', 'Terms & Conditions | JASFIT'),
('faq', 'FAQ', '<h3>How long does delivery take?</h3><p>Most orders to major cities (Lahore, Karachi, Islamabad) arrive within 2–5 business days depending on courier service.</p><h3>Do you offer Cash on Delivery?</h3><p>Yes, COD is available on eligible orders across Pakistan.</p><h3>Can I track my order?</h3><p>Yes. Once shipped, tracking details appear in My Account → Orders.</p>', 'FAQ | JASFIT'),
('contact', 'Contact Us', '<p>Email: support@jsfit.com<br>Phone: +92 300 1234567<br>WhatsApp: +92 300 1234567<br>Address: Shop 12, MM Alam Road, Gulberg III, Lahore, Pakistan</p><p>We typically respond within one business day.</p>', 'Contact JASFIT');

INSERT INTO coupons (code, type, value, min_cart_value, max_discount, usage_limit, expires_at, is_active) VALUES
('JASFIT10', 'percent', 10, 999, 500, 1000, DATE_ADD(NOW(), INTERVAL 90 DAY), 1),
('FLAT200', 'fixed', 200, 1999, NULL, 500, DATE_ADD(NOW(), INTERVAL 60 DAY), 1);

-- Starter catalog (demo products for development; manage fully via admin)
INSERT INTO products (brand_id, category_id, name, slug, sku, short_description, description, ingredients, nutrition_info, usage_info, regular_price, sale_price, stock, image, is_featured, is_bestseller, is_new, is_deal, rating_avg, rating_count, sold_count, meta_title) VALUES
(1, 10, 'Optimum Nutrition Gold Standard 100% Whey', 'optimum-gold-standard-whey', 'ON-GS-WHEY', 'Popular whey protein blend for daily training nutrition.', 'Gold Standard 100% Whey is a widely recognized whey protein formula used by athletes for post-workout shakes. Product details shown are for catalog demonstration and should be verified against the official label before use.', 'Whey protein blend (concentrate, isolate, peptides), flavoring, sweetener. See product label for full ingredient list.', 'Typical serving provides a high-protein shake. Exact macros vary by flavor and batch — refer to packaging.', 'Mix one scoop with cold water or milk after training or between meals.', 6499.00, 5499.00, 40, 'assets/images/products/whey-gold.svg', 1, 1, 0, 1, 4.70, 128, 86, 'ON Gold Standard Whey | JASFIT'),
(2, 10, 'MuscleTech Nitro-Tech Whey Protein', 'muscletech-nitrotech-whey', 'MT-NT-WHEY', 'Whey peptides and isolate focused muscle-building protein.', 'Nitro-Tech is a whey protein formula positioned for strength athletes. Information is catalog-level and not a manufacturer claim set.', 'Whey protein isolate and peptides, creatine monohydrate (formula dependent), cocoa, sweetener.', 'Protein-forward formula. Check label for exact nutrition facts.', 'Mix 1 scoop with water or milk post workout.', 5999.00, 5199.00, 35, 'assets/images/products/whey-nitro.svg', 1, 1, 1, 0, 4.50, 76, 54, 'MuscleTech Nitro-Tech | JASFIT'),
(7, 11, 'Dymatize ISO100 Hydrolyzed Whey Isolate', 'dymatize-iso100', 'DYM-ISO100', 'Hydrolyzed whey protein isolate option.', 'ISO100 is a hydrolyzed whey isolate style protein designed for fast-digesting shakes. Confirm flavor availability and label details before purchase.', 'Hydrolyzed whey protein isolate, natural and artificial flavors.', 'High protein per serving with low sugar in typical flavors.', 'Mix one scoop in water. Use around training sessions.', 7999.00, 6999.00, 22, 'assets/images/products/iso100.svg', 1, 1, 1, 1, 4.80, 91, 41, 'Dymatize ISO100 | JASFIT'),
(1, 16, 'Optimum Nutrition Micronized Creatine Powder', 'on-micronized-creatine', 'ON-CREATINE', 'Micronized creatine monohydrate powder.', 'Creatine monohydrate is one of the most researched sports supplements for strength training support. Always follow label directions.', 'Creatine monohydrate.', 'Typically 3–5g creatine per serving depending on scoop size.', 'Mix one serving with water or a protein shake daily.', 1499.00, 1299.00, 80, 'assets/images/products/creatine.svg', 1, 1, 0, 1, 4.90, 210, 190, 'ON Creatine | JASFIT'),
(2, 16, 'MuscleTech Platinum Creatine', 'muscletech-platinum-creatine', 'MT-CREATINE', 'Creatine powder for strength routines.', 'Platinum Creatine provides micronized creatine monohydrate for daily performance stacks.', 'Micronized creatine monohydrate.', '5g creatine per serving (typical).', 'Take one serving daily with water.', 1599.00, NULL, 60, 'assets/images/products/creatine-mt.svg', 0, 1, 0, 0, 4.60, 64, 70, 'MuscleTech Creatine | JASFIT'),
(3, 20, 'BSN N.O.-Xplode Pre-Workout', 'bsn-noxplode', 'BSN-NOX', 'Classic pre-workout energy formula.', 'N.O.-Xplode is a pre-workout formula intended for training energy and focus. Stimulant content varies by version — review the label.', 'Caffeine, beta-alanine, citrulline and proprietary blends (version dependent).', 'See can label for caffeine content per scoop.', 'Mix one scoop with cold water 20–30 minutes before training. Do not exceed recommended serving.', 3499.00, 2999.00, 45, 'assets/images/products/preworkout.svg', 1, 1, 0, 1, 4.40, 88, 62, 'BSN N.O.-Xplode | JASFIT'),
(5, 20, 'Nutrex Outlift Pre-Workout', 'nutrex-outlift', 'NUT-OUTLIFT', 'Fully dosed pre-workout style formula.', 'Outlift is known as a transparently dosed pre-workout option. Exact formula depends on variant.', 'Citrulline, beta-alanine, caffeine anhydrous and supporting compounds.', 'Check packaging for stimulant details.', 'Use one scoop before intense workouts.', 3999.00, 3499.00, 30, 'assets/images/products/preworkout-outlift.svg', 1, 0, 1, 0, 4.55, 39, 28, 'Nutrex Outlift | JASFIT'),
(4, 17, 'BPI Sports Best BCAA', 'bpi-best-bcaa', 'BPI-BCAA', 'Flavored BCAA powder for intra-workout support.', 'Best BCAA provides branched-chain amino acids in flavored powder form for training hydration routines.', 'BCAAs, malic acid, flavoring, sweetener.', 'Typical serving delivers BCAA blend — see label.', 'Mix with water during workouts.', 2499.00, 2199.00, 55, 'assets/images/products/bcaa.svg', 1, 1, 0, 1, 4.30, 52, 47, 'BPI Best BCAA | JASFIT'),
(6, 17, 'Kevin Levrone LevroBCAA', 'kevin-levrone-levrobcaa', 'KL-BCAA', 'BCAA formula from Kevin Levrone series.', 'LevroBCAA is an amino acid powder for training support. Product specs should be confirmed on packaging.', 'L-Leucine, L-Isoleucine, L-Valine, flavor system.', 'Amino acid profile per scoop listed on label.', 'Use during or after training.', 2299.00, 1999.00, 40, 'assets/images/products/bcaa-kl.svg', 0, 0, 1, 0, 4.20, 18, 12, 'Kevin Levrone BCAA | JASFIT'),
(8, 24, 'Universal Animal Mass Gainer', 'universal-animal-mass', 'UNI-MASS', 'High-calorie weight gainer for hardgainers.', 'Animal-style mass gainer for calorie-dense shakes. Ideal when whole-food intake alone is difficult.', 'Protein blend, maltodextrin, oils, vitamins/minerals (formula dependent).', 'High calorie and carbohydrate content per serving.', 'Mix with milk or water between meals.', 5499.00, 4799.00, 25, 'assets/images/products/gainer.svg', 1, 1, 0, 1, 4.35, 44, 33, 'Universal Mass Gainer | JASFIT'),
(5, 25, 'Nutrex Lipo-6 Black Ultra Concentrate', 'nutrex-lipo6-black', 'NUT-LIPO6', 'Stimulant fat burner capsules.', 'Lipo-6 Black is a thermogenic fat burner capsule product. Not suitable for stimulant-sensitive users.', 'Caffeine and thermogenic blend — see label warnings.', 'Follow capsule directions strictly.', 'Take as directed on label with food if needed.', 2999.00, 2599.00, 48, 'assets/images/products/fatburner.svg', 1, 1, 0, 1, 4.10, 57, 49, 'Nutrex Lipo-6 | JASFIT'),
(1, 29, 'Optimum Nutrition Opti-Men Multivitamin', 'on-optimen', 'ON-OPTIMEN', 'Daily multivitamin for active men.', 'Opti-Men provides a broad vitamin and mineral profile designed for active lifestyles.', 'Vitamins, minerals, amino acid blend, botanical extracts.', 'See Supplement Facts panel.', 'Take with meals as directed.', 2499.00, 2199.00, 70, 'assets/images/products/multivitamin.svg', 1, 1, 0, 0, 4.60, 102, 77, 'ON Opti-Men | JASFIT'),
(9, 30, 'JASFIT Omega-3 Fish Oil', 'jsfit-omega3', 'JSF-OMEGA3', 'JASFIT essentials fish oil softgels.', 'Convenient omega-3 support softgels curated under JASFIT Essentials.', 'Fish oil concentrate providing EPA/DHA.', 'EPA/DHA values listed on bottle.', 'Take 1–2 softgels daily with food.', 999.00, 849.00, 120, 'assets/images/products/omega.svg', 1, 0, 1, 1, 4.40, 25, 19, 'JASFIT Omega-3 | JASFIT'),
(9, 35, 'JASFIT Pro Shaker 700ml', 'jsfit-pro-shaker-700ml', 'JSF-SHAKER', 'Leak-resistant shaker bottle with mixing grid.', 'Durable 700ml shaker designed for protein and pre-workout mixes.', 'BPA-free plastic body, screw lid, mixing grid.', 'Capacity: 700ml', 'Add powder, add liquid, shake firmly.', 499.00, 399.00, 200, 'assets/images/products/shaker.svg', 1, 1, 1, 1, 4.75, 140, 210, 'JASFIT Pro Shaker | JASFIT'),
(3, 15, 'BSN Syntha-6 Protein Powder', 'bsn-syntha6', 'BSN-SYN6', 'Ultra-premium protein matrix with rich taste profile.', 'Syntha-6 is a multi-source protein powder popular for milkshake-style shakes between meals.', 'Whey concentrate, milk protein, egg albumin, casein and more.', 'Balanced macros; flavor dependent.', 'Mix 1 scoop with cold milk or water.', 5999.00, 5299.00, 28, 'assets/images/products/syntha6.svg', 1, 1, 0, 0, 4.65, 73, 50, 'BSN Syntha-6 | JASFIT'),
(2, 18, 'MuscleTech Amino Build EAA', 'muscletech-amino-build', 'MT-AMINO', 'EAA + BCAA performance powder.', 'Amino Build supports training with essential amino acids and electrolytes.', 'EAAs, BCAAs, electrolytes, flavoring.', 'See label for amino profile.', 'Use during workouts.', 2799.00, 2399.00, 36, 'assets/images/products/eaa.svg', 0, 1, 1, 0, 4.25, 31, 22, 'MuscleTech Amino Build | JASFIT'),
(1, 13, 'Optimum Nutrition Gold Standard Casein', 'on-gold-standard-casein', 'ON-CASEIN', 'Slow-digesting micellar casein protein.', 'Ideal night-time protein option with thick shake texture.', 'Micellar casein, flavors, thickener, sweetener.', 'High protein overnight formula.', 'Mix with water or milk before bed.', 6499.00, 5899.00, 20, 'assets/images/products/casein.svg', 1, 0, 0, 0, 4.55, 40, 18, 'ON Casein | JASFIT'),
(9, 26, 'JASFIT CLA Softgels', 'jsfit-cla', 'JSF-CLA', 'Conjugated linoleic acid softgels.', 'JASFIT CLA softgels for weight-management stacks.', 'CLA from safflower oil.', 'See Supplement Facts.', 'Take with meals as directed.', 1299.00, 1099.00, 90, 'assets/images/products/cla.svg', 0, 0, 1, 0, 4.00, 12, 9, 'JASFIT CLA | JASFIT'),
(4, 27, 'BPI Sports Liquid Carnitine', 'bpi-liquid-carnitine', 'BPI-CARN', 'Liquid L-Carnitine formula.', 'Convenient liquid carnitine for daily routines.', 'L-Carnitine, purified water, flavor system.', 'Serving size on bottle.', 'Take once daily or as directed.', 1999.00, 1699.00, 42, 'assets/images/products/carnitine.svg', 0, 1, 0, 1, 4.15, 27, 24, 'BPI Carnitine | JASFIT'),
(9, 33, 'JASFIT Collagen Peptides', 'jsfit-collagen', 'JSF-COLLAGEN', 'Unflavored collagen peptides powder.', 'Collagen peptides to support an active recovery lifestyle.', 'Hydrolyzed collagen peptides.', 'Protein from collagen per scoop on label.', 'Mix into coffee, shakes or water.', 1899.00, 1599.00, 55, 'assets/images/products/collagen.svg', 1, 0, 1, 0, 4.35, 16, 11, 'JASFIT Collagen | JASFIT');

INSERT INTO product_variants (product_id, sku, label, flavor, size, regular_price, sale_price, stock, is_default) VALUES
(1, 'ON-GS-2LB-CHO', '2 lb / Chocolate', 'Chocolate', '2 lb', 6499, 5499, 20, 1),
(1, 'ON-GS-5LB-CHO', '5 lb / Chocolate', 'Chocolate', '5 lb', 10499, 9299, 12, 0),
(1, 'ON-GS-2LB-VAN', '2 lb / Vanilla', 'Vanilla', '2 lb', 6499, 5499, 8, 0),
(2, 'MT-NT-2LB', '2 lb / Milk Chocolate', 'Milk Chocolate', '2 lb', 5999, 5199, 18, 1),
(2, 'MT-NT-4LB', '4 lb / Milk Chocolate', 'Milk Chocolate', '4 lb', 8999, 7999, 10, 0),
(3, 'DYM-ISO-1.6', '1.6 lb / Gourmet Chocolate', 'Gourmet Chocolate', '1.6 lb', 7999, 6999, 14, 1),
(3, 'DYM-ISO-3', '3 lb / Gourmet Chocolate', 'Gourmet Chocolate', '3 lb', 11999, 10499, 8, 0),
(4, 'ON-CRE-300', '300 g Unflavored', 'Unflavored', '300 g', 1499, 1299, 50, 1),
(4, 'ON-CRE-600', '600 g Unflavored', 'Unflavored', '600 g', 2499, 2199, 30, 0),
(6, 'BSN-NOX-30', '30 Servings / Blue Raz', 'Blue Raz', '30 Servings', 3499, 2999, 25, 1),
(6, 'BSN-NOX-60', '60 Servings / Blue Raz', 'Blue Raz', '60 Servings', 5499, 4799, 15, 0),
(8, 'BPI-BCAA-30', '30 Servings / Snow Cone', 'Snow Cone', '30 Servings', 2499, 2199, 30, 1),
(10, 'UNI-MASS-6', '6 lb / Chocolate', 'Chocolate', '6 lb', 5499, 4799, 15, 1),
(10, 'UNI-MASS-12', '12 lb / Chocolate', 'Chocolate', '12 lb', 8999, 7999, 8, 0),
(14, 'JSF-SHAKER-BLK', '700ml / Black', 'Black', '700ml', 499, 399, 120, 1),
(14, 'JSF-SHAKER-ORG', '700ml / Orange', 'Orange', '700ml', 499, 399, 80, 0);

INSERT INTO product_images (product_id, image_path, alt_text, sort_order) VALUES
(1, 'assets/images/products/whey-gold.svg', 'Gold Standard Whey', 1),
(2, 'assets/images/products/whey-nitro.svg', 'Nitro-Tech Whey', 1),
(3, 'assets/images/products/iso100.svg', 'ISO100', 1),
(4, 'assets/images/products/creatine.svg', 'Creatine', 1),
(6, 'assets/images/products/preworkout.svg', 'Pre-Workout', 1),
(8, 'assets/images/products/bcaa.svg', 'BCAA', 1),
(14, 'assets/images/products/shaker.svg', 'Shaker', 1);

INSERT INTO reviews (product_id, reviewer_name, rating, title, comment, status, is_demo) VALUES
(1, 'Aarav S.', 5, 'Great daily whey', 'Smooth mix and solid post-workout option. Demo review for storefront presentation.', 'approved', 1),
(4, 'Neha K.', 5, 'Staple creatine', 'Easy unflavored creatine for my strength block. Demo review.', 'approved', 1),
(6, 'Rohan M.', 4, 'Good pre-workout kick', 'Noticeable energy for evening sessions. Demo review.', 'approved', 1),
(14, 'Ishita P.', 5, 'Does not leak', 'Packs well in gym bag. Demo review.', 'approved', 1);

INSERT INTO customers (name, email, phone, password, is_active) VALUES
('Demo Customer', 'customer@jsfit.com', '+92 300 1234567', '$2y$10$xXaTjweVix/KsL4PpTOk3Ole2Okswnd2V5z20K6CWC/jpOAZ2fOsm', 1);
-- Demo customer password: Customer@123
