<?php
/**
 * Header'daki ✉️ açılır mesaj paneli için JSON uç noktası.
 * mesajlar.php'deki konuşma listesiyle AYNI veriyi kullanır (mesaj_konusma_listesi),
 * sadece son 20 konuşmayla sınırlar ve panelin ihtiyaç duyduğu alanlara indirger.
 * Bildirim panelinden farklı olarak burada "okundu" işaretleme YAPILMAZ —
 * bir konuşmanın okunmuş sayılması hâlâ sadece mesaj.php'yi açmakla olur.
 *
 * Dönen yapı:
 * { "mesajlar": [ {avatar_harf, avatar_url, ad, metin, link, tarih, okunmamis} ] }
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

$konusmalar = array_slice(mesaj_konusma_listesi($pdo, $benim_id), 0, 20);

$sonuc = [];
foreach ($konusmalar as $k) {
    $kisi = $k['kullanici'];
    $onizleme = ($k['benim_mi'] ? 'Sen: ' : '') . mb_substr((string) $k['son_mesaj'], 0, 40);
    $sonuc[] = [
        'avatar_harf' => mb_strtoupper(mb_substr((string) $kisi['kullanici_adi'], 0, 1, 'UTF-8'), 'UTF-8'),
        'avatar_url' => $kisi['avatar_url'] ?? null,
        'ad' => $kisi['kullanici_adi'],
        'metin' => $onizleme,
        'link' => url('sosyal-alan/mesaj.php?k=' . urlencode((string) $kisi['kullanici_adi'])),
        'tarih' => date('d.m.Y H:i', strtotime((string) $k['son_tarih'])),
        'okunmamis' => $k['okunmamis_sayi'] > 0,
    ];
}

echo json_encode(['mesajlar' => $sonuc], JSON_UNESCAPED_UNICODE);
