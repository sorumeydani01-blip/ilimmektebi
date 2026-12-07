<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';
require_once __DIR__ . '/../dahil/sosyal_yardimci.php';

$pdo = veritabani_baglan();
$kullanici_id = $_SESSION['kullanici_id'] ?? null;

if (!$kullanici_id || !(kullanici_admin_mi($pdo, (int) $kullanici_id) || moderator_yetkisi_var_mi($pdo, (int) $kullanici_id, 'forum_moderasyonu'))) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}

$hata = (string) ($_GET['hata'] ?? '');
$basari = (string) ($_GET['basari'] ?? '');
$renkler = ['vurgu' => 'Yeşil (vurgu)', 'altin' => 'Altın', 'hasen' => 'Mavi (hasen)', 'mevzu' => 'Kırmızı (mevzu)'];

$kategoriler = $pdo->query('SELECT * FROM forum_kategoriler ORDER BY sira_no ASC, id ASC')->fetchAll();

// Her kategorinin kaç soruda kullanıldığını göster (silme/pasife alma kararını kolaylaştırmak için).
$kullanim = [];
foreach ($pdo->query('SELECT kategori, COUNT(*) AS adet FROM sorular WHERE silindi = 0 GROUP BY kategori') as $r) {
    $kullanim[$r['kategori']] = (int) $r['adet'];
}

