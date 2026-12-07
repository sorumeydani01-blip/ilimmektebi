<?php
require_once __DIR__ . '/../../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../../dahil/bilesenler/hadis_konu_yardimci.php';
require_once __DIR__ . '/../../dahil/bilesenler/hadis_sayfa_render.php';

$aktif_sayfa = 'hadis';
$sayfa_basligi = 'Hadis-i Şerifler';
$sayfa_aciklama = "Kütüb-i Sitte kaynaklı hadis-i şerifler; kitap kitap okunur, kaynağı ve ravi zinciriyle birlikte sunulur.";

$pdo = veritabani_baglan();

$q = trim((string) ($_GET['q'] ?? ''));
$kaynakId = (int) ($_GET['kaynak'] ?? 0); // 0 = ana sayfa (tek kitap vitrini)
$kitapSira = isset($_GET['kitap']) ? (int) $_GET['kitap'] : 0;
$KAYNAK_VARSAYILAN = 313; // Sahîh-i Buhârî

function qs(array $degisiklik): string
{
    $mevcut = $_GET;
    foreach ($degisiklik as $k => $v) {
        if ($v === null) { unset($mevcut[$k]); } else { $mevcut[$k] = $v; }
    }
    return '?' . http_build_query($mevcut);
}

$modSearch = ($q !== '');
$modKitapIcerik = (!$modSearch && $kaynakId > 0 && $kitapSira > 0);
$modKitaplar = (!$modSearch && !$modKitapIcerik && $kaynakId > 0);
$modAnaSayfa = (!$modSearch && !$modKitapIcerik && !$modKitaplar);

$kaynak = null;
if ($kaynakId > 0) {
    $kstmt = $pdo->prepare('SELECT * FROM hadis_kaynaklari WHERE id = ?');
    $kstmt->execute([$kaynakId]);
    $kaynak = $kstmt->fetch();
}
$kaynakAdi = $kaynak['isim'] ?? 'Sahîh-i Buhârî';

$KAYNAK_ACIKLAMA = [
    313 => "İmam Buhârî'nin hadis mecmuası",
    314 => "İmam Müslim'in hadis mecmuası",
    315 => "İmam Ebû Dâvûd'un hadis mecmuası",
    316 => "İmam Tirmizî'nin hadis mecmuası",
    317 => "İmam Nesâî'nin hadis mecmuası",
    318 => "İmam İbn Mâce'nin hadis mecmuası",
];

$KAYNAK_KAPAK = [
    313 => 'buhari.jpg',
    314 => 'muslim.jpg',
    315 => 'ebudavud.jpg',
    316 => 'tirmizi.jpg',
    317 => 'nesai.jpg',
    318 => 'ibnmace.jpg',
];
$KAYNAK_HICRI = [
    313 => '194–256',
    314 => '206–261',
    315 => '202–275',
    316 => '209–279',
    317 => '215–303',
    318 => '209–273',
    319 => '93–179',
];

$tumKaynaklar = [];

$hadisler = [];
$kitaplar = [];
$kitapAdiAktif = '';
$toplamHadis = 0;

