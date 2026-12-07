<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';
require_once __DIR__ . '/../dahil/sosyal_yardimci.php';

if (!isset($_SESSION['kullanici_id'])) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}

$pdo = veritabani_baglan();
$benim_id = (int) $_SESSION['kullanici_id'];
$soru_id = (int) ($_GET['id'] ?? 0);

$ifade = $pdo->prepare(
    'SELECT s.*, k.kullanici_adi, k.avatar_url FROM sorular s
     JOIN kullanicilar k ON k.id = s.kullanici_id WHERE s.id = ? AND s.silindi = 0 LIMIT 1'
);
$ifade->execute([$soru_id]);
$soru = $ifade->fetch();

if (!$soru) {
    http_response_code(404);
    $aktif_sayfa = 'forum';
    $sayfa_basligi = 'Soru Bulunamadı';
    require __DIR__ . '/../dahil/sayfa_basi.php';
    echo '<div class="kapsayici" style="padding:48px 0;text-align:center;">Aradığınız soru bulunamadı veya kaldırılmış.</div>';
    require __DIR__ . '/../dahil/sayfa_sonu.php';
    exit;
}

$pdo->prepare('UPDATE sorular SET goruntuleme_sayisi = goruntuleme_sayisi + 1 WHERE id = ?')->execute([$soru_id]);

$cevapStmt = $pdo->prepare(
    'SELECT c.*, k.kullanici_adi, k.avatar_url,
            (SELECT COUNT(*) FROM forum_begeniler fb WHERE fb.cevap_id = c.id) AS begeni_sayisi,
            (SELECT 1 FROM forum_begeniler fb2 WHERE fb2.cevap_id = c.id AND fb2.kullanici_id = ?) AS ben_begendim_mi
     FROM cevaplar c JOIN kullanicilar k ON k.id = c.kullanici_id
     WHERE c.soru_id = ? AND c.silindi = 0 ORDER BY c.olusturma_tarihi ASC'
);
$cevapStmt->execute([$benim_id, $soru_id]);
$cevaplar = $cevapStmt->fetchAll();

$kat = forum_kategori_bilgisi($pdo, $soru['kategori']);
$donus_url = url('sosyal-alan/soru_detay.php?id=' . $soru_id);

// Task #74: soru kilitleme / sabitleme / taşıma / birleştirme — moderatör paneli
// için yetki kontrolleri + (varsa) birleştirildiği hedef sorunun bilgisi.
$sd_yetki = [
    'kilitleme'    => moderator_yetkisi_var_mi($pdo, $benim_id, 'soru_kilitleme'),
    'sabitleme'    => moderator_yetkisi_var_mi($pdo, $benim_id, 'soru_sabitleme'),
    'tasima'       => moderator_yetkisi_var_mi($pdo, $benim_id, 'soru_tasima'),
    'birlestirme'  => moderator_yetkisi_var_mi($pdo, $benim_id, 'soru_birlestirme'),
];
$sd_herhangi_mod_yetkisi = in_array(true, $sd_yetki, true);
$sd_tum_kategoriler = $sd_yetki['tasima'] ? forum_kategoriler($pdo) : [];

$sd_birlesik_hedef = null;
if (!empty($soru['birlesik_hedef_id'])) {
    $hedefIfade = $pdo->prepare('SELECT id, baslik FROM sorular WHERE id = ? AND silindi = 0 LIMIT 1');
    $hedefIfade->execute([(int) $soru['birlesik_hedef_id']]);
    $sd_birlesik_hedef = $hedefIfade->fetch() ?: null;
}

$cevap_hata = (string) ($_GET['hata'] ?? '');
$cevap_hata_mesajlari = [
    'kisa' => 'Cevap en az 10 karakter olmalı.',
    'dolu' => 'Bu soru az önce 3. cevabını aldı, yeni cevap eklenemiyor.',
    'kilitli' => 'Bu soru kilitli, yeni cevap eklenemiyor.',
];
$__taslak = (isset($_SESSION['filtre_taslak_cevap']) && (int) $_SESSION['filtre_taslak_cevap']['soru_id'] === (int) $soru_id) ? $_SESSION['filtre_taslak_cevap'] : null;
unset($_SESSION['filtre_taslak_cevap']);
if ($cevap_hata === 'yasakli') {
    $cevap_hata_mesajlari['yasakli'] = $__taslak
        ? 'Cevabında izin verilmeyen bir ifade var ("' . $__taslak['kelime'] . '"). Lütfen düzenleyip tekrar gönder.'
        : 'Cevabında izin verilmeyen bir ifade var. Lütfen düzenleyip tekrar gönder.';
}
$cevap_hakki_var = count($cevaplar) < 3;
$ben_zaten_cevapladim = false;
foreach ($cevaplar as $c) {
    if ((int) $c['kullanici_id'] === $benim_id) {
        $ben_zaten_cevapladim = true;
        break;
    }
}

