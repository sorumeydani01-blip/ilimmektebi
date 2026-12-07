<?php
declare(strict_types=1);

/**
 * Kur'an canlı arama yardımcıları.
 *
 * Bu dosya, arama.php (tam sayfa) ve arama_api.php (canlı/AJAX) tarafından
 * ortak kullanılır. Amaç: kullanıcı "kamer 24", "kamer suresi 24",
 * "Kamer Sûresi 24. Ayet", "54:24", "54/24" gibi bir "sûre + ayet no" kalıbı
 * yazdığında bunu tanıyıp doğrudan ilgili ayete işaret edebilmek.
 */

/** Türkçe karakterleri sadeleştirip harf/rakam dışındaki her şeyi atar — sûre adlarını esnek karşılaştırmak için. */
function kuran_arama_normallestir(string $s): string
{
    $s = mb_strtolower(trim($s), 'UTF-8');
    $harita = [
        'â' => 'a', 'î' => 'i', 'û' => 'u',
        'ç' => 'c', 'ğ' => 'g', 'ı' => 'i', 'ö' => 'o', 'ş' => 's', 'ü' => 'u',
        "'" => '', '’' => '', '‘' => '', '`' => '', '-' => '',
    ];
    $s = strtr($s, $harita);
    $s = preg_replace('/[^a-z0-9]+/', '', $s) ?? '';
    return $s;
}

/** "sure/sûre/suresi/sûresi" gibi bağlantı sözcüklerini ayıklar — kalan metin sûre adı LIKE aramasında kullanılır. */
function kuran_arama_sure_arama_metni(string $q): string
{
    $baglanti = ['sure', 'sûre', 'suresi', 'sûresi', 'sures', 'suresinin', 'sûresinin'];
    $tokenlar = preg_split('/\s+/u', trim($q)) ?: [];
    $kalanlar = [];
    foreach ($tokenlar as $tok) {
        if (!in_array(mb_strtolower($tok, 'UTF-8'), $baglanti, true)) {
            $kalanlar[] = $tok;
        }
    }
    $sonuc = trim(implode(' ', $kalanlar));
    return $sonuc !== '' ? $sonuc : trim($q);
}

/** Bir sûrenin, parantez içi alternatif adı da dahil, normalize edilmiş eşleşme adaylarını döner. */
function kuran_arama_sure_adaylari(array $sure): array
{
    $adaylar = [];
    $tamAd = (string) $sure['isim_turkce'];
    $adaylar[] = kuran_arama_normallestir($tamAd);

    if (preg_match('/^(.*?)\s*\((.*?)\)\s*$/u', $tamAd, $m)) {
        $adaylar[] = kuran_arama_normallestir($m[1]);
        $adaylar[] = kuran_arama_normallestir($m[2]);
    }

    return array_values(array_unique(array_filter($adaylar, static fn($a) => $a !== '')));
}

/**
 * Kullanıcının yazdığı metinde doğrudan bir "sûre + ayet no" kalıbı arar.
 * Bulursa: ['sure' => <sureler satırı>, 'ayet_no' => int, 'ayet' => <ayetler satırı|null>] döner.
 * Bulamazsa null döner (çağıran taraf normal arama akışına devam eder).
 */
