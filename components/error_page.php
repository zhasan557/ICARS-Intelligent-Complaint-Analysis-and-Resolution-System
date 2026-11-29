<?php
/** Standalone error page. Expects $code, $title, $message. Must work even if the session/DB is unavailable. */
$home = url('');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($code . ' ' . $title) ?> · <?= e(config('app.name')) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="error-page">
    <div class="container text-center py-5">
        <div class="display-1 fw-bold text-primary"><?= e($code) ?></div>
        <h1 class="h3 mb-3"><?= e($title) ?></h1>
        <p class="text-muted mb-4"><?= e($message) ?></p>
        <a href="<?= e($home) ?>" class="btn btn-primary">Back to home</a>
    </div>
</body>
</html>
