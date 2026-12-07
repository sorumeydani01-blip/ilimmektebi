<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';

$pdo = veritabani_baglan();
$kullanici_id = $_SESSION['kullanici_id'] ?? null;
$benim_id = (int) ($kullanici_id ?? 0);

if (!$kullanici_id || !(kullanici_admin_mi($pdo, $benim_id) || moderator_yetkisi_var_mi($pdo, $benim_id, 'kullanici_hesabi_silme'))) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}

$ara = trim((string) ($_GET['ara'] ?? ''));
$sayfa = max(1, (int) ($_GET['sayfa'] ?? 1));
$sayfa_boyutu = 25;

$kosul = '';
$parametreler = [];
if ($ara !== '') {
    $kosul = 'WHERE k.kullanici_adi LIKE ? OR k.eposta LIKE ?';
    $parametreler = ['%' . $ara . '%', '%' . $ara . '%'];
}

$toplam = (int) ((static function () use ($pdo, $kosul, $parametreler): array {
    $s = $pdo->prepare("SELECT COUNT(*) AS c FROM kullanicilar k $kosul");
    $s->execute($parametreler);
    return $s->fetch();
})()['c'] ?? 0);

$stmt = $pdo->prepare(
    "SELECT k.*, (SELECT 1 FROM adminler a WHERE a.kullanici_id = k.id) AS admin_mi,
            (SELECT 1 FROM moderatorler m WHERE m.kullanici_id = k.id) AS mod_mu
     FROM kullanicilar k $kosul
     ORDER BY k.kayit_tarihi DESC LIMIT " . $sayfa_boyutu . " OFFSET " . (($sayfa - 1) * $sayfa_boyutu)
);
$stmt->execute($parametreler);
$kullanicilar = $stmt->fetchAll();

$basari = (string) ($_GET['basari'] ?? '');
$toplam_sayfa = max(1, (int) ceil($toplam / $sayfa_boyutu));

