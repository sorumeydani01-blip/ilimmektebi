<?php
// Hadis kaynaklarinin sade/okunabilir URL slug haritasi.
// Sade link deseni: /hadis/{slug}/{hadis_no} -> sayfalar/hadis/detay.php?kaynak=slug&no=N
// NOT: Bu harita sayfalar/hadis/index.php'deki $KAYNAK_KAPAK ile ayni ID'leri
// kullanir (ayni ASCII kisaltma kurali). Yeni bir kaynak eklenirse HER IKI
// yere de (burasi ve index.php'deki $KAYNAK_KAPAK) eklenmelidir.

function hadis_kaynak_slug_haritasi(): array
{
    return [
        313 => 'buhari',
        314 => 'muslim',
        315 => 'ebudavud',
        316 => 'tirmizi',
        317 => 'nesai',
        318 => 'ibnmace',
        319 => 'muvatta',
    ];
}

function hadis_kaynak_id_bul_slug(string $slug): ?int
{
    $slug = strtolower(trim($slug));
    $harita = array_flip(hadis_kaynak_slug_haritasi());
    return $harita[$slug] ?? null;
}
