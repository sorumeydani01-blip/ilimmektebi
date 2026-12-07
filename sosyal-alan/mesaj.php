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

$karsi_adi = (string) ($_GET['k'] ?? '');
$karsi = kullanici_getir_by_adi($pdo, $karsi_adi);
if (!$karsi || (int) $karsi['id'] === $benim_id) {
    header('Location: ' . url('sosyal-alan/mesajlar.php'));
    exit;
}
$karsi_id = (int) $karsi['id'];
$engel_var_mi = aralarinda_engel_var_mi($pdo, $benim_id, $karsi_id);
$arkadaslik_durumu = arkadaslik_durumu($pdo, $benim_id, $karsi_id)['durum'];
$dm_izinli_mi = dm_gonderilebilir_mi($karsi, $benim_id, $arkadaslik_durumu);

// Karşı taraftan gelen okunmamış mesajları, sohbeti açtığımız an okunmuş say.
$pdo->prepare("UPDATE ozel_mesajlar SET okundu_mu = 1 WHERE gonderen_id = ? AND alici_id = ? AND okundu_mu = 0")
    ->execute([$karsi_id, $benim_id]);

$esik_id = sohbet_esik_id_getir($pdo, $benim_id, $karsi_id);
$gecmisStmt = $pdo->prepare(
    "SELECT id, gonderen_id, icerik, mesaj_tipi, medya_yolu, medya_suresi, olusturma_tarihi, okundu_mu FROM ozel_mesajlar
     WHERE ((gonderen_id = ? AND alici_id = ?) OR (gonderen_id = ? AND alici_id = ?)) AND id > ?
     ORDER BY id ASC"
);
$gecmisStmt->execute([$benim_id, $karsi_id, $karsi_id, $benim_id, $esik_id]);
$mesajlar = $gecmisStmt->fetchAll();
$son_id = $mesajlar ? (int) end($mesajlar)['id'] : $esik_id;

// Sol taraftaki kişi listesi — okundu işaretlemesinden SONRA çekiliyor ki
// az önce açtığımız sohbetin okunmamış rozeti burada da sıfırlanmış görünsün.
$konusmalar = mesaj_konusma_listesi($pdo, $benim_id);

$hata = (string) ($_GET['hata'] ?? '');
$cevrimici = kullanici_cevrimici_bilgisi($karsi, kullanici_son_gorulme_kapali_mi($pdo, $benim_id));
// Okundu bilgisi (çift tik), WhatsApp'taki gibi karşılıklı: iki taraf da açık tutmadıkça gösterilmez.
$cift_tik_goster_mi = okundu_bilgisi_acik_mi($pdo, $benim_id) && okundu_bilgisi_acik_mi($pdo, $karsi_id);

$aktif_sayfa = 'mesajlar';
$sayfa_basligi = $karsi['kullanici_adi'];
require __DIR__ . '/../dahil/sayfa_basi.php';
require __DIR__ . '/../dahil/mesaj_panel_css.php';
?>

