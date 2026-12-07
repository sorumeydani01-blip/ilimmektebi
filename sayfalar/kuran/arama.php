<?php
require_once __DIR__ . '/../../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../../dahil/kuran_arama_yardimci.php';

$aktif_sayfa = 'kuran';
$pdo = veritabani_baglan();

$q = trim((string) ($_GET['q'] ?? ''));
$sayfa_basligi = $q !== '' ? '"' . $q . '" için arama sonuçları' : 'Kur\'an\'da Ara';

$sureSonuclari = [];
$ayetSonuclari = [];
$doğrudanAyet = null;

if ($q !== '') {
    // 1) "54:24", "54/24" veya "kamer 24" / "kamer suresi 24" gibi doğrudan sûre+ayet kalıbı -> direkt git
    $dogrudan = kuran_dogrudan_esleme_bul($pdo, $q);
    if ($dogrudan) {
        if ($dogrudan['ayet']) {
            header('Location: ' . url('sayfalar/kuran/ayet_detay.php?id=' . $dogrudan['ayet']['id'] . '&vurgu=' . urlencode($q)));
            exit;
        }
        // Ayet metni henüz işlenmemişse en azından sûre sayfasına yönlendir
        header('Location: ' . url('sayfalar/kuran/sure_detay.php?id=' . $dogrudan['sure']['id']));
        exit;
    }

    // 2) Sure adı / anlamı / sıra no eşleşmesi ("suresi"/"sûresi" gibi ekler ayıklanarak)
    $sureAramaMetni = kuran_arama_sure_arama_metni($q);
    $like = '%' . $sureAramaMetni . '%';
    $stmt = $pdo->prepare(
        'SELECT * FROM sureler WHERE isim_turkce LIKE ? OR isim_arapca LIKE ? OR anlam LIKE ? OR sira_no = ?
         ORDER BY sira_no ASC LIMIT 20'
    );
    $stmt->execute([$like, $like, $like, is_numeric($q) ? (int) $q : -1]);
    $sureSonuclari = $stmt->fetchAll();

    // 3) Ayet metni / meali içinde arama (FULLTEXT + LIKE/REGEXP)
    [$ayetSart, $ayetParametreler] = kuran_arama_ayet_sart($q);
    try {
        $stmt = $pdo->prepare(
            "SELECT a.*, s.sira_no, s.isim_turkce
             FROM ayetler a JOIN sureler s ON a.sure_id = s.id
             WHERE MATCH(a.meal) AGAINST (? IN NATURAL LANGUAGE MODE)
                OR $ayetSart
             ORDER BY s.sira_no ASC, a.ayet_no ASC LIMIT 40"
        );
        $stmt->execute(array_merge([$q], $ayetParametreler));
        $ayetSonuclari = $stmt->fetchAll();
    } catch (PDOException $e) {
        // FULLTEXT dizini henüz yoksa (ör. MyISAM/eski sürüm) LIKE/REGEXP ile devam et
        $stmt = $pdo->prepare(
            "SELECT a.*, s.sira_no, s.isim_turkce
             FROM ayetler a JOIN sureler s ON a.sure_id = s.id
             WHERE $ayetSart
             ORDER BY s.sira_no ASC, a.ayet_no ASC LIMIT 40"
        );
        $stmt->execute($ayetParametreler);
        $ayetSonuclari = $stmt->fetchAll();
    }
}

require __DIR__ . '/../../dahil/sayfa_basi.php';
?>

<div class="kapsayici" style="padding-top:28px;">
  <div class="bolum-baslik">
    <h1>Kur'an'da Ara</h1>
    <div class="aciklama">Sûre adı, "sûre ayet" kısayolu (kamer 24) veya meal içinde kelime arayın</div>
  </div>

  <form method="get" class="arama-kutusu" style="margin:0 0 10px;max-width:none;" data-canli-arama-form data-api="<?= url('sayfalar/kuran/arama_api.php') ?>">
    <input type="text" name="q" value="<?= guvenli($q) ?>" placeholder="örn. sabır, Cebrail, Fatiha, Yasin, 2:255, kamer 24" autofocus autocomplete="off">
    <button type="submit">Ara</button>
  </form>
  <div class="canli-arama-ozet" data-canli-arama-ozet></div>

  <div data-canli-arama-sonuclari>
  <?php if ($q === ''): ?>
    <div class="bos-durum">Aramak istediğiniz kelimeyi, sûre adını, "sûre:ayet" (2:255) ya da "sûre adı + ayet no" (örn. kamer 24) biçimini yazın. Yazdıkça sonuçlar anında güncellenir.</div>
  <?php else: ?>

    <?php if ($sureSonuclari): ?>
      <div class="bolum-baslik"><h2 style="font-size:1.05rem;">Eşleşen Sûreler</h2></div>
      <div class="sure-liste" style="margin-bottom:24px;">
        <?php foreach ($sureSonuclari as $s): ?>
          <a class="sure-satir" href="<?= url('sayfalar/kuran/sure_detay.php?id=' . $s['id']) ?>">
            <div class="sure-no"><?= (int) $s['sira_no'] ?></div>
            <div class="bilgi">
              <div class="isim-tr"><?= guvenli($s['isim_turkce']) ?></div>
              <div class="detay"><?= guvenli($s['anlam']) ?> &middot; <?= (int) $s['ayet_sayisi'] ?> ayet</div>
            </div>
            <div class="isim-ar"><?= guvenli($s['isim_arapca']) ?></div>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($ayetSonuclari): ?>
      <div class="bolum-baslik"><h2 style="font-size:1.05rem;">Eşleşen Ayetler (<?= count($ayetSonuclari) ?>)</h2></div>
      <?php foreach ($ayetSonuclari as $a): ?>
        <?php [$eslesenMetin, $eslesenAlan] = kuran_arama_eslesen_alan((string) ($a['meal'] ?? ''), $a['transkripsiyon'], $a['arapca_metin'], $q); ?>
        <a href="<?= url('sayfalar/kuran/ayet_detay.php?id=' . $a['id'] . '&vurgu=' . urlencode($q)) ?>" style="display:block;">
          <div class="ayet-karti">
            <div class="ayet-ust">
              <span class="ayet-no-etiket"><?= (int) $a['sira_no'] ?>:<?= (int) $a['ayet_no'] ?></span>
              <span class="detay" style="font-size:.78rem;color:var(--renk-metin-soluk);">
                <?= guvenli($a['isim_turkce']) ?> Sûresi
                <?= $eslesenAlan === 'okunus' ? ' &middot; okunuşta geçiyor' : ($eslesenAlan === 'arapca' ? ' &middot; Arapça metinde geçiyor' : '') ?>
              </span>
            </div>
            <div class="ayet-arapca"><?= guvenli($a['arapca_metin']) ?></div>
            <div class="ayet-meal"><?= kuran_arama_kisa_alinti($eslesenMetin, $q, 60) ?></div>
          </div>
        </a>
      <?php endforeach; ?>
    <?php endif; ?>

    <?php if (!$sureSonuclari && !$ayetSonuclari): ?>
      <div class="bos-durum">
        "<?= guvenli($q) ?>" için sonuç bulunamadı. Not: bu sürümde yalnızca içeriği işlenmiş sûrelerin
        ayet metinleri veritabanında mevcuttur; diğer sûrelerde yalnızca isim/anlam araması yapılabilir.
      </div>
    <?php endif; ?>

  <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/../../dahil/sayfa_sonu.php'; ?>
