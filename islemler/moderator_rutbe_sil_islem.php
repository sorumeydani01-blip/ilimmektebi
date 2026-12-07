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
if ($id <= 0) {
    header('Location: ' . url('yonetim/rutbeler.php') . '?hata=modgecersiz');
    exit;
}

$ifade = $pdo->prepare('SELECT * FROM moderator_rutbeleri WHERE id = ? LIMIT 1');
$ifade->execute([$id]);
$rutbe = $ifade->fetch();
if (!$rutbe) {
    header('Location: ' . url('yonetim/rutbeler.php'));
    exit;
}

$kullanimStmt = $pdo->prepare('SELECT COUNT(*) FROM moderatorler WHERE moderator_rutbesi = ?');
$kullanimStmt->execute([$rutbe['isim']]);
if ((int) $kullanimStmt->fetchColumn() > 0) {
    header('Location: ' . url('yonetim/rutbeler.php') . '?hata=modkullanimda');
    exit;
}

$pdo->prepare('DELETE FROM moderator_rutbeleri WHERE id = ?')->execute([$id]);

header('Location: ' . url('yonetim/rutbeler.php') . '?basari=1');
exit;
