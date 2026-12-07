<?php
/** Kullanım: $aktif_sayfa değişkeni 'anasayfa' | 'kuran' | 'hadis' | 'tefsir' | 'alim' | 'alimler' | 'raviler' | 'forum' | 'mesajlar' olabilir */
$aktif_sayfa = $aktif_sayfa ?? '';
$__giris_yapilmis_mi = isset($_SESSION['kullanici_id']);
$__yonetim_erisimi = $__giris_yapilmis_mi && !empty($_SESSION['yonetim_paneli_erisimi']);

$__um_mesaj_rozet = 0;
$__um_bildirim_rozet = 0;
if ($__giris_yapilmis_mi) {
    require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
    require_once __DIR__ . '/sosyal_yardimci.php';
    $__um_pdo = veritabani_baglan();
    $__um_mesaj_rozet = mesaj_okunmamis_sayisi($__um_pdo, (int) $_SESSION['kullanici_id']);
    $__um_bildirim_rozet = bildirim_okunmamis_sayisi($__um_pdo, (int) $_SESSION['kullanici_id']);
}
?>
<header class="ust-menu">
  <div class="ust-menu-ic">
    <?php $__um_marka_ilk = mb_substr(SITE_ADI, 0, 5, 'UTF-8'); $__um_marka_son = mb_substr(SITE_ADI, 5, null, 'UTF-8'); ?>
    <a href="<?= url('index.php') ?>" class="marka">
      <span class="marka-simge">🕌</span>
      <span><?= guvenli($__um_marka_ilk) ?><span class="ab-marka-altin"><?= guvenli($__um_marka_son) ?></span></span>
    </a>

    <nav class="nav-linkler" id="nav-linkler">
      <!-- Masaüstünde: içerik linkleri "İçerikler" menüsünden ayrılıp eskisi
           gibi ayrı ayrı header'da görünüyor (kullanıcı isteği). Mobilde
           (860px altı, Android dahil) yer kazanmak için yine tek "İçerikler"
           açılır menüsünde toplanıyor — aynı 4 link iki blokta birden durur,
           CSS media query ile her ekran genişliğinde SADECE biri gösterilir. -->
      <div class="nav-icerik-grubu">
      <div class="nav-icerik-duz">
        <a href="<?= url('sayfalar/kuran/sureler.php') ?>" class="<?= $aktif_sayfa === 'kuran' ? 'aktif' : '' ?>">📖 Kur'an-ı Kerim</a>
        <a href="<?= url('sayfalar/hadis/index.php') ?>" class="<?= $aktif_sayfa === 'hadis' ? 'aktif' : '' ?>">📚 Hadis-i Şerifler</a>
        <a href="<?= url('sayfalar/tefsir/index.php') ?>" class="<?= $aktif_sayfa === 'tefsir' ? 'aktif' : '' ?>">📝 Tefsirler</a>
        <a href="<?= url('sayfalar/alimler/index.php') ?>" class="<?= $aktif_sayfa === 'alimler' ? 'aktif' : '' ?>">👥 Âlimler</a>
        <a href="<?= url('sayfalar/raviler/index.php') ?>" class="<?= $aktif_sayfa === 'raviler' ? 'aktif' : '' ?>">👤 Râviler</a>
      </div>

      <div class="nav-acilir nav-icerik-acilir-mobil" id="navIcerikAcilir">
        <button type="button" class="nav-acilir-dugme <?= in_array($aktif_sayfa, ['kuran', 'hadis', 'tefsir', 'alimler', 'raviler'], true) ? 'aktif' : '' ?>" id="navIcerikDugme" aria-haspopup="true" aria-expanded="false">
          İçerikler <span class="nav-acilir-ok" aria-hidden="true">▾</span>
        </button>
        <div class="nav-acilir-panel" id="navIcerikPanel">
          <a href="<?= url('sayfalar/kuran/sureler.php') ?>" class="<?= $aktif_sayfa === 'kuran' ? 'aktif' : '' ?>">📖 Kur'an-ı Kerim</a>
          <a href="<?= url('sayfalar/hadis/index.php') ?>" class="<?= $aktif_sayfa === 'hadis' ? 'aktif' : '' ?>">📚 Hadis-i Şerifler</a>
          <a href="<?= url('sayfalar/tefsir/index.php') ?>" class="<?= $aktif_sayfa === 'tefsir' ? 'aktif' : '' ?>">📝 Tefsirler</a>
          <a href="<?= url('sayfalar/alimler/index.php') ?>" class="<?= $aktif_sayfa === 'alimler' ? 'aktif' : '' ?>">👥 Âlimler</a>
          <a href="<?= url('sayfalar/raviler/index.php') ?>" class="<?= $aktif_sayfa === 'raviler' ? 'aktif' : '' ?>">👤 Râviler</a>
        </div>
      </div>
      </div>
      <?php if ($__giris_yapilmis_mi): ?>
        <a href="<?= url('sosyal-alan/index.php') ?>" class="<?= $aktif_sayfa === 'forum' ? 'aktif' : '' ?>">💬 Forum</a>
      <?php endif; ?>

      <!-- Hesap bağlantıları da nav-linkler içinde: böylece mobilde hamburger
           menüsü açılınca hepsi tek listede toplanır, header şişmez.
           ("Yönetim" linki kaldırıldı — artık sağ-alttaki kayan panel butonu var. ) -->
      <?php if ($__giris_yapilmis_mi): ?>
        <div class="nav-acilir nav-mesaj-acilir" id="navMesajAcilir">
          <button type="button" class="nav-ikon-link nav-mesaj-dugme" id="umMesajLink" title="Mesajlar" aria-label="Mesajlar" aria-haspopup="true" aria-expanded="false">
            <?= ikon('mail', 19) ?><span id="umMesajRozet" class="nav-mesaj-rozet" style="display:<?= $__um_mesaj_rozet > 0 ? 'inline-flex' : 'none' ?>;"><?= $__um_mesaj_rozet > 9 ? '9+' : $__um_mesaj_rozet ?></span>
          </button>
          <div class="nav-acilir-panel nav-mesaj-panel" id="navMesajPanel">
            <div class="nbp-baslik">Mesajlar</div>
            <div class="nbp-liste" id="navMesajListe">
              <div class="nbp-yukleniyor">Yükleniyor…</div>
            </div>
            <a class="nbp-tumunu-gor" href="<?= url('sosyal-alan/mesajlar.php') ?>">Tüm mesajları gör →</a>
          </div>
        </div>
        <div class="nav-acilir nav-bildirim-acilir" id="navBildirimAcilir">
          <button type="button" class="nav-ikon-link nav-bildirim-dugme" id="umBildirimLink" title="Bildirimler" aria-label="Bildirimler" aria-haspopup="true" aria-expanded="false">
            <?= ikon('bell', 19) ?><span id="umBildirimRozet" class="nav-mesaj-rozet" style="display:<?= $__um_bildirim_rozet > 0 ? 'inline-flex' : 'none' ?>;"><?= $__um_bildirim_rozet > 9 ? '9+' : $__um_bildirim_rozet ?></span>
          </button>
          <div class="nav-acilir-panel nav-bildirim-panel" id="navBildirimPanel">
            <div class="nbp-baslik">Bildirimler</div>
            <div class="nbp-liste" id="navBildirimListe">
              <div class="nbp-yukleniyor">Yükleniyor…</div>
            </div>
            <a class="nbp-tumunu-gor" href="<?= url('sayfalar/bildirimler.php') ?>">Tüm bildirimleri gör →</a>
          </div>
        </div>

        <div class="nav-acilir nav-profil-acilir" id="navProfilAcilir">
          <button type="button" class="nav-profil-dugme" id="navProfilDugme" aria-haspopup="true" aria-expanded="false" title="Hesabım">
            <span class="nav-profil-avatar"><?= guvenli(mb_strtoupper(mb_substr((string) ($_SESSION['kullanici_adi'] ?? '?'), 0, 1, 'UTF-8'), 'UTF-8')) ?></span>
            <span class="nav-acilir-ok" aria-hidden="true">▾</span>
          </button>
          <div class="nav-acilir-panel nav-profil-panel" id="navProfilPanel">
            <a href="<?= url('sayfalar/kullanici_ara.php') ?>">🔍 Kullanıcı Ara</a>
            <a href="<?= url('sayfalar/profil.php') ?>">👤 Profil</a>
            <a href="<?= url('sayfalar/profil_duzenle.php') ?>">⚙️ Profil Ayarları</a>
            <a href="<?= url('islemler/cikis_islem.php') ?>">🚪 Çıkış Yap</a>
          </div>
        </div>
      <?php else: ?>
        <a href="<?= url('sayfalar/kayit.php') ?>" class="nav-hesap-link">Kayıt Ol</a>
        <a href="<?= url('sayfalar/giris.php') ?>" class="nav-hesap-link nav-hesap-link-vurgu">Giriş Yap</a>
      <?php endif; ?>
    </nav>

    <div class="ust-menu-araclar" style="display:flex;align-items:center;gap:8px;">
      <button class="tema-dugme" data-eylem="tema-degistir" title="Karanlık / Aydınlık tema" aria-label="Tema değiştir">🌙</button>
      <button class="menu-acici" data-eylem="menu-ac" title="Menü" aria-label="Menüyü aç">☰</button>
    </div>
  </div>
