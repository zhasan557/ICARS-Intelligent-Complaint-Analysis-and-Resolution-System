<?php if ($isStaffView): ?>
<div class="card mt-4"><div class="card-body"><h2 class="h6">Staff updates</h2>
    <form class="evidence-form mb-3" data-endpoint="api/complaints/evidence.php" enctype="multipart/form-data">
        <input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><label class="form-label small">Upload supporting evidence</label>
        <input class="form-control form-control-sm mb-2" type="file" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.pdf,.docx">
        <div class="form-alert alert alert-danger d-none py-2 small"></div><button class="btn btn-sm btn-outline-secondary">Upload evidence</button>
    </form>
    <?php if ($c['status'] === STATUS_IN_PROGRESS || in_array($c['status'], [STATUS_ASSIGNED, STATUS_REOPENED], true)): ?>
    <form class="resolution-form mb-3" data-endpoint="api/complaints/staff-update.php">
        <input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="action" value="progress">
        <label class="form-label small">Progress update (visible to complainant)</label><textarea class="form-control mb-2" name="note" rows="3" maxlength="5000" required></textarea>
        <div class="form-alert alert alert-danger d-none py-2 small"></div><button class="btn btn-sm btn-outline-primary">Add progress update</button>
    </form>
    <?php endif; ?>
    <?php if ($c['status'] === STATUS_IN_PROGRESS): ?><form class="resolution-form" data-endpoint="api/complaints/staff-update.php">
        <input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="action" value="resolve">
        <label class="form-label small">Resolution details <span class="text-danger">(required)</span></label><textarea class="form-control mb-2" name="note" rows="4" maxlength="5000" required></textarea>
        <div class="form-alert alert alert-danger d-none py-2 small"></div><button class="btn btn-sm btn-success">Mark resolved</button>
    </form><?php endif; ?>
</div></div>
<?php elseif ($isUserView): ?>
<div class="card mt-4"><div class="card-body"><h2 class="h6">Resolution response</h2>
    <?php if ($resolutionCanRespond): ?>
        <?php if ($c['resolution_confirmed_at']): ?><div class="alert alert-success py-2 small">You confirmed this resolution on <?= e(format_datetime($c['resolution_confirmed_at'])) ?>.</div>
        <?php else: ?><form class="resolution-form mb-3" data-endpoint="api/complaints/resolution-action.php">
            <input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="action" value="confirm">
            <div class="form-alert alert alert-danger d-none py-2 small"></div><button class="btn btn-sm btn-success">Confirm resolution</button>
        </form><?php endif; ?>
        <form class="resolution-form" data-endpoint="api/complaints/resolution-action.php">
            <input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="action" value="feedback">
            <label class="form-label small">Rate this resolution</label><select class="form-select form-select-sm mb-2" name="rating" required><option value="">Choose 1–5</option><?php for($n=1;$n<=5;$n++): ?><option value="<?= $n ?>"<?= (int)($feedback['rating']??0)===$n?' selected':'' ?>><?= $n ?> / 5</option><?php endfor; ?></select>
            <label class="form-label small">Feedback (optional)</label><textarea class="form-control mb-2" name="feedback" maxlength="2000" rows="2"><?= e($feedback['feedback']??'') ?></textarea>
            <div class="form-alert alert alert-danger d-none py-2 small"></div><button class="btn btn-sm btn-primary">Save feedback</button>
        </form>
    <?php elseif ($resolutionCanReopen): ?><p class="small text-muted">Is the issue still unresolved? You can reopen it for further work.</p>
        <form class="resolution-form" data-endpoint="api/complaints/resolution-action.php"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="action" value="reopen"><div class="form-alert alert alert-danger d-none py-2 small"></div><button class="btn btn-sm btn-outline-danger">Reopen complaint</button></form>
    <?php endif; ?>
    <?php if ($feedback): ?><p class="small mt-3 mb-0">Your rating: <?= (int)$feedback['rating'] ?>/5<?= $feedback['feedback'] ? ' · '.e($feedback['feedback']) : '' ?></p><?php endif; ?>
</div></div>
<?php endif; ?>
