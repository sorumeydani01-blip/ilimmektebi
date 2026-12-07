<?php
/**
 * Âlim "portre" bileşeni.
 *
 * Klasik dönem âlimlerinin neredeyse tamamı için gerçek/otantik fotoğraf
 * mevcut değildir (fotoğraf makinesinden çok önce yaşamışlardır) ve isabetsiz
 * "gerçekçi yüz" üretimi hem saygısızca hem de yanıltıcı olabilir. Bunun
 * yerine her âlim için KENDİNE ÖZGÜ, sarıklı/cübbeli bir madalyon/mühür
 * tarzı SVG amblem üretiyoruz: arka plan rengi, sarık şekli, sakal varlığı
 * ve sarık ucu (tülbent) gibi öğeler âlimin id'sine göre değişir, böylece
 * her kart farklı ama tutarlı bir aile görünümünde "kendi resmine" sahip olur.
 */

function alim_portre_svg(int $id, int $boyut = 84): string
{
    $bgPaletleri = [
        ['#12786a', '#0a4c41'], // zümrüt
        ['#c99a4e', '#8f6224'], // altın/bronz
        ['#2c6f8c', '#1c3f52'], // çini mavisi
        ['#9c4a58', '#5c2530'], // bordo
        ['#5b6f42', '#374423'], // zeytin yeşili
        ['#7a4fa0', '#4a2f66'], // erguvan
    ];
    [$renk1, $renk2] = $bgPaletleri[$id % count($bgPaletleri)];

    $siluet = '#f6ecd9';

    // Sarık rengi: arka plan paletiyle çakışmayan bağımsız bir döngü (asal çarpanla karıştırılır).
    $sarikPaletleri = [
        ['#e8c473', '#a9782f'], // altın
        ['#eef1ea', '#b9b2a1'], // krem/beyaz
        ['#7fa8a0', '#3f6a62'], // solgun çini yeşili
        ['#c98a52', '#8a5a2b'], // toprak turuncusu
    ];
    [$sarik, $sarikKoyu] = $sarikPaletleri[($id * 7 + 3) % count($sarikPaletleri)];

    // Sakal: varlığı, uzunluğu ve tonu birbirinden bağımsız modüluslarla belirlenir ki
    // yan yana duran kartlarda gerçek bir çeşitlilik hissi oluşsun (renk yüzle karışmasın).
    $sakalRenkleri = ['#2b2018', '#5a4632', '#b9b2a1'];
    $sakalliMi = ($id % 5) !== 0;
    $sakalUzunMu = (intdiv($id, 3) % 2) === 0;
    $sakalRengi = $sakalRenkleri[intdiv($id, 5) % count($sakalRenkleri)];

    // Sarık biçimi: 4 farklı silüet (kubbeli sarık, dilimli Osmanlı kavuğu, düz/geniş
    // Orta Asya sarığı, yan düğümlü/tülbentli sarık) — sadece renk değil, form da değişir.
    $sarikBicimi = $id % 4;

    $sakal = '';
    if ($sakalliMi) {
        $sakalYolu = $sakalUzunMu
            ? 'M34,46 Q50,74 66,46 Q66,60 50,64 Q34,60 34,46 Z'
            : 'M39,47 Q50,60 61,47 Q61,57 50,59 Q39,57 39,47 Z';
        $sakal = '<path d="' . $sakalYolu . '" fill="' . $sakalRengi . '" opacity="0.92"/>';
    }

    switch ($sarikBicimi) {
        case 1: // Osmanlı kavuğu: daha dik, dilimli (dikey çizgili) uzun kubbe
            $sarikGovde = '<path d="M35,38 Q35,10 50,7 Q65,10 65,38 Q65,29 50,28 Q35,29 35,38 Z" fill="' . $sarik . '" stroke="' . $sarikKoyu . '" stroke-width="1"/>'
                . '<path d="M42,10 Q40,22 41,35" fill="none" stroke="' . $sarikKoyu . '" stroke-width="1.1" opacity="0.6"/>'
                . '<path d="M50,8 Q50,22 50,36" fill="none" stroke="' . $sarikKoyu . '" stroke-width="1.1" opacity="0.6"/>'
                . '<path d="M58,10 Q60,22 59,35" fill="none" stroke="' . $sarikKoyu . '" stroke-width="1.1" opacity="0.6"/>';
            break;
        case 2: // Orta Asya usulü: düz, geniş ve alçak sarık, tabanda kalın bir bant
            $sarikGovde = '<path d="M28,37 Q28,21 50,18 Q72,21 72,37 Q72,33 50,32 Q28,33 28,37 Z" fill="' . $sarik . '" stroke="' . $sarikKoyu . '" stroke-width="1"/>'
                . '<rect x="28" y="31" width="44" height="6" rx="3" fill="' . $sarikKoyu . '" opacity="0.55"/>';
            break;
        case 3: // Yan düğümlü/tülbentli sarık: asimetrik, bir yanda sarkan uç
            $sarikGovde = '<path d="M31,36 Q31,14 50,13 Q68,14 69,34 Q69,25 50,24 Q32,25 31,36 Z" fill="' . $sarik . '" stroke="' . $sarikKoyu . '" stroke-width="1"/>'
                . '<path d="M33,22 Q50,27 66,23" fill="none" stroke="' . $sarikKoyu . '" stroke-width="1.3" opacity="0.7"/>'
                . '<path d="M67,20 Q80,24 78,38 Q77,44 71,42" fill="none" stroke="' . $sarikKoyu . '" stroke-width="2.4" stroke-linecap="round" opacity="0.85"/>';
            break;
        default: // 0: klasik kubbeli sarık (yatay dolamalı)
            $sarikGovde = '<path d="M31,35 Q31,14 50,13 Q69,14 69,35 Q69,25 50,24 Q31,25 31,35 Z" fill="' . $sarik . '" stroke="' . $sarikKoyu . '" stroke-width="1"/>'
                . '<path d="M32,29 Q50,35 68,29" fill="none" stroke="' . $sarikKoyu . '" stroke-width="1.4" opacity="0.75"/>'
                . '<path d="M33,23 Q50,28 67,23" fill="none" stroke="' . $sarikKoyu . '" stroke-width="1.4" opacity="0.6"/>';
    }

    $benzersizId = 'ap' . $id;

    return <<<SVG
<svg viewBox="0 0 100 100" width="{$boyut}" height="{$boyut}" role="img" aria-hidden="true">
  <defs>
    <linearGradient id="{$benzersizId}" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0" stop-color="{$renk1}"/>
      <stop offset="1" stop-color="{$renk2}"/>
    </linearGradient>
  </defs>
  <circle cx="50" cy="50" r="48" fill="url(#{$benzersizId})" stroke="#f6ecd9" stroke-width="1.5" stroke-opacity="0.5"/>
  <path d="M18,97 Q18,66 50,64 Q82,66 82,97 Z" fill="{$siluet}" opacity="0.95"/>
  <rect x="44" y="52" width="12" height="15" fill="{$siluet}"/>
  <circle cx="50" cy="40" r="17" fill="{$siluet}"/>
  {$sakal}
  {$sarikGovde}
</svg>
SVG;
}

