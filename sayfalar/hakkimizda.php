<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';

$aktif_sayfa = '';
$sayfa_basligi = 'Hakkımızda';
$sayfa_aciklama = SITE_ADI . ' nedir, ne sunar ve hangi kaynaklara dayanır? Projenin amacı ve içerik ilkeleri.';

require __DIR__ . '/../dahil/sayfa_basi.php';
?>
<div class="kapsayici" style="padding-top:28px;max-width:760px;">
  <div class="bolum-baslik">
    <h1>Hakkımızda</h1>
    <div class="aciklama"><?= guvenli(SITE_SLOGAN) ?></div>
  </div>

  <div class="kart" style="padding:26px 28px;margin-bottom:18px;">
    <p><?= guvenli(SITE_ADI) ?>, Kur'an-ı Kerîm'i, hadis-i şerifleri, bunların tefsir ve şerhlerini,
    rivayet zincirindeki râvileri ve konuyla ilgili âlim görüşlerini tek bir yerde, kaynağı belli
    ve birbirine bağlantılı şekilde sunmayı amaçlayan ücretsiz bir dijital kütüphane ve
    araştırma rehberidir.</p>

    <p>Sitede yer alanlar:</p>
    <ul>
      <li>Kur'an-ı Kerîm'in tamamı; âyet âyet meal, kelime kelime okunuş/anlam ve birden fazla
        tefsir kaynağından (Taberî, İbn Kesîr ve diğerleri) özetlenmiş açıklamalar,</li>
      <li>Kütüb-i Sitte'den derlenmiş hadis-i şerifler; kaynağı, râvi zinciri ve konu etiketleriyle
        birlikte,</li>
      <li>Hadislerde adı geçen râvilerin kısa biyografileri,</li>
      <li>Çeşitli konularda klasik ve çağdaş âlimlerin görüşlerinin editöryal özeti,</li>
      <li>Mehdî inancı ve kıyamet alâmetleri konusunu, rivayetlerin sıhhat derecesine
        (sahih/zayıf/mevzû) göre ayrıştırarak ele alan özel bir bölüm,</li>
      <li>Üyelerin soru sorup birbirine yardımcı olabileceği bir forum alanı.</li>
    </ul>
  </div>

  <div class="uyari-kutusu">
    <b>Önemli not:</b> <?= guvenli(SITE_ADI) ?> resmî bir fetva makamı veya dinî otorite değildir.
    İçerikler; klasik kaynaklardan derlenmiş, özetlenmiş ve kaynağı belirtilmiş bir rehber
    niteliğindedir. Fıkhî/şer'î konularda bağlayıcı bir karar için yetkili din görevlilerine
    ve resmî kurumlara (örn. Diyanet İşleri Başkanlığı) başvurulması tavsiye edilir. İçerikte bir
    hata veya eksiklik gördüyseniz lütfen <a href="<?= url('sayfalar/iletisim.php') ?>">bize ulaşın</a>.
  </div>
</div>
<?php require __DIR__ . '/../dahil/sayfa_sonu.php'; ?>
