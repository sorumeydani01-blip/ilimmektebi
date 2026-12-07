<?php
declare(strict_types=1);

/**
 * Kur'an sûre okuma sayfası (kuran/sure_detay.php) "kitap okuyucu"
 * sayfalaması için paylaşılan render yardımcısı. sure_detay.php (ilk
 * sayfa, SSR) ve sayfa_api.php (sonraki sayfalar, AJAX) tarafından
 * ortak kullanılır.
 */

/**
 * Ortak meal grupları: Diyanet meali kaynağında bazı ardışık ayet grupları
 * TEK bir ortak cümleyle çevrilir. $ayetlerHafif TÜM sûrenin (ayet_no, meal)
 * çiftlerini içermeli — grup sınırı sayfa sınırını aşabileceği için bu
 * hesap, görüntülenen sayfadan BAĞIMSIZ, sûrenin tamamı üzerinden yapılır.
 */
function kuran_mealgrup_hesapla(array $ayetlerHafif): array
{
    $mealGrupBilgisi = [];
    $toplamAyet = count($ayetlerHafif);
    $i = 0;
    while ($i < $toplamAyet) {
        $j = $i;
        while (
            $j + 1 < $toplamAyet
            && $ayetlerHafif[$i]['meal'] !== null
            && $ayetlerHafif[$i]['meal'] !== ''
            && $ayetlerHafif[$j + 1]['meal'] === $ayetlerHafif[$i]['meal']
        ) {
            $j++;
        }
        if ($j > $i) {
            $baslangic = (int) $ayetlerHafif[$i]['ayet_no'];
            $bitis = (int) $ayetlerHafif[$j]['ayet_no'];
            for ($k = $i; $k <= $j; $k++) {
                $mealGrupBilgisi[(int) $ayetlerHafif[$k]['ayet_no']] = [$baslangic, $bitis];
            }
        }
        $i = $j + 1;
    }
    return $mealGrupBilgisi;
}

function kuran_ayet_karti_render(array $sure, array $a, ?array $grup): string
{
    ob_start();
    ?>
    <div id="ayet-<?= (int) $a['ayet_no'] ?>" class="ayet-karti-anchor">
      <a href="<?= url('sayfalar/kuran/ayet_detay.php?id=' . $a['id']) ?>" style="display:block;">
        <div class="ayet-karti" style="cursor:pointer;">
          <div class="ayet-ust">
            <span class="ayet-no-etiket"><?= (int) $sure['sira_no'] ?>:<?= (int) $a['ayet_no'] ?></span>
            <span class="detay" style="font-size:.78rem;color:var(--renk-metin-soluk);">Detay ve tefsir için tıklayın &rarr;</span>
          </div>
          <div class="ayet-arapca"><?= guvenli($a['arapca_metin']) ?></div>
          <div class="ayet-okunus"><?= guvenli($a['transkripsiyon']) ?></div>
          <?php if ($grup): ?>
            <div class="km-meal-grup-not">&#128279; <?= $grup[0] ?>-<?= $grup[1] ?>. âyetlerin ortak Diyanet meali</div>
          <?php endif; ?>
          <div class="ayet-meal"><?= guvenli($a['meal']) ?></div>
        </div>
      </a>
    </div>
    <?php
    return (string) ob_get_clean();
}

function kuran_sayfa_html(PDO $pdo, array $sure, int $sayfa, int $sayfaBoyutu): array
{
    $sureId = (int) $sure['id'];
    $toplamAyet = (int) $sure['ayet_sayisi'];
    $toplamSayfa = max(1, (int) ceil($toplamAyet / $sayfaBoyutu));
    $sayfa = max(1, min($sayfa, $toplamSayfa));
    $offset = ($sayfa - 1) * $sayfaBoyutu;

    // Grup hesabı için TÜM sûrenin hafif (ayet_no, meal) listesi.
    $hafifStmt = $pdo->prepare('SELECT ayet_no, meal FROM ayetler WHERE sure_id = ? ORDER BY ayet_no ASC');
    $hafifStmt->execute([$sureId]);
    $mealGrupBilgisi = kuran_mealgrup_hesapla($hafifStmt->fetchAll());

    $ayetStmt = $pdo->prepare('SELECT * FROM ayetler WHERE sure_id = ? ORDER BY ayet_no ASC LIMIT ? OFFSET ?');
    $ayetStmt->bindValue(1, $sureId, PDO::PARAM_INT);
    $ayetStmt->bindValue(2, $sayfaBoyutu, PDO::PARAM_INT);
    $ayetStmt->bindValue(3, $offset, PDO::PARAM_INT);
    $ayetStmt->execute();
    $ayetler = $ayetStmt->fetchAll();

    $html = '';
    foreach ($ayetler as $a) {
        $html .= kuran_ayet_karti_render($sure, $a, $mealGrupBilgisi[(int) $a['ayet_no']] ?? null);
    }

    return ['sayfa' => $sayfa, 'toplam_sayfa' => $toplamSayfa, 'html' => $html];
}
