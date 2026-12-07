<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';
require_once __DIR__ . '/../dahil/sosyal_yardimci.php';

$benim_id = $_SESSION['kullanici_id'] ?? null;
$pdo = veritabani_baglan();

$donus = guvenli_yonlendirme((string) ($_POST['donus'] ?? ''), url('yonetim/sikayetler.php'));
$ayrac = str_contains($donus, '?') ? '&' : '?';

if (!$benim_id || !moderator_yetkisi_var_mi($pdo, (int) $benim_id, 'forum_moderasyonu')) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $donus);
    exit;
}

$cevap_id = (int) ($_POST['cevap_id'] ?? 0);
$icerik = trim((string) ($_POST['icerik'] ?? ''));

if ($cevap_id <= 0 || $icerik === '') {
    header('Location: ' . $donus . $ayrac . 'hata=gecersiz');
    exit;
}

$ifade = $pdo->prepare('SELECT id, kullanici_id FROM cevaplar WHERE id = ? AND silindi = 0 LIMIT 1');
$ifade->execute([$cevap_id]);
$cevap = $ifade->fetch();
if (!$cevap) {
    header('Location: ' . $donus . $ayrac . 'hata=bulunamadi');
    exit;
}
if (hedef_korumali_mi($pdo, (int) $cevap['kullanici_id'], (int) $benim_id)) {
    header('Location: ' . $donus . $ayrac . 'hata=korumali');
    exit;
}

$pdo->prepare('UPDATE cevaplar SET icerik = ? WHERE id = ?')->execute([$icerik, $cevap_id]);

eylem_kaydet($pdo, (int) $benim_id, (int) $cevap['kullanici_id'], 'forum_cevap_duzenleme', 'cevap_id=' . $cevap_id);

header('Location: ' . $donus . $ayrac . 'basarili=1');
exit;
