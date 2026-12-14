ALTER TABLE products
  ADD COLUMN images_json JSON NULL AFTER image,
  ADD COLUMN failure_points_json JSON NULL AFTER specs_json,
  ADD COLUMN teardown_notes TEXT NULL AFTER failure_points_json;