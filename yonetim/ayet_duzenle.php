<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';

$pdo = veritabani_baglan();
$benim_id = (int) ($_SESSION['kullanici_id'] ?? 0);

// Ayet içeriğini düzenleme yetkisi ayrı ve özeldir — admin veya özellikle
// 'ayet_duzenleme' yetkisi verilmiş moderatör dışında KİMSE bu sayfayı göremez.
if (!$benim_id || !(kullanici_admin_mi($pdo, $benim_id) || moderator_yetkisi_var_mi($pdo, $benim_id, 'ayet_duzenleme'))) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}

$ayet_id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    'SELECT a.*, s.isim_turkce, s.sira_no FROM ayetler a JOIN sureler s ON s.id = a.sure_id WHERE a.id = ? LIMIT 1'
);
$stmt->execute([$ayet_id]);
$ayet = $stmt->fetch();

if (!$ayet) {
    header('Location: ' . url('sayfalar/kuran/sureler.php'));
    exit;
}

$ayet_detay_link = url('sayfalar/kuran/ayet_detay.php?id=' . $ayet_id);

$aktif_sayfa = '';
$sayfa_basligi = $ayet['isim_turkce'] . ' ' . (int) $ayet['sira_no'] . ':' . (int) $ayet['ayet_no'] . ' — Düzenle';
require __DIR__ . '/../dahil/sayfa_basi.php';
?>
<style>
.ayd-sahne{max-width:680px;margin:0 auto;padding:40px 20px 64px;}
.ayd-geri{display:inline-block;margin-bottom:16px;font-size:.86rem;color:var(--renk-metin-soluk);font-weight:600;text-decoration:none;}
.ayd-ust h1{margin:0 0 6px;font-size:1.3rem;}
.ayd-ust p{margin:0 0 22px;color:var(--renk-metin-soluk);font-size:.88rem;}
.ayd-kart{background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:16px;box-shadow:var(--golge);padding:22px 24px;}
.ayd-etiket{display:block;font-size:.8rem;font-weight:700;color:var(--renk-metin-soluk);margin:14px 0 6px;}
.ayd-etiket:first-of-type{margin-top:0;}
.ayd-kart textarea,.ayd-kart input[type=text]{width:100%;padding:11px 13px;border-radius:10px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);font-size:.92rem;font-family:inherit;box-sizing:border-box;resize:vertical;}
.ayd-kart textarea[dir=rtl]{font-family:'Scheherazade New','Traditional Arabic',serif;font-size:1.3rem;line-height:2;}
.ayd-kaydet{margin-top:18px;padding:11px 22px;border:none;border-radius:10px;background:linear-gradient(135deg,var(--renk-sahih),#145c38);color:#fff;font-weight:700;font-size:.9rem;cursor:pointer;}
.ayd-mesaj{padding:11px 15px;border-radius:10px;font-size:.86rem;margin-bottom:18px;font-weight:600;background:color-mix(in srgb,var(--renk-sahih) 12%,transparent);border:1px solid color-mix(in srgb,var(--renk-sahih) 35%,transparent);color:var(--renk-sahih);}
.ayd-mesaj.hata{background:color-mix(in srgb,var(--renk-mevzu) 12%,transparent);border-color:color-mix(in srgb,var(--renk-mevzu) 35%,transparent);color:var(--renk-mevzu);}
</style>

<div class="ayd-sahne">
  <a class="ayd-geri" href="<?= $ayet_detay_link ?>">&larr; Ayete dön</a>
  <div class="ayd-ust">
    <h1>✏️ <?= guvenli($ayet['isim_turkce']) ?> Sûresi <?= (int) $ayet['sira_no'] ?>:<?= (int) $ayet['ayet_no'] ?> — Düzenle</h1>
    <p>Bu alanları değiştirip kaydettiğinde doğrudan canlı yayına geçer.</p>
  </div>

  <?php if (isset($_GET['basarili'])): ?><div class="ayd-mesaj">✅ Kaydedildi.</div><?php endif; ?>
  <?php if (($_GET['hata'] ?? '') === 'gecersiz'): ?><div class="ayd-mesaj hata">⚠️ Meal alanı boş bırakılamaz.</div><?php endif; ?>

  <div class="ayd-kart">
    <form method="post" action="<?= url('islemler/ayet_duzenle_islem.php') ?>">
      <input type="hidden" name="ayet_id" value="<?= (int) $ayet['id'] ?>">
      <input type="hidden" name="donus" value="<?= guvenli(url('yonetim/ayet_duzenle.php?id=' . $ayet_id)) ?>">
      <label class="ayd-etiket">Arapça Metin</label>
      <textarea name="arapca_metin" rows="2" dir="rtl"><?= guvenli((string) ($ayet['arapca_metin'] ?? '')) ?></textarea>
      <label class="ayd-etiket">Transkripsiyon</label>
      <textarea name="transkripsiyon" rows="2"><?= guvenli((string) ($ayet['transkripsiyon'] ?? '')) ?></textarea>
      <label class="ayd-etiket">Meal</label>
      <textarea name="meal" rows="5" required><?= guvenli((string) $ayet['meal']) ?></textarea>
      <button type="submit" class="ayd-kaydet">💾 Kaydet</button>
    </form>
  </div>
</div>
<?php require __DIR__ . '/../dahil/sayfa_sonu.php'; ?>
