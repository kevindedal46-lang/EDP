ALTER TABLE users
  ADD COLUMN google_id VARCHAR(255) NULL UNIQUE,
  ADD COLUMN registration_method ENUM('password', 'google') NOT NULL DEFAULT 'password';