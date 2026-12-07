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

if (!$benim_id || !moderator_yetkisi_var_mi($pdo, (int) $benim_id, 'sikayet_yonetme')) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $donus);
    exit;
}

$sikayet_id = (int) ($_POST['sikayet_id'] ?? 0);
if ($sikayet_id <= 0) {
    header('Location: ' . $donus . $ayrac . 'hata=gecersiz');
    exit;
}

/**
 * "İncelemeye alma" sadece bilgilendirici bir işarettir, kilit değildir: hâlâ
 * bekliyor durumundaki herhangi bir şikayette, başka biri az önce incelemeye
 * almış olsa da üzerine yazılabilir — asıl çakışma koruması sikayet_coz.php'deki
 * atomik "WHERE durum = 'bekliyor'" güncellemesidir.
 */
$guncelle = $pdo->prepare(
    "UPDATE sikayetler SET inceleyen_id = ?, inceleme_tarihi = NOW() WHERE id = ? AND durum = 'bekliyor'"
);
$guncelle->execute([(int) $benim_id, $sikayet_id]);

header('Location: ' . $donus);
exit;
