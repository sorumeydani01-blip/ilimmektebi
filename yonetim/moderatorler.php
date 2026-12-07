<?php
declare(strict_types=1);
require_once __DIR__ . '/../ayarlar/oturum_baslat.php';
require_once __DIR__ . '/../ayarlar/veritabani_baglanti.php';
require_once __DIR__ . '/../ayarlar/site_ayarlari.php';
require_once __DIR__ . '/../dahil/yetki_kontrol.php';
require_once __DIR__ . '/../dahil/sosyal_yardimci.php';

$pdo = veritabani_baglan();
$kullanici_id = $_SESSION['kullanici_id'] ?? null;
$benim_id = (int) ($kullanici_id ?? 0);

if (!$kullanici_id || !(kullanici_admin_mi($pdo, $benim_id) || moderator_yetkisi_var_mi($pdo, $benim_id, 'moderator_atama'))) {
    header('Location: ' . url('sayfalar/giris.php'));
    exit;
}
$admin_mi = kullanici_admin_mi($pdo, $benim_id);

$hata = (string) ($_GET['hata'] ?? '');
$basari = (string) ($_GET['basari'] ?? '');
$ara = trim((string) ($_GET['ara'] ?? ''));

$moderatorler = $pdo->query(
    "SELECT m.*, k.kullanici_adi, k.avatar_url, k.puan, k.eposta FROM moderatorler m
     JOIN kullanicilar k ON k.id = m.kullanici_id ORDER BY k.kullanici_adi ASC"
)->fetchAll();

$arama_sonuclari = [];
if ($ara !== '') {
    $stmt = $pdo->prepare(
        "SELECT k.id, k.kullanici_adi, k.avatar_url, k.eposta FROM kullanicilar k
         LEFT JOIN moderatorler m ON m.kullanici_id = k.id
         LEFT JOIN adminler a ON a.kullanici_id = k.id
         WHERE k.kullanici_adi LIKE ? AND m.id IS NULL AND a.id IS NULL AND k.hesap_durumu = 'aktif'
         ORDER BY k.kullanici_adi ASC LIMIT 20"
    );
    $stmt->execute(['%' . $ara . '%']);
    $arama_sonuclari = $stmt->fetchAll();
}

$moderator_rutbeleri = moderator_rutbe_listesi($pdo);

// Etiket/açıklama kaynağı artık dahil/yetki_kontrol.php'deki yetki_etiketleri_getir()
// fonksiyonundan geliyor (yonetim/temel_yetki_paketi.php ile ortak kullanılıyor).
$etiketler = yetki_etiketleri_getir();
$temel_yetki_paketi = temel_yetki_paketi_getir($pdo);

