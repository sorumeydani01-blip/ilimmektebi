<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/sosyal_yardimci.php';

if (!isset($_SESSION['kullanici_id'])) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}

$pdo = veritabani_baglan();
$kategoriler = forum_kategoriler($pdo);
$hata = (string) ($_GET['hata'] ?? '');
$hata_mesajlari = [
    'eksik' => 'Lütfen başlık, kategori ve içeriği doldurun.',
    'kisa'  => 'Soru içeriği en az 15 karakter olmalı.',
];
$__taslak = $_SESSION['filtre_taslak_soru'] ?? null;
unset($_SESSION['filtre_taslak_soru']);
if ($hata === 'yasakli') {
    $hata_mesajlari['yasakli'] = $__taslak
        ? 'Sorunda izin verilmeyen bir ifade var ("' . $__taslak['kelime'] . '"). Lütfen düzenleyip tekrar gönder.'
        : 'Sorunda izin verilmeyen bir ifade var. Lütfen düzenleyip tekrar gönder.';
}
$secili_kod = (string) ($_GET['kategori'] ?? ($__taslak['kategori'] ?? null) ?? array_key_first($kategoriler) ?? '');
if (!isset($kategoriler[$secili_kod])) {
    $secili_kod = array_key_first($kategoriler) ?? '';
}

$aktif_sayfa = 'forum';
$sayfa_basligi = 'Soru Sor';
require __DIR__ . '/../dahil/sayfa_basi.php';
?>
<style>
.se-sahne{max-width:760px;margin:0 auto;padding:40px 20px 64px;}
.se-ust{margin-bottom:22px;}
.se-ust h1{margin:0 0 4px;font-size:1.45rem;}
.se-ust p{margin:0;color:var(--renk-metin-soluk);font-size:.88rem;}
.se-mesaj{padding:12px 16px;border-radius:12px;font-size:.86rem;margin-bottom:18px;font-weight:600;background:color-mix(in srgb,var(--renk-mevzu) 12%,transparent);border:1px solid color-mix(in srgb,var(--renk-mevzu) 35%,transparent);color:var(--renk-mevzu);}

.se-govde{display:flex;gap:22px;align-items:flex-start;}
.se-ana{order:2;flex:1 1 380px;min-width:280px;}

