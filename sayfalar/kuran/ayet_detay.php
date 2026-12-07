<?php
require_once __DIR__ . '/../../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../../dahil/bilesenler/kelime_meal.php';
require_once __DIR__ . '/../../dahil/kuran_benzer_ayetler.php';
require_once __DIR__ . '/../../dahil/yetki_kontrol.php';

$aktif_sayfa = 'kuran';
$pdo = veritabani_baglan();

$ayetId = (int) ($_GET['id'] ?? 0);
$sureSiraNo = (int) ($_GET['sure'] ?? 0);
$ayetNoParam = (int) ($_GET['ayet'] ?? 0);
$vurguTerimi = trim((string) ($_GET['vurgu'] ?? ''));

if ($sureSiraNo > 0 && $ayetNoParam > 0) {
    // Sade/okunabilir link deseni: /kuran/{sure_no}/{ayet_no} -> buraya
    // ?sure=N&ayet=M olarak gelir (bkz. kok dizindeki .htaccess). Ayetin
    // kaynagi (sure sira no + ayet no) uzerinden coziliyor, boylece link
    // ayetin GERCEK kaynagini yansitiyor (DB'nin ic id'si yerine).
    $stmt = $pdo->prepare(
        'SELECT a.*, s.id AS sure_id, s.sira_no, s.isim_turkce, s.isim_arapca, s.ayet_sayisi
         FROM ayetler a JOIN sureler s ON a.sure_id = s.id
         WHERE s.sira_no = ? AND a.ayet_no = ?'
    );
    $stmt->execute([$sureSiraNo, $ayetNoParam]);
} else {
    $stmt = $pdo->prepare(
        'SELECT a.*, s.id AS sure_id, s.sira_no, s.isim_turkce, s.isim_arapca, s.ayet_sayisi
         FROM ayetler a JOIN sureler s ON a.sure_id = s.id
         WHERE a.id = ?'
    );
    $stmt->execute([$ayetId]);
}
$ayet = $stmt->fetch();

if (!$ayet) {
    http_response_code(404);
    $sayfa_basligi = 'Ayet Bulunamadı';
    require __DIR__ . '/../../dahil/sayfa_basi.php';
    echo '<div class="kapsayici"><div class="bos-durum">Aradığınız ayet bulunamadı.</div></div>';
    require __DIR__ . '/../../dahil/sayfa_sonu.php';
    exit;
}

$sayfa_basligi = $ayet['isim_turkce'] . ' Sûresi ' . $ayet['ayet_no'] . '. Ayet';
$sayfa_aciklama = mb_substr($ayet['meal'], 0, 150);

// Meal birden fazla ayete yayılan TEK bir cümleyse (Diyanet meali kaynağında
// bazı ayet grupları ortak tek cümleyle çevrilir ve bu ortak metin grubun
// HER ayetinde aynen tekrar eder) bunu kullanıcıya küçük bir rozetle
// açıklığa kavuşturuyoruz — aksi halde "neden aynı uzun metin tekrar
// ediyor, hata mı var" izlenimi veriyor (bkz. kullanıcı geri bildirimi).
$mealGrupBaslangic = $mealGrupBitis = (int) $ayet['ayet_no'];
if (!empty($ayet['meal'])) {
    $grupStmt = $pdo->prepare('SELECT ayet_no FROM ayetler WHERE sure_id = ? AND meal = ? ORDER BY ayet_no ASC');
    $grupStmt->execute([$ayet['sure_id'], $ayet['meal']]);
    $ayniMealAyetleri = array_map('intval', $grupStmt->fetchAll(PDO::FETCH_COLUMN));
    if (count($ayniMealAyetleri) > 1) {
        $ayniMealKume = array_flip($ayniMealAyetleri);
        $mevcutNo = (int) $ayet['ayet_no'];
        $mealGrupBaslangic = $mealGrupBitis = $mevcutNo;
        while (isset($ayniMealKume[$mealGrupBaslangic - 1])) { $mealGrupBaslangic--; }
        while (isset($ayniMealKume[$mealGrupBitis + 1])) { $mealGrupBitis++; }
    }
}

