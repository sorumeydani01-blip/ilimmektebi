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

$kod = strtolower(trim((string) ($_POST['kod'] ?? '')));
$etiket = trim((string) ($_POST['etiket'] ?? ''));
$simge = trim((string) ($_POST['simge'] ?? '')) ?: '📝';
$renk = (string) ($_POST['renk'] ?? 'vurgu');
if ($renk === 'ozel') {
    $renk = strtolower(trim((string) ($_POST['renk_hex'] ?? '')));
}
$izinliRenkler = ['vurgu', 'altin', 'hasen', 'mevzu'];
$renkGecerli = in_array($renk, $izinliRenkler, true) || preg_match('/^#[0-9a-f]{6}$/', $renk);

if (!preg_match('/^[a-z0-9_]{2,30}$/', $kod) || $etiket === '' || !$renkGecerli) {
    header('Location: ' . url('yonetim/forum_kategorileri.php') . '?hata=gecersiz');
    exit;
}

$kontrol = $pdo->prepare('SELECT 1 FROM forum_kategoriler WHERE kod = ? LIMIT 1');
$kontrol->execute([$kod]);
if ($kontrol->fetchColumn()) {
    header('Location: ' . url('yonetim/forum_kategorileri.php') . '?hata=tekrar');
    exit;
}

$maxSira = (int) $pdo->query('SELECT COALESCE(MAX(sira_no),0) FROM forum_kategoriler')->fetchColumn();
$ekle = $pdo->prepare('INSERT INTO forum_kategoriler (kod, etiket, simge, renk, sira_no) VALUES (?, ?, ?, ?, ?)');
$ekle->execute([$kod, mb_substr($etiket, 0, 50), mb_substr($simge, 0, 10), $renk, $maxSira + 1]);

eylem_kaydet($pdo, (int) $kullanici_id, null, 'forum_kategori_ekleme', 'kod=' . $kod);

header('Location: ' . url('yonetim/forum_kategorileri.php') . '?basari=eklendi');
exit;
