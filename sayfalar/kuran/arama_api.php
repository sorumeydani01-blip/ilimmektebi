<?php
/**
 * Canlı arama API'si (JSON) — arama.php sayfasındaki JS tarafından
 * kullanıcı yazdıkça çağrılır. Sunucu tarafı fallback'siz, salt AJAX ucu.
 *
 * Dönen yapı:
 * {
 *   "query": "...",
 *   "sureler": [ {id, sira_no, isim_turkce, isim_arapca, anlam, ayet_sayisi} ],
 *   "ayetler": [ {id, sira_no, ayet_no, isim_turkce, ozet, adet, url} ],
 *   "toplam_ayet": <eşleşen ayet sayısı>,
 *   "toplam_gecis": <toplam kelime geçiş sayısı (yaklaşık, en fazla 300 ayet üzerinden)>
 * }
 */
declare(strict_types=1);

require_once __DIR__ . '/../../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../../dahil/kuran_arama_yardimci.php';

header('Content-Type: application/json; charset=utf-8');

// gecis_sayisi() ve kisa_alinti() artık dahil/kuran_arama_yardimci.php içinde
// kuran_arama_gecis_sayisi() / kuran_arama_kisa_alinti() olarak paylaşılıyor
// (sureler.php içindeki ayet-içeriği aramasıyla aynı mantığı kullansın diye).

$pdo = veritabani_baglan();
$q = trim((string) ($_GET['q'] ?? ''));

$cevap = [
    'query' => $q,
    'dogrudan' => null,
    'sureler' => [],
    'ayetler' => [],
    'toplam_ayet' => 0,
    'toplam_gecis' => 0,
];

if ($q === '' || mb_strlen($q, 'UTF-8') < 2) {
    echo json_encode($cevap, JSON_UNESCAPED_UNICODE);
    exit;
}

// Doğrudan eşleşme: "54:24", "54/24" veya "kamer 24" / "kamer suresi 24" gibi sûre+ayet kalıpları
$dogrudan = kuran_dogrudan_esleme_bul($pdo, $q);
if ($dogrudan) {
    $sure = $dogrudan['sure'];
    $ayet = $dogrudan['ayet'];
    $cevap['dogrudan'] = [
        'sira_no' => (int) $sure['sira_no'],
        'ayet_no' => $dogrudan['ayet_no'],
        'isim_turkce' => $sure['isim_turkce'],
        'ayet_bulundu' => $ayet !== null,
        'arapca_metin' => $ayet['arapca_metin'] ?? null,
        'meal' => $ayet['meal'] ?? null,
        'url' => $ayet
            ? url('sayfalar/kuran/ayet_detay.php?id=' . $ayet['id'] . '&vurgu=' . urlencode($q))
            : url('sayfalar/kuran/sure_detay.php?id=' . $sure['id']),
    ];
}

$sureAramaMetni = kuran_arama_sure_arama_metni($q);
$sureLike = '%' . $sureAramaMetni . '%';

// Sûre adı / anlamı eşleşmesi ("suresi"/"sûresi" gibi ekler ayıklanarak)
$stmt = $pdo->prepare(
    'SELECT id, sira_no, isim_turkce, isim_arapca, anlam, ayet_sayisi
     FROM sureler
     WHERE isim_turkce LIKE ? OR isim_arapca LIKE ? OR anlam LIKE ?
     ORDER BY sira_no ASC LIMIT 10'
);
$stmt->execute([$sureLike, $sureLike, $sureLike]);
$sureSatirlari = $stmt->fetchAll();
foreach ($sureSatirlari as &$sr) {
    $sr['url_sure'] = url('sayfalar/kuran/sure_detay.php?id=' . $sr['id']);
}
unset($sr);
$cevap['sureler'] = $sureSatirlari;

// Ayet metni / meali / okunuşu eşleşmesi (en fazla 300 ayet üzerinden)
[$ayetSart, $ayetParametreler] = kuran_arama_ayet_sart($q);
$stmt = $pdo->prepare(
    "SELECT a.id, a.ayet_no, a.arapca_metin, a.transkripsiyon, a.meal, s.sira_no, s.isim_turkce
     FROM ayetler a JOIN sureler s ON a.sure_id = s.id
     WHERE $ayetSart
     ORDER BY s.sira_no ASC, a.ayet_no ASC LIMIT 300"
);
$stmt->execute($ayetParametreler);
$satirlar = $stmt->fetchAll();

$sonuc = [];
$toplamGecis = 0;
foreach ($satirlar as $r) {
    $adet = kuran_arama_gecis_sayisi($r['meal'], $q) + kuran_arama_gecis_sayisi($r['transkripsiyon'], $q) + kuran_arama_gecis_sayisi($r['arapca_metin'], $q);
    if ($adet < 1) {
        $adet = 1; // LIKE eşleşti ama tam sayaç 0 çıkarsa (örn. sadece Arapça harflerde) en az 1 göster
    }
    $toplamGecis += $adet;
    [$eslesenMetin, $eslesenAlan] = kuran_arama_eslesen_alan((string) ($r['meal'] ?? ''), $r['transkripsiyon'], $r['arapca_metin'], $q);
    $sonuc[] = [
        'id' => (int) $r['id'],
        'sira_no' => (int) $r['sira_no'],
        'ayet_no' => (int) $r['ayet_no'],
        'isim_turkce' => $r['isim_turkce'],
        'ozet' => kuran_arama_kisa_alinti_ham($eslesenMetin, $q), // düz metin — istemci tarafında kacisYap() ile escape edilir
        'alan' => $eslesenAlan, // 'meal' | 'okunus' | 'arapca' — terim gerçekte hangi alanda geçiyor
        'adet' => $adet,
        'url' => url('sayfalar/kuran/ayet_detay.php?id=' . $r['id'] . '&vurgu=' . urlencode($q)),
    ];
}

$cevap['ayetler'] = $sonuc;
$cevap['toplam_ayet'] = count($sonuc);
$cevap['toplam_gecis'] = $toplamGecis;

echo json_encode($cevap, JSON_UNESCAPED_UNICODE);
