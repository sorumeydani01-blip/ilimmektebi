<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';

$pdo = veritabani_baglan();
$benim_id = (int) ($_SESSION['kullanici_id'] ?? 0);

// Sitedeki TÜM moderatör/admin eylemlerinin tam dökümü — bilinçli olarak
// sadece admin'e açık (moderator_detay.php'deki "tek moderatör" görünümünün
// genel hali).
if (!$benim_id || !kullanici_admin_mi($pdo, $benim_id)) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}

$filtre = trim((string) ($_GET['tip'] ?? ''));
$hedef_id_filtre = (int) ($_GET['hedef_id'] ?? 0);

$kosullar = [];
$parametreler = [];
if ($filtre !== '') {
    $kosullar[] = 'me.eylem_tipi = ?';
    $parametreler[] = $filtre;
}
if ($hedef_id_filtre > 0) {
    $kosullar[] = 'me.hedef_kullanici_id = ?';
    $parametreler[] = $hedef_id_filtre;
}

$sql = "SELECT me.*, ka.kullanici_adi AS aktor_adi, ka.avatar_url AS aktor_avatar, kh.kullanici_adi AS hedef_adi
        FROM moderator_eylemleri me
        LEFT JOIN kullanicilar ka ON ka.id = me.aktor_kullanici_id
        LEFT JOIN kullanicilar kh ON kh.id = me.hedef_kullanici_id";
if ($kosullar) {
    $sql .= ' WHERE ' . implode(' AND ', $kosullar);
}
$sql .= ' ORDER BY me.olusturma_tarihi DESC LIMIT 400';
$ifade = $pdo->prepare($sql);
$ifade->execute($parametreler);
$kayitlar = $ifade->fetchAll();

$hedef_filtre_kullanici = null;
if ($hedef_id_filtre > 0) {
    $hfStmt = $pdo->prepare('SELECT id, kullanici_adi FROM kullanicilar WHERE id = ? LIMIT 1');
    $hfStmt->execute([$hedef_id_filtre]);
    $hedef_filtre_kullanici = $hfStmt->fetch();
}

$tip_listesi_sql = "SELECT eylem_tipi, COUNT(*) AS adet FROM moderator_eylemleri";
$tip_listesi_parametreler = [];
if ($hedef_id_filtre > 0) {
    $tip_listesi_sql .= " WHERE hedef_kullanici_id = ?";
    $tip_listesi_parametreler[] = $hedef_id_filtre;
}
$tip_listesi_sql .= " GROUP BY eylem_tipi ORDER BY adet DESC";
$tip_listesi_ifadesi = $pdo->prepare($tip_listesi_sql);
$tip_listesi_ifadesi->execute($tip_listesi_parametreler);
$tip_listesi = $tip_listesi_ifadesi->fetchAll();

if ($hedef_id_filtre > 0) {
    $toplamStmt = $pdo->prepare('SELECT COUNT(*) FROM moderator_eylemleri WHERE hedef_kullanici_id = ?');
    $toplamStmt->execute([$hedef_id_filtre]);
    $toplam_eylem = (int) $toplamStmt->fetchColumn();
    $bugunStmt = $pdo->prepare('SELECT COUNT(*) FROM moderator_eylemleri WHERE hedef_kullanici_id = ? AND olusturma_tarihi >= CURDATE()');
    $bugunStmt->execute([$hedef_id_filtre]);
    $bugun_eylem = (int) $bugunStmt->fetchColumn();
} else {
    $toplam_eylem = (int) $pdo->query('SELECT COUNT(*) FROM moderator_eylemleri')->fetchColumn();
    $bugun_eylem = (int) $pdo->query('SELECT COUNT(*) FROM moderator_eylemleri WHERE olusturma_tarihi >= CURDATE()')->fetchColumn();
}

