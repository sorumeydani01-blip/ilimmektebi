<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';
require_once __DIR__ . '/../dahil/sosyal_yardimci.php';

$pdo = veritabani_baglan();
$benim_id = (int) ($_SESSION['kullanici_id'] ?? 0);

$genel_sikayet_yetkisi_var_mi = moderator_yetkisi_var_mi($pdo, $benim_id, 'sikayet_yonetme');
$ayet_duzenleme_yetkisi_var_mi = kullanici_admin_mi($pdo, $benim_id) || moderator_yetkisi_var_mi($pdo, $benim_id, 'ayet_duzenleme');
$hadis_duzenleme_yetkisi_var_mi = kullanici_admin_mi($pdo, $benim_id) || moderator_yetkisi_var_mi($pdo, $benim_id, 'hadis_duzenleme');

// Genel şikayet yönetimi yetkisi olmayan ama SADECE ayet veya hadis düzenleme
// yetkisi olan biri de buraya girebilir — ama hangi şikayeti görebileceği aşağıda,
// içeriğin türü bilindikten sonra ayrıca kontrol edilir.
if (!$benim_id || !($genel_sikayet_yetkisi_var_mi || $ayet_duzenleme_yetkisi_var_mi || $hadis_duzenleme_yetkisi_var_mi)) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}

$sikayet_id = (int) ($_GET['id'] ?? 0);
$gomulu_mu = ($_GET['gomulu'] ?? '') === '1';

$ifade = $pdo->prepare(
    "SELECT s.*, k.kullanici_adi AS sikayet_eden_adi, ki.kullanici_adi AS inceleyen_adi, kc.kullanici_adi AS cozen_adi
     FROM sikayetler s
     JOIN kullanicilar k ON k.id = s.sikayet_eden_id
     LEFT JOIN kullanicilar ki ON ki.id = s.inceleyen_id
     LEFT JOIN kullanicilar kc ON kc.id = s.cozen_id
     WHERE s.id = ? LIMIT 1"
);
$ifade->execute([$sikayet_id]);
$s = $ifade->fetch();

if (!$s) {
    header('Location: ' . url('yonetim/index.php'));
    exit;
}

$benim_admin_mi = kullanici_admin_mi($pdo, $benim_id);
// Ayet/hadis şikayetlerinin kendi ayrı sayfası var — geri dönüş linkleri içerik
// türüne göre doğru listeye gitsin.
$geri_link = in_array($s['icerik_tipi'], ['ayet', 'hadis'], true)
    ? url('yonetim/icerik_sikayetleri.php')
    : url('yonetim/sikayetler.php');

// Sadece ayet/hadis düzenleme yetkisi olan biri (genel şikayet yönetme yetkisi
// olmadan) sadece kendi yetkisinin kapsadığı türdeki şikayetleri görebilir.
if (!$genel_sikayet_yetkisi_var_mi && !$benim_admin_mi) {
    $erisim_var_mi = ($s['icerik_tipi'] === 'ayet' && $ayet_duzenleme_yetkisi_var_mi)
        || ($s['icerik_tipi'] === 'hadis' && $hadis_duzenleme_yetkisi_var_mi);
    if (!$erisim_var_mi) {
        header('Location: ' . url('yonetim/index.php'));
        exit;
    }
}

// Bu şikayet başka bir moderatör tarafından incelemeye alınmışsa, admin olmayan
// biri bu sayfayı hiç göremesin (listede zaten gösterilmiyordu, doğrudan linkle
// gelme ihtimaline karşı burada da aynı kısıtlama uygulanıyor).
if ($s['durum'] === 'bekliyor' && !empty($s['inceleyen_id']) && (int) $s['inceleyen_id'] !== $benim_id && !$benim_admin_mi) {
    header('Location: ' . $geri_link);
    exit;
}

// Sayfayı açmak, bekleyen ve kimsenin incelemeye almadığı (ya da zaten benim
// incelemekte olduğum) bir şikayeti otomatik olarak "incelemeye almak" anlamına
// gelir — süresi yok, ben çözene/reddedene veya başka bir şey yapana kadar bende
// kalır. Admin, başkasının incelediği bir şikayete bakarken onu üzerine almaz.
if ($s['durum'] === 'bekliyor' && (empty($s['inceleyen_id']) || (int) $s['inceleyen_id'] === $benim_id)) {
    $pdo->prepare(
        "UPDATE sikayetler SET inceleyen_id = ?, inceleme_tarihi = NOW()
         WHERE id = ? AND durum = 'bekliyor' AND (inceleyen_id IS NULL OR inceleyen_id = ?)"
    )->execute([$benim_id, $sikayet_id, $benim_id]);
    $s['inceleyen_id'] = $benim_id;
}

