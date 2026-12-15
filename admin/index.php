<?php
declare(strict_types=1);

require __DIR__ . '/lib.php';
require __DIR__ . '/licenses.php';

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob: https:; style-src 'self'; script-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');

session_name('admin_sid');
session_set_cookie_params(['path' => '/admin', 'httponly' => true, 'samesite' => 'Strict', 'secure' => is_https()]);
session_start();

$self = '/admin/';
$redirect = function (string $to) use ($self): never {
    header('Location: ' . $self . $to, true, 303);
    exit;
};

function page(string $title, string $body, ?array $nav = null): void
{
    $flash = '';
    foreach ($_SESSION['flash'] ?? [] as [$t, $m]) {
        $flash .= '<div class="alert ' . e($t) . '">' . e($m) . '</div>';
    }
    unset($_SESSION['flash']);
    echo '<!DOCTYPE html><html lang="fa" dir="rtl"><head><meta charset="UTF-8" /><meta name="viewport" content="width=device-width, initial-scale=1" />'
        . '<meta name="robots" content="noindex, nofollow" /><title>' . e($title) . ' | پنل</title>'
        . '<link rel="stylesheet" href="/admin/assets/admin.css" /></head><body>';
    if ($nav !== null) {
        echo '<aside class="side"><div class="brand">پنل مدیریت</div><nav>' . implode('', $nav) . '</nav>'
            . '<form method="post" action="/admin/?p=logout"><input type="hidden" name="_csrf" value="' . e(csrf_token()) . '" /><button class="btn sm" type="submit">خروج</button></form></aside>';
    }
    echo '<main class="main"><h1>' . e($title) . '</h1>' . $flash . $body . '</main><script src="/admin/assets/admin.js" defer></script></body></html>';
}

// ---------- ورود ----------
if (!admin_configured()) {
    http_response_code(503);
    page('پنل غیرفعال است', '<div class="alert err">برای فعال‌سازی، <code>ADMIN_PASSWORD_HASH</code> (یا <code>ADMIN_PASSWORD</code>) را در فایل .env تنظیم کنید.</div>');
    exit;
}

if (empty($_SESSION['auth']) || ($_SESSION['last'] ?? 0) < time() - 7200) {
    $_SESSION = [];
    $err = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (login_blocked()) {
            http_response_code(429);
            $err = 'تلاش‌های ناموفق زیاد بود. ۱۵ دقیقه بعد دوباره امتحان کنید.';
        } elseif (admin_verify((string) ($_POST['user'] ?? ''), (string) ($_POST['pass'] ?? ''))) {
            login_record(true);
            session_regenerate_id(true);
            $_SESSION['auth'] = true;
            $_SESSION['last'] = time();
            $redirect('');
        } else {
            login_record(false);
            usleep(400000);
            $err = 'نام کاربری یا رمز عبور اشتباه است.';
        }
    }
    echo '<!DOCTYPE html><html lang="fa" dir="rtl"><head><meta charset="UTF-8" /><meta name="viewport" content="width=device-width, initial-scale=1" /><meta name="robots" content="noindex, nofollow" /><title>ورود | پنل</title><link rel="stylesheet" href="/admin/assets/admin.css" /></head><body class="login">'
        . '<form method="post" class="login-box"><h1>ورود به پنل</h1>' . ($err ? '<div class="alert err">' . e($err) . '</div>' : '')
        . '<label>نام کاربری<input name="user" autocomplete="username" dir="ltr" required autofocus /></label>'
        . '<label>رمز عبور<input type="password" name="pass" autocomplete="current-password" dir="ltr" required /></label>'
        . '<button class="btn primary" type="submit">ورود</button></form></body></html>';
    exit;
}
$_SESSION['last'] = time();

