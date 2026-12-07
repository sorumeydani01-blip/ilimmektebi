<?php
declare(strict_types=1);

/**
 * Tüm sayfalarda sağ-alt köşede sabit duran, açılır/kapanır Yönetim Paneli
 * kısayol düğmesi. Sadece admin/aktif moderatör olan oturumlar için görünür.
 * dahil/sayfa_sonu.php içinden, </body>'den hemen önce include edilir.
 */

require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/yetki_kontrol.php';

$__ypd_kid = isset($_SESSION['kullanici_id']) ? (int) $_SESSION['kullanici_id'] : null;
if (!$__ypd_kid) {
    return;
}

$__ypd_pdo = veritabani_baglan();
if (!oturum_yonetim_erisimi_var_mi($__ypd_pdo, $__ypd_kid)) {
    return;
}

$__ypd_admin_mi = kullanici_admin_mi($__ypd_pdo, $__ypd_kid);
$__ypd_sikayet_yetkisi = moderator_yetkisi_var_mi($__ypd_pdo, $__ypd_kid, 'sikayet_yonetme');
$__ypd_bekleyen_sikayet = $__ypd_sikayet_yetkisi
    ? (int) $__ypd_pdo->query("SELECT COUNT(*) FROM sikayetler WHERE durum = 'bekliyor'")->fetchColumn()
    : 0;
$__ypd_harf = mb_strtoupper(mb_substr((string) ($_SESSION['kullanici_adi'] ?? '?'), 0, 1, 'UTF-8'), 'UTF-8');
?>
<style>
/* Bu düğme site genelinde sağ-alt köşede sabit durduğu için, altında kalan
   sayfaların (ör. moderatör atama, kategori yönetimi gibi uzun formlar)
   en alttaki öğeleri (son yetki kutusu, son buton) onun arkasında/altında
   kalıp görünmez/erişilemez olmasın diye gövdeye pay bırakılır. */
