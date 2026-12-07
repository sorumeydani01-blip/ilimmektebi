<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';
require_once __DIR__ . '/../dahil/sosyal_yardimci.php';

if (!isset($_SESSION['kullanici_id'])) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}

$pdo = veritabani_baglan();
$benim_id = (int) $_SESSION['kullanici_id'];
$kategoriler = forum_kategoriler($pdo);

$secili_kategori = (string) ($_GET['kategori'] ?? '');
if ($secili_kategori !== '' && !isset($kategoriler[$secili_kategori])) {
    $secili_kategori = '';
}
$secili_etiket = $secili_kategori === '' ? 'Tümü' : $kategoriler[$secili_kategori]['etiket'];
$secili_simge = $secili_kategori === '' ? '📂' : $kategoriler[$secili_kategori]['simge'];

// Forum içi arama: soru başlığı veya içeriğinde geçen kelimeye göre filtreler.
// Kategori filtresiyle birlikte de kullanılabilir (ikisi AND ile birleşir).
$arama_sorgusu = trim((string) ($_GET['q'] ?? ''));

$sql = 'SELECT s.*, k.kullanici_adi, k.avatar_url,
               (SELECT COUNT(*) FROM cevaplar c WHERE c.soru_id = s.id) AS cevap_sayisi
        FROM sorular s
        JOIN kullanicilar k ON k.id = s.kullanici_id';
$kosullar = ['s.silindi = 0'];
$params = [];
if ($secili_kategori !== '') {
    $kosullar[] = 's.kategori = ?';
    $params[] = $secili_kategori;
}
if ($arama_sorgusu !== '') {
    $kosullar[] = '(s.baslik LIKE ? OR s.icerik LIKE ?)';
    $params[] = '%' . $arama_sorgusu . '%';
    $params[] = '%' . $arama_sorgusu . '%';
}
if ($kosullar) {
    $sql .= ' WHERE ' . implode(' AND ', $kosullar);
}
$sql .= ' ORDER BY s.sabit DESC, s.olusturma_tarihi DESC LIMIT 50';
$ifade = $pdo->prepare($sql);
$ifade->execute($params);
$sorular = $ifade->fetchAll();

// Sağ sütun: kısa profil özeti (rütbe + sonraki rütbeye kalan puan).
$benim_kullanici = kullanici_getir_by_id($pdo, $benim_id);
$benim_rutbe = $benim_kullanici ? kullanici_rutbe_bilgisi($pdo, $benim_kullanici) : null;
$benim_puan = (int) ($benim_kullanici['puan'] ?? 0);
$siradaki_rutbe = null;
if ($benim_rutbe && $benim_rutbe['tip'] === 'normal') {
    $sIfade = $pdo->prepare('SELECT * FROM rutbeler WHERE min_puan > ? ORDER BY min_puan ASC LIMIT 1');
    $sIfade->execute([$benim_puan]);
    $siradaki_rutbe = $sIfade->fetch() ?: null;
}
$kalan_puan = $siradaki_rutbe ? max(0, (int) $siradaki_rutbe['min_puan'] - $benim_puan) : null;
$siradaki_etiket = $siradaki_rutbe ? ucwords(str_replace('_', ' ', (string) $siradaki_rutbe['isim'])) : null;
$benim_etiket_okunakli = $benim_rutbe ? ucwords(str_replace('_', ' ', (string) $benim_rutbe['etiket'])) : '';

// Sağ sütun: en çok puan kazananlar (liderlik tablosu) — günlük/haftalık/aylık/genel.
$lider_donemleri = ['gun' => 'Bugün', 'hafta' => 'Bu Hafta', 'ay' => 'Bu Ay', 'genel' => 'Genel'];
$secili_donem = (string) ($_GET['lider'] ?? 'genel');
if (!isset($lider_donemleri[$secili_donem])) {
    $secili_donem = 'genel';
}
$liderler = forum_lider_tablosu($pdo, $secili_donem, 10);

