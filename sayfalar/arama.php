<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/kuran_arama_yardimci.php';
require_once __DIR__ . '/../dahil/bilesenler/hadis_konu_yardimci.php';

const GAR_LIMIT = 24;

$pdo = veritabani_baglan();
$q = trim((string) ($_GET['q'] ?? ''));

$aktif_sayfa = '';
$sayfa_basligi = $q !== '' ? '"' . $q . '" için arama sonuçları' : 'Arama';
$sayfa_aciklama = guvenli(SITE_ADI) . ' içinde Kur\'an, hadis, âlim ve râvi araması.';

$sureler = [];
$ayetler = ['toplam' => 0, 'kayitlar' => []];
$hadisKonu = null;
$hadisler = ['toplam' => 0, 'kayitlar' => []];
$alimler = ['toplam' => 0, 'kayitlar' => []];
$raviler = ['toplam' => 0, 'kayitlar' => []];

if (mb_strlen($q, 'UTF-8') >= 2) {
    $sureAramaMetni = kuran_arama_sure_arama_metni($q);
    $sureLike = '%' . $sureAramaMetni . '%';
    $stmt = $pdo->prepare('SELECT id, sira_no, isim_turkce, anlam, ayet_sayisi FROM sureler WHERE isim_turkce LIKE ? OR isim_arapca LIKE ? OR anlam LIKE ? ORDER BY sira_no ASC LIMIT ' . GAR_LIMIT);
    $stmt->execute([$sureLike, $sureLike, $sureLike]);
    $sureler = $stmt->fetchAll();

    [$ayetSart, $ayetParametreler] = kuran_arama_ayet_sart($q);
    $toplamStmt = $pdo->prepare("SELECT COUNT(*) FROM ayetler a JOIN sureler s ON a.sure_id = s.id WHERE $ayetSart");
    $toplamStmt->execute($ayetParametreler);
    $ayetler['toplam'] = (int) $toplamStmt->fetchColumn();
    $stmt = $pdo->prepare("SELECT a.id, a.ayet_no, a.meal, a.transkripsiyon, a.arapca_metin, s.sira_no, s.isim_turkce FROM ayetler a JOIN sureler s ON a.sure_id = s.id WHERE $ayetSart ORDER BY s.sira_no ASC, a.ayet_no ASC LIMIT " . GAR_LIMIT);
    $stmt->execute($ayetParametreler);
    foreach ($stmt->fetchAll() as $r) {
        [$eslesenMetin] = kuran_arama_eslesen_alan((string) ($r['meal'] ?? ''), $r['transkripsiyon'], $r['arapca_metin'], $q);
        $r['ozet'] = kuran_arama_kisa_alinti_ham($eslesenMetin, $q);
        $ayetler['kayitlar'][] = $r;
    }

    $kanonikKonu = hadis_konu_sorgudan_eslestir($q, $pdo);
    $konuIdler = [];
    if ($kanonikKonu !== null) {
        [$konuTumu, $konuToplam] = hadis_konu_hadislerini_al($pdo, $kanonikKonu, GAR_LIMIT);
        foreach ($konuTumu as $kh) { $konuIdler[] = (int) $kh['id']; }
        $hadisKonu = ['ad' => $kanonikKonu, 'toplam' => $konuToplam, 'kayitlar' => array_slice($konuTumu, 0, GAR_LIMIT)];
    }
    $hadisLike = '%' . $q . '%';
    $disSart = '';
    $disParam = [];
    if ($konuIdler) {
        $yt = implode(',', array_fill(0, count($konuIdler), '?'));
        $disSart = " AND h.id NOT IN ($yt)";
        $disParam = $konuIdler;
    }
    $toplamHStmt = $pdo->prepare("SELECT COUNT(*) FROM hadisler h WHERE (h.turkce_metin LIKE ? OR h.arapca_metin LIKE ? OR h.hadis_no LIKE ?)$disSart");
    $toplamHStmt->execute(array_merge([$hadisLike, $hadisLike, $hadisLike], $disParam));
    $hadisler['toplam'] = (int) $toplamHStmt->fetchColumn();
    $stmt = $pdo->prepare("SELECT h.id, h.hadis_no, h.turkce_metin, k.isim AS kaynak_isim, k.kisaltma AS kaynak_kisa FROM hadisler h JOIN hadis_kaynaklari k ON k.id = h.kaynak_id WHERE (h.turkce_metin LIKE ? OR h.arapca_metin LIKE ? OR h.hadis_no LIKE ?)$disSart ORDER BY h.id ASC LIMIT " . GAR_LIMIT);
    $stmt->execute(array_merge([$hadisLike, $hadisLike, $hadisLike], $disParam));
    $hadisler['kayitlar'] = $stmt->fetchAll();

    $qNorm = kuran_arama_normallestir($q);
    $tumAlimler = $pdo->query('SELECT isim, unvan, ozet_cumle, slug FROM ansiklopedi_alimler ORDER BY isim ASC')->fetchAll();
    $eslesenAlimler = [];
    foreach ($tumAlimler as $r) {
        $aday = kuran_arama_normallestir((string) $r['isim'] . ' ' . (string) ($r['unvan'] ?? '') . ' ' . (string) ($r['ozet_cumle'] ?? ''));
        if ($qNorm !== '' && str_contains($aday, $qNorm)) { $eslesenAlimler[] = $r; }
    }
    $alimler['toplam'] = count($eslesenAlimler);
    $alimler['kayitlar'] = array_slice($eslesenAlimler, 0, GAR_LIMIT);

    $tumRaviler = $pdo->query('SELECT isim, tam_isim, tabaka, derece, slug FROM raviler ORDER BY isim ASC')->fetchAll();
    $eslesenRaviler = [];
    foreach ($tumRaviler as $r) {
        $aday = kuran_arama_normallestir((string) $r['isim'] . ' ' . (string) ($r['tam_isim'] ?? ''));
        if ($qNorm !== '' && str_contains($aday, $qNorm)) { $eslesenRaviler[] = $r; }
    }
    $raviler['toplam'] = count($eslesenRaviler);
    $raviler['kayitlar'] = array_slice($eslesenRaviler, 0, GAR_LIMIT);
}

