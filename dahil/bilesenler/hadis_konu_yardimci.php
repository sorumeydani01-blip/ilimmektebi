<?php
/**
 * Hadis "konu" (temalar) etiketleriyle akilli arama icin paylasilan yardimcilar.
 *
 * `hadisler.temalar` serbest metin, virgulle ayrilmis bir etiket listesidir
 * (orn. "Namaz, Nikah ve Aile"). Ayri bir konu/etiket tablosu YOK - kanonik
 * etiket listesi, dolu olan temalar degerlerinin PHP tarafinda explode+trim
 * edilmesiyle elde ediliyor (bkz. sayfalar/hadis/konular.php).
 *
 * Amac: kullanici hadis aramasina bir KONU adi (ya da ona yakin bir kelime)
 * yazdiginda, salt duz metin eslesmesi yerine (ravi zincirinde gecen isimler
 * yuzunden alakasiz sonuc doldurma riski tasir - orn. "mehdi" yazinca
 * "Abdurrahman b. Mehdi" gibi ravi isimleri gelmesi) o konuya etiketlenmis
 * hadisleri ONCELIKLI olarak gosterebilmek.
 */
declare(strict_types=1);

function hadis_konu_normallestir(string $s): string
{
    $s = str_replace(['İ', 'I', 'ı'], 'i', $s);
    $s = mb_strtolower($s, 'UTF-8');
    $s = str_replace(['â', 'î', 'û'], ['a', 'i', 'u'], $s);
    return trim($s);
}

/**
 * Temalari dolu olan hadislerden KANONIK (tekil) konu etiketi listesini
 * cikarir. Agir bir sorgu degil - sadece DISTINCT temalar metinleri cekilir,
 * tum satirlarin icerigi degil.
 *
 * @return array<string, string> normallestirilmis-anahtar => kanonik-yazim
 */
function hadis_konu_listesi_al(PDO $pdo): array
{
    static $onbellek = null;
    if ($onbellek !== null) {
        return $onbellek;
    }

    $satirlar = $pdo->query(
        "SELECT DISTINCT temalar FROM hadisler WHERE temalar IS NOT NULL AND temalar <> ''"
    )->fetchAll(PDO::FETCH_COLUMN);

    $konular = [];
    foreach ($satirlar as $temalar) {
        foreach (explode(',', (string) $temalar) as $parca) {
            $parca = trim($parca);
            if ($parca === '') {
                continue;
            }
            $anahtar = hadis_konu_normallestir($parca);
            if (!isset($konular[$anahtar])) {
                $konular[$anahtar] = $parca;
            }
        }
    }

    $onbellek = $konular;
    return $konular;
}

/**
 * Verilen arama sorgusu, bilinen konu etiketlerinden biriyle (ya da onun bir
 * parcasiyla) eslesiyor mu diye bakar. Eslesirse o etiketin KANONIK yazimini
 * dondurur, eslesmezse null.
 *
 * Kisa (2 karakterden az) sorgularda yanlis-pozitif riskini azaltmak icin
 * eslestirme yapilmaz.
 */
function hadis_konu_sorgudan_eslestir(string $q, PDO $pdo): ?string
{
    $qNorm = hadis_konu_normallestir($q);
    if (mb_strlen($qNorm, 'UTF-8') < 3) {
        return null;
    }

    $konular = hadis_konu_listesi_al($pdo);

    // Once tam eslesme ara (orn. kullanici dogrudan "namaz" yazdi ve "Namaz"
    // diye bir etiket var).
    if (isset($konular[$qNorm])) {
        return $konular[$qNorm];
    }

    // Sonra "sorgu, etiketin bir parcasi mi" ara (orn. "mehdi" ⊂ "mehdi ve
    // kiyamet alametleri"). En kisa eslesen etiketi tercih et (daha spesifik).
    $enIyi = null;
    foreach ($konular as $anahtar => $kanonik) {
        if (mb_strpos($anahtar, $qNorm, 0, 'UTF-8') !== false) {
            if ($enIyi === null || mb_strlen($anahtar, 'UTF-8') < mb_strlen(hadis_konu_normallestir($enIyi), 'UTF-8')) {
                $enIyi = $kanonik;
            }
        }
    }

    return $enIyi;
}

/**
 * Kanonik bir konu etiketine sahip TUM hadisleri (tum kaynaklarda) getirir.
 * $PER_KAYNAK ile kaynak basina sinir konur (genel arama ile tutarli olsun
 * diye), gercek toplam ayrica dondurulur.
 *
 * @return array{0: array<int, array<string, mixed>>, 1: int} [hadisler, gercekToplam]
 */
function hadis_konu_hadislerini_al(PDO $pdo, string $kanonikKonu, int $perKaynak = 30): array
{
    $like = '%' . $kanonikKonu . '%';

    $kaynakIdleri = $pdo->query('SELECT id FROM hadis_kaynaklari ORDER BY id ASC')->fetchAll(PDO::FETCH_COLUMN);
    $stmt = $pdo->prepare(
        "SELECT h.id, h.hadis_no, h.turkce_metin, h.ravi, hk.isim AS kaynak_adi
         FROM hadisler h
         JOIN hadis_kaynaklari hk ON hk.id = h.kaynak_id
         WHERE h.kaynak_id = ? AND h.temalar LIKE ?
         ORDER BY h.id ASC LIMIT $perKaynak"
    );
    $hadisler = [];
    foreach ($kaynakIdleri as $kid) {
        $stmt->execute([$kid, $like]);
        foreach ($stmt->fetchAll() as $satir) {
            $hadisler[] = $satir;
        }
    }

    $toplamStmt = $pdo->prepare('SELECT COUNT(*) FROM hadisler WHERE temalar LIKE ?');
    $toplamStmt->execute([$like]);
    $gercekToplam = (int) $toplamStmt->fetchColumn();

    return [$hadisler, $gercekToplam];
}
