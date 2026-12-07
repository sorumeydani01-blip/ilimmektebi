<?php
require_once __DIR__ . '/../../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../../dahil/bilesenler/alim_portre.php';
require_once __DIR__ . '/../../dahil/yetki_kontrol.php';
require_once __DIR__ . '/../../dahil/bilesenler/sozluk_yardimci.php';
require_once __DIR__ . '/../../dahil/bilesenler/hadis_kaynak_slug.php';

// ravi_isim_normallestir() artik dahil/bilesenler/alim_portre.php icinde
// ortak (shared) fonksiyon olarak tanimli - raviler/detay.php ile de
// paylasiliyor (hocalar/talebeler linkleme ozelligi icin).

$aktif_sayfa = 'hadis';
$pdo = veritabani_baglan();

$id = (int) ($_GET['id'] ?? 0);
$kaynakSlug = trim((string) ($_GET['kaynak'] ?? ''));
$hadisNoParam = trim((string) ($_GET['no'] ?? ''));

if ($kaynakSlug !== '' && $hadisNoParam !== '') {
    // Sade/okunabilir link deseni: /hadis/{kaynak}/{hadis_no} -> buraya
    // ?kaynak=slug&no=N olarak gelir (bkz. kok dizindeki .htaccess ve
    // hadis_kaynak_slug.php). Hadisin kaynagi (kaynak + hadis no) uzerinden
    // coziliyor, boylece link hadisin GERCEK kaynagini yansitiyor.
    $kaynakId = hadis_kaynak_id_bul_slug($kaynakSlug);
    $stmt = $pdo->prepare(
        'SELECT h.*, k.isim AS kaynak_isim, k.kisaltma AS kaynak_kisa
         FROM hadisler h
         JOIN hadis_kaynaklari k ON h.kaynak_id = k.id
         WHERE h.kaynak_id = ? AND (h.hadis_no+0) = (?+0)'
    );
    $stmt->execute([(int) $kaynakId, $hadisNoParam]);
} else {
    $stmt = $pdo->prepare(
        'SELECT h.*, k.isim AS kaynak_isim, k.kisaltma AS kaynak_kisa
         FROM hadisler h
         JOIN hadis_kaynaklari k ON h.kaynak_id = k.id
         WHERE h.id = ?'
    );
    $stmt->execute([$id]);
}
$hadis = $stmt->fetch();

if (!$hadis) {
    http_response_code(404);
    $sayfa_basligi = 'Hadis Bulunamadı';
    require __DIR__ . '/../../dahil/sayfa_basi.php';
    echo '<div class="kapsayici"><div class="bos-durum">Aradığınız hadis bulunamadı.</div></div>';
    require __DIR__ . '/../../dahil/sayfa_sonu.php';
    exit;
}

// onceki / sonraki hadis (ayni kaynak icinde, hadis numarasina gore)
$prevStmt = $pdo->prepare('SELECT id FROM hadisler WHERE kaynak_id = ? AND (hadis_no+0) < (?+0) ORDER BY (hadis_no+0) DESC LIMIT 1');
$prevStmt->execute([$hadis['kaynak_id'], $hadis['hadis_no']]);
$prevId = $prevStmt->fetchColumn();

$nextStmt = $pdo->prepare('SELECT id FROM hadisler WHERE kaynak_id = ? AND (hadis_no+0) > (?+0) ORDER BY (hadis_no+0) ASC LIMIT 1');
$nextStmt->execute([$hadis['kaynak_id'], $hadis['hadis_no']]);
$nextId = $nextStmt->fetchColumn();

$sayfa_basligi = ($hadis['kaynak_kisa'] ?: $hadis['kaynak_isim']) . ' — Hadis ' . $hadis['hadis_no'];
$sayfa_aciklama = mb_substr(trim((string) $hadis['turkce_metin']), 0, 155, 'UTF-8');

require __DIR__ . '/../../dahil/sayfa_basi.php';
?>
<style>
@import url('https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&family=Lora:ital,wght@0,400;0,500;0,600;1,400&family=Scheherazade+New:wght@400;700&display=swap');

.kitap-sahife {
  background: var(--ks-bg); color: var(--ks-ink);
  font-family: 'Lora', Georgia, serif;
  max-width: 920px; margin: 0 auto; padding: 30px 22px 70px; border-radius: 10px;
}
.kitap-sahife * { box-sizing: border-box; }

.ks-kirinti { display:flex; align-items:center; gap:8px; font-size:.82rem; color:var(--ks-ink-soft); margin-bottom:20px; flex-wrap:wrap; }
.ks-kirinti a { color: var(--ks-gold); text-decoration:none; }
.ks-kirinti a:hover { text-decoration:underline; }
.ks-kirinti .ayir { opacity:.5; }

