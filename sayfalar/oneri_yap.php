<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';

$aktif_sayfa = '';
$sayfa_basligi = 'Öneri Yap';
$sayfa_aciklama = 'Siteye eklenmesini istediğiniz içerik veya özellik önerilerinizi bizimle paylaşın.';

$basarili = isset($_GET['gonderildi']);
$hata = (string) ($_GET['hata'] ?? '');
$hata_mesajlari = [
    'eksik'    => 'Lütfen isim ve öneri alanlarını doldurun.',
    'gecersiz_eposta' => 'Girdiğiniz e-posta adresi geçerli görünmüyor.',
];

require __DIR__ . '/../dahil/sayfa_basi.php';
?>
<div class="kapsayici" style="padding-top:28px;max-width:640px;">
  <div class="bolum-baslik">
    <h1>Öneri Yap</h1>
    <div class="aciklama">Eklenmesini istediğiniz bir içerik, konu ya da özellik mi var? Bize anlatın,
    değerlendirip en kısa sürede inceleyelim.</div>
  </div>

  <?php if ($basarili): ?>
    <div class="kart" style="padding:20px 24px;margin-bottom:18px;border-left:4px solid var(--renk-vurgu);">
      Öneriniz bize ulaştı, teşekkür ederiz. Ekibimiz değerlendirdikten sonra gerekirse sizinle iletişime geçer.
    </div>
  <?php else: ?>

    <?php if ($hata !== '' && isset($hata_mesajlari[$hata])): ?>
      <div class="uyari-kutusu" style="margin-bottom:18px;"><?= guvenli($hata_mesajlari[$hata]) ?></div>
    <?php endif; ?>

    <form class="kart" style="padding:26px 28px;" action="<?= url('islemler/iletisim_islem.php') ?>" method="post">
      <input type="hidden" name="tur" value="oneri">
      <div class="kimlik-alan" style="margin-bottom:16px;">
        <label for="ad" style="display:block;font-size:.85rem;font-weight:600;margin-bottom:6px;">İsim</label>
        <input type="text" id="ad" name="ad" required maxlength="100" style="width:100%;padding:11px 13px;border-radius:10px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);"
          value="<?= guvenli((string) ($_SESSION['kullanici_adi'] ?? '')) ?>">
      </div>
      <div class="kimlik-alan" style="margin-bottom:16px;">
        <label for="eposta" style="display:block;font-size:.85rem;font-weight:600;margin-bottom:6px;">E-posta <span style="font-weight:400;color:var(--renk-metin-soluk);">(opsiyonel, geri dönüş yapabilmemiz için)</span></label>
        <input type="email" id="eposta" name="eposta" maxlength="190" style="width:100%;padding:11px 13px;border-radius:10px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);">
      </div>
      <div class="kimlik-alan" style="margin-bottom:16px;">
        <label for="konu" style="display:block;font-size:.85rem;font-weight:600;margin-bottom:6px;">Öneri Başlığı <span style="font-weight:400;color:var(--renk-metin-soluk);">(opsiyonel)</span></label>
        <input type="text" id="konu" name="konu" maxlength="150" style="width:100%;padding:11px 13px;border-radius:10px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);">
      </div>
      <div class="kimlik-alan" style="margin-bottom:16px;">
        <label for="mesaj" style="display:block;font-size:.85rem;font-weight:600;margin-bottom:6px;">Öneriniz</label>
        <textarea id="mesaj" name="mesaj" required minlength="5" maxlength="4000" rows="6" style="width:100%;padding:11px 13px;border-radius:10px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);font-family:inherit;"></textarea>
      </div>
      <button type="submit" class="kimlik-gonder" style="width:100%;padding:13px;border:none;border-radius:10px;background:linear-gradient(135deg,var(--renk-vurgu),var(--renk-vurgu-koyu));color:#fff;font-weight:700;font-size:.97rem;cursor:pointer;">Öneriyi Gönder</button>
    </form>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../dahil/sayfa_sonu.php'; ?>
