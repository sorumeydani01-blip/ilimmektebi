<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';

$pdo = veritabani_baglan();
$benim_id = $_SESSION['kullanici_id'] ?? null;

if (!$benim_id || !moderator_yetkisi_var_mi($pdo, (int) $benim_id, 'sikayet_yonetme')) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}

$benim_admin_mi = kullanici_admin_mi($pdo, (int) $benim_id);
$ayet_hadis_yetkisi_var_mi = $benim_admin_mi
    || moderator_yetkisi_var_mi($pdo, (int) $benim_id, 'ayet_duzenleme')
    || moderator_yetkisi_var_mi($pdo, (int) $benim_id, 'hadis_duzenleme');
$durum_param = $_GET['durum'] ?? 'bekliyor';
$sekme = in_array($durum_param, ['benim', 'cozulenler'], true) ? $durum_param : 'bekliyor';

// Bir şikayeti bir moderatör incelemeye aldığında (detay sayfasını açtığında), o
// şikayet admin olmayan diğer moderatörlerin listesinden tamamen kalkar — sadece
// inceleyen kişi (ve admin) görebilir. Böylece aynı şikayetle birden fazla kişi
// aynı anda uğraşmaz.
$gorunurluk_kosulu = $benim_admin_mi ? '1=1' : '(s.inceleyen_id IS NULL OR s.inceleyen_id = ' . (int) $benim_id . ')';

// Ayet ve hadis şikayetleri artık kendi ayrı yönetim sayfasında (icerik_sikayetleri.php)
// — düzenleme yetkisi ayrı tutulduğu için burada tekrar görünmesinler.
if ($sekme === 'bekliyor') {
    $sikayetler = $pdo->query(
        "SELECT s.*, k.kullanici_adi AS sikayet_eden_adi, ki.kullanici_adi AS inceleyen_adi FROM sikayetler s
         JOIN kullanicilar k ON k.id = s.sikayet_eden_id
         LEFT JOIN kullanicilar ki ON ki.id = s.inceleyen_id
         WHERE s.durum = 'bekliyor' AND s.icerik_tipi NOT IN ('ayet','hadis') AND $gorunurluk_kosulu ORDER BY s.olusturma_tarihi ASC"
    )->fetchAll();
} elseif ($sekme === 'benim') {
    // "Daha Sonra Bakacağım" dediğin (veya henüz sonuçlandırmadan ayrıldığın)
    // şikayetler buraya düşer — hâlâ bekliyor durumundalar ama sende kalıyorlar.
    $ifade = $pdo->prepare(
        "SELECT s.*, k.kullanici_adi AS sikayet_eden_adi, ki.kullanici_adi AS inceleyen_adi FROM sikayetler s
         JOIN kullanicilar k ON k.id = s.sikayet_eden_id
         LEFT JOIN kullanicilar ki ON ki.id = s.inceleyen_id
         WHERE s.durum = 'bekliyor' AND s.icerik_tipi NOT IN ('ayet','hadis') AND s.inceleyen_id = ? ORDER BY s.inceleme_tarihi DESC"
    );
    $ifade->execute([(int) $benim_id]);
    $sikayetler = $ifade->fetchAll();
} else {
    $sikayetler = $pdo->query(
        "SELECT s.*, k.kullanici_adi AS sikayet_eden_adi, kc.kullanici_adi AS cozen_adi FROM sikayetler s
         JOIN kullanicilar k ON k.id = s.sikayet_eden_id
         LEFT JOIN kullanicilar kc ON kc.id = s.cozen_id
         WHERE s.durum != 'bekliyor' AND s.icerik_tipi NOT IN ('ayet','hadis') ORDER BY s.cozulme_tarihi DESC LIMIT 100"
    )->fetchAll();
}

