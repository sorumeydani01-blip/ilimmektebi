<?php
require_once __DIR__ . '/ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/ayarlar/site_ayarlari.php';
require_once __DIR__ . '/dahil/bilesenler/alim_portre.php';

$aktif_sayfa = 'anasayfa';
$sayfa_basligi = 'Ana Sayfa';
$sayfa_aciklama = SITE_SLOGAN;

$pdo = veritabani_baglan();

$sure_sayisi = (int) $pdo->query('SELECT COUNT(*) FROM sureler')->fetchColumn();
$hadis_sayisi = (int) $pdo->query('SELECT COUNT(*) FROM hadisler')->fetchColumn();
$alim_sayisi = (int) $pdo->query('SELECT COUNT(*) FROM ansiklopedi_alimler')->fetchColumn();
$ayet_sayisi = (int) $pdo->query('SELECT COUNT(*) FROM ayetler')->fetchColumn();
$ravi_sayisi = (int) $pdo->query('SELECT COUNT(*) FROM raviler')->fetchColumn();
$hadis_dereceli_sayisi = (int) $pdo->query('SELECT COUNT(*) FROM hadisler WHERE derece IS NOT NULL')->fetchColumn();

// Hero banner üzerindeki sabit âyet: Tâ-Hâ 20:114 ("Rabbi zidni ilmâ" - ilim duası),
// doğrudan veritabanından okunuyor (metin burada asla elle yazılmıyor).
$heroAyet = $pdo->query(
    "SELECT a.id, a.arapca_metin, a.meal, a.ayet_no, s.isim_turkce
     FROM ayetler a JOIN sureler s ON s.id = a.sure_id
     WHERE s.sira_no = 20 AND a.ayet_no = 114"
)->fetch();

// Günün Âyeti: gün-sırasına göre deterministik, her gün değişen, gerçek bir kayıt.
$gun = (int) date('z');
$heroAyetId = $heroAyet['id'] ?? 0;
if ($ayet_sayisi > 1) {
    $ayetOffset = $gun % $ayet_sayisi;
    $stmt = $pdo->prepare(
        "SELECT a.arapca_metin, a.meal, a.ayet_no, s.isim_turkce, s.sira_no
         FROM ayetler a JOIN sureler s ON s.id = a.sure_id
         WHERE a.id <> :heroid
         ORDER BY a.id ASC LIMIT 1 OFFSET :off"
    );
    $stmt->bindValue(':heroid', $heroAyetId, PDO::PARAM_INT);
    $stmt->bindValue(':off', $ayetOffset, PDO::PARAM_INT);
    $stmt->execute();
    $gununAyeti = $stmt->fetch();
} else {
    $gununAyeti = null;
}

// Günün Hadisi: aynı mantıkla, gün-sırasına göre deterministik gerçek bir kayıt.
if ($hadis_sayisi > 0) {
    $hadisOffset = $gun % $hadis_sayisi;
    $stmt2 = $pdo->prepare(
        "SELECT h.turkce_metin, h.ravi, h.hadis_no, h.derece, k.isim AS kaynak_isim
         FROM hadisler h JOIN hadis_kaynaklari k ON k.id = h.kaynak_id
         ORDER BY h.id ASC LIMIT 1 OFFSET :off"
    );
    $stmt2->bindValue(':off', $hadisOffset, PDO::PARAM_INT);
    $stmt2->execute();
    $gununHadisi = $stmt2->fetch();
} else {
    $gununHadisi = null;
}
$dereceSinif = ['Sahih' => 'derece-sahih', 'Hasen' => 'derece-hasen', 'Zayıf' => 'derece-zayif', 'Mevzu' => 'derece-zayif'];

// Son eklenenler: gerçekten zaman damgası olan tablolardan (âlim, râvi) en yenisi,
// ve içeriği az önce tamamlanmış son sûre — hiçbiri uydurma/tahmini değildir.
$sonAlim = $pdo->query("SELECT isim, slug, unvan FROM ansiklopedi_alimler ORDER BY olusturma_tarihi DESC, id DESC LIMIT 1")->fetch();
$sonRavi = $pdo->query("SELECT isim, slug, tabaka FROM raviler ORDER BY olusturma_tarihi DESC, id DESC LIMIT 1")->fetch();
$sonSure = $pdo->query("SELECT id, sira_no, isim_turkce, anlam FROM sureler WHERE icerik_durumu = 'tam' ORDER BY id DESC LIMIT 1")->fetch();

