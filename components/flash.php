<?php foreach (flash_pull() as $f):
    $type = in_array($f['type'], ['success', 'danger', 'warning', 'info'], true) ? $f['type'] : 'info'; ?>
    <div class="alert alert-<?= e($type) ?> alert-dismissible fade show" role="alert" data-auto-dismiss>
        <?= e($f['message']) ?>
        <button type="button" class="btn-close" data-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endforeach; ?>
<div id="js-alert-area"></div>
