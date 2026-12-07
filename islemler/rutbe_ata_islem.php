<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';
require_once __DIR__ . '/../dahil/sosyal_yardimci.php';

$pdo = veritabani_baglan();
$kullanici_id = $_SESSION['kullanici_id'] ?? null;
$benim_id = (int) ($kullanici_id ?? 0);

$donus = guvenli_yonlendirme((string) ($_POST['donus'] ?? ''), url('yonetim/index.php'));
$ayrac = str_contains($donus, '?') ? '&' : '?';

// Elle rütbe atama — admin'in insiyatifinde olan bir ayrıcalık.
if (!$kullanici_id || !kullanici_admin_mi($pdo, $benim_id)) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $donus);
    exit;
}

$hedef_id = (int) ($_POST['kullanici_id'] ?? 0);
$rutbe_id_ham = trim((string) ($_POST['rutbe_id'] ?? ''));

if ($hedef_id <= 0) {
    header('Location: ' . $donus . $ayrac . 'hata=gecersiz');
    exit;
}
if (hedef_korumali_mi($pdo, $hedef_id, $benim_id)) {
    header('Location: ' . $donus . $ayrac . 'hata=korumali');
    exit;
}

// Boş değer = "Otomatik (puana göre)" -> manuel atamayı temizle.
if ($rutbe_id_ham === '') {
    $pdo->prepare('UPDATE kullanicilar SET manuel_rutbe_id = NULL WHERE id = ?')->execute([$hedef_id]);
    eylem_kaydet($pdo, $benim_id, $hedef_id, 'rutbe_atama', 'otomatik');
    header('Location: ' . $donus . $ayrac . 'basari=1');
    exit;
}

$rutbe_id = (int) $rutbe_id_ham;
$kontrol = $pdo->prepare('SELECT isim FROM rutbeler WHERE id = ? LIMIT 1');
$kontrol->execute([$rutbe_id]);
$rutbe_isim = $kontrol->fetchColumn();
if (!$rutbe_isim) {
    header('Location: ' . $donus . $ayrac . 'hata=gecersiz');
    exit;
}

$pdo->prepare('UPDATE kullanicilar SET manuel_rutbe_id = ? WHERE id = ?')->execute([$rutbe_id, $hedef_id]);
eylem_kaydet($pdo, $benim_id, $hedef_id, 'rutbe_atama', $rutbe_isim);

header('Location: ' . $donus . $ayrac . 'basari=1');
exit;
