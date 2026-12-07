<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';

$pdo = veritabani_baglan();
$benim_id = (int) ($_SESSION['kullanici_id'] ?? 0);

if (!$benim_id || !(kullanici_admin_mi($pdo, $benim_id) || moderator_yetkisi_var_mi($pdo, $benim_id, 'kullanici_gecmisi_gorme'))) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}

$hedef_id = (int) ($_GET['id'] ?? 0);

$hedefStmt = $pdo->prepare('SELECT id, kullanici_adi, avatar_url FROM kullanicilar WHERE id = ? LIMIT 1');
$hedefStmt->execute([$hedef_id]);
$hedef = $hedefStmt->fetch();

if (!$hedef) {
    header('Location: ' . url('yonetim/kullanicilar.php'));
    exit;
}

$oge_listesi = [];

$sorulariStmt = $pdo->prepare('SELECT id, baslik, icerik, olusturma_tarihi FROM sorular WHERE kullanici_id = ? ORDER BY olusturma_tarihi DESC LIMIT 100');
$sorulariStmt->execute([$hedef_id]);
foreach ($sorulariStmt->fetchAll() as $s) {
    $oge_listesi[] = [
        'tip' => 'soru',
        'tarih' => $s['olusturma_tarihi'],
        'baslik' => $s['baslik'],
        'metin' => $s['icerik'],
        'link' => url('sosyal-alan/soru_detay.php?id=' . (int) $s['id']),
    ];
}

$cevaplariStmt = $pdo->prepare(
    'SELECT c.id, c.icerik, c.olusturma_tarihi, c.soru_id, s.baslik AS soru_baslik FROM cevaplar c
     JOIN sorular s ON s.id = c.soru_id
     WHERE c.kullanici_id = ? ORDER BY c.olusturma_tarihi DESC LIMIT 100'
);
$cevaplariStmt->execute([$hedef_id]);
foreach ($cevaplariStmt->fetchAll() as $c) {
    $oge_listesi[] = [
        'tip' => 'cevap',
        'tarih' => $c['olusturma_tarihi'],
        'baslik' => $c['soru_baslik'] . ' sorusuna cevap',
        'metin' => $c['icerik'],
        'link' => url('sosyal-alan/soru_detay.php?id=' . (int) $c['soru_id']),
    ];
}

$yorumStmt = $pdo->prepare(
    'SELECT py.yorum, py.olusturma_tarihi, k.kullanici_adi AS profil_sahibi_adi FROM profil_yorumlari py
     JOIN kullanicilar k ON k.id = py.profil_sahibi_id
     WHERE py.yazan_id = ? ORDER BY py.olusturma_tarihi DESC LIMIT 100'
);
$yorumStmt->execute([$hedef_id]);
foreach ($yorumStmt->fetchAll() as $y) {
    $oge_listesi[] = [
        'tip' => 'yorum',
        'tarih' => $y['olusturma_tarihi'],
        'baslik' => guvenli($y['profil_sahibi_adi']) . ' adlı kullanıcının profiline yorum',
        'metin' => $y['yorum'],
        'link' => url('sayfalar/profil.php?k=' . urlencode($y['profil_sahibi_adi'])),
    ];
}

usort($oge_listesi, static fn (array $a, array $b): int => strtotime((string) $b['tarih']) <=> strtotime((string) $a['tarih']));
$oge_listesi = array_slice($oge_listesi, 0, 150);

$tip_etiketleri = [
    'soru'  => ['Soru sordu', '💬'],
    'cevap' => ['Cevap verdi', '💭'],
    'yorum' => ['Yorum yazdı', '📝'],
];

$aktif_sayfa = '';
$sayfa_basligi = $hedef['kullanici_adi'] . ' — İçerik Geçmişi';
require __DIR__ . '/../dahil/sayfa_basi.php';
?>
<style>
.kig-sahne{max-width:820px;margin:0 auto;padding:40px 20px 64px;}
.kig-geri{display:inline-block;margin-bottom:16px;font-size:.86rem;color:var(--renk-metin-soluk);font-weight:600;text-decoration:none;}
.kig-ust{display:flex;align-items:center;gap:14px;margin-bottom:24px;}
.kig-av{width:52px;height:52px;border-radius:50%;background:var(--renk-vurgu-acik);color:var(--renk-vurgu-koyu);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:1.2rem;flex-shrink:0;overflow:hidden;}
.kig-av img{width:100%;height:100%;object-fit:cover;}
.kig-ust h1{margin:0 0 3px;font-size:1.3rem;}
.kig-ust p{margin:0;color:var(--renk-metin-soluk);font-size:.86rem;}
.kig-kart{background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:16px;box-shadow:var(--golge);padding:8px 20px;}
.kig-satir{display:block;padding:13px 0;border-bottom:1px solid var(--renk-kenar);text-decoration:none;color:inherit;}
.kig-satir:last-child{border-bottom:none;}
.kig-satir:hover .kig-baslik{color:var(--renk-vurgu);}
.kig-ust-satir{display:flex;align-items:center;gap:8px;margin-bottom:4px;}
.kig-tip{font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.03em;color:var(--renk-metin-soluk);}
.kig-tarih{font-size:.74rem;color:var(--renk-metin-soluk);margin-left:auto;white-space:nowrap;}
.kig-baslik{font-weight:700;font-size:.88rem;}
.kig-metin{font-size:.82rem;color:var(--renk-metin-soluk);margin-top:3px;overflow:hidden;text-overflow:ellipsis;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;}
.kig-bos{text-align:center;padding:48px 20px;color:var(--renk-metin-soluk);font-size:.92rem;}
</style>

<div class="kig-sahne">
  <a class="kig-geri" href="<?= url('yonetim/kullanicilar.php') ?>">&larr; Kullanıcılar</a>
  <div class="kig-ust">
    <div class="kig-av"><?php if (!empty($hedef['avatar_url'])): ?><img src="<?= guvenli($hedef['avatar_url']) ?>" alt=""><?php else: ?><?= guvenli(mb_strtoupper(mb_substr($hedef['kullanici_adi'], 0, 1, 'UTF-8'), 'UTF-8')) ?><?php endif; ?></div>
    <div>
      <h1><?= guvenli($hedef['kullanici_adi']) ?> — İçerik Geçmişi</h1>
      <p>Sorduğu sorular, verdiği cevaplar ve yazdığı profil yorumları — tek yerde (en fazla son 150 kayıt).</p>
    </div>
  </div>

  <div class="kig-kart">
    <?php if (!$oge_listesi): ?>
      <div class="kig-bos">Bu kullanıcının henüz forumda veya profillerde bir içeriği yok.</div>
    <?php endif; ?>
    <?php foreach ($oge_listesi as $o):
      $bilgi = $tip_etiketleri[$o['tip']];
    ?>
      <a class="kig-satir" href="<?= $o['link'] ?>" target="_blank">
        <div class="kig-ust-satir">
          <span class="kig-tip"><?= $bilgi[1] ?> <?= $bilgi[0] ?></span>
          <span class="kig-tarih"><?= guvenli(date('d.m.Y H:i', strtotime((string) $o['tarih']))) ?></span>
        </div>
        <div class="kig-baslik"><?= guvenli((string) $o['baslik']) ?></div>
        <?php if (!empty($o['metin'])): ?><div class="kig-metin"><?= guvenli(mb_substr((string) $o['metin'], 0, 200)) ?></div><?php endif; ?>
      </a>
    <?php endforeach; ?>
  </div>
</div>
<?php require __DIR__ . '/../dahil/sayfa_sonu.php'; ?>
