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
$konusmalar = mesaj_konusma_listesi($pdo, $benim_id);

$aktif_sayfa = 'mesajlar';
$sayfa_basligi = 'Mesajlar';
require __DIR__ . '/../dahil/sayfa_basi.php';
require __DIR__ . '/../dahil/mesaj_panel_css.php';
?>

<div class="mp-sahne">
  <div class="mp-kutu">
    <div class="mp-kenar">
      <div class="mp-kenar-bas">Mesajlar</div>
      <div class="mp-arama-kutu">
        <span class="mp-arama-ikon"><?= ikon('search', 14) ?></span>
        <input type="text" data-mp-arama placeholder="Sohbetlerde ara...">
      </div>
      <div class="mp-kenar-liste">
        <?= mesaj_kenar_satirlari_render($pdo, $konusmalar, $benim_id, null) ?>
        <?php if ($konusmalar): ?><div class="mp-arama-bos">Eşleşme bulunamadı.</div><?php endif; ?>
      </div>
    </div>
    <div class="mp-icerik">
      <div class="mp-icerik-bos">
        <div class="simge">✉️</div>
        <div>Soldan bir sohbet seç, veya bir kullanıcının profilinden<br>"✉️ Mesaj Gönder"e tıklayarak yeni bir sohbet başlat.</div>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../dahil/mesaj_panel_js.php'; ?>
<?php require __DIR__ . '/../dahil/sayfa_sonu.php'; ?>
