<?php
declare(strict_types=1);

/**
 * İslam Rehberi yetki/permission kontrol katmanı.
 * Soru Meydanı projesindeki hedef_korumali_mi() / moderator_yetkisi_var_mi()
 * tasarım deseninin bu projenin PDO tabanlı yapısına uyarlanmış hâli.
 */

const YETKI_SUTUNLARI = [
    'ayet_duzenleme',
    'hadis_duzenleme',
    'alim_duzenleme',
    'sikayet_yonetme',
    'kullanici_hesabi_silme',
    'moderator_atama',
    'istatistik_gorme',
    'forum_moderasyonu',
    'moderator_korumasini_asma',
    'rutbe_yonetme',
    'soru_kilitleme',
    'soru_sabitleme',
    'soru_tasima',
    'soru_birlestirme',
    'icerik_geri_getirme',
    'cevap_dogrulama',
    'kullanici_susturma',
    'gecici_uzaklastirma',
    'kalici_yasaklama',
    'uyari_verme',
    'profil_icerik_kaldirma',
    'kullanici_gecmisi_gorme',
    'moderator_notu',
    'ravi_duzenleme',
    'tefsir_duzenleme',
    'hadis_derece_atama',
    'konu_yonetme',
    'gunun_icerigi_secme',
    'hata_bildirimi_yonetme',
    'kelime_filtresi_yonetme',
    'toplu_islem',
    'sablon_yonetme',
    'puan_yonetme',
];

function kullanici_admin_mi(PDO $pdo, ?int $kullanici_id): bool
{
    if (!$kullanici_id) {
        return false;
    }
    static $onbellek = [];
    if (array_key_exists($kullanici_id, $onbellek)) {
        return $onbellek[$kullanici_id];
    }
    $ifade = $pdo->prepare('SELECT 1 FROM adminler WHERE kullanici_id = ? LIMIT 1');
    $ifade->execute([$kullanici_id]);
    return $onbellek[$kullanici_id] = (bool) $ifade->fetchColumn();
}

function moderator_bilgisi_getir(PDO $pdo, ?int $kullanici_id): ?array
{
    if (!$kullanici_id) {
        return null;
    }
    $ifade = $pdo->prepare('SELECT * FROM moderatorler WHERE kullanici_id = ? LIMIT 1');
    $ifade->execute([$kullanici_id]);
    $satir = $ifade->fetch();
    return $satir ?: null;
}

function kullanici_aktif_moderator_mu(PDO $pdo, ?int $kullanici_id): bool
{
    $bilgi = moderator_bilgisi_getir($pdo, $kullanici_id);
    if (!$bilgi) {
        return false;
    }
    if (!empty($bilgi['temel_yetki'])) {
        return true;
    }
    foreach (YETKI_SUTUNLARI as $sutun) {
        if (!empty($bilgi[$sutun])) {
            return true;
        }
    }
    return false;
}

/**
 * "Temel Yetki Paketi" — Soru Meydanı (Şantiye Defteri) projesindeki
 * temelYetki / dynamicBaseModPerms / hasTemelPerm() mantığının karşılığı:
 * bir moderatöre tek bir "temel_yetki" bayrağı açıldığında, admin'in burada
 * seçtiği (genelde düşük riskli/görüntüleme ağırlıklı) yetkiler otomatik
 * olarak sağlanır — her yeni moderatöre tek tek 10 kutu işaretletmek yerine.
 * Hangi yetkilerin pakette olduğu `yonetim/temel_yetki_paketi.php`'den
 * (sadece admin) düzenlenir.
 */
function temel_yetki_paketi_getir(PDO $pdo): array
{
    static $paket = null;
    if ($paket !== null) {
        return $paket;
    }
    $satirlar = $pdo->query('SELECT yetki_adi FROM temel_yetki_paketi')->fetchAll(PDO::FETCH_COLUMN);
    return $paket = array_values(array_intersect($satirlar, YETKI_SUTUNLARI));
}

