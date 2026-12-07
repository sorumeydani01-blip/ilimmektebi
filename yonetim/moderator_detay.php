<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';

$pdo = veritabani_baglan();
$benim_id = (int) ($_SESSION['kullanici_id'] ?? 0);

/** Bu sayfa, bir moderatörün tüm geçmiş eylemlerini gösterdiği için bilinçli olarak SADECE admin'e açık. */
if (!$benim_id || !kullanici_admin_mi($pdo, $benim_id)) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}

$hedef_id = (int) ($_GET['id'] ?? 0);

$hedefStmt = $pdo->prepare(
    "SELECT m.kullanici_id, m.moderator_rutbesi, k.kullanici_adi, k.avatar_url, k.puan
     FROM moderatorler m JOIN kullanicilar k ON k.id = m.kullanici_id WHERE m.kullanici_id = ? LIMIT 1"
);
$hedefStmt->execute([$hedef_id]);
$hedef = $hedefStmt->fetch();

if (!$hedef) {
    header('Location: ' . url('yonetim/istatistikler.php'));
    exit;
}

$eylemler = $pdo->prepare(
    "SELECT me.*, k.kullanici_adi AS hedef_adi FROM moderator_eylemleri me
     LEFT JOIN kullanicilar k ON k.id = me.hedef_kullanici_id
     WHERE me.aktor_kullanici_id = ? ORDER BY me.olusturma_tarihi DESC LIMIT 300"
);
$eylemler->execute([$hedef_id]);
$eylemler = $eylemler->fetchAll();

/** eylem_tipi → [etiket, simge] artık dahil/yetki_kontrol.php içindeki eylem_etiketi_getir() ile tek yerden geliyor. */

$aktif_sayfa = '';
$sayfa_basligi = $hedef['kullanici_adi'] . ' — Eylem Geçmişi';
require __DIR__ . '/../dahil/sayfa_basi.php';
?>
<style>
.md2-sahne{max-width:820px;margin:0 auto;padding:40px 20px 64px;}
.md2-geri{display:inline-block;margin-bottom:16px;font-size:.86rem;color:var(--renk-metin-soluk);font-weight:600;text-decoration:none;}
.md2-ust{display:flex;align-items:center;gap:14px;margin-bottom:24px;}
.md2-av{width:52px;height:52px;border-radius:50%;background:var(--renk-vurgu-acik);color:var(--renk-vurgu-koyu);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:1.2rem;flex-shrink:0;overflow:hidden;}
.md2-av img{width:100%;height:100%;object-fit:cover;}
.md2-ust h1{margin:0 0 3px;font-size:1.3rem;}
.md2-ust p{margin:0;color:var(--renk-metin-soluk);font-size:.86rem;}
.md2-kart{background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:16px;box-shadow:var(--golge);padding:8px 20px;}
.md2-satir{display:flex;align-items:flex-start;gap:12px;padding:13px 0;border-bottom:1px solid var(--renk-kenar);}
.md2-satir:last-child{border-bottom:none;}
.md2-simge{font-size:1.05rem;flex-shrink:0;width:24px;text-align:center;}
.md2-govde{flex:1;min-width:0;}
.md2-etiket{font-weight:700;font-size:.88rem;}
.md2-detay{font-size:.8rem;color:var(--renk-metin-soluk);margin-top:2px;word-break:break-word;}
.md2-hedef{font-size:.8rem;color:var(--renk-vurgu);margin-top:2px;text-decoration:none;display:inline-block;}
.md2-tarih{font-size:.74rem;color:var(--renk-metin-soluk);white-space:nowrap;flex-shrink:0;}
.md2-bos{text-align:center;padding:48px 20px;color:var(--renk-metin-soluk);font-size:.92rem;}
</style>

<div class="md2-sahne">
  <a class="md2-geri" href="<?= url('yonetim/istatistikler.php') ?>">&larr; İstatistikler</a>
  <div class="md2-ust">
    <div class="md2-av"><?php if (!empty($hedef['avatar_url'])): ?><img src="<?= guvenli($hedef['avatar_url']) ?>" alt=""><?php else: ?><?= guvenli(mb_strtoupper(mb_substr($hedef['kullanici_adi'], 0, 1, 'UTF-8'), 'UTF-8')) ?><?php endif; ?></div>
    <div>
      <h1><?= guvenli($hedef['kullanici_adi']) ?> — Eylem Geçmişi</h1>
      <p><?= guvenli($hedef['moderator_rutbesi'] ?: 'temel_moderator') ?> · <?= count($eylemler) ?> eylem (en fazla son 300 kayıt)</p>
    </div>
  </div>

  <div class="md2-kart">
    <?php if (!$eylemler): ?>
      <div class="md2-bos">Bu moderatörün henüz kayıtlı bir eylemi yok.</div>
    <?php endif; ?>
    <?php foreach ($eylemler as $e):
      $bilgi = eylem_etiketi_getir((string) $e['eylem_tipi']);
    ?>
      <div class="md2-satir">
        <span class="md2-simge"><?= $bilgi[1] ?></span>
        <div class="md2-govde">
          <div class="md2-etiket"><?= guvenli($bilgi[0]) ?></div>
          <?php if (!empty($e['hedef_adi'])): ?>
            <a class="md2-hedef" href="<?= url('sayfalar/profil.php?k=' . urlencode($e['hedef_adi'])) ?>">→ @<?= guvenli($e['hedef_adi']) ?></a>
          <?php endif; ?>
          <?php if (!empty($e['detay'])): ?>
            <div class="md2-detay"><?= guvenli($e['detay']) ?></div>
          <?php endif; ?>
        </div>
        <span class="md2-tarih"><?= guvenli(date('d.m.Y H:i', strtotime((string) $e['olusturma_tarihi']))) ?></span>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php require __DIR__ . '/../dahil/sayfa_sonu.php'; ?>
