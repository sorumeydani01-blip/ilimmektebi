</main>
<?php require __DIR__ . '/alt_bilgi.php'; ?>
<?php require __DIR__ . '/yonetim_panel_dugmesi.php'; ?>
<?php $__js_surum = $__js_surum ?? (is_file(__DIR__ . '/../kaynaklar/js/site.js') ? filemtime(__DIR__ . '/../kaynaklar/js/site.js') : time()); ?>
<script src="<?= url('kaynaklar/js/site.js') ?>?v=<?= $__js_surum ?>"></script>
</body>
</html>
