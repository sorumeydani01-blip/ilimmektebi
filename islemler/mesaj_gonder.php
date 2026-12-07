<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/sosyal_yardimci.php';

if (!isset($_SESSION['kullanici_id'])) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url('sosyal-alan/mesajlar.php'));
    exit;
}

$pdo = veritabani_baglan();
$benim_id = (int) $_SESSION['kullanici_id'];

$alici_adi = (string) ($_POST['alici'] ?? '');
$icerik = trim((string) ($_POST['icerik'] ?? ''));
$donus = url('sosyal-alan/mesaj.php?k=' . urlencode($alici_adi));

$alici = kullanici_getir_by_adi($pdo, $alici_adi);
if (!$alici || (int) $alici['id'] === $benim_id) {
    header('Location: ' . $donus . (str_contains($donus, '?') ? '&' : '?') . 'hata=gecersiz');
    exit;
}
if (aralarinda_engel_var_mi($pdo, $benim_id, (int) $alici['id'])) {
    header('Location: ' . $donus . (str_contains($donus, '?') ? '&' : '?') . 'hata=engelli');
    exit;
}
$arkadaslik_durumu = arkadaslik_durumu($pdo, $benim_id, (int) $alici['id'])['durum'];
if (!dm_gonderilebilir_mi($alici, $benim_id, $arkadaslik_durumu)) {
    header('Location: ' . $donus . (str_contains($donus, '?') ? '&' : '?') . 'hata=dm_kapali');
    exit;
}

/**
 * Mesaja eklenen fotoğrafı doğrulayıp kaydeder (Task #47). Avatar
 * yüklemesiyle (profil_duzenle_islem.php) AYNI güvenlik deseni: gerçek
 * resim doğrulaması (getimagesize), sabit MIME beyaz listesi, rastgele
 * dosya adı — kullanıcı girdisi hiçbir şekilde dosya adına/yoluna karışmaz.
 * Hata olursa null döner ve $hata_kodu doldurulur.
 */
function __mesaj_fotograf_kaydet(array $dosya, int $benim_id, ?string &$hata_kodu): ?string
{
    if ($dosya['error'] !== UPLOAD_ERR_OK) {
        $hata_kodu = $dosya['error'] === UPLOAD_ERR_INI_SIZE || $dosya['error'] === UPLOAD_ERR_FORM_SIZE
            ? 'dosya_buyuk' : 'dosya_hatasi';
        return null;
    }
    $boyut = (int) $dosya['size'];
    if ($boyut <= 0 || $boyut > 8 * 1024 * 1024) {
        $hata_kodu = 'dosya_buyuk';
        return null;
    }
    $gecici_yol = (string) $dosya['tmp_name'];
    $bilgi = @getimagesize($gecici_yol);
    $mime_uzanti = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    $mime = is_array($bilgi) ? (string) ($bilgi['mime'] ?? '') : '';
    if ($bilgi === false || !isset($mime_uzanti[$mime])) {
        $hata_kodu = 'gecersiz_dosya';
        return null;
    }
    $hedef_klasor = __DIR__ . '/../kaynaklar/uploads/mesaj_medya/';
    if (!is_dir($hedef_klasor) && !mkdir($hedef_klasor, 0755, true) && !is_dir($hedef_klasor)) {
        $hata_kodu = 'dosya_hatasi';
        return null;
    }
    $dosya_adi = 'foto_' . $benim_id . '_' . bin2hex(random_bytes(6)) . '.' . $mime_uzanti[$mime];
    if (!move_uploaded_file($gecici_yol, $hedef_klasor . $dosya_adi)) {
        $hata_kodu = 'dosya_hatasi';
        return null;
    }
    return 'kaynaklar/uploads/mesaj_medya/' . $dosya_adi;
}

/**
 * Mesaja eklenen sesli kaydı doğrulayıp kaydeder (Task #46). Tarayıcının
 * MediaRecorder API'si genelde audio/webm üretir; bazı tarayıcılar/mobil
 * ortamlar farklı konteynerler (ogg/mp4/wav) kullanabildiği için gerçek
 * dosya içeriğinden (finfo, uzantı DEĞİL) MIME türü sabit bir beyaz
 * listeyle doğrulanıyor.
 */
