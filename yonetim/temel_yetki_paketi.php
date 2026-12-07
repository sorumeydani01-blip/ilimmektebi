<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';

$pdo = veritabani_baglan();
$benim_id = (int) ($_SESSION['kullanici_id'] ?? 0);

/**
 * "Temel Yetki Paketi"ni kimin yetkilerin otomatik açılacağını belirleyen bir
 * meta-ayar olduğu için (bir moderatöre temel_yetki verildiğinde bu listedeki
 * TÜM yetkiler otomatik sağlanır), bilinçli olarak SADECE admin'e açık —
 * moderator_atama yetkisi olan bir moderatör bile buraya müdahale edemez.
 */
if (!$benim_id || !kullanici_admin_mi($pdo, $benim_id)) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}

$basari = (string) ($_GET['basari'] ?? '');
$etiketler = yetki_etiketleri_getir();
$secili = temel_yetki_paketi_getir($pdo);

$aktif_sayfa = '';
$sayfa_basligi = 'Temel Yetki Paketi';
require __DIR__ . '/../dahil/sayfa_basi.php';
?>
<style>
.ty-sahne{max-width:780px;margin:0 auto;padding:40px 20px 64px;}
.ty-geri{display:inline-block;margin-bottom:16px;font-size:.86rem;color:var(--renk-metin-soluk);font-weight:600;text-decoration:none;}
.ty-ust h1{margin:0 0 6px;font-size:1.5rem;}
.ty-ust p{margin:0 0 22px;color:var(--renk-metin-soluk);font-size:.9rem;}
.ty-mesaj{padding:12px 16px;border-radius:12px;font-size:.86rem;margin-bottom:18px;font-weight:600;background:color-mix(in srgb,var(--renk-sahih) 12%,transparent);border:1px solid color-mix(in srgb,var(--renk-sahih) 35%,transparent);color:var(--renk-sahih);}
.ty-kart{background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:16px;box-shadow:var(--golge);padding:20px 22px;margin-bottom:18px;}
.ty-kart h3{margin:0 0 6px;font-size:1rem;}
.ty-kart p.ac{margin:0 0 16px;color:var(--renk-metin-soluk);font-size:.84rem;}
.ty-izgara{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:8px;margin-bottom:18px;}
.ty-oge{display:flex;align-items:center;gap:8px;font-size:.84rem;padding:9px 11px;border-radius:9px;background:var(--renk-yuzey-alt);cursor:help;}
.ty-oge.secili{background:var(--renk-vurgu-acik);border:1px solid var(--renk-vurgu);}
.ty-kaydet-dugme{padding:9px 18px;border:none;border-radius:9px;background:var(--renk-vurgu);color:#fff;font-weight:700;font-size:.84rem;cursor:pointer;}
</style>

<div class="ty-sahne">
  <a class="ty-geri" href="<?= url('yonetim/index.php') ?>">&larr; Yönetim Paneli</a>
  <div class="ty-ust">
    <h1>✅ Temel Yetki Paketi</h1>
    <p>"Soru Meydanı" (Şantiye Defteri) projesindeki <code>temelYetki</code> mantığının karşılığı: burada seçtiğin yetkiler, "✅ Temel Moderatör Yetkisi" kutusu işaretli HER moderatöre otomatik olarak verilir — her yeni moderatöre tek tek onlarca kutu işaretletmek yerine, hızlıca temel bir yetki tabanı kurmanı sağlar. Burada seçmediğin yetkiler yine eskisi gibi tek tek, moderatör bazında elle verilir.</p>
  </div>

  <?php if ($basari !== ''): ?><div class="ty-mesaj">✓ Temel yetki paketi güncellendi.</div><?php endif; ?>

  <div class="ty-kart">
    <h3>Pakete Dahil Yetkiler</h3>
    <p class="ac">Düşük riskli, genelde görüntüleme ağırlıklı yetkileri pakete eklemen önerilir (hesap silme, kalıcı yasaklama gibi hassas yetkileri pakete eklemek yerine elle vermen daha güvenli).</p>
    <form method="post" action="<?= url('islemler/temel_yetki_paketi_kaydet_islem.php') ?>">
      <div class="ty-izgara">
        <?php foreach ($etiketler as $sutun => [$ad, $simge, $aciklama]):
            $isaretli = in_array($sutun, $secili, true);
        ?>
          <label class="ty-oge<?= $isaretli ? ' secili' : '' ?>" title="<?= guvenli($aciklama) ?>">
            <input type="checkbox" name="yetki_<?= $sutun ?>" value="1" <?= $isaretli ? 'checked' : '' ?>>
            <?= $simge ?> <?= guvenli($ad) ?>
          </label>
        <?php endforeach; ?>
      </div>
      <button type="submit" class="ty-kaydet-dugme">Kaydet</button>
    </form>
  </div>
</div>
<?php require __DIR__ . '/../dahil/sayfa_sonu.php'; ?>
