<?php
require_once __DIR__ . '/../../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../../ayarlar/site_ayarlari.php';

$aktif_sayfa = 'hadis';
$pdo = veritabani_baglan();

$konu = trim((string) ($_GET['konu'] ?? ''));

if ($konu === '') {
    $sayfa_basligi = 'Konu Başlıklarına Göre Hadisler';
    $sayfa_aciklama = 'Kütüb-i Sitte hadisleri konu başlıklarına göre gözden geçirin.';
} else {
    $sayfa_basligi = $konu . ' — Hadisler';
    $sayfa_aciklama = '"' . $konu . '" konulu hadis-i şerifler.';
}

require __DIR__ . '/../../dahil/sayfa_basi.php';

// Temasi dolu TUM hadisleri cekip PHP tarafinda konu basina grupluyoruz -
// "temalar" serbest metin, virgulle ayrilmis bir liste (orn. "Namaz, Nikah ve Aile").
// Ayri bir konu/etiket tablosu yok, bu yuzden normallesmis/sayilabilir bir
// indeks olusturmanin tek guvenilir yolu PHP tarafinda explode+trim.
$satirlar = $pdo->query(
    "SELECT h.id, h.hadis_no, h.turkce_metin, h.ravi, h.temalar, hk.isim AS kaynak_adi
     FROM hadisler h
     JOIN hadis_kaynaklari hk ON hk.id = h.kaynak_id
     WHERE h.temalar IS NOT NULL AND h.temalar <> ''"
)->fetchAll();

$konuSayilari = [];   // 'Kanonik Ad' => adet
$konuHadisleri = [];  // secili konu icin eslesen hadis satirlari

foreach ($satirlar as $satir) {
    $parcalar = array_map('trim', explode(',', (string) $satir['temalar']));
    foreach ($parcalar as $p) {
        if ($p === '') {
            continue;
        }
        $anahtar = mb_strtolower($p, 'UTF-8');
        if (!isset($konuSayilari[$anahtar])) {
            $konuSayilari[$anahtar] = ['ad' => $p, 'adet' => 0];
        }
        $konuSayilari[$anahtar]['adet']++;

        if ($konu !== '' && $anahtar === mb_strtolower($konu, 'UTF-8')) {
            $konuHadisleri[] = $satir;
        }
    }
}

uasort($konuSayilari, function ($a, $b) {
    return strnatcasecmp($a['ad'], $b['ad']);
});

// Secili konu icin, listedeki kanonik yazimi kullan (URL'den gelen yazim
// farklı olabilir, orn. kucuk harf).
$konuKanonik = $konu;
if ($konu !== '') {
    $anahtarAranan = mb_strtolower($konu, 'UTF-8');
    if (isset($konuSayilari[$anahtarAranan])) {
        $konuKanonik = $konuSayilari[$anahtarAranan]['ad'];
    }
}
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

.hadis-pil-cubugu { display:flex; flex-wrap:wrap; justify-content:center; gap:9px; margin:0 0 26px; }
.hp-pil {
  display:inline-flex; align-items:center; gap:7px; text-decoration:none; font-family:'Lora',serif; font-size:.86rem;
  color: var(--hk-ink-soft); background: var(--hk-panel); border:1px solid var(--hk-line);
  border-radius:20px; padding:8px 18px; transition: all .15s ease;
}
.hp-pil:hover { border-color: var(--hk-gold-soft); color: var(--hk-accent); }
.hp-pil .hp-adet {
  display:inline-block; font-size:.72rem; color:#fbf3e3; background:#145c3f;
  border-radius:20px; padding:1px 9px;
}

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
</style>

<div class="kapsayici" style="padding-top:28px;">
<div class="hadis-kitaplik">

  <?php if ($konu === ''): ?>
    <div class="hadis-kirinti">
      <a href="<?= url('sayfalar/hadis/index.php') ?>">Hadis-i Şerifler</a>
      <span class="ayir">›</span>
      <span>Konu Başlıklarına Göre</span>
    </div>
    <div class="hadis-ust-sus">۞</div>
    <h1 class="baslik-manastir">Konu Başlıklarına Göre Hadisler</h1>
    <div class="alt-aciklama">Bir konu seçin, o konuyla ilgili tüm hadis-i şerifleri (tüm kaynaklardan) birlikte görün</div>

    <?php if (!$konuSayilari): ?>
      <div class="bos-durum-kitap">Henüz konu etiketiyle işaretlenmiş hadis bulunmuyor.</div>
    <?php else: ?>
      <div class="hadis-pil-cubugu">
        <?php foreach ($konuSayilari as $k): ?>
          <a class="hp-pil" href="<?= url('sayfalar/hadis/konular.php?konu=' . urlencode($k['ad'])) ?>">
            <span><?= guvenli($k['ad']) ?></span>
            <span class="hp-adet"><?= (int) $k['adet'] ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

  <?php else: ?>
    <div class="hadis-kirinti">
      <a href="<?= url('sayfalar/hadis/index.php') ?>">Hadis-i Şerifler</a>
      <span class="ayir">›</span>
      <a href="<?= url('sayfalar/hadis/konular.php') ?>">Konu Başlıklarına Göre</a>
      <span class="ayir">›</span>
      <span><?= guvenli($konuKanonik) ?></span>
    </div>
    <div class="hadis-ust-sus">۞</div>
    <h2 class="baslik-manastir"><?= guvenli($konuKanonik) ?></h2>
    <div class="alt-aciklama"><?= count($konuHadisleri) ?> hadis-i şerif bulundu</div>

    <?php if (!$konuHadisleri): ?>
      <div class="bos-durum-kitap">Bu konuyla eşleşen hadis bulunamadı.</div>
    <?php else: ?>
      <div class="hadis-sayfasi-liste">
        <?php foreach ($konuHadisleri as $h): ?>
          <a class="hadis-satiri" href="<?= url('sayfalar/hadis/detay.php?id=' . $h['id']) ?>">
            <span class="no-rozet"><?= guvenli($h['hadis_no']) ?></span>
            <span class="kaynak-rozet"><?= guvenli($h['kaynak_adi']) ?></span>
            <span class="metin-onizleme"><?= guvenli(mb_substr($h['turkce_metin'], 0, 150)) ?><?= mb_strlen($h['turkce_metin']) > 150 ? '…' : '' ?></span>
            <?php if ($h['ravi']): ?><span class="ravi-onizleme">Ravi: <?= guvenli($h['ravi']) ?></span><?php endif; ?>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>

</div>
</div>

<?php require __DIR__ . '/../../dahil/sayfa_sonu.php'; ?>
