<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';

$pdo = veritabani_baglan();
$kullanici_id = $_SESSION['kullanici_id'] ?? null;

if (!$kullanici_id || !(kullanici_admin_mi($pdo, (int) $kullanici_id) || moderator_yetkisi_var_mi($pdo, (int) $kullanici_id, 'rutbe_yonetme'))) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url('yonetim/rutbeler.php'));
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
$satir = $pdo->prepare('SELECT * FROM rutbeler WHERE id = ? LIMIT 1');
$satir->execute([$id]);
$rutbe = $satir->fetch();

if (!$rutbe) {
    header('Location: ' . url('yonetim/rutbeler.php') . '?hata=gecersiz');
    exit;
}

// Bu puan aralığında şu an kullanıcı varsa silmeyi reddet (boşta kalan kullanıcı olmasın).
$kosul = $rutbe['max_puan'] !== null
    ? 'puan >= ? AND puan <= ?'
    : 'puan >= ?';
$parametreler = $rutbe['max_puan'] !== null
    ? [(int) $rutbe['min_puan'], (int) $rutbe['max_puan']]
    : [(int) $rutbe['min_puan']];
$kullanimStmt = $pdo->prepare("SELECT COUNT(*) FROM kullanicilar WHERE $kosul");
$kullanimStmt->execute($parametreler);

if ((int) $kullanimStmt->fetchColumn() > 0) {
    header('Location: ' . url('yonetim/rutbeler.php') . '?hata=kullanimda');
    exit;
}

$pdo->prepare('DELETE FROM rutbeler WHERE id = ?')->execute([$id]);
eylem_kaydet($pdo, (int) $kullanici_id, null, 'rutbe_silme', 'isim=' . $rutbe['isim']);

header('Location: ' . url('yonetim/rutbeler.php') . '?basari=1');
exit;
