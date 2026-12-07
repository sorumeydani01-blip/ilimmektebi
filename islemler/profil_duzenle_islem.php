<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';

function profil_duzenle_hata_ile_don(string $kod): void
{
    header('Location: ' . url('sayfalar/profil_duzenle.php') . '?hata=' . urlencode($kod));
    exit;
}

if (!isset($_SESSION['kullanici_id'])) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url('sayfalar/profil_duzenle.php'));
    exit;
}

$pdo = veritabani_baglan();
$benim_id = (int) $_SESSION['kullanici_id'];

$ifade = $pdo->prepare('SELECT * FROM kullanicilar WHERE id = ? LIMIT 1');
$ifade->execute([$benim_id]);
$kullanici = $ifade->fetch();
if (!$kullanici) {
    header('Location: ' . url('islemler/cikis_islem.php'));
    exit;
}

// --- Genel profil bilgileri ---
$ad_soyad = trim((string) ($_POST['ad_soyad'] ?? ''));
$hakkinda = trim((string) ($_POST['hakkinda'] ?? ''));
$eposta = trim((string) ($_POST['eposta'] ?? ''));
$avatar_url = trim((string) ($_POST['avatar_url'] ?? ''));
$ilgi_alanlari = trim((string) ($_POST['ilgi_alanlari'] ?? ''));
$sehir = trim((string) ($_POST['sehir'] ?? ''));
$ulke = trim((string) ($_POST['ulke'] ?? ''));
$dogum_tarihi = trim((string) ($_POST['dogum_tarihi'] ?? ''));

// --- Gizlilik, duvar ve mesaj ayarları ---
$gorunurluk = (string) ($_POST['profil_gorunurlugu'] ?? 'herkese_acik');
if (!in_array($gorunurluk, ['herkese_acik', 'sadece_arkadaslar', 'gizli'], true)) {
    $gorunurluk = 'herkese_acik';
}
$duvar_yorum_izni = (string) ($_POST['duvar_yorum_izni'] ?? 'herkes');
if (!in_array($duvar_yorum_izni, ['herkes', 'arkadaslar', 'kapali'], true)) {
    $duvar_yorum_izni = 'herkes';
}
$dm_izni = (string) ($_POST['dm_izni'] ?? 'herkes');
if (!in_array($dm_izni, ['herkes', 'arkadaslar', 'kimse'], true)) {
    $dm_izni = 'herkes';
}
$cevrimici_gizli = isset($_POST['cevrimici_gizli']) ? 1 : 0;
$son_gorulme_gizli = isset($_POST['son_gorulme_gizli']) ? 1 : 0;
$okundu_bilgisi_kapali = isset($_POST['okundu_bilgisi_kapali']) ? 1 : 0;
$tesekkur_gizli = isset($_POST['tesekkur_gizli']) ? 1 : 0;

// --- Bildirim tercihleri ---
$bildirim_cevap = isset($_POST['bildirim_cevap']) ? 1 : 0;
$bildirim_tesekkur = isset($_POST['bildirim_tesekkur']) ? 1 : 0;
$bildirim_duvar_yorum = isset($_POST['bildirim_duvar_yorum']) ? 1 : 0;
$bildirim_arkadaslik = isset($_POST['bildirim_arkadaslik']) ? 1 : 0;
$bildirim_mesaj = isset($_POST['bildirim_mesaj']) ? 1 : 0;
$bildirim_eposta_ozet = isset($_POST['bildirim_eposta_ozet']) ? 1 : 0;

// --- Şifre değiştirme ---
$mevcut_sifre = (string) ($_POST['mevcut_sifre'] ?? '');
$yeni_sifre = (string) ($_POST['yeni_sifre'] ?? '');
$yeni_sifre_tekrar = (string) ($_POST['yeni_sifre_tekrar'] ?? '');

// Fotoğraf dosyası yüklendiyse doğrula, kaydet ve avatar_url'i o dosyaya işaret ettir.
$avatar_dosyadan_geldi = false;
if (isset($_FILES['avatar_dosya']) && $_FILES['avatar_dosya']['error'] !== UPLOAD_ERR_NO_FILE) {
    if ($_FILES['avatar_dosya']['error'] !== UPLOAD_ERR_OK) {
        profil_duzenle_hata_ile_don('gecersiz_avatar_dosyasi');
    }
    $boyut = (int) $_FILES['avatar_dosya']['size'];
    if ($boyut <= 0 || $boyut > 3 * 1024 * 1024) {
        profil_duzenle_hata_ile_don('gecersiz_avatar_dosyasi');
    }
    $gecici_yol = (string) $_FILES['avatar_dosya']['tmp_name'];
    $bilgi = @getimagesize($gecici_yol);
    $mimeUzanti = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    $mime = is_array($bilgi) ? (string) ($bilgi['mime'] ?? '') : '';
    if ($bilgi === false || !isset($mimeUzanti[$mime])) {
        profil_duzenle_hata_ile_don('gecersiz_avatar_dosyasi');
    }
    $hedef_klasor = __DIR__ . '/../kaynaklar/uploads/avatarlar/';
    if (!is_dir($hedef_klasor) && !mkdir($hedef_klasor, 0755, true) && !is_dir($hedef_klasor)) {
        profil_duzenle_hata_ile_don('gecersiz_avatar_dosyasi');
    }
    $dosya_adi = 'kullanici_' . $benim_id . '_' . bin2hex(random_bytes(5)) . '.' . $mimeUzanti[$mime];
    if (!move_uploaded_file($gecici_yol, $hedef_klasor . $dosya_adi)) {
        profil_duzenle_hata_ile_don('gecersiz_avatar_dosyasi');
    }
    $avatar_url = url('kaynaklar/uploads/avatarlar/' . $dosya_adi);
    $avatar_dosyadan_geldi = true;
}

