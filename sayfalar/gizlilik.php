<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';

$aktif_sayfa = '';
$sayfa_basligi = 'Gizlilik ve KVKK';
$sayfa_aciklama = 'Kişisel verilerin korunması, gizlilik ve çerez politikası hakkında bilgilendirme.';

require __DIR__ . '/../dahil/sayfa_basi.php';
?>
<div class="kapsayici" style="padding-top:28px;max-width:760px;">
  <div class="bolum-baslik">
    <h1>Gizlilik ve KVKK Aydınlatma Metni</h1>
    <div class="aciklama">Son güncelleme: <?= date('d.m.Y') ?></div>
  </div>

  <div class="uyari-kutusu" style="margin-bottom:22px;">
    <b>Not:</b> Bu metin, 6698 sayılı Kişisel Verilerin Korunması Kanunu'na (KVKK) genel uyum için
    hazırlanmış bir <b>taslaktır</b>. Yayına almadan önce site sahibinin güncel iletişim/adres
    bilgileriyle doldurulması ve mümkünse bir hukuk danışmanı tarafından gözden geçirilmesi
    tavsiye edilir.
  </div>

  <div class="kart" style="padding:26px 28px;margin-bottom:16px;">
    <h3 style="margin-top:0;">1. Veri Sorumlusu</h3>
    <p><?= guvenli(SITE_ADI) ?> ("Site") olarak, Site üzerinden topladığımız kişisel verilerinizin
    veri sorumlusu sıfatıyla işlenmesi sürecinde, 6698 sayılı Kişisel Verilerin Korunması Kanunu
    ("KVKK") uyarınca sizi bilgilendirmek isteriz.</p>
  </div>

  <div class="kart" style="padding:26px 28px;margin-bottom:16px;">
    <h3 style="margin-top:0;">2. Toplanan Veriler ve Toplama Yöntemi</h3>
    <p>Siteyi kullanırken aşağıdaki kişisel veriler toplanabilir:</p>
    <ul>
      <li><b>Üyelik bilgileri:</b> kullanıcı adı, e-posta adresi, şifre (geri döndürülemez
        biçimde şifrelenmiş olarak), kayıt/giriş tarihleri ve IP adresi,</li>
      <li><b>Google ile giriş</b> tercih edildiğinde Google hesabınızdan paylaşılmasına izin
        verdiğiniz temel profil bilgileri (ad, e-posta),</li>
      <li><b>Forum içeriği:</b> paylaştığınız sorular, cevaplar ve yorumlar,</li>
      <li><b>İletişim formu:</b> isim, (verdiyseniz) e-posta adresiniz, konu ve mesaj metni,</li>
      <li><b>Teknik veriler:</b> oturumunuzu sürdürmek için kullanılan zorunlu oturum çerezi
        (session cookie) ve tercih ettiğiniz tema (açık/koyu) bilgisi.</li>
    </ul>
  </div>

  <div class="kart" style="padding:26px 28px;margin-bottom:16px;">
    <h3 style="margin-top:0;">3. İşleme Amaçları</h3>
    <p>Toplanan veriler; üyelik hesabınızın oluşturulması ve güvenliğinin sağlanması, forum
    içeriklerinin yürütülmesi ve moderasyonu, iletişim talebinize cevap verilebilmesi, kötüye
    kullanımın (spam, sahte hesap, taciz vb.) önlenmesi ve yasal yükümlülüklerin yerine
    getirilmesi amaçlarıyla sınırlı olarak işlenir.</p>
  </div>

  <div class="kart" style="padding:26px 28px;margin-bottom:16px;">
    <h3 style="margin-top:0;">4. Verilerin Paylaşımı</h3>
    <p>Kişisel verileriniz, yasal zorunluluklar dışında üçüncü kişilerle paylaşılmaz veya
    satılmaz. Google ile giriş özelliğini kullandığınızda, kimlik doğrulama Google'ın kendi
    gizlilik politikası kapsamında gerçekleşir.</p>
  </div>

  <div class="kart" style="padding:26px 28px;margin-bottom:16px;">
    <h3 style="margin-top:0;">5. Çerezler (Cookies)</h3>
    <p>Site, yalnızca oturumunuzu açık tutmak ve tema tercihinizi hatırlamak gibi teknik
    olarak zorunlu çerezler kullanır. Reklam veya üçüncü taraf takip çerezi kullanılmaz.</p>
  </div>

  <div class="kart" style="padding:26px 28px;margin-bottom:16px;">
    <h3 style="margin-top:0;">6. KVKK Madde 11 Kapsamındaki Haklarınız</h3>
    <p>KVKK'nın 11. maddesi uyarınca; kişisel verilerinizin işlenip işlenmediğini öğrenme,
    işlenmişse buna ilişkin bilgi talep etme, işlenme amacını ve amacına uygun kullanılıp
    kullanılmadığını öğrenme, yurt içinde/dışında aktarıldığı üçüncü kişileri bilme, eksik veya
    yanlış işlenmişse düzeltilmesini isteme, KVKK'da öngörülen şartlar çerçevesinde silinmesini
    veya yok edilmesini isteme ve bu işlemlerin verilerin aktarıldığı üçüncü kişilere
    bildirilmesini isteme haklarına sahipsiniz.</p>
    <p>Bu haklarınızı kullanmak için, hesap silme talebi dahil, <a href="<?= url('sayfalar/iletisim.php') ?>">iletişim
    sayfamızdan</a> bize ulaşabilirsiniz; talebiniz makul bir süre içinde sonuçlandırılır.</p>
  </div>

  <div class="kart" style="padding:26px 28px;">
    <h3 style="margin-top:0;">7. Değişiklikler</h3>
    <p>Bu metin, yasal mevzuattaki veya site uygulamalarımızdaki değişikliklere bağlı olarak
    güncellenebilir. Güncel sürüm her zaman bu sayfada yayımlanır.</p>
  </div>
</div>
<?php require __DIR__ . '/../dahil/sayfa_sonu.php'; ?>
