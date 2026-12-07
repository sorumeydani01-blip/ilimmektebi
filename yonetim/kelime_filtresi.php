<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';
require_once __DIR__ . '/../dahil/kelime_filtresi.php';

$pdo = veritabani_baglan();
$kullanici_id = $_SESSION['kullanici_id'] ?? null;

if (!$kullanici_id || !(kullanici_admin_mi($pdo, (int) $kullanici_id) || moderator_yetkisi_var_mi($pdo, (int) $kullanici_id, 'kelime_filtresi_yonetme'))) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}

$kelimeler = yasakli_kelimeler_listesi($pdo);
$eklendi = isset($_GET['eklendi']) ? (int) $_GET['eklendi'] : null;
$zaten = (int) ($_GET['zaten'] ?? 0);
$silindi = isset($_GET['silindi']) ? (int) $_GET['silindi'] : null;
$hata = (string) ($_GET['hata'] ?? '');

$aktif_sayfa = '';
$sayfa_basligi = 'Kelime Filtresi';
require __DIR__ . '/../dahil/sayfa_basi.php';
?>
<style>
.kf-sahne{max-width:820px;margin:0 auto;padding:40px 20px 72px;}
.kf-geri{display:inline-block;margin-bottom:16px;font-size:.86rem;color:var(--renk-metin-soluk);font-weight:600;text-decoration:none;}
.kf-geri:hover{color:var(--renk-vurgu);}
.kf-ust{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:22px;}
.kf-ust h1{margin:0 0 6px;font-size:1.6rem;font-weight:800;letter-spacing:-.01em;}
.kf-ust p{margin:0;color:var(--renk-metin-soluk);font-size:.92rem;max-width:520px;line-height:1.55;}
.kf-sayac{display:flex;flex-direction:column;align-items:center;justify-content:center;min-width:96px;padding:12px 18px;border-radius:16px;background:linear-gradient(135deg,var(--renk-vurgu),var(--renk-vurgu-koyu));color:#fff;box-shadow:0 10px 24px color-mix(in srgb,var(--renk-vurgu) 35%,transparent);}
.kf-sayac b{font-size:1.6rem;line-height:1;}
.kf-sayac span{font-size:.72rem;font-weight:600;opacity:.9;margin-top:4px;}

.kf-mesaj{padding:12px 16px;border-radius:12px;font-size:.88rem;margin-bottom:18px;font-weight:600;}
.kf-mesaj.basari{background:color-mix(in srgb,var(--renk-sahih) 12%,transparent);border:1px solid color-mix(in srgb,var(--renk-sahih) 35%,transparent);color:var(--renk-sahih);}
.kf-mesaj.hata{background:color-mix(in srgb,var(--renk-mevzu) 12%,transparent);border:1px solid color-mix(in srgb,var(--renk-mevzu) 35%,transparent);color:var(--renk-mevzu);}

.kf-kart{background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:18px;box-shadow:var(--golge);padding:24px;margin-bottom:20px;}
.kf-kart h3{margin:0 0 4px;font-size:1.05rem;font-weight:800;}
.kf-kart .alt{margin:0 0 16px;font-size:.84rem;color:var(--renk-metin-soluk);line-height:1.5;}
.kf-kart code{font-size:.82rem;padding:1px 6px;border-radius:6px;background:var(--renk-yuzey-alt);border:1px solid var(--renk-kenar);}
.kf-textarea{width:100%;min-height:130px;padding:14px 16px;border-radius:12px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);font-size:.95rem;font-family:inherit;line-height:1.6;resize:vertical;box-sizing:border-box;}
.kf-textarea:focus,.kf-ara:focus,.kf-test-girdi:focus{outline:none;border-color:var(--renk-vurgu);box-shadow:0 0 0 3px color-mix(in srgb,var(--renk-vurgu) 18%,transparent);}
.kf-onizleme{display:flex;flex-wrap:wrap;gap:6px;margin:12px 0 0;min-height:4px;}
.kf-onizleme .on{font-size:.78rem;font-weight:700;padding:4px 10px;border-radius:999px;background:var(--renk-vurgu-acik);color:var(--renk-vurgu);border:1px dashed color-mix(in srgb,var(--renk-vurgu) 45%,transparent);}
.kf-alt-satir{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-top:16px;}
.kf-bilgi{font-size:.8rem;color:var(--renk-metin-soluk);}
.kf-dugme{padding:11px 22px;border:none;border-radius:11px;background:linear-gradient(135deg,var(--renk-vurgu),var(--renk-vurgu-koyu));color:#fff;font-weight:800;font-size:.9rem;cursor:pointer;box-shadow:0 6px 16px color-mix(in srgb,var(--renk-vurgu) 30%,transparent);transition:transform .12s;}
.kf-dugme:hover{transform:translateY(-1px);}

.kf-liste-ust{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:14px;}
.kf-liste-ust h3{margin:0;flex:1;}
.kf-ara{flex:1;min-width:180px;max-width:260px;padding:9px 13px;border-radius:10px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);font-size:.86rem;font-family:inherit;}
.kf-cipler{display:flex;flex-wrap:wrap;gap:8px;}
.kf-cip{display:inline-flex;align-items:center;gap:4px;padding:5px 6px 5px 13px;border-radius:999px;background:var(--renk-yuzey-alt);border:1px solid var(--renk-kenar);font-size:.86rem;font-weight:700;color:var(--renk-metin);transition:border-color .15s;}
.kf-cip:hover{border-color:color-mix(in srgb,var(--renk-mevzu) 50%,transparent);}
.kf-cip .yildiz{color:var(--renk-altin);font-weight:800;}
.kf-cip form{margin:0;display:inline;}
.kf-cip button{width:22px;height:22px;border-radius:50%;border:none;background:transparent;color:var(--renk-metin-soluk);cursor:pointer;font-size:.95rem;line-height:1;display:flex;align-items:center;justify-content:center;}
.kf-cip button:hover{background:color-mix(in srgb,var(--renk-mevzu) 15%,transparent);color:var(--renk-mevzu);}
.kf-bos{padding:28px 10px;text-align:center;color:var(--renk-metin-soluk);font-size:.9rem;}
.kf-tumunu-sil{margin-top:18px;text-align:right;}
.kf-tumunu-sil button{background:none;border:1px solid color-mix(in srgb,var(--renk-mevzu) 40%,transparent);color:var(--renk-mevzu);border-radius:9px;padding:7px 14px;font-size:.8rem;font-weight:700;cursor:pointer;}
.kf-tumunu-sil button:hover{background:color-mix(in srgb,var(--renk-mevzu) 10%,transparent);}

