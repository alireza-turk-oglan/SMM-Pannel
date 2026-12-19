<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

// config.php validates HTTP host even for CLI execution; provide a local CLI host.
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['SERVER_NAME'] = 'localhost';
$config = require __DIR__ . '/config.php';
require_once __DIR__ . '/encryption.php';

if (!extension_loaded('pdo_mysql')) {
    fwrite(STDERR, "pdo_mysql extension is required.\n");
    exit(2);
}
if (!getenv('APP_ENCRYPTION_KEY')) {
    fwrite(STDERR, "Set APP_ENCRYPTION_KEY in the server environment or protected .env before running migration.\n");
    exit(2);
}
require_once __DIR__ . '/app.php';

$apply = in_array('--apply', $argv, true);
$keys = ['ippanel_token', 'ippanel_base_url', 'ippanel_from_number', 'ippanel_phonebook_id'];
$placeholders = implode(',', array_fill(0, count($keys), '?'));
$pdo = db();
$total = 0;
$alreadyEncrypted = 0;

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("SELECT setting_key, setting_value FROM site_settings WHERE setting_key IN ($placeholders) FOR UPDATE");
    $stmt->execute($keys);
    $rows = $stmt->fetchAll();
    $update = $pdo->prepare('UPDATE site_settings SET setting_value=? WHERE setting_key=?');
    foreach ($rows as $row) {
        $value = (string)$row['setting_value'];
        if (isEncryptedData($value)) {
            // Validate ciphertext with the configured key before declaring it migrated.
            decryptData($value);
            $alreadyEncrypted++;
            continue;
        }
        $encrypted = encryptData($value);
        if ($apply) {
            $update->execute([$encrypted, $row['setting_key']]);
        }
        $total++;
    }
    if ($apply) {
        $pdo->commit();
        fwrite(STDOUT, "Migration applied. Encrypted: $total; already encrypted: $alreadyEncrypted.\n");
    } else {
        $pdo->rollBack();
        fwrite(STDOUT, "DRY RUN only. Would encrypt: $total; already encrypted: $alreadyEncrypted. Re-run with --apply to write changes.\n");
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "Migration failed; no partial batch was committed. Error type: " . get_class($e) . "\n");
    exit(1);
}
