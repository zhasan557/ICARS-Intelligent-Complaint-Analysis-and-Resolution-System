<?php
/** Optional before including: $pageScripts = ['js/pages/dashboard.js']; */
$layout      = $layout ?? 'guest';
$pageScripts = $pageScripts ?? [];
?>
<?php if ($layout === 'app' && auth_check()): ?>
    </main>
</div>
<?php else: ?>
</main>
<?php endif; ?>

<footer class="app-footer text-center text-muted small py-3">
    <?= e(config('app.name')) ?> &middot; SE331 Capstone &middot; Daffodil International University
</footer>

<script src="<?= e(asset('js/core/icars.js')) ?>"></script>
<script src="<?= e(asset('js/core/http.js')) ?>"></script>
<script src="<?= e(asset('js/core/validators.js')) ?>"></script>
<script src="<?= e(asset('js/core/ui.js')) ?>"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<?php foreach ($pageScripts as $script): ?>
<script src="<?= e(asset($script)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
