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
$ifade = $pdo->prepare('SELECT * FROM kullanicilar WHERE id = ? LIMIT 1');
$ifade->execute([$_SESSION['kullanici_id']]);
$kullanici = $ifade->fetch();
if (!$kullanici) {
    header('Location: ' . url('islemler/cikis_islem.php'));
    exit;
}

$engellenenler = engellenenler_listesi_getir($pdo, (int) $kullanici['id']);
$rutbe_bilgi = kullanici_rutbe_bilgisi($pdo, $kullanici);

$hata = (string) ($_GET['hata'] ?? '');
$basarili = isset($_GET['basarili']);
$hata_mesajlari = [
    'gecersiz_eposta'             => 'Geçerli bir e-posta adresi girin.',
    'gecersiz_avatar'             => 'Avatar alanına geçerli bir resim adresi (URL) girin.',
    'gecersiz_avatar_dosyasi'     => 'Fotoğraf yüklenemedi: yalnızca JPG, PNG, WEBP veya GIF, en fazla 3MB.',
    'mevcut_sifre_hatali'         => 'Şifre değiştirmek için mevcut şifrenizi doğru girmelisiniz.',
    'zayif_sifre'                 => 'Yeni şifre en az 8 karakter olmalı, harf ve rakam içermeli.',
    'sifre_eslesmiyor'            => 'Yeni şifreler birbiriyle eşleşmiyor.',
    'gecersiz_tarih'              => 'Doğum tarihi geçerli bir tarih olmalı.',
    'sifre_yanlis'                => 'Hesabını dondurmak için mevcut şifreni doğru girmelisin.',
];

$aktif_sayfa = '';
$sayfa_basligi = 'Profil Ayarları';
require __DIR__ . '/../dahil/sayfa_basi.php';
?>
<style>
.pdz-sahne{max-width:860px;margin:0 auto;padding:40px 20px 64px;}
.pdz-ust{text-align:center;margin-bottom:26px;}
.pdz-ust h1{margin:0 0 6px;font-size:1.5rem;}
.pdz-ust p{margin:0;color:var(--renk-metin-soluk);font-size:.9rem;}

.pdz-avatar-alani{display:flex;flex-direction:column;align-items:center;gap:14px;background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:20px;box-shadow:var(--golge-belirgin);padding:28px;margin-bottom:20px;position:relative;overflow:hidden;}
.pdz-avatar-alani::before{content:"";position:absolute;inset:0;height:70px;background:linear-gradient(135deg,var(--renk-vurgu-koyu),var(--renk-vurgu) 55%,var(--renk-altin) 150%);opacity:.12;}
.pdz-avatar-onizleme{width:104px;height:104px;border-radius:50%;background:var(--renk-vurgu-acik);color:var(--renk-vurgu-koyu);display:flex;align-items:center;justify-content:center;font-size:2.4rem;font-weight:700;overflow:hidden;box-shadow:0 0 0 4px var(--renk-yuzey),0 0 0 7px var(--renk-vurgu-acik),var(--golge-belirgin);position:relative;z-index:1;}
.pdz-avatar-onizleme img{width:100%;height:100%;object-fit:cover;}
.pdz-foto-dugme{position:relative;z-index:1;display:inline-flex;align-items:center;gap:8px;padding:10px 20px;border-radius:999px;background:linear-gradient(135deg,var(--renk-vurgu),var(--renk-vurgu-koyu));color:#fff;font-weight:700;font-size:.86rem;cursor:pointer;box-shadow:0 5px 16px color-mix(in srgb,var(--renk-vurgu) 35%,transparent);transition:transform .12s;}
.pdz-foto-dugme:hover{transform:translateY(-1px);}
.pdz-foto-dugme input{display:none;}
.pdz-foto-ipucu{font-size:.76rem;color:var(--renk-metin-soluk);position:relative;z-index:1;}
.pdz-url-ac{position:relative;z-index:1;font-size:.78rem;color:var(--renk-vurgu);background:none;border:none;cursor:pointer;text-decoration:underline;font-family:inherit;}
.pdz-url-alani{position:relative;z-index:1;width:100%;max-width:360px;display:none;margin-top:4px;}
.pdz-url-alani.acik{display:block;}
.pdz-url-alani input{width:100%;padding:9px 13px;border-radius:9px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);font-size:.84rem;}

.pdz-govde{display:grid;grid-template-columns:1fr;gap:20px;}
@media (min-width:860px){.pdz-govde{grid-template-columns:230px 1fr;align-items:start;}}

