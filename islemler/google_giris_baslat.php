<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../ayarlar/google_oauth_ayarlari.php';

if (!google_oauth_aktif_mi()) {
    header('Location: ' . url('sayfalar/giris.php') . '?hata=google_kapali');
    exit;
}

$durum = bin2hex(random_bytes(16));
$_SESSION['google_oauth_durum'] = $durum;

$parametreler = http_build_query([
    'client_id'     => GOOGLE_CLIENT_ID,
    'redirect_uri'  => google_yonlendirme_adresi(),
    'response_type' => 'code',
    'scope'         => 'openid email profile',
    'state'         => $durum,
    'access_type'   => 'online',
    'prompt'        => 'select_account',
]);

header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . $parametreler);
exit;
