<?php
declare(strict_types=1);

/**
 * Dinamik sitemap.xml — Google ve diğer arama motorlarına sitedeki tüm
 * içerik sayfalarının adresini bildirir. /sitemap.xml üzerinden erişilir
 * (bkz. .htaccess'teki RewriteRule).
 *
 * Not: Burada site_url() kullanılıyor (göreli url() değil) çünkü sitemap
 * mutlak adres gerektirir; site_url() isteğin geldiği host'u otomatik
 * kullandığı için hem localhost'ta test ederken hem de gerçek alan adına
 * taşındığında doğru adresi üretir.
 */
require_once __DIR__ . '/ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/ayarlar/site_ayarlari.php';

header('Content-Type: application/xml; charset=UTF-8');

$pdo = veritabani_baglan();

function sm_url(string $loc): void
{
    echo '  <url><loc>' . htmlspecialchars($loc, ENT_QUOTES | ENT_XML1, 'UTF-8') . "</loc></url>\n";
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

// --- Sabit / statik sayfalar ---
$statikler = [
    '',
    'sayfalar/kuran/sureler.php',
    'sayfalar/kuran/arama.php',
    'sayfalar/tefsir/index.php',
    'sayfalar/hadis/index.php',
    'sayfalar/hadis/konular.php',
    'sayfalar/raviler/index.php',
    'sayfalar/alimler/index.php',
    'sayfalar/mehdiyet/index.php',
    'sayfalar/mehdiyet/alimler.php',
    'sayfalar/mehdiyet/hadisler.php',
    'sayfalar/mehdiyet/hurafeler.php',
    'sayfalar/hakkimizda.php',
    'sayfalar/iletisim.php',
    'sayfalar/sss.php',
    'sayfalar/gizlilik.php',
];
foreach ($statikler as $s) {
    sm_url(site_url($s));
}

// --- Sûreler: hem "kuran" (ayet listesi) hem "tefsir" sayfası ---
foreach ($pdo->query('SELECT id FROM sureler ORDER BY id') as $row) {
    sm_url(site_url('sayfalar/kuran/sure_detay.php?id=' . (int) $row['id']));
    sm_url(site_url('sayfalar/tefsir/sure_detay.php?id=' . (int) $row['id']));
}

// --- Âyetler ---
foreach ($pdo->query('SELECT id FROM ayetler ORDER BY id') as $row) {
    sm_url(site_url('sayfalar/kuran/ayet_detay.php?id=' . (int) $row['id']));
}

// --- Hadisler ---
foreach ($pdo->query('SELECT id FROM hadisler ORDER BY id') as $row) {
    sm_url(site_url('sayfalar/hadis/detay.php?id=' . (int) $row['id']));
}

// --- Mehdiyet rivayetleri ---
foreach ($pdo->query('SELECT id FROM mehdiyet_hadisler ORDER BY id') as $row) {
    sm_url(site_url('sayfalar/mehdiyet/detay.php?id=' . (int) $row['id']));
}

// --- Râviler ---
foreach ($pdo->query('SELECT slug FROM raviler WHERE slug IS NOT NULL AND slug != "" ORDER BY id') as $row) {
    sm_url(site_url('sayfalar/raviler/detay.php?slug=' . rawurlencode((string) $row['slug'])));
}

// --- Âlimler (ansiklopedi) ---
foreach ($pdo->query('SELECT slug FROM ansiklopedi_alimler WHERE slug IS NOT NULL AND slug != "" ORDER BY id') as $row) {
    sm_url(site_url('sayfalar/alimler/detay.php?slug=' . rawurlencode((string) $row['slug'])));
}

echo '</urlset>' . "\n";
