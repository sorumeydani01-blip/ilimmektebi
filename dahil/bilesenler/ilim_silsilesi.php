<?php
/**
 * Bir grup kişiyi, merkez noktası etrafında belirtilen açı aralığında yarım
 * çember üzerine deterministik olarak yerleştirir. ilim_silsilesi_sema_ciz()
 * içinde kullanılan yardımcı fonksiyon.
 */
function _silsile_noktalari(array $liste, float $mx, float $my, float $yaricap, float $aciBaslangic, float $aciBitis): array
{
    $n = count($liste);
    $noktalar = [];
    foreach ($liste as $i => $kisi) {
        $aci = $n <= 1
            ? ($aciBaslangic + $aciBitis) / 2
            : $aciBaslangic + ($aciBitis - $aciBaslangic) * ($i / ($n - 1));
        $radyan = deg2rad($aci);
        $x = $mx + $yaricap * cos($radyan);
        $y = $my + $yaricap * sin($radyan);
        $noktalar[] = ['isim' => $kisi['isim'], 'slug' => $kisi['slug'], 'x' => $x, 'y' => $y];
    }
    return $noktalar;
}

/**
 * "İlmi Soyağacı" bileşeni — bir âlimin hocaları/talebeleriyle ilişkisini
 * dairesel bir ağ şeması (SVG) olarak çizer. Hocalar üstte, talebeler altta
 * yarım çember üzerinde konumlanır; merkezde âlimin kendisi bulunur.
 *
 * @param array $merkez   ['isim'=>string, 'id'=>int] gösterilen âlim
 * @param array $hocalar  [['isim'=>, 'slug'=>], ...]
 * @param array $talebeler [['isim'=>, 'slug'=>], ...]
 */
function ilim_silsilesi_sema_ciz(array $merkez, array $hocalar, array $talebeler): void
{
    if (!$hocalar && !$talebeler) {
        return;
    }

    $genislik = 640;
    $yukseklik = 420;
    $mx = $genislik / 2;
    $my = $yukseklik / 2;
    $yaricap = 175;

    // SVG koordinat sisteminde y aşağı doğru artar: hocalar üstte (-160°..-20°),
    // talebeler altta (20°..160°) yarım çemberler üzerinde dizilir.
    $hocaNoktalari = _silsile_noktalari($hocalar, $mx, $my, $yaricap, 200, 340);
    $talebeNoktalari = _silsile_noktalari($talebeler, $mx, $my, $yaricap, 20, 160);
    ?>
    <div class="silsile-sema-kapsayici">
      <svg viewBox="0 0 <?= $genislik ?> <?= $yukseklik ?>" class="silsile-sema" role="img" aria-label="İlmi soyağacı şeması">
        <?php foreach ($hocaNoktalari as $n): ?>
          <line x1="<?= $mx ?>" y1="<?= $my ?>" x2="<?= $n['x'] ?>" y2="<?= $n['y'] ?>" stroke="#b8863b" stroke-width="1.5" stroke-opacity="0.55"/>
        <?php endforeach; ?>
        <?php foreach ($talebeNoktalari as $n): ?>
          <line x1="<?= $mx ?>" y1="<?= $my ?>" x2="<?= $n['x'] ?>" y2="<?= $n['y'] ?>" stroke="#0f6b5c" stroke-width="1.5" stroke-opacity="0.55"/>
        <?php endforeach; ?>

        <?php foreach ($hocaNoktalari as $n): ?>
          <a href="<?= guvenli(url('sayfalar/alimler/detay.php?slug=' . $n['slug'])) ?>">
            <circle cx="<?= $n['x'] ?>" cy="<?= $n['y'] ?>" r="30" fill="#b8863b" stroke="#8f6224" stroke-width="1.5"/>
            <text x="<?= $n['x'] ?>" y="<?= $n['y'] ?>" text-anchor="middle" dominant-baseline="central" fill="#fff" font-size="11" font-weight="700"><?= guvenli(mb_substr($n['isim'], 0, 1)) ?></text>
            <foreignObject x="<?= $n['x'] - 55 ?>" y="<?= $n['y'] + 34 ?>" width="110" height="34">
              <div xmlns="http://www.w3.org/1999/xhtml" class="silsile-etiket"><?= guvenli($n['isim']) ?></div>
            </foreignObject>
          </a>
        <?php endforeach; ?>

        <?php foreach ($talebeNoktalari as $n): ?>
          <a href="<?= guvenli(url('sayfalar/alimler/detay.php?slug=' . $n['slug'])) ?>">
            <circle cx="<?= $n['x'] ?>" cy="<?= $n['y'] ?>" r="30" fill="#0f6b5c" stroke="#0a4c41" stroke-width="1.5"/>
            <text x="<?= $n['x'] ?>" y="<?= $n['y'] ?>" text-anchor="middle" dominant-baseline="central" fill="#fff" font-size="11" font-weight="700"><?= guvenli(mb_substr($n['isim'], 0, 1)) ?></text>
            <foreignObject x="<?= $n['x'] - 55 ?>" y="<?= $n['y'] - 66 ?>" width="110" height="34">
              <div xmlns="http://www.w3.org/1999/xhtml" class="silsile-etiket"><?= guvenli($n['isim']) ?></div>
            </foreignObject>
          </a>
        <?php endforeach; ?>

        <circle cx="<?= $mx ?>" cy="<?= $my ?>" r="38" fill="#0a4c41" stroke="#f6ecd9" stroke-width="2"/>
        <text x="<?= $mx ?>" y="<?= $my ?>" text-anchor="middle" dominant-baseline="central" fill="#fff" font-size="12" font-weight="700"><?= guvenli(mb_substr($merkez['isim'], 0, 1)) ?></text>
        <foreignObject x="<?= $mx - 60 ?>" y="<?= $my + 42 ?>" width="120" height="30">
          <div xmlns="http://www.w3.org/1999/xhtml" class="silsile-etiket silsile-etiket-merkez"><?= guvenli($merkez['isim']) ?></div>
        </foreignObject>
      </svg>
      <div class="silsile-lejant">
        <span><i style="background:#b8863b;"></i> Hocaları</span>
        <span><i style="background:#0a4c41;"></i> Kendisi</span>
        <span><i style="background:#0f6b5c;"></i> Talebeleri</span>
      </div>
    </div>
    <?php
}