.ks-sus { text-align:center; color: var(--ks-gold-soft); font-size:1.4rem; letter-spacing:.3em; margin-bottom:4px; }
.ks-baslik { text-align:center; font-family:'Cormorant Garamond', serif; font-weight:600; font-size:2.05rem; color: var(--ks-accent); margin:0 0 4px; }
.ks-altbaslik { text-align:center; color: var(--ks-ink-soft); font-style:italic; font-size:1rem; margin-bottom:26px; }

/* .ks-panel / .ks-etiket / .ks-zincir* / .ks-halka* / .ks-arapca* / .ks-meal /
   .ks-alt-cubuk / .ks-rozet / .ks-temalar / .sozluk-terim artik PAYLASILAN
   (global) stiller — kaynaklar/css/stil.css icinde, "Hadis kitap sahifesi
   ortak stilleri" basligi altinda. Boylece hem bu tam sayfa (detay.php) hem
   de kitap okuyucu kartlari (sayfalar/hadis/index.php + hadis_sayfa_render.php)
   AYNI gorunumu kullanir. */

.ks-gezinme { display:flex; justify-content:space-between; margin-top:28px; font-size:.9rem; }
.ks-gezinme a { color: var(--ks-accent); text-decoration:none; font-style:italic; }
.ks-gezinme a:hover { text-decoration:underline; }
.ks-gezinme .bos { visibility:hidden; }

.ks-not { margin-top:26px; font-size:.76rem; color: var(--ks-ink-soft); text-align:center; font-style:italic; }
</style>

