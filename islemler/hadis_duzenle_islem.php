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

// Hadis içeriğini düzenleme yetkisi ayrı ve özeldir — admin veya özellikle
// 'hadis_duzenleme' yetkisi verilmiş moderatör dışında KİMSE bu metni değiştiremez.
// Forum moderasyon yetkisi (forum_moderasyonu) burada GEÇERSİZDİR, kasıtlı olarak.
if (!$benim_id || !(kullanici_admin_mi($pdo, (int) $benim_id) || moderator_yetkisi_var_mi($pdo, (int) $benim_id, 'hadis_duzenleme'))) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $donus);
    exit;
}

$hadis_id = (int) ($_POST['hadis_id'] ?? 0);
$arapca_metin = trim((string) ($_POST['arapca_metin'] ?? ''));
$turkce_metin = trim((string) ($_POST['turkce_metin'] ?? ''));
$ravi = trim((string) ($_POST['ravi'] ?? ''));
$derece = (string) ($_POST['derece'] ?? '');
$derece_izinli = ['', 'Sahih', 'Hasen', 'Zayıf', 'Mevzu'];

if ($hadis_id <= 0 || $turkce_metin === '' || !in_array($derece, $derece_izinli, true)) {
    header('Location: ' . $donus . $ayrac . 'hata=gecersiz');
    exit;
}

$ifade = $pdo->prepare('SELECT id FROM hadisler WHERE id = ? LIMIT 1');
$ifade->execute([$hadis_id]);
if (!$ifade->fetch()) {
    header('Location: ' . $donus . $ayrac . 'hata=bulunamadi');
    exit;
}

$pdo->prepare('UPDATE hadisler SET arapca_metin = ?, turkce_metin = ?, ravi = ?, derece = ? WHERE id = ?')
    ->execute([$arapca_metin, $turkce_metin, $ravi, $derece === '' ? null : $derece, $hadis_id]);

eylem_kaydet($pdo, (int) $benim_id, null, 'hadis_icerik_duzenleme', 'hadis_id=' . $hadis_id);

// Bu düzenleme bir şikayet detay sayfasından tetiklendiyse, ilgili şikayeti de
// otomatik çözüldü işaretle (atomik — hâlâ bekliyorsa).
$sikayet_id = (int) ($_POST['sikayet_id'] ?? 0);
if ($sikayet_id > 0) {
    $pdo->prepare(
        "UPDATE sikayetler SET durum = 'cozuldu', cozen_id = ?, cozulme_tarihi = NOW(), cozum_notu = 'İçerik düzenlendi.'
         WHERE id = ? AND durum = 'bekliyor'"
    )->execute([(int) $benim_id, $sikayet_id]);
}

header('Location: ' . $donus . $ayrac . 'basarili=1');
exit;