$kendi_url = url('yonetim/sikayet_detay.php?id=' . $sikayet_id) . ($gomulu_mu ? '&gomulu=1' : '');
$forum_mod_mu = moderator_yetkisi_var_mi($pdo, $benim_id, 'forum_moderasyonu');
$baskasi_inceliyor_mu = !empty($s['inceleyen_id']) && (int) $s['inceleyen_id'] !== $benim_id;

// Şikayet edilen içeriğin TAM halini getir (önizleme değil — Task #53).
$icerik_tipi = $s['icerik_tipi'];
$icerik_id = (int) $s['icerik_id'];
$icerik = null;
$icerik_yazar_id = null;
$icerik_link = '#';

if ($icerik_tipi === 'ayet') {
    $q = $pdo->prepare(
        'SELECT a.*, su.isim_turkce, su.sira_no FROM ayetler a
         JOIN sureler su ON su.id = a.sure_id WHERE a.id = ? LIMIT 1'
    );
    $q->execute([$icerik_id]);
    $row = $q->fetch();
    if ($row) {
        $tq = $pdo->prepare(
            "SELECT at.aciklama, t.isim AS tefsir_isim FROM ayet_tefsirleri at
             JOIN tefsirler t ON t.id = at.tefsir_id WHERE at.ayet_id = ? ORDER BY t.isim ASC"
        );
        $tq->execute([$icerik_id]);
        $row['tefsirler'] = $tq->fetchAll();
        $icerik = $row;
        $icerik_link = url('sayfalar/kuran/ayet_detay.php?id=' . $icerik_id);
    }
} elseif ($icerik_tipi === 'hadis') {
    $q = $pdo->prepare(
        'SELECT h.*, hk.isim AS kaynak_isim FROM hadisler h
         JOIN hadis_kaynaklari hk ON hk.id = h.kaynak_id WHERE h.id = ? LIMIT 1'
    );
    $q->execute([$icerik_id]);
    $row = $q->fetch();
    if ($row) {
        $icerik = $row;
        $icerik_link = url('sayfalar/hadis/detay.php?id=' . $icerik_id);
    }
} elseif ($icerik_tipi === 'soru') {
    $q = $pdo->prepare(
        'SELECT so.*, k.kullanici_adi AS yazar_adi, k.avatar_url AS yazar_avatar,
                (SELECT COUNT(*) FROM cevaplar c WHERE c.soru_id = so.id) AS cevap_sayisi
         FROM sorular so JOIN kullanicilar k ON k.id = so.kullanici_id WHERE so.id = ? LIMIT 1'
    );
    $q->execute([$icerik_id]);
    $row = $q->fetch();
    if ($row) {
        $icerik = $row;
        $icerik_yazar_id = (int) $row['kullanici_id'];
        $icerik_link = url('sosyal-alan/soru_detay.php?id=' . $icerik_id);
    }
} elseif ($icerik_tipi === 'cevap') {
    $q = $pdo->prepare(
        'SELECT c.*, k.kullanici_adi AS yazar_adi, k.avatar_url AS yazar_avatar,
                so.baslik AS soru_baslik, so.id AS soru_id
         FROM cevaplar c
         JOIN kullanicilar k ON k.id = c.kullanici_id
         JOIN sorular so ON so.id = c.soru_id
         WHERE c.id = ? LIMIT 1'
    );
    $q->execute([$icerik_id]);
    $row = $q->fetch();
    if ($row) {
        $icerik = $row;
        $icerik_yazar_id = (int) $row['kullanici_id'];
        $icerik_link = url('sosyal-alan/soru_detay.php?id=' . (int) $row['soru_id']);
    }
} elseif ($icerik_tipi === 'kullanici') {
    $q = $pdo->prepare('SELECT * FROM kullanicilar WHERE id = ? LIMIT 1');
    $q->execute([$icerik_id]);
    $row = $q->fetch();
    if ($row) {
        $icerik = $row;
        $icerik_yazar_id = (int) $row['id'];
        $icerik_link = url('sayfalar/profil.php?k=' . urlencode($row['kullanici_adi']));
        $sayac = $pdo->prepare("SELECT COUNT(DISTINCT sikayet_eden_id) FROM sikayetler WHERE icerik_tipi = 'kullanici' AND icerik_id = ?");
        $sayac->execute([$icerik_id]);
        $icerik['toplam_sikayet_sayisi'] = (int) $sayac->fetchColumn();
    }
}

$icerik_korumali_mi = $icerik_yazar_id ? hedef_korumali_mi($pdo, $icerik_yazar_id, $benim_id) : false;

$hata = (string) ($_GET['hata'] ?? '');
$basarili = (string) ($_GET['basarili'] ?? '') === '1';
?>
<?php if ($gomulu_mu):
    $__stil_yolu = __DIR__ . '/../kaynaklar/css/stil.css';
    $__stil_surum = is_file($__stil_yolu) ? filemtime($__stil_yolu) : time();
    ?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Şikayet Detayı</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Scheherazade+New:wght@400;700&family=Inter:wght@400;500;600;700&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('kaynaklar/css/stil.css') ?>?v=<?= $__stil_surum ?>">
