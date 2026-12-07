<?php
declare(strict_types=1);
/**
 * Küçük, tema-uyumlu çizgi ikonlar (inline SVG, currentColor).
 * Özellikle mesajlaşma ve profil sayfalarındaki "uygulama arayüzü" hissi
 * veren yerlerde (arama, sabitle, engelle, telefon/video, ataç, mikrofon,
 * gönder, onay işareti, arkadaş ekle, e-posta, paylaş) emoji yerine
 * kullanılır. Harici bir ikon kütüphanesine veya ağ isteğine ihtiyaç yok.
 */
function ikon(string $ad, int $boyut = 18): string
{
    $ic = [
        'search' => '<circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
        'pin' => '<circle cx="12" cy="9" r="3.6"/><line x1="12" y1="12.6" x2="12" y2="21"/>',
        'block' => '<circle cx="12" cy="12" r="9"/><line x1="5.5" y1="5.5" x2="18.5" y2="18.5"/>',
        'flag' => '<path d="M5 21V4"/><path d="M5 4s1.2-1 4.5-1 4.5 2 8 2 3.5-1 3.5-1v9s-1.2 1-4.5 1-4.5-2-8-2-3.5 1-3.5 1"/>',
        'user' => '<circle cx="12" cy="8" r="3.6"/><path d="M5.5 20v-1.2a5.5 5.5 0 0 1 13 0V20"/>',
        'user-plus' => '<circle cx="9" cy="8" r="3.4"/><path d="M2.5 20v-1a5 5 0 0 1 5-5h3a5 5 0 0 1 5 5v1"/><line x1="18.5" y1="8" x2="18.5" y2="13.5"/><line x1="15.75" y1="10.75" x2="21.25" y2="10.75"/>',
        'mail' => '<rect x="2.5" y="5" width="19" height="14" rx="2.2"/><path d="M3 6.5l9 6.3 9-6.3"/>',
        'bell' => '<path d="M6 9a6 6 0 0 1 12 0c0 4.2 1.2 5.8 2 6.8.3.4 0 1-.5 1H4.5c-.5 0-.8-.6-.5-1 .8-1 2-2.6 2-6.8z"/><path d="M10 19.5a2 2 0 0 0 4 0"/>',
        'share' => '<circle cx="18" cy="5.5" r="2.4"/><circle cx="6" cy="12" r="2.4"/><circle cx="18" cy="18.5" r="2.4"/><line x1="8.2" y1="10.8" x2="15.9" y2="6.8"/><line x1="8.2" y1="13.2" x2="15.9" y2="17.2"/>',
        'phone' => '<path d="M20.5 16.9v2.7a1.8 1.8 0 0 1-2 1.8 17.6 17.6 0 0 1-7.6-2.7 17.3 17.3 0 0 1-5.3-5.3A17.6 17.6 0 0 1 2.9 5.8a1.8 1.8 0 0 1 1.8-2h2.7a1.8 1.8 0 0 1 1.8 1.5c.11.84.31 1.66.6 2.44a1.8 1.8 0 0 1-.4 1.9L7.9 11.2a14.2 14.2 0 0 0 5.3 5.3l1.5-1.5a1.8 1.8 0 0 1 1.9-.4c.78.29 1.6.49 2.44.6a1.8 1.8 0 0 1 1.46 1.7z"/>',
        'video' => '<rect x="2.5" y="6.5" width="13" height="11" rx="2"/><path d="M15.5 10.3l6-3.3v10l-6-3.3"/>',
        'paperclip' => '<path d="M19.3 11.1l-7.7 7.7a4.8 4.8 0 0 1-6.8-6.8l7.7-7.7a3.2 3.2 0 0 1 4.5 4.5l-7.4 7.4a1.6 1.6 0 0 1-2.3-2.3l6.8-6.8"/>',
        'image' => '<rect x="2.5" y="4" width="19" height="16" rx="2"/><circle cx="8.2" cy="9.7" r="1.6"/><path d="M21.5 16.5l-5.6-5.6a1.8 1.8 0 0 0-2.5 0L4.5 19.5"/>',
        'mic' => '<rect x="9" y="2.5" width="6" height="11" rx="3"/><path d="M5.5 11v1a6.5 6.5 0 0 0 13 0v-1"/><line x1="12" y1="19" x2="12" y2="22"/><line x1="8.3" y1="22" x2="15.7" y2="22"/>',
        'send' => '<line x1="21.5" y1="2.5" x2="10.5" y2="13.5"/><polygon points="21.5 2.5 14.5 21.5 10.5 13.5 2.5 9.5 21.5 2.5"/>',
        'check' => '<polyline points="20 6 9 17 4 12"/>',
        'x' => '<line x1="5" y1="5" x2="19" y2="19"/><line x1="19" y1="5" x2="5" y2="19"/>',
        'trash' => '<path d="M4 7h16"/><path d="M9 7V4.5A1.5 1.5 0 0 1 10.5 3h3A1.5 1.5 0 0 1 15 4.5V7"/><path d="M6 7l1 13.2A1.8 1.8 0 0 0 8.8 22h6.4a1.8 1.8 0 0 0 1.8-1.8L18 7"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/>',
        'triangle-alert' => '<path d="M12 3.2 2.2 20.3a1 1 0 0 0 .87 1.5h18a1 1 0 0 0 .87-1.5L12.87 3.2a1 1 0 0 0-1.74 0z"/><line x1="12" y1="9.3" x2="12" y2="14"/><circle cx="12" cy="17.3" r="0.9" fill="currentColor" stroke="none"/>',
    ];
    $ic['check-double'] = '<polyline points="19 6 9.5 16 5.5 12" transform="translate(-3.6,0)"/><polyline points="19 6 9.5 16 5.5 12"/>';
    $ic['eye'] = '<path d="M1.5 12S5 5 12 5s10.5 7 10.5 7-3.5 7-10.5 7S1.5 12 1.5 12z"/><circle cx="12" cy="12" r="3.2"/>';
    $ic['eye-off'] = '<path d="M3 3l18 18"/><path d="M10.6 5.2A10.9 10.9 0 0 1 12 5c7 0 10.5 7 10.5 7a14.3 14.3 0 0 1-3.5 4.3M6.8 6.8C3.7 8.8 1.5 12 1.5 12s3.5 7 10.5 7a10.6 10.6 0 0 0 3.6-.6"/><path d="M9.5 9.8a3.2 3.2 0 0 0 4.6 4.5"/>';

    if (!isset($ic[$ad])) {
        return '';
    }
    return '<svg class="ikon ikon-' . $ad . '" width="' . $boyut . '" height="' . $boyut . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $ic[$ad] . '</svg>';
}
