<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../ayarlar/google_oauth_ayarlari.php';

if (isset($_SESSION['kullanici_id'])) {
    header('Location: ' . url('index.php'));
    exit;
}

$aktif_sayfa = '';
$sayfa_basligi = 'Kayıt Ol';
$sayfa_aciklama = 'Yeni hesap oluşturun.';
$hata = (string) ($_GET['hata'] ?? '');
$hata_mesajlari = [
    'gecersiz_kullanici_adi' => 'Kullanıcı adı 3-50 karakter olmalı ve yalnızca harf, rakam, alt çizgi içermeli.',
    'zayif_sifre'            => 'Şifre en az 8 karakter olmalı, harf ve rakam içermeli.',
    'sifre_eslesmiyor'       => 'Şifreler birbiriyle eşleşmiyor.',
    'gecersiz_eposta'        => 'Geçerli bir e-posta adresi girin.',
    'kullanici_adi_alinmis'  => 'Bu kullanıcı adı zaten alınmış.',
    'eposta_alinmis'         => 'Bu e-posta adresiyle zaten bir hesap var.',
];

require __DIR__ . '/../dahil/sayfa_basi.php';
?>
<style>
.kimlik-sahne{display:grid;grid-template-columns:1fr;min-height:calc(100vh - 180px);}
@media (min-width:900px){.kimlik-sahne{grid-template-columns:1.1fr 1fr;}}
.kimlik-vitrin{display:none;position:relative;overflow:hidden;background:linear-gradient(150deg,var(--renk-vurgu-koyu),var(--renk-vurgu) 55%,var(--renk-altin) 150%);color:#fff;padding:56px 48px;flex-direction:column;justify-content:center;}
@media (min-width:900px){.kimlik-vitrin{display:flex;}}
.kimlik-vitrin::before{content:"";position:absolute;inset:-20%;background-image:repeating-conic-gradient(from 0deg,rgba(255,255,255,.06) 0deg 15deg,transparent 15deg 30deg);opacity:.6;pointer-events:none;}
.kimlik-vitrin-ic{position:relative;max-width:380px;animation:kimlikYukari .6s ease both;}
.kimlik-simge{font-family:var(--yazi-arapca);font-size:3rem;line-height:1;margin-bottom:18px;opacity:.95;}
.kimlik-vitrin h2{font-size:1.7rem;margin:0 0 12px;font-weight:700;}
.kimlik-vitrin p.slogan{opacity:.88;line-height:1.6;margin:0 0 28px;font-size:.98rem;}
.kimlik-ozellikler{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:14px;}
.kimlik-ozellikler li{display:flex;align-items:center;gap:10px;font-size:.92rem;opacity:.95;}
.kimlik-ozellikler li .nokta{width:8px;height:8px;border-radius:50%;background:#fff;opacity:.85;flex-shrink:0;}
.kimlik-form-alan{display:flex;align-items:center;justify-content:center;padding:48px 20px;}
.kimlik-kart{width:100%;max-width:380px;animation:kimlikYukari .5s ease both;}
.kimlik-kart h1{font-size:1.6rem;margin:0 0 6px;}
.kimlik-alt-baslik{color:var(--renk-metin-soluk);font-size:.92rem;margin:0 0 28px;}
.kimlik-alan{margin-bottom:16px;}
.kimlik-alan label{display:block;font-size:.85rem;font-weight:600;margin-bottom:6px;color:var(--renk-metin);}
.kimlik-alan input{width:100%;padding:12px 14px;border-radius:10px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);font-size:.95rem;transition:border-color .15s,box-shadow .15s;}
.kimlik-alan input:focus{outline:none;border-color:var(--renk-vurgu);box-shadow:0 0 0 3px color-mix(in srgb,var(--renk-vurgu) 20%,transparent);}
.kimlik-alan .ipucu{font-size:.78rem;color:var(--renk-metin-soluk);font-weight:400;margin-left:4px;}
.kimlik-gonder{width:100%;padding:13px;margin-top:6px;border:none;border-radius:10px;background:linear-gradient(135deg,var(--renk-vurgu),var(--renk-vurgu-koyu));color:#fff;font-weight:700;font-size:.97rem;cursor:pointer;box-shadow:0 4px 14px color-mix(in srgb,var(--renk-vurgu) 35%,transparent);transition:transform .15s,box-shadow .15s;}
.kimlik-gonder:hover{transform:translateY(-1px);box-shadow:0 6px 18px color-mix(in srgb,var(--renk-vurgu) 45%,transparent);}
.kimlik-ayrac{display:flex;align-items:center;gap:10px;margin:22px 0;color:var(--renk-metin-soluk);font-size:.82rem;}
.kimlik-ayrac::before,.kimlik-ayrac::after{content:"";flex:1;height:1px;background:var(--renk-kenar);}
.kimlik-google{display:flex;align-items:center;justify-content:center;gap:10px;width:100%;padding:12px;border-radius:10px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey);color:var(--renk-metin);font-weight:600;font-size:.92rem;transition:background .15s,border-color .15s;}
.kimlik-google:hover{background:var(--renk-yuzey-alt);border-color:color-mix(in srgb,var(--renk-vurgu) 40%,var(--renk-kenar));}
.kimlik-alt{margin-top:26px;font-size:.9rem;color:var(--renk-metin-soluk);text-align:center;}
.kimlik-alt a{color:var(--renk-vurgu-koyu);font-weight:700;}
[data-tema="koyu"] .kimlik-alt a{color:var(--renk-vurgu);}
.kimlik-hata{display:flex;gap:10px;align-items:flex-start;background:color-mix(in srgb,var(--renk-mevzu) 12%,transparent);border:1px solid color-mix(in srgb,var(--renk-mevzu) 35%,transparent);color:var(--renk-mevzu);padding:12px 14px;border-radius:10px;font-size:.88rem;margin-bottom:20px;}
@keyframes kimlikYukari{from{opacity:0;transform:translateY(10px);}to{opacity:1;transform:none;}}
</style>

<section class="kimlik-sahne">
  <div class="kimlik-vitrin">
    <div class="kimlik-vitrin-ic">
      <div class="kimlik-simge">ﷲ</div>
      <h2>Aramıza katıl</h2>
      <p class="slogan"><?= guvenli(SITE_SLOGAN) ?></p>
      <ul class="kimlik-ozellikler">
        <li><span class="nokta"></span> Ücretsiz hesap, saniyeler içinde kayıt</li>
        <li><span class="nokta"></span> Rütbe ve puan sistemiyle ilerle</li>
        <li><span class="nokta"></span> Kendi profilinle takip et</li>
        <li><span class="nokta"></span> Yakında: sorular, cevaplar ve sosyal alan</li>
      </ul>
    </div>
  </div>

  <div class="kimlik-form-alan">
    <div class="kimlik-kart">
      <h1>Kayıt Ol</h1>
      <p class="kimlik-alt-baslik">Birkaç adımda hesabını oluştur.</p>

      <?php if ($hata !== '' && isset($hata_mesajlari[$hata])): ?>
        <div class="kimlik-hata"><span>⚠️</span><span><?= guvenli($hata_mesajlari[$hata]) ?></span></div>
      <?php endif; ?>

      <form action="<?= url('islemler/kayit_islem.php') ?>" method="post">
        <div class="kimlik-alan">
          <label for="kullanici_adi">Kullanıcı Adı</label>
          <input type="text" id="kullanici_adi" name="kullanici_adi" required minlength="3" maxlength="50" pattern="[a-zA-Z0-9_]+" autocomplete="username" autofocus>
        </div>
        <div class="kimlik-alan">
          <label for="eposta">E-posta <span class="ipucu">(opsiyonel)</span></label>
          <input type="email" id="eposta" name="eposta" autocomplete="email">
        </div>
        <div class="kimlik-alan">
          <label for="sifre">Şifre</label>
          <input type="password" id="sifre" name="sifre" required minlength="8" autocomplete="new-password">
          <div class="ipucu" style="margin-top:4px;">En az 8 karakter, harf ve rakam içermeli.</div>
        </div>
        <div class="kimlik-alan">
          <label for="sifre_tekrar">Şifre (Tekrar)</label>
          <input type="password" id="sifre_tekrar" name="sifre_tekrar" required minlength="8" autocomplete="new-password">
        </div>
        <button type="submit" class="kimlik-gonder">Kayıt Ol</button>
      </form>

      <?php if (google_oauth_aktif_mi()): ?>
        <div class="kimlik-ayrac">veya</div>
        <a href="<?= url('islemler/google_giris_baslat.php') ?>" class="kimlik-google">
          <svg width="18" height="18" viewBox="0 0 18 18" aria-hidden="true">
            <path fill="#4285F4" d="M17.64 9.2c0-.64-.06-1.25-.16-1.84H9v3.48h4.84c-.21 1.13-.84 2.09-1.79 2.73v2.27h2.9c1.7-1.56 2.69-3.86 2.69-6.64z"/>
            <path fill="#34A853" d="M9 18c2.43 0 4.47-.8 5.96-2.17l-2.9-2.27c-.8.54-1.84.86-3.06.86-2.35 0-4.34-1.59-5.05-3.72H.97v2.34C2.45 15.98 5.48 18 9 18z"/>
            <path fill="#FBBC05" d="M3.95 10.7A5.4 5.4 0 0 1 3.66 9c0-.59.1-1.17.29-1.7V4.96H.97A9 9 0 0 0 0 9c0 1.45.35 2.83.97 4.04l2.98-2.34z"/>
            <path fill="#EA4335" d="M9 3.58c1.32 0 2.51.45 3.44 1.35l2.58-2.58C13.46.89 11.43 0 9 0 5.48 0 2.45 2.02.97 4.96l2.98 2.34C4.66 5.17 6.65 3.58 9 3.58z"/>
          </svg>
          Google ile Devam Et
        </a>
      <?php endif; ?>

      <p class="kimlik-alt">Zaten hesabın var mı? <a href="<?= url('sayfalar/giris.php') ?>">Giriş yap</a></p>
    </div>
  </div>
</section>
<?php require __DIR__ . '/../dahil/sayfa_sonu.php'; ?>
