<?php
require_once dirname(__DIR__, 2) . '/includes/app_init.php';
require_role(ROLE_ADMIN);

$status   = ai_service()->status();                 // non-secret: config summary + circuit breaker state
$config   = $status['config'];
$circuit  = $status['circuit'];

$stats = ['n' => 0, 'ok' => 0, 'avg_ms' => 0, 'retried' => 0];
$errors = $recent = [];
try {
    $stats  = db_one("SELECT COUNT(*) AS n, COALESCE(SUM(status = 'success'), 0) AS ok, COALESCE(ROUND(AVG(latency_ms)), 0) AS avg_ms,
                             COALESCE(SUM(attempts > 1), 0) AS retried
                        FROM ai_request_logs WHERE created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)") ?? $stats;
    $errors = db_all("SELECT error_code, COUNT(*) AS n FROM ai_request_logs WHERE status = 'error' AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)
                       GROUP BY error_code ORDER BY n DESC LIMIT 6");
    $recent = db_all('SELECT id, created_at, task, status, error_code, http_status, attempts, latency_ms, input_tokens, output_tokens
                        FROM ai_request_logs ORDER BY id DESC LIMIT 15');
} catch (Throwable $ex) {
    flash_set('warning', 'The AI log table is missing. Import database/migrations/005_milestone5_ai_logging.sql.');
}

$pageTitle   = 'AI Status';
$layout      = 'app';
$pageScripts = ['js/pages/admin-ai-status.js'];
require ICARS_ROOT . '/components/header.php';
?>
<h1 class="h3 mb-1">AI Status</h1>
<p class="text-muted">Connection check for the AI service. The API key is used only by the server and is never shown or sent to the browser.</p>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card mb-4"><div class="card-body">
            <h2 class="h6 text-uppercase text-muted mb-3">Configuration</h2>
            <dl class="row small mb-2">
                <dt class="col-5">Provider</dt><dd class="col-7"><?= e($config['provider']) ?></dd>
                <dt class="col-5">Model</dt><dd class="col-7"><?= $config['model'] !== '' ? e($config['model']) : '<span class="text-danger">not set</span>' ?></dd>
                <dt class="col-5">Endpoint</dt><dd class="col-7 text-break"><?= e($config['endpoint']) ?></dd>
                <dt class="col-5">API key</dt><dd class="col-7"><?= $config['api_key_configured'] ? '<span class="badge text-bg-success">configured</span>' : '<span class="badge text-bg-danger">not configured</span>' ?></dd>
                <dt class="col-5">Timeout</dt><dd class="col-7"><?= e($config['timeout']) ?> s per request, <?= e($config['total_timeout']) ?> s total, <?= e($config['max_attempts']) ?> attempts</dd>
                <dt class="col-5">Circuit breaker</dt>
                <dd class="col-7"><span class="badge <?= $circuit['state'] === 'open' ? 'text-bg-danger' : 'text-bg-success' ?>"><?= e($circuit['state']) ?></span>
                    <?php if ($circuit['consecutive_failures']): ?><span class="text-muted">(<?= e($circuit['consecutive_failures']) ?> consecutive failures, last: <?= e($circuit['last_error']) ?>)</span><?php endif; ?></dd>
            </dl>
            <?php if ($config['problems']): ?>
                <div class="alert alert-warning small mb-0"><strong>Setup needed:</strong>
                    <ul class="mb-1 ps-3"><?php foreach ($config['problems'] as $p): ?><li><?= e($p) ?></li><?php endforeach; ?></ul>
                    Edit <code>config/config.php</code> (section <code>'ai'</code>).
                </div>
            <?php else: ?>
                <div class="alert alert-success small mb-0">Configuration looks complete. Run the connection test to verify the key.</div>
            <?php endif; ?>
        </div></div>

        <div class="card"><div class="card-body">
            <h2 class="h6 text-uppercase text-muted mb-3">Last 24 hours</h2>
            <?php if ((int)$stats['n'] === 0): ?>
                <p class="small text-muted mb-0">No AI requests yet.</p>
            <?php else: ?>
                <div class="row text-center">
                    <div class="col"><div class="h4 mb-0"><?= e($stats['n']) ?></div><div class="small text-muted">requests</div></div>
                    <div class="col"><div class="h4 mb-0"><?= e(round(100 * $stats['ok'] / $stats['n'])) ?>%</div><div class="small text-muted">succeeded</div></div>
                    <div class="col"><div class="h4 mb-0"><?= e($stats['avg_ms']) ?> ms</div><div class="small text-muted">avg latency</div></div>
                    <div class="col"><div class="h4 mb-0"><?= e($stats['retried']) ?></div><div class="small text-muted">needed retries</div></div>
                </div>
                <?php if ($errors): ?><div class="small mt-3">Errors:
                    <?php foreach ($errors as $er): ?><span class="badge text-bg-light"><?= e($er['error_code']) ?> × <?= e($er['n']) ?></span> <?php endforeach; ?></div><?php endif; ?>
            <?php endif; ?>
        </div></div>
    </div>

    <div class="col-lg-6">
        <div class="card mb-4"><div class="card-body" id="ai-test-panel">
            <h2 class="h6 text-uppercase text-muted mb-3">Test the AI connection</h2>
            <div class="d-flex flex-wrap gap-2 mb-3">
                <button type="button" class="btn btn-primary btn-sm" id="btn-ping">Test connection</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="btn-refresh">Refresh log</button>
            </div>
            <h3 class="h6 mt-2">Try a complaint analysis</h3>
            <form id="analyze-form" novalidate>
                <?= form_field('title', 'Title', 'text', 'Wi-Fi not working in Lab 3', null, 'required|min:3|max:200', ['maxlength' => 200]) ?>
                <div class="mb-3">
                    <label for="f-description" class="form-label">Description</label>
                    <textarea class="form-control" id="f-description" name="description" rows="4" maxlength="4000" data-rules="required|min:10|max:4000">The Wi-Fi in Computer Lab 3 has been down since Monday morning. About 40 students cannot connect to the internet, so we cannot complete our online lab tasks.</textarea>
                    <div class="invalid-feedback"></div>
                </div>
                <?= form_field('location', 'Location', 'text', 'Building B, Floor 3', null, 'max:150', ['maxlength' => 150]) ?>
                <button type="submit" class="btn btn-outline-primary btn-sm" id="btn-analyze">Run analysis</button>
                <span class="small text-muted ms-2">Nothing is saved except a line in the request log.</span>
            </form>
            <div id="ai-test-status" class="alert d-none mt-3 mb-2 small" role="status"></div>
            <pre id="ai-test-result" class="small bg-light border rounded p-2 d-none mb-0"></pre>
        </div></div>
    </div>
</div>

<div class="card mt-4"><div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
        <caption class="px-3 pt-3 caption-top">Recent AI requests (metadata only)</caption>
        <thead class="table-light"><tr><th>#</th><th>Time</th><th>Task</th><th>Result</th><th>Attempts</th><th>Latency</th><th>Tokens in/out</th></tr></thead>
        <tbody>
        <?php if (!$recent): ?><tr><td colspan="7" class="text-center text-muted py-3">No requests logged yet.</td></tr><?php endif; ?>
        <?php foreach ($recent as $r): ?>
            <tr>
                <td class="small"><?= e($r['id']) ?></td><td class="small text-nowrap"><?= e(format_datetime($r['created_at'])) ?></td><td class="small"><?= e($r['task']) ?></td>
                <td><?php if ($r['status'] === 'success'): ?><span class="badge text-bg-success">success</span>
                    <?php else: ?><span class="badge text-bg-danger"><?= e($r['error_code']) ?></span><?= $r['http_status'] ? ' <span class="small text-muted">HTTP ' . e($r['http_status']) . '</span>' : '' ?><?php endif; ?></td>
                <td class="small"><?= e($r['attempts']) ?></td><td class="small"><?= e($r['latency_ms']) ?> ms</td>
                <td class="small"><?= $r['input_tokens'] !== null ? e($r['input_tokens'] . ' / ' . $r['output_tokens']) : '—' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div></div>
<?php require ICARS_ROOT . '/components/footer.php'; ?>
