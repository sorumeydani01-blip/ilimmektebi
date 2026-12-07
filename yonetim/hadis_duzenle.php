<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';

$pdo = veritabani_baglan();
$benim_id = (int) ($_SESSION['kullanici_id'] ?? 0);

// Hadis içeriğini düzenleme yetkisi ayrı ve özeldir — admin veya özellikle
// 'hadis_duzenleme' yetkisi verilmiş moderatör dışında KİMSE bu sayfayı göremez.
if (!$benim_id || !(kullanici_admin_mi($pdo, $benim_id) || moderator_yetkisi_var_mi($pdo, $benim_id, 'hadis_duzenleme'))) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}

$hadis_id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    'SELECT h.*, hk.isim AS kaynak_isim FROM hadisler h JOIN hadis_kaynaklari hk ON hk.id = h.kaynak_id WHERE h.id = ? LIMIT 1'
);
$stmt->execute([$hadis_id]);
$hadis = $stmt->fetch();

if (!$hadis) {
    header('Location: ' . url('sayfalar/hadis/index.php'));
    exit;
}

$hadis_detay_link = url('sayfalar/hadis/detay.php?id=' . $hadis_id);
$derece_secenekleri = ['' => '—', 'Sahih' => 'Sahih', 'Hasen' => 'Hasen', 'Zayıf' => 'Zayıf', 'Mevzu' => 'Mevzu'];

$aktif_sayfa = '';
$sayfa_basligi = $hadis['kaynak_isim'] . ' — Hadis ' . $hadis['hadis_no'] . ' — Düzenle';
require __DIR__ . '/../dahil/sayfa_basi.php';
?>
<style>
.hdd-sahne{max-width:680px;margin:0 auto;padding:40px 20px 64px;}
.hdd-geri{display:inline-block;margin-bottom:16px;font-size:.86rem;color:var(--renk-metin-soluk);font-weight:600;text-decoration:none;}
.hdd-ust h1{margin:0 0 6px;font-size:1.3rem;}
.hdd-ust p{margin:0 0 22px;color:var(--renk-metin-soluk);font-size:.88rem;}
.hdd-kart{background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:16px;box-shadow:var(--golge);padding:22px 24px;}
.hdd-etiket{display:block;font-size:.8rem;font-weight:700;color:var(--renk-metin-soluk);margin:14px 0 6px;}
.hdd-etiket:first-of-type{margin-top:0;}
.hdd-kart textarea,.hdd-kart input[type=text],.hdd-kart select{width:100%;padding:11px 13px;border-radius:10px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);font-size:.92rem;font-family:inherit;box-sizing:border-box;resize:vertical;}
.hdd-kart textarea[dir=rtl]{font-family:'Scheherazade New','Traditional Arabic',serif;font-size:1.3rem;line-height:2;}
.hdd-kaydet{margin-top:18px;padding:11px 22px;border:none;border-radius:10px;background:linear-gradient(135deg,var(--renk-sahih),#145c38);color:#fff;font-weight:700;font-size:.9rem;cursor:pointer;}
.hdd-mesaj{padding:11px 15px;border-radius:10px;font-size:.86rem;margin-bottom:18px;font-weight:600;background:color-mix(in srgb,var(--renk-sahih) 12%,transparent);border:1px solid color-mix(in srgb,var(--renk-sahih) 35%,transparent);color:var(--renk-sahih);}
.hdd-mesaj.hata{background:color-mix(in srgb,var(--renk-mevzu) 12%,transparent);border-color:color-mix(in srgb,var(--renk-mevzu) 35%,transparent);color:var(--renk-mevzu);}
</style>

<div class="hdd-sahne">
  <a class="hdd-geri" href="<?= $hadis_detay_link ?>">&larr; Hadise dön</a>
  <div class="hdd-ust">
    <h1>✏️ <?= guvenli($hadis['kaynak_isim']) ?> — Hadis <?= guvenli($hadis['hadis_no']) ?> — Düzenle</h1>
    <p>Bu alanları değiştirip kaydettiğinde doğrudan canlı yayına geçer.</p>
  </div>

  <?php if (isset($_GET['basarili'])): ?><div class="hdd-mesaj">✅ Kaydedildi.</div><?php endif; ?>
  <?php if (($_GET['hata'] ?? '') === 'gecersiz'): ?><div class="hdd-mesaj hata">⚠️ Türkçe metin alanı boş bırakılamaz.</div><?php endif; ?>

  <div class="hdd-kart">
    <form method="post" action="<?= url('islemler/hadis_duzenle_islem.php') ?>">
      <input type="hidden" name="hadis_id" value="<?= (int) $hadis['id'] ?>">
      <input type="hidden" name="donus" value="<?= guvenli(url('yonetim/hadis_duzenle.php?id=' . $hadis_id)) ?>">
      <label class="hdd-etiket">Arapça Metin</label>
      <textarea name="arapca_metin" rows="2" dir="rtl"><?= guvenli((string) ($hadis['arapca_metin'] ?? '')) ?></textarea>
      <label class="hdd-etiket">Türkçe Metin</label>
      <textarea name="turkce_metin" rows="5" required><?= guvenli((string) $hadis['turkce_metin']) ?></textarea>
      <label class="hdd-etiket">Râvi</label>
      <input type="text" name="ravi" value="<?= guvenli((string) ($hadis['ravi'] ?? '')) ?>">
      <label class="hdd-etiket">Derece</label>
      <select name="derece">
        <?php foreach ($derece_secenekleri as $deger => $etiket): ?>
          <option value="<?= guvenli($deger) ?>" <?= ($hadis['derece'] ?? '') === $deger ? 'selected' : '' ?>><?= guvenli($etiket) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="hdd-kaydet">💾 Kaydet</button>
    </form>
  </div>
</div>
<?php require __DIR__ . '/../dahil/sayfa_sonu.php'; ?>
