-- Homepage section controls (run once on live if columns missing)
ALTER TABLE categories
  ADD COLUMN IF NOT EXISTS tagline VARCHAR(255) NULL AFTER description,
  ADD COLUMN IF NOT EXISTS show_on_home TINYINT(1) NOT NULL DEFAULT 0 AFTER is_active,
  ADD COLUMN IF NOT EXISTS show_in_hero TINYINT(1) NOT NULL DEFAULT 0 AFTER show_on_home,
  ADD COLUMN IF NOT EXISTS show_as_section TINYINT(1) NOT NULL DEFAULT 0 AFTER show_in_hero;

ALTER TABLE deals
  ADD COLUMN IF NOT EXISTS subtitle VARCHAR(255) NULL AFTER title,
  ADD COLUMN IF NOT EXISTS image VARCHAR(255) NULL AFTER subtitle,
  ADD COLUMN IF NOT EXISTS button_text VARCHAR(80) NULL DEFAULT 'Shop Deals' AFTER image,
  ADD COLUMN IF NOT EXISTS link_url VARCHAR(255) NULL DEFAULT 'shop.php?deal=1' AFTER button_text;
