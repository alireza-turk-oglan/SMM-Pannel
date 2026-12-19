<?php

declare(strict_types=1);

/**
 * Authenticated application-level encryption for secrets stored in MySQL.
 * APP_ENCRYPTION_KEY must be base64-encoded 32-byte random key material.
 */
const APP_ENCRYPTION_PREFIX = 'enc:v1:';
const APP_ENCRYPTION_AAD = 'smm-panel:settings:v1';

function encryptionKey(): string
{
    $encoded = getenv('APP_ENCRYPTION_KEY');
    if ($encoded === false || $encoded === '') {
        throw new RuntimeException('APP_ENCRYPTION_KEY is not configured.');
    }
    if (!function_exists('sodium_crypto_aead_xchacha20poly1305_ietf_encrypt')) {
        throw new RuntimeException('The PHP sodium extension is required for application encryption.');
    }
    $key = base64_decode($encoded, true);
    if ($key === false || strlen($key) !== SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES) {
        throw new RuntimeException('APP_ENCRYPTION_KEY must be base64 for exactly 32 random bytes.');
    }
    return $key;
}

function isEncryptedData(string $value): bool
{
    return str_starts_with($value, APP_ENCRYPTION_PREFIX);
}

function encryptData(string $plainText): string
{
    if (isEncryptedData($plainText)) {
        // Avoid accidentally encrypting an already encrypted value twice.
        decryptData($plainText);
        return $plainText;
    }
    $key = encryptionKey();
    $nonce = random_bytes(SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
    $cipherText = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt(
        $plainText,
        APP_ENCRYPTION_AAD,
        $nonce,
        $key
    );
    return APP_ENCRYPTION_PREFIX . base64_encode($nonce . $cipherText);
}

/**
 * Backward compatible read: legacy plaintext is returned unchanged.
 * New ciphertext is authenticated; a wrong/missing key or modified value fails closed.
 */
function decryptData(string $storedValue): string
{
    if (!isEncryptedData($storedValue)) {
        return $storedValue;
    }
    $key = encryptionKey();
    $payload = base64_decode(substr($storedValue, strlen(APP_ENCRYPTION_PREFIX)), true);
    $nonceBytes = SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES;
    if ($payload === false || strlen($payload) <= $nonceBytes) {
        throw new RuntimeException('Encrypted value is malformed.');
    }
    $nonce = substr($payload, 0, $nonceBytes);
    $cipherText = substr($payload, $nonceBytes);
    $plainText = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(
        $cipherText,
        APP_ENCRYPTION_AAD,
        $nonce,
        $key
    );
    if ($plainText === false) {
        throw new RuntimeException('Encrypted value authentication failed.');
    }
    return $plainText;
}
