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

$donus = guvenli_yonlendirme((string) ($_POST['donus'] ?? ''), url('yonetim/kullanicilar.php'));
$ayrac = str_contains($donus, '?') ? '&' : '?';

if (!$kullanici_id || !(kullanici_admin_mi($pdo, $benim_id) || moderator_yetkisi_var_mi($pdo, $benim_id, 'kullanici_hesabi_silme'))) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $donus);
    exit;
}

$hedef_id = (int) ($_POST['kullanici_id'] ?? 0);
$yeni_durum = (string) ($_POST['yeni_durum'] ?? '');

// 'aktif' = normal, 'pasif' = dondurma (geri alınabilir), 'silinmis' = yumuşak silme
// (hesap kapanır ama forumdaki içerikleri sitede kalır; admin istediğinde geri açabilir).
if ($hedef_id <= 0 || $hedef_id === $benim_id || !in_array($yeni_durum, ['aktif', 'pasif', 'silinmis'], true)) {
    header('Location: ' . $donus . $ayrac . 'hata=gecersiz');
    exit;
}
if (hedef_korumali_mi($pdo, $hedef_id, $benim_id)) {
    header('Location: ' . $donus . $ayrac . 'hata=korumali');
    exit;
}

$pdo->prepare('UPDATE kullanicilar SET hesap_durumu = ? WHERE id = ?')->execute([$yeni_durum, $hedef_id]);
eylem_kaydet($pdo, $benim_id, $hedef_id, 'hesap_durumu_degistirme', $yeni_durum);

header('Location: ' . $donus . $ayrac . 'basari=1');
exit;
