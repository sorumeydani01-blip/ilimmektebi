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
$tip = (string) ($_POST['icerik_tipi'] ?? '');
$icerik_id = (int) ($_POST['icerik_id'] ?? 0);
$donus = guvenli_yonlendirme((string) ($_POST['donus'] ?? ''), url('sayfalar/profil.php'));

if (in_array($tip, ['ayet', 'hadis'], true) && $icerik_id > 0) {
    // Sadece kendi kaydettiklerinden (kaydedilenler) birini sabitleyebilir.
    $kontrol = $pdo->prepare('SELECT 1 FROM kaydedilenler WHERE kullanici_id = ? AND icerik_tipi = ? AND icerik_id = ? LIMIT 1');
    $kontrol->execute([$benim_id, $tip, $icerik_id]);
    if ($kontrol->fetchColumn()) {
        $mevcut = $pdo->prepare('SELECT favori_icerik_tipi, favori_icerik_id FROM kullanicilar WHERE id = ? LIMIT 1');
        $mevcut->execute([$benim_id]);
        $simdiki = $mevcut->fetch();
        if ($simdiki && $simdiki['favori_icerik_tipi'] === $tip && (int) $simdiki['favori_icerik_id'] === $icerik_id) {
            // Zaten sabitliydi — tekrar tıklamak kaldırır (toggle).
            $pdo->prepare('UPDATE kullanicilar SET favori_icerik_tipi = NULL, favori_icerik_id = NULL WHERE id = ?')
                ->execute([$benim_id]);
        } else {
            $pdo->prepare('UPDATE kullanicilar SET favori_icerik_tipi = ?, favori_icerik_id = ? WHERE id = ?')
                ->execute([$tip, $icerik_id, $benim_id]);
        }
    }
}

header('Location: ' . $donus);
exit;
