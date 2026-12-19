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
            $value = preg_replace('/\\s+#.*$/', '', $value);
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

$required = ['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS'];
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

/*
 * Build the public base URL from the current request. HTTP_HOST is never trusted
 * by itself: it must match the web server's configured SERVER_NAME or an
 * explicitly configured APP_ALLOWED_HOSTS entry.
 */
$rawHost = trim((string)($_SERVER['HTTP_HOST'] ?? ''));
$serverName = strtolower(trim((string)($_SERVER['SERVER_NAME'] ?? '')));
$host = '';
$port = null;

if ($rawHost !== '' && !preg_match('/[\x00-\x20\x7f,\\\\\/\@]/', $rawHost)) {
    if (preg_match('/^\[([0-9a-f:.]+)\](?::([0-9]{1,5}))?$/i', $rawHost, $matches)) {
        $host = strtolower($matches[1]);
        $port = $matches[2] ?? null;
        if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) === false) {
            $host = '';
        }
    } elseif (preg_match('/^([a-z0-9.-]+)(?::([0-9]{1,5}))?$/i', $rawHost, $matches)) {
        $host = strtolower(rtrim($matches[1], '.'));
        $port = $matches[2] ?? null;
        if (filter_var($host, FILTER_VALIDATE_IP) === false &&
            (strlen($host) > 253 || filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false)) {
            $host = '';
        }
    }
}

if ($port !== null && ((int)$port < 1 || (int)$port > 65535)) {
    $host = '';
}

$allowedHosts = array_filter(array_map(
    static fn(string $item): string => strtolower(rtrim(trim($item), '.')),
    explode(',', (string)$get('APP_ALLOWED_HOSTS', ''))
));
$serverName = strtolower(rtrim($serverName, '.'));
if ($serverName !== '') {
    $allowedHosts[] = $serverName;
}
$allowedHosts = array_values(array_unique($allowedHosts));

if ($host === '' || !in_array($host, $allowedHosts, true)) {
    http_response_code(400);
    throw new RuntimeException('نام میزبان درخواست معتبر یا مجاز نیست.');
}

$isHttps = (
    (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') ||
    (string)($_SERVER['SERVER_PORT'] ?? '') === '443'
);
$scheme = $isHttps ? 'https' : 'http';

/*
 * APP_PATH is the only URL setting needed for installation location:
 * "/" for the domain root, or "/panel" for a subdirectory.
 * If omitted, the directory containing the executing PHP script is detected.
 */
$appPath = trim((string)$get('APP_PATH', $get('APP_URL', '')));
if ($appPath === '') {
    $scriptName = (string)($_SERVER['SCRIPT_NAME'] ?? '/');
    $appPath = str_replace('\\', '/', dirname($scriptName));
}
$appPath = '/' . trim($appPath, '/');
if ($appPath === '/') {
    $appPath = '';
}
if ($appPath !== '' && !preg_match('#^/(?:[A-Za-z0-9._~-]+/)*[A-Za-z0-9._~-]+$#', $appPath)) {
    throw new RuntimeException('مقدار APP_PATH معتبر نیست. نمونه‌های مجاز: / یا /panel');
}

$appUrl = $scheme . '://' . $host . ($port !== null ? ':' . (int)$port : '') . $appPath;

return [
    'db' => [
        'host' => $get('DB_HOST'),
        'name' => $get('DB_NAME'),
        'user' => $get('DB_USER'),
        'pass' => $get('DB_PASS'),
        'charset' => $get('DB_CHARSET', 'utf8mb4'),
    ],
    'app' => [
        'url' => rtrim($appUrl, '/'),
        'name' => $get('APP_NAME', 'تورک سرویس'),
        'timezone' => $get('APP_TIMEZONE', 'Asia/Tehran'),
        'session_secure' => filter_var($get('SESSION_SECURE', $isHttps ? 'true' : 'false'), FILTER_VALIDATE_BOOLEAN),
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
