<?php
require_once __DIR__ . '/../../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../../dahil/kuran_arama_yardimci.php';

$aktif_sayfa = 'kuran';
$sayfa_basligi = "Sûre Listesi";
$sayfa_aciklama = "Kur'an-ı Kerim'in 114 sûresinin tam listesi; isim, anlam, ayet sayısı ve iniş yeri bilgileriyle.";

$pdo = veritabani_baglan();

$filtre = $_GET['filtre'] ?? 'hepsi'; // hepsi | mekke | medine
$q = trim((string) ($_GET['q'] ?? ''));

$sart = [];
$parametreler = [];
if ($filtre === 'mekke' || $filtre === 'medine') {
    $sart[] = 'inis_yeri = ?';
    $parametreler[] = $filtre === 'mekke' ? 'Mekke' : 'Medine';
}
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

// Sûre adında eşleşme bulunamasa da (ya da bulunsa da) kullanıcı çoğu zaman
// "bu kelime hangi ayette/sûrede geçiyor"yu soruyor — bu yüzden aynı arama
// kutusuyla ayet İÇERİĞİNDE (meal/Arapça/okunuş) de arama yapıyoruz ve
// sonucu ayrı bir "Eşleşen Ayetler" bölümünde, nerede geçtiğini gösteren
// kısa alıntıyla birlikte listeliyoruz (bkz. arama.php/arama_api.php'deki
// aynı mantık, dahil/kuran_arama_yardimci.php üzerinden paylaşılıyor).
$ayetSonuclari = [];
$ayetToplamGecis = 0;
if ($q !== '' && mb_strlen($q, 'UTF-8') >= 2) {
    [$ayetSart, $ayetParametreler] = kuran_arama_ayet_sart($q);
    $ayetStmt = $pdo->prepare(
        "SELECT a.id, a.ayet_no, a.arapca_metin, a.transkripsiyon, a.meal, s.sira_no, s.isim_turkce
         FROM ayetler a JOIN sureler s ON a.sure_id = s.id
         WHERE $ayetSart
         ORDER BY s.sira_no ASC, a.ayet_no ASC LIMIT 60"
    );
    $ayetStmt->execute($ayetParametreler);
    $ayetSatirlari = $ayetStmt->fetchAll();
    foreach ($ayetSatirlari as $r) {
        $adet = kuran_arama_gecis_sayisi($r['meal'], $q)
            + kuran_arama_gecis_sayisi($r['transkripsiyon'], $q)
            + kuran_arama_gecis_sayisi($r['arapca_metin'], $q);
        if ($adet < 1) {
            $adet = 1; // LIKE eşleşti ama sayaç 0 çıkarsa (örn. sadece Arapça harflerde) en az 1 göster
        }
        $ayetToplamGecis += $adet;
        [$eslesenMetin, $eslesenAlan] = kuran_arama_eslesen_alan(
            (string) ($r['meal'] ?? ''),
            $r['transkripsiyon'],
            $r['arapca_metin'],
            $q
        );
        $ayetSonuclari[] = [
            'id' => (int) $r['id'],
            'sira_no' => (int) $r['sira_no'],
            'ayet_no' => (int) $r['ayet_no'],
            'isim_turkce' => $r['isim_turkce'],
            'ozet' => kuran_arama_kisa_alinti($eslesenMetin, $q, 55),
            'alan' => $eslesenAlan, // 'meal' | 'okunus' | 'arapca' — nerede eşleştiğini kullanıcıya göstermek için
            'adet' => $adet,
        ];
    }
}

$govde_arkaplan = url('kaynaklar/gorsel/kuran-arkaplan.jpg');
require __DIR__ . '/../../dahil/sayfa_basi.php';
?>

