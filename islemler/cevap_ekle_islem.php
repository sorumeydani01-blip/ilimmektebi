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
    header('Location: ' . url('sosyal-alan/index.php'));
    exit;
}

$pdo = veritabani_baglan();
$benim_id = (int) $_SESSION['kullanici_id'];
$soru_id = (int) ($_POST['soru_id'] ?? 0);
$icerik = trim((string) ($_POST['icerik'] ?? ''));

$soruStmt = $pdo->prepare('SELECT id, kullanici_id, kilitli, birlesik_hedef_id FROM sorular WHERE id = ? AND silindi = 0 LIMIT 1');
$soruStmt->execute([$soru_id]);
$soru = $soruStmt->fetch();
if (!$soru) {
    header('Location: ' . url('sosyal-alan/index.php'));
    exit;
}

$donus = url('sosyal-alan/soru_detay.php?id=' . $soru_id);

// Kilitli (veya başka bir soruyla birleştirilmiş) sorulara yeni cevap eklenemez.
// Arayüzde form zaten gizleniyor, bu dogrudan POST ile atlatmaya karsi ikinci savunma hatti.
if (!empty($soru['kilitli']) || !empty($soru['birlesik_hedef_id'])) {
    header('Location: ' . $donus . '&hata=kilitli');
    exit;
}

if ($icerik === '' || mb_strlen($icerik) < 10) {
    header('Location: ' . $donus . '&hata=kisa');
    exit;
}
// Yasaklı kelime filtresi.
if ($__yasak = yasakli_kelime_bul($pdo, $icerik)) {
    $_SESSION['filtre_taslak_cevap'] = ['soru_id' => $soru_id, 'icerik' => $icerik, 'kelime' => $__yasak];
    header('Location: ' . $donus . '&hata=yasakli');
    exit;
}
if (mb_strlen($icerik) > 3000) {
    $icerik = mb_substr($icerik, 0, 3000);
}

// Aynı kullanıcı aynı soruyu birden fazla cevaplayamaz.
$zatenCevapladiMi = $pdo->prepare('SELECT id FROM cevaplar WHERE soru_id = ? AND kullanici_id = ? LIMIT 1');
$zatenCevapladiMi->execute([$soru_id, $benim_id]);
if ($zatenCevapladiMi->fetchColumn()) {
    header('Location: ' . $donus);
    exit;
}

// En fazla 3 cevap hakkı — kilitlenmeyi önlemek için transaction içinde sayıp ekliyoruz.
$pdo->beginTransaction();
try {
    $sayimIfadesi = $pdo->prepare('SELECT COUNT(*) FROM cevaplar WHERE soru_id = ? FOR UPDATE');
    $sayimIfadesi->execute([$soru_id]);
    $mevcutSayi = (int) $sayimIfadesi->fetchColumn();

    if ($mevcutSayi >= 3) {
        $pdo->rollBack();
        header('Location: ' . $donus . '&hata=dolu');
        exit;
    }

    $ekle = $pdo->prepare('INSERT INTO cevaplar (soru_id, kullanici_id, icerik) VALUES (?, ?, ?)');
    $ekle->execute([$soru_id, $benim_id, $icerik]);
    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    header('Location: ' . $donus . '&hata=dolu');
    exit;
}

// Soru sahibine, sorusuna cevap geldiğini bildir.
if ((int) $soru['kullanici_id'] !== $benim_id && bildirim_tercihi_acik_mi($pdo, (int) $soru['kullanici_id'], 'bildirim_cevap')) {
    $bildirim = $pdo->prepare("INSERT INTO bildirimler (kullanici_id, tip, veri) VALUES (?, 'soru_cevap', ?)");
    $bildirim->execute([(int) $soru['kullanici_id'], json_encode(['soru_id' => $soru_id, 'cevaplayan_id' => $benim_id], JSON_UNESCAPED_UNICODE)]);
}

// Cevap verme puanı: çözülen soru başına 5-10 arası rastgele puan (kullanıcı isteği).
$kazanilan_puan = random_int(5, 10);
puan_ekle($pdo, $benim_id, $kazanilan_puan, 'cevap_verme');

header('Location: ' . $donus);
exit;
