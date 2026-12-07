<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';
require_once __DIR__ . '/../dahil/sosyal_yardimci.php';

$pdo = veritabani_baglan();
$benim_id = isset($_SESSION['kullanici_id']) ? (int) $_SESSION['kullanici_id'] : null;

$istenen_id = (int) ($_GET['id'] ?? 0);
$istenen_adi = trim((string) ($_GET['k'] ?? ''));
if ($istenen_id > 0) {
    // Sade/temiz link deseni: /kullanici/{id} -> buraya ?id=N olarak gelir
    // (bkz. kok dizindeki .htaccess). Kullanici adi (?k=...) eski linkler ve
    // iceride olusturulan baglantilar icin GERIYE DONUK UYUMLU kalsin diye
    // hala destekleniyor, kaldirilmadi.
    $kullanici = kullanici_getir_by_id($pdo, $istenen_id);
} elseif ($istenen_adi !== '') {
    $kullanici = kullanici_getir_by_adi($pdo, $istenen_adi);
} elseif ($benim_id) {
    $kullanici = kullanici_getir_by_id($pdo, $benim_id);
} else {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}

$aktif_sayfa = '';

if (!$kullanici) {
    http_response_code(404);
    $sayfa_basligi = 'Kullanıcı Bulunamadı';
    require __DIR__ . '/../dahil/sayfa_basi.php';
    echo '<div class="kapsayici" style="padding:48px 0;"><div class="bos-durum">Aradığınız kullanıcı bulunamadı.</div></div>';
    require __DIR__ . '/../dahil/sayfa_sonu.php';
    exit;
}

$kendi_profilim_mi = $benim_id !== null && $benim_id === (int) $kullanici['id'];

$rutbe_bilgi = kullanici_rutbe_bilgisi($pdo, $kullanici);
$rutbe_sinif = 'rutbe-' . $rutbe_bilgi['tip'];

$sonraki = null;
$ilerleme_yuzde = 100;
if ($rutbe_bilgi['tip'] === 'normal') {
    $r = $pdo->prepare('SELECT * FROM rutbeler WHERE min_puan <= ? AND (max_puan IS NULL OR max_puan >= ?) ORDER BY sira_no DESC LIMIT 1');
    $r->execute([$kullanici['puan'], $kullanici['puan']]);
    $mevcutRutbe = $r->fetch();
    if ($mevcutRutbe) {
        $rs = $pdo->prepare('SELECT * FROM rutbeler WHERE sira_no > ? ORDER BY sira_no ASC LIMIT 1');
        $rs->execute([$mevcutRutbe['sira_no']]);
        $sonraki = $rs->fetch();
        if ($sonraki) {
            $aralik = (int) $sonraki['min_puan'] - (int) $mevcutRutbe['min_puan'];
            $kat_edilen = (int) $kullanici['puan'] - (int) $mevcutRutbe['min_puan'];
            $ilerleme_yuzde = $aralik > 0 ? max(0, min(100, (int) round($kat_edilen / $aralik * 100))) : 100;
            $kalan_puan = max(0, (int) $sonraki['min_puan'] - (int) $kullanici['puan']);
        }
    }
}

$arkadaslar = arkadas_listesi_getir($pdo, (int) $kullanici['id']);
$arkadas_id_seti = array_map(static fn ($a) => (int) $a['id'], $arkadaslar);
$arkadas_durumu = $benim_id ? arkadaslik_durumu($pdo, $benim_id, (int) $kullanici['id']) : ['durum' => 'yok', 'istek_id' => null];
$gelen_istekler = $kendi_profilim_mi ? gelen_arkadas_istekleri_getir($pdo, $benim_id) : [];
$tesekkur_sayisi_deger = tesekkur_sayisi($pdo, (int) $kullanici['id']);
$ben_tesekkur_ettim_mi = ($benim_id && !$kendi_profilim_mi) ? tesekkur_etmis_mi($pdo, $benim_id, (int) $kullanici['id']) : false;

$tesekkurEdenlerStmt = $pdo->prepare(
    'SELECT k.id, k.kullanici_adi, k.avatar_url FROM tesekkurler t
     JOIN kullanicilar k ON k.id = t.eden_id
     WHERE t.edilen_id = ? AND COALESCE(k.tesekkur_gizli, 0) = 0 ORDER BY t.id DESC LIMIT 12'
);
$tesekkurEdenlerStmt->execute([(int) $kullanici['id']]);
$tesekkur_edenler = $tesekkurEdenlerStmt->fetchAll();
$engellendi_mi = ($benim_id && !$kendi_profilim_mi) ? kullanici_engelledi_mi($pdo, $benim_id, (int) $kullanici['id']) : false;
$beni_engelledi_mi = ($benim_id && !$kendi_profilim_mi) ? kullanici_engelledi_mi($pdo, (int) $kullanici['id'], $benim_id) : false;
$etkilesim_engelli_mi = $engellendi_mi || $beni_engelledi_mi;
$favori_icerik = kullanici_favori_icerik_getir($pdo, $kullanici);

$yorumStmt = $pdo->prepare(
    'SELECT py.*, k.kullanici_adi AS yazan_adi, k.avatar_url AS yazan_avatar FROM profil_yorumlari py
     JOIN kullanicilar k ON k.id = py.yazan_id
     WHERE py.profil_sahibi_id = ? ORDER BY py.olusturma_tarihi DESC LIMIT 50'
);
$yorumStmt->execute([(int) $kullanici['id']]);
$yorumlar = $yorumStmt->fetchAll();

$notlar = [];
$kaydedilen_ayetler = [];
$kaydedilen_hadisler = [];
if ($kendi_profilim_mi) {
    $notStmt = $pdo->prepare('SELECT * FROM kisisel_notlar WHERE kullanici_id = ? ORDER BY guncelleme_tarihi DESC');
    $notStmt->execute([$benim_id]);
    $notlar = $notStmt->fetchAll();

    $ayetStmt = $pdo->prepare(
        'SELECT a.id, a.ayet_no, a.meal, s.isim_turkce, s.sira_no FROM kaydedilenler kd
         JOIN ayetler a ON a.id = kd.icerik_id
         JOIN sureler s ON s.id = a.sure_id
         WHERE kd.kullanici_id = ? AND kd.icerik_tipi = "ayet" ORDER BY kd.olusturma_tarihi DESC LIMIT 30'
    );
    $ayetStmt->execute([$benim_id]);
    $kaydedilen_ayetler = $ayetStmt->fetchAll();

    $hadisStmt = $pdo->prepare(
        'SELECT h.id, h.hadis_no, h.turkce_metin, hk.isim AS kaynak_isim FROM kaydedilenler kd
         JOIN hadisler h ON h.id = kd.icerik_id
         JOIN hadis_kaynaklari hk ON hk.id = h.kaynak_id
         WHERE kd.kullanici_id = ? AND kd.icerik_tipi = "hadis" ORDER BY kd.olusturma_tarihi DESC LIMIT 30'
    );
    $hadisStmt->execute([$benim_id]);
    $kaydedilen_hadisler = $hadisStmt->fetchAll();
}

$kayit_sayisi = count($kaydedilen_ayetler) + count($kaydedilen_hadisler);
$donus_url = url('sayfalar/profil.php') . ($istenen_adi !== '' ? '?k=' . urlencode($istenen_adi) : '');
$__sema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$tam_profil_url = $__sema . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url('kullanici/' . (int) $kullanici['id']);

$sorulariStmt = $pdo->prepare('SELECT id, baslik, kategori, olusturma_tarihi FROM sorular WHERE kullanici_id = ? AND silindi = 0 ORDER BY olusturma_tarihi DESC LIMIT 20');
$sorulariStmt->execute([(int) $kullanici['id']]);
$kullanici_sorulari = $sorulariStmt->fetchAll();

$cevaplariStmt = $pdo->prepare(
    'SELECT c.id, c.icerik, c.olusturma_tarihi, c.soru_id, s.baslik AS soru_baslik FROM cevaplar c
     JOIN sorular s ON s.id = c.soru_id
     WHERE c.kullanici_id = ? AND c.silindi = 0 ORDER BY c.olusturma_tarihi DESC LIMIT 20'
);
$cevaplariStmt->execute([(int) $kullanici['id']]);
$kullanici_cevaplari = $cevaplariStmt->fetchAll();
$forum_toplam = count($kullanici_sorulari) + count($kullanici_cevaplari);
$cevrimici_bilgisi = kullanici_cevrimici_bilgisi($kullanici, kullanici_son_gorulme_kapali_mi($pdo, $benim_id));
$duvar_yorumu_yazilabilir_mi = $benim_id ? duvar_yorumu_yazilabilir_mi($kullanici, $benim_id, $arkadas_durumu['durum']) : false;

// --- Admin/moderatör yönetim kutusu için gereken bilgiler (başkasının profiline bakarken) ---
$benim_admin_mi = $benim_id ? kullanici_admin_mi($pdo, $benim_id) : false;
$hedef_admin_mi = kullanici_admin_mi($pdo, (int) $kullanici['id']);
$hedef_mod_mu = (bool) moderator_bilgisi_getir($pdo, (int) $kullanici['id']);
$hedef_korumali = $benim_id ? hedef_korumali_mi($pdo, (int) $kullanici['id'], $benim_id) : true;
$yonetim_kutusu_goster = $benim_id && !$kendi_profilim_mi && !$hedef_korumali && (
    $benim_admin_mi
    || moderator_yetkisi_var_mi($pdo, $benim_id, 'kullanici_hesabi_silme')
    || moderator_yetkisi_var_mi($pdo, $benim_id, 'moderator_atama')
    || moderator_yetkisi_var_mi($pdo, $benim_id, 'rutbe_yonetme')
);
$tum_rutbeler = ($benim_admin_mi || moderator_yetkisi_var_mi($pdo, $benim_id, 'rutbe_yonetme'))
    ? $pdo->query('SELECT * FROM rutbeler ORDER BY sira_no ASC, min_puan ASC')->fetchAll()
    : [];

// --- Uyarılar: sadece profil sahibi ve admin/moderatöre görünür ---
$uyari_yetkisi_var_mi = $benim_id && (kullanici_admin_mi($pdo, $benim_id) || moderator_yetkisi_var_mi($pdo, $benim_id, 'uyari_verme'));
$uyarilari_gor_mu = $kendi_profilim_mi || ($benim_id && kullanici_aktif_moderator_mu($pdo, $benim_id)) || $benim_admin_mi;
$uyari_sayisi = kullanici_uyari_sayisi($pdo, (int) $kullanici['id']);
$uyarilar = $uyarilari_gor_mu ? kullanici_uyarilari_getir($pdo, (int) $kullanici['id']) : [];
$uyari_verebilir_mi = $yonetim_kutusu_goster && $uyari_yetkisi_var_mi;

// --- Puan ayarlama: admin veya puan_yonetme yetkisi olan moderatore gorunur ---
$puan_yetkisi_var_mi = $benim_id && (kullanici_admin_mi($pdo, $benim_id) || moderator_yetkisi_var_mi($pdo, $benim_id, 'puan_yonetme'));
$puan_verebilir_mi = $yonetim_kutusu_goster && $puan_yetkisi_var_mi;

// --- Islem/Icerik/Giris gecmisi sekmeleri: admin veya kullanici_gecmisi_gorme yetkisi olan moderatore gorunur ---
$kullanici_gecmisi_goster_mi = $benim_id && (kullanici_admin_mi($pdo, $benim_id) || moderator_yetkisi_var_mi($pdo, $benim_id, 'kullanici_gecmisi_gorme'));
$islem_gecmisi_kayitlari = [];
$icerik_gecmisi_kayitlari = [];
$giris_gecmisi_kayitlari = [];
if ($kullanici_gecmisi_goster_mi) {
    $igStmt = $pdo->prepare(
        'SELECT me.*, ka.kullanici_adi AS aktor_adi FROM moderator_eylemleri me
         LEFT JOIN kullanicilar ka ON ka.id = me.aktor_kullanici_id
         WHERE me.hedef_kullanici_id = ? ORDER BY me.olusturma_tarihi DESC LIMIT 30'
    );
    $igStmt->execute([(int) $kullanici['id']]);
    $islem_gecmisi_kayitlari = $igStmt->fetchAll();

    $icg_sorularStmt = $pdo->prepare('SELECT id, baslik, icerik, olusturma_tarihi, silindi, silinme_sebebi FROM sorular WHERE kullanici_id = ? ORDER BY olusturma_tarihi DESC LIMIT 30');
    $icg_sorularStmt->execute([(int) $kullanici['id']]);
    foreach ($icg_sorularStmt->fetchAll() as $s) {
        $icerik_gecmisi_kayitlari[] = [
            'tip' => 'soru', 'tarih' => $s['olusturma_tarihi'], 'baslik' => $s['baslik'], 'metin' => $s['icerik'],
            'link' => url('sosyal-alan/soru_detay.php?id=' . (int) $s['id']),
            'silindi' => (bool) $s['silindi'], 'silinme_sebebi' => $s['silinme_sebebi'],
        ];
    }
    $icg_cevaplarStmt = $pdo->prepare(
        'SELECT c.id, c.icerik, c.olusturma_tarihi, c.soru_id, c.silindi, c.silinme_sebebi, s.baslik AS soru_baslik FROM cevaplar c
         JOIN sorular s ON s.id = c.soru_id
         WHERE c.kullanici_id = ? ORDER BY c.olusturma_tarihi DESC LIMIT 30'
    );
    $icg_cevaplarStmt->execute([(int) $kullanici['id']]);
    foreach ($icg_cevaplarStmt->fetchAll() as $c) {
        $icerik_gecmisi_kayitlari[] = [
            'tip' => 'cevap', 'tarih' => $c['olusturma_tarihi'], 'baslik' => $c['soru_baslik'] . ' sorusuna cevap', 'metin' => $c['icerik'],
            'link' => url('sosyal-alan/soru_detay.php?id=' . (int) $c['soru_id']),
            'silindi' => (bool) $c['silindi'], 'silinme_sebebi' => $c['silinme_sebebi'],
        ];
    }
    usort($icerik_gecmisi_kayitlari, static fn (array $a, array $b): int => strtotime((string) $b['tarih']) <=> strtotime((string) $a['tarih']));
    $icerik_gecmisi_kayitlari = array_slice($icerik_gecmisi_kayitlari, 0, 30);

    $ggStmt = $pdo->prepare('SELECT ip_adresi, tarayici, giris_tipi, giris_tarihi FROM giris_gecmisi WHERE kullanici_id = ? ORDER BY giris_tarihi DESC LIMIT 30');
    $ggStmt->execute([(int) $kullanici['id']]);
    $giris_gecmisi_kayitlari = $ggStmt->fetchAll();
}

