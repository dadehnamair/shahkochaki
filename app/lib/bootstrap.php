<?php
declare(strict_types=1);

const LANGS = ['en', 'fa', 'ar', 'tr'];
const RTL_LANGS = ['fa', 'ar'];
const LANG_NAMES = ['en' => 'English', 'fa' => 'فارسی', 'ar' => 'العربية', 'tr' => 'Türkçe'];

function env(string $key, ?string $default = null): ?string
{
    $v = getenv($key);
    return ($v === false || $v === '') ? $default : $v;
}

function e($s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function data_dir(): string
{
    return rtrim(env('DATA_DIR', '/var/www/data'), '/');
}

function uploads_dir(): string
{
    return rtrim(env('UPLOADS_DIR', dirname(__DIR__, 2) . '/uploads'), '/');
}

// ---------- محتوا ----------

function content_file(): string
{
    $p = data_dir() . '/content.json';
    return is_file($p) ? $p : dirname(__DIR__) . '/defaults/content.json';
}

function load_content(): array
{
    $c = json_decode((string) file_get_contents(content_file()), true);
    return is_array($c) ? $c : [];
}

/** خواندن، تغییر و ذخیره‌ی اتمیک با قفل؛ $fn آرایه را می‌گیرد و آرایه‌ی جدید برمی‌گرداند. */
function update_content(callable $fn): void
{
    $dir = data_dir();
    if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
        throw new RuntimeException('data dir not writable');
    }
    $lock = fopen($dir . '/.lock', 'c');
    flock($lock, LOCK_EX);
    try {
        $new = $fn(load_content());
        $json = json_encode($new, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        $target = $dir . '/content.json';
        if (is_file($target)) {
            copy($target, $dir . '/content.bak.json');
        }
        $tmp = $dir . '/content.' . bin2hex(random_bytes(4)) . '.tmp';
        file_put_contents($tmp, $json);
        chmod($tmp, 0640);
        rename($tmp, $target);
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

/** مقدار چندزبانه؛ اگر زبان خالی بود به انگلیسی برمی‌گردد. */
function ml($v, string $lang): string
{
    if (!is_array($v)) {
        return (string) $v;
    }
    $t = trim((string) ($v[$lang] ?? ''));
    return $t !== '' ? (string) $v[$lang] : (string) ($v['en'] ?? '');
}

// ---------- رابط کاربری ----------

function ui_strings(): array
{
    static $s;
    return $s ??= require __DIR__ . '/i18n.php';
}

function ui(string $key, string $lang): string
{
    $row = ui_strings()[$key] ?? null;
    if (!$row) {
        return $key;
    }
    $i = array_search($lang, LANGS, true);
    $v = $row[$i] ?? '';
    return $v !== '' ? $v : $row[0];
}

/** «الف|ب» → الف <span>ب</span> */
function ui_span(string $key, string $lang): string
{
    [$a, $b] = array_pad(explode('|', ui($key, $lang), 2), 2, '');
    return e($a) . ($b !== '' ? ' <span>' . e($b) . '</span>' : '');
}

// ---------- URL و مسیر ----------

/** فقط http(s)، mailto، tel یا مسیر نسبی؛ هر چیز دیگر (javascript: و ...) رد می‌شود. */
function safe_url(string $u): string
{
    $u = trim($u);
    if ($u === '') {
        return '';
    }
    if (preg_match('~^(https?://|mailto:|tel:|//)~i', $u)) {
        return $u;
    }
    if (preg_match('~^[a-z][a-z0-9+.\-]*:~i', $u)) {
        return '';
    }
    return $u;
}

/** مسیر فایل/تصویر: نسبی به ریشه‌ی سایت یا URL کامل. */
function asset(string $p): string
{
    $p = safe_url($p);
    if ($p === '' || preg_match('~^(https?:)?//~i', $p)) {
        return $p;
    }
    return '/' . ltrim($p, '/');
}

function is_https(): bool
{
    return (($_SERVER['HTTPS'] ?? '') === 'on')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

function valid_icon(string $c): bool
{
    return (bool) preg_match('/^[a-z0-9 \-]{0,60}$/i', $c);
}

/** آدرس فایل ثابت همراه با نسخه (mtime) تا کش بلندمدت امن باشد. */
function versioned(string $p): string
{
    $file = dirname(__DIR__, 2) . '/' . ltrim($p, '/');
    return '/' . ltrim($p, '/') . (is_file($file) ? '?v=' . filemtime($file) : '');
}
