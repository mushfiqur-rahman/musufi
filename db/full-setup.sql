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

-- ===== 007_shop_pickup.sql =====
-- Shop pickup: the customer collects the order at the physical shop.
-- No delivery fee and no courier; the address columns stay NULL.
ALTER TABLE orders
  ADD COLUMN pickup TINYINT(1) NOT NULL DEFAULT 0 AFTER zone;

INSERT INTO schema_migrations (version) VALUES ('007_shop_pickup.sql');

-- ===== Starter catalogue =====
INSERT INTO categories (slug, label, blurb, intro, facts_title, zones, policy, faq, art, sort) VALUES ('bakery', 'পাউরুটি ও বেকারি', 'প্রতিদিন ভোরে সেঁকা পাউরুটি, বান, ক্রোয়াসাঁ', 'মুসুফির প্রধান পণ্য পাউরুটি: ভোরে ওভেন থেকে নামানো মিল্ক ব্রেড, লাল আটার ব্রাউন ব্রেড আর নরম বান, সাথে মাখনের পরতে পরতে ক্রোয়াসাঁ আর মুচমুচে প্যাটিস। নাস্তা আর বিকেলের চায়ের জন্য। সব কিছু সেদিনই তৈরি, আগের দিনের কিছু বিক্রি করি না।', 'পণ্যের তথ্য', '["dhaka"]', 'শুধু ঢাকার ভেতরে বা দোকান থেকে · সেদিনের তৈরি', '[{"q":"কখন তাজা রুটি পাওয়া যায়?","a":"প্রতিদিন সকাল ৮টার মধ্যে প্রথম ব্যাচ আর বিকেল ৪টায় দ্বিতীয় ব্যাচ তৈরি হয়।"}]', 'bread', 0);
INSERT INTO categories (slug, label, blurb, intro, facts_title, zones, policy, faq, art, sort) VALUES ('sweets', 'দই ও মিষ্টি', 'মাটির হাঁড়ির মিষ্টি দই, টক দই, রসগোল্লা, রসমালাই', 'মুসুফির সবচেয়ে প্রিয় মিষ্টি হলো মাটির হাঁড়িতে জমানো ঘন মিষ্টি দই। দই আর মিষ্টি খাঁটি গরুর দুধ দিয়ে প্রতিদিন তৈরি হয়। রস হালকা, তাই মিষ্টি মুখে গলে যায় কিন্তু অতিরিক্ত মিষ্টি লাগে না। কেজি বা পিস হিসেবে কেনা যায়, অনুষ্ঠানের বড় অর্ডারও নিই।', 'মিষ্টির তথ্য', '["dhaka"]', 'শুধু ঢাকার ভেতরে বা দোকান থেকে · প্রতিদিনের তাজা ব্যাচ', '[{"q":"দই আর মিষ্টি কতদিন ভালো থাকে?","a":"দই আর রসের মিষ্টি ফ্রিজে ৩–৪ দিন, সন্দেশ ফ্রিজে ২ দিন। ঠান্ডা অবস্থায় খেতে সবচেয়ে ভালো।"},{"q":"অনুষ্ঠানের জন্য বেশি মিষ্টি নেওয়া যায়?","a":"হ্যাঁ। ১০ কেজির বেশি হলে ১ দিন আগে ফোন বা হোয়াটসঅ্যাপে জানান।"}]', 'doi', 10);
INSERT INTO categories (slug, label, blurb, intro, facts_title, zones, policy, faq, art, sort) VALUES ('cakes', 'কেক', 'জন্মদিন, বিয়ে আর যেকোনো আনন্দের কেক', 'মুসুফির কেক প্রতিদিন সকালে আমাদের নিজেদের রান্নাঘরে তৈরি হয়: নরম স্পঞ্জ, আসল মাখন আর তাজা ক্রিম দিয়ে। চকলেট, ভ্যানিলা, ব্ল্যাক ফরেস্ট আর রেড ভেলভেট পাওয়া যায়। কেকের ওপর নাম বা শুভেচ্ছা লিখে দিই। ঢাকার ভেতরে ডেলিভারি, অথবা দোকান থেকে নিয়ে যান।', 'কেকের তথ্য', '["dhaka"]', 'শুধু ঢাকার ভেতরে বা দোকান থেকে · অন্তত ৬ ঘণ্টা আগে অর্ডার', '[{"q":"কেকের ওপর নাম লেখা যায়?","a":"হ্যাঁ। অর্ডার নিশ্চিত করার ফোনে কী লিখতে হবে বলুন, বিনা খরচে লিখে দেব।"},{"q":"কত আগে অর্ডার করতে হয়?","a":"সাধারণ কেক অন্তত ৬ ঘণ্টা আগে। বড় বা বিশেষ ডিজাইনের কেক ১ দিন আগে অর্ডার করুন।"},{"q":"কেক কতক্ষণ ভালো থাকে?","a":"ক্রিমের কেক ফ্রিজে ২ দিন। ফ্রিজ থেকে বের করে ১৫ মিনিট রেখে খেলে স্বাদ সবচেয়ে ভালো লাগে।"}]', 'cake', 20);
INSERT INTO categories (slug, label, blurb, intro, facts_title, zones, policy, faq, art, sort) VALUES ('cookies', 'কুকিজ ও ড্রাই কেক', 'চায়ের সাথে, সারা দেশে পাঠানো যায়', 'বাটার কুকিজ, নানখাটাই আর ড্রাই কেক এয়ারটাইট বয়ামে প্যাক করা হয়, তাই সারা বাংলাদেশে পাঠানো যায়। উপহার দেওয়ার জন্যও ভালো।', 'পণ্যের তথ্য', '["dhaka","outside"]', 'সারা দেশে ডেলিভারি · ভাঙা পেলে বদলে দিই', '[{"q":"কুকিজ কতদিন ভালো থাকে?","a":"বয়ামের মুখ বন্ধ রাখলে ১ মাস মচমচে থাকে।"}]', 'cookie', 30);
INSERT INTO products (slug, name, short, category_id, badge, summary, origin, facts, sections, faq, taste, related, art, status, default_variant, sort) VALUES ('milk-bread', 'মিল্ক ব্রেড', 'তুলতুলে নরম, সকালের নাস্তায়', (SELECT id FROM categories WHERE slug = 'bakery'), 'সবচেয়ে প্রিয়', 'দুধ আর মাখন দিয়ে তৈরি নরম পাউরুটি। কোনো প্রিজারভেটিভ নেই, প্রতিদিন ভোরে সেঁকা।', 'মুসুফির নিজস্ব রান্নাঘর, [এলাকা]', '[{"label":"উপাদান","value":"ময়দা, দুধ, মাখন, চিনি, ইস্ট, লবণ"},{"label":"প্রিজারভেটিভ","value":"নেই"},{"label":"ভালো থাকে","value":"২–৩ দিন"},{"label":"হালাল","value":"১০০% হালাল উপকরণ"}]', '[{"q":"খেতে কেমন লাগে?","a":"হাতে চাপ দিলে আবার ফুলে ওঠে এমন নরম। হালকা মিষ্টি দুধের স্বাদ, টোস্ট করলে বাইরে মচমচে হয়।"}]', '[]', '{"oneLine":"তুলতুলে নরম, হালকা দুধের মিষ্টি","levels":{"sweet":1,"creamy":2},"texture":"তুলোর মতো নরম, পাতলা সোনালি খোসা","aroma":"সদ্য সেঁকা রুটির ঘ্রাণ","bestWith":["মাখন ও জেলি","ডিম ভাজা","চা"]}', '["brown-bread","butter-bun","butter-croissant","mishti-doi"]', 'bread', 'published', 0, 0);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'milk-bread'), 'ছোট (৩৫০ গ্রাম)', 80, NULL, 0);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'milk-bread'), 'বড় (৭০০ গ্রাম)', 150, NULL, 1);
INSERT INTO products (slug, name, short, category_id, badge, summary, origin, facts, sections, faq, taste, related, art, status, default_variant, sort) VALUES ('brown-bread', 'আটার ব্রাউন ব্রেড', 'লাল আটা, আঁশে ভরা', (SELECT id FROM categories WHERE slug = 'bakery'), NULL, 'লাল আটা দিয়ে তৈরি নরম ব্রাউন ব্রেড, ময়দা কম। আঁশ বেশি, তাই পেট ভরা থাকে অনেকক্ষণ। প্রতিদিন ভোরে সেঁকা, কোনো প্রিজারভেটিভ নেই।', 'মুসুফির নিজস্ব রান্নাঘর, [এলাকা]', '[{"label":"উপাদান","value":"লাল আটা, ময়দা, দুধ, মাখন, অল্প চিনি, ইস্ট, লবণ"},{"label":"প্রিজারভেটিভ","value":"নেই"},{"label":"ভালো থাকে","value":"২–৩ দিন"},{"label":"হালাল","value":"১০০% হালাল উপকরণ"}]', '[{"q":"খেতে কেমন লাগে?","a":"নরম, তবে সাদা পাউরুটির চেয়ে একটু ঘন আর আটার হালকা বাদামি স্বাদ। টোস্ট করলে বাদামের মতো ঘ্রাণ আসে।"}]', '[{"q":"ডায়াবেটিস থাকলে খাওয়া যাবে?","a":"এতে চিনি খুব কম আর আটা বেশি, তবে পরিমাণ নিয়ে আপনার ডাক্তারের পরামর্শ নিন।"}]', '{"oneLine":"নরম, আটার হালকা বাদামি স্বাদ","levels":{"sweet":1,"crunchy":1},"texture":"নরম, একটু ঘন","aroma":"সেঁকা আটার ঘ্রাণ","bestWith":["ডিম পোচ","মাখন","চা"]}', '["milk-bread","butter-bun","tok-doi"]', 'bread', 'published', 0, 10);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'brown-bread'), 'ছোট (৩৫০ গ্রাম)', 100, NULL, 0);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'brown-bread'), 'বড় (৭০০ গ্রাম)', 190, NULL, 1);
INSERT INTO products (slug, name, short, category_id, badge, summary, origin, facts, sections, faq, taste, related, art, status, default_variant, sort) VALUES ('butter-bun', 'বাটার বান', 'গোল নরম বান, ওপরে তিল', (SELECT id FROM categories WHERE slug = 'bakery'), NULL, 'মাখন আর দুধ দিয়ে তৈরি ছোট গোল বান, ওপরে তিল ছড়ানো। স্কুলের টিফিন, সকালের নাস্তা বা বার্গার বানাতে।', 'মুসুফির নিজস্ব রান্নাঘর, [এলাকা]', '[{"label":"উপাদান","value":"ময়দা, দুধ, মাখন, চিনি, ইস্ট, তিল"},{"label":"ভালো থাকে","value":"২ দিন"},{"label":"হালাল","value":"১০০% হালাল উপকরণ"}]', '[{"q":"খেতে কেমন লাগে?","a":"তুলোর মতো নরম, ওপরটা মাখনে চকচকে আর হালকা মিষ্টি। তিলের হালকা ভাজা ঘ্রাণ।"}]', '[]', '{"oneLine":"তুলতুলে নরম, মাখনের হালকা মিষ্টি","levels":{"sweet":2,"creamy":2},"texture":"তুলোর মতো নরম","aroma":"মাখন আর ভাজা তিল","bestWith":["জেলি","চা","বার্গার"]}', '["milk-bread","brown-bread","chicken-patties"]', 'bun', 'published', 0, 20);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'butter-bun'), '৪টির প্যাক', 80, NULL, 0);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'butter-bun'), '৮টির প্যাক', 150, NULL, 1);
INSERT INTO products (slug, name, short, category_id, badge, summary, origin, facts, sections, faq, taste, related, art, status, default_variant, sort) VALUES ('butter-croissant', 'বাটার ক্রোয়াসাঁ', 'মাখনের পরতে পরতে, বাইরে মচমচে', (SELECT id FROM categories WHERE slug = 'bakery'), NULL, 'আসল মাখন দিয়ে ভাঁজে ভাঁজে তৈরি ক্রোয়াসাঁ। বাইরে সোনালি মচমচে, ভেতরে মৌচাকের মতো হালকা আর নরম। প্রতিদিন সকালে তাজা।', 'মুসুফির নিজস্ব রান্নাঘর, [এলাকা]', '[{"label":"উপাদান","value":"ময়দা, আসল মাখন, দুধ, ইস্ট"},{"label":"তৈরি","value":"প্রতিদিন সকাল ৮টার মধ্যে"},{"label":"ভালো থাকে","value":"সেদিন খেলে সবচেয়ে ভালো"},{"label":"হালাল","value":"১০০% হালাল উপকরণ"}]', '[{"q":"খেতে কেমন লাগে?","a":"কামড় দিলে মচমচে পরত ভেঙে পড়ে, ভেতরে মাখনের নরম, হালকা স্তর। ৫ মিনিট ওভেনে গরম করলে আবার সদ্য তৈরির মতো লাগে।"}]', '[]', '{"oneLine":"মাখনের ঘ্রাণ, মচমচে পরত","levels":{"crunchy":4,"creamy":3,"sweet":1},"texture":"বাইরে মচমচে, ভেতরে হালকা নরম পরত","aroma":"সদ্য সেঁকা মাখনের ঘ্রাণ","bestWith":["কফি","চা","জ্যাম"]}', '["milk-bread","chicken-patties","butter-cookies"]', 'croissant', 'published', 0, 30);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'butter-croissant'), '১টি', 90, NULL, 0);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'butter-croissant'), '৪টির প্যাক', 340, NULL, 1);
INSERT INTO products (slug, name, short, category_id, badge, summary, origin, facts, sections, faq, taste, related, art, status, default_variant, sort) VALUES ('chicken-patties', 'চিকেন প্যাটিস', 'মশলাদার চিকেন, ফ্লেকি পেস্ট্রি', (SELECT id FROM categories WHERE slug = 'bakery'), NULL, 'পরতের পেস্ট্রির ভেতরে হালকা মশলায় রান্না করা চিকেনের পুর। বিকেলের চায়ের সাথে দারুণ।', 'মুসুফির নিজস্ব রান্নাঘর, [এলাকা]', '[{"label":"উপাদান","value":"ময়দা, মাখন, হালাল মুরগির মাংস, পেঁয়াজ, মশলা"},{"label":"তৈরি","value":"প্রতিদিন বিকেল ৪টায়"},{"label":"হালাল","value":"১০০% হালাল উপকরণ"}]', '[{"q":"খেতে কেমন লাগে?","a":"মচমচে পেস্ট্রির পরে রসালো, হালকা ঝাল চিকেন। গরম গরম খেতে সবচেয়ে মজা।"}]', '[]', '{"oneLine":"মচমচে পেস্ট্রি, রসালো ঝাল চিকেন","levels":{"crunchy":4,"spicy":2,"salty":2},"texture":"ফ্লেকি পেস্ট্রি, নরম রসালো পুর","aroma":"সেঁকা মাখন আর মশলার ঘ্রাণ","bestWith":["দুধ চা","টমেটো সস"]}', '["butter-croissant","milk-bread"]', 'croissant', 'published', 0, 40);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'chicken-patties'), '১টি', 60, NULL, 0);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'chicken-patties'), '৬টির প্যাক', 340, NULL, 1);
INSERT INTO products (slug, name, short, category_id, badge, summary, origin, facts, sections, faq, taste, related, art, status, default_variant, sort) VALUES ('mishti-doi', 'মাটির হাঁড়ির মিষ্টি দই', 'ঘন, ক্যারামেল রঙের, মাটির হাঁড়িতে জমানো', (SELECT id FROM categories WHERE slug = 'sweets'), 'আমাদের বিশেষ', 'খাঁটি গরুর দুধ ধীরে জ্বাল দিয়ে ঘন করে, হালকা পোড়া চিনির ক্যারামেলে মাটির হাঁড়িতে জমানো মিষ্টি দই। চামচ উল্টে দিলেও পড়ে না, এত ঘন।', 'মুসুফির নিজস্ব রান্নাঘর, [এলাকা]', '[{"label":"উপাদান","value":"গরুর দুধ, চিনি, দইয়ের বীজ। আর কিছু নয়"},{"label":"জমানো","value":"মাটির হাঁড়িতে, প্রতিদিন"},{"label":"ভালো থাকে","value":"ফ্রিজে ৩–৪ দিন"},{"label":"হালাল","value":"১০০% হালাল উপকরণ"}]', '[{"q":"খেতে কেমন লাগে?","a":"ঠান্ডা, ঘন আর মোলায়েম। প্রথমে দুধের মিষ্টি, তারপর হালকা ক্যারামেলের ঘ্রাণ আর শেষে দইয়ের অল্প টক ভাব, যা মিষ্টিকে ভারী হতে দেয় না।"},{"q":"মাটির হাঁড়িতে কেন?","a":"মাটির হাঁড়ি বাড়তি পানি শুষে নেয়, তাই দই আরও ঘন হয় আর মাটির হালকা সোঁদা ঘ্রাণ আসে।"}]', '[{"q":"হাঁড়ি কি ফেরত দিতে হয়?","a":"না, হাঁড়ি আপনার।"}]', '{"oneLine":"ঘন, ঠান্ডা, ক্যারামেলের মিষ্টি","levels":{"sweet":4,"creamy":5,"sour":1},"texture":"খুব ঘন, মোলায়েম, চামচে কেটে ওঠে","aroma":"জ্বাল দেওয়া দুধ আর ক্যারামেল","bestWith":["দুপুরের খাবারের পর","বিরিয়ানি","অতিথি আপ্যায়ন"]}', '["tok-doi","rasgulla","rasmalai"]', 'doi', 'published', 1, 50);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'mishti-doi'), '৫০০ গ্রাম হাঁড়ি', 180, NULL, 0);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'mishti-doi'), '১ কেজি হাঁড়ি', 340, NULL, 1);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'mishti-doi'), '২ কেজি হাঁড়ি', 660, 680, 2);
INSERT INTO products (slug, name, short, category_id, badge, summary, origin, facts, sections, faq, taste, related, art, status, default_variant, sort) VALUES ('tok-doi', 'টক দই', 'চিনি ছাড়া, রান্না আর লাচ্ছির জন্য', (SELECT id FROM categories WHERE slug = 'sweets'), NULL, 'শুধু গরুর দুধ আর দইয়ের বীজ দিয়ে জমানো টক দই, চিনি ছাড়া। ঘন আর মসৃণ। বোরহানি, লাচ্ছি, রায়তা বা রান্নায়।', 'মুসুফির নিজস্ব রান্নাঘর, [এলাকা]', '[{"label":"উপাদান","value":"গরুর দুধ, দইয়ের বীজ"},{"label":"চিনি","value":"নেই"},{"label":"ভালো থাকে","value":"ফ্রিজে ৪–৫ দিন"},{"label":"হালাল","value":"১০০% হালাল উপকরণ"}]', '[{"q":"খেতে কেমন লাগে?","a":"পরিষ্কার, সতেজ টক, মুখে মসৃণ আর ঠান্ডা। দুধের ঘন ভাব থাকে, পানি ছাড়ে না।"}]', '[]', '{"oneLine":"সতেজ টক, ঘন আর মসৃণ","levels":{"sour":4,"creamy":3},"texture":"ঘন, মসৃণ","aroma":"তাজা দুধের হালকা টক ঘ্রাণ","bestWith":["বোরহানি","লাচ্ছি","রায়তা","বিরিয়ানি"]}', '["mishti-doi","brown-bread"]', 'doi', 'published', 0, 60);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'tok-doi'), '৫০০ গ্রাম', 120, NULL, 0);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'tok-doi'), '১ কেজি', 220, NULL, 1);
INSERT INTO products (slug, name, short, category_id, badge, summary, origin, facts, sections, faq, taste, related, art, status, default_variant, sort) VALUES ('rasgulla', 'স্পঞ্জ রসগোল্লা', 'খাঁটি ছানার, হালকা রস', (SELECT id FROM categories WHERE slug = 'sweets'), 'প্রতিদিন তাজা', 'খাঁটি গরুর দুধের ছানায় তৈরি সাদা স্পঞ্জ রসগোল্লা। চাপ দিলে রস বেরিয়ে আসে, মুখে দিলেই গলে যায়। রস হালকা, তাই দুটো খেলেও ভারী লাগে না।', 'মুসুফির নিজস্ব রান্নাঘর, [এলাকা]', '[{"label":"উপাদান","value":"গরুর দুধের ছানা, চিনি, এলাচ"},{"label":"তৈরি","value":"প্রতিদিন সকালে"},{"label":"ভালো থাকে","value":"ফ্রিজে ৩–৪ দিন"},{"label":"প্যাকিং","value":"রসসহ লিক-প্রুফ বাক্স"},{"label":"হালাল","value":"১০০% হালাল উপকরণ"}]', '[{"q":"খেতে কেমন লাগে?","a":"তুলোর মতো হালকা আর রসে ভরা। কামড় দিলে ঠান্ডা মিষ্টি রস মুখ ভরে যায়, সাথে এলাচের হালকা ঘ্রাণ।"}]', '[{"q":"ঠান্ডা না গরম খাব?","a":"ফ্রিজে ঠান্ডা করে খেতে সবচেয়ে ভালো। শীতে হালকা গরম রসেও মজা।"}]', '{"oneLine":"তুলোর মতো নরম, রসে ভরা","levels":{"sweet":4,"creamy":2},"texture":"স্পঞ্জের মতো নরম, চাপ দিলে রস বের হয়","aroma":"দুধ আর এলাচের হালকা ঘ্রাণ","bestWith":["দুপুরের খাবারের পর","অতিথি আপ্যায়ন"]}', '["mishti-doi","rasmalai","kalojam"]', 'mishti', 'published', 1, 70);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'rasgulla'), '৫০০ গ্রাম (প্রায় ১০টি)', 220, NULL, 0);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'rasgulla'), '১ কেজি (প্রায় ২০টি)', 420, NULL, 1);
INSERT INTO products (slug, name, short, category_id, badge, summary, origin, facts, sections, faq, taste, related, art, status, default_variant, sort) VALUES ('rasmalai', 'রসমালাই', 'ঘন ক্ষীরে ডোবানো, পেস্তা কুচি', (SELECT id FROM categories WHERE slug = 'sweets'), NULL, 'ছোট নরম ছানার বড়া ঘন, ঠান্ডা ক্ষীরে ডোবানো, ওপরে পেস্তা আর জাফরানের ছোঁয়া। কুমিল্লার ধাঁচে তৈরি।', 'মুসুফির নিজস্ব রান্নাঘর, [এলাকা]', '[{"label":"উপাদান","value":"ছানা, জ্বাল দেওয়া ঘন দুধ, চিনি, পেস্তা, এলাচ"},{"label":"ভালো থাকে","value":"ফ্রিজে ২–৩ দিন"},{"label":"প্যাকিং","value":"ক্ষীরসহ সিল করা বাক্স"},{"label":"হালাল","value":"১০০% হালাল উপকরণ"}]', '[{"q":"খেতে কেমন লাগে?","a":"দুধের ঘন, ক্রিমি স্বাদ। ছানার বড়া এত নরম যে চামচেই ভেঙে যায়, আর ক্ষীরে এলাচ-পেস্তার ঘ্রাণ।"}]', '[]', '{"oneLine":"ঘন দুধের ক্রিমি স্বাদ, এলাচের ঘ্রাণ","levels":{"sweet":3,"creamy":5},"texture":"চামচে ভাঙা নরম বড়া, ঘন ঠান্ডা ক্ষীর","aroma":"এলাচ, জাফরান আর জ্বাল দেওয়া দুধ","bestWith":["ঠান্ডা করে","ঈদ ও অনুষ্ঠান"]}', '["rasgulla","sandesh","kalojam"]', 'mishti', 'published', 0, 80);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'rasmalai'), '৫০০ গ্রাম', 340, NULL, 0);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'rasmalai'), '১ কেজি', 650, NULL, 1);
INSERT INTO products (slug, name, short, category_id, badge, summary, origin, facts, sections, faq, taste, related, art, status, default_variant, sort) VALUES ('kalojam', 'কালোজাম', 'বাইরে কালচে, ভেতরে রসালো', (SELECT id FROM categories WHERE slug = 'sweets'), NULL, 'ঘিয়ে ধীরে ভাজা কালোজাম: বাইরে কালচে বাদামি স্তর, ভেতরে নরম আর রসে ভেজা। মাওয়া আর ছানার মিশ্রণে তৈরি।', 'মুসুফির নিজস্ব রান্নাঘর, [এলাকা]', '[{"label":"উপাদান","value":"ছানা, মাওয়া, ময়দা, ঘি, চিনির রস"},{"label":"ভালো থাকে","value":"ফ্রিজে ৪–৫ দিন"},{"label":"হালাল","value":"১০০% হালাল উপকরণ"}]', '[{"q":"খেতে কেমন লাগে?","a":"ওপরের স্তরে ঘিয়ে ভাজার হালকা ক্যারামেল স্বাদ, ভেতরটা নরম দানাদার আর রসে ভেজা।"}]', '[]', '{"oneLine":"ঘিয়ে ভাজা ক্যারামেল, ভেতরে রস","levels":{"sweet":5,"creamy":3},"texture":"বাইরে হালকা দৃঢ়, ভেতরে নরম দানাদার","aroma":"ঘি আর পোড়া চিনির ঘ্রাণ","bestWith":["চা","অতিথি আপ্যায়ন"]}', '["rasgulla","rasmalai","sandesh"]', 'kalojam', 'published', 1, 90);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'kalojam'), '৫০০ গ্রাম', 240, NULL, 0);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'kalojam'), '১ কেজি', 450, NULL, 1);
INSERT INTO products (slug, name, short, category_id, badge, summary, origin, facts, sections, faq, taste, related, art, status, default_variant, sort) VALUES ('sandesh', 'কাঁচাগোল্লা সন্দেশ', 'নরম ছানা, পেস্তা ছড়ানো', (SELECT id FROM categories WHERE slug = 'sweets'), NULL, 'অল্প আঁচে পাক দেওয়া নরম ছানার সন্দেশ, ওপরে পেস্তা কুচি। মিষ্টি কম, দুধের স্বাদ বেশি।', 'মুসুফির নিজস্ব রান্নাঘর, [এলাকা]', '[{"label":"উপাদান","value":"ছানা, চিনি, এলাচ, পেস্তা"},{"label":"ভালো থাকে","value":"ফ্রিজে ২ দিন"},{"label":"হালাল","value":"১০০% হালাল উপকরণ"}]', '[{"q":"খেতে কেমন লাগে?","a":"মুখে দিলে মোলায়েম দানাদার ছানা গলে যায়। মিষ্টি হালকা, তাই যারা বেশি মিষ্টি পছন্দ করেন না তাদের প্রিয়।"}]', '[]', '{"oneLine":"কম মিষ্টি, দুধের মোলায়েম স্বাদ","levels":{"sweet":2,"creamy":4},"texture":"নরম, মোলায়েম দানাদার","aroma":"তাজা ছানা আর এলাচ","bestWith":["চা","পূজা ও অনুষ্ঠান"]}', '["rasmalai","rasgulla","kalojam"]', 'sandesh', 'published', 0, 100);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'sandesh'), '৫০০ গ্রাম', 380, NULL, 0);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'sandesh'), '১ কেজি', 720, NULL, 1);
INSERT INTO products (slug, name, short, category_id, badge, summary, origin, facts, sections, faq, taste, related, art, status, default_variant, sort) VALUES ('chocolate-fudge-cake', 'চকলেট ফাজ কেক', 'তিন স্তরের চকলেট, গলানো গানাশ', (SELECT id FROM categories WHERE slug = 'cakes'), NULL, 'নরম চকলেট স্পঞ্জের তিনটি স্তর, মাঝে আর ওপরে গলানো চকলেট গানাশ। প্রতিটি কামড়ে গাঢ় কোকোর স্বাদ, তবে অতিরিক্ত মিষ্টি নয়। জন্মদিনের জন্য আদর্শ।', 'মুসুফির নিজস্ব রান্নাঘর, [এলাকা]', '[{"label":"উপাদান","value":"ময়দা, ডিম, আসল মাখন, কোকো, ডার্ক চকলেট, ক্রিম, চিনি"},{"label":"স্তর","value":"৩ স্তর স্পঞ্জ, ২ স্তর গানাশ"},{"label":"তৈরি","value":"অর্ডারের দিন সকালে"},{"label":"ভালো থাকে","value":"ফ্রিজে ২ দিন"},{"label":"কতজনের জন্য","value":"১ পাউন্ডে ৬–৮ টুকরো"},{"label":"হালাল","value":"১০০% হালাল উপকরণ"}]', '[{"q":"খেতে কেমন লাগে?","a":"প্রথমে নরম, ভেজা ভেজা স্পঞ্জ, তারপর মুখে গলে যাওয়া ঘন চকলেট। ডার্ক চকলেটের হালকা তিতকুটে ভাব মিষ্টিকে ভারসাম্য দেয়, তাই এক টুকরো শেষ করে আরেকটা খেতে ইচ্ছে করে।"},{"q":"কেকে নাম বা শুভেচ্ছা লেখা যায়?","a":"হ্যাঁ, বিনা খরচে। অর্ডার নিশ্চিত করার ফোনে লেখাটি বলে দিন।"}]', '[{"q":"ডিম ছাড়া বানানো যায়?","a":"হ্যাঁ, ১ দিন আগে অর্ডার করলে ডিম ছাড়া বানিয়ে দিই। ফোনে জানান।"}]', '{"oneLine":"গাঢ় চকলেট, মুখে গলে যায়","levels":{"sweet":3,"creamy":5,"bitter":2},"texture":"ভেজা নরম স্পঞ্জ, মসৃণ ঘন গানাশ","aroma":"সদ্য গলানো চকলেট আর মাখনের ঘ্রাণ","bestWith":["ঠান্ডা দুধ","কফি","ভ্যানিলা আইসক্রিম"]}', '["red-velvet-cupcake","black-forest-cake","butter-cookies"]', 'cake', 'published', 1, 110);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'chocolate-fudge-cake'), '১ পাউন্ড (৪৫০ গ্রাম)', 650, NULL, 0);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'chocolate-fudge-cake'), '২ পাউন্ড (৯০০ গ্রাম)', 1250, 1300, 1);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'chocolate-fudge-cake'), '৩ পাউন্ড (১.৩৫ কেজি)', 1800, NULL, 2);
INSERT INTO products (slug, name, short, category_id, badge, summary, origin, facts, sections, faq, taste, related, art, status, default_variant, sort) VALUES ('black-forest-cake', 'ব্ল্যাক ফরেস্ট কেক', 'চকলেট, হুইপড ক্রিম আর চেরি', (SELECT id FROM categories WHERE slug = 'cakes'), NULL, 'চকলেট স্পঞ্জ, হালকা ফেনার মতো হুইপড ক্রিম আর টক-মিষ্টি চেরি, ওপরে চকলেট কুচি। হালকা আর ঠান্ডা, গরমের দিনে খেতে দারুণ।', 'মুসুফির নিজস্ব রান্নাঘর, [এলাকা]', '[{"label":"উপাদান","value":"চকলেট স্পঞ্জ, হুইপড ক্রিম, চেরি, চকলেট কুচি"},{"label":"তৈরি","value":"অর্ডারের দিন সকালে"},{"label":"ভালো থাকে","value":"ফ্রিজে ২ দিন"},{"label":"হালাল","value":"১০০% হালাল উপকরণ"}]', '[{"q":"খেতে কেমন লাগে?","a":"চকলেটের নরম স্তরের মাঝে ঠান্ডা ক্রিম আর রসালো চেরি। চেরির হালকা টক ভাব ক্রিমের মিষ্টিকে সতেজ রাখে।"}]', '[]', '{"oneLine":"হালকা ক্রিম, টক-মিষ্টি চেরি","levels":{"sweet":3,"creamy":4,"sour":1},"texture":"ফেনার মতো হালকা ক্রিম, তুলতুলে স্পঞ্জ","aroma":"চকলেট আর চেরির মিষ্টি ঘ্রাণ","bestWith":["চা","কফি"]}', '["chocolate-fudge-cake","red-velvet-cupcake","rasmalai"]', 'cake', 'published', 0, 120);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'black-forest-cake'), '১ পাউন্ড (৪৫০ গ্রাম)', 600, NULL, 0);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'black-forest-cake'), '২ পাউন্ড (৯০০ গ্রাম)', 1150, NULL, 1);
INSERT INTO products (slug, name, short, category_id, badge, summary, origin, facts, sections, faq, taste, related, art, status, default_variant, sort) VALUES ('red-velvet-cupcake', 'রেড ভেলভেট কাপকেক', 'ক্রিম চিজ ফ্রস্টিং, একজনের মাপে', (SELECT id FROM categories WHERE slug = 'cakes'), 'নতুন', 'মখমলের মতো নরম লাল কাপকেক, ওপরে ঘন ক্রিম চিজ ফ্রস্টিং। হালকা কোকো আর ভ্যানিলার স্বাদ, অফিস বা বন্ধুদের সাথে ভাগ করে খাওয়ার জন্য বাক্সে পাওয়া যায়।', 'মুসুফির নিজস্ব রান্নাঘর, [এলাকা]', '[{"label":"উপাদান","value":"ময়দা, বাটারমিল্ক, কোকো, ক্রিম চিজ, মাখন"},{"label":"ওজন","value":"প্রতিটি প্রায় ৮০ গ্রাম"},{"label":"ভালো থাকে","value":"ফ্রিজে ২ দিন"},{"label":"হালাল","value":"১০০% হালাল উপকরণ"}]', '[{"q":"খেতে কেমন লাগে?","a":"কেক অংশটা খুব নরম আর একটু ভেজা ভেজা। ক্রিম চিজের ফ্রস্টিং হালকা নোনতা-টক, তাই মিষ্টি বেশি লাগে না।"}]', '[]', '{"oneLine":"মখমলের মতো নরম, ক্রিম চিজের হালকা টক","levels":{"sweet":3,"creamy":4,"sour":1},"texture":"মখমলের মতো নরম কেক, ঘন মসৃণ ফ্রস্টিং","aroma":"ভ্যানিলা আর হালকা কোকো","bestWith":["কফি","ঠান্ডা দুধ"]}', '["chocolate-fudge-cake","butter-cookies","black-forest-cake"]', 'cupcake', 'published', 1, 130);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'red-velvet-cupcake'), '১টি', 120, NULL, 0);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'red-velvet-cupcake'), '৬টির বাক্স', 650, 720, 1);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'red-velvet-cupcake'), '১২টির বাক্স', 1250, 1440, 2);
INSERT INTO products (slug, name, short, category_id, badge, summary, origin, facts, sections, faq, taste, related, art, status, default_variant, sort) VALUES ('butter-cookies', 'বাটার কুকিজ', 'মুখে দিলে গলে যায়', (SELECT id FROM categories WHERE slug = 'cookies'), 'উপহারের জন্য', 'আসল মাখনের কুকিজ, ধীরে সেঁকা। বাইরে হালকা মচমচে, মুখে দিলে গলে যায়। এয়ারটাইট বয়ামে সারা দেশে পাঠানো যায়।', 'মুসুফির নিজস্ব রান্নাঘর, [এলাকা]', '[{"label":"উপাদান","value":"ময়দা, আসল মাখন, চিনি, ভ্যানিলা"},{"label":"ভালো থাকে","value":"মুখ বন্ধ বয়ামে ১ মাস"},{"label":"প্যাকিং","value":"এয়ারটাইট বয়াম, বাবল র‍্যাপে মোড়া"},{"label":"হালাল","value":"১০০% হালাল উপকরণ"}]', '[{"q":"খেতে কেমন লাগে?","a":"প্রথম কামড়ে হালকা মচমচে, তারপর মুখে মাখনের মতো গলে যায়। চায়ে ডুবিয়ে খেলেও ভেঙে পড়ে না।"}]', '[]', '{"oneLine":"মাখনের, মুখে গলে যায়","levels":{"sweet":3,"crunchy":3,"creamy":3},"texture":"হালকা মচমচে, তারপর গলে যায়","aroma":"সেঁকা মাখন আর ভ্যানিলা","bestWith":["চা","কফি","দুধ"]}', '["nankhatai","chocolate-fudge-cake","butter-croissant"]', 'cookie', 'published', 0, 140);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'butter-cookies'), '২৫০ গ্রাম বয়াম', 250, NULL, 0);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'butter-cookies'), '৫০০ গ্রাম বয়াম', 480, NULL, 1);
INSERT INTO products (slug, name, short, category_id, badge, summary, origin, facts, sections, faq, taste, related, art, status, default_variant, sort) VALUES ('nankhatai', 'ঘিয়ের নানখাটাই', 'এলাচ-ঘিয়ের ঘ্রাণ, চায়ের সাথী', (SELECT id FROM categories WHERE slug = 'cookies'), NULL, 'ঘি, বেসন আর এলাচ দিয়ে তৈরি পুরোনো দিনের নানখাটাই। ভঙ্গুর আর ঝুরঝুরে, চায়ের সাথে সেরা।', 'মুসুফির নিজস্ব রান্নাঘর, [এলাকা]', '[{"label":"উপাদান","value":"ময়দা, বেসন, ঘি, চিনি, এলাচ, পেস্তা"},{"label":"ভালো থাকে","value":"মুখ বন্ধ বয়ামে ১ মাস"},{"label":"হালাল","value":"১০০% হালাল উপকরণ"}]', '[{"q":"খেতে কেমন লাগে?","a":"কামড়ে ঝুরঝুরে ভেঙে যায়, মুখে ঘি আর এলাচের উষ্ণ ঘ্রাণ ছড়িয়ে পড়ে।"}]', '[]', '{"oneLine":"ঝুরঝুরে, ঘি আর এলাচের ঘ্রাণ","levels":{"sweet":3,"crunchy":3},"texture":"ভঙ্গুর, ঝুরঝুরে","aroma":"ঘি আর এলাচ","bestWith":["দুধ চা","অতিথি আপ্যায়ন"]}', '["butter-cookies","sandesh"]', 'cookie', 'published', 0, 150);
INSERT INTO product_variants (product_id, label, price, compare_at, sort) VALUES ((SELECT id FROM products WHERE slug = 'nankhatai'), '৪০০ গ্রাম বয়াম', 300, NULL, 0);