$oneCikanAlimler = $pdo->query(
    "SELECT id, isim, slug, unvan FROM ansiklopedi_alimler WHERE muceddid_mi = 1 ORDER BY olum_yili_hicri ASC"
)->fetchAll();

$tumHadisKaynaklari = $pdo->query('SELECT id, isim FROM hadis_kaynaklari ORDER BY id ASC')->fetchAll();
$KAYNAK_KAPAK_ANASAYFA = [313 => 'buhari.jpg', 314 => 'muslim.jpg', 315 => 'ebudavud.jpg', 316 => 'tirmizi.jpg', 317 => 'nesai.jpg', 318 => 'ibnmace.jpg'];

require __DIR__ . '/dahil/sayfa_basi.php';
?>

<section class="ana-hero" style="background-image:url('<?= url('kaynaklar/gorsel/ana-sayfa-hero.jpg') ?>');">
  <div class="ana-hero-katman"></div>
  <div class="kapsayici ana-hero-ic">
    <?php if ($heroAyet): ?>
    <div class="ana-hero-ayet">
      <p class="ana-hero-ayet-arapca" dir="rtl"><?= $heroAyet['arapca_metin'] ?></p>
      <p class="ana-hero-ayet-meal">&ldquo;<?= guvenli($heroAyet['meal']) ?>&rdquo;</p>
      <p class="ana-hero-ayet-kaynak"><?= guvenli($heroAyet['isim_turkce']) ?> Sûresi, <?= (int) $heroAyet['ayet_no'] ?>. Âyet</p>
    </div>
    <?php endif; ?>
    <h1>İslami İlimlere Kaynak Odaklı Bir Kapı</h1>
    <p class="ana-hero-slogan">Kur'an-ı Kerim, Hadis-i Şerifler ve İslam âlimlerini; kaynağı belirtilmiş,
       güvenilir ve araştırılabilir bir biçimde bir araya getiren rehber site.</p>

    <div class="arama-kutusu-sarmal" data-genel-arama>
      <form class="arama-kutusu" action="<?= url('sayfalar/arama.php') ?>" method="get" autocomplete="off">
        <input type="text" name="q" data-genel-arama-girdi placeholder="Sûre, âyet, hadis, âlim veya râvi arayın…" required>
        <button type="submit">Ara</button>
      </form>
      <div class="arama-sonuc-paneli" data-genel-arama-panel></div>
    </div>
  </div>
</section>

<section class="kapsayici">
  <div class="istatistik-seridi">
    <div class="ist-oge"><span class="ist-ikon">📖</span><span class="ist-sayi" data-hedef="<?= $sure_sayisi ?>">0</span><span class="ist-etiket">Sure</span></div>
    <div class="ist-oge"><span class="ist-ikon">📚</span><span class="ist-sayi" data-hedef="<?= $hadis_sayisi ?>">0</span><span class="ist-etiket">Hadis</span></div>
    <div class="ist-oge"><span class="ist-ikon">🎓</span><span class="ist-sayi" data-hedef="<?= $alim_sayisi ?>">0</span><span class="ist-etiket">Âlim</span></div>
    <div class="ist-oge"><span class="ist-ikon">👤</span><span class="ist-sayi" data-hedef="<?= $ravi_sayisi ?>">0</span><span class="ist-etiket">Râvi</span></div>
  </div>
</section>

