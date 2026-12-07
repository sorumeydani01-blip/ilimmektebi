<?php
require_once __DIR__ . '/../../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../../ayarlar/site_ayarlari.php';

$aktif_sayfa = 'mehdiyet';
$sayfa_basligi = 'Mehdiyet — Âlim Görüşleri';
$sayfa_aciklama = 'Klasik ve çağdaş âlimlerin Mehdi meselesine dair değerlendirmelerinin editöryal özeti.';

$pdo = veritabani_baglan();

$gorusler = $pdo->query(
    'SELECT mg.*, a.slug AS alim_slug, a.donem AS alim_donem
     FROM mehdiyet_alim_gorusleri mg
     LEFT JOIN alimler a ON mg.alim_id = a.id
     ORDER BY mg.id ASC'
)->fetchAll();

require __DIR__ . '/../../dahil/sayfa_basi.php';
?>

<div class="kapsayici" style="padding-top:28px;">
  <a class="geri-linki" href="<?= url('sayfalar/mehdiyet/index.php') ?>">&larr; Mehdiyet bölümüne dön</a>

  <div class="bolum-baslik" style="margin-top:10px;">
    <h1>Âlim Görüşleri</h1>
    <div class="aciklama">Mehdi meselesine dair klasik ve çağdaş âlim değerlendirmeleri (özet; birebir alıntı değildir)</div>
  </div>

  <div class="uyari-kutusu">
    Aşağıdaki metinler ilgili âlimlerin eserlerindeki görüşlerinin editöryal bir özetidir; doğrudan
    alıntı olarak değerlendirilmemelidir.
  </div>

  <?php if (!$gorusler): ?>
    <div class="bos-durum">Henüz görüş eklenmemiştir.</div>
  <?php endif; ?>

  <?php foreach ($gorusler as $g): ?>
    <div class="kart alim-karti" style="margin-bottom:16px;">
      <div class="alim-ust">
        <span class="alim-isim"><?= guvenli($g['alim_adi']) ?></span>
        <?php if ($g['alim_donem']): ?><span class="rozet"><?= guvenli($g['alim_donem']) ?></span><?php endif; ?>
      </div>
      <div class="gorus-baslik"><?= guvenli($g['baslik']) ?></div>
      <div class="gorus-icerik" style="margin-top:8px;font-size:.95rem;line-height:1.75;"><?= nl2br(guvenli($g['icerik'])) ?></div>
      <?php if ($g['kaynak_eser']): ?>
        <div class="detay" style="font-size:.8rem;color:var(--renk-metin-soluk);margin-top:10px;">Kaynak eser: <?= guvenli($g['kaynak_eser']) ?></div>
      <?php endif; ?>
      <?php if ($g['alim_id']): ?>
        <div style="margin-top:8px;"><a class="geri-linki" href="<?= url('sayfalar/alim/index.php?alim=' . (int) $g['alim_id']) ?>">Bu âlimin diğer görüşlerini gör &rarr;</a></div>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>

<?php require __DIR__ . '/../../dahil/sayfa_sonu.php'; ?>
