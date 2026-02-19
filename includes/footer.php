</main>
<footer>
    <div class="wrap footer-inner">
        <p>&copy; <?= date('Y') ?> Bidhan eStore. Built with PHP, JS, CSS and MySQL (XAMPP).</p>
    </div>
</footer>
<?php $appJsVersion = (string) @filemtime(__DIR__ . '/../assets/js/app.js'); ?>
<script src="<?= e(base_url('assets/js/app.js?v=' . urlencode($appJsVersion))) ?>"></script>
</body>
</html>

