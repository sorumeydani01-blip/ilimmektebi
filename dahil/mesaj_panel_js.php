<?php
declare(strict_types=1);
/**
 * Mesajlar / mesaj sohbet sayfalarının ortak etkileşim script'i: arama
 * filtresi, sohbet sabitleme (tarayıcı localStorage'ında, cihaza özel),
 * "⋮" seçenekler paneli ve emoji paneli. Her iki sayfa da bu dosyayı
 * include eder; mesaj_panel_css.php ile birlikte kullanılır.
 */
?>
<script>
(function(){
  var SABIT_ANAHTAR = 'isk_mesaj_sabit_v1';

  function sabitListesiOku(){
    try {
      var v = JSON.parse(localStorage.getItem(SABIT_ANAHTAR) || '[]');
      return Array.isArray(v) ? v : [];
    } catch (e) { return []; }
  }
  function sabitListesiYaz(liste){
    try { localStorage.setItem(SABIT_ANAHTAR, JSON.stringify(liste)); } catch (e) {}
  }

  function panelKonumlandir(panel, tetikleyici){
    var r = tetikleyici.getBoundingClientRect();
    var genislik = panel.offsetWidth || 200;
    var sol = Math.min(r.left, window.innerWidth - genislik - 10);
    sol = Math.max(10, sol);
    panel.style.left = sol + 'px';
    var yukseklik = panel.offsetHeight || 220;
    if (r.bottom + yukseklik + 10 > window.innerHeight) {
      panel.style.bottom = (window.innerHeight - r.top + 6) + 'px';
      panel.style.top = 'auto';
    } else {
      panel.style.top = (r.bottom + 6) + 'px';
      panel.style.bottom = 'auto';
    }
  }

  // ---- "⋮" seçenekler paneli ----
  var acikPanel = null, acikDugme = null, acikYeriTutucu = null;

  function kebapPanelSifirla(panel){
    panel.querySelectorAll('.mp-kebap-oge,.mp-kebap-form').forEach(function(el){ el.hidden = false; });
    var sikayetForm = panel.querySelector('[data-mp-sikayet-form]');
    if (sikayetForm) { sikayetForm.hidden = true; }
  }

  function kebapKapat(){
    if (!acikPanel) { return; }
    acikPanel.hidden = true;
    kebapPanelSifirla(acikPanel);
    if (acikYeriTutucu) {
      acikYeriTutucu.parentNode.insertBefore(acikPanel, acikYeriTutucu);
      acikYeriTutucu.remove();
    }
    if (acikDugme) { acikDugme.classList.remove('ac'); acikDugme.setAttribute('aria-expanded', 'false'); }
    acikPanel = null; acikDugme = null; acikYeriTutucu = null;
  }

  function kebapAc(panel, dugme){
    if (acikPanel === panel) { kebapKapat(); return; }
    kebapKapat();
    acikYeriTutucu = document.createComment('mp-kebap-yeri');
    panel.parentNode.insertBefore(acikYeriTutucu, panel);
    document.body.appendChild(panel);
    panel.hidden = false;
    panelKonumlandir(panel, dugme);
    dugme.classList.add('ac');
    dugme.setAttribute('aria-expanded', 'true');
    acikPanel = panel; acikDugme = dugme;
  }

  // ---- Emoji paneli ----
  var EMOJILER = ['😀','😁','😂','🤣','😊','😇','🙂','😉','😍','😘','🤔','😐','😴','😢','😭','😡','👍','👏','🙏','🤲','❤️','🌙','⭐','🕌'];
  var emojiPanelAcik = null, emojiYeriTutucu = null;

  function emojiKapat(){
    if (!emojiPanelAcik) { return; }
    emojiPanelAcik.hidden = true;
    if (emojiYeriTutucu) {
      emojiYeriTutucu.parentNode.insertBefore(emojiPanelAcik, emojiYeriTutucu);
      emojiYeriTutucu.remove();
    }
    emojiPanelAcik = null; emojiYeriTutucu = null;
  }

  document.querySelectorAll('[data-mp-emoji-dugme]').forEach(function(dugme){
    var panel = document.querySelector('[data-mp-emoji-panel]');
    if (!panel) { return; }
    if (!panel.dataset.dolduruldu) {
      EMOJILER.forEach(function(e){
        var b = document.createElement('button');
        b.type = 'button';
        b.textContent = e;
        b.addEventListener('click', function(){
          var hedef = document.querySelector(dugme.getAttribute('data-mp-emoji-hedef'));
          if (hedef) { hedef.value += e; hedef.focus(); }
          emojiKapat();
        });
        panel.appendChild(b);
      });
      panel.dataset.dolduruldu = '1';
    }
    dugme.addEventListener('click', function(ev){
      ev.preventDefault();
      if (emojiPanelAcik === panel) { emojiKapat(); return; }
      emojiKapat(); kebapKapat();
      emojiYeriTutucu = document.createComment('mp-emoji-yeri');
      panel.parentNode.insertBefore(emojiYeriTutucu, panel);
      document.body.appendChild(panel);
      panel.hidden = false;
      panelKonumlandir(panel, dugme);
      emojiPanelAcik = panel;
    });
  });

  // ---- Genel tıklama / klavye olayları ----
  document.addEventListener('click', function(e){
    var kebapDugme = e.target.closest('[data-mp-kebap-ac]');
    if (kebapDugme) {
      e.preventDefault();
      var panel = kebapDugme.nextElementSibling;
      if (panel && panel.classList.contains('mp-kebap-panel')) { kebapAc(panel, kebapDugme); }
      return;
    }
    var sikayetGosterBtn = e.target.closest('[data-mp-sikayet-goster]');
    if (sikayetGosterBtn) {
      e.preventDefault();
      var panelEl = sikayetGosterBtn.closest('.mp-kebap-panel');
      if (panelEl) {
        panelEl.querySelectorAll('.mp-kebap-oge,.mp-kebap-form').forEach(function(el){ el.hidden = true; });
        var form = panelEl.querySelector('[data-mp-sikayet-form]');
        if (form) {
          form.hidden = false;
          panelKonumlandir(panelEl, acikDugme || sikayetGosterBtn);
          var girdi = form.querySelector('input[name=sebep]');
          if (girdi) { setTimeout(function(){ girdi.focus(); }, 10); }
        }
      }
      return;
    }
    var sabitBtn = e.target.closest('[data-mp-sabitle]');
    if (sabitBtn) {
      e.preventDefault();
      var kapsayici = sabitBtn.closest('[data-mp-karsi-id]');
      if (kapsayici) {
        var id = parseInt(kapsayici.getAttribute('data-mp-karsi-id'), 10);
        var liste = sabitListesiOku();
        var idx = liste.indexOf(id);
        if (idx === -1) { liste.push(id); } else { liste.splice(idx, 1); }
        sabitListesiYaz(liste);
        kebapKapat();
        sabitDurumunuUygula();
      }
      return;
    }
    if (acikPanel && !acikPanel.contains(e.target)) { kebapKapat(); }
    if (emojiPanelAcik && !emojiPanelAcik.contains(e.target) && !e.target.closest('[data-mp-emoji-dugme]')) { emojiKapat(); }
  });

  document.addEventListener('keydown', function(e){
    if (e.key === 'Escape') { kebapKapat(); emojiKapat(); }
  });
  window.addEventListener('scroll', function(){
    if (acikPanel && acikDugme) { panelKonumlandir(acikPanel, acikDugme); }
  }, true);
  window.addEventListener('resize', function(){
    if (acikPanel && acikDugme) { panelKonumlandir(acikPanel, acikDugme); }
  });

  // ---- Sabitleme durumunu uygula + sırala ----
  function satirSirala(){
    document.querySelectorAll('.mp-kenar-liste').forEach(function(liste){
      var satirlar = Array.prototype.slice.call(liste.querySelectorAll('.mp-satir'));
      if (!satirlar.length) { return; }
      var sabitler = satirlar.filter(function(s){ return s.classList.contains('sabit'); });
      var digerleri = satirlar.filter(function(s){ return !s.classList.contains('sabit'); });
      sabitler.concat(digerleri).forEach(function(satir){ liste.appendChild(satir); });
    });
  }

  function sabitDurumunuUygula(){
    var sabitListesi = sabitListesiOku();
    document.querySelectorAll('.mp-satir[data-karsi-id]').forEach(function(satir){
      var id = parseInt(satir.getAttribute('data-karsi-id'), 10);
      var sabitMi = sabitListesi.indexOf(id) !== -1;
      satir.classList.toggle('sabit', sabitMi);
      var metin = satir.querySelector('[data-mp-sabitle-metin]');
      if (metin) { metin.textContent = sabitMi ? 'İğneyi Kaldır' : 'Üste İğnele'; }
    });
    satirSirala();
  }
  sabitDurumunuUygula();

  // ---- Arama ----
  document.querySelectorAll('[data-mp-arama]').forEach(function(girdi){
    girdi.addEventListener('input', function(){
      var deger = girdi.value.trim().toLocaleLowerCase('tr-TR');
      var kenar = girdi.closest('.mp-kenar');
      var liste = kenar ? kenar.querySelector('.mp-kenar-liste') : null;
      if (!liste) { return; }
      var satirlar = liste.querySelectorAll('.mp-satir');
      var gorunenVar = false;
      satirlar.forEach(function(satir){
        var eslesti = deger === '' || (satir.getAttribute('data-ad') || '').indexOf(deger) !== -1;
        satir.hidden = !eslesti;
        if (eslesti) { gorunenVar = true; }
      });
      var bosNot = liste.querySelector('.mp-arama-bos');
      if (bosNot) { bosNot.style.display = (!gorunenVar && satirlar.length) ? 'block' : 'none'; }
    });
  });
})();
</script>
