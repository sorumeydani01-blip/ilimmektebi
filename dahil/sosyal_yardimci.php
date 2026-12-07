<?php
declare(strict_types=1);

require_once __DIR__ . '/ikon_yardimci.php';

/**
 * Profil / arkadaşlık / rütbe gösterimiyle ilgili ortak yardımcı fonksiyonlar.
 * Yetki (permission) kontrolü dahil/yetki_kontrol.php içinde kalır; bu dosya
 * sadece sosyal/profil gösterim mantığını barındırır.
 */

/**
 * Kullanıcı adından sabit (deterministik) bir avatar renk sınıfı üretir —
 * mesaj listesinde / profilde her kullanıcının avatarı aynı renkte kalır
 * ama kullanıcıdan kullanıcıya farklılaşır (site tema tokenlarına dayalı).
 */
function avatar_renk_sinifi(string $ad): string
{
    $paletler = ['av-r1', 'av-r2', 'av-r3', 'av-r4', 'av-r5', 'av-r6'];
    $toplam = 0;
    foreach (str_split($ad) as $harf) {
        $toplam += ord($harf);
    }
    return $paletler[$toplam % count($paletler)];
}

function kullanici_getir_by_id(PDO $pdo, int $id): ?array
{
    $ifade = $pdo->prepare('SELECT * FROM kullanicilar WHERE id = ? LIMIT 1');
    $ifade->execute([$id]);
    $satir = $ifade->fetch();
    return $satir ?: null;
}

function kullanici_getir_by_adi(PDO $pdo, string $kullanici_adi): ?array
{
    $ifade = $pdo->prepare('SELECT * FROM kullanicilar WHERE kullanici_adi = ? LIMIT 1');
    $ifade->execute([$kullanici_adi]);
    $satir = $ifade->fetch();
    return $satir ?: null;
}

/**
 * Bir kullanıcının aldığı toplam teşekkür sayısını döner (profilde gösterilir).
 */
function tesekkur_sayisi(PDO $pdo, int $kullanici_id): int
{
    $ifade = $pdo->prepare('SELECT COUNT(*) FROM tesekkurler WHERE edilen_id = ?');
    $ifade->execute([$kullanici_id]);
    return (int) $ifade->fetchColumn();
}

/**
 * Bir kullanıcının başka birine daha önce teşekkür edip etmediğini döner
 * (teşekkür butonu kişi başı yalnızca bir kez işaretlenebilsin diye).
 */
function tesekkur_etmis_mi(PDO $pdo, int $eden_id, int $edilen_id): bool
{
    $ifade = $pdo->prepare('SELECT 1 FROM tesekkurler WHERE eden_id = ? AND edilen_id = ? LIMIT 1');
    $ifade->execute([$eden_id, $edilen_id]);
    return (bool) $ifade->fetchColumn();
}

/**
 * Bir kullanıcının profilde gösterilecek rütbe bilgisini hesaplar:
 * admin ise "Admin", aktif moderatör ise kendi moderator_rutbesi,
 * ikisi de değilse puana göre normal rütbe adı.
 */
function kullanici_rutbe_bilgisi(PDO $pdo, array $kullanici): array
{
    $kullanici_id = (int) $kullanici['id'];

    if (kullanici_admin_mi($pdo, $kullanici_id)) {
        return ['etiket' => 'Admin', 'tip' => 'admin', 'simge' => '👑'];
    }

    $modBilgisi = moderator_bilgisi_getir($pdo, $kullanici_id);
    if ($modBilgisi && kullanici_aktif_moderator_mu($pdo, $kullanici_id)) {
        $ad = $modBilgisi['moderator_rutbesi'] ?: 'moderator';
        $okunakli = ucwords(str_replace('_', ' ', (string) $ad));
        return ['etiket' => $okunakli, 'tip' => 'moderator', 'simge' => '🛡️'];
    }

    // Admin bir kullanıcıya elle bir rütbe atamışsa (manuel_rutbe_id), puana
    // bakılmaksızın o rütbe gösterilir — admin bunu her an değiştirip
    // temizleyebilir (temizlenince otomatik/puan bazlı hesaplamaya döner).
    if (!empty($kullanici['manuel_rutbe_id'])) {
        $ifade = $pdo->prepare('SELECT * FROM rutbeler WHERE id = ? LIMIT 1');
        $ifade->execute([(int) $kullanici['manuel_rutbe_id']]);
        $manuelRutbe = $ifade->fetch();
        if ($manuelRutbe) {
            return ['etiket' => $manuelRutbe['isim'], 'tip' => 'manuel', 'simge' => '🎖️'];
        }
    }

    $ifade = $pdo->prepare('SELECT * FROM rutbeler WHERE min_puan <= ? AND (max_puan IS NULL OR max_puan >= ?) ORDER BY sira_no DESC LIMIT 1');
    $ifade->execute([$kullanici['puan'], $kullanici['puan']]);
    $rutbe = $ifade->fetch();
    return ['etiket' => $rutbe['isim'] ?? 'yeni_uye', 'tip' => 'normal', 'simge' => '🏅'];
}

/**
 * Moderatör rütbesi (ünvanı) listesini döner — yonetim panelinde admin
 * tarafından yönetilir (yonetim/rutbeler.php, "Moderatör Rütbeleri" bölümü).
 */
function moderator_rutbe_listesi(PDO $pdo): array
{
    return $pdo->query('SELECT * FROM moderator_rutbeleri ORDER BY sira_no ASC, id ASC')->fetchAll();
}

/**
 * İki kullanıcı arasındaki arkadaşlık durumunu döner:
 * 'kendisi' | 'arkadas' | 'istek_gonderildi' (ben gönderdim) |
 * 'istek_bekliyor' (o gönderdi, bende cevap bekliyor) | 'yok'
 * Dönen dizi: ['durum' => ..., 'istek_id' => int|null]
 */
function arkadaslik_durumu(PDO $pdo, int $benim_id, int $diger_id): array
{
    if ($benim_id === $diger_id) {
        return ['durum' => 'kendisi', 'istek_id' => null];
    }

    $kucuk = min($benim_id, $diger_id);
    $buyuk = max($benim_id, $diger_id);
    $ifade = $pdo->prepare('SELECT 1 FROM arkadasliklar WHERE kullanici_id_kucuk = ? AND kullanici_id_buyuk = ? LIMIT 1');
    $ifade->execute([$kucuk, $buyuk]);
    if ($ifade->fetchColumn()) {
        return ['durum' => 'arkadas', 'istek_id' => null];
    }

    $ifade = $pdo->prepare("SELECT id FROM arkadas_istekleri WHERE gonderen_id = ? AND alici_id = ? AND durum = 'bekliyor' LIMIT 1");
    $ifade->execute([$benim_id, $diger_id]);
    $istek_id = $ifade->fetchColumn();
    if ($istek_id) {
        return ['durum' => 'istek_gonderildi', 'istek_id' => (int) $istek_id];
    }

    $ifade = $pdo->prepare("SELECT id FROM arkadas_istekleri WHERE gonderen_id = ? AND alici_id = ? AND durum = 'bekliyor' LIMIT 1");
    $ifade->execute([$diger_id, $benim_id]);
    $istek_id = $ifade->fetchColumn();
    if ($istek_id) {
        return ['durum' => 'istek_bekliyor', 'istek_id' => (int) $istek_id];
    }

    return ['durum' => 'yok', 'istek_id' => null];
}