</head>
<body>
<?php else:
    $aktif_sayfa = '';
    $sayfa_basligi = 'Şikayet Detayı';
    require __DIR__ . '/../dahil/sayfa_basi.php';
endif; ?>
<style>
.sid-sahne{max-width:820px;margin:0 auto;padding:40px 20px 64px;}
.sid-geri{display:inline-block;margin-bottom:16px;font-size:.86rem;color:var(--renk-metin-soluk);font-weight:600;text-decoration:none;}
.sid-ust{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:18px;}
.sid-ust h1{margin:0 0 4px;font-size:1.4rem;}
.sid-ust p{margin:0;color:var(--renk-metin-soluk);font-size:.88rem;}
.sid-durum{font-size:.74rem;font-weight:800;padding:4px 12px;border-radius:999px;text-transform:uppercase;letter-spacing:.03em;}
.sid-durum.bekliyor{background:color-mix(in srgb,var(--renk-mevzu) 14%,transparent);color:var(--renk-mevzu);}
.sid-durum.cozuldu{background:color-mix(in srgb,var(--renk-sahih) 14%,transparent);color:var(--renk-sahih);}
.sid-durum.reddedildi{background:color-mix(in srgb,var(--renk-metin-soluk) 16%,transparent);color:var(--renk-metin-soluk);}

.sid-mesaj{padding:12px 16px;border-radius:12px;font-size:.86rem;margin-bottom:18px;font-weight:600;}
.sid-mesaj.basari{background:color-mix(in srgb,var(--renk-sahih) 12%,transparent);border:1px solid color-mix(in srgb,var(--renk-sahih) 35%,transparent);color:var(--renk-sahih);}
.sid-mesaj.hata{background:color-mix(in srgb,var(--renk-mevzu) 12%,transparent);border:1px solid color-mix(in srgb,var(--renk-mevzu) 35%,transparent);color:var(--renk-mevzu);}

.sid-kart{background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:16px;box-shadow:var(--golge);padding:18px 22px;margin-bottom:18px;}
.sid-kart h3{margin:0 0 12px;font-size:.84rem;text-transform:uppercase;letter-spacing:.03em;color:var(--renk-metin-soluk);display:flex;align-items:center;gap:7px;}
.sid-satir{display:flex;justify-content:space-between;gap:12px;font-size:.86rem;padding:6px 0;border-bottom:1px solid var(--renk-kenar);}
.sid-satir:last-child{border-bottom:none;}
.sid-satir span:first-child{color:var(--renk-metin-soluk);}
.sid-satir span:last-child{font-weight:700;text-align:right;}
.sid-sebep{font-size:.9rem;margin-top:4px;background:var(--renk-yuzey-alt);border-radius:10px;padding:10px 13px;}

.sid-icerik-ust{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:14px;}
.sid-icerik-link{font-size:.8rem;font-weight:700;color:var(--renk-vurgu);text-decoration:none;}
.sid-arapca{font-family:"Traditional Arabic","Scheherazade New",serif;font-size:1.5rem;line-height:2.1;text-align:right;direction:rtl;margin-bottom:12px;}
.sid-meal{font-size:.95rem;line-height:1.7;}
.sid-etiket-mini{font-size:.74rem;font-weight:700;color:var(--renk-metin-soluk);text-transform:uppercase;letter-spacing:.03em;margin:14px 0 6px;}
.ad-link{color:inherit;text-decoration:none;}
.ad-link:hover{text-decoration:underline;color:var(--renk-vurgu);}
.sid-tefsir{font-size:.86rem;line-height:1.6;background:var(--renk-yuzey-alt);border-radius:10px;padding:10px 13px;margin-bottom:8px;}
.sid-tefsir b{display:block;font-size:.76rem;color:var(--renk-metin-soluk);margin-bottom:3px;}
.sid-yazar{display:flex;align-items:center;gap:9px;margin-bottom:12px;}
.sid-yazar .av{width:32px;height:32px;border-radius:50%;background:var(--renk-vurgu-acik);color:var(--renk-vurgu-koyu);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.8rem;overflow:hidden;flex-shrink:0;}
.sid-yazar .av img{width:100%;height:100%;object-fit:cover;}
.sid-yazar a{font-weight:700;font-size:.88rem;color:inherit;text-decoration:none;}
.sid-bos-icerik{text-align:center;padding:28px 10px;color:var(--renk-metin-soluk);font-size:.88rem;}