// ---------- مسیریابی ----------
$sections = sections();
$p = (string) ($_GET['p'] ?? 'dashboard');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        http_response_code(403);
        page('خطا', '<div class="alert err">نشست منقضی شد؛ صفحه را دوباره باز کنید.</div>');
        exit;
    }
    if ($p === 'logout') {
        $_SESSION = [];
        session_destroy();
        $redirect('');
    }
    if ($p === 'licenses') {
        licenses_handle_post();
        $redirect('?p=licenses');
    }
    if (isset($sections[$p])) {
        $errs = [];
        try {
            save_section($p, $sections[$p], $errs);
            flash('ok', 'ذخیره شد.');
        } catch (Throwable $t) {
            error_log('admin save: ' . $t->getMessage());
            flash('err', 'ذخیره ناموفق بود؛ دسترسی نوشتن روی پوشه‌ی data را بررسی کنید.');
        }
        foreach (array_unique($errs) as $m) {
            flash('err', $m);
        }
        $redirect('?p=' . $p);
    }
    $redirect('');
}

$nav = ['<a href="/admin/"' . ($p === 'dashboard' ? ' class="on"' : '') . '>داشبورد</a>'];
foreach ($sections as $id => $S) {
    $nav[] = '<a href="/admin/?p=' . $id . '"' . ($p === $id ? ' class="on"' : '') . '>' . e($S['title']) . '</a>';
}
$nav[] = '<a href="/admin/?p=licenses"' . ($p === 'licenses' ? ' class="on"' : '') . '>لایسنس‌ها</a>';
$nav[] = '<a href="/" target="_blank" rel="noopener">مشاهده سایت ↗</a>';

if ($p === 'licenses') {
    page('لایسنس‌ها', licenses_view(), $nav);
    exit;
}

if (isset($sections[$p])) {
    $S = $sections[$p];
    $c = load_content();
    $v = $c[$S['path']] ?? ($S['kind'] === 'list' ? [] : ($S['kind'] === 'single' ? [] : ''));
    $body = '<form method="post" enctype="multipart/form-data" class="editor"><input type="hidden" name="_csrf" value="' . e(csrf_token()) . '" />';
    if ($S['kind'] === 'single') {
        foreach ($S['fields'] as $k => $def) {
            $body .= field_html("f[$k]", $def, $v[$k] ?? '');
        }
    } elseif ($S['kind'] === 'value') {
        $body .= field_html('f[v]', $S['field'], $v);
    } else {
        $body .= '<div id="rows" data-list>';
        foreach ($v as $row) {
            $body .= row_html('rows[' . bin2hex(random_bytes(3)) . ']', $S['fields'], $row);
        }
        $body .= '</div><template id="row-tpl">' . row_html('rows[__i__]', $S['fields'], []) . '</template>'
            . '<button type="button" class="btn" data-add>+ افزودن مورد</button>';
    }
    $body .= '<div class="savebar"><button class="btn primary" type="submit">ذخیره تغییرات</button></div></form>';
    page($S['title'], $body, $nav);
    exit;
}

// ---------- داشبورد ----------
$c = load_content();
$miss = missing_translations();
$body = '<div class="cards">'
    . '<div class="card"><b>' . count($c['portfolio'] ?? []) . '</b><span>نمونه‌کار</span></div>'
    . '<div class="card"><b>' . count($c['clients'] ?? []) . '</b><span>مشتری</span></div>'
    . '<div class="card"><b>' . count($c['skills_coding'] ?? []) . '</b><span>مهارت برنامه‌نویسی</span></div>'
    . '</div><h2>ترجمه‌های ناقص (نسبت به انگلیسی)</h2><div class="cards">';
foreach (LANGS as $l) {
    $body .= '<div class="card' . ($miss[$l] ? ' warn' : '') . '"><b>' . $miss[$l] . '</b><span>' . e(LANG_NAMES[$l]) . '</span></div>';
}
$body .= '</div><p class="muted">فیلدی که برای یک زبان خالی بماند، در آن زبان با متن انگلیسی نمایش داده می‌شود.</p>';
page('داشبورد', $body, $nav);
