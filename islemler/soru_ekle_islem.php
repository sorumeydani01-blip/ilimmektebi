<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/sosyal_yardimci.php';
require_once __DIR__ . '/../dahil/kelime_filtresi.php';

if (!isset($_SESSION['kullanici_id'])) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url('sosyal-alan/soru_ekle.php'));
    exit;
}

$pdo = veritabani_baglan();
$benim_id = (int) $_SESSION['kullanici_id'];

$baslik = trim((string) ($_POST['baslik'] ?? ''));
$kategori = (string) ($_POST['kategori'] ?? '');
$icerik = trim((string) ($_POST['icerik'] ?? ''));

$gecerli_kategoriler = array_keys(forum_kategoriler($pdo));

if ($baslik === '' || !in_array($kategori, $gecerli_kategoriler, true) || $icerik === '') {
    header('Location: ' . url('sosyal-alan/soru_ekle.php') . '?hata=eksik');
    exit;
}
if (mb_strlen($icerik) < 15) {
    header('Location: ' . url('sosyal-alan/soru_ekle.php') . '?hata=kisa');
    exit;
}

// Yasaklı kelime filtresi: yakalanırsa paylaşma, yazılanı kaybettirme.
if ($__yasak = yasakli_kelime_bul($pdo, $baslik, $icerik)) {
    $_SESSION['filtre_taslak_soru'] = ['baslik' => $baslik, 'icerik' => $icerik, 'kategori' => $kategori, 'kelime' => $__yasak];
    header('Location: ' . url('sosyal-alan/soru_ekle.php') . '?hata=yasakli');
    exit;
}

if (mb_strlen($baslik) > 200) {
    $baslik = mb_substr($baslik, 0, 200);
}
if (mb_strlen($icerik) > 4000) {
    $icerik = mb_substr($icerik, 0, 4000);
}

$ekle = $pdo->prepare('INSERT INTO sorular (kullanici_id, baslik, icerik, kategori) VALUES (?, ?, ?, ?)');
$ekle->execute([$benim_id, $baslik, $icerik, $kategori]);
$yeni_id = (int) $pdo->lastInsertId();

// Soru sorma puanı (kullanıcı katılımını teşvik için — Faz 3 ile birlikte eklendi).
puan_ekle($pdo, $benim_id, 5, 'soru_sorma');

header('Location: ' . url('sosyal-alan/soru_detay.php?id=' . $yeni_id));
exit;