<section class="kapsayici">
  <div class="modul-izgara">
    <a class="modul-kart" href="<?= url('sayfalar/kuran/sureler.php') ?>">
      <div class="simge">📖</div>
      <h3>Kur'an-ı Kerim</h3>
      <p><?= $sure_sayisi ?> sure · Arapça metin, okunuş, meal, nüzul bilgisi, kelime kelime çeviri ve tefsir sekmeleri.</p>
    </a>
    <a class="modul-kart" href="<?= url('sayfalar/hadis/index.php') ?>">
      <div class="simge">🕌</div>
      <h3>Hadis-i Şerifler</h3>
      <p><?= $hadis_sayisi ?> hadis · Kütüb-i Sitte kaynaklı, konu ve dereceye göre filtrelenebilir.</p>
    </a>
    <a class="modul-kart" href="<?= url('sayfalar/alimler/index.php') ?>">
      <div class="simge">🎓</div>
      <h3>Âlimler</h3>
      <p><?= $alim_sayisi ?> âlim · Fıkıh, hadis, tefsir, kelam ve tasavvuf alanında iz bırakmış âlimlerin tanıtımı.</p>
    </a>
  </div>
</section>

<section class="kapsayici">
  <h2 class="bolum-baslik">Kaynaklarımız</h2>
  <p class="bolum-alt">Hadis-i Şerifler bölümünün dayandığı temel kaynaklar.</p>
  <div class="kaynak-seridi">
    <?php foreach ($tumHadisKaynaklari as $kk): $kapak = $KAYNAK_KAPAK_ANASAYFA[$kk['id']] ?? null; ?>
      <a class="kaynak-rozet" href="<?= url('sayfalar/hadis/index.php?kaynak=' . $kk['id']) ?>">
        <?php if ($kapak): ?>
          <img class="kaynak-rozet-foto" src="<?= url('kaynaklar/gorsel/hadis-kapak/' . $kapak) ?>" alt="" loading="lazy">
        <?php else: ?>
          <span class="kaynak-rozet-ikon">📜</span>
        <?php endif; ?>
        <span class="kaynak-rozet-ad"><?= guvenli($kk['isim']) ?></span>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<?php if ($oneCikanAlimler): ?>
<section class="kapsayici">
  <h2 class="bolum-baslik">Öne Çıkan Âlimler</h2>
  <p class="bolum-alt">Farklı dönemlerde &ldquo;müceddid&rdquo; (asrın yenileyicisi) kabul edilmiş âlimlerimizden bazıları.</p>
  <div class="alim-seridi">
    <?php foreach ($oneCikanAlimler as $al): ?>
      <a class="alim-seridi-oge" href="<?= url('sayfalar/alimler/detay.php?slug=' . $al['slug']) ?>">
        <span class="alim-seridi-portre"><?= alim_portre((int) $al['id'], 72) ?></span>
        <span class="alim-seridi-isim"><?= guvenli($al['isim']) ?></span>
        <?php if ($al['unvan']): ?><span class="alim-seridi-unvan"><?= guvenli($al['unvan']) ?></span><?php endif; ?>
      </a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<?php if ($gununAyeti || $gununHadisi): ?>
