# İslamokulu — Kurulum Talimatları

Bu proje **XAMPP** (Apache + MySQL/MariaDB + PHP) üzerinde çalışacak şekilde,
saf **PHP (PDO)** ile yazılmıştır. Framework veya harici PHP paketi (Composer vb.)
gerektirmez.

## 1) Gereksinimler

- XAMPP (PHP **8.1 veya üzeri** önerilir; proje PHP 8.4 ile test edilmiştir)
- Apache ve MySQL servisleri XAMPP Control Panel üzerinden çalışır durumda olmalı

## 2) Dosyaların yeri

Bu klasörün tamamı doğrudan şu şekilde durmalıdır:

```
C:\xampp\htdocs\islamokulu\
├── ayarlar\
├── dahil\
├── kaynaklar\
├── sayfalar\
├── veritabani\
├── index.php
└── KURULUM.md
```

Yani `htdocs` içine **islamokulu** adında bir klasör olacak ve tüm proje
dosyaları onun içinde olacak.

## 3) Veritabanını oluşturma

1. XAMPP Control Panel'den **Apache** ve **MySQL** servislerini başlatın.
2. Tarayıcıdan **phpMyAdmin**'i açın: `http://localhost/phpmyadmin`
3. Sol üstten **"Yeni" (New)** ile veritabanı oluşturmaya gerek yok — şema
   dosyası veritabanını kendisi oluşturuyor. Doğrudan üst menüden **"İçe
   Aktar" (Import)** sekmesine gidin (henüz hiçbir veritabanı seçili
   olmadan).
4. **Dosya seç**'ten `veritabani/semasi.sql` dosyasını seçin ve **Git (Go)**
   butonuna basın. Bu işlem `islam_ilimleri` adında veritabanını ve tüm
   tabloları oluşturur.
5. Sol menüden **islam_ilimleri** veritabanını seçin, tekrar **"İçe Aktar"**
   sekmesine gidin, bu kez `veritabani/icerik.sql` dosyasını seçip **Git**
   butonuna basın. Bu işlem örnek/başlangıç verilerini (114 sûre, 20 tam
   işlenmiş sûrenin ayetleri + kelime kelime meal + tefsir + Bakara sûresinin
   ilk 93 ayeti (Elif-Lâm-Mîm girişi, müttakiler, kâfirler, münafıklar,
   tevhid/yaratılış delilleri, Hz. Âdem kıssası, İsrailoğullarına yapılan
   uzun hitap/nimet hatırlatmaları, sûreye adını veren "sığır/bakara"
   kıssası, kalplerin katılaşması/Ehl-i Kitab'ın kitabı tahrifi,
   İsrailoğulları ile yapılan ahid/bu ahdin çiğnenmesi ve peygamberleri
   yalanlama/öldürme temalı bölümleri), 12 hadis, alim görüşleri, Mehdiyet
   bölümü verileri) yükler.

   > Bu, dosyanın birden çok kez genişletildiği bir sürümdür. Daha önce eski
   > bir `icerik.sql` sürümünü zaten içe aktardıysanız, veritabanını
   > **DROP DATABASE islam_ilimleri;** ile silip 4. ve 5. adımları baştan
   > uygulayın; aksi halde en güncel eklenen içerik (yeni sûreler ve Bakara
   > sûresinin ilk ayetleri) veritabanına yansımaz.

> **Not:** `ayarlar/veritabani_baglanti.php` dosyasındaki varsayılan
> bağlantı bilgileri XAMPP'ın standart kurulumuna göredir
> (`kullanıcı: root`, `şifre: (boş)`, `host: localhost`). Eğer MySQL
> kullanıcı adınızı/şifrenizi değiştirdiyseniz bu dosyayı güncelleyin.

## 4) Siteyi açma

Tarayıcıdan:

```
http://localhost/islamokulu/
```

adresine gidin. Ana sayfada 4 modülün kartlarını ve her modüldeki kayıt
sayılarını görmelisiniz.

## 5) İçeriği genişletme