.pdz-tabs{display:flex;gap:6px;overflow-x:auto;padding-bottom:4px;margin-bottom:4px;}
@media (min-width:860px){.pdz-tabs{flex-direction:column;position:sticky;top:18px;}}
.pdz-tab{display:flex;align-items:center;gap:9px;padding:11px 14px;border-radius:12px;border:1px solid transparent;background:transparent;color:var(--renk-metin-soluk);font-weight:600;font-size:.86rem;cursor:pointer;white-space:nowrap;text-align:left;font-family:inherit;transition:background .12s,color .12s;}
.pdz-tab:hover{background:var(--renk-yuzey-alt);color:var(--renk-metin);}
.pdz-tab.aktif{background:var(--renk-vurgu-acik);color:var(--renk-vurgu-koyu);}
[data-tema="koyu"] .pdz-tab.aktif{background:color-mix(in srgb,var(--renk-vurgu) 22%,transparent);}

.pdz-panel[hidden]{display:none;}

.pdz-kart{background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:18px;box-shadow:var(--golge);padding:26px;margin-bottom:18px;}
.pdz-kart-baslik{display:flex;align-items:center;gap:10px;margin-bottom:18px;}
.pdz-kart-baslik .simge-cember{width:30px;height:30px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.92rem;flex-shrink:0;}
.pdz-kart-baslik h3{margin:0;font-size:.92rem;text-transform:uppercase;letter-spacing:.03em;color:var(--renk-metin-soluk);}
.sc-vurgu{background:var(--renk-vurgu-acik);color:var(--renk-vurgu-koyu);}
.sc-hasen{background:color-mix(in srgb,var(--renk-hasen) 16%,transparent);color:var(--renk-hasen);}
.sc-altin{background:var(--renk-altin-acik);color:var(--renk-altin);}
.sc-mevzu{background:color-mix(in srgb,var(--renk-mevzu) 14%,transparent);color:var(--renk-mevzu);}

.pdz-grid-2{display:grid;grid-template-columns:1fr;gap:16px;}
@media (min-width:560px){.pdz-grid-2{grid-template-columns:1fr 1fr;}}

.pdz-alan{margin-bottom:16px;}
.pdz-alan label{display:block;font-size:.85rem;font-weight:600;margin-bottom:6px;}
.pdz-alan input,.pdz-alan textarea,.pdz-alan select{width:100%;padding:11px 14px;border-radius:10px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);font-size:.94rem;font-family:inherit;}
.pdz-alan input:focus,.pdz-alan textarea:focus,.pdz-alan select:focus{outline:none;border-color:var(--renk-vurgu);box-shadow:0 0 0 3px color-mix(in srgb,var(--renk-vurgu) 20%,transparent);}
.pdz-ipucu{font-size:.78rem;color:var(--renk-metin-soluk);margin-top:5px;}
.pdz-sayac{font-size:.76rem;color:var(--renk-metin-soluk);text-align:right;margin-top:4px;}
.pdz-gonder{padding:13px 24px;border:none;border-radius:12px;background:linear-gradient(135deg,var(--renk-vurgu),var(--renk-vurgu-koyu));color:#fff;font-weight:700;font-size:.94rem;cursor:pointer;box-shadow:0 6px 18px color-mix(in srgb,var(--renk-vurgu) 35%,transparent);transition:transform .12s;}
.pdz-gonder:hover{transform:translateY(-1px);}
.pdz-mesaj{padding:12px 16px;border-radius:12px;font-size:.88rem;margin-bottom:20px;font-weight:600;}
.pdz-mesaj.hata{background:color-mix(in srgb,var(--renk-mevzu) 12%,transparent);border:1px solid color-mix(in srgb,var(--renk-mevzu) 35%,transparent);color:var(--renk-mevzu);}
.pdz-mesaj.basari{background:color-mix(in srgb,var(--renk-sahih) 12%,transparent);border:1px solid color-mix(in srgb,var(--renk-sahih) 35%,transparent);color:var(--renk-sahih);}

.pdz-rutbe-kutu{display:flex;align-items:center;gap:12px;padding:14px 16px;border-radius:12px;background:var(--renk-yuzey-alt);margin-bottom:18px;}
.pdz-rutbe-simge{font-size:1.6rem;}
.pdz-rutbe-metin b{display:block;font-size:.95rem;}
.pdz-rutbe-metin span{font-size:.8rem;color:var(--renk-metin-soluk);}

.pdz-sifre-sarici{position:relative;}
.pdz-sifre-sarici input{padding-right:42px;}
.pdz-goz-dugme{position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--renk-metin-soluk);display:flex;padding:4px;}
.pdz-goz-dugme:hover{color:var(--renk-metin);}
.pdz-guc-bar-dis{height:5px;border-radius:999px;background:var(--renk-kenar);margin-top:8px;overflow:hidden;}
.pdz-guc-bar-ic{height:100%;width:0;border-radius:999px;background:var(--renk-mevzu);transition:width .15s,background .15s;}
.pdz-guc-etiket{font-size:.76rem;color:var(--renk-metin-soluk);margin-top:4px;}

