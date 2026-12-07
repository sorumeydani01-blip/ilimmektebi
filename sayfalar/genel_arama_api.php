<?php
/**
 * Site geneli birleşik canlı arama API'si (JSON) — ana sayfadaki yeni
 * arama kutusunun arkasında çalışır. Kur'an (sûre+âyet), hadis (konu
 * eşleşmesi önceliğiyle), âlim ve râvi içeriklerini TEK istekte, her
 * kategoriden sınırlı sayıda (önizleme) sonuçla birlikte döner.
 *
 * Her kategori için hem "gosterilen" (dönen satır sayısı) hem "toplam"
 * (gerçek, sınırsız COUNT) ayrı ayrı verilir ki arayüz "ilk 5 gösteriliyor,
 * toplam 212 sonuç" gibi doğru bir özet gösterebilsin.
 */
declare(strict_types=1);

require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/kuran_arama_yardimci.php';
require_once __DIR__ . '/../dahil/bilesenler/hadis_konu_yardimci.php';

header('Content-Type: application/json; charset=utf-8');

const ONIZLEME_LIMIT = 5;

$pdo = veritabani_baglan();
$q = trim((string) ($_GET['q'] ?? ''));

$cevap = [
    'query' => $q,
    'dogrudan' => null,
    'sureler' => [],
    'ayetler' => ['gosterilen' => 0, 'toplam' => 0, 'kayitlar' => []],
    'hadis_konu' => null,
    'hadisler' => ['gosterilen' => 0, 'toplam' => 0, 'kayitlar' => []],
    'alimler' => ['gosterilen' => 0, 'toplam' => 0, 'kayitlar' => []],
    'raviler' => ['gosterilen' => 0, 'toplam' => 0, 'kayitlar' => []],
];

if ($q === '' || mb_strlen($q, 'UTF-8') < 2) {
    echo json_encode($cevap, JSON_UNESCAPED_UNICODE);
    exit;
}

// ---------- Doğrudan âyet eşleşmesi ("18:1" gibi) ----------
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

// ---------- Sûreler ----------
$sureAramaMetni = kuran_arama_sure_arama_metni($q);
$sureLike = '%' . $sureAramaMetni . '%';
$stmt = $pdo->prepare(
    'SELECT id, sira_no, isim_turkce, isim_arapca, anlam, ayet_sayisi
     FROM sureler WHERE isim_turkce LIKE ? OR isim_arapca LIKE ? OR anlam LIKE ?
     ORDER BY sira_no ASC LIMIT 6'
);
$stmt->execute([$sureLike, $sureLike, $sureLike]);
$sureSatirlari = $stmt->fetchAll();
foreach ($sureSatirlari as &$sr) {
    $sr['url'] = url('sayfalar/kuran/sure_detay.php?id=' . $sr['id']);
}
unset($sr);
$cevap['sureler'] = $sureSatirlari;

// ---------- Âyetler (meal/okunuş/Arapça) ----------
[$ayetSart, $ayetParametreler] = kuran_arama_ayet_sart($q);
$toplamAyetStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM ayetler a JOIN sureler s ON a.sure_id = s.id WHERE $ayetSart"
);
$toplamAyetStmt->execute($ayetParametreler);
$cevap['ayetler']['toplam'] = (int) $toplamAyetStmt->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT a.id, a.ayet_no, a.arapca_metin, a.transkripsiyon, a.meal, s.sira_no, s.isim_turkce
     FROM ayetler a JOIN sureler s ON a.sure_id = s.id
     WHERE $ayetSart ORDER BY s.sira_no ASC, a.ayet_no ASC LIMIT " . ONIZLEME_LIMIT
);
$stmt->execute($ayetParametreler);
$ayetKayitlari = [];
foreach ($stmt->fetchAll() as $r) {
    [$eslesenMetin, $eslesenAlan] = kuran_arama_eslesen_alan((string) ($r['meal'] ?? ''), $r['transkripsiyon'], $r['arapca_metin'], $q);
    $ayetKayitlari[] = [
        'id' => (int) $r['id'],
        'sira_no' => (int) $r['sira_no'],
        'ayet_no' => (int) $r['ayet_no'],
        'isim_turkce' => $r['isim_turkce'],
        'ozet' => kuran_arama_kisa_alinti_ham($eslesenMetin, $q),
        'alan' => $eslesenAlan,
        'url' => url('sayfalar/kuran/ayet_detay.php?id=' . $r['id'] . '&vurgu=' . urlencode($q)),
    ];
}
$cevap['ayetler']['gosterilen'] = count($ayetKayitlari);
$cevap['ayetler']['kayitlar'] = $ayetKayitlari;

// ---------- Hadisler: önce konu eşleşmesi, sonra literal metin ----------
$kanonikKonu = hadis_konu_sorgudan_eslestir($q, $pdo);
$konuEslesenIdler = [];
if ($kanonikKonu !== null) {
    [$konuHadisleriTumu, $konuGercekToplam] = hadis_konu_hadislerini_al($pdo, $kanonikKonu, ONIZLEME_LIMIT);
    $konuOnizleme = array_slice($konuHadisleriTumu, 0, ONIZLEME_LIMIT);
    foreach ($konuOnizleme as $kh) { $konuEslesenIdler[] = (int) $kh['id']; }
    $cevap['hadis_konu'] = [
        'ad' => $kanonikKonu,
        'toplam' => $konuGercekToplam,
        'gosterilen' => count($konuOnizleme),
        'kayitlar' => $konuOnizleme,
    ];
}