/**
 * Admin her zaman her yetkiye sahiptir; moderatör ise ya ilgili sütun doğrudan
 * açık olmalı, ya da "temel_yetki" paketi açıksa ve bu yetki o pakette olmalı.
 */
function moderator_yetkisi_var_mi(PDO $pdo, ?int $kullanici_id, string $yetki_adi): bool
{
    if (kullanici_admin_mi($pdo, $kullanici_id)) {
        return true;
    }
    $bilgi = moderator_bilgisi_getir($pdo, $kullanici_id);
    if (!$bilgi) {
        return false;
    }
    if (!empty($bilgi[$yetki_adi])) {
        return true;
    }
    if (!empty($bilgi['temel_yetki']) && in_array($yetki_adi, temel_yetki_paketi_getir($pdo), true)) {
        return true;
    }
    return false;
}

/**
 * Soru Meydanı'ndaki hedef_korumali_mi() ile aynı mantık:
 * - Kendi hesabın asla "korumalı" sayılmaz (kendine işlem yapabilirsin).
 * - Admin, hiçbir hesaba karşı korumalı sayılmaz (admin her şeyi yapabilir).
 * - Hedef admin ise, aktör admin değilse her zaman korumalıdır.
 * - Hedef aktif moderatörse, aktörün 'moderator_korumasini_asma' yetkisi
 *   yoksa korumalıdır (yani normal moderatörler birbirine dokunamaz).
 */
function hedef_korumali_mi(PDO $pdo, int $hedef_kullanici_id, int $aktor_kullanici_id): bool
{
    if ($hedef_kullanici_id === $aktor_kullanici_id) {
        return false;
    }
    if (kullanici_admin_mi($pdo, $aktor_kullanici_id)) {
        return false;
    }
    if (kullanici_admin_mi($pdo, $hedef_kullanici_id)) {
        return true;
    }
    if (kullanici_aktif_moderator_mu($pdo, $hedef_kullanici_id)) {
        return !moderator_yetkisi_var_mi($pdo, $aktor_kullanici_id, 'moderator_korumasini_asma');
    }
    return false;
}

/**
 * Moderasyon/yönetim eylemlerini moderator_eylemleri tablosuna kaydeder.
 * Soru Meydanı'ndaki moderator_eylemleri loglama mantığının karşılığı;
 * hesap verebilirlik ("her şey yetkiye bağlı olsun") için Faz 2'den itibaren
 * her düzenleme/şikayet-çözme/yetki-değiştirme eyleminde çağrılması önerilir.
 */