// Kelime kelime veri
$kelimeStmt = $pdo->prepare('SELECT * FROM ayet_kelimeleri WHERE ayet_id = ? ORDER BY sira_no ASC');
$kelimeStmt->execute([$ayetId]);
$kelimelerHam = $kelimeStmt->fetchAll();

$vurguluAnahtarlar = ['اللَّه', 'الرَّحْمَٰن', 'الرَّحِيم', 'رَبِّ', 'رَبّ'];
$kelimeMealVeri = ['okunus' => null, 'meal' => null, 'kelimeler' => []];
foreach ($kelimelerHam as $k) {
    $vurgu = false;
    foreach ($vurguluAnahtarlar as $anahtar) {
        if (mb_strpos($k['arapca'], $anahtar) !== false) { $vurgu = true; break; }
    }
    $kelimeMealVeri['kelimeler'][] = [
        'arapca' => $k['arapca'],
        'okunus' => $k['okunus'] ?? null,
        'anlam'  => $k['turkce_anlam'],
        'vurgu'  => $vurgu,
    ];
}
$kelimeMealVeri['okunus'] = $ayet['transkripsiyon'];
$kelimeMealVeri['meal'] = $ayet['meal'];
$kelimeMealVeri['meal_grup_baslangic'] = $mealGrupBaslangic;
$kelimeMealVeri['meal_grup_bitis'] = $mealGrupBitis;

// Tefsirler (sekmeli) — kaynak (dayandığı eser) bilgisiyle birlikte
$tefsirStmt = $pdo->prepare(
    'SELECT t.isim, t.kisa_kod, t.kaynak, at.aciklama
     FROM ayet_tefsirleri at JOIN tefsirler t ON at.tefsir_id = t.id
     WHERE at.ayet_id = ? ORDER BY t.id ASC'
);
$tefsirStmt->execute([$ayetId]);
$tefsirler = $tefsirStmt->fetchAll();

// Önceki / sonraki ayet — aynı sûre içinde bulunamazsa, veritabanında ayet
// metni bulunan bir önceki/sonraki sûreye atlayarak kesintisiz gezinme sağlar.
$oncekiSureAdi = null;
$sonrakiSureAdi = null;

$oncekiStmt = $pdo->prepare('SELECT id FROM ayetler WHERE sure_id = ? AND ayet_no = ?');
$oncekiStmt->execute([$ayet['sure_id'], $ayet['ayet_no'] - 1]);
$onceki = $oncekiStmt->fetchColumn();
if (!$onceki) {
    $oncekiSureStmt = $pdo->prepare(
        'SELECT a.id, s.isim_turkce
         FROM ayetler a JOIN sureler s ON a.sure_id = s.id
         WHERE s.sira_no = (SELECT sira_no FROM sureler WHERE id = ?) - 1
         ORDER BY a.ayet_no DESC LIMIT 1'
    );
    $oncekiSureStmt->execute([$ayet['sure_id']]);
    $oncekiSureSonuc = $oncekiSureStmt->fetch();
    if ($oncekiSureSonuc) {
        $onceki = $oncekiSureSonuc['id'];
        $oncekiSureAdi = $oncekiSureSonuc['isim_turkce'];
    }
}

$sonrakiStmt = $pdo->prepare('SELECT id FROM ayetler WHERE sure_id = ? AND ayet_no = ?');
$sonrakiStmt->execute([$ayet['sure_id'], $ayet['ayet_no'] + 1]);
$sonraki = $sonrakiStmt->fetchColumn();
if (!$sonraki) {
    $sonrakiSureStmt = $pdo->prepare(
        'SELECT a.id, s.isim_turkce
         FROM ayetler a JOIN sureler s ON a.sure_id = s.id
         WHERE s.sira_no = (SELECT sira_no FROM sureler WHERE id = ?) + 1 AND a.ayet_no = 1
         LIMIT 1'
    );
    $sonrakiSureStmt->execute([$ayet['sure_id']]);
    $sonrakiSureSonuc = $sonrakiSureStmt->fetch();
    if ($sonrakiSureSonuc) {
        $sonraki = $sonrakiSureSonuc['id'];
        $sonrakiSureAdi = $sonrakiSureSonuc['isim_turkce'];
    }
}

