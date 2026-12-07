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
    header('Location: ' . url('sosyal-alan/index.php'));
    exit;
}

$pdo = veritabani_baglan();
$benim_id = (int) $_SESSION['kullanici_id'];
$cevap_id = (int) ($_POST['cevap_id'] ?? 0);
$donus = guvenli_yonlendirme((string) ($_POST['donus'] ?? ''), url('sosyal-alan/index.php'));

$cevapIfadesi = $pdo->prepare('SELECT id, soru_id, kullanici_id FROM cevaplar WHERE id = ? AND silindi = 0 LIMIT 1');
$cevapIfadesi->execute([$cevap_id]);
$cevap = $cevapIfadesi->fetch();

if (!$cevap) {
    header('Location: ' . $donus);
    exit;
}

$varMiIfadesi = $pdo->prepare('SELECT id FROM forum_begeniler WHERE cevap_id = ? AND kullanici_id = ? LIMIT 1');
$varMiIfadesi->execute([$cevap_id, $benim_id]);
$mevcutBegeniId = $varMiIfadesi->fetchColumn();

if ($mevcutBegeniId) {
    $pdo->prepare('DELETE FROM forum_begeniler WHERE id = ?')->execute([$mevcutBegeniId]);
} else {
    try {
        $pdo->prepare('INSERT INTO forum_begeniler (cevap_id, kullanici_id) VALUES (?, ?)')->execute([$cevap_id, $benim_id]);
        // Cevap sahibine, cevabının beğenildiğini bildir.
        $cevapSahibiId = (int) $cevap['kullanici_id'];
        if ($cevapSahibiId !== $benim_id) {
            $bildirim = $pdo->prepare("INSERT INTO bildirimler (kullanici_id, tip, veri) VALUES (?, 'forum_begeni', ?)");
            $bildirim->execute([
                $cevapSahibiId,
                json_encode(['begenen_id' => $benim_id, 'soru_id' => (int) $cevap['soru_id']], JSON_UNESCAPED_UNICODE),
            ]);
        }
    } catch (Throwable $e) {
        // Eşzamanlı çift tıklama -> unique kısıt çakışması; sessizce yok say.
    }
}

header('Location: ' . $donus);
exit;
