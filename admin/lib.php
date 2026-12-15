<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/lib/bootstrap.php';
require_once dirname(__DIR__) . '/app/lib/db.php';

// ---------- احراز هویت ----------

function admin_configured(): bool
{
    return env('ADMIN_PASSWORD_HASH') !== null || env('ADMIN_PASSWORD') !== null;
}

function admin_verify(string $user, string $pass): bool
{
    $okUser = hash_equals(env('ADMIN_USER', 'admin'), $user);
    $hash = env('ADMIN_PASSWORD_HASH');
    $okPass = $hash !== null
        ? password_verify($pass, $hash)
        : hash_equals((string) env('ADMIN_PASSWORD'), $pass);
    return $okUser && $okPass;
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/** محدودیت تلاش ورود: ۵ شکست در ۱۵ دقیقه برای هر IP. */
function login_blocked(): bool
{
    $f = data_dir() . '/login_attempts.json';
    $all = is_file($f) ? (json_decode((string) file_get_contents($f), true) ?: []) : [];
    $recent = array_filter($all[client_ip()] ?? [], fn($t) => $t > time() - 900);
    return count($recent) >= 5;
}

function login_record(bool $success): void
{
    $dir = data_dir();
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    $f = $dir . '/login_attempts.json';
    $h = fopen($f, 'c+');
    flock($h, LOCK_EX);
    $all = json_decode((string) stream_get_contents($h), true) ?: [];
    $ip = client_ip();
    if ($success) {
        unset($all[$ip]);
    } else {
        $all[$ip] = array_values(array_filter($all[$ip] ?? [], fn($t) => $t > time() - 900));
        $all[$ip][] = time();
    }
    foreach ($all as $k => $v) {
        $all[$k] = array_values(array_filter($v, fn($t) => $t > time() - 900));
        if (!$all[$k]) {
            unset($all[$k]);
        }
    }
    ftruncate($h, 0);
    rewind($h);
    fwrite($h, json_encode($all));
    flock($h, LOCK_UN);
    fclose($h);
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(24));
}