function arkadas_listesi_getir(PDO $pdo, int $kullanici_id): array
{
    $ifade = $pdo->prepare(
        'SELECT k.* FROM arkadasliklar a
         JOIN kullanicilar k ON k.id = IF(a.kullanici_id_kucuk = ?, a.kullanici_id_buyuk, a.kullanici_id_kucuk)
         WHERE a.kullanici_id_kucuk = ? OR a.kullanici_id_buyuk = ?
         ORDER BY k.kullanici_adi ASC'
    );
    $ifade->execute([$kullanici_id, $kullanici_id, $kullanici_id]);
    return $ifade->fetchAll();
}

/**
 * Bir kullanıcıya gelen, henüz yanıtlanmamış arkadaşlık isteklerini,
 * gönderen kişinin bilgileriyle birlikte döner (profil sayfasındaki
 * "Gelen Arkadaşlık İstekleri" kutusu için — kabul/reddet orada,
 * kişinin kendi profiline gitmeye gerek kalmadan yapılabilsin diye).
 */
function gelen_arkadas_istekleri_getir(PDO $pdo, int $kullanici_id): array
{
    $ifade = $pdo->prepare(
        'SELECT ai.id AS istek_id, k.id, k.kullanici_adi, k.avatar_url
         FROM arkadas_istekleri ai
         JOIN kullanicilar k ON k.id = ai.gonderen_id
         WHERE ai.alici_id = ? AND ai.durum = "bekliyor"
         ORDER BY ai.olusturma_tarihi DESC'
    );
    $ifade->execute([$kullanici_id]);
    return $ifade->fetchAll();
}

/**
 * Açık/göreli bir "dönüş" hedefini doğrular; sadece site içi, '/'
 * ile başlayan ve '://' içermeyen yollara izin verir (open-redirect koruması).
 */
function guvenli_yonlendirme(?string $hedef, string $yedek): string
{
    if ($hedef && str_starts_with($hedef, '/') && !str_starts_with($hedef, '//') && !str_contains($hedef, '://')) {
        return $hedef;
    }
    return $yedek;
}

/**
 * Forum (Sosyal Alan) soru kategorileri: kod => [etiket, simge, renk-değişken-adı].
 * 'renk' değeri site paletindeki --renk-<renk> değişkenine karşılık gelir.
 * Kategoriler forum_kategoriler tablosunda tutulur ve yönetim panelinden
 * eklenip/düzenlenebilir; burada istek başına tek sorgu ile önbelleğe alınır.
 */
function forum_kategoriler(PDO $pdo): array
{
    static $onbellek = null;
    if ($onbellek !== null) {
        return $onbellek;
    }
    $ifade = $pdo->query('SELECT kod, etiket, simge, renk FROM forum_kategoriler WHERE aktif = 1 ORDER BY sira_no ASC, id ASC');
    $sonuc = [];
    foreach ($ifade->fetchAll() as $satir) {
        $sonuc[$satir['kod']] = ['etiket' => $satir['etiket'], 'simge' => $satir['simge'], 'renk' => $satir['renk']];
    }
    return $onbellek = $sonuc;
}

function forum_kategori_bilgisi(PDO $pdo, string $kod): array
{
    $tum = forum_kategoriler($pdo);
    return $tum[$kod] ?? ['etiket' => guvenli($kod), 'simge' => '📝', 'renk' => 'vurgu'];
}

/**
 * Bir kategorinin "renk" alanını kullanılabilir bir CSS renk değerine çevirir.
 * İki türü destekler: site paletindeki hazır isimler (vurgu/altin/hasen/mevzu
 * -> var(--renk-vurgu) vb.) veya admin panelinden girilmiş özel bir hex kod
 * (#10b981 gibi), ki bu durumda doğrudan o hex değeri döner.
 */
function forum_kategori_renk_css(string $renk): string
{
    if (preg_match('/^#[0-9a-fA-F]{6}$/', $renk)) {
        return $renk;
    }
    $guvenliAd = preg_replace('/[^a-z]/', '', strtolower($renk)) ?: 'vurgu';
    return 'var(--renk-' . $guvenliAd . ')';
}

/**
 * Bir girişi giris_gecmisi tablosuna kaydeder (IP + tarayıcı bilgisi).
 * giris_islem.php ve google_giris_geri_don.php'den, oturum açıldığı anda çağrılır.
 */
function giris_kaydet(PDO $pdo, int $kullanici_id, string $giris_tipi = 'normal'): void
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $tarayici = $_SERVER['HTTP_USER_AGENT'] ?? null;
    if ($tarayici !== null && mb_strlen($tarayici) > 255) {
        $tarayici = mb_substr($tarayici, 0, 255);
    }
    $pdo->prepare('INSERT INTO giris_gecmisi (kullanici_id, ip_adresi, tarayici, giris_tipi) VALUES (?, ?, ?, ?)')
        ->execute([$kullanici_id, $ip, $tarayici, $giris_tipi]);
}

/**
 * Bir kullanıcıya puan ekler (negatif de olabilir) ve bunu puan_gecmisi
 * tablosuna kaydeder. Günlük/haftalık/aylık/genel sıralama tabloları bu
 * geçmiş kayıtları toplayarak hesaplanır. Tüm puan verme işlemleri (kayıt
 * bonusu, soru sorma, cevap verme vb.) bu fonksiyon üzerinden yapılmalı —
 * doğrudan "UPDATE kullanicilar SET puan = puan + X" yazılmamalı.
 */
function puan_ekle(PDO $pdo, int $kullanici_id, int $miktar, string $sebep): void
{
    if ($miktar === 0) {
        return;
    }
    $pdo->prepare('UPDATE kullanicilar SET puan = puan + ? WHERE id = ?')->execute([$miktar, $kullanici_id]);
    $pdo->prepare('INSERT INTO puan_gecmisi (kullanici_id, puan, sebep) VALUES (?, ?, ?)')->execute([$kullanici_id, $miktar, $sebep]);
}