$gercekToplamArama = 0;
if ($modSearch) {
    // Tum kaynaklarda arar; yaygin bir kelimede (ör. "namaz") tek bir buyuk
    // kaynagin (Buhari gibi) kucuk kaynaklari limitin disina itmemesi icin
    // her kaynaktan en fazla $PER_KAYNAK sonuc aliniyor.
    // Akilli arama: SADECE hadis metni (TR/AR) ve hadis numarasinda arar,
    // ravi/isnad alanini KASITLI OLARAK aramaz (aksi halde "mehdi" gibi bir
    // konu kelimesi "Abdurrahman b. Mehdi" gibi ravi isimleriyle eslesip
    // alakasiz sonuclari doldurur).
    $PER_KAYNAK = 30;
    $like = '%' . $q . '%';
    $kaynakIdleriArama = $pdo->query('SELECT id FROM hadis_kaynaklari ORDER BY id ASC')->fetchAll(PDO::FETCH_COLUMN);
    $aramaStmt = $pdo->prepare(
        "SELECT h.*, hk.isim AS kaynak_adi
         FROM hadisler h
         JOIN hadis_kaynaklari hk ON hk.id = h.kaynak_id
         WHERE h.kaynak_id = ?
           AND (h.turkce_metin LIKE ? OR h.arapca_metin LIKE ? OR h.hadis_no LIKE ?)
         ORDER BY h.id ASC LIMIT $PER_KAYNAK"
    );
    $hadisler = [];
    foreach ($kaynakIdleriArama as $kid) {
        $aramaStmt->execute([$kid, $like, $like, $like]);
        foreach ($aramaStmt->fetchAll() as $satir) { $hadisler[] = $satir; }
    }

    $gercekToplamStmt = $pdo->prepare(
        'SELECT COUNT(*) FROM hadisler h
         WHERE (h.turkce_metin LIKE ? OR h.arapca_metin LIKE ? OR h.hadis_no LIKE ?)'
    );
    $gercekToplamStmt->execute([$like, $like, $like]);
    $gercekToplamArama = (int) $gercekToplamStmt->fetchColumn();

    // Akilli arama: sorgu bilinen bir KONU etiketiyle eslesiyorsa, o konudaki
    // hadisleri ayri/oncelikli bir blok olarak goster.
    $konuEslesmeAdi = null;
    $konuEslesmeHadisleri = [];
    $konuEslesmeGercekToplam = 0;
    $kanonikKonuArama = hadis_konu_sorgudan_eslestir($q, $pdo);
    if ($kanonikKonuArama !== null) {
        [$konuEslesmeHadisleri, $konuEslesmeGercekToplam] = hadis_konu_hadislerini_al($pdo, $kanonikKonuArama);
        $konuEslesmeAdi = $kanonikKonuArama;
        $konuIdSeti = array_flip(array_map(fn($h) => (int) $h['id'], $konuEslesmeHadisleri));
        $hadisler = array_values(array_filter($hadisler, function ($h) use ($konuIdSeti) {
            return !isset($konuIdSeti[(int) $h['id']]);
        }));
    }
} elseif ($modKitapIcerik) {
    $stmt = $pdo->prepare('SELECT * FROM hadisler WHERE kaynak_id = ? AND kitap_sira = ? ORDER BY (hadis_no+0) ASC');
    $stmt->execute([$kaynakId, $kitapSira]);
    $hadisler = $stmt->fetchAll();
    if ($hadisler) { $kitapAdiAktif = $hadisler[0]['kitap_adi']; }
    // Artik sayfalama yok: boluma girince TUM hadisler tek seferde gosterilir
    // (Kur'an/Tefsir sure sayfasiyla ayni mantik) — "hadise git" ile ilgili
    // hadise kaydirma yapilir, sayfa cevirme yok.
    $hadisSayfaBoyutu = max(1, count($hadisler));
    $ilkSayfaHadis = $hadisler ? hadis_sayfa_html($pdo, $kaynakId, $kitapSira, 1, $hadisSayfaBoyutu) : null;

    // Bu kaynaktaki tum "kitap" (bolum) sira numaralari + adlari — bolum
    // sonundaki "Onceki Bolum / Sonraki Bolum" linkleri icin.
    $kitapSiraListesiStmt = $pdo->prepare(
        'SELECT DISTINCT kitap_sira, kitap_adi FROM hadisler WHERE kaynak_id = ? AND kitap_sira IS NOT NULL ORDER BY kitap_sira ASC'
    );
    $kitapSiraListesiStmt->execute([$kaynakId]);
    $kitapBolumleri = $kitapSiraListesiStmt->fetchAll();
    $kitapSiraListesi = array_map(static fn($k) => (int) $k['kitap_sira'], $kitapBolumleri);
    $kitapAdiHaritasi = [];
    foreach ($kitapBolumleri as $kb) { $kitapAdiHaritasi[(int) $kb['kitap_sira']] = $kb['kitap_adi']; }
    $kitapIdx = array_search($kitapSira, $kitapSiraListesi, true);
    $oncekiKitapSira = ($kitapIdx !== false && $kitapIdx > 0) ? $kitapSiraListesi[$kitapIdx - 1] : null;
    $sonrakiKitapSira = ($kitapIdx !== false && $kitapIdx < count($kitapSiraListesi) - 1) ? $kitapSiraListesi[$kitapIdx + 1] : null;
} elseif ($modKitaplar) {
    $stmt = $pdo->prepare(
        'SELECT kitap_adi, kitap_sira, COUNT(*) AS adet, MIN(hadis_no+0) AS ilk_no, MAX(hadis_no+0) AS son_no
         FROM hadisler WHERE kaynak_id = ? AND kitap_sira IS NOT NULL
         GROUP BY kitap_sira, kitap_adi ORDER BY kitap_sira ASC'
    );
    $stmt->execute([$kaynakId]);
    $kitaplar = $stmt->fetchAll();

    $toplamStmt = $pdo->prepare('SELECT COUNT(*) FROM hadisler WHERE kaynak_id = ?');
    $toplamStmt->execute([$kaynakId]);
    $toplamHadis = (int) $toplamStmt->fetchColumn();
} elseif ($modAnaSayfa) {
    $tumKaynaklar = $pdo->query('SELECT id, isim FROM hadis_kaynaklari ORDER BY id ASC')->fetchAll();
    $sayilarStmt = $pdo->query('SELECT kaynak_id, COUNT(*) AS adet FROM hadisler GROUP BY kaynak_id');
    $kaynakSayilari = [];
    foreach ($sayilarStmt->fetchAll() as $satir) {
        $kaynakSayilari[(int) $satir['kaynak_id']] = (int) $satir['adet'];
    }
}

