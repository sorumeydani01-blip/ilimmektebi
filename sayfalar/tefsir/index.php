<?php
require_once __DIR__ . '/../../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../../ayarlar/site_ayarlari.php';

$aktif_sayfa = 'tefsir';
$sayfa_basligi = 'Tefsirler';
$sayfa_aciklama = "Kur'an-ı Kerim'in tamamı, Taberî ve İbn Kesîr tefsirlerinin Türkçe özetiyle birlikte sûre sûre okunabilir.";

$pdo = veritabani_baglan();

$q = trim((string) ($_GET['q'] ?? ''));

$sart = [];
$parametreler = [];
if ($q !== '') {
    $sart[] = '(isim_turkce LIKE ? OR isim_arapca LIKE ? OR anlam LIKE ? OR sira_no = ?)';
    $like = '%' . $q . '%';
    $parametreler[] = $like;
    $parametreler[] = $like;
    $parametreler[] = $like;
    $parametreler[] = is_numeric($q) ? (int) $q : -1;
}

$sql = 'SELECT * FROM sureler';
if ($sart) {
    $sql .= ' WHERE ' . implode(' AND ', $sart);
}
$sql .= ' ORDER BY sira_no ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($parametreler);
$sureler = $stmt->fetchAll();

require __DIR__ . '/../../dahil/sayfa_basi.php';
?>

<div class="kapsayici" style="padding-top:28px;">
  <div class="bolum-baslik">
    <h1>Tefsirler</h1>
    <div class="aciklama">Taberî ve İbn Kesîr tefsirlerinin Türkçe özeti &middot; sûre sûre, ayet ayet</div>
  </div>

  <form method="get" style="margin-bottom:16px;">
    <div class="arama-kutusu" style="margin:0 0 14px;">
      <input type="text" name="q" value="<?= guvenli($q) ?>" placeholder="Sûre adı, anlamı veya sıra numarası" autocomplete="off">
      <button type="submit">Ara</button>
    </div>
  </form>

  <?php if (!$sureler): ?>
    <div class="bos-durum">"<?= guvenli($q) ?>" ile eşleşen bir sûre bulunamadı.</div>
  <?php else: ?>
    <div class="sure-liste">
      <?php foreach ($sureler as $s): ?>
        <a class="sure-satir" href="<?= url('sayfalar/tefsir/sure_detay.php?id=' . $s['id']) ?>">
          <div class="sure-no"><?= (int) $s['sira_no'] ?></div>
          <div class="bilgi">
            <div class="isim-tr"><?= guvenli($s['isim_turkce']) ?> <span class="detay">— <?= guvenli($s['anlam']) ?></span></div>
            <div class="detay"><?= (int) $s['ayet_sayisi'] ?> ayet &middot; <?= guvenli($s['inis_yeri']) ?></div>
          </div>
          <div class="isim-ar"><?= guvenli($s['isim_arapca']) ?></div>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../../dahil/sayfa_sonu.php'; ?>
