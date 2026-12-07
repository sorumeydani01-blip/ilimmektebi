<?php
require_once __DIR__ . '/../../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../../dahil/bilesenler/alim_portre.php';

$aktif_sayfa = 'raviler';
$pdo = veritabani_baglan();

$slug = trim((string) ($_GET['slug'] ?? ''));

$stmt = $pdo->prepare('SELECT * FROM raviler WHERE slug = ?');
$stmt->execute([$slug]);
$ravi = $stmt->fetch();

if (!$ravi) {
    http_response_code(404);
    $sayfa_basligi = 'Râvi Bulunamadı';
    require __DIR__ . '/../../dahil/sayfa_basi.php';
    echo '<div class="kapsayici"><div class="bos-durum">Aradığınız râvi bulunamadı. '
       . '<a href="' . url('sayfalar/raviler/index.php') . '">Râviler listesine dönün.</a></div></div>';
    require __DIR__ . '/../../dahil/sayfa_sonu.php';
    exit;
}

$sayfa_basligi = $ravi['isim'];
$sayfa_aciklama = mb_substr($ravi['biyografi'] ?? '', 0, 150);

require __DIR__ . '/../../dahil/sayfa_basi.php';
?>

<div class="kapsayici" style="padding-top:28px;max-width:1100px;">
  <a class="geri-linki" href="<?= url('sayfalar/raviler/index.php') ?>">&larr; Râviler listesine dön</a>

  <div class="kart" style="padding:30px;margin-top:14px;text-align:center;position:relative;">
    <div class="alim-portre" style="width:110px;height:110px;margin:0 auto 16px;"><?= alim_portre_svg((int) $ravi['id'] + 1000, 110) ?></div>

    <h1 style="margin:0 0 4px;font-size:1.6rem;color:var(--renk-vurgu-koyu);"><?= guvenli($ravi['isim']) ?></h1>
    <?php if (!empty($ravi['kunye'])): ?>
      <div style="font-size:1rem;color:var(--renk-altin);font-weight:600;margin-bottom:4px;"><?= guvenli($ravi['kunye']) ?></div>
    <?php endif; ?>
    <?php if (!empty($ravi['tam_isim']) && $ravi['tam_isim'] !== $ravi['isim']): ?>
      <div style="font-size:.85rem;color:var(--renk-metin-soluk);margin-bottom:10px;"><?= guvenli($ravi['tam_isim']) ?></div>
    <?php endif; ?>

    <?php if (!empty($ravi['tabaka']) || !empty($ravi['derece'])): ?>
      <div style="display:flex;justify-content:center;flex-wrap:wrap;gap:6px;margin-bottom:16px;">
        <?php if (!empty($ravi['tabaka'])): ?>
          <span class="alim-alan-rozeti" style="position:static;background:#0f6b5c;"><?= guvenli($ravi['tabaka']) ?></span>
        <?php endif; ?>
        <?php if (!empty($ravi['derece'])): ?>
          <span class="alim-alan-rozeti" style="position:static;background:#b8863b;"><?= guvenli($ravi['derece']) ?></span>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:16px;text-align:left;margin-top:10px;border-top:1px solid var(--renk-kenar);padding-top:20px;">
      <?php if (!empty($ravi['dogum']) || !empty($ravi['olum'])): ?>
      <div>
        <div style="font-size:.72rem;text-transform:uppercase;letter-spacing:.5px;color:var(--renk-metin-soluk);margin-bottom:4px;">Yaşadığı Yıllar</div>
        <div style="font-weight:600;"><?= guvenli($ravi['dogum'] ?: '?') ?>&ndash;<?= guvenli($ravi['olum'] ?: '?') ?></div>
      </div>
      <?php endif; ?>
      <?php if (!empty($ravi['sehir'])): ?>
      <div>
        <div style="font-size:.72rem;text-transform:uppercase;letter-spacing:.5px;color:var(--renk-metin-soluk);margin-bottom:4px;">Yaşadığı Şehir(ler)</div>
        <div style="font-weight:600;"><?= guvenli($ravi['sehir']) ?></div>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <?php if (!empty($ravi['biyografi'])): ?>
    <div class="bolum-baslik" style="margin-top:30px;">
      <h2>Hayatı</h2>
    </div>
    <div class="kart alim-biyografi-blok">
      <div class="sesli-oku-satiri">
        <span class="sesli-oku-metin"><?= nl2br(guvenli($ravi['biyografi'])) ?></span>
        <button type="button" class="sesli-oku-dugme" aria-label="Sesli oku" title="Bu bölümü sesli oku">&#128266;</button>
      </div>
    </div>
  <?php endif; ?>

  <?php
    // Hocalar/talebeler alanlarindaki isimleri, raviler tablosunda TAM
    // (normallestirilmis) eslesme bulunursa ravi-ipucu kartina baglayan
    // linklere donusturuyoruz. Kisaltilmis/muglak isimler (orn. "Muslim",
    // "Ebu Davud") kasten linklenmez - yanlis kisiye baglama riski var.
    $__ilmi_sablonlar = '';
    if (!empty($ravi['hocalar']) || !empty($ravi['talebeler'])):
      $__ravi_indeks = ravi_indeksi_olustur($pdo);
      if (!empty($ravi['hocalar'])) {
          [$__hocalar_html, $__hocalar_sablon] = ravi_listesini_linkle($ravi['hocalar'], $__ravi_indeks);
          $__ilmi_sablonlar .= $__hocalar_sablon;
      }
      if (!empty($ravi['talebeler'])) {
          [$__talebeler_html, $__talebeler_sablon] = ravi_listesini_linkle($ravi['talebeler'], $__ravi_indeks);
          $__ilmi_sablonlar .= $__talebeler_sablon;
      }
  ?>
    <div class="bolum-baslik" style="margin-top:30px;">
      <h2>İlmi Bağları</h2>
    </div>
    <div class="kart" style="padding:20px;text-align:left;">
      <?php if (!empty($ravi['hocalar'])): ?>
        <div style="margin-bottom:10px;"><b>Hocaları:</b> <?= $__hocalar_html ?></div>
      <?php endif; ?>
      <?php if (!empty($ravi['talebeler'])): ?>
        <div><b>Talebeleri:</b> <?= $__talebeler_html ?></div>
      <?php endif; ?>
    </div>
    <?= $__ilmi_sablonlar ?>
  <?php endif; ?>

  <?php if (empty($ravi['biyografi']) && empty($ravi['hocalar']) && empty($ravi['talebeler'])): ?>
    <div class="uyari-kutusu" style="margin-top:20px;">
      Bu râvinin ayrıntılı içeriği yakında eklenecektir.
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../../dahil/sayfa_sonu.php'; ?>
