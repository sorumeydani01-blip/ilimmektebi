<?php
declare(strict_types=1);
/**
 * Mesajlar / mesaj sohbet sayfalarının ortak "WhatsApp Web" tarzı iki panelli
 * (sol: kişi listesi, sağ: sohbet) düzeninin CSS'i. Her iki sayfa da bu
 * dosyayı include eder, böylece stil tek yerden yönetilir.
 */
?>
<style>
.mp-sahne{max-width:1240px;margin:0 auto;padding:24px 20px 40px;}
.mp-kutu{display:flex;height:calc(100vh - 170px);min-height:560px;border:1px solid var(--renk-kenar);border-radius:18px;overflow:hidden;box-shadow:var(--golge-belirgin);background:var(--renk-yuzey);}

.mp-kenar{width:330px;flex-shrink:0;border-right:1px solid var(--renk-kenar);display:flex;flex-direction:column;overflow-y:auto;}
.mp-kenar-bas{padding:16px 18px;font-weight:700;font-size:1.1rem;border-bottom:1px solid var(--renk-kenar);flex-shrink:0;}
.mp-kenar-liste{flex:1;overflow-y:auto;}
.mp-kenar-bos{padding:36px 22px;text-align:center;color:var(--renk-metin-soluk);font-size:.84rem;line-height:1.6;}

.mp-arama-kutu{position:relative;padding:10px 14px;border-bottom:1px solid var(--renk-kenar);flex-shrink:0;}
.mp-arama-kutu input{width:100%;padding:9px 13px 9px 34px;border-radius:999px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);font-size:.83rem;font-family:inherit;}
.mp-arama-kutu input:focus{outline:none;border-color:var(--renk-vurgu);}
.mp-arama-ikon{position:absolute;left:26px;top:50%;transform:translateY(-50%);color:var(--renk-metin-soluk);opacity:.65;pointer-events:none;display:flex;}
.mp-arama-bos{display:none;padding:26px 18px;text-align:center;color:var(--renk-metin-soluk);font-size:.82rem;}

.mp-satir{display:flex;align-items:center;gap:11px;padding:12px 14px 12px 16px;text-decoration:none;color:inherit;border-bottom:1px solid var(--renk-kenar);position:relative;}
.mp-satir[hidden]{display:none;}
.mp-satir:last-child{border-bottom:none;}
.mp-satir:hover{background:var(--renk-yuzey-alt);}
.mp-satir.aktif{background:var(--renk-vurgu-acik);}
.mp-satir.okunmamis .mp-onizleme{color:var(--renk-metin);font-weight:600;}
.mp-satir.sabit{background:color-mix(in srgb,var(--renk-altin) 7%,transparent);}
.mp-satir-tikla{position:absolute;inset:0;z-index:0;}
.mp-satir > .mp-kebap-dugme{position:relative;z-index:1;}

.mp-av-kutu{position:relative;flex-shrink:0;}
.mp-av{width:44px;height:44px;border-radius:50%;background:var(--renk-vurgu-acik);color:var(--renk-vurgu-koyu);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.95rem;overflow:hidden;}
.mp-av img{width:100%;height:100%;object-fit:cover;}
.mp-av.av-r1{background:var(--renk-vurgu-acik);color:var(--renk-vurgu-koyu);}
.mp-av.av-r2{background:color-mix(in srgb,var(--renk-hasen) 20%,transparent);color:var(--renk-hasen);}
.mp-av.av-r3{background:var(--renk-altin-acik);color:var(--renk-altin);}
.mp-av.av-r4{background:color-mix(in srgb,var(--renk-mevzu) 18%,transparent);color:var(--renk-mevzu);}
.mp-av.av-r5{background:color-mix(in srgb,var(--renk-sahih) 18%,transparent);color:var(--renk-sahih);}
.mp-av.av-r6{background:color-mix(in srgb,var(--renk-vurgu-koyu) 24%,var(--renk-yuzey-alt));color:var(--renk-vurgu-koyu);}
.mp-cevrimici-nokta{position:absolute;right:0;bottom:0;width:11px;height:11px;border-radius:50%;background:var(--renk-sahih);border:2px solid var(--renk-yuzey);}
.mp-sohbet-kisi .mp-cevrimici-nokta{border-color:var(--renk-yuzey);}

