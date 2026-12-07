<?php
require_once __DIR__ . '/../../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../../dahil/bilesenler/tefsir_sayfa_render.php';

$aktif_sayfa = 'tefsir';
$pdo = veritabani_baglan();

// Artik sayfalama yok: sureye girince TUM ayetlerin tefsiri tek seferde
// gosterilir (Kur'an sure sayfasiyla ayni mantik, kullanicinin tercihi) —
// "ayete git" ile ilgili ayete kaydirma yapilir, sayfa cevirme yok.

$sureId = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM sureler WHERE id = ?');
$stmt->execute([$sureId]);
$sure = $stmt->fetch();

if (!$sure) {
    http_response_code(404);
    $sayfa_basligi = 'Sûre Bulunamadı';
    require __DIR__ . '/../../dahil/sayfa_basi.php';
    echo '<div class="kapsayici"><div class="bos-durum">Aradığınız sûre bulunamadı. '
       . '<a href="' . url('sayfalar/tefsir/index.php') . '">Tefsirler listesine dönün.</a></div></div>';
    require __DIR__ . '/../../dahil/sayfa_sonu.php';
    exit;
}

$sayfa_basligi = $sure['isim_turkce'] . ' Sûresi Tefsiri';
$sayfa_aciklama = $sure['isim_turkce'] . ' Sûresi (' . $sure['anlam'] . ') ayet ayet Taberî ve İbn Kesîr tefsiriyle.';

$tefsirSayfaBoyutu = max(1, (int) $sure['ayet_sayisi']);
$ilkSayfa = tefsir_sayfa_html($pdo, $sure, 1, $tefsirSayfaBoyutu);

// "Ayete git" secimi icin hafif ayet_no listesi.
$ayetNoListesiStmt = $pdo->prepare('SELECT ayet_no FROM ayetler WHERE sure_id = ? ORDER BY ayet_no ASC');
$ayetNoListesiStmt->execute([$sureId]);
$ayetNoListesi = $ayetNoListesiStmt->fetchAll(PDO::FETCH_COLUMN);

// Onceki / sonraki sure (sira_no'ya gore, tefsir bolumu icinde gezinme)
$oncekiStmt = $pdo->prepare('SELECT id, isim_turkce FROM sureler WHERE sira_no = ?');
$oncekiStmt->execute([(int) $sure['sira_no'] - 1]);
$oncekiSure = $oncekiStmt->fetch();
$sonrakiStmt = $pdo->prepare('SELECT id, isim_turkce FROM sureler WHERE sira_no = ?');
$sonrakiStmt->execute([(int) $sure['sira_no'] + 1]);
$sonrakiSure = $sonrakiStmt->fetch();

require __DIR__ . '/../../dahil/sayfa_basi.php';
?>

<div class="kapsayici" style="padding-top:28px;max-width:860px;">
  <div class="bolum-baslik">
    <div class="rozet" style="display:inline-block;margin-bottom:8px;">Tefsir</div>
    <h1 style="margin:0;"><?= guvenli($sure['isim_turkce']) ?> Sûresi</h1>
  </div>

  <?php if ($ayetNoListesi): ?>
    <div class="filtre-cubugu ayet-git-cubugu" style="margin-bottom:8px;justify-content:space-between;">
      <span class="rozet">Sûrenin tamamının tefsiri aşağıda listelidir.</span>
      <label class="ayet-hizli-git">
        Ayete git:
        <select data-kitap-ayete-git>
          <option value="">— seçin —</option>
          <?php foreach ($ayetNoListesi as $no): ?>
            <option value="<?= (int) $no ?>"><?= (int) $no ?>. Ayet</option>
          <?php endforeach; ?>
        </select>
      </label>
    </div>
  <?php endif; ?>

  <div class="kitap-okuyucu"
       data-api="<?= url('sayfalar/tefsir/sayfa_api.php?sure_id=' . $sureId) ?>"
       data-sayfa="1"
       data-toplam-sayfa="<?= $ilkSayfa['toplam_sayfa'] ?>">
    <div data-kitap-icerik><?= $ilkSayfa['html'] ?></div>
  </div>
  <script>
    (function () {
      var secim = document.querySelector('[data-kitap-ayete-git]');
      if (!secim) { return; }
      secim.addEventListener('change', function () {
        var no = parseInt(this.value, 10);
        var hedef = no ? document.getElementById('ayet-' + no) : null;
        if (hedef) {
          hedef.scrollIntoView({ behavior: 'smooth', block: 'center' });
          hedef.classList.add('ayet-git-vurgu');
          setTimeout(function () { hedef.classList.remove('ayet-git-vurgu'); }, 1600);
          try { history.replaceState(null, '', '#ayet-' + no); } catch (e) {}
        }
        this.value = '';
      });
    })();
  </script>

  <div class="ks-gezinme-benzeri" style="display:flex;justify-content:space-between;margin-top:20px;">
    <?php if ($oncekiSure): ?>
      <a href="<?= url('sayfalar/tefsir/sure_detay.php?id=' . $oncekiSure['id']) ?>">&larr; <?= guvenli($oncekiSure['isim_turkce']) ?> Sûresi</a>
    <?php else: ?>
      <span></span>
    <?php endif; ?>
    <?php if ($sonrakiSure): ?>
      <a href="<?= url('sayfalar/tefsir/sure_detay.php?id=' . $sonrakiSure['id']) ?>"><?= guvenli($sonrakiSure['isim_turkce']) ?> Sûresi &rarr;</a>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/../../dahil/sayfa_sonu.php'; ?>
