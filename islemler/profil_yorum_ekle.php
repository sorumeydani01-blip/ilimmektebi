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
    header('Location: ' . url('index.php'));
    exit;
}

$pdo = veritabani_baglan();
$benim_id = (int) $_SESSION['kullanici_id'];
$profil_sahibi_id = (int) ($_POST['profil_sahibi_id'] ?? 0);
$yorum = trim((string) ($_POST['yorum'] ?? ''));
$donus = guvenli_yonlendirme($_POST['donus'] ?? null, url('index.php'));

// Yasaklı kelime filtresi.
if ($yorum !== '' && ($__yasak = yasakli_kelime_bul($pdo, $yorum))) {
    $_SESSION['filtre_taslak_yorum'] = ['profil_sahibi_id' => $profil_sahibi_id, 'yorum' => $yorum, 'kelime' => $__yasak];
    header('Location: ' . $donus);
    exit;
}

if ($profil_sahibi_id && $yorum !== '' && mb_strlen($yorum) <= 500) {
    $sahibi = kullanici_getir_by_id($pdo, $profil_sahibi_id);
    $arkadaslik_durumu = ($sahibi && $profil_sahibi_id !== $benim_id) ? arkadaslik_durumu($pdo, $benim_id, $profil_sahibi_id)['durum'] : 'kendisi';
    if ($sahibi && ($profil_sahibi_id === $benim_id || !aralarinda_engel_var_mi($pdo, $benim_id, $profil_sahibi_id)) && duvar_yorumu_yazilabilir_mi($sahibi, $benim_id, $arkadaslik_durumu)) {
        $ekle = $pdo->prepare('INSERT INTO profil_yorumlari (profil_sahibi_id, yazan_id, yorum) VALUES (?, ?, ?)');
        $ekle->execute([$profil_sahibi_id, $benim_id, $yorum]);

        if ($profil_sahibi_id !== $benim_id && bildirim_tercihi_acik_mi($pdo, $profil_sahibi_id, 'bildirim_duvar_yorum')) {
            $bildirim = $pdo->prepare("INSERT INTO bildirimler (kullanici_id, tip, veri) VALUES (?, 'profil_yorumu', ?)");
            $bildirim->execute([$profil_sahibi_id, json_encode(['yazan_id' => $benim_id], JSON_UNESCAPED_UNICODE)]);
        }
    }
}

header('Location: ' . $donus);
exit;
