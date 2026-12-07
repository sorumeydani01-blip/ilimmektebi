<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';

$pdo = veritabani_baglan();
$kullanici_id = $_SESSION['kullanici_id'] ?? null;

if (!$kullanici_id || !(kullanici_admin_mi($pdo, (int) $kullanici_id) || moderator_yetkisi_var_mi($pdo, (int) $kullanici_id, 'forum_moderasyonu'))) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url('yonetim/forum_kategorileri.php'));
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
$kategoriIfade = $pdo->prepare('SELECT kod FROM forum_kategoriler WHERE id = ? LIMIT 1');
$kategoriIfade->execute([$id]);
$kod = $kategoriIfade->fetchColumn();

if (!$kod) {
    header('Location: ' . url('yonetim/forum_kategorileri.php'));
    exit;
}

$kullanimIfade = $pdo->prepare('SELECT COUNT(*) FROM sorular WHERE kategori = ? AND silindi = 0');
$kullanimIfade->execute([$kod]);
if ((int) $kullanimIfade->fetchColumn() > 0) {
    header('Location: ' . url('yonetim/forum_kategorileri.php') . '?hata=kullanimda');
    exit;
}

$pdo->prepare('DELETE FROM forum_kategoriler WHERE id = ?')->execute([$id]);
eylem_kaydet($pdo, (int) $kullanici_id, null, 'forum_kategori_silme', 'kod=' . $kod);

header('Location: ' . url('yonetim/forum_kategorileri.php') . '?basari=silindi');
exit;