// Sûre içindeki (veritabanında mevcut) tüm ayetler — hızlı "ayete git" seçmelisi için
$tumAyetlerStmt = $pdo->prepare('SELECT id, ayet_no FROM ayetler WHERE sure_id = ? ORDER BY ayet_no ASC');
$tumAyetlerStmt->execute([$ayet['sure_id']]);
$sureAyetleri = $tumAyetlerStmt->fetchAll();

require __DIR__ . '/../../dahil/sayfa_basi.php';
?>

<div class="kapsayici ayet-detay-kapsayici" style="padding-top:28px;">
  <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
    <a class="geri-linki" href="<?= url('sayfalar/kuran/sure_detay.php?id=' . $ayet['sure_id']) ?>">
      &larr; <?= guvenli($ayet['isim_turkce']) ?> Sûresi'ne dön
    </a>
    <label class="ayet-hizli-git">
      Ayete git:
      <select onchange="if(this.value) window.location.href=this.value;">
        <?php foreach ($sureAyetleri as $sa): ?>
          <option value="<?= url('sayfalar/kuran/ayet_detay.php?id=' . $sa['id']) ?>"<?= (int) $sa['id'] === $ayetId ? ' selected' : '' ?>><?= (int) $sa['ayet_no'] ?>. Ayet</option>
        <?php endforeach; ?>
      </select>
    </label>
  </div>

  <!-- MASAÜSTÜ (861px+): sağ altta sabit duran, her zaman açık/kaydırmalı "ayete git" paneli.
       Mobilde bu tamamen gizli kalır — mobil görünüm üstteki hızlı seçmeliyle DEĞİŞMEDEN kalır. -->
  <nav class="ayet-git-panel" aria-label="Ayete git">
    <div class="ayet-git-panel-baslik">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"></line><line x1="8" y1="12" x2="21" y2="12"></line><line x1="8" y1="18" x2="21" y2="18"></line><line x1="3" y1="6" x2="3.01" y2="6"></line><line x1="3" y1="12" x2="3.01" y2="12"></line><line x1="3" y1="18" x2="3.01" y2="18"></line></svg>
      <span>Ayete git</span>
    </div>
    <div class="ayet-git-panel-liste">
      <?php foreach ($sureAyetleri as $sa): ?>
        <a href="<?= url('sayfalar/kuran/ayet_detay.php?id=' . $sa['id']) ?>" class="ayet-git-item<?= (int) $sa['id'] === $ayetId ? ' aktif' : '' ?>"><?= (int) $sa['ayet_no'] ?></a>
      <?php endforeach; ?>
    </div>
  </nav>
  <script>
    (function () {
      var aktif = document.querySelector('.ayet-git-item.aktif');
      if (aktif) { aktif.scrollIntoView({ block: 'center' }); }
    })();
  </script>

  <div class="bolum-baslik" style="margin-top:6px;display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;">
    <div>
      <h1><?= guvenli($ayet['isim_turkce']) ?> Sûresi — <?= (int) $ayet['sira_no'] ?>:<?= (int) $ayet['ayet_no'] ?></h1>
      <div class="aciklama"><?= (int) $ayet['ayet_sayisi'] ?> ayetlik sûrenin <?= (int) $ayet['ayet_no'] ?>. ayeti</div>
    </div>
    <?php if (isset($_SESSION['kullanici_id'])): ?>
      <?php
        $__kayitli_mi_stmt = $pdo->prepare('SELECT 1 FROM kaydedilenler WHERE kullanici_id = ? AND icerik_tipi = "ayet" AND icerik_id = ? LIMIT 1');
        $__kayitli_mi_stmt->execute([(int) $_SESSION['kullanici_id'], (int) $ayet['id']]);
        $__kayitli_mi = (bool) $__kayitli_mi_stmt->fetchColumn();
      ?>
      <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
        <form method="post" action="<?= url('islemler/kaydet_islem.php') ?>">
          <input type="hidden" name="icerik_tipi" value="ayet">
          <input type="hidden" name="icerik_id" value="<?= (int) $ayet['id'] ?>">
          <input type="hidden" name="donus" value="<?= guvenli($_SERVER['REQUEST_URI']) ?>">
          <button type="submit" style="padding:8px 14px;border-radius:999px;font-size:.82rem;font-weight:700;cursor:pointer;white-space:nowrap;<?= $__kayitli_mi ? 'background:var(--renk-vurgu);color:#fff;border:none;' : 'background:var(--renk-yuzey-alt);color:var(--renk-metin);border:1px solid var(--renk-kenar);' ?>">
            <?= $__kayitli_mi ? '✅ Kaydedildi' : '🔖 Kaydet' ?>
          </button>
        </form>
        <button type="button" data-sikayet-ac="sikayet-form-ayet" style="padding:8px 14px;border-radius:999px;font-size:.82rem;font-weight:700;cursor:pointer;white-space:nowrap;background:var(--renk-yuzey-alt);color:var(--renk-metin-soluk);border:1px solid var(--renk-kenar);">
          🚩 Şikayet Et
        </button>
        <button type="button" data-paylas data-link="<?= guvenli(site_url('sayfalar/kuran/ayet_detay.php?id=' . (int) $ayet['id'])) ?>" data-baslik="<?= guvenli($ayet['isim_turkce'] . ' Sûresi ' . (int) $ayet['sira_no'] . ':' . (int) $ayet['ayet_no']) ?>" data-metin="<?= guvenli(mb_substr((string) $ayet['meal'], 0, 200)) ?>" style="padding:8px 14px;border-radius:999px;font-size:.82rem;font-weight:700;cursor:pointer;white-space:nowrap;background:var(--renk-yuzey-alt);color:var(--renk-metin-soluk);border:1px solid var(--renk-kenar);">
          🔗 Paylaş
        </button>
        <?php if (kullanici_admin_mi($pdo, (int) $_SESSION['kullanici_id']) || moderator_yetkisi_var_mi($pdo, (int) $_SESSION['kullanici_id'], 'ayet_duzenleme')): ?>
          <a href="<?= url('yonetim/ayet_duzenle.php?id=' . (int) $ayet['id']) ?>" style="padding:8px 14px;border-radius:999px;font-size:.82rem;font-weight:700;cursor:pointer;white-space:nowrap;background:var(--renk-vurgu-acik);color:var(--renk-vurgu-koyu);border:1px solid transparent;text-decoration:none;">
            ✏️ Düzenle
          </a>
        <?php endif; ?>
      </div>
      <div id="sikayet-form-ayet" style="display:none;width:100%;margin-top:10px;">
        <form method="post" action="<?= url('islemler/sikayet_gonder.php') ?>" style="display:flex;gap:8px;flex-wrap:wrap;">
          <input type="hidden" name="icerik_tipi" value="ayet">
          <input type="hidden" name="icerik_id" value="<?= (int) $ayet['id'] ?>">
          <input type="hidden" name="donus" value="<?= guvenli($_SERVER['REQUEST_URI']) ?>">
          <?= sikayet_sebep_alanlari_html('ayet') ?>
          <button type="submit" style="padding:9px 16px;border:none;border-radius:9px;background:var(--renk-mevzu);color:#fff;font-weight:700;font-size:.84rem;cursor:pointer;">Gönder</button>
        </form>
      </div>
      <?php if (isset($_GET['sikayet'])): ?>
        <div style="width:100%;margin-top:8px;font-size:.82rem;font-weight:600;<?= $_GET['sikayet'] === 'alindi' ? 'color:var(--renk-sahih);' : 'color:var(--renk-mevzu);' ?>">
          <?php
            $__sikayet_mesajlari = [
                'alindi'   => '✅ Şikayetiniz alındı, yöneticiler inceleyecek.',
                'limit'    => '⚠️ Günlük şikayet limitine (4) ulaştınız.',
                'mukerrer' => 'ℹ️ Bu içerik için zaten bekleyen bir şikayetiniz var.',
                'gecersiz' => '⚠️ Lütfen bir şikayet sebebi yazın.',
            ];
            echo guvenli($__sikayet_mesajlari[$_GET['sikayet']] ?? '');
          ?>
        </div>
      <?php endif; ?>
      <script>
        (function(){
          var b = document.querySelector('[data-sikayet-ac="sikayet-form-ayet"]');
          var f = document.getElementById('sikayet-form-ayet');
          if (b && f) { b.addEventListener('click', function(){ f.style.display = f.style.display === 'none' ? 'block' : 'none'; }); }
        })();
      </script>
    <?php endif; ?>
  </div>

  <?php if ($vurguTerimi !== ''): ?>
    <div class="rozet" style="display:inline-block;margin-bottom:14px;">
      &ldquo;<?= guvenli($vurguTerimi) ?>&rdquo; kelimesi aşağıda <mark class="arama-vurgu">vurgulanmıştır</mark>
    </div>
  <?php endif; ?>

  <!-- MOBİL SIRA (DOM sırası): ayet > kelime meal > tefsir > nüzul.
       MASAÜSTÜ (861px+): CSS grid ile sol=ayet+tefsir+nüzul, sağ=sabit kelime meal. -->
  <div class="ayet-detay-izgara">
    <div class="ayet-blok-ayet">
      <?php if ($kelimeMealVeri['kelimeler']): ?>
        <?php kelime_meal_ust_ciz($kelimeMealVeri, (int) $ayet['ayet_no']); ?>
      <?php else: ?>
        <div class="ayet-karti">
          <div class="ayet-arapca"><?= guvenli($ayet['arapca_metin']) ?></div>
          <div class="ayet-okunus"><?= guvenli($ayet['transkripsiyon']) ?></div>
          <?php if ($mealGrupBitis > $mealGrupBaslangic): ?>
            <div class="km-meal-grup-not">&#128279; <?= $mealGrupBaslangic ?>-<?= $mealGrupBitis ?>. âyetlerin ortak Diyanet meali</div>
          <?php endif; ?>
          <div class="ayet-meal sesli-oku-satiri">
            <span class="sesli-oku-metin"><?= guvenli($ayet['meal']) ?></span>
            <button type="button" class="sesli-oku-dugme" aria-label="Sesli oku" title="Meali sesli oku">&#128266;</button>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <div class="ayet-blok-kelime">
      <?php if ($kelimeMealVeri['kelimeler']): ?>
        <?php kelime_meal_liste_ciz($kelimeMealVeri); ?>
      <?php endif; ?>
    </div>

    <div class="ayet-blok-tefsir">
      <!-- TEFSİR SEKMELERİ -->
      <?php if ($tefsirler): ?>
        <div class="kart" data-sekme-grubu="tefsir">
          <div class="sekme-cubugu">
            <?php foreach ($tefsirler as $i => $t): ?>
              <button type="button" class="sekme-dugme<?= $i === 0 ? ' aktif' : '' ?>" data-hedef="<?= guvenli($t['kisa_kod']) ?>"><?= guvenli($t['isim']) ?></button>
            <?php endforeach; ?>
          </div>
          <?php foreach ($tefsirler as $i => $t): ?>
            <div class="sekme-icerik<?= $i === 0 ? ' aktif' : '' ?>" data-sekme-id="<?= guvenli($t['kisa_kod']) ?>">
              <div class="sesli-oku-satiri">
                <span class="sesli-oku-metin"><?= nl2br(guvenli($t['aciklama'])) ?></span>
                <button type="button" class="sesli-oku-dugme" aria-label="Sesli oku" title="Tefsiri sesli oku">&#128266;</button>
              </div>
              <?php if (!empty($t['kaynak'])): ?>
                <div class="tefsir-kaynak">Kaynak: <?= guvenli($t['kaynak']) ?></div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="uyari-kutusu">Bu ayet için henüz tefsir içeriği eklenmemiştir.</div>
      <?php endif; ?>
    </div>

    <div class="ayet-blok-nuzul">
      <!-- NÜZUL BİLGİSİ -->
      <div class="nuzul-kutu">
        <b>Nüzul yeri:</b> <?= guvenli($ayet['nuzul_yeri']) ?>
        <?php if (!empty($ayet['nuzul_sebebi'])): ?>
          <br><b>Nüzul sebebi / bağlamı:</b> <?= nl2br(guvenli($ayet['nuzul_sebebi'])) ?>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <?php $benzerAyetler = kuran_benzer_ayetler_bul($pdo, (int) $ayet['id']); ?>
  <?php if ($benzerAyetler): ?>
    <div class="bolum-baslik" style="margin-top:28px;">
      <h2 style="font-size:1.05rem;">Benzer Ayetler</h2>
      <div class="aciklama">Bu ayetle ortak, ayırt edici kelime(ler) paylaşan diğer ayetler (otomatik eşleştirme — bir yorum/tema ataması değildir)</div>
    </div>
    <?php foreach ($benzerAyetler as $b): ?>
      <a href="<?= url('sayfalar/kuran/ayet_detay.php?id=' . $b['id']) ?>" style="display:block;">
        <div class="ayet-karti">
          <div class="ayet-ust">
            <span class="ayet-no-etiket"><?= (int) $b['sira_no'] ?>:<?= (int) $b['ayet_no'] ?></span>
            <span class="detay" style="font-size:.78rem;color:var(--renk-metin-soluk);">
              <?= guvenli($b['isim_turkce']) ?> Sûresi &middot; ortak kelime: <?= guvenli($b['ortak_kelimeler']) ?>
            </span>
          </div>
          <div class="ayet-meal"><?= guvenli($b['meal_kisa']) ?></div>
        </div>
      </a>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<!-- SABİT (STICKY) ÖNCEKİ/SONRAKİ AYET ÇUBUĞU: her zaman ekranda, aşağı kaydırmaya gerek yok -->
