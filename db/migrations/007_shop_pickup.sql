-- Shop pickup: the customer collects the order at the physical shop.
-- No delivery fee and no courier; the address columns stay NULL.
ALTER TABLE orders
  ADD COLUMN pickup TINYINT(1) NOT NULL DEFAULT 0 AFTER zone;
