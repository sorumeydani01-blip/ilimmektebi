<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';
require_once __DIR__ . '/../dahil/sosyal_yardimci.php';

$pdo = veritabani_baglan();
$kullanici_id = $_SESSION['kullanici_id'] ?? null;
$benim_id = (int) ($kullanici_id ?? 0);

if (!$kullanici_id || !(kullanici_admin_mi($pdo, $benim_id) || moderator_yetkisi_var_mi($pdo, $benim_id, 'istatistik_gorme'))) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}

$admin_mi = kullanici_admin_mi($pdo, $benim_id);

/** Tablo yoksa veya sayım başarısızsa sayfayı çökertmeden 0 döner. */
$say = static function (string $sql) use ($pdo): int {
    try {
        return (int) $pdo->query($sql)->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
};

$toplam_kullanici = $say("SELECT COUNT(*) FROM kullanicilar WHERE hesap_durumu = 'aktif'");
$bugun_kayit = $say("SELECT COUNT(*) FROM kullanicilar WHERE kayit_tarihi >= CURDATE()");
$hafta_kayit = $say("SELECT COUNT(*) FROM kullanicilar WHERE YEARWEEK(kayit_tarihi, 1) = YEARWEEK(CURDATE(), 1)");
$pasif_kullanici = $say("SELECT COUNT(*) FROM kullanicilar WHERE hesap_durumu = 'pasif'");
$admin_sayisi = $say("SELECT COUNT(*) FROM adminler");
$moderator_sayisi = $say("SELECT COUNT(*) FROM moderatorler");

$toplam_soru = $say("SELECT COUNT(*) FROM sorular WHERE silindi = 0");
$toplam_cevap = $say("SELECT COUNT(*) FROM cevaplar WHERE silindi = 0");
$bugun_soru = $say("SELECT COUNT(*) FROM sorular WHERE silindi = 0 AND olusturma_tarihi >= CURDATE()");
$bekleyen_sikayet = $say("SELECT COUNT(*) FROM sikayetler WHERE durum = 'bekliyor'");
$toplam_sikayet = $say("SELECT COUNT(*) FROM sikayetler");
$toplam_mesaj = $say("SELECT COUNT(*) FROM ozel_mesajlar");
$toplam_arkadaslik = $say("SELECT COUNT(*) FROM arkadasliklar");

$toplam_ayet = $say("SELECT COUNT(*) FROM ayetler");
$toplam_hadis = $say("SELECT COUNT(*) FROM hadisler");
$toplam_alim = $say("SELECT COUNT(*) FROM ansiklopedi_alimler");

// Şikayet istatistikleri — sonuçlanan şikayetlerin ne şekilde kapandığının
// kırılımı. "İçerik silindi." / "İçerik düzenlendi." notları forum_*_sil_islem.php
// ve ayet/hadis_duzenle_islem.php tarafından otomatik yazılıyor (bkz. o dosyalar).
$sikayet_cozuldu = $say("SELECT COUNT(*) FROM sikayetler WHERE durum = 'cozuldu'");
$sikayet_reddedildi = $say("SELECT COUNT(*) FROM sikayetler WHERE durum = 'reddedildi'");
$sikayet_icerik_silinerek = $say("SELECT COUNT(*) FROM sikayetler WHERE durum = 'cozuldu' AND cozum_notu LIKE 'İçerik silindi%'");
$sikayet_icerik_duzenlenerek = $say("SELECT COUNT(*) FROM sikayetler WHERE durum = 'cozuldu' AND cozum_notu LIKE 'İçerik düzenlendi%'");
$sikayet_tip_dagilimi = [];
try {
    $sikayet_tip_dagilimi = $pdo->query(
        "SELECT icerik_tipi, COUNT(*) AS adet FROM sikayetler GROUP BY icerik_tipi ORDER BY adet DESC"
    )->fetchAll();
} catch (Throwable $e) {
    $sikayet_tip_dagilimi = [];
}
$sikayet_tip_etiketleri = ['ayet' => '📖 Ayet', 'hadis' => '🕌 Hadis', 'soru' => '💬 Forum Sorusu', 'cevap' => '💭 Forum Cevabı', 'kullanici' => '🙍 Kullanıcı'];

$kategori_dagilimi = [];
try {
    $kategori_dagilimi = $pdo->query(
        "SELECT fk.etiket, fk.simge, fk.renk, COUNT(s.id) AS adet FROM forum_kategoriler fk
         LEFT JOIN sorular s ON s.kategori = fk.kod
         GROUP BY fk.id, fk.etiket, fk.simge, fk.renk ORDER BY adet DESC"
    )->fetchAll();
} catch (Throwable $e) {
    $kategori_dagilimi = [];
}
$kategori_maks = 1;
foreach ($kategori_dagilimi as $kd) {
    $kategori_maks = max($kategori_maks, (int) $kd['adet']);
}

// Üstteki "hero" özet şeridi için.
$toplam_icerik = $toplam_ayet + $toplam_hadis + $toplam_alim;
$toplam_paylasim = $toplam_soru + $toplam_cevap;

// Şikayet sonuç dağılımı donut grafiği için kümülatif yüzdeler.
$sikayet_donut_toplam = max(1, $toplam_sikayet);
$sikayet_p_cozuldu = round(($sikayet_cozuldu / $sikayet_donut_toplam) * 100, 2);
$sikayet_p_reddedildi_bitis = round($sikayet_p_cozuldu + ($sikayet_reddedildi / $sikayet_donut_toplam) * 100, 2);

$lider_genel = forum_lider_tablosu($pdo, 'genel', 5);

$moderator_listesi = [];
if ($admin_mi) {
    try {
        $moderator_listesi = $pdo->query(
            "SELECT m.kullanici_id, m.moderator_rutbesi, k.kullanici_adi, k.avatar_url,
                    (SELECT COUNT(*) FROM moderator_eylemleri me WHERE me.aktor_kullanici_id = m.kullanici_id) AS eylem_sayisi
             FROM moderatorler m JOIN kullanicilar k ON k.id = m.kullanici_id
             ORDER BY k.kullanici_adi ASC"
        )->fetchAll();
    } catch (Throwable $e) {
        $moderator_listesi = [];
    }
}

$aktif_sayfa = '';
$sayfa_basligi = 'İstatistikler';
require __DIR__ . '/../dahil/sayfa_basi.php';
?>
<style>
.ist-sahne{max-width:1020px;margin:0 auto;padding:40px 20px 64px;}
.ist-geri{display:inline-block;margin-bottom:16px;font-size:.86rem;color:var(--renk-metin-soluk);font-weight:600;text-decoration:none;}
.ist-ust h1{margin:0 0 6px;font-size:1.5rem;}
.ist-ust p{margin:0 0 24px;color:var(--renk-metin-soluk);font-size:.9rem;}
.ist-bolum-basligi{font-size:.8rem;font-weight:700;color:var(--renk-metin-soluk);text-transform:uppercase;letter-spacing:.04em;margin:26px 0 10px;}
.ist-bolum-basligi:first-of-type{margin-top:0;}
.ist-izgara{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:13px;}
.ist-karti{background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:14px;padding:17px 18px;box-shadow:var(--golge);transition:transform .18s,box-shadow .18s;}
.ist-karti:hover{transform:translateY(-3px);box-shadow:var(--golge-belirgin);}
.ist-karti .deger{font-size:1.5rem;font-weight:800;line-height:1.1;font-variant-numeric:tabular-nums;}
.ist-karti .etiket{font-size:.78rem;color:var(--renk-metin-soluk);margin-top:4px;}
.ist-karti.vurgu .deger{color:var(--renk-vurgu);}
.ist-karti.altin .deger{color:var(--renk-altin);}
.ist-karti.mevzu .deger{color:var(--renk-mevzu);}

/* ——— Hero şeridi: ilk bakışta "vay be" dedirtecek 4 büyük rakam ——— */
.ist-hero{background:linear-gradient(135deg,var(--renk-vurgu),var(--renk-vurgu-koyu));border-radius:22px;padding:28px 26px;margin-bottom:30px;box-shadow:0 14px 34px color-mix(in srgb,var(--renk-vurgu) 35%,transparent);position:relative;overflow:hidden;}
.ist-hero::before{content:"";position:absolute;inset:0;background:radial-gradient(circle at 85% -10%,rgba(255,255,255,.22),transparent 55%);pointer-events:none;}
.ist-hero-ust{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:20px;position:relative;}
.ist-hero-ust h1{margin:0 0 4px;font-size:1.4rem;color:#fff;}
.ist-hero-ust p{margin:0;color:rgba(255,255,255,.85);font-size:.88rem;}
.ist-hero-izgara{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:14px;position:relative;}
.ist-hero-kart{background:rgba(255,255,255,.14);backdrop-filter:blur(6px);border:1px solid rgba(255,255,255,.22);border-radius:16px;padding:16px 18px;transition:transform .18s,background .18s;}
.ist-hero-kart:hover{transform:translateY(-3px);background:rgba(255,255,255,.2);}
.ist-hero-kart.dikkat{background:rgba(255,255,255,.22);box-shadow:0 0 0 2px rgba(255,255,255,.35) inset;}
.ist-hero-simge{font-size:1.3rem;margin-bottom:6px;}
.ist-hero-deger{font-size:2rem;font-weight:800;color:#fff;line-height:1;font-variant-numeric:tabular-nums;}
.ist-hero-etiket{font-size:.78rem;color:rgba(255,255,255,.88);margin-top:5px;font-weight:600;}

.ist-kart-genis{background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:16px;padding:20px 22px;box-shadow:var(--golge);margin-top:10px;}
.ist-kat-satir{display:flex;align-items:center;gap:10px;margin-bottom:10px;}
.ist-kat-satir:last-child{margin-bottom:0;}
.ist-kat-etiket{width:130px;font-size:.84rem;font-weight:600;flex-shrink:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.ist-kat-bar-dis{flex:1;height:10px;border-radius:999px;background:var(--renk-yuzey-alt);overflow:hidden;}
.ist-kat-bar-ic{height:100%;border-radius:999px;width:0;transition:width 1s cubic-bezier(.2,.8,.2,1);}
.ist-kat-adet{width:34px;text-align:right;font-size:.8rem;font-weight:700;color:var(--renk-metin-soluk);flex-shrink:0;}

/* ——— Şikayet sonuç donut grafiği ——— */
.ist-donut-blok{display:flex;align-items:center;gap:26px;flex-wrap:wrap;}
.ist-donut{width:140px;height:140px;border-radius:50%;flex-shrink:0;display:flex;align-items:center;justify-content:center;position:relative;transition:filter .2s;}
.ist-donut:hover{filter:brightness(1.06);}
.ist-donut-ic{width:98px;height:98px;border-radius:50%;background:var(--renk-yuzey);display:flex;flex-direction:column;align-items:center;justify-content:center;box-shadow:inset 0 0 0 1px var(--renk-kenar);}
.ist-donut-ic span{font-size:1.3rem;font-weight:800;line-height:1;}
.ist-donut-ic small{font-size:.66rem;color:var(--renk-metin-soluk);margin-top:3px;text-align:center;}
.ist-donut-legend{display:flex;flex-direction:column;gap:9px;font-size:.86rem;flex:1;min-width:180px;}
.ist-donut-legend .satir{display:flex;align-items:center;gap:9px;}
.ist-donut-legend .nokta{width:11px;height:11px;border-radius:50%;flex-shrink:0;}
.ist-donut-legend b{margin-left:auto;font-variant-numeric:tabular-nums;}

.ist-lider-satir{display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid var(--renk-kenar);font-size:.86rem;}
.ist-lider-satir:last-child{border-bottom:none;}
.ist-lider-sira{width:22px;font-weight:800;color:var(--renk-metin-soluk);}
.ist-lider-ad{flex:1;font-weight:700;}
.ist-lider-puan{color:var(--renk-vurgu);font-weight:700;}
.ist-mod-satir{display:flex;align-items:center;gap:11px;padding:10px 4px;border-bottom:1px solid var(--renk-kenar);text-decoration:none;color:var(--renk-metin);}
.ist-mod-satir:last-child{border-bottom:none;}
.ist-mod-satir:hover{background:var(--renk-yuzey-alt);border-radius:10px;}
.ist-mod-satir .av{width:32px;height:32px;border-radius:50%;background:var(--renk-vurgu-acik);color:var(--renk-vurgu-koyu);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.8rem;flex-shrink:0;overflow:hidden;}
.ist-mod-satir .av img{width:100%;height:100%;object-fit:cover;}
.ist-mod-satir .bilgi{flex:1;min-width:0;display:flex;flex-direction:column;}
.ist-mod-satir .ad{font-weight:700;font-size:.88rem;}
.ist-mod-satir .rutbe{font-size:.74rem;color:var(--renk-metin-soluk);}
.ist-mod-satir .eylem-sayisi{font-size:.78rem;color:var(--renk-metin-soluk);white-space:nowrap;}
.ist-mod-satir .ok{color:var(--renk-metin-soluk);font-weight:700;}

/* ——— Sayfa açılışında bölümlerin sırayla belirmesi ——— */
.ist-canlan{opacity:0;transform:translateY(10px);animation:istCanlan .5s ease forwards;}
@keyframes istCanlan{to{opacity:1;transform:translateY(0);}}

@media (max-width:640px){
  .ist-sahne{padding:28px 14px 48px;}
  .ist-kat-etiket{width:92px;font-size:.78rem;}
  .ist-kart-genis{padding:16px;}
  .ist-hero{padding:20px 18px;}
  .ist-hero-deger{font-size:1.6rem;}
  .ist-donut-blok{justify-content:center;}
}
@media (prefers-reduced-motion:reduce){
  .ist-canlan{animation:none;opacity:1;transform:none;}
  .ist-kat-bar-ic{transition:none;}
}
</style>

<div class="ist-sahne">
  <a class="ist-geri" href="<?= url('yonetim/index.php') ?>">&larr; Yönetim Paneli</a>

  <div class="ist-hero ist-canlan">
    <div class="ist-hero-ust">
      <div>
        <h1>📊 İstatistikler</h1>
        <p>Site genelinde kullanıcı, forum ve içerik sayıları — anlık durum.</p>
      </div>
    </div>
    <div class="ist-hero-izgara">
      <div class="ist-hero-kart">
        <div class="ist-hero-simge">👥</div>
        <div class="ist-hero-deger" data-sayac="<?= $toplam_kullanici ?>">0</div>
        <div class="ist-hero-etiket">Aktif Kullanıcı</div>
      </div>
      <div class="ist-hero-kart">
        <div class="ist-hero-simge">💬</div>
        <div class="ist-hero-deger" data-sayac="<?= $toplam_paylasim ?>">0</div>
        <div class="ist-hero-etiket">Soru + Cevap</div>
      </div>
      <div class="ist-hero-kart">
        <div class="ist-hero-simge">📖</div>
        <div class="ist-hero-deger" data-sayac="<?= $toplam_icerik ?>">0</div>
        <div class="ist-hero-etiket">Ayet + Hadis + Âlim</div>
      </div>
      <div class="ist-hero-kart <?= $bekleyen_sikayet > 0 ? 'dikkat' : '' ?>">
        <div class="ist-hero-simge">🚩</div>
        <div class="ist-hero-deger" data-sayac="<?= $bekleyen_sikayet ?>">0</div>
        <div class="ist-hero-etiket">Bekleyen Şikayet</div>
      </div>
    </div>
  </div>

  <div class="ist-bolum-basligi ist-canlan" style="animation-delay:.05s;">Kullanıcılar</div>
  <div class="ist-izgara ist-canlan" style="animation-delay:.05s;">
    <div class="ist-karti vurgu"><div class="deger" data-sayac="<?= $toplam_kullanici ?>">0</div><div class="etiket">Aktif kullanıcı</div></div>
    <div class="ist-karti"><div class="deger" data-sayac="<?= $bugun_kayit ?>">0</div><div class="etiket">Bugün katılan</div></div>
    <div class="ist-karti"><div class="deger" data-sayac="<?= $hafta_kayit ?>">0</div><div class="etiket">Bu hafta katılan</div></div>
    <div class="ist-karti mevzu"><div class="deger" data-sayac="<?= $pasif_kullanici ?>">0</div><div class="etiket">Pasif hesap</div></div>
    <div class="ist-karti altin"><div class="deger" data-sayac="<?= $admin_sayisi ?>">0</div><div class="etiket">Admin</div></div>
    <div class="ist-karti altin"><div class="deger" data-sayac="<?= $moderator_sayisi ?>">0</div><div class="etiket">Moderatör</div></div>
  </div>

  <div class="ist-bolum-basligi ist-canlan" style="animation-delay:.1s;">Forum (Sosyal Alan)</div>
  <div class="ist-izgara ist-canlan" style="animation-delay:.1s;">
    <div class="ist-karti vurgu"><div class="deger" data-sayac="<?= $toplam_soru ?>">0</div><div class="etiket">Toplam soru</div></div>
    <div class="ist-karti"><div class="deger" data-sayac="<?= $toplam_cevap ?>">0</div><div class="etiket">Toplam cevap</div></div>
    <div class="ist-karti"><div class="deger" data-sayac="<?= $bugun_soru ?>">0</div><div class="etiket">Bugün sorulan</div></div>
    <div class="ist-karti"><div class="deger" data-sayac="<?= $toplam_mesaj ?>">0</div><div class="etiket">Özel mesaj</div></div>
    <div class="ist-karti"><div class="deger" data-sayac="<?= $toplam_arkadaslik ?>">0</div><div class="etiket">Arkadaşlık</div></div>
    <div class="ist-karti <?= $bekleyen_sikayet > 0 ? 'mevzu' : '' ?>"><div class="deger" data-sayac="<?= $bekleyen_sikayet ?>">0</div><div class="etiket">Bekleyen şikayet (<?= $toplam_sikayet ?> toplam)</div></div>
  </div>

  <?php if ($kategori_dagilimi): ?>
    <div class="ist-kart-genis ist-canlan" style="animation-delay:.15s;">
      <div class="ist-bolum-basligi" style="margin:0 0 14px;">Kategoriye Göre Sorular</div>
      <?php foreach ($kategori_dagilimi as $kd): ?>
        <div class="ist-kat-satir">
          <div class="ist-kat-etiket"><?= $kd['simge'] ?> <?= guvenli($kd['etiket']) ?></div>
          <div class="ist-kat-bar-dis"><div class="ist-kat-bar-ic" data-genislik="<?= $kategori_maks > 0 ? round(((int) $kd['adet'] / $kategori_maks) * 100) : 0 ?>" style="background:<?= forum_kategori_renk_css($kd['renk']) ?>;"></div></div>
          <div class="ist-kat-adet"><?= (int) $kd['adet'] ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div class="ist-bolum-basligi ist-canlan" style="animation-delay:.2s;">İçerik (Kur'an &amp; Hadis &amp; Âlimler)</div>
  <div class="ist-izgara ist-canlan" style="animation-delay:.2s;">
    <div class="ist-karti"><div class="deger" data-sayac="<?= $toplam_ayet ?>">0</div><div class="etiket">Ayet</div></div>
    <div class="ist-karti"><div class="deger" data-sayac="<?= $toplam_hadis ?>">0</div><div class="etiket">Hadis</div></div>
    <div class="ist-karti"><div class="deger" data-sayac="<?= $toplam_alim ?>">0</div><div class="etiket">Âlim</div></div>
  </div>

  <div class="ist-bolum-basligi ist-canlan" style="animation-delay:.25s;">Şikayetler — Sonuç Dağılımı</div>
  <div class="ist-kart-genis ist-donut-blok ist-canlan" style="animation-delay:.25s;">
    <div class="ist-donut" style="background:conic-gradient(var(--renk-sahih) 0% <?= $sikayet_p_cozuldu ?>%, var(--renk-metin-soluk) <?= $sikayet_p_cozuldu ?>% <?= $sikayet_p_reddedildi_bitis ?>%, var(--renk-mevzu) <?= $sikayet_p_reddedildi_bitis ?>% 100%);">
      <div class="ist-donut-ic"><span data-sayac="<?= $toplam_sikayet ?>">0</span><small>toplam şikayet</small></div>
    </div>
    <div class="ist-donut-legend">
      <div class="satir"><span class="nokta" style="background:var(--renk-sahih);"></span> Çözüldü <b><?= $sikayet_cozuldu ?></b></div>
      <div class="satir"><span class="nokta" style="background:var(--renk-metin-soluk);"></span> Reddedildi (hatalı) <b><?= $sikayet_reddedildi ?></b></div>
      <div class="satir"><span class="nokta" style="background:var(--renk-mevzu);"></span> Bekliyor <b><?= $bekleyen_sikayet ?></b></div>
      <div class="satir" style="margin-top:4px;border-top:1px dashed var(--renk-kenar);padding-top:8px;">🗑️ İçerik silinerek <b><?= $sikayet_icerik_silinerek ?></b></div>
      <div class="satir">✏️ İçerik düzenlenerek <b><?= $sikayet_icerik_duzenlenerek ?></b></div>
    </div>
  </div>
  <?php if ($sikayet_tip_dagilimi): ?>
    <div class="ist-kart-genis ist-canlan" style="animation-delay:.3s;">
      <div class="ist-bolum-basligi" style="margin:0 0 14px;">İçerik Tipine Göre Şikayetler</div>
      <?php $sikayet_tip_maks = max(1, max(array_column($sikayet_tip_dagilimi, 'adet'))); ?>
      <?php foreach ($sikayet_tip_dagilimi as $std): ?>
        <div class="ist-kat-satir">
          <div class="ist-kat-etiket"><?= $sikayet_tip_etiketleri[$std['icerik_tipi']] ?? guvenli((string) $std['icerik_tipi']) ?></div>
          <div class="ist-kat-bar-dis"><div class="ist-kat-bar-ic" data-genislik="<?= round(((int) $std['adet'] / $sikayet_tip_maks) * 100) ?>" style="background:var(--renk-mevzu);"></div></div>
          <div class="ist-kat-adet"><?= (int) $std['adet'] ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <?php if ($admin_mi): ?>
    <p style="margin:12px 2px 0;"><a href="<?= url('yonetim/silinen_icerikler.php') ?>" style="color:var(--renk-vurgu);font-weight:700;font-size:.86rem;text-decoration:none;">🗑️ Silinen içerikleri ve silinme nedenlerini gör →</a></p>
    <p style="margin:6px 2px 0;"><a href="<?= url('yonetim/islem_gecmisi.php') ?>" style="color:var(--renk-vurgu);font-weight:700;font-size:.86rem;text-decoration:none;">📜 Tüm işlem geçmişini gör →</a></p>
  <?php endif; ?>

  <?php if ($moderator_listesi): ?>
    <div class="ist-bolum-basligi">Moderatörler <span style="font-weight:400;text-transform:none;">(eylem geçmişi için tıkla)</span></div>
    <div class="ist-kart-genis">
      <?php foreach ($moderator_listesi as $mod): ?>
        <a class="ist-mod-satir" href="<?= url('yonetim/moderator_detay.php?id=' . (int) $mod['kullanici_id']) ?>">
          <div class="av"><?php if (!empty($mod['avatar_url'])): ?><img src="<?= guvenli($mod['avatar_url']) ?>" alt=""><?php else: ?><?= guvenli(mb_strtoupper(mb_substr($mod['kullanici_adi'], 0, 1, 'UTF-8'), 'UTF-8')) ?><?php endif; ?></div>
          <div class="bilgi">
            <span class="ad"><?= guvenli($mod['kullanici_adi']) ?></span>
            <span class="rutbe"><?= guvenli($mod['moderator_rutbesi'] ?: 'temel_moderator') ?></span>
          </div>
          <span class="eylem-sayisi"><?= (int) $mod['eylem_sayisi'] ?> eylem</span>
          <span class="ok">→</span>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($lider_genel): ?>
    <div class="ist-kart-genis">
      <div class="ist-bolum-basligi" style="margin:0 0 14px;">En Çok Puanlı 5 Kullanıcı</div>
      <?php foreach ($lider_genel as $i => $l): ?>
        <div class="ist-lider-satir">
          <span class="ist-lider-sira">#<?= $i + 1 ?></span>
          <span class="ist-lider-ad"><?= guvenli($l['kullanici_adi']) ?></span>
          <span class="ist-lider-puan"><?= (int) $l['puan'] ?> puan</span>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<script>
(function () {
  // Sayılar 0'dan gerçek değerine doğru akıcı bir şekilde sayar — sayfa
  // yüklenir yüklenmez tetiklenir, prefers-reduced-motion'a saygı gösterir.
  var azaltilmisHareket = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var sureMs = 900;

  function sayac(el) {
    var hedef = parseInt(el.getAttribute('data-sayac'), 10) || 0;
    if (azaltilmisHareket || hedef === 0) { el.textContent = hedef.toLocaleString('tr-TR'); return; }
    var basla = null;
    function adim(zaman) {
      if (basla === null) { basla = zaman; }
      var ilerleme = Math.min(1, (zaman - basla) / sureMs);
      var kolay = 1 - Math.pow(1 - ilerleme, 3);
      el.textContent = Math.round(hedef * kolay).toLocaleString('tr-TR');
      if (ilerleme < 1) { requestAnimationFrame(adim); }
    }
    requestAnimationFrame(adim);
  }

  function barlariAc() {
    document.querySelectorAll('.ist-kat-bar-ic[data-genislik]').forEach(function (bar) {
      requestAnimationFrame(function () {
        bar.style.width = bar.getAttribute('data-genislik') + '%';
      });
    });
  }

  document.querySelectorAll('[data-sayac]').forEach(sayac);
  barlariAc();
})();
</script>
<?php require __DIR__ . '/../dahil/sayfa_sonu.php'; ?>