require __DIR__ . '/../../dahil/sayfa_basi.php';
?>
<style>
@import url('https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&family=Lora:ital,wght@0,400;0,500;0,600;1,400&display=swap');

.hadis-kitaplik {
  --hk-bg: #faf6ee; --hk-panel: #fffdf8; --hk-ink: #2c2620; --hk-ink-soft: #6b6056;
  --hk-gold: #9c7a32; --hk-gold-soft: #c9a86a; --hk-line: #e8dfc9; --hk-accent: #7a4a3a;
  max-width: 1200px; margin: 0 auto; padding: 24px 22px 60px;
  background: var(--hk-bg); color: var(--hk-ink); border-radius: 10px;
  font-family: 'Lora', Georgia, serif;
}
.hadis-kitaplik * { box-sizing: border-box; }

.hadis-ust-sus { text-align:center; color: var(--hk-gold-soft); font-size:1.3rem; letter-spacing:.3em; margin-bottom:4px; }
.hadis-kitaplik h2.baslik-manastir {
  text-align:center; font-family:'Cormorant Garamond','Lora',serif; font-weight:600;
  font-size:2.3rem; color: var(--hk-accent); margin:0 0 4px;
}
.hadis-kitaplik .alt-aciklama {
  text-align:center; color: var(--hk-ink-soft); font-style:italic;
  margin-bottom:30px; font-size:1.02rem;
}

.hadis-kirinti {
  display:flex; align-items:center; gap:8px; font-size:.84rem;
  color: var(--hk-ink-soft); margin-bottom:22px; letter-spacing:.02em;
}
.hadis-kirinti a { color: var(--hk-gold); text-decoration:none; }
.hadis-kirinti a:hover { text-decoration:underline; }
.hadis-kirinti .ayir { opacity:.5; }

