<?php
require_once __DIR__ . '/../../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../../dahil/bilesenler/alim_portre.php';
require_once __DIR__ . '/../../dahil/bilesenler/ilim_silsilesi.php';
require_once __DIR__ . '/../../dahil/yetki_kontrol.php';

$aktif_sayfa = 'alimler';
$pdo = veritabani_baglan();

$slug = trim((string) ($_GET['slug'] ?? ''));

$stmt = $pdo->prepare('SELECT * FROM ansiklopedi_alimler WHERE slug = ?');
$stmt->execute([$slug]);
$alim = $stmt->fetch();

if (!$alim) {
    http_response_code(404);
    $sayfa_basligi = 'Âlim Bulunamadı';
    require __DIR__ . '/../../dahil/sayfa_basi.php';
    echo '<div class="kapsayici"><div class="bos-durum">Aradığınız âlim bulunamadı. '
       . '<a href="' . url('sayfalar/alimler/index.php') . '">Âlimler listesine dönün.</a></div></div>';
    require __DIR__ . '/../../dahil/sayfa_sonu.php';
    exit;
}

$alanStmt = $pdo->prepare(
    'SELECT al.ad, al.renk FROM ansiklopedi_alim_alanlari aa
     JOIN ansiklopedi_alanlar al ON al.id = aa.alan_id
     WHERE aa.alim_id = ? ORDER BY al.ad ASC'
);
$alanStmt->execute([$alim['id']]);
$alanlar = $alanStmt->fetchAll();

$eserStmt = $pdo->prepare('SELECT * FROM ansiklopedi_eserler WHERE alim_id = ? ORDER BY sira_no ASC, id ASC');
$eserStmt->execute([$alim['id']]);
$eserler = $eserStmt->fetchAll();

$alintiStmt = $pdo->prepare('SELECT * FROM ansiklopedi_alintilar WHERE alim_id = ? ORDER BY sira_no ASC, id ASC');
$alintiStmt->execute([$alim['id']]);
$alintilar = $alintiStmt->fetchAll();

$hocalarStmt = $pdo->prepare(
    "SELECT a.isim, a.slug FROM ansiklopedi_iliskiler i JOIN ansiklopedi_alimler a ON a.id = i.hoca_id
     WHERE i.talebe_id = ? AND i.tip = 'hoca_talebe' ORDER BY a.isim ASC"
);
$hocalarStmt->execute([$alim['id']]);
$hocalar = $hocalarStmt->fetchAll();

$talebelerStmt = $pdo->prepare(
    "SELECT a.isim, a.slug FROM ansiklopedi_iliskiler i JOIN ansiklopedi_alimler a ON a.id = i.talebe_id
     WHERE i.hoca_id = ? AND i.tip = 'hoca_talebe' ORDER BY a.isim ASC"
);
$talebelerStmt->execute([$alim['id']]);
$talebeler = $talebelerStmt->fetchAll();

$cagdaslarStmt = $pdo->prepare(
    "SELECT a.isim, a.slug FROM ansiklopedi_iliskiler i
     JOIN ansiklopedi_alimler a ON a.id = (CASE WHEN i.hoca_id = ? THEN i.talebe_id ELSE i.hoca_id END)
     WHERE (i.hoca_id = ? OR i.talebe_id = ?) AND i.tip = 'cagdas' ORDER BY a.isim ASC"
);
$cagdaslarStmt->execute([$alim['id'], $alim['id'], $alim['id']]);
$cagdaslar = $cagdaslarStmt->fetchAll();

$sayfa_basligi = $alim['isim'] . ($alim['unvan'] ? ' — ' . $alim['unvan'] : '');
$sayfa_aciklama = mb_substr($alim['ozet_cumle'] ?? '', 0, 150);

$biyografiBolumleri = [
    ['baslik' => 'Çocukluğu ve Yetişme Çevresi', 'metin' => $alim['cocuklugu'] ?? null],
    ['baslik' => 'İlim Yolculukları (Rihle)', 'metin' => $alim['ilim_yolculuklari'] ?? null],
    ['baslik' => 'Dönüm Noktaları', 'metin' => $alim['donum_noktalari'] ?? null],
    ['baslik' => 'Vefatı ve Mirası', 'metin' => $alim['vefati_ve_mirasi'] ?? null],
];
$biyografiVarMi = array_filter($biyografiBolumleri, fn($b) => !empty($b['metin']));

require __DIR__ . '/../../dahil/sayfa_basi.php';
?>

