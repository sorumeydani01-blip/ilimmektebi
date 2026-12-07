<?php
/**
 * "Kelime Meal" bileşeninin canlı örneği.
 * Bu sayfayı tarayıcıda açarak bileşenin görünümünü test edebilirsin:
 *   http://localhost/islamokulu/sayfalar/kuran/kelime_meal_demo.php
 *
 * Gerçek kullanımda bu veriler veritabanından
 * kelime_meal_veritabanindan_hazirla() ile çekilir (bkz. dahil/bilesenler/kelime_meal.php).
 */
require_once __DIR__ . '/../../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../../dahil/bilesenler/kelime_meal.php';

$aktif_sayfa = 'kuran';
$sayfa_basligi = "Kelime Meal Bileşeni - Örnek";

require __DIR__ . '/../../dahil/sayfa_basi.php';

// Örnek veri: Fatiha Suresi, 1. Ayet (Besmele)
$ornek_ayet_1 = [
    'okunus' => 'Bismillâhir rahmânir rahîm',
    'meal'   => "Rahmân ve Rahîm olan Allah'ın adıyla.",
    'kelimeler' => [
        ['arapca' => 'بِسْمِ',        'okunus' => 'Bismi',     'anlam' => "adıyla",            'vurgu' => false],
        ['arapca' => 'اللَّهِ',       'okunus' => 'Allâhi',    'anlam' => "Allah'ın",           'vurgu' => true],
        ['arapca' => 'الرَّحْمَٰنِ',  'okunus' => 'Rahmâni',   'anlam' => 'Rahmân (çok merhametli) olan', 'vurgu' => true],
        ['arapca' => 'الرَّحِيمِ',    'okunus' => 'Rahîmi',    'anlam' => 'Rahîm (çok esirgeyen) olan',   'vurgu' => true],
    ],
];

// Örnek veri: Fatiha Suresi, 2. Ayet
$ornek_ayet_2 = [
    'okunus' => "El-hamdü lillâhi rabbil âlemîn",
    'meal'   => "Hamd, âlemlerin Rabbi Allah'a mahsustur.",
    'kelimeler' => [
        ['arapca' => 'الْحَمْدُ',   'okunus' => 'El-hamdü', 'anlam' => 'hamd / övgü',   'vurgu' => false],
        ['arapca' => 'لِلَّهِ',     'okunus' => 'lillâhi',  'anlam' => "Allah'a mahsustur", 'vurgu' => true],
        ['arapca' => 'رَبِّ',       'okunus' => 'rabbi',    'anlam' => 'Rabbidir',      'vurgu' => false],
        ['arapca' => 'الْعَالَمِينَ','okunus' => 'l-âlemîn', 'anlam' => 'âlemlerin',     'vurgu' => false],
    ],
];
?>

<div class="kapsayici" style="padding-top:28px;">
  <a class="geri-linki" href="<?= url('sayfalar/kuran/sureler.php') ?>">&larr; Sure listesine dön</a>
  <div class="bolum-baslik">
    <h2>"Kelime Meal" Bileşeni — Örnek</h2>
    <div class="aciklama">Fâtiha Sûresi, 1. ve 2. ayetler ile canlı gösterim</div>
  </div>

  <?php kelime_meal_ciz($ornek_ayet_1, 1); ?>
  <?php kelime_meal_ciz($ornek_ayet_2, 2); ?>

  <div class="kart" style="font-size:.85rem;color:var(--renk-metin-soluk);">
    Bu bileşeni kendi sayfalarında kullanmak için <code>dahil/bilesenler/kelime_meal.php</code>
    dosyasını include edip <code>kelime_meal_ciz($ayetVerisi)</code> fonksiyonunu çağırman yeterli.
    Veritabanından otomatik veri çekmek için aynı dosyadaki
    <code>kelime_meal_veritabanindan_hazirla()</code> fonksiyonuna bakabilirsin.
  </div>
</div>

<?php require __DIR__ . '/../../dahil/sayfa_sonu.php'; ?>
