<?php
declare(strict_types=1);

/**
 * Site genelinde paylasilan terim sozlugu: okuma sayfalarinda (tefsir,
 * kuran, hadis) gecen ve herkesce bilinmeyebilecek kelimelerin uzerine
 * gelince aciklamasinin gorunmesini saglar (.sozluk-terim CSS'i
 * kaynaklar/css/stil.css icinde, global).
 *
 * Onceden sadece sayfalar/hadis/detay.php icinde, 14 terimle, sayfaya
 * ozel olarak tanimliydi. Artik tum "kitap okuyucu" sayfalarinda
 * (tefsir_sayfa_render.php, kuran_sayfa_render.php, hadis_sayfa_render.php)
 * ve detay.php'de ortak kullanilir.
 */
function sozluk_terimleri(): array
{
    return [
        'ravi' => 'Hadisi nakleden, rivayet zincirinde yer alan kişi.',
        'râvi' => 'Hadisi nakleden, rivayet zincirinde yer alan kişi.',
        'raviler' => 'Hadisi nakleden, rivayet zincirinde yer alan kişiler.',
        'râviler' => 'Hadisi nakleden, rivayet zincirinde yer alan kişiler.',
        'isnad' => 'Bir hadisin Hz. Peygamber\'e kadar ulaşan râvi (nakledenler) zinciri.',
        'sened' => 'Bir hadisin râvi zinciri; isnad ile eş anlamlı kullanılır.',
        'sahih' => 'Senedi kesintisiz, râvileri adalet ve zabt sahibi olan, sağlam hadis.',
        'sahâbe' => 'Hz. Peygamber\'i gören, ona iman eden ve bu hal üzere vefat eden Müslüman.',
        'sahabi' => 'Hz. Peygamber\'i gören, ona iman eden ve bu hal üzere vefat eden Müslüman.',
        'tâbiîn' => 'Sahâbeyi görmüş olan, ondan sonraki nesil.',
        'tabiin' => 'Sahâbeyi görmüş olan, ondan sonraki nesil.',
        'tebeü\'t-tâbiîn' => 'Tâbiîni görmüş olan, ondan sonraki üçüncü nesil.',
        'kunye' => 'Bir kişinin "Ebû falan" veya "Ümmü falan" şeklindeki, çocuğuna nisbetle anılan adı.',
        'nisbe' => 'Bir kişinin memleketine, kabilesine veya mesleğine nisbetle anılan sıfatı.',
        'minber' => 'Camilerde hatibin hutbe okuduğu, merdivenli yüksek kürsü.',
        'hicret' => 'Mekke\'den Medine\'ye göç; genel olarak bir şeyden başka bir şeye göç/yöneliş.',
        'niyet' => 'Bir işi yaparken kalpte taşınan maksat ve amaç.',
        'vahiy' => 'Allah\'ın, peygamberlerine bildirdiği mesaj.',
        'fazilet' => 'Üstünlük, erdem.',
        'selamet' => 'Esenlik, güvende olma hali.',
        'selef' => 'İlk üç nesil: sahâbe, tâbiîn ve tebeü\'t-tâbiîn; dini onlar gibi anlayıp yaşamayı esas alan anlayış.',
        'halef' => 'Selef\'ten sonra gelen nesiller; sonradan gelenler.',
        'âlim' => 'İlim sahibi, derin dini bilgiye sahip kişi.',
        'alim' => 'İlim sahibi, derin dini bilgiye sahip kişi.',
        'ulema' => 'Âlimler; din ilimlerinde yetkin kişiler topluluğu.',
        'müçtehid' => 'Kur\'an ve Sünnet\'ten hüküm çıkarabilecek yetkinlikte olan âlim.',
        'müctehid' => 'Kur\'an ve Sünnet\'ten hüküm çıkarabilecek yetkinlikte olan âlim.',
        'müceddid' => 'Her asrın başında dini, aslına uygun şekilde yenileyen/tazeleyen âlim.',
        'mezhep' => 'Bir müçtehidin, dinin hükümlerini anlama ve uygulamada izlediği yol/sistem.',
        'fıkıh' => 'İslam hukuku; ibadet ve günlük hayata dair hükümleri konu alan ilim.',
        'fetva' => 'Bir dini meseleye dair yetkili bir âlimin verdiği hüküm/cevap.',
        'tefsir' => 'Kur\'an âyetlerinin anlamını açıklayan ilim/eser.',
        'te\'vil' => 'Bir âyet veya hadisin, zahirî anlamının ötesinde yorumlanması.',
        'nüzul' => 'Kur\'an âyetlerinin indirilmesi; bir âyetin iniş sebebi/zamanı.',
        'nâsih' => 'Hükmü sonraki bir âyet/hadisle değiştirilen (neshedilen) değil, değiştiren hüküm.',
        'mensuh' => 'Hükmü sonraki bir âyet veya hadisle kaldırılan/değiştirilen hüküm.',
        'takva' => 'Allah\'a karşı gelmekten sakınma, O\'nun emir ve yasaklarına titizlikle uyma.',
        'tevhid' => 'Allah\'ın bir ve ortaksız olduğuna inanmak; İslam akîdesinin temeli.',
        'şirk' => 'Allah\'a ortak koşmak; tevhidin zıddı.',
        'bid\'at' => 'Dinde sonradan ortaya çıkan, Hz. Peygamber ve sahâbe döneminde bulunmayan uygulama.',
        'sünnet' => 'Hz. Peygamber\'in söz, fiil ve onaylarından oluşan yol; Kur\'an\'dan sonra ikinci kaynak.',
        'icma' => 'Bir dönemdeki müçtehidlerin bir dini mesele üzerinde görüş birliğine varması.',
        'kıyas' => 'Hakkında hüküm bulunmayan bir meseleyi, ortak illet sebebiyle benzer bir meseleye kıyaslama.',
        'hüccet' => 'Delil, kanıt; bir hükmün dayanağı.',
        'rivayet' => 'Bir söz veya olayın nakledilmesi; hadis veya haber aktarımı.',
        'haber' => 'Nakledilen söz veya olay; hadis için de kullanılan genel terim.',
    ];
}

/**
 * Verilen metindeki sozluk terimlerini `.sozluk-terim` span'i ile sarar
 * (hover'da data-tip tooltip'i gosterir). $metin ONCEDEN guvenli() ile
 * escape edilmis olmalidir (caller guvenli($ham_metin) verir).
 */
function sozluk_isle(string $metin, ?array $sozluk = null): string
{
    $sozluk = $sozluk ?? sozluk_terimleri();
    $anahtarlar = array_keys($sozluk);
    usort($anahtarlar, fn($a, $b) => mb_strlen($b) <=> mb_strlen($a));
    $desen = '/\b(' . implode('|', array_map(fn($k) => preg_quote($k, '/'), $anahtarlar)) . ')\b/iu';
    return preg_replace_callback($desen, function ($m) use ($sozluk) {
        $kelime = $m[0];
        $anahtar = mb_strtolower($kelime);
        $tip = $sozluk[$anahtar] ?? '';
        if (!$tip) { return $kelime; }
        return '<span class="sozluk-terim" data-tip="' . guvenli($tip) . '">' . guvenli($kelime) . '</span>';
    }, $metin);
}