function kuran_dogrudan_esleme_bul(PDO $pdo, string $q): ?array
{
    $q = trim($q);
    if ($q === '') {
        return null;
    }

    $sira = null;
    $ayetNo = null;

    // 1) "54:24" / "54/24" / "54 24" — salt sayısal kısayol
    if (preg_match('/^(\d{1,3})\s*[:\/]\s*(\d{1,3})$/', $q, $m)) {
        $sira = (int) $m[1];
        $ayetNo = (int) $m[2];
    } elseif (preg_match('/^(\d{1,3})\s+(\d{1,3})$/', $q, $m)) {
        $sira = (int) $m[1];
        $ayetNo = (int) $m[2];
    }

    $adNormalized = null;

    // 2) "kamer 24" / "kamer suresi 24" / "54. sure 24. ayet" vb. — sûre adı + ayet no
    if ($sira === null) {
        $baglanti = [
            'suresi', 'sûresi', 'sures', 'suresinin', 'sûresinin', 'sure', 'sûre',
            'ayeti', 'ayetinin', 'ayet', 'no', 'numara', 'numarali', 'numaralı',
        ];
        $tokenlar = preg_split('/\s+/u', $q) ?: [];
        if (count($tokenlar) >= 2) {
            $kalanlar = [];
            $bulunanSayi = null;
            $sayiSayisi = 0;
            foreach ($tokenlar as $tok) {
                $tokTemiz = rtrim(mb_strtolower($tok, 'UTF-8'), '.,:;');
                if ($tokTemiz === '' || in_array($tokTemiz, $baglanti, true)) {
                    continue;
                }
                if (preg_match('/^\d{1,3}$/', $tokTemiz)) {
                    $bulunanSayi = (int) $tokTemiz;
                    $sayiSayisi++;
                    continue;
                }
                $kalanlar[] = $tok;
            }
            if ($sayiSayisi === 1 && $bulunanSayi !== null && $kalanlar) {
                $adNormalized = kuran_arama_normallestir(implode(' ', $kalanlar));
                $ayetNo = $bulunanSayi;
            }
        }
    }

    if ($sira === null && ($adNormalized === null || $adNormalized === '')) {
        return null;
    }

    // Sûreyi bul
    if ($sira !== null) {
        $stmt = $pdo->prepare('SELECT * FROM sureler WHERE sira_no = ?');
        $stmt->execute([$sira]);
        $sure = $stmt->fetch();
    } else {
        $stmt = $pdo->query('SELECT * FROM sureler');
        $sure = null;
        foreach ($stmt->fetchAll() as $aday) {
            if (in_array($adNormalized, kuran_arama_sure_adaylari($aday), true)) {
                $sure = $aday;
                break;
            }
        }
    }

    if (!$sure || $ayetNo === null || $ayetNo < 1) {
        return null;
    }

    if ($ayetNo > (int) $sure['ayet_sayisi']) {
        return null;
    }

    $ayetStmt = $pdo->prepare('SELECT * FROM ayetler WHERE sure_id = ? AND ayet_no = ?');
    $ayetStmt->execute([$sure['id'], $ayetNo]);
    $ayet = $ayetStmt->fetch();

    return [
        'sure' => $sure,
        'ayet_no' => $ayetNo,
        'ayet' => $ayet ?: null,
    ];
}

/**
 * Karşılaştırma için bir metni "sadeleştirir": küçük harfe çevirir ve SADECE
 * uzun ünlü inceltme işaretlerini (â î û ê ô) kendi düz harfine katlar
 * (â→a, î→i, vb.) — MySQL'in LIKE/collation davranışıyla aynı hizada kalmak
 * için (DB "yemin" ararken "yemînike" transkripsiyonundaki "î"yi "i" ile aynı
 * kabul ediyor, ama PHP'nin mb_stripos'u bunu YAPMAZ — bu fark giderilmezse
 * DB'de eşleşen bir satırda PHP tarafı "nerede eşleşti" bulamaz).
 *
 * DİKKAT: Gerçek Türkçe harfleri (ç, ğ, ı, ö, ş, ü, İ) KASITLI OLARAK
 * katlamaz — onlar ayrı harflerdir, sadece â/î/û/ê/ô birer aksan işaretidir.
 * Her katlama tek karakterden tek karaktere olduğu için metnin karakter
 * uzunluğu (ve dolayısıyla mb_ fonksiyonlarıyla bulunan pozisyonlar) değişmez;
 * bu sayede sadeleştirilmiş metinde bulunan bir pozisyon, ORİJİNAL metinde de
 * aynı pozisyonu gösterir.
 */
function kuran_arama_duz(?string $s): string
{
    $s = mb_strtolower($s ?? '', 'UTF-8');
    return strtr($s, ['â' => 'a', 'î' => 'i', 'û' => 'u', 'ê' => 'e', 'ô' => 'o']);
}

/**
 * Arapça harf aralığında (temel harfler + hareke/tecvid işaretleri) en az bir
 * karakter içeriyor mu? Arama teriminin Arapça mı yoksa Türkçe/Latin mi
 * olduğunu ayırt etmek için kullanılır — çünkü ikisi için de FARKLI bir
 * "sadeleştirme" (katlama) stratejisi gerekir.
 */
function kuran_arama_arapca_mi(string $s): bool
{
    return (bool) preg_match('/[\x{0600}-\x{06FF}]/u', $s);
}

/**
 * Arapça hareke/tecvid işaretleri: üstün, esre, ötre, cezm (sükun), şedde,
 * tenvin, küçük elif (hançer elif, U+0670) ve Kur'an vakıf/durak işaretleri
 * (U+06D6-U+06ED). Bunlar TEMEL HARF sayılmaz; veritabanındaki Arapça metinler
 * farklı dönemlerde farklı kaynaklardan çekildiği için harekeleme biçimi
 * sûreden sûreye tutarsız olabiliyor (örn. aynı "موسى" kimi satırda
 * harekesiz, kimi satırda tam harekeli duruyor) — bu yüzden Arapça arama
 * harekeleri YOK SAYARAK yapılmalı, yoksa kullanıcının yazdığı biçimle
 * DB'deki biçim birebir örtüşmediğinde gerçek geçişlerin çoğu KAÇIRILIYOR.
 */
