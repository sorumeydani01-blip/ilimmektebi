<?php
declare(strict_types=1);

/**
 * Site geneli yasaklı kelime filtresi.
 * Kelimeler yonetim/kelime_filtresi.php sayfasından yönetilir.
 *
 * Eşleşme kuralı:
 *  - "kelime"   → sadece tam kelime olarak geçerse yakalanır (ör. "am" → "zaman" içinde YAKALANMAZ).
 *  - "kelime*"  → o kelimeyle BAŞLAYAN her şeyi yakalar (ör. "salak*" → "salaksın", "salaklar").
 *  - Birden fazla kelimelik ifadeler de eklenebilir (ör. "kötü söz").
 * Büyük/küçük harf ve Türkçe İ/ı farkı gözetilmez.
 */

function kelime_filtresi_tablo_hazirla(PDO $pdo): void
{
    static $hazir = false;
    if ($hazir) {
        return;
    }
    $pdo->exec("CREATE TABLE IF NOT EXISTS yasakli_kelimeler (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        kelime VARCHAR(100) NOT NULL,
        ekleyen_id INT NULL,
        eklenme_tarihi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uk_kelime (kelime)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin");
    $hazir = true;
}

/** Türkçe'ye uygun küçük harfe çevirir ve boşlukları sadeleştirir. */
function kelime_filtresi_normalize(string $metin): string
{
    $metin = str_replace(['I', 'İ'], ['ı', 'i'], $metin);
    $metin = mb_strtolower($metin, 'UTF-8');
    $metin = preg_replace('/\s+/u', ' ', $metin) ?? $metin;
    return trim($metin);
}

/** Virgül, noktalı virgül veya satır sonuyla ayrılmış toplu girişi temiz bir listeye çevirir. */
function kelime_filtresi_ayristir(string $giris): array
{
    $parcalar = preg_split('/[,;\r\n]+/u', $giris) ?: [];
    $sonuc = [];
    foreach ($parcalar as $p) {
        $p = kelime_filtresi_normalize($p);
        $p = preg_replace('/\*+$/u', '*', $p) ?? $p;   // "kelime***" → "kelime*"
        if ($p === '' || $p === '*' || mb_strlen($p) > 100) {
            continue;
        }
        $sonuc[$p] = true;
    }
    return array_keys($sonuc);
}

function yasakli_kelimeler_listesi(PDO $pdo): array
{
    kelime_filtresi_tablo_hazirla($pdo);
    return $pdo->query('SELECT id, kelime, eklenme_tarihi FROM yasakli_kelimeler ORDER BY kelime ASC')->fetchAll();
}

/**
 * Verilen metinlerde yasaklı bir kelime varsa ilk bulunanı döndürür, yoksa null.
 * Kullanım: if ($k = yasakli_kelime_bul($pdo, $baslik, $icerik)) { ... }
 */
function yasakli_kelime_bul(PDO $pdo, string ...$metinler): ?string
{
    try {
        kelime_filtresi_tablo_hazirla($pdo);
        $kelimeler = $pdo->query('SELECT kelime FROM yasakli_kelimeler')->fetchAll(PDO::FETCH_COLUMN);
    } catch (Throwable $e) {
        return null; // Filtre arızası site kullanımını engellemesin.
    }
    if (!$kelimeler) {
        return null;
    }
    $metin = kelime_filtresi_normalize(implode(' ', $metinler));
    if ($metin === '') {
        return null;
    }
    foreach ($kelimeler as $kelime) {
        $kelime = (string) $kelime;
        $onek = str_ends_with($kelime, '*');
        $govde = $onek ? mb_substr($kelime, 0, -1) : $kelime;
        if ($govde === '') {
            continue;
        }
        $desen = str_replace('\ ', '\s+', preg_quote($govde, '/'));
        $regex = '/(?<![\p{L}\p{N}])' . $desen . ($onek ? '' : '(?![\p{L}\p{N}])') . '/u';
        if (preg_match($regex, $metin)) {
            return $govde;
        }
    }
    return null;
}