body{padding-bottom:88px;}
.ypd-sarmal{
  position:fixed;
  right:18px; right:max(18px, env(safe-area-inset-right));
  bottom:18px; bottom:max(18px, env(safe-area-inset-bottom));
  z-index:99990;
  font-family:inherit;
  /* Mobil tarayıcılarda (özellikle Android) position:fixed öğeleri kendi
     GPU katmanına alınmazsa kaydırma sırasında geriden "yetişmeye çalışıyormuş"
     gibi gecikmeli/kaymış görünebilir. transform ile kendi katmanına almak
     bunu her zaman tam sabit konumda tutar. */
  transform:translateZ(0);
  -webkit-transform:translateZ(0);
  will-change:transform;
}
.ypd-dugme{width:52px;height:52px;border-radius:50%;border:none;cursor:pointer;background:linear-gradient(135deg,var(--renk-vurgu),var(--renk-vurgu-koyu));color:#fff;font-weight:700;font-size:1.1rem;box-shadow:0 8px 22px color-mix(in srgb,var(--renk-vurgu) 45%,transparent);display:flex;align-items:center;justify-content:center;position:relative;}
.ypd-dugme .rozet{position:absolute;top:-4px;right:-4px;width:19px;height:19px;border-radius:50%;background:var(--renk-altin);display:flex;align-items:center;justify-content:center;font-size:.68rem;box-shadow:0 0 0 2px var(--renk-zemin);}
.ypd-dugme .sikayet-sayac{position:absolute;top:-5px;left:-5px;min-width:18px;height:18px;padding:0 4px;border-radius:999px;background:var(--renk-mevzu);color:#fff;font-size:.62rem;font-weight:800;display:flex;align-items:center;justify-content:center;box-shadow:0 0 0 2px var(--renk-zemin);}

.ypd-panel{position:absolute;right:0;bottom:64px;width:238px;background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:16px;box-shadow:var(--golge-belirgin);overflow:hidden;opacity:0;transform:translateY(8px) scale(.97);pointer-events:none;transition:opacity .14s,transform .14s;}
.ypd-sarmal.acik .ypd-panel{opacity:1;transform:translateY(0) scale(1);pointer-events:auto;}
.ypd-panel-bas{padding:13px 16px;font-weight:700;font-size:.86rem;background:var(--renk-yuzey-alt);border-bottom:1px solid var(--renk-kenar);display:flex;align-items:center;gap:7px;}
.ypd-liste{display:flex;flex-direction:column;padding:6px;max-height:60vh;overflow-y:auto;}
.ypd-oge{display:flex;align-items:center;gap:10px;padding:10px 10px;border-radius:10px;text-decoration:none;color:var(--renk-metin);font-size:.84rem;font-weight:600;}
.ypd-oge:hover{background:var(--renk-yuzey-alt);}
.ypd-oge.pasif{color:var(--renk-metin-soluk);cursor:default;}
.ypd-oge.pasif:hover{background:none;}
.ypd-oge .simge{width:26px;text-align:center;font-size:1rem;flex-shrink:0;}
.ypd-oge .metin{flex:1;}
.ypd-oge .uc-rozet{font-size:.68rem;font-weight:800;padding:2px 8px;border-radius:999px;background:var(--renk-mevzu);color:#fff;flex-shrink:0;}
.ypd-oge .yakinda-rozet{font-size:.64rem;font-weight:700;padding:2px 8px;border-radius:999px;background:var(--renk-altin-acik);color:var(--renk-altin);flex-shrink:0;}
@media (max-width:480px){.ypd-panel{width:min(238px,calc(100vw - 36px));}}
</style>

<div class="ypd-sarmal" id="ypdSarmal">
  <div class="ypd-panel">
    <div class="ypd-panel-bas"><?= $__ypd_admin_mi ? '👑 Admin Paneli' : '🛡️ Moderatör Paneli' ?></div>
    <nav class="ypd-liste">
      <a class="ypd-oge" href="<?= url('yonetim/index.php') ?>"><span class="simge">🏠</span><span class="metin">Yönetim Paneli</span></a>
      <?php if ($__ypd_sikayet_yetkisi): ?>
        <a class="ypd-oge" href="<?= url('yonetim/sikayetler.php') ?>">
          <span class="simge">🚩</span><span class="metin">Şikayetler</span>
          <?php if ($__ypd_bekleyen_sikayet > 0): ?><span class="uc-rozet"><?= $__ypd_bekleyen_sikayet ?></span><?php endif; ?>
        </a>
      <?php endif; ?>
      <?php if ($__ypd_admin_mi || moderator_yetkisi_var_mi($__ypd_pdo, $__ypd_kid, 'ayet_duzenleme') || moderator_yetkisi_var_mi($__ypd_pdo, $__ypd_kid, 'hadis_duzenleme')): ?>
        <a class="ypd-oge" href="<?= url('yonetim/icerik_sikayetleri.php') ?>"><span class="simge">📖</span><span class="metin">Ayet/Hadis Şikayetleri</span></a>
      <?php endif; ?>
      <?php if ($__ypd_admin_mi || moderator_yetkisi_var_mi($__ypd_pdo, $__ypd_kid, 'icerik_geri_getirme')): ?>
        <a class="ypd-oge" href="<?= url('yonetim/silinen_icerikler.php') ?>"><span class="simge">🗑️</span><span class="metin">Silinen İçerikler</span></a>
      <?php endif; ?>
      <?php if ($__ypd_admin_mi): ?>
        <a class="ypd-oge" href="<?= url('yonetim/islem_gecmisi.php') ?>"><span class="simge">📜</span><span class="metin">İşlem Geçmişi</span></a>
      <?php endif; ?>
      <?php if ($__ypd_admin_mi || moderator_yetkisi_var_mi($__ypd_pdo, $__ypd_kid, 'forum_moderasyonu')): ?>
        <a class="ypd-oge" href="<?= url('sosyal-alan/index.php') ?>"><span class="simge">💬</span><span class="metin">Forum</span></a>
        <a class="ypd-oge" href="<?= url('yonetim/forum_kategorileri.php') ?>"><span class="simge">🗂️</span><span class="metin">Forum Kategorileri</span></a>
        <a class="ypd-oge" href="<?= url('yonetim/kelime_filtresi.php') ?>"><span class="simge">🛡️</span><span class="metin">Kelime Filtresi</span></a>
      <?php endif; ?>
      <?php if ($__ypd_admin_mi): ?>
        <a class="ypd-oge" href="<?= url('yonetim/rutbeler.php') ?>"><span class="simge">🎖️</span><span class="metin">Rütbeler</span></a>
      <?php endif; ?>
      <?php if ($__ypd_admin_mi || moderator_yetkisi_var_mi($__ypd_pdo, $__ypd_kid, 'moderator_atama')): ?>
        <a class="ypd-oge" href="<?= url('yonetim/moderatorler.php') ?>"><span class="simge">🧭</span><span class="metin">Moderatör Atama</span></a>
      <?php endif; ?>
      <?php if ($__ypd_admin_mi || moderator_yetkisi_var_mi($__ypd_pdo, $__ypd_kid, 'kullanici_hesabi_silme')): ?>
        <a class="ypd-oge" href="<?= url('yonetim/kullanicilar.php') ?>"><span class="simge">👥</span><span class="metin">Kullanıcılar</span></a>
      <?php endif; ?>
      <?php if ($__ypd_admin_mi || moderator_yetkisi_var_mi($__ypd_pdo, $__ypd_kid, 'istatistik_gorme')): ?>
        <a class="ypd-oge" href="<?= url('yonetim/istatistikler.php') ?>"><span class="simge">📊</span><span class="metin">İstatistikler</span></a>
      <?php endif; ?>
    </nav>
  </div>
  <button type="button" class="ypd-dugme" id="ypdDugme" aria-label="Yönetim paneli">
    <?= guvenli($__ypd_harf) ?>
    <?php if ($__ypd_bekleyen_sikayet > 0): ?><span class="sikayet-sayac"><?= $__ypd_bekleyen_sikayet > 9 ? '9+' : $__ypd_bekleyen_sikayet ?></span><?php endif; ?>
    <span class="rozet"><?= $__ypd_admin_mi ? '👑' : '🛡️' ?></span>
  </button>
</div>
<script>
(function(){
  var sarmal = document.getElementById('ypdSarmal');
  var dugme = document.getElementById('ypdDugme');
  if (!sarmal || !dugme) { return; }
  dugme.addEventListener('click', function(e){
    e.stopPropagation();
    sarmal.classList.toggle('acik');
  });
  document.addEventListener('click', function(e){
    if (sarmal.classList.contains('acik') && !sarmal.contains(e.target)) {
      sarmal.classList.remove('acik');
    }
  });
  document.addEventListener('keydown', function(e){
    if (e.key === 'Escape') { sarmal.classList.remove('acik'); }
  });
})();
</script>