$hadisLike = '%' . $q . '%';
$disariTutulanSart = '';
$disariTutulanParam = [];
if ($konuEslesenIdler) {
    $yerTutucu = implode(',', array_fill(0, count($konuEslesenIdler), '?'));
    $disariTutulanSart = " AND h.id NOT IN ($yerTutucu)";
    $disariTutulanParam = $konuEslesenIdler;
}

$toplamHadisStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM hadisler h WHERE (h.turkce_metin LIKE ? OR h.arapca_metin LIKE ? OR h.hadis_no LIKE ?)$disariTutulanSart"
);
$toplamHadisStmt->execute(array_merge([$hadisLike, $hadisLike, $hadisLike], $disariTutulanParam));
$cevap['hadisler']['toplam'] = (int) $toplamHadisStmt->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT h.id, h.hadis_no, h.turkce_metin, k.isim AS kaynak_isim, k.kisaltma AS kaynak_kisa
     FROM hadisler h JOIN hadis_kaynaklari k ON k.id = h.kaynak_id
     WHERE (h.turkce_metin LIKE ? OR h.arapca_metin LIKE ? OR h.hadis_no LIKE ?)$disariTutulanSart
     ORDER BY h.id ASC LIMIT " . ONIZLEME_LIMIT
);
$stmt->execute(array_merge([$hadisLike, $hadisLike, $hadisLike], $disariTutulanParam));
$hadisKayitlari = [];
foreach ($stmt->fetchAll() as $r) {
    $hadisKayitlari[] = [
        'id' => (int) $r['id'],
        'hadis_no' => $r['hadis_no'],
        'kaynak' => $r['kaynak_kisa'] ?: $r['kaynak_isim'],
        'ozet' => mb_substr((string) $r['turkce_metin'], 0, 140, 'UTF-8') . (mb_strlen((string) $r['turkce_metin'], 'UTF-8') > 140 ? '…' : ''),
        'url' => url('sayfalar/hadis/detay.php?id=' . $r['id']),
    ];
}
$cevap['hadisler']['gosterilen'] = count($hadisKayitlari);
$cevap['hadisler']['kayitlar'] = $hadisKayitlari;

// ---------- Âlimler (Türkçe aksan farkına duyarsız eşleşme) ----------
$qNorm = kuran_arama_normallestir($q);
$tumAlimler = $pdo->query('SELECT isim, unvan, ozet_cumle, slug FROM ansiklopedi_alimler ORDER BY isim ASC')->fetchAll();
$eslesenAlimler = [];
foreach ($tumAlimler as $r) {
    $aday = kuran_arama_normallestir((string) $r['isim'] . ' ' . (string) ($r['unvan'] ?? '') . ' ' . (string) ($r['ozet_cumle'] ?? ''));
    if ($qNorm !== '' && str_contains($aday, $qNorm)) {
        $eslesenAlimler[] = $r;
    }
}
$cevap['alimler']['toplam'] = count($eslesenAlimler);
$alimKayitlari = [];
foreach (array_slice($eslesenAlimler, 0, ONIZLEME_LIMIT) as $r) {
    $alimKayitlari[] = [
        'isim' => $r['isim'],
        'unvan' => $r['unvan'],
        'ozet' => $r['ozet_cumle'],
        'url' => url('sayfalar/alimler/detay.php?slug=' . rawurlencode((string) $r['slug'])),
    ];
}
$cevap['alimler']['gosterilen'] = count($alimKayitlari);
$cevap['alimler']['kayitlar'] = $alimKayitlari;

// ---------- Râviler (Türkçe aksan farkına duyarsız eşleşme) ----------
$tumRaviler = $pdo->query('SELECT isim, tam_isim, tabaka, derece, slug FROM raviler ORDER BY isim ASC')->fetchAll();
$eslesenRaviler = [];
foreach ($tumRaviler as $r) {
    $aday = kuran_arama_normallestir((string) $r['isim'] . ' ' . (string) ($r['tam_isim'] ?? ''));
    if ($qNorm !== '' && str_contains($aday, $qNorm)) {
        $eslesenRaviler[] = $r;
    }
}
$cevap['raviler']['toplam'] = count($eslesenRaviler);
$raviKayitlari = [];
foreach (array_slice($eslesenRaviler, 0, ONIZLEME_LIMIT) as $r) {
    $raviKayitlari[] = [
        'isim' => $r['isim'],
        'tabaka' => $r['tabaka'],
        'derece' => $r['derece'],
        'url' => url('sayfalar/raviler/detay.php?slug=' . rawurlencode((string) $r['slug'])),
    ];
}
$cevap['raviler']['gosterilen'] = count($raviKayitlari);
$cevap['raviler']['kayitlar'] = $raviKayitlari;

echo json_encode($cevap, JSON_UNESCAPED_UNICODE);
