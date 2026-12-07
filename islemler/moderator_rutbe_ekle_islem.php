<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';

$pdo = veritabani_baglan();
$kullanici_id = $_SESSION['kullanici_id'] ?? null;

if (!$kullanici_id || !kullanici_admin_mi($pdo, (int) $kullanici_id)) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url('yonetim/rutbeler.php'));
    exit;
}

$isim = trim((string) ($_POST['isim'] ?? ''));
$sira_no = (int) ($_POST['sira_no'] ?? 0);

if ($isim === '') {
    header('Location: ' . url('yonetim/rutbeler.php') . '?hata=modgecersiz');
    exit;
}

$varMi = $pdo->prepare('SELECT 1 FROM moderator_rutbeleri WHERE isim = ? LIMIT 1');
$varMi->execute([$isim]);
if ($varMi->fetchColumn()) {
    header('Location: ' . url('yonetim/rutbeler.php') . '?hata=modtekrar');
    exit;
}

$pdo->prepare('INSERT INTO moderator_rutbeleri (isim, sira_no) VALUES (?, ?)')->execute([mb_substr($isim, 0, 50), $sira_no]);

header('Location: ' . url('yonetim/rutbeler.php') . '?basari=1');
exit;