/**
 * Belirli bir dönem için puan sıralaması döner. donem: 'gun' | 'hafta' | 'ay' | 'genel'.
 * 'genel' dönemde kullanicilar.puan (tüm zamanların toplamı) esas alınır;
 * diğer dönemlerde puan_gecmisi tablosundaki ilgili tarih aralığı toplanır.
 */
/**
 * Her satırda hem o dönemde kazanılan puanı ('donem_puani', listede gösterilen)
 * hem de kullanıcının gerçek toplam puanını ('puan', rütbe hesaplamasında
 * kullanılır — kullanici_rutbe_bilgisi() bu alanı bekler) döner.
 */
function forum_lider_tablosu(PDO $pdo, string $donem, int $limit = 10): array
{
    if ($donem === 'genel') {
        $ifade = $pdo->prepare(
            "SELECT id, kullanici_adi, avatar_url, puan, manuel_rutbe_id, puan AS donem_puani FROM kullanicilar
             WHERE hesap_durumu = 'aktif' ORDER BY puan DESC, id ASC LIMIT " . max(1, $limit)
        );
        $ifade->execute();
        return $ifade->fetchAll();
    }

    $kosul = match ($donem) {
        'gun'   => 'p.olusturma_tarihi >= CURDATE()',
        'hafta' => 'YEARWEEK(p.olusturma_tarihi, 1) = YEARWEEK(CURDATE(), 1)',
        'ay'    => 'p.olusturma_tarihi >= DATE_FORMAT(CURDATE(), "%Y-%m-01")',
        default => 'p.olusturma_tarihi >= CURDATE()',
    };

    $ifade = $pdo->prepare(
        "SELECT k.id, k.kullanici_adi, k.avatar_url, k.puan, k.manuel_rutbe_id, SUM(p.puan) AS donem_puani
         FROM puan_gecmisi p
         JOIN kullanicilar k ON k.id = p.kullanici_id
         WHERE k.hesap_durumu = 'aktif' AND {$kosul}
         GROUP BY k.id, k.kullanici_adi, k.avatar_url, k.puan, k.manuel_rutbe_id
         HAVING SUM(p.puan) > 0
         ORDER BY donem_puani DESC, k.id ASC
         LIMIT " . max(1, $limit)
    );
    $ifade->execute();
    return $ifade->fetchAll();
}

/**
 * Bir kullanıcının "çevrimiçi" / "son görülme" metnini hesaplar.
 * Gerçek zamanlı bir yoklama (heartbeat) olmadığından son_giris_tarihi'ne
 * dayanır: 5 dakikadan az ise "Çevrimiçi" sayılır, aksi halde "Bugün/Dün/
 * tarih HH:MM'de görüldü" biçiminde dürüst bir yaklaşık metin döner.
 *
 * Gizlilik ayarlarını da gözetir: $kisi['cevrimici_gizli'] açıksa canlı
 * "Çevrimiçi" durumu hiç gösterilmez; $kisi['son_gorulme_gizli'] açıksa veya
 * $goruntuleyen_son_gorulme_kapali_mi true ise (WhatsApp tarzı KARŞILIKLILIK:
 * sen kendi son görülmeni gizlediysen başkalarınınkini de göremezsin) geçmiş
 * "X önce görüldü" metni gösterilmez.
 */
function kullanici_cevrimici_bilgisi(array $kisi, bool $goruntuleyen_son_gorulme_kapali_mi = false): array
{
    $sonGiris = $kisi['son_giris_tarihi'] ?? null;
    if (!$sonGiris) {
        return ['cevrimici' => false, 'metin' => ''];
    }
    $zaman = strtotime((string) $sonGiris);
    if ($zaman === false) {
        return ['cevrimici' => false, 'metin' => ''];
    }
    $simdi = time();
    $gercektenCevrimici = ($simdi - $zaman) < 300;

    if ($gercektenCevrimici && empty($kisi['cevrimici_gizli'])) {
        return ['cevrimici' => true, 'metin' => 'Çevrimiçi'];
    }
    if (!empty($kisi['son_gorulme_gizli']) || $goruntuleyen_son_gorulme_kapali_mi) {
        return ['cevrimici' => false, 'metin' => ''];
    }
    $bugunMu = date('Y-m-d', $zaman) === date('Y-m-d', $simdi);
    $dunMu = date('Y-m-d', $zaman) === date('Y-m-d', $simdi - 86400);
    if ($bugunMu) {
        return ['cevrimici' => false, 'metin' => 'Bugün ' . date('H:i', $zaman) . ' tarihinde görüldü'];
    }
    if ($dunMu) {
        return ['cevrimici' => false, 'metin' => 'Dün ' . date('H:i', $zaman) . ' tarihinde görüldü'];
    }
    return ['cevrimici' => false, 'metin' => date('d.m.Y H:i', $zaman) . ' tarihinde görüldü'];
}

/**
 * Bir kullanıcının kendi "son görülme" bilgisini gizleyip gizlemediği —
 * kullanici_cevrimici_bilgisi()'ye karşılıklılık parametresi olarak geçmek
 * için (sen gizlediysen başkalarınınkini de göremezsin).
 */
function kullanici_son_gorulme_kapali_mi(PDO $pdo, ?int $kullanici_id): bool
{
    if (!$kullanici_id) {
        return false;
    }
    $ifade = $pdo->prepare('SELECT son_gorulme_gizli FROM kullanicilar WHERE id = ? LIMIT 1');
    $ifade->execute([$kullanici_id]);
    return (bool) $ifade->fetchColumn();
}

/**
 * Okundu bilgisi (mavi/çift tik) bir kullanıcı için açık mı — WhatsApp
 * tarzı karşılıklılık: iki taraftan biri kapattıysa, ikisi de diğerinin
 * okudu-bilgisini göremez. Mesajın DB'deki gerçek okundu_mu durumu her
 * zaman doğru tutulur, sadece görsel çift-tik gösterimi bu fonksiyona göre
 * bastırılır.
 */
function okundu_bilgisi_acik_mi(PDO $pdo, int $kullanici_id): bool
{
    $ifade = $pdo->prepare('SELECT okundu_bilgisi_kapali FROM kullanicilar WHERE id = ? LIMIT 1');
    $ifade->execute([$kullanici_id]);
    $deger = $ifade->fetchColumn();
    return $deger === false ? true : !((bool) $deger);
}

/**
 * Bir kullanıcının profil duvarına ($sahip) $yazan_id'nin yorum yazıp
 * yazamayacağını, $sahip'in duvar_yorum_izni ayarına göre belirler.
 * Profil sahibinin kendi duvarına yazması her zaman serbesttir.
 */
