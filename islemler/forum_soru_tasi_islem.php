<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';
require_once __DIR__ . '/../dahil/sosyal_yardimci.php';

$benim_id = $_SESSION['kullanici_id'] ?? null;
$pdo = veritabani_baglan();
$soru_id = (int) ($_POST['soru_id'] ?? 0);
$donus = guvenli_yonlendirme((string) ($_POST['donus'] ?? ''), url('sosyal-alan/soru_detay.php?id=' . $soru_id));
$ayrac = str_contains($donus, '?') ? '&' : '?';

if (!$benim_id || !moderator_yetkisi_var_mi($pdo, (int) $benim_id, 'soru_tasima')) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $soru_id <= 0) {
    header('Location: ' . $donus . $ayrac . 'hata=gecersiz');
    exit;
}

$yeniKategori = (string) ($_POST['kategori'] ?? '');
$gecerliKategoriler = array_keys(forum_kategoriler($pdo));
if (!in_array($yeniKategori, $gecerliKategoriler, true)) {
    header('Location: ' . $donus . $ayrac . 'hata=gecersiz_kategori');
    exit;
}

$ifade = $pdo->prepare('SELECT id, kullanici_id, kategori, baslik FROM sorular WHERE id = ? AND silindi = 0 LIMIT 1');
$ifade->execute([$soru_id]);
$soru = $ifade->fetch();
if (!$soru) {
    header('Location: ' . $donus . $ayrac . 'hata=bulunamadi');
    exit;
}

if ($soru['kategori'] === $yeniKategori) {
    header('Location: ' . $donus);
    exit;
}

$eskiKategori = (string) $soru['kategori'];
$pdo->prepare('UPDATE sorular SET kategori = ? WHERE id = ?')->execute([$yeniKategori, $soru_id]);

eylem_kaydet(
    $pdo,
    (int) $benim_id,
    (int) $soru['kullanici_id'],
    'forum_soru_tasima',
    'soru_id=' . $soru_id . ' eski_kategori=' . $eskiKategori . ' yeni_kategori=' . $yeniKategori . ' baslik=' . mb_substr((string) $soru['baslik'], 0, 120)
);

header('Location: ' . $donus . $ayrac . 'basari=1');
exit;