$aktif_sayfa = '';
$sayfa_basligi = 'Moderatör Atama';
require __DIR__ . '/../dahil/sayfa_basi.php';
?>
<style>
.md-sahne{max-width:820px;margin:0 auto;padding:40px 20px 64px;}
.md-geri{display:inline-block;margin-bottom:16px;font-size:.86rem;color:var(--renk-metin-soluk);font-weight:600;text-decoration:none;}
.md-ust h1{margin:0 0 6px;font-size:1.5rem;}
.md-ust p{margin:0 0 22px;color:var(--renk-metin-soluk);font-size:.9rem;}
.md-mesaj{padding:12px 16px;border-radius:12px;font-size:.86rem;margin-bottom:18px;font-weight:600;}
.md-mesaj.hata{background:color-mix(in srgb,var(--renk-mevzu) 12%,transparent);border:1px solid color-mix(in srgb,var(--renk-mevzu) 35%,transparent);color:var(--renk-mevzu);}
.md-mesaj.basari{background:color-mix(in srgb,var(--renk-sahih) 12%,transparent);border:1px solid color-mix(in srgb,var(--renk-sahih) 35%,transparent);color:var(--renk-sahih);}
.md-kart{background:var(--renk-yuzey);border:1px solid var(--renk-kenar);border-radius:16px;box-shadow:var(--golge);padding:20px 22px;margin-bottom:18px;}
.md-kart h3{margin:0 0 14px;font-size:1rem;}
.md-arama{display:flex;gap:8px;margin-bottom:14px;}
.md-arama input{flex:1;padding:9px 13px;border-radius:9px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);font-size:.86rem;}
.md-arama button{padding:9px 16px;border:none;border-radius:9px;background:var(--renk-vurgu);color:#fff;font-weight:700;font-size:.84rem;cursor:pointer;}
.md-aday-satir{display:flex;align-items:center;gap:11px;padding:9px 0;border-bottom:1px solid var(--renk-kenar);}
.md-aday-satir:last-child{border-bottom:none;}
.md-av{width:34px;height:34px;border-radius:50%;background:var(--renk-vurgu-acik);color:var(--renk-vurgu-koyu);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.82rem;flex-shrink:0;overflow:hidden;}
.md-av img{width:100%;height:100%;object-fit:cover;}
.md-aday-ad{flex:1;font-weight:600;font-size:.88rem;}
.md-yap-dugme{padding:6px 14px;border:none;border-radius:8px;background:var(--renk-vurgu);color:#fff;font-weight:700;font-size:.78rem;cursor:pointer;white-space:nowrap;}

.md-mod-kart{border:1px solid var(--renk-kenar);border-radius:14px;padding:16px 18px;margin-bottom:14px;}
.md-mod-ust{display:flex;align-items:center;gap:11px;margin-bottom:12px;}
.md-mod-ust .ad{font-weight:700;font-size:.94rem;}
.md-mod-ust .puan{font-size:.76rem;color:var(--renk-metin-soluk);}
.md-mod-ust .eposta{font-size:.76rem;color:var(--renk-metin-soluk);}
.md-rutbe-adi{width:220px;padding:7px 10px;border-radius:8px;border:1px solid var(--renk-kenar);background:var(--renk-yuzey-alt);color:var(--renk-metin);font-size:.83rem;margin-bottom:12px;}
.md-yetki-izgara{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:7px;margin-bottom:12px;}
.md-yetki-oge{display:flex;align-items:center;gap:7px;font-size:.81rem;padding:6px 9px;border-radius:8px;background:var(--renk-yuzey-alt);cursor:help;}
.md-yetki-bilgi{margin-left:auto;color:var(--renk-metin-soluk);font-size:.78rem;flex-shrink:0;}
.md-eylemler{display:flex;gap:8px;}
.md-kaydet-dugme{padding:8px 16px;border:none;border-radius:9px;background:var(--renk-vurgu);color:#fff;font-weight:700;font-size:.8rem;cursor:pointer;}
.md-cikar-dugme{padding:8px 16px;border:1px solid color-mix(in srgb,var(--renk-mevzu) 40%,transparent);border-radius:9px;background:none;color:var(--renk-mevzu);font-weight:700;font-size:.8rem;cursor:pointer;}
.md-korumali{font-size:.78rem;color:var(--renk-metin-soluk);font-style:italic;}
.md-temel-kutu{display:flex;align-items:flex-start;gap:9px;padding:10px 12px;border-radius:9px;background:var(--renk-vurgu-acik);border:1px solid var(--renk-vurgu);margin-bottom:12px;font-size:.82rem;}
.md-temel-kutu input{margin-top:2px;flex-shrink:0;}
.md-temel-kutu strong{display:block;}
.md-temel-kutu span.ac{color:var(--renk-metin-soluk);font-weight:400;}
.md-bos{color:var(--renk-metin-soluk);font-size:.86rem;}
@media (max-width:640px){
  .md-sahne{padding:28px 14px 48px;}
  .md-rutbe-adi{width:100%;}
  .md-eylemler{flex-wrap:wrap;}
  .md-kaydet-dugme,.md-cikar-dugme{flex:1;}
}
</style>

<div class="md-sahne">
  <a class="md-geri" href="<?= url('yonetim/index.php') ?>">&larr; Yönetim Paneli</a>
  <div class="md-ust">
    <h1>🧭 Moderatör Atama</h1>
    <p>Kullanıcıları moderatör yap, yetkilerini düzenle veya moderatörlükten çıkar.</p>
  </div>

  <?php if ($hata !== ''): ?>
    <div class="md-mesaj hata">⚠️ <?= $hata === 'korumali' ? 'Bu kullanıcı üzerinde bu işlemi yapma yetkin yok.' : ($hata === 'zatenadmin' ? 'Bu kullanıcı zaten admin, ayrıca moderatör yapılamaz.' : ($hata === 'zatenmod' ? 'Bu kullanıcı zaten moderatör.' : 'Bir şeyler ters gitti.')) ?></div>
  <?php endif; ?>
  <?php if ($basari !== ''): ?><div class="md-mesaj basari">✓ İşlem tamamlandı.</div><?php endif; ?>

  <div class="md-kart">
    <h3>Yeni Moderatör Ata</h3>
    <form class="md-arama" method="get" action="<?= url('yonetim/moderatorler.php') ?>">
      <input type="text" name="ara" value="<?= guvenli($ara) ?>" placeholder="Kullanıcı adı ara...">
      <button type="submit">Ara</button>
    </form>
    <?php if ($ara !== ''): ?>
      <?php if (!$arama_sonuclari): ?>
        <div class="md-bos">"<?= guvenli($ara) ?>" ile eşleşen, henüz moderatör/admin olmayan kullanıcı bulunamadı.</div>
      <?php else: ?>
        <?php foreach ($arama_sonuclari as $aday): ?>
          <div class="md-mod-kart">
            <div class="md-mod-ust">
              <div class="md-av"><?php if (!empty($aday['avatar_url'])): ?><img src="<?= guvenli($aday['avatar_url']) ?>" alt=""><?php else: ?><?= guvenli(mb_strtoupper(mb_substr($aday['kullanici_adi'], 0, 1, 'UTF-8'), 'UTF-8')) ?><?php endif; ?></div>
              <div>
                <div class="ad"><?= guvenli($aday['kullanici_adi']) ?></div>
                <?php if ($admin_mi): ?><div class="eposta">✉️ <?= guvenli($aday['eposta'] ?? '') ?></div><?php endif; ?>
              </div>
            </div>
            <form method="post" action="<?= url('islemler/moderator_ekle_islem.php') ?>">
              <input type="hidden" name="kullanici_id" value="<?= (int) $aday['id'] ?>">
              <select class="md-rutbe-adi" name="moderator_rutbesi">
                <?php foreach ($moderator_rutbeleri as $mr): ?>
                  <option value="<?= guvenli($mr['isim']) ?>"><?= guvenli($mr['isim']) ?></option>
                <?php endforeach; ?>
              </select>
              <label class="md-temel-kutu"><input type="checkbox" name="temel_yetki" value="1" checked> <span><strong>✅ Temel Moderatör Yetkisi</strong><span class="ac">Moderatörlüğün temel paketidir — aşağıdaki yetkilerden bazılarını (<?= $temel_yetki_paketi ? guvenli(implode(', ', array_map(static fn($s) => $etiketler[$s][0] ?? $s, $temel_yetki_paketi))) : 'henüz paket boş' ?>) tek seferde açar.</span></span></label>
              <div class="md-yetki-izgara">
                <?php foreach ($etiketler as $sutun => [$ad, $simge, $aciklama]): ?>
                  <label class="md-yetki-oge" title="<?= guvenli($aciklama) ?>"><input type="checkbox" name="yetki_<?= $sutun ?>" value="1"> <?= $simge ?> <?= guvenli($ad) ?> <span class="md-yetki-bilgi">ⓘ</span></label>
                <?php endforeach; ?>
              </div>
              <div class="md-eylemler">
                <button type="submit" class="md-yap-dugme">🧭 Moderatör Yap</button>
              </div>
            </form>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    <?php endif; ?>
  </div>

  <div class="md-kart">
    <h3>Mevcut Moderatörler (<?= count($moderatorler) ?>)</h3>
    <?php if (!$moderatorler): ?>
      <div class="md-bos">Henüz hiç moderatör yok. Yukarıdan bir kullanıcı arayıp moderatör yapabilirsin.</div>
    <?php endif; ?>
    <?php foreach ($moderatorler as $m):
      $hedef_korumali = hedef_korumali_mi($pdo, (int) $m['kullanici_id'], $benim_id);
    ?>
      <div class="md-mod-kart">
        <div class="md-mod-ust">
          <div class="md-av"><?php if (!empty($m['avatar_url'])): ?><img src="<?= guvenli($m['avatar_url']) ?>" alt=""><?php else: ?><?= guvenli(mb_strtoupper(mb_substr($m['kullanici_adi'], 0, 1, 'UTF-8'), 'UTF-8')) ?><?php endif; ?></div>
          <div>
            <div class="ad"><?= guvenli($m['kullanici_adi']) ?></div>
            <div class="puan"><?= (int) $m['puan'] ?> puan</div>
            <?php if ($admin_mi): ?><div class="eposta">✉️ <?= guvenli($m['eposta'] ?? '') ?></div><?php endif; ?>
          </div>
        </div>

        <?php if ($hedef_korumali): ?>
          <p class="md-korumali">🔒 Bu moderatör, "Koruma Aşma" yetkin olmadığı için senin tarafından düzenlenemez.</p>
        <?php else: ?>
          <form method="post" action="<?= url('islemler/moderator_guncelle_islem.php') ?>" onsubmit="return !event.submitter || event.submitter.name !== 'cikar' || confirm('&quot;<?= guvenli($m['kullanici_adi']) ?>&quot; kullanıcısını moderatörlükten çıkarmak istediğine emin misin?');">
            <input type="hidden" name="kullanici_id" value="<?= (int) $m['kullanici_id'] ?>">
            <select class="md-rutbe-adi" name="moderator_rutbesi">
              <?php
                $mevcutVarMi = false;
                foreach ($moderator_rutbeleri as $mr) {
                    if ($mr['isim'] === $m['moderator_rutbesi']) {
                        $mevcutVarMi = true;
                    }
                }
                if (!$mevcutVarMi && $m['moderator_rutbesi'] !== ''):
              ?>
                <option value="<?= guvenli($m['moderator_rutbesi']) ?>" selected><?= guvenli($m['moderator_rutbesi']) ?> (listede yok)</option>
              <?php endif; ?>
              <?php foreach ($moderator_rutbeleri as $mr): ?>
                <option value="<?= guvenli($mr['isim']) ?>" <?= $mr['isim'] === $m['moderator_rutbesi'] ? 'selected' : '' ?>><?= guvenli($mr['isim']) ?></option>
              <?php endforeach; ?>
            </select>
            <label class="md-temel-kutu"><input type="checkbox" name="temel_yetki" value="1" <?= !empty($m['temel_yetki']) ? 'checked' : '' ?>> <span><strong>✅ Temel Moderatör Yetkisi</strong><span class="ac">Moderatörlüğün temel paketidir — aşağıdaki yetkilerden bazılarını (<?= $temel_yetki_paketi ? guvenli(implode(', ', array_map(static fn($s) => $etiketler[$s][0] ?? $s, $temel_yetki_paketi))) : 'henüz paket boş' ?>) tek seferde açar.</span></span></label>
            <div class="md-yetki-izgara">
              <?php foreach ($etiketler as $sutun => [$ad, $simge, $aciklama]): ?>
                <label class="md-yetki-oge" title="<?= guvenli($aciklama) ?>"><input type="checkbox" name="yetki_<?= $sutun ?>" value="1" <?= !empty($m[$sutun]) ? 'checked' : '' ?>> <?= $simge ?> <?= guvenli($ad) ?> <span class="md-yetki-bilgi">ⓘ</span></label>
              <?php endforeach; ?>
            </div>
            <div class="md-eylemler">
              <button type="submit" class="md-kaydet-dugme">Kaydet</button>
              <button type="submit" name="cikar" value="1" class="md-cikar-dugme">Moderatörlükten Çıkar</button>
            </div>
          </form>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php require __DIR__ . '/../dahil/sayfa_sonu.php'; ?>
