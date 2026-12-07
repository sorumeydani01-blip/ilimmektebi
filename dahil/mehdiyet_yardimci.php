<?php
/**
 * Mehdiyet modülü için ortak yardımcı fonksiyonlar.
 */

/** URL'de kullanılan ASCII-güvenli derece kodu <-> veritabanı ENUM değeri eşlemesi */
function mehdiyet_derece_haritasi(): array
{
    return ['sahih' => 'Sahih', 'zayif' => 'Zayıf', 'mevzu' => 'Mevzu'];
}

function mehdiyet_derece_css_sinifi(string $derece): string
{
    $harita = ['Sahih' => 'sahih', 'Zayıf' => 'zayif', 'Mevzu' => 'mevzu'];
    return $harita[$derece] ?? 'sahih';
}

/**
 * Bir mehdiyet_hadisler satırının Şii/İmâmî kaynaklı bir rivayet olarak
 * işaretlenip işaretlenmediğini tespit eder (kaynak/değerlendiren alan
 * metinlerinde "Şii" ibaresi aranır). Bu, ayrı bir gelenek olarak açıkça
 * göstermek amacıyla kullanılır; Sünni hadis değerlendirmesiyle karıştırılmaz.
 */
function mehdiyet_sii_mi(array $hadis): bool
{
    $kaynak = $hadis['kaynak'] ?? '';
    $degerlendiren = $hadis['degerlendiren_alim'] ?? '';
    return mb_strpos($kaynak, 'Şii') !== false || mb_strpos($degerlendiren, 'Şii') !== false;
}
