<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';
require_once __DIR__ . '/../dahil/sosyal_yardimci.php';

if (!isset($_SESSION['kullanici_id'])) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}

$pdo = veritabani_baglan();
$benim_id = (int) $_SESSION['kullanici_id'];

$sorgu = trim((string) ($_GET['q'] ?? ''));
$sonuclar = [];
if ($sorgu !== '') {
    $ifade = $pdo->prepare(
        "SELECT * FROM kullanicilar
         WHERE hesap_durumu = 'aktif' AND kullanici_adi LIKE ?
         ORDER BY (kullanici_adi = ?) DESC, puan DESC, kullanici_adi ASC
         LIMIT 40"
    );
    $ifade->execute(['%' . $sorgu . '%', $sorgu]);
    $sonuclar = $ifade->fetchAll();
}

$aktif_sayfa = '';
$sayfa_basligi = 'Kullanıcı Ara';
$sayfa_aciklama = SITE_ADI . ' üyeleri arasında kullanıcı adına göre ara.';
require __DIR__ . '/../dahil/sayfa_basi.php';
?>
<style>
.ka-sahne{max-width:760px;margin:0 auto;padding:40px 20px 64px;}
.ka-ust{margin-bottom:22px;}
.ka-ust h1{margin:0 0 4px;font-size:1.5rem;}
.ka-ust p{margin:0;color:var(--renk-metin-soluk);font-size:.9rem;}
.ka-form{display:flex;gap:10px;margin:20px 0 26px;}
.ka-form input[type="text"]{flex:1;padding:13px 18px;border-radius:999px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey);color:var(--renk-metin);font-size:.95rem;}
.ka-form input[type="text"]:focus{outline:2px solid var(--renk-vurgu);outline-offset:1px;}
.ka-form button{padding:13px 26px;border:none;border-radius:999px;background:linear-gradient(135deg,var(--renk-vurgu),var(--renk-vurgu-koyu));color:#fff;font-weight:700;font-size:.9rem;cursor:pointer;white-space:nowrap;}
.ka-sayac{font-size:.84rem;color:var(--renk-metin-soluk);margin:0 0 14px;}
.ka-liste{display:flex;flex-direction:column;gap:10px;}
.ka-satir{display:flex;align-items:center;gap:14px;padding:14px 16px;background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:14px;text-decoration:none;color:inherit;transition:border-color .14s,transform .14s,box-shadow .14s;}
.ka-satir:hover{border-color:var(--renk-vurgu);transform:translateY(-1px);box-shadow:var(--golge);}
.ka-av{width:46px;height:46px;border-radius:50%;background:var(--renk-vurgu-acik);color:var(--renk-vurgu-koyu);display:flex;align-items:center;justify-content:center;font-size:1.1rem;font-weight:700;flex-shrink:0;overflow:hidden;}
.ka-av img{width:100%;height:100%;object-fit:cover;}
.ka-govde{flex:1;min-width:0;}
.ka-ad{font-weight:700;font-size:.96rem;margin:0 0 3px;display:flex;align-items:center;gap:7px;flex-wrap:wrap;}
.ka-rutbe{font-size:.72rem;font-weight:700;padding:2px 10px;border-radius:999px;background:var(--renk-vurgu-acik);color:var(--renk-vurgu-koyu);white-space:nowrap;}
.ka-puan{font-size:.8rem;color:var(--renk-metin-soluk);}
.ka-bos{text-align:center;padding:56px 20px;color:var(--renk-metin-soluk);background:var(--renk-yuzey);border:1px dashed var(--renk-kenar);border-radius:16px;}
.ka-bos .simge{font-size:2.2rem;margin-bottom:10px;}
@media (max-width:480px){
  .ka-form{flex-wrap:wrap;}
  .ka-form button{flex:1;}
  .ka-form input[type="text"]{flex:1 1 100%;}
}
</style>

<div class="ka-sahne">
  <div class="ka-ust">
    <h1>🔍 Kullanıcı Ara</h1>
    <p>Kullanıcı adına göre üye ara, profiline git.</p>
  </div>

  <form class="ka-form" method="get" action="<?= url('sayfalar/kullanici_ara.php') ?>">
    <input type="text" name="q" value="<?= guvenli($sorgu) ?>" placeholder="Kullanıcı adı..." autofocus>
    <button type="submit">Ara</button>
  </form>

  <?php if ($sorgu === ''): ?>
    <div class="ka-bos">
      <div class="simge">👤</div>
      Aramak istediğin kullanıcı adını yukarı yaz.
    </div>
  <?php elseif (!$sonuclar): ?>
    <div class="ka-bos">
      <div class="simge">🕊️</div>
      "<?= guvenli($sorgu) ?>" için bir sonuç bulunamadı.
    </div>
  <?php else: ?>
    <p class="ka-sayac"><?= count($sonuclar) ?> sonuç bulundu.</p>
    <div class="ka-liste">
      <?php foreach ($sonuclar as $u): $rutbe = kullanici_rutbe_bilgisi($pdo, $u); ?>
        <a class="ka-satir" href="<?= url('sayfalar/profil.php?k=' . urlencode($u['kullanici_adi'])) ?>">
          <div class="ka-av">
            <?php if (!empty($u['avatar_url'])): ?>
              <img src="<?= guvenli($u['avatar_url']) ?>" alt="">
            <?php else: ?>
              <?= guvenli(mb_strtoupper(mb_substr($u['kullanici_adi'], 0, 1, 'UTF-8'), 'UTF-8')) ?>
            <?php endif; ?>
          </div>
          <div class="ka-govde">
            <div class="ka-ad">
              <?= guvenli($u['kullanici_adi']) ?>
              <span class="ka-rutbe"><?= $rutbe['simge'] ?> <?= guvenli(ucwords(str_replace('_', ' ', (string) $rutbe['etiket']))) ?></span>
            </div>
            <div class="ka-puan"><?= (int) $u['puan'] ?> puan</div>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../dahil/sayfa_sonu.php'; ?>
