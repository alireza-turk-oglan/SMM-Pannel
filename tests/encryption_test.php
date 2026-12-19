<?php
declare(strict_types=1);

require_once __DIR__ . '/../encryption.php';

function assertSameValue(string $expected, string $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message);
    }
}

$key = base64_encode(random_bytes(32));
putenv('APP_ENCRYPTION_KEY=' . $key);

$legacy = 'legacy-token-value';
assertSameValue($legacy, decryptData($legacy), 'Legacy plaintext compatibility failed.');

$secret = 'api-token-123';
$cipher = encryptData($secret);
if (!isEncryptedData($cipher) || $cipher === $secret) {
    throw new RuntimeException('Encryption did not produce a versioned ciphertext.');
}
assertSameValue($secret, decryptData($cipher), 'Encryption round-trip failed.');
assertSameValue($cipher, encryptData($cipher), 'Already encrypted value was encrypted twice.');

$payload = base64_decode(substr($cipher, strlen(APP_ENCRYPTION_PREFIX)), true);
$payload[ SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES ] = chr(
    ord($payload[ SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES ]) ^ 1
);
$modified = APP_ENCRYPTION_PREFIX . base64_encode($payload);
$rejected = false;
try {
    decryptData($modified);
} catch (Throwable $e) {
    $rejected = true;
}
if (!$rejected) {
    throw new RuntimeException('Tampered ciphertext was not rejected.');
}

putenv('APP_ENCRYPTION_KEY=');
$missingKeyRejected = false;
try {
    decryptData($cipher);
} catch (Throwable $e) {
    $missingKeyRejected = true;
}
if (!$missingKeyRejected) {
    throw new RuntimeException('Ciphertext was accepted without its key.');
}

fwrite(STDOUT, "Encryption tests passed.\n");
