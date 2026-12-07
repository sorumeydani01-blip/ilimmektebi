<?php
declare(strict_types=1);
require_once __DIR__ . '/../../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../../dahil/bilesenler/hadis_sayfa_render.php';

header('Content-Type: application/json; charset=utf-8');

$pdo = veritabani_baglan();
$kaynakId = (int) ($_GET['kaynak'] ?? 0);
$kitapSira = (int) ($_GET['kitap'] ?? 0);
$sayfa = max(1, (int) ($_GET['sayfa'] ?? 1));

if ($kaynakId <= 0 || $kitapSira <= 0) {
    http_response_code(404);
    echo json_encode(['hata' => 'Kaynak/kitap belirtilmedi.']);
    exit;
}

// index.php artik bu bolumun TUM hadislerini tek sayfada gosteriyor
// (asagidaki sayim boyutu esitliyor), bu uc nokta artik normal akista
// cagrilmiyor ama eski/onbellekteki istemciler icin uyumlu kalsin.
$sayimStmt = $pdo->prepare('SELECT COUNT(*) FROM hadisler WHERE kaynak_id = ? AND kitap_sira = ?');
$sayimStmt->execute([$kaynakId, $kitapSira]);
$hadisSayfaBoyutu = max(1, (int) $sayimStmt->fetchColumn());

echo json_encode(hadis_sayfa_html($pdo, $kaynakId, $kitapSira, $sayfa, $hadisSayfaBoyutu), JSON_UNESCAPED_UNICODE);