.pdz-toggle-satir{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;padding:13px 0;border-bottom:1px solid var(--renk-kenar);}
.pdz-toggle-satir:last-child{border-bottom:none;padding-bottom:0;}
.pdz-toggle-metin b{display:block;font-size:.89rem;margin-bottom:2px;}
.pdz-toggle-metin span{display:block;font-size:.78rem;color:var(--renk-metin-soluk);line-height:1.5;}
.pdz-anahtar{position:relative;display:inline-block;width:42px;height:24px;flex-shrink:0;margin-top:2px;}
.pdz-anahtar input{opacity:0;width:0;height:0;}
.pdz-anahtar-iz{position:absolute;inset:0;background:var(--renk-kenar);border-radius:999px;cursor:pointer;transition:.15s;}
.pdz-anahtar-iz::before{content:"";position:absolute;width:18px;height:18px;left:3px;top:3px;background:#fff;border-radius:50%;transition:.15s;box-shadow:0 1px 3px rgba(0,0,0,.3);}
.pdz-anahtar input:checked + .pdz-anahtar-iz{background:var(--renk-vurgu);}
.pdz-anahtar input:checked + .pdz-anahtar-iz::before{transform:translateX(18px);}

.pdz-oturum-kutu{display:flex;align-items:center;gap:12px;padding:14px 16px;border-radius:12px;background:var(--renk-yuzey-alt);font-size:.85rem;margin-bottom:10px;}
.pdz-oturum-kutu b{display:block;}
.pdz-oturum-not{font-size:.78rem;color:var(--renk-metin-soluk);}

.pdz-tehlike-kart{background:var(--renk-yuzey);border:1px solid color-mix(in srgb,var(--renk-mevzu) 35%,var(--renk-kenar));border-radius:18px;padding:26px;}
.pdz-tehlike-kart p{font-size:.86rem;color:var(--renk-metin-soluk);line-height:1.6;margin:0 0 16px;}
.pdz-tehlike-form{display:flex;gap:10px;flex-wrap:wrap;align-items:center;}
.pdz-tehlike-form input{flex:1;min-width:180px;padding:11px 14px;border-radius:10px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);font-size:.9rem;}
.pdz-dondur-dugme{padding:11px 18px;border:1px solid var(--renk-mevzu);border-radius:10px;background:transparent;color:var(--renk-mevzu);font-weight:700;font-size:.86rem;cursor:pointer;white-space:nowrap;}
.pdz-dondur-dugme:hover{background:color-mix(in srgb,var(--renk-mevzu) 10%,transparent);}

.pdz-engel-liste{display:flex;flex-direction:column;gap:10px;}
.pdz-engel-satir{display:flex;align-items:center;gap:12px;padding:10px 12px;border-radius:12px;background:var(--renk-yuzey-alt);border:1px solid var(--renk-kenar);}
.pdz-engel-av{width:36px;height:36px;border-radius:50%;background:var(--renk-vurgu-acik);color:var(--renk-vurgu-koyu);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.86rem;flex-shrink:0;overflow:hidden;}
.pdz-engel-av img{width:100%;height:100%;object-fit:cover;}
.pdz-engel-ad{flex:1;min-width:0;font-weight:600;font-size:.88rem;text-decoration:none;color:inherit;}
.pdz-engel-kaldir{padding:7px 14px;border:none;border-radius:999px;background:transparent;border:1px solid color-mix(in srgb,var(--renk-mevzu) 40%,transparent);color:var(--renk-mevzu);font-weight:700;font-size:.78rem;cursor:pointer;white-space:nowrap;}
.pdz-engel-kaldir:hover{background:color-mix(in srgb,var(--renk-mevzu) 10%,transparent);}
.pdz-engel-bos{color:var(--renk-metin-soluk);font-size:.88rem;}
</style>

