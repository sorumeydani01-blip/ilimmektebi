<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';
require_once __DIR__ . '/../dahil/sosyal_yardimci.php';

// Kaba kuvvet (brute force) koruması: aynı hesaba art arda 5 başarısız
// denemeden sonra hesap 15 dakika kilitlenir. Kilit süresi her yeni
// başarısız denemede yeniden başlamaz; sadece 5. denemede devreye girer
// ve süresi dolunca sayaç sıfırlanıp tekrar denenebilir hale gelir.
//
// Önemli: kalan süre karşılaştırması ve hesaplaması TAMAMEN MySQL
// tarafında (NOW(), TIMESTAMPDIFF) yapılıyor. PHP'nin time()/strtotime()
// fonksiyonlarıyla MySQL'in NOW()'ını karşılaştırmak, bu sunucuda PHP ve
// MySQL'in farklı saat dilimlerinde çalışması ihtimaline karşı GÜVENLİ
// DEĞİLDİR (test sırasında aralarında 2 saatlik fark olduğu görüldü).
const GIRIS_MAKS_DENEME = 5;
const GIRIS_KILIT_DAKIKA = 15;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}

$kullanici_adi = trim((string) ($_POST['kullanici_adi'] ?? ''));
$sifre = (string) ($_POST['sifre'] ?? '');

if ($kullanici_adi === '' || $sifre === '') {
    header('Location: ' . url('sayfalar/giris.php') . '?hata=gecersiz');
    exit;
}

$pdo = veritabani_baglan();
$ifade = $pdo->prepare(
    'SELECT *, TIMESTAMPDIFF(SECOND, NOW(), kilit_bitis_tarihi) AS kilit_kalan_saniye
     FROM kullanicilar WHERE kullanici_adi = ? LIMIT 1'
);
$ifade->execute([$kullanici_adi]);
$kullanici = $ifade->fetch();

// Hesap kilitli mi? (mevcut 'gecersiz' hatası hem "hesap yok" hem "şifre
// yanlış" durumunda aynı mesajı verdiği için, bu kontrol sadece hesap
// gerçekten varsa yapılıyor ve kullanıcı adının var olup olmadığını
// sızdırmıyor.)
if ($kullanici && $kullanici['kilit_bitis_tarihi'] !== null && (int) $kullanici['kilit_kalan_saniye'] > 0) {
    $kalanDakika = (int) ceil(((int) $kullanici['kilit_kalan_saniye']) / 60);
    header('Location: ' . url('sayfalar/giris.php') . '?hata=kilitli&dakika=' . $kalanDakika);
    exit;
}

if (!$kullanici || !$kullanici['sifre_hash'] || !password_verify($sifre, $kullanici['sifre_hash'])) {
    if ($kullanici) {
        $yeniSayac = (int) $kullanici['basarisiz_giris_sayisi'] + 1;
        if ($yeniSayac >= GIRIS_MAKS_DENEME) {
            $guncelle = $pdo->prepare(
                'UPDATE kullanicilar SET basarisiz_giris_sayisi = ?, kilit_bitis_tarihi = DATE_ADD(NOW(), INTERVAL ? MINUTE) WHERE id = ?'
            );
            $guncelle->execute([$yeniSayac, GIRIS_KILIT_DAKIKA, $kullanici['id']]);
        } else {
            $guncelle = $pdo->prepare('UPDATE kullanicilar SET basarisiz_giris_sayisi = ? WHERE id = ?');
            $guncelle->execute([$yeniSayac, $kullanici['id']]);
        }
    }
    header('Location: ' . url('sayfalar/giris.php') . '?hata=gecersiz');
    exit;
}

if ($kullanici['hesap_durumu'] !== 'aktif') {
    header('Location: ' . url('sayfalar/giris.php') . '?hata=hesap_pasif');
    exit;
}

// Başarılı giriş: deneme sayacını ve varsa kilidi sıfırla.
$guncelle = $pdo->prepare(
    'UPDATE kullanicilar SET son_giris_tarihi = NOW(), son_ip_adresi = ?, basarisiz_giris_sayisi = 0, kilit_bitis_tarihi = NULL WHERE id = ?'
);
$guncelle->execute([$_SERVER['REMOTE_ADDR'] ?? null, $kullanici['id']]);
giris_kaydet($pdo, (int) $kullanici['id'], 'normal');

session_regenerate_id(true);
$_SESSION['kullanici_id']  = (int) $kullanici['id'];
$_SESSION['kullanici_adi'] = $kullanici['kullanici_adi'];
$_SESSION['yonetim_paneli_erisimi'] = oturum_yonetim_erisimi_var_mi($pdo, (int) $kullanici['id']);

header('Location: ' . url('index.php'));
exit;