<section class="kapsayici">
  <h2 class="bolum-baslik">Günün Âyeti &amp; Hadisi</h2>
  <p class="bolum-alt">Her gün otomatik olarak değişen, veritabanımızdaki gerçek kayıtlardan seçilen bir âyet ve bir hadis.</p>
  <div class="gunluk-izgara">
    <?php if ($gununAyeti): ?>
    <div class="gunluk-kart">
      <div class="gunluk-baslik">📖 Günün Âyeti</div>
      <p class="gunluk-arapca" dir="rtl"><?= $gununAyeti['arapca_metin'] ?></p>
      <p class="gunluk-metin">&ldquo;<?= guvenli($gununAyeti['meal']) ?>&rdquo;</p>
      <div class="gunluk-kaynak">
        <span><?= guvenli($gununAyeti['isim_turkce']) ?> Sûresi, <?= (int) $gununAyeti['ayet_no'] ?>. Âyet</span>
        <a class="gunluk-rozet" href="<?= url('sayfalar/kuran/sureler.php') ?>">Sureyi Aç →</a>
      </div>
    </div>
    <?php endif; ?>
    <?php if ($gununHadisi): ?>
    <div class="gunluk-kart">
      <div class="gunluk-baslik">📚 Günün Hadisi</div>
      <p class="gunluk-metin">&ldquo;<?= guvenli($gununHadisi['turkce_metin']) ?>&rdquo;</p>
      <div class="gunluk-kaynak">
        <span><?= guvenli($gununHadisi['kaynak_isim']) ?><?= $gununHadisi['ravi'] ? ' · ' . guvenli($gununHadisi['ravi']) : '' ?></span>
        <?php if ($gununHadisi['derece']): ?>
          <span class="gunluk-rozet <?= $dereceSinif[$gununHadisi['derece']] ?? '' ?>"><?= guvenli($gununHadisi['derece']) ?></span>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<section class="kapsayici">
  <h2 class="bolum-baslik">Nasıl Kullanılır?</h2>
  <p class="bolum-alt">Siteyi birkaç adımda keşfedin.</p>
  <div class="nk-izgara">
    <div class="nk-adim">
      <div class="nk-adim-no">1</div>
      <h4>Arayın</h4>
      <p>Üstteki arama kutusuna bir sure adı, âyet numarası (2:255) ya da bir kelime/konu yazın.</p>
    </div>
    <div class="nk-adim">
      <div class="nk-adim-no">2</div>
      <h4>Keşfedin</h4>
      <p>Üst menüden Kur'an-ı Kerim, Hadis-i Şerifler, Âlimler ve Râviler bölümlerine göz atın.</p>
    </div>
    <div class="nk-adim">
      <div class="nk-adim-no">3</div>
      <h4>Kaynağını görün</h4>
      <p>Her âyet ve hadiste meal, tefsir, derece ve ravi bilgisi kaynağıyla birlikte sunulur.</p>
    </div>
    <div class="nk-adim">
      <div class="nk-adim-no">4</div>
      <h4>Üye olun (opsiyonel)</h4>
      <p>Sosyal alanda diğer üyelerle mesajlaşmak ve forumu kullanmak için ücretsiz üye olabilirsiniz.</p>
    </div>
  </div>
</section>

<?php if ($sonAlim || $sonRavi || $sonSure): ?>
<section class="kapsayici">
  <h2 class="bolum-baslik">Son Eklenenler</h2>
  <p class="bolum-alt">İçeriklerimiz düzenli olarak genişletiliyor — en son eklenen kayıtlardan bazıları.</p>
  <div class="son-eklenenler">
    <?php if ($sonAlim): ?>
      <a class="se-satir" href="<?= url('sayfalar/alimler/detay.php?slug=' . $sonAlim['slug']) ?>">
        <span class="se-ikon">🎓</span>
        <span class="se-metin"><b><?= guvenli($sonAlim['isim']) ?></b><?= $sonAlim['unvan'] ? ' — ' . guvenli($sonAlim['unvan']) : '' ?></span>
        <span class="se-etiket">Yeni Âlim</span>
      </a>
    <?php endif; ?>
    <?php if ($sonRavi): ?>
      <a class="se-satir" href="<?= url('sayfalar/raviler/detay.php?slug=' . $sonRavi['slug']) ?>">
        <span class="se-ikon">👤</span>
        <span class="se-metin"><b><?= guvenli($sonRavi['isim']) ?></b><?= $sonRavi['tabaka'] ? ' — ' . guvenli($sonRavi['tabaka']) : '' ?></span>
        <span class="se-etiket">Yeni Râvi</span>
      </a>
    <?php endif; ?>
    <?php if ($sonSure): ?>
      <a class="se-satir" href="<?= url('sayfalar/kuran/sure_detay.php?id=' . $sonSure['id']) ?>">
        <span class="se-ikon">📖</span>
        <span class="se-metin"><b><?= guvenli($sonSure['isim_turkce']) ?> Sûresi</b><?= $sonSure['anlam'] ? ' — ' . guvenli($sonSure['anlam']) : '' ?></span>
        <span class="se-etiket">Tamamlanan İçerik</span>
      </a>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<section class="kapsayici">
  <h2 class="bolum-baslik">Sık Sorulan Sorular</h2>
  <p class="bolum-alt">Site hakkında en çok merak edilenler.</p>
  <div class="sss-liste">
    <details class="sss-oge">
      <summary>Kur'an meali ve tefsirler hangi kaynaktan alınıyor?</summary>
      <p>Âyet mealleri Diyanet İşleri Başkanlığı'nın Türkçe mealine dayanır. Tefsir bölümlerinde ise başta Taberî
         ve İbn Kesîr olmak üzere klasik tefsir kaynaklarının özetlenmiş, kendi cümlelerimizle yazılmış paraflarına yer verilir.</p>
    </details>
    <details class="sss-oge">
      <summary>Hadislerin kaynağı ve güvenilirliği nedir?</summary>
      <p><?= number_format($hadis_sayisi, 0, ',', '.') ?> hadis; Kütüb-i Sitte (Buhârî, Müslim, Ebû Dâvûd, Tirmizî,
         Nesâî, İbn Mâce) ve Muvatta'dan derlenmiştir. Bunların <?= number_format($hadis_dereceli_sayisi, 0, ',', '.') ?>
         tanesinde sahih/hasen/zayıf gibi itibar derecesi de ayrıca belirtilmiştir; derece bilgisi henüz eklenmemiş
         hadisler için ilgili kaynağın kendi tasnifine bakılması tavsiye edilir.</p>
    </details>
    <details class="sss-oge">
      <summary>Üye olmam gerekiyor mu?</summary>
      <p>Hayır. Kur'an, hadis, âlim ve râvi içeriklerinin tamamını üye olmadan okuyabilirsiniz. Sosyal alan
         (forum, mesajlaşma) özelliklerini kullanmak isterseniz ücretsiz üye olmanız yeterlidir.</p>
    </details>
    <details class="sss-oge">
      <summary>Arama kutusu nasıl kullanılır?</summary>
      <p>Arama kutusuna bir sure adı (Fatiha gibi), bir âyet numarası (2:255 gibi) ya da sabır, Mehdiyet gibi
         bir kelime veya konu yazarak Kur'an içinde arama yapabilirsiniz.</p>
    </details>
    <details class="sss-oge">
      <summary>İçerikler tamamlandı mı, yeni ekleme yapılıyor mu?</summary>
      <p>Şu anda <?= $sure_sayisi ?> sure, <?= number_format($hadis_sayisi, 0, ',', '.') ?> hadis, <?= $alim_sayisi ?>
         âlim ve <?= $ravi_sayisi ?> râvi kaydı yer alıyor; içerikler düzenli olarak genişletiliyor.</p>
    </details>
  </div>
