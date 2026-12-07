<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';

$pdo = veritabani_baglan();
$kullanici_id = $_SESSION['kullanici_id'] ?? null;

if (!$kullanici_id || !kullanici_admin_mi($pdo, (int) $kullanici_id)) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}

// Öneriler ASLA silinmez — sadece "gelen" (okundu=0) / "değerlendirilen"
// (okundu=1) arasında durumu değişir. Bu sayede geçmişte yapılan tüm
// öneriler kalıcı olarak kayıt altında kalır.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $islemId = (int) $_POST['id'];
    if (($_POST['islem'] ?? '') === 'degerlendirildi_yap') {
        $g = $pdo->prepare("UPDATE iletisim_mesajlari SET okundu = 1 WHERE id = ? AND tur = 'oneri'");
        $g->execute([$islemId]);
    } elseif (($_POST['islem'] ?? '') === 'tekrar_gelenlere_al') {
        $g = $pdo->prepare("UPDATE iletisim_mesajlari SET okundu = 0 WHERE id = ? AND tur = 'oneri'");
        $g->execute([$islemId]);
    }
    $yon = ($_POST['sekme'] ?? 'gelen') === 'degerlendirilen' ? 'degerlendirilen' : 'gelen';
    header('Location: ' . url('yonetim/oneriler.php') . '?sekme=' . $yon);
    exit;
}

$sekme = ($_GET['sekme'] ?? 'gelen') === 'degerlendirilen' ? 'degerlendirilen' : 'gelen';
$okunduDeger = $sekme === 'degerlendirilen' ? 1 : 0;

$sayfa = max(1, (int) ($_GET['sayfa'] ?? 1));
$sayfa_boyutu = 20;
$toplamStmt = $pdo->prepare("SELECT COUNT(*) FROM iletisim_mesajlari WHERE tur = 'oneri' AND okundu = ?");
$toplamStmt->execute([$okunduDeger]);
$toplam = (int) $toplamStmt->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT * FROM iletisim_mesajlari WHERE tur = 'oneri' AND okundu = ?
     ORDER BY gonderim_tarihi DESC LIMIT $sayfa_boyutu OFFSET " . (($sayfa - 1) * $sayfa_boyutu)
);
$stmt->execute([$okunduDeger]);
$oneriler = $stmt->fetchAll();
$toplam_sayfa = (int) ceil($toplam / $sayfa_boyutu);

$gelenSayisi = (int) $pdo->query("SELECT COUNT(*) FROM iletisim_mesajlari WHERE tur = 'oneri' AND okundu = 0")->fetchColumn();
$degerlendirilenSayisi = (int) $pdo->query("SELECT COUNT(*) FROM iletisim_mesajlari WHERE tur = 'oneri' AND okundu = 1")->fetchColumn();