$aktif_sayfa = '';
$sayfa_basligi = 'İşlem Geçmişi';
require __DIR__ . '/../dahil/sayfa_basi.php';
?>
<style>
.ig-sahne{max-width:900px;margin:0 auto;padding:40px 20px 64px;}
.ig-geri{display:inline-block;margin-bottom:16px;font-size:.86rem;color:var(--renk-metin-soluk);font-weight:600;text-decoration:none;}
.ig-ust{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:18px;}
.ig-ust h1{margin:0 0 6px;font-size:1.4rem;}
.ig-ust p{margin:0;color:var(--renk-metin-soluk);font-size:.9rem;}
.ig-ozet{display:flex;gap:10px;flex-shrink:0;}
.ig-ozet-kart{background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:12px;padding:10px 16px;text-align:center;box-shadow:var(--golge);}
.ig-ozet-kart .deger{font-size:1.25rem;font-weight:800;color:var(--renk-vurgu);}
.ig-ozet-kart .etiket{font-size:.72rem;color:var(--renk-metin-soluk);}
.ig-filtre{display:flex;flex-wrap:wrap;gap:7px;margin-bottom:18px;}
.ig-filtre a{padding:7px 14px;border-radius:999px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey);color:var(--renk-metin-soluk);font-size:.8rem;font-weight:700;text-decoration:none;white-space:nowrap;}
.ig-filtre a.aktif{background:linear-gradient(135deg,var(--renk-vurgu),var(--renk-vurgu-koyu));border-color:transparent;color:#fff;}
.ig-filtre a .n{opacity:.75;margin-left:4px;}
.ig-kart{background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:16px;box-shadow:var(--golge);padding:8px 20px;}
.ig-satir{display:flex;align-items:flex-start;gap:12px;padding:13px 0;border-bottom:1px solid var(--renk-kenar);}
.ig-satir:last-child{border-bottom:none;}
.ig-simge{font-size:1.05rem;flex-shrink:0;width:24px;text-align:center;}
.ig-govde{flex:1;min-width:0;}
.ig-etiket{font-weight:700;font-size:.88rem;}
.ig-detay{font-size:.8rem;color:var(--renk-metin-soluk);margin-top:2px;word-break:break-word;}
.ig-kisiler{font-size:.78rem;margin-top:4px;display:flex;gap:14px;flex-wrap:wrap;}
.ig-kisiler a{color:var(--renk-vurgu);text-decoration:none;font-weight:600;}
.ig-kisiler a:hover{text-decoration:underline;}
.ig-tarih{font-size:.74rem;color:var(--renk-metin-soluk);white-space:nowrap;flex-shrink:0;}
.ig-bos{text-align:center;padding:48px 20px;color:var(--renk-metin-soluk);font-size:.92rem;}
@media (max-width:640px){.ig-ozet{display:none;}}
</style>

<div class="ig-sahne">
  <a class="ig-geri" href="<?= url('yonetim/index.php') ?>">&larr; Yönetim Paneli</a>
  <div class="ig-ust">
    <div>
      <h1>📜 İşlem Geçmişi</h1>
      <p>Tüm admin/moderatör eylemlerinin tam kaydı — kim, neyi, ne zaman yaptı.</p>
    </div>
    <div class="ig-ozet">
      <div class="ig-ozet-kart"><div class="deger"><?= $toplam_eylem ?></div><div class="etiket">Toplam eylem</div></div>
      <div class="ig-ozet-kart"><div class="deger"><?= $bugun_eylem ?></div><div class="etiket">Bugün</div></div>
    </div>
  </div>

  <?php
  function __ig_url(string $tip = '', int $hedefId = 0): string {
      $parcalar = [];
      if ($tip !== '') { $parcalar[] = 'tip=' . urlencode($tip); }
      if ($hedefId > 0) { $parcalar[] = 'hedef_id=' . $hedefId; }
      return url('yonetim/islem_gecmisi.php') . ($parcalar ? '?' . implode('&', $parcalar) : '');
  }

  /**
   * Bir eylem kaydının 'detay' metnindeki id'den, ilgili içeriğe (ayet/hadis/soru/cevap)
   * veya ilgili yönetim sayfasına (forum kategorisi/kelime filtresi) giden bir link üretir.
   * cevap_id'den soru_id'ye tek seferlik veritabanı sorgusu gerekebileceği için
   * sonuçlar $cevapSoruOnbellek dizisinde önbelleğe alınır (aynı sayfa yüklemesinde tekrar sorgulamamak için).
   */
  function __ig_icerik_linki(PDO $pdo, string $tip, ?string $detay, array &$cevapSoruOnbellek): ?string {
      if ($detay === null || $detay === '') {
          return null;
      }
      switch ($tip) {
          case 'ayet_icerik_duzenleme':
              return preg_match('/\bayet_id=(\d+)/', $detay, $m) ? url('sayfalar/kuran/ayet_detay.php?id=' . $m[1]) : null;
          case 'hadis_icerik_duzenleme':
              return preg_match('/\bhadis_id=(\d+)/', $detay, $m) ? url('sayfalar/hadis/detay.php?id=' . $m[1]) : null;
          case 'forum_soru_duzenleme':
          case 'forum_soru_silme':
          case 'forum_soru_geri_getirme':
          case 'forum_soru_kilitleme':
          case 'forum_soru_sabitleme':
          case 'forum_soru_tasima':
          case 'forum_soru_birlestirme':
              return preg_match('/\bsoru_id=(\d+)/', $detay, $m) ? url('sosyal-alan/soru_detay.php?id=' . $m[1]) : null;
          case 'forum_cevap_duzenleme':
          case 'forum_cevap_silme':
          case 'forum_cevap_geri_getirme':
              if (preg_match('/\bsoru_id=(\d+)/', $detay, $m)) {
                  return url('sosyal-alan/soru_detay.php?id=' . $m[1]);
              }
              if (preg_match('/\bcevap_id=(\d+)/', $detay, $m)) {
                  $cevapId = (int) $m[1];
                  if (!array_key_exists($cevapId, $cevapSoruOnbellek)) {
                      $stmt = $pdo->prepare('SELECT soru_id FROM cevaplar WHERE id = ? LIMIT 1');
                      $stmt->execute([$cevapId]);
                      $soruId = $stmt->fetchColumn();
                      $cevapSoruOnbellek[$cevapId] = $soruId !== false ? (int) $soruId : null;
                  }
                  $soruId = $cevapSoruOnbellek[$cevapId];
                  return $soruId ? url('sosyal-alan/soru_detay.php?id=' . $soruId) : null;
              }
              return null;
          case 'forum_kategori_ekleme':
          case 'forum_kategori_guncelleme':
          case 'forum_kategori_silme':
          case 'forum_kategori_durum':
              return url('yonetim/forum_kategorileri.php');
          case 'yasakli_kelime_ekleme':
          case 'yasakli_kelime_silme':
              return url('yonetim/kelime_filtresi.php');
          default:
              return null;
      }
  }
  $__ig_cevap_soru_onbellek = [];
  ?>
  <?php if ($hedef_filtre_kullanici): ?>
    <div class="ig-filtre" style="margin-bottom:8px;">
      <span style="font-size:.86rem;color:var(--renk-metin-soluk);">
        Filtre: <strong>@<?= guvenli($hedef_filtre_kullanici['kullanici_adi']) ?></strong> kullanıcısına ait işlemler
      </span>
      <a href="<?= __ig_url($filtre) ?>">Filtreyi kaldır ✕</a>
    </div>
  <?php endif; ?>
  <div class="ig-filtre">
    <a class="<?= $filtre === '' ? 'aktif' : '' ?>" href="<?= __ig_url('', $hedef_id_filtre) ?>">Tümü <span class="n">(<?= $toplam_eylem ?>)</span></a>
    <?php foreach ($tip_listesi as $t): $bilgi = eylem_etiketi_getir((string) $t['eylem_tipi']); ?>
      <a class="<?= $filtre === $t['eylem_tipi'] ? 'aktif' : '' ?>" href="<?= __ig_url((string) $t['eylem_tipi'], $hedef_id_filtre) ?>"><?= $bilgi[1] ?> <?= guvenli($bilgi[0]) ?> <span class="n">(<?= (int) $t['adet'] ?>)</span></a>
    <?php endforeach; ?>
  </div>

  <div class="ig-kart">
    <?php if (!$kayitlar): ?>
      <div class="ig-bos">Bu filtreyle eşleşen bir eylem yok.</div>
    <?php endif; ?>
    <?php foreach ($kayitlar as $k): $bilgi = eylem_etiketi_getir((string) $k['eylem_tipi']); $icerikLinki = __ig_icerik_linki($pdo, (string) $k['eylem_tipi'], $k['detay'] !== null ? (string) $k['detay'] : null, $__ig_cevap_soru_onbellek); ?>
      <div class="ig-satir">
        <span class="ig-simge"><?= $bilgi[1] ?></span>
        <div class="ig-govde">
          <div class="ig-etiket"><?= guvenli($bilgi[0]) ?></div>
          <?php if (!empty($k['detay'])): ?><div class="ig-detay"><?= guvenli((string) $k['detay']) ?></div><?php endif; ?>
          <div class="ig-kisiler">
            <?php if ($icerikLinki): ?><span><a href="<?= $icerikLinki ?>" target="_blank">🔗 İçeriği gör</a></span><?php endif; ?>
            <?php if (!empty($k['aktor_adi'])): ?><span>Yapan: <a href="<?= url('sayfalar/profil.php?k=' . urlencode($k['aktor_adi'])) ?>">@<?= guvenli($k['aktor_adi']) ?></a></span><?php endif; ?>
            <?php if (!empty($k['hedef_adi'])): ?><span>Hedef: <a href="<?= url('sayfalar/profil.php?k=' . urlencode($k['hedef_adi'])) ?>">@<?= guvenli($k['hedef_adi']) ?></a></span><?php endif; ?>
          </div>
        </div>
        <span class="ig-tarih"><?= guvenli(date('d.m.Y H:i', strtotime((string) $k['olusturma_tarihi']))) ?></span>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php require __DIR__ . '/../dahil/sayfa_sonu.php'; ?>