// --- Profil görünürlüğü (gizlilik) kontrolü ---
$profil_gorunurlugu = $kullanici['profil_gorunurlugu'] ?? 'herkese_acik';
$goruntuleme_yetkili_mi = $kendi_profilim_mi
    || $benim_admin_mi
    || ($benim_id && kullanici_aktif_moderator_mu($pdo, $benim_id));
$gizlilik_kisitli_mi = !$etkilesim_engelli_mi && !$goruntuleme_yetkili_mi && (
    $profil_gorunurlugu === 'gizli'
    || ($profil_gorunurlugu === 'sadece_arkadaslar' && $arkadas_durumu['durum'] !== 'arkadas')
);
$basari_mesaji = (string) ($_GET['basari'] ?? '');
$hata_mesaji = (string) ($_GET['hata'] ?? '');
$hedef_moderator_bilgisi = $hedef_mod_mu ? moderator_bilgisi_getir($pdo, (int) $kullanici['id']) : null;
$moderator_rutbeleri_listesi = moderator_rutbe_listesi($pdo);
$yetki_etiketleri = [
    'ayet_duzenleme'            => ['Ayet Düzenleme', '📖', 'Ayet sayfalarındaki meal ve tefsir içeriğini düzenleyebilir.'],
    'hadis_duzenleme'           => ['Hadis Düzenleme', '🕌', 'Hadis sayfalarındaki metin ve tercüme içeriğini düzenleyebilir.'],
    'alim_duzenleme'            => ['Alim Düzenleme', '🖋️', 'Alimler ansiklopedisi sayfalarının içeriğini düzenleyebilir.'],
    'sikayet_yonetme'           => ['Şikayet Yönetme', '🚩', 'Kullanıcıların bildirdiği şikayetleri görüp çözebilir veya reddedebilir.'],
    'kullanici_hesabi_silme'    => ['Hesap Durumu Yönetme', '🗑️', 'Kullanıcı hesaplarını dondurabilir, tekrar aktif edebilir veya (yumuşak) silebilir.'],
    'moderator_atama'           => ['Moderatör Atama', '🧭', 'Yeni moderatör atayabilir, mevcut moderatörlerin yetki ve rütbesini değiştirebilir.'],
    'istatistik_gorme'          => ['İstatistik Görme', '📊', 'Yönetim panelindeki site istatistikleri sayfasını görüntüleyebilir.'],
    'forum_moderasyonu'         => ['Forum Moderasyonu', '💬', 'Forum (Sosyal Alan) kategorilerini ve içeriğini yönetebilir.'],
    'moderator_korumasini_asma' => ['Koruma Aşma', '🛡️', '"Korumalı" işaretli diğer moderatörlerin hesabı ve yetkileri üzerinde işlem yapabilir.'],
    'rutbe_yonetme'             => ['Rütbe Yönetme', '🏅', 'Kullanıcı rütbelerini (unvanlarını) oluşturabilir ve düzenleyebilir.'],
];

$sayfa_basligi = $kullanici['kullanici_adi'];
require __DIR__ . '/../dahil/sayfa_basi.php';
?>
<style>
.profil-sahne{max-width:1320px;margin:0 auto;padding:40px 20px 64px;display:grid;grid-template-columns:1fr;gap:22px;align-items:start;}
@media (min-width:960px){
  .profil-sahne{
    grid-template-columns:230px minmax(0,1fr) 380px;
    grid-template-areas:
      "sol ust sag"
      "genis genis sag";
  }
  .profil-bolum-sol{grid-area:sol;position:sticky;top:20px;}
  .profil-bolum-ust{grid-area:ust;}
  .profil-bolum-genis{grid-area:genis;}
  .profil-bolum-sag{grid-area:sag;position:sticky;top:20px;max-height:calc(100vh - 40px);overflow-y:auto;}
}
@media (max-width:959px){
  .profil-bolum-sol{order:3;}
  .profil-bolum-ust{order:1;}
  .profil-bolum-genis{order:2;}
  .profil-bolum-sag{order:4;}
}
.profil-bolum-sol,.profil-bolum-sag{display:flex;flex-direction:column;gap:14px;}

