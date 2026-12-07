<?php
require_once __DIR__ . '/../../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../../dahil/bilesenler/alim_portre.php';

$aktif_sayfa = 'raviler';
$pdo = veritabani_baglan();

$sayfa_basligi = 'Râviler';
$sayfa_aciklama = 'Sahih-i Buhârî ve Sünen-i Ebû Dâvûd başta olmak üzere hadis kaynaklarımızdaki râvilerin kısa tanıtımı.';

$ravilerStmt = $pdo->query(
    'SELECT id, slug, isim, kunye, tabaka, dogum, olum, sehir, biyografi
     FROM raviler
     ORDER BY isim ASC'
);
$raviler = $ravilerStmt->fetchAll();

require __DIR__ . '/../../dahil/sayfa_basi.php';
?>

<div class="kapsayici" style="padding-top:24px;">

  <div class="alimler-hero">
    <h1>Râviler</h1>
    <p>Hadislerimizi bize ulaştıran <?= count($raviler) ?> râvinin kısa tanıtımı: tabakası, yaşadığı
       yıllar ve şehri. Bir isim arayın ya da ayrıntılı bilgi için bir karta tıklayın.</p>
  </div>

  <div class="alimler-arac-kutusu">
    <div class="alim-arama-kutusu">
      <input type="text" data-ravi-arama placeholder="Râvi ismiyle ara… (ör. Ebû Hüreyre, Zührî, Mâlik b. Enes)" autocomplete="off">
    </div>
  </div>

  <div class="alim-sonuc-sayaci" data-ravi-sayac><?= count($raviler) ?> râvi gösteriliyor</div>

  <div class="ravi-izgara">
    <?php foreach ($raviler as $ravi): ?>
      <a class="alim-kartvizit ravi-kartvizit" href="<?= url('sayfalar/raviler/detay.php?slug=' . $ravi['slug']) ?>"
         data-isim="<?= guvenli($ravi['isim']) ?>">

        <div class="alim-portre"><?= alim_portre_svg((int) $ravi['id'] + 1000, 80) ?></div>

        <div class="alim-kv-isim"><?= guvenli($ravi['isim']) ?></div>
        <?php if (!empty($ravi['kunye'])): ?>
          <div class="alim-kv-unvan"><?= guvenli($ravi['kunye']) ?></div>
        <?php endif; ?>
        <?php if (!empty($ravi['tabaka'])): ?>
          <div class="ravi-kv-tabaka"><?= guvenli($ravi['tabaka']) ?></div>
        <?php endif; ?>

        <?php if (!empty($ravi['dogum']) || !empty($ravi['olum'])): ?>
          <div class="alim-kv-yillar"><?= guvenli($ravi['dogum'] ?: '?') ?>&ndash;<?= guvenli($ravi['olum'] ?: '?') ?></div>
        <?php endif; ?>
        <?php if (!empty($ravi['sehir'])): ?>
          <div class="alim-kv-sehir"><?= guvenli($ravi['sehir']) ?></div>
        <?php endif; ?>

        <?php if (!empty($ravi['biyografi'])): ?>
          <div class="alim-kv-ozet"><?= guvenli(mb_strimwidth($ravi['biyografi'], 0, 130, '…')) ?></div>
        <?php endif; ?>

        <span class="alim-kv-buton">Detayları Gör</span>
      </a>
    <?php endforeach; ?>
  </div>

  <div class="alim-bos-sonuc" data-ravi-bos style="display:none;">
    Aramanızla eşleşen bir râvi bulunamadı. Farklı bir isim deneyin.
  </div>

</div>

<?php require __DIR__ . '/../../dahil/sayfa_sonu.php'; ?>
