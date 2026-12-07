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
    header('Location: ' . url('sayfalar/profil.php'));
    exit;
}

$pdo = veritabani_baglan();
$benim_id = (int) $_SESSION['kullanici_id'];
$not_id = (int) ($_POST['not_id'] ?? 0);
$baslik = trim((string) ($_POST['baslik'] ?? ''));
$icerik = trim((string) ($_POST['icerik'] ?? ''));
$donus = guvenli_yonlendirme($_POST['donus'] ?? null, url('sayfalar/profil.php'));

if ($icerik !== '') {
    $baslik = mb_substr($baslik !== '' ? $baslik : 'Başlıksız Not', 0, 150);
    $icerik = mb_substr($icerik, 0, 5000);

    if ($not_id) {
        $guncelle = $pdo->prepare('UPDATE kisisel_notlar SET baslik = ?, icerik = ? WHERE id = ? AND kullanici_id = ?');
        $guncelle->execute([$baslik, $icerik, $not_id, $benim_id]);
    } else {
        $ekle = $pdo->prepare('INSERT INTO kisisel_notlar (kullanici_id, baslik, icerik) VALUES (?, ?, ?)');
        $ekle->execute([$benim_id, $baslik, $icerik]);
    }
}

header('Location: ' . $donus);
exit;
