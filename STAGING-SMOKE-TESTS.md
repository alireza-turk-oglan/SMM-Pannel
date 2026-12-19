# Staging smoke-test checklist

Run only on a staging copy with a recent database backup, test user accounts, IPPanel test credentials, and payment-gateway sandbox credentials. Never test with a real customer payment.

## Before application tests

- [ ] Configure the same `APP_ENCRYPTION_KEY` for every web worker and the migration process.
- [ ] Confirm PHP `sodium` and `pdo_mysql` are enabled.
- [ ] Run `php migrate-encryption.php` (dry run), review counts, then `php migrate-encryption.php --apply`.
- [ ] In MySQL, confirm the four IPPanel settings no longer contain their original plaintext values and begin with the version marker `enc:v1:`.
- [ ] Open Admin > Site settings. Confirm the sender number and API URL render correctly, and the token field remains masked/empty while the saved-token hint is shown.
- [ ] Save a replacement test API token and confirm the stored row is ciphertext, not the submitted token.

## Application flows

- [ ] Registration: create a new test account, confirm it is stored once, then verify registration notification behavior if SMS is enabled.
- [ ] Login: log in with the new account, log out, and verify an incorrect password is rejected without exposing exception details.
- [ ] Order: place a small test order using a staging service; verify the order and wallet transaction are created exactly once.
- [ ] Payment: create a small sandbox top-up, complete the gateway sandbox flow, and verify the callback credits the wallet exactly once. Also test a canceled/failed sandbox payment.
- [ ] Ticket: create a ticket, send a reply as the user, and answer it as admin; verify both messages remain readable.
- [ ] Admin: sign in as admin, open dashboard, orders, payments, tickets, SMS reports, and settings; verify permissions and displayed settings.
- [ ] IPPanel: send a test SMS and verify successful/failed statuses; confirm provider error details and credentials are not copied into `sms_outbox.error_message` or `php-error.log`.
- [ ] Regression: refresh the browser and revisit orders, transactions, tickets, and admin settings to verify persisted values still load.

## Completion evidence

Record the staging URL/environment name, test date, test account IDs (never passwords or tokens), and pass/fail for each item in the deployment ticket. Do not mark the end-to-end suite as passed until all applicable items have been executed.
