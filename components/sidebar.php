<aside class="app-sidebar">
    <div class="list-group list-group-flush">
        <?php foreach (nav_items((string)auth_role()) as $item): ?>
            <a href="<?= e(url($item['path'])) ?>"
               class="list-group-item list-group-item-action<?= nav_is_active($item['path']) ? ' active' : '' ?>">
                <?= e($item['label']) ?>
            </a>
        <?php endforeach; ?>
    </div>
</aside>
