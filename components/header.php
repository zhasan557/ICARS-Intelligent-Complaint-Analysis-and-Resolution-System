<?php
/**
 * Page header. Set BEFORE including:
 *   $pageTitle (string)   $layout ('guest' | 'app')   $bodyClass (optional)
 */
$pageTitle = $pageTitle ?? config('app.name');
$layout    = $layout ?? 'guest';
$bodyClass = $bodyClass ?? '';
$user      = auth_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="base-url" content="<?= e(base_url()) ?>">
    <meta name="password-min" content="<?= e((int)config('security.password_min_length', 8)) ?>">
    <title><?= e($pageTitle) ?> · <?= e(config('app.name')) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="<?= e($bodyClass) ?> layout-<?= e($layout) ?>">

<nav class="navbar navbar-expand navbar-dark app-navbar">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="<?= e(url($user ? auth_dashboard_path() : '')) ?>">
            <?= e(config('app.name')) ?>
        </a>
        <div class="ms-auto d-flex align-items-center gap-3">
            <?php if ($user): ?>
                <span class="navbar-text small text-white-50 d-none d-sm-inline">
                    <a class="text-white-50 text-decoration-none" href="<?= e(url('profile.php')) ?>"><?= e($user['name']) ?></a> <span class="badge text-bg-light text-uppercase"><?= e($user['role']) ?></span>
                </span>
                <form method="post" action="<?= e(url('auth/logout.php')) ?>" class="m-0">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-outline-light">Logout</button>
                </form>
            <?php else: ?>
                <a class="btn btn-sm btn-outline-light" href="<?= e(url('auth/register.php')) ?>">Register</a>
                <a class="btn btn-sm btn-light" href="<?= e(url('auth/login.php')) ?>">Login</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<?php if ($layout === 'app' && $user): ?>
<div class="app-shell">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <main class="app-main">
<?php else: ?>
<main class="container py-5">
<?php endif; ?>

<?php require __DIR__ . '/flash.php'; ?>
