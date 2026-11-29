<?php
require_once dirname(__DIR__) . '/includes/app_init.php';

$pageTitle = 'Home';
$layout    = 'guest';
require ICARS_ROOT . '/components/header.php';
?>
<div class="row justify-content-center text-center">
    <div class="col-lg-8">
        <h1 class="display-5 fw-bold"><?= e(config('app.name')) ?></h1>
        <p class="lead text-muted"><?= e(config('app.full_name')) ?></p>
        <p>Submit complaints, track their resolution, and let AI-assisted analysis help staff respond faster.</p>
        <div class="mt-4">
            <?php if (auth_check()): ?>
                <a class="btn btn-primary btn-lg" href="<?= e(url(auth_dashboard_path())) ?>">Go to Dashboard</a>
            <?php else: ?>
                <a class="btn btn-primary btn-lg" href="<?= e(url('auth/login.php')) ?>">Login</a>
                <a class="btn btn-outline-primary btn-lg" href="<?= e(url('auth/register.php')) ?>">Create account</a>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php require ICARS_ROOT . '/components/footer.php'; ?>
