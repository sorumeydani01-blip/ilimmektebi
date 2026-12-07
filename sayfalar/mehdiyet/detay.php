<?php
require_once __DIR__ . '/../../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../../dahil/mehdiyet_yardimci.php';

$aktif_sayfa = 'mehdiyet';
$pdo = veritabani_baglan();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM mehdiyet_hadisler WHERE id = ?');
$stmt->execute([$id]);
$hadis = $stmt->fetch();

if (!$hadis) {
    http_response_code(404);
    $sayfa_basligi = 'Rivayet Bulunamadı';
    require __DIR__ . '/../../dahil/sayfa_basi.php';
    echo '<div class="kapsayici"><div class="bos-durum">Aradığınız rivayet bulunamadı. '
       . '<a href="' . url('sayfalar/mehdiyet/index.php') . '">Mehdiyet bölümüne dönün.</a></div></div>';
    require __DIR__ . '/../../dahil/sayfa_sonu.php';
    exit;
}

$siiMi = mehdiyet_sii_mi($hadis);
$kod = array_search($hadis['derece'], mehdiyet_derece_haritasi(), true) ?: 'sahih';
$sayfa_basligi = mb_substr($hadis['turkce_metin'], 0, 60) . '...';
$sayfa_aciklama = mb_substr(trim((string) $hadis['turkce_metin']), 0, 155, 'UTF-8') . ' (' . $hadis['derece'] . ')';

require __DIR__ . '/../../dahil/sayfa_basi.php';
?>

<div class="kapsayici" style="padding-top:28px;max-width:760px;">
  <a class="geri-linki" href="<?= url('sayfalar/mehdiyet/hadisler.php?derece=' . $kod) ?>">&larr; <?= guvenli($hadis['derece']) ?> rivayetler listesine dön</a>

  <h1 style="font-size:1.25rem;margin:16px 0 0;"><?= guvenli($hadis['kaynak']) ?> — Mehdiyet Rivayeti (<?= guvenli($hadis['derece']) ?>)</h1>

  <?php if ($siiMi): ?>
    <div class="uyari-kutusu" style="margin-top:14px;">
      Bu rivayet <b>Şiî/İmâmî geleneğe</b> aittir; Sünni hadis kaynaklarında yer almaz ve Sünni hadis
      derecelendirme usulüyle değerlendirilmemiştir. Ayrı bir gelenek olarak bilgi amaçlı sunulmaktadır.
    </div>
  <?php endif; ?>

  <div class="kart hadis-karti" style="padding:28px;margin-top:14px;">
    <div class="hadis-ust">
      <span class="derece-rozet derece-<?= mehdiyet_derece_css_sinifi($hadis['derece']) ?>"><?= guvenli($hadis['derece']) ?></span>
      <span class="kaynak-etiket"><?= guvenli($hadis['kaynak']) ?></span>
    </div>

    <?php if ($hadis['arapca_metin']): ?>
      <div class="hadis-arapca" style="font-size:1.5rem;"><?= guvenli($hadis['arapca_metin']) ?></div>
    <?php endif; ?>

    <div class="hadis-turkce" style="font-size:1.1rem;"><?= guvenli($hadis['turkce_metin']) ?></div>

    <?php if ($hadis['ravi'] && $hadis['ravi'] !== '-'): ?>
      <div class="detay" style="margin-top:6px;">Rivayet eden: <b><?= guvenli($hadis['ravi']) ?></b></div>
    <?php endif; ?>

    <div class="hadis-aciklama">
      <b>Senet / derece değerlendirmesi:</b><br>
      <?= nl2br(guvenli($hadis['degerlendirme'])) ?>
      <?php if ($hadis['degerlendiren_alim']): ?>
        <div style="margin-top:8px;"><b>Değerlendiren:</b> <?= guvenli($hadis['degerlendiren_alim']) ?></div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../../dahil/sayfa_sonu.php'; ?>
