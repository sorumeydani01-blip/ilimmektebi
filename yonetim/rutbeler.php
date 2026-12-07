<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';

$pdo = veritabani_baglan();
$kullanici_id = $_SESSION['kullanici_id'] ?? null;

// Rütbe eşikleri tüm site genelindeki puan ekonomisini etkiler — admin veya 'rutbe_yonetme' yetkili moderatör düzenleyebilir.
if (!$kullanici_id || !(kullanici_admin_mi($pdo, (int) $kullanici_id) || moderator_yetkisi_var_mi($pdo, (int) $kullanici_id, 'rutbe_yonetme'))) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}

$hata = (string) ($_GET['hata'] ?? '');
$basari = (string) ($_GET['basari'] ?? '');
$hata_mesajlari = [
    'gecersiz' => 'Girilen bilgiler geçersiz (isim boş olamaz, min puan max puandan büyük olamaz).',
    'tekrar'   => 'Bu isimde bir rütbe zaten var.',
    'kullanimda' => 'Bu puan aralığında kullanıcılar var, önce onları başka bir rütbeye taşımadan silinemez.',
    'modtekrar' => 'Bu isimde bir moderatör rütbesi zaten var.',
    'modgecersiz' => 'İsim boş olamaz.',
    'modkullanimda' => 'Bu rütbe şu an bir veya daha fazla moderatöre atanmış durumda, önce onları başka bir rütbeye taşımadan silinemez.',
];

$rutbeler = $pdo->query('SELECT * FROM rutbeler ORDER BY sira_no ASC, min_puan ASC')->fetchAll();
$moderator_rutbeleri = $pdo->query('SELECT * FROM moderator_rutbeleri ORDER BY sira_no ASC, id ASC')->fetchAll();