.mp-govde{flex:1;min-width:0;}
.mp-ust-satir{display:flex;align-items:baseline;justify-content:space-between;gap:8px;}
.mp-ad{font-weight:700;font-size:.87rem;display:inline-flex;align-items:center;gap:4px;}
.mp-ad .mp-sabit-rozet{display:none;color:var(--renk-altin);}
.mp-ad .mp-sabit-rozet svg{display:block;}
.mp-satir.sabit .mp-ad .mp-sabit-rozet{display:inline-flex;}
.mp-tarih{font-size:.67rem;color:var(--renk-metin-soluk);white-space:nowrap;flex-shrink:0;}
.mp-onizleme{font-size:.79rem;color:var(--renk-metin-soluk);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:2px;}
.mp-rozet{background:var(--renk-vurgu);color:#fff;font-size:.66rem;font-weight:800;min-width:18px;height:18px;border-radius:999px;display:flex;align-items:center;justify-content:center;padding:0 5px;flex-shrink:0;}

.mp-kebap-dugme{background:none;border:none;color:var(--renk-metin-soluk);font-size:1.05rem;line-height:1;cursor:pointer;padding:6px 7px;border-radius:8px;flex-shrink:0;opacity:.55;font-family:inherit;}
.mp-kebap-dugme:hover,.mp-kebap-dugme:focus-visible,.mp-kebap-dugme.ac{opacity:1;background:var(--renk-vurgu-acik);outline:none;}
.mp-ust-eylemler{display:flex;align-items:center;gap:1px;margin-left:auto;flex-shrink:0;}
.mp-ust-eylemler .mp-kebap-dugme{margin-left:2px;}
.mp-ust-ikon-dugme{background:none;border:none;color:var(--renk-metin-soluk);padding:9px;border-radius:10px;display:flex;opacity:.4;cursor:default;font-family:inherit;}
.mp-kebap-panel{position:fixed;min-width:200px;background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:14px;box-shadow:var(--golge-belirgin);padding:7px;z-index:400;display:flex;flex-direction:column;gap:1px;}
.mp-kebap-panel[hidden]{display:none;}
.mp-kebap-oge{display:flex;align-items:center;gap:10px;width:100%;padding:9px 11px;border:none;background:none;border-radius:9px;text-align:left;font-size:.85rem;color:var(--renk-metin);text-decoration:none;cursor:pointer;font-family:inherit;}
.mp-kebap-oge[hidden]{display:none;}
.mp-kebap-oge svg{flex-shrink:0;opacity:.8;}
.mp-kebap-oge:hover{background:var(--renk-yuzey-alt);}
.mp-kebap-tehlike{color:var(--renk-mevzu);}
.mp-kebap-form{display:flex;}
.mp-kebap-form[hidden]{display:none;}
.mp-kebap-sikayet-form{display:flex;flex-direction:column;gap:7px;padding:7px;}
.mp-kebap-sikayet-form[hidden]{display:none;}
.mp-kebap-sikayet-form input[type=text]{padding:8px 11px;border-radius:9px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);font-size:.82rem;font-family:inherit;}
.mp-kebap-sikayet-form button{padding:8px 12px;border:none;border-radius:9px;background:var(--renk-mevzu);color:#fff;font-weight:700;font-size:.82rem;cursor:pointer;}

.mp-icerik{flex:1;display:flex;flex-direction:column;min-width:0;}
.mp-icerik-bos{flex:1;display:flex;align-items:center;justify-content:center;flex-direction:column;gap:12px;color:var(--renk-metin-soluk);font-size:.88rem;text-align:center;padding:30px;line-height:1.6;}
.mp-icerik-bos .simge{font-size:2.6rem;opacity:.5;}

.mp-sohbet-ust{display:flex;align-items:center;gap:12px;padding:12px 16px;border-bottom:1px solid var(--renk-kenar);flex-shrink:0;}
.mp-geri{display:none;color:var(--renk-metin-soluk);text-decoration:none;font-size:1.15rem;flex-shrink:0;}
.mp-sohbet-kisi{display:flex;align-items:center;gap:12px;text-decoration:none;color:inherit;flex:1;min-width:0;}
.mp-sohbet-kisi .ad-kutu{display:flex;flex-direction:column;min-width:0;line-height:1.3;}
.mp-sohbet-kisi .ad{font-weight:700;font-size:.95rem;}
.mp-son-gorulme{font-size:.74rem;color:var(--renk-metin-soluk);}
.mp-son-gorulme.cevrimici{color:var(--renk-sahih);font-weight:600;}

.mp-emoji-dugme{background:none;border:none;font-size:1.25rem;cursor:pointer;padding:0 6px;color:var(--renk-metin-soluk);flex-shrink:0;}
.mp-emoji-dugme:hover{color:var(--renk-vurgu);}
.mp-emoji-panel{position:fixed;background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:14px;box-shadow:var(--golge-belirgin);padding:10px;z-index:400;display:grid;grid-template-columns:repeat(8,1fr);gap:2px;max-width:280px;}
.mp-emoji-panel[hidden]{display:none;}
.mp-emoji-panel button{background:none;border:none;font-size:1.2rem;padding:5px;border-radius:7px;cursor:pointer;line-height:1;font-family:inherit;}
.mp-emoji-panel button:hover{background:var(--renk-yuzey-alt);}

.mp-akis{flex:1;overflow-y:auto;padding:18px 20px;display:flex;flex-direction:column;gap:3px;
  background-image:radial-gradient(color-mix(in srgb,var(--renk-kenar) 65%,transparent) 1px,transparent 1px);
  background-size:20px 20px;}
.mp-bos-akis{text-align:center;color:var(--renk-metin-soluk);font-size:.86rem;padding:40px 20px;margin:auto 0;}
.mp-balon-satir{display:flex;}
.mp-balon-satir.ben{justify-content:flex-end;}
.mp-balon{max-width:72%;padding:9px 14px;border-radius:16px;font-size:.88rem;line-height:1.45;margin:3px 0;word-wrap:break-word;white-space:pre-wrap;}
.mp-balon-satir.ben .mp-balon{background:linear-gradient(135deg,var(--renk-vurgu),var(--renk-vurgu-koyu));color:#fff;border-bottom-right-radius:4px;}
.mp-balon-satir:not(.ben) .mp-balon{background:var(--renk-yuzey-alt);border:1px solid var(--renk-kenar);border-bottom-left-radius:4px;}
.mp-balon .alt-satir{display:flex;align-items:center;justify-content:flex-end;gap:3px;margin-top:4px;}
.mp-balon .saat{font-size:.65rem;opacity:.75;}
.mp-balon .tik{display:flex;opacity:.7;}
.mp-balon .tik.okundu{opacity:1;color:#bfe8ff;}

.mp-form{display:flex;align-items:center;gap:8px;padding:12px 16px;border-top:1px solid var(--renk-kenar);flex-shrink:0;}
.mp-form input[type=text]{flex:1;padding:12px 16px;border-radius:999px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);font-size:.9rem;min-width:0;}
.mp-form input[type=text]:focus{outline:none;border-color:var(--renk-vurgu);}
.mp-form-ikonlar{display:flex;align-items:center;gap:1px;flex-shrink:0;}
.mp-form-ikon-dugme{border:none;background:none;font-family:inherit;color:var(--renk-metin-soluk);opacity:.45;padding:8px;border-radius:9px;display:flex;cursor:default;}
.mp-form-ikon-dugme.aktif{opacity:.75;cursor:pointer;}
.mp-form-ikon-dugme.aktif:hover,.mp-form-ikon-dugme.aktif:focus-visible{opacity:1;background:var(--renk-yuzey-alt);color:var(--renk-vurgu);outline:none;}
.mp-form-ikon-dugme.kayit{opacity:1;color:#fff;background:var(--renk-mevzu);animation:mpKayitNabiz 1.1s ease-in-out infinite;}
@keyframes mpKayitNabiz{0%,100%{box-shadow:0 0 0 0 color-mix(in srgb,var(--renk-mevzu) 45%,transparent);}50%{box-shadow:0 0 0 7px transparent;}}
.mp-gonder-dugme{border:none;font-family:inherit;cursor:pointer;display:inline-flex;align-items:center;gap:6px;padding:0 20px;height:42px;border-radius:999px;background:linear-gradient(135deg,var(--renk-vurgu),var(--renk-vurgu-koyu));color:#fff;font-weight:700;font-size:.88rem;flex-shrink:0;box-shadow:0 4px 12px color-mix(in srgb,var(--renk-vurgu) 35%,transparent);}
.mp-gonder-dugme svg{flex-shrink:0;}
.mp-hata{font-size:.78rem;color:var(--renk-mevzu);padding:0 18px 10px;}
.mp-medya-hata{font-size:.78rem;color:var(--renk-mevzu);padding:0 18px 10px;}
.mp-medya-hata[hidden]{display:none;}

.mp-balon.mp-balon-medya{padding:5px;}
.mp-mesaj-foto{display:block;max-width:260px;max-height:320px;width:100%;height:auto;border-radius:11px;cursor:zoom-in;object-fit:cover;}
.mp-mesaj-altyazi{padding:6px 7px 2px;font-size:.86rem;line-height:1.4;}
.mp-mesaj-ses{display:block;height:38px;max-width:240px;width:100%;}
.mp-balon-satir.ben .mp-mesaj-ses{filter:invert(1) brightness(1.15) contrast(.9);}

@media (max-width:760px){
  .mp-sahne{padding:0;}
  .mp-kutu{height:calc(100vh - 150px);min-height:0;border:none;border-radius:0;box-shadow:none;}
  .mp-kenar{width:100%;border-right:none;}
  .mp-kutu.sohbet-acik .mp-kenar{display:none;}
  .mp-kutu:not(.sohbet-acik) .mp-icerik{display:none;}
  .mp-kutu.sohbet-acik .mp-geri{display:block;}
  .mp-form-ikon-dugme:not(.aktif){display:none;}
}
</style>
