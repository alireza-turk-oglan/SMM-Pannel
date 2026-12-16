<?php
declare(strict_types=1);

/**
 * Loads private environment variables from .env and returns the application config.
 * Existing server environment variables take precedence over values in .env.
 */
$envFile = __DIR__ . '/.env';

if (is_file($envFile) && is_readable($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        if (str_starts_with($line, 'export ')) {
            $line = trim(substr($line, 7));
        }

        if (!str_contains($line, '=')) {
            continue;
        }

        [$name, $value] = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);

        if (!preg_match('/^[A-Z][A-Z0-9_]*$/', $name) || getenv($name) !== false) {
            continue;
        }

        if (strlen($value) >= 2 && (
            ($value[0] === '"' && str_ends_with($value, '"')) ||
            ($value[0] === "'" && str_ends_with($value, "'"))
        )) {
            $quote = $value[0];
            $value = substr($value, 1, -1);
            if ($quote === '"') {
                $value = stripcslashes($value);
            }
        } else {
            $value = preg_replace('/\s+#.*$/', '', $value);
        }

        putenv($name . '=' . $value);
        $_ENV[$name] = $value;
        $_SERVER[$name] = $value;
    }
}

$get = static function (string $key, ?string $default = null): ?string {
    $value = getenv($key);
    return $value === false ? $default : (string)$value;
};

$required = ['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS', 'APP_URL'];
$missing = [];
foreach ($required as $key) {
    if ($get($key) === null || $get($key) === '') {
        $missing[] = $key;
    }
}
if ($missing) {
    throw new RuntimeException(
        'تنظیمات محیطی ناقص است. این متغیرها را در فایل .env تکمیل کنید: ' . implode(', ', $missing)
    );
}

return [
    'db' => [
        'host' => $get('DB_HOST'),
        'name' => $get('DB_NAME'),
        'user' => $get('DB_USER'),
        'pass' => $get('DB_PASS'),
        'charset' => $get('DB_CHARSET', 'utf8mb4'),
    ],
    'app' => [
        'url' => rtrim((string)$get('APP_URL'), '/'),
        'name' => $get('APP_NAME', 'تورک سرویس'),
        'timezone' => $get('APP_TIMEZONE', 'Asia/Tehran'),
        'session_secure' => filter_var($get('SESSION_SECURE', 'true'), FILTER_VALIDATE_BOOLEAN),
    ],
    'payments' => [
        'zibal' => [
            'enabled' => filter_var($get('ZIBAL_ENABLED', 'false'), FILTER_VALIDATE_BOOLEAN),
            'merchant' => $get('ZIBAL_MERCHANT', ''),
        ],
        'zarinpal' => [
            'enabled' => filter_var($get('ZARINPAL_ENABLED', 'false'), FILTER_VALIDATE_BOOLEAN),
            'merchant' => $get('ZARINPAL_MERCHANT', ''),
        ],
    ],
];