$bekleyen_sayisi = (int) $pdo->query("SELECT COUNT(*) FROM sikayetler s WHERE s.durum = 'bekliyor' AND s.icerik_tipi NOT IN ('ayet','hadis') AND $gorunurluk_kosulu")->fetchColumn();
$benim_bekleten_ifade = $pdo->prepare("SELECT COUNT(*) FROM sikayetler s WHERE s.durum = 'bekliyor' AND s.icerik_tipi NOT IN ('ayet','hadis') AND s.inceleyen_id = ?");
$benim_bekleten_ifade->execute([(int) $benim_id]);
$benim_bekleten_sayisi = (int) $benim_bekleten_ifade->fetchColumn();

// Her şikayet için içerik önizlemesi + içeriğe giden link hesapla (salt-okunur SELECT — içerik tablolarına yazılmıyor).
foreach ($sikayetler as &$s) {
    $s['onizleme'] = '';
    $s['link'] = '#';
    if ($s['icerik_tipi'] === 'ayet') {
        $q = $pdo->prepare(
            'SELECT a.ayet_no, a.meal, su.isim_turkce, su.sira_no FROM ayetler a
             JOIN sureler su ON su.id = a.sure_id WHERE a.id = ? LIMIT 1'
        );
        $q->execute([$s['icerik_id']]);
        $row = $q->fetch();
        if ($row) {
            $s['onizleme'] = $row['isim_turkce'] . ' ' . (int) $row['sira_no'] . ':' . (int) $row['ayet_no'] . ' — ' . mb_substr((string) $row['meal'], 0, 140) . '…';
            $s['link'] = url('sayfalar/kuran/ayet_detay.php?id=' . (int) $s['icerik_id']);
        }
    } elseif ($s['icerik_tipi'] === 'hadis') {
        $q = $pdo->prepare(
            'SELECT h.hadis_no, h.turkce_metin, hk.isim AS kaynak_isim FROM hadisler h
             JOIN hadis_kaynaklari hk ON hk.id = h.kaynak_id WHERE h.id = ? LIMIT 1'
        );
        $q->execute([$s['icerik_id']]);
        $row = $q->fetch();
        if ($row) {
            $s['onizleme'] = $row['kaynak_isim'] . ' — Hadis ' . $row['hadis_no'] . ' — ' . mb_substr((string) $row['turkce_metin'], 0, 140) . '…';
            $s['link'] = url('sayfalar/hadis/detay.php?id=' . (int) $s['icerik_id']);
        }
    } elseif ($s['icerik_tipi'] === 'soru') {
        $q = $pdo->prepare('SELECT id, baslik, icerik FROM sorular WHERE id = ? LIMIT 1');
        $q->execute([$s['icerik_id']]);
        $row = $q->fetch();
        if ($row) {
            $s['onizleme'] = $row['baslik'] . ' — ' . mb_substr((string) $row['icerik'], 0, 140) . '…';
            $s['link'] = url('sosyal-alan/soru_detay.php?id=' . (int) $row['id']);
        }
    } elseif ($s['icerik_tipi'] === 'cevap') {
        $q = $pdo->prepare('SELECT c.soru_id, c.icerik, so.baslik FROM cevaplar c JOIN sorular so ON so.id = c.soru_id WHERE c.id = ? LIMIT 1');
        $q->execute([$s['icerik_id']]);
        $row = $q->fetch();
        if ($row) {
            $s['onizleme'] = $row['baslik'] . ' sorusuna cevap — ' . mb_substr((string) $row['icerik'], 0, 140) . '…';
            $s['link'] = url('sosyal-alan/soru_detay.php?id=' . (int) $row['soru_id']);
        }
    } elseif ($s['icerik_tipi'] === 'kullanici') {
        $q = $pdo->prepare('SELECT kullanici_adi FROM kullanicilar WHERE id = ? LIMIT 1');
        $q->execute([$s['icerik_id']]);
        $row = $q->fetch();
        if ($row) {
            $s['onizleme'] = '@' . $row['kullanici_adi'] . ' adlı kullanıcı (mesajlaşma üzerinden şikayet edildi)';
            $s['link'] = url('sayfalar/profil.php?k=' . urlencode($row['kullanici_adi']));
        }
        $sayac = $pdo->prepare("SELECT COUNT(DISTINCT sikayet_eden_id) FROM sikayetler WHERE icerik_tipi = 'kullanici' AND icerik_id = ?");
        $sayac->execute([$s['icerik_id']]);
        $s['kullanici_sikayet_sayisi'] = (int) $sayac->fetchColumn();
    }
    if ($s['onizleme'] === '') {
        $s['onizleme'] = '(İçerik artık mevcut değil veya kaldırılmış)';
    }
}
unset($s);