</section>

<section class="kapsayici">
  <div class="uyari-kutusu">
    <b>Bilgilendirme:</b> Bu sitedeki meal, tefsir ve hadis dereceleri ilgili kaynaklarıyla birlikte sunulmaya
    çalışılmıştır. Kaynak ilkesi olarak alıntılar mümkün olduğunca isim ve eser belirtilerek verilir. Yine de
    dini bir konuda kesin hüküm ve fetva için mutlaka ehil bir alime danışmanızı tavsiye ederiz.
  </div>
</section>

<script>
(function(){
  var sayilar = document.querySelectorAll('.ist-sayi');
  if (!sayilar.length) { return; }
  var calisti = false;
  function animasyonBaslat(){
    if (calisti) { return; }
    calisti = true;
    sayilar.forEach(function(el){
      var hedef = parseInt(el.getAttribute('data-hedef'), 10) || 0;
      var sure = 900;
      var baslangic = null;
      function adim(zaman){
        if (baslangic === null) { baslangic = zaman; }
        var ilerleme = Math.min((zaman - baslangic) / sure, 1);
        el.textContent = Math.floor(ilerleme * hedef).toLocaleString('tr-TR');
        if (ilerleme < 1) { requestAnimationFrame(adim); } else { el.textContent = hedef.toLocaleString('tr-TR'); }
      }
      requestAnimationFrame(adim);
    });
  }
  if ('IntersectionObserver' in window) {
    var gozlemci = new IntersectionObserver(function(girisler){
      girisler.forEach(function(giris){ if (giris.isIntersecting) { animasyonBaslat(); gozlemci.disconnect(); } });
    }, { threshold: 0.4 });
    gozlemci.observe(sayilar[0].closest('.istatistik-seridi'));
  } else {
    animasyonBaslat();
  }
})();
</script>
<?php require __DIR__ . '/dahil/sayfa_sonu.php'; ?>
