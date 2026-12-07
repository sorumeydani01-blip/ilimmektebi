<?php
/**
 * Site genelinde ortak footer. dahil/sayfa_sonu.php içinden include edilir.
 * Mockup'taki gibi tek satırlı, sabit koyu yeşil+altın (header ile aynı
 * --uz-header-* değişkenleri) bir kapanış şeridi.
 */
$__ab_marka_ilk = mb_substr(SITE_ADI, 0, 5, 'UTF-8');
$__ab_marka_son = mb_substr(SITE_ADI, 5, null, 'UTF-8');
?>
<footer class="alt-bilgi">
  <div class="kapsayici ab-site-haritasi">
    <a href="<?= url('sayfalar/kuran/sureler.php') ?>">Kur'an-ı Kerim</a>
    <a href="<?= url('sayfalar/hadis/index.php') ?>">Hadis-i Şerifler</a>
    <a href="<?= url('sayfalar/tefsir/index.php') ?>">Tefsirler</a>
    <a href="<?= url('sayfalar/alimler/index.php') ?>">Âlimler</a>
    <a href="<?= url('sayfalar/raviler/index.php') ?>">Râviler</a>
    <a href="<?= url('sayfalar/mehdiyet/index.php') ?>">Mehdiyet</a>
    <a href="<?= url('sosyal-alan/index.php') ?>">Forum</a>
  </div>
  <div class="kapsayici ab-tek-satir">
    <div class="ab-marka-baslik">
      <span class="ab-marka-simge">ð</span>
      <span><?= guvenli($__ab_marka_ilk) ?><span class="ab-marka-altin"><?= guvenli($__ab_marka_son) ?></span></span>
    </div>
    <div class="ab-slogan">&ldquo;İlimle yükselen, imanla yücelir&hellip;&rdquo;</div>
    <div class="ab-telif">&copy; <?= date('Y') ?> <?= guvenli(SITE_ADI) ?>. Tüm hakları saklıdır.</div>
  </div>
  <div class="kapsayici ab-linkler">
    <a href="<?= url('sayfalar/hakkimizda.php') ?>">Hakkımızda</a>
    <a href="<?= url('sayfalar/sss.php') ?>">Sık Sorulan Sorular</a>
    <a href="<?= url('sayfalar/iletisim.php') ?>">İletişim</a>
    <a href="<?= url('sayfalar/oneri_yap.php') ?>">Öneri Yap</a>
    <a href="<?= url('sayfalar/gizlilik.php') ?>">Gizlilik ve KVKK</a>
  </div>
</footer>