<div class="pdz-sahne">
  <div class="pdz-ust">
    <h1>Profil Ayarları</h1>
    <p>Profilini, gizliliğini ve hesap tercihlerini buradan yönetebilirsin.</p>
  </div>

  <?php if ($hata !== '' && isset($hata_mesajlari[$hata])): ?>
    <div class="pdz-mesaj hata">⚠️ <?= guvenli($hata_mesajlari[$hata]) ?></div>
  <?php elseif ($basarili): ?>
    <div class="pdz-mesaj basari">✅ Değişiklikler kaydedildi.</div>
  <?php endif; ?>

  <div class="pdz-govde">
    <nav class="pdz-tabs">
      <button type="button" class="pdz-tab aktif" data-tab-btn="genel">👤 Genel Profil</button>
      <button type="button" class="pdz-tab" data-tab-btn="gizlilik">🕶️ Gizlilik &amp; Mesaj</button>
      <button type="button" class="pdz-tab" data-tab-btn="hesap">🔒 Hesap &amp; Güvenlik</button>
      <button type="button" class="pdz-tab" data-tab-btn="bildirim">🔔 Bildirimler</button>
      <button type="button" class="pdz-tab" data-tab-btn="engellenen">🚫 Engellenenler</button>
    </nav>

    <div>
      <form action="<?= url('islemler/profil_duzenle_islem.php') ?>" method="post" enctype="multipart/form-data" id="pdzAnaForm">

        <div class="pdz-panel" data-panel="genel">
          <div class="pdz-avatar-alani">
            <div class="pdz-avatar-onizleme" id="pdz-onizleme">
              <?php if (!empty($kullanici['avatar_url'])): ?>
                <img src="<?= guvenli($kullanici['avatar_url']) ?>" alt="" id="pdz-onizleme-img">
              <?php else: ?>
                <span id="pdz-onizleme-harf"><?= guvenli(mb_strtoupper(mb_substr($kullanici['kullanici_adi'], 0, 1, 'UTF-8'), 'UTF-8')) ?></span>
                <img id="pdz-onizleme-img" style="display:none;" alt="">
              <?php endif; ?>
            </div>
            <label class="pdz-foto-dugme">
              📷 Fotoğraf Yükle
              <input type="file" name="avatar_dosya" id="pdz-dosya" accept="image/png,image/jpeg,image/webp,image/gif">
            </label>
            <div class="pdz-foto-ipucu">JPG, PNG, WEBP veya GIF — en fazla 3MB</div>
            <button type="button" class="pdz-url-ac" id="pdz-url-ac-buton">...veya bir resim adresi (URL) kullan</button>
            <div class="pdz-url-alani" id="pdz-url-alani">
              <?php /* type="text" kasıtlı: type="url" yerleşik doğrulaması, dosya yüklemesinden
                     gelen site-göreli yolları (ör. /islamokulu/kaynaklar/uploads/...) geçersiz sayıp
                     bu alan gizliyken (henüz "...veya bir resim adresi kullan" açılmamışken) formu
                     SESSİZCE engelliyordu — tüm "Kaydet çalışmıyor" vakalarının asıl sebebiydi. */ ?>
              <input type="text" name="avatar_url" value="<?= guvenli($kullanici['avatar_url'] ?? '') ?>" placeholder="https://...">
            </div>
          </div>

          <div class="pdz-rutbe-kutu">
            <span class="pdz-rutbe-simge"><?= $rutbe_bilgi['simge'] ?></span>
            <div class="pdz-rutbe-metin">
              <b><?= guvenli($rutbe_bilgi['etiket']) ?></b>
              <span><?= (int) $kullanici['puan'] ?> puan · <?= guvenli(date('d.m.Y', strtotime((string) $kullanici['kayit_tarihi']))) ?> tarihinden beri üye</span>
            </div>
          </div>

          <div class="pdz-kart">
            <div class="pdz-kart-baslik"><span class="simge-cember sc-vurgu">👤</span><h3>Genel Bilgiler</h3></div>
            <div class="pdz-alan">
              <label>Ad Soyad <span style="font-weight:400;color:var(--renk-metin-soluk);">(isteğe bağlı, herkese açık değil)</span></label>
              <input type="text" name="ad_soyad" value="<?= guvenli($kullanici['ad_soyad'] ?? '') ?>" maxlength="100">
            </div>
            <div class="pdz-alan">
              <label>E-posta</label>
              <input type="email" name="eposta" value="<?= guvenli($kullanici['eposta'] ?? '') ?>">
              <div class="pdz-ipucu">Bildirimler ve hesap kurtarma için kullanılır.</div>
            </div>
            <div class="pdz-alan">
              <label>Hakkında</label>
              <textarea name="hakkinda" id="pdzHakkinda" rows="4" maxlength="1000"><?= guvenli($kullanici['hakkinda'] ?? '') ?></textarea>
              <div class="pdz-sayac"><span id="pdzHakkindaSayac"><?= mb_strlen((string) ($kullanici['hakkinda'] ?? '')) ?></span>/1000</div>
            </div>
            <div class="pdz-alan">
              <label>İlgi Alanları / İlim Dalları <span style="font-weight:400;color:var(--renk-metin-soluk);">(virgülle ayırın)</span></label>
              <input type="text" name="ilgi_alanlari" value="<?= guvenli($kullanici['ilgi_alanlari'] ?? '') ?>" maxlength="500" placeholder="Örn: Tefsir, Hadis, Fıkıh">
            </div>
            <div class="pdz-grid-2">
              <div class="pdz-alan">
                <label>Şehir</label>
                <input type="text" name="sehir" value="<?= guvenli($kullanici['sehir'] ?? '') ?>" maxlength="100">
              </div>
              <div class="pdz-alan">
                <label>Ülke</label>
                <input type="text" name="ulke" value="<?= guvenli($kullanici['ulke'] ?? '') ?>" maxlength="100">
              </div>
            </div>
            <div class="pdz-alan" style="margin-bottom:0;">
              <label>Doğum Tarihi</label>
              <input type="date" name="dogum_tarihi" value="<?= guvenli($kullanici['dogum_tarihi'] ?? '') ?>">
            </div>
          </div>
        </div>

        <div class="pdz-panel" data-panel="gizlilik" hidden>
          <div class="pdz-kart">
            <div class="pdz-kart-baslik"><span class="simge-cember sc-altin">🕶️</span><h3>Profil Görünürlüğü</h3></div>
            <div class="pdz-alan" style="margin-bottom:0;">
              <label>Profilimi kimler görebilsin?</label>
              <?php $gorunurluk_deger = $kullanici['profil_gorunurlugu'] ?? 'herkese_acik'; ?>
              <select name="profil_gorunurlugu">
                <option value="herkese_acik" <?= $gorunurluk_deger === 'herkese_acik' ? 'selected' : '' ?>>Herkese Açık</option>
                <option value="sadece_arkadaslar" <?= $gorunurluk_deger === 'sadece_arkadaslar' ? 'selected' : '' ?>>Sadece Arkadaşlarım</option>
                <option value="gizli" <?= $gorunurluk_deger === 'gizli' ? 'selected' : '' ?>>Gizli (sadece ben görebilirim)</option>
              </select>
              <div class="pdz-ipucu">"Sadece Arkadaşlarım" veya "Gizli" seçersen, uygun olmayan ziyaretçiler profilini göremez.</div>
            </div>
          </div>

          <div class="pdz-kart">
            <div class="pdz-kart-baslik"><span class="simge-cember sc-vurgu">💬</span><h3>Duvar ve Mesaj</h3></div>
            <div class="pdz-alan">
              <label>Duvarıma kimler yorum yazabilsin?</label>
              <?php $duvar_deger = $kullanici['duvar_yorum_izni'] ?? 'herkes'; ?>
              <select name="duvar_yorum_izni">
                <option value="herkes" <?= $duvar_deger === 'herkes' ? 'selected' : '' ?>>Herkes</option>
                <option value="arkadaslar" <?= $duvar_deger === 'arkadaslar' ? 'selected' : '' ?>>Sadece Arkadaşlarım</option>
                <option value="kapali" <?= $duvar_deger === 'kapali' ? 'selected' : '' ?>>Kimse (kapalı)</option>
              </select>
            </div>
            <div class="pdz-alan" style="margin-bottom:0;">
              <label>Bana kimler özel mesaj gönderebilsin?</label>
              <?php $dm_deger = $kullanici['dm_izni'] ?? 'herkes'; ?>
              <select name="dm_izni">
                <option value="herkes" <?= $dm_deger === 'herkes' ? 'selected' : '' ?>>Herkes</option>
                <option value="arkadaslar" <?= $dm_deger === 'arkadaslar' ? 'selected' : '' ?>>Sadece Arkadaşlarım</option>
                <option value="kimse" <?= $dm_deger === 'kimse' ? 'selected' : '' ?>>Kimse</option>
              </select>
            </div>
          </div>

          <div class="pdz-kart">
            <div class="pdz-kart-baslik"><span class="simge-cember sc-hasen">👁️</span><h3>Çevrimiçi ve Görünürlük</h3></div>
            <div class="pdz-toggle-satir">
              <div class="pdz-toggle-metin"><b>Çevrimiçi durumumu gizle</b><span>Açıksan, aktifken yanında "Çevrimiçi" yeşil nokta görünmez.</span></div>
              <label class="pdz-anahtar"><input type="checkbox" name="cevrimici_gizli" value="1" <?= !empty($kullanici['cevrimici_gizli']) ? 'checked' : '' ?>><span class="pdz-anahtar-iz"></span></label>
            </div>
            <div class="pdz-toggle-satir">
              <div class="pdz-toggle-metin"><b>Son görülme bilgimi gizle</b><span>Bunu kapatırsan başkalarının son görülme zamanını da göremezsin (karşılıklıdır).</span></div>
              <label class="pdz-anahtar"><input type="checkbox" name="son_gorulme_gizli" value="1" <?= !empty($kullanici['son_gorulme_gizli']) ? 'checked' : '' ?>><span class="pdz-anahtar-iz"></span></label>
            </div>
            <div class="pdz-toggle-satir">
              <div class="pdz-toggle-metin"><b>Okundu bilgimi (çift tik) gizle</b><span>Bunu kapatırsan başkalarının okundu bilgisini de göremezsin (karşılıklıdır).</span></div>
              <label class="pdz-anahtar"><input type="checkbox" name="okundu_bilgisi_kapali" value="1" <?= !empty($kullanici['okundu_bilgisi_kapali']) ? 'checked' : '' ?>><span class="pdz-anahtar-iz"></span></label>
            </div>
            <div class="pdz-toggle-satir">
              <div class="pdz-toggle-metin"><b>Teşekkür edenler listesinde adım görünmesin</b><span>Adın "Teşekkür Edenler" listesinde gizlenir; teşekkür sayın yine de görünür.</span></div>
              <label class="pdz-anahtar"><input type="checkbox" name="tesekkur_gizli" value="1" <?= !empty($kullanici['tesekkur_gizli']) ? 'checked' : '' ?>><span class="pdz-anahtar-iz"></span></label>
            </div>
          </div>
        </div>

        <div class="pdz-panel" data-panel="hesap" hidden>
          <div class="pdz-kart">
            <div class="pdz-kart-baslik"><span class="simge-cember sc-hasen">🔑</span><h3>Şifre Değiştir</h3></div>
            <div class="pdz-alan">
              <label>Yeni Şifre</label>
              <div class="pdz-sifre-sarici">
                <input type="password" name="yeni_sifre" id="pdzYeniSifre" minlength="8" autocomplete="new-password" placeholder="Değiştirmek istemiyorsanız boş bırakın">
                <button type="button" class="pdz-goz-dugme" data-goz-hedef="pdzYeniSifre"><?= ikon('eye', 17) ?></button>
              </div>
              <div class="pdz-guc-bar-dis"><div class="pdz-guc-bar-ic" id="pdzGucBar"></div></div>
              <div class="pdz-guc-etiket" id="pdzGucEtiket"></div>
            </div>
            <div class="pdz-alan" style="margin-bottom:0;">
              <label>Yeni Şifre (Tekrar)</label>
              <div class="pdz-sifre-sarici">
                <input type="password" name="yeni_sifre_tekrar" id="pdzYeniSifreTekrar" minlength="8" autocomplete="new-password">
                <button type="button" class="pdz-goz-dugme" data-goz-hedef="pdzYeniSifreTekrar"><?= ikon('eye', 17) ?></button>
              </div>
            </div>
          </div>

          <div class="pdz-kart">
            <div class="pdz-kart-baslik"><span class="simge-cember sc-altin">✅</span><h3>Doğrulama</h3></div>
            <div class="pdz-alan" style="margin-bottom:0;">
              <label>Mevcut Şifre <span style="font-weight:400;color:var(--renk-metin-soluk);">(şifre değiştirirken gerekli)</span></label>
              <div class="pdz-sifre-sarici">
                <input type="password" name="mevcut_sifre" id="pdzMevcutSifre" autocomplete="current-password">
                <button type="button" class="pdz-goz-dugme" data-goz-hedef="pdzMevcutSifre"><?= ikon('eye', 17) ?></button>
              </div>
            </div>
          </div>

          <div class="pdz-kart">
            <div class="pdz-kart-baslik"><span class="simge-cember sc-vurgu">💻</span><h3>Aktif Oturum</h3></div>
            <div class="pdz-oturum-kutu">
              <span>🖥️</span>
              <div>
                <b>Bu cihaz — şu anki oturumun</b>
                <?= guvenli(date('d.m.Y H:i', strtotime((string) ($kullanici['son_giris_tarihi'] ?? 'now')))) ?> · <?= guvenli((string) ($kullanici['son_ip_adresi'] ?? '—')) ?>
              </div>
            </div>
            <div class="pdz-oturum-not">Bu basit bir görünümdür; şu anda birden fazla cihaz/oturumun ayrı ayrı listelenmesi veya uzaktan kapatılması desteklenmiyor.</div>
          </div>
        </div>

        <div class="pdz-panel" data-panel="bildirim" hidden>
          <div class="pdz-kart">
            <div class="pdz-kart-baslik"><span class="simge-cember sc-vurgu">🔔</span><h3>Bildirim Tercihleri</h3></div>
            <div class="pdz-toggle-satir">
              <div class="pdz-toggle-metin"><b>Sorularıma cevap geldiğinde</b></div>
              <label class="pdz-anahtar"><input type="checkbox" name="bildirim_cevap" value="1" <?= !empty($kullanici['bildirim_cevap']) ? 'checked' : '' ?>><span class="pdz-anahtar-iz"></span></label>
            </div>
            <div class="pdz-toggle-satir">
              <div class="pdz-toggle-metin"><b>Birisi bana teşekkür ettiğinde</b></div>
              <label class="pdz-anahtar"><input type="checkbox" name="bildirim_tesekkur" value="1" <?= !empty($kullanici['bildirim_tesekkur']) ? 'checked' : '' ?>><span class="pdz-anahtar-iz"></span></label>
            </div>
            <div class="pdz-toggle-satir">
              <div class="pdz-toggle-metin"><b>Duvarıma yorum yazıldığında</b></div>
              <label class="pdz-anahtar"><input type="checkbox" name="bildirim_duvar_yorum" value="1" <?= !empty($kullanici['bildirim_duvar_yorum']) ? 'checked' : '' ?>><span class="pdz-anahtar-iz"></span></label>
            </div>
            <div class="pdz-toggle-satir">
              <div class="pdz-toggle-metin"><b>Arkadaşlık isteği geldiğinde</b></div>
              <label class="pdz-anahtar"><input type="checkbox" name="bildirim_arkadaslik" value="1" <?= !empty($kullanici['bildirim_arkadaslik']) ? 'checked' : '' ?>><span class="pdz-anahtar-iz"></span></label>
            </div>
            <div class="pdz-toggle-satir">
              <div class="pdz-toggle-metin"><b>Özel mesaj geldiğinde</b><span>Şu anda sadece tercih olarak saklanır; anlık bildirim/e-posta altyapısı henüz yok.</span></div>
              <label class="pdz-anahtar"><input type="checkbox" name="bildirim_mesaj" value="1" <?= !empty($kullanici['bildirim_mesaj']) ? 'checked' : '' ?>><span class="pdz-anahtar-iz"></span></label>
            </div>
            <div class="pdz-toggle-satir">
              <div class="pdz-toggle-metin"><b>Haftalık e-posta özeti</b><span>Şu anda sadece tercih olarak saklanır; e-posta gönderim altyapısı henüz yok.</span></div>
              <label class="pdz-anahtar"><input type="checkbox" name="bildirim_eposta_ozet" value="1" <?= !empty($kullanici['bildirim_eposta_ozet']) ? 'checked' : '' ?>><span class="pdz-anahtar-iz"></span></label>
            </div>
          </div>
        </div>

        <div class="pdz-panel" data-panel="genel gizlilik hesap bildirim">
          <button type="submit" class="pdz-gonder">Tüm Değişiklikleri Kaydet</button>
          <a href="<?= url('sayfalar/profil.php') ?>" style="margin-left:14px;font-size:.9rem;color:var(--renk-metin-soluk);font-weight:600;">İptal</a>
        </div>
      </form>

      <div class="pdz-panel" data-panel="hesap" hidden>
        <div class="pdz-tehlike-kart">
          <div class="pdz-kart-baslik" style="margin-bottom:10px;"><span class="simge-cember sc-mevzu">⚠️</span><h3>Tehlikeli Bölge</h3></div>
          <p>Hesabını dondurursan oturumun kapatılır ve "pasif" duruma geçersin. Geri açmak için şimdilik yönetimle iletişime geçmen gerekir.</p>
          <form class="pdz-tehlike-form" method="post" action="<?= url('islemler/hesabimi_dondur_islem.php') ?>" onsubmit="return confirm('Hesabını dondurmak istediğine emin misin? Oturumun kapatılacak.');">
            <input type="password" name="mevcut_sifre" placeholder="Mevcut şifren" required autocomplete="current-password">
            <button type="submit" class="pdz-dondur-dugme"><?= ikon('triangle-alert', 15) ?> Hesabımı Dondur</button>
          </form>
        </div>
      </div>

      <div class="pdz-panel" data-panel="engellenen" hidden>
        <div class="pdz-kart">
          <div class="pdz-kart-baslik"><span class="simge-cember sc-mevzu">🚫</span><h3>Engellediklerin</h3></div>
          <?php if ($engellenenler): ?>
            <div class="pdz-engel-liste">
              <?php foreach ($engellenenler as $e): ?>
                <div class="pdz-engel-satir">
                  <div class="pdz-engel-av">
                    <?php if (!empty($e['avatar_url'])): ?>
                      <img src="<?= guvenli($e['avatar_url']) ?>" alt="">
                    <?php else: ?>
                      <?= guvenli(mb_strtoupper(mb_substr($e['kullanici_adi'], 0, 1, 'UTF-8'), 'UTF-8')) ?>
                    <?php endif; ?>
                  </div>
                  <a class="pdz-engel-ad" href="<?= url('sayfalar/profil.php?k=' . urlencode($e['kullanici_adi'])) ?>"><?= guvenli($e['kullanici_adi']) ?></a>
                  <form method="post" action="<?= url('islemler/engelle_islem.php') ?>">
                    <input type="hidden" name="kullanici_id" value="<?= (int) $e['id'] ?>">
                    <input type="hidden" name="donus" value="<?= guvenli(url('sayfalar/profil_duzenle.php')) ?>">
                    <button type="submit" class="pdz-engel-kaldir">Engeli Kaldır</button>
                  </form>
                </div>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <div class="pdz-engel-bos">Henüz kimseyi engellemedin.</div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
