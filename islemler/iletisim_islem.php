<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';

// Aynı tablo (iletisim_mesajlari) hem "İletişim" formunu hem de "Öneri Yap"
// formunu karşılar; ikisini ayıran 'tur' sütunudur. Kaynak sayfa da buna
// göre belirlenir ki hata/başarı durumunda doğru forma geri dönülsün.
$tur = ($_POST['tur'] ?? 'iletisim') === 'oneri' ? 'oneri' : 'iletisim';
$kaynakSayfa = $tur === 'oneri' ? 'sayfalar/oneri_yap.php' : 'sayfalar/iletisim.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url($kaynakSayfa));
    exit;
}

$ad     = trim((string) ($_POST['ad'] ?? ''));
$eposta = trim((string) ($_POST['eposta'] ?? ''));
$konu   = trim((string) ($_POST['konu'] ?? ''));
$mesaj  = trim((string) ($_POST['mesaj'] ?? ''));

if ($ad === '' || $mesaj === '') {
    header('Location: ' . url($kaynakSayfa) . '?hata=eksik');
    exit;
}
if ($eposta !== '' && !filter_var($eposta, FILTER_VALIDATE_EMAIL)) {
    header('Location: ' . url($kaynakSayfa) . '?hata=gecersiz_eposta');
    exit;
}

$pdo = veritabani_baglan();
$ekle = $pdo->prepare(
    'INSERT INTO iletisim_mesajlari (ad, eposta, konu, mesaj, tur, ip_adresi)
     VALUES (?, ?, ?, ?, ?, ?)'
);
$ekle->execute([
    mb_substr($ad, 0, 100, 'UTF-8'),
    $eposta !== '' ? mb_substr($eposta, 0, 190, 'UTF-8') : null,
    $konu !== '' ? mb_substr($konu, 0, 150, 'UTF-8') : null,
    mb_substr($mesaj, 0, 4000, 'UTF-8'),
    $tur,
    $_SERVER['REMOTE_ADDR'] ?? null,
]);

header('Location: ' . url($kaynakSayfa) . '?gonderildi=1');
exit;
