# Application-level encryption deployment

The panel uses XChaCha20-Poly1305 (libsodium) for authenticated encryption of sensitive IPPanel connection settings stored in `site_settings`.

## 1. Requirements

- PHP 8.1+ (the application already uses PHP 8.1 language features).
- PHP `sodium` and `pdo_mysql` extensions.
- A 32-byte random encryption key, base64 encoded. Generate it on the server:

```sh
php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"
```

Set the result as `APP_ENCRYPTION_KEY` in the hosting environment or protected `.env` file. Never commit it, store it in MySQL, or send it through chat. Back it up in a separate secret manager; losing it makes encrypted settings unrecoverable.

## 2. Safe deployment order

1. Back up the database and application files.
2. Deploy `encryption.php`, the updated `app.php`, and `migrate-encryption.php`.
3. Configure `APP_ENCRYPTION_KEY` before using encrypted settings. Keep the same key across all web workers and deployments.
4. Run the migration in dry-run mode: `php migrate-encryption.php`.
5. If the count is expected, apply it: `php migrate-encryption.php --apply`.
6. Open Admin > Site settings and confirm IPPanel values display correctly (the API token itself remains masked). Save a new token to verify encrypted writes.
7. Keep a database backup from before migration until smoke tests pass.

The migration is transactional and idempotent. It only changes `ippanel_token`, `ippanel_base_url`, `ippanel_from_number`, and `ippanel_phonebook_id`. Payment gateway merchant credentials are already read from environment variables in `config.php`, so they are not copied into the database.

## 3. Compatibility and operations

- `decryptData()` returns legacy plaintext unchanged, so old rows remain readable during rollout.
- New writes for the listed service settings are encrypted. The migration converts existing rows to the same versioned ciphertext format.
- API URLs must use HTTPS.
- Provider errors written to SMS logs are redacted; avoid logging raw request headers, payloads, or provider response bodies.
- Passwords remain password hashes and must not be encrypted.

## 4. Tests

Run `php tests/encryption_test.php`. This validates round-trip encryption, legacy plaintext reads, no double-encryption, tamper rejection, and fail-closed behavior when the key is missing.

The repository cannot run end-to-end registration, login, order, gateway payment, ticket, or admin smoke tests without a staging database, valid gateway credentials, and provider accounts. Those flows must be exercised on staging after deployment; do not use live customer transactions as test data.