$toplamHepsi = count($sureler) + $ayetler['toplam'] + ($hadisKonu['toplam'] ?? 0) + $hadisler['toplam'] + $alimler['toplam'] + $raviler['toplam'];

require __DIR__ . '/../dahil/sayfa_basi.php';
?>
<style>
.gar-sahne{max-width:860px;margin:0 auto;padding:28px 20px 64px;}
.gar-form{margin-bottom:24px;}
.gar-grup{margin-bottom:28px;}
.gar-grup-baslik{font-size:.95rem;font-weight:800;color:var(--renk-metin-soluk);text-transform:uppercase;letter-spacing:.05em;margin-bottom:10px;display:flex;align-items:center;gap:8px;}
.gar-liste{display:flex;flex-direction:column;gap:8px;}
.gar-oge{display:block;padding:14px 16px;border-radius:12px;background:var(--renk-yuzey);border:1px solid var(--renk-kenar);text-decoration:none;color:var(--renk-metin);box-shadow:var(--golge);}
.gar-oge:hover{border-color:var(--renk-vurgu);}
.gar-oge-ust{font-weight:700;font-size:.92rem;}
.gar-oge-ust .rozet-kucuk{font-weight:600;font-size:.76rem;color:var(--renk-vurgu);margin-left:6px;}
.gar-oge-alt{font-size:.86rem;color:var(--renk-metin-soluk);margin-top:4px;line-height:1.5;}
</style>
<div class="gar-sahne">
  <div class="bolum-baslik">
    <h1>Arama</h1>
    <div class="aciklama"><?= $q !== '' ? '"' . guvenli($q) . '" için ' . $toplamHepsi . ' sonuç bulundu.' : 'Kur\'an, hadis, âlim ve râvi içeriklerinde arayın.' ?></div>
  </div>

  <form class="arama-kutusu gar-form" action="<?= url('sayfalar/arama.php') ?>" method="get">
    <input type="text" name="q" value="<?= guvenli($q) ?>" placeholder="Sûre, âyet, hadis, âlim veya râvi arayın…" required autofocus>
    <button type="submit">Ara</button>
  </form>

  <?php if ($q !== '' && mb_strlen($q, 'UTF-8') < 2): ?>
    <div class="uyari-kutusu">Lütfen en az 2 karakter girin.</div>
  <?php elseif ($q !== '' && $toplamHepsi === 0): ?>
    <div class="bos-durum">"<?= guvenli($q) ?>" için hiçbir sonuç bulunamadı.</div>
  <?php endif; ?>

  <?php if ($sureler): ?>
    <div class="gar-grup">
      <div class="gar-grup-baslik">📖 Sûreler (<?= count($sureler) ?>)</div>
      <div class="gar-liste">
        <?php foreach ($sureler as $s): ?>
          <a class="gar-oge" href="<?= url('sayfalar/kuran/sure_detay.php?id=' . $s['id']) ?>">
            <div class="gar-oge-ust"><?= guvenli($s['isim_turkce']) ?><span class="rozet-kucuk"><?= (int) $s['sira_no'] ?>. sûre</span></div>
            <div class="gar-oge-alt"><?= guvenli($s['anlam'] ?? '') ?> · <?= (int) $s['ayet_sayisi'] ?> âyet</div>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

  <?php if ($ayetler['kayitlar']): ?>
    <div class="gar-grup">
      <div class="gar-grup-baslik">📖 Âyetler (<?= $ayetler['toplam'] ?><?= $ayetler['toplam'] > GAR_LIMIT ? ', ilk ' . GAR_LIMIT . ' tanesi' : '' ?>)</div>
      <div class="gar-liste">
        <?php foreach ($ayetler['kayitlar'] as $a): ?>
          <a class="gar-oge" href="<?= url('sayfalar/kuran/ayet_detay.php?id=' . $a['id'] . '&vurgu=' . urlencode($q)) ?>">
            <div class="gar-oge-ust"><?= guvenli($a['isim_turkce']) ?> <?= (int) $a['sira_no'] ?>:<?= (int) $a['ayet_no'] ?></div>
            <div class="gar-oge-alt"><?= guvenli(mb_substr((string) $a['ozet'], 0, 160, 'UTF-8')) ?></div>
          </a>
        <?php endforeach; ?>
      </div>
      <?php if ($ayetler['toplam'] > GAR_LIMIT): ?><a class="asp-tumunu-gor" style="display:block;text-align:center;margin-top:8px;" href="<?= url('sayfalar/kuran/arama.php?q=' . urlencode($q)) ?>">Kur'an aramasında devamını gör →</a><?php endif; ?>
    </div>
  <?php endif; ?>

  <?php if ($hadisKonu && $hadisKonu['kayitlar']): ?>
    <div class="gar-grup">
      <div class="gar-grup-baslik">🏷️ Konu: <?= guvenli($hadisKonu['ad']) ?> (<?= $hadisKonu['toplam'] ?>)</div>
      <div class="gar-liste">
        <?php foreach ($hadisKonu['kayitlar'] as $h): ?>
          <a class="gar-oge" href="<?= url('sayfalar/hadis/detay.php?id=' . $h['id']) ?>">
            <div class="gar-oge-ust"><?= guvenli($h['kaynak_kisa'] ?? '') ?> <?= guvenli((string) ($h['hadis_no'] ?? '')) ?></div>
            <div class="gar-oge-alt"><?= guvenli(mb_substr((string) $h['turkce_metin'], 0, 160, 'UTF-8')) ?></div>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

  <?php if ($hadisler['kayitlar']): ?>
    <div class="gar-grup">
      <div class="gar-grup-baslik">📚 Hadisler (<?= $hadisler['toplam'] ?><?= $hadisler['toplam'] > GAR_LIMIT ? ', ilk ' . GAR_LIMIT . ' tanesi' : '' ?>)</div>
      <div class="gar-liste">
        <?php foreach ($hadisler['kayitlar'] as $h): ?>
          <a class="gar-oge" href="<?= url('sayfalar/hadis/detay.php?id=' . $h['id']) ?>">
            <div class="gar-oge-ust"><?= guvenli($h['kaynak_kisa'] ?: $h['kaynak_isim']) ?> <?= guvenli((string) $h['hadis_no']) ?></div>
            <div class="gar-oge-alt"><?= guvenli(mb_substr((string) $h['turkce_metin'], 0, 160, 'UTF-8')) ?></div>
          </a>
        <?php endforeach; ?>
      </div>
      <?php if ($hadisler['toplam'] > GAR_LIMIT): ?><a class="asp-tumunu-gor" style="display:block;text-align:center;margin-top:8px;" href="<?= url('sayfalar/hadis/index.php?q=' . urlencode($q)) ?>">Hadis aramasında devamını gör →</a><?php endif; ?>
    </div>
  <?php endif; ?>

  <?php if ($alimler['kayitlar']): ?>
    <div class="gar-grup">
      <div class="gar-grup-baslik">🎓 Âlimler (<?= $alimler['toplam'] ?>)</div>
      <div class="gar-liste">
        <?php foreach ($alimler['kayitlar'] as $a): ?>
          <a class="gar-oge" href="<?= url('sayfalar/alimler/detay.php?slug=' . rawurlencode((string) $a['slug'])) ?>">
            <div class="gar-oge-ust"><?= guvenli($a['isim']) ?></div>
            <div class="gar-oge-alt"><?= guvenli($a['unvan'] ?: ($a['ozet_cumle'] ?? '')) ?></div>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

  <?php if ($raviler['kayitlar']): ?>
    <div class="gar-grup">
      <div class="gar-grup-baslik">👤 Râviler (<?= $raviler['toplam'] ?>)</div>
      <div class="gar-liste">
        <?php foreach ($raviler['kayitlar'] as $r): ?>
          <a class="gar-oge" href="<?= url('sayfalar/raviler/detay.php?slug=' . rawurlencode((string) $r['slug'])) ?>">
            <div class="gar-oge-ust"><?= guvenli($r['isim']) ?></div>
            <div class="gar-oge-alt"><?= guvenli($r['tabaka'] ?: ($r['derece'] ?? '')) ?></div>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../dahil/sayfa_sonu.php'; ?>
