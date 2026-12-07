<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';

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
$mevcut_sifre = (string) ($_POST['mevcut_sifre'] ?? '');
$donus = url('sayfalar/profil_duzenle.php');

$ifade = $pdo->prepare('SELECT sifre_hash FROM kullanicilar WHERE id = ? LIMIT 1');
$ifade->execute([$benim_id]);
$kullanici = $ifade->fetch();

if (!$kullanici || $mevcut_sifre === '' || !$kullanici['sifre_hash'] || !password_verify($mevcut_sifre, $kullanici['sifre_hash'])) {
    header('Location: ' . $donus . '?hata=sifre_yanlis');
    exit;
}

// Kendi kendine hesap dondurma — admin/moderatör işlemiyle aynı 'pasif' durumunu
// kullanır, ama burada şifre doğrulamasıyla kullanıcı kendi hesabını dondurur.
// Geri alma şimdilik sadece yönetim tarafından yapılabiliyor.
$pdo->prepare("UPDATE kullanicilar SET hesap_durumu = 'pasif' WHERE id = ?")->execute([$benim_id]);
eylem_kaydet($pdo, $benim_id, $benim_id, 'hesap_durumu_degistirme', 'pasif');

// Hesap donduruldu — oturumu da kapat.
$_SESSION = [];
session_destroy();

header('Location: ' . url('sayfalar/giris.php') . '?hata=hesap_pasif');
exit;
