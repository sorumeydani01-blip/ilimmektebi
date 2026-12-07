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
$etiket = trim((string) ($_POST['etiket'] ?? ''));
$simge = trim((string) ($_POST['simge'] ?? '')) ?: '📝';
$renk = (string) ($_POST['renk'] ?? 'vurgu');
if ($renk === 'ozel') {
    $renk = strtolower(trim((string) ($_POST['renk_hex'] ?? '')));
}
$izinliRenkler = ['vurgu', 'altin', 'hasen', 'mevzu'];
$renkGecerli = in_array($renk, $izinliRenkler, true) || preg_match('/^#[0-9a-f]{6}$/', $renk);

if ($id <= 0 || $etiket === '' || !$renkGecerli) {
    header('Location: ' . url('yonetim/forum_kategorileri.php') . '?hata=gecersiz');
    exit;
}

$kontrol = $pdo->prepare('SELECT id FROM forum_kategoriler WHERE id = ? LIMIT 1');
$kontrol->execute([$id]);
if (!$kontrol->fetchColumn()) {
    header('Location: ' . url('yonetim/forum_kategorileri.php') . '?hata=gecersiz');
    exit;
}

$guncelle = $pdo->prepare('UPDATE forum_kategoriler SET etiket = ?, simge = ?, renk = ? WHERE id = ?');
$guncelle->execute([mb_substr($etiket, 0, 50), mb_substr($simge, 0, 10), $renk, $id]);

eylem_kaydet($pdo, (int) $kullanici_id, null, 'forum_kategori_guncelleme', 'id=' . $id);

header('Location: ' . url('yonetim/forum_kategorileri.php') . '?basari=guncellendi');
exit;