<div class="ayet-nav-sabit">
  <div class="ayet-nav-sabit-ic">
    <?php if ($onceki): ?>
      <a class="ayet-nav-dugme ayet-nav-onceki" href="<?= url('sayfalar/kuran/ayet_detay.php?id=' . $onceki) ?>">
        &larr; <?= $oncekiSureAdi ? guvenli($oncekiSureAdi) . ' Sûresi (son ayet)' : 'Önceki Ayet' ?>
      </a>
    <?php else: ?>
      <span></span>
    <?php endif; ?>
    <?php if ($sonraki): ?>
      <a class="ayet-nav-dugme ayet-nav-sonraki" href="<?= url('sayfalar/kuran/ayet_detay.php?id=' . $sonraki) ?>">
        <?= $sonrakiSureAdi ? guvenli($sonrakiSureAdi) . ' Sûresi (1. ayet)' : 'Sonraki Ayet' ?> &rarr;
      </a>
    <?php else: ?>
      <span></span>
    <?php endif; ?>
  </div>
</div>

<?php if ($vurguTerimi !== ''): ?>
<script>
  // Arama sonuçlarından (sureler.php, arama.php) "vurgu" parametresiyle gelindiğinde,
  // aranan kelimenin bu ayetin metninde NEREDE geçtiğini göstermek için işaretler.
  (function () {
    var terim = <?= json_encode($vurguTerimi, JSON_UNESCAPED_UNICODE) ?>;
    if (!terim) { return; }

    // Arapça harf aralığı (temel harfler + hareke/tecvid işaretleri) — PHP
    // tarafındaki kuran_arama_arapca_mi()/HAREKE_ORUNTU ile aynı mantık.
    var HAREKE_SINIFI = '[\\u064B-\\u065F\\u0670\\u06D6-\\u06ED]';
    function arapcaMi(s) { return /[؀-ۿ]/.test(s); }
    function kacisliHarf(h) { return h.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); }

    function vurgula(kok) {
      if (!kok) { return; }
      var re;
      if (arapcaMi(terim)) {
        // Arapça terim: DB'deki harekeleme biçimi sûreden sûreye tutarsız
        // olabildiği için (bkz. dahil/kuran_arama_yardimci.php açıklaması),
        // temel harfler arasına 0-3 hareke işaretini önemsemeyen bir kalıp
        // kuruyoruz — kullanıcının yazdığı terimdeki harekeler de yok sayılır.
        var soyutTerim = terim.replace(new RegExp(HAREKE_SINIFI, 'gu'), '');
        if (!soyutTerim) { return; }
        var harfler = Array.from(soyutTerim).map(kacisliHarf);
        if (!harfler.length) { return; }
        var oruntu = harfler.join(HAREKE_SINIFI + '{0,3}');
        try {
          re = new RegExp(oruntu, 'gu');
        } catch (e) {
          return;
        }
      } else {
        // Aksan-duyarsız eşleşme: DB/PHP tarafında "yemin" araması "yemînike"
        // okunuşundaki "î"yi de "i" sayıyor (bkz. kuran_arama_duz()) — burada da
        // aynı davranış için her düz ünlüyü kendi uzun-ünlü halini de kabul
        // edecek bir karakter sınıfına çeviriyoruz, görüntülenen metin DEĞİŞMEZ.
        var kacisli = kacisliHarf(terim);
        var katlamaHaritasi = { a: 'aâ', i: 'iî', u: 'uû', e: 'eê', o: 'oô' };
        kacisli = kacisli.replace(/[aiueo]/gi, function (harf) {
          var kucuk = harf.toLowerCase();
          return katlamaHaritasi[kucuk] ? '[' + katlamaHaritasi[kucuk] + ']' : harf;
        });
        try {
          re = new RegExp(kacisli, 'giu');
        } catch (e) {
          return;
        }
      }
      var dugumler = [];
      var walker = document.createTreeWalker(kok, NodeFilter.SHOW_TEXT, null);
      var n;
      while ((n = walker.nextNode())) {
        if (n.parentNode && n.parentNode.nodeName === 'MARK') { continue; }
        dugumler.push(n);
      }
      dugumler.forEach(function (node) {
        var metin = node.nodeValue;
        re.lastIndex = 0;
        if (!re.test(metin)) { return; }
        re.lastIndex = 0;
        var son = 0, m, frag = document.createDocumentFragment();
        while ((m = re.exec(metin))) {
          if (m[0] === '') { re.lastIndex++; continue; }
          if (m.index > son) { frag.appendChild(document.createTextNode(metin.slice(son, m.index))); }
          var isaret = document.createElement('mark');
          isaret.className = 'arama-vurgu';
          isaret.textContent = m[0];
          frag.appendChild(isaret);
          son = m.index + m[0].length;
        }
        frag.appendChild(document.createTextNode(metin.slice(son)));
        node.parentNode.replaceChild(frag, node);
      });
    }

    // Meal, okunuş ve Arapça metin vurgulanır — tefsir metni KASITLI OLARAK
    // hariç tutulur (kullanıcı tefsir içinde arama/vurgu istemedi).
    // .km-arapca/.ayet-arapca: kelime-kelime verisi olan/olmayan ayetlerin
    // Arapça metin konteynerleri (bkz. ayet-blok-ayet render bloğu altta).
    document.querySelectorAll('.km-meal, .km-okunus, .ayet-meal, .ayet-okunus, .km-arapca, .ayet-arapca').forEach(vurgula);

    var ilkVurgu = document.querySelector('mark.arama-vurgu');
    if (ilkVurgu) {
      ilkVurgu.scrollIntoView({ block: 'center', behavior: 'smooth' });
    }
  })();
</script>
<?php endif; ?>

<?php require __DIR__ . '/../../dahil/sayfa_sonu.php'; ?>