$aktif_sayfa = 'forum';
$sayfa_basligi = $soru['baslik'];
require __DIR__ . '/../dahil/sayfa_basi.php';
?>
<style>
.sd-sahne{max-width:700px;margin:0 auto;padding:40px 20px 64px;}
.sd-geri{display:inline-block;margin-bottom:16px;font-size:.86rem;color:var(--renk-metin-soluk);font-weight:600;text-decoration:none;}
.sd-soru-kart{background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:18px;box-shadow:var(--golge-belirgin);padding:24px 26px;margin-bottom:24px;}
.sd-ust-satir{display:flex;align-items:center;gap:8px;margin-bottom:12px;flex-wrap:wrap;}
.sd-kategori-rozet{display:inline-flex;align-items:center;gap:4px;font-size:.72rem;font-weight:700;padding:4px 11px;border-radius:999px;color:#fff;}
.sd-tarih{font-size:.76rem;color:var(--renk-metin-soluk);margin-left:auto;}
.sd-baslik{font-size:1.3rem;margin:0 0 12px;}
.sd-icerik{font-size:.95rem;line-height:1.7;white-space:pre-wrap;margin-bottom:16px;}
.sd-yazan{display:flex;align-items:center;gap:8px;font-size:.84rem;color:var(--renk-metin-soluk);padding-top:14px;border-top:1px solid var(--renk-kenar);}
.sd-yazan .av{width:28px;height:28px;border-radius:50%;background:var(--renk-vurgu-acik);color:var(--renk-vurgu-koyu);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.76rem;}

.sd-sikayet-dugme{margin-top:12px;background:none;border:none;color:var(--renk-metin-soluk);font-size:.78rem;cursor:pointer;text-decoration:underline;padding:0;}
.sd-sikayet-form{display:none;margin-top:10px;gap:8px;flex-wrap:wrap;}
.sd-sikayet-form input[type=text]{flex:1;min-width:200px;padding:9px 13px;border-radius:9px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);font-size:.84rem;}
.sd-sikayet-form button{padding:9px 16px;border:none;border-radius:9px;background:var(--renk-mevzu);color:#fff;font-weight:700;font-size:.84rem;cursor:pointer;}

.sd-cevaplar-baslik{display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;}
.sd-cevaplar-baslik h3{margin:0;font-size:1.05rem;}
.sd-cevap-sayaci{font-size:.8rem;color:var(--renk-metin-soluk);font-weight:700;}

.sd-cevap-kart{background:var(--renk-yuzey);border:1px solid color-mix(in srgb,var(--renk-kenar) 55%,var(--renk-metin) 10%);border-left:3px solid var(--renk-hasen);border-radius:16px;padding:18px 20px;margin-bottom:14px;box-shadow:var(--golge-belirgin);transition:transform .16s,box-shadow .16s;}
.sd-cevap-kart:hover{transform:translateY(-2px);box-shadow:var(--golge-belirgin),0 0 0 1px color-mix(in srgb,var(--renk-hasen) 20%,transparent);}
.sd-cevap-icerik{font-size:.9rem;line-height:1.65;white-space:pre-wrap;margin-bottom:12px;}
.sd-cevap-alt{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;}
.sd-cevap-yazan{display:flex;align-items:center;gap:7px;font-size:.8rem;color:var(--renk-metin-soluk);}
.sd-cevap-yazan .av{width:24px;height:24px;border-radius:50%;background:color-mix(in srgb,var(--renk-hasen) 15%,transparent);color:var(--renk-hasen);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.7rem;}
.sd-begeni-dugme{display:inline-flex;align-items:center;gap:5px;padding:6px 12px;border-radius:999px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin-soluk);font-size:.78rem;font-weight:700;cursor:pointer;}
.sd-begeni-dugme.begenildi{background:var(--renk-vurgu-acik);color:var(--renk-vurgu-koyu);border-color:transparent;}

