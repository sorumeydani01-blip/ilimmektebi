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
$icerik_tipi = (string) ($_POST['icerik_tipi'] ?? '');
$icerik_id = (int) ($_POST['icerik_id'] ?? 0);
$donus = guvenli_yonlendirme($_POST['donus'] ?? null, url('index.php'));

if (in_array($icerik_tipi, ['ayet', 'hadis'], true) && $icerik_id > 0) {
    $ifade = $pdo->prepare('SELECT id FROM kaydedilenler WHERE kullanici_id = ? AND icerik_tipi = ? AND icerik_id = ? LIMIT 1');
    $ifade->execute([$benim_id, $icerik_tipi, $icerik_id]);
    $mevcut = $ifade->fetchColumn();

    if ($mevcut) {
        $sil = $pdo->prepare('DELETE FROM kaydedilenler WHERE id = ?');
        $sil->execute([$mevcut]);

        // Kaydı kaldırınca, eğer profilde sabitlenmiş favori buysa onu da temizle.
        $pdo->prepare(
            'UPDATE kullanicilar SET favori_icerik_tipi = NULL, favori_icerik_id = NULL
             WHERE id = ? AND favori_icerik_tipi = ? AND favori_icerik_id = ?'
        )->execute([$benim_id, $icerik_tipi, $icerik_id]);
    } else {
        $ekle = $pdo->prepare('INSERT INTO kaydedilenler (kullanici_id, icerik_tipi, icerik_id) VALUES (?, ?, ?)');
        $ekle->execute([$benim_id, $icerik_tipi, $icerik_id]);
    }
}

header('Location: ' . $donus);
exit;
