<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';
require_once __DIR__ . '/../dahil/sosyal_yardimci.php';

$benim_id = $_SESSION['kullanici_id'] ?? null;
$pdo = veritabani_baglan();
$donus = guvenli_yonlendirme((string) ($_POST['donus'] ?? ''), url('index.php'));
$ayrac = str_contains($donus, '?') ? '&' : '?';

if (!$benim_id || !(kullanici_admin_mi($pdo, (int) $benim_id) || moderator_yetkisi_var_mi($pdo, (int) $benim_id, 'puan_yonetme'))) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $donus);
    exit;
}

$hedef_id = (int) ($_POST['kullanici_id'] ?? 0);
$miktar = (int) ($_POST['miktar'] ?? 0);
$sebep = trim((string) ($_POST['sebep'] ?? ''));

if ($hedef_id <= 0 || $miktar === 0 || $miktar < -1000 || $miktar > 1000) {
    header('Location: ' . $donus . $ayrac . 'hata=gecersiz');
    exit;
}
if (mb_strlen($sebep) > 255) {
    $sebep = mb_substr($sebep, 0, 255);
}

if (hedef_korumali_mi($pdo, $hedef_id, (int) $benim_id)) {
    header('Location: ' . $donus . $ayrac . 'hata=korumali');
    exit;
}

$kontrol = $pdo->prepare('SELECT id FROM kullanicilar WHERE id = ? LIMIT 1');
$kontrol->execute([$hedef_id]);
if (!$kontrol->fetchColumn()) {
    header('Location: ' . $donus . $ayrac . 'hata=bulunamadi');
    exit;
}

puan_ekle($pdo, $hedef_id, $miktar, $sebep !== '' ? ('Yönetim: ' . $sebep) : 'Yönetim: puan ayarlandı');

eylem_kaydet(
    $pdo,
    (int) $benim_id,
    $hedef_id,
    'puan_ayarlama',
    ($miktar > 0 ? '+' : '') . $miktar . ' puan' . ($sebep !== '' ? (' — sebep: ' . $sebep) : '')
);

header('Location: ' . $donus . $ayrac . 'basari=1');
exit;
