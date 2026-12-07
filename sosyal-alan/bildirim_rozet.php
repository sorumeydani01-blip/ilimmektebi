<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../dahil/sosyal_yardimci.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['kullanici_id'])) {
    http_response_code(401);
    echo json_encode(['okunmamis' => 0]);
    exit;
}

$pdo = veritabani_baglan();
echo json_encode(['okunmamis' => bildirim_okunmamis_sayisi($pdo, (int) $_SESSION['kullanici_id'])]);
