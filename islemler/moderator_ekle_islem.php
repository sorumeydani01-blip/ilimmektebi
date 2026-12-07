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

// Hangi sayfadan geldiysek (Moderatör Atama sayfası veya bir profil), hata/başarı
// sonrası oraya dönüyoruz.
$donus = guvenli_yonlendirme((string) ($_POST['donus'] ?? ''), url('yonetim/moderatorler.php'));
$ayrac = str_contains($donus, '?') ? '&' : '?';

$admin_mi = kullanici_admin_mi($pdo, $benim_id);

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
if (kullanici_admin_mi($pdo, $hedef_id)) {
    header('Location: ' . $donus . $ayrac . 'hata=zatenadmin');
    exit;
}

$kontrol = $pdo->prepare('SELECT 1 FROM moderatorler WHERE kullanici_id = ? LIMIT 1');
$kontrol->execute([$hedef_id]);
if ($kontrol->fetchColumn()) {
    header('Location: ' . $donus . $ayrac . 'hata=zatenmod');
    exit;
}

// Tek adımda: yetkiler ve rütbe, "Moderatör Yap" formuyla birlikte aynı anda ayarlanır.
$moderator_rutbesi = trim((string) ($_POST['moderator_rutbesi'] ?? '')) ?: 'temel_moderator';

// Güvenlik: admin olmayan bir aktör, kendisinde olmayan bir yetkiyi başkasına veremez
// (yetki yükseltme / privilege escalation koruması) — moderator_guncelle_islem.php ile aynı mantık.
$yeni_degerler = [];
foreach (YETKI_SUTUNLARI as $sutun) {
    $istenen = !empty($_POST['yetki_' . $sutun]);
    if ($istenen && !$admin_mi && !moderator_yetkisi_var_mi($pdo, $benim_id, $sutun)) {
        $istenen = false;
    }
    $yeni_degerler[$sutun] = $istenen ? 1 : 0;
}

$temel_yetki = !empty($_POST['temel_yetki']) ? 1 : 0;

$sutun_isimleri = implode(', ', array_keys($yeni_degerler));
$yer_tutucular = implode(', ', array_fill(0, count($yeni_degerler), '?'));
$parametreler = array_values($yeni_degerler);
array_unshift($parametreler, $hedef_id);
$parametreler[] = mb_substr($moderator_rutbesi, 0, 50);
$parametreler[] = $temel_yetki;

$ekle = $pdo->prepare("INSERT INTO moderatorler (kullanici_id, $sutun_isimleri, moderator_rutbesi, temel_yetki) VALUES (?, $yer_tutucular, ?, ?)");
$ekle->execute($parametreler);

eylem_kaydet($pdo, $benim_id, $hedef_id, 'moderator_atama', http_build_query($yeni_degerler));

// Yeni moderatöre "Soru Meydanı" (Şantiye Defteri) projesindeki ilk-moderatör-olma
// bildirimiyle aynı mantıkta bir "tebrikler" bildirimi gönder.
$bildirimVerisi = json_encode(['durum' => 'atandi', 'rutbe' => $moderator_rutbesi], JSON_UNESCAPED_UNICODE);
$pdo->prepare("INSERT INTO bildirimler (kullanici_id, tip, veri) VALUES (?, 'moderator_durum', ?)")
    ->execute([$hedef_id, $bildirimVerisi]);

header('Location: ' . $donus . $ayrac . 'basari=1');
exit;
