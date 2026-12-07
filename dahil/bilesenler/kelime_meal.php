<?php
/**
 * =====================================================================
 * "KELİME MEAL" BİLEŞENİ
 * =====================================================================
 *
 * Kullanımı: Bu dosyayı include ettikten sonra kelime_meal_ciz() fonksiyonunu
 * çağırın. Fonksiyon, aşağıdaki yapıda bir dizi (array) bekler:
 *
 * $ayet = [
 *     'okunus' => 'Bismillâhir rahmânir rahîm',
 *     'meal'   => 'Rahmân ve Rahîm olan Allah\'ın adıyla.',
 *     'kelimeler' => [
 *         ['arapca' => 'بِسْمِ',    'okunus' => 'Bismi',   'anlam' => 'adıyla',           'vurgu' => false],
 *         ['arapca' => 'اللَّهِ',   'okunus' => 'Allâhi',  'anlam' => 'Allah\'ın',         'vurgu' => true],
 *         ['arapca' => 'الرَّحْمَٰنِ','okunus' => 'Rahmâni', 'anlam' => 'Rahmân olan',       'vurgu' => true],
 *         ['arapca' => 'الرَّحِيمِ', 'okunus' => 'Rahîmi',  'anlam' => 'Rahîm olan',        'vurgu' => false],
 *     ],
 * ];
 *
 * - Arapça ayet metni, 'kelimeler' dizisindeki parçalardan otomatik
 *   oluşturulur (böylece tek bir yerden hem tam metin hem kelime kelime
 *   liste üretilir, veri tekrarı olmaz).
 * - 'vurgu' => true olan kelimeler Arapça metinde altın renkle öne çıkar
 *   (örn. Allah lafzı, sıfatlar, anahtar kelimeler).
 * - Bu veriler veritabanındaki `ayetler` ve `ayet_kelimeleri` tablolarından
 *   da doldurulabilir; bkz. kelime_meal_veritabanindan_hazirla() fonksiyonu.
 *
 * Gerekli dosyalar:
 *   <link rel="stylesheet" href="kaynaklar/css/kelime-meal.css">
 */

/**
 * Bileşeni ekrana basar.
 *
 * @param array $ayet   Yukarıdaki formatta ayet verisi
 * @param int|null $ayetNo  (Opsiyonel) üstte küçük bir ayet numarası rozeti göstermek için
 */
function kelime_meal_ciz(array $ayet, ?int $ayetNo = null): void
{
    kelime_meal_ust_ciz($ayet, $ayetNo);
    kelime_meal_liste_ciz($ayet);
}

/**
 * Bileşenin ÜST kısmı: Arapça tam metin + okunuş + genel meal.
 * İki sütunlu sayfa düzenlerinde "sol sütun" (ayet içeriği) için kullanılır.
 */
