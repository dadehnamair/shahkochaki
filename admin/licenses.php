<?php
declare(strict_types=1);

const LICENSE_STATUSES = ['active' => 'فعال', 'suspended' => 'معلق', 'revoked' => 'لغو شده', 'expired' => 'منقضی'];
const LICENSES_PER_PAGE = 25;

function generate_license_key(): string
{
    return strtoupper(implode('-', str_split(bin2hex(random_bytes(10)), 4)));
}

function license_input(array &$errs): ?array
{
    $product = clean_str($_POST['product'] ?? '', 191);
    $domain = clean_str($_POST['domain'] ?? '', 255) ?: '*';
    $status = $_POST['status'] ?? 'active';
    $date = (string) ($_POST['expires_at'] ?? '');
    $key = strtoupper(clean_str($_POST['license_key'] ?? '', 191));

    if ($product === '') {
        $errs[] = 'نام محصول الزامی است.';
    }
    if (!isset(LICENSE_STATUSES[$status])) {
        $errs[] = 'وضعیت نامعتبر است.';
    }
    $d = DateTime::createFromFormat('!Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date) {
        $errs[] = 'تاریخ انقضا نامعتبر است.';
    }
    if ($key !== '' && !preg_match('/^[A-Z0-9\-_]{6,191}$/', $key)) {
        $errs[] = 'کلید لایسنس فقط می‌تواند حروف بزرگ انگلیسی، عدد، - و _ باشد.';
    }
    if ($errs) {
        return null;
    }
    return [
        'license_key' => $key,
        'product' => $product,
        'domain' => $domain,
        'status' => $status,
        'pro' => empty($_POST['pro']) ? 0 : 1,
        'expires_at' => $date . ' 23:59:59',
    ];
}

function licenses_handle_post(): void
{
    $act = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    $errs = [];
    try {
        $db = db();
        if ($act === 'create' || $act === 'update') {
            $v = license_input($errs);
            if ($v === null) {
                foreach ($errs as $e) {
                    flash('err', $e);
                }
                return;
            }
            if ($act === 'create') {
                $v['license_key'] = $v['license_key'] ?: generate_license_key();
                $db->prepare('INSERT INTO licenses (license_key, product, domain, status, pro, expires_at) VALUES (?,?,?,?,?,?)')
                    ->execute([$v['license_key'], $v['product'], $v['domain'], $v['status'], $v['pro'], $v['expires_at']]);
                flash('ok', 'لایسنس ساخته شد: ' . $v['license_key']);
            } else {
                $db->prepare('UPDATE licenses SET product=?, domain=?, status=?, pro=?, expires_at=? WHERE id=?')
                    ->execute([$v['product'], $v['domain'], $v['status'], $v['pro'], $v['expires_at'], $id]);
                flash('ok', 'لایسنس ذخیره شد.');
            }
        } elseif ($act === 'delete') {
            $db->prepare('DELETE FROM licenses WHERE id=?')->execute([$id]);
            flash('ok', 'لایسنس حذف شد.');
        } elseif ($act === 'toggle') {
            $db->prepare("UPDATE licenses SET status = CASE WHEN status='active' THEN 'suspended' ELSE 'active' END WHERE id=?")->execute([$id]);
            flash('ok', 'وضعیت تغییر کرد.');
        }
    } catch (PDOException $e) {
        error_log('licenses: ' . $e->getMessage());
        $dup = in_array($e->getCode(), ['23000', 23000], true);
        flash('err', $dup ? 'این کلید لایسنس قبلاً وجود دارد.' : 'خطای دیتابیس؛ لاگ سرور را بررسی کنید.');
    }
}

function license_form(?array $l, string $action): string
{
    $exp = $l ? substr((string) $l['expires_at'], 0, 10) : date('Y-m-d', strtotime('+1 year'));
    $h = '<form method="post" class="lic-form"><input type="hidden" name="_csrf" value="' . e(csrf_token()) . '" />'
        . '<input type="hidden" name="action" value="' . $action . '" />';
    if ($l) {
        $h .= '<input type="hidden" name="id" value="' . (int) $l['id'] . '" />';
    }
    $h .= '<label>محصول<input name="product" required value="' . e($l['product'] ?? '') . '" dir="ltr" /></label>'
        . '<label>دامنه (* = همه)<input name="domain" value="' . e($l['domain'] ?? '*') . '" dir="ltr" /></label>'
        . '<label>انقضا<input type="date" name="expires_at" required value="' . e($exp) . '" /></label>'
        . '<label>وضعیت<select name="status">';
    foreach (LICENSE_STATUSES as $k => $t) {
        $h .= '<option value="' . $k . '"' . (($l['status'] ?? 'active') === $k ? ' selected' : '') . '>' . $t . '</option>';
    }
    $h .= '</select></label><label class="chk"><input type="checkbox" name="pro" value="1"' . (!empty($l['pro']) ? ' checked' : '') . ' /> نسخه Pro</label>';
    if (!$l) {
        $h .= '<label>کلید (خالی = خودکار)<input name="license_key" dir="ltr" placeholder="AUTO" /></label>';
    }
    return $h . '<button class="btn primary" type="submit">' . ($l ? 'ذخیره' : 'ساخت لایسنس') . '</button></form>';
}

