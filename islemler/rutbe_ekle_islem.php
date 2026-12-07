<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';

$pdo = veritabani_baglan();
$kullanici_id = $_SESSION['kullanici_id'] ?? null;

if (!$kullanici_id || !(kullanici_admin_mi($pdo, (int) $kullanici_id) || moderator_yetkisi_var_mi($pdo, (int) $kullanici_id, 'rutbe_yonetme'))) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url('yonetim/rutbeler.php'));
    exit;
}

$isim = trim((string) ($_POST['isim'] ?? ''));
$min_puan = (int) ($_POST['min_puan'] ?? -1);
$max_puan_ham = trim((string) ($_POST['max_puan'] ?? ''));
$max_puan = $max_puan_ham === '' ? null : (int) $max_puan_ham;
$renk_kodu = trim((string) ($_POST['renk_kodu'] ?? ''));

if ($isim === '' || $min_puan < 0 || ($max_puan !== null && $max_puan < $min_puan)) {
    header('Location: ' . url('yonetim/rutbeler.php') . '?hata=gecersiz');
    exit;
}

$kontrol = $pdo->prepare('SELECT 1 FROM rutbeler WHERE isim = ? LIMIT 1');
$kontrol->execute([$isim]);
if ($kontrol->fetchColumn()) {
    header('Location: ' . url('yonetim/rutbeler.php') . '?hata=tekrar');
    exit;
}

$maxSira = (int) $pdo->query('SELECT COALESCE(MAX(sira_no),0) FROM rutbeler')->fetchColumn();
$ekle = $pdo->prepare('INSERT INTO rutbeler (isim, min_puan, max_puan, renk_kodu, sira_no) VALUES (?, ?, ?, ?, ?)');
$ekle->execute([mb_substr($isim, 0, 50), $min_puan, $max_puan, $renk_kodu !== '' ? mb_substr($renk_kodu, 0, 30) : null, $maxSira + 1]);

eylem_kaydet($pdo, (int) $kullanici_id, null, 'rutbe_ekleme', 'isim=' . $isim);

header('Location: ' . url('yonetim/rutbeler.php') . '?basari=1');
exit;