.hadis-arama-kutusu { margin: 0 0 34px; }
.hadis-arama-kutusu form { display:flex; gap:10px; max-width:560px; margin:0 auto; }
.hadis-arama-kutusu input {
  flex:1; padding:12px 16px; border-radius:30px; border:1px solid var(--hk-line);
  background: var(--hk-panel); color: var(--hk-ink); font-family:'Lora',serif; font-size:.96rem;
}
.hadis-arama-kutusu button {
  padding:12px 22px; border-radius:30px; border:1px solid var(--hk-gold);
  background: transparent; color: var(--hk-gold); font-family:'Lora',serif; cursor:pointer;
}
.hadis-arama-kutusu button:hover { background: #f6ecd9; }

/* --- ana sayfa: kaynak vitrini --- */
.kitap-vitrin-alan { display:flex; justify-content:center; padding: 10px 0 20px; }
.kitap-vitrin-izgara {
  display:grid; grid-template-columns:repeat(3,1fr); gap:20px; padding:10px 0 20px;
}
@media (max-width: 860px) { .kitap-vitrin-izgara { grid-template-columns:repeat(2,1fr); } }
@media (max-width: 560px) { .kitap-vitrin-izgara { grid-template-columns:1fr; } }
.kitap-vitrin-izgara .kitap-vitrin { max-width:none; padding:34px 24px 26px; }
.kitap-vitrin-izgara .vitrin-ad { font-size:1.5rem; }
.kitap-vitrin-izgara .kitap-ikon { margin-bottom:14px; width:76px; height:62px; }

.hadis-pil-cubugu {
  display:flex; flex-wrap:wrap; justify-content:center; gap:9px; margin:0 0 26px;
}
.hp-pil {
  display:inline-block; text-decoration:none; font-family:'Lora',serif; font-size:.82rem;
  color: var(--hk-ink-soft); background: var(--hk-panel); border:1px solid var(--hk-line);
  border-radius:20px; padding:7px 16px; transition: all .15s ease;
}
.hp-pil:hover { border-color: var(--hk-gold-soft); color: var(--hk-accent); }
.hp-pil.hp-aktif { background: #145c3f; border-color: #145c3f; color:#fbf3e3; }

.kitap-kapak-cerceve {
  position:relative; width:126px; margin:0 auto 14px;
}
.kitap-kapak-foto {
  display:block; width:100%; height:auto;
  -webkit-mask-image: radial-gradient(ellipse 68% 72% at 50% 46%, black 58%, transparent 93%);
          mask-image: radial-gradient(ellipse 68% 72% at 50% 46%, black 58%, transparent 93%);
  filter: drop-shadow(0 8px 10px rgba(60,40,15,.32));
}
.kkc-kose { display:none; }

.vitrin-istatistik {
  display:flex; justify-content:center; gap:14px; flex-wrap:wrap;
  font-size:.78rem; color: var(--hk-gold); margin-bottom:16px;
}

.kitap-vitrin {
  position:relative; display:block; text-decoration:none; color: var(--hk-ink);
  background: linear-gradient(180deg, rgba(156,122,50,.09), transparent 55%), var(--hk-panel);
  border: 1px solid var(--hk-line); border-radius: 14px;
  padding: 44px 56px 36px; text-align:center; max-width:380px;
  box-shadow: 0 4px 18px rgba(60,45,20,.08);
  transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
}
.kitap-vitrin:hover {
  transform: translateY(-5px);
  box-shadow: 0 16px 38px rgba(60,45,20,.14);
  border-color: var(--hk-gold);
}
.kitap-vitrin .buhari-ikon { margin-bottom:18px; }
.kitap-vitrin .vitrin-ad {
  font-family:'Cormorant Garamond','Lora',serif; font-weight:600; font-size:2rem;
  color: var(--hk-accent); margin-bottom:6px;
}
.kitap-vitrin .vitrin-aciklama { font-size:.92rem; color: var(--hk-ink-soft); font-style:italic; margin-bottom:16px; }
.kitap-vitrin .vitrin-rozet {
  display:inline-block; font-size:.8rem; font-weight:600; color:#f3ead2;
  background: linear-gradient(180deg, #145c3f, #0c3a2b);
  border:1px solid #0c3a2b; border-radius:20px; padding:7px 18px;
  box-shadow: 0 2px 8px rgba(12,58,43,.3);
}

/* --- bölüm (kitap) ağacı: eRisale tarzı kaydırılabilir liste --- */
.kitap-agac { background: var(--hk-panel); border:1px solid var(--hk-line); border-radius:8px; overflow:hidden; }
.kitap-agac-satir {
  display:flex; align-items:center; gap:14px; text-decoration:none; color: var(--hk-ink);
  padding:15px 22px; border-bottom:1px solid var(--hk-line);
}
.kitap-agac-satir:last-child { border-bottom:none; }
.kitap-agac-satir:hover { background: #f6f1e4; }
.kitap-agac-satir .ka-ok { color: var(--hk-gold-soft); font-size:.85rem; flex-shrink:0; }
.kitap-agac-satir .ka-sira {
  flex-shrink:0; min-width:26px; text-align:center; font-size:.76rem; color: var(--hk-gold-soft);
  font-family:'Lora',serif;
}
.kitap-agac-satir .ka-ad { flex:1; font-size:1rem; }
.kitap-agac-satir .ka-araligi {
  flex-shrink:0; font-size:.76rem; color: var(--hk-gold);
  border:1px solid var(--hk-gold-soft); border-radius:20px; padding:3px 11px; white-space:nowrap;
}
.kitaplar-ust-bilgi { text-align:center; color: var(--hk-ink-soft); font-size:.86rem; font-style:italic; margin-bottom:18px; }

/* --- kitap içi / arama sonucu: hadis satırları --- */
.hadis-sayfasi-liste { background: var(--hk-panel); border:1px solid var(--hk-line); border-radius:8px; overflow:hidden; }
.hadis-satiri {
  display:block; text-decoration:none; color: var(--hk-ink);
  padding: 18px 24px; border-bottom:1px solid var(--hk-line);
}
.hadis-satiri:last-child { border-bottom:none; }
.hadis-satiri:hover { background: #f6f1e4; }
.hadis-satiri .no-rozet {
  display:inline-block; min-width:30px; text-align:center; font-size:.74rem;
  color: var(--hk-gold); border:1px solid var(--hk-gold-soft); border-radius:20px;
  padding:1px 9px; margin-right:10px; font-family:'Lora',serif;
}
.hadis-satiri .kaynak-rozet {
  display:inline-block; font-size:.72rem; font-weight:600; color:#fbf3e3;
  background: #145c3f; border-radius:20px; padding:2px 11px; margin-right:10px;
  font-family:'Lora',serif; vertical-align:1px;
}
.hadis-satiri .metin-onizleme { color: var(--hk-ink); font-size:.98rem; line-height:1.6; }
.hadis-satiri .ravi-onizleme { display:block; margin-top:5px; font-size:.78rem; color: var(--hk-ink-soft); font-style:italic; }

.bos-durum-kitap { text-align:center; padding:50px 20px; color: var(--hk-ink-soft); font-style:italic; }

.hadis-arac-satiri {
  display:flex; align-items:center; justify-content:center; gap:18px; flex-wrap:wrap;
  margin-bottom:10px;
}
.hadis-arac-satiri .kitap-arac-cubugu { margin-bottom:0; }
</style>

<div class="kapsayici" style="padding-top:28px;">
<div class="hadis-kitaplik">

  <?php if ($modSearch): ?>
    <div class="hadis-kirinti">
      <a href="<?= url('sayfalar/hadis/index.php') ?>">Hadis-i Şerifler</a>
      <span class="ayir">›</span>
      <span>Arama sonuçları</span>
    </div>
  <?php elseif ($modKitapIcerik): ?>
    <div class="hadis-kirinti">
      <a href="<?= url('sayfalar/hadis/index.php') ?>">Hadis-i Şerifler</a>
      <span class="ayir">›</span>
      <a href="<?= url('sayfalar/hadis/index.php?kaynak=' . $kaynakId) ?>"><?= guvenli($kaynakAdi) ?></a>
      <span class="ayir">›</span>
      <span><?= guvenli($kitapAdiAktif) ?></span>
    </div>
  <?php elseif ($modKitaplar): ?>
    <div class="hadis-kirinti">
      <a href="<?= url('sayfalar/hadis/index.php') ?>">Hadis-i Şerifler</a>
      <span class="ayir">›</span>
      <span><?= guvenli($kaynakAdi) ?></span>
    </div>
  <?php else: ?>
    <div class="hadis-ust-sus">۞</div>
    <h1 class="baslik-manastir">Hadis-i Şerifler</h1>
    <div class="alt-aciklama">Kütüb-i Sitte kaynaklı hadisler, kitap kitap ve ravi zinciriyle birlikte</div>
  <?php endif; ?>

  <div class="hadis-arama-kutusu">
    <form method="get" data-canli-arama-form-hadis data-api="<?= url('sayfalar/hadis/arama_api.php') ?>">
      <input type="text" name="q" value="<?= guvenli($q) ?>" placeholder="Hadis metninde, kaynağında veya numarasında ara" autocomplete="off">
      <button type="submit">Ara</button>
    </form>
    <?php if ($modAnaSayfa): ?>
      <div style="text-align:center;margin-top:10px;">
        <a href="<?= url('sayfalar/hadis/konular.php') ?>" style="font-size:.84rem;color:var(--hk-gold);text-decoration:none;">Konu başlıklarına göre gözat &rarr;</a>
      </div>
    <?php endif; ?>
  </div>

  <div data-hadis-canli-sonuc style="<?= $modSearch ? '' : 'display:none;' ?>">
    <?php if ($modSearch): ?>
      <?php if (!$hadisler && !$konuEslesmeHadisleri): ?>
        <div class="bos-durum-kitap">"<?= guvenli($q) ?>" ile eşleşen hadis bulunamadı.</div>
      <?php else: ?>
        <?php if ($konuEslesmeAdi !== null && $konuEslesmeHadisleri): ?>
          <div class="hadis-arama-ozet" style="text-align:center;font-size:.86rem;color:var(--hk-ink-soft);margin-bottom:10px;">
            Konu: <b><?= guvenli($konuEslesmeAdi) ?></b> — <b><?= $konuEslesmeGercekToplam ?></b> hadis<?= $konuEslesmeGercekToplam > count($konuEslesmeHadisleri) ? ' (ilk ' . count($konuEslesmeHadisleri) . ' tanesi gösteriliyor)' : '' ?>.
            <?php if (mb_stripos($konuEslesmeAdi, 'Mehdî', 0, 'UTF-8') !== false || mb_stripos($konuEslesmeAdi, 'Kıyamet', 0, 'UTF-8') !== false): ?>
              <br><a href="<?= url('sayfalar/mehdiyet/index.php') ?>" style="color:var(--hk-gold);">Mehdiyet Özel Bölümü'nde sıhhat durumuna göre ayrıştırılmış rivayetlere bakın &rarr;</a>
            <?php endif; ?>
          </div>
          <div class="hadis-sayfasi-liste" style="margin-bottom:22px;">
            <?php foreach ($konuEslesmeHadisleri as $h): ?>
              <a class="hadis-satiri" href="<?= url('sayfalar/hadis/detay.php?id=' . $h['id']) ?>">
                <span class="no-rozet"><?= guvenli($h['hadis_no']) ?></span>
                <?php if (!empty($h['kaynak_adi'])): ?><span class="kaynak-rozet"><?= guvenli($h['kaynak_adi']) ?></span><?php endif; ?>
                <span class="metin-onizleme"><?= guvenli(mb_substr($h['turkce_metin'], 0, 150)) ?><?= mb_strlen($h['turkce_metin']) > 150 ? '…' : '' ?></span>
                <?php if ($h['ravi']): ?><span class="ravi-onizleme">Ravi: <?= guvenli($h['ravi']) ?></span><?php endif; ?>
              </a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <?php if ($hadisler): ?>
          <div class="hadis-arama-ozet" style="text-align:center;font-size:.86rem;color:var(--hk-ink-soft);margin-bottom:14px;">
            <?= $konuEslesmeAdi !== null ? 'Ayrıca m' : 'M' ?>etinde &ldquo;<b><?= guvenli($q) ?></b>&rdquo; geçen <b><?= $gercekToplamArama ?></b> sonuç<?= $gercekToplamArama > count($hadisler) ? ' (ilk ' . count($hadisler) . ' tanesi gösteriliyor)' : '' ?>.
          </div>
          <div class="hadis-sayfasi-liste">
            <?php foreach ($hadisler as $h): ?>
              <a class="hadis-satiri" href="<?= url('sayfalar/hadis/detay.php?id=' . $h['id']) ?>">
                <span class="no-rozet"><?= guvenli($h['hadis_no']) ?></span>
                <?php if (!empty($h['kaynak_adi'])): ?><span class="kaynak-rozet"><?= guvenli($h['kaynak_adi']) ?></span><?php endif; ?>
                <span class="metin-onizleme"><?= guvenli(mb_substr($h['turkce_metin'], 0, 150)) ?><?= mb_strlen($h['turkce_metin']) > 150 ? '…' : '' ?></span>
                <?php if ($h['ravi']): ?><span class="ravi-onizleme">Ravi: <?= guvenli($h['ravi']) ?></span><?php endif; ?>
              </a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    <?php endif; ?>
  </div>

  <div data-hadis-orijinal-icerik style="<?= $modSearch ? 'display:none;' : '' ?>">
  <?php if ($modKitapIcerik): ?>

    <?php if (!$hadisler): ?>
      <div class="bos-durum-kitap">Bu bölümde henüz hadis eklenmedi.</div>
    <?php else: ?>
      <div class="hadis-arac-satiri">
        <?php if (count($hadisler) > 1): ?>
          <label style="font-size:.84rem;color:var(--hk-ink-soft);white-space:nowrap;">Hadise git:
            <select data-hadis-git style="padding:6px 10px;border-radius:8px;border:1px solid var(--hk-line);background:var(--hk-panel);color:var(--hk-ink);font-family:'Lora',serif;">
              <option value="">— seçin —</option>
              <?php foreach ($hadisler as $__h): ?>
                <option value="<?= (int) $__h['id'] ?>">Hadis No <?= guvenli((string) $__h['hadis_no']) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
        <?php endif; ?>
        <div data-kitap-arac-hedef></div>
      </div>

      <div class="kitap-okuyucu"
           data-api="<?= url('sayfalar/hadis/sayfa_api.php?kaynak=' . $kaynakId . '&kitap=' . $kitapSira) ?>"
           data-sayfa="1"
           data-toplam-sayfa="<?= $ilkSayfaHadis['toplam_sayfa'] ?>">
        <div data-kitap-icerik><?= $ilkSayfaHadis['html'] ?></div>
      </div>

      <script>
        (function () {
          var sel = document.querySelector('[data-hadis-git]');
          if (!sel) { return; }
          sel.addEventListener('change', function () {
            var id = parseInt(this.value, 10);
            var hedef = id ? document.getElementById('hadis-' + id) : null;
            if (hedef) {
              hedef.scrollIntoView({ behavior: 'smooth', block: 'center' });
              hedef.classList.add('ayet-git-vurgu');
              setTimeout(function () { hedef.classList.remove('ayet-git-vurgu'); }, 1600);
              try { history.replaceState(null, '', '#hadis-' + id); } catch (e) {}
            }
            this.value = '';
          });
        })();
      </script>

      <div style="display:flex;justify-content:space-between;margin:26px 0;gap:10px;flex-wrap:wrap;">
        <div>
          <?php if ($oncekiKitapSira !== null): ?>
            <a class="geri-linki" href="<?= qs(['kitap' => $oncekiKitapSira]) ?>">&larr; <?= guvenli($kitapAdiHaritasi[$oncekiKitapSira] ?? 'Önceki Bölüm') ?></a>
          <?php endif; ?>
        </div>
        <div>
          <?php if ($sonrakiKitapSira !== null): ?>
            <a class="geri-linki" href="<?= qs(['kitap' => $sonrakiKitapSira]) ?>"><?= guvenli($kitapAdiHaritasi[$sonrakiKitapSira] ?? 'Sonraki Bölüm') ?> &rarr;</a>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>

  <?php elseif ($modKitaplar): ?>

    <div class="kitaplar-ust-bilgi">Şimdiye kadar <?= $toplamHadis ?> hadis yüklendi — bölümler yüklendikçe burada belirecek.</div>

    <?php if (!$kitaplar): ?>
      <div class="bos-durum-kitap">Henüz hadis eklenmedi.</div>
    <?php else: ?>
      <div class="kitap-agac">
        <?php foreach ($kitaplar as $k): ?>
          <a class="kitap-agac-satir" href="<?= qs(['kitap' => $k['kitap_sira']]) ?>">
            <span class="ka-ok">▸</span>
            <span class="ka-sira"><?= (int) $k['kitap_sira'] ?></span>
            <span class="ka-ad"><?= guvenli($k['kitap_adi']) ?></span>
            <span class="ka-araligi"><?= (int) $k['ilk_no'] ?>–<?= (int) $k['son_no'] ?> (<?= (int) $k['adet'] ?>)</span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

  <?php elseif ($modAnaSayfa): ?>

    <div class="hadis-pil-cubugu">
      <span class="hp-pil hp-aktif">Tümü</span>
      <?php foreach ($tumKaynaklar as $kk): ?>
        <a class="hp-pil" href="<?= qs(['kaynak' => $kk['id']]) ?>"><?= guvenli($kk['isim']) ?></a>
      <?php endforeach; ?>
    </div>

    <div class="kitap-vitrin-izgara">
      <?php foreach ($tumKaynaklar as $kk):
            $aciklama = $KAYNAK_ACIKLAMA[$kk['id']] ?? (guvenli($kk['isim']) . ' hadis mecmuası');
            $kapak = $KAYNAK_KAPAK[$kk['id']] ?? null;
            $hicri = $KAYNAK_HICRI[$kk['id']] ?? null;
            $adet = $kaynakSayilari[$kk['id']] ?? 0;
      ?>
        <a class="kitap-vitrin" href="<?= qs(['kaynak' => $kk['id']]) ?>">
          <?php if ($kapak): ?>
            <div class="kitap-kapak-cerceve">
              <span class="kkc-kose kkc-sol-ust"></span><span class="kkc-kose kkc-sag-ust"></span>
              <span class="kkc-kose kkc-sol-alt"></span><span class="kkc-kose kkc-sag-alt"></span>
              <img class="kitap-kapak-foto" src="<?= url('kaynaklar/gorsel/hadis-kapak/' . $kapak) ?>" alt="<?= guvenli($kk['isim']) ?> kapağı" loading="lazy">
            </div>
          <?php else: ?>
            <svg class="kitap-ikon" width="104" height="84" viewBox="0 0 120 100" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M60 20 C 47 10, 22 9, 11 15 L11 76 C22 70, 47 71, 60 81 C73 71, 98 70, 109 76 L109 15 C98 9, 73 10, 60 20 Z"
                    fill="#fffdf8" stroke="#9c7a32" stroke-width="2.4" stroke-linejoin="round"/>
              <path d="M60 20 L60 81" stroke="#9c7a32" stroke-width="2.2"/>
              <path d="M19 24 C 28 20, 42 20, 53 26 M19 33 C 28 29, 42 29, 53 35 M19 42 C 28 38, 42 38, 53 44 M19 51 C 28 47, 40 47, 50 52"
                    stroke="#c9a86a" stroke-width="1.6" fill="none" stroke-linecap="round"/>
              <path d="M101 24 C 92 20, 78 20, 67 26 M101 33 C 92 29, 78 29, 67 35 M101 42 C 92 38, 78 38, 67 44 M101 51 C 92 47, 80 47, 70 52"
                    stroke="#c9a86a" stroke-width="1.6" fill="none" stroke-linecap="round"/>
              <path d="M60 4 L63.5 12.5 L72 13.5 L65.5 19.5 L67.5 28 L60 23.5 L52.5 28 L54.5 19.5 L48 13.5 L56.5 12.5 Z"
                    fill="#9c7a32"/>
            </svg>
          <?php endif; ?>
          <div class="vitrin-ad"><?= guvenli($kk['isim']) ?></div>
          <div class="vitrin-aciklama"><?= $aciklama ?></div>
          <div class="vitrin-istatistik">
            <span>&#128214; <?= number_format($adet, 0, ',', '.') ?> hadis</span>
            <?php if ($hicri): ?><span>&#128205; h. <?= $hicri ?></span><?php endif; ?>
          </div>
          <div class="vitrin-rozet">Kitabı İncele &rarr;</div>
        </a>
      <?php endforeach; ?>
    </div>

  <?php endif; ?>

</div>
</div>

<?php require __DIR__ . '/../../dahil/sayfa_sonu.php'; ?>
