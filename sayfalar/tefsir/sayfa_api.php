<?php
declare(strict_types=1);
require_once __DIR__ . '/../../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../../dahil/bilesenler/tefsir_sayfa_render.php';

header('Content-Type: application/json; charset=utf-8');

$pdo = veritabani_baglan();
$sureId = (int) ($_GET['sure_id'] ?? 0);
$sayfa = max(1, (int) ($_GET['sayfa'] ?? 1));

$stmt = $pdo->prepare('SELECT * FROM sureler WHERE id = ?');
$stmt->execute([$sureId]);
$sure = $stmt->fetch();

if (!$sure) {
    http_response_code(404);
    echo json_encode(['hata' => 'Sûre bulunamadı.']);
    exit;
}

// sure_detay.php artik tum ayetlerin tefsirini tek sayfada gosteriyor
// (asagidaki cagri boyutu surenin ayet sayisina esitliyor), bu uc nokta
// artik normal akista cagrilmiyor ama eski/onbellekteki istemciler icin
// uyumlu kalsin.
$tefsirSayfaBoyutu = max(1, (int) $sure['ayet_sayisi']);
echo json_encode(tefsir_sayfa_html($pdo, $sure, $sayfa, $tefsirSayfaBoyutu), JSON_UNESCAPED_UNICODE);
