<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/sosyal_yardimci.php';

const SIKAYET_GUNLUK_LIMIT = 4;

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

$icerik_tipi = (string) ($_POST['icerik_tipi'] ?? '');
$icerik_id = (int) ($_POST['icerik_id'] ?? 0);
$sebep_kodu = (string) ($_POST['sebep_kodu'] ?? '');
$sebep_aciklama = trim((string) ($_POST['sebep_aciklama'] ?? ''));
$donus = guvenli_yonlendirme($_POST['donus'] ?? null, url('index.php'));

if (!in_array($icerik_tipi, ['ayet', 'hadis', 'soru', 'cevap', 'kullanici'], true) || $icerik_id <= 0) {
    header('Location: ' . $donus . (str_contains($donus, '?') ? '&' : '?') . 'sikayet=gecersiz');
    exit;
}
$sebep_secenekleri = sikayet_sebep_secenekleri($icerik_tipi);
if (!isset($sebep_secenekleri[$sebep_kodu])) {
    header('Location: ' . $donus . (str_contains($donus, '?') ? '&' : '?') . 'sikayet=gecersiz');
    exit;
}
if (mb_strlen($sebep_aciklama) > 400) {
    $sebep_aciklama = mb_substr($sebep_aciklama, 0, 400);
}
$sebep = $sebep_secenekleri[$sebep_kodu] . ($sebep_aciklama !== '' ? ' — ' . $sebep_aciklama : '');
if ($icerik_tipi === 'kullanici' && $icerik_id === $benim_id) {
    header('Location: ' . $donus . (str_contains($donus, '?') ? '&' : '?') . 'sikayet=gecersiz');
    exit;
}

// Günlük limit: kullanıcı başına, içerik tipinden bağımsız toplam.
$limitStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM sikayetler WHERE sikayet_eden_id = ? AND olusturma_tarihi >= CURDATE()"
);
$limitStmt->execute([$benim_id]);
if ((int) $limitStmt->fetchColumn() >= SIKAYET_GUNLUK_LIMIT) {
    header('Location: ' . $donus . (str_contains($donus, '?') ? '&' : '?') . 'sikayet=limit');
    exit;
}

// Aynı içeriği zaten şikayet etmiş ve hâlâ bekleyen bir şikayeti varsa tekrar eklemesin.
$mukerrerStmt = $pdo->prepare(
    "SELECT 1 FROM sikayetler WHERE sikayet_eden_id = ? AND icerik_tipi = ? AND icerik_id = ? AND durum = 'bekliyor' LIMIT 1"
);
$mukerrerStmt->execute([$benim_id, $icerik_tipi, $icerik_id]);
if ($mukerrerStmt->fetchColumn()) {
    header('Location: ' . $donus . (str_contains($donus, '?') ? '&' : '?') . 'sikayet=mukerrer');
    exit;
}

$ekle = $pdo->prepare(
    'INSERT INTO sikayetler (icerik_tipi, icerik_id, sikayet_eden_id, sebep) VALUES (?, ?, ?, ?)'
);
$ekle->execute([$icerik_tipi, $icerik_id, $benim_id, $sebep]);

// Şikayeti yönetme yetkisi olan herkese (admin + sikayet_yonetme yetkili moderatörler) bildir.
$yetkililerIfadesi = $pdo->query(
    "SELECT kullanici_id FROM adminler
     UNION
     SELECT kullanici_id FROM moderatorler WHERE sikayet_yonetme = 1"
);
$bildirimVerisi = json_encode(['gonderen_id' => $benim_id, 'icerik_tipi' => $icerik_tipi, 'icerik_id' => $icerik_id], JSON_UNESCAPED_UNICODE);
$bildirimEkle = $pdo->prepare("INSERT INTO bildirimler (kullanici_id, tip, veri) VALUES (?, 'sikayet_yeni', ?)");
foreach ($yetkililerIfadesi->fetchAll(PDO::FETCH_COLUMN) as $yetkiliId) {
    if ((int) $yetkiliId !== $benim_id) {
        $bildirimEkle->execute([(int) $yetkiliId, $bildirimVerisi]);
    }
}

header('Location: ' . $donus . (str_contains($donus, '?') ? '&' : '?') . 'sikayet=alindi');
exit;
