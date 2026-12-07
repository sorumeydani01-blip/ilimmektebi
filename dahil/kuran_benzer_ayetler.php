<?php
declare(strict_types=1);

/**
 * "Benzer Ayetler" — ayet detay sayfasının altında, mevcut ayetle ORTAK,
 * AYIRT EDİCİ (nadir geçen) Arapça kelime(ler) paylaşan başka ayetleri
 * listelemek için kullanılır.
 *
 * YÖNTEM (kasıtlı olarak tamamen MEKANİK — hiçbir "bu ayetler aynı konuyu
 * işliyor" YORUMU/YARGISI yapılmaz, sadece var olan ayet_kelimeleri verisi
 * eşleştirilir — bu yüzden fabrikasyon riski taşımaz):
 *
 * 1) Mevcut ayetin kelimeleri "kök"e indirgenir (hareke/tecvid işaretleri
 *    atılır; elif biçimleri [أ،إ،آ،ٱ] tek elife, ة→ه, ى→ي normalize edilir —
 *    aksi halde aynı kelimenin farklı yazım/harekeleme biçimleri birbirini
 *    KAÇIRIR, bkz. dahil/kuran_arama_yardimci.php'deki aynı sorunun
 *    Arapça-arama tarafındaki karşılığı).
 * 2) Her kökün TÜM veritabanındaki geçiş sıklığı hesaplanır. "من", "في",
 *    "الذين" gibi çok yaygın bağlaç/zamir türü kelimeler ($esikFrekans'ın
 *    üzerinde geçenler) otomatik ELENİR — bunlar hiçbir ayet çiftini
 *    anlamlı şekilde birbirine BAĞLAMAZ.
 * 3) Kalan "ayırt edici" (nadir) kökleri paylaşan başka ayetler bulunur,
 *    ortak kelime SAYISINA göre sıralanır.
 *
 * Eşik değeri (varsayılan 60 ayet) ampirik olarak kalibre edildi: yaygın
 * bağlaçlar (ör. "اذ" 156 ayette) elenirken, anlamlı içerik kelimeleri
 * (ör. "رسول" 52, "ميثاق" 9, "مصدق" 5 ayette) korunuyor.
 */
/**
 * Arapça hareke/tecvid işaretlerinin (üstün, esre, ötre, cezm, şedde, tenvin,
 * hançer elif, Kur'an vakıf/durak işaretleri) tek tek UTF-8 karakterlerinden
 * oluşan bir REGEXP karakter sınıfı üretir — \x{...} gibi backslash tabanlı
 * kaçış dizileri KASITLI OLARAK kullanılmaz: bu değer önce PHP'nin kendi
 * string ayrıştırmasından, sonra PDO'dan, sonra MariaDB'nin SQL string
 * literal ayrıştırmasından geçiyor — her katmanda backslash'in nasıl
 * yorumlanacağı farklı olduğu için (bkz. bu fonksiyonun önceki sürümünde
 * "range out of order in character class" hatasına yol açan katman
 * çakışması), tek güvenli yol HİÇ backslash kullanmamak: harfleri doğrudan
 * mb_chr() ile üretip düz bir liste olarak (aralık/"-" da yok) karakter
 * sınıfına yazıyoruz.
 */
function kuran_benzer_hareke_sinifi(): string
{
    static $sinif = null;
    if ($sinif === null) {
        $kodlar = range(0x064B, 0x065F);
        $kodlar[] = 0x0670;
        $kodlar = array_merge($kodlar, range(0x06D6, 0x06ED));
        $harfler = array_map(static fn(int $k): string => mb_chr($k, 'UTF-8'), $kodlar);
        $sinif = '[' . implode('', $harfler) . ']';
    }
    return $sinif;
}

/**
 * Kök normalleştirme ifadesini (REGEXP_REPLACE deseni $pdo->quote() ile
 * güvenli şekilde tırnaklanmış olarak doğrudan gömülür — ASLA değişken
 * interpolasyonuyla/backslash kaçışıyla DEĞİL) döner.
 */
function kuran_benzer_kok_ifadesi(PDO $pdo): string
{
    static $ifade = null;
    if ($ifade === null) {
        $desenTirnakli = $pdo->quote(kuran_benzer_hareke_sinifi());
        $ifade = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(
            REGEXP_REPLACE(arapca, $desenTirnakli, ''),
        'ـ', ''), 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا'), 'ٱ', 'ا'), 'ة', 'ه'), 'ى', 'ي')";
    }
    return $ifade;
}

