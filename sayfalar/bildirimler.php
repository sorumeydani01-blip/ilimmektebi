<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/sosyal_yardimci.php';

if (!isset($_SESSION['kullanici_id'])) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}

$pdo = veritabani_baglan();
$benim_id = (int) $_SESSION['kullanici_id'];

// Önce listeyi (okunmamış durumunu da içeren haliyle) çekip, SONRA okundu
// işaretliyoruz — böylece bu sayfa açıldığında "yeni" olanlar görsel olarak
// bir kez vurgulanabiliyor, ama header rozeti hemen sıfırlanıyor.
$bildirimler = bildirimleri_getir($pdo, $benim_id, 60);
bildirimleri_okundu_isaretle($pdo, $benim_id);

$aktif_sayfa = '';
$sayfa_basligi = 'Bildirimler';
$sayfa_aciklama = 'Arkadaşlık istekleri, teşekkürler, soru cevapları ve şikayet sonuçların burada listelenir.';
require __DIR__ . '/../dahil/sayfa_basi.php';
?>
<style>
.bl-sahne{max-width:680px;margin:0 auto;padding:40px 20px 64px;}
.bl-ust{margin-bottom:22px;}
.bl-ust h1{margin:0 0 4px;font-size:1.5rem;}
.bl-ust p{margin:0;color:var(--renk-metin-soluk);font-size:.9rem;}
.bl-liste{display:flex;flex-direction:column;gap:10px;}
.bl-satir{display:flex;align-items:flex-start;gap:14px;padding:16px 18px;background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:14px;text-decoration:none;color:inherit;transition:border-color .14s,transform .14s,box-shadow .14s;position:relative;}
a.bl-satir:hover{border-color:var(--renk-vurgu);transform:translateY(-1px);box-shadow:var(--golge);}
.bl-satir.bl-okunmamis{border-color:var(--renk-vurgu);background:var(--renk-vurgu-acik);}
.bl-simge{width:42px;height:42px;border-radius:50%;background:var(--renk-yuzey-alt);display:flex;align-items:center;justify-content:center;font-size:1.2rem;flex-shrink:0;}
.bl-satir.bl-okunmamis .bl-simge{background:#fff;}
.bl-govde{flex:1;min-width:0;padding-right:10px;}
.bl-metin{font-size:.92rem;line-height:1.5;margin:0 0 4px;}
.bl-tarih{font-size:.76rem;color:var(--renk-metin-soluk);}
.bl-nokta{position:absolute;top:14px;right:14px;width:9px;height:9px;border-radius:50%;background:var(--renk-vurgu);}
.bl-bos{text-align:center;padding:56px 20px;color:var(--renk-metin-soluk);background:var(--renk-yuzey);border:1px dashed var(--renk-kenar);border-radius:16px;}
.bl-bos .simge{font-size:2.2rem;margin-bottom:10px;}
</style>

<div class="bl-sahne">
  <div class="bl-ust">
    <h1>🔔 Bildirimler</h1>
    <p><?= guvenli($sayfa_aciklama) ?></p>
  </div>

  <?php if (!$bildirimler): ?>
    <div class="bl-bos">
      <div class="simge">🔔</div>
      Henüz bir bildirimin yok.
    </div>
  <?php else: ?>
    <div class="bl-liste">
      <?php foreach ($bildirimler as $b):
          $goster = bildirim_goruntule($pdo, $b);
          $okunmamisMi = !(bool) $b['okundu_mu'];
          $etiket = $goster['link'] ? 'a' : 'div';
      ?>
        <<?= $etiket ?> class="bl-satir<?= $okunmamisMi ? ' bl-okunmamis' : '' ?>"<?= $goster['link'] ? ' href="' . guvenli($goster['link']) . '"' : '' ?>>
          <?php if ($okunmamisMi): ?><span class="bl-nokta"></span><?php endif; ?>
          <div class="bl-simge"><?= $goster['simge'] ?></div>
          <div class="bl-govde">
            <p class="bl-metin"><?= guvenli($goster['metin']) ?></p>
            <div class="bl-tarih"><?= guvenli(date('d.m.Y H:i', strtotime((string) $b['olusturma_tarihi']))) ?></div>
          </div>
        </<?= $etiket ?>>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../dahil/sayfa_sonu.php'; ?>