<div class="mp-sahne">
  <div class="mp-kutu sohbet-acik">
    <div class="mp-kenar">
      <div class="mp-kenar-bas">Mesajlar</div>
      <div class="mp-arama-kutu">
        <span class="mp-arama-ikon"><?= ikon('search', 14) ?></span>
        <input type="text" data-mp-arama placeholder="Sohbetlerde ara...">
      </div>
      <div class="mp-kenar-liste">
        <?= mesaj_kenar_satirlari_render($pdo, $konusmalar, $benim_id, $karsi_id) ?>
        <div class="mp-arama-bos">Eşleşme bulunamadı.</div>
      </div>
    </div>

    <div class="mp-icerik">
      <div class="mp-sohbet-ust">
        <a class="mp-geri" href="<?= url('sosyal-alan/mesajlar.php') ?>">&larr;</a>
        <a class="mp-sohbet-kisi" href="<?= url('sayfalar/profil.php?k=' . urlencode($karsi['kullanici_adi'])) ?>">
          <div class="mp-av-kutu">
            <div class="mp-av <?= avatar_renk_sinifi($karsi['kullanici_adi']) ?>">
              <?php if (!empty($karsi['avatar_url'])): ?><img src="<?= guvenli($karsi['avatar_url']) ?>" alt="">
              <?php else: ?><?= guvenli(mb_strtoupper(mb_substr($karsi['kullanici_adi'], 0, 1, 'UTF-8'), 'UTF-8')) ?><?php endif; ?>
            </div>
            <?php if ($cevrimici['cevrimici']): ?><span class="mp-cevrimici-nokta"></span><?php endif; ?>
          </div>
          <div class="ad-kutu">
            <span class="ad"><?= guvenli($karsi['kullanici_adi']) ?></span>
            <?php if ($cevrimici['metin'] !== ''): ?><span class="mp-son-gorulme<?= $cevrimici['cevrimici'] ? ' cevrimici' : '' ?>"><?= guvenli($cevrimici['metin']) ?></span><?php endif; ?>
          </div>
        </a>
        <div class="mp-ust-eylemler">
          <button type="button" class="mp-ust-ikon-dugme" title="Sesli arama (yakında)" tabindex="-1"><?= ikon('phone') ?></button>
          <button type="button" class="mp-ust-ikon-dugme" title="Görüntülü arama (yakında)" tabindex="-1"><?= ikon('video') ?></button>
          <?= mesaj_kebap_panel_render($pdo, $karsi, $benim_id, url('sosyal-alan/mesaj.php?k=' . urlencode($karsi['kullanici_adi']))) ?>
        </div>
      </div>

      <div class="mp-akis" id="mjAkis">
        <?php if (!$mesajlar): ?>
          <div class="mp-bos-akis">Henüz mesaj yok. İlk mesajı sen gönder 👋</div>
        <?php endif; ?>
        <?php foreach ($mesajlar as $m): $benim_mi = (int) $m['gonderen_id'] === $benim_id; $m_tipi = $m['mesaj_tipi'] ?? 'metin'; ?>
          <div class="mp-balon-satir <?= $benim_mi ? 'ben' : '' ?>" data-id="<?= (int) $m['id'] ?>">
            <div class="mp-balon<?= $m_tipi !== 'metin' ? ' mp-balon-medya' : '' ?>">
              <?php if ($m_tipi === 'fotograf'): ?>
                <a href="<?= guvenli(url((string) $m['medya_yolu'])) ?>" target="_blank" rel="noopener"><img src="<?= guvenli(url((string) $m['medya_yolu'])) ?>" alt="Fotoğraf" class="mp-mesaj-foto" loading="lazy"></a>
                <?php if (!empty($m['icerik'])): ?><div class="mp-mesaj-altyazi"><?= nl2br(guvenli((string) $m['icerik'])) ?></div><?php endif; ?>
              <?php elseif ($m_tipi === 'ses'): ?>
                <audio controls preload="none" src="<?= guvenli(url((string) $m['medya_yolu'])) ?>" class="mp-mesaj-ses"></audio>
              <?php else: ?>
                <?= nl2br(guvenli((string) $m['icerik'])) ?>
              <?php endif; ?>
              <span class="alt-satir">
                <span class="saat"><?= guvenli(date('H:i', strtotime((string) $m['olusturma_tarihi']))) ?></span>
                <?php if ($benim_mi): $okundu_goster = !empty($m['okundu_mu']) && $cift_tik_goster_mi; ?><span class="tik<?= $okundu_goster ? ' okundu' : '' ?>"><?= $okundu_goster ? ikon('check-double', 14) : ikon('check', 14) ?></span><?php endif; ?>
              </span>
            </div>
          </div>
        <?php endforeach; ?>
        <div id="mesaj-sonu"></div>
      </div>

      <?php if ($engel_var_mi): ?>
        <div class="mp-hata" style="margin:0 18px 14px;">🚫 Aranızda bir engelleme var, bu kişiye mesaj gönderemezsin.</div>
      <?php elseif (!$dm_izinli_mi): ?>
        <div class="mp-hata" style="margin:0 18px 14px;">🔒 Bu kullanıcı <?= ($karsi['dm_izni'] ?? 'herkes') === 'kimse' ? 'özel mesaj kabul etmiyor.' : 'mesajlarını sadece arkadaşlarından kabul ediyor.' ?></div>
      <?php else: ?>
        <form class="mp-form" method="post" action="<?= url('islemler/mesaj_gonder.php') ?>" id="mjForm">
          <input type="hidden" name="alici" value="<?= guvenli($karsi['kullanici_adi']) ?>">
          <input type="text" id="mjMesajGirdi" name="icerik" maxlength="2000" placeholder="Bir mesaj yaz..." autocomplete="off" required>
          <div class="mp-form-ikonlar">
            <button type="button" class="mp-emoji-dugme" data-mp-emoji-dugme data-mp-emoji-hedef="#mjMesajGirdi" aria-label="Emoji ekle">😊</button>
            <button type="button" class="mp-form-ikon-dugme" title="Dosya ekle (yakında)" tabindex="-1"><?= ikon('paperclip') ?></button>
            <input type="file" id="mjFotoGirdi" accept="image/jpeg,image/png,image/webp,image/gif" hidden>
            <button type="button" class="mp-form-ikon-dugme aktif" id="mjFotoDugme" title="Fotoğraf gönder"><?= ikon('image') ?></button>
            <button type="button" class="mp-form-ikon-dugme aktif" id="mjSesDugme" title="Sesli mesaj kaydet (başlat/durdur)"><?= ikon('mic') ?></button>
          </div>
          <button type="submit" class="mp-gonder-dugme"><?= ikon('send', 15) ?> Gönder</button>
        </form>
        <div class="mp-emoji-panel" data-mp-emoji-panel hidden></div>
        <div class="mp-medya-hata" id="mjMedyaHata" hidden></div>
        <?php if ($hata === 'gecersiz'): ?><div class="mp-hata">⚠️ Mesaj gönderilemedi, tekrar dener misin?</div><?php endif; ?>
        <?php if ($hata === 'engelli'): ?><div class="mp-hata">🚫 Aranızda bir engelleme var, bu kişiye mesaj gönderemezsin.</div><?php endif; ?>
        <?php if ($hata === 'dm_kapali'): ?><div class="mp-hata">🔒 Bu kullanıcı <?= ($karsi['dm_izni'] ?? 'herkes') === 'kimse' ? 'özel mesaj kabul etmiyor.' : 'mesajlarını sadece arkadaşlarından kabul ediyor.' ?></div><?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
