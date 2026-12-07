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
$edilen_id = (int) ($_POST['kullanici_id'] ?? 0);
$donus = guvenli_yonlendirme((string) ($_POST['donus'] ?? ''), url('index.php'));

// Kendine teşekkür edilemez; hedef kullanıcı gerçekten var olmalı.
if ($edilen_id > 0 && $edilen_id !== $benim_id) {
    $varMi = $pdo->prepare('SELECT 1 FROM kullanicilar WHERE id = ? LIMIT 1');
    $varMi->execute([$edilen_id]);
    if ($varMi->fetchColumn() && !aralarinda_engel_var_mi($pdo, $benim_id, $edilen_id)) {
        if (tesekkur_etmis_mi($pdo, $benim_id, $edilen_id)) {
            // Zaten teşekkür edilmiş — tekrar tıklamak geri alır (toggle).
            $pdo->prepare('DELETE FROM tesekkurler WHERE eden_id = ? AND edilen_id = ?')->execute([$benim_id, $edilen_id]);
        } else {
            $pdo->prepare('INSERT INTO tesekkurler (eden_id, edilen_id) VALUES (?, ?)')->execute([$benim_id, $edilen_id]);
            if (bildirim_tercihi_acik_mi($pdo, $edilen_id, 'bildirim_tesekkur')) {
                $bildirim = $pdo->prepare("INSERT INTO bildirimler (kullanici_id, tip, veri) VALUES (?, 'tesekkur_alindi', ?)");
                $bildirim->execute([$edilen_id, json_encode(['eden_id' => $benim_id], JSON_UNESCAPED_UNICODE)]);
            }
        }
    }
}

header('Location: ' . $donus);
exit;
