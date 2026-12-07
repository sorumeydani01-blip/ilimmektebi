<?php
require_once __DIR__ . '/../../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../../ayarlar/site_ayarlari.php';

$aktif_sayfa = 'mehdiyet';
$sayfa_basligi = 'Yaygın Hurafeler';
$sayfa_aciklama = 'Mehdi ile ilgili, halk arasında yaygın olan ama dinî bir kaynağı bulunmayan söylemler.';

$pdo = veritabani_baglan();
$hurafeler = $pdo->query('SELECT * FROM mehdiyet_hurafeler ORDER BY id ASC')->fetchAll();

require __DIR__ . '/../../dahil/sayfa_basi.php';
?>

<div class="kapsayici" style="padding-top:28px;max-width:760px;">
  <a class="geri-linki" href="<?= url('sayfalar/mehdiyet/index.php') ?>">&larr; Mehdiyet bölümüne dön</a>

  <div class="bolum-baslik" style="margin-top:10px;">
    <h1>Yaygın Hurafeler</h1>
    <div class="aciklama">Halk arasında dolaşan ama dinî kaynağı bulunmayan söylemler</div>
  </div>

  <div class="uyari-kutusu">
    Buradaki ifadelerin <b>hiçbirinin</b> bir hadis kaynağı, sahih ya da zayıf bir rivayeti veya bir
    âlim görüşü <b>yoktur</b>. Sadece halk kültüründe zamanla yaygınlaşmış, dinî temeli bulunmayan
    söylemler olarak, "bunlar hadis değildir" bilgisini vermek amacıyla listelenmiştir.
  </div>

  <?php if (!$hurafeler): ?>
    <div class="bos-durum">Kayıt bulunamadı.</div>
  <?php endif; ?>

  <div class="sure-liste">
    <?php foreach ($hurafeler as $h): ?>
      <div class="sure-satir" style="cursor:default;">
        <div class="bilgi"><div class="isim-tr"><?= guvenli($h['ifade']) ?></div></div>
        <span class="rozet" style="background:var(--renk-mevzu);color:#fff;">Kaynaksız</span>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<?php require __DIR__ . '/../../dahil/sayfa_sonu.php'; ?>
