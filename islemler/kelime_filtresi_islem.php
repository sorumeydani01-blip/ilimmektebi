<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';
require_once __DIR__ . '/../dahil/kelime_filtresi.php';

$pdo = veritabani_baglan();
$kullanici_id = $_SESSION['kullanici_id'] ?? null;
$sayfa = url('yonetim/kelime_filtresi.php');

if (!$kullanici_id || !(kullanici_admin_mi($pdo, (int) $kullanici_id) || moderator_yetkisi_var_mi($pdo, (int) $kullanici_id, 'forum_moderasyonu'))) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $sayfa);
    exit;
}

kelime_filtresi_tablo_hazirla($pdo);
$eylem = (string) ($_POST['eylem'] ?? '');

if ($eylem === 'ekle') {
    $kelimeler = kelime_filtresi_ayristir((string) ($_POST['kelimeler'] ?? ''));
    if (!$kelimeler) {
        header('Location: ' . $sayfa . '?hata=bos');
        exit;
    }
    $ekle = $pdo->prepare('INSERT IGNORE INTO yasakli_kelimeler (kelime, ekleyen_id) VALUES (?, ?)');
    $eklenen = 0;
    foreach ($kelimeler as $k) {
        $ekle->execute([$k, (int) $kullanici_id]);
        $eklenen += $ekle->rowCount();
    }
    $zaten = count($kelimeler) - $eklenen;
    eylem_kaydet($pdo, (int) $kullanici_id, null, 'yasakli_kelime_ekleme', $eklenen . ' kelime');
    header('Location: ' . $sayfa . '?eklendi=' . $eklenen . '&zaten=' . $zaten);
    exit;
}

if ($eylem === 'sil') {
    $idler = array_filter(array_map('intval', (array) ($_POST['id'] ?? [])));
    if ($idler) {
        $yer = implode(',', array_fill(0, count($idler), '?'));
        $sil = $pdo->prepare("DELETE FROM yasakli_kelimeler WHERE id IN ($yer)");
        $sil->execute(array_values($idler));
        eylem_kaydet($pdo, (int) $kullanici_id, null, 'yasakli_kelime_silme', $sil->rowCount() . ' kelime');
        header('Location: ' . $sayfa . '?silindi=' . $sil->rowCount());
        exit;
    }
}

if ($eylem === 'tumunu_sil') {
    $adet = (int) $pdo->exec('DELETE FROM yasakli_kelimeler');
    eylem_kaydet($pdo, (int) $kullanici_id, null, 'yasakli_kelime_silme', 'tümü (' . $adet . ')');
    header('Location: ' . $sayfa . '?silindi=' . $adet);
    exit;
}

header('Location: ' . $sayfa);
exit;
