<?php
require_once __DIR__ . '/../../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../../dahil/mehdiyet_yardimci.php';

$aktif_sayfa = 'mehdiyet';
$pdo = veritabani_baglan();

$harita = mehdiyet_derece_haritasi();
$kod = $_GET['derece'] ?? 'sahih';
if (!isset($harita[$kod])) { $kod = 'sahih'; }
$derece = $harita[$kod];

$q = trim((string) ($_GET['q'] ?? ''));

$basliklar = [
    'sahih' => ['Sahih Hadisler', 'Senedi güvenilir bulunan, çoğunluk hadis alimlerince sahih/hasen kabul edilen Mehdi rivayetleri.'],
    'zayif' => ['Zayıf Hadisler', 'Senedinde zayıflık tespit edilmiş rivayetler. Şiî/İmâmî kaynaklı rivayetler ayrı bir alt başlıkta gösterilir.'],
    'mevzu' => ['Uydurma (Mevzû) Hadisler', 'Hadis alimlerince senedi bulunmayan veya açıkça uydurma kabul edilen anlatılar.'],
];
[$sayfa_basligi, $sayfa_aciklama] = $basliklar[$kod];

$sart = ['derece = ?'];
$param = [$derece];
if ($q !== '') {
    $sart[] = '(turkce_metin LIKE ? OR arapca_metin LIKE ? OR kaynak LIKE ?)';
    $like = '%' . $q . '%';
    $param[] = $like; $param[] = $like; $param[] = $like;
}

$stmt = $pdo->prepare('SELECT * FROM mehdiyet_hadisler WHERE ' . implode(' AND ', $sart) . ' ORDER BY id ASC');
$stmt->execute($param);
$tumu = $stmt->fetchAll();

$sunni = [];
$sii = [];
foreach ($tumu as $h) {
    if (mehdiyet_sii_mi($h)) { $sii[] = $h; } else { $sunni[] = $h; }
}

function mehdiyet_hadis_karti(array $h): void
{
    ?>
    <a href="<?= url('sayfalar/mehdiyet/detay.php?id=' . $h['id']) ?>" style="display:block;">
      <div class="kart hadis-karti">
        <div class="hadis-ust">
          <span class="derece-rozet derece-<?= mehdiyet_derece_css_sinifi($h['derece']) ?>"><?= guvenli($h['derece']) ?></span>
          <span class="kaynak-etiket"><?= guvenli($h['kaynak']) ?></span>
        </div>
        <?php if ($h['arapca_metin']): ?><div class="hadis-arapca"><?= guvenli($h['arapca_metin']) ?></div><?php endif; ?>
        <div class="hadis-turkce"><?= guvenli($h['turkce_metin']) ?></div>
        <?php if ($h['degerlendiren_alim']): ?>
          <div class="detay" style="font-size:.8rem;color:var(--renk-metin-soluk);margin-top:6px;">Değerlendiren: <?= guvenli($h['degerlendiren_alim']) ?></div>
        <?php endif; ?>
      </div>
    </a>
    <?php
}

require __DIR__ . '/../../dahil/sayfa_basi.php';
?>

<div class="kapsayici" style="padding-top:28px;">
  <a class="geri-linki" href="<?= url('sayfalar/mehdiyet/index.php') ?>">&larr; Mehdiyet bölümüne dön</a>

  <div class="bolum-baslik" style="margin-top:10px;">
    <h1><?= guvenli($sayfa_basligi) ?></h1>
    <div class="aciklama"><?= guvenli($sayfa_aciklama) ?></div>
  </div>

  <div class="filtre-cubugu">
    <a href="<?= url('sayfalar/mehdiyet/hadisler.php?derece=sahih') ?>" class="<?= $kod === 'sahih' ? 'aktif' : '' ?>">Sahih</a>
    <a href="<?= url('sayfalar/mehdiyet/hadisler.php?derece=zayif') ?>" class="<?= $kod === 'zayif' ? 'aktif' : '' ?>">Zayıf</a>
    <a href="<?= url('sayfalar/mehdiyet/hadisler.php?derece=mevzu') ?>" class="<?= $kod === 'mevzu' ? 'aktif' : '' ?>">Mevzû</a>
  </div>

  <form method="get">
    <input type="hidden" name="derece" value="<?= guvenli($kod) ?>">
    <div class="arama-kutusu" style="margin:0 0 20px;">
      <input type="text" name="q" value="<?= guvenli($q) ?>" placeholder="Rivayet metninde veya kaynakta ara">
      <button type="submit">Ara</button>
    </div>
  </form>

  <?php if (!$tumu): ?>
    <div class="bos-durum">Bu filtrede rivayet bulunamadı.</div>
  <?php endif; ?>

  <?php if ($sunni): ?>
    <?php foreach ($sunni as $h): ?>
      <?php mehdiyet_hadis_karti($h); ?>
    <?php endforeach; ?>
  <?php endif; ?>

  <?php if ($sii): ?>
    <div class="bolum-baslik" style="margin-top:30px;">
      <h2 style="font-size:1.05rem;">Şiî / İmâmî Kaynaklı Rivayetler</h2>
      <div class="aciklama">Bunlar Sünni hadis kaynaklarında yer almayan, ayrı bir geleneğe ait rivayetlerdir; Sünni hadis derecelendirmesiyle karıştırılmamalıdır.</div>
    </div>
    <?php foreach ($sii as $h): ?>
      <?php mehdiyet_hadis_karti($h); ?>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../../dahil/sayfa_sonu.php'; ?>
