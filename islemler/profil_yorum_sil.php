<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';
require_once __DIR__ . '/../dahil/sosyal_yardimci.php';

if (!isset($_SESSION['kullanici_id'])) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url('index.php'));
    exit;
}

$pdo = veritabani_baglan();
$benim_id = (int) $_SESSION['kullanici_id'];
$yorum_id = (int) ($_POST['yorum_id'] ?? 0);
$donus = guvenli_yonlendirme($_POST['donus'] ?? null, url('index.php'));

$ifade = $pdo->prepare('SELECT * FROM profil_yorumlari WHERE id = ? LIMIT 1');
$ifade->execute([$yorum_id]);
$yorum = $ifade->fetch();

if ($yorum) {
    $izinli = (int) $yorum['yazan_id'] === $benim_id
        || (int) $yorum['profil_sahibi_id'] === $benim_id
        || kullanici_admin_mi($pdo, $benim_id);

    if ($izinli) {
        $sil = $pdo->prepare('DELETE FROM profil_yorumlari WHERE id = ?');
        $sil->execute([$yorum_id]);
    }
}

header('Location: ' . $donus);
exit;
