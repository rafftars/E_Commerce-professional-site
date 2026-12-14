<?php
/**
 * CLEAN&FAIRCOS - MYSQL SCHEMA + DEMO DATA (AUTO-INSTALL)
 * =====================================================
 * YE FILE DATABASE KA SCHEMA + DEMO DATA RAKHTI HAI.
 *
 * Direct browser access par kuch nahi khulti (upar wali guard
 * line foran exit kar deti hai) - data leak ka koi risk nahi.
 * Auto-installer (includes/database.php) pehli visit par is
 * schema ko database me chala deta hai.
 */

if (!defined('NURA')) { http_response_code(403); exit('Direct access not allowed'); }

return <<<'SCHEMA_SQL'
CREATE TABLE IF NOT EXISTS settings (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  skey VARCHAR(64) NOT NULL,
  svalue TEXT NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_skey (skey)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS categories (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(120) NOT NULL,
  image VARCHAR(255) DEFAULT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cat_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS products (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  category_id INT UNSIGNED DEFAULT NULL,
  name VARCHAR(150) NOT NULL,
  slug VARCHAR(160) NOT NULL,
  concern VARCHAR(60) DEFAULT NULL,
  price DECIMAL(10,2) NOT NULL,
  sale_price DECIMAL(10,2) DEFAULT NULL,
  stock INT NOT NULL DEFAULT 0,
  short_desc VARCHAR(500) DEFAULT NULL,
  description TEXT,
  image VARCHAR(255) DEFAULT NULL,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_prod_slug (slug),
  KEY idx_prod_cat (category_id),
  CONSTRAINT fk_prod_cat FOREIGN KEY (category_id) REFERENCES categories (id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  username VARCHAR(50) DEFAULT NULL,
  email VARCHAR(150) NOT NULL,
  phone VARCHAR(30) DEFAULT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_user_email (email),
  UNIQUE KEY uq_user_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS orders (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_no VARCHAR(20) NOT NULL,
  user_id INT UNSIGNED DEFAULT NULL,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  address VARCHAR(300) NOT NULL,
  city VARCHAR(60) NOT NULL,
  notes VARCHAR(500) DEFAULT NULL,
  subtotal DECIMAL(10,2) NOT NULL DEFAULT 0,
  shipping DECIMAL(10,2) NOT NULL DEFAULT 0,
  total DECIMAL(10,2) NOT NULL DEFAULT 0,
  payment_method ENUM('cod','bank_transfer') NOT NULL DEFAULT 'cod',
  payment_status ENUM('pending','submitted','approved','rejected') NOT NULL DEFAULT 'pending',
  order_status ENUM('pending','confirmed','processing','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending',
  receipt_image VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_order_no (order_no),
  KEY idx_order_user (user_id),
  CONSTRAINT fk_order_user FOREIGN KEY (user_id) REFERENCES users (id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS order_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED DEFAULT NULL,
  product_name VARCHAR(150) NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  qty INT NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  KEY idx_item_order (order_id),
  CONSTRAINT fk_item_order FOREIGN KEY (order_id) REFERENCES orders (id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS contact_messages (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  subject VARCHAR(150) NOT NULL,
  message TEXT NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS login_attempts (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  identity VARCHAR(150) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  attempted_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_attempt_identity (identity),
  KEY idx_attempt_ip (ip)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS banners (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  title VARCHAR(150) NOT NULL,
  subtitle VARCHAR(255) DEFAULT NULL,
  button_text VARCHAR(60) DEFAULT NULL,
  button_link VARCHAR(255) DEFAULT NULL,
  image VARCHAR(255) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS reviews (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED DEFAULT NULL,
  reviewer_name VARCHAR(100) NOT NULL,
  email VARCHAR(150) DEFAULT NULL,
  rating TINYINT NOT NULL DEFAULT 5,
  title VARCHAR(150) DEFAULT NULL,
  comment TEXT NOT NULL,
  source VARCHAR(20) NOT NULL DEFAULT 'customer',
  is_verified TINYINT(1) NOT NULL DEFAULT 0,
  status VARCHAR(20) NOT NULL DEFAULT 'approved',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_reviews_product (product_id),
  CONSTRAINT fk_review_prod FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO settings (skey, svalue) VALUES
('site_name', 'Clean&FairCos'),
('site_tagline', 'Pure Beauty, Naturally'),
('announcement', 'Free Shipping on orders over Rs. 2,500  |  Flat 15% OFF on 11.11 Sale'),
('phone', '0300-1234567'),
('email', 'support@cleanfaircos.pk'),
('whatsapp', '923001234567'),
('address', '123-C, Gulberg III, Lahore, Pakistan'),
('cities', 'Lahore, Karachi, Islamabad, Rawalpindi, Faisalabad, Multan, Peshawar, Quetta, Sialkot, Gujranwala, Hyderabad, Sukkur'),
('shipping_flat', '150'),
('free_shipping_min', '2500'),
('bank_details', 'Bank Name: Meezan Bank
Account Title: Clean&FairCos
Account No: 0123-0102734567
IBAN: PK36MEZN0001230102734567
Easypaisa / JazzCash: 0300-1234567'),
('facebook', 'https://facebook.com/cleanfaircos'),
('instagram', 'https://instagram.com/cleanfaircos');
INSERT IGNORE INTO categories (name, slug, image) VALUES
('Skincare', 'skincare', 'categories/skincare.jpg'),
('Face Wash', 'face-wash', 'categories/face-wash.jpg'),
('Serums', 'serums', 'categories/serums.jpg'),
('Moisturizers', 'moisturizers', 'categories/moisturizers.jpg'),
('Body Care', 'body-care', 'categories/body-care.jpg'),
('Hair Care', 'hair-care', 'categories/hair-care.jpg');
INSERT IGNORE INTO banners (title, subtitle, button_text, button_link, image, sort_order, is_active) VALUES
('Pure Beauty,\nNaturally Yours', 'Korean-inspired skincare made with rice extract, vitamin C and love - for Pakistani skin.', 'Shop Now', 'shop', 'assets/images/banners/banner-1.jpg', 1, 1),
('The Rice Glow\nSeries is Here', 'Glass-skin secrets from Korea - serums, creams and cleansers powered by black rice.', 'Discover Serums', 'category/serums', 'assets/images/banners/banner-2.jpg', 2, 1),
('11.11 Sale\nFlat 15% OFF', 'Limited time deal on bestsellers. Free shipping on orders over Rs. 2,500.', 'Grab the Deals', 'shop', 'assets/images/banners/banner-3.jpg', 3, 1);
INSERT IGNORE INTO products (category_id, name, slug, concern, price, sale_price, stock, short_desc, description, image, is_featured, is_active) VALUES
(2, 'Korean Black Rice Face Wash', 'korean-black-rice-face-wash', 'brightening', 1450.00, 1230.00, 40, 'Gentle gel-to-foam cleanser with black rice extract that brightens and softens dull skin.', 'Korean Black Rice Face Wash deep cleanses without stripping natural oils.
Enriched with black rice bran extract, amino acids and glycerin.
Removes makeup, sunscreen and daily grime in one wash.
Suitable for all skin types - use morning and night.
How to use: take a small amount, massage on damp face for 30 seconds and rinse.', 'products/korean-black-rice-face-wash.jpg', 1, 1),
(2, 'Vitamin C Brightening Face Wash', 'vitamin-c-brightening-face-wash', 'brightening', 1150.00, NULL, 55, 'Daily cleanser with 5% Vitamin C that fades dullness and evens out skin tone.', 'A refreshing foaming cleanser infused with stabilized Vitamin C and orange peel extract.
Helps fade dark spots and adds a healthy glow with every wash.
Sulfate-free formula - safe for sensitive skin.
How to use: massage on damp face, rinse well. Follow with Vitamin C serum for best results.', 'products/vitamin-c-brightening-face-wash.jpg', 0, 1),
(2, 'Neem & Tea Tree Purifying Face Wash', 'neem-tea-tree-purifying-face-wash', 'acne', 990.00, 845.00, 60, 'Anti-acne face wash with neem and tea tree oil that controls excess oil and breakouts.', 'Clinically inspired purifying wash for oily and acne-prone skin.
Neem extract calms redness while tea tree oil fights acne bacteria.
Controls oil for up to 8 hours without over-drying.
How to use: wash twice daily. Avoid direct eye contact.', 'products/neem-tea-tree-purifying-face-wash.jpg', 0, 1),
(2, 'Rose Water Gentle Foaming Face Wash', 'rose-water-gentle-foaming-face-wash', 'hydration', 1090.00, NULL, 45, 'Ultra-soft foaming face wash with rose water - perfect for dry and sensitive skin.', 'A soap-free, pH balanced cleanser built on pure rose water.
Hydrates while it cleans, leaving skin soft and calm.
Dermatologist tested, zero parabens.
How to use: use morning and evening on damp skin.', 'products/rose-water-gentle-foaming-face-wash.jpg', 0, 1),
(3, 'Rice Extract Glow Serum', 'rice-extract-glow-serum', 'brightening', 2250.00, 1910.00, 30, 'Bestselling glass-skin serum with 70% rice extract for a lit-from-within glow.', 'Our signature Korean-style serum with 70% rice bran ferment.
Visibly brightens dull skin, fades acne marks and refines texture.
Lightweight, fast absorbing, layers beautifully under makeup.
How to use: apply 2-3 drops on clean skin morning and night before moisturizer.', 'products/rice-extract-glow-serum.jpg', 1, 1),
(3, 'Vitamin C 20% Face Serum', 'vitamin-c-20-face-serum', 'brightening', 2650.00, NULL, 25, 'High-potency 20% Vitamin C serum for dark spots, dullness and uneven tone.', 'A stabilized 20% L-ascorbic acid serum boosted with Vitamin E and ferulic acid.
Targets dark spots, sun damage and dullness in 4 weeks.
Packaged in UV-protective amber glass.
How to use: apply 3-4 drops every morning, follow with sunscreen.', 'products/vitamin-c-20-face-serum.jpg', 1, 1),
(3, 'Niacinamide 10% + Zinc Serum', 'niacinamide-10-zinc-serum', 'acne', 1990.00, NULL, 35, 'Oil-control serum with 10% niacinamide and zinc PCA for clearer, calmer skin.', 'The perfect everyday serum for oily, acne-prone skin.
Niacinamide minimizes pores and regulates sebum, zinc soothes active breakouts.
Non-sticky gel texture, fragrance free.
How to use: 2-3 drops morning or night, safe to layer with other serums.', 'products/niacinamide-10-zinc-serum.jpg', 0, 1),
(3, 'Hyaluronic Acid Hydration Serum', 'hyaluronic-acid-hydration-serum', 'hydration', 2150.00, 1830.00, 30, 'Triple-weight hyaluronic acid serum that floods skin with 72-hour moisture.', 'Three molecular weights of hyaluronic acid hydrate every layer of skin.
Plumps fine lines, cools redness and gives a dewy finish.
Perfect for dry, dehydrated and sensitive skin.
How to use: apply on slightly damp skin morning and night.', 'products/hyaluronic-acid-hydration-serum.jpg', 0, 1),
(4, 'Black Rice Daily Moisturizer Cream', 'black-rice-daily-moisturizer-cream', 'hydration', 1850.00, NULL, 40, 'Silky day cream with black rice water and ceramides for 24-hour softness.', 'A cushiony daily moisturizer with black rice water, ceramides and squalane.
Strengthens the skin barrier and locks in serum hydration.
Non-greasy finish - works great under makeup.
How to use: apply after serum, morning and night.', 'products/black-rice-daily-moisturizer-cream.jpg', 1, 1),
(4, 'Aloe Vera Soothing Gel 300ml', 'aloe-vera-soothing-gel-300ml', 'hydration', 1350.00, NULL, 50, 'Multi-purpose 99% pure aloe vera gel for face, body and hair.', '99% pure aloe vera gel harvested from organically grown plants.
Soothes sunburn, calms irritation and hydrates instantly.
One jar for face, body, hair and after-shave care.
How to use: apply a generous layer wherever needed, no need to rinse.', 'products/aloe-vera-soothing-gel-300ml.jpg', 1, 1),
(4, 'Pink Glow Night Repair Cream', 'pink-glow-night-repair-cream', 'anti-aging', 2450.00, 2080.00, 25, 'Rich overnight cream with peptides and rice ferment that repairs while you sleep.', 'A luxurious night cream with peptides, niacinamide and rice ferment.
Supports collagen, smooths fine lines and restores glow overnight.
Wake up with plump, rested skin.
How to use: apply as the last step of your night routine.', 'products/pink-glow-night-repair-cream.jpg', 0, 1),
(4, 'Invisible Sunscreen SPF 60 Fluid', 'invisible-sunscreen-spf-60-fluid', 'sun-protection', 2200.00, NULL, 45, 'Weightless SPF 60 fluid - no white cast, no stickiness, perfect under makeup.', 'Broad-spectrum SPF 60 PA++++ in a featherlight fluid texture.
No white cast on any skin tone, no pilling under makeup.
Powered with niacinamide for extra brightening.
How to use: apply 2 finger-lengths every morning, reapply every 3 hours outdoors.', 'products/invisible-sunscreen-spf-60-fluid.jpg', 1, 1),
(1, 'Rice Water Glass Skin Face Mask', 'rice-water-glass-skin-face-mask', 'brightening', 1250.00, NULL, 30, '10-minute rinse-off mask with rice water for instant glass-skin glow.', 'A creamy rinse-off mask packed with rice water and rice bran oil.
Instantly boosts glow and softness - perfect before events.
Gentle enough for weekly use on all skin types.
How to use: apply on clean face, wait 10 minutes, rinse with lukewarm water.', 'products/rice-water-glass-skin-face-mask.jpg', 0, 1),
(1, 'Walnut & Rice Gentle Face Scrub', 'walnut-rice-gentle-face-scrub', 'brightening', 950.00, 795.00, 0, 'Fine-particle scrub with walnut shell and rice powder for smooth, polished skin.', 'A non-scratching physical scrub with finely milled walnut shell and rice powder.
Lifts away dead skin and blackheads without micro-tears.
Enriched with honey and almond oil so skin never feels stripped.
How to use: massage gently for 1 minute, once or twice a week.', 'products/walnut-rice-gentle-face-scrub.jpg', 0, 1),
(1, 'Under Eye Brightening Cream', 'under-eye-brightening-cream', 'anti-aging', 1690.00, NULL, 3, 'Caffeine + vitamin K eye cream that fades dark circles and puffy eyes.', 'A fast-absorbing eye cream with 5% caffeine, vitamin K and peptides.
Visibly fades dark circles in 3-4 weeks and depuffs tired eyes.
Metal-tip applicator gives a cooling massage.
How to use: tap a rice-grain amount around each eye morning and night.', 'products/under-eye-brightening-cream.jpg', 0, 1),
(1, 'Korean Glass Skin Essence Toner', 'korean-glass-skin-essence-toner', 'hydration', 1950.00, NULL, 35, 'Fermented rice essence toner - the first step to real glass skin.', 'A watery-light essence toner with fermented rice filtrate and panthenol.
Preps skin to absorb serums 2x better.
Skin looks bouncy, smooth and glass-like with daily use.
How to use: pour into palms and pat onto face after cleansing.', 'products/korean-glass-skin-essence-toner.jpg', 1, 1),
(5, 'Rice Milk Deep Moisture Body Lotion', 'rice-milk-deep-moisture-body-lotion', 'dryness', 1550.00, NULL, 40, 'Lightweight 24-hour body lotion with rice milk and shea for soft, silky skin.', 'A fast-absorbing lotion with rice milk, shea butter and vitamin E.
24-hour moisture without any sticky feel.
Light floral scent, suitable for all seasons.
How to use: apply all over after bath, focus on knees and elbows.', 'products/rice-milk-deep-moisture-body-lotion.jpg', 0, 1),
(5, 'Shea Butter Whipped Body Butter', 'shea-butter-whipped-body-butter', 'dryness', 1750.00, 1490.00, 30, 'Fluffy whipped body butter with raw shea for very dry, flaky skin.', 'Whipped to a cloud-like texture with raw unrefined shea and cocoa butter.
Melts into very dry elbows, knees, heels and hands.
Intensive repair for winter skin.
How to use: massage into damp skin after shower.', 'products/shea-butter-whipped-body-butter.jpg', 0, 1),
(5, 'Korean Sea Salt Body Scrub', 'korean-sea-salt-body-scrub', 'brightening', 1890.00, NULL, 25, 'Polishing body scrub with Korean sea salt and coconut oil for silky skin.', 'Fine Korean sea salt suspended in coconut and grapeseed oils.
Polishes away dead skin and rough patches in one shower.
Leaves a soft glow - no need for extra lotion after.
How to use: scoop a handful, scrub on damp skin, rinse well. Use weekly.', 'products/korean-sea-salt-body-scrub.jpg', 0, 1),
(5, 'Vitamin C Hand & Nail Cream', 'vitamin-c-hand-nail-cream', 'dryness', 690.00, NULL, 60, 'Non-greasy hand cream with vitamin C that brightens and softens hands.', 'A pocket-size hand cream with vitamin C, glycerin and jojoba oil.
Softens rough hands, brightens knuckles and strengthens nails.
Absorbs in seconds - no slippery grip.
How to use: apply after every handwash.', 'products/vitamin-c-hand-nail-cream.jpg', 0, 1),
(6, 'Black Rice Repair Shampoo 400ml', 'black-rice-repair-shampoo-400ml', 'hair-fall', 1650.00, NULL, 35, 'Sulfate-free shampoo with black rice protein that repairs damaged, brittle hair.', 'A gentle sulfate-free shampoo powered by black rice protein and biotin.
Repairs damage from coloring and heat styling, reduces breakage.
Safe for colored and keratin-treated hair.
How to use: massage into wet scalp, rinse, follow with conditioner.', 'products/black-rice-repair-shampoo-400ml.jpg', 1, 1),
(6, 'Rice Water Strengthening Conditioner', 'rice-water-strengthening-conditioner', 'hair-fall', 1450.00, NULL, 40, 'Detangling rice water conditioner that strengthens strands and adds mirror shine.', 'A creamy conditioner with fermented rice water and argan oil.
Detangles instantly, seals split ends and adds mirror-like shine.
Light enough for oily scalps.
How to use: apply mid-length to ends, wait 2 minutes, rinse.', 'products/rice-water-strengthening-conditioner.jpg', 0, 1),
(6, 'Onion & Biotin Hair Growth Oil', 'onion-biotin-hair-growth-oil', 'hair-fall', 1150.00, 975.00, 45, 'Non-stinky onion oil with biotin that boosts growth and controls hair fall.', 'A lightweight pre-wash oil with blackseed onion extract, biotin and rosemary.
Reduces hair fall in 6 weeks and wakes up sleepy follicles.
Zero lingering smell - rosemary and lavender mask it fully.
How to use: massage into scalp twice a week, wash after 1 hour.', 'products/onion-biotin-hair-growth-oil.jpg', 0, 1),
(6, 'Hair Fall Defense Leave-In Serum', 'hair-fall-defense-leave-in-serum', 'hair-fall', 1350.00, NULL, 30, 'Lightweight leave-in serum that seals split ends and protects from heat.', 'A weightless leave-in serum with rice protein and heat-protect polymers.
Seals split ends, tames frizz and guards up to 220C heat.
Perfect before blow-dry or straightening.
How to use: pump 1-2 times into palm, apply on damp ends.', 'products/hair-fall-defense-leave-in-serum.jpg', 0, 1);
INSERT IGNORE INTO users (name, username, email, phone, password, role, is_active, created_at) VALUES
('Admin', 'admin', 'admin@cleanfaircos.pk', '0300-1234567', '$2y$10$uQnticTumSKQk36l1la08u.bYQAa4TBx7wSnTxY0LIxnxm3WEjYRi', 'admin', 1, NOW()),
('Ayesha Khan', NULL, 'ayesha@example.com', '0301-2345678', '$2y$10$g9gGyzf5XQcB5VlV5V0vA.nu6Rvb3MW0bSQ/m2JC9DZcJE5Mc1h5W', 'customer', 1, NOW() - INTERVAL 30 DAY),
('Hamza Ahmed', NULL, 'hamza@example.com', '0333-9876543', '$2y$10$g9gGyzf5XQcB5VlV5V0vA.nu6Rvb3MW0bSQ/m2JC9DZcJE5Mc1h5W', 'customer', 1, NOW() - INTERVAL 25 DAY),
('Fatima Noor', NULL, 'fatima@example.com', '0345-1122334', '$2y$10$g9gGyzf5XQcB5VlV5V0vA.nu6Rvb3MW0bSQ/m2JC9DZcJE5Mc1h5W', 'customer', 1, NOW() - INTERVAL 20 DAY);
INSERT IGNORE INTO contact_messages (name, email, subject, message, is_read, created_at) VALUES
('Sana Tariq', 'sana@example.com', 'Bulk order for salon', 'Assalam o Alaikum, I run a beauty salon in Rawalpindi. Do you offer wholesale rates for the rice extract series? I need around 50 pieces monthly.', 0, NOW() - INTERVAL 3 DAY),
('Bilal Raza', 'bilal@example.com', 'Cash on delivery in Multan?', 'Is cash on delivery available in Multan? And how many days does delivery usually take?', 1, NOW() - INTERVAL 5 DAY);
INSERT IGNORE INTO orders (order_no, user_id, name, email, phone, address, city, notes, subtotal, shipping, total, payment_method, payment_status, order_status, receipt_image, created_at) VALUES
('NS260711-9F2C', 2, 'Ayesha Khan', 'ayesha@example.com', '0301-2345678', 'House 45, Street 12, DHA Phase 5', 'Lahore', NULL, 4370.00, 0.00, 4370.00, 'cod', 'pending', 'confirmed', NULL, NOW() - INTERVAL 6 DAY);
SET @oid0 = LAST_INSERT_ID();
INSERT IGNORE INTO order_items (order_id, product_id, product_name, price, qty) VALUES
(@oid0, 5, 'Rice Extract Glow Serum', 1910.00, 1),
(@oid0, 1, 'Korean Black Rice Face Wash', 1230.00, 2);
INSERT IGNORE INTO orders (order_no, user_id, name, email, phone, address, city, notes, subtotal, shipping, total, payment_method, payment_status, order_status, receipt_image, created_at) VALUES
('NS260718-4B7E', 3, 'Hamza Ahmed', 'hamza@example.com', '0333-9876543', 'Flat 8-B, Sea Breeze Apartments, Clifton', 'Karachi', NULL, 4850.00, 0.00, 4850.00, 'bank_transfer', 'submitted', 'processing', 'receipts/demo-receipt.jpg', NOW() - INTERVAL 4 DAY);
SET @oid1 = LAST_INSERT_ID();
INSERT IGNORE INTO order_items (order_id, product_id, product_name, price, qty) VALUES
(@oid1, 6, 'Vitamin C 20% Face Serum', 2650.00, 1),
(@oid1, 12, 'Invisible Sunscreen SPF 60 Fluid', 2200.00, 1);
INSERT IGNORE INTO orders (order_no, user_id, name, email, phone, address, city, notes, subtotal, shipping, total, payment_method, payment_status, order_status, receipt_image, created_at) VALUES
('NS260722-7D1A', 4, 'Fatima Noor', 'fatima@example.com', '0345-1122334', 'Street 21, F-7/3', 'Islamabad', NULL, 4250.00, 0.00, 4250.00, 'cod', 'pending', 'delivered', NULL, NOW() - INTERVAL 10 DAY);
SET @oid2 = LAST_INSERT_ID();
INSERT IGNORE INTO order_items (order_id, product_id, product_name, price, qty) VALUES
(@oid2, 10, 'Aloe Vera Soothing Gel 300ml', 1350.00, 2),
(@oid2, 17, 'Rice Milk Deep Moisture Body Lotion', 1550.00, 1);
INSERT IGNORE INTO orders (order_no, user_id, name, email, phone, address, city, notes, subtotal, shipping, total, payment_method, payment_status, order_status, receipt_image, created_at) VALUES
('NS260726-2C8F', 2, 'Ayesha Khan', 'ayesha@example.com', '0301-2345678', 'House 45, Street 12, DHA Phase 5', 'Lahore', NULL, 3100.00, 0.00, 3100.00, 'bank_transfer', 'approved', 'shipped', 'receipts/demo-receipt-2.jpg', NOW() - INTERVAL 2 DAY);
SET @oid3 = LAST_INSERT_ID();
INSERT IGNORE INTO order_items (order_id, product_id, product_name, price, qty) VALUES
(@oid3, 21, 'Black Rice Repair Shampoo 400ml', 1650.00, 1),
(@oid3, 22, 'Rice Water Strengthening Conditioner', 1450.00, 1);
INSERT IGNORE INTO reviews (product_id, user_id, reviewer_name, email, rating, title, comment, source, is_verified, status, created_at) VALUES
(1, NULL, 'Sana M.', 'sana@example.com', 5, 'Gentle and effective', 'Black rice face wash meri dull skin ko 2 hafte me fresh kar diya. Foam bhi bohat soft hai, skin kabhi dry nahi hoti. Highly recommended!', 'admin', 1, 'approved', NOW() - INTERVAL 9 DAY),
(1, NULL, 'Hina R.', 'hina@example.com', 4, 'Good for daily use', 'Nice mild cleanser for morning routine. Fragrance bohat light hai jo mujhe pasand aaya. Packaging bhi premium thi.', 'customer', 0, 'approved', NOW() - INTERVAL 7 DAY),
(5, NULL, 'Ayesha K.', 'ayesha@example.com', 5, 'Glow is REAL', 'Rice Extract Glow Serum ne meri dull skin 3 hafte me glow kar di. Acne marks bhi fade ho rahe hain. Ab meri poori family use karti hai!', 'customer', 1, 'approved', NOW() - INTERVAL 12 DAY),
(5, NULL, 'Mahnoor S.', 'mahnoor@example.com', 5, 'Best serum in this price', 'Main ne bohat serums try kiye lekin ye wala sab se lightweight hai. Makeup ke neeche bhi perfectly baithta hai. Repurchase zaroor karungi.', 'admin', 1, 'approved', NOW() - INTERVAL 6 DAY),
(6, NULL, 'Fatima N.', 'fatima@example.com', 4, 'Dark spots fading', 'Vitamin C 20% serum strong hai - pehle hafte thora tingling hoti thi phir skin adjust ho gayi. Spots 4 weeks me visibly kam hui.', 'customer', 0, 'approved', NOW() - INTERVAL 8 DAY),
(10, NULL, 'Kiran A.', 'kiran@example.com', 5, 'Aloe gel must have', '99% pure aloe vera sach me pure hai. Sunburn aur face dono par use karti hoon. Ghar mein hamesha rakhna chahiye!', 'customer', 1, 'approved', NOW() - INTERVAL 5 DAY),
(12, NULL, 'Zoya A.', 'zoya@example.com', 5, 'No white cast at all', 'Finally a sunscreen with no white cast! Under makeup it disappears completely. SPF 60 Pakistani dhoop ke liye perfect hai.', 'admin', 1, 'approved', NOW() - INTERVAL 4 DAY),
(21, NULL, 'Usman B.', 'usman@example.com', 4, 'Hair fall kam hui', 'Shampoo ki lather achi hai aur hair fall 6 weeks me kaafi kam hui. Wife bhi ab yehi use karti hai.', 'customer', 1, 'approved', NOW() - INTERVAL 3 DAY),
(3, NULL, 'Rida T.', 'rida@example.com', 5, 'Acne controlled', 'Neem and tea tree face wash ne meri oily skin ka oil control kiya. Naye pimples bhi kam aaye hain. Delivery bhi fast thi.', 'customer', 0, 'approved', NOW() - INTERVAL 2 DAY),
(9, NULL, 'Zoya A.', 'zoya@example.com', 4, 'Night cream - soft skin', 'Cream bohat rich hai, sardi mein perfect. Subah utho to skin soft aur plump lagti hai. Thora heavy hai oily skin walon ke liye.', 'customer', 0, 'pending', NOW() - INTERVAL 1 DAY);
SCHEMA_SQL;