.kf-test-girdi{width:100%;padding:11px 14px;border-radius:10px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);font-size:.9rem;font-family:inherit;box-sizing:border-box;}
.kf-test-sonuc{margin-top:10px;font-size:.86rem;font-weight:700;min-height:1.2em;}
.kf-test-sonuc.engel{color:var(--renk-mevzu);}
.kf-test-sonuc.temiz{color:var(--renk-sahih);}

@media (max-width:560px){
  .kf-sahne{padding:28px 14px 64px;}
  .kf-kart{padding:18px;border-radius:16px;}
  .kf-ust h1{font-size:1.35rem;}
  .kf-ara{max-width:none;}
  .kf-dugme{width:100%;}
}
</style>

<div class="kf-sahne">
  <a class="kf-geri" href="<?= url('yonetim/index.php') ?>">&larr; Yönetim Paneli</a>

  <div class="kf-ust">
    <div>
      <h1>🛡️ Kelime Filtresi</h1>
      <p>Buraya eklediğin kelimeler soru sorarken, cevap verirken ve profil yorumlarında geçerse içerik <b>paylaşılmaz</b>, kullanıcı uyarılır.</p>
    </div>
    <div class="kf-sayac"><b><?= count($kelimeler) ?></b><span>yasaklı kelime</span></div>
  </div>

  <?php if ($eklendi !== null): ?>
    <div class="kf-mesaj basari">✓ <?= $eklendi ?> kelime eklendi<?= $zaten > 0 ? ' · ' . $zaten . ' tanesi zaten listedeydi' : '' ?>.</div>
  <?php endif; ?>
  <?php if ($silindi !== null): ?>
    <div class="kf-mesaj basari">✓ <?= $silindi ?> kelime silindi.</div>
  <?php endif; ?>
  <?php if ($hata === 'bos'): ?>
    <div class="kf-mesaj hata">⚠️ Eklenecek geçerli bir kelime bulunamadı.</div>
  <?php endif; ?>

  <div class="kf-kart">
    <h3>Toplu Kelime Ekle</h3>
    <p class="alt">Kelimeleri <b>virgülle</b> ayırarak yaz (alt alta da yazabilirsin). Büyük/küçük harf fark etmez.<br>
      Sonuna <code>*</code> koyarsan o kelimeyle başlayan her şey yakalanır: <code>salak*</code> → "salaksın", "salaklar".</p>
    <form method="post" action="<?= url('islemler/kelime_filtresi_islem.php') ?>">
      <input type="hidden" name="eylem" value="ekle">
      <textarea class="kf-textarea" name="kelimeler" id="kfGiris" required placeholder="kelime1, kelime2, kelime3*, iki kelimelik ifade"></textarea>
      <div class="kf-onizleme" id="kfOnizleme"></div>
      <div class="kf-alt-satir">
        <span class="kf-bilgi" id="kfBilgi">Henüz kelime yazılmadı.</span>
        <button type="submit" class="kf-dugme">➕ Listeye Ekle</button>
      </div>
    </form>
  </div>

  <div class="kf-kart">
    <div class="kf-liste-ust">
      <h3>Yasaklı Kelimeler</h3>
      <?php if ($kelimeler): ?><input type="search" class="kf-ara" id="kfAra" placeholder="🔍 Listede ara..."><?php endif; ?>
    </div>
    <?php if ($kelimeler): ?>
      <div class="kf-cipler" id="kfCipler">
        <?php foreach ($kelimeler as $k): $kel = (string) $k['kelime']; $yildiz = str_ends_with($kel, '*'); ?>
          <span class="kf-cip" data-kelime="<?= guvenli($kel) ?>">
            <?= guvenli($yildiz ? mb_substr($kel, 0, -1) : $kel) ?><?php if ($yildiz): ?><span class="yildiz" title="Bu kelimeyle başlayan her şey">*</span><?php endif; ?>
            <form method="post" action="<?= url('islemler/kelime_filtresi_islem.php') ?>">
              <input type="hidden" name="eylem" value="sil">
              <input type="hidden" name="id[]" value="<?= (int) $k['id'] ?>">
              <button type="submit" title="Kaldır" aria-label="Kaldır">×</button>
            </form>
          </span>
        <?php endforeach; ?>
      </div>
      <div class="kf-bos" id="kfAraBos" style="display:none;">Aramana uyan kelime yok.</div>
      <form class="kf-tumunu-sil" method="post" action="<?= url('islemler/kelime_filtresi_islem.php') ?>" onsubmit="return confirm('Listedeki TÜM kelimeler silinecek. Emin misin?');">
        <input type="hidden" name="eylem" value="tumunu_sil">
        <button type="submit">🗑️ Tümünü Sil</button>
      </form>
    <?php else: ?>
      <div class="kf-bos">Henüz yasaklı kelime yok. Yukarıdan ekleyebilirsin.</div>
    <?php endif; ?>
  </div>

  <?php if ($kelimeler): ?>
  <div class="kf-kart">
    <h3>🧪 Dene</h3>
    <p class="alt">Bir cümle yaz, filtreye takılıp takılmadığını anında gör.</p>
    <input type="text" class="kf-test-girdi" id="kfTest" placeholder="Örnek bir cümle yaz...">
    <div class="kf-test-sonuc" id="kfTestSonuc"></div>
  </div>
  <?php endif; ?>
