<?php
declare(strict_types=1);

require_once __DIR__ . '/alim_portre.php'; // ravi_isim_normallestir()
require_once __DIR__ . '/sozluk_yardimci.php';

/**
 * Hadis "kitap okuyucu" sayfalaması için paylaşılan render yardımcısı.
 * sayfalar/hadis/index.php (ilk sayfa, SSR) ve sayfalar/hadis/sayfa_api.php
 * (sonraki sayfalar, AJAX) tarafından ortak kullanılır. Tefsir/Kur'an
 * okuyucularıyla aynı desen: her "sayfa" = tek bir hadis.
 */
function hadis_karti_render(PDO $pdo, array $hadis): string
{
    static $raviIndeks = null;
    if ($raviIndeks === null) {
        $raviIndeks = [];
        $satirlar = $pdo->query('SELECT id, isim, slug, tabaka, dogum, olum, derece FROM raviler')->fetchAll();
        foreach ($satirlar as $rs) {
            $raviIndeks[ravi_isim_normallestir($rs['isim'])] = $rs;
        }
    }

    $isnadVar = (bool) $hadis['isnad_turkce'];

    ob_start();
    ?>
    <div id="hadis-<?= (int) $hadis['id'] ?>" class="ayet-karti-anchor">
    <div class="kitap-sahife<?= $isnadVar ? ' ks-iki-sutun' : '' ?>" style="max-width:none;margin:0 0 18px;padding:0;background:transparent;border-radius:0;">
      <div class="hks-kart-ust">
        <span class="rozet" style="background:var(--renk-vurgu-acik);color:var(--renk-vurgu-koyu);">
          <?= guvenli($hadis['kaynak_isim']) ?><?= $hadis['kitap_adi'] ? ' — ' . guvenli($hadis['kitap_adi']) : '' ?>, Hadis No <?= guvenli((string) $hadis['hadis_no']) ?>
        </span>
        <a href="<?= url('sayfalar/hadis/detay.php?id=' . (int) $hadis['id']) ?>">Hadisin tam detayına git (kaydet, paylaş, râvi profilleri) &rarr;</a>
      </div>

      <div class="ks-govde">
        <?php if ($isnadVar): ?>
        <div class="ks-sol-sutun">
        <div class="ks-panel">
          <div class="ks-etiket">Ravi Zinciri</div>
          <div class="ks-zincir-gorsel">
            <?php
              $halkalar = array_map('trim', explode('→', $hadis['isnad_turkce']));
              $sonCount = count($halkalar);
              foreach ($halkalar as $i => $h):
                  $sahabiMi = str_contains($h, '(r.a.)');
                  $nebiMi = str_contains($h, '(s.a.v.)');
                  $sinif = 'ks-halka-pill' . ($sahabiMi ? ' ks-halka-sahabi' : '') . ($nebiMi ? ' ks-halka-nebi' : '');
                  $temizIsim = preg_replace('/\s*\([^)]*\)\s*/u', ' ', $h);
                  $temizIsim = trim(preg_replace('/\s+/u', ' ', $temizIsim));
                  $eslesen = $raviIndeks[ravi_isim_normallestir($temizIsim)] ?? null;
                  if ($eslesen) { $sinif .= ' ravi-ipucu'; }
            ?>
              <?php if ($eslesen): ?>
                <a class="<?= $sinif ?>" href="<?= url('sayfalar/raviler/detay.php?slug=' . $eslesen['slug']) ?>" data-ravi-slug="<?= guvenli($eslesen['slug']) ?>"><?= guvenli($h) ?></a>
              <?php else: ?>
                <span class="<?= $sinif ?>"><?= guvenli($h) ?></span>
              <?php endif; ?>
              <?php if ($i < $sonCount - 1): ?><span class="ks-zincir-ok">&#10140;</span><?php endif; ?>
            <?php endforeach; ?>
          </div>
          <?php if ($hadis['isnad_arapca']): ?>
            <details class="ks-arapca-acilir ks-isnad-acilir">
              <summary>Arapça Senedi Göster</summary>
              <div class="ks-arapca-icerik">
                <div class="ks-isnad-arapca"><?= guvenli($hadis['isnad_arapca']) ?></div>
              </div>
            </details>
          <?php endif; ?>
        </div>
        </div>
        <?php endif; ?>

        <div class="ks-sag-sutun">
        <div class="ks-panel">
          <?php if ($hadis['arapca_metin']): ?>
            <details class="ks-arapca-acilir">
              <summary>Arapça Metni Göster</summary>
              <div class="ks-arapca-icerik">
                <div class="ks-arapca"><?= guvenli($hadis['arapca_metin']) ?></div>
              </div>
            </details>
          <?php endif; ?>

          <div class="ks-etiket">Türkçe Meali</div>
          <div class="ks-meal"><?= sozluk_isle(guvenli($hadis['turkce_metin'])) ?></div>

          <div class="ks-alt-cubuk">
            <span class="ks-rozet"><?= guvenli($hadis['derece']) ?></span>
            <span>Kaynak: <?= guvenli($hadis['kaynak_isim']) ?>, Hadis No <?= guvenli((string) $hadis['hadis_no']) ?></span>
          </div>

          <?php if ($hadis['temalar']): ?>
            <div class="ks-temalar">
              <?php foreach (array_map('trim', explode(',', $hadis['temalar'])) as $t): ?>
                <span>#<?= guvenli($t) ?></span>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
        </div>
      </div>
    </div>
    </div>
    <?php
    return (string) ob_get_clean();
}

/**
 * Bir kaynak+kitap (bölüm) içindeki hadislerin sayfalanmış HTML'ini üretir.
 * $sayfaBoyutu = 1 ile her "sayfa" tek bir hadis gösterir (kitap okur gibi).
 */
function hadis_sayfa_html(PDO $pdo, int $kaynakId, int $kitapSira, int $sayfa, int $sayfaBoyutu): array
{
    $stmt = $pdo->prepare(
        'SELECT h.*, k.isim AS kaynak_isim, k.kisaltma AS kaynak_kisa
         FROM hadisler h
         JOIN hadis_kaynaklari k ON h.kaynak_id = k.id
         WHERE h.kaynak_id = ? AND h.kitap_sira = ?
         ORDER BY (h.hadis_no+0) ASC'
    );
    $stmt->execute([$kaynakId, $kitapSira]);
    $tumHadisler = $stmt->fetchAll();

    $toplam = count($tumHadisler);
    $toplamSayfa = max(1, (int) ceil($toplam / $sayfaBoyutu));
    $sayfa = max(1, min($sayfa, $toplamSayfa));
    $offset = ($sayfa - 1) * $sayfaBoyutu;
    $dilim = array_slice($tumHadisler, $offset, $sayfaBoyutu);

    $html = '';
    foreach ($dilim as $h) {
        $html .= hadis_karti_render($pdo, $h);
    }
    if (!$dilim) {
        $html = '<div class="bos-durum-kitap">Bu bölümde henüz hadis eklenmedi.</div>';
    }

    return ['sayfa' => $sayfa, 'toplam_sayfa' => $toplamSayfa, 'html' => $html];
}
