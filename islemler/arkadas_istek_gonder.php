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
$alici_id = (int) ($_POST['alici_id'] ?? 0);
$donus = guvenli_yonlendirme($_POST['donus'] ?? null, url('index.php'));

if ($alici_id && $alici_id !== $benim_id) {
    $alici = kullanici_getir_by_id($pdo, $alici_id);
    if ($alici) {
        $durum = arkadaslik_durumu($pdo, $benim_id, $alici_id);
        if ($durum['durum'] === 'yok' && !aralarinda_engel_var_mi($pdo, $benim_id, $alici_id)) {
            $ekle = $pdo->prepare("INSERT INTO arkadas_istekleri (gonderen_id, alici_id, durum) VALUES (?, ?, 'bekliyor')");
            $ekle->execute([$benim_id, $alici_id]);

            if (bildirim_tercihi_acik_mi($pdo, $alici_id, 'bildirim_arkadaslik')) {
                $bildirim = $pdo->prepare("INSERT INTO bildirimler (kullanici_id, tip, veri) VALUES (?, 'arkadas_istegi', ?)");
                $bildirim->execute([$alici_id, json_encode(['gonderen_id' => $benim_id], JSON_UNESCAPED_UNICODE)]);
            }
        }
    }
}

header('Location: ' . $donus);
exit;
