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

// Admin'den çıkarma — sadece mevcut admin yapabilir, en yüksek yetkiyi geri aldığı için.
if (!$kullanici_id || !kullanici_admin_mi($pdo, $benim_id)) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $donus);
    exit;
}

$hedef_id = (int) ($_POST['kullanici_id'] ?? 0);

// Kendi kendini çıkaramaz — sistemde adminsiz kalma riskine karşı (yanlışlıkla
// tek admin kendini çıkarıp kilitte kalmasın diye). Başka bir admin gerekirse
// bu işlemi o yapabilir.
if ($hedef_id <= 0 || $hedef_id === $benim_id) {
    header('Location: ' . $donus . $ayrac . 'hata=gecersiz');
    exit;
}
if (!kullanici_admin_mi($pdo, $hedef_id)) {
    header('Location: ' . $donus . $ayrac . 'hata=zatenadmindegil');
    exit;
}

$pdo->prepare('DELETE FROM adminler WHERE kullanici_id = ?')->execute([$hedef_id]);
eylem_kaydet($pdo, $benim_id, $hedef_id, 'admin_cikarma', null);

header('Location: ' . $donus . $ayrac . 'basari=1');
exit;