<div class="kapsayici" style="padding-top:28px;">
  <div class="bolum-baslik">
    <h1>Sûre Listesi</h1>
    <div class="aciklama">114 sûre &middot; sıra numarasına göre</div>
  </div>

  <form method="get" style="margin-bottom:16px;" data-canli-arama-form data-api="<?= url('sayfalar/kuran/arama_api.php') ?>" data-bos-orijinali-geri-yukle="1">
    <div class="arama-kutusu" style="margin:0 0 14px;">
      <input type="text" name="q" value="<?= guvenli($q) ?>" placeholder="Sûre adı, anlamı, sıra numarası veya ayet içinde geçen bir kelime (örn. Yasin, 36, yemin)" autocomplete="off">
      <button type="submit">Ara</button>
    </div>
    <div class="filtre-cubugu">
      <a href="?filtre=hepsi<?= $q !== '' ? '&q=' . urlencode($q) : '' ?>" class="<?= $filtre === 'hepsi' ? 'aktif' : '' ?>">Tümü</a>
      <a href="?filtre=mekke<?= $q !== '' ? '&q=' . urlencode($q) : '' ?>" class="<?= $filtre === 'mekke' ? 'aktif' : '' ?>">Mekkî</a>
      <a href="?filtre=medine<?= $q !== '' ? '&q=' . urlencode($q) : '' ?>" class="<?= $filtre === 'medine' ? 'aktif' : '' ?>">Medenî</a>
    </div>
  </form>
  <div class="canli-arama-ozet" data-canli-arama-ozet></div>

  <?php if ($q !== ''): ?>
    <div style="margin:-6px 0 18px;font-size:.82rem;color:var(--renk-metin-soluk);">
      Daha esnek arama (örn. "36:5" veya "yasin 5" gibi doğrudan ayete gitme) için
      <a href="<?= url('sayfalar/kuran/arama.php?q=' . urlencode($q)) ?>">Kur'an'da Ara sayfasını</a> da deneyebilirsiniz.
    </div>
  <?php endif; ?>

  <div data-canli-arama-sonuclari>
  <?php if (!$sureler && !$ayetSonuclari): ?>
    <div class="bos-durum">
      <?php if ($q !== ''): ?>
        "<?= guvenli($q) ?>" ile eşleşen bir sûre adı ya da ayet içeriği bulunamadı.
      <?php else: ?>
        Aramanızla eşleşen bir sûre bulunamadı.
      <?php endif; ?>
    </div>
  <?php else: ?>

    <?php if ($sureler): ?>
      <?php if ($q !== ''): ?>
        <div class="bolum-baslik"><h2 style="font-size:1.05rem;">Eşleşen Sûreler</h2></div>
      <?php endif; ?>
      <div class="sure-liste" style="<?= ($q !== '' && $ayetSonuclari) ? 'margin-bottom:28px;' : '' ?>">
        <?php foreach ($sureler as $s): ?>
          <a class="sure-satir" href="<?= url('sayfalar/kuran/sure_detay.php?id=' . $s['id']) ?>">
            <div class="sure-no"><?= (int) $s['sira_no'] ?></div>
            <div class="bilgi">
              <div class="isim-tr"><?= guvenli($s['isim_turkce']) ?> <span class="detay">— <?= guvenli($s['anlam']) ?></span></div>
              <div class="detay">
                <?= (int) $s['ayet_sayisi'] ?> ayet &middot; <?= guvenli($s['inis_yeri']) ?>
                <?= $s['icerik_durumu'] === 'tam' ? ' &middot; <span class="rozet" style="background:var(--renk-vurgu-acik);color:var(--renk-vurgu-koyu);">Detaylı işlendi</span>' : '' ?>
              </div>
            </div>
            <div class="isim-ar"><?= guvenli($s['isim_arapca']) ?></div>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($q !== '' && $ayetSonuclari): ?>
      <div class="bolum-baslik">
        <h2 style="font-size:1.05rem;">Eşleşen Ayetler (<?= count($ayetSonuclari) ?>)</h2>
        <div class="aciklama">
          &ldquo;<?= guvenli($q) ?>&rdquo; kelimesi <?= count($ayetSonuclari) ?> ayette, toplam <?= $ayetToplamGecis ?> defa geçiyor
          <?= count($ayetSonuclari) >= 60 ? ' (ilk 60 ayet gösteriliyor)' : '' ?>.
        </div>
      </div>
      <?php foreach ($ayetSonuclari as $a): ?>
        <a href="<?= url('sayfalar/kuran/ayet_detay.php?id=' . $a['id'] . '&vurgu=' . urlencode($q)) ?>" style="display:block;">
          <div class="ayet-karti">
            <div class="ayet-ust">
              <span class="ayet-no-etiket"><?= (int) $a['sira_no'] ?>:<?= (int) $a['ayet_no'] ?></span>
              <span class="detay" style="font-size:.78rem;color:var(--renk-metin-soluk);">
                <?= guvenli($a['isim_turkce']) ?> Sûresi &middot; <?= $a['adet'] ?> defa geçiyor
                <?= $a['alan'] === 'okunus' ? ' &middot; okunuşta geçiyor' : ($a['alan'] === 'arapca' ? ' &middot; Arapça metinde geçiyor' : '') ?>
              </span>
            </div>
            <div class="ayet-meal"><?= $a['ozet'] ?></div>
          </div>
        </a>
      <?php endforeach; ?>
    <?php endif; ?>

  <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/../../dahil/sayfa_sonu.php'; ?>