if ($eposta !== '' && !filter_var($eposta, FILTER_VALIDATE_EMAIL)) {
    profil_duzenle_hata_ile_don('gecersiz_eposta');
}
// Daha önce dosya yüklemesiyle kaydedilmiş avatar_url, site-göreli bir yol
// olabilir (ör. "/islamokulu/kaynaklar/uploads/..."), ki bu FILTER_VALIDATE_URL
// için geçersizdir. Kullanıcı bu alana dokunmadan formu tekrar kaydettiğinde
// (ad/e-posta/hakkında gibi başka alanları değiştirirken) kayıt tamamen
// engelleniyordu — bu yüzden site-göreli yollar da kabul ediliyor.
if (!$avatar_dosyadan_geldi && $avatar_url !== '' && !filter_var($avatar_url, FILTER_VALIDATE_URL) && !str_starts_with($avatar_url, '/')) {
    profil_duzenle_hata_ile_don('gecersiz_avatar');
}
if (mb_strlen($hakkinda) > 1000) {
    $hakkinda = mb_substr($hakkinda, 0, 1000);
}
if (mb_strlen($ilgi_alanlari) > 500) {
    $ilgi_alanlari = mb_substr($ilgi_alanlari, 0, 500);
}
if ($dogum_tarihi !== '') {
    $d = DateTime::createFromFormat('Y-m-d', $dogum_tarihi);
    if (!$d || $d->format('Y-m-d') !== $dogum_tarihi) {
        profil_duzenle_hata_ile_don('gecersiz_tarih');
    }
}

$sifre_degisiyor = $yeni_sifre !== '';

// Şifre değişiyorsa mevcut şifre doğrulanmalı (güvenlik).
if ($sifre_degisiyor && $kullanici['sifre_hash']) {
    if ($mevcut_sifre === '' || !password_verify($mevcut_sifre, $kullanici['sifre_hash'])) {
        profil_duzenle_hata_ile_don('mevcut_sifre_hatali');
    }
}

if ($sifre_degisiyor) {
    if (!sifre_guclu_mu($yeni_sifre)) {
        profil_duzenle_hata_ile_don('zayif_sifre');
    }
    if ($yeni_sifre !== $yeni_sifre_tekrar) {
        profil_duzenle_hata_ile_don('sifre_eslesmiyor');
    }
}

$alanlar = [
    'ad_soyad = ?', 'hakkinda = ?', 'eposta = ?', 'avatar_url = ?', 'ilgi_alanlari = ?',
    'sehir = ?', 'ulke = ?', 'dogum_tarihi = ?', 'profil_gorunurlugu = ?',
    'duvar_yorum_izni = ?', 'dm_izni = ?', 'cevrimici_gizli = ?', 'son_gorulme_gizli = ?',
    'okundu_bilgisi_kapali = ?', 'tesekkur_gizli = ?', 'bildirim_cevap = ?', 'bildirim_tesekkur = ?',
    'bildirim_duvar_yorum = ?', 'bildirim_arkadaslik = ?', 'bildirim_mesaj = ?', 'bildirim_eposta_ozet = ?',
];
$degerler = [
    $ad_soyad !== '' ? $ad_soyad : null,
    $hakkinda !== '' ? $hakkinda : null,
    $eposta !== '' ? $eposta : null,
    $avatar_url !== '' ? $avatar_url : null,
    $ilgi_alanlari !== '' ? $ilgi_alanlari : null,
    $sehir !== '' ? $sehir : null,
    $ulke !== '' ? $ulke : null,
    $dogum_tarihi !== '' ? $dogum_tarihi : null,
    $gorunurluk,
    $duvar_yorum_izni,
    $dm_izni,
    $cevrimici_gizli,
    $son_gorulme_gizli,
    $okundu_bilgisi_kapali,
    $tesekkur_gizli,
    $bildirim_cevap,
    $bildirim_tesekkur,
    $bildirim_duvar_yorum,
    $bildirim_arkadaslik,
    $bildirim_mesaj,
    $bildirim_eposta_ozet,
];

if ($sifre_degisiyor) {
    $alanlar[] = 'sifre_hash = ?';
    $degerler[] = password_hash($yeni_sifre, PASSWORD_DEFAULT);
}

$degerler[] = $benim_id;
$sql = 'UPDATE kullanicilar SET ' . implode(', ', $alanlar) . ' WHERE id = ?';
$guncelle = $pdo->prepare($sql);
$guncelle->execute($degerler);

header('Location: ' . url('sayfalar/profil_duzenle.php') . '?basarili=1');
exit;