function __mesaj_ses_kaydet(array $dosya, int $benim_id, ?string &$hata_kodu): ?string
{
    if ($dosya['error'] !== UPLOAD_ERR_OK) {
        $hata_kodu = $dosya['error'] === UPLOAD_ERR_INI_SIZE || $dosya['error'] === UPLOAD_ERR_FORM_SIZE
            ? 'dosya_buyuk' : 'dosya_hatasi';
        return null;
    }
    $boyut = (int) $dosya['size'];
    if ($boyut <= 0 || $boyut > 8 * 1024 * 1024) {
        $hata_kodu = 'dosya_buyuk';
        return null;
    }
    $gecici_yol = (string) $dosya['tmp_name'];
    $mime_uzanti = [
        'audio/webm'  => 'webm',
        'audio/ogg'   => 'ogg',
        'video/ogg'   => 'ogg',
        'audio/mpeg'  => 'mp3',
        'audio/mp4'   => 'm4a',
        'audio/x-m4a' => 'm4a',
        'audio/wav'   => 'wav',
        'audio/x-wav' => 'wav',
    ];
    $mime = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $mime = (string) finfo_file($finfo, $gecici_yol);
            finfo_close($finfo);
        }
    }
    if (!isset($mime_uzanti[$mime])) {
        $hata_kodu = 'gecersiz_dosya';
        return null;
    }
    $hedef_klasor = __DIR__ . '/../kaynaklar/uploads/mesaj_medya/';
    if (!is_dir($hedef_klasor) && !mkdir($hedef_klasor, 0755, true) && !is_dir($hedef_klasor)) {
        $hata_kodu = 'dosya_hatasi';
        return null;
    }
    $dosya_adi = 'ses_' . $benim_id . '_' . bin2hex(random_bytes(6)) . '.' . $mime_uzanti[$mime];
    if (!move_uploaded_file($gecici_yol, $hedef_klasor . $dosya_adi)) {
        $hata_kodu = 'dosya_hatasi';
        return null;
    }
    return 'kaynaklar/uploads/mesaj_medya/' . $dosya_adi;
}

$hata_kodu = null;
$mesaj_tipi = 'metin';
$medya_yolu = null;
$medya_suresi = null;

if (isset($_FILES['fotograf']) && $_FILES['fotograf']['error'] !== UPLOAD_ERR_NO_FILE) {
    $yol = __mesaj_fotograf_kaydet($_FILES['fotograf'], $benim_id, $hata_kodu);
    if ($yol === null) {
        header('Location: ' . $donus . (str_contains($donus, '?') ? '&' : '?') . 'hata=' . urlencode($hata_kodu ?? 'gecersiz'));
        exit;
    }
    $mesaj_tipi = 'fotograf';
    $medya_yolu = $yol;
} elseif (isset($_FILES['ses']) && $_FILES['ses']['error'] !== UPLOAD_ERR_NO_FILE) {
    $yol = __mesaj_ses_kaydet($_FILES['ses'], $benim_id, $hata_kodu);
    if ($yol === null) {
        header('Location: ' . $donus . (str_contains($donus, '?') ? '&' : '?') . 'hata=' . urlencode($hata_kodu ?? 'gecersiz'));
        exit;
    }
    $mesaj_tipi = 'ses';
    $medya_yolu = $yol;
    $sure_ham = (int) ($_POST['sure'] ?? 0);
    $medya_suresi = ($sure_ham > 0 && $sure_ham < 3600) ? $sure_ham : null;
} elseif ($icerik === '') {
    header('Location: ' . $donus . (str_contains($donus, '?') ? '&' : '?') . 'hata=gecersiz');
    exit;
}

if (mb_strlen($icerik) > 2000) {
    $icerik = mb_substr($icerik, 0, 2000);
}
$icerik_degeri = $icerik !== '' ? $icerik : null;

$ekle = $pdo->prepare(
    'INSERT INTO ozel_mesajlar (gonderen_id, alici_id, icerik, mesaj_tipi, medya_yolu, medya_suresi) VALUES (?, ?, ?, ?, ?, ?)'
);
$ekle->execute([$benim_id, (int) $alici['id'], $icerik_degeri, $mesaj_tipi, $medya_yolu, $medya_suresi]);

header('Location: ' . url('sosyal-alan/mesaj.php?k=' . urlencode($alici_adi)) . '#mesaj-sonu');
exit;