function csrf_ok(): bool
{
    return isset($_POST['_csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string) $_POST['_csrf']);
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = [$type, $msg];
}

// ---------- طرح بخش‌ها ----------

/**
 * kind: single (آرایه‌ی فیلدها) | list (آرایه‌ای از ردیف‌ها) | value (یک مقدار)
 * type فیلد: text, ml, mltext, url, image, icon, int, select, slug
 */
function sections(): array
{
    $cats = fn() => array_column(load_content()['categories'] ?? [], null, 'id');
    $catOptions = function () {
        $o = [];
        foreach (load_content()['categories'] ?? [] as $c) {
            $o[$c['id']] = ml($c['label'] ?? '', 'en') ?: $c['id'];
        }
        return $o;
    };
    $skillFields = [
        'name' => ['type' => 'ml', 'label' => 'نام مهارت'],
        'percent' => ['type' => 'int', 'label' => 'درصد (۰ تا ۱۰۰)', 'min' => 0, 'max' => 100],
    ];
    return [
        'profile' => ['title' => 'مشخصات و SEO', 'kind' => 'single', 'path' => 'profile', 'fields' => [
            'name' => ['type' => 'ml', 'label' => 'نام'],
            'headline' => ['type' => 'ml', 'label' => 'عنوان شغلی (زیر نام)'],
            'home_title' => ['type' => 'ml', 'label' => 'عنوان بزرگ صفحه اصلی'],
            'meta_title' => ['type' => 'ml', 'label' => 'عنوان SEO (title)', 'range' => [25, 65], 'hint' => 'بین ۲۵ تا ۶۵ نویسه و شامل کلمه‌ی اصلی'],
            'meta_description' => ['type' => 'mltext', 'label' => 'توضیح SEO (meta description)', 'range' => [70, 170], 'hint' => 'بین ۷۰ تا ۱۷۰ نویسه'],
            'meta_keywords' => ['type' => 'ml', 'label' => 'کلمات کلیدی'],
            'age' => ['type' => 'text', 'label' => 'سن'],
            'residence' => ['type' => 'ml', 'label' => 'محل سکونت (درباره من)'],
            'city' => ['type' => 'ml', 'label' => 'شهر (صفحه تماس)'],
            'phone' => ['type' => 'text', 'label' => 'تلفن'],
            'email' => ['type' => 'text', 'label' => 'ایمیل (نمایشی، مثلا a [at] b [dot] com)'],
            'email2' => ['type' => 'text', 'label' => 'ایمیل دوم'],
            'photo_header' => ['type' => 'image', 'label' => 'عکس هدر'],
            'photo_about' => ['type' => 'image', 'label' => 'عکس درباره من (و تصویر اشتراک‌گذاری)'],
            'logo' => ['type' => 'image', 'label' => 'لوگو'],
        ]],
        'settings' => ['title' => 'تنظیمات سایت', 'kind' => 'single', 'path' => 'settings', 'fields' => [
            'default_lang' => ['type' => 'select', 'label' => 'زبان پیش‌فرض (آدرس /)', 'options' => fn() => LANG_NAMES],
            'site_url' => ['type' => 'url', 'label' => 'آدرس سایت (برای canonical و sitemap)'],
            'cv_url' => ['type' => 'url', 'label' => 'آدرس فایل رزومه (PDF)'],
            'copyright_from' => ['type' => 'text', 'label' => 'سال شروع کپی‌رایت'],
        ]],
        'about' => ['title' => 'متن درباره من', 'kind' => 'value', 'path' => 'about',
            'field' => ['type' => 'mltext', 'label' => 'متن (هر خط = یک سطر)', 'rows' => 12]],
        'summary' => ['title' => 'خلاصه رزومه', 'kind' => 'value', 'path' => 'summary',
            'field' => ['type' => 'mltext', 'label' => 'متن (هر خط = یک سطر)', 'rows' => 8]],
        'subtitles' => ['title' => 'زیرعنوان‌های چرخان صفحه اصلی', 'kind' => 'list', 'path' => 'subtitles', 'primary' => 'text',
            'fields' => ['text' => ['type' => 'ml', 'label' => 'متن']]],
        'services' => ['title' => 'خدمات (من چه می‌کنم)', 'kind' => 'list', 'path' => 'services', 'primary' => 'title', 'fields' => [
            'icon' => ['type' => 'icon', 'label' => 'آیکون (کلاس FontAwesome/Linearicons، مثل fas fa-code)'],
            'title' => ['type' => 'ml', 'label' => 'عنوان'],
        ]],
        'stats' => ['title' => 'آمار (Fun Facts)', 'kind' => 'list', 'path' => 'stats', 'primary' => 'label', 'fields' => [
            'icon' => ['type' => 'icon', 'label' => 'آیکون'],
            'label' => ['type' => 'ml', 'label' => 'عنوان'],
            'value' => ['type' => 'text', 'label' => 'مقدار (مثل 90+)'],
        ]],
        'experience' => ['title' => 'سوابق کاری', 'kind' => 'list', 'path' => 'experience', 'primary' => 'title', 'fields' => [
            'period' => ['type' => 'ml', 'label' => 'بازه زمانی'],
            'company' => ['type' => 'ml', 'label' => 'شرکت'],
            'title' => ['type' => 'ml', 'label' => 'عنوان شغلی'],
            'text' => ['type' => 'mltext', 'label' => 'توضیح', 'rows' => 3],
        ]],
        'skills_design' => ['title' => 'مهارت‌های طراحی', 'kind' => 'list', 'path' => 'skills_design', 'primary' => 'name', 'fields' => $skillFields],
        'skills_coding' => ['title' => 'مهارت‌های برنامه‌نویسی', 'kind' => 'list', 'path' => 'skills_coding', 'primary' => 'name', 'fields' => $skillFields],
        'skills_other' => ['title' => 'مهارت‌های دیگر', 'kind' => 'list', 'path' => 'skills_other', 'primary' => 'name', 'fields' => $skillFields],
        'knowledges' => ['title' => 'دانش‌ها', 'kind' => 'list', 'path' => 'knowledges', 'primary' => 'text',
            'fields' => ['text' => ['type' => 'ml', 'label' => 'عنوان']]],
        'categories' => ['title' => 'دسته‌بندی نمونه‌کارها', 'kind' => 'list', 'path' => 'categories', 'primary' => 'id', 'fields' => [
            'id' => ['type' => 'slug', 'label' => 'شناسه (حروف کوچک انگلیسی/عدد/_، مثل web_application)'],
            'label' => ['type' => 'ml', 'label' => 'عنوان'],
        ]],
        'portfolio' => ['title' => 'نمونه‌کارها', 'kind' => 'list', 'path' => 'portfolio', 'primary' => 'title', 'fields' => [
            'title' => ['type' => 'ml', 'label' => 'عنوان'],
            'category' => ['type' => 'select', 'label' => 'دسته', 'options' => $catOptions],
            'icon' => ['type' => 'icon', 'label' => 'آیکون'],
            'image' => ['type' => 'image', 'label' => 'تصویر'],
            'url' => ['type' => 'url', 'label' => 'لینک پروژه'],
        ]],
        'clients' => ['title' => 'مشتریان', 'kind' => 'list', 'path' => 'clients', 'primary' => 'name', 'fields' => [
            'name' => ['type' => 'text', 'label' => 'نام'],
            'url' => ['type' => 'url', 'label' => 'لینک'],
            'logo' => ['type' => 'image', 'label' => 'لوگو'],
        ]],
        'media' => ['title' => 'رسانه', 'kind' => 'list', 'path' => 'media', 'primary' => 'title', 'fields' => [
            'title' => ['type' => 'ml', 'label' => 'عنوان'],
            'category' => ['type' => 'ml', 'label' => 'دسته'],
            'date' => ['type' => 'text', 'label' => 'تاریخ'],
            'image' => ['type' => 'image', 'label' => 'تصویر'],
            'url' => ['type' => 'url', 'label' => 'لینک (یا #)'],
        ]],
        'social' => ['title' => 'شبکه‌های اجتماعی', 'kind' => 'list', 'path' => 'social', 'primary' => 'url', 'fields' => [
            'icon' => ['type' => 'icon', 'label' => 'آیکون (مثل fab fa-telegram)'],
            'url' => ['type' => 'url', 'label' => 'لینک'],
        ]],
    ];
}

// ---------- رندر فیلدها ----------

function field_html(string $name, array $def, $val): string
{
    $type = $def['type'];
    $label = e($def['label']);
    $hint = isset($def['hint']) ? '<small class="hint">' . e($def['hint']) . '</small>' : '';
    $range = isset($def['range']) ? ' data-min="' . (int) $def['range'][0] . '" data-max="' . (int) $def['range'][1] . '"' : '';
    $out = '<div class="field"><span class="lbl">' . $label . '</span>' . $hint;

    switch ($type) {
        case 'ml':
        case 'mltext':
            $val = is_array($val) ? $val : ['en' => (string) $val];
            foreach (LANGS as $l) {
                $v = e($val[$l] ?? '');
                $dir = in_array($l, RTL_LANGS, true) ? 'rtl' : 'ltr';
                $out .= '<label class="ml"><span class="lg">' . strtoupper($l) . '</span>';
                if ($type === 'ml') {
                    $out .= '<input type="text" name="' . e($name) . '[' . $l . ']" value="' . $v . '" dir="' . $dir . '"' . $range . ' />';
                } else {
                    $out .= '<textarea name="' . e($name) . '[' . $l . ']" rows="' . (int) ($def['rows'] ?? 4) . '" dir="' . $dir . '"' . $range . '>' . $v . '</textarea>';
                }
                $out .= '</label>';
            }
            break;
        case 'select':
            $opts = ($def['options'])();
            $out .= '<select name="' . e($name) . '">';
            foreach ($opts as $k => $t) {
                $out .= '<option value="' . e($k) . '"' . ((string) $k === (string) $val ? ' selected' : '') . '>' . e($t) . '</option>';
            }
            $out .= '</select>';
            break;
        case 'image':
            $out .= '<div class="img-row">';
            if ($val) {
                $out .= '<img class="thumb" src="' . e(asset((string) $val)) . '" alt="" />';
            }
            $out .= '<div><input type="text" name="' . e($name) . '" value="' . e((string) $val) . '" dir="ltr" placeholder="img/… یا https://…" />'
                . '<input type="file" name="' . e(preg_replace('/\]$/', '__file]', $name)) . '" accept="image/jpeg,image/png,image/webp,image/gif" /></div></div>';
            break;
        case 'int':
            $out .= '<input type="number" name="' . e($name) . '" value="' . e((string) $val) . '" min="' . (int) ($def['min'] ?? 0) . '" max="' . (int) ($def['max'] ?? 100) . '" />';
            break;
        default: // text, url, icon, slug
            $dir = in_array($type, ['url', 'icon', 'slug'], true) ? 'ltr' : 'auto';
            $out .= '<input type="text" name="' . e($name) . '" value="' . e((string) $val) . '" dir="' . $dir . '"' . $range . ' />';
    }
    return $out . '</div>';
}

function row_html(string $prefix, array $fields, array $row): string
{
    $h = '<div class="row-card" data-row><div class="row-tools">'
        . '<button type="button" data-act="up" title="بالا">↑</button>'
        . '<button type="button" data-act="down" title="پایین">↓</button>'
        . '<button type="button" data-act="del" class="danger" title="حذف">✕</button></div>';
    foreach ($fields as $k => $def) {
        $h .= field_html($prefix . '[' . $k . ']', $def, $row[$k] ?? ($def['type'] === 'int' ? 0 : ''));
    }
    return $h . '</div>';
}

// ---------- پاک‌سازی ورودی ----------

function clean_str($v, int $max, bool $multiline = false): string
{
    $v = is_string($v) ? $v : '';
    $v = str_replace("\0", '', $v);
    $v = $multiline ? str_replace(["\r\n", "\r"], "\n", $v) : preg_replace('/\s+/u', ' ', $v);
    $v = trim((string) $v);
    return mb_substr($v, 0, $max);
}

/** مسیر فایل آپلودشده برای فیلدی با نام تو در تو (مثلا rows[3][image__file]). */
function upload_info(array $path, string $key): ?array
{
    $root = array_shift($path);
    if (!isset($_FILES[$root])) {
        return null;
    }
    $info = [];
    foreach (['name', 'tmp_name', 'error', 'size'] as $f) {
        $node = $_FILES[$root][$f] ?? null;
        foreach ($path as $p) {
            $node = is_array($node) ? ($node[$p] ?? null) : null;
        }
        $node = is_array($node) ? ($node[$key] ?? null) : null;
        if ($node === null) {
            return null;
        }
        $info[$f] = $node;
    }
    return ($info['error'] === UPLOAD_ERR_NO_FILE) ? null : $info;
}

function save_upload(array $info, array &$errs): ?string
{
    if ($info['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($info['tmp_name'])) {
        $errs[] = 'آپلود تصویر ناموفق بود.';
        return null;
    }
    if ($info['size'] > 5 * 1024 * 1024) {
        $errs[] = 'حجم تصویر بیش از ۵ مگابایت است.';
        return null;
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($info['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'][$mime] ?? null;
    if ($ext === null || @getimagesize($info['tmp_name']) === false) {
        $errs[] = 'فقط تصویر JPG، PNG، WebP یا GIF مجاز است.';
        return null;
    }
    $dir = uploads_dir();
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        $errs[] = 'پوشه‌ی uploads قابل نوشتن نیست.';
        return null;
    }
    $name = bin2hex(random_bytes(8));
    // تبدیل به WebP (کوچک‌تر) و محدود کردن ابعاد؛ GIF دست‌نخورده می‌ماند
    if ($ext !== 'gif' && function_exists('imagewebp') && ($img = @imagecreatefromstring((string) file_get_contents($info['tmp_name'])))) {
        $w = imagesx($img);
        $h = imagesy($img);
        if (max($w, $h) > 2000) {
            $img = imagescale($img, $w >= $h ? 2000 : (int) round($w * 2000 / $h), $w >= $h ? (int) round($h * 2000 / $w) : 2000);
        }
        imagepalettetotruecolor($img);
        imagealphablending($img, true);
        imagesavealpha($img, true);
        if (imagewebp($img, "$dir/$name.webp", 82)) {
            return "uploads/$name.webp";
        }
    }
    $dest = "$dir/$name.$ext";
    if (!move_uploaded_file($info['tmp_name'], $dest)) {
        $errs[] = 'ذخیره‌ی تصویر ناموفق بود.';
        return null;
    }
    chmod($dest, 0644);
    return "uploads/$name.$ext";
}

function clean_field(array $def, $raw, array $filePath, string $key, array &$errs)
{
    switch ($def['type']) {
        case 'ml':
        case 'mltext':
            $multi = $def['type'] === 'mltext';
            $out = [];
            foreach (LANGS as $l) {
                $out[$l] = clean_str(is_array($raw) ? ($raw[$l] ?? '') : '', $multi ? 8000 : 500, $multi);
            }
            return $out;
        case 'url':
            $v = clean_str($raw, 1000);
            $s = safe_url($v);
            if ($v !== '' && $s === '') {
                $errs[] = "لینک نامعتبر حذف شد: $v";
            }
            return $s;
        case 'icon':
            $v = clean_str($raw, 60);
            if (!valid_icon($v)) {
                $errs[] = "کلاس آیکون نامعتبر است: $v";
                return '';
            }
            return $v;
        case 'slug':
            $v = strtolower(clean_str($raw, 40));
            return preg_replace('/[^a-z0-9_]/', '', $v);
        case 'int':
            return max((int) ($def['min'] ?? 0), min((int) ($def['max'] ?? 100), (int) $raw));
        case 'select':
            $opts = ($def['options'])();
            $v = clean_str($raw, 100);
            return array_key_exists($v, $opts) ? $v : (string) array_key_first($opts);
        case 'image':
            $v = clean_str($raw, 500);
            if (($up = upload_info($filePath, $key . '__file')) !== null) {
                $saved = save_upload($up, $errs);
                if ($saved !== null) {
                    return $saved;
                }
            }
            if ($v !== '' && (str_contains($v, '..') || !preg_match('~^(https?://[^\s"\'<>]+|[A-Za-z0-9_\-./]+)$~', $v))) {
                $errs[] = "مسیر تصویر نامعتبر است: $v";
                return '';
            }
            return $v;
        default:
            return clean_str($raw, (int) ($def['max'] ?? 500));
    }
}

function clean_row(array $fields, array $raw, array $filePath, array &$errs): array
{
    $row = [];
    foreach ($fields as $k => $def) {
        $row[$k] = clean_field($def, $raw[$k] ?? null, $filePath, $k, $errs);
    }
    return $row;
}

function row_is_empty($v): bool
{
    return is_array($v) ? !array_filter($v, fn($x) => trim((string) $x) !== '') : trim((string) $v) === '';
}

function save_section(string $id, array $S, array &$errs): void
{
    update_content(function (array $c) use ($S, &$errs) {
        $path = $S['path'];
        switch ($S['kind']) {
            case 'single':
                $raw = is_array($_POST['f'] ?? null) ? $_POST['f'] : [];
                $c[$path] = array_merge($c[$path] ?? [], clean_row($S['fields'], $raw, ['f'], $errs));
                break;
            case 'value':
                $raw = is_array($_POST['f'] ?? null) ? $_POST['f'] : [];
                $c[$path] = clean_field($S['field'], $raw['v'] ?? [], ['f'], 'v', $errs);
                break;
            case 'list':
                $rows = [];
                foreach (is_array($_POST['rows'] ?? null) ? $_POST['rows'] : [] as $i => $raw) {
                    if (!is_array($raw)) {
                        continue;
                    }
                    $row = clean_row($S['fields'], $raw, ['rows', (string) $i], $errs);
                    if (!row_is_empty($row[$S['primary']])) {
                        $rows[] = $row;
                    }
                }
                $c[$path] = $rows;
                break;
        }
        return $c;
    });
}

/** تعداد فیلدهای چندزبانه‌ی خالی در هر زبان (برای داشبورد). */
function missing_translations(): array
{
    $c = load_content();
    $miss = array_fill_keys(LANGS, 0);
    $check = function ($v) use (&$miss) {
        if (is_array($v) && isset($v['en'])) {
            if (trim((string) $v['en']) === '') {
                return;
            }
            foreach (LANGS as $l) {
                if (trim((string) ($v[$l] ?? '')) === '') {
                    $miss[$l]++;
                }
            }
        }
    };
    foreach (sections() as $S) {
        $v = $c[$S['path']] ?? null;
        if ($v === null) {
            continue;
        }
        if ($S['kind'] === 'value') {
            $check($v);
        } elseif ($S['kind'] === 'single') {
            foreach ($S['fields'] as $k => $d) {
                $check($v[$k] ?? null);
            }
        } else {
            foreach ($v as $row) {
                foreach ($S['fields'] as $k => $d) {
                    $check($row[$k] ?? null);
                }
            }
        }
    }
    return $miss;
}