function duvar_yorumu_yazilabilir_mi(array $sahip, int $yazan_id, string $arkadaslik_durumu): bool
{
    if ($yazan_id === (int) $sahip['id']) {
        return true;
    }
    $izin = $sahip['duvar_yorum_izni'] ?? 'herkes';
    if ($izin === 'kapali') {
        return false;
    }
    if ($izin === 'arkadaslar') {
        return $arkadaslik_durumu === 'arkadas';
    }
    return true;
}

/**
 * $alici'nin dm_izni ayarına göre $gonderen_id'nin ona özel mesaj
 * gönderip gönderemeyeceğini belirler.
 */
function dm_gonderilebilir_mi(array $alici, int $gonderen_id, string $arkadaslik_durumu): bool
{
    if ($gonderen_id === (int) $alici['id']) {
        return false;
    }
    $izin = $alici['dm_izni'] ?? 'herkes';
    if ($izin === 'kimse') {
        return false;
    }
    if ($izin === 'arkadaslar') {
        return $arkadaslik_durumu === 'arkadas';
    }
    return true;
}

/**
 * Bir bildirim tipinin kullanıcı için açık olup olmadığını kontrol eder
 * (Profil Ayarları > Bildirim Tercihleri sekmesi). $alan sabit bir
 * beyaz-liste ile sınırlı (SQL enjeksiyonuna karşı), kolon okunamazsa
 * (ör. eski bir satır/önbellek) varsayılan olarak AÇIK kabul edilir.
 */
/**
 * Mod/admin'in forum içeriği silerken seçtiği standart sebep listesi.
 * islemler/forum_soru_sil_islem.php, forum_cevap_sil_islem.php,
 * yonetim/sikayet_detay.php ve bildirim_goruntule() ortak kullanır.
 */
function icerik_silme_sebepleri(): array
{
    return [
        'kurallara_aykiri' => 'Site kurallarına aykırı içerik',
        'yanlis_bilgi'      => 'Yanlış/yanıltıcı bilgi içeriyor',
        'spam'              => 'Spam veya alakasız içerik',
        'hakaret'           => 'Hakaret/saygısızlık içeriyor',
        'tekrar'            => 'Daha önce sorulmuş/cevaplanmış (tekrar)',
        'diger'             => 'Diğer',
    ];
}

/**
 * İçerik tipine göre (ayet/hadis/soru/cevap/kullanici) önceden tanımlı
 * şikayet sebebi seçenekleri. islemler/sikayet_gonder.php ve
 * sikayet_sebep_alanlari_html() tarafından kullanılır.
 */
function sikayet_sebep_secenekleri(string $icerik_tipi): array
{
    $ortak = ['diger' => 'Diğer (açıklama gir)'];
    switch ($icerik_tipi) {
        case 'ayet':
            return [
                'arapca_hatasi' => 'Arapça metin hatalı',
                'meal_hatasi'   => 'Meal/çeviri hatalı',
                'tefsir_hatasi' => 'Tefsir açıklaması hatalı/yanıltıcı',
                'kaynak_hatasi' => 'Kaynak bilgisi hatalı',
            ] + $ortak;
        case 'hadis':
            return [
                'arapca_hatasi' => 'Arapça metin hatalı',
                'ceviri_hatasi' => 'Çeviri/tercüme hatalı',
                'kaynak_hatasi' => 'Kaynak/numara hatalı',
                'isnad_hatasi'  => 'Ravi/isnad bilgisi hatalı',
            ] + $ortak;
        case 'soru':
            return [
                'kurallara_aykiri' => 'Site kurallarına aykırı içerik',
                'spam'             => 'Spam veya alakasız içerik',
                'yanlis_bilgi'     => 'Yanlış/yanıltıcı bilgi içeriyor',
                'hakaret'          => 'Hakaret/saygısızlık içeriyor',
                'tekrar'           => 'Daha önce sorulmuş (tekrar)',
            ] + $ortak;
        case 'cevap':
            return [
                'kurallara_aykiri' => 'Site kurallarına aykırı içerik',
                'yanlis_bilgi'     => 'Yanlış/yanıltıcı bilgi içeriyor',
                'kaynaksiz_iddia'  => 'Kaynaksız/uydurma iddia',
                'hakaret'          => 'Hakaret/saygısızlık içeriyor',
                'spam'             => 'Spam veya alakasız içerik',
            ] + $ortak;
        case 'kullanici':
            return [
                'taciz'           => 'Taciz/rahatsız edici davranış',
                'sahte_hesap'     => 'Sahte hesap/kimlik',
                'uygunsuz_icerik' => 'Uygunsuz profil fotoğrafı/içeriği',
                'spam'            => 'Spam',
            ] + $ortak;
        default:
            return $ortak;
    }
}

/**
 * Yukarıdaki seçeneklerden bir <select> + isteğe bağlı açıklama <input>'u
 * HTML olarak üretir. İçerik detay sayfalarındaki "Şikayet Et" formlarında
 * eski serbest-metin input'un yerine kullanılır.
 */
function sikayet_sebep_alanlari_html(string $icerik_tipi): string
{
    $secenekler = sikayet_sebep_secenekleri($icerik_tipi);
    ob_start();
    ?>
    <select name="sebep_kodu" required style="flex:1;min-width:180px;padding:9px 13px;border-radius:9px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);font-size:.84rem;">
      <option value="">— Şikayet sebebi seç —</option>
      <?php foreach ($secenekler as $__kod => $__etiket): ?>
        <option value="<?= guvenli($__kod) ?>"><?= guvenli($__etiket) ?></option>
      <?php endforeach; ?>
    </select>
    <input type="text" name="sebep_aciklama" maxlength="400" placeholder="İsteğe bağlı ek açıklama..." style="flex:1;min-width:160px;padding:9px 13px;border-radius:9px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);font-size:.84rem;">
    <?php
    return ob_get_clean();
}

function bildirim_tercihi_acik_mi(PDO $pdo, int $kullanici_id, string $alan): bool
{
    static $izinliAlanlar = ['bildirim_cevap', 'bildirim_tesekkur', 'bildirim_duvar_yorum', 'bildirim_arkadaslik', 'bildirim_mesaj'];
    if (!in_array($alan, $izinliAlanlar, true)) {
        return true;
    }
    $ifade = $pdo->prepare("SELECT $alan FROM kullanicilar WHERE id = ? LIMIT 1");
    $ifade->execute([$kullanici_id]);
    $deger = $ifade->fetchColumn();
    return $deger === false ? true : (bool) $deger;
}

/**
 * Bir kullanıcının aldığı uyarı sayısı (profildeki istatistik kutusu için).
 */
function kullanici_uyari_sayisi(PDO $pdo, int $kullanici_id): int
{
    $ifade = $pdo->prepare('SELECT COUNT(*) FROM kullanici_uyarilari WHERE kullanici_id = ?');
    $ifade->execute([$kullanici_id]);
    return (int) $ifade->fetchColumn();
}