(function(){
  var akis = document.getElementById('mjAkis');
  var sonId = <?= (int) $son_id ?>;
  var karsiAdi = <?= json_encode($karsi['kullanici_adi'], JSON_UNESCAPED_UNICODE) ?>;
  var ciftTikGosterMi = <?= $cift_tik_goster_mi ? 'true' : 'false' ?>;

  function asagiKaydir(){ akis.scrollTop = akis.scrollHeight; }
  asagiKaydir();

  function kacir(metin){
    var d = document.createElement('div');
    d.textContent = metin;
    return d.innerHTML;
  }

  var TIK_TEK = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>';
  var TIK_CIFT = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="19 6 9.5 16 5.5 12" transform="translate(-3.6,0)"/><polyline points="19 6 9.5 16 5.5 12"/></svg>';

  function yoklama(){
    fetch('<?= url('sosyal-alan/mesaj_veri.php') ?>?k=' + encodeURIComponent(karsiAdi) + '&since=' + sonId)
      .then(function(r){ return r.json(); })
      .then(function(veri){
        if (!veri) { return; }
        if (veri.mesajlar && veri.mesajlar.length) {
          var bosEtiket = akis.querySelector('.mp-bos-akis');
          if (bosEtiket) { bosEtiket.remove(); }
          veri.mesajlar.forEach(function(m){
            sonId = Math.max(sonId, m.id);
            var satir = document.createElement('div');
            satir.className = 'mp-balon-satir' + (m.benim_mi ? ' ben' : '');
            satir.setAttribute('data-id', m.id);
            var balon = document.createElement('div');
            var govde = '';
            if (m.tip === 'fotograf' && m.medya_url) {
              balon.className = 'mp-balon mp-balon-medya';
              govde = '<a href="' + kacir(m.medya_url) + '" target="_blank" rel="noopener"><img src="' + kacir(m.medya_url) + '" alt="Fotoğraf" class="mp-mesaj-foto" loading="lazy"></a>';
              if (m.icerik) { govde += '<div class="mp-mesaj-altyazi">' + kacir(m.icerik).replace(/\n/g, '<br>') + '</div>'; }
            } else if (m.tip === 'ses' && m.medya_url) {
              balon.className = 'mp-balon mp-balon-medya';
              govde = '<audio controls preload="none" src="' + kacir(m.medya_url) + '" class="mp-mesaj-ses"></audio>';
            } else {
              balon.className = 'mp-balon';
              govde = kacir(m.icerik).replace(/\n/g, '<br>');
            }
            var altSatir = '<span class="alt-satir"><span class="saat">' + kacir(m.tarih.split(' ')[1] || '') + '</span>' +
              (m.benim_mi ? '<span class="tik">' + TIK_TEK + '</span>' : '') + '</span>';
            balon.innerHTML = govde + altSatir;
            satir.appendChild(balon);
            akis.insertBefore(satir, document.getElementById('mesaj-sonu'));
          });
          asagiKaydir();
        }
        if (ciftTikGosterMi && veri.okunan_idler && veri.okunan_idler.length) {
          veri.okunan_idler.forEach(function(id){
            var satir = akis.querySelector('.mp-balon-satir.ben[data-id="' + id + '"]');
            if (!satir) { return; }
            var tik = satir.querySelector('.tik');
            if (tik && !tik.classList.contains('okundu')) {
              tik.classList.add('okundu');
              tik.innerHTML = TIK_CIFT;
            }
          });
        }
      })
      .catch(function(){});
  }

  setInterval(yoklama, 4000);
  document.addEventListener('visibilitychange', function(){ if (!document.hidden) { yoklama(); } });

  var form = document.getElementById('mjForm');
  if (form) {
  form.addEventListener('submit', function(e){
    var input = form.querySelector('input[name=icerik]');
    if (!input.value.trim()) { return; }
    e.preventDefault();
    var metin = input.value;
    fetch(form.action, { method: 'POST', headers: {'Content-Type':'application/x-www-form-urlencoded'}, body: 'alici=' + encodeURIComponent(karsiAdi) + '&icerik=' + encodeURIComponent(metin) })
      .then(function(){ input.value=''; yoklama(); })
      .catch(function(){ form.submit(); });
  });
  }

  // --- Fotoğraf gönderme (Task #47) ---
  var medyaHata = document.getElementById('mjMedyaHata');
  var HATA_METINLERI = {
    dosya_buyuk: 'Dosya çok büyük (en fazla 8 MB).',
    gecersiz_dosya: 'Bu dosya türü desteklenmiyor.',
    dosya_hatasi: 'Gönderilemedi, tekrar dener misin?',
    mikrofon_izni: 'Mikrofon izni verilmedi veya kullanılamıyor.'
  };
  function medyaHataGoster(kod){
    if (!medyaHata) { return; }
    medyaHata.textContent = HATA_METINLERI[kod] || 'Gönderilemedi, tekrar dener misin?';
    medyaHata.hidden = false;
    setTimeout(function(){ medyaHata.hidden = true; }, 5000);
  }
  function medyaGonder(formData){
    return fetch(<?= json_encode(url('islemler/mesaj_gonder.php'), JSON_UNESCAPED_UNICODE) ?>, { method: 'POST', body: formData })
      .then(function(r){
        try {
          var u = new URL(r.url);
          var hata = u.searchParams.get('hata');
          if (hata) { medyaHataGoster(hata); return; }
        } catch (hataAyiklama) {}
        yoklama();
      })
      .catch(function(){ medyaHataGoster('dosya_hatasi'); });
  }

  var fotoGirdi = document.getElementById('mjFotoGirdi');
  var fotoDugme = document.getElementById('mjFotoDugme');
  if (fotoDugme && fotoGirdi) {
    fotoDugme.addEventListener('click', function(){ fotoGirdi.click(); });
    fotoGirdi.addEventListener('change', function(){
      var dosya = fotoGirdi.files && fotoGirdi.files[0];
      fotoGirdi.value = '';
      if (!dosya) { return; }
      if (dosya.size > 8 * 1024 * 1024) { medyaHataGoster('dosya_buyuk'); return; }
      var fd = new FormData();
      fd.append('alici', karsiAdi);
      var mesajGirdisi = document.getElementById('mjMesajGirdi');
      if (mesajGirdisi && mesajGirdisi.value.trim()) { fd.append('icerik', mesajGirdisi.value.trim()); mesajGirdisi.value = ''; }
      fd.append('fotograf', dosya);
      medyaGonder(fd);
    });
  }

  // --- Sesli mesaj kaydetme (Task #46) ---
  var sesDugme = document.getElementById('mjSesDugme');
  var kayitAktif = false, mediaRecorder = null, kayitParcalari = [], kayitBaslangic = 0, kayitZamanAsimi = null;
  function kayitDurdur(){
    if (!kayitAktif || !mediaRecorder) { return; }
    kayitAktif = false;
    sesDugme.classList.remove('kayit');
    sesDugme.title = 'Sesli mesaj kaydet (başlat/durdur)';
    try { mediaRecorder.stop(); } catch (durdurmaHatasi) {}
  }
  if (sesDugme) {
    sesDugme.addEventListener('click', function(){
      if (kayitAktif) { kayitDurdur(); return; }
      if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        medyaHataGoster('mikrofon_izni');
        return;
      }
      navigator.mediaDevices.getUserMedia({ audio: true }).then(function(stream){
        var secenekler = {};
        if (window.MediaRecorder && MediaRecorder.isTypeSupported && MediaRecorder.isTypeSupported('audio/webm;codecs=opus')) {
          secenekler.mimeType = 'audio/webm;codecs=opus';
        }
        try { mediaRecorder = new MediaRecorder(stream, secenekler); }
        catch (kurulumHatasi) { mediaRecorder = new MediaRecorder(stream); }
        kayitParcalari = [];
        kayitBaslangic = Date.now();
        mediaRecorder.addEventListener('dataavailable', function(e){ if (e.data && e.data.size) { kayitParcalari.push(e.data); } });
        mediaRecorder.addEventListener('stop', function(){
          stream.getTracks().forEach(function(t){ t.stop(); });
          if (kayitZamanAsimi) { clearTimeout(kayitZamanAsimi); kayitZamanAsimi = null; }
          var sureSn = Math.round((Date.now() - kayitBaslangic) / 1000);
          if (sureSn < 1 || !kayitParcalari.length) { return; }
          var blobTipi = (mediaRecorder.mimeType || 'audio/webm');
          var blob = new Blob(kayitParcalari, { type: blobTipi });
          var uzanti = blobTipi.indexOf('ogg') !== -1 ? 'ogg' : (blobTipi.indexOf('mp4') !== -1 ? 'm4a' : 'webm');
          var fd = new FormData();
          fd.append('alici', karsiAdi);
          fd.append('sure', String(sureSn));
          fd.append('ses', blob, 'ses.' + uzanti);
          medyaGonder(fd);
        });
        mediaRecorder.start();
        kayitAktif = true;
        sesDugme.classList.add('kayit');
        sesDugme.title = 'Kaydı durdur ve gönder';
        // Güvenlik için azami 2 dakika sonra otomatik durdurulur.
        kayitZamanAsimi = setTimeout(function(){ kayitDurdur(); }, 120000);
      }).catch(function(){
        medyaHataGoster('mikrofon_izni');
      });
    });
  }
})();
</script>
<?php require __DIR__ . '/../dahil/mesaj_panel_js.php'; ?>
<?php require __DIR__ . '/../dahil/sayfa_sonu.php'; ?>
