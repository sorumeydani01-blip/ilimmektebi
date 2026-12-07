<?php
/**
 * Ortak sayfa başlığı (head + body açılışı + üst menü).
 * Bu dosyayı include etmeden önce şu değişkenleri tanımlayabilirsiniz:
 *   $sayfa_basligi (string)  - <title> ve meta açıklaması için
 *   $sayfa_aciklama (string) - meta description
 *   $aktif_sayfa (string)    - üst menüde aktif sekmeyi vurgulamak için
 */
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';

$sayfa_basligi = $sayfa_basligi ?? SITE_ADI;
$sayfa_aciklama = $sayfa_aciklama ?? SITE_SLOGAN;
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= guvenli($sayfa_basligi) ?> | <?= guvenli(SITE_ADI) ?></title>
<meta name="description" content="<?= guvenli($sayfa_aciklama) ?>">
<link rel="icon" href="<?= url('kaynaklar/gorsel/favicon/favicon.ico') ?>" sizes="any">
<link rel="icon" type="image/svg+xml" href="<?= url('kaynaklar/gorsel/favicon/favicon.svg') ?>">
<link rel="apple-touch-icon" href="<?= url('kaynaklar/gorsel/favicon/icon-180.png') ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Scheherazade+New:wght@400;700&family=Inter:wght@400;500;600;700&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<?php
$__stil_yolu = __DIR__ . '/../kaynaklar/css/stil.css';
$__stil_surum = is_file($__stil_yolu) ? filemtime($__stil_yolu) : time();
$__kmeal_yolu = __DIR__ . '/../kaynaklar/css/kelime-meal.css';
$__kmeal_surum = is_file($__kmeal_yolu) ? filemtime($__kmeal_yolu) : time();
$__js_yolu = __DIR__ . '/../kaynaklar/js/site.js';
$__js_surum = is_file($__js_yolu) ? filemtime($__js_yolu) : time();
?>
<link rel="stylesheet" href="<?= url('kaynaklar/css/stil.css') ?>?v=<?= $__stil_surum ?>">
<link rel="stylesheet" href="<?= url('kaynaklar/css/kelime-meal.css') ?>?v=<?= $__kmeal_surum ?>">
</head>
<body<?php if (!empty($govde_arkaplan)): ?> class="govde-arkaplan-resimli" style="--govde-arkaplan-resim:url('<?= guvenli($govde_arkaplan) ?>')"<?php endif; ?>>
<?php require __DIR__ . '/ust_menu.php'; ?>
<main>
