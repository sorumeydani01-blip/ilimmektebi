<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/sosyal_yardimci.php';

$pdo = veritabani_baglan();
$benim_id = isset($_SESSION['kullanici_id']) ? (int) $_SESSION['kullanici_id'] : null;

$donus = guvenli_yonlendirme((string) ($_POST['donus'] ?? ''), url('sosyal-alan/mesajlar.php'));

if (!$benim_id) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $donus);
    exit;
}

$karsi_id = (int) ($_POST['karsi_id'] ?? 0);
if ($karsi_id > 0 && $karsi_id !== $benim_id) {
    sohbet_temizle($pdo, $benim_id, $karsi_id);
}

header('Location: ' . $donus);
exit;