.sid-inceleme-notu{font-size:.8rem;color:var(--renk-altin);background:color-mix(in srgb,var(--renk-altin) 10%,transparent);border:1px solid color-mix(in srgb,var(--renk-altin) 30%,transparent);border-radius:10px;padding:9px 13px;margin-bottom:14px;}
.sid-inceleme-notu.ben{color:var(--renk-vurgu);background:color-mix(in srgb,var(--renk-vurgu) 10%,transparent);border-color:color-mix(in srgb,var(--renk-vurgu) 30%,transparent);}

.sid-eylemler{display:flex;flex-wrap:wrap;gap:8px;}
.sid-btn{padding:9px 16px;border-radius:10px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);font-weight:700;font-size:.84rem;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:6px;}
.sid-btn.coz{background:linear-gradient(135deg,var(--renk-sahih),#1f7a52);color:#fff;border-color:transparent;}
.sid-btn.red{background:linear-gradient(135deg,var(--renk-mevzu),#7a2626);color:#fff;border-color:transparent;}
.sid-btn.tehlike{color:var(--renk-mevzu);border-color:color-mix(in srgb,var(--renk-mevzu) 40%,transparent);}
.sid-not-girisi{width:100%;padding:9px 12px;border-radius:10px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey);color:var(--renk-metin);font-size:.84rem;margin-bottom:8px;}
.sid-duzenle-form textarea{width:100%;padding:10px 12px;border-radius:10px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey);color:var(--renk-metin);font-size:.88rem;font-family:inherit;margin-bottom:8px;resize:vertical;}
.sid-duzenle-form input[type=text]{width:100%;padding:9px 12px;border-radius:10px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey);color:var(--renk-metin);font-size:.9rem;font-weight:700;margin-bottom:8px;}
.sid-not{font-size:.82rem;color:var(--renk-metin-soluk);margin:0 0 10px;}
</style>
<?php if ($gomulu_mu): ?>
<style>.sid-sahne{padding:22px 22px 30px;max-width:100%;}</style>
<?php endif; ?>

<div class="sid-sahne">
  <?php if (!$gomulu_mu): ?>
  <a class="sid-geri" href="<?= $geri_link ?>">&larr; Şikayetler</a>
  <?php endif; ?>

  <?php if ($basarili): ?><div class="sid-mesaj basari">✓ İşlem tamamlandı.</div><?php endif; ?>
  <?php if ($hata === 'zaten_cozulmus'): ?>
    <div class="sid-mesaj hata">⚠️ Bu şikayet tam o sırada başka bir moderatör tarafından sonuçlandırılmış — senin işlemin uygulanmadı. Bilgiler güncel haliyle aşağıda.</div>
  <?php elseif ($hata === 'bulunamadi'): ?>
    <div class="sid-mesaj hata">⚠️ İşlem yapılacak kayıt bulunamadı, silinmiş olabilir.</div>
  <?php elseif ($hata === 'korumali'): ?>
    <div class="sid-mesaj hata">⚠️ Bu içeriğin sahibi üzerinde bu işlemi yapma yetkin yok (korumalı kullanıcı).</div>
  <?php elseif ($hata === 'gecersiz'): ?>
    <div class="sid-mesaj hata">⚠️ Geçersiz veya eksik bilgi girildi.</div>
  <?php endif; ?>

  <div class="sid-ust">
    <div>
      <h1><?= ['ayet' => '📖 Ayet', 'hadis' => '🕌 Hadis', 'soru' => '💬 Forum Sorusu', 'cevap' => '💭 Forum Cevabı', 'kullanici' => '🙍 Kullanıcı'][$icerik_tipi] ?? $icerik_tipi ?> Şikayeti</h1>
      <p>#<?= (int) $s['id'] ?> — <?= guvenli(date('d.m.Y H:i', strtotime((string) $s['olusturma_tarihi']))) ?></p>
    </div>
    <span class="sid-durum <?= guvenli($s['durum']) ?>"><?= $s['durum'] === 'bekliyor' ? 'Bekliyor' : ($s['durum'] === 'cozuldu' ? 'Çözüldü' : 'Reddedildi') ?></span>
  </div>

  <?php if ($s['durum'] === 'bekliyor'): ?>
    <?php if ($baskasi_inceliyor_mu): ?>
      <div class="sid-inceleme-notu">🔍 <b><a class="ad-link" href="<?= url('sayfalar/profil.php?k=' . urlencode($s['inceleyen_adi'])) ?>" target="_blank"><?= guvenli($s['inceleyen_adi']) ?></a></b> bu şikayeti inceliyor — bunu sadece admin olarak görebiliyorsun.</div>
    <?php else: ?>
      <div class="sid-inceleme-notu ben">🔍 Bu şikayeti inceliyorsun. İstediğin zaman kapatıp daha sonra devam edebilirsin.</div>
    <?php endif; ?>
  <?php endif; ?>

  <div class="sid-kart">
    <div class="sid-icerik-ust">
      <h3 style="margin:0;">📄 Şikayet Edilen İçeriğin Tamamı</h3>
      <?php if ($icerik): ?><a class="sid-icerik-link" href="<?= guvenli($icerik_link) ?>" target="_blank">Sitede görüntüle →</a><?php endif; ?>
    </div>

    <?php if (!$icerik): ?>
      <div class="sid-bos-icerik">Bu içerik artık mevcut değil veya kaldırılmış.</div>
    <?php elseif ($icerik_tipi === 'ayet'): ?>
      <div class="sid-not"><?= guvenli($icerik['isim_turkce']) ?> Suresi <?= (int) $icerik['sira_no'] ?>:<?= (int) $icerik['ayet_no'] ?></div>
      <?php if (!empty($icerik['arapca_metin'])): ?><div class="sid-arapca"><?= guvenli($icerik['arapca_metin']) ?></div><?php endif; ?>
      <div class="sid-meal"><?= nl2br(guvenli((string) $icerik['meal'])) ?></div>
      <?php if (!empty($icerik['tefsirler'])): ?>
        <div class="sid-etiket-mini">Tefsirler</div>
        <?php foreach ($icerik['tefsirler'] as $t): ?>
          <div class="sid-tefsir"><b><?= guvenli($t['tefsir_isim']) ?></b><?= nl2br(guvenli(mb_substr((string) $t['aciklama'], 0, 400))) ?><?= mb_strlen((string) $t['aciklama']) > 400 ? '…' : '' ?></div>
        <?php endforeach; ?>
      <?php endif; ?>
    <?php elseif ($icerik_tipi === 'hadis'): ?>
      <div class="sid-not"><?= guvenli($icerik['kaynak_isim']) ?> — Hadis <?= guvenli((string) $icerik['hadis_no']) ?><?= !empty($icerik['derece']) ? ' — ' . guvenli($icerik['derece']) : '' ?></div>
      <?php if (!empty($icerik['arapca_metin'])): ?><div class="sid-arapca"><?= guvenli($icerik['arapca_metin']) ?></div><?php endif; ?>
      <div class="sid-meal"><?= nl2br(guvenli((string) $icerik['turkce_metin'])) ?></div>
      <?php if (!empty($icerik['ravi'])): ?><div class="sid-etiket-mini">Râvi</div><div class="sid-sebep"><?= guvenli($icerik['ravi']) ?></div><?php endif; ?>
    <?php elseif ($icerik_tipi === 'soru'): ?>
      <div class="sid-yazar">
        <div class="av"><?php if (!empty($icerik['yazar_avatar'])): ?><img src="<?= guvenli($icerik['yazar_avatar']) ?>" alt=""><?php else: ?><?= guvenli(mb_strtoupper(mb_substr($icerik['yazar_adi'], 0, 1, 'UTF-8'), 'UTF-8')) ?><?php endif; ?></div>
        <a href="<?= url('sayfalar/profil.php?k=' . urlencode($icerik['yazar_adi'])) ?>">@<?= guvenli($icerik['yazar_adi']) ?></a>
      </div>
      <div class="sid-not"><b><?= guvenli($icerik['baslik']) ?></b></div>
      <div class="sid-meal"><?= nl2br(guvenli($icerik['icerik'])) ?></div>
      <div class="sid-not" style="margin-top:10px;"><?= (int) $icerik['cevap_sayisi'] ?> cevap · <?= guvenli(date('d.m.Y', strtotime((string) $icerik['olusturma_tarihi']))) ?></div>
    <?php elseif ($icerik_tipi === 'cevap'): ?>
      <div class="sid-yazar">
        <div class="av"><?php if (!empty($icerik['yazar_avatar'])): ?><img src="<?= guvenli($icerik['yazar_avatar']) ?>" alt=""><?php else: ?><?= guvenli(mb_strtoupper(mb_substr($icerik['yazar_adi'], 0, 1, 'UTF-8'), 'UTF-8')) ?><?php endif; ?></div>
        <a href="<?= url('sayfalar/profil.php?k=' . urlencode($icerik['yazar_adi'])) ?>">@<?= guvenli($icerik['yazar_adi']) ?></a>
      </div>
      <div class="sid-not">"<?= guvenli($icerik['soru_baslik']) ?>" sorusuna cevap</div>
      <div class="sid-meal"><?= nl2br(guvenli($icerik['icerik'])) ?></div>
    <?php elseif ($icerik_tipi === 'kullanici'): ?>
      <div class="sid-yazar">
        <div class="av"><?php if (!empty($icerik['avatar_url'])): ?><img src="<?= guvenli($icerik['avatar_url']) ?>" alt=""><?php else: ?><?= guvenli(mb_strtoupper(mb_substr($icerik['kullanici_adi'], 0, 1, 'UTF-8'), 'UTF-8')) ?><?php endif; ?></div>
        <a href="<?= url('sayfalar/profil.php?k=' . urlencode($icerik['kullanici_adi'])) ?>">@<?= guvenli($icerik['kullanici_adi']) ?></a>
      </div>
      <div class="sid-satir"><span>Hesap Durumu</span><span><?= $icerik['hesap_durumu'] === 'silinmis' ? 'silinmiş' : guvenli($icerik['hesap_durumu']) ?></span></div>
      <div class="sid-satir"><span>Puan</span><span><?= (int) $icerik['puan'] ?></span></div>
      <?php if (($icerik['toplam_sikayet_sayisi'] ?? 0) > 1): ?>
        <div class="sid-mesaj hata" style="margin-top:10px;">⚠️ Bu kullanıcı toplamda <b><?= (int) $icerik['toplam_sikayet_sayisi'] ?></b> farklı kişi tarafından şikayet edilmiş.</div>
      <?php endif; ?>
      <div class="sid-not" style="margin-top:10px;">Hesap durumu işlemleri için <a href="<?= url('yonetim/kullanicilar.php?ara=' . urlencode($icerik['kullanici_adi'])) ?>" style="color:var(--renk-vurgu);font-weight:700;">Kullanıcılar</a> sayfasını kullan.</div>
    <?php endif; ?>
  </div>

  <?php if ($icerik && in_array($icerik_tipi, ['soru', 'cevap'], true) && $forum_mod_mu): ?>
    <?php if ($icerik_korumali_mi): ?>
      <div class="sid-mesaj hata">🛡️ Bu içeriğin sahibi korumalı bir hesap (admin veya moderatör) — düzenleme/silme işlemleri burada kapalı.</div>
    <?php else: ?>
      <div class="sid-kart">
        <h3>✏️ İçeriği Düzelt</h3>
        <?php if ($icerik_tipi === 'soru'): ?>
          <form method="post" action="<?= url('islemler/forum_soru_duzenle_islem.php') ?>" class="sid-duzenle-form">
            <input type="hidden" name="soru_id" value="<?= (int) $icerik['id'] ?>">
            <input type="hidden" name="donus" value="<?= guvenli($kendi_url) ?>">
            <input type="text" name="baslik" value="<?= guvenli($icerik['baslik']) ?>" maxlength="200" required>
            <textarea name="icerik" rows="5" required><?= guvenli($icerik['icerik']) ?></textarea>
            <button type="submit" class="sid-btn coz">💾 Kaydet</button>
          </form>
        <?php else: ?>
          <form method="post" action="<?= url('islemler/forum_cevap_duzenle_islem.php') ?>" class="sid-duzenle-form">
            <input type="hidden" name="cevap_id" value="<?= (int) $icerik['id'] ?>">
            <input type="hidden" name="donus" value="<?= guvenli($kendi_url) ?>">
            <textarea name="icerik" rows="5" required><?= guvenli($icerik['icerik']) ?></textarea>
            <button type="submit" class="sid-btn coz">💾 Kaydet</button>
          </form>
        <?php endif; ?>
      </div>

      <div class="sid-kart">
        <h3>🗑️ İçeriği Sil</h3>
        <p class="sid-not">Bu, <?= $icerik_tipi === 'soru' ? 'soruyu ve tüm cevaplarını' : 'cevabı' ?> sitede herkes için kaldırır ve soru sahibine sebebiyle birlikte bildirim gönderir. "İçerik Geri Getirme" yetkisi olan biri daha sonra geri getirebilir.</p>
        <?php if ($icerik_tipi === 'soru'): ?>
          <form method="post" action="<?= url('islemler/forum_soru_sil_islem.php') ?>" onsubmit="return confirm('Bu soruyu ve tüm cevaplarını kaldırmak istediğine emin misin?');">
            <input type="hidden" name="soru_id" value="<?= (int) $icerik['id'] ?>">
            <input type="hidden" name="sikayet_id" value="<?= (int) $s['id'] ?>">
            <input type="hidden" name="donus" value="<?= guvenli(url('yonetim/sikayetler.php')) ?>">
            <label style="display:block;font-size:.8rem;font-weight:600;margin:10px 0 4px;">Silme sebebi (soru sahibine bildirilecek)</label>
            <select name="silme_sebebi" required style="width:100%;padding:8px 10px;border-radius:8px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);margin-bottom:6px;">
              <option value="">— Sebep seç —</option>
              <?php foreach (icerik_silme_sebepleri() as $__sk => $__sv): ?>
                <option value="<?= guvenli($__sk) ?>"><?= guvenli($__sv) ?></option>
              <?php endforeach; ?>
            </select>
            <input type="text" name="silme_aciklama" maxlength="255" placeholder="İsteğe bağlı ek açıklama" style="width:100%;padding:8px 10px;border-radius:8px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);margin-bottom:8px;">

            <button type="submit" class="sid-btn tehlike">🗑️ Soruyu Sil (şikayeti de çözer)</button>
          </form>
        <?php else: ?>
          <form method="post" action="<?= url('islemler/forum_cevap_sil_islem.php') ?>" onsubmit="return confirm('Bu cevabı kaldırmak istediğine emin misin?');">
            <input type="hidden" name="cevap_id" value="<?= (int) $icerik['id'] ?>">
            <input type="hidden" name="sikayet_id" value="<?= (int) $s['id'] ?>">
            <input type="hidden" name="donus" value="<?= guvenli(url('yonetim/sikayetler.php')) ?>">
            <label style="display:block;font-size:.8rem;font-weight:600;margin:10px 0 4px;">Silme sebebi (soru sahibine bildirilecek)</label>
            <select name="silme_sebebi" required style="width:100%;padding:8px 10px;border-radius:8px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);margin-bottom:6px;">
              <option value="">— Sebep seç —</option>
              <?php foreach (icerik_silme_sebepleri() as $__sk => $__sv): ?>
                <option value="<?= guvenli($__sk) ?>"><?= guvenli($__sv) ?></option>
              <?php endforeach; ?>
            </select>
            <input type="text" name="silme_aciklama" maxlength="255" placeholder="İsteğe bağlı ek açıklama" style="width:100%;padding:8px 10px;border-radius:8px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);margin-bottom:8px;">

            <button type="submit" class="sid-btn tehlike">🗑️ Cevabı Sil (şikayeti de çözer)</button>
          </form>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  <?php elseif ($icerik && $icerik_tipi === 'ayet'): ?>
    <?php if (!$ayet_duzenleme_yetkisi_var_mi): ?>
      <div class="sid-mesaj hata">🛡️ Ayet içeriğini düzenleme yetkin yok — bu, ayrı ve özel bir yetki ("Ayet Düzenleme"). Şimdilik şikayeti değerlendirip çözüldü/reddedildi olarak işaretleyebilirsin.</div>
    <?php else: ?>
      <div class="sid-kart">
        <h3>✏️ Ayet İçeriğini Düzelt</h3>
        <form method="post" action="<?= url('islemler/ayet_duzenle_islem.php') ?>" class="sid-duzenle-form">
          <input type="hidden" name="ayet_id" value="<?= (int) $icerik['id'] ?>">
          <input type="hidden" name="sikayet_id" value="<?= (int) $s['id'] ?>">
          <input type="hidden" name="donus" value="<?= guvenli($kendi_url) ?>">
          <label class="sid-etiket-mini" style="margin-top:0;">Arapça Metin</label>
          <textarea name="arapca_metin" rows="2" dir="rtl" style="font-family:'Traditional Arabic','Scheherazade New',serif;font-size:1.2rem;"><?= guvenli((string) ($icerik['arapca_metin'] ?? '')) ?></textarea>
          <label class="sid-etiket-mini">Transkripsiyon</label>
          <textarea name="transkripsiyon" rows="2"><?= guvenli((string) ($icerik['transkripsiyon'] ?? '')) ?></textarea>
          <label class="sid-etiket-mini">Meal</label>
          <textarea name="meal" rows="4" required><?= guvenli((string) $icerik['meal']) ?></textarea>
          <button type="submit" class="sid-btn coz" style="margin-top:8px;">💾 Kaydet (şikayeti de çözer)</button>
        </form>
      </div>
    <?php endif; ?>
  <?php elseif ($icerik && $icerik_tipi === 'hadis'): ?>
    <?php if (!$hadis_duzenleme_yetkisi_var_mi): ?>
      <div class="sid-mesaj hata">🛡️ Hadis içeriğini düzenleme yetkin yok — bu, ayrı ve özel bir yetki ("Hadis Düzenleme"). Şimdilik şikayeti değerlendirip çözüldü/reddedildi olarak işaretleyebilirsin.</div>
    <?php else: ?>
      <div class="sid-kart">
        <h3>✏️ Hadis İçeriğini Düzelt</h3>
        <form method="post" action="<?= url('islemler/hadis_duzenle_islem.php') ?>" class="sid-duzenle-form">
          <input type="hidden" name="hadis_id" value="<?= (int) $icerik['id'] ?>">
          <input type="hidden" name="sikayet_id" value="<?= (int) $s['id'] ?>">
          <input type="hidden" name="donus" value="<?= guvenli($kendi_url) ?>">
          <label class="sid-etiket-mini" style="margin-top:0;">Arapça Metin</label>
          <textarea name="arapca_metin" rows="2" dir="rtl" style="font-family:'Traditional Arabic','Scheherazade New',serif;font-size:1.2rem;"><?= guvenli((string) ($icerik['arapca_metin'] ?? '')) ?></textarea>
          <label class="sid-etiket-mini">Türkçe Metin</label>
          <textarea name="turkce_metin" rows="4" required><?= guvenli((string) $icerik['turkce_metin']) ?></textarea>
          <label class="sid-etiket-mini">Râvi</label>
          <input type="text" name="ravi" value="<?= guvenli((string) ($icerik['ravi'] ?? '')) ?>">
          <label class="sid-etiket-mini">Derece</label>
          <select name="derece" class="sid-not-girisi" style="margin-bottom:8px;">
            <?php foreach (['' => '—', 'Sahih' => 'Sahih', 'Hasen' => 'Hasen', 'Zayıf' => 'Zayıf', 'Mevzu' => 'Mevzu'] as $deger => $etiket): ?>
              <option value="<?= guvenli($deger) ?>" <?= ($icerik['derece'] ?? '') === $deger ? 'selected' : '' ?>><?= guvenli($etiket) ?></option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="sid-btn coz" style="margin-top:8px;">💾 Kaydet (şikayeti de çözer)</button>
        </form>
      </div>
    <?php endif; ?>
  <?php endif; ?>

  <?php if ($s['durum'] === 'bekliyor'): ?>
    <div class="sid-kart">
      <h3>⚖️ Şikayeti Sonuçlandır</h3>
      <form method="post" action="<?= url('islemler/sikayet_coz.php') ?>" class="sid-eylemler" id="sidCozForm" style="flex-direction:column;align-items:stretch;">
        <input type="hidden" name="sikayet_id" value="<?= (int) $s['id'] ?>">
        <input type="hidden" name="donus" value="<?= guvenli($kendi_url) ?>">
        <input type="text" name="not_metni" class="sid-not-girisi" placeholder="İsteğe bağlı çözüm notu…" maxlength="500">
        <div class="sid-eylemler">
          <button type="submit" name="eylem" value="cozuldu" class="sid-btn coz">✓ Çözüldü</button>
          <button type="submit" name="eylem" value="reddedildi" class="sid-btn red">✕ Hatalı Şikayet (Reddet)</button>
        </div>
      </form>
      <button type="button" class="sid-btn" style="margin-top:8px;" id="sidSonraBtn">🕒 Daha Sonra Bakacağım</button>
      <script>
        document.getElementById('sidSonraBtn').addEventListener('click', function () {
          if (window.parent && window.parent !== window) {
            window.parent.location.reload();
          } else {
            window.location.href = <?= json_encode($geri_link) ?>;
          }
        });
      </script>
      <p class="sid-not" style="margin:8px 0 0;">Bu şikayet üzerinde incelemeyi bıraktın sayılmaz — sende kalır, listede "İncelemeye Devam Et" ile tekrar açabilirsin.</p>
    </div>
  <?php endif; ?>

  <div class="sid-kart">
    <h3>🚩 Şikayet Bilgisi</h3>
    <div class="sid-satir"><span>Bildiren</span><span><a class="ad-link" href="<?= url('sayfalar/profil.php?k=' . urlencode($s['sikayet_eden_adi'])) ?>" target="_blank"><?= guvenli($s['sikayet_eden_adi']) ?></a></span></div>
    <div class="sid-satir"><span>Tarih</span><span><?= guvenli(date('d.m.Y H:i', strtotime((string) $s['olusturma_tarihi']))) ?></span></div>
    <?php if ($s['durum'] !== 'bekliyor'): ?>
      <div class="sid-satir"><span><?= $s['durum'] === 'cozuldu' ? 'Çözen' : 'Reddeden' ?></span><span><?php if (!empty($s['cozen_adi'])): ?><a class="ad-link" href="<?= url('sayfalar/profil.php?k=' . urlencode($s['cozen_adi'])) ?>" target="_blank"><?= guvenli($s['cozen_adi']) ?></a><?php else: ?>—<?php endif; ?></span></div>
      <div class="sid-satir"><span>Sonuç Tarihi</span><span><?= guvenli(date('d.m.Y H:i', strtotime((string) $s['cozulme_tarihi']))) ?></span></div>
    <?php endif; ?>
    <div class="sid-etiket-mini" style="margin-top:12px;">Sebep</div>
    <div class="sid-sebep"><?= nl2br(guvenli($s['sebep'])) ?></div>
    <?php if (!empty($s['cozum_notu'])): ?>
      <div class="sid-etiket-mini">Çözüm Notu</div>
      <div class="sid-sebep"><?= nl2br(guvenli($s['cozum_notu'])) ?></div>
    <?php endif; ?>
  </div>
</div>
<?php if ($gomulu_mu): ?>
<script>
(function () {
  var form = document.getElementById('sidCozForm');
  if (!form) return;
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var fd = new FormData(form);
    if (e.submitter && e.submitter.name) fd.append(e.submitter.name, e.submitter.value);
    fetch(form.action, { method: 'POST', body: fd }).then(function () {
      parent.location.reload();
    });
  });
})();
</script>
</body>
</html>
<?php else: ?>
<?php require __DIR__ . '/../dahil/sayfa_sonu.php'; ?>
<?php endif; ?>
