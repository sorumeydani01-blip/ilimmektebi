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

if (!$benim_id || !moderator_yetkisi_var_mi($pdo, (int) $benim_id, 'forum_moderasyonu')) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $donus);
    exit;
}

$soru_id = (int) ($_POST['soru_id'] ?? 0);
if ($soru_id <= 0) {
    header('Location: ' . $donus . $ayrac . 'hata=gecersiz');
    exit;
}

$ifade = $pdo->prepare('SELECT id, kullanici_id, baslik FROM sorular WHERE id = ? LIMIT 1');
$ifade->execute([$soru_id]);
$soru = $ifade->fetch();
if (!$soru) {
    header('Location: ' . $donus . $ayrac . 'hata=bulunamadi');
    exit;
}
if (hedef_korumali_mi($pdo, (int) $soru['kullanici_id'], (int) $benim_id)) {
    header('Location: ' . $donus . $ayrac . 'hata=korumali');
    exit;
}

// Soft-delete: içerik veritabanından silinmiyor, sadece gizleniyor — bu sayede
// icerik_geri_getirme yetkisi olan bir moderatör/admin daha sonra geri getirebilir.
$sebep_kodu = (string) ($_POST['silme_sebebi'] ?? '');
$sebepler = icerik_silme_sebepleri();
if (!isset($sebepler[$sebep_kodu])) {
    header('Location: ' . $donus . $ayrac . 'hata=sebep_gerekli');
    exit;
}
$aciklama = trim((string) ($_POST['silme_aciklama'] ?? ''));
if (mb_strlen($aciklama) > 255) {
    $aciklama = mb_substr($aciklama, 0, 255);
}

$pdo->prepare(
    'UPDATE sorular SET silindi = 1, silinme_tarihi = NOW(), silinme_sebebi = ?, silen_id = ? WHERE id = ?'
)->execute([$sebepler[$sebep_kodu] . ($aciklama !== '' ? ' — ' . $aciklama : ''), (int) $benim_id, $soru_id]);

// Bu silme bir şikayet üzerinden tetiklendiyse, şikayetin sebebini de eylem
// geçmişine ekle — admin daha sonra "neden silindi" diye sorduğunda cevap orada olsun.
$sikayet_id = (int) ($_POST['sikayet_id'] ?? 0);
$sikayet_sebebi = null;
if ($sikayet_id > 0) {
    $sb = $pdo->prepare('SELECT sebep FROM sikayetler WHERE id = ? LIMIT 1');
    $sb->execute([$sikayet_id]);
    $sikayet_sebebi = $sb->fetchColumn() ?: null;
}

eylem_kaydet(
    $pdo,
    (int) $benim_id,
    (int) $soru['kullanici_id'],
    'forum_soru_silme',
    'soru_id=' . $soru_id . ' baslik=' . mb_substr((string) $soru['baslik'], 0, 120)
        . ($sikayet_sebebi ? ' | Şikayet sebebi: ' . mb_substr((string) $sikayet_sebebi, 0, 200) : '')
);

// Bu silme bir şikayet detay sayfasından tetiklendiyse, ilgili şikayeti de
// "içerik silindi" notuyla otomatik çözüldü işaretle (atomik — hâlâ bekliyorsa).
if ($sikayet_id > 0) {
    $pdo->prepare(
        "UPDATE sikayetler SET durum = 'cozuldu', cozen_id = ?, cozulme_tarihi = NOW(), cozum_notu = 'İçerik silindi.'
         WHERE id = ? AND durum = 'bekliyor'"
    )->execute([(int) $benim_id, $sikayet_id]);
}

// Soru sahibine, içeriği neden kaldırıldığını bildiren bir bildirim gönder.
$bildirimVerisi = json_encode([
    'icerik_tipi' => 'soru',
    'icerik_id'   => $soru_id,
    'sebep'       => $sebep_kodu,
    'aciklama'    => $aciklama,
], JSON_UNESCAPED_UNICODE);
$pdo->prepare("INSERT INTO bildirimler (kullanici_id, tip, veri) VALUES (?, 'icerik_silindi', ?)")
    ->execute([(int) $soru['kullanici_id'], $bildirimVerisi]);

header('Location: ' . $donus . $ayrac . 'basarili=1');
exit;
