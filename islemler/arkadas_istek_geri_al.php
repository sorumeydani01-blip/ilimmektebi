<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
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
$istek_id = (int) ($_POST['istek_id'] ?? 0);
$donus = guvenli_yonlendirme($_POST['donus'] ?? null, url('index.php'));

$sil = $pdo->prepare("DELETE FROM arkadas_istekleri WHERE id = ? AND gonderen_id = ? AND durum = 'bekliyor'");
$sil->execute([$istek_id, $benim_id]);

header('Location: ' . $donus);
exit;
