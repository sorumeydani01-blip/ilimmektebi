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

// "Sil" düğmesi aynı formu bu dosyaya değil rutbe_sil_islem.php'ye yönlendirir (formaction);
// buraya düşen istek her zaman "Kaydet" demektir.
$id = (int) ($_POST['id'] ?? 0);
$isim = trim((string) ($_POST['isim'] ?? ''));
$min_puan = (int) ($_POST['min_puan'] ?? -1);
$max_puan_ham = trim((string) ($_POST['max_puan'] ?? ''));
$max_puan = $max_puan_ham === '' ? null : (int) $max_puan_ham;
$renk_kodu = trim((string) ($_POST['renk_kodu'] ?? ''));

if ($id <= 0 || $isim === '' || $min_puan < 0 || ($max_puan !== null && $max_puan < $min_puan)) {
    header('Location: ' . url('yonetim/rutbeler.php') . '?hata=gecersiz');
    exit;
}

$guncelle = $pdo->prepare('UPDATE rutbeler SET isim = ?, min_puan = ?, max_puan = ?, renk_kodu = ? WHERE id = ?');
$guncelle->execute([mb_substr($isim, 0, 50), $min_puan, $max_puan, $renk_kodu !== '' ? mb_substr($renk_kodu, 0, 30) : null, $id]);

eylem_kaydet($pdo, (int) $kullanici_id, null, 'rutbe_guncelleme', 'id=' . $id . ' isim=' . $isim);

header('Location: ' . url('yonetim/rutbeler.php') . '?basari=1');
exit;
