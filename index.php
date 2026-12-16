<?php
declare(strict_types=1);

$configFile = __DIR__ . '/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit('فایل config.php در سورس برنامه وجود ندارد. آخرین نسخه فایل‌های پروژه را کامل بارگذاری کنید.');
}

try {
    $config = require $configFile;
} catch (Throwable $e) {
    http_response_code(500);
    error_log('Configuration loading failed: ' . $e->getMessage());
    exit('بارگذاری تنظیمات ناموفق بود. فایل .env و مقادیر الزامی آن را بررسی کنید.');
}

if (!is_array($config) || empty($config['db']) || empty($config['app'])) {
    http_response_code(500);
    exit('ساختار تنظیمات برنامه معتبر نیست. فایل config.php و .env را بررسی کنید.');
}

date_default_timezone_set($config['app']['timezone'] ?? 'Asia/Tehran');
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => (bool)($config['app']['session_secure'] ?? $isHttps),
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

require __DIR__ . '/app.php';
render();
