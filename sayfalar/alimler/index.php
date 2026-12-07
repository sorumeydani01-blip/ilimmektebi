<?php
require_once __DIR__ . '/../../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../../dahil/bilesenler/alim_portre.php';

$aktif_sayfa = 'alimler';
$pdo = veritabani_baglan();

$sayfa_basligi = 'Âlimler';
$sayfa_aciklama = 'İslam ilim tarihinin fıkıh, hadis, tefsir, kelam ve tasavvuf alanındaki önde gelen âlimlerini keşfedin.';

// İlim dalları (filtre çubuğu için)
$alanlar = $pdo->query('SELECT slug, ad, renk FROM ansiklopedi_alanlar ORDER BY ad ASC')->fetchAll();

// Âlimler + bağlı oldukları alanlar (tek sorguda GROUP_CONCAT ile)
$alimlerStmt = $pdo->query(
    "SELECT a.id, a.slug, a.isim, a.unvan, a.dogum_yili_miladi, a.olum_yili_miladi,
            a.dogum_yili_hicri, a.olum_yili_hicri, a.sehir, a.ozet_cumle, a.muceddid_mi,
            a.muceddid_asri, a.portre_baski,
            GROUP_CONCAT(al.slug ORDER BY al.slug SEPARATOR ',') AS alan_sluglari,
            GROUP_CONCAT(al.ad ORDER BY al.slug SEPARATOR '||') AS alan_adlari,
            GROUP_CONCAT(al.renk ORDER BY al.slug SEPARATOR '||') AS alan_renkleri
     FROM ansiklopedi_alimler a
     LEFT JOIN ansiklopedi_alim_alanlari aa ON aa.alim_id = a.id
     LEFT JOIN ansiklopedi_alanlar al ON al.id = aa.alan_id
     GROUP BY a.id
     ORDER BY a.isim ASC"
);
$alimler = $alimlerStmt->fetchAll();

require __DIR__ . '/../../dahil/sayfa_basi.php';
?>

<div class="kapsayici" style="padding-top:24px;">

  <div class="alimler-hero">
    <h1>Âlimler</h1>
    <p>İslam ilim geleneğinin fıkıh, hadis, tefsir, kelam, tasavvuf ve mantık alanlarında iz bırakmış
       <?= count($alimler) ?> âliminin kısa tanıtımı. Bir isim arayın ya da bir ilim dalına göre süzün —
       ayrıntılı hayat hikâyesi için bir karta tıklayın.</p>
  </div>

  <div class="alimler-arac-kutusu">
    <div class="alim-arama-kutusu">
      <input type="text" data-alim-arama placeholder="Âlim ismiyle ara… (ör. Gazâlî, Buhârî, İbn Teymiyye)" autocomplete="off">
    </div>
    <div class="alim-dal-filtre">
      <button type="button" class="alim-dal-dugme aktif" data-dal="tumu">Tümü</button>
      <?php foreach ($alanlar as $alan): ?>
        <button type="button" class="alim-dal-dugme" data-dal="<?= guvenli($alan['slug']) ?>"><?= guvenli($alan['ad']) ?></button>
      <?php endforeach; ?>
      <button type="button" class="alim-dal-dugme muceddid-dugme" data-dal="muceddid">&#11088; Asrın Müceddidleri</button>
    </div>
  </div>

  <div class="alim-sonuc-sayaci" data-alim-sayac><?= count($alimler) ?> âlim gösteriliyor</div>

  <div class="alim-izgara">
    <?php foreach ($alimler as $alim):
        $dogumStr = $alim['dogum_yili_miladi'] !== null ? $alim['dogum_yili_miladi'] : '?';
        $olumStr  = $alim['olum_yili_miladi']  !== null ? $alim['olum_yili_miladi']  : '?';
        $hDogum   = $alim['dogum_yili_hicri'] !== null ? $alim['dogum_yili_hicri'] : '?';
        $hOlum    = $alim['olum_yili_hicri']  !== null ? $alim['olum_yili_hicri']  : '?';

        $alanSluglari = $alim['alan_sluglari'] ? explode(',', $alim['alan_sluglari']) : [];
        $alanAdlari   = $alim['alan_adlari'] ? explode('||', $alim['alan_adlari']) : [];
        $alanRenkleri = $alim['alan_renkleri'] ? explode('||', $alim['alan_renkleri']) : [];
    ?>
      <a class="alim-kartvizit" href="<?= url('sayfalar/alimler/detay.php?slug=' . $alim['slug']) ?>"
         data-isim="<?= guvenli($alim['isim']) ?>"
         data-dallar="<?= guvenli($alim['alan_sluglari'] ?? '') ?>"
         data-muceddid="<?= $alim['muceddid_mi'] ? '1' : '0' ?>">

        <?php if ($alim['muceddid_mi']): ?>
          <div class="alim-muceddid-rozeti" title="<?= guvenli($alim['muceddid_asri'] ?? 'Asrın Müceddidi') ?>">&#11088;</div>
        <?php endif; ?>

        <div class="alim-alan-rozetleri">
          <?php foreach ($alanAdlari as $i => $ad): ?>
            <span class="alim-alan-rozeti" style="background:<?= guvenli($alanRenkleri[$i] ?? '#0f6b5c') ?>;"><?= guvenli($ad) ?></span>
          <?php endforeach; ?>
        </div>

        <div class="alim-portre"><?= alim_portre((int) $alim['id'], 88) ?></div>

        <div class="alim-kv-isim"><?= guvenli($alim['isim']) ?></div>
        <?php if (!empty($alim['unvan'])): ?>
          <div class="alim-kv-unvan"><?= guvenli($alim['unvan']) ?></div>
        <?php endif; ?>

        <div class="alim-kv-yillar">m. <?= guvenli($dogumStr) ?>&ndash;<?= guvenli($olumStr) ?> &middot; h. <?= guvenli($hDogum) ?>&ndash;<?= guvenli($hOlum) ?></div>
        <?php if (!empty($alim['sehir'])): ?>
          <div class="alim-kv-sehir"><?= guvenli($alim['sehir']) ?></div>
        <?php endif; ?>

        <div class="alim-kv-ozet"><?= guvenli($alim['ozet_cumle']) ?></div>

        <span class="alim-kv-buton">Hayatını Oku</span>
      </a>
    <?php endforeach; ?>
  </div>

  <div class="alim-bos-sonuc" data-alim-bos style="display:none;">
    Aramanızla eşleşen bir âlim bulunamadı. Farklı bir isim veya dal deneyin.
  </div>

</div>

<?php require __DIR__ . '/../../dahil/sayfa_sonu.php'; ?>
