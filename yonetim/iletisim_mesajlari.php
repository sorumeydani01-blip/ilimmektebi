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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $islemId = (int) $_POST['id'];
    if (($_POST['islem'] ?? '') === 'okundu_yap') {
        $g = $pdo->prepare('UPDATE iletisim_mesajlari SET okundu = 1 WHERE id = ?');
        $g->execute([$islemId]);
    }
    header('Location: ' . url('yonetim/iletisim_mesajlari.php'));
    exit;
}

$sayfa = max(1, (int) ($_GET['sayfa'] ?? 1));
$sayfa_boyutu = 20;
$toplam = (int) $pdo->query("SELECT COUNT(*) FROM iletisim_mesajlari WHERE tur = 'iletisim'")->fetchColumn();
$stmt = $pdo->prepare(
    "SELECT * FROM iletisim_mesajlari WHERE tur = 'iletisim' ORDER BY gonderim_tarihi DESC LIMIT " . $sayfa_boyutu . ' OFFSET ' . (($sayfa - 1) * $sayfa_boyutu)
);
$stmt->execute();
$mesajlar = $stmt->fetchAll();
$toplam_sayfa = (int) ceil($toplam / $sayfa_boyutu);

$aktif_sayfa = '';
$sayfa_basligi = 'İletişim Mesajları';
require __DIR__ . '/../dahil/sayfa_basi.php';
?>
<style>
.im-sahne{max-width:820px;margin:0 auto;padding:40px 20px 64px;}
.im-geri{display:inline-block;margin-bottom:16px;font-size:.86rem;color:var(--renk-metin-soluk);font-weight:600;text-decoration:none;}
.im-ust h1{margin:0 0 6px;font-size:1.5rem;}
.im-ust p{margin:0 0 18px;color:var(--renk-metin-soluk);font-size:.9rem;}
.im-kart{background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:14px;padding:18px 20px;margin-bottom:12px;box-shadow:var(--golge);}
.im-kart.im-okunmamis{border-left:4px solid var(--renk-vurgu);}
.im-ust-satir{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;margin-bottom:8px;}
.im-kimden{font-weight:700;font-size:.92rem;}
.im-tarih{font-size:.76rem;color:var(--renk-metin-soluk);white-space:nowrap;}
.im-konu{font-size:.82rem;color:var(--renk-altin);font-weight:600;margin-bottom:6px;}
.im-mesaj{font-size:.9rem;line-height:1.6;white-space:pre-wrap;margin-bottom:10px;}
.im-alt{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;}
.im-eposta{font-size:.82rem;color:var(--renk-vurgu);}
.im-buton{padding:6px 14px;border:1px solid var(--renk-kenar);border-radius:8px;background:var(--renk-yuzey-alt);color:var(--renk-metin);font-size:.78rem;font-weight:700;cursor:pointer;}
.im-sayfalama{display:flex;justify-content:center;gap:6px;margin-top:18px;}
.im-sayfalama a{padding:7px 13px;border-radius:8px;border:1px solid var(--renk-kenar);color:var(--renk-metin-soluk);text-decoration:none;font-size:.82rem;font-weight:600;}
.im-sayfalama a.aktif{background:var(--renk-vurgu);color:#fff;border-color:transparent;}
.im-bos{padding:36px 20px;text-align:center;color:var(--renk-metin-soluk);font-size:.88rem;}
</style>

<div class="im-sahne">
  <a class="im-geri" href="<?= url('yonetim/index.php') ?>">&larr; Yönetim Paneli</a>
  <div class="im-ust">
    <h1>✉️ İletişim Mesajları</h1>
    <p>Toplam <?= $toplam ?> mesaj.</p>
  </div>

  <?php if (!$mesajlar): ?>
    <div class="im-bos">Henüz mesaj yok.</div>
  <?php endif; ?>

  <?php foreach ($mesajlar as $m): ?>
    <div class="im-kart <?= $m['okundu'] ? '' : 'im-okunmamis' ?>">
      <div class="im-ust-satir">
        <div class="im-kimden"><?= guvenli($m['ad']) ?></div>
        <div class="im-tarih"><?= guvenli(date('d.m.Y H:i', strtotime($m['gonderim_tarihi']))) ?></div>
      </div>
      <?php if ($m['konu']): ?><div class="im-konu"><?= guvenli($m['konu']) ?></div><?php endif; ?>
      <div class="im-mesaj"><?= guvenli($m['mesaj']) ?></div>
      <div class="im-alt">
        <?php if ($m['eposta']): ?>
          <a class="im-eposta" href="mailto:<?= guvenli($m['eposta']) ?>"><?= guvenli($m['eposta']) ?></a>
        <?php else: ?>
          <span></span>
        <?php endif; ?>
        <?php if (!$m['okundu']): ?>
          <form method="post">
            <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
            <input type="hidden" name="islem" value="okundu_yap">
            <button type="submit" class="im-buton">Okundu işaretle</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>

  <?php if ($toplam_sayfa > 1): ?>
    <div class="im-sayfalama">
      <?php for ($i = 1; $i <= $toplam_sayfa; $i++): ?>
        <a href="<?= url('yonetim/iletisim_mesajlari.php?sayfa=' . $i) ?>" class="<?= $i === $sayfa ? 'aktif' : '' ?>"><?= $i ?></a>
      <?php endfor; ?>
    </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../dahil/sayfa_sonu.php'; ?>
