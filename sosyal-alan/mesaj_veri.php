<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/sosyal_yardimci.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['kullanici_id'])) {
    http_response_code(401);
    echo json_encode(['hata' => 'oturum_yok']);
    exit;
}

$pdo = veritabani_baglan();
$benim_id = (int) $_SESSION['kullanici_id'];
$karsi_adi = (string) ($_GET['k'] ?? '');
$since = max(0, (int) ($_GET['since'] ?? 0));

$karsi = kullanici_getir_by_adi($pdo, $karsi_adi);
if (!$karsi) {
    http_response_code(404);
    echo json_encode(['hata' => 'kullanici_yok']);
    exit;
}
$karsi_id = (int) $karsi['id'];

// Bu kullanıcı sohbeti kendi tarafında temizlemişse (sohbet_temizle), eşik
// id'den küçük/eşit mesajlar istemci "since" ne gönderirse göndersin asla
// tekrar sızdırılmamalı — bu yüzden filtre burada da bağımsız uygulanıyor.
$esik_id = sohbet_esik_id_getir($pdo, $benim_id, $karsi_id);
$since = max($since, $esik_id);

$ifade = $pdo->prepare(
    "SELECT id, gonderen_id, icerik, mesaj_tipi, medya_yolu, medya_suresi, olusturma_tarihi FROM ozel_mesajlar
     WHERE id > ? AND ((gonderen_id = ? AND alici_id = ?) OR (gonderen_id = ? AND alici_id = ?))
     ORDER BY id ASC"
);
$ifade->execute([$since, $benim_id, $karsi_id, $karsi_id, $benim_id]);
$satirlar = $ifade->fetchAll();

// Karşı taraftan gelip henüz okunmamış olanları, bu istekle birlikte okunmuş say.
$pdo->prepare("UPDATE ozel_mesajlar SET okundu_mu = 1 WHERE gonderen_id = ? AND alici_id = ? AND okundu_mu = 0")
    ->execute([$karsi_id, $benim_id]);

// Fotoğraf/ses mesajlarında medya yolu site-göreli (ör. "kaynaklar/uploads/...")
// olarak saklanıyor — istemciye tam/çalışır bir URL olarak gönderiliyor.
$mesajlar = array_map(static function (array $m) use ($benim_id): array {
    return [
        'id'           => (int) $m['id'],
        'benim_mi'     => (int) $m['gonderen_id'] === $benim_id,
        'icerik'       => $m['icerik'],
        'tip'          => $m['mesaj_tipi'] ?? 'metin',
        'medya_url'    => !empty($m['medya_yolu']) ? url((string) $m['medya_yolu']) : null,
        'medya_suresi' => isset($m['medya_suresi']) ? (int) $m['medya_suresi'] : null,
        'tarih'        => date('d.m.Y H:i', strtotime((string) $m['olusturma_tarihi'])),
    ];
}, $satirlar);

// Gönderdiğim mesajlardan karşı tarafın şu ana kadar okuduklarının id'leri —
// istemci tarafında tek tik ✓ / çift tik ✓✓ okundu-bilgisini güncellemek için.
// Okundu bilgisi WhatsApp'taki gibi karşılıklı: iki taraf da açık tutmadıkça
// hiçbir id gönderilmez (istemci tarafı atlanırsa diye burada da bağımsız uygulanıyor).
$okunan_idler = [];
if (okundu_bilgisi_acik_mi($pdo, $benim_id) && okundu_bilgisi_acik_mi($pdo, $karsi_id)) {
    $okunanStmt = $pdo->prepare(
        "SELECT id FROM ozel_mesajlar WHERE gonderen_id = ? AND alici_id = ? AND okundu_mu = 1 ORDER BY id DESC LIMIT 200"
    );
    $okunanStmt->execute([$benim_id, $karsi_id]);
    $okunan_idler = array_map('intval', array_column($okunanStmt->fetchAll(), 'id'));
}

echo json_encode(['mesajlar' => $mesajlar, 'okunan_idler' => $okunan_idler]);