/**
 * Bir kullanıcının aldığı uyarıları (en yeniden eskiye) döner — sadece
 * profil sahibi ve admin/moderatöre gösterilir (bkz. profil.php Hakkında
 * sekmesi), herkese açık değildir.
 */
function kullanici_uyarilari_getir(PDO $pdo, int $kullanici_id, int $limit = 20): array
{
    $ifade = $pdo->prepare(
        'SELECT u.*, k.kullanici_adi AS veren_adi FROM kullanici_uyarilari u
         JOIN kullanicilar k ON k.id = u.veren_id
         WHERE u.kullanici_id = ? ORDER BY u.olusturma_tarihi DESC LIMIT ' . max(1, $limit)
    );
    $ifade->execute([$kullanici_id]);
    return $ifade->fetchAll();
}

/**
 * Bir kullanıcıya admin/moderatör tarafından uyarı kaydeder.
 */
function kullanici_uyari_ver(PDO $pdo, int $kullanici_id, int $veren_id, string $sebep): void
{
    $ifade = $pdo->prepare('INSERT INTO kullanici_uyarilari (kullanici_id, veren_id, sebep) VALUES (?, ?, ?)');
    $ifade->execute([$kullanici_id, $veren_id, $sebep]);
}

/**
 * Bir sohbet kişisi için açılır "⋮" seçenekler panelini (Sabitle, Profili
 * Gör, Şikayet Et, Engelle/Engeli Kaldır) üretir. Hem mesaj kenar
 * satırlarında hem de açık sohbetin üst başlığında kullanılır.
 */
