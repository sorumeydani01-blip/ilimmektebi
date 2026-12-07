<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/sosyal_yardimci.php';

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
$hedef_id = (int) ($_POST['kullanici_id'] ?? 0);
$donus = guvenli_yonlendirme((string) ($_POST['donus'] ?? ''), url('index.php'));

if ($hedef_id > 0 && $hedef_id !== $benim_id) {
    $varMi = $pdo->prepare('SELECT 1 FROM kullanicilar WHERE id = ? LIMIT 1');
    $varMi->execute([$hedef_id]);
    if ($varMi->fetchColumn()) {
        if (kullanici_engelledi_mi($pdo, $benim_id, $hedef_id)) {
            // Zaten engellenmiş — tekrar tıklamak engeli kaldırır (toggle).
            $pdo->prepare('DELETE FROM engellemeler WHERE engelleyen_id = ? AND engellenen_id = ?')
                ->execute([$benim_id, $hedef_id]);
        } else {
            $pdo->prepare('INSERT INTO engellemeler (engelleyen_id, engellenen_id) VALUES (?, ?)')
                ->execute([$benim_id, $hedef_id]);

            // Engelleyince mevcut arkadaşlık ve aradaki bekleyen istekler de temizlenir.
            $kucuk = min($benim_id, $hedef_id);
            $buyuk = max($benim_id, $hedef_id);
            $pdo->prepare('DELETE FROM arkadasliklar WHERE kullanici_id_kucuk = ? AND kullanici_id_buyuk = ?')
                ->execute([$kucuk, $buyuk]);
            $pdo->prepare('DELETE FROM arkadas_istekleri WHERE (gonderen_id = ? AND alici_id = ?) OR (gonderen_id = ? AND alici_id = ?)')
                ->execute([$benim_id, $hedef_id, $hedef_id, $benim_id]);
        }
    }
}

header('Location: ' . $donus);
exit;