(function () {
  // --- Sekme geçişi: aynı data-panel değerine sahip TÜM elemanları (ana formun
  // içindekiler ve dışındaki Tehlikeli Bölge / Engellenenler blokları) birlikte
  // göster/gizle. Ana form tek parça kaldığı için "Kaydet" tüm sekmelerin
  // alanlarını her zaman birlikte gönderir (gizli alanlar da formla gider).
  var dugmeler = document.querySelectorAll('[data-tab-btn]');
  var paneller = document.querySelectorAll('[data-panel]');
  dugmeler.forEach(function (dugme) {
    dugme.addEventListener('click', function () {
      var hedef = dugme.getAttribute('data-tab-btn');
      dugmeler.forEach(function (d) { d.classList.toggle('aktif', d === dugme); });
      paneller.forEach(function (p) {
        var anahtarlar = p.getAttribute('data-panel').split(/\s+/);
        p.hidden = anahtarlar.indexOf(hedef) === -1;
      });
    });
  });

  // --- Avatar önizleme ---
  var dosyaInput = document.getElementById('pdz-dosya');
  var onizlemeImg = document.getElementById('pdz-onizleme-img');
  var onizlemeHarf = document.getElementById('pdz-onizleme-harf');
  var urlAcButon = document.getElementById('pdz-url-ac-buton');
  var urlAlani = document.getElementById('pdz-url-alani');

  if (dosyaInput) {
    dosyaInput.addEventListener('change', function () {
      var dosya = dosyaInput.files && dosyaInput.files[0];
      if (!dosya) return;
      var okuyucu = new FileReader();
      okuyucu.onload = function (e) {
        if (onizlemeImg) { onizlemeImg.src = e.target.result; onizlemeImg.style.display = 'block'; }
        if (onizlemeHarf) { onizlemeHarf.style.display = 'none'; }
      };
      okuyucu.readAsDataURL(dosya);
    });
  }
  if (urlAcButon && urlAlani) {
    urlAcButon.addEventListener('click', function () { urlAlani.classList.toggle('acik'); });
  }

  // --- Hakkında karakter sayacı ---
  var hakkinda = document.getElementById('pdzHakkinda');
  var sayac = document.getElementById('pdzHakkindaSayac');
  if (hakkinda && sayac) {
    hakkinda.addEventListener('input', function () { sayac.textContent = hakkinda.value.length; });
  }

  // --- Şifre göster/gizle ---
  document.querySelectorAll('.pdz-goz-dugme').forEach(function (dugme) {
    dugme.addEventListener('click', function () {
      var hedef = document.getElementById(dugme.getAttribute('data-goz-hedef'));
      if (!hedef) return;
      hedef.type = hedef.type === 'password' ? 'text' : 'password';
    });
  });

  // --- Şifre gücü göstergesi ---
  var yeniSifre = document.getElementById('pdzYeniSifre');
  var gucBar = document.getElementById('pdzGucBar');
  var gucEtiket = document.getElementById('pdzGucEtiket');
  if (yeniSifre && gucBar && gucEtiket) {
    yeniSifre.addEventListener('input', function () {
      var deger = yeniSifre.value;
      var puan = 0;
      if (deger.length >= 6) puan++;
      if (deger.length >= 10) puan++;
      if (/[a-z]/.test(deger) && /[A-Z]/.test(deger)) puan++;
      if (/[0-9]/.test(deger)) puan++;
      if (/[^a-zA-Z0-9]/.test(deger)) puan++;
      var renkler = ['var(--renk-mevzu)', 'var(--renk-mevzu)', 'var(--renk-altin)', 'var(--renk-altin)', 'var(--renk-sahih)', 'var(--renk-sahih)'];
      var etiketler = ['', 'Zayıf', 'Orta', 'Orta', 'Güçlü', 'Çok Güçlü'];
      var yuzde = deger.length === 0 ? 0 : Math.min(100, (puan / 5) * 100);
      gucBar.style.width = yuzde + '%';
      gucBar.style.background = renkler[puan];
      gucEtiket.textContent = deger.length === 0 ? '' : etiketler[puan];
    });
  }
})();
</script>
<?php require __DIR__ . '/../dahil/sayfa_sonu.php'; ?>
