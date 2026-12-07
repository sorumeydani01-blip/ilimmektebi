<?php
/**
 * Hadis canlı arama API'si (JSON) — hadis/index.php sayfasındaki JS tarafından
 * kullanıcı yazdıkça çağrılır. index.php'deki modSearch sorgusuyla birebir
 * aynı mantığı kullanır (yalnızca JSON'a çevrilmiş hâli).
 *
 * Dönen yapı:
 * {
 *   "query": "...",
 *   "hadisler": [ {id, hadis_no, metin_ozet, ravi, url} ],
 *   "toplam": <VERİTABANINDAKİ gerçek eşleşen hadis sayısı, kaynak başına 30 limitinden bağımsız>,
 *   "gosterilen": <bu yanıtta fiilen listelenen hadis sayısı>,
 *   "konu_eslesme": null | {ad, hadisler: [...], toplam, gosterilen}
 * }
 *
 * Not: Akıllı arama — eşleşme SADECE hadis metni (Türkçe/Arapça) ve hadis
 * numarasında aranır; ravi/isnad alanı KASITLI OLARAK aranmaz. Aksi halde
 * "mehdi" gibi bir konu kelimesi, "Abdurrahman b. Mehdi" gibi ravi isimleriyle
 * eşleşip alakasız sonuçları doldurur. Ayrıca sorgu bilinen bir KONU
 * etiketiyle (hadisler.temalar) eşleşiyorsa, o konuya etiketlenmiş hadisler
 * "konu_eslesme" altında ayrı ve öncelikli olarak döner (bkz.
 * dahil/bilesenler/hadis_konu_yardimci.php).
 */
declare(strict_types=1);

require_once __DIR__ . '/../../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../../dahil/bilesenler/hadis_konu_yardimci.php';

header('Content-Type: application/json; charset=utf-8');

$pdo = veritabani_baglan();
$q = trim((string) ($_GET['q'] ?? ''));
// Tum kaynaklarda (Buhari/Muslim/Ebu Davud/Tirmizi/Nesai/Muvatta/...) arar.

$cevap = [
    'query' => $q,
    'hadisler' => [],
    'toplam' => 0,
    'konu_eslesme' => null,
];

if ($q === '' || mb_strlen($q, 'UTF-8') < 2) {
    echo json_encode($cevap, JSON_UNESCAPED_UNICODE);
    exit;
}

$PER_KAYNAK = 30;
$like = '%' . $q . '%';
$kaynakIdleriArama = $pdo->query('SELECT id FROM hadis_kaynaklari ORDER BY id ASC')->fetchAll(PDO::FETCH_COLUMN);
$aramaStmt = $pdo->prepare(
    "SELECT h.id, h.hadis_no, h.turkce_metin, h.ravi, hk.isim AS kaynak_adi
     FROM hadisler h
     JOIN hadis_kaynaklari hk ON hk.id = h.kaynak_id
     WHERE h.kaynak_id = ?
       AND (h.turkce_metin LIKE ? OR h.arapca_metin LIKE ? OR h.hadis_no LIKE ?)
     ORDER BY h.id ASC LIMIT $PER_KAYNAK"
);
$satirlar = [];
foreach ($kaynakIdleriArama as $kid) {
    $aramaStmt->execute([$kid, $like, $like, $like]);
    foreach ($aramaStmt->fetchAll() as $satir) { $satirlar[] = $satir; }
}

// Kapasiteden bagimsiz GERCEK toplam (tum kaynaklar, LIMIT yok) - kullaniciya
// "kac sonuc bulundu" bilgisini dogru vermek icin.
$gercekToplamStmt = $pdo->prepare(
    'SELECT COUNT(*) FROM hadisler h
     WHERE (h.turkce_metin LIKE ? OR h.arapca_metin LIKE ? OR h.hadis_no LIKE ?)'
);
$gercekToplamStmt->execute([$like, $like, $like]);
$gercekToplam = (int) $gercekToplamStmt->fetchColumn();

$sonuc = [];
foreach ($satirlar as $h) {
    $metin = (string) $h['turkce_metin'];
    $ozet = mb_substr($metin, 0, 150) . (mb_strlen($metin) > 150 ? '…' : '');
    $sonuc[] = [
        'id' => (int) $h['id'],
        'hadis_no' => $h['hadis_no'],
        'metin_ozet' => $ozet, // düz metin — istemci tarafında escape edilir
        'ravi' => $h['ravi'] ?: null,
        'kaynak_adi' => $h['kaynak_adi'] ?: null,
        'url' => url('sayfalar/hadis/detay.php?id=' . $h['id']),
    ];
}

$cevap['hadisler'] = $sonuc;
$cevap['toplam'] = $gercekToplam;
$cevap['gosterilen'] = count($sonuc);

// Akilli arama: sorgu bilinen bir KONU etiketiyle eslesiyorsa, o konudaki
// hadisleri ayri/oncelikli bir blok olarak ekle; duz-metin listesinden de
// (ustteki $cevap['hadisler']) ayni id'leri cikar ki iki kez gorunmesin.
$kanonikKonu = hadis_konu_sorgudan_eslestir($q, $pdo);
if ($kanonikKonu !== null) {
    [$konuHadisleri, $konuGercekToplam] = hadis_konu_hadislerini_al($pdo, $kanonikKonu);
    $konuIdSeti = array_flip(array_map(fn($h) => (int) $h['id'], $konuHadisleri));

    $konuSonuc = [];
    foreach ($konuHadisleri as $h) {
        $metin = (string) $h['turkce_metin'];
        $ozet = mb_substr($metin, 0, 150) . (mb_strlen($metin) > 150 ? '…' : '');
        $konuSonuc[] = [
            'id' => (int) $h['id'],
            'hadis_no' => $h['hadis_no'],
            'metin_ozet' => $ozet,
            'ravi' => $h['ravi'] ?: null,
            'kaynak_adi' => $h['kaynak_adi'] ?: null,
            'url' => url('sayfalar/hadis/detay.php?id=' . $h['id']),
        ];
    }

    $cevap['konu_eslesme'] = [
        'ad' => $kanonikKonu,
        'hadisler' => $konuSonuc,
        'toplam' => $konuGercekToplam,
        'gosterilen' => count($konuSonuc),
    ];

    // Duz-metin listesinden konu-eslesmesinde zaten gosterilenleri cikar.
    $cevap['hadisler'] = array_values(array_filter($cevap['hadisler'], function ($h) use ($konuIdSeti) {
        return !isset($konuIdSeti[$h['id']]);
    }));
    $cevap['gosterilen'] = count($cevap['hadisler']);
}

echo json_encode($cevap, JSON_UNESCAPED_UNICODE);