</div>

<script>
(function(){
  function normal(s){
    return s.replace(/I/g,'ı').replace(/İ/g,'i').toLocaleLowerCase('tr-TR').replace(/\s+/g,' ').trim();
  }
  function ayir(s){
    var gor = {}, liste = [];
    s.split(/[,;\r\n]+/).forEach(function(p){
      p = normal(p).replace(/\*+$/,'*');
      if (p && p !== '*' && p.length <= 100 && !gor[p]) { gor[p] = 1; liste.push(p); }
    });
    return liste;
  }
  function kacis(s){ return s.replace(/[.*+?^${}()|[\]\\\/]/g,'\\$&'); }

  var giris = document.getElementById('kfGiris'), on = document.getElementById('kfOnizleme'), bilgi = document.getElementById('kfBilgi');
  if (giris) {
    giris.addEventListener('input', function(){
      var l = ayir(giris.value);
      on.innerHTML = '';
      l.slice(0, 60).forEach(function(k){ var e = document.createElement('span'); e.className = 'on'; e.textContent = k; on.appendChild(e); });
      bilgi.textContent = l.length ? l.length + ' kelime eklenecek' : 'Henüz kelime yazılmadı.';
    });
  }

  var ara = document.getElementById('kfAra');
  if (ara) {
    ara.addEventListener('input', function(){
      var q = normal(ara.value), gorunen = 0;
      document.querySelectorAll('#kfCipler .kf-cip').forEach(function(c){
        var g = !q || c.getAttribute('data-kelime').indexOf(q) !== -1;
        c.style.display = g ? '' : 'none'; if (g) gorunen++;
      });
      document.getElementById('kfAraBos').style.display = gorunen ? 'none' : 'block';
    });
  }

  var test = document.getElementById('kfTest'), sonuc = document.getElementById('kfTestSonuc');
  if (test) {
    var kelimeler = Array.prototype.map.call(document.querySelectorAll('#kfCipler .kf-cip'), function(c){ return c.getAttribute('data-kelime'); });
    test.addEventListener('input', function(){
      var m = normal(test.value);
      if (!m) { sonuc.textContent = ''; sonuc.className = 'kf-test-sonuc'; return; }
      var bulunan = null;
      for (var i = 0; i < kelimeler.length && !bulunan; i++) {
        var k = kelimeler[i], onek = k.slice(-1) === '*', g = onek ? k.slice(0, -1) : k;
        var re = new RegExp('(?<![\\p{L}\\p{N}])' + kacis(g).replace(/ /g,'\\s+') + (onek ? '' : '(?![\\p{L}\\p{N}])'), 'u');
        if (re.test(m)) bulunan = g;
      }
      sonuc.className = 'kf-test-sonuc ' + (bulunan ? 'engel' : 'temiz');
      sonuc.textContent = bulunan ? '⛔ Paylaşılamaz: "' + bulunan + '" kelimesi yakalandı.' : '✓ Temiz, paylaşılabilir.';
    });
  }
})();
</script>
<?php require __DIR__ . '/../dahil/sayfa_sonu.php'; ?>
