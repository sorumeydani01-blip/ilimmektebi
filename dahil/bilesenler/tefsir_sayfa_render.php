<?php
declare(strict_types=1);

/**
 * Tefsir "kitap okuyucu" sayfalaması için paylaşılan render yardımcısı.
 * Hem sure_detay.php (ilk sayfa, SSR) hem sayfa_api.php (sonraki sayfalar,
 * AJAX) AYNI fonksiyonu kullanır — iki ayrı yerde aynı HTML'i elle
 * tekrar yazmamak için.
 */
function tefsir_ayet_karti_render(array $sure, array $a, array $tefsirler): string
{
    $sureId = (int) $sure['id'];
    ob_start();
    ?>
    <div id="ayet-<?= (int) $a['ayet_no'] ?>" class="ayet-karti-anchor">
    <div class="kart" style="margin-bottom:18px;padding:18px 22px;">
      <div style="display:flex;align-items:baseline;gap:10px;margin-bottom:8px;">
        <span class="rozet" style="background:var(--renk-vurgu-acik);color:var(--renk-vurgu-koyu);"><?= guvenli($sure['isim_turkce']) ?> (<?= (int) $sure['sira_no'] ?>:<?= (int) $a['ayet_no'] ?>)</span>
        <a href="<?= url('sayfalar/kuran/ayet_detay.php?id=' . $a['id']) ?>" style="font-size:.78rem;color:var(--renk-metin-soluk);">Ayetin tam detayı &rarr;</a>
      </div>
      <div style="font-style:italic;margin-bottom:12px;"><?= guvenli($a['meal']) ?></div>
      <?php if ($tefsirler): ?>
        <?php foreach ($tefsirler as $t): ?>
          <div style="margin-top:12px;padding-top:12px;border-top:1px solid var(--renk-kenar);">
            <div style="font-size:.76rem;text-transform:uppercase;letter-spacing:.08em;color:var(--renk-altin);margin-bottom:5px;"><?= guvenli($t['isim']) ?></div>
            <div><?= nl2br(guvenli($t['aciklama'])) ?></div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="uyari-kutusu">Bu ayet için henüz tefsir içeriği eklenmemiştir.</div>
      <?php endif; ?>
    </div>
    </div>
    <?php
    return (string) ob_get_clean();
}

/** Bir sûrenin tefsir sayfalaması için verilen sayfa numarasının ayet+tefsir HTML'ini üretir. */
function tefsir_sayfa_html(PDO $pdo, array $sure, int $sayfa, int $sayfaBoyutu): array
{
    $sureId = (int) $sure['id'];
    $toplamAyet = (int) $sure['ayet_sayisi'];
    $toplamSayfa = max(1, (int) ceil($toplamAyet / $sayfaBoyutu));
    $sayfa = max(1, min($sayfa, $toplamSayfa));
    $offset = ($sayfa - 1) * $sayfaBoyutu;

    $ayetStmt = $pdo->prepare('SELECT * FROM ayetler WHERE sure_id = ? ORDER BY ayet_no ASC LIMIT ? OFFSET ?');
    $ayetStmt->bindValue(1, $sureId, PDO::PARAM_INT);
    $ayetStmt->bindValue(2, $sayfaBoyutu, PDO::PARAM_INT);
    $ayetStmt->bindValue(3, $offset, PDO::PARAM_INT);
    $ayetStmt->execute();
    $ayetler = $ayetStmt->fetchAll();

    $tefsirlerAyetBazinda = [];
    if ($ayetler) {
        $idler = array_map(static fn($a) => (int) $a['id'], $ayetler);
        $yt = implode(',', array_fill(0, count($idler), '?'));
        $tefsirStmt = $pdo->prepare(
            "SELECT at.ayet_id, t.isim, t.kaynak, at.aciklama
             FROM ayet_tefsirleri at
             JOIN tefsirler t ON t.id = at.tefsir_id
             WHERE at.ayet_id IN ($yt)
             ORDER BY at.ayet_id ASC, t.id ASC"
        );
        $tefsirStmt->execute($idler);
        foreach ($tefsirStmt->fetchAll() as $t) {
            $tefsirlerAyetBazinda[(int) $t['ayet_id']][] = $t;
        }
    }

    $html = '';
    foreach ($ayetler as $a) {
        $html .= tefsir_ayet_karti_render($sure, $a, $tefsirlerAyetBazinda[(int) $a['id']] ?? []);
    }

    return ['sayfa' => $sayfa, 'toplam_sayfa' => $toplamSayfa, 'html' => $html];
}
