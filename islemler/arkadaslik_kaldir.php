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
$diger_id = (int) ($_POST['kullanici_id'] ?? 0);
$donus = guvenli_yonlendirme($_POST['donus'] ?? null, url('index.php'));

if ($diger_id) {
    $kucuk = min($benim_id, $diger_id);
    $buyuk = max($benim_id, $diger_id);
    $sil = $pdo->prepare('DELETE FROM arkadasliklar WHERE kullanici_id_kucuk = ? AND kullanici_id_buyuk = ?');
    $sil->execute([$kucuk, $buyuk]);
    // Olası eski istek kayıtlarını da temizle, böylece yeniden istek gönderilebilir.
    $sil2 = $pdo->prepare('DELETE FROM arkadas_istekleri WHERE (gonderen_id = ? AND alici_id = ?) OR (gonderen_id = ? AND alici_id = ?)');
    $sil2->execute([$benim_id, $diger_id, $diger_id, $benim_id]);
}

header('Location: ' . $donus);
exit;