$aktif_sayfa = '';
$sayfa_basligi = 'Şikayetler';
require __DIR__ . '/../dahil/sayfa_basi.php';
?>
<style>
.sik-sahne{max-width:1300px;margin:0 auto;padding:40px 20px 64px;}
.sik-ust{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:22px;}
.sik-ust h1{margin:0 0 4px;font-size:1.5rem;}
.sik-ust p{margin:0;color:var(--renk-metin-soluk);font-size:.9rem;}
.sik-geri{font-size:.86rem;color:var(--renk-metin-soluk);font-weight:600;text-decoration:none;}
.sik-sekmeler{display:flex;gap:8px;margin-bottom:20px;}
.sik-sekme{padding:9px 18px;border-radius:999px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey);color:var(--renk-metin-soluk);font-size:.86rem;font-weight:700;text-decoration:none;}
.sik-sekme.aktif{background:linear-gradient(135deg,var(--renk-mevzu),#7a2626);border-color:transparent;color:#fff;}
.sik-sekme .n{background:rgba(0,0,0,.12);border-radius:999px;padding:0 7px;margin-left:5px;font-size:.76rem;}
.sik-sekme.aktif .n{background:rgba(255,255,255,.25);}

.sik-izgara{display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:16px;align-items:stretch;}
.sik-karti{background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-left:4px solid var(--renk-mevzu);border-radius:14px;padding:18px 20px;box-shadow:var(--golge);display:flex;flex-direction:column;}
.sik-karti.cozuldu{border-left-color:var(--renk-sahih);}
.sik-karti.reddedildi{border-left-color:var(--renk-metin-soluk);}
.sik-ust-satir{display:flex;justify-content:space-between;align-items:baseline;gap:10px;flex-wrap:wrap;margin-bottom:8px;}
.sik-tip{font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.03em;color:var(--renk-mevzu);}
.sik-tarih{font-size:.74rem;color:var(--renk-metin-soluk);}
.sik-detay-link{display:inline-flex;align-items:center;gap:5px;font:inherit;font-size:.78rem;font-weight:700;color:var(--renk-vurgu);text-decoration:none;margin:2px 0 6px;background:none;border:none;padding:0;cursor:pointer;}
.sik-detay-link:hover{text-decoration:underline;}
.ad-link{color:inherit;text-decoration:none;}
.ad-link:hover{text-decoration:underline;color:var(--renk-vurgu);}

.sik-detay-modal-arkaplan{position:fixed;inset:0;background:rgba(0,0,0,.6);display:flex;align-items:center;justify-content:center;z-index:700;padding:20px;}
.sik-detay-modal-arkaplan[hidden]{display:none;}
.sik-detay-modal{position:relative;width:100%;max-width:980px;height:90vh;background:var(--renk-yuzey);border-radius:18px;box-shadow:var(--golge-belirgin);overflow:hidden;}
.sik-detay-modal iframe{width:100%;height:100%;border:none;display:block;background:var(--renk-yuzey);}
.sik-detay-modal-kapat{position:absolute;top:14px;right:14px;width:36px;height:36px;border-radius:50%;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin-soluk);font-size:1rem;cursor:pointer;z-index:2;box-shadow:var(--golge);}
.sik-detay-modal-kapat:hover{color:var(--renk-metin);}
.sik-detay-yukleniyor{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;color:var(--renk-metin-soluk);font-size:.86rem;font-weight:600;}
.sik-onizleme{display:block;font-size:.86rem;color:var(--renk-metin);background:var(--renk-yuzey-alt);border-radius:10px;padding:10px 13px;margin-bottom:10px;text-decoration:none;}
.sik-onizleme:hover{outline:1px solid var(--renk-vurgu);}
.sik-sebep{font-size:.88rem;margin-bottom:10px;}
.sik-tekrar-uyarisi{font-size:.82rem;font-weight:600;color:var(--renk-mevzu);background:color-mix(in srgb,var(--renk-mevzu) 12%,transparent);padding:6px 10px;border-radius:8px;margin-bottom:10px;}
.sik-sebep b{color:var(--renk-metin-soluk);font-weight:600;}
.sik-yazan{font-size:.78rem;color:var(--renk-metin-soluk);margin-bottom:12px;}
.sik-eylemler{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-top:auto;padding-top:12px;}
.sik-eylemler input[type=text]{flex:1;min-width:160px;padding:9px 12px;border-radius:9px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);font-size:.84rem;}
.sik-btn{padding:9px 16px;border:none;border-radius:9px;font-size:.84rem;font-weight:700;cursor:pointer;white-space:nowrap;}
.sik-btn.coz{background:linear-gradient(135deg,var(--renk-sahih),#145c38);color:#fff;}
.sik-btn.red{background:var(--renk-yuzey-alt);border:1px solid var(--renk-kenar);color:var(--renk-metin);}
.sik-sonuc-notu{font-size:.82rem;color:var(--renk-metin-soluk);font-style:italic;margin-top:auto;padding-top:12px;}
.sik-inceleme-notu{font-size:.78rem;color:var(--renk-altin);background:color-mix(in srgb,var(--renk-altin) 10%,transparent);border:1px solid color-mix(in srgb,var(--renk-altin) 30%,transparent);border-radius:8px;padding:7px 11px;margin-bottom:10px;}
.sik-inceleme-notu.sik-inceleme-ben{color:var(--renk-vurgu);background:color-mix(in srgb,var(--renk-vurgu) 10%,transparent);border-color:color-mix(in srgb,var(--renk-vurgu) 30%,transparent);}
.sik-incele-form{margin-bottom:10px;}
.sik-btn.incele{background:var(--renk-yuzey-alt);border:1px solid var(--renk-kenar);color:var(--renk-metin);width:100%;display:flex;align-items:center;justify-content:center;gap:6px;}
.sik-bos{text-align:center;padding:48px 20px;color:var(--renk-metin-soluk);font-size:.92rem;}
.sik-mesaj{padding:11px 15px;border-radius:10px;font-size:.86rem;margin-bottom:18px;font-weight:600;background:color-mix(in srgb,var(--renk-sahih) 12%,transparent);border:1px solid color-mix(in srgb,var(--renk-sahih) 35%,transparent);color:var(--renk-sahih);}
.sik-mesaj.sik-mesaj-hata{background:color-mix(in srgb,var(--renk-mevzu) 12%,transparent);border-color:color-mix(in srgb,var(--renk-mevzu) 35%,transparent);color:var(--renk-mevzu);}
</style>

<div class="sik-sahne">
  <div class="sik-ust">
    <div>
      <h1>🚩 Şikayetler</h1>
      <p>Kullanıcıların bildirdiği forum (soru/cevap) ve kullanıcı şikayetlerini incele.</p>
    </div>
    <div style="display:flex;align-items:center;gap:16px;">
      <?php if ($ayet_hadis_yetkisi_var_mi): ?>
        <a class="sik-geri" href="<?= url('yonetim/icerik_sikayetleri.php') ?>">📖 Ayet/Hadis Şikayetleri →</a>
      <?php endif; ?>
      <a class="sik-geri" href="<?= url('yonetim/index.php') ?>">&larr; Yönetim Paneli</a>
    </div>
  </div>

  <?php if (isset($_GET['basarili'])): ?>
    <div class="sik-mesaj">✅ Şikayet güncellendi.</div>
  <?php endif; ?>
  <?php if (($_GET['hata'] ?? '') === 'zaten_cozulmus'): ?>
    <div class="sik-mesaj sik-mesaj-hata">⚠️ Bu şikayet tam o sırada başka bir moderatör tarafından sonuçlandırılmış — senin işlemin uygulanmadı. Liste güncel haliyle aşağıda.</div>
  <?php elseif (($_GET['hata'] ?? '') === 'bulunamadi'): ?>
    <div class="sik-mesaj sik-mesaj-hata">⚠️ Şikayet bulunamadı, silinmiş olabilir.</div>
  <?php elseif (($_GET['hata'] ?? '') === 'gecersiz'): ?>
    <div class="sik-mesaj sik-mesaj-hata">⚠️ Geçersiz işlem.</div>
  <?php endif; ?>

  <div class="sik-sekmeler">
    <a class="sik-sekme <?= $sekme === 'bekliyor' ? 'aktif' : '' ?>" href="<?= url('yonetim/sikayetler.php') ?>">Bekleyenler <span class="n"><?= $bekleyen_sayisi ?></span></a>
    <a class="sik-sekme <?= $sekme === 'benim' ? 'aktif' : '' ?>" href="<?= url('yonetim/sikayetler.php?durum=benim') ?>">🕒 Daha Sonra Bakacaklarım <span class="n"><?= $benim_bekleten_sayisi ?></span></a>
    <a class="sik-sekme <?= $sekme === 'cozulenler' ? 'aktif' : '' ?>" href="<?= url('yonetim/sikayetler.php?durum=cozulenler') ?>">Geçmiş</a>
  </div>

  <?php if (!$sikayetler): ?>
    <div class="sik-bos">
      <?php if ($sekme === 'bekliyor'): ?>Bekleyen şikayet yok. 🎉
      <?php elseif ($sekme === 'benim'): ?>Daha sonra bakmak üzere beklettiğin bir şikayet yok.
      <?php else: ?>Henüz sonuçlanmış şikayet yok.<?php endif; ?>
    </div>
  <?php endif; ?>

  <div class="sik-izgara">
  <?php foreach ($sikayetler as $s): ?>
    <div class="sik-karti <?= guvenli($s['durum']) ?>">
      <div class="sik-ust-satir">
        <span class="sik-tip"><?= ['ayet' => '📖 Ayet', 'hadis' => '🕌 Hadis', 'soru' => '💬 Forum Sorusu', 'cevap' => '💭 Forum Cevabı', 'kullanici' => '🙍 Kullanıcı'][$s['icerik_tipi']] ?? $s['icerik_tipi'] ?></span>
        <span class="sik-tarih"><?= guvenli(date('d.m.Y H:i', strtotime((string) $s['olusturma_tarihi']))) ?></span>
      </div>
      <a class="sik-onizleme" href="<?= $s['link'] ?>" target="_blank"><?= guvenli($s['onizleme']) ?></a>
      <?php if ($s['icerik_tipi'] === 'kullanici' && ($s['kullanici_sikayet_sayisi'] ?? 0) > 1): ?>
        <div class="sik-tekrar-uyarisi">⚠️ Bu kullanıcı toplamda <b><?= (int) $s['kullanici_sikayet_sayisi'] ?></b> farklı kişi tarafından şikayet edilmiş.</div>
      <?php endif; ?>
      <div class="sik-sebep"><b>Sebep:</b> <?= guvenli($s['sebep']) ?></div>
      <div class="sik-yazan">Bildiren: <b><a class="ad-link" href="<?= url('sayfalar/profil.php?k=' . urlencode($s['sikayet_eden_adi'])) ?>" target="_blank"><?= guvenli($s['sikayet_eden_adi']) ?></a></b></div>

      <?php if ($s['durum'] === 'bekliyor'): ?>
        <?php $baskasi_inceliyor_mu = !empty($s['inceleyen_id']) && (int) $s['inceleyen_id'] !== $benim_id; ?>
        <?php if ($baskasi_inceliyor_mu): ?>
          <div class="sik-inceleme-notu">🔍 <b><a class="ad-link" href="<?= url('sayfalar/profil.php?k=' . urlencode($s['inceleyen_adi'])) ?>" target="_blank"><?= guvenli($s['inceleyen_adi']) ?></a></b> inceliyor <span style="opacity:.7;">(sadece admin görür)</span></div>
        <?php elseif (!empty($s['inceleyen_id'])): ?>
          <div class="sik-inceleme-notu sik-inceleme-ben">🔍 Bu şikayeti inceliyorsun — devam edebilirsin.</div>
        <?php endif; ?>
        <div class="sik-eylemler">
          <button type="button" class="sik-btn incele" data-sikayet-detay-ac="<?= (int) $s['id'] ?>">
            <?= empty($s['inceleyen_id']) ? '🔍 İncelemeye Al' : ($baskasi_inceliyor_mu ? '👁️ Görüntüle' : '📄 İncelemeye Devam Et') ?>
          </button>
        </div>
      <?php else: ?>
        <div class="sik-sonuc-notu">
          <?= $s['durum'] === 'cozuldu' ? '✓ Çözüldü' : '✕ Reddedildi' ?>
          — <?php if (!empty($s['cozen_adi'])): ?><a class="ad-link" href="<?= url('sayfalar/profil.php?k=' . urlencode($s['cozen_adi'])) ?>" target="_blank"><?= guvenli($s['cozen_adi']) ?></a><?php endif; ?> tarafından, <?= guvenli(date('d.m.Y H:i', strtotime((string) $s['cozulme_tarihi']))) ?>
          <?php if (!empty($s['cozum_notu'])): ?><br>Not: <?= guvenli($s['cozum_notu']) ?><?php endif; ?>
        </div>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
  </div>
</div>

<div class="sik-detay-modal-arkaplan" id="sikDetayModalArkaplan" hidden>
  <div class="sik-detay-modal">
    <button type="button" class="sik-detay-modal-kapat" id="sikDetayModalKapat" aria-label="Kapat">✕</button>
    <div class="sik-detay-yukleniyor" id="sikDetayYukleniyor">Yükleniyor…</div>
    <iframe id="sikDetayIframe" title="Şikayet Detayı"></iframe>
  </div>
</div>

<script>
(function () {
  var arkaplan = document.getElementById('sikDetayModalArkaplan');
  var iframe = document.getElementById('sikDetayIframe');
  var yukleniyor = document.getElementById('sikDetayYukleniyor');
  var kapatBtn = document.getElementById('sikDetayModalKapat');
  var temelUrl = <?= json_encode(url('yonetim/sikayet_detay.php')) ?>;

  function ac(id) {
    yukleniyor.style.display = 'flex';
    iframe.src = temelUrl + '?id=' + encodeURIComponent(id) + '&gomulu=1';
    arkaplan.hidden = false;
  }
  function kapat() {
    arkaplan.hidden = true;
    iframe.src = 'about:blank';
    window.location.reload();
  }

  document.querySelectorAll('[data-sikayet-detay-ac]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      ac(btn.getAttribute('data-sikayet-detay-ac'));
    });
  });
  iframe.addEventListener('load', function () {
    yukleniyor.style.display = 'none';
  });
  kapatBtn.addEventListener('click', kapat);
  arkaplan.addEventListener('click', function (e) { if (e.target === arkaplan) kapat(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !arkaplan.hidden) kapat(); });
})();
</script>

<?php require __DIR__ . '/../dahil/sayfa_sonu.php'; ?>
