ALTER TABLE users
  ADD COLUMN first_name VARCHAR(50) NULL AFTER id,
  ADD COLUMN last_name VARCHAR(50) NULL AFTER first_name;

UPDATE users
SET first_name = SUBSTRING_INDEX(name, ' ', 1),
    last_name = TRIM(SUBSTRING(name, LENGTH(SUBSTRING_INDEX(name, ' ', 1)) + 1));

ALTER TABLE users
  MODIFY first_name VARCHAR(50) NOT NULL,
  MODIFY last_name VARCHAR(50) NOT NULL,
  DROP COLUMN name;