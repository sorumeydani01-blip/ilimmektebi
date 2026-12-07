<?php
declare(strict_types=1);
require_once __DIR__ . '/ayarlar/site_ayarlari.php';

header('Content-Type: text/plain; charset=UTF-8');
?>
User-agent: *
Allow: /
Disallow: /yonetim/
Disallow: /islemler/
Disallow: /ayarlar/
Disallow: /dahil/

Sitemap: <?= site_url('sitemap.xml') ?>
<?php