function mesaj_kebap_panel_render(PDO $pdo, array $kisi, int $benim_id, string $donus_url): string
{
    $karsiId = (int) $kisi['id'];
    $engellendiMi = kullanici_engelledi_mi($pdo, $benim_id, $karsiId);
    $engelEtiketi = ($engellendiMi ? ikon('check') : ikon('block')) . ' <span>' . ($engellendiMi ? 'Engeli Kaldır' : 'Engelle') . '</span>';
    $profilLink = url('sayfalar/profil.php?k=' . urlencode($kisi['kullanici_adi']));
    ob_start();
    ?>
    <button type="button" class="mp-kebap-dugme" data-mp-kebap-ac aria-haspopup="true" aria-expanded="false" aria-label="Sohbet seçenekleri">⋮</button>
    <div class="mp-kebap-panel" hidden data-mp-karsi-id="<?= $karsiId ?>">
      <button type="button" class="mp-kebap-oge" data-mp-sabitle><?= ikon('pin') ?> <span data-mp-sabitle-metin>Üste İğnele</span></button>
      <a class="mp-kebap-oge" href="<?= $profilLink ?>"><?= ikon('user') ?> <span>Profili Gör</span></a>
      <form method="post" action="<?= url('islemler/sohbet_temizle_islem.php') ?>" class="mp-kebap-form" onsubmit="return confirm('Bu sohbeti sadece kendi tarafında temizlemek istediğine emin misin? Geçmiş mesajlar senin görünümünden kalkar, karşı taraf etkilenmez.');">
        <input type="hidden" name="karsi_id" value="<?= $karsiId ?>">
        <input type="hidden" name="donus" value="<?= guvenli($donus_url) ?>">
        <button type="submit" class="mp-kebap-oge"><?= ikon('trash') ?> <span>Sohbeti Temizle</span></button>
      </form>
      <form method="post" action="<?= url('islemler/engelle_islem.php') ?>" class="mp-kebap-form">
        <input type="hidden" name="kullanici_id" value="<?= $karsiId ?>">
        <input type="hidden" name="donus" value="<?= guvenli($donus_url) ?>">
        <button type="submit" class="mp-kebap-oge mp-kebap-tehlike"><?= $engelEtiketi ?></button>
      </form>
      <button type="button" class="mp-kebap-oge" data-mp-sikayet-goster><?= ikon('flag') ?> <span>Şikayet Et</span></button>
      <form method="post" action="<?= url('islemler/sikayet_gonder.php') ?>" class="mp-kebap-sikayet-form" hidden data-mp-sikayet-form>
        <input type="hidden" name="icerik_tipi" value="kullanici">
        <input type="hidden" name="icerik_id" value="<?= $karsiId ?>">
        <input type="hidden" name="donus" value="<?= guvenli($donus_url) ?>">
        <?= sikayet_sebep_alanlari_html('kullanici') ?>
        <button type="submit">Gönder</button>
      </form>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * Mesajlar sayfasının sol sütunundaki konuşma satırlarını (WhatsApp Web
 * tarzı kişi listesi) HTML olarak üretir. mesajlar.php ve mesaj.php aynı
 * listeyi kullanır; $aktif_karsi_id o an açık olan sohbeti vurgulamak için.
 */
function mesaj_kenar_satirlari_render(PDO $pdo, array $konusmalar, int $benim_id, ?int $aktif_karsi_id): string
{
    if (!$konusmalar) {
        return '<div class="mp-kenar-bos">Henüz hiç mesajın yok.<br>Bir kullanıcının profilinden<br>"✉️ Mesaj Gönder"e tıklayarak başlayabilirsin.</div>';
    }
    $listeDonusu = url('sosyal-alan/mesajlar.php');
    $benimSonGorulmemKapaliMi = kullanici_son_gorulme_kapali_mi($pdo, $benim_id);
    ob_start();
    foreach ($konusmalar as $k) {
        $kisi = $k['kullanici'];
        $karsiId = (int) $kisi['id'];
        $aktifMi = $aktif_karsi_id !== null && $aktif_karsi_id === $karsiId;
        $aramaAnahtari = mb_strtolower($kisi['kullanici_adi'], 'UTF-8');
        $cevrimiciBilgi = kullanici_cevrimici_bilgisi($kisi, $benimSonGorulmemKapaliMi);
        ?>
        <div class="mp-satir<?= $k['okunmamis_sayi'] > 0 ? ' okunmamis' : '' ?><?= $aktifMi ? ' aktif' : '' ?>" data-ad="<?= guvenli($aramaAnahtari) ?>" data-karsi-id="<?= $karsiId ?>">
          <a class="mp-satir-tikla" href="<?= url('sosyal-alan/mesaj.php?k=' . urlencode($kisi['kullanici_adi'])) ?>" aria-label="<?= guvenli($kisi['kullanici_adi']) ?> ile sohbet"></a>
          <div class="mp-av-kutu">
            <div class="mp-av <?= avatar_renk_sinifi($kisi['kullanici_adi']) ?>">
              <?php if (!empty($kisi['avatar_url'])): ?><img src="<?= guvenli($kisi['avatar_url']) ?>" alt="">
              <?php else: ?><?= guvenli(mb_strtoupper(mb_substr($kisi['kullanici_adi'], 0, 1, 'UTF-8'), 'UTF-8')) ?><?php endif; ?>
            </div>
            <?php if ($cevrimiciBilgi['cevrimici']): ?><span class="mp-cevrimici-nokta" title="Çevrimiçi"></span><?php endif; ?>
          </div>
          <div class="mp-govde">
            <div class="mp-ust-satir">
              <span class="mp-ad"><?= guvenli($kisi['kullanici_adi']) ?><span class="mp-sabit-rozet"><?= ikon('pin', 12) ?></span></span>
              <span class="mp-tarih"><?= guvenli(date('d.m.Y H:i', strtotime((string) $k['son_tarih']))) ?></span>
            </div>
            <div class="mp-onizleme"><?= $k['benim_mi'] ? 'Sen: ' : '' ?><?= guvenli(mb_substr((string) $k['son_mesaj'], 0, 40)) ?></div>
          </div>
          <?php if ($k['okunmamis_sayi'] > 0): ?><span class="mp-rozet"><?= $k['okunmamis_sayi'] > 9 ? '9+' : $k['okunmamis_sayi'] ?></span><?php endif; ?>
          <?= mesaj_kebap_panel_render($pdo, $kisi, $benim_id, $listeDonusu) ?>
        </div>
        <?php
    }
    return ob_get_clean();
}

/**
 * Bir kullanıcının okumadığı özel mesaj sayısı (üst menüdeki rozet için).
 */
function mesaj_okunmamis_sayisi(PDO $pdo, int $kullanici_id): int
{
    $ifade = $pdo->prepare("SELECT COUNT(*) FROM ozel_mesajlar WHERE alici_id = ? AND okundu_mu = 0");
    $ifade->execute([$kullanici_id]);
    return (int) $ifade->fetchColumn();
}

/**
 * Bir kullanıcının gelen kutusu: konuştuğu her kişi için tek satır —
 * son mesaj, son mesaj tarihi ve o kişiden gelen okunmamış mesaj sayısı.
 * Son mesaj tarihine göre en yeniden eskiye sıralı döner.
 */
function mesaj_konusma_listesi(PDO $pdo, int $kullanici_id): array
{
    $esikStmt = $pdo->prepare('SELECT karsi_id, esik_id FROM sohbet_gizlemeleri WHERE kullanici_id = ?');
    $esikStmt->execute([$kullanici_id]);
    $esikHaritasi = [];
    foreach ($esikStmt->fetchAll() as $e) {
        $esikHaritasi[(int) $e['karsi_id']] = (int) $e['esik_id'];
    }

    $ifade = $pdo->prepare(
        "SELECT diger_id, MAX(olusturma_tarihi) AS son_tarih
         FROM (
             SELECT CASE WHEN gonderen_id = ? THEN alici_id ELSE gonderen_id END AS diger_id, olusturma_tarihi
             FROM ozel_mesajlar WHERE gonderen_id = ? OR alici_id = ?
         ) t
         GROUP BY diger_id
         ORDER BY son_tarih DESC"
    );
    $ifade->execute([$kullanici_id, $kullanici_id, $kullanici_id]);
    $konusmalar = $ifade->fetchAll();

    $sonuc = [];
    foreach ($konusmalar as $k) {
        $digerId = (int) $k['diger_id'];
        $esik = $esikHaritasi[$digerId] ?? 0;
        $kisi = kullanici_getir_by_id($pdo, $digerId);
        if (!$kisi) {
            continue;
        }
        $sonMesajStmt = $pdo->prepare(
            "SELECT icerik, mesaj_tipi, gonderen_id, olusturma_tarihi FROM ozel_mesajlar
             WHERE ((gonderen_id = ? AND alici_id = ?) OR (gonderen_id = ? AND alici_id = ?)) AND id > ?
             ORDER BY id DESC LIMIT 1"
        );
        $sonMesajStmt->execute([$kullanici_id, $digerId, $digerId, $kullanici_id, $esik]);
        $sonMesaj = $sonMesajStmt->fetch();
        if (!$sonMesaj) {
            // Sohbet bu kullanıcı tarafından tamamen temizlenmiş — yeni bir
            // mesaj gelene kadar bu kişinin listesinde görünmez (karşı
            // tarafın kendi görünümü etkilenmez, bu eşik sadece $kullanici_id'ye özel).
            continue;
        }

        $okunmamisStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM ozel_mesajlar WHERE gonderen_id = ? AND alici_id = ? AND okundu_mu = 0"
        );
        $okunmamisStmt->execute([$digerId, $kullanici_id]);

        // Fotoğraf/ses mesajları sol listede ham içerik yerine kısa bir
        // etiketle önizlenir (Task #46/#47) — WhatsApp'taki "📷 Fotoğraf" gibi.
        $onizlemeMetni = match ($sonMesaj['mesaj_tipi'] ?? 'metin') {
            'fotograf' => '📷 Fotoğraf',
            'ses'      => '🎤 Sesli mesaj',
            default    => $sonMesaj['icerik'] ?? '',
        };

        $sonuc[] = [
            'kullanici'      => $kisi,
            'son_mesaj'      => $onizlemeMetni,
            'benim_mi'       => $sonMesaj ? ((int) $sonMesaj['gonderen_id'] === $kullanici_id) : false,
            'son_tarih'      => $sonMesaj['olusturma_tarihi'] ?? $k['son_tarih'],
            'okunmamis_sayi' => (int) $okunmamisStmt->fetchColumn(),
        ];
    }
    return $sonuc;
}

/**
 * Bir kullanıcının belirli bir karşı tarafla olan sohbetini "sadece kendi
 * tarafında" temizlemesi — WhatsApp'taki "Sohbeti Temizle" gibi. Karşı
 * tarafın kendi görünümü ve mesaj geçmişi hiç etkilenmez; mesajlar
 * silinmez, sadece bu kullanıcı için bir "eşik id" kaydedilir ve o id'den
 * küçük/eşit mesajlar artık bu kullanıcının sohbet ekranında/listesinde
 * gösterilmez. Eşikten sonra gelen yeni mesajlar normal şekilde görünür.
 */
function sohbet_temizle(PDO $pdo, int $kullanici_id, int $karsi_id): void
{
    $maxStmt = $pdo->prepare(
        'SELECT MAX(id) FROM ozel_mesajlar WHERE (gonderen_id = ? AND alici_id = ?) OR (gonderen_id = ? AND alici_id = ?)'
    );
    $maxStmt->execute([$kullanici_id, $karsi_id, $karsi_id, $kullanici_id]);
    $esik = (int) ($maxStmt->fetchColumn() ?: 0);

    $ifade = $pdo->prepare(
        'INSERT INTO sohbet_gizlemeleri (kullanici_id, karsi_id, esik_id) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE esik_id = GREATEST(esik_id, VALUES(esik_id))'
    );
    $ifade->execute([$kullanici_id, $karsi_id, $esik]);
}

