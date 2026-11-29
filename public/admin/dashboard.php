<?php
require_once dirname(__DIR__, 2) . '/includes/app_init.php';
require_role(ROLE_ADMIN);

$counts = complaint_admin_counts();

$pageTitle   = 'Admin Dashboard';
$layout      = 'app';
$pageScripts = ['js/pages/dashboard.js', 'js/pages/admin-analytics.js'];
require ICARS_ROOT . '/components/header.php';
?>
<h1 class="h3 mb-1">Admin Dashboard</h1>
<p class="text-muted">Welcome, <?= e(auth_user()['name']) ?>.</p>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3"><a class="text-decoration-none" href="<?= e(url('admin/complaints.php')) ?>"><div class="card h-100"><div class="card-body">
        <div class="text-muted small">All complaints</div><div class="display-6 fw-semibold"><?= e($counts['total']) ?></div>
    </div></div></a></div>
    <div class="col-6 col-lg-3"><a class="text-decoration-none" href="<?= e(url('admin/complaints.php?assignee=none')) ?>"><div class="card h-100"><div class="card-body">
        <div class="text-muted small">Unassigned (open)</div><div class="display-6 fw-semibold text-danger"><?= e($counts['unassigned']) ?></div>
    </div></div></a></div>
    <div class="col-6 col-lg-3"><a class="text-decoration-none" href="<?= e(url('admin/complaints.php?status=Submitted')) ?>"><div class="card h-100"><div class="card-body">
        <div class="text-muted small">Awaiting review</div><div class="display-6 fw-semibold text-primary"><?= e($counts['by_status'][STATUS_SUBMITTED] ?? 0) ?></div>
    </div></div></a></div>
    <div class="col-6 col-lg-3"><a class="text-decoration-none" href="<?= e(url('admin/complaints.php?status=In+Progress')) ?>"><div class="card h-100"><div class="card-body">
        <div class="text-muted small">In progress</div><div class="display-6 fw-semibold text-warning"><?= e($counts['by_status'][STATUS_IN_PROGRESS] ?? 0) ?></div>
    </div></div></a></div>
</div>

<div class="row g-3">
    <div class="col-lg-8"><div class="card h-100"><div class="card-body">
        <h2 class="h6 text-uppercase text-muted mb-3">Complaints by status</h2>
        <div class="d-flex flex-wrap gap-2">
            <?php foreach ($counts['by_status'] as $name => $n): ?>
                <a class="text-decoration-none" href="<?= e(url('admin/complaints.php?status=' . urlencode($name))) ?>">
                    <span class="badge <?= e(status_badge_class($name)) ?> fs-6 fw-normal"><?= e($name) ?>: <?= e($n) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div></div></div>
    <div class="col-lg-4"><div class="card h-100"><div class="card-body">
        <div class="text-muted small">Server &amp; database</div>
        <div class="fw-semibold" id="health-status">Checking…</div>
        <div class="small text-muted" id="health-detail"></div>
    </div></div></div>
</div>

<section id="admin-analytics" class="mt-5" aria-labelledby="analytics-heading">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div><h2 id="analytics-heading" class="h4 mb-1">Complaint analytics</h2>
            <p class="small text-muted mb-0">Volume and resolution metrics use complaints submitted in the selected period. Department workload shows the current open backlog.</p></div>
        <div><label class="form-label small mb-1" for="analytics-period">Reporting period</label>
            <select class="form-select form-select-sm" id="analytics-period"><option value="30">Last 30 days</option><option value="90" selected>Last 90 days</option><option value="365">Last 12 months</option><option value="all">All time</option></select></div>
    </div>
    <div id="analytics-error" class="alert alert-danger d-none" role="alert"></div>
    <div id="analytics-loading" class="small text-muted mb-3" aria-live="polite">Loading analytics…</div>
    <div class="row g-3 mb-3" id="analytics-metrics">
        <?php foreach ([['volume','Complaint volume'],['resolution_rate','Resolution rate'],['average_resolution_hours','Average resolution time'],['resolved','Resolved complaints']] as [$key,$label]): ?>
        <div class="col-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="small text-muted"><?= e($label) ?></div><div class="h3 mb-0" data-metric="<?= e($key) ?>">—</div></div></div></div>
        <?php endforeach; ?>
    </div>
    <div class="row g-3">
        <?php foreach ([['volume-trend','Complaint volume trend'],['recurring-trends','Recurring complaint trends'],['category-distribution','Category distribution'],['priority-distribution','Priority distribution'],['department-workload','Current department workload']] as [$id,$title]): ?>
        <div class="col-lg-6"><div class="card h-100"><div class="card-body"><h3 class="h6 text-uppercase text-muted mb-3"><?= e($title) ?></h3><div id="<?= e($id) ?>" class="analytics-chart" role="img" aria-label="<?= e($title) ?>"></div></div></div></div>
        <?php endforeach; ?>
    </div>
</section>
<?php require ICARS_ROOT . '/components/footer.php'; ?>
