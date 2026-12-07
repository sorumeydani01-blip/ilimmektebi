<?php
require_once __DIR__ . '/../../ayarlar/site_ayarlari.php';

// Bu bölüm (Alim Görüşleri) kullanıcı talebi üzerine siteden kaldırıldı.
// Sayfa dosyası, olası eski/önbelleğe alınmış bağlantılar kırılmasın diye
// burada kalıyor ama artık içerik üretmiyor, sadece ana sayfaya yönlendiriyor.
http_response_code(410);
header('Location: ' . url('index.php'));
exit;
