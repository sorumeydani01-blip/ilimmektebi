<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';
require_once __DIR__ . '/../dahil/sosyal_yardimci.php';

$pdo = veritabani_baglan();
$kullanici_id = $_SESSION['kullanici_id'] ?? null;
$benim_id = (int) ($kullanici_id ?? 0);

$donus = guvenli_yonlendirme((string) ($_POST['donus'] ?? ''), url('yonetim/index.php'));
$ayrac = str_contains($donus, '?') ? '&' : '?';

// Uyarı verme — admin veya forum moderasyonu yetkili moderatörün insiyatifinde.
if (!$kullanici_id || !(kullanici_admin_mi($pdo, $benim_id) || moderator_yetkisi_var_mi($pdo, $benim_id, 'uyari_verme'))) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $donus);
    exit;
}

$hedef_id = (int) ($_POST['kullanici_id'] ?? 0);
$sebep = trim((string) ($_POST['sebep'] ?? ''));

if ($hedef_id <= 0 || $sebep === '') {
    header('Location: ' . $donus . $ayrac . 'hata=gecersiz');
    exit;
}
if (hedef_korumali_mi($pdo, $hedef_id, $benim_id)) {
    header('Location: ' . $donus . $ayrac . 'hata=korumali');
    exit;
}

kullanici_uyari_ver($pdo, $hedef_id, $benim_id, mb_substr($sebep, 0, 500, 'UTF-8'));
eylem_kaydet($pdo, $benim_id, $hedef_id, 'uyari_verildi', $sebep);

header('Location: ' . $donus . $ayrac . 'basari=1');
exit;
