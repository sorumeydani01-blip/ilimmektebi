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

// Ayet içeriğini düzenleme yetkisi ayrı ve özeldir — admin veya özellikle
// 'ayet_duzenleme' yetkisi verilmiş moderatör dışında KİMSE bu metni değiştiremez.
// Forum moderasyon yetkisi (forum_moderasyonu) burada GEÇERSİZDİR, kasıtlı olarak.
if (!$benim_id || !(kullanici_admin_mi($pdo, (int) $benim_id) || moderator_yetkisi_var_mi($pdo, (int) $benim_id, 'ayet_duzenleme'))) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $donus);
    exit;
}

$ayet_id = (int) ($_POST['ayet_id'] ?? 0);
$arapca_metin = trim((string) ($_POST['arapca_metin'] ?? ''));
$transkripsiyon = trim((string) ($_POST['transkripsiyon'] ?? ''));
$meal = trim((string) ($_POST['meal'] ?? ''));

if ($ayet_id <= 0 || $meal === '') {
    header('Location: ' . $donus . $ayrac . 'hata=gecersiz');
    exit;
}

$ifade = $pdo->prepare('SELECT id FROM ayetler WHERE id = ? LIMIT 1');
$ifade->execute([$ayet_id]);
if (!$ifade->fetch()) {
    header('Location: ' . $donus . $ayrac . 'hata=bulunamadi');
    exit;
}

$pdo->prepare('UPDATE ayetler SET arapca_metin = ?, transkripsiyon = ?, meal = ? WHERE id = ?')
    ->execute([$arapca_metin, $transkripsiyon, $meal, $ayet_id]);

eylem_kaydet($pdo, (int) $benim_id, null, 'ayet_icerik_duzenleme', 'ayet_id=' . $ayet_id);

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