const KURAN_ARAPCA_HAREKE_ORUNTU = '/[\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}]/u';

/**
 * Bir Arapça metni harekelerinden arındırır; [soyut_metin, harita] döner.
 * harita[i] = soyut metindeki i. karakterin ORİJİNAL $s içindeki (mb_) konumu
 * — böylece soyutlanmış metinde bulunan bir eşleşme, orijinal (harekeli)
 * metin üzerinde doğru konuma geri eşlenebilir.
 */
function kuran_arama_arapca_soyutla(string $s): array
{
    $harfler = preg_split('//u', $s, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $soyut = '';
    $harita = [];
    foreach ($harfler as $i => $ch) {
        if (preg_match(KURAN_ARAPCA_HAREKE_ORUNTU, $ch)) {
            continue;
        }
        $soyut .= $ch;
        $harita[] = $i;
    }
    return [$soyut, $harita];
}

/**
 * Arapça arama teriminden, iki temel harf arasında 0-3 hareke/tecvid işareti
 * olabileceğini ÖNEMSEMEYEN bir PCRE (preg_match) kalıbı üretir — PHP
 * tarafında (ör. vurgulama/konum bulma) kullanılır. $terim Arapça değilse
 * null döner.
 */
function kuran_arama_arapca_pcre_oruntu(string $terim): ?string
{
    if (!kuran_arama_arapca_mi($terim)) {
        return null;
    }
    [$soyutTerim, ] = kuran_arama_arapca_soyutla($terim);
    $soyutTerim = trim($soyutTerim);
    if ($soyutTerim === '') {
        return null;
    }
    $harfler = preg_split('//u', $soyutTerim, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    if (!$harfler) {
        return null;
    }
    $kacirilmis = array_map(static fn(string $h): string => preg_quote($h, '/'), $harfler);
    $hareke = '[\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}]{0,3}';
    return '/' . implode($hareke, $kacirilmis) . '/u';
}

/**
 * Arapça arama teriminden AYNI mantıkla bir MariaDB REGEXP kalıbı üretir —
 * SQL sorgularında (WHERE arapca_metin REGEXP ?) kullanılır, böylece ilk
 * satır-filtreleme adımı da (PHP'ye hiç ulaşmadan) hareke-duyarsız çalışır.
 * $terim Arapça değilse null döner (çağıran taraf bu durumda normal LIKE'a
 * geri döner).
 */
function kuran_arama_arapca_regex_oruntu(string $terim): ?string
{
    if (!kuran_arama_arapca_mi($terim)) {
        return null;
    }
    [$soyutTerim, ] = kuran_arama_arapca_soyutla($terim);
    $soyutTerim = trim($soyutTerim);
    if ($soyutTerim === '') {
        return null;
    }
    $harfler = preg_split('//u', $soyutTerim, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    if (!$harfler) {
        return null;
    }
    $kacirilmis = array_map(static fn(string $h): string => preg_quote($h), $harfler);
    $hareke = '[\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}]{0,3}';
    return implode($hareke, $kacirilmis);
}

/**
 * Ayet içeriği (meal/transkripsiyon/arapça) araması için WHERE koşulu
 * parçasını ve bağlı parametre dizisini üretir. $terim Arapça ise
 * arapca_metin sütunu için düz LIKE yerine hareke-duyarsız REGEXP kullanılır
 * (bkz. kuran_arama_arapca_regex_oruntu()) — böylece ilk satır-filtreleme
 * adımı (SQL seviyesi) da harekeleme farklılıklarından etkilenmez. $terim
 * Arapça değilse üçü de normal LIKE kullanır. sureler.php, arama.php ve
 * arama_api.php tarafından ORTAK kullanılır — aynı mantığın üç yerde ayrı
 * ayrı (ve tutarsız) tekrarlanmasını önler.
 *
 * @return array{0:string,1:array<int,string>} [sql_sart_parcasi, parametreler]
 */
function kuran_arama_ayet_sart(string $terim, string $alanOnEki = 'a.'): array
{
    $like = '%' . $terim . '%';
    $arapcaOruntu = kuran_arama_arapca_regex_oruntu($terim);
    if ($arapcaOruntu !== null) {
        return [
            "({$alanOnEki}meal LIKE ? OR {$alanOnEki}transkripsiyon LIKE ? OR {$alanOnEki}arapca_metin REGEXP ?)",
            [$like, $like, $arapcaOruntu],
        ];
    }
    return [
        "({$alanOnEki}meal LIKE ? OR {$alanOnEki}transkripsiyon LIKE ? OR {$alanOnEki}arapca_metin LIKE ?)",
        [$like, $like, $like],
    ];
}

/**
 * Bir metin içinde $terim'in konumunu VE orijinal metindeki eşleşme
 * uzunluğunu bulur ([pos, uzunluk] döner, bulamazsa null). Terim Arapça ise
 * hareke-duyarsız (PCRE tabanlı) eşleştirme yapar — eşleşme uzunluğu, aradaki
 * harekelerin sayısına göre satırdan satıra DEĞİŞEBİLİR, bu yüzden sabit bir
 * uzunluk varsayılamaz. Terim Türkçe/Latin ise kuran_arama_duz() ile
 * aksan-katlamalı eşleştirme yapar (tek karakterden tek karaktere katlama
 * olduğu için uzunluk sabittir).
 */
function kuran_arama_esleme_bul(string $metin, string $terim, int $baslangic = 0): ?array
{
    $terim = trim($terim);
    if ($metin === '' || $terim === '') {
        return null;
    }

    $oruntu = kuran_arama_arapca_pcre_oruntu($terim);
    if ($oruntu !== null) {
        $metinUzunlukBayt = strlen($metin);
        $baslangicKarakter = max(0, $baslangic);
        $byteBaslangic = $baslangicKarakter > 0
            ? strlen(mb_substr($metin, 0, $baslangicKarakter, 'UTF-8'))
            : 0;
        if ($byteBaslangic > $metinUzunlukBayt) {
            return null;
        }
        if (!preg_match($oruntu, $metin, $m, PREG_OFFSET_CAPTURE, $byteBaslangic)) {
            return null;
        }
        $byteOfs = $m[0][1];
        $eslesenMetin = $m[0][0];
        $pos = mb_strlen(substr($metin, 0, $byteOfs), 'UTF-8');
        $uzunluk = mb_strlen($eslesenMetin, 'UTF-8');
        if ($uzunluk < 1) {
            return null;
        }
        return ['pos' => $pos, 'uzunluk' => $uzunluk];
    }

    $terimDuz = kuran_arama_duz($terim);
    if ($terimDuz === '') {
        return null;
    }
    $pos = mb_strpos(kuran_arama_duz($metin), $terimDuz, $baslangic, 'UTF-8');
    if ($pos === false) {
        return null;
    }
    return ['pos' => $pos, 'uzunluk' => mb_strlen($terimDuz, 'UTF-8')];
}

/**
 * Sadeleştirilmiş (aksan-duyarsız, büyük/küçük harf duyarsız — Arapça ise
 * hareke-duyarsız) metinde $terim'in konumunu bulur ve ORİJİNAL $metin
 * üzerindeki aynı konumu döner. Bulamazsa false döner.
 */
function kuran_arama_poz_bul(string $metin, string $terim, int $baslangic = 0): int|false
{
    $e = kuran_arama_esleme_bul($metin, $terim, $baslangic);
    return $e !== null ? $e['pos'] : false;
}

/**
 * Bir metin içinde aranan kelimenin (Türkçe karakterlere duyarlı, büyük/küçük harf
 * yok sayılarak, â/î/û gibi uzun ünlü işaretleri katlanarak) kaç defa geçtiğini
 * sayar. arama.php / arama_api.php / sureler.php tarafından ortak kullanılır.
 */
function kuran_arama_gecis_sayisi(?string $haystack, string $needle): int
{
    if ($haystack === null || $needle === '') {
        return 0;
    }
    $sayac = 0;
    $pos = 0;
    while (($e = kuran_arama_esleme_bul($haystack, $needle, $pos)) !== null) {
        $sayac++;
        $pos = $e['pos'] + $e['uzunluk'];
    }
    return $sayac;
}

/**
 * Bir ayet satırında ($meal, $transkripsiyon, $arapca alanlarını içeren dizi/satır)
 * aranan terimin GERÇEKTEN hangi alanda geçtiğini bulur ve o alanın metnini döner.
 * Amaç: LIKE sorgusu meal/transkripsiyon/arapça alanlarının HERHANGİ birinde
 * eşleşse bile, kullanıcıya hep meal alıntısı gösterilirse (terim aslında sadece
 * okunuşta geçiyorsa — örn. "yemin" kelimesi Tâ-Hâ 17'de "biyemînike" okunuşunda
 * geçiyor ama mealde "sağ elindeki" olarak çevrilmiş) kullanıcı "madem eşleşti,
 * nerede?" diye şaşırır. Öncelik: meal > transkripsiyon > arapça metin.
 *
 * @return array{0:string,1:string} [eşleşmenin bulunduğu metin, hangi alan olduğu ('meal'|'okunus'|'arapca')]
 */
function kuran_arama_eslesen_alan(string $meal, ?string $transkripsiyon, ?string $arapca, string $q): array
{
    if ($meal !== '' && kuran_arama_poz_bul($meal, $q) !== false) {
        return [$meal, 'meal'];
    }
    if ($transkripsiyon && kuran_arama_poz_bul($transkripsiyon, $q) !== false) {
        return [$transkripsiyon, 'okunus'];
    }
    if ($arapca && kuran_arama_poz_bul($arapca, $q) !== false) {
        return [$arapca, 'arapca'];
    }
    // LIKE eşleşti ama ufak farklarla tam metin eşleşmesi tutmadıysa (nadir) meale geri dön.
    return [$meal !== '' ? $meal : (string) ($transkripsiyon ?? ''), 'meal'];
}

/**
 * Eşleşmenin etrafından kısa, DÜZ METİN (HTML değil) bir alıntı (bağlam) üretir.
 * JSON API (arama_api.php) gibi istemci tarafında ayrıca escape edilecek
 * yerlerde kullanılır — burada HTML/<mark> yoktur.
 */
function kuran_arama_kisa_alinti_ham(?string $metin, string $q, int $baglam = 45): string
{
    if ($metin === null || $metin === '') {
        return '';
    }
    $pos = kuran_arama_poz_bul($metin, $q);
    $toplamUzunluk = mb_strlen($metin, 'UTF-8');
    if ($pos === false) {
        return mb_substr($metin, 0, 140, 'UTF-8') . ($toplamUzunluk > 140 ? ' …' : '');
    }
    $baslangic = max(0, $pos - $baglam);
    $uzunluk = mb_strlen($q, 'UTF-8') + $baglam * 2;
    $parca = mb_substr($metin, $baslangic, $uzunluk, 'UTF-8');
    $bas = $baslangic > 0 ? '… ' : '';
    $son = ($baslangic + $uzunluk) < $toplamUzunluk ? ' …' : '';
    return $bas . $parca . $son;
}

/**
 * Eşleşmenin etrafından kısa bir alıntı üretir ve doğrudan sayfaya basılabilecek
 * HTML döner — eşleşen kelime(ler) <mark> ile sarılı, geri kalan her şey escape
 * edilmiş. Sunucu tarafında (PHP ile) render edilen sayfalarda kullanılır
 * (sureler.php, arama.php) — JSON API'de KULLANILMAZ (orada ham metin + istemci
 * tarafı escape kullanılır, bkz. kuran_arama_kisa_alinti_ham()).
 */
function kuran_arama_kisa_alinti(?string $metin, string $q, int $baglam = 45): string
{
    return kuran_arama_vurgula(kuran_arama_kisa_alinti_ham($metin, $q, $baglam), $q);
}

/**
 * Bir metni HTML için güvenli şekilde escape eder ve içindeki her $terim
 * geçişini <mark> ile sarar (büyük/küçük harf duyarsız, â/î/û gibi uzun ünlü
 * işaretleri katlanarak eşleştirilir — ama görüntülenen metinde ORİJİNAL
 * karakterler aynen kalır, sadece eşleştirme sırasında katlanır).
 * Kullanıcıya "aradığın kelime tam olarak burada" göstermek için kullanılır.
 */
function kuran_arama_vurgula(?string $metin, string $terim): string
{
    $metin = $metin ?? '';
    $terim = trim($terim);
    if ($metin === '' || $terim === '') {
        return guvenli($metin);
    }

    $sonuc = '';
    $imlec = 0;
    while (($e = kuran_arama_esleme_bul($metin, $terim, $imlec)) !== null) {
        $pos = $e['pos'];
        $uzunluk = $e['uzunluk'];
        $sonuc .= guvenli(mb_substr($metin, $imlec, $pos - $imlec, 'UTF-8'));
        $sonuc .= '<mark class="arama-vurgu">' . guvenli(mb_substr($metin, $pos, $uzunluk, 'UTF-8')) . '</mark>';
        $imlec = $pos + $uzunluk;
    }
    $sonuc .= guvenli(mb_substr($metin, $imlec, null, 'UTF-8'));

    return $sonuc;
}
