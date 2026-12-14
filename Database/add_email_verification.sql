
ALTER TABLE users
  ADD COLUMN email_verified TINYINT(1) NOT NULL DEFAULT 0 AFTER password,
  ADD COLUMN verification_token_hash CHAR(64) NULL AFTER email_verified,
  ADD COLUMN verification_expires_at DATETIME NULL AFTER verification_token_hash;

-- Existing accounts were created before verification was enabled.
UPDATE users SET email_verified = 1 WHERE email_verified = 0;
