<?php
declare(strict_types=1);
require __DIR__ . '/app/lib/bootstrap.php';

$c = load_content();
$P = $c['profile'] ?? [];
$base = rtrim($c['settings']['site_url'] ?? 'https://shahkochaki.ir', '/');
$def = in_array($c['settings']['default_lang'] ?? 'en', LANGS, true) ? $c['settings']['default_lang'] : 'en';
$full = isset($_GET['full']);
$L = 'en';
$m = fn($v): string => ml($v, $L);

header('Content-Type: text/plain; charset=UTF-8');

echo '# ' . $m($P['name'] ?? '') . "\n\n";
echo '> ' . $m($P['headline'] ?? '') . ' — ' . $m($P['meta_description'] ?? '') . "\n\n";

if (!$full) {
    echo "## Pages\n\n";
    foreach (LANGS as $l) {
        $url = $base . ($l === $def ? '/' : '/' . $l . '/');
        echo '- [' . LANG_NAMES[$l] . '](' . $url . '): portfolio, resume and contact in ' . LANG_NAMES[$l] . "\n";
    }
    echo "\n## Optional\n\n- [Full content]($base/llms-full.txt): all site content as plain text\n";
    echo "- [Sitemap]($base/sitemap.xml)\n";
    exit;
}

echo "## About\n\n" . trim($m($c['about'] ?? '')) . "\n\n";
echo "## Summary\n\n" . trim($m($c['summary'] ?? '')) . "\n\n";
echo "## Services\n\n";
foreach ($c['services'] ?? [] as $s) {
    echo '- ' . $m($s['title'] ?? '') . "\n";
}
echo "\n## Skills\n\n";
foreach (['skills_design' => 'Design', 'skills_coding' => 'Coding', 'skills_other' => 'Other'] as $k => $label) {
    foreach ($c[$k] ?? [] as $s) {
        echo "- $label: " . $m($s['name'] ?? '') . ' (' . (int) ($s['percent'] ?? 0) . "%)\n";
    }
}
echo "\n## Portfolio\n\n";
$cat = [];
foreach ($c['categories'] ?? [] as $x) {
    $cat[$x['id'] ?? ''] = $m($x['label'] ?? '');
}
foreach ($c['portfolio'] ?? [] as $p) {
    $url = safe_url($p['url'] ?? '');
    if ($url !== '' && !preg_match('~^(https?:)?//~i', $url)) {
        $url = $base . '/' . ltrim($url, '/');
    }
    echo '- [' . $m($p['title'] ?? '') . '](' . $url . ') — ' . ($cat[$p['category'] ?? ''] ?? '') . "\n";
}
echo "\n## Clients\n\n";
foreach ($c['clients'] ?? [] as $cl) {
    echo '- [' . ($cl['name'] ?? '') . '](' . safe_url($cl['url'] ?? '') . ")\n";
}
echo "\n## Contact\n\n- Location: " . $m($P['residence'] ?? '') . "\n- Email: " . ($P['email2'] ?? '') . "\n";
