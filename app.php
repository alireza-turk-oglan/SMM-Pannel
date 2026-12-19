<?php require_once __DIR__ . '/encryption.php';
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/php-error.log');
error_reporting(E_ALL);
function db(): PDO
{
    static $pdo;
    global $config;
    if (!$pdo) {
        $d = $config['db'];
        $pdo = new PDO("mysql:host={$d['host']};dbname={$d['name']};charset={$d['charset']}", $d['user'], $d['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    }
    return $pdo;
}
function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function go(string $url): never
{
    header('Location: ' . $url);
    exit;
}
function csrf(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function check_csrf(): void
{
    if (!hash_equals(csrf(), (string)($_POST['_csrf'] ?? ''))) {
        http_response_code(419);
        exit('درخواست نامعتبر است.');
    }
}
function login_attempt_hash(string $value): string
{
    global $config;
    return hash_hmac('sha256', $value, (string)($config['db']['pass'] ?? ''));
}
function ensure_login_attempts_table(): void
{
    static $ready = false;
    if ($ready) return;
    db()->exec("CREATE TABLE IF NOT EXISTS login_attempts (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        phone_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        ip_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        event_type VARCHAR(16) NOT NULL DEFAULT 'login',
        attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_login_phone_time (phone_hash, attempted_at),
        KEY idx_login_ip_time (ip_hash, attempted_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $ready = true;
}
function login_rate_limited(string $phone): bool
{
    $phoneHash = login_attempt_hash($phone);
    $ipHash = login_attempt_hash((string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    try {
        ensure_login_attempts_table();
        $q = db()->prepare("SELECT COUNT(*) FROM login_attempts WHERE event_type='login' AND phone_hash=? AND attempted_at>=DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
        $q->execute([$phoneHash]);
        $phoneAttempts = (int)$q->fetchColumn();
        $q = db()->prepare("SELECT COUNT(*) FROM login_attempts WHERE event_type='login' AND ip_hash=? AND attempted_at>=DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
        $q->execute([$ipHash]);
        $ipAttempts = (int)$q->fetchColumn();
        return $phoneAttempts >= 5 || $ipAttempts >= 30;
    } catch (Throwable $e) {
        error_log('Database login limiter fallback; exception details suppressed.');
        $now = time();
        $_SESSION['_login_attempts'] = array_values(array_filter($_SESSION['_login_attempts'] ?? [], static fn($item) => is_array($item) && ($item['time'] ?? 0) >= $now - 900));
        $phoneCount = count(array_filter($_SESSION['_login_attempts'], static fn($item) => ($item['phone'] ?? '') === $phoneHash));
        return $phoneCount >= 5 || count($_SESSION['_login_attempts']) >= 30;
    }
}
function record_login_failure(string $phone): void
{
    $phoneHash = login_attempt_hash($phone);
    $ipHash = login_attempt_hash((string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    try {
        ensure_login_attempts_table();
        $q = db()->prepare("INSERT INTO login_attempts(phone_hash,ip_hash,event_type) VALUES(?,?,'login')");
        $q->execute([$phoneHash, $ipHash]);
        db()->exec('DELETE FROM login_attempts WHERE attempted_at<DATE_SUB(NOW(), INTERVAL 1 DAY)');
    } catch (Throwable $e) {
        error_log('Database login attempt recording fallback; exception details suppressed.');
        $_SESSION['_login_attempts'][] = ['phone' => $phoneHash, 'ip' => $ipHash, 'time' => time()];
    }
}
function clear_login_failures(string $phone): void
{
    $phoneHash = login_attempt_hash($phone);
    try {
        ensure_login_attempts_table();
        db()->prepare("DELETE FROM login_attempts WHERE event_type='login' AND phone_hash=?")->execute([$phoneHash]);
    } catch (Throwable $e) {
        error_log('Database login attempt cleanup fallback; exception details suppressed.');
    }
    $_SESSION['_login_attempts'] = array_values(array_filter($_SESSION['_login_attempts'] ?? [], static fn($item) => ($item['phone'] ?? '') !== $phoneHash));
}
function otp_request_rate_limited(string $phone): bool
{
    ensure_login_attempts_table();
    $ipHash = login_attempt_hash((string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    $q = db()->prepare("SELECT COUNT(*) FROM login_attempts WHERE event_type='otp' AND ip_hash=? AND attempted_at>=DATE_SUB(NOW(), INTERVAL 1 HOUR)");
    $q->execute([$ipHash]);
    if ((int)$q->fetchColumn() >= 10) return true;
    db()->prepare("INSERT INTO login_attempts(phone_hash,ip_hash,event_type) VALUES(?,?,'otp')")->execute([login_attempt_hash($phone), $ipHash]);
    db()->exec('DELETE FROM login_attempts WHERE attempted_at<DATE_SUB(NOW(), INTERVAL 1 DAY)');
    return false;
}
function user(): ?array
{
    if (empty($_SESSION['uid'])) return null;
    $s = db()->prepare('SELECT id,name,email,phone,role,balance FROM users WHERE id=? AND active=1');
    $s->execute([$_SESSION['uid']]);
    return $s->fetch() ?: null;
}
function need_login(): array
{
    $u = user();
    if (!$u) go('?p=login');
    return $u;
}
function admin(): array
{
    $u = need_login();
    if ($u['role'] !== 'admin') {
        http_response_code(403);
        exit('دسترسی غیرمجاز');
    }
    return $u;
}
function flash(string $m, string $type = 'error'): void
{
    $_SESSION['flash'] = $m;
    $_SESSION['flash_type'] = in_array($type, ['success', 'error', 'info', 'warning'], true) ? $type : 'error';
}
function money($n): string
{
    return number_format((float)$n, 0, '.', ',') . ' تومان';
}
function setting(string $key, string $default = ''): string
{
    try {
        $s = db()->prepare('SELECT setting_value FROM site_settings WHERE setting_key=?');
        $s->execute([$key]);
        $v = $s->fetchColumn();
    } catch (Throwable $e) {
        return $default;
    }
    return $v === false ? $default : decryptData((string)$v);
}
function payment_gateway_merchant(string $gateway): string
{
    global $config;
    if (!in_array($gateway, ['zibal', 'zarinpal'], true)) return '';
    return trim(setting($gateway . '_merchant', (string)($config['payments'][$gateway]['merchant'] ?? '')));
}
function payment_gateway_enabled(string $gateway): bool
{
    global $config;
    if (!in_array($gateway, ['zibal', 'zarinpal'], true)) return false;
    $default = !empty($config['payments'][$gateway]['enabled']) ? '1' : '0';
    return setting($gateway . '_enabled', $default) === '1';
}
function active_payment_gateways(): array
{
    $active = [];
    foreach (['zibal', 'zarinpal'] as $gateway) {
        if (payment_gateway_enabled($gateway) && payment_gateway_merchant($gateway) !== '') $active[] = $gateway;
    }
    return $active;
}
function app_name(): string
{
    global $config;
    $name = trim((string)($config['app']['name'] ?? ''));
    return $name !== '' ? $name : 'وب‌سایت';
}
function safe_html(string $html): string
{
    $html = preg_replace('~<(script|style|iframe|object|embed|svg|math)[^>]*>.*?</\\1>~is', '', $html);
    $html = strip_tags($html, '<p><br><strong><b><em><i><u><ul><ol><li><h2><h3><h4><blockquote><a><table><thead><tbody><tr><th><td><hr><span><div>');
    $html = preg_replace('/<([a-z0-9]+)\\b[^>]*>/i', '<$1>', $html);
    return $html;
}
function trust_badge_embed(string $code): string
{
    $scripts = [];
    $scriptHosts = ['trustseal.enamad.ir', 'www.zarinpal.com', 'zarinpal.com'];
    $code = preg_replace('~<style\\b[^>]*>.*?</style>~is', '', $code);
    $code = preg_replace_callback('~<script\\b([^>]*)>(?:\\s*</script>)?~is', function ($m) use (&$scripts, $scriptHosts) {
        if (preg_match('~\\bsrc\\s*=\\s*(["\\\'])(https://[^"\\\']+)\\1~i', $m[1], $src)) {
            $host = strtolower((string)parse_url($src[2], PHP_URL_HOST));
            if (in_array($host, $scriptHosts, true) && strtolower((string)parse_url($src[2], PHP_URL_SCHEME)) === 'https') {
                $scripts[] = '<script src="' . e($src[2]) . '" referrerpolicy="origin"></script>';
            }
        }
        return '';
    }, $code);
    $code = strip_tags($code, '<a><img>');
    $code = preg_replace_callback('~<(a|img)\\b([^>]*)>~i', function ($m) {
        $tag = strtolower($m[1]);
        $attrs = '';
        preg_match_all('~([a-zA-Z_:][-a-zA-Z0-9_:]*)\\s*=\\s*(["\\\'])(.*?)\\2~s', $m[2], $matches, PREG_SET_ORDER);
        foreach ($matches as $attr) {
            $name = strtolower($attr[1]);
            $value = html_entity_decode($attr[3], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if (in_array($name, ['src', 'href'], true)) {
                $host = strtolower((string)parse_url($value, PHP_URL_HOST));
                $scheme = strtolower((string)parse_url($value, PHP_URL_SCHEME));
                $allowed = $name === 'href' ? ['trustseal.enamad.ir', 'gateway.zibal.ir'] : ['trustseal.enamad.ir', 'zibal.ir', 'www.zibal.ir'];
                if ($scheme !== 'https' || !in_array($host, $allowed, true)) continue;
            } elseif ($name === 'target' && $value !== '_blank') continue;
            elseif ($name === 'rel') $value = 'noopener noreferrer';
            elseif ($name === 'referrerpolicy' && $value !== 'origin') continue;
            elseif ($name === 'style') {
                $safe = [];
                foreach (explode(';', $value) as $declaration) {
                    if (!str_contains($declaration, ':')) continue;
                    [$property, $setting] = array_map('trim', explode(':', $declaration, 2));
                    $property = strtolower($property);
                    if (!in_array($property, ['height', 'width', 'max-height', 'max-width', 'margin', 'margin-left', 'margin-right', 'display', 'cursor'], true) || !preg_match('~^[a-zA-Z0-9.%\\s-]+$~', $setting)) continue;
                    $safe[] = $property . ':' . $setting;
                }
                if (!$safe) continue;
                $value = implode(';', $safe);
            } elseif ($name === 'alt' || $name === 'title') {
            } else continue;
            $attrs .= ' ' . $name . '="' . e($value) . '"';
        }
        if ($tag === 'a') $attrs .= ' target="_blank" rel="noopener noreferrer"';
        return '<' . $tag . $attrs . ($tag === 'img' ? ' loading="lazy"' : '') . '>';
    }, $code);
    return implode('', $scripts) . $code;
}
function ippanel_api_request(string $path, array $payload): array
{
    $token = setting('ippanel_token');
    $base = rtrim(setting('ippanel_base_url'), '/');
    if (strtolower((string)parse_url($base, PHP_URL_SCHEME)) !== 'https') throw new RuntimeException('آدرس API باید HTTPS باشد.');
    if ($token === '') throw new RuntimeException('توکن IPPanel تنظیم نشده است.');
    $ch = curl_init($base . $path);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_HTTPHEADER => ['Authorization: ' . $token, 'Content-Type: application/json'], CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE), CURLOPT_TIMEOUT => 25]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($raw === false) throw new RuntimeException('خطای ارتباط با IPPanel: ' . $err);
    $data = json_decode($raw, true);
    if ($status >= 400 || !is_array($data) || empty($data['meta']['status'])) throw new RuntimeException((string)($data['meta']['message'] ?? 'پاسخ نامعتبر از IPPanel'));
    return $data;
}
function ippanel_phonebook_id(): string
{
    $phonebookId = trim(setting('ippanel_phonebook_id'));
    if ($phonebookId !== '') return $phonebookId;
    $created = ippanel_api_request('/api/phonebooks', ['title' => 'کاربران ' . app_name()]);
    $phonebookId = (string)($created['data']['id'] ?? '');
    if ($phonebookId === '') throw new RuntimeException('شناسه دفترچه تلفن از IPPanel دریافت نشد.');
    $q = db()->prepare('INSERT INTO site_settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
    $q->execute(['ippanel_phonebook_id', encryptData($phonebookId)]);
    return $phonebookId;
}
function ippanel_phonebook_sync_many(array $users): int
{
    if (setting('ippanel_enabled') !== '1') throw new RuntimeException('ابتدا IPPanel را در تنظیمات فعال کنید.');
    $phonebookId = ippanel_phonebook_id();
    $list = [];
    foreach ($users as $u) {
        $phone = normalize_phone((string)($u['phone'] ?? ''));
        if (!preg_match('/^09\\d{9}$/', $phone)) continue;
        $list[] = ['number' => '+98' . substr($phone, 1), 'name' => (string)($u['name'] ?? ''), 'email' => (string)($u['email'] ?? ''), 'phonebook_id' => $phonebookId];
    }
    if (!$list) return 0;
    $added = 0;
    foreach (array_chunk($list, 100) as $batch) {
        $result = ippanel_api_request('/api/phonebooks/numbers/add-list-new', ['list' => $batch]);
        $added += (int)($result['data']['added'] ?? 0);
    }
    return $added;
}
function ippanel_phonebook_sync(int $userId, string $name, string $email, string $phone): void
{
    if ($phone === '') return;
    ippanel_phonebook_sync_many([['id' => $userId, 'name' => $name, 'email' => $email, 'phone' => $phone]]);
}
function sms_log(string $phone, string $event, string $status, ?string $reference = null, ?string $error = null): void
{
    try {
        db()->prepare('INSERT INTO sms_outbox(phone,message,event_key,status,provider_reference,error_message,sent_at) VALUES(?,?,?,?,?,?,' . ($status === 'sent' ? 'NOW()' : 'NULL') . ')')->execute([$phone, $event, $event, $status, $reference, $error === null ? null : 'Provider request failed']);
    } catch (Throwable $e) {
    }
}
function ippanel_send_pattern(string $phone, string $patternCode, array $params): array
{
    $token = setting('ippanel_token');
    $from = setting('ippanel_from_number');
    if ($token === '' || $from === '') throw new RuntimeException('تنظیمات IPPanel کامل نیست.');
    $base = rtrim(setting('ippanel_base_url'), '/');
    if (strtolower((string)parse_url($base, PHP_URL_SCHEME)) !== 'https') throw new RuntimeException('آدرس API باید HTTPS باشد.');
    $payload = ['sending_type' => 'pattern', 'from_number' => $from, 'code' => $patternCode, 'recipients' => [$phone], 'params' => (object)$params];
    $ch = curl_init($base . '/api/send');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_HTTPHEADER => ['Authorization: ' . $token, 'Content-Type: application/json'], CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE), CURLOPT_TIMEOUT => 25]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($raw === false) throw new RuntimeException('خطای ارتباط با IPPanel: ' . $err);
    $data = json_decode($raw, true);
    if ($status >= 400 || !is_array($data) || empty($data['meta']['status'])) throw new RuntimeException((string)($data['meta']['message'] ?? 'ارسال پترن ناموفق بود'));
    return $data;
}
function sms_notify_admin(string $event, array $values): void
{
    $phone = normalize_phone(setting('sms_admin_phone'));
    $code = trim(setting('sms_pattern_' . $event));
    $json = trim(setting('sms_params_' . $event));
    if (setting('ippanel_enabled') !== '1' || !preg_match('/^09\\d{9}$/', $phone) || $code === '' || $json === '') return;
    try {
        $params = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
        if (!is_array($params)) throw new RuntimeException('پارامترهای پترن باید یک آبجکت JSON باشند.');
        $params = array_map(function ($v) use ($values) {
            if (!is_scalar($v)) return $v;
            return preg_replace_callback('/\\{([a-zA-Z0-9_-]+)\\}/', fn($m) => (string)($values[$m[1]] ?? $m[0]), (string)$v);
        }, $params);
        $result = ippanel_send_pattern('+98' . substr($phone, 1), $code, $params);
        $mid = $result['data']['message_outbox_ids'][0] ?? null;
        sms_log($phone, 'admin_' . $event, 'sent', $mid ? (string)$mid : null);
    } catch (Throwable $e) {
        sms_log($phone, 'admin_' . $event, 'failed', null, 'Provider request failed');
    }
}
function ippanel_send(string $phone, string $message): array
{
    $token = setting('ippanel_token');
    $from = setting('ippanel_from_number');
    $base = rtrim(setting('ippanel_base_url'), '/');
    if (strtolower((string)parse_url($base, PHP_URL_SCHEME)) !== 'https') throw new RuntimeException('آدرس API باید HTTPS باشد.');
    if ($token === '' || $from === '') throw new RuntimeException('تنظیمات IPPanel کامل نیست.');
    $payload = ['sending_type' => 'webservice', 'from_number' => $from, 'message' => $message, 'params' => ['recipients' => [$phone]]];
    $ch = curl_init($base . '/api/send');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_HTTPHEADER => ['Authorization: ' . $token, 'Content-Type: application/json'], CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE), CURLOPT_TIMEOUT => 25]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($raw === false) throw new RuntimeException('خطای ارتباط با IPPanel: ' . $err);
    $data = json_decode($raw, true);
    if ($status >= 400 || !is_array($data) || empty($data['meta']['status'])) throw new RuntimeException((string)($data['meta']['message'] ?? 'پاسخ نامعتبر از IPPanel'));
    return $data;
}
function layout(string $title, string $body): void
{
    $currentPage = $_GET['p'] ?? 'home';
    $publicPages = ['home', 'services', 'rules', 'about'];
    $accountPages = ['dashboard', 'order', 'orders', 'charge', 'transactions', 'tickets', 'profile', 'login', 'register'];
    $adminPages = ['admin', 'admin-services', 'admin-categories', 'admin-orders', 'admin-users', 'admin-payments', 'admin-tickets', 'admin-settings', 'admin-sms', 'admin-content', 'admin-site-profile', 'admin-trust'];
    $u = user();
    $msg = $_SESSION['flash'] ?? '';
    $msgType = $_SESSION['flash_type'] ?? 'success';
    unset($_SESSION['flash'], $_SESSION['flash_type']);
    $noticeHtml = $msg !== '' ? '<div class="notice ' . 'notice-' . e(in_array($msgType, ['success', 'error', 'info', 'warning'], true) ? $msgType : 'error') . '" role="' . (in_array($msgType, ['error', 'warning'], true) ? 'alert' : 'status') . '" data-temporary-notice>' . e($msg) . '<button type="button" class="notice-dismiss" aria-label="بستن پیام">×</button></div>' : '';
    if ($noticeHtml !== '' && in_array($currentPage, ['login', 'register', 'forgot-password'], true)) {
        $body = preg_replace_callback('/(<form\\b[^>]*class="[^"]*auth-form[^"]*"[^>]*>)/i', static fn($match) => $match[1] . $noticeHtml, $body, 1);
    }
    $public = '<details class="sidebar-group"' . (in_array($currentPage, $publicPages, true) ? ' open' : '') . '><summary>بخش عمومی</summary><a href="./">خانه</a><a href="?p=services">خدمات</a><a href="?p=rules">قوانین و مقررات</a><a href="?p=about">درباره ما</a></details>';
    $links = $public;
    if ($u) {
        if ($u['role'] === 'admin') {
            $adminAccountPages = ['dashboard', 'charge', 'profile'];
            $links .= '<details class="sidebar-group"' . (in_array($currentPage, $adminAccountPages, true) ? ' open' : '') . '><summary>حساب کاربری</summary><a href="?p=dashboard">داشبورد</a><a href="?p=charge">افزایش اعتبار</a><a href="?p=profile">پروفایل</a></details>';
        } else {
            $links .= '<details class="sidebar-group"' . (in_array($currentPage, $accountPages, true) ? ' open' : '') . '><summary>حساب کاربری</summary><a href="?p=dashboard">داشبورد</a><a href="?p=order">ثبت سفارش</a><a href="?p=orders">سفارش‌های من</a><a href="?p=charge">افزایش اعتبار</a><a href="?p=transactions">تراکنش‌ها</a><a href="?p=tickets">پشتیبانی</a><a href="?p=profile">پروفایل</a></details>';
        }
        if ($u['role'] === 'admin') $links .= '<details class="sidebar-group"' . (in_array($currentPage, $adminPages, true) ? ' open' : '') . '><summary>مدیریت پنل</summary><a href="?p=admin">پیشخوان مدیریت</a><a href="?p=admin-services">مدیریت خدمات</a><a href="?p=admin-categories">دسته‌بندی‌ها</a><a href="?p=admin-orders">مدیریت سفارش‌ها</a><a href="?p=admin-users">مدیریت کاربران و موجودی</a><a href="?p=admin-payments">پرداخت‌ها</a><a href="?p=admin-tickets">تیکت‌ها</a><a href="?p=admin-settings">تنظیمات سایت</a><a href="?p=admin-content">قوانین و سؤالات متداول</a><a href="?p=admin-site-profile">اطلاعات سایت و فوتر</a><a href="?p=admin-trust">نمادهای اعتماد</a><a href="?p=admin-sms">پیامک‌ها و IPPanel</a></details>';
        $links .= '<form method="post" action="?p=logout" class="sidebar-logout-form"><input type="hidden" name="_csrf" value="' . csrf() . '"><button type="submit" class="sidebar-logout">خروج</button></form>';
    } else {
        $links .= '<details class="sidebar-group"' . (in_array($currentPage, ['login', 'register', 'forgot-password'], true) ? ' open' : '') . '><summary>حساب کاربری</summary><a href="?p=login">ورود</a><a href="?p=register">ساخت حساب</a></details>';
    }
    $headerNav = '<nav class="header-nav" aria-label="ناوبری اصلی"><a href="?p=services"' . ($currentPage === 'services' ? ' aria-current="page"' : '') . '>خدمات</a><a href="?p=rules"' . ($currentPage === 'rules' ? ' aria-current="page"' : '') . '>قوانین</a><a href="?p=about"' . ($currentPage === 'about' ? ' aria-current="page"' : '') . '>درباره ما</a>';
    if ($u) {
        $headerNav .= '<details class="header-nav-dropdown"><summary>حساب کاربری</summary><div class="header-nav-menu"><a href="?p=dashboard">داشبورد</a>' . ($u['role'] === 'admin' ? '' : '<a href="?p=order">ثبت سفارش</a><a href="?p=orders">سفارش‌های من</a><a href="?p=transactions">تراکنش‌ها</a><a href="?p=tickets">پشتیبانی</a>') . '<a href="?p=charge">افزایش اعتبار</a><a href="?p=profile">پروفایل</a></div></details>';
        if ($u['role'] === 'admin') $headerNav .= '<details class="header-nav-dropdown"><summary>پنل مدیریت</summary><div class="header-nav-menu"><a href="?p=admin">پیشخوان مدیریت</a><a href="?p=admin-services">مدیریت خدمات</a><a href="?p=admin-categories">دسته‌بندی‌ها</a><a href="?p=admin-orders">مدیریت سفارش‌ها</a><a href="?p=admin-users">مدیریت کاربران و موجودی</a><a href="?p=admin-payments">پرداخت‌ها</a><a href="?p=admin-tickets">تیکت‌ها</a><a href="?p=admin-settings">تنظیمات سایت</a><a href="?p=admin-content">قوانین و سؤالات متداول</a><a href="?p=admin-site-profile">اطلاعات سایت و فوتر</a><a href="?p=admin-trust">نمادهای اعتماد</a><a href="?p=admin-sms">پیامک‌ها و IPPanel</a></div></details>';
    } else {
        $headerNav .= '<details class="header-nav-dropdown"><summary>حساب کاربری</summary><div class="header-nav-menu"><a href="?p=login">ورود</a><a href="?p=register">ثبت‌نام</a></div></details>';
    }
    $headerNav .= '</nav>';
    $assetVersion = static function (string $path): string {
        $file = __DIR__ . '/' . $path;
        return is_file($file) ? (string)filemtime($file) : '1';
    };
    $fontVersion = $assetVersion('assets/fonts/Vazirmatn[wght].woff2');
    $styleVersion = $assetVersion('assets/style.css');
    $scriptVersion = $assetVersion('assets/app.js');
    echo '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . e($title) . '</title><link rel="preload" href="assets/fonts/Vazirmatn[wght].woff2?v=' . e($fontVersion) . '" as="font" type="font/woff2" crossorigin><link rel="stylesheet" href="assets/style.css?v=' . e($styleVersion) . '"></head><body><header><a class="brand" href="./">' . e($title) . '</a>' . $headerNav . '<button class="mobile-menu-toggle" type="button" aria-controls="mobile-sidebar" aria-expanded="false" aria-label="باز کردن منو"><span></span><span></span><span></span></button><div class="header-account">' . ($u ? '<span class="header-wallet"><span class="header-wallet-icon" aria-hidden="true">▣</span><span class="header-wallet-label">موجودی</span><strong>' . money($u['balance']) . '</strong></span>' : '<div class="header-auth-actions"><a class="header-auth-login" href="?p=login">ورود</a><a class="header-auth-register" href="?p=register">ثبت‌نام</a></div>') . '</div></header><div class="app-shell"><aside class="sidebar" id="mobile-sidebar" aria-label="منوی اصلی">' . ($u ? '<div class="sidebar-user">' . e($u['name']) . '</div>' : '') . '<div class="sidebar-title">منوی اصلی</div>' . $links . '</aside><button class="sidebar-backdrop" type="button" aria-label="بستن منو" tabindex="-1"></button><main>' . ($msg !== '' && !in_array($currentPage, ['login', 'register', 'forgot-password'], true) ? $noticeHtml : '') . $body . '</main></div><footer><span>' . e(setting('site_copyright', 'تمامی حقوق محفوظ است · ' . app_name())) . '</span></footer><script src="assets/app.js?v=' . e($scriptVersion) . '" defer></script></body></html>';
}
function jalali_datetime($value): string
{
    $ts = is_numeric($value) ? (int)$value : strtotime((string)$value);
    if (!$ts) return (string)$value;
    $gy = (int)date('Y', $ts);
    $gm = (int)date('n', $ts);
    $gd = (int)date('j', $ts);
    $gdm = [31, ((($gy % 4 === 0) && ($gy % 100 !== 0)) || ($gy % 400 === 0)) ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
    $jyDay = 365 * ($gy - 1600) + intdiv($gy - 1600 + 3, 4) - intdiv($gy - 1600 + 99, 100) + intdiv($gy - 1600 + 399, 400);
    for ($i = 0; $i < $gm - 1; $i++) $jyDay += $gdm[$i];
    $jyDay += $gd - 1 - 79;
    $jNp = intdiv($jyDay, 12053);
    $jyDay %= 12053;
    $jy = 979 + 33 * $jNp + 4 * intdiv($jyDay, 1461);
    $jyDay %= 1461;
    if ($jyDay >= 366) {
        $jy += intdiv($jyDay - 1, 365);
        $jyDay = ($jyDay - 1) % 365;
    }
    $jdm = [31, 31, 31, 31, 31, 31, 30, 30, 30, 30, 30, 29];
    for ($jm = 0; $jm < 11 && $jyDay >= $jdm[$jm]; $jm++) $jyDay -= $jdm[$jm];
    $jm++;
    $jd = $jyDay + 1;
    $out = sprintf('%04d/%02d/%02d %02d:%02d', $jy, $jm, $jd, (int)date('H', $ts), (int)date('i', $ts));
    return strtr($out, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']);
}
function field(string $name, string $label, string $type = 'text', string $value = ''): string
{
    return '<label>' . e($label) . '<input name="' . e($name) . '" type="' . e($type) . '" value="' . e($value) . '" required></label>';
}
function payment_request(string $gateway, int $amount, int $paymentId): array
{
    global $config;
    $base = rtrim($config['app']['url'], '/');
    $cb = $base . '/payment-callback.php?id=' . $paymentId;
    if ($gateway === 'zibal') {
        $merchant = payment_gateway_merchant('zibal');
        if ($merchant === '') throw new RuntimeException('شناسه پذیرنده زیبال تنظیم نشده است.');
        $url = 'https://gateway.zibal.ir/v1/request';
        $payload = ['merchant' => $merchant, 'amount' => $amount * 10, 'callbackUrl' => $cb, 'orderId' => (string)$paymentId, 'description' => 'افزایش اعتبار'];
    } elseif ($gateway === 'zarinpal') {
        $merchant = payment_gateway_merchant('zarinpal');
        if ($merchant === '') throw new RuntimeException('شناسه پذیرنده زرین‌پال تنظیم نشده است.');
        $url = 'https://api.zarinpal.com/pg/v4/payment/request.json';
        $payload = ['merchant_id' => $merchant, 'amount' => $amount * 10, 'currency' => 'IRR', 'callback_url' => $cb, 'description' => 'افزایش اعتبار'];
    } else {
        throw new RuntimeException('درگاه نامعتبر است');
    }
    $res = http_json($url, $payload);
    $code = (int)($res['result'] ?? $res['data']['code'] ?? 0);
    if ($gateway === 'zibal' && $code === success_code('zibal')) {
        $trackId = (string)($res['trackId'] ?? '');
        if ($trackId === '' || !ctype_digit($trackId)) {
            throw new RuntimeException('شناسه پیگیری زیبال معتبر نیست.');
        }
        return ['url' => 'https://gateway.zibal.ir/start/' . $trackId, 'reference' => $trackId];
    }
    if ($gateway === 'zarinpal' && $code === 100) {
        $authority = (string)($res['data']['authority'] ?? '');
        if ($authority === '' || !preg_match('/^[A-Za-z0-9]+$/', $authority)) {
            throw new RuntimeException('شناسه پرداخت زرین‌پال معتبر نیست.');
        }
        return ['url' => 'https://www.zarinpal.com/pg/StartPay/' . $authority, 'reference' => $authority];
    }
    throw new RuntimeException('خطا در ایجاد تراکنش درگاه پرداخت.');
}
function success_code($g): int
{
    return $g === 'zibal' ? 100 : 100;
}
function http_json(string $url, array $data): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_POSTFIELDS => json_encode($data), CURLOPT_TIMEOUT => 20]);
    $raw = curl_exec($ch);
    if ($raw === false) throw new RuntimeException('ارتباط با درگاه برقرار نشد');
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $out = json_decode($raw, true);
    if ($status >= 400 || !is_array($out)) throw new RuntimeException('پاسخ نامعتبر از درگاه');
    return $out;
}
function normalize_phone(string $phone): string
{
    $phone = preg_replace('/\\D+/u', '', $phone);
    if (str_starts_with($phone, '0098')) $phone = '0' . substr($phone, 4);
    elseif (str_starts_with($phone, '98') && strlen($phone) >= 12) $phone = '0' . substr($phone, 2);
    return $phone;
}
function render(): void
{
    $p = $_GET['p'] ?? 'home';
    $u = user();
    if ($u && $u['role'] === 'admin' && in_array($p, ['orders', 'transactions', 'tickets', 'ticket'], true)) go('?p=admin-tickets');
    $body = '';
    if ($p === 'logout') {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            check_csrf();
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $cookie = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $cookie['path'], $cookie['domain'], $cookie['secure'], $cookie['httponly']);
            }
            session_destroy();
        }
        go('./');
    }
    if ($p === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();
        $identityPhone = normalize_phone(trim((string)($_POST['phone'] ?? '')));
        try {
            if (login_rate_limited($identityPhone)) {
                flash('تعداد تلاش‌های ورود بیش از حد مجاز است. ۱۵ دقیقه دیگر دوباره تلاش کنید.');
                go('?p=login');
            }
        } catch (Throwable $securityError) {
            error_log('Login rate limiter fallback; exception details suppressed.');
        }
        $q = db()->prepare('SELECT id,password,active FROM users WHERE phone=? LIMIT 1');
        $q->execute([$identityPhone]);
        $x = $q->fetch();
        $stored = $x ? (str_starts_with($x['password'], '$wp$') ? substr($x['password'], 3) : $x['password']) : '';
        if ($x && $x['active'] && password_verify($_POST['password'] ?? '', $stored)) {
            try {
                clear_login_failures($identityPhone);
            } catch (Throwable $securityError) {
                error_log('Could not clear login attempts; exception details suppressed.');
            }
            session_regenerate_id(true);
            $_SESSION['uid'] = $x['id'];
            go('?p=dashboard');
        }
        try {
            record_login_failure($identityPhone);
        } catch (Throwable $securityError) {
            error_log('Could not record login attempt; exception details suppressed.');
        }
        flash('اطلاعات ورود صحیح نیست.');
        go('?p=login');
    }
    if ($p === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();
        $name = trim($_POST['name'] ?? '');
        $phone = normalize_phone((string)($_POST['phone'] ?? ''));
        $pass = (string)($_POST['password'] ?? '');
        if ($name === '' || !preg_match('/^09\d{9}$/', $phone) || strlen($pass) < 10) {
            flash('نام یا شماره موبایل نامعتبر است و رمز عبور باید حداقل ۱۰ نویسه باشد.');
            go('?p=register');
        }
        $emailValue = null;
        $username = $phone;
        try {
            $q = db()->prepare('INSERT INTO users(name,email,username,password,phone) VALUES(?,?,?,?,?)');
            $q->execute([$name, $emailValue, $username, password_hash($pass, PASSWORD_DEFAULT), $phone]);
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)db()->lastInsertId();
            $newUserId = (int)$_SESSION['uid'];
            try {
                ippanel_phonebook_sync($newUserId, $name, $emailValue ?? '', $phone);
            } catch (Throwable $syncError) {
                sms_log($phone, 'phonebook_sync', 'failed', null, 'Provider request failed');
            }
            sms_notify_admin('register', ['name' => $name, 'phone' => $phone, 'user_id' => (string)$newUserId]);
            go('?p=dashboard');
        } catch (Throwable $e) {
            flash('این شماره موبایل قبلاً ثبت شده است.');
            go('?p=register');
        }
    }
    if ($p === 'forgot-password' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();
        $step = (string)($_POST['step'] ?? 'send');
        $phone = normalize_phone((string)($_POST['phone'] ?? ($_SESSION['reset_phone'] ?? '')));
        if ($step === 'send') {
            if (!preg_match('/^09\d{9}$/', $phone)) {
                flash('شماره موبایل معتبر وارد کنید.');
                go('?p=forgot-password');
            }
            if (setting('ippanel_enabled') !== '1') {
                flash('ارسال پیامک فعال نیست؛ ابتدا IPPanel را در تنظیمات مدیر فعال کنید.');
                go('?p=forgot-password');
            }
            try {
                if (otp_request_rate_limited($phone)) {
                    flash('تعداد درخواست کد بازیابی از این اتصال بیش از حد مجاز است. یک ساعت دیگر دوباره تلاش کنید.');
                    go('?p=forgot-password');
                }
            } catch (Throwable $securityError) {
                error_log('OTP rate limiter unavailable; exception details suppressed.');
                http_response_code(503);
                exit('ارسال کد موقتاً در دسترس نیست. لطفاً بعداً دوباره تلاش کنید.');
            }
            $q = db()->prepare('SELECT id FROM users WHERE phone=? AND active=1 LIMIT 1');
            $q->execute([$phone]);
            $account = $q->fetchColumn();
            if (!$account) {
                unset($_SESSION['reset_phone'], $_SESSION['reset_user_id'], $_SESSION['reset_otp_id'], $_SESSION['reset_verified_until']);
                flash('هیچ حساب کاربری فعالی با این شماره موبایل پیدا نشد.');
                go('?p=forgot-password');
            }
            $_SESSION['reset_phone'] = $phone;
            $rate = db()->prepare('SELECT COUNT(*) FROM password_reset_otps WHERE phone=? AND created_at>DATE_SUB(NOW(),INTERVAL 1 HOUR)');
            $rate->execute([$phone]);
            $count = (int)$rate->fetchColumn();
            $last = db()->prepare('SELECT created_at FROM password_reset_otps WHERE phone=? ORDER BY id DESC LIMIT 1');
            $last->execute([$phone]);
            $lastAt = $last->fetchColumn();
            if ($count >= 5 || ($lastAt && strtotime($lastAt) > time() - 60)) {
                flash('برای ارسال دوباره کد کمی صبر کنید.');
                go('?p=forgot-password');
            }
            $code = (string)random_int(100000, 999999);
            $q = db()->prepare('INSERT INTO password_reset_otps(user_id,phone,code_hash,expires_at) VALUES(?,?,?,DATE_ADD(NOW(),INTERVAL 5 MINUTE))');
            $q->execute([(int)$account, $phone, password_hash($code, PASSWORD_DEFAULT)]);
            $otpId = (int)db()->lastInsertId();
            try {
                $pattern = trim(setting('sms_pattern_verification'));
                if ($pattern !== '') {
                    ippanel_send_pattern('+98' . substr($phone, 1), $pattern, ['verification-code' => $code]);
                } else {
                    ippanel_send($phone, 'کد بازیابی رمز عبور ' . app_name() . ': ' . $code . "\n" . 'این کد تا ۵ دقیقه معتبر است.');
                }
            } catch (Throwable $e) {
                db()->prepare('UPDATE password_reset_otps SET consumed_at=NOW() WHERE id=?')->execute([$otpId]);
                flash('ارسال پیامک انجام نشد. تنظیمات IPPanel را بررسی کنید.');
                go('?p=forgot-password');
            }
            flash('اگر شماره متعلق به حساب فعالی باشد، کد بازیابی ارسال می‌شود.', 'info');
            go('?p=forgot-password&step=verify');
        }
        if ($step === 'verify') {
            $code = preg_replace('/\D+/', '', (string)($_POST['code'] ?? ''));
            $q = db()->prepare('SELECT id,user_id,code_hash,attempts FROM password_reset_otps WHERE phone=? AND consumed_at IS NULL AND expires_at>NOW() ORDER BY id DESC LIMIT 1');
            $q->execute([$phone]);
            $otp = $q->fetch();
            if (!$otp || (int)$otp['attempts'] >= 5 || !password_verify($code, $otp['code_hash'])) {
                if ($otp) db()->prepare('UPDATE password_reset_otps SET attempts=attempts+1 WHERE id=?')->execute([$otp['id']]);
                flash('کد تأیید نادرست یا منقضی شده است.');
                go('?p=forgot-password&step=verify');
            }
            $_SESSION['reset_user_id'] = (int)$otp['user_id'];
            $_SESSION['reset_otp_id'] = (int)$otp['id'];
            $_SESSION['reset_verified_until'] = time() + 600;
            flash('شماره تأیید شد؛ رمز جدید را ثبت کنید.', 'success');
            go('?p=forgot-password&step=new');
        }
        if ($step === 'new') {
            if (empty($_SESSION['reset_user_id']) || empty($_SESSION['reset_verified_until']) || time() > (int)$_SESSION['reset_verified_until']) {
                unset($_SESSION['reset_user_id'], $_SESSION['reset_otp_id'], $_SESSION['reset_verified_until']);
                flash('فرایند تأیید منقضی شده است؛ دوباره شروع کنید.');
                go('?p=forgot-password');
            }
            $pass = (string)($_POST['password'] ?? '');
            $confirm = (string)($_POST['password_confirm'] ?? '');
            if (strlen($pass) < 10 || $pass !== $confirm) {
                flash('رمزها باید یکسان و حداقل ۱۰ نویسه باشند.');
                go('?p=forgot-password&step=new');
            }
            db()->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($pass, PASSWORD_DEFAULT), (int)$_SESSION['reset_user_id']]);
            db()->prepare('UPDATE password_reset_otps SET consumed_at=NOW() WHERE id=?')->execute([(int)$_SESSION['reset_otp_id']]);
            unset($_SESSION['reset_user_id'], $_SESSION['reset_otp_id'], $_SESSION['reset_verified_until'], $_SESSION['reset_phone']);
            session_regenerate_id(true);
            flash('رمز عبور با موفقیت تغییر کرد؛ وارد حساب شوید.', 'success');
            go('?p=login');
        }
    }
    if ($p === 'login' || $p === 'register') {
        $active = $p;
        $body = '<section class="panel narrow auth-panel"><h1>حساب کاربری</h1><div class="auth-tabs" role="tablist"><a class="auth-tab ' . ($active === 'login' ? 'active' : '') . '" href="?p=login">ورود</a><a class="auth-tab ' . ($active === 'register' ? 'active' : '') . '" href="?p=register">ساخت حساب</a></div>' . ($active === 'login' ? '<form method="post" class="auth-form"><input type="hidden" name="_csrf" value="' . csrf() . '"><label>شماره موبایل<input name="phone" type="tel" dir="ltr" inputmode="tel" autocomplete="tel" placeholder="09xxxxxxxxx" required></label><label>رمز عبور<input name="password" type="password" autocomplete="current-password" required></label><button class="auth-submit">ورود به حساب</button><a class="auth-forgot" href="?p=forgot-password">فراموشی رمز عبور؟</a></form>' : '<form method="post" class="auth-form"><input type="hidden" name="_csrf" value="' . csrf() . '">' . field('name', 'نام نمایشی') . field('phone', 'شماره موبایل', 'tel') . '<label>رمز عبور (حداقل ۱۰ نویسه)<input name="password" type="password" minlength="10" autocomplete="new-password" required></label><button class="auth-submit">ساخت حساب کاربری</button></form>') . '</section>';
    } elseif ($p === 'forgot-password') {
        if (($_GET['step'] ?? '') === 'change') {
            unset($_SESSION['reset_phone'], $_SESSION['reset_user_id'], $_SESSION['reset_otp_id'], $_SESSION['reset_verified_until']);
        }
        $step = (string)($_GET['step'] ?? 'send');
        if (!in_array($step, ['send', 'verify', 'new'], true)) $step = 'send';
        $phoneRaw = (string)($_SESSION['reset_phone'] ?? '');
        $phone = e($phoneRaw);
        $otpExpiry = 0;
        $resendAt = 0;
        if ($step === 'verify' && $phoneRaw !== '') {
            $timerQuery = db()->prepare('SELECT expires_at,created_at FROM password_reset_otps WHERE phone=? AND consumed_at IS NULL ORDER BY id DESC LIMIT 1');
            $timerQuery->execute([$phoneRaw]);
            $timerRow = $timerQuery->fetch();
            if ($timerRow) {
                $otpExpiry = strtotime((string)$timerRow['expires_at']) ?: 0;
                $resendAt = (strtotime((string)$timerRow['created_at']) ?: 0) + 60;
            }
        }
        $body = '<section class="panel narrow auth-panel"><h1>بازیابی رمز عبور</h1><div class="auth-steps"><span class="' . ($step === 'send' ? 'active' : '') . '">۱. شماره موبایل</span><span class="' . ($step === 'verify' ? 'active' : '') . '">۲. تأیید پیامک</span><span class="' . ($step === 'new' ? 'active' : '') . '">۳. رمز جدید</span></div>' . ($step === 'send' ? '<form method="post" class="auth-form"><input type="hidden" name="_csrf" value="' . csrf() . '"><input type="hidden" name="step" value="send"><label>شماره موبایل ثبت‌شده<input name="phone" type="tel" inputmode="tel" placeholder="0912..." required></label><button class="auth-submit">ارسال کد تأیید</button></form>' : ($step === 'verify' ? '<form method="post" class="auth-form"><input type="hidden" name="_csrf" value="' . csrf() . '"><input type="hidden" name="step" value="verify"><input type="hidden" name="phone" value="' . $phone . '"><label>کد ارسال‌شده به ' . $phone . '<input name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9۰-۹٠-٩]{6}" required></label><p class="muted otp-countdown" data-otp-expiry="' . $otpExpiry . '">اعتبار کد: <strong data-otp-validity>در حال بررسی...</strong></p><button class="auth-submit">تأیید شماره</button></form><form method="post" class="auth-form otp-resend-form"><input type="hidden" name="_csrf" value="' . csrf() . '"><input type="hidden" name="step" value="send"><input type="hidden" name="phone" value="' . $phone . '"><button type="submit" class="button secondary" data-otp-resend data-resend-at="' . $resendAt . '" disabled>ارسال مجدد کد</button><a class="auth-forgot" href="?p=forgot-password&amp;step=change">تغییر شماره موبایل</a></form>' : '<form method="post" class="auth-form"><input type="hidden" name="_csrf" value="' . csrf() . '"><input type="hidden" name="step" value="new"><label>رمز عبور جدید<input name="password" type="password" minlength="10" autocomplete="new-password" required></label><label>تکرار رمز عبور<input name="password_confirm" type="password" minlength="10" autocomplete="new-password" required></label><button class="auth-submit">ثبت رمز جدید</button></form>')) . '<a class="auth-forgot" href="?p=login">بازگشت به ورود</a></section>';
    } elseif ($p === 'service') {
        $serviceId = (int)($_GET['id'] ?? 0);
        $serviceQuery = db()->prepare('SELECT s.id,s.name,s.description,s.price,s.min,s.max,s.active,c.name category FROM services s LEFT JOIN categories c ON c.id=s.category_id WHERE s.id=?' . (($u && ($u['role'] ?? '') === 'admin') ? '' : ' AND s.active=1') . ' LIMIT 1');
        $serviceQuery->execute([$serviceId]);
        $service = $serviceQuery->fetch();
        if (!$service) {
            http_response_code(404);
            $body = '<section class="panel narrow"><h1>خدمت پیدا نشد</h1><p>این خدمت در دسترس نیست یا حذف شده است.</p><a class="button" href="?p=services">بازگشت به خدمات</a></section>';
        } else {
            $description = trim((string)($service['description'] ?? ''));
            $body = '<section class="service-detail-page"><a class="service-back-link" href="?p=services">بازگشت به فهرست خدمات</a><div class="service-detail-card"><div class="service-detail-heading"><small>' . e($service['category'] ?? 'خدمات') . '</small><h1>' . e($service['name']) . '</h1></div><div class="service-detail-description">' . ($description !== '' ? nl2br(e($description)) : '<p>توضیحاتی برای این خدمت ثبت نشده است.</p>') . '</div><div class="service-detail-meta"><div><small>قیمت هر ۱۰۰۰</small><strong>' . money($service['price']) . '</strong></div><div><small>حداقل تعداد</small><strong>' . number_format((int)$service['min']) . '</strong></div><div><small>حداکثر تعداد</small><strong>' . number_format((int)$service['max']) . '</strong></div></div><div class="service-detail-actions">' . ((int)$service['active'] === 1 ? '<a class="button" href="?p=order&service=' . (int)$service['id'] . '">ثبت سفارش</a>' : '<span class="muted">این خدمت در حال حاضر غیرفعال است.</span>') . '<a class="button secondary" href="?p=services">سایر خدمات</a></div></div></section>';
        }
    } elseif ($p === 'services') {
        $cats = db()->query('SELECT id,name FROM categories WHERE active=1 ORDER BY sort,id')->fetchAll();
        $selectedCat = (int)($_GET['category'] ?? 0);
        if ($selectedCat > 0) {
            $q = db()->prepare('SELECT s.id,s.name,s.description,s.price,s.min,s.max,c.name category FROM services s LEFT JOIN categories c ON c.id=s.category_id WHERE s.active=1 AND s.category_id=? ORDER BY c.sort,s.sort,s.id');
            $q->execute([$selectedCat]);
            $rows = $q->fetchAll();
        } else {
            $rows = db()->query('SELECT s.id,s.name,s.description,s.price,s.min,s.max,c.name category FROM services s LEFT JOIN categories c ON c.id=s.category_id WHERE s.active=1 ORDER BY c.sort,s.sort,s.id')->fetchAll();
        }
        $catLinks = '<div class="service-categories"><a class="category-chip ' . ($selectedCat === 0 ? 'active' : '') . '" href="?p=services">همه خدمات</a>' . implode('', array_map(fn($c) => '<a class="category-chip ' . ($selectedCat === (int)$c['id'] ? 'active' : '') . '" href="?p=services&category=' . (int)$c['id'] . '">' . e($c['name']) . '</a>', $cats)) . '</div>';
        $body = '<h1>خدمات</h1><label class="services-search-label">جستجوی خدمات<input type="search" id="services-search" placeholder="نام خدمت را بنویسید..." autocomplete="off"></label>' . $catLinks . '<div class="service-list">' . implode('', array_map(fn($r) => '<article class="service-row" data-service-search="' . e(($r['name'] ?? '') . ' ' . ($r['description'] ?? '') . ' ' . ($r['category'] ?? '')) . '"><div class="service-main"><small>' . e($r['category'] ?? 'خدمات') . '</small><h3>' . e($r['name']) . '</h3><details class="service-details"><summary class="button secondary">مشاهده توضیحات</summary><div class="service-description">' . (trim((string)($r['description'] ?? '')) !== '' ? nl2br(e($r['description'])) : 'توضیحاتی برای این خدمت ثبت نشده است.') . '</div></details></div><div class="service-info"><div class="service-price"><b>' . money($r['price']) . '</b><small>برای هر ۱۰۰۰</small></div><div class="service-limits"><span>حداقل: ' . (int)$r['min'] . '</span><span>حداکثر: ' . (int)$r['max'] . '</span></div><a class="service-preview-icon" href="?p=service&id=' . (int)$r['id'] . '" target="_blank" rel="noopener" title="مشاهده صفحه خدمت" aria-label="مشاهده صفحه خدمت"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></a><a class="button" href="?p=order&service=' . (int)$r['id'] . '">ثبت سفارش</a></div></article>', $rows)) . '</div>';
    } elseif ($p === 'order') {
        $u = need_login();
        $cats = db()->query('SELECT id,name FROM categories WHERE active=1 ORDER BY sort,id')->fetchAll();
        $services = db()->query('SELECT id,category_id,name,description,price,min,max FROM services WHERE active=1 ORDER BY name')->fetchAll();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            check_csrf();
            $sid = (int)($_POST['service_id'] ?? 0);
            $qty = (int)($_POST['quantity'] ?? 0);
            $link = trim($_POST['link'] ?? '');
            $s = db()->prepare('SELECT * FROM services WHERE id=? AND active=1');
            $s->execute([$sid]);
            $sv = $s->fetch();
            if (!$sv || $qty < (int)$sv['min'] || $qty > (int)$sv['max'] || !filter_var($link, FILTER_VALIDATE_URL) || strlen($link) > 2000) {
                flash('اطلاعات سفارش معتبر نیست یا تعداد خارج از محدوده مجاز است.');
                go('?p=order&service=' . $sid);
            }
            $cost = (int)ceil($qty * (float)$sv['price'] / 1000);
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $q = $pdo->prepare('SELECT balance FROM users WHERE id=? FOR UPDATE');
                $q->execute([$u['id']]);
                $bal = (float)$q->fetchColumn();
                if ($bal < $cost) throw new RuntimeException('INSUFFICIENT_WALLET_BALANCE');
                $pdo->prepare('UPDATE users SET balance=balance-? WHERE id=?')->execute([$cost, $u['id']]);
                $pdo->prepare("INSERT INTO orders(user_id,service_id,link,quantity,amount,status) VALUES(?,?,?,?,?,'pending')")->execute([$u['id'], $sid, $link, $qty, $cost]);
                $oid = $pdo->lastInsertId();
                $pdo->prepare("INSERT INTO wallet_transactions(user_id,amount,type,reference,note) VALUES(?,?,'debit',?,'ثبت سفارش')")->execute([$u['id'], -$cost, $oid]);
                $pdo->commit();
                sms_notify_admin('order', ['name' => (string)$u['name'], 'phone' => (string)($u['phone'] ?? ''), 'user_id' => (string)$u['id'], 'order_id' => (string)$oid, 'service' => (string)$sv['name'], 'quantity' => (string)$qty, 'amount' => (string)$cost, 'link' => $link]);
                flash('سفارش با موفقیت ثبت شد.', 'success');
                go('?p=orders');
            } catch (Throwable $e) {
                $pdo->rollBack();
                if ($e->getMessage() === 'INSUFFICIENT_WALLET_BALANCE') {
                    flash('موجودی کیف پول برای ثبت این سفارش کافی نیست. مبلغ سفارش به‌صورت موقت در فرم افزایش اعتبار قرار داده شده است.');
                    go('?p=charge&amount=' . $cost . '&order_service=' . $sid);
                }
                error_log('Order submission failed; exception details suppressed.');
                flash('ثبت سفارش انجام نشد. اطلاعات سفارش یا وضعیت سامانه را بررسی کنید.');
                go('?p=order&service=' . $sid);
            }
        }
        $catOpts = '<option value="0">همه دسته‌بندی‌ها</option>';
        foreach ($cats as $cat) $catOpts .= '<option value="' . (int)$cat['id'] . '">' . e($cat['name']) . '</option>';
        $opts = '<option value="">انتخاب خدمت</option>';
        foreach ($services as $sv) {
            $opts .= '<option value="' . (int)$sv['id'] . '" data-category="' . (int)$sv['category_id'] . '" data-name="' . e($sv['name']) . '" data-description="' . e($sv['description'] ?? '') . '" data-price="' . (float)$sv['price'] . '" data-min="' . (int)$sv['min'] . '" data-max="' . (int)$sv['max'] . '" ' . ((int)($_GET['service'] ?? 0) === (int)$sv['id'] ? 'selected' : '') . '>' . e($sv['name']) . '</option>';
        }
        $body = '<section class="panel order-panel"><h1>ثبت سفارش</h1><div class="order-layout"><section class="order-entry"><h2>اطلاعات سفارش</h2><form method="post" id="order-form"><input type="hidden" name="_csrf" value="' . csrf() . '"><div class="order-service-picker"><label for="order-search">جستجوی خدمت</label><input type="search" id="order-search" placeholder="نام خدمت را جستجو کنید..." autocomplete="off" aria-controls="order-service-results" aria-expanded="false"><div id="order-service-results" class="service-search-results" role="listbox" hidden></div></div><label>دسته‌بندی خدمت<select id="order-category">' . $catOpts . '</select></label><label class="order-native-select">انتخاب خدمت<select name="service_id" id="order-service" required>' . $opts . '</select></label>' . field('link', 'لینک هدف', 'url') . '<label>تعداد<input type="number" name="quantity" id="order-quantity" min="1" step="1" required></label><div class="order-total">مبلغ قابل پرداخت: <strong id="order-total">۰ تومان</strong></div><button type="submit">ثبت سفارش</button></form></section><section class="service-summary order-details"><h2>جزئیات خدمت</h2><h3 id="order-service-name">یک خدمت انتخاب کنید</h3><p id="order-service-description">توضیحات و محدودیت‌های خدمت انتخاب‌شده اینجا نمایش داده می‌شود.</p><div class="service-meta"><span>قیمت هر ۱۰۰۰: <b id="order-unit-price">-</b></span><span>حداقل تعداد: <b id="order-min">-</b></span><span>حداکثر تعداد: <b id="order-max">-</b></span></div></section></div></section>';
    } elseif ($p === 'dashboard') {
        $u = need_login();
        $body = '<section class="hero"><h1>سلام ' . e($u['name']) . '</h1><p>موجودی کیف پول شما</p><strong class="balance">' . money($u['balance']) . '</strong><div class="actions"><a class="button" href="?p=charge">افزایش اعتبار</a><a class="button secondary" href="?p=order">ثبت سفارش</a></div></section><div class="cards"><a class="panel" href="?p=orders">سفارش‌های من</a><a class="panel" href="?p=transactions">تراکنش‌ها</a><a class="panel" href="?p=tickets">پشتیبانی</a></div>';
    } elseif ($p === 'charge') {
        $u = need_login();
        $minCharge = max(1, (int)setting('wallet_min_charge', '10000'));
        $maxCharge = max($minCharge, (int)setting('wallet_max_charge', '500000000'));
        $availableGateways = active_payment_gateways();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            check_csrf();
            $amount = (int)preg_replace('/[^0-9]/', '', (string)($_POST['amount'] ?? ''));
            $gateway = (string)($_POST['gateway'] ?? '');
            if (!in_array($gateway, $availableGateways, true)) {
                flash('درگاه انتخاب‌شده فعال یا پیکربندی نشده است.');
                go('?p=charge');
            }
            if ($amount < $minCharge || $amount > $maxCharge) {
                flash('مبلغ شارژ باید بین ' . number_format($minCharge) . ' تا ' . number_format($maxCharge) . ' تومان باشد.');
                go('?p=charge');
            }
            $s = db()->prepare("INSERT INTO payments(user_id,amount,gateway,status) VALUES(?,?,?,'initiated')");
            $s->execute([$u['id'], $amount, $gateway]);
            $id = (int)db()->lastInsertId();
            $_SESSION['pending_payment_id'] = $id;
            try {
                $r = payment_request($gateway, $amount, $id);
                $saved = db()->prepare("UPDATE payments SET reference=? WHERE id=? AND status='initiated'");
                $saved->execute([$r['reference'], $id]);
                if ($saved->rowCount() !== 1) {
                    throw new RuntimeException('ذخیره شناسه پرداخت انجام نشد.');
                }
                go($r['url']);
            } catch (Throwable $e) {
                db()->prepare("UPDATE payments SET status='failed' WHERE id=?")->execute([$id]);
                flash('خطا در درگاه پرداخت.');
                go('?p=charge');
            }
        }
        $gatewayOptions = implode('', array_map(static fn(string $gateway): string => '<option value="' . e($gateway) . '">' . ($gateway === 'zibal' ? 'زیبال' : 'زرین‌پال') . '</option>', $availableGateways));
        $gatewayForm = $availableGateways ? '<form method="post"><input type="hidden" name="_csrf" value="' . csrf() . '"><label>مبلغ به تومان<input type="text" name="amount" inputmode="numeric" autocomplete="off" data-money-input required value="' . e((string)($_GET['amount'] ?? '')) . '" placeholder="مثلاً ۱,۰۰۰,۰۰۰"></label><label>درگاه<select name="gateway" required>' . $gatewayOptions . '</select></label><button>رفتن به درگاه</button></form>' : '<p class="notice-error">در حال حاضر هیچ درگاه پرداخت فعالی در دسترس نیست. لطفاً با پشتیبانی تماس بگیرید.</p>';
        $body = '<section class="panel narrow"><h1>افزایش اعتبار</h1><p class="muted">حداقل شارژ: ' . money($minCharge) . ' · حداکثر شارژ: ' . money($maxCharge) . '</p>' . $gatewayForm . '</section>';
    } elseif ($p === 'orders') {
        $u = need_login();
        $s = db()->prepare('SELECT o.*,s.name service FROM orders o LEFT JOIN services s ON s.id=o.service_id WHERE o.user_id=? ORDER BY o.id DESC');
        $s->execute([$u['id']]);
        $body = '<section class="panel"><h1>سفارش‌های من</h1>' . table($s->fetchAll(), ['id' => 'شناسه', 'service' => 'خدمت', 'quantity' => 'تعداد', 'amount' => 'مبلغ', 'status' => 'وضعیت', 'created_at' => 'تاریخ']) . '</section>';
    } elseif ($p === 'transactions') {
        $u = need_login();
        $s = db()->prepare('SELECT * FROM wallet_transactions WHERE user_id=? ORDER BY id DESC');
        $s->execute([$u['id']]);
        $body = '<section class="panel"><h1>تراکنش‌ها</h1>' . table($s->fetchAll(), ['type' => 'نوع', 'amount' => 'مبلغ', 'note' => 'توضیحات', 'created_at' => 'تاریخ']) . '</section>';
    } elseif ($p === 'tickets') {
        $u = need_login();
        if ($u['role'] === 'admin') go('?p=admin-tickets');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            check_csrf();
            $title = trim($_POST['title'] ?? '');
            $msg = trim($_POST['message'] ?? '');
            if ($title && $msg && mb_strlen($msg) < 5000) {
                $pdo = db();
                $pdo->prepare("INSERT INTO tickets(user_id,title,status) VALUES(?,?,'waiting')")->execute([$u['id'], $title]);
                $tid = $pdo->lastInsertId();
                $pdo->prepare('INSERT INTO ticket_messages(ticket_id,user_id,message) VALUES(?,?,?)')->execute([$tid, $u['id'], $msg]);
                sms_notify_admin('ticket', ['name' => (string)$u['name'], 'phone' => (string)($u['phone'] ?? ''), 'user_id' => (string)$u['id'], 'ticket_id' => (string)$tid, 'title' => $title, 'message' => mb_substr($msg, 0, 180)]);
                flash('تیکت ثبت شد.', 'success');
            }
            go('?p=tickets');
        }
        $s = db()->prepare('SELECT * FROM tickets WHERE user_id=? ORDER BY id DESC');
        $s->execute([$u['id']]);
        $body = '<section class="panel"><h1>پشتیبانی</h1><form method="post" class="inlineform"><input type="hidden" name="_csrf" value="' . csrf() . '">' . field('title', 'موضوع') . '<label>متن پیام<textarea name="message" required maxlength="5000"></textarea></label><button>ارسال تیکت</button></form>' . '<div class="tablewrap"><table><tr><th>شناسه</th><th>موضوع</th><th>وضعیت</th><th>تاریخ شمسی</th><th>جزئیات</th></tr>' . implode('', array_map(fn($r) => '<tr><td>' . (int)$r['id'] . '</td><td>' . e($r['title']) . '</td><td>' . e($r['status']) . '</td><td>' . e(jalali_datetime($r['created_at'])) . '</td><td><a href="?p=ticket&id=' . (int)$r['id'] . '">مشاهده و ادامه</a></td></tr>', $s->fetchAll())) . '</table></div>' . '</section>';
    } elseif ($p === 'ticket') {
        $u = need_login();
        $tid = (int)($_GET['id'] ?? 0);
        $q = db()->prepare('SELECT * FROM tickets WHERE id=? AND user_id=?');
        $q->execute([$tid, $u['id']]);
        $t = $q->fetch();
        if (!$t) exit('تیکت پیدا نشد');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            check_csrf();
            $msg = trim($_POST['message'] ?? '');
            if ($msg !== '') {
                db()->prepare('INSERT INTO ticket_messages(ticket_id,user_id,message) VALUES(?,?,?)')->execute([$tid, $u['id'], $msg]);
                db()->prepare("UPDATE tickets SET status='waiting' WHERE id=?")->execute([$tid]);
            }
            go('?p=ticket&id=' . $tid);
        }
        $m = db()->prepare('SELECT tm.*,u.name FROM ticket_messages tm JOIN users u ON u.id=tm.user_id WHERE ticket_id=? ORDER BY tm.id');
        $m->execute([$tid]);
        $body = '<section class="panel"><h1>' . e($t['title']) . '</h1>' . implode('', array_map(fn($x) => '<article class="panel"><small>' . e($x['name']) . ' · ' . e(jalali_datetime($x['created_at'])) . '</small><p>' . nl2br(e($x['message'])) . '</p></article>', $m->fetchAll())) . '<form method="post"><input type="hidden" name="_csrf" value="' . csrf() . '"><label>پیام جدید<textarea name="message" required maxlength="5000"></textarea></label><button>ارسال پیام</button></form></section>';
    } elseif ($p === 'profile') {
        $u = need_login();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            check_csrf();
            $action = (string)($_POST['action'] ?? '');
            if ($action === 'phone_send') {
                if ($u['role'] === 'admin') {
                    flash('مدیر نیازی به تأیید پیامکی ندارد؛ شماره را در فرم ویرایش مدیران تغییر دهید.');
                    go('?p=profile');
                }
                $phone = normalize_phone((string)($_POST['phone'] ?? ''));
                if (!preg_match('/^09\\d{9}$/', $phone)) {
                    flash('شماره موبایل معتبر وارد کنید.');
                    go('?p=profile');
                }
                if ($phone === $u['phone']) {
                    flash('این شماره از قبل روی حساب شما ثبت شده است.');
                    go('?p=profile');
                }
                $q = db()->prepare('SELECT id FROM users WHERE phone=? AND id<>? LIMIT 1');
                $q->execute([$phone, $u['id']]);
                if ($q->fetchColumn()) {
                    flash('این شماره قبلاً برای حساب دیگری ثبت شده است.');
                    go('?p=profile');
                }
                if (setting('ippanel_enabled') !== '1') {
                    flash('ارسال پیامک فعال نیست؛ ابتدا IPPanel را در تنظیمات فعال کنید.');
                    go('?p=profile');
                }
                $rate = db()->prepare('SELECT COUNT(*) FROM phone_change_otps WHERE user_id=? AND created_at>DATE_SUB(NOW(),INTERVAL 1 HOUR)');
                $rate->execute([$u['id']]);
                $last = db()->prepare('SELECT created_at FROM phone_change_otps WHERE user_id=? ORDER BY id DESC LIMIT 1');
                $last->execute([$u['id']]);
                $lastAt = $last->fetchColumn();
                if ((int)$rate->fetchColumn() >= 5 || ($lastAt && strtotime($lastAt) > time() - 60)) {
                    flash('برای ارسال دوباره کد باید کمی صبر کنید.');
                    go('?p=profile');
                }
                $code = (string)random_int(100000, 999999);
                $q = db()->prepare('INSERT INTO phone_change_otps(user_id,phone,code_hash,expires_at) VALUES(?,?,?,DATE_ADD(NOW(),INTERVAL 5 MINUTE))');
                $q->execute([$u['id'], $phone, password_hash($code, PASSWORD_DEFAULT)]);
                $otpId = (int)db()->lastInsertId();
                try {
                    $pattern = trim(setting('sms_pattern_verification'));
                    if ($pattern !== '') ippanel_send_pattern('+98' . substr($phone, 1), $pattern, ['verification-code' => $code]);
                    else ippanel_send($phone, 'کد تأیید شماره موبایل: ' . $code . "\\n" . 'این کد تا ۵ دقیقه معتبر است.');
                    $_SESSION['phone_change_otp_id'] = $otpId;
                    $_SESSION['phone_change_phone'] = $phone;
                    flash('کد تأیید به شماره جدید ارسال شد.', 'info');
                } catch (Throwable $e) {
                    db()->prepare('UPDATE phone_change_otps SET consumed_at=NOW() WHERE id=?')->execute([$otpId]);
                    flash('ارسال پیامک ناموفق بود. تنظیمات IPPanel را بررسی کنید.');
                }
                go('?p=profile');
            }
            if ($action === 'phone_verify') {
                if ($u['role'] === 'admin') {
                    flash('مدیر می‌تواند شماره را بدون تأیید پیامکی تغییر دهد.');
                    go('?p=profile');
                }
                $otpId = (int)($_SESSION['phone_change_otp_id'] ?? 0);
                $phone = (string)($_SESSION['phone_change_phone'] ?? '');
                $code = preg_replace('/\\D+/', '', (string)($_POST['code'] ?? ''));
                $q = db()->prepare('SELECT id,phone,code_hash,attempts FROM phone_change_otps WHERE id=? AND user_id=? AND consumed_at IS NULL AND expires_at>NOW() LIMIT 1');
                $q->execute([$otpId, $u['id']]);
                $otp = $q->fetch();
                if (!$otp || $phone === '' || $otp['phone'] !== $phone || (int)$otp['attempts'] >= 5 || !password_verify($code, (string)$otp['code_hash'])) {
                    if ($otp) db()->prepare('UPDATE phone_change_otps SET attempts=attempts+1 WHERE id=?')->execute([$otp['id']]);
                    flash('کد تأیید نادرست یا منقضی شده است.');
                    go('?p=profile');
                }
                $q = db()->prepare('SELECT id FROM users WHERE phone=? AND id<>? LIMIT 1');
                $q->execute([$phone, $u['id']]);
                if ($q->fetchColumn()) {
                    flash('این شماره اکنون برای حساب دیگری ثبت شده است.');
                    go('?p=profile');
                }
                db()->beginTransaction();
                try {
                    db()->prepare('UPDATE users SET phone=? WHERE id=?')->execute([$phone, $u['id']]);
                    db()->prepare('UPDATE phone_change_otps SET consumed_at=NOW() WHERE id=?')->execute([$otp['id']]);
                    db()->commit();
                    unset($_SESSION['phone_change_otp_id'], $_SESSION['phone_change_phone']);
                    try {
                        ippanel_phonebook_sync((int)$u['id'], $u['name'], $u['email'], $phone);
                    } catch (Throwable $syncError) {
                    }
                    flash('شماره موبایل با موفقیت تأیید و به‌روزرسانی شد.', 'success');
                } catch (Throwable $e) {
                    db()->rollBack();
                    flash('ذخیره شماره انجام نشد؛ ممکن است شماره قبلاً ثبت شده باشد.');
                }
                go('?p=profile');
            }
            $name = trim($_POST['name'] ?? '');
            if ($name !== '') db()->prepare('UPDATE users SET name=? WHERE id=?')->execute([$name, $u['id']]);
            $pass = $_POST['password'] ?? '';
            if ($pass !== '') {
                if (strlen($pass) < 10) {
                    flash('رمز عبور باید حداقل ۱۰ نویسه باشد.');
                    go('?p=profile');
                }
                db()->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($pass, PASSWORD_DEFAULT), $u['id']]);
            }
            if ($u['role'] === 'admin' && array_key_exists('phone', $_POST)) {
                $phone = normalize_phone((string)$_POST['phone']);
                if (!preg_match('/^09\\d{9}$/', $phone)) {
                    flash('شماره موبایل معتبر وارد کنید.');
                    go('?p=profile');
                }
                $q = db()->prepare('SELECT id FROM users WHERE phone=? AND id<>? LIMIT 1');
                $q->execute([$phone, $u['id']]);
                if ($q->fetchColumn()) {
                    flash('این شماره قبلاً برای حساب دیگری ثبت شده است.');
                    go('?p=profile');
                }
                db()->prepare('UPDATE users SET phone=? WHERE id=?')->execute([$phone, $u['id']]);
                try {
                    ippanel_phonebook_sync((int)$u['id'], $u['name'], $u['email'], $phone);
                } catch (Throwable $syncError) {
                }
            }
            flash('پروفایل ذخیره شد.', 'success');
            go('?p=profile');
        }
        $phoneForm = $u['role'] === 'admin' ? '<form method="post"><input type="hidden" name="_csrf" value="' . csrf() . '"><label>شماره موبایل مدیر (بدون تأیید پیامکی)<input name="phone" type="tel" dir="ltr" value="' . e($u['phone'] ?? '') . '" required></label><button>ذخیره شماره مدیر</button></form>' : '<form method="post"><input type="hidden" name="_csrf" value="' . csrf() . '"><input type="hidden" name="action" value="phone_send"><label>شماره موبایل فعلی<input type="tel" dir="ltr" value="' . e($u['phone'] ?? '') . '" readonly></label><label>شماره موبایل جدید<input name="phone" type="tel" dir="ltr" placeholder="09xxxxxxxxx" pattern="09[0-9]{9}" required></label><button>ارسال کد تأیید به شماره جدید</button></form>' . (!empty($_SESSION['phone_change_otp_id']) ? '<form method="post"><input type="hidden" name="_csrf" value="' . csrf() . '"><input type="hidden" name="action" value="phone_verify"><p class="muted">کد تأیید ارسال‌شده به ' . e($_SESSION['phone_change_phone'] ?? '') . ' را وارد کنید.</p><label>کد پیامکی<input name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required></label><button>تأیید و ثبت شماره</button></form>' : '');
        $body = '<section class="panel profile-panel"><h1>ویرایش پروفایل</h1><div class="profile-layout"><div class="profile-card"><h3>اطلاعات حساب</h3><form method="post" class="profile-main-form"><input type="hidden" name="_csrf" value="' . csrf() . '">' . field('name', 'نام نمایشی', 'text', $u['name']) . '<label>شماره ثبت‌شده<strong class="profile-phone" dir="ltr">' . e($u['phone'] ?? 'ثبت نشده') . '</strong></label><label>رمز عبور جدید (اختیاری)<input type="password" name="password" minlength="10" autocomplete="new-password"></label><button>ذخیره تغییرات</button></form></div><div class="profile-card"><h3>مدیریت شماره موبایل</h3>' . $phoneForm . '</div></div></section>';
    } elseif ($p === 'admin') {
        $a = admin();
        $counts = [];
        foreach (['users' => 'کاربران', 'orders' => 'سفارش‌ها', 'payments' => 'پرداخت‌ها', 'tickets' => 'تیکت‌ها'] as $t => $l) $counts[] = '<div class="panel"><small>' . $l . '</small><h2>' . (int)db()->query("SELECT COUNT(*) FROM $t")->fetchColumn() . '</h2></div>';
        $body = '<h1>مدیریت</h1><div class="cards">' . implode('', $counts) . '</div><div class="cards"><a class="panel" href="?p=admin-services">مدیریت خدمات</a><a class="panel" href="?p=admin-orders">مدیریت سفارش‌ها</a><a class="panel" href="?p=admin-tickets">مدیریت تیکت‌ها</a><a class="panel" href="?p=admin-settings">تنظیمات سایت</a><a class="panel" href="?p=admin-sms">گزارش پیامک‌ها</a></div>';
    } elseif ($p === 'admin-services') {
        $a = admin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            check_csrf();
            $action = (string)($_POST['action'] ?? 'create');
            try {
                if ($action === 'create' || $action === 'update') {
                    $categoryId = (int)($_POST['category_id'] ?? 0);
                    $name = trim((string)($_POST['name'] ?? ''));
                    $description = trim((string)($_POST['description'] ?? ''));
                    $price = max(0, (float)($_POST['price'] ?? 0));
                    $min = max(0, (int)($_POST['min'] ?? 0));
                    $max = max($min, (int)($_POST['max'] ?? 0));
                    if ($categoryId <= 0 || $name === '') throw new RuntimeException('نام خدمت و دسته‌بندی را وارد کنید.');
                    $categoryCheck = db()->prepare('SELECT id FROM categories WHERE id=? LIMIT 1');
                    $categoryCheck->execute([$categoryId]);
                    if (!$categoryCheck->fetchColumn()) throw new RuntimeException('دسته‌بندی انتخاب‌شده معتبر نیست.');
                    if ($action === 'create') {
                        db()->prepare('INSERT INTO services(category_id,name,description,price,min,max,active) VALUES(?,?,?,?,?,?,1)')->execute([$categoryId, $name, $description, $price, $min, $max]);
                        $serviceId = (int)db()->lastInsertId();
                        $message = 'خدمت با موفقیت اضافه شد.';
                    } else {
                        $serviceId = (int)($_POST['id'] ?? 0);
                        if ($serviceId <= 0) throw new RuntimeException('شناسه خدمت معتبر نیست.');
                        $q = db()->prepare('UPDATE services SET category_id=?,name=?,description=?,price=?,min=?,max=? WHERE id=?');
                        $q->execute([$categoryId, $name, $description, $price, $min, $max, $serviceId]);
                        if (!$q->rowCount()) {
                            $exists = db()->prepare('SELECT id FROM services WHERE id=?');
                            $exists->execute([$serviceId]);
                            if (!$exists->fetchColumn()) throw new RuntimeException('خدمت موردنظر پیدا نشد.');
                        }
                        $message = 'تغییرات خدمت ذخیره شد.';
                    }
                    $q = db()->prepare('SELECT s.*,c.name category FROM services s LEFT JOIN categories c ON c.id=s.category_id WHERE s.id=?');
                    $q->execute([$serviceId]);
                    $serviceData = $q->fetch();
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['success' => true, 'message' => $message, 'service' => $serviceData], JSON_UNESCAPED_UNICODE);
                    exit;
                }
                if ($action === 'delete' || $action === 'bulk_delete') {
                    $ids = $action === 'delete' ? [(int)($_POST['id'] ?? 0)] : array_values(array_unique(array_filter(array_map('intval', (array)($_POST['ids'] ?? [])), static fn($id) => $id > 0)));
                    $ids = array_values(array_filter($ids, static fn($id) => $id > 0));
                    if (!$ids) throw new RuntimeException('حداقل یک خدمت را انتخاب کنید.');
                    $marks = implode(',', array_fill(0, count($ids), '?'));
                    $q = db()->prepare("DELETE FROM services WHERE id IN ($marks)");
                    $q->execute($ids);
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['success' => true, 'message' => $q->rowCount() . ' خدمت حذف شد.', 'deleted_ids' => $ids], JSON_UNESCAPED_UNICODE);
                    exit;
                }
                throw new RuntimeException('عملیات نامعتبر است.');
            } catch (Throwable $error) {
                http_response_code(422);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'message' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
                exit;
            }
        }
        $cats = db()->query('SELECT * FROM categories ORDER BY sort')->fetchAll();
        $opts = '';
        foreach ($cats as $c) $opts .= '<option value="' . (int)$c['id'] . '">' . e($c['name']) . '</option>';
        $rows = db()->query('SELECT s.*,c.name category FROM services s LEFT JOIN categories c ON c.id=s.category_id ORDER BY s.id DESC')->fetchAll();
        $serviceTable = '<div class="service-admin-toolbar" dir="rtl"><label class="service-select-all"><input type="checkbox" id="services-select-all"> انتخاب همه</label><button type="button" class="button danger" id="services-bulk-delete" disabled>حذف انتخاب‌شده‌ها</button><span class="muted" id="services-selected-count">۰ خدمت انتخاب شده</span></div><div class="tablewrap" dir="rtl"><table dir="rtl"><thead><tr><th>انتخاب</th><th>شناسه</th><th>خدمت</th><th>دسته</th><th>قیمت</th><th>Min/Max</th><th>وضعیت</th><th>عملیات</th></tr></thead><tbody id="admin-services-list">';
        foreach ($rows as $serviceRow) {
            $serviceJson = e(json_encode(['id' => (int)$serviceRow['id'], 'category_id' => (int)$serviceRow['category_id'], 'name' => $serviceRow['name'], 'description' => $serviceRow['description'], 'price' => (float)$serviceRow['price'], 'min' => (int)$serviceRow['min'], 'max' => (int)$serviceRow['max']], JSON_UNESCAPED_UNICODE));
            $serviceTable .= '<tr data-service-row="' . (int)$serviceRow['id'] . '" data-service="' . $serviceJson . '"><td data-label="انتخاب"><input type="checkbox" class="service-row-check" value="' . (int)$serviceRow['id'] . '" aria-label="انتخاب خدمت"></td><td data-label="شناسه">' . (int)$serviceRow['id'] . '</td><td data-label="خدمت" class="service-row-name">' . e($serviceRow['name']) . '</td><td data-label="دسته" class="service-row-category">' . e($serviceRow['category'] ?? '') . '</td><td data-label="قیمت" class="service-row-price">' . e(money($serviceRow['price'])) . '</td><td data-label="Min/Max" class="service-row-limits">' . number_format((int)$serviceRow['min']) . ' / ' . number_format((int)$serviceRow['max']) . '</td><td data-label="وضعیت">' . ((int)$serviceRow['active'] === 1 ? 'فعال' : 'غیرفعال') . '</td><td data-label="عملیات" class="service-row-actions"><a class="service-preview-icon" href="?p=service&id=' . (int)$serviceRow['id'] . '" target="_blank" rel="noopener" title="مشاهده صفحه خدمت" aria-label="مشاهده صفحه خدمت"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></a> <button type="button" class="button danger service-delete-btn">حذف</button> <button type="button" class="button secondary service-edit-btn">ویرایش</button></td></tr>';
        }
        $serviceTable .= '</tbody></table></div>';
        $body = '<section class="panel admin-services-panel"><h1>مدیریت خدمات</h1><details class="service-create-details"><summary>＋ افزودن خدمت جدید</summary><form method="post" class="gridform admin-service-create-form"><input type="hidden" name="_csrf" value="' . csrf() . '"><input type="hidden" name="action" value="create"><label>دسته<select name="category_id" required>' . $opts . '</select></label>' . field('name', 'نام خدمت') . field('price', 'قیمت هر ۱۰۰۰ (تومان)', 'number') . field('min', 'حداقل', 'number') . field('max', 'حداکثر', 'number') . '<label class="wide">توضیحات<textarea name="description"></textarea></label><button type="submit">ثبت خدمت</button></form></details>' . $serviceTable . (!$rows ? '<p class="muted" id="services-empty-state">موردی برای نمایش وجود ندارد.</p>' : '') . '<dialog class="service-edit-dialog" id="service-edit-dialog"><form method="post" class="service-edit-form"><input type="hidden" name="_csrf" value="' . csrf() . '"><input type="hidden" name="action" value="update"><input type="hidden" name="id"><div class="service-dialog-heading"><h2>ویرایش خدمت</h2><button type="button" class="service-dialog-close" aria-label="بستن">×</button></div><label>دسته‌بندی<select name="category_id" required>' . $opts . '</select></label><label>نام خدمت<input name="name" required></label><label>قیمت هر ۱۰۰۰ (تومان)<input name="price" type="text" inputmode="numeric" autocomplete="off" class="service-price-input" required></label><div class="service-edit-number-fields"><label>حداقل<input name="min" type="number" min="0" required></label><label>حداکثر<input name="max" type="number" min="0" required></label></div><label>توضیحات<textarea name="description" rows="5"></textarea></label><div class="service-dialog-actions"><button type="submit">ذخیره تغییرات</button><button type="button" class="button secondary service-dialog-cancel">انصراف</button></div></form></dialog><div class="service-toast-region" id="service-toast-region" aria-live="polite" aria-atomic="true"></div></section>';
    } elseif ($p === 'admin-users') {
        $a = admin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            check_csrf();
            if (($_POST['action'] ?? '') === 'update_phone') {
                $uid = (int)($_POST['id'] ?? 0);
                $phone = normalize_phone((string)($_POST['phone'] ?? ''));
                if ($uid <= 0 || !preg_match('/^09\\d{9}$/', $phone)) {
                    flash('شماره موبایل معتبر نیست.');
                    go('?p=admin-users');
                }
                $q = db()->prepare('SELECT id FROM users WHERE phone=? AND id<>? LIMIT 1');
                $q->execute([$phone, $uid]);
                if ($q->fetchColumn()) {
                    flash('این شماره قبلاً برای حساب دیگری ثبت شده است.');
                    go('?p=admin-users');
                }
                $q = db()->prepare('UPDATE users SET phone=? WHERE id=?');
                $q->execute([$phone, $uid]);
                $q = db()->prepare('SELECT name,email FROM users WHERE id=?');
                $q->execute([$uid]);
                $target = $q->fetch();
                if (!$target) {
                    flash('کاربر پیدا نشد.');
                    go('?p=admin-users');
                }
                try {
                    ippanel_phonebook_sync($uid, $target['name'], $target['email'], $phone);
                } catch (Throwable $syncError) {
                }
                flash('شماره موبایل کاربر بدون تأیید پیامکی به‌روزرسانی شد.', 'success');
                go('?p=admin-users');
            }
            $uid = (int)($_POST['id'] ?? 0);
            $amount = (int)preg_replace('/[^0-9]/', '', (string)($_POST['amount'] ?? ''));
            $action = $_POST['action'] ?? '';
            $pdo = db();
            if ($uid <= 0 || $amount <= 0 || !in_array($action, ['increase', 'decrease'], true)) {
                flash('مبلغ یا عملیات معتبر نیست.');
                go('?p=admin-users');
            }
            $pdo->beginTransaction();
            try {
                $q = $pdo->prepare('SELECT balance FROM users WHERE id=? FOR UPDATE');
                $q->execute([$uid]);
                $old = $q->fetchColumn();
                if ($old === false) throw new RuntimeException('کاربر پیدا نشد.');
                $delta = $action === 'increase' ? $amount : -$amount;
                if ($action === 'decrease' && (float)$old < $amount) throw new RuntimeException('موجودی کاربر برای این کاهش کافی نیست.');
                $pdo->prepare('UPDATE users SET balance=balance+? WHERE id=?')->execute([$delta, $uid]);
                $pdo->prepare("INSERT INTO wallet_transactions(user_id,amount,type,reference,note) VALUES(?,?,'adjustment',?,'تغییر موجودی توسط مدیر')")->execute([$uid, $delta, 'admin']);
                $pdo->commit();
                flash('موجودی کاربر به‌روزرسانی شد.', 'success');
            } catch (Throwable $e) {
                $pdo->rollBack();
                flash($e->getMessage());
            }
            go('?p=admin-users');
        }
        $rows = db()->query('SELECT id,name,email,phone,role,balance,active FROM users ORDER BY id DESC LIMIT 500')->fetchAll();
        $body = '<section class="panel"><h1>مدیریت کاربران و موجودی</h1><label class="user-search-label">جستجوی کاربر<input type="search" id="user-search" placeholder="نام، شماره موبایل یا شناسه کاربر..."></label><div class="user-balance-grid">' . implode('', array_map(fn($r) => '<article class="user-balance-card" data-user-search="' . e(strtolower($r['name'] . ' ' . $r['phone'] . ' ' . $r['id'])) . '"><div class="user-card-head"><span class="user-card-id">#' . (int)$r['id'] . '</span><div class="user-identity"><small class="user-card-phone" dir="ltr">' . e($r['phone'] ?? 'شماره ثبت نشده') . '</small><strong>' . e($r['name']) . '</strong></div></div><div class="user-balance-value"><small>موجودی فعلی</small><strong>' . money($r['balance']) . '</strong></div><div class="user-balance-actions"><button type="button" class="balance-manage-open" data-balance-open="balance-dialog-' . (int)$r['id'] . '">مدیریت موجودی</button><button type="button" class="balance-manage-open" data-balance-open="phone-dialog-' . (int)$r['id'] . '">ویرایش شماره</button></div><dialog class="balance-dialog" id="phone-dialog-' . (int)$r['id'] . '"><form method="post" class="balance-dialog-form"><input type="hidden" name="_csrf" value="' . csrf() . '"><input type="hidden" name="id" value="' . (int)$r['id'] . '"><input type="hidden" name="action" value="update_phone"><div class="balance-dialog-head"><div><strong>ویرایش شماره موبایل</strong><small>' . e($r['name']) . ' · بدون تأیید پیامکی</small></div><button type="button" class="balance-dialog-close" aria-label="بستن">×</button></div><label>شماره موبایل جدید<input type="tel" name="phone" dir="ltr" value="' . e($r['phone'] ?? '') . '" pattern="09[0-9]{9}" required></label><button type="submit">ذخیره شماره</button></form></dialog><dialog class="balance-dialog" id="balance-dialog-' . (int)$r['id'] . '"><form method="post" class="balance-dialog-form"><input type="hidden" name="_csrf" value="' . csrf() . '"><input type="hidden" name="id" value="' . (int)$r['id'] . '"><input type="hidden" name="action" value=""><div class="balance-dialog-head"><div><strong>مدیریت موجودی</strong><small>' . e($r['name']) . ' · موجودی فعلی: ' . money($r['balance']) . '</small></div><button type="button" class="balance-dialog-close" aria-label="بستن">×</button></div><label>مبلغ به تومان<input type="text" name="amount" inputmode="numeric" data-money-input placeholder="مثلاً ۱,۰۰۰,۰۰۰" required></label><div class="balance-dialog-actions"><button type="submit" onclick="this.form.elements.action.value=\'increase\'" class="balance-add">＋ افزایش موجودی</button><button type="submit" onclick="this.form.elements.action.value=\'decrease\'" class="balance-remove">− کاهش موجودی</button></div></form></dialog></article>', $rows)) . '</div><p id="user-search-empty" hidden>کاربری با این مشخصات پیدا نشد.</p></section>';
    } elseif ($p === 'admin-payments') {
        $a = admin();
        $rows = db()->query('SELECT p.*,u.name AS customer_name FROM payments p JOIN users u ON u.id=p.user_id ORDER BY p.id DESC LIMIT 500')->fetchAll();
        $body = '<section class="panel"><h1>تراکنش‌های درگاه</h1>' . table($rows, ['id' => 'شناسه', 'customer_name' => 'کاربر', 'gateway' => 'درگاه', 'amount' => 'مبلغ', 'status' => 'وضعیت', 'reference' => 'کد پیگیری', 'created_at' => 'تاریخ']) . '</section>';
    } elseif ($p === 'admin-categories') {
        $a = admin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            check_csrf();
            $action = (string)($_POST['action'] ?? 'create');
            $id = (int)($_POST['id'] ?? 0);
            if ($action === 'update') {
                $name = trim((string)($_POST['name'] ?? ''));
                $sort = (int)($_POST['sort'] ?? 0);
                if ($id > 0 && $name !== '') {
                    db()->prepare('UPDATE categories SET name=?,sort=? WHERE id=?')->execute([$name, $sort, $id]);
                    flash('دسته‌بندی ویرایش شد.', 'success');
                } else {
                    flash('نام دسته‌بندی نمی‌تواند خالی باشد.');
                }
            } elseif ($action === 'delete') {
                if ($id > 0) {
                    $used = db()->prepare('SELECT COUNT(*) FROM services WHERE category_id=?');
                    $used->execute([$id]);
                    if ((int)$used->fetchColumn() > 0) {
                        flash('این دسته‌بندی به یک یا چند خدمت متصل است. ابتدا خدمات آن را به دسته دیگری منتقل کنید.');
                    } else {
                        db()->prepare('DELETE FROM categories WHERE id=?')->execute([$id]);
                        flash('دسته‌بندی حذف شد.', 'success');
                    }
                }
            } else {
                $name = trim((string)($_POST['name'] ?? ''));
                if ($name !== '') {
                    db()->prepare('INSERT INTO categories(name,sort,active) VALUES(?,?,1)')->execute([$name, (int)($_POST['sort'] ?? 0)]);
                    flash('دسته اضافه شد.', 'success');
                } else {
                    flash('نام دسته‌بندی را وارد کنید.');
                }
            }
            go('?p=admin-categories');
        }
        $rows = db()->query('SELECT c.*, (SELECT COUNT(*) FROM services s WHERE s.category_id=c.id) AS service_count FROM categories c ORDER BY c.sort,c.id')->fetchAll();
        $categoryRows = '';
        foreach ($rows as $categoryRow) {
            $categoryId = (int)$categoryRow['id'];
            $categoryRows .= '<tr><td>' . $categoryId . '</td><td><form method="post" class="category-edit-form"><input type="hidden" name="_csrf" value="' . csrf() . '"><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="' . $categoryId . '"><input name="name" value="' . e($categoryRow['name']) . '" aria-label="نام دسته‌بندی" required><input name="sort" type="number" value="' . (int)$categoryRow['sort'] . '" aria-label="ترتیب" class="category-sort-input"><button type="submit" class="button secondary">ذخیره</button></form></td><td>' . (int)$categoryRow['service_count'] . '</td><td><form method="post" class="category-delete-form" onsubmit="return confirm(\'از حذف این دسته‌بندی مطمئن هستید؟\')"><input type="hidden" name="_csrf" value="' . csrf() . '"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="' . $categoryId . '"><button type="submit" class="button danger"' . ((int)$categoryRow['service_count'] > 0 ? ' disabled title="ابتدا خدمات این دسته را منتقل کنید"' : '') . '>حذف</button></form></td></tr>';
        }
        $body = '<section class="panel admin-categories-panel"><h1>دسته‌بندی‌ها</h1><form method="post" class="category-create-form"><input type="hidden" name="_csrf" value="' . csrf() . '"><input type="hidden" name="action" value="create">' . field('name', 'نام دسته') . field('sort', 'ترتیب', 'number') . '<button>افزودن دسته</button></form><div class="tablewrap category-table-wrap"><table class="category-table"><colgroup><col class="category-col-id"><col class="category-col-name"><col class="category-col-count"><col class="category-col-actions"></colgroup><thead><tr><th>شناسه</th><th>نام و ترتیب</th><th>تعداد خدمات</th><th>عملیات</th></tr></thead><tbody>' . ($categoryRows !== '' ? $categoryRows : '<tr><td colspan="4" class="muted">هنوز دسته‌بندی‌ای ثبت نشده است.</td></tr>') . '</tbody></table></div></section>';
    } elseif ($p === 'admin-orders') {
        $a = admin();
        $orderStatuses = ['pending' => 'در انتظار', 'processing' => 'در حال انجام', 'completed' => 'تکمیل‌شده', 'partial' => 'تکمیل ناقص', 'canceled' => 'لغوشده'];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            check_csrf();
            $id = (int)($_POST['id'] ?? 0);
            $status = (string)($_POST['status'] ?? '');
            if (!isset($orderStatuses[$status])) {
                flash('وضعیت انتخاب‌شده برای سفارش معتبر نیست.');
                go('?p=admin-orders');
            }
            $q = db()->prepare('UPDATE orders SET status=? WHERE id=?');
            $q->execute([$status, $id]);
            flash($q->rowCount() ? 'وضعیت سفارش به‌روزرسانی شد.' : 'سفارشی تغییر نکرد یا وضعیت آن از قبل همین بود.');
            go('?p=admin-orders');
        }
        $rows = db()->query('SELECT o.*,u.name AS customer_name,s.name service FROM orders o JOIN users u ON u.id=o.user_id LEFT JOIN services s ON s.id=o.service_id ORDER BY o.id DESC LIMIT 300')->fetchAll();
        $body = '<section class="panel admin-orders-panel"><h1>مدیریت سفارش‌ها</h1><div class="tablewrap"><table><thead><tr><th>شناسه</th><th>کاربر</th><th>خدمت</th><th>تعداد</th><th>مبلغ</th><th>تاریخ ثبت</th><th>وضعیت فعلی</th><th>تغییر وضعیت</th></tr></thead><tbody>' . implode('', array_map(function ($r) use ($orderStatuses) {
            $current = (string)$r['status'];
            $options = '';
            foreach ($orderStatuses as $value => $label) $options .= '<option value="' . e($value) . '"' . ($current === $value ? ' selected' : '') . '>' . e($label) . '</option>';
            return '<tr><td>' . (int)$r['id'] . '</td><td>' . e($r['customer_name']) . '</td><td>' . e($r['service']) . '</td><td>' . e($r['quantity']) . '</td><td>' . e(money($r['amount'])) . '</td><td>' . e(jalali_datetime($r['created_at'] ?? '')) . '</td><td><span class="status-badge status-' . e($current) . '">' . e($orderStatuses[$current] ?? $current) . '</span></td><td><form method="post" class="status-update-form"><input type="hidden" name="_csrf" value="' . csrf() . '"><input type="hidden" name="id" value="' . (int)$r['id'] . '"><select name="status">' . $options . '</select><button type="submit" class="icon-action-btn" title="ذخیره وضعیت سفارش" aria-label="ذخیره وضعیت سفارش"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5 9.5 17 19 7.5"/></svg></button></form></td></tr>';
        }, $rows)) . '</tbody></table></div></section>';
    } elseif ($p === 'admin-tickets') {
        $a = admin();
        $ticketStatuses = ['waiting' => 'در انتظار پاسخ', 'answered' => 'پاسخ داده‌شده', 'closed' => 'بسته‌شده'];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            check_csrf();
            $action = (string)($_POST['action'] ?? '');
            if ($action === 'update_status') {
                $tid = (int)($_POST['id'] ?? 0);
                $status = (string)($_POST['status'] ?? '');
                if (!isset($ticketStatuses[$status])) {
                    flash('وضعیت انتخاب‌شده برای تیکت معتبر نیست.');
                    go(isset($_GET['id']) ? '?p=admin-tickets&id=' . $tid : '?p=admin-tickets');
                }
                $q = db()->prepare('UPDATE tickets SET status=? WHERE id=?');
                $q->execute([$status, $tid]);
                flash('وضعیت تیکت به‌روزرسانی شد.', 'success');
                go('?p=admin-tickets' . (isset($_GET['id']) ? '&id=' . $tid : ''));
            }
            if ($action === 'create_ticket') {
                $phone = normalize_phone((string)($_POST['phone'] ?? ''));
                $title = trim((string)($_POST['title'] ?? ''));
                $msg = trim((string)($_POST['message'] ?? ''));
                if (!preg_match('/^09\\d{9}$/', $phone) || $title === '' || $msg === '' || mb_strlen($msg) > 5000) {
                    flash('شماره موبایل، موضوع و متن تیکت را درست وارد کنید.');
                    go('?p=admin-tickets');
                }
                $q = db()->prepare("SELECT id,name FROM users WHERE phone=? AND role<>'admin' LIMIT 1");
                $q->execute([$phone]);
                $target = $q->fetch();
                if (!$target) {
                    flash('کاربری با این شماره موبایل پیدا نشد.');
                    go('?p=admin-tickets');
                }
                $pdo = db();
                $pdo->prepare("INSERT INTO tickets(user_id,title,status) VALUES(?,?,'answered')")->execute([$target['id'], $title]);
                $tid = (int)$pdo->lastInsertId();
                $pdo->prepare('INSERT INTO ticket_messages(ticket_id,user_id,message) VALUES(?,?,?)')->execute([$tid, $a['id'], $msg]);
                flash('تیکت برای کاربر ایجاد شد.', 'success');
                go('?p=admin-tickets&id=' . $tid);
            }
            if (isset($_GET['id'])) {
                $tid = (int)$_GET['id'];
                $q = db()->prepare('SELECT * FROM tickets WHERE id=?');
                $q->execute([$tid]);
                $t = $q->fetch();
                if (!$t) exit('تیکت پیدا نشد');
                if ($action === 'reply') {
                    $msg = trim((string)($_POST['message'] ?? ''));
                    if ($msg !== '') {
                        db()->prepare('INSERT INTO ticket_messages(ticket_id,user_id,message) VALUES(?,?,?)')->execute([$tid, $a['id'], $msg]);
                        db()->prepare("UPDATE tickets SET status='answered' WHERE id=?")->execute([$tid]);
                        flash('پاسخ ارسال شد.', 'success');
                    }
                    go('?p=admin-tickets&id=' . $tid);
                }
            }
        }
        if (isset($_GET['id'])) {
            $tid = (int)$_GET['id'];
            $q = db()->prepare('SELECT t.*,u.name AS customer_name,u.phone AS customer_phone FROM tickets t JOIN users u ON u.id=t.user_id WHERE t.id=?');
            $q->execute([$tid]);
            $t = $q->fetch();
            if (!$t) exit('تیکت پیدا نشد');
            $m = db()->prepare('SELECT tm.*,u.name FROM ticket_messages tm JOIN users u ON u.id=tm.user_id WHERE tm.ticket_id=? ORDER BY tm.id');
            $m->execute([$tid]);
            $ticketCurrent = (string)$t['status'];
            $ticketOptions = '';
            foreach ($ticketStatuses as $value => $label) $ticketOptions .= '<option value="' . e($value) . '"' . ($ticketCurrent === $value ? ' selected' : '') . '>' . e($label) . '</option>';
            $body = '<section class="panel"><h1>' . e($t['title']) . '</h1><p class="muted">کاربر: ' . e($t['customer_name']) . ' · <span dir="ltr">' . e($t['customer_phone']) . '</span> · ثبت: ' . e(jalali_datetime($t['created_at'])) . ' · وضعیت: ' . e($ticketStatuses[$ticketCurrent] ?? $ticketCurrent) . '</p><form method="post" class="status-update-form"><input type="hidden" name="_csrf" value="' . csrf() . '"><input type="hidden" name="action" value="update_status"><input type="hidden" name="id" value="' . (int)$tid . '"><label>تغییر وضعیت تیکت<select name="status">' . $ticketOptions . '</select></label><button type="submit">ذخیره وضعیت</button></form>' . implode('', array_map(fn($x) => '<article class="panel"><small>' . e($x['name']) . ' · ' . e(jalali_datetime($x['created_at'])) . '</small><p>' . nl2br(e($x['message'])) . '</p></article>', $m->fetchAll())) . '<form method="post"><input type="hidden" name="_csrf" value="' . csrf() . '"><input type="hidden" name="action" value="reply"><label>پاسخ<textarea name="message" required maxlength="5000"></textarea></label><button>ارسال پاسخ</button></form></section>';
        } else {
            $rows = db()->query('SELECT t.*,u.name AS customer_name,u.phone AS customer_phone FROM tickets t JOIN users u ON u.id=t.user_id ORDER BY t.id DESC')->fetchAll();
            $body = '<section class="panel admin-tickets-panel"><h1>تیکت‌های پشتیبانی</h1><form method="post" class="admin-ticket-create"><input type="hidden" name="_csrf" value="' . csrf() . '"><input type="hidden" name="action" value="create_ticket"><h3>ایجاد تیکت برای کاربر</h3><div class="admin-ticket-fields"><label>شماره موبایل کاربر<input name="phone" type="tel" dir="ltr" inputmode="tel" placeholder="09xxxxxxxxx" pattern="09[0-9]{9}" required></label><label>موضوع تیکت<input name="title" required maxlength="190"></label></div><label>متن پیام<textarea name="message" required maxlength="5000"></textarea></label><button>ایجاد تیکت و ارسال پیام</button></form><div class="tablewrap"><table><thead><tr><th>شناسه</th><th>کاربر</th><th>شماره موبایل</th><th>موضوع</th><th>وضعیت</th><th>تاریخ شمسی</th><th>عملیات</th></tr></thead><tbody>' . implode('', array_map(fn($r) => '<tr><td>' . (int)$r['id'] . '</td><td>' . e($r['customer_name']) . '</td><td dir="ltr">' . e($r['customer_phone']) . '</td><td>' . e($r['title']) . '</td><td>' . e($ticketStatuses[(string)$r['status']] ?? $r['status']) . '</td><td>' . e(jalali_datetime($r['created_at'])) . '</td><td><a href="?p=admin-tickets&id=' . (int)$r['id'] . '" title="مشاهده و مدیریت تیکت" aria-label="مشاهده و مدیریت تیکت" class="icon-action-btn ticket-action-btn"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8A8.5 8.5 0 0 1 8.7 3.9a8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8z"/><path d="M8 12h8M8 8.5h5"/></svg></a></td></tr>', $rows)) . '</tbody></table></div></section>';
        }
    } elseif ($p === 'about' || $p === 'rules') {
        $key = $p === 'about' ? 'about_text' : 'rules_text';
        $title = $p === 'about' ? 'درباره ما' : 'قوانین و مقررات';
        $q = db()->prepare('SELECT setting_value FROM site_settings WHERE setting_key=?');
        $q->execute([$key]);
        $value = (string)($q->fetchColumn() ?: '');
        $faqs = json_decode(setting('site_faqs', '[]'), true);
        $faqHtml = '';
        if ($p === 'rules' && is_array($faqs) && $faqs) {
            $faqHtml = '<section class="panel faq-section"><h2>سؤالات متداول</h2>';
            foreach ($faqs as $faq) {
                $faqHtml .= '<details class="faq-item"><summary>' . e($faq['question'] ?? '') . '</summary><div class="content-text">' . safe_html((string)($faq['answer'] ?? '')) . '</div></details>';
            }
            $faqHtml .= '</section>';
        }
        $body = '<section class="panel legal-content"><h1>' . $title . '</h1><div class="content-text">' . safe_html($value !== '' ? $value : ($p === 'rules' ? '<h2>شرایط استفاده از خدمات</h2><p>با ایجاد حساب کاربری یا استفاده از خدمات پنل، شما می‌پذیرید که از سامانه مطابق قوانین جاری و شرایط زیر استفاده کنید.</p><h2>حساب کاربری و امنیت</h2><p>مسئولیت حفظ محرمانگی اطلاعات ورود و فعالیت‌های انجام‌شده از طریق حساب بر عهده صاحب حساب است. اطلاعات حساب خود را در اختیار دیگران قرار ندهید.</p><h2>ثبت سفارش و پرداخت</h2><p>کاربر موظف است پیش از ثبت سفارش، مشخصات خدمت، تعداد و مبلغ را بررسی کند. پردازش سفارش پس از ثبت و پرداخت مطابق وضعیت اعلام‌شده در پنل انجام می‌شود. زمان و نتیجه خدمات ممکن است به عملکرد و محدودیت‌های پلتفرم‌های ثالث وابسته باشد.</p><h2>موجودی و بازپرداخت</h2><p>تراکنش‌ها و تغییرات موجودی در پنل ثبت می‌شوند. رسیدگی به مغایرت‌های پرداخت از طریق پشتیبانی انجام می‌شود. هرگونه بازپرداخت تابع بررسی وضعیت سفارش و مقررات قابل اعمال است.</p><h2>استفاده مجاز</h2><p>استفاده از سامانه برای فعالیت غیرقانونی، فریب، نقض حقوق دیگران یا ایجاد اختلال در خدمات ممنوع است. در صورت مشاهده سوءاستفاده، دسترسی حساب ممکن است محدود شود.</p><h2>حریم خصوصی و اطلاعات کاربران</h2><p>اطلاعاتی مانند نام، شماره موبایل، اطلاعات سفارش، تراکنش‌ها و پیام‌های پشتیبانی برای ایجاد و مدیریت حساب، ارائه خدمات، پرداخت، پشتیبانی و امنیت سامانه پردازش می‌شوند. اطلاعات فقط در حدود نیاز عملیاتی و الزامات قانونی در اختیار سرویس‌دهندگان مرتبط قرار می‌گیرند.</p><h2>پشتیبانی و تغییر شرایط</h2><p>در صورت بروز مشکل، از بخش پشتیبانی پنل درخواست ثبت کنید. شرایط ممکن است به‌روزرسانی شود و نسخه جدید از همین صفحه در دسترس خواهد بود.</p>' : 'این بخش هنوز توسط مدیریت تکمیل نشده است.')) . '</div>';
        $body = $faqHtml . $body;
        if ($p === 'about') {
            $phone = trim(setting('contact_phone'));
            $telegram = trim(setting('contact_telegram'));
            $badges = json_decode(setting('trust_badges', '[]'), true);
            if (!is_array($badges)) $badges = [];
            $contactHtml = '';
            if ($phone !== '' || $telegram !== '') {
                $contactHtml .= '<section class="about-contact"><h2>راه‌های ارتباطی</h2><div class="about-contact-links">';
                if ($phone !== '') {
                    $tel = preg_replace('/[^0-9+]/', '', $phone);
                    $contactHtml .= '<a href="tel:' . e($tel) . '" dir="ltr">☎ ' . e($phone) . '</a>';
                }
                if ($telegram !== '') {
                    $tgUrl = preg_match('~^https?://~i', $telegram) ? $telegram : 'https://t.me/' . ltrim($telegram, '@/');
                    if (filter_var($tgUrl, FILTER_VALIDATE_URL)) $contactHtml .= '<a href="' . e($tgUrl) . '" target="_blank" rel="noopener noreferrer">تلگرام: ' . e($telegram) . '</a>';
                }
                $contactHtml .= '</div></section>';
            }
            $badgeHtml = '';
            foreach ($badges as $badge) {
                $label = trim((string)($badge['title'] ?? ''));
                $image = trim((string)($badge['image'] ?? ''));
                $url = trim((string)($badge['url'] ?? ''));
                $embed = trim((string)($badge['code'] ?? ''));
                if (array_key_exists('active', $badge) && empty($badge['active'])) continue;
                if ($label === '') continue;
                if ($embed !== '') {
                    $renderedEmbed = trust_badge_embed($embed);
                    if ($renderedEmbed !== '') $badgeHtml .= '<div class="trust-badge trust-badge-embed">' . $renderedEmbed . '<span>' . e($label) . '</span></div>';
                    continue;
                }
                if (!filter_var($image, FILTER_VALIDATE_URL) || !preg_match('~^https://~i', $image)) continue;
                $imageTag = '<img src="' . e($image) . '" alt="' . e($label) . '" loading="lazy">';
                $badgeHtml .= '<div class="trust-badge">' . (filter_var($url, FILTER_VALIDATE_URL) && preg_match('~^https://~i', $url) ? '<a href="' . e($url) . '" target="_blank" rel="noopener noreferrer">' . $imageTag . '</a>' : $imageTag) . '<span>' . e($label) . '</span></div>';
            }
            if ($badgeHtml !== '') $badgeHtml = '<section class="about-trust"><h2>مجوزها و نمادهای اعتماد</h2><div class="trust-badges">' . $badgeHtml . '</div></section>';
            $body .= $contactHtml . $badgeHtml;
        }
        $body .= '</section>';
    } elseif ($p === 'admin-content') {
        $a = admin();
        $faqs = json_decode(setting('site_faqs', '[]'), true);
        if (!is_array($faqs)) $faqs = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            check_csrf();
            $action = (string)($_POST['action'] ?? '');
            if ($action === 'save_terms') {
                $html = (string)($_POST['rules_html'] ?? '');
                $q = db()->prepare('INSERT INTO site_settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
                $q->execute(['rules_text', $html]);
                flash('متن قوانین و مقررات ذخیره شد.', 'success');
                go('?p=admin-content');
            }
            if ($action === 'add_faq') {
                $question = trim((string)($_POST['question'] ?? ''));
                $answer = trim((string)($_POST['answer'] ?? ''));
                if ($question !== '' && $answer !== '') {
                    $faqs[] = ['id' => bin2hex(random_bytes(5)), 'question' => $question, 'answer' => $answer];
                    $q = db()->prepare('INSERT INTO site_settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
                    $q->execute(['site_faqs', json_encode($faqs, JSON_UNESCAPED_UNICODE)]);
                    flash('سؤال متداول اضافه شد.', 'success');
                } else flash('سؤال و پاسخ هر دو الزامی هستند.');
                go('?p=admin-content');
            }
            if (in_array($action, ['update_faq', 'delete_faq'], true)) {
                $id = (string)($_POST['faq_id'] ?? '');
                foreach ($faqs as $index => $faq) {
                    if ((string)($faq['id'] ?? '') !== $id) continue;
                    if ($action === 'delete_faq') {
                        unset($faqs[$index]);
                    } else {
                        $faqs[$index]['question'] = trim((string)($_POST['question'] ?? ''));
                        $faqs[$index]['answer'] = (string)($_POST['answer'] ?? '');
                    }
                    break;
                }
                $faqs = array_values($faqs);
                $q = db()->prepare('INSERT INTO site_settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
                $q->execute(['site_faqs', json_encode($faqs, JSON_UNESCAPED_UNICODE)]);
                flash($action === 'delete_faq' ? 'سؤال متداول حذف شد.' : 'تغییرات سؤال متداول ذخیره شد.');
                go('?p=admin-content');
            }
        }
        $rulesHtml = setting('rules_text', '<h2>شرایط استفاده از خدمات</h2><p>با ایجاد حساب کاربری یا استفاده از خدمات پنل، شما می‌پذیرید که از سامانه مطابق قوانین جاری و شرایط زیر استفاده کنید.</p><h2>حساب کاربری و امنیت</h2><p>مسئولیت حفظ محرمانگی اطلاعات ورود و فعالیت‌های انجام‌شده از طریق حساب بر عهده صاحب حساب است. اطلاعات حساب خود را در اختیار دیگران قرار ندهید.</p><h2>ثبت سفارش و پرداخت</h2><p>کاربر موظف است پیش از ثبت سفارش، مشخصات خدمت، تعداد و مبلغ را بررسی کند. پردازش سفارش پس از ثبت و پرداخت مطابق وضعیت اعلام‌شده در پنل انجام می‌شود. زمان و نتیجه خدمات ممکن است به عملکرد و محدودیت‌های پلتفرم‌های ثالث وابسته باشد.</p><h2>موجودی و بازپرداخت</h2><p>تراکنش‌ها و تغییرات موجودی در پنل ثبت می‌شوند. رسیدگی به مغایرت‌های پرداخت از طریق پشتیبانی انجام می‌شود. هرگونه بازپرداخت تابع بررسی وضعیت سفارش و مقررات قابل اعمال است.</p><h2>استفاده مجاز</h2><p>استفاده از سامانه برای فعالیت غیرقانونی، فریب، نقض حقوق دیگران یا ایجاد اختلال در خدمات ممنوع است. در صورت مشاهده سوءاستفاده، دسترسی حساب ممکن است محدود شود.</p><h2>حریم خصوصی و اطلاعات کاربران</h2><p>اطلاعاتی مانند نام، شماره موبایل، اطلاعات سفارش، تراکنش‌ها و پیام‌های پشتیبانی برای ایجاد و مدیریت حساب، ارائه خدمات، پرداخت، پشتیبانی و امنیت سامانه پردازش می‌شوند. اطلاعات فقط در حدود نیاز عملیاتی و الزامات قانونی در اختیار سرویس‌دهندگان مرتبط قرار می‌گیرند.</p><h2>پشتیبانی و تغییر شرایط</h2><p>در صورت بروز مشکل، از بخش پشتیبانی پنل درخواست ثبت کنید. شرایط ممکن است به‌روزرسانی شود و نسخه جدید از همین صفحه در دسترس خواهد بود.</p>');
        $body = '<section class="panel content-admin"><h1>مدیریت قوانین و مقررات</h1><p class="muted">متن HTML مجاز است. تگ‌های ناامن هنگام نمایش پاک‌سازی می‌شوند.</p><form method="post" class="content-editor-form"><input type="hidden" name="_csrf" value="' . csrf() . '"><input type="hidden" name="action" value="save_terms"><label>متن قوانین و مقررات (HTML)<textarea name="rules_html" rows="18" dir="ltr" spellcheck="false" class="html-source-editor">' . e($rulesHtml) . '</textarea><button type="button" class="html-format-button" data-format-html>فرمت‌دهی خودکار کد</button></label><p class="muted">تگ‌های قابل استفاده: h2، h3، p، ul، ol، li، strong، em، blockquote، table و موارد مشابه.</p><button>ذخیره قوانین و مقررات</button><a class="button secondary" href="?p=rules" target="_blank" rel="noopener">مشاهده صفحه عمومی</a></form></section>';
        $body .= '<section class="panel content-admin"><h2>مدیریت سؤالات متداول</h2><form method="post" class="faq-editor-form"><input type="hidden" name="_csrf" value="' . csrf() . '"><input type="hidden" name="action" value="add_faq"><label>سؤال جدید<input name="question" required maxlength="500"></label><label>پاسخ (متن یا HTML)<textarea name="answer" rows="4" required dir="ltr" class="html-source-editor"></textarea><button type="button" class="html-format-button" data-format-html>فرمت‌دهی خودکار کد</button></label><button>افزودن سؤال</button></form>';
        foreach ($faqs as $faq) {
            $body .= '<details class="faq-admin-item"><summary>' . e($faq['question'] ?? 'سؤال بدون عنوان') . '</summary><form method="post"><input type="hidden" name="_csrf" value="' . csrf() . '"><input type="hidden" name="action" value="update_faq"><input type="hidden" name="faq_id" value="' . e($faq['id'] ?? '') . '"><label>سؤال<input name="question" required maxlength="500" value="' . e($faq['question'] ?? '') . '"></label><label>پاسخ (متن یا HTML)<textarea name="answer" rows="8" dir="ltr" required class="html-source-editor">' . e($faq['answer'] ?? '') . '</textarea><button type="button" class="html-format-button" data-format-html>فرمت‌دهی خودکار کد</button></label><div class="actions"><button>ذخیره تغییرات</button></form><form method="post" onsubmit="return confirm(\'این سؤال حذف شود؟\')"><input type="hidden" name="_csrf" value="' . csrf() . '"><input type="hidden" name="action" value="delete_faq"><input type="hidden" name="faq_id" value="' . e($faq['id'] ?? '') . '"><button class="button danger">حذف</button></form></div></details>';
        }
        $body .= '</section>';
    } elseif ($p === 'admin-site-profile') {
        $a = admin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            check_csrf();
            $action = (string)($_POST['action'] ?? '');
            if ($action === 'save_site_profile') {
                $save = db()->prepare('INSERT INTO site_settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
                foreach (['site_copyright', 'contact_phone', 'contact_telegram'] as $key) {
                    $save->execute([$key, trim((string)($_POST[$key] ?? ''))]);
                }
                flash('اطلاعات سایت و فوتر ذخیره شد.', 'success');
                go('?p=admin-site-profile');
            }
        }
        $body = '<section class="panel content-admin"><h1>اطلاعات سایت و فوتر</h1><p class="muted">اطلاعات تماس و متن پایین صفحات سایت را از این بخش مدیریت کنید.</p><form method="post" class="site-profile-editor"><input type="hidden" name="_csrf" value="' . csrf() . '"><input type="hidden" name="action" value="save_site_profile"><label>متن کپی‌رایت فوتر<input name="site_copyright" maxlength="300" value="' . e(setting('site_copyright', 'تمامی حقوق محفوظ است · ' . app_name())) . '"></label><div class="site-contact-fields"><label>شماره تلفن<input name="contact_phone" dir="ltr" value="' . e(setting('contact_phone')) . '" placeholder="021... یا 09..."></label><label>آیدی یا لینک تلگرام<input name="contact_telegram" dir="ltr" value="' . e(setting('contact_telegram')) . '" placeholder="@username یا https://t.me/username"></label></div><button>ذخیره اطلاعات سایت</button></form></section>';
    } elseif ($p === 'admin-trust') {
        $a = admin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            check_csrf();
            $action = (string)($_POST['action'] ?? '');
            if ($action === 'save_trust_badges') {
                $titles = $_POST['badge_title'] ?? [];
                $images = $_POST['badge_image'] ?? [];
                $urls = $_POST['badge_url'] ?? [];
                $codes = $_POST['badge_code'] ?? [];
                $actives = $_POST['badge_active'] ?? [];
                $items = [];
                if (is_array($titles) && is_array($images) && is_array($urls) && is_array($codes)) {
                    foreach ($titles as $i => $title) {
                        $title = trim((string)$title);
                        $image = trim((string)($images[$i] ?? ''));
                        $url = trim((string)($urls[$i] ?? ''));
                        $code = trim((string)($codes[$i] ?? ''));
                        $active = isset($actives[$i]) ? 1 : 0;
                        if ($title === '' && $image === '' && $url === '' && $code === '') continue;
                        if ($title === '') continue;
                        if ($code !== '') {
                            $items[] = ['title' => $title, 'code' => $code, 'active' => $active];
                            continue;
                        }
                        if (!filter_var($image, FILTER_VALIDATE_URL) || !preg_match('~^https://~i', $image) || ($url !== '' && (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('~^https://~i', $url)))) continue;
                        $items[] = ['title' => $title, 'image' => $image, 'url' => $url, 'active' => $active];
                    }
                }
                $save = db()->prepare('INSERT INTO site_settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
                $save->execute(['trust_badges', json_encode($items, JSON_UNESCAPED_UNICODE)]);
                flash('نمادهای اعتماد ذخیره شدند.', 'success');
                go('?p=admin-trust');
            }
        }
        $siteBadges = json_decode(setting('trust_badges', '[]'), true);
        if (!is_array($siteBadges)) $siteBadges = [];
        $badgeRows = '';
        foreach ($siteBadges as $badgeIndex => $badge) {
            $badgeRows .= '<div class="trust-badge-editor-row"><label>عنوان نماد<input name="badge_title[]" value="' . e($badge['title'] ?? '') . '" placeholder="مثلاً اینماد"></label><label>کد HTML یا JavaScript نماد<textarea name="badge_code[]" rows="5" dir="ltr" spellcheck="false" placeholder="کد دریافتی از سامانه اینماد">' . e($badge['code'] ?? '') . '</textarea></label><label>آدرس تصویر (برای نمادهای تصویری قدیمی)<input name="badge_image[]" type="url" dir="ltr" value="' . e($badge['image'] ?? '') . '" placeholder="https://..."></label><label>لینک اعتبارسنجی (اختیاری)<input name="badge_url[]" type="url" dir="ltr" value="' . e($badge['url'] ?? '') . '" placeholder="https://..."></label><label class="settings-checkbox"><input style="width:auto" type="checkbox" name="badge_active[' . $badgeIndex . ']" value="1" ' . ((!array_key_exists('active', $badge) || !empty($badge['active'])) ? 'checked' : '') . '> نمایش این نماد</label><button type="button" class="button secondary remove-trust-badge">حذف نماد</button></div>';
        }
        if ($badgeRows === '') $badgeRows = '<div class="trust-badge-editor-row"><label>عنوان نماد<input name="badge_title[]" placeholder="مثلاً اینماد"></label><label>کد HTML یا JavaScript نماد<textarea name="badge_code[]" rows="5" dir="ltr" spellcheck="false" placeholder="کد دریافتی از سامانه اینماد"></textarea></label><label>آدرس تصویر (برای نمادهای تصویری قدیمی)<input name="badge_image[]" type="url" dir="ltr" placeholder="https://..."></label><label>لینک اعتبارسنجی (اختیاری)<input name="badge_url[]" type="url" dir="ltr" placeholder="https://..."></label><label class="settings-checkbox"><input style="width:auto" type="checkbox" name="badge_active[0]" value="1" checked> نمایش این نماد</label><button type="button" class="button secondary remove-trust-badge">حذف نماد</button></div>';
        $body = '<section class="panel content-admin"><h1>مدیریت نمادهای اعتماد</h1><p class="muted">کد رسمی اینماد یا مشخصات نماد تصویری را ثبت کنید. اسکریپت‌های اجرایی فقط از دامنه رسمی trustseal.enamad.ir پذیرفته می‌شوند.</p><form method="post" class="site-profile-editor"><input type="hidden" name="_csrf" value="' . csrf() . '"><input type="hidden" name="action" value="save_trust_badges"><div id="trust-badge-editor-list">' . $badgeRows . '</div><button type="button" class="button secondary" id="add-trust-badge">افزودن نماد جدید</button><button>ذخیره نمادها</button></form></section>';
    } elseif ($p === 'admin-sms') {
        $a = admin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            check_csrf();
            if (($_POST['action'] ?? '') === 'sync_phonebook') {
                try {
                    $users = db()->query('SELECT id,name,email,phone FROM users WHERE phone IS NOT NULL AND phone<>\'\' ORDER BY id')->fetchAll();
                    $added = ippanel_phonebook_sync_many($users);
                    flash('همگام‌سازی دفترچه انجام شد. مخاطب جدید اضافه‌شده: ' . $added . ' · کل کاربران بررسی‌شده: ' . count($users));
                } catch (Throwable $e) {
                    flash('همگام‌سازی دفترچه ناموفق بود؛ جزئیات فنی ثبت عمومی نمی‌شود.');
                }
                go('?p=admin-sms');
            }
            $phone = preg_replace('/[^0-9+]/', '', trim($_POST['test_phone'] ?? ''));
            $message = trim($_POST['test_message'] ?? '');
            try {
                if (setting('ippanel_enabled') !== '1') throw new RuntimeException('ابتدا IPPanel را در تنظیمات فعال کنید.');
                if (!$phone || !$message) throw new RuntimeException('شماره و متن پیام الزامی است.');
                $result = ippanel_send($phone, $message);
                $mid = $result['data']['message_outbox_ids'][0] ?? null;
                db()->prepare("INSERT INTO sms_outbox(phone,message,event_key,status,provider_reference,sent_at) VALUES(?,?,'manual_test','sent',?,NOW())")->execute([$phone, $message, $mid ? (string)$mid : null]);
                flash('درخواست ارسال پیامک به IPPanel پذیرفته شد.', 'success');
            } catch (Throwable $e) {
                db()->prepare("INSERT INTO sms_outbox(phone,message,event_key,status,error_message) VALUES(?,?,'manual_test','failed',?)")->execute([$phone ?: 'unknown', '[redacted]', 'Provider request failed']);
                flash('ارسال پیامک ناموفق بود؛ جزئیات فنی در لاگ عمومی نمایش داده نمی‌شود.');
            }
            go('?p=admin-sms');
        }
        $rows = db()->query('SELECT id,phone,event_key,status,provider_reference,error_message,created_at,sent_at FROM sms_outbox ORDER BY id DESC LIMIT 300')->fetchAll();
        $body = '<section class="panel"><h1>گزارش پیامک‌ها</h1><p class="muted">وضعیت IPPanel: ' . (setting('ippanel_enabled') === '1' ? 'فعال' : 'غیرفعال') . ' · تنظیمات از بخش تنظیمات سایت انجام می‌شود.</p><form method="post"><input type="hidden" name="_csrf" value="' . csrf() . '">' . field('test_phone', 'شماره گیرنده') . '<label>متن پیام<textarea name="test_message" required>پیام آزمایشی پنل ' . e(app_name()) . '</textarea></label><button>ارسال پیامک آزمایشی</button></form><form method="post" class="phonebook-sync-form"><input type="hidden" name="_csrf" value="' . csrf() . '"><input type="hidden" name="action" value="sync_phonebook"><p class="muted">با این عملیات، شماره تمام کاربران فعلی که شماره موبایل دارند به دفترچه «کاربران ' . e(app_name()) . '» در IPPanel اضافه می‌شود. مخاطبان تکراری دوباره ثبت نخواهند شد.</p><button type="submit" class="secondary">همگام‌سازی کاربران فعلی با دفترچه IPPanel</button></form><p class="muted"></p>' . table($rows, ['id' => 'شناسه', 'phone' => 'شماره', 'event_key' => 'رویداد', 'status' => 'وضعیت', 'provider_reference' => 'کد پیگیری', 'error_message' => 'خطا', 'created_at' => 'ثبت', 'sent_at' => 'ارسال']) . '</section>';
    } elseif ($p === 'admin-settings') {
        $a = admin();
        foreach (['zibal', 'zarinpal'] as $gateway) {
            $legacyMerchant = trim((string)($config['payments'][$gateway]['merchant'] ?? ''));
            $legacyEnabled = !empty($config['payments'][$gateway]['enabled']) ? '1' : '0';
            $merchantKey = $gateway . '_merchant';
            $merchantQuery = db()->prepare('SELECT setting_value FROM site_settings WHERE setting_key=? LIMIT 1');
            $merchantQuery->execute([$merchantKey]);
            $storedMerchant = $merchantQuery->fetchColumn();
            if ($storedMerchant === false && $legacyMerchant !== '') {
                db()->prepare('INSERT INTO site_settings(setting_key,setting_value) VALUES(?,?)')->execute([$merchantKey, encryptData($legacyMerchant)]);
            } elseif ($storedMerchant !== false && trim((string)$storedMerchant) !== '' && !isEncryptedData((string)$storedMerchant)) {
                db()->prepare('UPDATE site_settings SET setting_value=? WHERE setting_key=?')->execute([encryptData((string)$storedMerchant), $merchantKey]);
            }
            $enabledKey = $gateway . '_enabled';
            $enabledQuery = db()->prepare('SELECT 1 FROM site_settings WHERE setting_key=? LIMIT 1');
            $enabledQuery->execute([$enabledKey]);
            if (!$enabledQuery->fetchColumn()) db()->prepare('INSERT INTO site_settings(setting_key,setting_value) VALUES(?,?)')->execute([$enabledKey, $legacyEnabled]);
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            check_csrf();
            $items = [];
            if (array_key_exists('wallet_min_charge', $_POST) || array_key_exists('wallet_max_charge', $_POST)) {
                $minCharge = (int)preg_replace('/[^0-9]/', '', (string)($_POST['wallet_min_charge'] ?? ''));
                $maxCharge = (int)preg_replace('/[^0-9]/', '', (string)($_POST['wallet_max_charge'] ?? ''));
                if ($minCharge < 1 || $maxCharge < $minCharge) {
                    flash('حداقل و حداکثر شارژ معتبر نیست؛ حداقل باید بیشتر از صفر و حداکثر برابر یا بیشتر از حداقل باشد.');
                    go('?p=admin-settings');
                }
                $items['wallet_min_charge'] = (string)$minCharge;
                $items['wallet_max_charge'] = (string)$maxCharge;
            }
            if (isset($_POST['payment_settings_submit'])) {
                foreach (['zibal', 'zarinpal'] as $gateway) {
                    $items[$gateway . '_enabled'] = isset($_POST[$gateway . '_enabled']) ? '1' : '0';
                    $merchantInput = trim((string)($_POST[$gateway . '_merchant'] ?? ''));
                    if ($merchantInput !== '') $items[$gateway . '_merchant'] = $merchantInput;
                    $merchantAfterSave = $merchantInput !== '' ? $merchantInput : payment_gateway_merchant($gateway);
                    if ($items[$gateway . '_enabled'] === '1' && $merchantAfterSave === '') {
                        flash('برای فعال‌سازی هر درگاه، ابتدا شناسه پذیرنده آن را وارد کنید.');
                        go('?p=admin-settings');
                    }
                }
            }
            foreach (['site_title', 'about_text', 'rules_text', 'ippanel_from_number', 'ippanel_base_url', 'sms_admin_phone', 'sms_pattern_verification', 'sms_pattern_new_password', 'sms_pattern_register', 'sms_params_register', 'sms_pattern_order', 'sms_params_order', 'sms_pattern_ticket', 'sms_params_ticket', 'ippanel_phonebook_id'] as $key) {
                if (array_key_exists($key, $_POST)) $items[$key] = trim((string)$_POST[$key]);
            }
            if (array_key_exists('ippanel_from_number', $_POST)) $items['ippanel_enabled'] = isset($_POST['ippanel_enabled']) ? '1' : '0';
            if (trim($_POST['ippanel_token'] ?? '') !== '') $items['ippanel_token'] = trim($_POST['ippanel_token']);
            $sensitiveSettings = ['ippanel_token', 'ippanel_base_url', 'ippanel_from_number', 'ippanel_phonebook_id', 'zibal_merchant', 'zarinpal_merchant'];
            $q = db()->prepare('INSERT INTO site_settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
            foreach ($items as $k => $v) {
                if (in_array($k, $sensitiveSettings, true)) $v = encryptData((string)$v);
                $q->execute([$k, $v]);
            }
            flash('تنظیمات سایت ذخیره شد.', 'success');
            go('?p=admin-settings');
        }
        $q = db()->query('SELECT setting_key,setting_value FROM site_settings');
        $settings = [];
        foreach ($q->fetchAll() as $r) $settings[$r['setting_key']] = in_array($r['setting_key'], ['ippanel_token', 'ippanel_base_url', 'ippanel_from_number', 'ippanel_phonebook_id', 'zibal_merchant', 'zarinpal_merchant'], true) ? decryptData((string)$r['setting_value']) : $r['setting_value'];
        $tokenSaved = trim((string)($settings['ippanel_token'] ?? '')) !== '';
        $zibalMerchantSaved = payment_gateway_merchant('zibal') !== '';
        $zarinpalMerchantSaved = payment_gateway_merchant('zarinpal') !== '';
        $body = '<section class="panel admin-settings-panel"><h1>تنظیمات سایت</h1><details class="settings-group"><summary>تنظیمات عمومی</summary><form method="post"><input type="hidden" name="_csrf" value="' . csrf() . '"><label>عنوان سایت<input name="site_title" value="' . e($settings['site_title'] ?? app_name()) . '" required></label><button>ذخیره تنظیمات عمومی</button></form></details><details class="settings-group"><summary>محتوای سایت</summary><form method="post"><input type="hidden" name="_csrf" value="' . csrf() . '"><label>متن درباره ما (HTML مجاز است)<textarea name="about_text" rows="8" dir="ltr">' . e($settings['about_text'] ?? '') . '</textarea></label><label>قوانین و مقررات (HTML مجاز است)<textarea name="rules_text" rows="16" dir="ltr" style="text-align:left">' . e($settings['rules_text'] ?? '') . '</textarea></label><p class="muted">تگ‌های HTML ساختاری و متنی مجاز هستند؛ اسکریپت و کدهای اجرایی حذف می‌شوند.</p><button>ذخیره محتوای سایت</button></form></details><details class="settings-group"><summary>محدودیت افزایش اعتبار</summary><form method="post"><input type="hidden" name="_csrf" value="' . csrf() . '"><label>حداقل مبلغ شارژ (تومان)<input type="text" name="wallet_min_charge" inputmode="numeric" autocomplete="off" data-money-input value="' . e(number_format((int)($settings['wallet_min_charge'] ?? '10000'))) . '" required></label><label>حداکثر مبلغ شارژ (تومان)<input type="text" name="wallet_max_charge" inputmode="numeric" autocomplete="off" data-money-input value="' . e(number_format((int)($settings['wallet_max_charge'] ?? '500000000'))) . '" required></label><p class="muted">حداکثر مبلغ باید برابر یا بیشتر از حداقل باشد. این محدودیت برای همه کاربران و هر دو درگاه اعمال می‌شود.</p><button>ذخیره محدودیت شارژ</button></form></details><details class="settings-group"><summary>درگاه‌های پرداخت</summary><form method="post"><input type="hidden" name="_csrf" value="' . csrf() . '"><input type="hidden" name="payment_settings_submit" value="1"><h3>زیبال</h3><label>شناسه پذیرنده زیبال (Merchant)<small class="muted">' . ($zibalMerchantSaved ? 'شناسه قبلاً ذخیره شده است؛ برای حفظ آن این فیلد را خالی بگذارید.' : 'هنوز شناسه‌ای ثبت نشده است.') . '</small><input name="zibal_merchant" type="password" dir="ltr" autocomplete="new-password" placeholder="' . ($zibalMerchantSaved ? 'شناسه ذخیره‌شده است' : 'شناسه پذیرنده زیبال') . '"></label><label class="settings-checkbox"><input style="width:auto" type="checkbox" name="zibal_enabled" value="1" ' . (payment_gateway_enabled('zibal') ? 'checked' : '') . '> فعال‌سازی زیبال</label><hr><h3>زرین‌پال</h3><label>شناسه پذیرنده زرین‌پال (Merchant ID)<small class="muted">' . ($zarinpalMerchantSaved ? 'شناسه قبلاً ذخیره شده است؛ برای حفظ آن این فیلد را خالی بگذارید.' : 'هنوز شناسه‌ای ثبت نشده است.') . '</small><input name="zarinpal_merchant" type="password" dir="ltr" autocomplete="new-password" placeholder="' . ($zarinpalMerchantSaved ? 'شناسه ذخیره‌شده است' : 'شناسه پذیرنده زرین‌پال') . '"></label><label class="settings-checkbox"><input style="width:auto" type="checkbox" name="zarinpal_enabled" value="1" ' . (payment_gateway_enabled('zarinpal') ? 'checked' : '') . '> فعال‌سازی زرین‌پال</label><p class="muted">شناسه‌های پذیرنده به‌صورت رمزنگاری‌شده در دیتابیس ذخیره می‌شوند. برای حفظ شناسه فعلی، فیلد آن را خالی بگذارید.</p><button>ذخیره تنظیمات درگاه‌ها</button></form></details><details class="settings-group"><summary>تنظیمات پیامکی IPPanel</summary><form method="post"><input type="hidden" name="_csrf" value="' . csrf() . '"><label>توکن API (برای حفظ توکن فعلی خالی بگذارید)<small class="muted">' . ($tokenSaved ? 'توکن قبلاً ثبت شده است؛ برای حفظ آن این فیلد را خالی بگذارید.' : 'هنوز توکنی ثبت نشده است.') . '</small><input name="ippanel_token" type="password" autocomplete="new-password" placeholder="' . ($tokenSaved ? 'توکن ذخیره‌شده است' : 'توکن API را وارد کنید') . '"></label><label>شماره فرستنده<input name="ippanel_from_number" value="' . e($settings['ippanel_from_number'] ?? '') . '" required></label><label>آدرس API<input name="ippanel_base_url" type="url" value="' . e($settings['ippanel_base_url'] ?? '') . '" required></label><label class="settings-checkbox"><input style="width:auto" type="checkbox" name="ippanel_enabled" value="1" ' . (($settings['ippanel_enabled'] ?? '') === '1' ? 'checked' : '') . '> فعال‌سازی IPPanel</label><hr><h3>الگوهای تأیید و بازیابی رمز عبور</h3><label>کد الگوی تأیید پیامک<input name="sms_pattern_verification" dir="ltr" value="' . e($settings['sms_pattern_verification'] ?? '') . '" /></label><p class="muted">پارامتر اجباری پترن: verification-code</p><p class="muted">برای امنیت، رمز جدید از طریق پیامک ارسال نمی‌شود و پس از تغییر رمز نیز پیامک اعلان ارسال نخواهد شد.</p><h3>اعلان پیامکی مدیر</h3><label>شماره موبایل مدیر<input name="sms_admin_phone" type="tel" dir="ltr" value="' . e($settings['sms_admin_phone'] ?? '') . '" placeholder="0912..." /></label><p class="muted">کد پترن و پارامترها را دقیقاً مطابق پترن‌های ساخته‌شده در IPPanel وارد کنید. در مقدار پارامترها می‌توانید از متغیرهای داخل آکولاد استفاده کنید.</p><p class="muted">نام پارامترهای این پترن باید دقیقاً fullname و mobile-number باشد.</p><label>کد پترن ثبت‌نام<input name="sms_pattern_register" dir="ltr" value="' . e($settings['sms_pattern_register'] ?? '') . '" /></label><label>پارامترهای ثبت‌نام (JSON)<textarea name="sms_params_register" dir="ltr" rows="3">' . e($settings['sms_params_register'] ?? '') . '</textarea></label><p class="muted">نام پارامترهای این پترن باید دقیقاً order-id، service-name، quantity و amount باشد.</p><label>کد پترن سفارش جدید<input name="sms_pattern_order" dir="ltr" value="' . e($settings['sms_pattern_order'] ?? '') . '" /></label><label>پارامترهای سفارش (JSON)<textarea name="sms_params_order" dir="ltr" rows="4">' . e($settings['sms_params_order'] ?? '') . '</textarea></label><label>کد پترن تیکت جدید<input name="sms_pattern_ticket" dir="ltr" value="' . e($settings['sms_pattern_ticket'] ?? '') . '" /></label><label>پارامترهای تیکت (JSON)<textarea name="sms_params_ticket" dir="ltr" rows="4">' . e($settings['sms_params_ticket'] ?? '') . '</textarea></label><label>شناسه دفترچه IPPanel (خالی بماند تا خودکار ساخته شود)<input name="ippanel_phonebook_id" dir="ltr" value="' . e($settings['ippanel_phonebook_id'] ?? '') . '" /></label><button>ذخیره تنظیمات پیامک</button></form></details></section>';
    } else {
        $homeTitle = '';
        try {
            $homeTitle = (string)db()->query("SELECT setting_value FROM site_settings WHERE setting_key='site_title'")->fetchColumn();
        } catch (Throwable $e) {
        }
        $homeTitle = trim($homeTitle) !== '' ? trim($homeTitle) : (string)app_name();
        $homeTitleHtml = e($homeTitle);
        $body = '<section class="home-hero"><div class="home-hero-art" aria-hidden="true"><div class="hero-phone"><div class="phone-top">Instagram</div><div class="phone-screen"><span>♡</span><span>⌕</span><span>＋</span><span>♙</span></div></div><span class="hero-emoji hero-emoji-one">😍</span><span class="hero-emoji hero-emoji-two">😎</span><span class="hero-bubble">♥ ۱۰۰+</span><span class="hero-bubble hero-bubble-two">✦</span></div><div class="home-hero-content"><h1><span>' . $homeTitleHtml . '؛</span> پلتفرم خرید<br>فالوور ایرانی و ارزان اینستاگرام</h1><p>' . $homeTitleHtml . '، مرجع خرید خدمات شبکه‌های اجتماعی با ارائه بهترین خدمات و قیمت مناسب است. افزایش محبوبیت اکانت شما را تضمین می‌کنیم.</p><a class="home-hero-button" href="?p=rules">قوانین و مقررات</a></div></section><section class="home-benefits"><h2>چرا ' . $homeTitleHtml . '؟</h2><p class="home-benefits-subtitle">چرا ' . $homeTitleHtml . ' را انتخاب می‌کنید</p><div class="home-benefit-grid"><article class="home-benefit"><span class="benefit-icon benefit-wallet">▣</span><h3>ارزان‌ترین قیمت</h3><p>' . $homeTitleHtml . ' مرجع خرید فالوور و لایک ایرانی و غیره می‌باشد و با یک جستجوی ساده می‌توانید صحت این ادعا را بررسی کنید.</p></article><article class="home-benefit"><span class="benefit-icon benefit-lock">♙</span><h3>بدون نیاز به پسورد</h3><p>تمامی خدمات ' . $homeTitleHtml . ' بدون نیاز به پسورد انجام می‌شوند و شما با خیال راحت می‌توانید برای خود یا دوستانتان سفارش ثبت کنید.</p></article><article class="home-benefit"><span class="benefit-icon benefit-truck">➜</span><h3>انجام سریع سفارشات</h3><p>پس از پرداخت، تمام سفارشات در ' . $homeTitleHtml . ' پردازش و در کمترین زمان ممکن انجام می‌شود.</p></article><article class="home-benefit"><span class="benefit-icon benefit-support">▣</span><h3>پشتیبانی ۲۴ ساعته</h3><p>شما می‌توانید در هر ساعت از شبانه‌روز از طریق تیکت با ما در ارتباط باشید.</p></article></div></section>';
    }
    $siteTitle = null;
    try {
        $siteTitle = db()->query("SELECT setting_value FROM site_settings WHERE setting_key='site_title'")->fetchColumn();
    } catch (Throwable $e) {
    }
    layout($siteTitle ?: app_name(), $body);
}
function table(array $rows, array $cols): string
{
    if (!$rows) return '<p class="muted">موردی برای نمایش وجود ندارد.</p>';
    $statusLabels = ['pending' => 'در انتظار', 'processing' => 'در حال انجام', 'completed' => 'تکمیل‌شده', 'partial' => 'تکمیل ناقص', 'canceled' => 'لغوشده', 'waiting' => 'در انتظار پاسخ', 'answered' => 'پاسخ داده‌شده', 'closed' => 'بسته‌شده', 'initiated' => 'در انتظار پرداخت', 'paid' => 'پرداخت‌شده', 'failed' => 'ناموفق', 'sent' => 'ارسال‌شده', 'queued' => 'در صف ارسال', 'refunded' => 'بازپرداخت‌شده'];
    $h = '<div class="tablewrap"><table><thead><tr>';
    foreach ($cols as $k => $v) $h .= '<th>' . e($v) . '</th>';
    $h .= '</tr></thead><tbody>';
    foreach ($rows as $r) {
        $h .= '<tr>';
        foreach ($cols as $k => $v) {
            $val = $r[$k] ?? '';
            if (in_array($k, ['price', 'amount', 'balance'], true) && is_numeric($val)) $val = number_format((float)$val, 0, '.', ',');
            if (in_array($k, ['created_at', 'updated_at', 'sent_at'], true) && $val !== '') $val = jalali_datetime($val);
            if ($k === 'status' && $val !== '') {
                $status = (string)$val;
                $label = $statusLabels[$status] ?? $status;
                $h .= '<td><span class="status-badge status-' . e(preg_replace('/[^a-z0-9_-]/i', '', $status)) . '">' . e($label) . '</span></td>';
                continue;
            }
            $h .= '<td>' . e($val) . '</td>';
        }
        $h .= '</tr>';
    }
    return $h . '</tbody></table></div>';
}