/**
 * sohbet_temizle() ile kaydedilen eşik id'yi döner (hiç temizlenmemişse 0).
 */
function sohbet_esik_id_getir(PDO $pdo, int $kullanici_id, int $karsi_id): int
{
    $ifade = $pdo->prepare('SELECT esik_id FROM sohbet_gizlemeleri WHERE kullanici_id = ? AND karsi_id = ?');
    $ifade->execute([$kullanici_id, $karsi_id]);
    $deger = $ifade->fetchColumn();
    return $deger !== false ? (int) $deger : 0;
}

/**
 * Bir kullanıcının okunmamış bildirim sayısı (üst menüdeki 🔔 rozeti için;
 * mesaj_okunmamis_sayisi() ile aynı desen).
 */
function bildirim_okunmamis_sayisi(PDO $pdo, int $kullanici_id): int
{
    $ifade = $pdo->prepare('SELECT COUNT(*) FROM bildirimler WHERE kullanici_id = ? AND okundu_mu = 0');
    $ifade->execute([$kullanici_id]);
    return (int) $ifade->fetchColumn();
}

/**
 * Bir kullanıcının bildirimlerini (en yeniden eskiye) ham satırlar olarak döner.
 */
function bildirimleri_getir(PDO $pdo, int $kullanici_id, int $limit = 50): array
{
    $ifade = $pdo->prepare(
        'SELECT * FROM bildirimler WHERE kullanici_id = ? ORDER BY olusturma_tarihi DESC, id DESC LIMIT ' . max(1, $limit)
    );
    $ifade->execute([$kullanici_id]);
    return $ifade->fetchAll();
}

/**
 * Bir kullanıcının tüm okunmamış bildirimlerini okundu işaretler
 * (sayfalar/bildirimler.php açıldığında çağrılır).
 */
function bildirimleri_okundu_isaretle(PDO $pdo, int $kullanici_id): void
{
    $pdo->prepare('UPDATE bildirimler SET okundu_mu = 1 WHERE kullanici_id = ? AND okundu_mu = 0')
        ->execute([$kullanici_id]);
}

/**
 * Tek bir bildirim satırını (tip + veri JSON) ekranda gösterilecek
 * ['simge' => ..., 'metin' => ..., 'link' => ...|null] bilgisine çevirir.
 * 'veri' sütunundaki kullanıcı id'leri üzerinden ilgili kullanıcı adı çözülür.
 */
function bildirim_goruntule(PDO $pdo, array $bildirim): array
{
    $veri = json_decode((string) ($bildirim['veri'] ?? ''), true) ?: [];
    $tip = (string) $bildirim['tip'];

    $adGetir = static function (?int $id) use ($pdo): string {
        if (!$id) {
            return 'Bir kullanıcı';
        }
        $kisi = kullanici_getir_by_id($pdo, $id);
        return $kisi ? $kisi['kullanici_adi'] : 'Silinmiş bir kullanıcı';
    };
    $linkGetir = static function (?int $id) use ($pdo): ?string {
        if (!$id) {
            return null;
        }
        $kisi = kullanici_getir_by_id($pdo, $id);
        return $kisi ? url('sayfalar/profil.php?k=' . urlencode($kisi['kullanici_adi'])) : null;
    };

    switch ($tip) {
        case 'arkadas_istegi':
            $gonderenId = $veri['gonderen_id'] ?? null;
            return [
                'simge' => '🤝',
                'metin' => $adGetir($gonderenId) . ' sana arkadaşlık isteği gönderdi.',
                'link'  => url('sayfalar/profil.php'),
            ];
        case 'arkadas_istegi_kabul':
            $kabulEdenId = $veri['kabul_eden_id'] ?? null;
            return [
                'simge' => '✅',
                'metin' => $adGetir($kabulEdenId) . ' arkadaşlık isteğini kabul etti.',
                'link'  => $linkGetir($kabulEdenId),
            ];
        case 'tesekkur_alindi':
            $edenId = $veri['eden_id'] ?? null;
            return [
                'simge' => '🙏',
                'metin' => $adGetir($edenId) . ' sana teşekkür etti.',
                'link'  => $linkGetir($edenId),
            ];
        case 'profil_yorumu':
            $yazanId = $veri['yazan_id'] ?? null;
            return [
                'simge' => '💬',
                'metin' => $adGetir($yazanId) . ' profiline yorum yaptı.',
                'link'  => url('sayfalar/profil.php'),
            ];
        case 'soru_cevap':
            $cevaplayanId = $veri['cevaplayan_id'] ?? null;
            $soruId = (int) ($veri['soru_id'] ?? 0);
            return [
                'simge' => '📝',
                'metin' => $adGetir($cevaplayanId) . ' sorduğun soruyu cevapladı.',
                'link'  => $soruId > 0 ? url('sosyal-alan/soru_detay.php?id=' . $soruId) : null,
            ];
        case 'icerik_silindi':
            $icerikTipi = (string) ($veri['icerik_tipi'] ?? 'soru');
            $sebepKodu = (string) ($veri['sebep'] ?? '');
            $sebepler = icerik_silme_sebepleri();
            $sebepMetni = $sebepler[$sebepKodu] ?? $sebepKodu;
            $aciklama = trim((string) ($veri['aciklama'] ?? ''));
            $metinIcerik = 'Forumdaki ' . ($icerikTipi === 'soru' ? 'sorun' : 'cevabın') . ' bir moderatör tarafından kaldırıldı. Sebep: ' . $sebepMetni . '.';
            if ($aciklama !== '') {
                $metinIcerik .= ' Not: ' . $aciklama;
            }
            return ['simge' => '🗑️', 'metin' => $metinIcerik, 'link' => null];
        case 'sikayet_sonuc':
            $durum = (string) ($veri['durum'] ?? '');
            $durumMetni = $durum === 'cozuldu'
                ? 'çözüldü ve ilgili içerik üzerinde işlem yapıldı'
                : 'incelendi ve geçersiz bulundu';
            $notMetni = trim((string) ($veri['not'] ?? ''));
            $metin = 'Şikayet ettiğin içerik ' . $durumMetni . '.';
            if ($notMetni !== '') {
                $metin .= ' Not: ' . $notMetni;
            }
            return ['simge' => '🚩', 'metin' => $metin, 'link' => null];
        case 'forum_begeni':
            $begenenId = $veri['begenen_id'] ?? null;
            $soruId = (int) ($veri['soru_id'] ?? 0);
            return [
                'simge' => '👍',
                'metin' => $adGetir($begenenId) . ' cevabını beğendi.',
                'link'  => $soruId > 0 ? url('sosyal-alan/soru_detay.php?id=' . $soruId) : null,
            ];
        case 'sikayet_yeni':
            $gonderenId = $veri['gonderen_id'] ?? null;
            $icerikTipi = (string) ($veri['icerik_tipi'] ?? '');
            $icerikTipiEtiketleri = ['ayet' => 'ayet', 'hadis' => 'hadis', 'soru' => 'forum sorusu', 'cevap' => 'forum cevabı', 'kullanici' => 'kullanıcı'];
            return [
                'simge' => '🚩',
                'metin' => $adGetir($gonderenId) . ' yeni bir şikayet gönderdi (' . ($icerikTipiEtiketleri[$icerikTipi] ?? $icerikTipi) . ').',
                'link'  => url('yonetim/sikayetler.php'),
            ];
        case 'moderator_durum':
            // Soru Meydanı'ndaki (Şantiye Defteri) "tebrikler moderatör oldun" /
            // eklenen-kaldırılan yetki fark bildirimi / "moderatörlüğün sona erdi"
            // mantığının karşılığı — yonetim/moderator*_islem.php tarafından üretiliyor.
            $durum = (string) ($veri['durum'] ?? '');
            if ($durum === 'atandi') {
                $rutbe = (string) ($veri['rutbe'] ?? '');
                return [
                    'simge' => '🎉',
                    'metin' => 'Tebrikler, "' . $rutbe . '" rütbesiyle moderatör oldun!',
                    'link'  => url('yonetim/istatistikler.php'),
                ];
            }
            if ($durum === 'kaldirildi') {
                return ['simge' => '🛡️', 'metin' => 'Moderatörlük yetkin sonlandırıldı.', 'link' => null];
            }
            $parcalar = [];
            if (!empty($veri['eski_rutbe']) && !empty($veri['yeni_rutbe'])) {
                $parcalar[] = 'Rütben "' . $veri['yeni_rutbe'] . '" olarak güncellendi.';
            }
            if (!empty($veri['eklenen'])) {
                $parcalar[] = 'Yeni verilen yetkiler: ' . implode(', ', $veri['eklenen']) . '.';
            }
            if (!empty($veri['kaldirilan'])) {
                $parcalar[] = 'Kaldırılan yetkiler: ' . implode(', ', $veri['kaldirilan']) . '.';
            }
            return [
                'simge' => '🧭',
                'metin' => $parcalar ? implode(' ', $parcalar) : 'Moderatör yetkilerin güncellendi.',
                'link'  => url('yonetim/istatistikler.php'),
            ];
        default:
            return ['simge' => '🔔', 'metin' => 'Yeni bir bildirimin var.', 'link' => null];
    }
}

