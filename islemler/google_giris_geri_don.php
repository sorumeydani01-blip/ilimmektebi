<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../ayarlar/google_oauth_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';
require_once __DIR__ . '/../dahil/sosyal_yardimci.php';

function google_giris_hata_ile_don(string $kod): void
{
    header('Location: ' . url('sayfalar/giris.php') . '?hata=' . urlencode($kod));
    exit;
}

if (!google_oauth_aktif_mi()) {
    google_giris_hata_ile_don('google_kapali');
}

$gelen_durum = (string) ($_GET['state'] ?? '');
$beklenen_durum = (string) ($_SESSION['google_oauth_durum'] ?? '');
unset($_SESSION['google_oauth_durum']);
if ($gelen_durum === '' || $beklenen_durum === '' || !hash_equals($beklenen_durum, $gelen_durum)) {
    google_giris_hata_ile_don('gecersiz_durum');
}

$kod = (string) ($_GET['code'] ?? '');
if ($kod === '') {
    google_giris_hata_ile_don('kod_yok');
}

// 1) Yetkilendirme kodunu erişim tokenine çevir
$ch = curl_init('https://oauth2.googleapis.com/token');
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POSTFIELDS     => http_build_query([
        'code'          => $kod,
        'client_id'     => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri'  => google_yonlendirme_adresi(),
        'grant_type'    => 'authorization_code',
    ]),
    CURLOPT_TIMEOUT => 10,
]);
$yanit = curl_exec($ch);
$http_kodu = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
if ($yanit === false || $http_kodu !== 200) {
    google_giris_hata_ile_don('token_hatasi');
}
$token_verisi = json_decode((string) $yanit, true);
$erisim_tokeni = $token_verisi['access_token'] ?? null;
if (!$erisim_tokeni) {
    google_giris_hata_ile_don('token_hatasi');
}

// 2) Google profil bilgilerini al
$ch2 = curl_init('https://www.googleapis.com/oauth2/v3/userinfo');
curl_setopt_array($ch2, [
    CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $erisim_tokeni],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 10,
]);
$profil_yaniti = curl_exec($ch2);
curl_close($ch2);
$profil = json_decode((string) $profil_yaniti, true);
$google_id = $profil['sub'] ?? null;
$eposta    = $profil['email'] ?? null;
$ad        = $profil['name'] ?? ($eposta ? strstr($eposta, '@', true) : 'kullanici');
$avatar    = $profil['picture'] ?? null;

if (!$google_id) {
    google_giris_hata_ile_don('profil_alinamadi');
}

$pdo = veritabani_baglan();

// 3) Google id ile eşleşen kullanıcı var mı
$ifade = $pdo->prepare('SELECT * FROM kullanicilar WHERE google_id = ? LIMIT 1');
$ifade->execute([$google_id]);
$kullanici = $ifade->fetch();

// Aynı e-postayla kayıtlı normal hesap varsa eşleştir
if (!$kullanici && $eposta) {
    $ifade = $pdo->prepare('SELECT * FROM kullanicilar WHERE eposta = ? LIMIT 1');
    $ifade->execute([$eposta]);
    $kullanici = $ifade->fetch();
    if ($kullanici) {
        $guncelle = $pdo->prepare('UPDATE kullanicilar SET google_id = ? WHERE id = ?');
        $guncelle->execute([$google_id, $kullanici['id']]);
    }
}

// Hiç eşleşme yoksa yeni kullanıcı oluştur
if (!$kullanici) {
    $taban_adi = (string) preg_replace('/[^a-zA-Z0-9_]/', '', str_replace(' ', '_', (string) $ad));
    $taban_adi = $taban_adi !== '' ? mb_substr($taban_adi, 0, 40) : 'kullanici';
    $kullanici_adi = $taban_adi;
    $sayac = 0;
    while (true) {
        $kontrol = $pdo->prepare('SELECT 1 FROM kullanicilar WHERE kullanici_adi = ? LIMIT 1');
        $kontrol->execute([$kullanici_adi]);
        if (!$kontrol->fetchColumn()) {
            break;
        }
        $sayac++;
        $kullanici_adi = $taban_adi . $sayac;
    }

    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $ekle = $pdo->prepare('INSERT INTO kullanicilar (kullanici_adi, sifre_hash, eposta, avatar_url, google_id, giris_tipi, puan, kayit_ip_adresi, son_ip_adresi)
                            VALUES (?, NULL, ?, ?, ?, "google", 0, ?, ?)');
    $ekle->execute([$kullanici_adi, $eposta, $avatar, $google_id, $ip, $ip]);
    $yeni_id = (int) $pdo->lastInsertId();

    // Yeni kayıt olan her kullanıcıya hoş geldin puanı (kullanıcı isteği: "ilk kayıt olanlara 50 puan ver").
    puan_ekle($pdo, $yeni_id, 50, 'kayit_bonusu');

    $ifade = $pdo->prepare('SELECT * FROM kullanicilar WHERE id = ? LIMIT 1');
    $ifade->execute([$yeni_id]);
    $kullanici = $ifade->fetch();
}

if ($kullanici['hesap_durumu'] !== 'aktif') {
    google_giris_hata_ile_don('hesap_pasif');
}

$guncelle = $pdo->prepare('UPDATE kullanicilar SET son_giris_tarihi = NOW(), son_ip_adresi = ? WHERE id = ?');
$guncelle->execute([$_SERVER['REMOTE_ADDR'] ?? null, $kullanici['id']]);
giris_kaydet($pdo, (int) $kullanici['id'], 'google');

session_regenerate_id(true);
$_SESSION['kullanici_id']  = (int) $kullanici['id'];
$_SESSION['kullanici_adi'] = $kullanici['kullanici_adi'];
$_SESSION['yonetim_paneli_erisimi'] = oturum_yonetim_erisimi_var_mi($pdo, (int) $kullanici['id']);

header('Location: ' . url('index.php'));
exit;
