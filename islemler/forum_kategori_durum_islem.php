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
$eylem = (string) ($_POST['eylem'] ?? '');
$yeniDurum = $eylem === 'aktif_et' ? 1 : 0;

$pdo->prepare('UPDATE forum_kategoriler SET aktif = ? WHERE id = ?')->execute([$yeniDurum, $id]);
eylem_kaydet($pdo, (int) $kullanici_id, null, 'forum_kategori_durum', "id={$id};durum={$yeniDurum}");

header('Location: ' . url('yonetim/forum_kategorileri.php') . '?basari=guncellendi');
exit;