<div class="kapsayici" style="padding-top:28px;max-width:1100px;">
  <a class="geri-linki" href="<?= url('sayfalar/alimler/index.php') ?>">&larr; Âlimler listesine dön</a>

  <div class="kart" style="padding:30px;margin-top:14px;text-align:center;position:relative;">
    <?php if ($alim['muceddid_mi']): ?>
      <div class="alim-muceddid-rozeti" style="position:static;display:inline-flex;margin-bottom:10px;" title="<?= guvenli($alim['muceddid_asri'] ?? '') ?>">&#11088;</div>
      <div style="font-size:.8rem;color:var(--renk-altin);font-weight:700;margin-bottom:10px;"><?= guvenli($alim['muceddid_asri']) ?></div>
    <?php endif; ?>

    <div class="alim-portre" style="width:110px;height:110px;margin:0 auto 16px;"><?= alim_portre((int) $alim['id'], 110) ?></div>

    <h1 style="margin:0 0 4px;font-size:1.6rem;color:var(--renk-vurgu-koyu);"><?= guvenli($alim['isim']) ?></h1>
    <?php if (!empty($alim['unvan'])): ?>
      <div style="font-size:1rem;color:var(--renk-altin);font-weight:600;margin-bottom:14px;"><?= guvenli($alim['unvan']) ?></div>
    <?php endif; ?>

    <?php if (!empty($_SESSION['kullanici_id']) && (kullanici_admin_mi($pdo, (int) $_SESSION['kullanici_id']) || moderator_yetkisi_var_mi($pdo, (int) $_SESSION['kullanici_id'], 'alim_duzenleme'))): ?>
      <span style="display:inline-flex;align-items:center;gap:5px;padding:7px 13px;border-radius:999px;font-size:.78rem;font-weight:700;background:var(--renk-yuzey-alt);color:var(--renk-metin-soluk);border:1px solid var(--renk-kenar);margin-bottom:14px;" title="Âlim içeriği düzenleme formu henüz eklenmedi">
        ✏️ Düzenle <span style="font-weight:600;opacity:.75;">(yakında)</span>
      </span>
    <?php endif; ?>

    <div style="display:flex;justify-content:center;flex-wrap:wrap;gap:6px;margin-bottom:20px;">
      <?php foreach ($alanlar as $a): ?>
        <span class="alim-alan-rozeti" style="position:static;background:<?= guvenli($a['renk']) ?>;"><?= guvenli($a['ad']) ?></span>
      <?php endforeach; ?>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:16px;text-align:left;margin-top:10px;border-top:1px solid var(--renk-kenar);padding-top:20px;">
      <div>
        <div style="font-size:.72rem;text-transform:uppercase;letter-spacing:.5px;color:var(--renk-metin-soluk);margin-bottom:4px;">Yaşadığı Yıllar</div>
        <div style="font-weight:600;">
          m. <?= guvenli($alim['dogum_yili_miladi'] ?? '?') ?>&ndash;<?= guvenli($alim['olum_yili_miladi'] ?? '?') ?>
          <br>h. <?= guvenli($alim['dogum_yili_hicri'] ?? '?') ?>&ndash;<?= guvenli($alim['olum_yili_hicri'] ?? '?') ?>
          <?php if ($alim['asir_hicri']): ?> <span style="color:var(--renk-metin-soluk);font-weight:400;">(Hicrî <?= (int) $alim['asir_hicri'] ?>. asır)</span><?php endif; ?>
        </div>
      </div>
      <?php if (!empty($alim['sehir'])): ?>
      <div>
        <div style="font-size:.72rem;text-transform:uppercase;letter-spacing:.5px;color:var(--renk-metin-soluk);margin-bottom:4px;">Doğduğu / Yaşadığı Şehir</div>
        <div style="font-weight:600;"><?= guvenli($alim['sehir']) ?></div>
      </div>
      <?php endif; ?>
    </div>

    <?php if (!empty($alim['ozet_cumle'])): ?>
      <div class="uyari-kutusu sesli-oku-satiri" style="margin-top:22px;text-align:left;">
        <span class="sesli-oku-metin"><?= guvenli($alim['ozet_cumle']) ?></span>
        <button type="button" class="sesli-oku-dugme" aria-label="Sesli oku" title="Özeti sesli oku">&#128266;</button>
      </div>
    <?php endif; ?>
  </div>

  <?php if ($biyografiVarMi): ?>
    <div class="bolum-baslik" style="margin-top:30px;">
      <h2>Hayatı ve İlim Yolculuğu</h2>
    </div>
    <?php foreach ($biyografiBolumleri as $b): if (empty($b['metin'])) continue; ?>
      <div class="kart alim-biyografi-blok">
        <h3><?= guvenli($b['baslik']) ?></h3>
        <div class="sesli-oku-satiri">
          <span class="sesli-oku-metin"><?= nl2br(guvenli($b['metin'])) ?></span>
          <button type="button" class="sesli-oku-dugme" aria-label="Sesli oku" title="Bu bölümü sesli oku">&#128266;</button>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>

  <?php if ($eserler): ?>
    <div class="bolum-baslik" style="margin-top:30px;">
      <h2>Kütüphane ve Eserler</h2>
    </div>
    <div class="eser-kutuphanesi">
      <?php foreach ($eserler as $i => $eser): ?>
        <div class="eser-karti">
          <div class="eser-kitap" style="--kitap-renk-1:<?= guvenli(['#0f6b5c,#0a4c41','#b8863b,#8f6224','#2c7fb8,#1c3f52','#7c4fb0,#4d2f70','#a13f5c,#5c2530'][$i % 5]) ?>;">
            <span class="eser-kitap-sirt"></span>
            <span class="eser-kitap-baslik"><?= guvenli($eser['ad']) ?></span>
          </div>
          <div class="eser-bilgi">
            <h3><?= guvenli($eser['ad']) ?></h3>
            <?php if (!empty($eser['ozet'])): ?><p><b>Konusu:</b> <?= guvenli($eser['ozet']) ?></p><?php endif; ?>
            <?php if (!empty($eser['onem'])): ?><p><b>Önemi:</b> <?= guvenli($eser['onem']) ?></p><?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if (!empty($alim['dusunce_dunyasi']) || $alintilar): ?>
    <div class="bolum-baslik" style="margin-top:30px;">
      <h2>Öne Çıkan Fikirleri ve Sözleri</h2>
    </div>
    <?php if (!empty($alim['dusunce_dunyasi'])): ?>
      <div class="kart alim-biyografi-blok">
        <h3>Düşünce Dünyası</h3>
        <div class="sesli-oku-satiri">
          <span class="sesli-oku-metin"><?= nl2br(guvenli($alim['dusunce_dunyasi'])) ?></span>
          <button type="button" class="sesli-oku-dugme" aria-label="Sesli oku" title="Bu bölümü sesli oku">&#128266;</button>
        </div>
      </div>
    <?php endif; ?>
    <?php foreach ($alintilar as $a): ?>
      <blockquote class="alim-alinti-kutusu">
        <span class="sesli-oku-metin"><?= guvenli($a['soz']) ?></span>
        <footer>&mdash; <?= guvenli($alim['isim']) ?></footer>
      </blockquote>
    <?php endforeach; ?>
  <?php endif; ?>

  <?php if ($hocalar || $talebeler || $cagdaslar): ?>
    <div class="bolum-baslik" style="margin-top:30px;">
      <h2>İlmi Soyağacı</h2>
      <div class="aciklama">Kimden ders aldığı ve kimleri yetiştirdiğini gösteren şema</div>
    </div>
    <div class="kart" style="padding:20px;">
      <?php ilim_silsilesi_sema_ciz(['isim' => $alim['isim']], $hocalar, $talebeler); ?>

      <div class="silsile-metin-listesi">
        <?php if ($hocalar): ?>
          <div><b>Hocaları:</b>
            <?php foreach ($hocalar as $i => $h): ?><?= $i ? ', ' : '' ?><a href="<?= url('sayfalar/alimler/detay.php?slug=' . $h['slug']) ?>"><?= guvenli($h['isim']) ?></a><?php endforeach; ?>
          </div>
        <?php endif; ?>
        <?php if ($talebeler): ?>
          <div><b>Talebeleri:</b>
            <?php foreach ($talebeler as $i => $t): ?><?= $i ? ', ' : '' ?><a href="<?= url('sayfalar/alimler/detay.php?slug=' . $t['slug']) ?>"><?= guvenli($t['isim']) ?></a><?php endforeach; ?>
          </div>
        <?php endif; ?>
        <?php if ($cagdaslar): ?>
          <div><b>Çağdaşları:</b>
            <?php foreach ($cagdaslar as $i => $c): ?><?= $i ? ', ' : '' ?><a href="<?= url('sayfalar/alimler/detay.php?slug=' . $c['slug']) ?>"><?= guvenli($c['isim']) ?></a><?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  <?php endif; ?>

  <?php if (!$biyografiVarMi && !$eserler && !$alintilar && !$hocalar && !$talebeler): ?>
    <div class="uyari-kutusu" style="margin-top:20px;">
      Bu âlimin ayrıntılı içeriği (hayatı, eserleri, sözleri, ilmi soyağacı) yakında eklenecektir.
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../../dahil/sayfa_sonu.php'; ?>