/**
 * Gerçek çizim/illüstrasyon ikonlarıyla âlim portresi.
 *
 * "turboflow" ile üretilmiş 57 adet elle seçilmiş suluboya tarzı âlim
 * illüstrasyonu var (079 âlim kaydından az). Bu yüzden id -> ikon eşlemesi
 * sabit bir tohumla KARIŞTIRILMIŞ bir sırayla yapılır: aynı âlim her sayfa
 * yüklemesinde hep aynı ikonu gösterir (tutarlılık için) ama eşleme id
 * sırasına göre DEĞİL, karışık bir sıraya göredir.
 *
 * (2026-12-06: kullanıcı ikon havuzunu 27'den 57'ye genişletti — eski 27
 * ikonun her biri için ikinci bir stil varyantı + 3 tamamen yeni ikon
 * eklendi, dosyalar .jpg yerine .png olarak değiştirildi.)
 */

const ALIM_IKON_TOPLAM_SAYI = 57;
const ALIM_IKON_KLASORU = 'kaynaklar/gorsel/alim-ikonlari';

function alim_ikon_karisik_sira(): array
{
    static $sira = null;
    if ($sira === null) {
        $sira = range(1, ALIM_IKON_TOPLAM_SAYI);
        mt_srand(42); // sabit tohum: her istekte aynı "karışık" eşleme üretilsin
        shuffle($sira);
    }
    return $sira;
}

