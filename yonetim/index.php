<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';

$pdo = veritabani_baglan();
$kullanici_id = $_SESSION['kullanici_id'] ?? null;

if (!$kullanici_id || !oturum_yonetim_erisimi_var_mi($pdo, (int) $kullanici_id)) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}

$admin_mi = kullanici_admin_mi($pdo, (int) $kullanici_id);
$moderator_bilgisi = moderator_bilgisi_getir($pdo, (int) $kullanici_id);
$sikayet_yetkisi_var = moderator_yetkisi_var_mi($pdo, (int) $kullanici_id, 'sikayet_yonetme');
$bekleyen_sikayet_sayisi = $sikayet_yetkisi_var
    ? (int) $pdo->query("SELECT COUNT(*) FROM sikayetler WHERE durum = 'bekliyor' AND icerik_tipi NOT IN ('ayet','hadis')")->fetchColumn()
    : 0;

$okunmamis_iletisim_sayisi = $admin_mi
    ? (int) $pdo->query("SELECT COUNT(*) FROM iletisim_mesajlari WHERE okundu = 0 AND tur = 'iletisim'")->fetchColumn()
    : 0;

$gelen_oneri_sayisi = $admin_mi
    ? (int) $pdo->query("SELECT COUNT(*) FROM iletisim_mesajlari WHERE okundu = 0 AND tur = 'oneri'")->fetchColumn()
    : 0;

// Ayet/hadis şikayetleri artık ayrı yetkiyle (ayet_duzenleme / hadis_duzenleme)
// korunan kendi sayfasında — forum şikayet yetkisinden tamamen bağımsız.
$ayet_duzenleme_yetkisi_var = moderator_yetkisi_var_mi($pdo, (int) $kullanici_id, 'ayet_duzenleme');
$hadis_duzenleme_yetkisi_var = moderator_yetkisi_var_mi($pdo, (int) $kullanici_id, 'hadis_duzenleme');
$icerik_sikayet_yetkisi_var = $admin_mi || $ayet_duzenleme_yetkisi_var || $hadis_duzenleme_yetkisi_var;
if ($icerik_sikayet_yetkisi_var) {
    $icerik_tipleri = [];
    if ($admin_mi || $ayet_duzenleme_yetkisi_var) { $icerik_tipleri[] = 'ayet'; }
    if ($admin_mi || $hadis_duzenleme_yetkisi_var) { $icerik_tipleri[] = 'hadis'; }
    $yt = implode(',', array_fill(0, count($icerik_tipleri), '?'));
    $ic = $pdo->prepare("SELECT COUNT(*) FROM sikayetler WHERE durum = 'bekliyor' AND icerik_tipi IN ($yt)");
    $ic->execute($icerik_tipleri);
    $bekleyen_icerik_sikayet_sayisi = (int) $ic->fetchColumn();
} else {
    $bekleyen_icerik_sikayet_sayisi = 0;
}

$etiketler = [
    'ayet_duzenleme'            => ['Ayet Düzenleme', '📖'],
    'hadis_duzenleme'           => ['Hadis Düzenleme', '🕌'],
    'alim_duzenleme'            => ['Alim Düzenleme', '🖋️'],
    'sikayet_yonetme'           => ['Şikayet Yönetme', '🚩'],
    'kullanici_hesabi_silme'    => ['Hesap Silme', '🗑️'],
    'moderator_atama'           => ['Moderatör Atama', '🧭'],
    'istatistik_gorme'          => ['İstatistik Görme', '📊'],
    'forum_moderasyonu'         => ['Forum Moderasyonu', '💬'],
    'moderator_korumasini_asma' => ['Koruma Aşma', '🛡️'],
];