$aktif_sayfa = 'forum';
$sayfa_basligi = 'Sosyal Alan';
$sayfa_aciklama = 'Sorular, cevaplar ve topluluk tartışmaları.';
require __DIR__ . '/../dahil/sayfa_basi.php';
?>
<style>
.forum-sahne{max-width:1400px;margin:0 auto;padding:40px 20px 64px;}
.forum-ust{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:22px;}
.forum-ust h1{margin:0 0 4px;font-size:1.55rem;}
.forum-ust p{margin:0;color:var(--renk-metin-soluk);font-size:.9rem;}
.forum-soru-sor{display:inline-flex;align-items:center;gap:8px;padding:11px 20px;border-radius:999px;background:linear-gradient(135deg,var(--renk-vurgu),var(--renk-vurgu-koyu));color:#fff;font-weight:700;font-size:.88rem;text-decoration:none;box-shadow:0 6px 18px color-mix(in srgb,var(--renk-vurgu) 35%,transparent);white-space:nowrap;}

.forum-arama{display:flex;align-items:center;gap:10px;width:100%;padding:13px 18px;border-radius:999px;background:var(--renk-yuzey);border:1px solid var(--renk-kenar);color:var(--renk-metin-soluk);margin-bottom:18px;transition:border-color .15s,box-shadow .15s;}
.forum-arama:focus-within{border-color:var(--renk-vurgu);box-shadow:0 0 0 3px color-mix(in srgb,var(--renk-vurgu) 16%,transparent);}
.forum-arama svg{flex-shrink:0;}
.forum-arama input{flex:1;min-width:0;border:none;background:none;color:var(--renk-metin);font-size:.92rem;font-family:inherit;outline:none;}
.forum-arama-temizle{flex-shrink:0;color:var(--renk-metin-soluk);font-weight:700;text-decoration:none;font-size:.9rem;padding:2px;}
.forum-arama-ozet{margin:-8px 0 14px;font-size:.84rem;color:var(--renk-metin-soluk);}
.forum-arama-ozet b{color:var(--renk-metin);}

.forum-govde{display:flex;gap:16px;align-items:flex-start;flex-wrap:wrap;}
.forum-ana{order:2;flex:1 1 380px;min-width:280px;}

/* Kategori filtresi: masaüstünde sol sabit sütun, telefonda açılır/kapanır menü */
.forum-kat-filtre{order:1;flex:0 0 172px;background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:16px;box-shadow:var(--golge);overflow:hidden;align-self:flex-start;}
.forum-kat-filtre summary{list-style:none;cursor:pointer;padding:14px 16px;font-weight:700;font-size:.9rem;display:flex;align-items:center;justify-content:space-between;gap:8px;user-select:none;}
.forum-kat-filtre summary::-webkit-details-marker{display:none;}
.forum-kat-filtre summary .fk-ok{font-size:.8rem;color:var(--renk-metin-soluk);transition:transform .15s;}
.forum-kat-filtre[open] summary .fk-ok{transform:rotate(180deg);}
.forum-kat-liste{display:flex;flex-direction:column;gap:3px;padding:4px 8px 10px;}
.forum-kat-satir{display:flex;align-items:center;gap:9px;padding:9px 11px;border-radius:10px;text-decoration:none;color:var(--renk-metin-soluk);font-weight:700;font-size:.85rem;}
.forum-kat-satir:hover{background:var(--renk-yuzey-alt);}
.forum-kat-satir.aktif{color:#fff;}
.forum-kat-satir .simge{font-size:1rem;}

@media (min-width:860px){
  .forum-kat-filtre summary{display:none;}
  .forum-kat-filtre .forum-kat-liste{display:flex !important;padding-top:10px;}
}
@media (max-width:859px){
  .forum-govde{display:block;}
  .forum-kat-filtre{width:100%;margin-bottom:18px;}
}

/* Sağ sütun: mini profil + liderlik tablosu */
.forum-yan{order:3;flex:0 0 228px;display:flex;flex-direction:column;gap:16px;}
.fy-kart{background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:16px;box-shadow:var(--golge);padding:18px;}
.fy-profil-ust{display:flex;align-items:center;gap:10px;margin-bottom:12px;text-decoration:none;color:inherit;}
.fy-av{width:42px;height:42px;border-radius:50%;background:var(--renk-vurgu-acik);color:var(--renk-vurgu-koyu);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:1rem;flex-shrink:0;overflow:hidden;}
.fy-av img{width:100%;height:100%;object-fit:cover;}
.fy-profil-ad{font-weight:700;font-size:.92rem;}
.fy-rutbe-rozet{display:inline-flex;align-items:center;gap:4px;font-size:.72rem;font-weight:700;padding:2px 9px;border-radius:999px;margin-top:3px;background:var(--renk-altin-acik);color:var(--renk-altin);}
.fy-puan-satir{display:flex;align-items:baseline;gap:6px;margin-bottom:8px;}
.fy-puan-satir b{font-size:1.3rem;color:var(--renk-vurgu);}
.fy-ilerleme-cubuk{height:7px;border-radius:999px;background:var(--renk-yuzey-alt);overflow:hidden;margin-bottom:7px;}
.fy-ilerleme-cubuk span{display:block;height:100%;background:linear-gradient(90deg,var(--renk-vurgu),var(--renk-altin));border-radius:999px;}
.fy-kalan-not{font-size:.76rem;color:var(--renk-metin-soluk);}
.fy-profil-link{display:block;text-align:center;margin-top:12px;font-size:.78rem;font-weight:700;color:var(--renk-vurgu);text-decoration:none;}

.fy-baslik{font-size:.84rem;font-weight:700;margin:0 0 10px;display:flex;align-items:center;gap:6px;}
.fy-donem-sekme{display:flex;gap:4px;margin-bottom:12px;background:var(--renk-yuzey-alt);border-radius:10px;padding:3px;}
.fy-donem-dugme{flex:1;text-align:center;padding:6px 4px;border-radius:8px;font-size:.72rem;font-weight:700;text-decoration:none;color:var(--renk-metin-soluk);}
.fy-donem-dugme.aktif{background:var(--renk-vurgu);color:#fff;}
.fy-lider-bos{font-size:.78rem;color:var(--renk-metin-soluk);text-align:center;padding:10px 0;}

.fy-lider-satir{display:flex;align-items:center;gap:9px;padding:7px 4px;border-bottom:1px solid var(--renk-kenar);border-radius:8px;transition:background .12s;}
.fy-lider-satir:last-child{border-bottom:none;}
.fy-lider-satir:hover{background:var(--renk-yuzey-alt);}
.fy-lider-satir.top3{padding:9px 7px;margin-bottom:3px;border-bottom:none;}
.fy-lider-tikla{display:flex;align-items:center;gap:9px;flex:1;min-width:0;text-decoration:none;color:inherit;}
.fy-lider-satir.ilk1{background:linear-gradient(135deg,color-mix(in srgb,var(--renk-altin) 16%,transparent),transparent);}
.fy-lider-satir.ilk2{background:linear-gradient(135deg,color-mix(in srgb,#8a94a6 18%,transparent),transparent);}
.fy-lider-satir.ilk3{background:linear-gradient(135deg,color-mix(in srgb,#b8743a 16%,transparent),transparent);}

.fy-lider-madalya{width:20px;text-align:center;font-size:1rem;flex-shrink:0;}
.fy-lider-sira-no{width:20px;text-align:center;font-weight:700;font-size:.8rem;color:var(--renk-metin-soluk);flex-shrink:0;}

.fy-lider-av{width:27px;height:27px;border-radius:50%;background:var(--renk-hasen);opacity:.85;color:#fff;display:flex;align-items:center;justify-content:center;font-size:.7rem;font-weight:700;flex-shrink:0;overflow:hidden;}
.fy-lider-av img{width:100%;height:100%;object-fit:cover;}
.fy-lider-av.top3{width:33px;height:33px;font-size:.78rem;opacity:1;box-shadow:0 0 0 2px var(--renk-yuzey),0 0 0 4px var(--halka-rengi,var(--renk-vurgu));}
.ilk1 .fy-lider-av{--halka-rengi:var(--renk-altin);}
.ilk2 .fy-lider-av{--halka-rengi:#8a94a6;}
.ilk3 .fy-lider-av{--halka-rengi:#b8743a;}

.fy-lider-gov{flex:1;min-width:0;display:flex;flex-direction:column;gap:2px;}
.fy-lider-ad{font-size:.82rem;font-weight:700;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--renk-metin);}
.fy-lider-ad.ben{color:var(--renk-vurgu);}
.fy-lider-rutbe-cip{display:inline-flex;align-items:center;gap:3px;font-size:.62rem;font-weight:700;padding:1px 7px;border-radius:999px;background:var(--renk-altin-acik);color:var(--renk-altin);width:fit-content;}
.fy-lider-puan{font-size:.8rem;font-weight:700;color:var(--renk-metin-soluk);flex-shrink:0;}
.fy-lider-satir.top3 .fy-lider-puan{color:var(--renk-metin);}
.fy-lider-puan small{font-size:.66rem;font-weight:600;}

@media (max-width:1079px) and (min-width:860px){.forum-yan{flex-basis:205px;}.forum-kat-filtre{flex-basis:158px;}}

.soru-listesi{display:flex;flex-direction:column;gap:12px;}
.soru-satir{display:block;padding:19px 22px;text-decoration:none;color:inherit;background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:16px;box-shadow:var(--golge);transition:transform .14s,box-shadow .14s,border-color .14s;position:relative;overflow:hidden;}
.soru-tam-tikla{position:absolute;inset:0;z-index:0;}
.soru-satir::before{content:"";position:absolute;left:0;top:0;bottom:0;width:4px;background:var(--renk-kat-vurgu,var(--renk-vurgu));opacity:0;transition:opacity .14s;}
.soru-satir:hover{transform:translateY(-2px);box-shadow:var(--golge-belirgin);border-color:color-mix(in srgb,var(--renk-vurgu) 25%,var(--renk-kenar));}
.soru-satir:hover::before{opacity:1;}
.soru-ust-satir{display:flex;align-items:center;gap:8px;margin-bottom:9px;flex-wrap:wrap;}
.soru-kategori-rozet{display:inline-flex;align-items:center;gap:4px;font-size:.7rem;font-weight:700;padding:4px 11px;border-radius:999px;color:#fff;box-shadow:0 2px 6px rgba(0,0,0,.12);}
.soru-tarih{font-size:.73rem;color:var(--renk-metin-soluk);margin-left:auto;}
.soru-baslik{font-size:1.04rem;font-weight:700;margin:0 0 7px;letter-spacing:-.01em;}
.soru-ozet{font-size:.87rem;color:var(--renk-metin-soluk);line-height:1.55;margin-bottom:12px;
  display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;}
.soru-alt-satir{display:flex;align-items:center;gap:14px;font-size:.78rem;color:var(--renk-metin-soluk);padding-top:10px;border-top:1px solid var(--renk-kenar);}
.soru-alt-satir b{color:var(--renk-metin);}
.soru-yazan{display:inline-flex;align-items:center;gap:6px;text-decoration:none;color:inherit;position:relative;z-index:1;}
.soru-yazan:hover b{color:var(--renk-vurgu);}
.soru-yazan .av{width:20px;height:20px;border-radius:50%;background:var(--renk-vurgu-acik);color:var(--renk-vurgu-koyu);display:flex;align-items:center;justify-content:center;font-size:.62rem;font-weight:700;flex-shrink:0;overflow:hidden;}
.soru-yazan .av img{width:100%;height:100%;object-fit:cover;}
.forum-bos{text-align:center;padding:56px 20px;color:var(--renk-metin-soluk);background:var(--renk-yuzey);border:1px dashed var(--renk-kenar);border-radius:16px;}
.forum-bos .simge{font-size:2.2rem;margin-bottom:10px;}
</style>

<div class="forum-sahne">
  <div class="forum-ust">
    <div>
      <h1>💬 Sosyal Alan</h1>
      <p>Sorular, cevaplar ve topluluk tartışmaları.</p>
    </div>
    <a class="forum-soru-sor" href="<?= url('sosyal-alan/soru_ekle.php') ?>">➕ Soru Sor</a>
  </div>

  <form class="forum-arama" method="get" action="<?= url('sosyal-alan/index.php') ?>" data-canli-arama-form-forum data-api="<?= url('sosyal-alan/soru_arama_api.php') ?>" data-kategori="<?= guvenli($secili_kategori) ?>">
    <?php if ($secili_kategori !== ''): ?><input type="hidden" name="kategori" value="<?= guvenli($secili_kategori) ?>"><?php endif; ?>
    <?php if ($secili_donem !== 'genel'): ?><input type="hidden" name="lider" value="<?= guvenli($secili_donem) ?>"><?php endif; ?>
    <?= ikon('search', 16) ?>
    <input type="text" name="q" value="<?= guvenli($arama_sorgusu) ?>" placeholder="Soru ara..." autocomplete="off">
    <?php if ($arama_sorgusu !== ''): ?>
      <a class="forum-arama-temizle" href="<?= url('sosyal-alan/index.php' . ($secili_kategori !== '' ? '?kategori=' . $secili_kategori : '')) ?>" title="Aramayı temizle">✕</a>
    <?php endif; ?>
  </form>

  <div data-forum-arama-ozet>
  <?php if ($arama_sorgusu !== ''): ?>
    <div class="forum-arama-ozet">🔎 "<b><?= guvenli($arama_sorgusu) ?></b>" için <b><?= count($sorular) ?></b> sonuç bulundu.</div>
  <?php endif; ?>
  </div>

  <div class="forum-govde">
    <details class="forum-kat-filtre js-duyarli-acilir">
      <summary>
        <span><?= $secili_simge ?> <?= guvenli($secili_etiket) ?></span>
        <span class="fk-ok">▾</span>
      </summary>
      <nav class="forum-kat-liste">
        <?php $lider_ek = $secili_donem !== 'genel' ? '&lider=' . $secili_donem : ''; ?>
        <a class="forum-kat-satir <?= $secili_kategori === '' ? 'aktif' : '' ?>" style="<?= $secili_kategori === '' ? 'background:var(--renk-vurgu);' : '' ?>" href="<?= url('sosyal-alan/index.php' . ($lider_ek !== '' ? '?' . ltrim($lider_ek, '&') : '')) ?>"><span class="simge">📂</span> Tümü</a>
        <?php foreach ($kategoriler as $kod => $k): ?>
          <a class="forum-kat-satir <?= $secili_kategori === $kod ? 'aktif' : '' ?>" style="<?= $secili_kategori === $kod ? 'background:' . forum_kategori_renk_css($k['renk']) . ';' : '' ?>" href="<?= url('sosyal-alan/index.php?kategori=' . $kod . $lider_ek) ?>"><span class="simge"><?= $k['simge'] ?></span> <?= guvenli($k['etiket']) ?></a>
        <?php endforeach; ?>
      </nav>
    </details>

    <div class="forum-ana" data-forum-canli-sonuc>
      <?php if ($sorular): ?>
        <div class="soru-listesi">
          <?php foreach ($sorular as $s): $kat = forum_kategori_bilgisi($pdo, $s['kategori']); ?>
            <div class="soru-satir" style="--renk-kat-vurgu:<?= forum_kategori_renk_css($kat['renk']) ?>;">
              <a class="soru-tam-tikla" href="<?= url('sosyal-alan/soru_detay.php?id=' . (int) $s['id']) ?>" aria-label="<?= guvenli($s['baslik']) ?>"></a>
              <div class="soru-ust-satir">
                <span class="soru-kategori-rozet" style="background:<?= forum_kategori_renk_css($kat['renk']) ?>;"><?= $kat['simge'] ?> <?= guvenli($kat['etiket']) ?></span>
                <?php if (!empty($s['sabit'])): ?><span class="soru-kategori-rozet" style="background:var(--renk-altin);" title="Sabitlenmiş soru">📌 Sabit</span><?php endif; ?>
                <?php if (!empty($s['kilitli'])): ?><span class="soru-kategori-rozet" style="background:var(--renk-metin-soluk);" title="Kilitli — yeni cevap alınmıyor">🔒 Kilitli</span><?php endif; ?>
                <span class="soru-tarih"><?= guvenli(date('d.m.Y H:i', strtotime((string) $s['olusturma_tarihi']))) ?></span>
              </div>
              <h3 class="soru-baslik"><?= guvenli($s['baslik']) ?></h3>
              <div class="soru-ozet"><?= guvenli(mb_substr((string) $s['icerik'], 0, 220)) ?></div>
              <div class="soru-alt-satir">
                <a class="soru-yazan" href="<?= url('sayfalar/profil.php?k=' . urlencode($s['kullanici_adi'])) ?>">
                  <span class="av">
                    <?php if (!empty($s['avatar_url'])): ?><img src="<?= guvenli($s['avatar_url']) ?>" alt=""><?php else: ?><?= guvenli(mb_strtoupper(mb_substr($s['kullanici_adi'], 0, 1, 'UTF-8'), 'UTF-8')) ?><?php endif; ?>
                  </span>
                  <b><?= guvenli($s['kullanici_adi']) ?></b>
                </a>
                <span style="margin-left:auto;">💬 <b><?= (int) $s['cevap_sayisi'] ?>/3</b> cevap</span>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="forum-bos">
          <div class="simge">🕊️</div>
          <?= $secili_kategori !== '' ? 'Bu kategoride henüz soru yok.' : 'Henüz hiç soru yok. İlk soruyu sen sor!' ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="forum-yan">
      <?php if ($benim_kullanici && $benim_rutbe): ?>
        <div class="fy-kart">
          <a class="fy-profil-ust" href="<?= url('sayfalar/profil.php') ?>">
            <div class="fy-av">
              <?php if (!empty($benim_kullanici['avatar_url'])): ?>
                <img src="<?= guvenli($benim_kullanici['avatar_url']) ?>" alt="">
              <?php else: ?>
                <?= guvenli(mb_strtoupper(mb_substr($benim_kullanici['kullanici_adi'], 0, 1, 'UTF-8'), 'UTF-8')) ?>
              <?php endif; ?>
            </div>
            <div>
              <div class="fy-profil-ad"><?= guvenli($benim_kullanici['kullanici_adi']) ?></div>
              <span class="fy-rutbe-rozet"><?= $benim_rutbe['simge'] ?> <?= guvenli($benim_etiket_okunakli) ?></span>
            </div>
          </a>
          <div class="fy-puan-satir"><b><?= $benim_puan ?></b> <span style="font-size:.8rem;color:var(--renk-metin-soluk);">puan</span></div>
          <?php if ($benim_rutbe['tip'] === 'normal' && $kalan_puan !== null): ?>
            <?php
              $taban = $siradaki_rutbe ? max(1, (int) $siradaki_rutbe['min_puan']) : 1;
              $yuzde = min(100, (int) round(($benim_puan / $taban) * 100));
            ?>
            <div class="fy-ilerleme-cubuk"><span style="width:<?= $yuzde ?>%;"></span></div>
            <div class="fy-kalan-not"><?= guvenli($siradaki_etiket) ?> rütbesine <b><?= $kalan_puan ?></b> puan kaldı.</div>
          <?php elseif ($benim_rutbe['tip'] === 'normal'): ?>
            <div class="fy-kalan-not">🎉 En üst rütbedesin!</div>
          <?php endif; ?>
          <a class="fy-profil-link" href="<?= url('sayfalar/profil.php') ?>">Profilimi Gör →</a>
        </div>
      <?php endif; ?>

      <div class="fy-kart">
        <h3 class="fy-baslik">🏆 En Çok Puan Kazananlar</h3>
        <div class="fy-donem-sekme">
          <?php foreach ($lider_donemleri as $dkod => $detiket): ?>
            <a class="fy-donem-dugme <?= $secili_donem === $dkod ? 'aktif' : '' ?>" href="<?= url('sosyal-alan/index.php' . ($secili_kategori !== '' ? '?kategori=' . $secili_kategori . '&' : '?') . 'lider=' . $dkod) ?>"><?= guvenli($detiket) ?></a>
          <?php endforeach; ?>
        </div>
        <?php if ($liderler): ?>
          <?php foreach ($liderler as $i => $l):
              $sira = $i + 1;
              $benMiyim = (int) $l['id'] === $benim_id;
              $topMu = $sira <= 3;
              $siraSinif = $sira === 1 ? 'ilk1' : ($sira === 2 ? 'ilk2' : ($sira === 3 ? 'ilk3' : ''));
              $lRutbeEtiket = null;
              $lRutbeSimge = null;
              if ($topMu) {
                  $lRutbe = kullanici_rutbe_bilgisi($pdo, $l);
                  $lRutbeEtiket = ucwords(str_replace('_', ' ', (string) $lRutbe['etiket']));
                  $lRutbeSimge = $lRutbe['simge'];
              }
          ?>
            <div class="fy-lider-satir <?= $topMu ? 'top3 ' . $siraSinif : '' ?>">
              <?php if ($topMu): ?>
                <span class="fy-lider-madalya"><?= ['🥇','🥈','🥉'][$sira - 1] ?></span>
              <?php else: ?>
                <span class="fy-lider-sira-no"><?= $sira ?></span>
              <?php endif; ?>
              <a class="fy-lider-tikla" href="<?= url('sayfalar/profil.php?k=' . urlencode($l['kullanici_adi'])) ?>">
                <div class="fy-lider-av <?= $topMu ? 'top3' : '' ?>">
                  <?php if (!empty($l['avatar_url'])): ?>
                    <img src="<?= guvenli($l['avatar_url']) ?>" alt="">
                  <?php else: ?>
                    <?= guvenli(mb_strtoupper(mb_substr($l['kullanici_adi'], 0, 1, 'UTF-8'), 'UTF-8')) ?>
                  <?php endif; ?>
                </div>
                <div class="fy-lider-gov">
                  <span class="fy-lider-ad <?= $benMiyim ? 'ben' : '' ?>"><?= guvenli($l['kullanici_adi']) ?></span>
                  <?php if ($topMu): ?><span class="fy-lider-rutbe-cip"><?= $lRutbeSimge ?> <?= guvenli($lRutbeEtiket) ?></span><?php endif; ?>
                </div>
              </a>
              <span class="fy-lider-puan"><?= (int) $l['donem_puani'] ?> <small>pn</small></span>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="fy-lider-bos">Bu dönemde henüz puan kazanan yok.</div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<script>
(function(){
  document.querySelectorAll('details.js-duyarli-acilir').forEach(function(d){
    function ayarla(){ d.open = window.innerWidth >= 860; }
    ayarla();
    window.addEventListener('resize', ayarla);
  });
})();
</script>
<?php require __DIR__ . '/../dahil/sayfa_sonu.php'; ?>