function licenses_view(): string
{
    $q = clean_str($_GET['q'] ?? '', 100);
    $st = (string) ($_GET['status'] ?? '');
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $edit = (int) ($_GET['edit'] ?? 0);

    try {
        $db = db();
        $where = [];
        $args = [];
        if ($q !== '') {
            $where[] = '(license_key LIKE ? OR product LIKE ? OR domain LIKE ?)';
            array_push($args, "%$q%", "%$q%", "%$q%");
        }
        if (isset(LICENSE_STATUSES[$st])) {
            $where[] = 'status = ?';
            $args[] = $st;
        }
        $w = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $count = $db->prepare("SELECT COUNT(*) FROM licenses $w");
        $count->execute($args);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / LICENSES_PER_PAGE));
        $page = min($page, $pages);
        $off = ($page - 1) * LICENSES_PER_PAGE;
        $stmt = $db->prepare("SELECT * FROM licenses $w ORDER BY id DESC LIMIT " . LICENSES_PER_PAGE . " OFFSET $off");
        $stmt->execute($args);
        $rows = $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log('licenses view: ' . $e->getMessage());
        return '<div class="alert err">اتصال به دیتابیس یا جدول <code>licenses</code> ممکن نیست. مقادیر DB_* در .env و وضعیت کانتینر db را بررسی کنید.</div>';
    }

    $h = '<h2>ساخت لایسنس جدید</h2>' . license_form(null, 'create');
    $h .= '<h2>لایسنس‌ها <small>(' . $total . ')</small></h2>'
        . '<form method="get" class="filters"><input type="hidden" name="p" value="licenses" />'
        . '<input name="q" value="' . e($q) . '" placeholder="جستجو: کلید، محصول، دامنه" dir="ltr" /><select name="status"><option value="">همه‌ی وضعیت‌ها</option>';
    foreach (LICENSE_STATUSES as $k => $t) {
        $h .= '<option value="' . $k . '"' . ($st === $k ? ' selected' : '') . '>' . $t . '</option>';
    }
    $h .= '</select><button class="btn" type="submit">فیلتر</button></form>';

    $h .= '<div class="table-wrap"><table class="tbl"><thead><tr><th>کلید</th><th>محصول</th><th>دامنه</th><th>وضعیت</th><th>Pro</th><th>انقضا</th><th>آخرین بررسی</th><th></th></tr></thead><tbody>';
    foreach ($rows as $r) {
        $expired = strtotime((string) $r['expires_at']) < time();
        $h .= '<tr><td dir="ltr"><code>' . e($r['license_key']) . '</code></td><td dir="ltr">' . e($r['product']) . '</td><td dir="ltr">' . e($r['domain']) . '</td>'
            . '<td><span class="badge ' . e($r['status']) . '">' . e(LICENSE_STATUSES[$r['status']] ?? $r['status']) . '</span>' . ($expired ? ' <span class="badge expired">منقضی</span>' : '') . '</td>'
            . '<td>' . (!empty($r['pro']) ? '✓' : '') . '</td><td dir="ltr">' . e(substr((string) $r['expires_at'], 0, 10)) . '</td>'
            . '<td dir="ltr">' . e((string) ($r['last_check'] ?? '—')) . '</td><td class="acts">'
            . '<a class="btn sm" href="?p=licenses&edit=' . (int) $r['id'] . '#edit">ویرایش</a>'
            . '<form method="post"><input type="hidden" name="_csrf" value="' . e(csrf_token()) . '" /><input type="hidden" name="action" value="toggle" /><input type="hidden" name="id" value="' . (int) $r['id'] . '" /><button class="btn sm" type="submit">' . ($r['status'] === 'active' ? 'تعلیق' : 'فعال‌سازی') . '</button></form>'
            . '<form method="post" data-confirm="این لایسنس حذف شود؟"><input type="hidden" name="_csrf" value="' . e(csrf_token()) . '" /><input type="hidden" name="action" value="delete" /><input type="hidden" name="id" value="' . (int) $r['id'] . '" /><button class="btn sm danger" type="submit">حذف</button></form>'
            . '</td></tr>';
        if ($edit === (int) $r['id']) {
            $h .= '<tr id="edit"><td colspan="8"><div dir="ltr" class="edit-key">' . e($r['license_key']) . '</div>' . license_form($r, 'update') . '</td></tr>';
        }
    }
    if (!$rows) {
        $h .= '<tr><td colspan="8" class="empty">موردی نیست.</td></tr>';
    }
    $h .= '</tbody></table></div>';
    if ($pages > 1) {
        $h .= '<div class="pager">';
        for ($i = 1; $i <= $pages; $i++) {
            $h .= '<a class="' . ($i === $page ? 'cur' : '') . '" href="?p=licenses&page=' . $i . '&q=' . urlencode($q) . '&status=' . urlencode($st) . '">' . $i . '</a>';
        }
        $h .= '</div>';
    }
    return $h;
}
