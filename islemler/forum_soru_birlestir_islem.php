<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';
require_once __DIR__ . '/../dahil/sosyal_yardimci.php';

$benim_id = $_SESSION['kullanici_id'] ?? null;
$pdo = veritabani_baglan();
$soru_id = (int) ($_POST['soru_id'] ?? 0);
$donus = guvenli_yonlendirme((string) ($_POST['donus'] ?? ''), url('sosyal-alan/soru_detay.php?id=' . $soru_id));
$ayrac = str_contains($donus, '?') ? '&' : '?';

if (!$benim_id || !moderator_yetkisi_var_mi($pdo, (int) $benim_id, 'soru_birlestirme')) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $soru_id <= 0) {
    header('Location: ' . $donus . $ayrac . 'hata=gecersiz');
    exit;
}

$hedef_soru_id = (int) ($_POST['hedef_soru_id'] ?? 0);
if ($hedef_soru_id <= 0 || $hedef_soru_id === $soru_id) {
    header('Location: ' . $donus . $ayrac . 'hata=gecersiz_hedef');
    exit;
}

$ifade = $pdo->prepare('SELECT id, kullanici_id, baslik, birlesik_hedef_id FROM sorular WHERE id = ? AND silindi = 0 LIMIT 1');
$ifade->execute([$soru_id]);
$soru = $ifade->fetch();
if (!$soru) {
    header('Location: ' . $donus . $ayrac . 'hata=bulunamadi');
    exit;
}

$hedefIfade = $pdo->prepare('SELECT id FROM sorular WHERE id = ? AND silindi = 0 AND birlesik_hedef_id IS NULL LIMIT 1');
$hedefIfade->execute([$hedef_soru_id]);
if (!$hedefIfade->fetch()) {
    // Hedef soru yok, silinmiş, ya da hedef sorunun kendisi de başka bir soruyla
    // birleştirilmiş (zincirlenmeyi önlemek için ikinci durumu da reddediyoruz).
    header('Location: ' . $donus . $ayrac . 'hata=gecersiz_hedef');
    exit;
}

$pdo->prepare('UPDATE sorular SET birlesik_hedef_id = ?, kilitli = 1 WHERE id = ?')->execute([$hedef_soru_id, $soru_id]);

eylem_kaydet(
    $pdo,
    (int) $benim_id,
    (int) $soru['kullanici_id'],
    'forum_soru_birlestirme',
    'soru_id=' . $soru_id . ' hedef_soru_id=' . $hedef_soru_id . ' baslik=' . mb_substr((string) $soru['baslik'], 0, 120)
);

header('Location: ' . url('sosyal-alan/soru_detay.php?id=' . $hedef_soru_id) . $ayrac . 'basari=1');
exit;
