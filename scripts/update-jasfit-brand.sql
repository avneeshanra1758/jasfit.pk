-- Rebrand store content JSFIT -> JASFIT (run on local + live)
UPDATE website_settings SET setting_value = 'JASFIT' WHERE setting_key = 'store_name';
UPDATE website_settings SET setting_value = 'Train Harder. Recover Faster. Live Stronger.' WHERE setting_key = 'store_tagline';
UPDATE website_settings SET setting_value = 'JASFIT is a premium fitness supplements store in Pakistan focused on quality sports nutrition, convenient shopping, and reliable customer support.' WHERE setting_key = 'footer_about';
UPDATE website_settings SET setting_value = REPLACE(setting_value, 'JSFIT', 'JASFIT') WHERE setting_value LIKE '%JSFIT%';
UPDATE website_settings SET setting_value = REPLACE(setting_value, 'Account Name: JASFIT', 'Account Name: JASFIT') WHERE setting_key = 'bank_details';

UPDATE pages SET title = REPLACE(title, 'JSFIT', 'JASFIT'), content = REPLACE(content, 'JSFIT', 'JASFIT'), meta_title = REPLACE(IFNULL(meta_title,''), 'JSFIT', 'JASFIT') WHERE content LIKE '%JSFIT%' OR title LIKE '%JSFIT%' OR meta_title LIKE '%JSFIT%';

UPDATE brands SET name = 'JASFIT Essentials', slug = 'jasfit-essentials', description = 'JASFIT curated essentials collection for everyday training.' WHERE slug IN ('jsfit-essentials', 'jasfit-essentials') OR name LIKE '%JSFIT Essentials%';

UPDATE products SET name = REPLACE(name, 'JSFIT', 'JASFIT'), short_description = REPLACE(IFNULL(short_description,''), 'JSFIT', 'JASFIT'), description = REPLACE(IFNULL(description,''), 'JSFIT', 'JASFIT'), meta_title = REPLACE(IFNULL(meta_title,''), 'JSFIT', 'JASFIT') WHERE name LIKE '%JSFIT%' OR description LIKE '%JSFIT%' OR meta_title LIKE '%JSFIT%';

UPDATE categories SET meta_title = REPLACE(IFNULL(meta_title,''), 'JSFIT', 'JASFIT'), description = REPLACE(IFNULL(description,''), 'JSFIT', 'JASFIT') WHERE meta_title LIKE '%JSFIT%' OR description LIKE '%JSFIT%';

UPDATE coupons SET code = 'JASFIT10' WHERE code = 'JSFIT10';

UPDATE admins SET name = 'JASFIT Admin' WHERE email = 'admin@jsfit.com' AND name LIKE '%JSFIT%';