$aktif_sayfa = '';
$sayfa_basligi = 'Yönetim Paneli';
require __DIR__ . '/../dahil/sayfa_basi.php';
?>
<style>
.yonetim-sahne{max-width:860px;margin:0 auto;padding:48px 20px 64px;}
.yonetim-ust{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:28px;}
.yonetim-ust h1{margin:0 0 6px;font-size:1.6rem;}
.yonetim-ust p{margin:0;color:var(--renk-metin-soluk);font-size:.92rem;}
.rol-rozet{display:inline-flex;align-items:center;gap:6px;padding:6px 16px;border-radius:999px;font-weight:700;font-size:.85rem;white-space:nowrap;}
.rol-rozet.admin{background:linear-gradient(135deg,var(--renk-vurgu),var(--renk-vurgu-koyu));color:#fff;}
.rol-rozet.moderator{background:var(--renk-altin-acik);color:var(--renk-altin);border:1px solid color-mix(in srgb,var(--renk-altin) 40%,transparent);}
.yonetim-izgara{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:14px;margin-bottom:32px;}
.yetki-karti{background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:14px;padding:16px;display:flex;align-items:center;gap:12px;box-shadow:var(--golge);}
.yetki-karti .simge{font-size:1.4rem;width:40px;height:40px;border-radius:10px;background:var(--renk-vurgu-acik);display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.yetki-karti .ad{font-size:.88rem;font-weight:600;}
.yonetim-bolum{background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:16px;padding:24px;margin-bottom:16px;}
.yonetim-bolum h3{margin:0 0 6px;font-size:1rem;}
.yonetim-bolum p{margin:0;color:var(--renk-metin-soluk);font-size:.88rem;}
.yonetim-bolum .yakinda{display:inline-block;margin-top:10px;font-size:.76rem;font-weight:700;color:var(--renk-altin);background:var(--renk-altin-acik);padding:3px 10px;border-radius:999px;}
.yonetim-bolum-link{display:block;text-decoration:none;color:inherit;transition:border-color .15s,transform .12s;}
.yonetim-bolum-link:hover{border-color:var(--renk-vurgu);transform:translateY(-1px);}
.yonetim-sikayet-rozet{display:inline-block;margin-top:10px;font-size:.76rem;font-weight:700;color:#fff;background:linear-gradient(135deg,var(--renk-mevzu),#7a2626);padding:3px 12px;border-radius:999px;}
.yonetim-sikayet-rozet.sifir{color:var(--renk-sahih);background:color-mix(in srgb,var(--renk-sahih) 14%,transparent);}
</style>

<div class="yonetim-sahne">
  <div class="yonetim-ust">
    <div>
      <h1>Yönetim Paneli</h1>
      <p>Hoş geldin, <b><?= guvenli($_SESSION['kullanici_adi'] ?? '') ?></b></p>
    </div>
    <span class="rol-rozet <?= $admin_mi ? 'admin' : 'moderator' ?>"><?= $admin_mi ? '👑 Admin' : '🛡️ Moderatör' ?></span>
  </div>

  <?php if ($admin_mi): ?>
    <div class="yonetim-bolum">
      <h3>Tüm yetkilere sahipsin</h3>
      <p>Admin olarak sitedeki her işlemi yapabilirsin; moderatörlere yetki atayabilirsin.</p>
    </div>
  <?php elseif ($moderator_bilgisi): ?>
    <div class="yonetim-izgara">
      <?php foreach ($etiketler as $sutun => [$ad, $simge]): if (!empty($moderator_bilgisi[$sutun])): ?>
        <div class="yetki-karti">
          <div class="simge"><?= $simge ?></div>
          <div class="ad"><?= guvenli($ad) ?></div>
        </div>
      <?php endif; endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($sikayet_yetkisi_var): ?>
    <a class="yonetim-bolum yonetim-bolum-link" href="<?= url('yonetim/sikayetler.php') ?>">
      <h3>🚩 Şikayetler</h3>
      <p>Kullanıcıların bildirdiği forum (soru/cevap) ve kullanıcı şikayetlerini incele ve sonuçlandır.</p>
      <span class="yonetim-sikayet-rozet <?= $bekleyen_sikayet_sayisi === 0 ? 'sifir' : '' ?>">
        <?= $bekleyen_sikayet_sayisi === 0 ? '✓ Bekleyen yok' : $bekleyen_sikayet_sayisi . ' bekleyen şikayet' ?>
      </span>
    </a>
  <?php endif; ?>
  <?php if ($icerik_sikayet_yetkisi_var): ?>
    <a class="yonetim-bolum yonetim-bolum-link" href="<?= url('yonetim/icerik_sikayetleri.php') ?>">
      <h3>📖 Ayet/Hadis Şikayetleri</h3>
      <p>Kullanıcıların bildirdiği ayet ve hadis içerik şikayetlerini incele ve sonuçlandır.</p>
      <span class="yonetim-sikayet-rozet <?= $bekleyen_icerik_sikayet_sayisi === 0 ? 'sifir' : '' ?>">
        <?= $bekleyen_icerik_sikayet_sayisi === 0 ? '✓ Bekleyen yok' : $bekleyen_icerik_sikayet_sayisi . ' bekleyen şikayet' ?>
      </span>
    </a>
  <?php endif; ?>
  <?php if ($admin_mi || moderator_yetkisi_var_mi($pdo, (int) $kullanici_id, 'forum_moderasyonu')): ?>
    <a class="yonetim-bolum yonetim-bolum-link" href="<?= url('yonetim/forum_kategorileri.php') ?>">
      <h3>🗂️ Forum Kategorileri</h3>
      <p>Soru sorarken seçilebilen kategorileri ekle, pasife al veya sil.</p>
    </a>
  <?php endif; ?>
  <?php if ($admin_mi || moderator_yetkisi_var_mi($pdo, (int) $kullanici_id, 'forum_moderasyonu')): ?>
    <a class="yonetim-bolum yonetim-bolum-link" href="<?= url('yonetim/kelime_filtresi.php') ?>">
      <h3>🛡️ Kelime Filtresi</h3>
      <p>Soru, cevap ve yorumlarda paylaşılmasını istemediğin kelimeleri toplu olarak ekle.</p>
    </a>
  <?php endif; ?>
  <?php if ($admin_mi): ?>
    <a class="yonetim-bolum yonetim-bolum-link" href="<?= url('yonetim/rutbeler.php') ?>">
      <h3>🎖️ Rütbeler</h3>
      <p>Kullanıcıların puanla otomatik kazandığı rütbe eşiklerini düzenle.</p>
    </a>
  <?php endif; ?>
  <?php if ($admin_mi || moderator_yetkisi_var_mi($pdo, (int) $kullanici_id, 'moderator_atama')): ?>
    <a class="yonetim-bolum yonetim-bolum-link" href="<?= url('yonetim/moderatorler.php') ?>">
      <h3>🧭 Moderatör Atama</h3>
      <p>Kullanıcıları moderatör yap, yetkilerini düzenle veya moderatörlükten çıkar.</p>
    </a>
  <?php endif; ?>
  <?php if ($admin_mi): ?>
    <a class="yonetim-bolum yonetim-bolum-link" href="<?= url('yonetim/temel_yetki_paketi.php') ?>">
      <h3>✅ Tüm Yetkiler</h3>
      <p>Sistemdeki tüm moderatör yetkilerini (açıklamalarıyla) gör ve "Temel Yetki Paketi"ne hangilerinin dahil olduğunu düzenle.</p>
    </a>
  <?php endif; ?>
  <?php if ($admin_mi || moderator_yetkisi_var_mi($pdo, (int) $kullanici_id, 'kullanici_hesabi_silme')): ?>
    <a class="yonetim-bolum yonetim-bolum-link" href="<?= url('yonetim/kullanicilar.php') ?>">
      <h3>👥 Kullanıcılar</h3>
      <p>Kayıtlı kullanıcıları ara, hesap durumunu aktif/pasif yap.</p>
    </a>
  <?php endif; ?>
  <?php if ($admin_mi || moderator_yetkisi_var_mi($pdo, (int) $kullanici_id, 'istatistik_gorme')): ?>
    <a class="yonetim-bolum yonetim-bolum-link" href="<?= url('yonetim/istatistikler.php') ?>">
      <h3>📊 İstatistikler</h3>
      <p>Site geneli kullanıcı, forum ve içerik sayıları.</p>
    </a>
  <?php endif; ?>
  <?php if ($admin_mi): ?>
    <a class="yonetim-bolum yonetim-bolum-link" href="<?= url('yonetim/iletisim_mesajlari.php') ?>">
      <h3>✉️ İletişim Mesajları</h3>
      <p>İletişim formundan gelen soru ve hata bildirimlerini gör.</p>
      <span class="yonetim-sikayet-rozet <?= $okunmamis_iletisim_sayisi === 0 ? 'sifir' : '' ?>">
        <?= $okunmamis_iletisim_sayisi === 0 ? '✓ Okunmamış yok' : $okunmamis_iletisim_sayisi . ' okunmamış mesaj' ?>
      </span>
    </a>
  <?php endif; ?>
  <?php if ($admin_mi): ?>
    <a class="yonetim-bolum yonetim-bolum-link" href="<?= url('yonetim/oneriler.php') ?>">
      <h3>💡 Öneriler</h3>
      <p>"Öneri Yap" formundan gelen içerik/özellik önerilerini incele.</p>
      <span class="yonetim-sikayet-rozet <?= $gelen_oneri_sayisi === 0 ? 'sifir' : '' ?>">
        <?= $gelen_oneri_sayisi === 0 ? '✓ Bekleyen yok' : $gelen_oneri_sayisi . ' gelen öneri' ?>
      </span>
    </a>
  <?php endif; ?>
  <?php if ($admin_mi): ?>
    <a class="yonetim-bolum yonetim-bolum-link" href="<?= url('yonetim/islem_gecmisi.php') ?>">
      <h3>📜 İşlem Geçmişi</h3>
      <p>Tüm admin/moderatör eylemlerinin tam kaydı — kim, neyi, ne zaman yaptı.</p>
    </a>
  <?php endif; ?>
  <?php if ($admin_mi || moderator_yetkisi_var_mi($pdo, (int) $kullanici_id, 'icerik_geri_getirme')): ?>
    <a class="yonetim-bolum yonetim-bolum-link" href="<?= url('yonetim/silinen_icerikler.php') ?>">
      <h3>🗑️ Silinen İçerikler</h3>
      <p>Silinen forum soru/cevapları, silinme nedenlerini gör ve geri getir.</p>
    </a>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../dahil/sayfa_sonu.php'; ?>