function kuran_benzer_ayetler_bul(PDO $pdo, int $ayetId, int $esikFrekans = 60, int $minUzunluk = 3, int $limit = 6): array
{
    $kokIfadesi = kuran_benzer_kok_ifadesi($pdo);

    // 1) Mevcut ayetin benzersiz kökleri
    $stmt = $pdo->prepare("SELECT DISTINCT $kokIfadesi AS kok FROM ayet_kelimeleri WHERE ayet_id = ?");
    $stmt->execute([$ayetId]);
    $koklar = [];
    foreach ($stmt->fetchAll() as $r) {
        $k = (string) $r['kok'];
        if ($k !== '' && mb_strlen($k, 'UTF-8') >= $minUzunluk) {
            $koklar[$k] = true;
        }
    }
    $koklar = array_keys($koklar);
    if (!$koklar) {
        return [];
    }

    // 2) Bu köklerin veritabanı genelindeki geçiş sıklığı (kaç FARKLI ayette geçiyor)
    $yerTutucular = implode(',', array_fill(0, count($koklar), '?'));
    $stmt = $pdo->prepare(
        "SELECT $kokIfadesi AS kok, COUNT(DISTINCT ayet_id) AS frek
         FROM ayet_kelimeleri WHERE $kokIfadesi IN ($yerTutucular)
         GROUP BY kok"
    );
    $stmt->execute($koklar);
    $frekans = [];
    foreach ($stmt->fetchAll() as $r) {
        $frekans[(string) $r['kok']] = (int) $r['frek'];
    }

    // 3) Yaygın kelimeleri ele; kalanları en nadirden en yaygına sırala, ilk 6'sını çapa olarak kullan.
    // DİKKAT: frekans=1 olan kökler SADECE bu ayette geçiyor demektir (başka
    // hiçbir ayette yok) — bunları çapa seçmek HİÇBİR eşleşme bulamaz (kendi
    // ayeti hariç tutuluyor). Bu yüzden frekans>=2 şartı aranıyor.
    $ayirtEdici = [];
    foreach ($koklar as $k) {
        $f = $frekans[$k] ?? 0;
        if ($f >= 2 && $f <= $esikFrekans) {
            $ayirtEdici[$k] = $f;
        }
    }
    asort($ayirtEdici);
    $ayirtEdici = array_slice(array_keys($ayirtEdici), 0, 6);
    if (!$ayirtEdici) {
        return [];
    }

    // 4) Bu ayırt edici kelimelerden en az birini paylaşan BAŞKA ayetleri bul
    $yerTutucular2 = implode(',', array_fill(0, count($ayirtEdici), '?'));
    $limitGuvenli = max(1, min(20, $limit));
    $stmt = $pdo->prepare(
        "SELECT ak.ayet_id AS ayet_id,
                COUNT(DISTINCT $kokIfadesi) AS ortak_sayisi,
                GROUP_CONCAT(DISTINCT $kokIfadesi ORDER BY $kokIfadesi SEPARATOR ', ') AS ortak_kelimeler
         FROM ayet_kelimeleri ak
         WHERE $kokIfadesi IN ($yerTutucular2) AND ak.ayet_id != ?
         GROUP BY ak.ayet_id
         ORDER BY ortak_sayisi DESC, ak.ayet_id ASC
         LIMIT $limitGuvenli"
    );
    $stmt->execute(array_merge($ayirtEdici, [$ayetId]));
    $adaylar = $stmt->fetchAll();
    if (!$adaylar) {
        return [];
    }

    // 5) Görüntüleme için gerekli ayet/sûre bilgilerini tek seferde çek
    $ids = array_map(static fn($r) => (int) $r['ayet_id'], $adaylar);
    $yerTutucularIds = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare(
        "SELECT a.id, a.ayet_no, a.meal, s.sira_no, s.isim_turkce
         FROM ayetler a JOIN sureler s ON a.sure_id = s.id
         WHERE a.id IN ($yerTutucularIds)"
    );
    $stmt->execute($ids);
    $detaylar = [];
    foreach ($stmt->fetchAll() as $r) {
        $detaylar[(int) $r['id']] = $r;
    }

    $sonuc = [];
    foreach ($adaylar as $a) {
        $id = (int) $a['ayet_id'];
        if (!isset($detaylar[$id])) {
            continue; // ayet_kelimeleri var ama ayetler/meal satırı eksikse (nadir) atla
        }
        $d = $detaylar[$id];
        $meal = (string) ($d['meal'] ?? '');
        $sonuc[] = [
            'id' => $id,
            'sira_no' => (int) $d['sira_no'],
            'ayet_no' => (int) $d['ayet_no'],
            'isim_turkce' => $d['isim_turkce'],
            'meal_kisa' => mb_substr($meal, 0, 110, 'UTF-8') . (mb_strlen($meal, 'UTF-8') > 110 ? '…' : ''),
            'ortak_sayisi' => (int) $a['ortak_sayisi'],
            'ortak_kelimeler' => (string) $a['ortak_kelimeler'],
        ];
    }

    return $sonuc;
}