.sd-cevap-form-kutu{background:var(--renk-yuzey-alt);border:1px dashed var(--renk-kenar);border-radius:14px;padding:18px;margin-top:10px;}
.sd-cevap-form-kutu textarea{width:100%;padding:11px 14px;border-radius:10px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey);color:var(--renk-metin);font-size:.9rem;font-family:inherit;margin-bottom:10px;}
.sd-cevap-gonder{padding:11px 20px;border:none;border-radius:10px;background:linear-gradient(135deg,var(--renk-hasen),#1c5f8c);color:#fff;font-weight:700;font-size:.86rem;cursor:pointer;box-shadow:0 5px 14px color-mix(in srgb,var(--renk-hasen) 32%,transparent);}
.sd-kapali-not{text-align:center;padding:18px;color:var(--renk-metin-soluk);font-size:.86rem;font-style:italic;}
</style>

<div class="sd-sahne">
  <a class="sd-geri" href="<?= url('sosyal-alan/index.php') ?>">&larr; Sosyal Alan</a>

  <div class="sd-soru-kart">
    <div class="sd-ust-satir">
      <span class="sd-kategori-rozet" style="background:<?= forum_kategori_renk_css($kat['renk']) ?>;"><?= $kat['simge'] ?> <?= guvenli($kat['etiket']) ?></span>
      <?php if (!empty($soru['sabit'])): ?><span class="sd-kategori-rozet" style="background:var(--renk-altin);">📌 Sabit</span><?php endif; ?>
      <?php if (!empty($soru['kilitli'])): ?><span class="sd-kategori-rozet" style="background:var(--renk-metin-soluk);">🔒 Kilitli</span><?php endif; ?>
      <span class="sd-tarih"><?= guvenli(date('d.m.Y H:i', strtotime((string) $soru['olusturma_tarihi']))) ?></span>
    </div>
    <?php if ($sd_birlesik_hedef): ?>
      <div class="se-mesaj" style="padding:12px 16px;border-radius:12px;font-size:.86rem;margin-bottom:14px;font-weight:600;background:color-mix(in srgb,var(--renk-vurgu) 12%,transparent);border:1px solid color-mix(in srgb,var(--renk-vurgu) 35%,transparent);color:var(--renk-vurgu-koyu);">
        🔗 Bu soru, <a href="<?= url('sosyal-alan/soru_detay.php?id=' . (int) $sd_birlesik_hedef['id']) ?>" style="color:inherit;text-decoration:underline;font-weight:700;"><?= guvenli($sd_birlesik_hedef['baslik']) ?></a> sorusuyla birleştirildi. Yeni cevaplarınızı oradan ekleyebilirsiniz.
      </div>
    <?php endif; ?>
    <h1 class="sd-baslik"><?= guvenli($soru['baslik']) ?></h1>
    <div class="sd-icerik"><?= guvenli($soru['icerik']) ?></div>
    <div class="sd-yazan">
      <a href="<?= url('sayfalar/profil.php?k=' . urlencode($soru['kullanici_adi'])) ?>" style="display:flex;align-items:center;gap:8px;color:inherit;text-decoration:none;">
        <div class="av" style="overflow:hidden;">
          <?php if (!empty($soru['avatar_url'])): ?><img src="<?= guvenli($soru['avatar_url']) ?>" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:50%;"><?php else: ?><?= guvenli(mb_strtoupper(mb_substr($soru['kullanici_adi'], 0, 1, 'UTF-8'), 'UTF-8')) ?><?php endif; ?>
        </div>
        <b style="font-weight:700;"><?= guvenli($soru['kullanici_adi']) ?></b>
      </a>
      <span>sordu &middot; 👁️ <?= (int) $soru['goruntuleme_sayisi'] ?> görüntülenme</span>
    </div>

    <button type="button" class="sd-sikayet-dugme" data-sikayet-ac="sd-sikayet-soru">🚩 Bu soruyu şikayet et</button>
    <button type="button" class="sd-sikayet-dugme" style="margin-left:12px;" data-paylas data-link="<?= guvenli(site_url('sosyal-alan/soru_detay.php?id=' . (int) $soru_id)) ?>" data-baslik="<?= guvenli($soru['baslik']) ?>" data-metin="<?= guvenli(mb_substr((string) $soru['icerik'], 0, 200)) ?>">🔗 Paylaş</button>
    <div class="sd-sikayet-form" id="sd-sikayet-soru">
      <form method="post" action="<?= url('islemler/sikayet_gonder.php') ?>" style="display:flex;gap:8px;flex-wrap:wrap;width:100%;">
        <input type="hidden" name="icerik_tipi" value="soru">
        <input type="hidden" name="icerik_id" value="<?= $soru_id ?>">
        <input type="hidden" name="donus" value="<?= guvenli($donus_url) ?>">
        <?= sikayet_sebep_alanlari_html('soru') ?>
        <button type="submit">Gönder</button>
      </form>
    </div>
  </div>

  <?php if ($sd_herhangi_mod_yetkisi): ?>
  <div class="sd-soru-kart" style="padding:16px 20px;margin-bottom:24px;">
    <div style="font-weight:700;font-size:.86rem;margin-bottom:10px;color:var(--renk-metin-soluk);">🛡️ Moderatör İşlemleri</div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <?php if ($sd_yetki['kilitleme']): ?>
        <form method="post" action="<?= url('islemler/forum_soru_kilitle_islem.php') ?>">
          <input type="hidden" name="soru_id" value="<?= $soru_id ?>">
          <input type="hidden" name="donus" value="<?= guvenli($donus_url) ?>">
          <button type="submit" class="sd-begeni-dugme"><?= !empty($soru['kilitli']) ? '🔓 Kilidi Aç' : '🔒 Kilitle' ?></button>
        </form>
      <?php endif; ?>
      <?php if ($sd_yetki['sabitleme']): ?>
        <form method="post" action="<?= url('islemler/forum_soru_sabitle_islem.php') ?>">
          <input type="hidden" name="soru_id" value="<?= $soru_id ?>">
          <input type="hidden" name="donus" value="<?= guvenli($donus_url) ?>">
          <button type="submit" class="sd-begeni-dugme"><?= !empty($soru['sabit']) ? '📌 Sabitten Kaldır' : '📌 Sabitle' ?></button>
        </form>
      <?php endif; ?>
      <?php if ($sd_yetki['tasima']): ?>
        <form method="post" action="<?= url('islemler/forum_soru_tasi_islem.php') ?>" style="display:flex;gap:6px;align-items:center;">
          <input type="hidden" name="soru_id" value="<?= $soru_id ?>">
          <input type="hidden" name="donus" value="<?= guvenli($donus_url) ?>">
          <select name="kategori" style="padding:8px 10px;border-radius:8px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);font-size:.82rem;">
            <?php foreach ($sd_tum_kategoriler as $kod => $k2): ?>
              <option value="<?= guvenli($kod) ?>" <?= $kod === $soru['kategori'] ? 'selected' : '' ?>><?= $k2['simge'] ?> <?= guvenli($k2['etiket']) ?></option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="sd-begeni-dugme">📂 Taşı</button>
        </form>
      <?php endif; ?>
      <?php if ($sd_yetki['birlestirme'] && !$sd_birlesik_hedef): ?>
        <form method="post" action="<?= url('islemler/forum_soru_birlestir_islem.php') ?>" style="display:flex;gap:6px;align-items:center;">
          <input type="hidden" name="soru_id" value="<?= $soru_id ?>">
          <input type="hidden" name="donus" value="<?= guvenli($donus_url) ?>">
          <input type="number" name="hedef_soru_id" placeholder="Hedef soru no" required style="width:120px;padding:8px 10px;border-radius:8px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);font-size:.82rem;">
          <button type="submit" class="sd-begeni-dugme" onclick="return confirm('Bu soruyu belirttiğiniz soru ile birleştirmek istediğinize emin misiniz? Bu soru kilitlenecek ve hedef soruya yönlendirilecek.');">🔗 Birleştir</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>

  <div class="sd-cevaplar-baslik">
    <h3>Cevaplar</h3>
    <span class="sd-cevap-sayaci"><?= count($cevaplar) ?>/3</span>
  </div>

  <?php foreach ($cevaplar as $c): ?>
    <div class="sd-cevap-kart">
      <div class="sd-cevap-icerik"><?= guvenli($c['icerik']) ?></div>
      <div class="sd-cevap-alt">
        <a class="sd-cevap-yazan" href="<?= url('sayfalar/profil.php?k=' . urlencode($c['kullanici_adi'])) ?>" style="text-decoration:none;color:inherit;">
          <div class="av" style="overflow:hidden;">
            <?php if (!empty($c['avatar_url'])): ?><img src="<?= guvenli($c['avatar_url']) ?>" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:50%;"><?php else: ?><?= guvenli(mb_strtoupper(mb_substr($c['kullanici_adi'], 0, 1, 'UTF-8'), 'UTF-8')) ?><?php endif; ?>
          </div>
          <span><b><?= guvenli($c['kullanici_adi']) ?></b> &middot; <?= guvenli(date('d.m.Y H:i', strtotime((string) $c['olusturma_tarihi']))) ?></span>
        </a>
        <div style="display:flex;align-items:center;gap:8px;">
          <form method="post" action="<?= url('islemler/forum_begeni_islem.php') ?>">
            <input type="hidden" name="cevap_id" value="<?= (int) $c['id'] ?>">
            <input type="hidden" name="donus" value="<?= guvenli($donus_url) ?>">
            <button type="submit" class="sd-begeni-dugme <?= $c['ben_begendim_mi'] ? 'begenildi' : '' ?>">👍 <?= (int) $c['begeni_sayisi'] ?></button>
          </form>
          <button type="button" class="sd-sikayet-dugme" data-sikayet-ac="sd-sikayet-cevap-<?= (int) $c['id'] ?>" style="margin-top:0;">🚩</button>
        </div>
      </div>
      <div class="sd-sikayet-form" id="sd-sikayet-cevap-<?= (int) $c['id'] ?>">
        <form method="post" action="<?= url('islemler/sikayet_gonder.php') ?>" style="display:flex;gap:8px;flex-wrap:wrap;width:100%;">
          <input type="hidden" name="icerik_tipi" value="cevap">
          <input type="hidden" name="icerik_id" value="<?= (int) $c['id'] ?>">
          <input type="hidden" name="donus" value="<?= guvenli($donus_url) ?>">
          <?= sikayet_sebep_alanlari_html('cevap') ?>
          <button type="submit">Gönder</button>
        </form>
      </div>
    </div>
  <?php endforeach; ?>

  <?php if ($cevap_hata !== '' && isset($cevap_hata_mesajlari[$cevap_hata])): ?>
    <div class="se-mesaj" style="padding:12px 16px;border-radius:12px;font-size:.86rem;margin-bottom:14px;font-weight:600;background:color-mix(in srgb,var(--renk-mevzu) 12%,transparent);border:1px solid color-mix(in srgb,var(--renk-mevzu) 35%,transparent);color:var(--renk-mevzu);">⚠️ <?= guvenli($cevap_hata_mesajlari[$cevap_hata]) ?></div>
  <?php endif; ?>

  <?php if (!empty($soru['kilitli']) || $sd_birlesik_hedef): ?>
    <div class="sd-kapali-not">🔒 Bu soru kilitli, yeni cevap eklenemiyor.</div>
  <?php elseif ($cevap_hakki_var && !$ben_zaten_cevapladim): ?>
    <div class="sd-cevap-form-kutu">
      <form method="post" action="<?= url('islemler/cevap_ekle_islem.php') ?>">
        <input type="hidden" name="soru_id" value="<?= $soru_id ?>">
        <textarea name="icerik" rows="4" maxlength="3000" minlength="10" required placeholder="Cevabını yaz..."><?= guvenli((string) ($__taslak['icerik'] ?? '')) ?></textarea>
        <button type="submit" class="sd-cevap-gonder">Cevap Ver</button>
      </form>
    </div>
  <?php elseif ($ben_zaten_cevapladim): ?>
    <div class="sd-kapali-not">Bu soruyu zaten cevapladın.</div>
  <?php else: ?>
    <div class="sd-kapali-not">Bu soru en fazla cevap sayısına (3) ulaştı.</div>
  <?php endif; ?>
</div>

<script>
(function(){
  document.querySelectorAll('[data-sikayet-ac]').forEach(function(btn){
    btn.addEventListener('click', function(){
      var f = document.getElementById(btn.dataset.sikayetAc);
      if (f) { f.style.display = f.style.display === 'flex' ? 'none' : 'flex'; }
    });
  });
})();
</script>
<?php require __DIR__ . '/../dahil/sayfa_sonu.php'; ?>