<div class="kapsayici" style="padding-top:20px;">
<div class="kitap-sahife<?= $hadis['isnad_turkce'] ? ' ks-iki-sutun' : '' ?>">

  <div class="ks-kirinti">
    <a href="<?= url('sayfalar/hadis/index.php') ?>">Hadis-i Şerifler</a>
    <span class="ayir">›</span>
    <a href="<?= url('sayfalar/hadis/index.php?kaynak=' . (int) $hadis['kaynak_id']) ?>"><?= guvenli($hadis['kaynak_isim']) ?></a>
    <?php if ($hadis['kitap_adi']): ?>
      <span class="ayir">›</span>
      <a href="<?= url('sayfalar/hadis/index.php?kaynak=' . (int) $hadis['kaynak_id'] . '&kitap=' . (int) $hadis['kitap_sira']) ?>"><?= guvenli($hadis['kitap_adi']) ?></a>
    <?php endif; ?>
  </div>

  <div class="ks-sus">۞</div>
  <h1 class="ks-baslik">Hadis No: <?= guvenli($hadis['hadis_no']) ?></h1>
  <div class="ks-altbaslik"><?= guvenli($hadis['kaynak_isim']) ?><?= $hadis['kitap_adi'] ? ' — ' . guvenli($hadis['kitap_adi']) : '' ?></div>

  <?php if (isset($_SESSION['kullanici_id'])): ?>
    <?php
      $__kayitli_mi_stmt = $pdo->prepare('SELECT 1 FROM kaydedilenler WHERE kullanici_id = ? AND icerik_tipi = "hadis" AND icerik_id = ? LIMIT 1');
      $__kayitli_mi_stmt->execute([(int) $_SESSION['kullanici_id'], (int) $hadis['id']]);
      $__kayitli_mi = (bool) $__kayitli_mi_stmt->fetchColumn();
    ?>
    <div style="text-align:center;margin-top:10px;">
      <form method="post" action="<?= url('islemler/kaydet_islem.php') ?>" style="display:inline;">
        <input type="hidden" name="icerik_tipi" value="hadis">
        <input type="hidden" name="icerik_id" value="<?= (int) $hadis['id'] ?>">
        <input type="hidden" name="donus" value="<?= guvenli($_SERVER['REQUEST_URI']) ?>">
        <button type="submit" style="padding:8px 14px;border-radius:999px;font-size:.82rem;font-weight:700;cursor:pointer;white-space:nowrap;<?= $__kayitli_mi ? 'background:var(--renk-vurgu);color:#fff;border:none;' : 'background:var(--renk-yuzey-alt);color:var(--renk-metin);border:1px solid var(--renk-kenar);' ?>">
          <?= $__kayitli_mi ? '✅ Kaydedildi' : '🔖 Kaydet' ?>
        </button>
      </form>
      <button type="button" data-sikayet-ac="sikayet-form-hadis" style="padding:8px 14px;border-radius:999px;font-size:.82rem;font-weight:700;cursor:pointer;white-space:nowrap;background:var(--renk-yuzey-alt);color:var(--renk-metin-soluk);border:1px solid var(--renk-kenar);margin-left:8px;">
        🚩 Şikayet Et
      </button>
      <?php
        $__hadisKaynakSlug = hadis_kaynak_slug_haritasi()[$hadis['kaynak_id']] ?? null;
        $__hadisPaylasimUrl = $__hadisKaynakSlug
            ? site_url('hadis/' . $__hadisKaynakSlug . '/' . rawurlencode((string) $hadis['hadis_no']))
            : site_url('sayfalar/hadis/detay.php?id=' . (int) $hadis['id']);
      ?>
      <button type="button" data-paylas data-link="<?= guvenli($__hadisPaylasimUrl) ?>" data-baslik="Hadis No: <?= guvenli((string) $hadis['hadis_no']) ?> — <?= guvenli($hadis['kaynak_isim']) ?>" data-metin="<?= guvenli(mb_substr(trim((string) $hadis['turkce_metin']), 0, 200)) ?>" style="padding:8px 14px;border-radius:999px;font-size:.82rem;font-weight:700;cursor:pointer;white-space:nowrap;background:var(--renk-yuzey-alt);color:var(--renk-metin-soluk);border:1px solid var(--renk-kenar);margin-left:8px;">
        🔗 Paylaş
      </button>
      <?php if (kullanici_admin_mi($pdo, (int) $_SESSION['kullanici_id']) || moderator_yetkisi_var_mi($pdo, (int) $_SESSION['kullanici_id'], 'hadis_duzenleme')): ?>
        <a href="<?= url('yonetim/hadis_duzenle.php?id=' . (int) $hadis['id']) ?>" style="padding:8px 14px;border-radius:999px;font-size:.82rem;font-weight:700;cursor:pointer;white-space:nowrap;background:var(--renk-vurgu-acik);color:var(--renk-vurgu-koyu);border:1px solid transparent;text-decoration:none;margin-left:8px;">
          ✏️ Düzenle
        </a>
      <?php endif; ?>
      <div id="sikayet-form-hadis" style="display:none;max-width:460px;margin:12px auto 0;">
        <form method="post" action="<?= url('islemler/sikayet_gonder.php') ?>" style="display:flex;gap:8px;flex-wrap:wrap;">
          <input type="hidden" name="icerik_tipi" value="hadis">
          <input type="hidden" name="icerik_id" value="<?= (int) $hadis['id'] ?>">
          <input type="hidden" name="donus" value="<?= guvenli($_SERVER['REQUEST_URI']) ?>">
          <?= sikayet_sebep_alanlari_html('hadis') ?>
          <button type="submit" style="padding:9px 16px;border:none;border-radius:9px;background:var(--renk-mevzu);color:#fff;font-weight:700;font-size:.84rem;cursor:pointer;">Gönder</button>
        </form>
      </div>
      <?php if (isset($_GET['sikayet'])): ?>
        <div style="margin-top:8px;font-size:.82rem;font-weight:600;<?= $_GET['sikayet'] === 'alindi' ? 'color:var(--renk-sahih);' : 'color:var(--renk-mevzu);' ?>">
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
          var b = document.querySelector('[data-sikayet-ac="sikayet-form-hadis"]');
          var f = document.getElementById('sikayet-form-hadis');
          if (b && f) { b.addEventListener('click', function(){ f.style.display = f.style.display === 'none' ? 'block' : 'none'; }); }
        })();
      </script>
    </div>
  <?php endif; ?>

  <div class="ks-govde">
  <?php if ($hadis['isnad_turkce']): ?>
    <div class="ks-sol-sutun">
    <div class="ks-panel">
      <div class="ks-etiket">Ravi Zinciri</div>
      <div class="ks-zincir-gorsel">
        <?php
          // Isnad'daki ravi isimlerini, mumkun oldugunca "raviler" tablosundaki
          // gercek kayitlarla eslestirip hover/tiklama-karti baglamak icin:
          // once tum raviler tek seferde cekilip (parantez/aksan farkliligina
          // dayanikli) normallestirilmis bir indekse konuluyor.
          static $__raviIndeks = null;
          if ($__raviIndeks === null) {
              $__raviIndeks = [];
              $__raviSatirlari = $pdo->query('SELECT id, isim, slug, tabaka, dogum, olum, derece FROM raviler')->fetchAll();
              foreach ($__raviSatirlari as $__rs) {
                  $__raviIndeks[ravi_isim_normallestir($__rs['isim'])] = $__rs;
              }
          }

          $halkalar = array_map('trim', explode('→', $hadis['isnad_turkce']));
          $sonCount = count($halkalar);
          $eslenenRaviler = []; // slug => ravi satiri (kart sablonlari icin, tekil)
          foreach ($halkalar as $i => $h):
              $sahabiMi = str_contains($h, '(r.a.)');
              $nebiMi = str_contains($h, '(s.a.v.)');
              $sinif = 'ks-halka-pill' . ($sahabiMi ? ' ks-halka-sahabi' : '') . ($nebiMi ? ' ks-halka-nebi' : '');
              $temizIsim = preg_replace('/\s*\([^)]*\)\s*/u', ' ', $h);
              $temizIsim = trim(preg_replace('/\s+/u', ' ', $temizIsim));
              $eslesen = $__raviIndeks[ravi_isim_normallestir($temizIsim)] ?? null;
              if ($eslesen) {
                  $eslenenRaviler[$eslesen['slug']] = $eslesen;
                  $sinif .= ' ravi-ipucu';
              }
        ?>
          <?php if ($eslesen): ?>
            <a class="<?= $sinif ?>" href="<?= url('sayfalar/raviler/detay.php?slug=' . $eslesen['slug']) ?>" data-ravi-slug="<?= guvenli($eslesen['slug']) ?>"><?= guvenli($h) ?></a>
          <?php else: ?>
            <span class="<?= $sinif ?>"><?= guvenli($h) ?></span>
          <?php endif; ?>
          <?php if ($i < $sonCount - 1): ?><span class="ks-zincir-ok">&#10140;</span><?php endif; ?>
        <?php endforeach; ?>
      </div>
      <?php if ($hadis['isnad_arapca']): ?>
        <details class="ks-arapca-acilir ks-isnad-acilir">
          <summary>Arapça Senedi Göster</summary>
          <div class="ks-arapca-icerik">
            <div class="ks-isnad-arapca"><?= guvenli($hadis['isnad_arapca']) ?></div>
          </div>
        </details>
      <?php endif; ?>
    </div>
    </div>

    <?php foreach ($eslenenRaviler as $__slug => $__r): ?>
      <div class="ravi-ipucu-sablon" data-ravi-slug="<?= guvenli($__slug) ?>">
        <div class="ri-ust">
          <span class="ri-avatar"><?= alim_portre_svg((int) $__r['id'] + 1000, 44) ?></span>
          <span class="ri-isim"><?= guvenli($__r['isim']) ?></span>
        </div>
        <?php if ($__r['tabaka'] || $__r['dogum'] || $__r['olum']): ?>
          <div class="ri-detay">
            <?= guvenli(trim(($__r['tabaka'] ? $__r['tabaka'] . ' · ' : '') . (($__r['dogum'] || $__r['olum']) ? (($__r['dogum'] ?: '?') . '–' . ($__r['olum'] ?: '?')) : ''), ' ·')) ?>
          </div>
        <?php endif; ?>
        <a class="ri-link" href="<?= url('sayfalar/raviler/detay.php?slug=' . $__slug) ?>">Profili Gör →</a>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>

  <div class="ks-sag-sutun">
  <div class="ks-panel">
    <?php if ($hadis['arapca_metin']): ?>
      <details class="ks-arapca-acilir">
        <summary>Arapça Metni Göster</summary>
        <div class="ks-arapca-icerik">
          <div class="ks-arapca"><?= guvenli($hadis['arapca_metin']) ?></div>
        </div>
      </details>
    <?php endif; ?>

    <div class="ks-etiket">Türkçe Meali</div>
    <div class="ks-meal sesli-oku-satiri">
      <span class="sesli-oku-metin"><?= sozluk_isle(guvenli($hadis['turkce_metin'])) ?></span>
      <button type="button" class="sesli-oku-dugme" aria-label="Sesli oku" title="Meali sesli oku">&#128266;</button>
    </div>

    <div class="ks-alt-cubuk">
      <span class="ks-rozet"><?= guvenli($hadis['derece']) ?></span>
      <span>Kaynak: <?= guvenli($hadis['kaynak_isim']) ?>, Hadis No <?= guvenli($hadis['hadis_no']) ?></span>
    </div>

    <?php if ($hadis['temalar']): ?>
      <div class="ks-temalar">
        <?php foreach (array_map('trim', explode(',', $hadis['temalar'])) as $t): ?>
          <span>#<?= guvenli($t) ?></span>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
  </div>
  </div>

  <div class="ks-gezinme">
    <?php if ($prevId): ?>
      <a class="ks-gezinme-onceki" href="<?= url('sayfalar/hadis/detay.php?id=' . $prevId) ?>">&larr; Önceki hadis</a>
    <?php else: ?><span class="bos">&larr;</span><?php endif; ?>
    <?php if ($nextId): ?>
      <a class="ks-gezinme-sonraki" href="<?= url('sayfalar/hadis/detay.php?id=' . $nextId) ?>">Sonraki hadis &rarr;</a>
    <?php else: ?><span class="bos">&rarr;</span><?php endif; ?>
  </div>

  <div class="ks-not">Hadisler ilgili kaynaklarıyla birlikte sunulur; râvi zinciri Arapça aslından çıkarılmış ve Türkçeye çevrilmiştir.</div>

</div>
</div>

<?php require __DIR__ . '/../../dahil/sayfa_sonu.php'; ?>
