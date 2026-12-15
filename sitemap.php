<?php
declare(strict_types=1);
require __DIR__ . '/app/lib/bootstrap.php';

$c = load_content();
$base = rtrim($c['settings']['site_url'] ?? 'https://shahkochaki.ir', '/');
$def = in_array($c['settings']['default_lang'] ?? 'en', LANGS, true) ? $c['settings']['default_lang'] : 'en';
$u = fn(string $l): string => $base . ($l === $def ? '/' : '/' . $l . '/');
$mod = date('Y-m-d', (int) filemtime(content_file()));

header('Content-Type: application/xml; charset=UTF-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
<?php foreach (LANGS as $l): ?>
  <url>
    <loc><?= e($u($l)) ?></loc>
    <lastmod><?= $mod ?></lastmod>
<?php foreach (LANGS as $alt): ?>
    <xhtml:link rel="alternate" hreflang="<?= $alt ?>" href="<?= e($u($alt)) ?>" />
<?php endforeach; ?>
    <xhtml:link rel="alternate" hreflang="x-default" href="<?= e($base . '/') ?>" />
  </url>
<?php endforeach; ?>
<?php foreach (LANGS as $l): $p = $base . ($l === $def ? '' : '/' . $l) . '/privacy'; ?>
  <url><loc><?= e($p) ?></loc><lastmod><?= $mod ?></lastmod></url>
<?php endforeach; ?>
</urlset>