.se-kat-filtre{order:1;flex:0 0 190px;background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:16px;box-shadow:var(--golge);overflow:hidden;align-self:flex-start;}
.se-kat-filtre summary{list-style:none;cursor:pointer;padding:14px 16px;font-weight:700;font-size:.9rem;display:flex;align-items:center;justify-content:space-between;gap:8px;user-select:none;}
.se-kat-filtre summary::-webkit-details-marker{display:none;}
.se-kat-filtre summary .ok{font-size:.8rem;color:var(--renk-metin-soluk);transition:transform .15s;}
.se-kat-filtre[open] summary .ok{transform:rotate(180deg);}
.se-kat-liste{display:flex;flex-direction:column;gap:3px;padding:4px 8px 10px;}
.se-kat-satir{position:relative;display:flex;align-items:center;gap:9px;padding:9px 11px;border-radius:10px;cursor:pointer;color:var(--renk-metin-soluk);font-weight:700;font-size:.85rem;}
.se-kat-satir:hover{background:var(--renk-yuzey-alt);}
.se-kat-satir input{position:absolute;opacity:0;inset:0;margin:0;cursor:pointer;}
.se-kat-satir .simge{font-size:1rem;}
<?php foreach ($kategoriler as $kod => $k): ?>
.se-kat-satir input.kat-<?= $kod ?>:checked ~ .se-kat-etiket{color:#fff;}
.se-kat-satir input.kat-<?= $kod ?>:checked ~ .se-kat-etiket,.se-kat-satir:has(input.kat-<?= $kod ?>:checked){background:<?= forum_kategori_renk_css($k['renk']) ?>;}
<?php endforeach; ?>
.se-kat-satir:has(input:checked){color:#fff;}
.se-kat-ozet-yazi{display:flex;align-items:center;gap:6px;}

@media (min-width:860px){
  .se-kat-filtre summary{display:none;}
  .se-kat-filtre .se-kat-liste{display:flex !important;padding-top:10px;}
}
@media (max-width:859px){
  .se-govde{display:block;}
  .se-kat-filtre{width:100%;margin-bottom:18px;}
}

.se-kart{background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:18px;box-shadow:var(--golge-belirgin);padding:26px;}
.se-alan{margin-bottom:18px;}
.se-alan label{display:block;font-size:.85rem;font-weight:700;margin-bottom:7px;}
.se-alan input[type=text],.se-alan textarea{width:100%;padding:11px 14px;border-radius:10px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);font-size:.92rem;font-family:inherit;}
.se-alan input:focus,.se-alan textarea:focus{outline:none;border-color:var(--renk-vurgu);box-shadow:0 0 0 3px color-mix(in srgb,var(--renk-vurgu) 18%,transparent);}
.se-gonder{padding:13px 24px;border:none;border-radius:12px;background:linear-gradient(135deg,var(--renk-vurgu),var(--renk-vurgu-koyu));color:#fff;font-weight:700;font-size:.94rem;cursor:pointer;box-shadow:0 6px 18px color-mix(in srgb,var(--renk-vurgu) 35%,transparent);}
</style>

<div class="se-sahne">
  <div class="se-ust">
    <h1>➕ Soru Sor</h1>
    <p>Merak ettiğin konuyu toplulukla paylaş. Her soruya en fazla 3 cevap verilebilir.</p>
  </div>

  <?php if ($hata !== '' && isset($hata_mesajlari[$hata])): ?>
    <div class="se-mesaj">⚠️ <?= guvenli($hata_mesajlari[$hata]) ?></div>
  <?php endif; ?>

  <form method="post" action="<?= url('islemler/soru_ekle_islem.php') ?>">
    <div class="se-govde">
      <details class="se-kat-filtre js-duyarli-acilir">
        <summary>
          <span class="se-kat-ozet-yazi"><?= $kategoriler[$secili_kod]['simge'] ?? '📂' ?> <span id="seKatOzet"><?= guvenli($kategoriler[$secili_kod]['etiket'] ?? 'Kategori') ?></span></span>
          <span class="ok">▾</span>
        </summary>
        <div class="se-kat-liste">
          <?php foreach ($kategoriler as $kod => $k): ?>
            <label class="se-kat-satir">
              <input type="radio" name="kategori" class="kat-<?= $kod ?>" value="<?= $kod ?>" <?= $secili_kod === $kod ? 'checked' : '' ?> required onchange="document.getElementById('seKatOzet').textContent='<?= addslashes($k['etiket']) ?>';">
              <span class="se-kat-etiket" style="display:flex;align-items:center;gap:9px;flex:1;"><span class="simge"><?= $k['simge'] ?></span> <?= guvenli($k['etiket']) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </details>

      <div class="se-ana">
        <div class="se-kart">
          <div class="se-alan">
            <label>Başlık</label>
            <input type="text" name="baslik" maxlength="200" required placeholder="Sorunu kısaca özetle..." value="<?= guvenli((string) ($__taslak['baslik'] ?? '')) ?>">
          </div>
          <div class="se-alan" style="margin-bottom:0;">
            <label>Sorunun Detayı</label>
            <textarea name="icerik" rows="7" maxlength="4000" minlength="15" required placeholder="Sorunu detaylandır..."><?= guvenli((string) ($__taslak['icerik'] ?? '')) ?></textarea>
          </div>
          <div style="margin-top:20px;">
            <button type="submit" class="se-gonder">Soruyu Paylaş</button>
            <a href="<?= url('sosyal-alan/index.php') ?>" style="margin-left:14px;font-size:.9rem;color:var(--renk-metin-soluk);font-weight:600;">İptal</a>
          </div>
        </div>
      </div>
    </div>
  </form>
</div>
<script>
(function(){
  document.querySelectorAll('details.js-duyarli-acilir').forEach(function(d){
    function ayarla(){ d.open = window.innerWidth >= 860; }
    ayarla();
    window.addEventListener('resize', ayarla);
  });
})();
</script>
<?php require __DIR__ . '/../dahil/sayfa_sonu.php'; ?>