function alim_ikon_dosya_adi(int $id): string
{
    $sira = alim_ikon_karisik_sira();
    $index = $id % ALIM_IKON_TOPLAM_SAYI;
    return sprintf('%03d.png', $sira[$index]);
}

function alim_portre(int $id, int $boyut = 84): string
{
    $dosya = alim_ikon_dosya_adi($id);
    $yol = url(ALIM_IKON_KLASORU . '/' . $dosya);
    return '<img src="' . guvenli($yol) . '" alt="" loading="lazy" decoding="async" />';
}


function ravi_isim_normallestir(string $s): string
{
    $s = mb_strtolower(trim($s), 'UTF-8');
    $cevir = [
        'â' => 'a', 'ā' => 'a', 'ä' => 'a',
        'î' => 'i', 'ī' => 'i', 'ï' => 'i',
        'û' => 'u', 'ū' => 'u', 'ü' => 'u',
        'ô' => 'o', 'ö' => 'o',
        'ê' => 'e',
        'ı' => 'i',
        'ş' => 's',
        'ç' => 'c',
        'ğ' => 'g',
        'ñ' => 'n',
        '’' => "'", '‘' => "'", '´' => "'", '`' => "'",
    ];
    $s = strtr($s, $cevir);
    $s = preg_replace('/\s+/u', ' ', $s);
    return trim($s);
}

function ravi_indeksi_olustur(PDO $pdo): array
{
    $satirlar = $pdo->query('SELECT id, isim, slug, tabaka, dogum, olum FROM raviler')->fetchAll();
    $indeks = [];
    foreach ($satirlar as $r) {
        $anahtar = ravi_isim_normallestir($r['isim']);
        if ($anahtar !== '') {
            $indeks[$anahtar] = $r;
        }
    }
    return $indeks;
}

function ravi_listesini_linkle(string $metin, array $raviIndeks): array
{
    $parcalar = array_map('trim', explode(',', $metin));
    $linkliParcalar = [];
    $sablonlar = [];
    $eklenenSlug = [];

    foreach ($parcalar as $parca) {
        if ($parca === '') continue;

        $ad = $parca;
        $not = '';
        if (preg_match('/^(.*?)(\s*\([^)]*\))\s*$/u', $parca, $m)) {
            $ad = trim($m[1]);
            $not = $m[2];
        }

        $anahtar = ravi_isim_normallestir($ad);
        $eslesen = $raviIndeks[$anahtar] ?? null;

        if ($eslesen) {
            $slug = $eslesen['slug'];
            $linkliParcalar[] = '<a class="ravi-ipucu" data-ravi-slug="' . guvenli($slug) . '">'
                . guvenli($ad) . '</a>' . guvenli($not);
            if (!isset($eklenenSlug[$slug])) {
                $eklenenSlug[$slug] = true;
                $detay = trim(($eslesen['tabaka'] ? $eslesen['tabaka'] . ' · ' : '')
                    . (($eslesen['dogum'] || $eslesen['olum']) ? (($eslesen['dogum'] ?: '?') . '–' . ($eslesen['olum'] ?: '?')) : ''), ' ·');
                $sablonlar[] = '<div class="ravi-ipucu-sablon" data-ravi-slug="' . guvenli($slug) . '">'
                    . '<div class="ri-ust">'
                    . '<span class="ri-avatar">' . alim_portre_svg((int) $eslesen['id'] + 1000, 44) . '</span>'
                    . '<span class="ri-isim">' . guvenli($eslesen['isim']) . '</span>'
                    . '</div>'
                    . ($detay !== '' ? '<div class="ri-detay">' . guvenli($detay) . '</div>' : '')
                    . '<a class="ri-link" href="' . url('sayfalar/raviler/detay.php?slug=' . $slug) . '">Profili Gör &rarr;</a>'
                    . '</div>';
            }
        } else {
            $linkliParcalar[] = guvenli($parca);
        }
    }

    return [implode(', ', $linkliParcalar), implode('', $sablonlar)];
}
