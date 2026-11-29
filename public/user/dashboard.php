<?php
require_once dirname(__DIR__, 2) . '/includes/app_init.php';
require_role(ROLE_USER);

$total  = complaint_count_for_user((int)auth_id());
$recent = complaint_list_for_user((int)auth_id(), ['per_page' => 5])['complaints'];

$pageTitle = 'User Dashboard';
$layout    = 'app';
require ICARS_ROOT . '/components/header.php';
?>
<h1 class="h3 mb-1">User Dashboard</h1>
<p class="text-muted">Welcome, <?= e(auth_user()['name']) ?>.</p>

<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="card h-100"><div class="card-body">
        <div class="text-muted small">Your complaints</div>
        <div class="display-6 fw-semibold"><?= e($total) ?></div>
        <a href="<?= e(url('user/complaints.php')) ?>" class="small">View all</a>
    </div></div></div>
    <div class="col-md-8"><div class="card h-100"><div class="card-body d-flex flex-column justify-content-center">
        <div class="fw-semibold mb-1">Something wrong?</div>
        <p class="small text-muted mb-3">Report it and follow its progress from submission to resolution.</p>
        <div><a href="<?= e(url('user/complaint-new.php')) ?>" class="btn btn-primary">Submit a complaint</a></div>
    </div></div></div>
</div>

<div class="card"><div class="card-body">
    <h2 class="h6 text-uppercase text-muted mb-3">Recent complaints</h2>
    <?php if (!$recent): ?>
        <p class="text-muted small mb-0">You have not submitted any complaints yet.</p>
    <?php else: ?>
        <div class="list-group list-group-flush">
        <?php foreach ($recent as $r): ?>
            <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center px-0"
               href="<?= e(url('complaints/view.php?id=' . (int)$r['id'])) ?>">
                <span><span class="text-muted small me-2"><?= e($r['complaint_no']) ?></span><?= e($r['title']) ?></span>
                <span class="badge <?= e(status_badge_class($r['status'])) ?>"><?= e($r['status']) ?></span>
            </a>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div></div>
<?php require ICARS_ROOT . '/components/footer.php'; ?>