/* ---------- SOL: TEŞEKKÜR EDENLER + EYLEM KARTI ---------- */
.tse-kutu{background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:18px;padding:16px;box-shadow:var(--golge);}
.tse-kutu h4{margin:0 0 10px;font-size:.76rem;text-transform:uppercase;letter-spacing:.03em;color:var(--renk-metin-soluk);display:flex;align-items:center;gap:6px;}
.tse-liste{display:flex;flex-direction:column;gap:2px;}
.tse-satir{display:flex;align-items:center;gap:9px;padding:7px 8px;border-radius:10px;text-decoration:none;color:inherit;}
.tse-satir:hover{background:var(--renk-yuzey-alt);}
.tse-satir .av{width:30px;height:30px;border-radius:50%;background:var(--renk-vurgu-acik);color:var(--renk-vurgu-koyu);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.78rem;flex-shrink:0;overflow:hidden;}
.tse-satir .av img{width:100%;height:100%;object-fit:cover;}
.tse-satir .ad{font-size:.83rem;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.tse-satir .av.av-r1{background:var(--renk-vurgu-acik);color:var(--renk-vurgu-koyu);}
.tse-satir .av.av-r2{background:color-mix(in srgb,var(--renk-hasen) 18%,transparent);color:var(--renk-hasen);}
.tse-satir .av.av-r3{background:var(--renk-altin-acik);color:var(--renk-altin);}
.tse-satir .av.av-r4{background:color-mix(in srgb,var(--renk-mevzu) 16%,transparent);color:var(--renk-mevzu);}
.tse-satir .av.av-r5{background:color-mix(in srgb,var(--renk-sahih) 16%,transparent);color:var(--renk-sahih);}
.tse-satir .av.av-r6{background:color-mix(in srgb,var(--renk-vurgu-koyu) 22%,var(--renk-yuzey-alt));color:var(--renk-vurgu-koyu);}

/* ---------- Teşekkür Edenler — yatay (üst alan) ---------- */
.tse-kutu-yatay{background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:16px;padding:16px 18px;box-shadow:var(--golge);margin-bottom:18px;}
.tse-kutu-yatay h5{margin:0 0 12px;font-size:.82rem;font-weight:700;display:flex;align-items:center;gap:6px;text-transform:uppercase;letter-spacing:.02em;color:var(--renk-metin-soluk);}
.tse-yatay-liste{display:flex;flex-wrap:wrap;gap:10px;}
.tse-yatay-satir .av{width:42px;height:42px;border-radius:50%;background:var(--renk-vurgu-acik);color:var(--renk-vurgu-koyu);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:1rem;overflow:hidden;box-shadow:0 0 0 1px var(--renk-kenar);transition:transform .12s;}
.tse-yatay-satir .av img{width:100%;height:100%;object-fit:cover;}
.tse-yatay-satir:hover .av{transform:translateY(-3px);}
.tse-yatay-satir .av.av-r1{background:var(--renk-vurgu-acik);color:var(--renk-vurgu-koyu);}
.tse-yatay-satir .av.av-r2{background:color-mix(in srgb,var(--renk-hasen) 18%,transparent);color:var(--renk-hasen);}
.tse-yatay-satir .av.av-r3{background:var(--renk-altin-acik);color:var(--renk-altin);}
.tse-yatay-satir .av.av-r4{background:color-mix(in srgb,var(--renk-mevzu) 16%,transparent);color:var(--renk-mevzu);}
.tse-yatay-satir .av.av-r5{background:color-mix(in srgb,var(--renk-sahih) 16%,transparent);color:var(--renk-sahih);}
.tse-yatay-satir .av.av-r6{background:color-mix(in srgb,var(--renk-vurgu-koyu) 22%,var(--renk-yuzey-alt));color:var(--renk-vurgu-koyu);}
.tse-yatay-fazla{width:42px;height:42px;border-radius:50%;background:var(--renk-yuzey-alt);color:var(--renk-metin-soluk);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.78rem;box-shadow:0 0 0 1px var(--renk-kenar);flex-shrink:0;}
.tse-yatay-bos{font-size:.84rem;color:var(--renk-metin-soluk);}

.eyk-kutu{display:flex;flex-direction:column;gap:9px;background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:18px;padding:14px;box-shadow:var(--golge);}
.eyk-dugme{display:flex;align-items:center;justify-content:center;gap:8px;padding:12px;border-radius:13px;border:none;font-weight:700;font-size:.85rem;cursor:pointer;text-decoration:none;color:#fff;font-family:inherit;width:100%;box-sizing:border-box;transition:transform .12s,filter .12s;}
.eyk-dugme.eyk-arkadas{background:linear-gradient(135deg,var(--renk-altin),#c9962f);}
.eyk-dugme.eyk-mesaj{background:linear-gradient(135deg,var(--renk-vurgu),var(--renk-vurgu-koyu));}
.eyk-dugme.eyk-vurgu{background:linear-gradient(135deg,var(--renk-vurgu),var(--renk-vurgu-koyu));}
.eyk-dugme.eyk-tehlike{background:none;border:1px solid color-mix(in srgb,var(--renk-mevzu) 45%,transparent);color:var(--renk-mevzu);}
.eyk-dugme.eyk-soluk{background:var(--renk-yuzey-alt);color:var(--renk-metin-soluk);cursor:default;border:1px solid var(--renk-kenar);}
.eyk-dugme:hover:not(.eyk-soluk){filter:brightness(1.07);transform:translateY(-1px);}
.gizlilik-notu{display:flex;align-items:flex-start;gap:8px;background:var(--renk-yuzey-alt);border:1px dashed var(--renk-kenar);border-radius:13px;padding:14px;font-size:.84rem;color:var(--renk-metin-soluk);line-height:1.5;}

/* ---------- MERKEZ: PROFİL KİMLİK KARTI ---------- */
.profil-bolum-ust,.profil-bolum-genis{min-width:0;}
.pk-kart{position:relative;overflow:hidden;border-radius:22px;padding:22px;color:#fff;box-shadow:var(--golge-belirgin);background:linear-gradient(135deg,var(--renk-vurgu-koyu),var(--renk-vurgu) 60%,var(--renk-altin) 170%);}
.pk-kart.rutbe-admin{background:linear-gradient(135deg,#6b4a12,var(--renk-altin) 55%,#e8c77a 150%);}
.pk-kart.rutbe-moderator{background:linear-gradient(135deg,#0f3f5c,var(--renk-hasen) 55%,#7fc3ea 150%);}
.pk-kart::before{content:"";position:absolute;inset:-40%;background-image:
  radial-gradient(circle at 20% 20%, rgba(255,255,255,.22), transparent 40%),
  repeating-conic-gradient(from 10deg,rgba(255,255,255,.07) 0deg 12deg,transparent 12deg 24deg);
  opacity:.6;pointer-events:none;}
.pk-ust{display:flex;align-items:flex-start;gap:14px;position:relative;}
.pk-avatar{width:72px;height:72px;border-radius:50%;border:3px solid rgba(255,255,255,.55);background:rgba(255,255,255,.2);display:flex;align-items:center;justify-content:center;font-size:1.7rem;font-weight:800;flex-shrink:0;overflow:hidden;position:relative;}
.pk-avatar img{width:100%;height:100%;object-fit:cover;}
.pk-rutbe-rozet{position:absolute;right:-3px;bottom:-3px;width:25px;height:25px;border-radius:50%;background:var(--renk-yuzey);color:var(--renk-altin);display:flex;align-items:center;justify-content:center;font-size:.78rem;box-shadow:0 2px 6px rgba(0,0,0,.3);}
.pk-kimlik{flex:1;min-width:0;padding-right:80px;}
.pk-ad{margin:0 0 3px;font-size:1.28rem;font-weight:800;color:#fff;line-height:1.2;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.pk-rutbe-metin{font-size:.77rem;font-weight:700;color:rgba(255,255,255,.88);text-transform:uppercase;letter-spacing:.04em;display:inline-flex;align-items:center;gap:5px;}
.pk-ust-sag{position:absolute;top:0;right:0;display:flex;align-items:center;gap:8px;}
.pk-mod-ikon{background:rgba(0,0,0,.24);}
.pk-mod-ikon:hover{background:rgba(0,0,0,.4);}
.pk-puan-rozet{background:rgba(0,0,0,.24);border-radius:14px;padding:8px 13px;text-align:center;min-width:64px;}
.pk-puan-rozet .sayi{display:block;font-size:1.15rem;font-weight:800;line-height:1.1;}
.pk-puan-rozet .etiket{font-size:.6rem;text-transform:uppercase;letter-spacing:.04em;opacity:.85;display:flex;align-items:center;gap:3px;justify-content:center;margin-top:2px;}
.pk-ilerleme{margin-top:14px;position:relative;}
.pk-ilerleme .ust{display:flex;justify-content:space-between;font-size:.68rem;color:rgba(255,255,255,.82);margin-bottom:4px;}
.pk-ilerleme .cubuk{height:6px;border-radius:999px;background:rgba(255,255,255,.22);overflow:hidden;}
.pk-ilerleme .dolu{height:100%;background:#fff;border-radius:999px;}
.pk-alt{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:16px;padding-top:14px;border-top:1px solid rgba(255,255,255,.22);position:relative;flex-wrap:wrap;}
.pk-cevrimici{display:flex;align-items:center;gap:6px;font-size:.8rem;font-weight:600;color:rgba(255,255,255,.92);}
.pk-cevrimici .nokta{width:8px;height:8px;border-radius:50%;background:#6be38a;flex-shrink:0;}
.pk-cevrimici.degil .nokta{background:rgba(255,255,255,.4);}
.pk-mini-eylemler{display:flex;gap:6px;flex-wrap:wrap;}
.pk-tesekkur-form{display:contents;}
.pk-tesekkur-btn{display:inline-flex;align-items:center;gap:7px;padding:8px 16px;border-radius:999px;border:none;background:linear-gradient(135deg,#ffd76a,#ff9f43);color:#5c3a00;font-weight:800;font-size:.8rem;cursor:pointer;box-shadow:0 3px 10px rgba(255,159,67,.4);transition:transform .15s,box-shadow .15s;white-space:nowrap;}
.pk-tesekkur-btn:hover{transform:translateY(-2px);box-shadow:0 5px 14px rgba(255,159,67,.5);}
.pk-tesekkur-btn:active{transform:translateY(0);}
.pk-tesekkur-btn .emoji{font-size:1rem;}
.pk-tesekkur-btn.ettin{background:rgba(255,255,255,.18);color:#fff;box-shadow:none;}
.pk-tesekkur-btn.ettin:hover{transform:none;box-shadow:none;}
.pk-tesekkur-parcacik{position:fixed;z-index:9999;pointer-events:none;font-size:1.25rem;will-change:transform,opacity;animation:pkTesekkurUcus .8s ease-out forwards;}
@keyframes pkTesekkurUcus{
  0%{transform:translate(-50%,-50%) scale(.5);opacity:1;}
  100%{transform:translate(calc(-50% + var(--dx)),calc(-50% + var(--dy))) scale(1.15);opacity:0;}
}
.pk-mini-dugme{width:34px;height:34px;border-radius:50%;background:rgba(255,255,255,.18);border:none;color:#fff;display:flex;align-items:center;justify-content:center;cursor:pointer;text-decoration:none;flex-shrink:0;font-size:1rem;}
.pk-mini-dugme:hover{background:rgba(255,255,255,.32);}
span.pk-mini-dugme.soluk{opacity:.45;cursor:default;}
button.pk-mini-dugme.soluk{opacity:.7;}

/* ---------- Moderasyon / İstatistik kutuları ---------- */
.alt-kutu-sirasi{display:grid;grid-template-columns:1fr;gap:14px;margin:16px 0 18px;}
.alt-kutu-sirasi.iki-sutun{grid-template-columns:1fr;}
@media (min-width:640px){.alt-kutu-sirasi.iki-sutun{grid-template-columns:1.1fr 1fr;}}
.mod-kutu,.ist-kutu{background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:16px;padding:16px 18px;box-shadow:var(--golge);}
.mod-kutu h5,.ist-kutu h5{margin:0 0 4px;font-size:.82rem;font-weight:700;display:flex;align-items:center;gap:6px;text-transform:uppercase;letter-spacing:.02em;color:var(--renk-metin-soluk);}
.mod-kutu .alt-metin{font-size:.78rem;color:var(--renk-metin-soluk);margin-bottom:12px;}
.mod-islem-dugme{display:inline-flex;align-items:center;gap:7px;background:linear-gradient(135deg,var(--renk-altin),#8a6418);color:#fff;border:none;padding:9px 16px;border-radius:10px;font-weight:700;font-size:.82rem;cursor:pointer;}
.mod-detay{font-size:.86rem;}
/* "İşlem Yap" artık sayfayı aşağı itmeyen, ayrı bir pencere gibi açılan modal */
.mod-modal-arkaplan{position:fixed;inset:0;background:rgba(0,0,0,.55);display:flex;align-items:center;justify-content:center;z-index:600;padding:20px;}
.mod-modal-arkaplan[hidden]{display:none;}
.mod-modal{max-width:680px;width:100%;max-height:85vh;overflow-y:auto;position:relative;box-shadow:var(--golge-belirgin);}
.mod-modal-kapat{position:absolute;top:14px;right:14px;width:30px;height:30px;border-radius:50%;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin-soluk);font-size:.9rem;cursor:pointer;}
.ist-kutu{display:flex;flex-direction:column;justify-content:center;gap:9px;}
.ist-satir{display:flex;justify-content:space-between;align-items:baseline;font-size:.84rem;color:var(--renk-metin-soluk);}
.ist-satir .deger{font-weight:800;font-size:1rem;color:var(--renk-metin);}
.ist-satir.uyari .deger{color:var(--renk-mevzu);}

.yk-mesaj{padding:9px 13px;border-radius:10px;font-size:.82rem;margin-bottom:12px;font-weight:600;}
.yk-mesaj.yk-basari{background:color-mix(in srgb,var(--renk-sahih) 12%,transparent);color:var(--renk-sahih);}
.yk-mesaj.yk-hata{background:color-mix(in srgb,var(--renk-mevzu) 12%,transparent);color:var(--renk-mevzu);}
.yk-not{font-size:.84rem;color:var(--renk-metin-soluk);margin:0;}
.yk-blok{padding:11px 0;border-top:1px solid var(--renk-kenar);}
.yk-blok:first-of-type{border-top:none;padding-top:0;}
.yk-etiket{display:block;font-size:.8rem;color:var(--renk-metin-soluk);margin-bottom:8px;}
.yk-buton-satiri{display:flex;flex-wrap:wrap;gap:8px;}
.yk-dugme{padding:7px 14px;border:1px solid var(--renk-kenar);border-radius:9px;background:var(--renk-yuzey-alt);color:var(--renk-metin);font-weight:700;font-size:.8rem;cursor:pointer;white-space:nowrap;}
.yk-dugme.yk-tehlike{border-color:color-mix(in srgb,var(--renk-mevzu) 40%,transparent);color:var(--renk-mevzu);background:none;}
.yk-mod-rutbe{width:100%;padding:7px 10px;border-radius:8px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);font-size:.82rem;margin-bottom:10px;font-family:inherit;}
.yk-yetki-izgara{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:7px;margin-bottom:12px;}
.yk-yetki-oge{display:flex;align-items:center;gap:7px;font-size:.8rem;padding:6px 9px;border-radius:8px;background:var(--renk-yuzey-alt);cursor:help;}
.yk-yetki-bilgi{margin-left:auto;color:var(--renk-metin-soluk);font-size:.78rem;flex-shrink:0;}
.yk-rutbe-form{display:flex;gap:8px;flex-wrap:wrap;}
.yk-rutbe-form select{padding:7px 10px;border-radius:9px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);font-size:.82rem;font-family:inherit;flex:1;min-width:160px;}
.uyari-ver-form{display:flex;flex-direction:column;gap:8px;}
.uyari-ver-form input{padding:9px 12px;border-radius:9px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);font-size:.82rem;font-family:inherit;}
.uyari-ver-form button{align-self:flex-start;}
@media (max-width:640px){
  .yk-buton-satiri{flex-direction:column;align-items:stretch;}
  .yk-dugme{width:100%;}
}

.favori-kutu{background:linear-gradient(135deg,color-mix(in srgb,var(--renk-altin) 10%,var(--renk-yuzey)),var(--renk-yuzey));border:1px solid color-mix(in srgb,var(--renk-altin) 40%,var(--renk-kenar));border-radius:16px;padding:18px 22px;box-shadow:var(--golge);margin-bottom:18px;position:relative;}
.favori-kutu h4{margin:0 0 10px;font-size:.78rem;text-transform:uppercase;letter-spacing:.03em;color:var(--renk-altin);display:flex;align-items:center;gap:7px;}
.favori-kutu .fk-baslik{font-weight:700;font-size:.85rem;margin-bottom:6px;color:var(--renk-metin);}
.favori-kutu .fk-metin{font-size:.95rem;line-height:1.65;font-style:italic;}
.favori-kutu a.fk-link{display:inline-block;margin-top:10px;font-size:.78rem;font-weight:700;color:var(--renk-vurgu);text-decoration:none;}
.favori-kutu a.fk-link:hover{text-decoration:underline;}

.gi-kutu{background:var(--renk-yuzey);border:1px solid color-mix(in srgb,var(--renk-altin) 35%,var(--renk-kenar));border-left:4px solid var(--renk-altin);border-radius:16px;padding:16px 20px;box-shadow:var(--golge);margin-bottom:18px;}
.gi-kutu h4{margin:0 0 12px;font-size:.88rem;font-weight:700;display:flex;align-items:center;gap:8px;}
.gi-kutu h4 .n{font-size:.68rem;font-weight:800;padding:2px 9px;border-radius:999px;background:var(--renk-altin-acik);color:var(--renk-altin);}
.gi-liste{display:flex;flex-direction:column;gap:10px;}
.gi-satir{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:8px 0;border-bottom:1px solid var(--renk-kenar);}
.gi-satir:last-child{border-bottom:none;padding-bottom:0;}
.gi-kisi{display:flex;align-items:center;gap:10px;text-decoration:none;color:inherit;font-weight:700;font-size:.88rem;}
.gi-kisi .av{width:36px;height:36px;border-radius:50%;background:var(--renk-vurgu-acik);color:var(--renk-vurgu-koyu);display:flex;align-items:center;justify-content:center;font-size:.9rem;font-weight:700;flex-shrink:0;overflow:hidden;}
.gi-kisi .av img{width:100%;height:100%;object-fit:cover;}
.gi-kisi:hover{color:var(--renk-vurgu);}
.gi-butonlar{display:flex;gap:8px;}
.gi-dugme{padding:8px 15px;border-radius:10px;border:none;font-weight:700;font-size:.8rem;cursor:pointer;white-space:nowrap;}
.gi-kabul{background:var(--renk-vurgu);color:#fff;}
.gi-kabul:hover{background:var(--renk-vurgu-koyu);}
.gi-red{background:var(--renk-yuzey-alt);color:var(--renk-metin-soluk);}
.gi-red:hover{background:var(--renk-mevzu);color:#fff;}
@media (max-width:480px){
  .gi-satir{flex-direction:column;align-items:flex-start;}
  .gi-butonlar{width:100%;}
  .gi-dugme{flex:1;}
}

/* ---------- Sekmeler (SORULAR / CEVAPLAR / ... ) ---------- */
.pf-sekme-cubugu{display:flex;flex-wrap:nowrap;gap:20px;margin-bottom:16px;overflow-x:auto;border-bottom:1px solid var(--renk-kenar);scrollbar-width:thin;scrollbar-color:var(--renk-kenar) transparent;}
.pf-sekme-cubugu::-webkit-scrollbar{height:4px;}
.pf-sekme-cubugu::-webkit-scrollbar-track{background:transparent;}
.pf-sekme-cubugu::-webkit-scrollbar-thumb{background:var(--renk-kenar);border-radius:4px;}
.pf-sekme-dugme{flex-shrink:0;background:none;border:none;padding:8px 1px 12px;font-size:.76rem;font-weight:700;letter-spacing:.03em;text-transform:uppercase;color:var(--renk-metin-soluk);cursor:pointer;font-family:inherit;position:relative;white-space:nowrap;}
.pf-sekme-dugme .n{margin-left:4px;font-weight:700;}
.pf-sekme-dugme::after{content:"";position:absolute;left:0;right:0;bottom:-1px;height:2px;background:transparent;border-radius:2px;}
.pf-sekme-dugme:hover{color:var(--renk-metin);}
.pf-sekme-dugme.aktif{color:var(--renk-vurgu-koyu);}
[data-tema="koyu"] .pf-sekme-dugme.aktif{color:var(--renk-vurgu);}
.pf-sekme-dugme.aktif::after{background:var(--renk-altin);}

.sekme-panel{display:none;background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:18px;padding:24px 26px;box-shadow:var(--golge);animation:profilSolukGir .25s ease;}
.sekme-panel.aktif{display:block;}
@keyframes profilSolukGir{from{opacity:0;transform:translateY(6px);}to{opacity:1;transform:none;}}
.sekme-panel h4{margin:0 0 16px;font-size:.98rem;}
.pf-gecmis-liste{display:flex;flex-direction:column;}
.pf-gecmis-satir{display:flex;align-items:flex-start;gap:10px;padding:11px 0;border-bottom:1px solid var(--renk-kenar);text-decoration:none;color:inherit;}
.pf-gecmis-satir:last-child{border-bottom:none;}
a.pf-gecmis-satir-link:hover .pf-gecmis-baslik{color:var(--renk-vurgu);}
.pf-gecmis-simge{font-size:1rem;flex-shrink:0;width:22px;text-align:center;}
.pf-gecmis-govde{flex:1;min-width:0;}
.pf-gecmis-baslik{font-weight:700;font-size:.86rem;}
.pf-gecmis-detay{font-size:.78rem;color:var(--renk-metin-soluk);margin-top:2px;word-break:break-word;}
.pf-gecmis-detay a{color:var(--renk-vurgu);text-decoration:none;font-weight:600;}
.pf-gecmis-tarih{font-size:.72rem;color:var(--renk-metin-soluk);white-space:nowrap;flex-shrink:0;}
.pf-gecmis-tumunu{display:block;text-align:center;margin-top:10px;padding:9px;font-size:.8rem;font-weight:700;color:var(--renk-vurgu);text-decoration:none;border-top:1px solid var(--renk-kenar);}
.pf-gecmis-tumunu:hover{background:var(--renk-yuzey-alt);}

.arkadas-izgara{display:grid;grid-template-columns:repeat(auto-fill,minmax(112px,1fr));gap:12px;}
.arkadas-karti{text-align:center;padding:14px 8px;border-radius:14px;background:var(--renk-yuzey-alt);border:1px solid var(--renk-kenar);transition:transform .12s,box-shadow .12s;}
.arkadas-karti:hover{transform:translateY(-3px);box-shadow:var(--golge-belirgin);border-color:var(--renk-vurgu);}
.arkadas-karti .av{width:44px;height:44px;border-radius:50%;background:var(--renk-vurgu-acik);color:var(--renk-vurgu-koyu);display:flex;align-items:center;justify-content:center;font-weight:700;margin:0 auto 7px;}
.arkadas-karti .ad{font-size:.8rem;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}

.yorum-formu{display:flex;gap:10px;margin-bottom:14px;}
.yorum-formu input{flex:1;min-width:0;padding:11px 16px;border-radius:999px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);font-size:.88rem;}
.yorum-formu input:focus{outline:none;border-color:var(--renk-hasen);box-shadow:0 0 0 3px color-mix(in srgb,var(--renk-hasen) 18%,transparent);}
.yorum-formu button{padding:11px 20px;border:none;border-radius:999px;background:linear-gradient(135deg,var(--renk-hasen),#1c5f8c);color:#fff;font-weight:700;font-size:.84rem;cursor:pointer;white-space:nowrap;box-shadow:0 4px 12px color-mix(in srgb,var(--renk-hasen) 35%,transparent);}
.yorum-satir{display:flex;gap:12px;padding:14px 0;border-bottom:1px solid var(--renk-kenar);}
.yorum-satir:last-child{border-bottom:none;}
.yorum-satir .av{width:36px;height:36px;border-radius:50%;background:color-mix(in srgb,var(--renk-hasen) 15%,transparent);color:var(--renk-hasen);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.84rem;flex-shrink:0;}
.yorum-govde{flex:1;min-width:0;}
.yorum-ust-satir{display:flex;align-items:baseline;gap:9px;flex-wrap:wrap;}
.yorum-ust-satir .ad{font-weight:700;font-size:.87rem;}
.yorum-ust-satir .tarih{font-size:.73rem;color:var(--renk-metin-soluk);}
.yorum-metin{font-size:.88rem;margin-top:3px;line-height:1.5;}
.yorum-sil{background:none;border:none;color:var(--renk-metin-soluk);font-size:.73rem;cursor:pointer;margin-top:5px;padding:0;text-decoration:underline;}

.not-form-kutu{background:var(--renk-altin-acik);border:1px dashed color-mix(in srgb,var(--renk-altin) 45%,transparent);border-radius:14px;padding:16px;margin-bottom:16px;}
.not-form-kutu input,.not-form-kutu textarea{width:100%;padding:10px 13px;border-radius:9px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey);color:var(--renk-metin);font-size:.86rem;font-family:inherit;margin-bottom:9px;}
.not-form-kutu button{background:linear-gradient(135deg,var(--renk-altin),#8a6418);box-shadow:0 4px 12px color-mix(in srgb,var(--renk-altin) 35%,transparent);border:none;color:#fff;padding:11px 20px;border-radius:999px;font-weight:700;font-size:.84rem;cursor:pointer;}
.not-izgara{display:grid;gap:14px;}
.not-karti{background:var(--renk-yuzey-alt);border:1px solid var(--renk-kenar);border-top:3px solid var(--renk-altin);border-radius:14px;padding:16px 18px;}
.not-karti .baslik{font-weight:700;font-size:.9rem;margin-bottom:5px;}
.not-karti .icerik{font-size:.86rem;white-space:pre-wrap;color:var(--renk-metin);line-height:1.55;}
.not-karti .alt{display:flex;justify-content:space-between;align-items:center;margin-top:11px;}
.not-karti .tarih{font-size:.72rem;color:var(--renk-metin-soluk);}

.kayitli-liste{display:grid;gap:10px;}
.kayitli-satir{display:flex;align-items:center;gap:10px;padding:13px 16px;border-radius:12px;background:var(--renk-yuzey-alt);border:1px solid var(--renk-kenar);border-left:3px solid var(--renk-vurgu);font-size:.86rem;transition:border-color .12s,transform .12s;}
.kayitli-satir:hover{transform:translateX(2px);border-color:var(--renk-vurgu);}
.kayitli-satir .baslik{font-weight:700;margin-bottom:4px;font-size:.8rem;color:var(--renk-vurgu-koyu);}
[data-tema="koyu"] .kayitli-satir .baslik{color:var(--renk-vurgu);}
.kayitli-icerik{flex:1;min-width:0;color:inherit;text-decoration:none;display:block;}
.kayitli-sabitle{flex-shrink:0;border:1px solid var(--renk-kenar);background:var(--renk-yuzey);color:var(--renk-metin-soluk);font-size:.74rem;font-weight:700;padding:7px 11px;border-radius:9px;cursor:pointer;white-space:nowrap;font-family:inherit;}
.kayitli-sabitle:hover{border-color:var(--renk-altin);color:var(--renk-altin);}
.kayitli-sabitle.kayitli-sabit{background:var(--renk-altin-acik);border-color:transparent;color:var(--renk-altin);}

.ozel-rozet{display:inline-block;font-size:.7rem;font-weight:700;color:var(--renk-vurgu-koyu);background:var(--renk-vurgu-acik);padding:3px 10px;border-radius:999px;}
[data-tema="koyu"] .ozel-rozet{color:var(--renk-vurgu);}
.bos-mini{font-size:.86rem;color:var(--renk-metin-soluk);font-style:italic;padding:8px 0;}

/* ---------- SAĞ: PROFİL YORUMLARI (kalıcı kenar çubuğu) ---------- */
.pyk-kutu{background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:18px;padding:18px;box-shadow:var(--golge);overflow-x:hidden;}
.pyk-kutu h4{margin:0 0 12px;font-size:.92rem;display:flex;align-items:center;gap:7px;}
.pyk-filtre{display:flex;gap:14px;margin-bottom:12px;font-size:.78rem;color:var(--renk-metin-soluk);}
.pyk-filtre label{display:flex;align-items:center;gap:5px;cursor:pointer;}
.yorum-satir[hidden]{display:none;}

/* ---------- Forum (Sorular / Cevaplar) sekmeleri ---------- */
.fc-liste{display:flex;flex-direction:column;gap:8px;}
.fc-satir{display:block;padding:11px 14px;border-radius:12px;background:var(--renk-yuzey-alt);border:1px solid var(--renk-kenar);border-left:3px solid var(--renk-hasen);text-decoration:none;color:inherit;transition:transform .12s,border-color .12s;}
.fc-satir:hover{transform:translateX(2px);border-color:var(--renk-hasen);}
.fc-satir .baslik{font-weight:700;font-size:.86rem;margin-bottom:3px;}
.fc-satir .alt-metin{font-size:.78rem;color:var(--renk-metin-soluk);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.fc-satir .tarih{font-size:.7rem;color:var(--renk-metin-soluk);float:right;}

/* ---------- Hakkında sekmesi ---------- */
.hk-iki-sutun{display:grid;grid-template-columns:1fr;gap:22px;}
@media (min-width:640px){.hk-iki-sutun{grid-template-columns:1fr 1fr;}}
.hk-izgara{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:12px;margin-top:14px;}
.hk-bilgi-karti{background:var(--renk-yuzey-alt);border:1px solid var(--renk-kenar);border-radius:13px;padding:12px 14px;}
.hk-bilgi-karti .etiket{font-size:.72rem;color:var(--renk-metin-soluk);margin-bottom:3px;}
.hk-bilgi-karti .deger{font-size:.9rem;font-weight:700;}
.hk-sutun h5{margin:0 0 4px;font-size:.78rem;text-transform:uppercase;letter-spacing:.03em;color:var(--renk-metin-soluk);}
.uyari-liste{display:flex;flex-direction:column;gap:9px;margin-top:10px;}
.uyari-satir{display:flex;flex-direction:column;gap:2px;padding:10px 12px;border-radius:12px;background:color-mix(in srgb,var(--renk-mevzu) 7%,var(--renk-yuzey-alt));border-left:3px solid var(--renk-mevzu);font-size:.82rem;}
.uyari-satir .tarih{font-size:.68rem;color:var(--renk-metin-soluk);}
</style>

<div class="profil-sahne">

  <!-- SOL: İSTATİSTİKLER + EYLEM KARTI -->
  <aside class="profil-bolum-sol">
    <?php if (!$gizlilik_kisitli_mi): ?>
    <div class="ist-kutu">
      <h5>📊 İstatistikler</h5>
      <div class="ist-satir"><span>Katılım Tarihi</span><span class="deger"><?= guvenli(date('d.m.Y', strtotime((string) $kullanici['kayit_tarihi']))) ?></span></div>
      <div class="ist-satir"><span>Çözülen Soru</span><span class="deger"><?= count($kullanici_cevaplari) ?></span></div>
      <div class="ist-satir"><span>Arkadaş</span><span class="deger"><?= count($arkadaslar) ?></span></div>
      <?php if ($uyarilari_gor_mu): ?>
        <div class="ist-satir uyari"><span>Uyarı</span><span class="deger"><?= $uyari_sayisi ?></span></div>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if ($profil_gorunurlugu === 'sadece_arkadaslar' && $benim_id && $gizlilik_kisitli_mi): ?>
    <div class="eyk-kutu">
      <?php if ($arkadas_durumu['durum'] === 'istek_gonderildi'): ?>
        <div class="eyk-dugme eyk-soluk">⏳ İstek Gönderildi</div>
      <?php else: ?>
        <form method="post" action="<?= url('islemler/arkadas_istek_gonder.php') ?>" style="width:100%;">
          <input type="hidden" name="alici_id" value="<?= (int) $kullanici['id'] ?>">
          <input type="hidden" name="donus" value="<?= guvenli($donus_url) ?>">
          <button type="submit" class="eyk-dugme eyk-arkadas"><?= ikon('user-plus') ?> Arkadaş Ekle</button>
        </form>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </aside>

  <div class="profil-bolum-ust">

    <!-- MERKEZ: PROFİL KİMLİK KARTI -->
    <div class="pk-kart <?= $rutbe_sinif ?>">
      <div class="pk-ust">
        <div class="pk-avatar">
          <?php if (!empty($kullanici['avatar_url'])): ?>
            <img src="<?= guvenli($kullanici['avatar_url']) ?>" alt="">
          <?php else: ?>
            <?= guvenli(mb_strtoupper(mb_substr($kullanici['kullanici_adi'], 0, 1, 'UTF-8'), 'UTF-8')) ?>
          <?php endif; ?>
          <span class="pk-rutbe-rozet" title="<?= guvenli($rutbe_bilgi['etiket']) ?>"><?= $rutbe_bilgi['simge'] ?></span>
        </div>
        <div class="pk-kimlik">
          <h1 class="pk-ad"><?= guvenli($kullanici['kullanici_adi']) ?></h1>
          <span class="pk-rutbe-metin"><?= guvenli($rutbe_bilgi['etiket']) ?></span>
        </div>
        <?php if (!$gizlilik_kisitli_mi): ?>
        <div class="pk-ust-sag">
          <?php if ($yonetim_kutusu_goster): ?>
            <button type="button" class="pk-mini-dugme pk-mod-ikon" id="modAcDugme" title="İşlem Yap (sadece mod/admin görür)">⚙️</button>
          <?php endif; ?>
          <div class="pk-puan-rozet">
            <span class="sayi"><?= (int) $kullanici['puan'] ?></span>
            <span class="etiket">🏆 Puan</span>
          </div>
        </div>
        <?php endif; ?>
      </div>

      <?php if ($gizlilik_kisitli_mi): ?>
        <div class="gizlilik-notu" style="margin-top:16px;background:rgba(255,255,255,.14);border-color:rgba(255,255,255,.3);color:rgba(255,255,255,.9);">
          🔒 Bu kullanıcı profilini <?= $profil_gorunurlugu === 'gizli' ? 'gizli tutuyor' : 'sadece arkadaşlarına açıyor' ?>.
          <?php if ($profil_gorunurlugu === 'sadece_arkadaslar'): ?>Arkadaş olduğunda profilini görebilirsin.<?php endif; ?>
        </div>
      <?php else: ?>
        <?php if ($sonraki): ?>
          <div class="pk-ilerleme">
            <div class="ust"><span><?= guvenli($sonraki['isim']) ?>'e</span><span><?= $ilerleme_yuzde ?>%</span></div>
            <div class="cubuk"><div class="dolu" style="width:<?= $ilerleme_yuzde ?>%;"></div></div>
          </div>
        <?php endif; ?>

        <div class="pk-alt">
          <div class="pk-cevrimici<?= $cevrimici_bilgisi['cevrimici'] ? '' : ' degil' ?>">
            <span class="nokta"></span>
            <?= guvenli($cevrimici_bilgisi['cevrimici'] ? 'Çevrimiçi' : ($cevrimici_bilgisi['metin'] !== '' ? $cevrimici_bilgisi['metin'] : 'Çevrimdışı')) ?>
          </div>
          <?php if ($benim_id && !$kendi_profilim_mi && !$engellendi_mi && !$beni_engelledi_mi): ?>
            <form method="post" action="<?= url('islemler/tesekkur_islem.php') ?>" class="pk-tesekkur-form" id="pkTesekkurForm">
              <input type="hidden" name="kullanici_id" value="<?= (int) $kullanici['id'] ?>">
              <input type="hidden" name="donus" value="<?= guvenli($donus_url) ?>">
              <button type="submit" class="pk-tesekkur-btn<?= $ben_tesekkur_ettim_mi ? ' ettin' : '' ?>" id="pkTesekkurBtn">
                <span class="emoji">🙏</span><span class="metin"><?= $ben_tesekkur_ettim_mi ? 'Teşekkür Ettin' : 'Teşekkür Et' ?></span>
              </button>
            </form>
          <?php endif; ?>
          <div class="pk-mini-eylemler">
            <?php if ($kendi_profilim_mi): ?>
              <a class="pk-mini-dugme" href="<?= url('sayfalar/profil_duzenle.php') ?>" title="Profili düzenle">✏️</a>
            <?php elseif ($benim_id): ?>
              <?php if ($engellendi_mi): ?>
                <span class="pk-mini-dugme soluk" title="Bu kullanıcıyı engelledin"><?= ikon('block') ?></span>
              <?php elseif ($beni_engelledi_mi): ?>
                <span class="pk-mini-dugme soluk" title="Etkileşiminiz kısıtlı"><?= ikon('block') ?></span>
              <?php else: ?>
                <?php if ($arkadas_durumu['durum'] === 'arkadas'): ?>
                  <form method="post" action="<?= url('islemler/arkadaslik_kaldir.php') ?>" onsubmit="return confirm('Arkadaşlıktan çıkmak istediğine emin misin?');" style="display:contents;">
                    <input type="hidden" name="kullanici_id" value="<?= (int) $kullanici['id'] ?>">
                    <input type="hidden" name="donus" value="<?= guvenli($donus_url) ?>">
                    <button type="submit" class="pk-mini-dugme" title="Arkadaşsınız — çıkmak için tıkla"><?= ikon('check') ?></button>
                  </form>
                <?php elseif ($arkadas_durumu['durum'] === 'istek_gonderildi'): ?>
                  <form method="post" action="<?= url('islemler/arkadas_istek_geri_al.php') ?>" style="display:contents;">
                    <input type="hidden" name="istek_id" value="<?= (int) $arkadas_durumu['istek_id'] ?>">
                    <input type="hidden" name="donus" value="<?= guvenli($donus_url) ?>">
                    <button type="submit" class="pk-mini-dugme" title="İstek gönderildi — geri almak için tıkla">⏳</button>
                  </form>
                <?php elseif ($arkadas_durumu['durum'] === 'istek_bekliyor'): ?>
                  <form method="post" action="<?= url('islemler/arkadas_istek_yanitla.php') ?>" style="display:contents;">
                    <input type="hidden" name="istek_id" value="<?= (int) $arkadas_durumu['istek_id'] ?>">
                    <input type="hidden" name="donus" value="<?= guvenli($donus_url) ?>">
                    <input type="hidden" name="eylem" value="kabul">
                    <button type="submit" class="pk-mini-dugme" title="Arkadaşlık isteğini kabul et"><?= ikon('check') ?></button>
                  </form>
                  <form method="post" action="<?= url('islemler/arkadas_istek_yanitla.php') ?>" style="display:contents;">
                    <input type="hidden" name="istek_id" value="<?= (int) $arkadas_durumu['istek_id'] ?>">
                    <input type="hidden" name="donus" value="<?= guvenli($donus_url) ?>">
                    <input type="hidden" name="eylem" value="red">
                    <button type="submit" class="pk-mini-dugme" title="Arkadaşlık isteğini reddet"><?= ikon('x') ?></button>
                  </form>
                <?php else: ?>
                  <form method="post" action="<?= url('islemler/arkadas_istek_gonder.php') ?>" style="display:contents;">
                    <input type="hidden" name="alici_id" value="<?= (int) $kullanici['id'] ?>">
                    <input type="hidden" name="donus" value="<?= guvenli($donus_url) ?>">
                    <button type="submit" class="pk-mini-dugme" title="Arkadaş ekle"><?= ikon('user-plus') ?></button>
                  </form>
                <?php endif; ?>
                <a class="pk-mini-dugme" href="<?= url('sosyal-alan/mesaj.php?k=' . urlencode($kullanici['kullanici_adi'])) ?>" title="Mesaj gönder"><?= ikon('mail') ?></a>
              <?php endif; ?>
              <form method="post" action="<?= url('islemler/engelle_islem.php') ?>"<?= $engellendi_mi ? '' : ' onsubmit="return confirm(\'' . guvenli($kullanici['kullanici_adi']) . ' adlı kullanıcıyı engellemek istediğine emin misin? Birbirinize arkadaşlık isteği/mesaj gönderemez, teşekkür edemez ve yorum yazamazsınız.\');"' ?> style="display:contents;">
                <input type="hidden" name="kullanici_id" value="<?= (int) $kullanici['id'] ?>">
                <input type="hidden" name="donus" value="<?= guvenli($donus_url) ?>">
                <button type="submit" class="pk-mini-dugme<?= $engellendi_mi ? ' soluk' : '' ?>" title="<?= $engellendi_mi ? 'Engeli kaldır' : 'Engelle' ?>"><?= ikon('block') ?></button>
              </form>
            <?php endif; ?>
            <button type="button" class="pk-mini-dugme" title="Profili paylaş" data-profil-paylas data-link="<?= guvenli($tam_profil_url) ?>"><?= ikon('share') ?></button>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <?php if ($favori_icerik): ?>
      <div class="favori-kutu">
        <h4><?= $favori_icerik['simge'] ?> Favori Ayet / Hadis</h4>
        <div class="fk-baslik"><?= guvenli($favori_icerik['baslik']) ?></div>
        <div class="fk-metin">"<?= guvenli($favori_icerik['metin']) ?>"</div>
        <a class="fk-link" href="<?= guvenli($favori_icerik['link']) ?>">Tamamını görüntüle →</a>
      </div>
    <?php endif; ?>

    <?php if ($gelen_istekler): ?>
      <div class="gi-kutu">
        <h4>👋 Gelen Arkadaşlık İstekleri <span class="n"><?= count($gelen_istekler) ?></span></h4>
        <div class="gi-liste">
          <?php foreach ($gelen_istekler as $gi): ?>
            <div class="gi-satir">
              <a class="gi-kisi" href="<?= url('sayfalar/profil.php?k=' . urlencode($gi['kullanici_adi'])) ?>">
                <div class="av">
                  <?php if (!empty($gi['avatar_url'])): ?>
                    <img src="<?= guvenli($gi['avatar_url']) ?>" alt="">
                  <?php else: ?>
                    <?= guvenli(mb_strtoupper(mb_substr($gi['kullanici_adi'], 0, 1, 'UTF-8'), 'UTF-8')) ?>
                  <?php endif; ?>
                </div>
                <span><?= guvenli($gi['kullanici_adi']) ?></span>
              </a>
              <div class="gi-butonlar">
                <form method="post" action="<?= url('islemler/arkadas_istek_yanitla.php') ?>">
                  <input type="hidden" name="istek_id" value="<?= (int) $gi['istek_id'] ?>">
                  <input type="hidden" name="donus" value="<?= guvenli($donus_url) ?>">
                  <input type="hidden" name="eylem" value="kabul">
                  <button type="submit" class="gi-dugme gi-kabul">✓ Kabul Et</button>
                </form>
                <form method="post" action="<?= url('islemler/arkadas_istek_yanitla.php') ?>">
                  <input type="hidden" name="istek_id" value="<?= (int) $gi['istek_id'] ?>">
                  <input type="hidden" name="donus" value="<?= guvenli($donus_url) ?>">
                  <input type="hidden" name="eylem" value="red">
                  <button type="submit" class="gi-dugme gi-red">✕ Reddet</button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <div class="tse-kutu-yatay">
      <h5>🙏 Teşekkür Edenler <span style="color:var(--renk-metin-soluk);font-weight:400;text-transform:none;letter-spacing:0;">(<?= $tesekkur_sayisi_deger ?>)</span></h5>
      <?php if ($tesekkur_edenler): ?>
        <div class="tse-yatay-liste">
          <?php foreach ($tesekkur_edenler as $te): ?>
            <a class="tse-yatay-satir" href="<?= url('sayfalar/profil.php?k=' . urlencode($te['kullanici_adi'])) ?>" title="<?= guvenli($te['kullanici_adi']) ?>">
              <div class="av <?= avatar_renk_sinifi($te['kullanici_adi']) ?>">
                <?php if (!empty($te['avatar_url'])): ?><img src="<?= guvenli($te['avatar_url']) ?>" alt="">
                <?php else: ?><?= guvenli(mb_strtoupper(mb_substr($te['kullanici_adi'], 0, 1, 'UTF-8'), 'UTF-8')) ?><?php endif; ?>
              </div>
            </a>
          <?php endforeach; ?>
          <?php if ($tesekkur_sayisi_deger > count($tesekkur_edenler)): ?>
            <div class="tse-yatay-fazla">+<?= $tesekkur_sayisi_deger - count($tesekkur_edenler) ?></div>
          <?php endif; ?>
        </div>
      <?php else: ?>
        <div class="tse-yatay-bos">Henüz kimse teşekkür etmemiş.</div>
      <?php endif; ?>
    </div>

    <?php if (!$gizlilik_kisitli_mi && $yonetim_kutusu_goster): ?>
    <div class="alt-kutu-sirasi">
        <div class="mod-modal-arkaplan" id="modModalArkaplan" <?= ($basari_mesaji !== '' || $hata_mesaji !== '') ? '' : 'hidden' ?>>
        <div class="mod-kutu mod-modal" role="dialog" aria-modal="true" aria-label="Moderasyon">
          <button type="button" class="mod-modal-kapat" id="modModalKapat" aria-label="Kapat">✕</button>
          <h5 style="margin-top:0;">🛡️ Moderasyon</h5>
          <div class="alt-metin">Sadece mod ve admin bu alanı görür.</div>
          <?php if ($benim_admin_mi && !empty($kullanici['eposta'])): ?><div class="alt-metin mod-hedef-eposta">✉️ <?= guvenli($kullanici['eposta']) ?></div><?php endif; ?>
          <?php if ($benim_admin_mi || moderator_yetkisi_var_mi($pdo, $benim_id, 'kullanici_hesabi_silme')): ?>
            <div class="yk-buton-satiri" style="margin:10px 0 2px;flex-wrap:wrap;">
              <a class="yk-dugme" href="<?= url('yonetim/kullanici_icerik_gecmisi.php?id=' . (int) $kullanici['id']) ?>" style="text-decoration:none;display:inline-block;">📄 İçerik Geçmişi</a>
              <?php if ($hedef_mod_mu && $benim_admin_mi): ?>
                <a class="yk-dugme" href="<?= url('yonetim/moderator_detay.php?id=' . (int) $kullanici['id']) ?>" style="text-decoration:none;display:inline-block;">📜 Eylem Geçmişi</a>
              <?php endif; ?>
            </div>
          <?php endif; ?>
          <div class="mod-detay">
          <?php if ($basari_mesaji !== ''): ?><div class="yk-mesaj yk-basari">✓ İşlem tamamlandı.</div><?php endif; ?>
          <?php if ($hata_mesaji !== ''): ?><div class="yk-mesaj yk-hata">⚠️ <?= $hata_mesaji === 'korumali' ? 'Bu kullanıcı üzerinde bu işlemi yapma yetkin yok.' : ($hata_mesaji === 'zatenadmin' ? 'Bu kullanıcı zaten admin.' : ($hata_mesaji === 'zatenmod' ? 'Bu kullanıcı zaten moderatör.' : ($hata_mesaji === 'gecersiz' ? 'Sebep boş bırakılamaz.' : 'Bir şeyler ters gitti.'))) ?></div><?php endif; ?>

          <?php if ($hedef_admin_mi): ?>
            <p class="yk-not">👑 Bu kullanıcı admin — hesap durumu/foto işlemleri burada yapılamaz.</p>
            <?php if ($benim_admin_mi && (int) $kullanici['id'] !== (int) $benim_id): ?>
              <div class="yk-blok">
                <span class="yk-etiket">Yanlışlıkla admin yapıldıysa buradan geri alabilirsin.</span>
                <form method="post" action="<?= url('islemler/admin_cikar_islem.php') ?>">
                  <input type="hidden" name="kullanici_id" value="<?= (int) $kullanici['id'] ?>">
                  <input type="hidden" name="donus" value="<?= guvenli($donus_url) ?>">
                  <button type="submit" class="yk-dugme yk-tehlike">👑 Admin'den Çıkar</button>
                </form>
              </div>
            <?php endif; ?>
          <?php else: ?>
            <?php if ($benim_admin_mi || moderator_yetkisi_var_mi($pdo, $benim_id, 'kullanici_hesabi_silme')): ?>
              <div class="yk-blok">
                <span class="yk-etiket">Hesap durumu: <b><?= $kullanici['hesap_durumu'] === 'silinmis' ? 'silinmiş' : guvenli($kullanici['hesap_durumu']) ?></b></span>
                <div class="yk-buton-satiri">
                  <?php if ($kullanici['hesap_durumu'] === 'silinmis'): ?>
                    <form method="post" action="<?= url('islemler/kullanici_durum_islem.php') ?>">
                      <input type="hidden" name="kullanici_id" value="<?= (int) $kullanici['id'] ?>">
                      <input type="hidden" name="yeni_durum" value="aktif">
                      <input type="hidden" name="donus" value="<?= guvenli($donus_url) ?>">
                      <button type="submit" class="yk-dugme">Geri Yükle</button>
                    </form>
                  <?php else: ?>
                    <form method="post" action="<?= url('islemler/kullanici_durum_islem.php') ?>">
                      <input type="hidden" name="kullanici_id" value="<?= (int) $kullanici['id'] ?>">
                      <input type="hidden" name="yeni_durum" value="<?= $kullanici['hesap_durumu'] === 'aktif' ? 'pasif' : 'aktif' ?>">
                      <input type="hidden" name="donus" value="<?= guvenli($donus_url) ?>">
                      <button type="submit" class="yk-dugme"><?= $kullanici['hesap_durumu'] === 'aktif' ? '❄️ Hesabı Dondur' : '✓ Hesabı Aktif Et' ?></button>
                    </form>
                    <form method="post" action="<?= url('islemler/kullanici_durum_islem.php') ?>" onsubmit="return confirm('&quot;<?= guvenli($kullanici['kullanici_adi']) ?>&quot; hesabını silmek istediğine emin misin? (Yumuşak silme — içerikleri kalır, geri açılabilir.)');">
                      <input type="hidden" name="kullanici_id" value="<?= (int) $kullanici['id'] ?>">
                      <input type="hidden" name="yeni_durum" value="silinmis">
                      <input type="hidden" name="donus" value="<?= guvenli($donus_url) ?>">
                      <button type="submit" class="yk-dugme yk-tehlike">🗑️ Hesabı Sil</button>
                    </form>
                  <?php endif; ?>
                  <?php if (!empty($kullanici['avatar_url'])): ?>
                    <form method="post" action="<?= url('islemler/profil_foto_sil_islem.php') ?>" onsubmit="return confirm('Profil fotoğrafını silmek istediğine emin misin?');">
                      <input type="hidden" name="kullanici_id" value="<?= (int) $kullanici['id'] ?>">
                      <input type="hidden" name="donus" value="<?= guvenli($donus_url) ?>">
                      <button type="submit" class="yk-dugme yk-tehlike">🖼️ Fotoğrafı Sil</button>
                    </form>
                  <?php endif; ?>
                </div>
              </div>
            <?php endif; ?>

            <?php if ($uyari_verebilir_mi): ?>
              <div class="yk-blok">
                <span class="yk-etiket" style="display:flex;align-items:center;gap:6px;"><span style="color:var(--renk-altin);display:flex;"><?= ikon('triangle-alert', 14) ?></span> Uyarı ver <span style="color:var(--renk-metin-soluk);">(şu ana kadar: <?= $uyari_sayisi ?>)</span></span>
                <form method="post" action="<?= url('islemler/kullanici_uyari_ver_islem.php') ?>" class="uyari-ver-form">
                  <input type="hidden" name="kullanici_id" value="<?= (int) $kullanici['id'] ?>">
                  <input type="hidden" name="donus" value="<?= guvenli($donus_url) ?>">
                  <input type="text" name="sebep" maxlength="500" required placeholder="Uyarı sebebi...">
                  <button type="submit" class="yk-dugme yk-tehlike"><?= ikon('triangle-alert', 14) ?> Uyarı Kaydet</button>
                </form>
              </div>
            <?php endif; ?>

            <?php if ($puan_verebilir_mi): ?>
              <div class="yk-blok">
                <span class="yk-etiket">⭐ Puan ayarla <span style="color:var(--renk-metin-soluk);">(şu anki puan: <?= (int) $kullanici['puan'] ?>)</span></span>
                <form method="post" action="<?= url('islemler/puan_ayarla_islem.php') ?>" class="uyari-ver-form">
                  <input type="hidden" name="kullanici_id" value="<?= (int) $kullanici['id'] ?>">
                  <input type="hidden" name="donus" value="<?= guvenli($donus_url) ?>">
                  <input type="number" name="miktar" required placeholder="Miktar (örn. 50 veya -20)">
                  <button type="submit" class="yk-dugme">⭐ Puanı Kaydet</button>
                </form>
              </div>
            <?php endif; ?>

            <?php if (!$hedef_mod_mu && ($benim_admin_mi || moderator_yetkisi_var_mi($pdo, $benim_id, 'moderator_atama'))): ?>
              <div class="yk-blok">
                <span class="yk-etiket">🧭 Moderatör yap — yetkiler ve rütbe</span>
                <form method="post" action="<?= url('islemler/moderator_ekle_islem.php') ?>">
                  <input type="hidden" name="kullanici_id" value="<?= (int) $kullanici['id'] ?>">
                  <input type="hidden" name="donus" value="<?= guvenli($donus_url) ?>">
                  <select class="yk-mod-rutbe" name="moderator_rutbesi">
                    <?php foreach ($moderator_rutbeleri_listesi as $mr): ?>
                      <option value="<?= guvenli($mr['isim']) ?>"><?= guvenli($mr['isim']) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <div class="yk-yetki-izgara">
                    <?php foreach ($yetki_etiketleri as $sutun => [$ad, $simge, $aciklama]): ?>
                      <label class="yk-yetki-oge" title="<?= guvenli($aciklama) ?>"><input type="checkbox" name="yetki_<?= $sutun ?>" value="1"> <?= $simge ?> <?= guvenli($ad) ?> <span class="yk-yetki-bilgi">ⓘ</span></label>
                    <?php endforeach; ?>
                  </div>
                  <div class="yk-buton-satiri">
                    <button type="submit" class="yk-dugme">🧭 Moderatör Yap</button>
                  </div>
                </form>
              </div>
            <?php elseif ($hedef_mod_mu && $hedef_moderator_bilgisi && ($benim_admin_mi || moderator_yetkisi_var_mi($pdo, $benim_id, 'moderator_atama'))): ?>
              <div class="yk-blok">
                <span class="yk-etiket">🧭 Moderatör yetkileri ve rütbesi</span>
                <form method="post" action="<?= url('islemler/moderator_guncelle_islem.php') ?>" onsubmit="return !event.submitter || event.submitter.name !== 'cikar' || confirm('&quot;<?= guvenli($kullanici['kullanici_adi']) ?>&quot; kullanıcısını moderatörlükten çıkarmak istediğine emin misin?');">
                  <input type="hidden" name="kullanici_id" value="<?= (int) $kullanici['id'] ?>">
                  <input type="hidden" name="donus" value="<?= guvenli($donus_url) ?>">
                  <select class="yk-mod-rutbe" name="moderator_rutbesi">
                    <?php
                      $mevcutVarMi = false;
                      foreach ($moderator_rutbeleri_listesi as $mr) {
                          if ($mr['isim'] === $hedef_moderator_bilgisi['moderator_rutbesi']) {
                              $mevcutVarMi = true;
                          }
                      }
                      if (!$mevcutVarMi && $hedef_moderator_bilgisi['moderator_rutbesi'] !== ''):
                    ?>
                      <option value="<?= guvenli($hedef_moderator_bilgisi['moderator_rutbesi']) ?>" selected><?= guvenli($hedef_moderator_bilgisi['moderator_rutbesi']) ?> (listede yok)</option>
                    <?php endif; ?>
                    <?php foreach ($moderator_rutbeleri_listesi as $mr): ?>
                      <option value="<?= guvenli($mr['isim']) ?>" <?= $mr['isim'] === $hedef_moderator_bilgisi['moderator_rutbesi'] ? 'selected' : '' ?>><?= guvenli($mr['isim']) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <div class="yk-yetki-izgara">
                    <?php foreach ($yetki_etiketleri as $sutun => [$ad, $simge, $aciklama]): ?>
                      <label class="yk-yetki-oge" title="<?= guvenli($aciklama) ?>"><input type="checkbox" name="yetki_<?= $sutun ?>" value="1" <?= !empty($hedef_moderator_bilgisi[$sutun]) ? 'checked' : '' ?>> <?= $simge ?> <?= guvenli($ad) ?> <span class="yk-yetki-bilgi">ⓘ</span></label>
                    <?php endforeach; ?>
                  </div>
                  <div class="yk-buton-satiri">
                    <button type="submit" class="yk-dugme">Kaydet</button>
                    <button type="submit" name="cikar" value="1" class="yk-dugme yk-tehlike">Moderatörlükten Çıkar</button>
                  </div>
                </form>
              </div>
            <?php endif; ?>

            <?php if ($benim_admin_mi): ?>
              <div class="yk-blok">
                <form method="post" action="<?= url('islemler/admin_yap_islem.php') ?>" onsubmit="return confirm('&quot;<?= guvenli($kullanici['kullanici_adi']) ?>&quot; kullanıcısını admin yapmak istediğine emin misin? Admin sitedeki her işlemi yapabilir.');">
                  <input type="hidden" name="kullanici_id" value="<?= (int) $kullanici['id'] ?>">
                  <input type="hidden" name="donus" value="<?= guvenli($donus_url) ?>">
                  <button type="submit" class="yk-dugme yk-tehlike">👑 Admin Yap</button>
                </form>
              </div>
            <?php endif; ?>

            <?php if ($benim_admin_mi || moderator_yetkisi_var_mi($pdo, $benim_id, 'rutbe_yonetme')): ?>
              <div class="yk-blok">
                <span class="yk-etiket">Rütbe (elle atama — puandan bağımsız, admin/yetkili istediğinde temizleyebilir)</span>
                <form method="post" action="<?= url('islemler/rutbe_ata_islem.php') ?>" class="yk-rutbe-form">
                  <input type="hidden" name="kullanici_id" value="<?= (int) $kullanici['id'] ?>">
                  <input type="hidden" name="donus" value="<?= guvenli($donus_url) ?>">
                  <select name="rutbe_id">
                    <option value="">Otomatik (puana göre)</option>
                    <?php foreach ($tum_rutbeler as $tr): ?>
                      <option value="<?= (int) $tr['id'] ?>" <?= !empty($kullanici['manuel_rutbe_id']) && (int) $kullanici['manuel_rutbe_id'] === (int) $tr['id'] ? 'selected' : '' ?>><?= guvenli($tr['isim']) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button type="submit" class="yk-dugme">Uygula</button>
                </form>
              </div>
            <?php endif; ?>
          <?php endif; ?>
          </div>
        </div>
        </div>
    </div>
    <?php endif; ?>

  </div>

  <div class="profil-bolum-genis">

    <?php if (!$gizlilik_kisitli_mi): ?>
    <div class="pf-sekme-cubugu" id="profil-sekmeleri">
      <button class="pf-sekme-dugme aktif" data-hedef="sekme-sorular">Sorular <span class="n"><?= count($kullanici_sorulari) ?></span></button>
      <button class="pf-sekme-dugme" data-hedef="sekme-cevaplar">Cevaplar <span class="n"><?= count($kullanici_cevaplari) ?></span></button>
      <button class="pf-sekme-dugme" data-hedef="sekme-arkadaslar">Arkadaşlar <span class="n"><?= count($arkadaslar) ?></span></button>
      <?php if ($kendi_profilim_mi): ?>
        <button class="pf-sekme-dugme" data-hedef="sekme-kayitli">Kaydettiklerim <span class="n"><?= $kayit_sayisi ?></span></button>
        <button class="pf-sekme-dugme" data-hedef="sekme-notlar">Not Defterim <span class="n"><?= count($notlar) ?></span></button>
      <?php endif; ?>
      <button class="pf-sekme-dugme" data-hedef="sekme-hakkinda">Hakkında</button>
      <?php if ($kullanici_gecmisi_goster_mi): ?>
        <button class="pf-sekme-dugme" data-hedef="sekme-islem-gecmisi">İşlem Geçmişi <span class="n"><?= count($islem_gecmisi_kayitlari) ?></span></button>
        <button class="pf-sekme-dugme" data-hedef="sekme-icerik-gecmisi">İçerik Geçmişi <span class="n"><?= count($icerik_gecmisi_kayitlari) ?></span></button>
        <button class="pf-sekme-dugme" data-hedef="sekme-giris-gecmisi">Giriş Geçmişi <span class="n"><?= count($giris_gecmisi_kayitlari) ?></span></button>
      <?php endif; ?>
    </div>

    <div class="sekme-panel aktif" id="sekme-sorular">
      <h4>Sorduğu Sorular</h4>
      <?php if ($kullanici_sorulari): ?>
        <div class="fc-liste">
          <?php foreach ($kullanici_sorulari as $s): ?>
            <a class="fc-satir" href="<?= url('sosyal-alan/soru_detay.php?id=' . (int) $s['id']) ?>">
              <span class="tarih"><?= guvenli(date('d.m.Y', strtotime((string) $s['olusturma_tarihi']))) ?></span>
              <div class="baslik"><?= guvenli($s['baslik']) ?></div>
            </a>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="bos-mini">Bu kullanıcı henüz Sosyal Alan'da bir soru sormamış.</div>
      <?php endif; ?>
    </div>

    <div class="sekme-panel" id="sekme-cevaplar">
      <h4>Verdiği Cevaplar</h4>
      <?php if ($kullanici_cevaplari): ?>
        <div class="fc-liste">
          <?php foreach ($kullanici_cevaplari as $c): ?>
            <a class="fc-satir" href="<?= url('sosyal-alan/soru_detay.php?id=' . (int) $c['soru_id']) ?>">
              <span class="tarih"><?= guvenli(date('d.m.Y', strtotime((string) $c['olusturma_tarihi']))) ?></span>
              <div class="baslik"><?= guvenli($c['soru_baslik']) ?></div>
              <div class="alt-metin"><?= guvenli(mb_substr((string) $c['icerik'], 0, 90)) ?>…</div>
            </a>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="bos-mini">Bu kullanıcı henüz bir cevap vermemiş.</div>
      <?php endif; ?>
    </div>

    <div class="sekme-panel" id="sekme-arkadaslar">
      <h4>Arkadaşlar</h4>
      <?php if ($arkadaslar): ?>
        <div class="arkadas-izgara">
          <?php foreach ($arkadaslar as $a): ?>
            <a class="arkadas-karti" href="<?= url('sayfalar/profil.php?k=' . urlencode($a['kullanici_adi'])) ?>">
              <div class="av"><?= guvenli(mb_strtoupper(mb_substr($a['kullanici_adi'], 0, 1, 'UTF-8'), 'UTF-8')) ?></div>
              <div class="ad"><?= guvenli($a['kullanici_adi']) ?></div>
            </a>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="bos-mini">Henüz arkadaşı yok.</div>
      <?php endif; ?>
    </div>

    <?php if ($kendi_profilim_mi): ?>
      <div class="sekme-panel" id="sekme-kayitli">
        <h4>Kaydettiklerim <span class="ozel-rozet">🔒 Sadece Sen</span></h4>
        <?php if ($kaydedilen_ayetler || $kaydedilen_hadisler): ?>
          <div class="kayitli-liste">
            <?php foreach ($kaydedilen_ayetler as $a):
              $sabitMi = $kullanici['favori_icerik_tipi'] === 'ayet' && (int) $kullanici['favori_icerik_id'] === (int) $a['id'];
            ?>
              <div class="kayitli-satir">
                <a class="kayitli-icerik" href="<?= url('sayfalar/kuran/ayet_detay.php?id=' . (int) $a['id']) ?>">
                  <div class="baslik">📖 <?= guvenli($a['isim_turkce']) ?> — <?= (int) $a['sira_no'] ?>:<?= (int) $a['ayet_no'] ?></div>
                  <?= guvenli(mb_substr((string) $a['meal'], 0, 120)) ?>…
                </a>
                <form method="post" action="<?= url('islemler/favori_sabitle_islem.php') ?>">
                  <input type="hidden" name="icerik_tipi" value="ayet">
                  <input type="hidden" name="icerik_id" value="<?= (int) $a['id'] ?>">
                  <input type="hidden" name="donus" value="<?= guvenli($donus_url) ?>">
                  <button type="submit" class="kayitli-sabitle <?= $sabitMi ? 'kayitli-sabit' : '' ?>"><?= $sabitMi ? '📌 Sabit' : '📌 Sabitle' ?></button>
                </form>
              </div>
            <?php endforeach; ?>
            <?php foreach ($kaydedilen_hadisler as $h):
              $sabitMi = $kullanici['favori_icerik_tipi'] === 'hadis' && (int) $kullanici['favori_icerik_id'] === (int) $h['id'];
            ?>
              <div class="kayitli-satir">
                <a class="kayitli-icerik" href="<?= url('sayfalar/hadis/detay.php?id=' . (int) $h['id']) ?>">
                  <div class="baslik">🕌 <?= guvenli($h['kaynak_isim']) ?> — Hadis <?= guvenli($h['hadis_no']) ?></div>
                  <?= guvenli(mb_substr((string) $h['turkce_metin'], 0, 120)) ?>…
                </a>
                <form method="post" action="<?= url('islemler/favori_sabitle_islem.php') ?>">
                  <input type="hidden" name="icerik_tipi" value="hadis">
                  <input type="hidden" name="icerik_id" value="<?= (int) $h['id'] ?>">
                  <input type="hidden" name="donus" value="<?= guvenli($donus_url) ?>">
                  <button type="submit" class="kayitli-sabitle <?= $sabitMi ? 'kayitli-sabit' : '' ?>"><?= $sabitMi ? '📌 Sabit' : '📌 Sabitle' ?></button>
                </form>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="bos-mini">Henüz kaydedilen ayet/hadis yok. Ayet veya hadis sayfalarındaki 🔖 Kaydet butonuyla ekleyebilirsin.</div>
        <?php endif; ?>
      </div>

      <div class="sekme-panel" id="sekme-notlar">
        <h4>Not Defterim <span class="ozel-rozet">🔒 Sadece Sen</span></h4>
        <div class="not-form-kutu">
          <form method="post" action="<?= url('islemler/not_kaydet.php') ?>">
            <input type="hidden" name="donus" value="<?= guvenli($donus_url) ?>">
            <input type="text" name="baslik" maxlength="150" placeholder="Not başlığı (opsiyonel)">
            <textarea name="icerik" rows="3" maxlength="5000" placeholder="Notunu yaz..." required></textarea>
            <button type="submit">Not Ekle</button>
          </form>
        </div>
        <?php if ($notlar): ?>
          <div class="not-izgara">
            <?php foreach ($notlar as $n): ?>
              <div class="not-karti">
                <?php if ($n['baslik']): ?><div class="baslik"><?= guvenli($n['baslik']) ?></div><?php endif; ?>
                <div class="icerik"><?= guvenli($n['icerik']) ?></div>
                <div class="alt">
                  <span class="tarih"><?= guvenli(date('d.m.Y H:i', strtotime((string) $n['guncelleme_tarihi']))) ?></span>
                  <form method="post" action="<?= url('islemler/not_sil.php') ?>">
                    <input type="hidden" name="not_id" value="<?= (int) $n['id'] ?>">
                    <input type="hidden" name="donus" value="<?= guvenli($donus_url) ?>">
                    <button type="submit" class="yorum-sil">Sil</button>
                  </form>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="bos-mini">Not defterin boş.</div>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <div class="sekme-panel" id="sekme-hakkinda">
      <h4>Hakkında</h4>
      <div class="hk-iki-sutun">
        <div class="hk-sutun">
          <h5>Bilgiler</h5>
          <?php if (!empty($kullanici['hakkinda'])): ?>
            <p style="font-size:.9rem;line-height:1.6;margin:8px 0 0;"><?= nl2br(guvenli($kullanici['hakkinda'])) ?></p>
          <?php else: ?>
            <div class="bos-mini">Bu kullanıcı henüz kendisi hakkında bir şey yazmamış.</div>
          <?php endif; ?>
          <div class="hk-izgara">
            <div class="hk-bilgi-karti"><div class="etiket">Rütbe</div><div class="deger"><?= $rutbe_bilgi['simge'] ?> <?= guvenli($rutbe_bilgi['etiket']) ?></div></div>
            <div class="hk-bilgi-karti"><div class="etiket">Katılım Tarihi</div><div class="deger"><?= guvenli(date('d.m.Y', strtotime((string) $kullanici['kayit_tarihi']))) ?></div></div>
            <?php if ($cevrimici_bilgisi['metin'] !== ''): ?>
              <div class="hk-bilgi-karti"><div class="etiket">Durum</div><div class="deger"><?= guvenli($cevrimici_bilgisi['metin']) ?></div></div>
            <?php endif; ?>
            <?php if ($hedef_mod_mu && $hedef_moderator_bilgisi): ?>
              <div class="hk-bilgi-karti"><div class="etiket">Moderatör Rütbesi</div><div class="deger">🧭 <?= guvenli($hedef_moderator_bilgisi['moderator_rutbesi'] ?: 'temel_moderator') ?></div></div>
            <?php endif; ?>
          </div>
        </div>
        <?php if ($uyarilari_gor_mu): ?>
          <div class="hk-sutun">
            <h5>Alınan Uyarılar <span class="ozel-rozet" style="margin-left:4px;">🔒 Sadece sen / yönetim</span></h5>
            <?php if ($uyarilar): ?>
              <div class="uyari-liste">
                <?php foreach ($uyarilar as $u): ?>
                  <div class="uyari-satir">
                    <span style="display:flex;align-items:center;gap:6px;"><span style="color:var(--renk-altin);flex-shrink:0;display:flex;"><?= ikon('triangle-alert', 15) ?></span> <?= guvenli($u['sebep']) ?></span>
                    <span class="tarih"><?= guvenli(date('d.m.Y', strtotime((string) $u['olusturma_tarihi']))) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php else: ?>
              <div class="bos-mini">Hiç uyarı almamış.</div>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($kullanici_gecmisi_goster_mi): ?>
    <div class="sekme-panel" id="sekme-islem-gecmisi">
      <h4>📜 İşlem Geçmişi <span style="font-weight:400;font-size:.78rem;color:var(--renk-metin-soluk);">(sadece yönetim görür)</span></h4>
      <?php if (!$islem_gecmisi_kayitlari): ?>
        <div class="bos-mini">Bu kullanıcıyla ilgili kayıtlı bir moderatör işlemi yok.</div>
      <?php else: ?>
        <div class="pf-gecmis-liste">
          <?php foreach ($islem_gecmisi_kayitlari as $ig): $igBilgi = eylem_etiketi_getir((string) $ig['eylem_tipi']); ?>
            <div class="pf-gecmis-satir">
              <span class="pf-gecmis-simge"><?= $igBilgi[1] ?></span>
              <div class="pf-gecmis-govde">
                <div class="pf-gecmis-baslik"><?= guvenli($igBilgi[0]) ?></div>
                <?php if (!empty($ig['detay'])): ?><div class="pf-gecmis-detay"><?= guvenli((string) $ig['detay']) ?></div><?php endif; ?>
                <?php if (!empty($ig['aktor_adi'])): ?><div class="pf-gecmis-detay">Yapan: <a href="<?= url('sayfalar/profil.php?k=' . urlencode($ig['aktor_adi'])) ?>">@<?= guvenli($ig['aktor_adi']) ?></a></div><?php endif; ?>
              </div>
              <span class="pf-gecmis-tarih"><?= guvenli(date('d.m.Y H:i', strtotime((string) $ig['olusturma_tarihi']))) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <?php if ($benim_admin_mi): ?><a class="pf-gecmis-tumunu" href="<?= url('yonetim/islem_gecmisi.php?hedef_id=' . (int) $kullanici['id']) ?>">Tüm işlem geçmişini gör →</a><?php endif; ?>
    </div>

    <div class="sekme-panel" id="sekme-icerik-gecmisi">
      <h4>📂 İçerik Geçmişi <span style="font-weight:400;font-size:.78rem;color:var(--renk-metin-soluk);">(sadece yönetim görür)</span></h4>
      <?php if (!$icerik_gecmisi_kayitlari): ?>
        <div class="bos-mini">Bu kullanıcının henüz forumda bir içeriği yok.</div>
      <?php else: ?>
        <div class="pf-gecmis-liste">
          <?php foreach ($icerik_gecmisi_kayitlari as $icg): ?>
            <a class="pf-gecmis-satir pf-gecmis-satir-link" href="<?= $icg['link'] ?>" target="_blank">
              <span class="pf-gecmis-simge"><?= $icg['tip'] === 'soru' ? '💬' : '💭' ?></span>
              <div class="pf-gecmis-govde">
                <div class="pf-gecmis-baslik"><?= guvenli((string) $icg['baslik']) ?><?php if ($icg['silindi']): ?> <span class="ozel-rozet" style="color:var(--renk-mevzu);">silindi</span><?php endif; ?></div>
                <?php if (!empty($icg['metin'])): ?><div class="pf-gecmis-detay"><?= guvenli(mb_substr((string) $icg['metin'], 0, 140)) ?></div><?php endif; ?>
                <?php if ($icg['silindi'] && !empty($icg['silinme_sebebi'])): ?><div class="pf-gecmis-detay" style="color:var(--renk-mevzu);">Silinme sebebi: <?= guvenli((string) $icg['silinme_sebebi']) ?></div><?php endif; ?>
              </div>
              <span class="pf-gecmis-tarih"><?= guvenli(date('d.m.Y H:i', strtotime((string) $icg['tarih']))) ?></span>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <a class="pf-gecmis-tumunu" href="<?= url('yonetim/kullanici_icerik_gecmisi.php?id=' . (int) $kullanici['id']) ?>">Tüm içerik geçmişini gör →</a>
    </div>

    <div class="sekme-panel" id="sekme-giris-gecmisi">
      <h4>🔑 Giriş Geçmişi <span style="font-weight:400;font-size:.78rem;color:var(--renk-metin-soluk);">(sadece yönetim görür)</span></h4>
      <?php if (!$giris_gecmisi_kayitlari): ?>
        <div class="bos-mini">Kayıtlı bir giriş geçmişi yok.</div>
      <?php else: ?>
        <div class="pf-gecmis-liste">
          <?php foreach ($giris_gecmisi_kayitlari as $gg): ?>
            <div class="pf-gecmis-satir">
              <span class="pf-gecmis-simge"><?= $gg['giris_tipi'] === 'google' ? '🔵' : '🔑' ?></span>
              <div class="pf-gecmis-govde">
                <div class="pf-gecmis-baslik"><?= $gg['giris_tipi'] === 'google' ? 'Google ile giriş' : 'Normal giriş' ?> <span style="color:var(--renk-metin-soluk);font-weight:400;">— <?= guvenli((string) ($gg['ip_adresi'] ?? 'bilinmiyor')) ?></span></div>
                <?php if (!empty($gg['tarayici'])): ?><div class="pf-gecmis-detay"><?= guvenli(mb_substr((string) $gg['tarayici'], 0, 120)) ?></div><?php endif; ?>
              </div>
              <span class="pf-gecmis-tarih"><?= guvenli(date('d.m.Y H:i', strtotime((string) $gg['giris_tarihi']))) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>
  </div>

  <!-- SAĞ: PROFİL YORUMLARI (kalıcı kenar çubuğu) -->
  <aside class="profil-bolum-sag">
    <div class="pyk-kutu" id="profilYorumlarKutu">
      <h4>💬 Profil Yorumları <span class="n" style="background:var(--renk-yuzey-alt);color:var(--renk-metin-soluk);border-radius:999px;padding:2px 9px;font-size:.72rem;"><?= count($yorumlar) ?></span></h4>
      <?php if (count($yorumlar) > 1): ?>
      <div class="pyk-filtre">
        <label><input type="radio" name="pykFiltre" value="hepsi" checked> herkesten</label>
        <label><input type="radio" name="pykFiltre" value="arkadas"> sadece arkadaşlardan</label>
      </div>
      <?php endif; ?>
      <?php
        $__yorum_taslak = (isset($_SESSION['filtre_taslak_yorum']) && (int) $_SESSION['filtre_taslak_yorum']['profil_sahibi_id'] === (int) $kullanici['id']) ? $_SESSION['filtre_taslak_yorum'] : null;
        unset($_SESSION['filtre_taslak_yorum']);
      ?>
      <?php if ($__yorum_taslak): ?>
        <div id="yorumFiltreUyari" style="padding:11px 14px;border-radius:12px;font-size:.85rem;margin-bottom:12px;font-weight:600;background:color-mix(in srgb,var(--renk-mevzu) 12%,transparent);border:1px solid color-mix(in srgb,var(--renk-mevzu) 35%,transparent);color:var(--renk-mevzu);">⚠️ Yorumunda izin verilmeyen bir ifade var ("<?= guvenli((string) $__yorum_taslak['kelime']) ?>"). Lütfen düzenleyip tekrar gönder.</div>
        <script>document.addEventListener('DOMContentLoaded',function(){var u=document.getElementById('yorumFiltreUyari');if(u){u.scrollIntoView({block:'center'});}});</script>
      <?php endif; ?>
      <?php if ($benim_id && !$etkilesim_engelli_mi && $duvar_yorumu_yazilabilir_mi): ?>
        <form class="yorum-formu" method="post" action="<?= url('islemler/profil_yorum_ekle.php') ?>">
          <input type="hidden" name="profil_sahibi_id" value="<?= (int) $kullanici['id'] ?>">
          <input type="hidden" name="donus" value="<?= guvenli($donus_url) ?>">
          <input type="text" name="yorum" maxlength="500" placeholder="Bir yorum bırak..." required value="<?= guvenli((string) ($__yorum_taslak['yorum'] ?? '')) ?>">
          <button type="submit">Gönder</button>
        </form>
      <?php elseif ($benim_id && !$etkilesim_engelli_mi && !$kendi_profilim_mi): ?>
        <div style="padding:9px 14px;border-radius:10px;font-size:.82rem;margin-bottom:12px;background:var(--renk-yuzey-alt);color:var(--renk-metin-soluk);">🔒 Bu kullanıcı duvarına <?= $arkadas_durumu['durum'] === 'arkadas' ? 'yorum' : 'sadece arkadaşlarından yorum' ?> kabul etmiyor.</div>
      <?php endif; ?>
      <?php if ($yorumlar): ?>
        <?php foreach ($yorumlar as $y): $yazanArkadasMi = in_array((int) $y['yazan_id'], $arkadas_id_seti, true); ?>
          <div class="yorum-satir" data-arkadas="<?= $yazanArkadasMi ? '1' : '0' ?>">
            <a href="<?= url('sayfalar/profil.php?k=' . urlencode($y['yazan_adi'])) ?>" class="av" style="overflow:hidden;text-decoration:none;">
              <?php if (!empty($y['yazan_avatar'])): ?>
                <img src="<?= guvenli($y['yazan_avatar']) ?>" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:50%;">
              <?php else: ?>
                <?= guvenli(mb_strtoupper(mb_substr($y['yazan_adi'], 0, 1, 'UTF-8'), 'UTF-8')) ?>
              <?php endif; ?>
            </a>
            <div class="yorum-govde">
              <div class="yorum-ust-satir">
                <a href="<?= url('sayfalar/profil.php?k=' . urlencode($y['yazan_adi'])) ?>" class="ad" style="color:inherit;text-decoration:none;"><?= guvenli($y['yazan_adi']) ?></a>
                <span class="tarih"><?= guvenli(date('d.m.Y H:i', strtotime((string) $y['olusturma_tarihi']))) ?></span>
              </div>
              <div class="yorum-metin"><?= nl2br(guvenli($y['yorum'])) ?></div>
              <?php if ($benim_id && ($benim_id === (int) $y['yazan_id'] || $kendi_profilim_mi || kullanici_admin_mi($pdo, $benim_id))): ?>
                <form method="post" action="<?= url('islemler/profil_yorum_sil.php') ?>">
                  <input type="hidden" name="yorum_id" value="<?= (int) $y['id'] ?>">
                  <input type="hidden" name="donus" value="<?= guvenli($donus_url) ?>">
                  <button type="submit" class="yorum-sil">Sil</button>
                </form>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="bos-mini">Henüz yorum yok. İlk yorumu sen bırak.</div>
      <?php endif; ?>
    </div>
  </aside>
</div>

<script>
(function () {
  var cubuk = document.getElementById('profil-sekmeleri');
  if (!cubuk) return;

  function sekmeyeGit(hedefId) {
    var dugme = cubuk.querySelector('.pf-sekme-dugme[data-hedef="' + hedefId + '"]');
    var panel = document.getElementById(hedefId);
    if (!dugme || !panel) return;
    document.querySelectorAll('.pf-sekme-dugme').forEach(function (b) { b.classList.remove('aktif'); });
    document.querySelectorAll('.sekme-panel').forEach(function (p) { p.classList.remove('aktif'); });
    dugme.classList.add('aktif');
    panel.classList.add('aktif');
    panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  cubuk.addEventListener('click', function (e) {
    var btn = e.target.closest('.pf-sekme-dugme');
    if (btn) sekmeyeGit(btn.dataset.hedef);
  });
})();

(function () {
  var radyolar = document.querySelectorAll('input[name="pykFiltre"]');
  if (!radyolar.length) return;
  radyolar.forEach(function (r) {
    r.addEventListener('change', function () {
      var sadeceArkadas = document.querySelector('input[name="pykFiltre"]:checked').value === 'arkadas';
      document.querySelectorAll('#profilYorumlarKutu .yorum-satir').forEach(function (satir) {
        satir.hidden = sadeceArkadas && satir.getAttribute('data-arkadas') !== '1';
      });
    });
  });
})();

(function () {
  var btn = document.querySelector('[data-profil-paylas]');
  if (!btn) return;
  btn.addEventListener('click', function () {
    var link = btn.getAttribute('data-link');
    var bitti = function () {
      var eski = btn.innerHTML;
      btn.textContent = '✓';
      setTimeout(function () { btn.innerHTML = eski; }, 1400);
    };
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(link).then(bitti).catch(function () {});
    }
  });
})();

(function () {
  var dugme = document.getElementById('modAcDugme');
  var arkaplan = document.getElementById('modModalArkaplan');
  var kapat = document.getElementById('modModalKapat');
  if (!arkaplan) return;
  function ac() { arkaplan.hidden = false; }
  function kapatModal() { arkaplan.hidden = true; }
  if (dugme) dugme.addEventListener('click', ac);
  if (kapat) kapat.addEventListener('click', kapatModal);
  arkaplan.addEventListener('click', function (e) { if (e.target === arkaplan) kapatModal(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') kapatModal(); });
})();

(function () {
  var form = document.getElementById('pkTesekkurForm');
  if (!form) return;
  var btn = document.getElementById('pkTesekkurBtn');
  form.addEventListener('submit', function (e) {
    if (form.dataset.gonderildi === '1') return;
    e.preventDefault();
    form.dataset.gonderildi = '1';
    tesekkurPatlat(btn);
    setTimeout(function () { form.submit(); }, 520);
  });
  function tesekkurPatlat(el) {
    var dikdortgen = el.getBoundingClientRect();
    var cx = dikdortgen.left + dikdortgen.width / 2;
    var cy = dikdortgen.top + dikdortgen.height / 2;
    var semboller = ['🙏', '💛', '✨', '⭐', '💚'];
    for (var i = 0; i < 16; i++) {
      var s = document.createElement('span');
      s.className = 'pk-tesekkur-parcacik';
      s.textContent = semboller[Math.floor(Math.random() * semboller.length)];
      var aci = Math.random() * Math.PI * 2;
      var mesafe = 55 + Math.random() * 75;
      var dx = Math.cos(aci) * mesafe;
      var dy = Math.sin(aci) * mesafe - 25;
      s.style.left = cx + 'px';
      s.style.top = cy + 'px';
      s.style.setProperty('--dx', dx + 'px');
      s.style.setProperty('--dy', dy + 'px');
      s.style.animationDelay = (Math.random() * 0.12) + 's';
      document.body.appendChild(s);
      (function (el2) { setTimeout(function () { el2.remove(); }, 1000); })(s);
    }
  }
})();
</script>
<?php require __DIR__ . '/../dahil/sayfa_sonu.php'; ?>
