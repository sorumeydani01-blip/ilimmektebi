-- =====================================================================
-- İslam & İslami İlimler Web Sitesi - Veritabanı Şeması
-- Karakter seti: utf8mb4 (Arapça harekeli metinler için gereklidir)
-- Bu dosyayı phpMyAdmin üzerinden "islam_ilimleri" adlı boş bir
-- veritabanına import edin. Ayrıntılı adımlar için KURULUM.md dosyasına bakın.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `islam_ilimleri`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `islam_ilimleri`;

-- =====================================================================
-- 1) KUR'AN-I KERİM MODÜLÜ
-- =====================================================================

CREATE TABLE `sureler` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `sira_no`       SMALLINT UNSIGNED NOT NULL COMMENT 'Mushaftaki sıra no (1-114)',
  `isim_arapca`   VARCHAR(100) NOT NULL,
  `isim_turkce`   VARCHAR(100) NOT NULL,
  `anlam`         VARCHAR(255) DEFAULT NULL COMMENT 'Sure isminin Türkçe anlamı',
  `ayet_sayisi`   SMALLINT UNSIGNED NOT NULL,
  `inis_yeri`     ENUM('Mekke','Medine') NOT NULL,
  `inis_sirasi`   SMALLINT UNSIGNED DEFAULT NULL COMMENT 'Nüzul sırası (kronolojik)',
  `cuz_baslangic` TINYINT UNSIGNED DEFAULT NULL,
  `hakkinda`      TEXT DEFAULT NULL COMMENT 'Sure hakkında kısa tanıtım yazısı',
  `icerik_durumu` ENUM('tam','kismi','yakinda') NOT NULL DEFAULT 'yakinda'
                  COMMENT 'Bu sürenin ayetlerinin veritabanına ne kadar işlendiği',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sira_no` (`sira_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ayetler` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `sure_id`         INT UNSIGNED NOT NULL,
  `ayet_no`         SMALLINT UNSIGNED NOT NULL,
  `arapca_metin`    TEXT NOT NULL COMMENT 'Harekeli orijinal Arapça metin',
  `transkripsiyon`  TEXT DEFAULT NULL COMMENT 'Türkçe harflerle okunuş',
  `meal`            TEXT NOT NULL COMMENT 'Türkçe meal',
  `nuzul_yeri`      ENUM('Mekke','Medine') DEFAULT NULL,
  `nuzul_sebebi`    TEXT DEFAULT NULL COMMENT 'Sebeb-i nüzul (varsa)',
  `ses_dosyasi`     VARCHAR(255) DEFAULT NULL COMMENT 'Kıraat ses dosyası yolu (opsiyonel)',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sure_ayet` (`sure_id`, `ayet_no`),
  FULLTEXT KEY `ft_meal` (`meal`),
  FULLTEXT KEY `ft_arapca` (`arapca_metin`),
  CONSTRAINT `fk_ayet_sure` FOREIGN KEY (`sure_id`) REFERENCES `sureler` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ayet_kelimeleri` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ayet_id`       INT UNSIGNED NOT NULL,
  `sira_no`       SMALLINT UNSIGNED NOT NULL COMMENT 'Kelimenin ayet içindeki sırası',
  `arapca`        VARCHAR(100) NOT NULL,
  `okunus`        VARCHAR(150) DEFAULT NULL COMMENT 'Kelimenin/öbeğin Türkçe okunuşu (transkripsiyon)',
  `turkce_anlam`  VARCHAR(255) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ayet` (`ayet_id`),
  CONSTRAINT `fk_kelime_ayet` FOREIGN KEY (`ayet_id`) REFERENCES `ayetler` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Kelime kelime (interlinear) çeviri için';

CREATE TABLE `tefsirler` (
  `id`     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `isim`   VARCHAR(150) NOT NULL COMMENT 'Örn: İbn Kesir Tefsiri, Taberi Tefsiri, Diyanet Tefsiri',
  `yazar`  VARCHAR(150) DEFAULT NULL,
  `kaynak` VARCHAR(255) DEFAULT NULL COMMENT 'Dayandığı eserin/kaynağın tam adı ve atfı',
  `kisa_kod` VARCHAR(30) NOT NULL COMMENT 'Sekme etiketinde kullanılacak kısa isim',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kisa_kod` (`kisa_kod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ayet_tefsirleri` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ayet_id`    INT UNSIGNED NOT NULL,
  `tefsir_id`  INT UNSIGNED NOT NULL,
  `aciklama`   TEXT NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ayet_tefsir` (`ayet_id`, `tefsir_id`),
  CONSTRAINT `fk_at_ayet` FOREIGN KEY (`ayet_id`) REFERENCES `ayetler` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_at_tefsir` FOREIGN KEY (`tefsir_id`) REFERENCES `tefsirler` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- 2) HADİS-İ ŞERİFLER MODÜLÜ
-- =====================================================================

CREATE TABLE `hadis_kaynaklari` (
  `id`    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `isim`  VARCHAR(150) NOT NULL COMMENT 'Örn: Sahih-i Buhari, Sahih-i Müslim, Sünen-i Tirmizi',
  `kisaltma` VARCHAR(30) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_isim` (`isim`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `hadis_konulari` (
  `id`    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `isim`  VARCHAR(100) NOT NULL COMMENT 'Örn: İman, İbadet, Ahlak, Muamelat',
  `slug`  VARCHAR(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `hadisler` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kaynak_id`     INT UNSIGNED NOT NULL,
  `konu_id`       INT UNSIGNED DEFAULT NULL,
  `arapca_metin`  TEXT DEFAULT NULL,
  `turkce_metin`  TEXT NOT NULL,
  `ravi`          VARCHAR(150) DEFAULT NULL COMMENT 'Hadisi rivayet eden sahabi',
  `hadis_no`      VARCHAR(50) DEFAULT NULL COMMENT 'Kaynaktaki hadis/kitap numarası',
  `derece`        ENUM('Sahih','Hasen','Zayıf','Mevzu') NOT NULL DEFAULT 'Sahih',
  `aciklama`      TEXT DEFAULT NULL COMMENT 'Şerh / kısa açıklama',
  PRIMARY KEY (`id`),
  KEY `idx_kaynak` (`kaynak_id`),
  KEY `idx_konu` (`konu_id`),
  FULLTEXT KEY `ft_turkce` (`turkce_metin`),
  CONSTRAINT `fk_hadis_kaynak` FOREIGN KEY (`kaynak_id`) REFERENCES `hadis_kaynaklari` (`id`),
  CONSTRAINT `fk_hadis_konu` FOREIGN KEY (`konu_id`) REFERENCES `hadis_konulari` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- 3) ALİM GÖRÜŞLERİ / FETVALAR & MAKALELER MODÜLÜ
-- =====================================================================

CREATE TABLE `alimler` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `isim`             VARCHAR(150) NOT NULL,
  `unvan`            VARCHAR(150) DEFAULT NULL COMMENT 'Örn: Hanefi Mezhebi İmamı, Gazali Lakabıyla Meşhur',
  `donem`            ENUM('Sahabe','Tabiin','Klasik','Çağdaş') NOT NULL DEFAULT 'Klasik',
  `dogum_yili_hicri` VARCHAR(20) DEFAULT NULL,
  `olum_yili_hicri`  VARCHAR(20) DEFAULT NULL,
  `kisa_biyografi`   TEXT DEFAULT NULL,
  `slug`             VARCHAR(150) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `alim_konulari` (
  `id`    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `isim`  VARCHAR(150) NOT NULL,
  `slug`  VARCHAR(150) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `alim_gorusleri` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `alim_id`      INT UNSIGNED NOT NULL,
  `konu_id`      INT UNSIGNED DEFAULT NULL,
  `baslik`       VARCHAR(255) NOT NULL,
  `icerik`       TEXT NOT NULL,
  `kaynak_eser`  VARCHAR(255) DEFAULT NULL COMMENT 'Alıntının alındığı eser',
  PRIMARY KEY (`id`),
  KEY `idx_alim` (`alim_id`),
  KEY `idx_konu` (`konu_id`),
  FULLTEXT KEY `ft_icerik` (`baslik`, `icerik`),
  CONSTRAINT `fk_gorus_alim` FOREIGN KEY (`alim_id`) REFERENCES `alimler` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_gorus_konu` FOREIGN KEY (`konu_id`) REFERENCES `alim_konulari` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- 4) MEHDİYET ÖZEL BÖLÜMÜ
-- =====================================================================

CREATE TABLE `mehdiyet_hadisler` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `derece`        ENUM('Sahih','Zayıf','Mevzu') NOT NULL,
  `arapca_metin`  TEXT DEFAULT NULL,
  `turkce_metin`  TEXT NOT NULL,
  `ravi`          VARCHAR(150) DEFAULT NULL,
  `kaynak`        VARCHAR(255) NOT NULL COMMENT 'Örn: Ebu Davud, Sünen, Fiten, no. 4282',
  `degerlendirme` TEXT NOT NULL COMMENT 'Hadisin senedi/derecesi hakkında alimlerin değerlendirmesi ve kaynak künyesi',
  `degerlendiren_alim` VARCHAR(255) DEFAULT NULL COMMENT 'Dereceyi belirten muhaddis (örn. Elbani, Zehebi)',
  PRIMARY KEY (`id`),
  FULLTEXT KEY `ft_turkce` (`turkce_metin`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `mehdiyet_alim_gorusleri` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `alim_id`      INT UNSIGNED DEFAULT NULL COMMENT 'alimler tablosuyla ilişkili ise',
  `alim_adi`     VARCHAR(255) NOT NULL COMMENT 'alimler tablosunda yoksa doğrudan isim',
  `baslik`       VARCHAR(255) NOT NULL,
  `icerik`       TEXT NOT NULL,
  `kaynak_eser`  VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_mehdi_gorus_alim` FOREIGN KEY (`alim_id`) REFERENCES `alimler` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `mehdiyet_hurafeler` (
  `id`      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ifade`   VARCHAR(500) NOT NULL COMMENT 'Halk arasında yaygın ama dini kaynağı olmayan söylem',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Sahih kaynağı bulunmayan, sadece halk kültüründe dolaşan Mehdi söylemleri';

-- =====================================================================
-- Not: Örnek/başlangıç verileri icerik.sql dosyasındadır.
-- =====================================================================
