<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';
require_once __DIR__ . '/../dahil/sosyal_yardimci.php';

$benim_id = $_SESSION['kullanici_id'] ?? null;
$pdo = veritabani_baglan();

$donus = guvenli_yonlendirme((string) ($_POST['donus'] ?? ''), url('yonetim/sikayetler.php'));
$ayrac = str_contains($donus, '?') ? '&' : '?';

if (!$benim_id || !moderator_yetkisi_var_mi($pdo, (int) $benim_id, 'sikayet_yonetme')) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $donus);
    exit;
}

$sikayet_id = (int) ($_POST['sikayet_id'] ?? 0);
$eylem = (string) ($_POST['eylem'] ?? '');
$not_metni = trim((string) ($_POST['not_metni'] ?? ''));
if (mb_strlen($not_metni) > 500) {
    $not_metni = mb_substr($not_metni, 0, 500);
}

if ($sikayet_id <= 0 || !in_array($eylem, ['cozuldu', 'reddedildi'], true)) {
    header('Location: ' . $donus . $ayrac . 'hata=gecersiz');
    exit;
}

$ifade = $pdo->prepare('SELECT * FROM sikayetler WHERE id = ? LIMIT 1');
$ifade->execute([$sikayet_id]);
$sikayet = $ifade->fetch();
if (!$sikayet) {
    header('Location: ' . $donus . $ayrac . 'hata=bulunamadi');
    exit;
}

/**
 * ÇAKIŞMA KORUMASI (Task #52): İki moderatör aynı şikayeti aynı anda açıp
 * işleme alabileceği için, yukarıdaki SELECT ile buradaki UPDATE arasında bir
 * yarış durumu (race condition) olabilir. Bunu tamamen kapatmak için güncelleme
 * tek bir atomik sorguda "WHERE durum = 'bekliyor'" koşuluyla yapılır — iki
 * istek aynı anda gelse bile MySQL bunları sıraya koyar, sadece İLKİ 1 satır
 * etkiler ve kazanır; ikincisi 0 satır etkiler ve "zaten_cozulmus" hatası alır.
 */
$guncelle = $pdo->prepare(
    "UPDATE sikayetler SET durum = ?, cozum_notu = ?, cozen_id = ?, cozulme_tarihi = NOW() WHERE id = ? AND durum = 'bekliyor'"
);
$guncelle->execute([$eylem, $not_metni !== '' ? $not_metni : null, (int) $benim_id, $sikayet_id]);

if ($guncelle->rowCount() === 0) {
    header('Location: ' . $donus . $ayrac . 'hata=zaten_cozulmus');
    exit;
}

eylem_kaydet(
    $pdo,
    (int) $benim_id,
    null,
    'sikayet_' . $eylem,
    'sikayet_id=' . $sikayet_id . ($not_metni !== '' ? ' not=' . $not_metni : '')
);

// Şikayeti gönderen kullanıcıya sonucu bildir.
$bildirimVerisi = json_encode([
    'sikayet_id'   => $sikayet_id,
    'icerik_tipi'  => $sikayet['icerik_tipi'],
    'icerik_id'    => (int) $sikayet['icerik_id'],
    'durum'        => $eylem,
    'not'          => $not_metni,
], JSON_UNESCAPED_UNICODE);
$bildir = $pdo->prepare(
    "INSERT INTO bildirimler (kullanici_id, tip, veri) VALUES (?, 'sikayet_sonuc', ?)"
);
$bildir->execute([(int) $sikayet['sikayet_eden_id'], $bildirimVerisi]);

header('Location: ' . $donus . $ayrac . 'basarili=1');
exit;