$aktif_sayfa = '';
$sayfa_basligi = 'Kullanıcılar';
require __DIR__ . '/../dahil/sayfa_basi.php';
?>
<style>
.ku-sahne{max-width:920px;margin:0 auto;padding:40px 20px 64px;}
.ku-geri{display:inline-block;margin-bottom:16px;font-size:.86rem;color:var(--renk-metin-soluk);font-weight:600;text-decoration:none;}
.ku-ust h1{margin:0 0 6px;font-size:1.5rem;}
.ku-ust p{margin:0 0 18px;color:var(--renk-metin-soluk);font-size:.9rem;}
.ku-mesaj{padding:12px 16px;border-radius:12px;font-size:.86rem;margin-bottom:18px;font-weight:600;background:color-mix(in srgb,var(--renk-sahih) 12%,transparent);border:1px solid color-mix(in srgb,var(--renk-sahih) 35%,transparent);color:var(--renk-sahih);}
.ku-arama{display:flex;gap:8px;margin-bottom:18px;}
.ku-arama input{flex:1;padding:9px 13px;border-radius:9px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey);color:var(--renk-metin);font-size:.86rem;}
.ku-arama button{padding:9px 16px;border:none;border-radius:9px;background:var(--renk-vurgu);color:#fff;font-weight:700;font-size:.84rem;cursor:pointer;}
.ku-liste{background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:16px;box-shadow:var(--golge);overflow:hidden;}
.ku-satir{display:flex;align-items:center;gap:12px;padding:13px 18px;border-bottom:1px solid var(--renk-kenar);}
.ku-satir:last-child{border-bottom:none;}
.ku-av{width:38px;height:38px;border-radius:50%;background:var(--renk-vurgu-acik);color:var(--renk-vurgu-koyu);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.86rem;flex-shrink:0;overflow:hidden;}
.ku-av img{width:100%;height:100%;object-fit:cover;}
.ku-govde{flex:1;min-width:0;}
.ku-ad{font-weight:700;font-size:.88rem;text-decoration:none;color:inherit;}
.ku-meta{font-size:.76rem;color:var(--renk-metin-soluk);margin-top:2px;}
.ku-rozet{font-size:.68rem;font-weight:800;padding:2px 9px;border-radius:999px;margin-left:6px;}
.ku-rozet.admin{background:var(--renk-altin-acik);color:#8a6418;}
.ku-rozet.mod{background:color-mix(in srgb,var(--renk-hasen) 16%,transparent);color:var(--renk-hasen);}
.ku-gecmis-rozet{background:var(--renk-yuzey-alt);color:var(--renk-metin-soluk);text-decoration:none;}
.ku-gecmis-rozet:hover{background:var(--renk-vurgu-acik);color:var(--renk-vurgu-koyu);}
.ku-durum-form{display:flex;align-items:center;gap:8px;}
.ku-durum{font-size:.74rem;font-weight:700;padding:4px 11px;border-radius:999px;}
.ku-durum.aktif{background:color-mix(in srgb,var(--renk-sahih) 14%,transparent);color:var(--renk-sahih);}
.ku-durum.pasif{background:color-mix(in srgb,var(--renk-mevzu) 12%,transparent);color:var(--renk-mevzu);}
.ku-durum.silinmis{background:color-mix(in srgb,var(--renk-metin-soluk) 18%,transparent);color:var(--renk-metin-soluk);text-decoration:line-through;}
.ku-toggle{padding:6px 12px;border:1px solid var(--renk-kenar);border-radius:8px;background:var(--renk-yuzey-alt);color:var(--renk-metin);font-size:.76rem;font-weight:700;cursor:pointer;}
.ku-toggle.ku-sil{border-color:color-mix(in srgb,var(--renk-mevzu) 40%,transparent);color:var(--renk-mevzu);background:none;}
.ku-sayfalama{display:flex;justify-content:center;gap:6px;margin-top:18px;}
.ku-sayfalama a{padding:7px 13px;border-radius:8px;border:1px solid var(--renk-kenar);color:var(--renk-metin-soluk);text-decoration:none;font-size:.82rem;font-weight:600;}
.ku-sayfalama a.aktif{background:var(--renk-vurgu);color:#fff;border-color:transparent;}
.ku-bos{padding:36px 20px;text-align:center;color:var(--renk-metin-soluk);font-size:.88rem;}
@media (max-width:640px){
  .ku-sahne{padding:28px 14px 48px;}
  .ku-satir{flex-wrap:wrap;}
  .ku-durum-form{width:100%;justify-content:space-between;margin-top:6px;}
  .ku-sayfalama{flex-wrap:wrap;}
}
</style>

<div class="ku-sahne">
  <a class="ku-geri" href="<?= url('yonetim/index.php') ?>">&larr; Yönetim Paneli</a>
  <div class="ku-ust">
    <h1>👥 Kullanıcılar</h1>
    <p>Toplam <?= $toplam ?> kayıtlı kullanıcı. Hesap durumunu buradan aktif/pasif yapabilirsin.</p>
  </div>

  <?php if ($basari !== ''): ?><div class="ku-mesaj">✓ İşlem tamamlandı.</div><?php endif; ?>

  <form class="ku-arama" method="get" action="<?= url('yonetim/kullanicilar.php') ?>">
    <input type="text" name="ara" value="<?= guvenli($ara) ?>" placeholder="Kullanıcı adı veya e-posta ara...">
    <button type="submit">Ara</button>
  </form>

  <div class="ku-liste">
    <?php if (!$kullanicilar): ?>
      <div class="ku-bos">Eşleşen kullanıcı bulunamadı.</div>
    <?php endif; ?>
    <?php foreach ($kullanicilar as $k): ?>
      <div class="ku-satir">
        <div class="ku-av"><?php if (!empty($k['avatar_url'])): ?><img src="<?= guvenli($k['avatar_url']) ?>" alt=""><?php else: ?><?= guvenli(mb_strtoupper(mb_substr($k['kullanici_adi'], 0, 1, 'UTF-8'), 'UTF-8')) ?><?php endif; ?></div>
        <div class="ku-govde">
          <a class="ku-ad" href="<?= url('sayfalar/profil.php?k=' . urlencode($k['kullanici_adi'])) ?>"><?= guvenli($k['kullanici_adi']) ?></a>
          <a class="ku-rozet ku-gecmis-rozet" href="<?= url('yonetim/kullanici_icerik_gecmisi.php?id=' . (int) $k['id']) ?>" title="İçerik geçmişini görüntüle">📜 Geçmiş</a>
          <?php if (!empty($k['admin_mi'])): ?><span class="ku-rozet admin">👑 Admin</span><?php elseif (!empty($k['mod_mu'])): ?><span class="ku-rozet mod">🛡️ Moderatör</span><?php endif; ?>
          <div class="ku-meta"><?= (int) $k['puan'] ?> puan · Katılım: <?= guvenli(date('d.m.Y', strtotime((string) $k['kayit_tarihi']))) ?></div>
        </div>
        <div class="ku-durum-form">
          <span class="ku-durum <?= $k['hesap_durumu'] ?>"><?= $k['hesap_durumu'] === 'silinmis' ? 'silinmiş' : guvenli($k['hesap_durumu']) ?></span>
          <?php if ((int) $k['id'] !== $benim_id && empty($k['admin_mi']) && !hedef_korumali_mi($pdo, (int) $k['id'], $benim_id)): ?>
            <?php if ($k['hesap_durumu'] === 'silinmis'): ?>
              <form method="post" action="<?= url('islemler/kullanici_durum_islem.php') ?>">
                <input type="hidden" name="kullanici_id" value="<?= (int) $k['id'] ?>">
                <input type="hidden" name="yeni_durum" value="aktif">
                <button type="submit" class="ku-toggle">Geri Yükle</button>
              </form>
            <?php else: ?>
              <form method="post" action="<?= url('islemler/kullanici_durum_islem.php') ?>">
                <input type="hidden" name="kullanici_id" value="<?= (int) $k['id'] ?>">
                <input type="hidden" name="yeni_durum" value="<?= $k['hesap_durumu'] === 'aktif' ? 'pasif' : 'aktif' ?>">
                <button type="submit" class="ku-toggle"><?= $k['hesap_durumu'] === 'aktif' ? 'Dondur' : 'Aktif Et' ?></button>
              </form>
              <form method="post" action="<?= url('islemler/kullanici_durum_islem.php') ?>" onsubmit="return confirm('&quot;<?= guvenli($k['kullanici_adi']) ?>&quot; hesabını silmek istediğine emin misin? (Yumuşak silme — içerikleri kalır, admin geri açabilir.)');">
                <input type="hidden" name="kullanici_id" value="<?= (int) $k['id'] ?>">
                <input type="hidden" name="yeni_durum" value="silinmis">
                <button type="submit" class="ku-toggle ku-sil">Sil</button>
              </form>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <?php if ($toplam_sayfa > 1): ?>
    <div class="ku-sayfalama">
      <?php for ($i = 1; $i <= $toplam_sayfa; $i++): ?>
        <a class="<?= $i === $sayfa ? 'aktif' : '' ?>" href="<?= url('yonetim/kullanicilar.php') . '?sayfa=' . $i . ($ara !== '' ? '&ara=' . urlencode($ara) : '') ?>"><?= $i ?></a>
      <?php endfor; ?>
    </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../dahil/sayfa_sonu.php'; ?>