$aktif_sayfa = '';
$sayfa_basligi = 'Rütbeler';
require __DIR__ . '/../dahil/sayfa_basi.php';
?>
<style>
.rt-sahne{max-width:780px;margin:0 auto;padding:40px 20px 64px;}
.rt-geri{display:inline-block;margin-bottom:16px;font-size:.86rem;color:var(--renk-metin-soluk);font-weight:600;text-decoration:none;}
.rt-ust h1{margin:0 0 6px;font-size:1.5rem;}
.rt-ust p{margin:0 0 22px;color:var(--renk-metin-soluk);font-size:.9rem;}
.rt-mesaj{padding:12px 16px;border-radius:12px;font-size:.86rem;margin-bottom:18px;font-weight:600;}
.rt-mesaj.hata{background:color-mix(in srgb,var(--renk-mevzu) 12%,transparent);border:1px solid color-mix(in srgb,var(--renk-mevzu) 35%,transparent);color:var(--renk-mevzu);}
.rt-mesaj.basari{background:color-mix(in srgb,var(--renk-sahih) 12%,transparent);border:1px solid color-mix(in srgb,var(--renk-sahih) 35%,transparent);color:var(--renk-sahih);}
.rt-kart{background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:16px;box-shadow:var(--golge);padding:20px 22px;margin-bottom:16px;}
.rt-kart h3{margin:0 0 14px;font-size:1rem;}
.rt-satir{display:grid;grid-template-columns:1.1fr .85fr .85fr .85fr auto;gap:10px;align-items:center;padding:10px 0;border-bottom:1px solid var(--renk-kenar);}
.rt-satir:last-child{border-bottom:none;}
.rt-satir-bas{font-size:.72rem;font-weight:700;color:var(--renk-metin-soluk);text-transform:uppercase;letter-spacing:.03em;padding-bottom:8px;border-bottom:1px solid var(--renk-kenar);}
.rt-satir input,.rt-satir select{width:100%;padding:7px 9px;border-radius:8px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);font-size:.84rem;font-family:inherit;}
.rt-kaydet{padding:7px 14px;border:none;border-radius:8px;background:var(--renk-vurgu);color:#fff;font-weight:700;font-size:.78rem;cursor:pointer;white-space:nowrap;}
.rt-sil{background:none;border:none;color:var(--renk-mevzu);font-size:.76rem;font-weight:700;cursor:pointer;padding:4px 6px;}
.rt-ekle-form{display:grid;grid-template-columns:1.1fr .85fr .85fr .85fr auto;gap:10px;align-items:end;}
.rt-ekle-dugme{padding:9px 16px;border:none;border-radius:9px;background:linear-gradient(135deg,var(--renk-vurgu),var(--renk-vurgu-koyu));color:#fff;font-weight:700;font-size:.82rem;cursor:pointer;white-space:nowrap;}
.rt-not{font-size:.78rem;color:var(--renk-metin-soluk);margin-top:10px;}
@media (max-width:640px){
  .rt-sahne{padding:28px 14px 48px;}
  .rt-satir,.rt-ekle-form{grid-template-columns:1fr !important;gap:8px;}
  .rt-satir-bas{display:none;}
  .rt-satir{padding:14px 0;}
  .rt-satir span[style]{justify-content:flex-start !important;}
}
</style>

<div class="rt-sahne">
  <a class="rt-geri" href="<?= url('yonetim/index.php') ?>">&larr; Yönetim Paneli</a>
  <div class="rt-ust">
    <h1>🎖️ Rütbeler</h1>
    <p>Kullanıcıların puanına göre otomatik kazandığı rütbeler ve puan eşikleri. Admin/moderatör rütbeleri buradan değil "Moderatör Atama" sayfasından yönetilir.</p>
  </div>

  <?php if ($hata !== ''): ?><div class="rt-mesaj hata">⚠️ <?= guvenli($hata_mesajlari[$hata] ?? 'Bir şeyler ters gitti.') ?></div><?php endif; ?>
  <?php if ($basari !== ''): ?><div class="rt-mesaj basari">✓ İşlem tamamlandı.</div><?php endif; ?>

  <div class="rt-kart">
    <h3>Mevcut Rütbeler</h3>
    <div class="rt-satir rt-satir-bas"><span>İsim</span><span>Min Puan</span><span>Max Puan</span><span>Renk Kodu</span><span></span></div>
    <?php foreach ($rutbeler as $r): ?>
      <form class="rt-satir" method="post" action="<?= url('islemler/rutbe_guncelle_islem.php') ?>" onsubmit="return !event.submitter || event.submitter.name !== 'sil' || confirm('&quot;<?= guvenli($r['isim']) ?>&quot; rütbesini silmek istediğine emin misin?');">
        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
        <input type="text" name="isim" value="<?= guvenli($r['isim']) ?>" maxlength="50" required>
        <input type="number" name="min_puan" value="<?= (int) $r['min_puan'] ?>" min="0" required>
        <input type="number" name="max_puan" value="<?= guvenli((string) ($r['max_puan'] ?? '')) ?>" min="0" placeholder="sınırsız">
        <input type="text" name="renk_kodu" value="<?= guvenli((string) $r['renk_kodu']) ?>" maxlength="30" placeholder="ör. yesil">
        <span style="display:flex;gap:6px;">
          <button type="submit" class="rt-kaydet">Kaydet</button>
          <button type="submit" name="sil" value="1" formaction="<?= url('islemler/rutbe_sil_islem.php') ?>" class="rt-sil">Sil</button>
        </span>
      </form>
    <?php endforeach; ?>
    <p class="rt-not">Not: Puan aralıkları arasında boşluk bırakma — her kullanıcının bir rütbeye denk gelmesi için aralıklar birbirini takip etmeli (ör. 0-99, 100-499, 500+).</p>
  </div>

  <div class="rt-kart">
    <h3>Yeni Rütbe Ekle</h3>
    <form class="rt-ekle-form" method="post" action="<?= url('islemler/rutbe_ekle_islem.php') ?>">
      <div><label style="display:block;font-size:.72rem;color:var(--renk-metin-soluk);margin-bottom:4px;">İsim</label><input type="text" name="isim" maxlength="50" required placeholder="ör. hafiz"></div>
      <div><label style="display:block;font-size:.72rem;color:var(--renk-metin-soluk);margin-bottom:4px;">Min Puan</label><input type="number" name="min_puan" min="0" required></div>
      <div><label style="display:block;font-size:.72rem;color:var(--renk-metin-soluk);margin-bottom:4px;">Max Puan</label><input type="number" name="max_puan" min="0" placeholder="sınırsız"></div>
      <div><label style="display:block;font-size:.72rem;color:var(--renk-metin-soluk);margin-bottom:4px;">Renk Kodu</label><input type="text" name="renk_kodu" maxlength="30" placeholder="ör. yesil"></div>
      <button type="submit" class="rt-ekle-dugme">➕ Ekle</button>
    </form>
  </div>

  <div class="rt-ust" style="margin-top:36px;">
    <h1 style="font-size:1.2rem;">🧭 Moderatör Rütbeleri</h1>
    <p>Moderatörlere "Moderatör Atama" sayfasından atanabilen ünvan listesi (ör. Temel Moderatör, Kıdemli Moderatör). Bunlar puanla değil, admin'in elle atamasıyla kazanılır.</p>
  </div>
  <div class="rt-kart">
    <h3>Mevcut Moderatör Rütbeleri</h3>
    <div class="rt-satir rt-satir-bas" style="grid-template-columns:1.5fr .8fr auto;"><span>İsim</span><span>Sıra</span><span></span></div>
    <?php foreach ($moderator_rutbeleri as $mr): ?>
      <form class="rt-satir" style="grid-template-columns:1.5fr .8fr auto;" method="post" action="<?= url('islemler/moderator_rutbe_guncelle_islem.php') ?>" onsubmit="return !event.submitter || event.submitter.name !== 'sil' || confirm('&quot;<?= guvenli($mr['isim']) ?>&quot; moderatör rütbesini silmek istediğine emin misin?');">
        <input type="hidden" name="id" value="<?= (int) $mr['id'] ?>">
        <input type="text" name="isim" value="<?= guvenli($mr['isim']) ?>" maxlength="50" required>
        <input type="number" name="sira_no" value="<?= (int) $mr['sira_no'] ?>">
        <span style="display:flex;gap:6px;">
          <button type="submit" class="rt-kaydet">Kaydet</button>
          <button type="submit" name="sil" value="1" formaction="<?= url('islemler/moderator_rutbe_sil_islem.php') ?>" class="rt-sil">Sil</button>
        </span>
      </form>
    <?php endforeach; ?>
    <?php if (!$moderator_rutbeleri): ?><p class="rt-not">Henüz hiç moderatör rütbesi yok.</p><?php endif; ?>
  </div>
  <div class="rt-kart">
    <h3>Yeni Moderatör Rütbesi Ekle</h3>
    <form class="rt-ekle-form" style="grid-template-columns:1.5fr .8fr auto;" method="post" action="<?= url('islemler/moderator_rutbe_ekle_islem.php') ?>">
      <div><label style="display:block;font-size:.72rem;color:var(--renk-metin-soluk);margin-bottom:4px;">İsim</label><input type="text" name="isim" maxlength="50" required placeholder="ör. kidemli_moderator"></div>
      <div><label style="display:block;font-size:.72rem;color:var(--renk-metin-soluk);margin-bottom:4px;">Sıra</label><input type="number" name="sira_no" value="0"></div>
      <button type="submit" class="rt-ekle-dugme">➕ Ekle</button>
    </form>
  </div>
</div>
<?php require __DIR__ . '/../dahil/sayfa_sonu.php'; ?>
