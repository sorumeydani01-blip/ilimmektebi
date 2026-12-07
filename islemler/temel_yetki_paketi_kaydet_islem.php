<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';

$pdo = veritabani_baglan();
$benim_id = (int) ($_SESSION['kullanici_id'] ?? 0);

// Temel Yetki Paketi, moderator_atama yetkisi olan birine bile açık değil —
// pakete bir yetki eklemek o yetkiyi dolaylı olarak TÜM temel_yetki'li
// moderatörlere vermek demek, bu yüzden bilinçli olarak sadece admin'e açık.
if (!$benim_id || !kullanici_admin_mi($pdo, $benim_id)) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url('yonetim/temel_yetki_paketi.php'));
    exit;
}

$secilenler = [];
foreach (YETKI_SUTUNLARI as $sutun) {
    if (!empty($_POST['yetki_' . $sutun])) {
        $secilenler[] = $sutun;
    }
}

$pdo->beginTransaction();
$pdo->exec('DELETE FROM temel_yetki_paketi');
if ($secilenler) {
    $yer_tutucular = implode(', ', array_fill(0, count($secilenler), '(?)'));
    $ekle = $pdo->prepare("INSERT INTO temel_yetki_paketi (yetki_adi) VALUES $yer_tutucular");
    $ekle->execute($secilenler);
}
$pdo->commit();

eylem_kaydet($pdo, $benim_id, null, 'temel_yetki_paketi_guncelleme', 'yetkiler=' . implode(',', $secilenler));

header('Location: ' . url('yonetim/temel_yetki_paketi.php') . '?basari=1');
exit;
