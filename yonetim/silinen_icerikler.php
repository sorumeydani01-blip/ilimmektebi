<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';

$pdo = veritabani_baglan();
$benim_id = (int) ($_SESSION['kullanici_id'] ?? 0);

// Artık soft-delete olduğu için (geri getirilebilir), icerik_geri_getirme
// yetkisi olan moderatörler de bu sayfaya girip geri getirebilir.
if (!$benim_id || !(kullanici_admin_mi($pdo, $benim_id) || moderator_yetkisi_var_mi($pdo, $benim_id, 'icerik_geri_getirme'))) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}

$kayitlar = $pdo->query(
    "SELECT me.*, ka.kullanici_adi AS aktor_adi, kh.kullanici_adi AS hedef_adi
     FROM moderator_eylemleri me
     LEFT JOIN kullanicilar ka ON ka.id = me.aktor_kullanici_id
     LEFT JOIN kullanicilar kh ON kh.id = me.hedef_kullanici_id
     WHERE me.eylem_tipi IN ('forum_soru_silme', 'forum_cevap_silme')
     ORDER BY me.olusturma_tarihi DESC LIMIT 300"
)->fetchAll();

$geri_getirme_yetkisi_var_mi = kullanici_admin_mi($pdo, $benim_id) || moderator_yetkisi_var_mi($pdo, $benim_id, 'icerik_geri_getirme');
$basari_mesaji = (string) ($_GET['basarili'] ?? '') === '1';

$aktif_sayfa = '';
$sayfa_basligi = 'Silinen İçerikler';
require __DIR__ . '/../dahil/sayfa_basi.php';
?>
<style>
.sic-sahne{max-width:820px;margin:0 auto;padding:40px 20px 64px;}
.sic-geri{display:inline-block;margin-bottom:16px;font-size:.86rem;color:var(--renk-metin-soluk);font-weight:600;text-decoration:none;}
.sic-ust h1{margin:0 0 6px;font-size:1.4rem;}
.sic-ust p{margin:0 0 20px;color:var(--renk-metin-soluk);font-size:.9rem;}
.sic-kart{background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:16px;box-shadow:var(--golge);padding:8px 20px;}
.sic-satir{display:flex;align-items:flex-start;gap:12px;padding:14px 0;border-bottom:1px solid var(--renk-kenar);}
.sic-satir:last-child{border-bottom:none;}
.sic-simge{font-size:1.1rem;flex-shrink:0;width:26px;text-align:center;}
.sic-govde{flex:1;min-width:0;}
.sic-baslik{font-weight:700;font-size:.88rem;}
.sic-detay{font-size:.82rem;color:var(--renk-metin-soluk);margin-top:3px;word-break:break-word;}
.sic-sebep{font-size:.82rem;color:var(--renk-mevzu);margin-top:4px;font-weight:600;}
.sic-kisiler{font-size:.78rem;margin-top:6px;display:flex;gap:14px;flex-wrap:wrap;}
.sic-kisiler a{color:var(--renk-vurgu);text-decoration:none;font-weight:600;}
.sic-kisiler a:hover{text-decoration:underline;}
.sic-tarih{font-size:.74rem;color:var(--renk-metin-soluk);white-space:nowrap;flex-shrink:0;}
.sic-bos{text-align:center;padding:48px 20px;color:var(--renk-metin-soluk);font-size:.92rem;}
</style>

