ALTER TABLE users
  MODIFY account_role ENUM('customer', 'seller', 'admin') NOT NULL DEFAULT 'customer';

UPDATE users
SET account_role = 'admin'
WHERE account_role = 'seller';

ALTER TABLE users
  MODIFY account_role ENUM('customer', 'admin') NOT NULL DEFAULT 'customer';

SET @account_status_exists = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'users'
    AND COLUMN_NAME = 'account_status'
);
SET @account_status_sql = IF(
  @account_status_exists = 0,
  'ALTER TABLE users ADD COLUMN account_status ENUM(''active'', ''suspended'') NOT NULL DEFAULT ''active'' AFTER account_role',
  'SELECT 1'
);
PREPARE account_status_statement FROM @account_status_sql;
EXECUTE account_status_statement;
DEALLOCATE PREPARE account_status_statement;

CREATE TABLE IF NOT EXISTS site_content (
  content_key VARCHAR(80) PRIMARY KEY,
  content_value TEXT NOT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO site_content (content_key, content_value) VALUES
  ('home_eyebrow', 'In stock — Free shipping over $50'),
  ('home_heading', 'Every gadget,'),
  ('home_heading_emphasis', 'spec''d before you buy.'),
  ('home_intro', 'Openbox is a small-batch gadget shop. No mystery specs, no marketing fog — every listing ships with the exploded diagram, the real numbers, and the teardown notes we wrote ourselves.'),
  ('trust_units', '03'),
  ('trust_units_label', 'Units in QC'),
  ('trust_test_days', '14'),
  ('trust_test_days_label', 'Day Field Test'),
  ('trust_specs', '100%'),
  ('trust_specs_label', 'Specs Published'),
  ('trust_warranty', '2yr'),
  ('trust_warranty_label', 'Repair Warranty'),
  ('catalog_label', 'Shop — In stock'),
  ('catalog_heading', 'Current high-end catalog.'),
  ('process_label', 'From bench to doorstep'),
  ('process_heading', 'What happens after you order.'),
  ('process_1_title', 'Bench test'),
  ('process_1_body', 'Every unit is powered on and checked against its spec sheet before packing.'),
  ('process_2_title', 'Photographed'),
  ('process_2_body', 'We photograph the exact serial you''ll receive, not a stock render.'),
  ('process_3_title', 'Packed flat'),
  ('process_3_body', 'Molded pulp packaging, no foam, sized to the unit — not the box.'),
  ('process_4_title', 'Tracked ship'),
  ('process_4_body', 'Carrier tracking plus a note from whoever tested your specific unit.'),
  ('contact_heading', 'Questions before you order?'),
  ('contact_body', 'Support replies within one business day. Warranty, shipping, and repair guides are all on the site.')
ON DUPLICATE KEY UPDATE content_key = VALUES(content_key);
