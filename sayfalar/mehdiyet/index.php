<?php
require_once __DIR__ . '/../../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../../dahil/mehdiyet_yardimci.php';

$aktif_sayfa = 'mehdiyet';
$sayfa_basligi = 'Mehdiyet Özel Bölümü';
$sayfa_aciklama = 'Mehdi inancına dair rivayetlerin sıhhat durumuna göre (Sahih / Zayıf / Mevzu) ayrıştırılmış, kaynak odaklı akademik derleme.';

$pdo = veritabani_baglan();

$sayilar = $pdo->query(
    "SELECT derece, COUNT(*) AS adet FROM mehdiyet_hadisler GROUP BY derece"
)->fetchAll(PDO::FETCH_KEY_PAIR);

$siiSayisi = (int) $pdo->query(
    "SELECT COUNT(*) FROM mehdiyet_hadisler WHERE kaynak LIKE '%Şii%' OR degerlendiren_alim LIKE '%Şii%'"
)->fetchColumn();

$alimGorusSayisi = (int) $pdo->query('SELECT COUNT(*) FROM mehdiyet_alim_gorusleri')->fetchColumn();
$hurafeSayisi = (int) $pdo->query('SELECT COUNT(*) FROM mehdiyet_hurafeler')->fetchColumn();

require __DIR__ . '/../../dahil/sayfa_basi.php';
?>

<div class="kapsayici" style="padding-top:28px;">
  <div class="bolum-baslik">
    <h1>Mehdiyet Özel Bölümü</h1>
    <div class="aciklama">Rivayetlerin sıhhat durumuna göre ayrıştırıldığı, kaynak odaklı bir derleme</div>
  </div>

  <div class="uyari-kutusu">
    <b>Bu bölüm hakkında:</b> Mehdi inancına dair rivayetler, hadis usulü açısından farklı sıhhat
    derecelerine sahiptir. Aşağıdaki listeler bu rivayetleri <b>Sahih</b>, <b>Zayıf</b> ve
    <b>Mevzû (uydurma)</b> olarak ayrı ayrı sunar; her rivayetin yanında kaynağı ve ilgili
    muhaddislerin (hadis alimlerinin) değerlendirmesi belirtilmiştir. Şiî/İmâmî gelenekteki rivayetler
    ayrı bir gelenek olarak işaretlenmiş ve Sünni hadis değerlendirmesiyle karıştırılmamıştır. Halk
    arasında yaygın ama dinî bir kaynağı bulunmayan söylemler ise ayrıca "Yaygın Hurafeler" başlığı
    altında listelenmiştir. Amaç, konuyu duygusallıktan uzak, kaynağına dayalı ve dengeli biçimde
    sunmaktır.
  </div>

  <div class="modul-izgara">
    <a class="modul-kart" href="<?= url('sayfalar/mehdiyet/hadisler.php?derece=sahih') ?>">
      <span class="derece-rozet derece-sahih" style="margin-bottom:10px;display:inline-block;">Sahih</span>
      <h3>Sahih Hadisler</h3>
      <p>Senedi güvenilir bulunan, çoğunluk hadis alimlerince sahih/hasen kabul edilen rivayetler.</p>
      <span class="rozet"><?= (int) ($sayilar['Sahih'] ?? 0) ?> rivayet</span>
    </a>

    <a class="modul-kart" href="<?= url('sayfalar/mehdiyet/hadisler.php?derece=zayif') ?>">
      <span class="derece-rozet derece-zayif" style="margin-bottom:10px;display:inline-block;">Zayıf</span>
      <h3>Zayıf Hadisler</h3>
      <p>Senedinde zayıflık tespit edilmiş, tek başına delil olarak yeterli görülmeyen rivayetler
        (Şiî/İmâmî kaynaklı rivayetler de bu listede ayrı bir alt başlıkta işaretlenmiştir).</p>
      <span class="rozet"><?= (int) ($sayilar['Zayıf'] ?? 0) ?> rivayet<?= $siiSayisi ? ' (' . $siiSayisi . ' Şiî kaynaklı)' : '' ?></span>
    </a>

    <a class="modul-kart" href="<?= url('sayfalar/mehdiyet/hadisler.php?derece=mevzu') ?>">
      <span class="derece-rozet derece-mevzu" style="margin-bottom:10px;display:inline-block;">Mevzû</span>
      <h3>Uydurma (Mevzû) Hadisler</h3>
      <p>Senedi bulunmayan veya hadis alimlerince açıkça uydurma/aslı yok kabul edilen anlatılar.</p>
      <span class="rozet"><?= (int) ($sayilar['Mevzu'] ?? 0) ?> rivayet</span>
    </a>

    <a class="modul-kart" href="<?= url('sayfalar/mehdiyet/alimler.php') ?>">
      <span style="font-size:1.6rem;margin-bottom:6px;display:block;">🖋️</span>
      <h3>Âlim Görüşleri</h3>
      <p>Klasik ve çağdaş âlimlerin Mehdi meselesine dair değerlendirme ve yaklaşımlarının özeti.</p>
      <span class="rozet"><?= $alimGorusSayisi ?> görüş</span>
    </a>
  </div>

  <div class="bolum-baslik" style="margin-top:36px;">
    <h2 style="font-size:1.1rem;">Yaygın Hurafeler</h2>
    <div class="aciklama">Halk arasında dolaşan ama dinî bir kaynağı bulunmayan söylemler</div>
  </div>
  <a class="kart" style="display:block;" href="<?= url('sayfalar/mehdiyet/hurafeler.php') ?>">
    <p style="margin:0;">Mehdi ile ilgili, hiçbir hadis veya âlim görüşüne dayanmayan, sadece halk
      kültüründe yaygınlaşmış <?= $hurafeSayisi ?> söylemi görüntülemek için tıklayın &rarr;</p>
  </a>
</div>

<?php require __DIR__ . '/../../dahil/sayfa_sonu.php'; ?>
