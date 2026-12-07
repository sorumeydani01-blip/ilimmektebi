<?php
/**
 * Header'daki 🔔 açılır bildirim paneli için JSON uç noktası.
 * sayfalar/bildirimler.php'deki ile AYNI mantık: önce liste (okunmamış
 * durumuyla) çekilir, SONRA okundu işaretlenir — böylece panelde "yeni"
 * olanlar bir kez vurgulanabiliyor, ama rozet hemen sıfırlanıyor.
 *
 * Dönen yapı:
 * { "bildirimler": [ {simge, metin, link, tarih, okunmamis} ] }
 */
declare(strict_types=1);

require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/sosyal_yardimci.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['kullanici_id'])) {
    http_response_code(401);
    echo json_encode(['hata' => 'oturum_yok']);
    exit;
}

$pdo = veritabani_baglan();
$benim_id = (int) $_SESSION['kullanici_id'];

$bildirimler = bildirimleri_getir($pdo, $benim_id, 20);
bildirimleri_okundu_isaretle($pdo, $benim_id);

$sonuc = [];
foreach ($bildirimler as $b) {
    $goster = bildirim_goruntule($pdo, $b);
    $sonuc[] = [
        'simge' => $goster['simge'],
        'metin' => $goster['metin'],
        'link' => $goster['link'],
        'tarih' => date('d.m.Y H:i', strtotime((string) $b['olusturma_tarihi'])),
        'okunmamis' => !(bool) $b['okundu_mu'],
    ];
}

echo json_encode(['bildirimler' => $sonuc], JSON_UNESCAPED_UNICODE);