/**
 * $engelleyen_id kullanıcısı $engellenen_id kullanıcısını engellemiş mi (tek yön).
 */
function kullanici_engelledi_mi(PDO $pdo, int $engelleyen_id, int $engellenen_id): bool
{
    $ifade = $pdo->prepare('SELECT 1 FROM engellemeler WHERE engelleyen_id = ? AND engellenen_id = ? LIMIT 1');
    $ifade->execute([$engelleyen_id, $engellenen_id]);
    return (bool) $ifade->fetchColumn();
}

/**
 * İki kullanıcı arasında (hangi yönde olursa olsun) bir engelleme var mı —
 * mesaj/arkadaşlık isteği/profil yorumu/teşekkür gibi etkileşimleri
 * engellemeden önce bu kontrol edilir.
 */
function aralarinda_engel_var_mi(PDO $pdo, int $a_id, int $b_id): bool
{
    return kullanici_engelledi_mi($pdo, $a_id, $b_id) || kullanici_engelledi_mi($pdo, $b_id, $a_id);
}

/**
 * Bir kullanıcının engellediği kişilerin listesi (profil ayarları sayfasındaki
 * "Engellediklerin" kutusu için).
 */
function engellenenler_listesi_getir(PDO $pdo, int $kullanici_id): array
{
    $ifade = $pdo->prepare(
        'SELECT k.id, k.kullanici_adi, k.avatar_url
         FROM engellemeler e
         JOIN kullanicilar k ON k.id = e.engellenen_id
         WHERE e.engelleyen_id = ?
         ORDER BY e.olusturma_tarihi DESC'
    );
    $ifade->execute([$kullanici_id]);
    return $ifade->fetchAll();
}

/**
 * Kullanıcının profilinde herkese açık şekilde sabitlediği favori ayet/hadisi
 * döner (profil sahibi değilse de görünür). Sabit bir şey yoksa null.
 */
function kullanici_favori_icerik_getir(PDO $pdo, array $kullanici): ?array
{
    $tip = $kullanici['favori_icerik_tipi'] ?? null;
    $icerik_id = (int) ($kullanici['favori_icerik_id'] ?? 0);
    if ($tip === null || $icerik_id <= 0) {
        return null;
    }

    if ($tip === 'ayet') {
        $ifade = $pdo->prepare(
            'SELECT a.id, a.ayet_no, a.meal, s.isim_turkce, s.sira_no FROM ayetler a
             JOIN sureler s ON s.id = a.sure_id
             WHERE a.id = ? LIMIT 1'
        );
        $ifade->execute([$icerik_id]);
        $a = $ifade->fetch();
        if (!$a) {
            return null;
        }
        return [
            'simge'  => '📖',
            'baslik' => $a['isim_turkce'] . ' Suresi, ' . (int) $a['sira_no'] . ':' . (int) $a['ayet_no'],
            'metin'  => (string) $a['meal'],
            'link'   => url('sayfalar/kuran/ayet_detay.php?id=' . (int) $a['id']),
        ];
    }

    if ($tip === 'hadis') {
        $ifade = $pdo->prepare(
            'SELECT h.id, h.hadis_no, h.turkce_metin, hk.isim AS kaynak_isim FROM hadisler h
             JOIN hadis_kaynaklari hk ON hk.id = h.kaynak_id
             WHERE h.id = ? LIMIT 1'
        );
        $ifade->execute([$icerik_id]);
        $h = $ifade->fetch();
        if (!$h) {
            return null;
        }
        return [
            'simge'  => '🕌',
            'baslik' => $h['kaynak_isim'] . ' — Hadis ' . $h['hadis_no'],
            'metin'  => (string) $h['turkce_metin'],
            'link'   => url('sayfalar/hadis/detay.php?id=' . (int) $h['id']),
        ];
    }

    return null;
}