<div class="sic-sahne">
  <a class="sic-geri" href="<?= url('yonetim/istatistikler.php') ?>">&larr; İstatistikler</a>
  <div class="sic-ust">
    <h1>🗑️ Silinen İçerikler</h1>
    <p>Moderatörler tarafından silinen forum soru/cevaplarının geçmişi — kim sildi, ne zaman, (varsa) hangi şikayet sebebiyle. En fazla son 300 kayıt.</p>
  </div>

  <div class="sic-kart">
    <?php if (!$kayitlar): ?>
      <div class="sic-bos">Henüz silinmiş bir içerik yok. 🎉</div>
    <?php endif; ?>
    <?php foreach ($kayitlar as $k):
        $soru_mu = $k['eylem_tipi'] === 'forum_soru_silme';
        $detay = (string) ($k['detay'] ?? '');
        $sebep = null;
        if (str_contains($detay, 'Şikayet sebebi:')) {
            [$detay, $sebepParca] = explode('Şikayet sebebi:', $detay, 2);
            $sebep = trim($sebepParca);
            $detay = rtrim($detay, " |");
        }
        // detay metninden ("soru_id=123 ..." / "cevap_id=123 ...") ilgili id'yi çıkar,
        // içeriğin HÂLÂ silinmiş olup olmadığını (geri getirilmiş olabilir) kontrol et.
        $icerik_id_eslesme = [];
        preg_match($soru_mu ? '/soru_id=(\d+)/' : '/cevap_id=(\d+)/', $detay, $icerik_id_eslesme);
        $kayitli_icerik_id = isset($icerik_id_eslesme[1]) ? (int) $icerik_id_eslesme[1] : 0;
        $halen_silinmis_mi = false;
        if ($kayitli_icerik_id > 0) {
            $kontrol = $pdo->prepare('SELECT silindi FROM ' . ($soru_mu ? 'sorular' : 'cevaplar') . ' WHERE id = ? LIMIT 1');
            $kontrol->execute([$kayitli_icerik_id]);
            $halen_silinmis_mi = (bool) $kontrol->fetchColumn();
        }
    ?>
      <div class="sic-satir">
        <span class="sic-simge"><?= $soru_mu ? '💬' : '💭' ?></span>
        <div class="sic-govde">
          <div class="sic-baslik"><?= $soru_mu ? 'Forum sorusu silindi' : 'Forum cevabı silindi' ?></div>
          <?php if ($detay !== ''): ?><div class="sic-detay"><?= guvenli($detay) ?></div><?php endif; ?>
          <?php if ($sebep): ?><div class="sic-sebep">⚠️ Şikayet sebebi: <?= guvenli($sebep) ?></div><?php endif; ?>
          <div class="sic-kisiler">
            <?php if (!empty($k['aktor_adi'])): ?><span>Silen: <a href="<?= url('sayfalar/profil.php?k=' . urlencode($k['aktor_adi'])) ?>">@<?= guvenli($k['aktor_adi']) ?></a></span><?php endif; ?>
            <?php if (!empty($k['hedef_adi'])): ?><span>Yazar: <a href="<?= url('sayfalar/profil.php?k=' . urlencode($k['hedef_adi'])) ?>">@<?= guvenli($k['hedef_adi']) ?></a></span><?php endif; ?>
          </div>
          <?php if ($geri_getirme_yetkisi_var_mi && $kayitli_icerik_id > 0): ?>
            <?php if ($halen_silinmis_mi): ?>
              <form method="post" action="<?= url('islemler/icerik_geri_getir_islem.php') ?>" style="margin-top:8px;">
                <input type="hidden" name="icerik_tipi" value="<?= $soru_mu ? 'soru' : 'cevap' ?>">
                <input type="hidden" name="icerik_id" value="<?= $kayitli_icerik_id ?>">
                <input type="hidden" name="donus" value="<?= guvenli(url('yonetim/silinen_icerikler.php')) ?>">
                <button type="submit" class="sic-geri-getir-btn" style="font-size:.78rem;padding:5px 12px;border-radius:8px;border:1px solid var(--renk-vurgu);background:transparent;color:var(--renk-vurgu);font-weight:600;cursor:pointer;">♻️ Geri Getir</button>
              </form>
            <?php else: ?>
              <span style="font-size:.76rem;color:var(--renk-vurgu);font-weight:600;">✓ Geri getirildi</span>
            <?php endif; ?>
          <?php endif; ?>
        </div>
        <span class="sic-tarih"><?= guvenli(date('d.m.Y H:i', strtotime((string) $k['olusturma_tarihi']))) ?></span>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php require __DIR__ . '/../dahil/sayfa_sonu.php'; ?>