$aktif_sayfa = '';
$sayfa_basligi = 'Forum Kategorileri';
require __DIR__ . '/../dahil/sayfa_basi.php';
?>
<style>
.fk-sahne{max-width:760px;margin:0 auto;padding:40px 20px 64px;}
.fk-ust h1{margin:0 0 6px;font-size:1.5rem;}
.fk-ust p{margin:0 0 24px;color:var(--renk-metin-soluk);font-size:.9rem;}
.fk-mesaj{padding:12px 16px;border-radius:12px;font-size:.86rem;margin-bottom:18px;font-weight:600;}
.fk-mesaj.hata{background:color-mix(in srgb,var(--renk-mevzu) 12%,transparent);border:1px solid color-mix(in srgb,var(--renk-mevzu) 35%,transparent);color:var(--renk-mevzu);}
.fk-mesaj.basari{background:color-mix(in srgb,var(--renk-sahih) 12%,transparent);border:1px solid color-mix(in srgb,var(--renk-sahih) 35%,transparent);color:var(--renk-sahih);}
.fk-kart{background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:16px;box-shadow:var(--golge);padding:22px;margin-bottom:20px;}
.fk-kart h3{margin:0 0 14px;font-size:1rem;}
.fk-form-izgara{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;}
.fk-form-izgara.tam{grid-template-columns:1fr;}
.fk-alan label{display:block;font-size:.78rem;font-weight:700;margin-bottom:5px;color:var(--renk-metin-soluk);}
.fk-alan input,.fk-alan select{width:100%;padding:9px 11px;border-radius:9px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);font-size:.88rem;font-family:inherit;}
.fk-ekle-dugme{padding:10px 20px;border:none;border-radius:10px;background:linear-gradient(135deg,var(--renk-vurgu),var(--renk-vurgu-koyu));color:#fff;font-weight:700;font-size:.86rem;cursor:pointer;}

.fk-satir{display:flex;align-items:center;gap:12px;padding:12px 0;border-bottom:1px solid var(--renk-kenar);}
.fk-satir:last-child{border-bottom:none;}
.fk-rozet{display:inline-flex;align-items:center;gap:5px;font-size:.78rem;font-weight:700;padding:4px 12px;border-radius:999px;color:#fff;flex-shrink:0;}
.fk-kod{font-size:.76rem;color:var(--renk-metin-soluk);font-family:monospace;}
.fk-kullanim{font-size:.76rem;color:var(--renk-metin-soluk);margin-left:auto;white-space:nowrap;}
.fk-sil-form{margin:0;}
.fk-sil-dugme{background:none;border:none;color:var(--renk-mevzu);cursor:pointer;font-size:.78rem;font-weight:700;padding:4px 8px;}
.fk-sil-dugme:disabled{color:var(--renk-metin-soluk);cursor:not-allowed;}
.fk-duzenle-dugme{color:var(--renk-vurgu);}
.fk-geri{display:inline-block;margin-bottom:16px;font-size:.86rem;color:var(--renk-metin-soluk);font-weight:600;text-decoration:none;}
</style>

<div class="fk-sahne">
  <a class="fk-geri" href="<?= url('yonetim/index.php') ?>">&larr; Yönetim Paneli</a>
  <div class="fk-ust">
    <h1>🗂️ Forum Kategorileri</h1>
    <p>Soru sorarken seçilebilen kategorileri buradan ekleyebilir, pasife alabilir veya silebilirsin.</p>
  </div>

  <?php if ($hata !== ''): ?>
    <div class="fk-mesaj hata">⚠️ <?= $hata === 'tekrar' ? 'Bu kod zaten kullanılıyor.' : ($hata === 'kullanimda' ? 'Bu kategori sorularda kullanılıyor, önce pasife al veya o soruları taşı.' : 'Bir şeyler ters gitti.') ?></div>
  <?php endif; ?>
  <?php if ($basari !== ''): ?>
    <div class="fk-mesaj basari">✓ <?= $basari === 'eklendi' ? 'Kategori eklendi.' : ($basari === 'silindi' ? 'Kategori silindi.' : ($basari === 'guncellendi' ? 'Kategori güncellendi.' : 'İşlem tamamlandı.')) ?></div>
  <?php endif; ?>

  <div class="fk-kart">
    <h3>Yeni Kategori Ekle</h3>
    <form method="post" action="<?= url('islemler/forum_kategori_ekle_islem.php') ?>">
      <div class="fk-form-izgara">
        <div class="fk-alan">
          <label>Etiket (görünen ad)</label>
          <input type="text" name="etiket" id="fkEtiketYazi" maxlength="50" required placeholder="ör. Tefsir">
        </div>
        <div class="fk-alan">
          <label>Kod (otomatik önerilir, istersen değiştir)</label>
          <input type="text" name="kod" id="fkKodYazi" pattern="[a-z0-9_]{2,30}" maxlength="30" required placeholder="ör. tefsir">
        </div>
      </div>
      <div class="fk-form-izgara">
        <div class="fk-alan">
          <label>Simge (emoji)</label>
          <input type="text" name="simge" id="fkSimgeYazi" maxlength="10" placeholder="📝">
          <div style="display:flex;gap:4px;margin-top:7px;flex-wrap:wrap;">
            <?php foreach (['📝','💬','🕌','📖','☪️','🤲','🌙','✨','⚖️','❓','📿','🕋'] as $__e): ?>
              <button type="button" onclick="document.getElementById('fkSimgeYazi').value='<?= $__e ?>';" style="width:30px;height:30px;border-radius:8px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);cursor:pointer;font-size:1rem;line-height:1;padding:0;"><?= $__e ?></button>
            <?php endforeach; ?>
          </div>
          <p style="margin:6px 0 0;font-size:.72rem;color:var(--renk-metin-soluk);">Yukarıdan seç veya kendi emojini yapıştır. Windows'ta <b>Win</b> + <b>.</b> (nokta), Mac'te <b>Cmd</b> + <b>Ctrl</b> + <b>Boşluk</b> ile emoji klavyesi açılır.</p>
        </div>
        <div class="fk-alan">
          <label>Renk</label>
          <select name="renk" id="fkRenkSecim" onchange="document.getElementById('fkOzelRenkSarmal').style.display=(this.value==='ozel')?'flex':'none';">
            <?php foreach ($renkler as $rk => $ra): ?><option value="<?= $rk ?>"><?= guvenli($ra) ?></option><?php endforeach; ?>
            <option value="ozel">🎨 Özel renk kodu…</option>
          </select>
          <div id="fkOzelRenkSarmal" style="display:none;align-items:center;gap:8px;margin-top:8px;">
            <input type="color" id="fkRenkPicker" value="#10b981" style="width:40px;height:34px;padding:2px;border-radius:8px;border:1px solid var(--renk-kenar);cursor:pointer;background:none;" oninput="document.getElementById('fkRenkHexYazi').value=this.value;">
            <input type="text" name="renk_hex" id="fkRenkHexYazi" maxlength="7" placeholder="#10b981" pattern="#[0-9a-fA-F]{6}" style="flex:1;font-family:monospace;padding:7px 9px;border-radius:8px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);" oninput="if(/^#[0-9a-fA-F]{6}$/.test(this.value)){document.getElementById('fkRenkPicker').value=this.value;}">
          </div>
        </div>
      </div>
      <button type="submit" class="fk-ekle-dugme">➕ Ekle</button>
    </form>
  </div>

  <div class="fk-kart" id="fkDuzenleKart" style="display:none;">
    <h3>Kategoriyi Düzenle <span class="fk-kod" id="fkDuzenleKodGoster"></span></h3>
    <form method="post" action="<?= url('islemler/forum_kategori_guncelle_islem.php') ?>">
      <input type="hidden" name="id" id="fkDuzenleId" value="">
      <div class="fk-form-izgara tam">
        <div class="fk-alan">
          <label>Etiket (görünen ad)</label>
          <input type="text" name="etiket" id="fkDuzenleEtiket" maxlength="50" required>
        </div>
      </div>
      <div class="fk-form-izgara">
        <div class="fk-alan">
          <label>Simge (emoji)</label>
          <input type="text" name="simge" id="fkDuzenleSimge" maxlength="10">
          <div style="display:flex;gap:4px;margin-top:7px;flex-wrap:wrap;">
            <?php foreach (['📝','💬','🕌','📖','☪️','🤲','🌙','✨','⚖️','❓','📿','🕋'] as $__e): ?>
              <button type="button" onclick="document.getElementById('fkDuzenleSimge').value='<?= $__e ?>';" style="width:30px;height:30px;border-radius:8px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);cursor:pointer;font-size:1rem;line-height:1;padding:0;"><?= $__e ?></button>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="fk-alan">
          <label>Renk</label>
          <select name="renk" id="fkDuzenleRenkSecim" onchange="document.getElementById('fkDuzenleOzelRenkSarmal').style.display=(this.value==='ozel')?'flex':'none';">
            <?php foreach ($renkler as $rk => $ra): ?><option value="<?= $rk ?>"><?= guvenli($ra) ?></option><?php endforeach; ?>
            <option value="ozel">🎨 Özel renk kodu…</option>
          </select>
          <div id="fkDuzenleOzelRenkSarmal" style="display:none;align-items:center;gap:8px;margin-top:8px;">
            <input type="color" id="fkDuzenleRenkPicker" value="#10b981" style="width:40px;height:34px;padding:2px;border-radius:8px;border:1px solid var(--renk-kenar);cursor:pointer;background:none;" oninput="document.getElementById('fkDuzenleRenkHexYazi').value=this.value;">
            <input type="text" name="renk_hex" id="fkDuzenleRenkHexYazi" maxlength="7" placeholder="#10b981" pattern="#[0-9a-fA-F]{6}" style="flex:1;font-family:monospace;padding:7px 9px;border-radius:8px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);" oninput="if(/^#[0-9a-fA-F]{6}$/.test(this.value)){document.getElementById('fkDuzenleRenkPicker').value=this.value;}">
          </div>
        </div>
      </div>
      <div style="display:flex;gap:10px;">
        <button type="submit" class="fk-ekle-dugme">💾 Kaydet</button>
        <button type="button" class="fk-sil-dugme" onclick="document.getElementById('fkDuzenleKart').style.display='none';">İptal</button>
      </div>
    </form>
  </div>

  <div class="fk-kart">
    <h3>Mevcut Kategoriler (<?= count($kategoriler) ?>)</h3>
    <?php foreach ($kategoriler as $k): ?>
      <div class="fk-satir">
        <span class="fk-rozet" style="background:<?= forum_kategori_renk_css((string) $k['renk']) ?>;<?= !$k['aktif'] ? 'opacity:.45;' : '' ?>"><?= $k['simge'] ?> <?= guvenli($k['etiket']) ?></span>
        <span class="fk-kod"><?= guvenli($k['kod']) ?></span>
        <?php if (!$k['aktif']): ?><span class="fk-kod">(pasif)</span><?php endif; ?>
        <span class="fk-kullanim"><?= $kullanim[$k['kod']] ?? 0 ?> soru</span>
        <button type="button" class="fk-sil-dugme fk-duzenle-dugme" data-id="<?= (int) $k['id'] ?>" data-etiket="<?= guvenli($k['etiket']) ?>" data-simge="<?= guvenli($k['simge']) ?>" data-kod="<?= guvenli($k['kod']) ?>" data-renk="<?= guvenli((string) $k['renk']) ?>">Düzenle</button>
        <form class="fk-sil-form" method="post" action="<?= url('islemler/forum_kategori_durum_islem.php') ?>">
          <input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
          <input type="hidden" name="eylem" value="<?= $k['aktif'] ? 'pasife_al' : 'aktif_et' ?>">
          <button type="submit" class="fk-sil-dugme"><?= $k['aktif'] ? 'Pasife Al' : 'Aktif Et' ?></button>
        </form>
        <form class="fk-sil-form" method="post" action="<?= url('islemler/forum_kategori_sil_islem.php') ?>" onsubmit="return confirm('Bu kategoriyi kalıcı olarak silmek istediğine emin misin?');">
          <input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
          <button type="submit" class="fk-sil-dugme" title="<?= !empty($kullanim[$k['kod']]) ? 'Kullanımda olsa da silmeyi deneyebilirsin; kullanılıyorsa engellendiğini açıkça göreceksin' : '' ?>">Sil</button>
        </form>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<script>
(function(){
  var etiket = document.getElementById('fkEtiketYazi');
  var kod = document.getElementById('fkKodYazi');
  if (!etiket || !kod) { return; }
  var kodElleDegisti = false;
  kod.addEventListener('input', function(){ kodElleDegisti = true; });
  var harfler = {'ç':'c','ğ':'g','ı':'i','ö':'o','ş':'s','ü':'u'};
  etiket.addEventListener('input', function(){
    if (kodElleDegisti) { return; }
    var s = etiket.value.toLocaleLowerCase('tr-TR');
    s = s.replace(/[çğışöü]/g, function(h){ return harfler[h] || ''; });
    s = s.trim().replace(/\s+/g, '_').replace(/[^a-z0-9_]/g, '').slice(0, 30);
    kod.value = s;
  });
})();
(function(){
  var izinliRenkler = ['vurgu', 'altin', 'hasen', 'mevzu'];
  document.querySelectorAll('.fk-duzenle-dugme').forEach(function (dugme) {
    dugme.addEventListener('click', function () {
      document.getElementById('fkDuzenleId').value = dugme.dataset.id;
      document.getElementById('fkDuzenleEtiket').value = dugme.dataset.etiket;
      document.getElementById('fkDuzenleSimge').value = dugme.dataset.simge;
      document.getElementById('fkDuzenleKodGoster').textContent = '(' + dugme.dataset.kod + ')';
      var renk = dugme.dataset.renk;
      var renkSecim = document.getElementById('fkDuzenleRenkSecim');
      var ozelSarmal = document.getElementById('fkDuzenleOzelRenkSarmal');
      if (izinliRenkler.indexOf(renk) !== -1) {
        renkSecim.value = renk;
        ozelSarmal.style.display = 'none';
      } else {
        renkSecim.value = 'ozel';
        ozelSarmal.style.display = 'flex';
        document.getElementById('fkDuzenleRenkHexYazi').value = renk;
        document.getElementById('fkDuzenleRenkPicker').value = renk;
      }
      var kart = document.getElementById('fkDuzenleKart');
      kart.style.display = 'block';
      kart.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
  });
})();
</script>
<?php require __DIR__ . '/../dahil/sayfa_sonu.php'; ?>
