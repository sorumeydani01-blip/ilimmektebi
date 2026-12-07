<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';
require_once __DIR__ . '/../dahil/sosyal_yardimci.php';

$benim_id = $_SESSION['kullanici_id'] ?? null;
$pdo = veritabani_baglan();
$donus = guvenli_yonlendirme((string) ($_POST['donus'] ?? ''), url('yonetim/silinen_icerikler.php'));
$ayrac = str_contains($donus, '?') ? '&' : '?';

if (!$benim_id || !(kullanici_admin_mi($pdo, (int) $benim_id) || moderator_yetkisi_var_mi($pdo, (int) $benim_id, 'icerik_geri_getirme'))) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $donus);
    exit;
}

$tip = (string) ($_POST['icerik_tipi'] ?? '');
$icerik_id = (int) ($_POST['icerik_id'] ?? 0);
if (!in_array($tip, ['soru', 'cevap'], true) || $icerik_id <= 0) {
    header('Location: ' . $donus . $ayrac . 'hata=gecersiz');
    exit;
}

if ($tip === 'soru') {
    $guncelle = $pdo->prepare(
        'UPDATE sorular SET silindi = 0, silinme_tarihi = NULL, silinme_sebebi = NULL, silen_id = NULL WHERE id = ? AND silindi = 1'
    );
    $guncelle->execute([$icerik_id]);
    if ($guncelle->rowCount() > 0) {
        eylem_kaydet($pdo, (int) $benim_id, null, 'forum_soru_geri_getirme', 'soru_id=' . $icerik_id);
    }
} else {
    $guncelle = $pdo->prepare(
        'UPDATE cevaplar SET silindi = 0, silinme_tarihi = NULL, silinme_sebebi = NULL, silen_id = NULL WHERE id = ? AND silindi = 1'
    );
    $guncelle->execute([$icerik_id]);
    if ($guncelle->rowCount() > 0) {
        eylem_kaydet($pdo, (int) $benim_id, null, 'forum_cevap_geri_getirme', 'cevap_id=' . $icerik_id);
    }
}

header('Location: ' . $donus . $ayrac . ($guncelle->rowCount() > 0 ? 'basarili=1' : 'hata=zaten_geri_getirilmis'));
exit;
