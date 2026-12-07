<?php
require_once __DIR__ . '/../../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../../dahil/bilesenler/kuran_sayfa_render.php';

$aktif_sayfa = 'kuran';
$pdo = veritabani_baglan();

// Artik sayfalama yok: sureye girince TUM ayetler tek seferde gosterilir
// (tek tek ayet gezinme sadece ayet_detay.php'nin kendi onceki/sonraki
// ayet navigasyonunda kalir). Sayfa boyutu asagida, surenin kendi ayet
// sayisina esitlenerek daima 'tek sayfa'ya zorlanir (bkz. $kuranSayfaBoyutu).

$sureId = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM sureler WHERE id = ?');
$stmt->execute([$sureId]);
$sure = $stmt->fetch();

if (!$sure) {
    http_response_code(404);
    $sayfa_basligi = 'Sûre Bulunamadı';
    require __DIR__ . '/../../dahil/sayfa_basi.php';
    echo '<div class="kapsayici"><div class="bos-durum">Aradığınız sûre bulunamadı. '
       . '<a href="' . url('sayfalar/kuran/sureler.php') . '">Sûre listesine dönün.</a></div></div>';
    require __DIR__ . '/../../dahil/sayfa_sonu.php';
    exit;
}

$sayfa_basligi = $sure['isim_turkce'] . ' Sûresi';
$sayfa_aciklama = $sure['isim_turkce'] . ' Sûresi (' . $sure['anlam'] . ') - ' . $sure['ayet_sayisi'] . ' ayet, ' . $sure['inis_yeri'];

// Islenmis ayet sayisi (bazi sureler "kismi" durumda, sadece ilk N ayeti islenmis olabilir).
$sayiStmt = $pdo->prepare('SELECT COUNT(*) FROM ayetler WHERE sure_id = ?');
$sayiStmt->execute([$sureId]);
$islenmisAyetSayisi = (int) $sayiStmt->fetchColumn();

$kuranSayfaBoyutu = max(1, (int) $sure['ayet_sayisi']);
$ilkSayfa = $islenmisAyetSayisi > 0 ? kuran_sayfa_html($pdo, $sure, 1, $kuranSayfaBoyutu) : null;

// Ayete git listesi icin hafif (id, ayet_no) listesi.
$ayetNoListesi = [];
if ($islenmisAyetSayisi > 0) {
    $hafifStmt = $pdo->prepare('SELECT ayet_no FROM ayetler WHERE sure_id = ? ORDER BY ayet_no ASC');
    $hafifStmt->execute([$sureId]);
    $ayetNoListesi = $hafifStmt->fetchAll(PDO::FETCH_COLUMN);
}

// Önceki / sonraki sure (navigasyon)
$oncekiStmt = $pdo->prepare('SELECT id, isim_turkce FROM sureler WHERE sira_no = ?');
$oncekiStmt->execute([$sure['sira_no'] - 1]);
$onceki = $oncekiStmt->fetch();
$sonrakiStmt = $pdo->prepare('SELECT id, isim_turkce FROM sureler WHERE sira_no = ?');
$sonrakiStmt->execute([$sure['sira_no'] + 1]);
$sonraki = $sonrakiStmt->fetch();

require __DIR__ . '/../../dahil/sayfa_basi.php';
?>

<div class="kapsayici" style="padding-top:28px;">
  <a class="geri-linki" href="<?= url('sayfalar/kuran/sureler.php') ?>">&larr; Sûre listesine dön</a>

  <div class="kart" style="text-align:center;padding:30px 20px;">
    <div style="font-size:.8rem;color:var(--renk-metin-soluk);letter-spacing:1px;">SÛRE <?= (int) $sure['sira_no'] ?></div>
    <div class="isim-ar" style="font-size:2rem;margin:6px 0;"><?= guvenli($sure['isim_arapca']) ?></div>
    <h1 style="margin:4px 0;font-size:1.4rem;color:var(--renk-vurgu-koyu);"><?= guvenli($sure['isim_turkce']) ?> Sûresi</h1>
    <div style="color:var(--renk-metin-soluk);font-size:.92rem;">
      "<?= guvenli($sure['anlam']) ?>" &middot; <?= (int) $sure['ayet_sayisi'] ?> ayet &middot; <?= guvenli($sure['inis_yeri']) ?>
    </div>
    <?php if (!empty($sure['hakkinda'])): ?>
      <p style="margin-top:14px;font-size:.92rem;max-width:640px;margin-left:auto;margin-right:auto;"><?= guvenli($sure['hakkinda']) ?></p>
    <?php endif; ?>
  </div>

  <?php if (!$ilkSayfa): ?>
    <div class="uyari-kutusu">
      Bu sûrenin ayet metinleri henüz veritabanına işlenmemiştir ("<?= guvenli($sure['icerik_durumu']) ?>").
      Şu an tam olarak işlenmiş sûreler: Fâtiha, İnşirâh, Tîn, Asr, Hümeze, Fîl, Kureyş, Mâûn, Kadr,
      Kevser, Zilzâl, Âdiyât, Kâria, Tekâsür, Kâfirûn, Nasr, Tebbet (Mesed), İhlâs, Felak ve Nâs
      (toplam 20 sûre). Diğer sûreler için
      <code>veritabani/icerik.sql</code> dosyasına aynı formatta veri ekleyerek genişletebilirsiniz
      (bkz. proje köküdeki KURULUM.md).
    </div>
  <?php else: ?>
    <?php if ($sure['icerik_durumu'] === 'kismi'): ?>
      <div class="uyari-kutusu">
        Bu sûrenin tamamı (<?= (int) $sure['ayet_sayisi'] ?> ayet) henüz işlenmedi; şu an yalnızca ilk
        <?= $islenmisAyetSayisi ?> ayeti kelime kelime meal ve tefsiriyle birlikte hazır durumda. Kalan
        ayetler zaman içinde eklenecektir.
      </div>
    <?php endif; ?>

    <div class="filtre-cubugu ayet-git-cubugu" style="margin-bottom:8px;justify-content:space-between;">
      <span class="rozet">Sûrenin tamamı aşağıda listelidir — bir âyete tıklayınca kelime meali ve tefsiriyle birlikte tek tek açılır.</span>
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

    <div class="kitap-okuyucu"
         data-api="<?= url('sayfalar/kuran/sayfa_api.php?sure_id=' . $sureId) ?>"
         data-sayfa="1"
         data-toplam-sayfa="<?= $ilkSayfa['toplam_sayfa'] ?>">
      <div data-kitap-icerik><?= $ilkSayfa['html'] ?></div>
    </div>
    <script>
      (function () {
        var secim = document.querySelector('[data-kitap-ayete-git]');
        var okuyucu = document.querySelector('.kitap-okuyucu');
        if (!secim || !okuyucu) { return; }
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
  <?php endif; ?>

  <div style="display:flex;justify-content:space-between;margin:26px 0;gap:10px;flex-wrap:wrap;">
    <div>
      <?php if ($onceki): ?>
        <a class="geri-linki" href="<?= url('sayfalar/kuran/sure_detay.php?id=' . $onceki['id']) ?>">&larr; <?= guvenli($onceki['isim_turkce']) ?></a>
      <?php endif; ?>
    </div>
    <div>
      <?php if ($sonraki): ?>
        <a class="geri-linki" href="<?= url('sayfalar/kuran/sure_detay.php?id=' . $sonraki['id']) ?>"><?= guvenli($sonraki['isim_turkce']) ?> &rarr;</a>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../../dahil/sayfa_sonu.php'; ?>
