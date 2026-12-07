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
$eylem = (string) ($_POST['eylem'] ?? '');
$donus = guvenli_yonlendirme($_POST['donus'] ?? null, url('index.php'));

$ifade = $pdo->prepare("SELECT * FROM arkadas_istekleri WHERE id = ? AND alici_id = ? AND durum = 'bekliyor' LIMIT 1");
$ifade->execute([$istek_id, $benim_id]);
$istek = $ifade->fetch();

if ($istek) {
    if ($eylem === 'kabul') {
        $kucuk = min((int) $istek['gonderen_id'], $benim_id);
        $buyuk = max((int) $istek['gonderen_id'], $benim_id);
        $ekle = $pdo->prepare('INSERT IGNORE INTO arkadasliklar (kullanici_id_kucuk, kullanici_id_buyuk) VALUES (?, ?)');
        $ekle->execute([$kucuk, $buyuk]);

        $guncelle = $pdo->prepare("UPDATE arkadas_istekleri SET durum = 'kabul' WHERE id = ?");
        $guncelle->execute([$istek_id]);

        $bildirim = $pdo->prepare("INSERT INTO bildirimler (kullanici_id, tip, veri) VALUES (?, 'arkadas_istegi_kabul', ?)");
        $bildirim->execute([(int) $istek['gonderen_id'], json_encode(['kabul_eden_id' => $benim_id], JSON_UNESCAPED_UNICODE)]);
    } elseif ($eylem === 'red') {
        $guncelle = $pdo->prepare("UPDATE arkadas_istekleri SET durum = 'red' WHERE id = ?");
        $guncelle->execute([$istek_id]);
    }
}

header('Location: ' . $donus);
exit;