</header>
<script>
(function(){
  // Header'daki tüm açılır menüler (İçerikler, Profil, ...) için ortak toggle
  // mantığı: her ".nav-acilir" kendi düğme+panel çiftini kapsar, biri açılınca
  // diğerleri kapanır, dışarı tıklama/Escape hepsini kapatır.
  var sarmalayicilar = document.querySelectorAll('.nav-acilir');
  sarmalayicilar.forEach(function(sarmalayici){
    var dugme = sarmalayici.querySelector('.nav-acilir-dugme, .nav-profil-dugme, .nav-bildirim-dugme, .nav-mesaj-dugme');
    var panel = sarmalayici.querySelector('.nav-acilir-panel');
    if (!dugme || !panel) { return; }
    dugme.addEventListener('click', function(e){
      e.stopPropagation();
      document.querySelectorAll('.nav-acilir-panel.acik').forEach(function(p){
        if (p !== panel) {
          p.classList.remove('acik');
          var sahipDugme = p.closest('.nav-acilir').querySelector('.nav-acilir-dugme, .nav-profil-dugme, .nav-bildirim-dugme, .nav-mesaj-dugme');
          if (sahipDugme) { sahipDugme.setAttribute('aria-expanded', 'false'); }
        }
      });
      var acikMi = panel.classList.toggle('acik');
      dugme.setAttribute('aria-expanded', acikMi ? 'true' : 'false');
    });
  });
  function kapatHepsi(){
    document.querySelectorAll('.nav-acilir-panel.acik').forEach(function(p){
      p.classList.remove('acik');
      var sahip = p.closest('.nav-acilir');
      var sahipDugme = sahip ? sahip.querySelector('.nav-acilir-dugme, .nav-profil-dugme, .nav-bildirim-dugme, .nav-mesaj-dugme') : null;
      if (sahipDugme) { sahipDugme.setAttribute('aria-expanded', 'false'); }
    });
  }
  document.addEventListener('click', function(e){
    if (!e.target.closest('.nav-acilir')) { kapatHepsi(); }
  });
  document.addEventListener('keydown', function(e){
    if (e.key === 'Escape') { kapatHepsi(); }
  });
})();
</script>
<?php if ($__giris_yapilmis_mi): ?>
<script>
(function(){
  var mesajRozet = document.getElementById('umMesajRozet');
  var bildirimRozet = document.getElementById('umBildirimRozet');
  function rozetGuncelle(el, adres, alan){
    if (!el) { return; }
    fetch(adres)
      .then(function(r){ return r.json(); })
      .then(function(v){
        var n = (v && v[alan]) ? v[alan] : 0;
        if (n > 0) { el.style.display = 'inline-flex'; el.textContent = n > 9 ? '9+' : n; }
        else { el.style.display = 'none'; }
      })
      .catch(function(){});
  }
  function guncelle(){
    rozetGuncelle(mesajRozet, '<?= url('sosyal-alan/mesaj_rozet.php') ?>', 'okunmamis');
    rozetGuncelle(bildirimRozet, '<?= url('sosyal-alan/bildirim_rozet.php') ?>', 'okunmamis');
  }
  setInterval(guncelle, 15000);
  document.addEventListener('visibilitychange', function(){ if (!document.hidden) { guncelle(); } });

  // ---- Açılır bildirim paneli: butona basılınca son bildirimleri AJAX ile çek ----
  var bildirimDugme = document.getElementById('umBildirimLink');
  var bildirimListe = document.getElementById('navBildirimListe');
  var __bildirimYuklendi = false;

  function __bKacisYap(metin){
    var d = document.createElement('div');
    d.textContent = metin == null ? '' : metin;
    return d.innerHTML;
  }

  function bildirimPaneliDoldur(){
    bildirimListe.innerHTML = '<div class="nbp-yukleniyor">Yükleniyor…</div>';
    fetch('<?= url('sosyal-alan/bildirim_liste_api.php') ?>')
      .then(function(r){ return r.json(); })
      .then(function(veri){
        var liste = (veri && veri.bildirimler) || [];
        if (!liste.length) {
          bildirimListe.innerHTML = '<div class="nbp-bos">Henüz bir bildirimin yok.</div>';
          return;
        }
        var html = '';
        liste.forEach(function(b){
          var etiket = b.link ? 'a' : 'div';
          html += '<' + etiket + ' class="nbp-satir' + (b.okunmamis ? ' okunmamis' : '') + '"' + (b.link ? ' href="' + b.link + '"' : '') + '>'
            + '<span class="nbp-simge">' + (b.simge || '🔔') + '</span>'
            + '<span class="nbp-govde"><span class="nbp-metin">' + __bKacisYap(b.metin) + '</span><span class="nbp-tarih">' + __bKacisYap(b.tarih) + '</span></span>'
            + '</' + etiket + '>';
        });
        bildirimListe.innerHTML = html;
        // Panel açılıp liste okunmuş sayıldığı için rozeti de hemen sıfırla.
        if (bildirimRozet) { bildirimRozet.style.display = 'none'; }
      })
      .catch(function(){
        bildirimListe.innerHTML = '<div class="nbp-bos">Bildirimler yüklenemedi.</div>';
      });
  }

  if (bildirimDugme) {
    bildirimDugme.addEventListener('click', function(){
      if (bildirimDugme.getAttribute('aria-expanded') === 'true') {
        bildirimPaneliDoldur();
        __bildirimYuklendi = true;
      }
    });
  }

  // ---- Acilir mesaj paneli: butona basilinca son konusmalari AJAX ile cek ----
  var mesajDugme = document.getElementById('umMesajLink');
  var mesajListe = document.getElementById('navMesajListe');

  function mesajPaneliDoldur(){
    mesajListe.innerHTML = '<div class="nbp-yukleniyor">Yükleniyor…</div>';
    fetch('<?= url('sosyal-alan/mesaj_liste_api.php') ?>')
      .then(function(r){ return r.json(); })
      .then(function(veri){
        var liste = (veri && veri.mesajlar) || [];
        if (!liste.length) {
          mesajListe.innerHTML = '<div class="nbp-bos">Henüz bir mesajın yok.</div>';
          return;
        }
        var html = '';
        liste.forEach(function(m){
          var simge = m.avatar_url
            ? '<img src="' + m.avatar_url + '" alt="">'
            : __bKacisYap(m.avatar_harf || '?');
          html += '<a class="nbp-satir' + (m.okunmamis ? ' okunmamis' : '') + '" href="' + m.link + '">'
            + '<span class="nbp-simge">' + simge + '</span>'
            + '<span class="nbp-govde"><span class="nbp-metin"><strong>' + __bKacisYap(m.ad) + '</strong> — ' + __bKacisYap(m.metin) + '</span><span class="nbp-tarih">' + __bKacisYap(m.tarih) + '</span></span>'
            + '</a>';
        });
        mesajListe.innerHTML = html;
      })
      .catch(function(){
        mesajListe.innerHTML = '<div class="nbp-bos">Mesajlar yüklenemedi.</div>';
      });
  }

  if (mesajDugme) {
    mesajDugme.addEventListener('click', function(){
      if (mesajDugme.getAttribute('aria-expanded') === 'true') {
        mesajPaneliDoldur();
      }
    });
  }
})();
</script>
<?php endif; ?>