function kelime_meal_ust_ciz(array $ayet, ?int $ayetNo = null): void
{
    $kelimeler = $ayet['kelimeler'] ?? [];
    ?>
    <div class="km-kart km-kart-ust">

        <?php if ($ayetNo !== null): ?>
            <div style="font-size:.75rem;color:#9db3ac;margin-bottom:10px;letter-spacing:1px;">
                AYET <?= (int) $ayetNo ?>
            </div>
        <?php endif; ?>

        <!-- 1) Arapça metin (vurgulanacak kelimeler renkli) -->
        <div class="km-arapca">
            <?php foreach ($kelimeler as $i => $k): ?>
                <span
                    class="km-kelime<?= !empty($k['vurgu']) ? ' km-vurgulu' : '' ?>"
                    data-i="<?= (int) $i ?>"
                    <?php if (!empty($k['okunus'])): ?>data-okunus="<?= htmlspecialchars($k['okunus'], ENT_QUOTES, 'UTF-8') ?>"<?php endif; ?>
                ><?= htmlspecialchars($k['arapca'], ENT_QUOTES, 'UTF-8') ?></span>
            <?php endforeach; ?>
        </div>

        <!-- 2) Okunuş + genel meal -->
        <?php if (!empty($ayet['okunus'])): ?>
            <div class="km-okunus"><?= htmlspecialchars($ayet['okunus'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <?php if (!empty($ayet['meal'])): ?>
            <?php if (!empty($ayet['meal_grup_baslangic']) && !empty($ayet['meal_grup_bitis']) && (int) $ayet['meal_grup_bitis'] > (int) $ayet['meal_grup_baslangic']): ?>
                <div class="km-meal-grup-not">
                    &#128279; <?= (int) $ayet['meal_grup_baslangic'] ?>-<?= (int) $ayet['meal_grup_bitis'] ?>. âyetlerin ortak Diyanet meali
                </div>
            <?php endif; ?>
            <div class="km-meal sesli-oku-satiri" style="border-bottom:none;margin-bottom:0;padding-bottom:0;">
                <span class="sesli-oku-metin"><?= htmlspecialchars($ayet['meal'], ENT_QUOTES, 'UTF-8') ?></span>
                <button type="button" class="sesli-oku-dugme" aria-label="Sesli oku" title="Meali sesli oku">&#128266;</button>
            </div>
        <?php endif; ?>
    </div>
    <?php
}

/**
 * Bileşenin ALT kısmı: "KELİME MEAL" başlığı + kelime kelime numaralı liste.
 * İki sütunlu sayfa düzenlerinde "sağ sütun" için kullanılır.
 */
function kelime_meal_liste_ciz(array $ayet): void
{
    $kelimeler = $ayet['kelimeler'] ?? [];
    ?>
    <div class="km-kart km-kart-liste">
        <!-- KELİME MEAL başlığı + numaralı liste -->
        <div class="km-baslik">Kelime Meal</div>
        <ol class="km-liste">
            <?php foreach ($kelimeler as $i => $k): ?>
                <li data-i="<?= (int) $i ?>">
                    <span class="km-sira"><?= $i + 1 ?></span>
                    <span class="km-k-arapca"><?= htmlspecialchars($k['arapca'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php if (!empty($k['okunus'])): ?>
                        <span class="km-k-okunus">(<?= htmlspecialchars($k['okunus'], ENT_QUOTES, 'UTF-8') ?>)</span>
                    <?php endif; ?>
                    <span class="km-ayirac">:</span>
                    <span class="km-k-anlam"><?= htmlspecialchars($k['anlam'], ENT_QUOTES, 'UTF-8') ?></span>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
    <?php
    km_hover_betigi_bir_kere_yazdir();
}

/**
 * Arapça metindeki bir kelimenin üzerine gelince okunuşunu gösteren (CSS
 * tooltip ile) ve aynı anda alttaki "Kelime Meal" listesinde karşılık gelen
 * satırı vurgulayan (ve tam tersi: listede bir satırın üzerine gelince
 * yukarıdaki Arapça kelimeyi vurgulayan) küçük betik. Sayfada kelime_meal
 * bileşeni birden çok kez çağrılsa bile betik yalnızca BİR KERE yazılır.
 */
function km_hover_betigi_bir_kere_yazdir(): void
{
    static $yazildi = false;
    if ($yazildi) {
        return;
    }
    $yazildi = true;
    ?>
    <script>
      (function () {
        if (window.__kmHoverBaglandi) { return; }
        window.__kmHoverBaglandi = true;

        function kmVurguAyarla(i, aktifMi) {
          document.querySelectorAll('.km-kelime[data-i="' + i + '"]').forEach(function (el) {
            el.classList.toggle('km-aktif', aktifMi);
          });
          document.querySelectorAll('.km-liste li[data-i="' + i + '"]').forEach(function (el) {
            el.classList.toggle('km-aktif', aktifMi);
          });
        }

        document.addEventListener('mouseover', function (e) {
          var hedef = e.target.closest('.km-kelime[data-i], .km-liste li[data-i]');
          if (!hedef) { return; }
          kmVurguAyarla(hedef.dataset.i, true);
        });

        document.addEventListener('mouseout', function (e) {
          var hedef = e.target.closest('.km-kelime[data-i], .km-liste li[data-i]');
          if (!hedef) { return; }
          var iliskiliHedef = e.relatedTarget && e.relatedTarget.closest
            ? e.relatedTarget.closest('[data-i="' + hedef.dataset.i + '"]')
            : null;
          if (!iliskiliHedef) {
            kmVurguAyarla(hedef.dataset.i, false);
          }
        });
      })();
    </script>
    <?php
}

/**
 * Veritabanındaki `ayetler` + `ayet_kelimeleri` tablolarından tek bir ayetin
 * verisini kelime_meal_ciz() için uygun diziye çevirir.
 *
 * Örnek kullanım:
 *   require_once __DIR__ . '/../../ayarlar/veritabani_baglanti.php';
 *   $pdo = veritabani_baglan();
 *   $veri = kelime_meal_veritabanindan_hazirla($pdo, $ayetId);
 *   if ($veri) kelime_meal_ciz($veri);
 *
 * 'vurgu' alanı otomatik olarak: Allah lafzı ve esma-i hüsna (Rahman, Rahim vb.)
 * geçen kelimelerde basit bir anahtar kelime eşleşmesiyle işaretlenir. Daha
 * hassas bir kontrol istersen `ayet_kelimeleri` tablosuna ayrı bir `vurgu`
 * sütunu ekleyip burada onu okuman yeterli olur.
 */
function kelime_meal_veritabanindan_hazirla(PDO $pdo, int $ayetId): ?array
{
    $ayetSorgu = $pdo->prepare('SELECT transkripsiyon, meal FROM ayetler WHERE id = ?');
    $ayetSorgu->execute([$ayetId]);
    $ayet = $ayetSorgu->fetch();
    if (!$ayet) {
        return null;
    }

    $kelimeSorgu = $pdo->prepare(
        'SELECT arapca, okunus, turkce_anlam FROM ayet_kelimeleri WHERE ayet_id = ? ORDER BY sira_no ASC'
    );
    $kelimeSorgu->execute([$ayetId]);

    $vurguluAnahtarlar = ['اللَّه', 'الرَّحْمَٰن', 'الرَّحِيم', 'رَبّ'];

    $kelimeler = [];
    foreach ($kelimeSorgu->fetchAll() as $satir) {
        $vurgu = false;
        foreach ($vurguluAnahtarlar as $anahtar) {
            if (mb_strpos($satir['arapca'], $anahtar, 0, 'UTF-8') !== false) {
                $vurgu = true;
                break;
            }
        }
        $kelimeler[] = [
            'arapca' => $satir['arapca'],
            'okunus' => $satir['okunus'],
            'anlam'  => $satir['turkce_anlam'],
            'vurgu'  => $vurgu,
        ];
    }

    return [
        'okunus'    => $ayet['transkripsiyon'],
        'meal'      => $ayet['meal'],
        'kelimeler' => $kelimeler,
    ];
}
