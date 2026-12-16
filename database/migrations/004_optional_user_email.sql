-- Allow accounts to register with a phone number and no email address.
-- Keep supplied email addresses unique; MySQL unique indexes allow multiple NULL values.
ALTER TABLE users MODIFY email VARCHAR(255) NULL;