Bu sürümde **20 sûre** (Fâtiha, İnşirâh, Tîn, Asr, Hümeze, Fîl, Kureyş,
Mâûn, Kadr, Kevser, Zilzâl, Âdiyât, Kâria, Tekâsür, Kâfirûn, Nasr,
Tebbet/Mesed, İhlâs, Felak, Nâs) ayet metinleri, kelime kelime meali ve
tefsir açıklamalarıyla birlikte tam işlenmiştir. Ayrıca **Bakara sûresinin
ilk 82 ayeti** (Elif-Lâm-Mîm girişi [1-7], münafıkların tasviri [8-20],
tevhid çağrısı ve yaratılış delilleri [21-29], Hz. Âdem'in yaratılışı ve
cennetten çıkarılış kıssası [30-39], İsrailoğullarına hitap ve nimet
hatırlatmaları: Tevrat, Kızıldeniz'in yarılması, buzağıya tapma, kudret
helvası/bıldırcın, Beytülmakdis'e giriş [40-59], asâ ile su çıkarma ve
sûreye adını veren "sığır/bakara" kıssası [60-73], kalplerin taş gibi
katılaşması, Tevrat'ın tahrifi, kitabı elleriyle yazıp Allah'a isnat
edenler ve "ateş bize birkaç günden fazla dokunmaz" iddiasının reddi
[74-82], İsrailoğulları ile yapılan ahid (tevhid, ana-babaya/akrabaya/
yetime/yoksula iyilik, kan dökmeme, sürgün etmeme) ve bu ahdin fiilen
çiğnenmesi [83-86], Musa'dan sonra ardarda gönderilen peygamberler ve Hz.
İsa, "kalplerimiz kılıflıdır" alaycılığı, peygamberleri yalanlama/öldürme
ve buzağı kıssasının hatırlatılması [87-93]) de aynı derinlikte
işlenmiştir; sûrenin geri kalan 193 ayeti mushaf sırasına göre kademeli
olarak eklenecektir (bu sûrenin `icerik_durumu` alanı `'kismi'` olarak
işaretlenmiştir, site bunu ayrı bir uyarı kutusuyla belirtir). Diğer 93
sûre ise şu an yalnızca isim/anlam/ayet sayısı bilgisiyle (meta veri
olarak) veritabanında bulunur — ayet metinleri henüz eklenmemiştir.

İçeriği genişletmek için:

- `veritabani/uret_icerik.py` dosyasındaki `TAM_ISLENMIS_SURELER` listesine
  aynı formatta yeni bir sûre sözlüğü ekleyin (`sira_no`, `ayetler` — her
  ayet için `no, ar, ok, meal, nuzul_sebebi, kelimeler, tefsir` alanları).
- Betiği tekrar çalıştırıp (`python3 uret_icerik.py > icerik.sql`) çıkan
  SQL'i phpMyAdmin'den tekrar içe aktarabilir, ya da doğrudan phpMyAdmin
  üzerinden ilgili tablolara (`ayetler`, `ayet_kelimeleri`,
  `ayet_tefsirleri`) elle satır ekleyebilirsiniz.
- Hadis, âlim görüşü veya Mehdiyet verisi eklemek için de aynı şekilde
  ilgili tabloya (`hadisler`, `alim_gorusleri`, `mehdiyet_hadisler`,
  `mehdiyet_alim_gorusleri`, `mehdiyet_hurafeler`) satır eklemeniz yeterlidir.

## 6) İçerik doğruluğu hakkında not

Bu projedeki dinî içerikler (meal, tefsir özetleri, hadis dereceleri, âlim
görüşleri) özenle derlenmiş olsa da, **nihai ve tek doğru kaynak olarak
sunulmamaktadır**. Özellikle:

- Tefsir bölümlerindeki açıklamalar ilgili tefsirlerin **editöryal
  özetleridir**, birebir alıntı değildir; her tefsir sekmesinin altında
  dayandığı esere ait bir "Kaynak" notu gösterilir.
- Hadis dereceleri (Sahih/Hasen/Zayıf/Mevzû) ilgili muhaddislerin
  değerlendirmelerine dayanır ve kaynağıyla birlikte belirtilmiştir.
- Mehdiyet bölümündeki Şiî/İmâmî kaynaklı rivayetler, Sünni hadis
  rivayetlerinden **ayrı bir gelenek** olarak açıkça işaretlenmiştir.
- "Yaygın Hurafeler" bölümündeki ifadelerin hiçbirinin hadis/âlim görüşü
  kaynağı yoktur; bilinçli olarak "bu bir hadis değildir" bilgisini vermek
  için listelenmiştir.

Siteyi genişletirken veya yayına alırken, eklenen her içeriğin güvenilir
bir kaynağa (matbu eser, tanınmış hadis veritabanı, ilgili âlimin kendi
eseri vb.) dayandığından emin olunması önerilir.
