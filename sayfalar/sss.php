<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';

$aktif_sayfa = '';
$sayfa_basligi = 'Sık Sorulan Sorular';
$sayfa_aciklama = guvenli(SITE_ADI) . ' hakkında sık sorulan sorular: kaynaklar, üyelik, forum ve gizlilik.';

$sorular = [
    [
        'Bu site nedir, kim hazırlıyor?',
        guvenli(SITE_ADI) . ', Kur\'an-ı Kerîm, hadis-i şerifler, tefsirler ve âlim görüşlerini kaynağı belli '
        . 'şekilde bir araya getiren ücretsiz bir dijital kütüphane projesidir. Daha fazla bilgi için '
        . '<a href="' . url('sayfalar/hakkimizda.php') . '">Hakkımızda</a> sayfasına bakabilirsiniz.',
    ],
    [
        'Kur\'an meali ve tefsirleri hangi kaynaklardan alınıyor?',
        'Meal metninde Diyanet İşleri Başkanlığı meali esas alınmıştır. Tefsir bölümünde Taberî ve '
        . 'İbn Kesîr başta olmak üzere klasik tefsir kaynaklarının özetlenmiş, kendi cümlelerimizle '
        . 'yazılmış paraphrase\'leri yer alır; bunlar birebir tercüme değildir.',
    ],
    [
        'Hadislerin sahih mi zayıf mı olduğunu nasıl anlarım?',
        'Her hadis sayfasında kaynağı (Kütüb-i Sitte eserlerinden hangisi olduğu), hadis numarası ve '
        . 'bir sıhhat/derece rozeti gösterilir. Mehdî ve kıyamet alâmetleriyle ilgili rivayetler ise, daha '
        . 'ayrıntılı bir derecelendirmeyle, ayrı bir '
        . '<a href="' . url('sayfalar/mehdiyet/index.php') . '">Mehdiyet Özel Bölümü</a>\'nde ele alınır.',
    ],
    [
        'Üye olmadan siteyi kullanabilir miyim?',
        'Kur\'an, hadis, tefsir, âlim ve râvi içeriklerini üye olmadan okuyabilirsiniz. Foruma soru/cevap '
        . 'yazmak ve puan/rütbe sistemine katılmak için ücretsiz bir üyelik gereklidir.',
    ],
    [
        'Forumda nasıl soru sorarım?',
        'Giriş yaptıktan sonra Forum sekmesinden yeni bir soru açabilir, kategorisini seçebilir ve diğer '
        . 'üyelerin sorularına cevap yazabilirsiniz. Toplum kurallarına aykırı içerikler moderatörler '
        . 'tarafından incelenir.',
    ],
    [
        'İçerikte bir hata veya eksiklik fark ettim, ne yapmalıyım?',
        'Birçok sayfada bir "hata bildir" seçeneği bulunur; ayrıca her zaman '
        . '<a href="' . url('sayfalar/iletisim.php') . '">İletişim</a> sayfasından bize yazabilirsiniz. '
        . 'Bildirimleriniz ilgili ekip tarafından değerlendirilir.',
    ],
    [
        'Şifremi unuttum, ne yapmalıyım?',
        'Şu anda şifre sıfırlamayı kendi kendinize yapabileceğiniz bir sayfa bulunmuyor. Hesabınızın '
        . 'kullanıcı adını belirterek <a href="' . url('sayfalar/iletisim.php') . '">İletişim</a> sayfasından '
        . 'bize ulaşırsanız, kimliğinizi doğruladıktan sonra yardımcı oluruz.',
    ],
    [
        'Hesabımın silinmesini istiyorum, mümkün mü?',
        'Evet. <a href="' . url('sayfalar/iletisim.php') . '">İletişim</a> sayfasından talepte '
        . 'bulunmanız yeterli; KVKK kapsamındaki haklarınız hakkında '
        . '<a href="' . url('sayfalar/gizlilik.php') . '">Gizlilik ve KVKK</a> sayfamızda bilgi bulabilirsiniz.',
    ],
    [
        'Site ücretsiz mi, reklam var mı?',
        'Evet, site tamamen ücretsizdir ve şu an reklam içermemektedir.',
    ],
];

require __DIR__ . '/../dahil/sayfa_basi.php';
?>
<style>
.sss-liste{display:flex;flex-direction:column;gap:10px;}
.sss-ogesi{background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:12px;padding:4px 20px;box-shadow:var(--golge);}
.sss-ogesi summary{cursor:pointer;padding:16px 0;font-weight:700;font-size:.96rem;list-style:none;display:flex;justify-content:space-between;align-items:center;gap:12px;}
.sss-ogesi summary::-webkit-details-marker{display:none;}
.sss-ogesi summary::after{content:'+';font-size:1.3rem;font-weight:400;color:var(--renk-vurgu);flex-shrink:0;transition:transform .15s;}
.sss-ogesi[open] summary::after{transform:rotate(45deg);}
.sss-cevap{padding:0 0 18px;color:var(--renk-metin);font-size:.9rem;line-height:1.65;}
.sss-cevap a{color:var(--renk-vurgu-koyu);font-weight:600;}
[data-tema="koyu"] .sss-cevap a{color:var(--renk-vurgu);}
</style>
<div class="kapsayici" style="padding-top:28px;max-width:720px;">
  <div class="bolum-baslik">
    <h1>Sık Sorulan Sorular</h1>
    <div class="aciklama"><?= guvenli(SITE_ADI) ?> hakkında merak edilenler</div>
  </div>

  <div class="sss-liste">
    <?php foreach ($sorular as $i => [$soru, $cevap]): ?>
      <details class="sss-ogesi"<?= $i === 0 ? ' open' : '' ?>>
        <summary><?= guvenli($soru) ?></summary>
        <div class="sss-cevap"><?= $cevap ?></div>
      </details>
    <?php endforeach; ?>
  </div>

  <div class="uyari-kutusu" style="margin-top:22px;">
    Aradığınız cevabı bulamadıysanız <a href="<?= url('sayfalar/iletisim.php') ?>">bize yazabilirsiniz</a>.
  </div>
</div>
<?php require __DIR__ . '/../dahil/sayfa_sonu.php'; ?>