$aktif_sayfa = '';
$sayfa_basligi = 'Öneriler';
require __DIR__ . '/../dahil/sayfa_basi.php';
?>
<style>
.on-sahne{max-width:820px;margin:0 auto;padding:40px 20px 64px;}
.on-geri{display:inline-block;margin-bottom:16px;font-size:.86rem;color:var(--renk-metin-soluk);font-weight:600;text-decoration:none;}
.on-ust h1{margin:0 0 6px;font-size:1.5rem;}
.on-ust p{margin:0 0 18px;color:var(--renk-metin-soluk);font-size:.9rem;}
.on-sekmeler{display:flex;gap:8px;margin-bottom:18px;border-bottom:1px solid var(--renk-kenar);}
.on-sekme{padding:10px 18px;font-size:.88rem;font-weight:700;color:var(--renk-metin-soluk);text-decoration:none;border-bottom:2px solid transparent;}
.on-sekme.aktif{color:var(--renk-vurgu);border-bottom-color:var(--renk-vurgu);}
.on-kart{background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:14px;padding:18px 20px;margin-bottom:12px;box-shadow:var(--golge);}
.on-kart.on-gelen{border-left:4px solid var(--renk-vurgu);}
.on-ust-satir{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;margin-bottom:8px;}
.on-kimden{font-weight:700;font-size:.92rem;}
.on-tarih{font-size:.76rem;color:var(--renk-metin-soluk);white-space:nowrap;}
.on-konu{font-size:.82rem;color:var(--renk-altin);font-weight:600;margin-bottom:6px;}
.on-mesaj{font-size:.9rem;line-height:1.6;white-space:pre-wrap;margin-bottom:10px;}
.on-alt{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;}
.on-eposta{font-size:.82rem;color:var(--renk-vurgu);}
.on-buton{padding:6px 14px;border:1px solid var(--renk-kenar);border-radius:8px;background:var(--renk-yuzey-alt);color:var(--renk-metin);font-size:.78rem;font-weight:700;cursor:pointer;}
.on-sayfalama{display:flex;justify-content:center;gap:6px;margin-top:18px;}
.on-sayfalama a{padding:7px 13px;border-radius:8px;border:1px solid var(--renk-kenar);color:var(--renk-metin-soluk);text-decoration:none;font-size:.82rem;font-weight:600;}
.on-sayfalama a.aktif{background:var(--renk-vurgu);color:#fff;border-color:transparent;}
.on-bos{padding:36px 20px;text-align:center;color:var(--renk-metin-soluk);font-size:.88rem;}
</style>

<div class="on-sahne">
  <a class="on-geri" href="<?= url('yonetim/index.php') ?>">&larr; Yönetim Paneli</a>
  <div class="on-ust">
    <h1>💡 Öneriler</h1>
    <p>Kullanıcıların "Öneri Yap" formundan gönderdiği içerik/özellik önerileri. Öneriler silinmez, sadece durumu değişir.</p>
  </div>

  <div class="on-sekmeler">
    <a class="on-sekme <?= $sekme === 'gelen' ? 'aktif' : '' ?>" href="<?= url('yonetim/oneriler.php?sekme=gelen') ?>">Gelen Öneriler (<?= $gelenSayisi ?>)</a>
    <a class="on-sekme <?= $sekme === 'degerlendirilen' ? 'aktif' : '' ?>" href="<?= url('yonetim/oneriler.php?sekme=degerlendirilen') ?>">Değerlendirilen İçerikler (<?= $degerlendirilenSayisi ?>)</a>
  </div>

  <?php if (!$oneriler): ?>
    <div class="on-bos"><?= $sekme === 'gelen' ? 'Bekleyen öneri yok.' : 'Henüz değerlendirilmiş öneri yok.' ?></div>
  <?php endif; ?>

  <?php foreach ($oneriler as $o): ?>
    <div class="on-kart <?= $sekme === 'gelen' ? 'on-gelen' : '' ?>">
      <div class="on-ust-satir">
        <div class="on-kimden"><?= guvenli($o['ad']) ?></div>
        <div class="on-tarih"><?= guvenli(date('d.m.Y H:i', strtotime($o['gonderim_tarihi']))) ?></div>
      </div>
      <?php if ($o['konu']): ?><div class="on-konu"><?= guvenli($o['konu']) ?></div><?php endif; ?>
      <div class="on-mesaj"><?= guvenli($o['mesaj']) ?></div>
      <div class="on-alt">
        <?php if ($o['eposta']): ?>
          <a class="on-eposta" href="mailto:<?= guvenli($o['eposta']) ?>"><?= guvenli($o['eposta']) ?></a>
        <?php else: ?>
          <span></span>
        <?php endif; ?>
        <form method="post">
          <input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
          <input type="hidden" name="sekme" value="<?= guvenli($sekme) ?>">
          <?php if ($sekme === 'gelen'): ?>
            <input type="hidden" name="islem" value="degerlendirildi_yap">
            <button type="submit" class="on-buton">✓ Değerlendirildi olarak işaretle</button>
          <?php else: ?>
            <input type="hidden" name="islem" value="tekrar_gelenlere_al">
            <button type="submit" class="on-buton">↺ Gelenlere geri al</button>
          <?php endif; ?>
        </form>
      </div>
    </div>
  <?php endforeach; ?>

  <?php if ($toplam_sayfa > 1): ?>
    <div class="on-sayfalama">
      <?php for ($i = 1; $i <= $toplam_sayfa; $i++): ?>
        <a href="<?= url('yonetim/oneriler.php?sekme=' . $sekme . '&sayfa=' . $i) ?>" class="<?= $i === $sayfa ? 'aktif' : '' ?>"><?= $i ?></a>
      <?php endfor; ?>
    </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../dahil/sayfa_sonu.php'; ?>