function eylem_kaydet(PDO $pdo, int $aktor_kullanici_id, ?int $hedef_kullanici_id, string $eylem_tipi, ?string $detay = null): void
{
    $ifade = $pdo->prepare('INSERT INTO moderator_eylemleri (aktor_kullanici_id, hedef_kullanici_id, eylem_tipi, detay, ip_adresi)
                             VALUES (?, ?, ?, ?, ?)');
    $ifade->execute([
        $aktor_kullanici_id,
        $hedef_kullanici_id,
        $eylem_tipi,
        $detay,
        $_SERVER['REMOTE_ADDR'] ?? null,
    ]);
}

/** Oturum açmış kullanıcının admin veya aktif moderatör olup olmadığını hesaplar. */
function oturum_yonetim_erisimi_var_mi(PDO $pdo, ?int $kullanici_id): bool
{
    return kullanici_admin_mi($pdo, $kullanici_id) || kullanici_aktif_moderator_mu($pdo, $kullanici_id);
}

/**
 * YETKI_SUTUNLARI'ndaki her bir yetki sütunu için [etiket, simge, açıklama] üçlüsü.
 * yonetim/moderatorler.php ve yonetim/temel_yetki_paketi.php ortak kullanır —
 * YETKI_SUTUNLARI'na yeni bir sütun eklerken buraya da bir satır eklemeyi unutma.
 */
function yetki_etiketleri_getir(): array
{
    return [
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
        'soru_kilitleme'            => ['Soru Kilitleme', '🔒', 'Forum sorularını yeni cevaba kapatabilir (kilitleyebilir).'],
        'soru_sabitleme'            => ['Soru Sabitleme', '📌', 'Forum sorularını listenin en üstünde sabit tutabilir.'],
        'soru_tasima'               => ['Soru Taşıma', '🔀', 'Forum sorularını başka bir kategoriye taşıyabilir.'],
        'soru_birlestirme'          => ['Soru Birleştirme', '🔗', 'Birbirinin tekrarı olan soruları birleştirebilir.'],
        'icerik_geri_getirme'       => ['İçerik Geri Getirme', '♻️', 'Silinmiş forum soru/cevaplarını geri getirebilir.'],
        'cevap_dogrulama'           => ['Cevap Doğrulama', '✅', 'Kaynaklı ve doğru bulunan cevapları "Doğrulanmış" olarak işaretleyebilir.'],
        'kullanici_susturma'        => ['Kullanıcı Susturma', '🔇', 'Kullanıcıyı belirli bir süre forumda yazamaz hale getirebilir.'],
        'gecici_uzaklastirma'       => ['Geçici Uzaklaştırma', '⏳', 'Kullanıcının belirli bir süre giriş yapmasını engelleyebilir.'],
        'kalici_yasaklama'          => ['Kalıcı Yasaklama', '⛔', 'Kullanıcıyı kalıcı olarak yasaklayabilir.'],
        'uyari_verme'               => ['Uyarı Verme', '⚠️', 'Kullanıcıya resmi uyarı kaydı verebilir.'],
        'profil_icerik_kaldirma'    => ['Profil İçeriği Kaldırma', '🖼️', 'Kullanıcının profil fotoğrafını veya "hakkında" yazısını kaldırabilir.'],
        'kullanici_gecmisi_gorme'   => ['Kullanıcı Geçmişi Görme', '📜', 'Kullanıcıların içerik/işlem geçmişini görüntüleyebilir.'],
        'moderator_notu'            => ['Moderatör Notu', '📝', 'Kullanıcı hakkında diğer moderatörlerin göreceği gizli not bırakabilir.'],
        'ravi_duzenleme'            => ['Ravi Düzenleme', '🧓', 'Ravi (hadis nakledenler) bilgilerini düzenleyebilir.'],
        'tefsir_duzenleme'          => ['Tefsir Düzenleme', '📚', 'Tefsir ve nüzul sebebi içeriğini düzenleyebilir.'],
        'hadis_derece_atama'        => ['Hadis Derece Atama', '🏷️', 'Hadislere sıhhat derecesi (sahih/hasen/zayıf) atayabilir.'],
        'konu_yonetme'              => ['Konu Yönetme', '🗂️', 'Konu sayfalarını (sabır, namaz, ahlak vb.) yönetebilir.'],
        'gunun_icerigi_secme'       => ['Günün İçeriği Seçme', '🌅', '"Günün ayeti/hadisi" olarak gösterilecek içeriği seçebilir.'],
        'hata_bildirimi_yonetme'    => ['Hata Bildirimi Yönetme', '🐞', 'Kullanıcıların gönderdiği içerik hatası bildirimlerini görüp çözebilir.'],
        'kelime_filtresi_yonetme'   => ['Kelime Filtresi Yönetme', '🚫', 'Yasaklı kelime listesini düzenleyebilir.'],
        'toplu_islem'               => ['Toplu İşlem', '📦', 'Birden fazla içeriği aynı anda silebilir/gizleyebilir.'],
        'sablon_yonetme'            => ['Şablon Yönetme', '🗒️', 'Hazır uyarı/cevap şablonlarını yönetebilir.'],
        'puan_yonetme'              => ['Puan Yönetme', '⭐', 'Kullanıcıların puanını elle artırabilir/azaltabilir.'],
    ];
}

/**
 * moderator_eylemleri.eylem_tipi değerini [görünen etiket, emoji] çiftine çevirir.
 * yonetim/moderator_detay.php ve yonetim/islem_gecmisi.php ortak kullanır —
 * yeni bir eylem_kaydet() çağrısı eklerken buraya da bir satır eklemeyi unutma.
 */
function eylem_etiketi_getir(string $eylem_tipi): array
{
    $etiketler = [
        'admin_atama'                => ['Admin yapıldı', '👑'],
        'admin_cikarma'              => ['Adminlikten çıkarıldı', '👑'],
        'ayet_icerik_duzenleme'      => ['Ayet içeriği düzenlendi', '📖'],
        'hadis_icerik_duzenleme'     => ['Hadis içeriği düzenlendi', '🕌'],
        'forum_kategori_durum'       => ['Forum kategorisi durumu değiştirildi', '🗂️'],
        'forum_kategori_ekleme'      => ['Forum kategorisi eklendi', '🗂️'],
        'forum_kategori_guncelleme'  => ['Forum kategorisi güncellendi', '🗂️'],
        'forum_kategori_silme'       => ['Forum kategorisi silindi', '🗂️'],
        'hesap_durumu_degistirme'    => ['Hesap durumu değiştirildi', '🔒'],
        'yasakli_kelime_ekleme'      => ['Yasaklı kelime eklendi', '🚫'],
        'yasakli_kelime_silme'       => ['Yasaklı kelime silindi', '🚫'],
        'uyari_verildi'              => ['Kullanıcıya uyarı verildi', '⚠️'],
        'moderator_atama'            => ['Moderatör atandı', '🧭'],
        'moderator_cikarma'          => ['Moderatörlükten çıkarıldı', '🧭'],
        'moderator_yetki_guncelleme' => ['Moderatör yetkileri güncellendi', '🧭'],
        'profil_fotosu_silme'        => ['Profil fotoğrafı silindi', '🖼️'],
        'rutbe_atama'                => ['Rütbe atandı', '🏅'],
        'rutbe_ekleme'               => ['Rütbe eklendi', '🏅'],
        'rutbe_guncelleme'           => ['Rütbe güncellendi', '🏅'],
        'rutbe_silme'                => ['Rütbe silindi', '🏅'],
        'sikayet_cozuldu'            => ['Şikayet çözüldü', '🚩'],
        'sikayet_reddedildi'         => ['Şikayet reddedildi', '🚩'],
        'forum_soru_silme'           => ['Forum sorusu silindi', '💬'],
        'forum_cevap_silme'          => ['Forum cevabı silindi', '💭'],
        'forum_soru_duzenleme'       => ['Forum sorusu düzenlendi', '💬'],
        'forum_cevap_duzenleme'      => ['Forum cevabı düzenlendi', '💭'],
        'forum_soru_geri_getirme'    => ['Silinmiş forum sorusu geri getirildi', '♻️'],
        'forum_cevap_geri_getirme'   => ['Silinmiş forum cevabı geri getirildi', '♻️'],
        'puan_ayarlama'              => ['Kullanıcı puanı ayarlandı', '⭐'],
        'forum_soru_kilitleme'       => ['Forum sorusu kilitlendi/açıldı', '🔒'],
        'forum_soru_sabitleme'       => ['Forum sorusu sabitlendi/kaldırıldı', '📌'],
        'forum_soru_tasima'          => ['Forum sorusunun kategorisi değiştirildi', '📂'],
        'forum_soru_birlestirme'     => ['Forum sorusu başka bir soruyla birleştirildi', '🔗'],
        'temel_yetki_paketi_guncelleme' => ['Temel Yetki Paketi güncellendi', '✅'],
    ];
    return $etiketler[$eylem_tipi] ?? [ucfirst(str_replace('_', ' ', $eylem_tipi)), '📌'];
}
