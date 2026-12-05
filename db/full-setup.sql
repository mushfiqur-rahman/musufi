-- Musufi: full database setup (all tables + starter catalogue).
-- Import ONCE into an EMPTY database in phpMyAdmin.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS schema_migrations (
  version VARCHAR(100) PRIMARY KEY,
  applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===== 001_init.sql =====
-- Musufi initial schema. All times are stored in UTC.

CREATE TABLE customers (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email         VARCHAR(254) NOT NULL,
  name          VARCHAR(80)  NULL,
  phone         VARCHAR(11)  NULL,
  address       VARCHAR(300) NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_login_at DATETIME NULL,
  UNIQUE KEY uq_customers_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One-time login codes sent by email. Only an HMAC of the code is stored.
CREATE TABLE login_codes (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email      VARCHAR(254) NOT NULL,
  code_hash  CHAR(64)     NOT NULL,
  ip         VARCHAR(45)  NULL,
  attempts   TINYINT UNSIGNED NOT NULL DEFAULT 0,
  expires_at DATETIME NOT NULL,
  used_at    DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_login_codes_email (email, created_at),
  KEY ix_login_codes_ip (ip, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Login sessions. The cookie holds a random token; only its SHA-256 is stored.
CREATE TABLE sessions (
  token_hash  CHAR(64) PRIMARY KEY,
  customer_id INT UNSIGNED NOT NULL,
  expires_at  DATETIME NOT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  user_agent  VARCHAR(200) NULL,
  KEY ix_sessions_customer (customer_id),
  CONSTRAINT fk_sessions_customer FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE orders (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_no      VARCHAR(20) NOT NULL,
  customer_id   INT UNSIGNED NOT NULL,
  status        ENUM('new','confirmed','shipped','delivered','returned','cancelled') NOT NULL DEFAULT 'new',
  name          VARCHAR(80)  NOT NULL,
  phone         VARCHAR(11)  NOT NULL,
  address       VARCHAR(300) NOT NULL,
  zone          ENUM('dhaka','outside') NOT NULL,
  subtotal      INT UNSIGNED NOT NULL,          -- taka, items only
  delivery_fee  INT UNSIGNED NOT NULL,          -- taka charged to the customer
  total         INT UNSIGNED NOT NULL,          -- subtotal + delivery_fee
  cost_total    INT UNSIGNED NULL,              -- cost of goods at order time, NULL if costs not set
  note          VARCHAR(500) NULL,              -- owner's note
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  shipped_at    DATETIME NULL,
  delivered_at  DATETIME NULL,
  returned_at   DATETIME NULL,
  cancelled_at  DATETIME NULL,
  UNIQUE KEY uq_orders_no (order_no),
  KEY ix_orders_status (status, created_at),
  KEY ix_orders_phone (phone),
  KEY ix_orders_customer (customer_id),
  KEY ix_orders_delivered (delivered_at),
  KEY ix_orders_returned (returned_at),
  CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES customers (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE order_items (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id      INT UNSIGNED NOT NULL,
  product_slug  VARCHAR(60)  NOT NULL,
  product_name  VARCHAR(120) NOT NULL,
  variant_index TINYINT UNSIGNED NOT NULL,
  variant_label VARCHAR(80)  NOT NULL,
  unit_price    INT UNSIGNED NOT NULL,
  unit_cost     INT UNSIGNED NULL,
  qty           SMALLINT UNSIGNED NOT NULL,
  KEY ix_items_order (order_id),
  CONSTRAINT fk_items_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Every status change, who made it and why.
CREATE TABLE order_events (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id   INT UNSIGNED NOT NULL,
  status     VARCHAR(20)  NOT NULL,
  note       VARCHAR(500) NULL,
  by_email   VARCHAR(254) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_events_order (order_id),
  CONSTRAINT fk_events_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- What one unit of each product size costs the owner.
CREATE TABLE product_costs (
  product_slug  VARCHAR(60) NOT NULL,
  variant_index TINYINT UNSIGNED NOT NULL,
  unit_cost     INT UNSIGNED NOT NULL,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (product_slug, variant_index)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE expenses (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  spent_on   DATE NOT NULL,                     -- Dhaka date
  category   VARCHAR(40)  NOT NULL,
  amount     INT UNSIGNED NOT NULL,
  note       VARCHAR(200) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_expenses_date (spent_on)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Simple key/value settings, e.g. what the courier charges per parcel.
CREATE TABLE settings (
  name       VARCHAR(40) PRIMARY KEY,
  value      VARCHAR(200) NOT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO settings (name, value) VALUES
  ('courier_cost_dhaka', '60'),
  ('courier_cost_outside', '120'),
  ('packing_cost', '0');

INSERT INTO schema_migrations (version) VALUES ('001_init.sql');

-- ===== 002_admin_catalog.sql =====
-- Phase 1 of the admin dashboard: staff roles, audit log, and the product
-- catalogue moved from code into the database. All times are UTC.

-- Staff roles live on the customer row: NULL = ordinary customer.
-- Owners listed in ADMIN_EMAILS are always treated as 'owner', even if this is NULL.
ALTER TABLE customers
  ADD COLUMN role ENUM('owner','manager','order_staff','content_editor') NULL AFTER address,
  ADD COLUMN blocked_at DATETIME NULL AFTER role,
  ADD COLUMN notes VARCHAR(1000) NULL AFTER blocked_at,
  ADD KEY ix_customers_role (role);

-- Who changed what, and when. Written by lib/audit.ts.
CREATE TABLE audit_log (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  actor_id    INT UNSIGNED NULL,
  actor_email VARCHAR(254) NULL,
  action      VARCHAR(60)  NOT NULL,          -- e.g. product.update, order.status
  entity      VARCHAR(40)  NOT NULL,          -- e.g. product, order, staff
  entity_id   VARCHAR(60)  NULL,
  details     JSON NULL,
  ip          VARCHAR(45)  NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_audit_created (created_at),
  KEY ix_audit_entity (entity, entity_id),
  KEY ix_audit_actor (actor_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categories (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug         VARCHAR(60)  NOT NULL,
  label        VARCHAR(80)  NOT NULL,
  blurb        VARCHAR(160) NOT NULL DEFAULT '',
  intro        TEXT NULL,                     -- answer-first paragraph (GEO)
  facts_title  VARCHAR(60)  NOT NULL DEFAULT 'পণ্যের তথ্য',
  zones        JSON NOT NULL,                 -- e.g. ["dhaka","outside"]
  policy       VARCHAR(200) NOT NULL DEFAULT '',
  faq          JSON NOT NULL,                 -- [{q,a}]
  art          VARCHAR(20)  NULL,             -- illustration until a photo exists
  sort         SMALLINT NOT NULL DEFAULT 0,
  status       ENUM('active','hidden') NOT NULL DEFAULT 'active',
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_categories_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE products (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug             VARCHAR(80)  NOT NULL,
  name             VARCHAR(120) NOT NULL,
  short            VARCHAR(160) NOT NULL DEFAULT '',
  category_id      INT UNSIGNED NOT NULL,
  badge            VARCHAR(40)  NULL,
  summary          TEXT NULL,                 -- "এক কথায়" answer
  origin           VARCHAR(120) NOT NULL DEFAULT '',
  facts            JSON NOT NULL,             -- [{label,value}]
  sections         JSON NOT NULL,             -- [{q,a}]
  faq              JSON NOT NULL,             -- [{q,a}]
  taste            JSON NULL,                 -- food only
  related          JSON NOT NULL,             -- [slug]
  art              VARCHAR(20)  NULL,
  status           ENUM('draft','published','hidden') NOT NULL DEFAULT 'draft',
  publish_at       DATETIME NULL,             -- scheduled: published, visible from this time
  meta_title       VARCHAR(70)  NULL,
  meta_description VARCHAR(170) NULL,
  default_variant  TINYINT UNSIGNED NOT NULL DEFAULT 0,
  sort             SMALLINT NOT NULL DEFAULT 0,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_products_slug (slug),
  KEY ix_products_category (category_id),
  KEY ix_products_status (status, publish_at),
  CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sizes / options. Each has its own price, cost and (optional) stock.
CREATE TABLE product_variants (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  label      VARCHAR(80)  NOT NULL,
  price      INT UNSIGNED NOT NULL,
  compare_at INT UNSIGNED NULL,               -- old price, only for a real discount
  cost       INT UNSIGNED NULL,               -- owner's cost per unit
  sku        VARCHAR(40)  NULL,
  stock      INT NULL,                        -- NULL = not tracked
  low_stock  INT UNSIGNED NOT NULL DEFAULT 5,
  sort       SMALLINT NOT NULL DEFAULT 0,
  active     TINYINT(1) NOT NULL DEFAULT 1,
  KEY ix_variants_product (product_id, sort),
  UNIQUE KEY uq_variants_sku (sku),
  CONSTRAINT fk_variants_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Product photos, stored in the database so a redeploy never deletes them.
-- Resized in the browser before upload (max ~1600px, WebP/JPEG).
CREATE TABLE product_images (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  mime       VARCHAR(20)  NOT NULL,
  data       MEDIUMBLOB   NOT NULL,
  bytes      INT UNSIGNED NOT NULL,
  width      SMALLINT UNSIGNED NOT NULL,
  height     SMALLINT UNSIGNED NOT NULL,
  alt        VARCHAR(160) NOT NULL DEFAULT '',
  caption    VARCHAR(60)  NOT NULL DEFAULT '',
  sort       SMALLINT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_images_product (product_id, sort),
  CONSTRAINT fk_images_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Orders now point at the exact variant (old rows keep slug + index).
ALTER TABLE order_items
  ADD COLUMN variant_id INT UNSIGNED NULL AFTER variant_index,
  ADD KEY ix_items_variant (variant_id);

INSERT INTO schema_migrations (version) VALUES ('002_admin_catalog.sql');

-- ===== 003_structured_address.sql =====
-- Structured delivery address (division → district → upazila/thana → union/post office).
-- `orders.address` keeps the full human-readable line for couriers and emails;
-- these columns keep the chosen ids for filtering and reports.
ALTER TABLE orders
  ADD COLUMN division_id SMALLINT UNSIGNED NULL AFTER address,
  ADD COLUMN district_id SMALLINT UNSIGNED NULL AFTER division_id,
  ADD COLUMN upazila_id  SMALLINT UNSIGNED NULL AFTER district_id,   -- city thanas use ids ≥ 9000
  ADD COLUMN local_id    INT UNSIGNED NULL AFTER upazila_id,          -- union id, or post-office index for city thanas
  ADD COLUMN address_line VARCHAR(200) NULL AFTER local_id,           -- village/area, road, house
  ADD KEY ix_orders_district (district_id);

-- Remembered for the next order.
ALTER TABLE customers
  ADD COLUMN address_parts JSON NULL AFTER address;

INSERT INTO schema_migrations (version) VALUES ('003_structured_address.sql');

-- ===== 004_orders_payments_settings.sql =====
-- Phase 2: payment and shipping details on orders; settings can hold JSON.

ALTER TABLE orders
  ADD COLUMN payment_method ENUM('cod','bkash','nagad') NOT NULL DEFAULT 'cod' AFTER cost_total,
  ADD COLUMN payment_status ENUM('unpaid','paid','refunded','partial_refund') NOT NULL DEFAULT 'unpaid' AFTER payment_method,
  ADD COLUMN paid_amount    INT UNSIGNED NULL AFTER payment_status,      -- taka actually received
  ADD COLUMN refund_amount  INT UNSIGNED NULL AFTER paid_amount,
  ADD COLUMN payment_ref    VARCHAR(60) NULL AFTER refund_amount,        -- bKash/Nagad transaction id
  ADD COLUMN courier        VARCHAR(40) NULL AFTER payment_ref,
  ADD COLUMN tracking_no    VARCHAR(60) NULL AFTER courier,
  ADD COLUMN shipped_email_at DATETIME NULL AFTER tracking_no,          -- shipping email sent (once)
  ADD KEY ix_orders_created (created_at),
  ADD KEY ix_orders_payment (payment_status);

-- Settings values become larger (JSON for delivery zones, payments, store details).
ALTER TABLE settings MODIFY value TEXT NOT NULL;

INSERT INTO schema_migrations (version) VALUES ('004_orders_payments_settings.sql');

-- ===== 005_marketing_content_2fa.sql =====
-- Phase 3: coupons, reviews, content pages, staff two-factor login.

CREATE TABLE coupons (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code          VARCHAR(30)  NOT NULL,                 -- stored upper-case
  type          ENUM('percent','fixed','free_shipping') NOT NULL,
  value         INT UNSIGNED NOT NULL DEFAULT 0,       -- percent (1–90) or taka
  min_subtotal  INT UNSIGNED NOT NULL DEFAULT 0,
  max_discount  INT UNSIGNED NULL,                     -- cap for percent coupons
  starts_at     DATETIME NULL,
  ends_at       DATETIME NULL,
  usage_limit   INT UNSIGNED NULL,                     -- total uses; NULL = unlimited
  per_customer  INT UNSIGNED NOT NULL DEFAULT 1,
  used_count    INT UNSIGNED NOT NULL DEFAULT 0,
  active        TINYINT(1) NOT NULL DEFAULT 1,
  note          VARCHAR(200) NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_coupons_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE orders
  ADD COLUMN coupon_code VARCHAR(30) NULL AFTER delivery_fee,
  ADD COLUMN discount    INT UNSIGNED NOT NULL DEFAULT 0 AFTER coupon_code,
  ADD KEY ix_orders_coupon (coupon_code);

-- Reviews from verified buyers (a delivered order containing the product).
CREATE TABLE reviews (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id  INT UNSIGNED NOT NULL,
  customer_id INT UNSIGNED NOT NULL,
  order_id    INT UNSIGNED NOT NULL,
  rating      TINYINT UNSIGNED NOT NULL,             -- 1–5
  body        VARCHAR(1000) NOT NULL,
  display_name VARCHAR(60) NOT NULL,
  status      ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  reply       VARCHAR(1000) NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  moderated_at DATETIME NULL,
  UNIQUE KEY uq_reviews_once (customer_id, product_id, order_id),
  KEY ix_reviews_product (product_id, status),
  KEY ix_reviews_status (status, created_at),
  CONSTRAINT fk_reviews_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE,
  CONSTRAINT fk_reviews_customer FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Content pages (About, policies…). Body uses a small, safe markup (see lib/markup.ts).
CREATE TABLE pages (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug             VARCHAR(60)  NOT NULL,
  title            VARCHAR(120) NOT NULL,
  body             MEDIUMTEXT   NOT NULL,
  meta_description VARCHAR(170) NULL,
  status           ENUM('draft','published') NOT NULL DEFAULT 'draft',
  in_footer        TINYINT(1) NOT NULL DEFAULT 1,
  sort             SMALLINT NOT NULL DEFAULT 0,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_pages_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Staff two-factor login (TOTP authenticator apps). Secret is encrypted at rest.
ALTER TABLE customers
  ADD COLUMN totp_secret   VARCHAR(200) NULL AFTER notes,
  ADD COLUMN totp_enabled_at DATETIME NULL AFTER totp_secret,
  ADD COLUMN totp_last_step BIGINT NULL AFTER totp_enabled_at;   -- blocks code reuse

ALTER TABLE sessions
  ADD COLUMN mfa_at DATETIME NULL AFTER expires_at;                -- when this session passed 2FA

INSERT INTO schema_migrations (version) VALUES ('005_marketing_content_2fa.sql');

-- ===== 006_passwords.sql =====
-- Password login (after the first email-code login) and its throttle table.
-- Role permissions live in settings (name 'roles', JSON), no table needed.

ALTER TABLE customers
  ADD COLUMN password_hash   VARCHAR(255) NULL AFTER email,   -- scrypt, see lib/password.ts
  ADD COLUMN password_set_at DATETIME NULL AFTER password_hash;

-- How each session started: 'code' sessions may set a password without the old one
-- for 30 minutes (this is the "forgot password" path).
ALTER TABLE sessions
  ADD COLUMN login_method VARCHAR(10) NOT NULL DEFAULT 'code';

CREATE TABLE login_failures (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email      VARCHAR(254) NOT NULL,
  ip         VARCHAR(45)  NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_lf_email (email, created_at),
  KEY ix_lf_ip (ip, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO schema_migrations (version) VALUES ('006_passwords.sql');

-- ===== Starter catalogue =====
INSERT INTO categories (slug, label, blurb, intro, facts_title, zones, policy, faq, art, sort) VALUES ('fish', 'লোনা পানির মাছ', 'ভেটকি, পার্সে, বাগদা-গলদা চিংড়ি', 'মুসুফির মাছ আসে খুলনা, সাতক্ষীরা আর বাগেরহাটের লোনা পানির ঘের ও নদী থেকে: ভেটকি, পার্সে, পাতাড়ি, সালুট, বাগদা আর গলদা চিংড়ি। জেলে ও ঘের মালিকের কাছ থেকে সরাসরি এনে বরফে প্যাক করে পাঠানো হয়। তাজা মাছ এখন শুধু ঢাকার ভেতরে ডেলিভারি হয়।', 'মাছের তথ্য', '["dhaka"]', 'শুধু ঢাকার ভেতরে · বরফে প্যাক · নষ্ট পেলে টাকা ফেরত', '[{"q":"লোনা পানির মাছ কী?","a":"উপকূলের নদী, খাল আর ঘেরের নোনা বা আধা-নোনা পানিতে যে মাছ বড় হয়, যেমন ভেটকি, পার্সে আর বাগদা চিংড়ি। এদের স্বাদ মিঠা পানির মাছ থেকে আলাদা।"},{"q":"মাছ কি কেটে দেওয়া হয়?","a":"কিছু মাছে আস্ত বা ফিলে বেছে নেওয়া যায়, তা পরিমাণের ঘরে লেখা থাকে। অন্য মাছ আস্ত, পরিষ্কার করে পাঠানো হয়।"},{"q":"ঢাকার বাইরে মাছ পাঠানো হয়?","a":"এখন না। তাজা মাছ শুধু ঢাকার ভেতরে একই দিনে বা পরের দিন ডেলিভারি হয়।"}]', 'fish', 0);
INSERT INTO categories (slug, label, blurb, intro, facts_title, zones, policy, faq, art, sort) VALUES ('spices', 'চুইঝাল ও মসলা', 'খুলনার চুইঝাল, ঘরে গুঁড়া মসলা', 'চুইঝাল খুলনা-যশোর অঞ্চলের একটি লতার কাণ্ড, যা মাংস ও মাছে ঝাল আর ঝাঁঝালো ঘ্রাণ দেয়। মুসুফি সরাসরি চাষির কাছ থেকে তাজা চুইঝাল আর ঘরে গুঁড়া করা মসলা পাঠায়।', 'পণ্যের তথ্য', '["dhaka","outside"]', 'সারা দেশে ডেলিভারি · নষ্ট পেলে বদলে দিই', '[{"q":"চুইঝাল কীভাবে রান্না করব?","a":"কাণ্ড ছোট টুকরো করে খোসাসহ মাংস বা মাছের সাথে রান্না করুন। রান্নার পর টুকরোগুলো চিবিয়ে খাওয়া যায়।"}]', 'stem', 10);
INSERT INTO categories (slug, label, blurb, intro, facts_title, zones, policy, faq, art, sort) VALUES ('honey-oil', 'মধু, তেল ও ঘি', 'চাকের মধু, ঘানির তেল, গাওয়া ঘি', 'মুসুফির মধু আসে মৌয়ালদের কাছ থেকে, সরিষার তেল কাঠের ঘানিতে ভাঙা, আর ঘি নিজেদের রান্নাঘরে বানানো। কোনোটিতে মিশ্রণ বা প্রিজারভেটিভ নেই।', 'পণ্যের তথ্য', '["dhaka","outside"]', 'সারা দেশে ডেলিভারি · লিক বা নষ্ট হলে বদলে দিই', '[]', 'jar', 20);
INSERT INTO categories (slug, label, blurb, intro, facts_title, zones, policy, faq, art, sort) VALUES ('homemade', 'ঘরের খাবার', 'আচার, গুড়, মুড়ি, ছোট ব্যাচে', 'আচার, পাটালি গুড় আর হাতে ভাজা মুড়ি ছোট ব্যাচে তৈরি হয়। প্রতিটি বয়াম বা প্যাকেটে তৈরির তারিখ আর মেয়াদ লেখা থাকে।', 'পণ্যের তথ্য', '["dhaka","outside"]', 'সারা দেশে ডেলিভারি · নষ্ট পেলে বদলে দিই', '[]', 'pickle', 30);
INSERT INTO products (slug, name, short, category_id, badge, summary, origin, facts, sections, faq, taste, related, art, status, default_variant, sort) VALUES ('mustard-oil', 'ঘানি ভাঙা খাঁটি সরিষার তেল', 'কাঠের ঘানি · ঠান্ডা চাপ', (SELECT id FROM categories WHERE slug = 'honey-oil'), 'সবচেয়ে প্রিয়', '[জেলা]-র সরিষা কাঠের ঘানিতে ঠান্ডা চাপে ভাঙা তেল। ঝাঁঝালো গন্ধ, কোনো মিশ্রণ বা রং নেই। রান্না, ভর্তা আর আচারের জন্য।', '[জেলা], বাংলাদেশ', '[{"label":"উপাদান","value":"১০০% সরিষা, আর কিছু নয়"},{"label":"উৎস","value":"[জেলা], বাংলাদেশ"},{"label":"তৈরির পদ্ধতি","value":"কাঠের ঘানি, ঠান্ডা চাপ"},{"label":"মেয়াদ","value":"তৈরির তারিখ থেকে ৬ মাস"},{"label":"সংরক্ষণ","value":"রোদ থেকে দূরে, মুখ বন্ধ করে রাখুন"},{"label":"প্যাকেট","value":"ফুড গ্রেড বোতল, লিক-প্রুফ সিল"}]', '[{"q":"এই তেল কোথা থেকে আসে?","a":"[জেলা]-র একটি পরিবারের কাঠের ঘানিতে প্রতি সপ্তাহে এই তেল ভাঙা হয়। সরিষা রোদে শুকিয়ে ধীরে চাপ দেওয়া হয়, তাই তাপে তেলের ঝাঁঝ আর গন্ধ নষ্ট হয় না। আমরা কোনো পাম বা সয়াবিন তেল মেশাই না।"},{"q":"খাঁটি সরিষার তেল চিনবেন কীভাবে?","a":"খাঁটি ঘানির তেলের রং গাঢ় সোনালি, গন্ধ চোখে লাগার মতো ঝাঁঝালো। শীতে বোতলের নিচে সামান্য তলানি জমতে পারে, এটা স্বাভাবিক।"}]', '[{"q":"তেলে কি ঝাঁঝ বেশি?","a":"হ্যাঁ, ঘানির তেলের ঝাঁঝ বাজারের রিফাইন্ড তেলের চেয়ে বেশি। ভর্তা ও আচারের জন্য এটাই চাওয়া হয়।"},{"q":"বোতল কি পথে লিক হবে?","a":"প্রতিটি বোতল সিল করে আলাদা ব্যাগে প্যাক করা হয়। লিক হলে ছবি পাঠান, আমরা বদলে দেব।"}]', '{"oneLine":"ঝাঁঝালো, গাঢ় সোনালি","levels":{"pungent":5,"bitter":2},"texture":"পাতলা, স্বচ্ছ সোনালি তেল","aroma":"নাকে লাগার মতো তীব্র সরিষার ঘ্রাণ","bestWith":["আলু ভর্তা","মাছ ভাজা","আচার","মুড়ি মাখা"]}', '["sundarban-honey","mango-pickle","date-gur","ghee"]', 'bottle', 'published', 1, 0);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'mustard-oil'), '৫০০ মিলি', 180, NULL, 0);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'mustard-oil'), '১ লিটার', 340, 360, 1);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'mustard-oil'), '২ লিটার', 660, 720, 2);
INSERT INTO products (slug, name, short, category_id, badge, summary, origin, facts, sections, faq, taste, related, art, status, default_variant, sort) VALUES ('sundarban-honey', 'সুন্দরবনের চাকের মধু', 'কাঁচা মধু · জ্বাল দেওয়া নয়', (SELECT id FROM categories WHERE slug = 'honey-oil'), NULL, 'সুন্দরবনের মৌয়ালদের কাছ থেকে সরাসরি আনা চাকের মধু। জ্বাল দেওয়া বা চিনি মেশানো নয়, ছেঁকে বয়ামে ভরা।', 'সুন্দরবন, খুলনা', '[{"label":"উপাদান","value":"১০০% কাঁচা মধু"},{"label":"উৎস","value":"সুন্দরবন, খুলনা"},{"label":"প্রক্রিয়া","value":"শুধু ছাঁকা, জ্বাল দেওয়া নয়"},{"label":"মেয়াদ","value":"সঠিকভাবে রাখলে ২ বছর"},{"label":"সংরক্ষণ","value":"স্বাভাবিক তাপমাত্রায়, ফ্রিজে নয়"}]', '[{"q":"এই মধু কোথা থেকে আসে?","a":"সুন্দরবনের মৌসুমে মৌয়ালরা বনের ভেতরের চাক থেকে মধু কাটেন। আমরা তাঁদের কাছ থেকে সরাসরি কিনে ছেঁকে বয়ামে ভরি।"},{"q":"মধু জমে গেলে কি নষ্ট হয়ে গেছে?","a":"না। কাঁচা মধু ঠান্ডায় জমে যেতে পারে, এটা স্বাভাবিক। বয়াম গরম পানিতে কিছুক্ষণ রাখলে আবার তরল হয়।"}]', '[{"q":"মধুতে কি চিনি মেশানো?","a":"না। আমরা কোনো চিনি, সিরাপ বা পানি মেশাই না।"}]', '{"oneLine":"হালকা টক-মিষ্টি, পাতলা","levels":{"sweet":4,"sour":2},"texture":"তুলনামূলক পাতলা, সহজে গড়িয়ে পড়ে","aroma":"বনের ফুলের হালকা ঘ্রাণ","bestWith":["গরম পানি ও লেবু","রুটি","চা"]}', '["black-seed-honey","mustard-oil","ghee","date-gur"]', 'jar', 'published', 1, 10);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'sundarban-honey'), '২৫০ গ্রাম', 450, NULL, 0);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'sundarban-honey'), '৫০০ গ্রাম', 850, NULL, 1);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'sundarban-honey'), '১ কেজি', 1650, 1750, 2);
INSERT INTO products (slug, name, short, category_id, badge, summary, origin, facts, sections, faq, taste, related, art, status, default_variant, sort) VALUES ('ghee', 'ঘরে বানানো গাওয়া ঘি', 'দেশি গরুর দুধের মাখন থেকে', (SELECT id FROM categories WHERE slug = 'honey-oil'), 'ঘরে তৈরি', 'দেশি গরুর দুধের মাখন জ্বাল দিয়ে নিজেদের রান্নাঘরে বানানো ঘি। দানাদার, সুগন্ধি, কোনো ভেজাল নেই।', 'নিজেদের রান্নাঘর, [জেলা]', '[{"label":"উপাদান","value":"দেশি গরুর দুধের মাখন"},{"label":"তৈরি","value":"নিজেদের রান্নাঘরে, ছোট ব্যাচে"},{"label":"মেয়াদ","value":"তৈরির তারিখ থেকে ৬ মাস"},{"label":"সংরক্ষণ","value":"শুকনো চামচ ব্যবহার করুন"}]', '[{"q":"এই ঘি কীভাবে বানানো হয়?","a":"দুধ থেকে মাখন তুলে ধীরে জ্বাল দিয়ে ঘি বানাই। প্রতি ব্যাচ ছোট, তাই প্রতিটি বয়ামে তৈরির তারিখ লেখা থাকে।"}]', '[{"q":"ঘি কি জমে যায়?","a":"হ্যাঁ, শীতে দানা বেঁধে জমে যায়। এটা খাঁটি ঘির স্বাভাবিক বৈশিষ্ট্য।"}]', '{"oneLine":"দানাদার, মাখনের মতো সুগন্ধ","levels":{"sweet":1,"salty":1},"texture":"দানাদার, গরমে গলে যায়","aroma":"জ্বাল দেওয়া মাখনের ঘ্রাণ","bestWith":["গরম ভাত","খিচুড়ি","পোলাও","পরোটা"]}', '["mustard-oil","sundarban-honey","mango-pickle","puffed-rice"]', 'ghee', 'published', 0, 20);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'ghee'), '২৫০ গ্রাম', 480, NULL, 0);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'ghee'), '৫০০ গ্রাম', 940, NULL, 1);
INSERT INTO products (slug, name, short, category_id, badge, summary, origin, facts, sections, faq, taste, related, art, status, default_variant, sort) VALUES ('mango-pickle', 'মায়ের হাতের আমের আচার', 'সরিষার তেলে · ভিনেগার ছাড়া', (SELECT id FROM categories WHERE slug = 'homemade'), 'ঘরে তৈরি', 'কাঁচা আম রোদে শুকিয়ে ঘানির সরিষার তেলে বানানো টক-ঝাল আচার। কোনো ভিনেগার বা প্রিজারভেটিভ নেই।', 'নিজেদের রান্নাঘর, [জেলা]', '[{"label":"উপাদান","value":"কাঁচা আম, সরিষার তেল, মসলা, লবণ"},{"label":"মেয়াদ","value":"তৈরির তারিখ থেকে ১ বছর"},{"label":"সংরক্ষণ","value":"শুকনো চামচ, মাঝে মাঝে রোদে দিন"}]', '[{"q":"এই আচার কীভাবে বানানো হয়?","a":"আম কেটে কয়েক দিন রোদে শুকাই, তারপর ঘানির সরিষার তেল আর ঘরে গুঁড়া করা মসলায় মাখিয়ে বয়ামে ভরি।"}]', '[{"q":"আচার কি খুব ঝাল?","a":"মাঝারি ঝাল। টক-ঝাল-মিষ্টি তিনটাই আছে।"}]', '{"oneLine":"টক-ঝাল-মিষ্টি, তেলে ভেজানো","levels":{"sour":4,"spicy":3,"sweet":2,"pungent":3},"texture":"নরম আমের টুকরো, তেলে ভেজা","aroma":"সরিষার তেল আর পাঁচফোড়ন","bestWith":["খিচুড়ি","ডাল-ভাত","পরোটা"]}', '["olive-pickle","mustard-oil","puffed-rice","ghee"]', 'pickle', 'published', 0, 30);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'mango-pickle'), '৪০০ গ্রাম', 320, NULL, 0);
INSERT INTO products (slug, name, short, category_id, badge, summary, origin, facts, sections, faq, taste, related, art, status, default_variant, sort) VALUES ('date-gur', 'খেজুরের পাটালি গুড়', 'যশোরের গাছি থেকে', (SELECT id FROM categories WHERE slug = 'homemade'), 'মৌসুমি', 'শীতের ভোরে নামানো খেজুরের রস জ্বাল দিয়ে বানানো পাটালি। চিনি বা রং মেশানো নয়। শুধু শীতকালে পাওয়া যায়।', 'যশোর', '[{"label":"উপাদান","value":"১০০% খেজুরের রস"},{"label":"উৎস","value":"যশোর"},{"label":"পাওয়া যায়","value":"ডিসেম্বর থেকে ফেব্রুয়ারি"},{"label":"সংরক্ষণ","value":"বায়ুরোধী পাত্রে, ফ্রিজে রাখলে বেশি দিন ভালো থাকে"}]', '[{"q":"খাঁটি পাটালি চিনবেন কীভাবে?","a":"খাঁটি পাটালি ভাঙলে ভেতরটা নরম আর দানাদার, রং বাদামি। খুব শক্ত আর চকচকে হলে চিনি মেশানো হতে পারে।"}]', '[{"q":"সারা বছর পাওয়া যাবে?","a":"না, শুধু শীতের মৌসুমে। মৌসুম শুরু হলে আমরা জানিয়ে দেব।"}]', '{"oneLine":"গভীর মিষ্টি, হালকা ধোঁয়াটে","levels":{"sweet":5},"texture":"নরম, ভাঙলে ভেতরে দানাদার","aroma":"জ্বাল দেওয়া খেজুর রসের ঘ্রাণ","bestWith":["মুড়ি","পায়েস","পিঠা","রুটি"]}', '["puffed-rice","ghee","sundarban-honey","mustard-oil"]', 'gur', 'published', 1, 40);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'date-gur'), '৫০০ গ্রাম', 280, NULL, 0);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'date-gur'), '১ কেজি', 540, NULL, 1);
INSERT INTO products (slug, name, short, category_id, badge, summary, origin, facts, sections, faq, taste, related, art, status, default_variant, sort) VALUES ('puffed-rice', 'হাতে ভাজা লবণ মুড়ি', 'ইউরিয়া ছাড়া, বালিতে ভাজা', (SELECT id FROM categories WHERE slug = 'homemade'), NULL, 'দেশি ধানের চাল লবণ পানি মাখিয়ে মাটির পাত্রে বালিতে ভাজা মুড়ি। ইউরিয়া বা হাইড্রোজ ছাড়া।', '[জেলা]', '[{"label":"উপাদান","value":"দেশি চাল, লবণ"},{"label":"মেয়াদ","value":"৩ মাস (মুখ বন্ধ রাখলে)"}]', '[{"q":"হাতে ভাজা মুড়ি আর কারখানার মুড়িতে পার্থক্য কী?","a":"হাতে ভাজা মুড়ি আকারে ছোট, রং হালকা বাদামি, স্বাদে একটু নোনতা। কারখানার সাদা বড় মুড়িতে অনেক সময় ইউরিয়া মেশানো হয়।"}]', '[]', '{"oneLine":"মচমচে, হালকা নোনতা","levels":{"salty":2},"texture":"ছোট, শক্ত-মচমচে দানা","aroma":"ভাজা চালের ঘ্রাণ","bestWith":["গুড়","চানাচুর","সরিষার তেল ও পেঁয়াজ"]}', '["date-gur","mango-pickle","mustard-oil","ghee"]', 'muri', 'published', 0, 50);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'puffed-rice'), '৫০০ গ্রাম', 120, NULL, 0);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'puffed-rice'), '১ কেজি', 230, NULL, 1);
INSERT INTO products (slug, name, short, category_id, badge, summary, origin, facts, sections, faq, taste, related, art, status, default_variant, sort) VALUES ('black-seed-honey', 'কালোজিরা ফুলের মধু', 'কাঁচা মধু', (SELECT id FROM categories WHERE slug = 'honey-oil'), NULL, 'কালোজিরা ফুলের মৌসুমে সংগ্রহ করা কাঁচা মধু। রং গাঢ়, স্বাদে হালকা তিতকুটে।', '[জেলা]', '[{"label":"উপাদান","value":"১০০% কাঁচা মধু"},{"label":"সংরক্ষণ","value":"স্বাভাবিক তাপমাত্রায়"}]', '[{"q":"কালোজিরা মধুর স্বাদ কেমন?","a":"সাধারণ ফুলের মধুর চেয়ে গাঢ় আর হালকা তিতকুটে। ঘ্রাণে কালোজিরার আভাস থাকে।"}]', '[]', '{"oneLine":"গাঢ়, মিষ্টির সাথে হালকা তিতকুটে","levels":{"sweet":4,"bitter":2},"texture":"ঘন, ধীরে গড়ায়","aroma":"কালোজিরার আভাস","bestWith":["গরম পানি","রুটি","চা"]}', '["sundarban-honey","ghee","mustard-oil","date-gur"]', 'jar', 'published', 0, 60);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'black-seed-honey'), '২৫০ গ্রাম', 420, NULL, 0);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'black-seed-honey'), '৫০০ গ্রাম', 800, NULL, 1);
INSERT INTO products (slug, name, short, category_id, badge, summary, origin, facts, sections, faq, taste, related, art, status, default_variant, sort) VALUES ('olive-pickle', 'জলপাইয়ের টক-ঝাল আচার', 'ছোট ব্যাচে তৈরি', (SELECT id FROM categories WHERE slug = 'homemade'), NULL, 'শীতের জলপাই দিয়ে সরিষার তেলে বানানো টক-ঝাল আচার। ছোট ব্যাচে, প্রিজারভেটিভ ছাড়া।', 'নিজেদের রান্নাঘর, [জেলা]', '[{"label":"উপাদান","value":"জলপাই, সরিষার তেল, মসলা, গুড়"},{"label":"মেয়াদ","value":"তৈরির তারিখ থেকে ৬ মাস"}]', '[{"q":"এই আচার কী দিয়ে খাওয়া যায়?","a":"ভাত, খিচুড়ি, পরোটা বা মুড়ির সাথে।"}]', '[]', '{"oneLine":"জোরালো টক, মাঝারি ঝাল","levels":{"sour":5,"spicy":3,"sweet":1},"texture":"আস্ত জলপাই, ভেতরে নরম","aroma":"সরিষার তেল আর মসলা","bestWith":["ভাত","খিচুড়ি","মুড়ি"]}', '["mango-pickle","puffed-rice","mustard-oil","ghee"]', 'pickle', 'published', 0, 70);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'olive-pickle'), '৩০০ গ্রাম', 260, NULL, 0);
INSERT INTO products (slug, name, short, category_id, badge, summary, origin, facts, sections, faq, taste, related, art, status, default_variant, sort) VALUES ('bhetki', 'লোনা পানির ভেটকি', 'আস্ত বা ফিলে · বরফে প্যাক', (SELECT id FROM categories WHERE slug = 'fish'), 'শুধু ঢাকায়', 'খুলনা অঞ্চলের লোনা পানির ভেটকি, ঘের থেকে সরাসরি এনে বরফে প্যাক করা। আস্ত নিতে পারেন বা কাঁটাছাড়া ফিলে।', '[সাতক্ষীরা / খুলনা], ঘের', '[{"label":"উৎস","value":"[সাতক্ষীরা / খুলনা]-র ঘের"},{"label":"দাম","value":"আস্ত মাছ প্রতি কেজি হিসেবে, ফিলে প্যাকেট হিসেবে"},{"label":"কাটার পর ওজন","value":"আস্ত ওজনের প্রায় ৭০–৭৫% (মাথা-কাঁটা বাদে)"},{"label":"প্যাকিং","value":"ফুড গ্রেড ব্যাগ, বরফসহ ইনসুলেটেড বাক্স"},{"label":"সংরক্ষণ","value":"হাতে পেয়েই ফ্রিজে রাখুন, ডিপ ফ্রিজে ৩ মাস"}]', '[{"q":"ভেটকি মাছ কেমন?","a":"ভেটকি লোনা ও আধা-লোনা পানির বড় মাছ। মাংস সাদা, পুরু আর কাঁটা কম, তাই ফিলে, ফ্রাই আর পাতুরিতে বেশি চলে।"},{"q":"মাছ কতক্ষণে পৌঁছায়?","a":"ঢাকার ভেতরে একই দিনে বা পরের দিন সকালে, বরফসহ বাক্সে।"}]', '[{"q":"মাছ নরম বা নষ্ট পেলে?","a":"ডেলিভারির সময়ই খুলে দেখুন। সমস্যা থাকলে নেবেন না, অথবা ২ ঘণ্টার মধ্যে ছবি পাঠালে টাকা ফেরত দেব।"}]', '{"oneLine":"মাখনের মতো নরম, হালকা মিষ্টি","levels":{"sweet":2,"salty":1},"texture":"সাদা, পুরু, কাঁটা কম","aroma":"হালকা, আঁশটে গন্ধ কম","bestWith":["ফিশ ফ্রাই","ভেটকি পাতুরি","সরিষা ভেটকি"]}', '["bagda-prawn","parshe","chui-jhal"]', 'fish', 'published', 0, 80);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'bhetki'), 'আস্ত, ১–১.৫ কেজি (প্রতি কেজি)', 950, NULL, 0);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'bhetki'), 'আস্ত, ২–৩ কেজি (প্রতি কেজি)', 1100, NULL, 1);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'bhetki'), 'কাঁটাছাড়া ফিলে, ৫০০ গ্রাম', 780, NULL, 2);
INSERT INTO products (slug, name, short, category_id, badge, summary, origin, facts, sections, faq, taste, related, art, status, default_variant, sort) VALUES ('parshe', 'পার্সে মাছ', 'ছোট লোনা পানির মাছ · ঝোলে সেরা', (SELECT id FROM categories WHERE slug = 'fish'), 'শুধু ঢাকায়', 'খুলনা-সাতক্ষীরার লোনা পানির পার্সে মাছ, প্রতি কেজিতে প্রায় [১০–১৫]টি। আস্ত, পরিষ্কার করে বরফে প্যাক করা।', '[খুলনা / সাতক্ষীরা]', '[{"label":"উৎস","value":"[খুলনা / সাতক্ষীরা]"},{"label":"আকার","value":"প্রতি কেজিতে প্রায় [১০–১৫]টি"},{"label":"প্যাকিং","value":"বরফসহ ইনসুলেটেড বাক্স"}]', '[{"q":"পার্সে মাছ কীভাবে রান্না করা হয়?","a":"পার্সে সাধারণত হালকা ঝোল, সরিষা বাটা বা ভাজা করে খাওয়া হয়। মাছ ছোট, তাই আস্ত রান্না করা যায়।"}]', '[]', '{"oneLine":"হালকা মিষ্টি, তেলতেলে","levels":{"sweet":3,"salty":1},"texture":"নরম মাংস, মাঝারি কাঁটা","aroma":"লোনা পানির মাছের হালকা ঘ্রাণ","bestWith":["পাতলা ঝোল","সরিষা পার্সে","ভাজা"]}', '["bhetki","bagda-prawn","mustard-oil"]', 'fish', 'published', 1, 90);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'parshe'), '৫০০ গ্রাম', 420, NULL, 0);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'parshe'), '১ কেজি', 800, NULL, 1);
INSERT INTO products (slug, name, short, category_id, badge, summary, origin, facts, sections, faq, taste, related, art, status, default_variant, sort) VALUES ('bagda-prawn', 'ঘেরের বাগদা চিংড়ি', 'লোনা পানির · মাথাসহ', (SELECT id FROM categories WHERE slug = 'fish'), 'শুধু ঢাকায়', 'সাতক্ষীরা-খুলনার লোনা পানির ঘেরের বাগদা চিংড়ি, প্রতি কেজিতে প্রায় [২০–২৫]টি। মাথাসহ, বরফে প্যাক করা।', '[সাতক্ষীরা], ঘের', '[{"label":"উৎস","value":"[সাতক্ষীরা]-র লোনা পানির ঘের"},{"label":"আকার","value":"প্রতি কেজিতে প্রায় [২০–২৫]টি"},{"label":"প্যাকিং","value":"বরফসহ ইনসুলেটেড বাক্স"}]', '[{"q":"বাগদা আর গলদা চিংড়ির পার্থক্য কী?","a":"বাগদার গায়ে কালচে ডোরা দাগ থাকে আর মাংস একটু শক্ত। গলদার মাথা বড়, নীলচে লম্বা দাঁড়া থাকে, মাংস নরম ও মিষ্টি।"}]', '[]', '{"oneLine":"মিষ্টি, দৃঢ় মাংস","levels":{"sweet":3,"salty":2},"texture":"দৃঢ়, কামড়ে একটু শক্ত","aroma":"হালকা সামুদ্রিক ঘ্রাণ","bestWith":["চিংড়ি ভুনা","চিংড়ি ভাজা","নারকেল চিংড়ি"]}', '["golda-prawn","bhetki","chui-jhal"]', 'prawn', 'published', 1, 100);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'bagda-prawn'), '৫০০ গ্রাম', 600, NULL, 0);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'bagda-prawn'), '১ কেজি', 1150, NULL, 1);
INSERT INTO products (slug, name, short, category_id, badge, summary, origin, facts, sections, faq, taste, related, art, status, default_variant, sort) VALUES ('patari', 'পাতাড়ি মাছ', 'খুলনা অঞ্চলের লোনা পানির মাছ', (SELECT id FROM categories WHERE slug = 'fish'), 'শুধু ঢাকায়', 'খুলনা অঞ্চলের লোনা পানির পাতাড়ি মাছ, সরাসরি জেলের কাছ থেকে এনে বরফে প্যাক করা। [মাছের আকার ও রান্নার ধরন লিখুন]', '[খুলনা / সাতক্ষীরা]', '[{"label":"উৎস","value":"[খুলনা / সাতক্ষীরা]"},{"label":"আকার","value":"[প্রতি কেজিতে কয়টি]"},{"label":"প্যাকিং","value":"বরফসহ ইনসুলেটেড বাক্স"}]', '[{"q":"পাতাড়ি মাছ কীভাবে রান্না করা হয়?","a":"[আপনার এলাকার প্রচলিত রান্নার কথা লিখুন]"}]', '[]', NULL, '["salut","parshe","bhetki"]', 'fish', 'published', 0, 110);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'patari'), '১ কেজি', 700, NULL, 0);
INSERT INTO products (slug, name, short, category_id, badge, summary, origin, facts, sections, faq, taste, related, art, status, default_variant, sort) VALUES ('salut', 'সালুট মাছ', 'খুলনা অঞ্চলের লোনা পানির মাছ', (SELECT id FROM categories WHERE slug = 'fish'), 'শুধু ঢাকায়', 'খুলনা অঞ্চলের লোনা পানির সালুট মাছ, সরাসরি জেলের কাছ থেকে এনে বরফে প্যাক করা। [মাছের আকার ও রান্নার ধরন লিখুন]', '[খুলনা / সাতক্ষীরা]', '[{"label":"উৎস","value":"[খুলনা / সাতক্ষীরা]"},{"label":"আকার","value":"[প্রতি কেজিতে কয়টি]"},{"label":"প্যাকিং","value":"বরফসহ ইনসুলেটেড বাক্স"}]', '[{"q":"সালুট মাছ কীভাবে রান্না করা হয়?","a":"[আপনার এলাকার প্রচলিত রান্নার কথা লিখুন]"}]', '[]', NULL, '["patari","parshe","bagda-prawn"]', 'fish', 'published', 0, 120);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'salut'), '১ কেজি', 650, NULL, 0);
INSERT INTO products (slug, name, short, category_id, badge, summary, origin, facts, sections, faq, taste, related, art, status, default_variant, sort) VALUES ('golda-prawn', 'ঘেরের গলদা চিংড়ি', 'বাগেরহাটের ঘের থেকে', (SELECT id FROM categories WHERE slug = 'fish'), 'শুধু ঢাকায়', 'বাগেরহাটের ঘের থেকে আনা গলদা চিংড়ি, প্রতি কেজিতে ১৫–২০টি। বরফে প্যাক করে শুধু ঢাকার ভেতরে পাঠানো হয়।', 'বাগেরহাট', '[{"label":"উৎস","value":"বাগেরহাটের ঘের"},{"label":"আকার","value":"প্রতি কেজিতে ১৫–২০টি"},{"label":"প্যাকিং","value":"বরফসহ ইনসুলেটেড বাক্স"}]', '[{"q":"গলদা আর বাগদা চিংড়ির পার্থক্য কী?","a":"গলদার মাথা বড়, নীলচে লম্বা দাঁড়া থাকে, মাংস নরম ও মিষ্টি। বাগদার গায়ে কালচে ডোরা দাগ থাকে আর মাংস একটু শক্ত।"}]', '[]', '{"oneLine":"মিষ্টি, রসালো মাংস","levels":{"sweet":3},"texture":"দৃঢ় অথচ রসালো মাংস, মাথায় ঘিলু","aroma":"হালকা সামুদ্রিক ঘ্রাণ","bestWith":["মালাইকারি","চিংড়ি ভুনা","দোপেঁয়াজা"]}', '["bagda-prawn","bhetki","chui-jhal"]', 'prawn', 'published', 1, 130);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'golda-prawn'), '৫০০ গ্রাম', 650, NULL, 0);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'golda-prawn'), '১ কেজি', 1250, NULL, 1);
INSERT INTO products (slug, name, short, category_id, badge, summary, origin, facts, sections, faq, taste, related, art, status, default_variant, sort) VALUES ('chui-jhal', 'খুলনার তাজা চুইঝাল', 'চাষির কাছ থেকে সরাসরি', (SELECT id FROM categories WHERE slug = 'spices'), 'খুলনার বিশেষ', 'খুলনার চাষির কাছ থেকে আনা তাজা চুইঝালের কাণ্ড। মাংস বা মাছে দিলে ঝাল আর ঝাঁঝালো ঘ্রাণ আসে। ফ্রিজে ১ মাস ভালো থাকে।', 'খুলনা', '[{"label":"উৎস","value":"খুলনা"},{"label":"অংশ","value":"কাণ্ড, খোসাসহ"},{"label":"সংরক্ষণ","value":"কাগজে মুড়ে ফ্রিজে রাখুন, ১ মাস"}]', '[{"q":"চুইঝাল কী?","a":"চুইঝাল একটি লতানো গাছের কাণ্ড, খুলনা-যশোর অঞ্চলে রান্নায় ব্যবহার হয়। মরিচের মতো ঝাল, তবে ঝাঁঝ আর ঘ্রাণ আলাদা।"},{"q":"কতটুকু চুইঝাল দেব?","a":"১ কেজি মাংসে ১০০–১৫০ গ্রাম চুইঝাল যথেষ্ট। বেশি ঝাল চাইলে বাড়াতে পারেন।"}]', '[]', '{"oneLine":"ঝাল আর ঝাঁঝালো, কাঠের মতো ঘ্রাণ","levels":{"spicy":4,"pungent":4,"bitter":1},"texture":"রান্নার পর নরম, চিবিয়ে রস বের হয়","aroma":"ঝাঁঝালো, কাঠ আর মরিচের মিশ্র ঘ্রাণ","bestWith":["গরুর মাংস","খাসির মাংস","হাঁস"]}', '["bhetki","golda-prawn","mustard-oil"]', 'stem', 'published', 1, 140);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'chui-jhal'), '২৫০ গ্রাম', 220, NULL, 0);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'chui-jhal'), '৫০০ গ্রাম', 420, NULL, 1);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'chui-jhal'), '১ কেজি', 800, 840, 2);
