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
$admin_mi = kullanici_admin_mi($pdo, $benim_id);

$donus = guvenli_yonlendirme((string) ($_POST['donus'] ?? ''), url('yonetim/moderatorler.php'));
$ayrac = str_contains($donus, '?') ? '&' : '?';

if (!$kullanici_id || !($admin_mi || moderator_yetkisi_var_mi($pdo, $benim_id, 'moderator_atama'))) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $donus);
    exit;
}

$hedef_id = (int) ($_POST['kullanici_id'] ?? 0);
if ($hedef_id <= 0) {
    header('Location: ' . $donus . $ayrac . 'hata=gecersiz');
    exit;
}

// Korunan bir moderatöre (ör. "Koruma Aşma" yetkin yoksa başka bir moderatöre)
// dokunulamaz — formda zaten gizleniyor ama doğrudan POST'a karşı burada da kontrol ediyoruz.
if (hedef_korumali_mi($pdo, $hedef_id, $benim_id)) {
    header('Location: ' . $donus . $ayrac . 'hata=korumali');
    exit;
}

// "Moderatörlükten Çıkar" düğmesine basıldıysa, yetki alanlarını işlemeden direkt sil.
if (!empty($_POST['cikar'])) {
    $pdo->prepare('DELETE FROM moderatorler WHERE kullanici_id = ?')->execute([$hedef_id]);
    eylem_kaydet($pdo, $benim_id, $hedef_id, 'moderator_cikarma', null);
    $pdo->prepare("INSERT INTO bildirimler (kullanici_id, tip, veri) VALUES (?, 'moderator_durum', ?)")
        ->execute([$hedef_id, json_encode(['durum' => 'kaldirildi'], JSON_UNESCAPED_UNICODE)]);
    header('Location: ' . $donus . $ayrac . 'basari=1');
    exit;
}

// Fark/bildirim hesaplamak için güncelleme öncesi mevcut hâli oku.
$oncekiStmt = $pdo->prepare('SELECT * FROM moderatorler WHERE kullanici_id = ? LIMIT 1');
$oncekiStmt->execute([$hedef_id]);
$onceki = $oncekiStmt->fetch() ?: [];
$onceki_rutbe = (string) ($onceki['moderator_rutbesi'] ?? '');

$moderator_rutbesi = trim((string) ($_POST['moderator_rutbesi'] ?? '')) ?: 'temel_moderator';
$temel_yetki = !empty($_POST['temel_yetki']) ? 1 : 0;

// Güvenlik: admin olmayan bir aktör, kendisinde olmayan bir yetkiyi başkasına veremez
// (yetki yükseltme / privilege escalation koruması).
$yeni_degerler = [];
foreach (YETKI_SUTUNLARI as $sutun) {
    $istenen = !empty($_POST['yetki_' . $sutun]);
    if ($istenen && !$admin_mi && !moderator_yetkisi_var_mi($pdo, $benim_id, $sutun)) {
        $istenen = false;
    }
    $yeni_degerler[$sutun] = $istenen ? 1 : 0;
}

$sutunlar = implode(', ', array_map(static fn (string $s): string => "$s = ?", YETKI_SUTUNLARI));
$parametreler = array_values($yeni_degerler);
$parametreler[] = mb_substr($moderator_rutbesi, 0, 50);
$parametreler[] = $temel_yetki;
$parametreler[] = $hedef_id;

$pdo->prepare("UPDATE moderatorler SET $sutunlar, moderator_rutbesi = ?, temel_yetki = ? WHERE kullanici_id = ?")->execute($parametreler);

eylem_kaydet($pdo, $benim_id, $hedef_id, 'moderator_yetki_guncelleme', http_build_query($yeni_degerler));

// Soru Meydanı'ndaki (Şantiye Defteri) "eklenen/kaldırılan yetkiler" fark bildirimiyle
// aynı mantık: önceki/sonraki durumu kıyaslayıp moderatöre ne değiştiğini bildir.
$etiketler = yetki_etiketleri_getir();
$tumAlanlar = YETKI_SUTUNLARI;
$tumAlanlar[] = 'temel_yetki';
$sonrakiKarsilastirma = $yeni_degerler;
$sonrakiKarsilastirma['temel_yetki'] = $temel_yetki;

$eklenen = [];
$kaldirilan = [];
foreach ($tumAlanlar as $sutun) {
    $eskiDeger = !empty($onceki[$sutun]);
    $yeniDeger = !empty($sonrakiKarsilastirma[$sutun]);
    $ad = $sutun === 'temel_yetki' ? '✅ Temel Moderatör Yetkisi' : ($etiketler[$sutun][0] ?? $sutun);
    if ($yeniDeger && !$eskiDeger) {
        $eklenen[] = $ad;
    } elseif (!$yeniDeger && $eskiDeger) {
        $kaldirilan[] = $ad;
    }
}
$rutbeDegisti = $onceki_rutbe !== '' && $onceki_rutbe !== $moderator_rutbesi;

if ($eklenen || $kaldirilan || $rutbeDegisti) {
    $bildirimVerisi = json_encode([
        'durum'      => 'guncellendi',
        'eklenen'    => $eklenen,
        'kaldirilan' => $kaldirilan,
        'eski_rutbe' => $rutbeDegisti ? $onceki_rutbe : null,
        'yeni_rutbe' => $rutbeDegisti ? $moderator_rutbesi : null,
    ], JSON_UNESCAPED_UNICODE);
    $pdo->prepare("INSERT INTO bildirimler (kullanici_id, tip, veri) VALUES (?, 'moderator_durum', ?)")
        ->execute([$hedef_id, $bildirimVerisi]);
}

header('Location: ' . $donus . $ayrac . 'basari=1');
exit;
