<?php
/**
 * Forum (Sosyal Alan) canlı arama API'si (JSON) — sosyal-alan/index.php
 * sayfasındaki JS tarafından kullanıcı yazdıkça çağrılır. index.php'deki
 * soru-sorgusu mantığıyla birebir aynıdır (kategori filtresi dahil).
 *
 * Dönen yapı:
 * { "query": "...", "sorular": [ {baslik, ozet, tarih, url, kat_simge, kat_etiket,
 *   kat_renk, yazan, yazan_url, yazan_harf, avatar_url, cevap_sayisi} ] }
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
$kategoriler = forum_kategoriler($pdo);

$q = trim((string) ($_GET['q'] ?? ''));
$secili_kategori = (string) ($_GET['kategori'] ?? '');
if ($secili_kategori !== '' && !isset($kategoriler[$secili_kategori])) {
    $secili_kategori = '';
}

$cevap = ['query' => $q, 'sorular' => []];

if ($q === '' || mb_strlen($q, 'UTF-8') < 2) {
    echo json_encode($cevap, JSON_UNESCAPED_UNICODE);
    exit;
}

$sql = 'SELECT s.*, k.kullanici_adi, k.avatar_url,
               (SELECT COUNT(*) FROM cevaplar c WHERE c.soru_id = s.id) AS cevap_sayisi
        FROM sorular s
        JOIN kullanicilar k ON k.id = s.kullanici_id';
$kosullar = ['(s.baslik LIKE ? OR s.icerik LIKE ?)', 's.silindi = 0'];
$params = ['%' . $q . '%', '%' . $q . '%'];
if ($secili_kategori !== '') {
    $kosullar[] = 's.kategori = ?';
    $params[] = $secili_kategori;
}
$sql .= ' WHERE ' . implode(' AND ', $kosullar) . ' ORDER BY s.olusturma_tarihi DESC LIMIT 50';
$ifade = $pdo->prepare($sql);
$ifade->execute($params);
$sorular = $ifade->fetchAll();

$sonuc = [];
foreach ($sorular as $s) {
    $kat = forum_kategori_bilgisi($pdo, $s['kategori']);
    $icerik = (string) ($s['icerik'] ?? '');
    $sonuc[] = [
        'baslik' => $s['baslik'],
        'ozet' => mb_substr($icerik, 0, 220),
        'tarih' => date('d.m.Y H:i', strtotime((string) $s['olusturma_tarihi'])),
        'url' => url('sosyal-alan/soru_detay.php?id=' . (int) $s['id']),
        'kat_simge' => $kat['simge'],
        'kat_etiket' => $kat['etiket'],
        'kat_renk' => forum_kategori_renk_css($kat['renk']),
        'yazan' => $s['kullanici_adi'],
        'yazan_url' => url('sayfalar/profil.php?k=' . urlencode($s['kullanici_adi'])),
        'yazan_harf' => mb_strtoupper(mb_substr($s['kullanici_adi'], 0, 1, 'UTF-8'), 'UTF-8'),
        'avatar_url' => $s['avatar_url'] ?: null,
        'cevap_sayisi' => (int) $s['cevap_sayisi'],
    ];
}

$cevap['sorular'] = $sonuc;
echo json_encode($cevap, JSON_UNESCAPED_UNICODE);
