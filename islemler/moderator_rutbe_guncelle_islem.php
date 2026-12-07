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

$id = (int) ($_POST['id'] ?? 0);
$isim = trim((string) ($_POST['isim'] ?? ''));
$sira_no = (int) ($_POST['sira_no'] ?? 0);

if ($id <= 0 || $isim === '') {
    header('Location: ' . url('yonetim/rutbeler.php') . '?hata=modgecersiz');
    exit;
}

$varMi = $pdo->prepare('SELECT 1 FROM moderator_rutbeleri WHERE isim = ? AND id != ? LIMIT 1');
$varMi->execute([$isim, $id]);
if ($varMi->fetchColumn()) {
    header('Location: ' . url('yonetim/rutbeler.php') . '?hata=modtekrar');
    exit;
}

$pdo->prepare('UPDATE moderator_rutbeleri SET isim = ?, sira_no = ? WHERE id = ?')
    ->execute([mb_substr($isim, 0, 50), $sira_no, $id]);

header('Location: ' . url('yonetim/rutbeler.php') . '?basari=1');
exit;
