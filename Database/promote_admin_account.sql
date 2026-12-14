-- Register and verify the account you want to use as an admin first.
-- Replace the email below with that account's email, then run this once.
UPDATE users
SET account_role = 'admin', account_status = 'active'
WHERE email = 'replace-with-your-email@example.com'
  AND email_verified = 1;
