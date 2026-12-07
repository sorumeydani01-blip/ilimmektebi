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

$soru_id = (int) ($_POST['soru_id'] ?? 0);
$baslik = trim((string) ($_POST['baslik'] ?? ''));
$icerik = trim((string) ($_POST['icerik'] ?? ''));

if ($soru_id <= 0 || $baslik === '' || $icerik === '' || mb_strlen($baslik) > 200) {
    header('Location: ' . $donus . $ayrac . 'hata=gecersiz');
    exit;
}

$ifade = $pdo->prepare('SELECT id, kullanici_id FROM sorular WHERE id = ? AND silindi = 0 LIMIT 1');
$ifade->execute([$soru_id]);
$soru = $ifade->fetch();
if (!$soru) {
    header('Location: ' . $donus . $ayrac . 'hata=bulunamadi');
    exit;
}
if (hedef_korumali_mi($pdo, (int) $soru['kullanici_id'], (int) $benim_id)) {
    header('Location: ' . $donus . $ayrac . 'hata=korumali');
    exit;
}

$pdo->prepare('UPDATE sorular SET baslik = ?, icerik = ? WHERE id = ?')->execute([$baslik, $icerik, $soru_id]);

eylem_kaydet($pdo, (int) $benim_id, (int) $soru['kullanici_id'], 'forum_soru_duzenleme', 'soru_id=' . $soru_id);

header('Location: ' . $donus . $ayrac . 'basarili=1');
exit;
