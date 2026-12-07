<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/sosyal_yardimci.php';

function kayit_hata_ile_don(string $kod): void
{
    header('Location: ' . url('sayfalar/kayit.php') . '?hata=' . urlencode($kod));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url('sayfalar/kayit.php'));
    exit;
}

$kullanici_adi = trim((string) ($_POST['kullanici_adi'] ?? ''));
$eposta        = trim((string) ($_POST['eposta'] ?? ''));
$sifre         = (string) ($_POST['sifre'] ?? '');
$sifre_tekrar  = (string) ($_POST['sifre_tekrar'] ?? '');

if (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $kullanici_adi)) {
    kayit_hata_ile_don('gecersiz_kullanici_adi');
}
if (!sifre_guclu_mu($sifre)) {
    kayit_hata_ile_don('zayif_sifre');
}
if ($sifre !== $sifre_tekrar) {
    kayit_hata_ile_don('sifre_eslesmiyor');
}
if ($eposta !== '' && !filter_var($eposta, FILTER_VALIDATE_EMAIL)) {
    kayit_hata_ile_don('gecersiz_eposta');
}

$pdo = veritabani_baglan();

$kontrol = $pdo->prepare('SELECT 1 FROM kullanicilar WHERE kullanici_adi = ? LIMIT 1');
$kontrol->execute([$kullanici_adi]);
if ($kontrol->fetchColumn()) {
    kayit_hata_ile_don('kullanici_adi_alinmis');
}

if ($eposta !== '') {
    $kontrol2 = $pdo->prepare('SELECT 1 FROM kullanicilar WHERE eposta = ? LIMIT 1');
    $kontrol2->execute([$eposta]);
    if ($kontrol2->fetchColumn()) {
        kayit_hata_ile_don('eposta_alinmis');
    }
}

$hash = password_hash($sifre, PASSWORD_DEFAULT);
$ip = $_SERVER['REMOTE_ADDR'] ?? null;

$ekle = $pdo->prepare('INSERT INTO kullanicilar (kullanici_adi, sifre_hash, eposta, giris_tipi, puan, kayit_ip_adresi, son_ip_adresi)
                        VALUES (?, ?, ?, "normal", 0, ?, ?)');
$ekle->execute([$kullanici_adi, $hash, $eposta !== '' ? $eposta : null, $ip, $ip]);

$yeni_id = (int) $pdo->lastInsertId();

// Yeni kayıt olan her kullanıcıya hoş geldin puanı (kullanıcı isteği: "ilk kayıt olanlara 50 puan ver").
puan_ekle($pdo, $yeni_id, 50, 'kayit_bonusu');

session_regenerate_id(true);
$_SESSION['kullanici_id']  = $yeni_id;
$_SESSION['kullanici_adi'] = $kullanici_adi;
$_SESSION['yonetim_paneli_erisimi'] = false;

header('Location: ' . url('index.php'));
exit;
