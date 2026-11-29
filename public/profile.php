<?php
require_once dirname(__DIR__) . '/includes/app_init.php';
require_login();

$uid = auth_id();
$profileErrors = $passwordErrors = [];

if (is_post()) {
    csrf_require();
    $action = post_string('action');

    if ($action === 'update_profile') {
        $in = user_clean_input($_POST);
        $profileErrors = validate($in, ['full_name' => 'required|min:2|max:120|name', 'phone' => 'phone|max:20']);
        if (!$profileErrors) {
            user_update_profile($uid, $in['full_name'], $in['phone']);
            flash_set('success', 'Profile updated.');
            redirect('profile.php');
        }
    } elseif ($action === 'change_password') {
        $in = user_clean_input($_POST);
        $current = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
        $passwordErrors = validate(
            ['current_password' => $current, 'password' => $in['password'], 'password_confirm' => $in['password_confirm']],
            ['current_password' => 'required', 'password' => 'required|password|max_bytes:72', 'password_confirm' => 'required|same:password']
        );
        if (!$passwordErrors) {
            $hash = (string)db_value('SELECT password_hash FROM users WHERE id = ?', [$uid]);
            if (!password_verify($current, $hash)) {
                $passwordErrors['current_password'] = 'Current password is incorrect.';
            } elseif (hash_equals($current, $in['password'])) {
                $passwordErrors['password'] = 'New password must differ from the current one.';
            }
        }
        if (!$passwordErrors) {
            user_change_password($uid, $in['password']);
            $revoked = auth_revoke_sessions($uid, true);   // sign out every other device
            auth_rotate_session();
            flash_set('success', 'Password changed.' . ($revoked ? " $revoked other session(s) were signed out." : ''));
            redirect('profile.php');
        }
    } elseif ($action === 'revoke_sessions') {
        $n = auth_revoke_sessions($uid, true);
        flash_set('success', $n ? "Signed out of $n other session(s)." : 'No other active sessions.');
        redirect('profile.php');
    } else {
        abort(400, 'Unknown action.');
    }
}

$u      = user_find($uid);
$others = auth_other_session_count($uid);
$formName  = is_post() && post_string('action') === 'update_profile' ? post_string('full_name') : $u['full_name'];
$formPhone = is_post() && post_string('action') === 'update_profile' ? post_string('phone') : (string)$u['phone'];
$min = (int)config('security.password_min_length', 8);

$pageTitle = 'My Profile';
$layout    = 'app';
require ICARS_ROOT . '/components/header.php';
?>
<h1 class="h3 mb-4">My Profile</h1>
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card"><div class="card-body">
            <h2 class="h5 mb-3">Account details</h2>
            <dl class="row small mb-3">
                <dt class="col-sm-4">Email</dt><dd class="col-sm-8"><?= e($u['email']) ?></dd>
                <dt class="col-sm-4">Role</dt><dd class="col-sm-8 text-capitalize"><?= e($u['role']) ?></dd>
                <?php if ($u['role'] === ROLE_STAFF): ?>
                    <dt class="col-sm-4">Department</dt><dd class="col-sm-8"><?= e($u['department_name']) ?></dd>
                    <dt class="col-sm-4">Job title</dt><dd class="col-sm-8"><?= e($u['job_title'] ?: '—') ?></dd>
                <?php endif; ?>
                <dt class="col-sm-4">Member since</dt><dd class="col-sm-8"><?= e(format_datetime($u['created_at'])) ?></dd>
                <dt class="col-sm-4">Last login</dt><dd class="col-sm-8"><?= e(format_datetime($u['last_login_at'])) ?></dd>
            </dl>
            <form method="post" action="<?= e(url('profile.php')) ?>" class="needs-validation" novalidate>
                <?= csrf_field() ?><input type="hidden" name="action" value="update_profile">
                <?= form_field('full_name', 'Full name', 'text', $formName, $profileErrors['full_name'] ?? null, 'required|min:2|max:120|name', ['maxlength' => 120]) ?>
                <?= form_field('phone', 'Phone', 'tel', $formPhone, $profileErrors['phone'] ?? null, 'phone|max:20', ['maxlength' => 20]) ?>
                <button type="submit" class="btn btn-primary">Save changes</button>
            </form>
        </div></div>
    </div>
    <div class="col-lg-6">
        <div class="card mb-4"><div class="card-body">
            <h2 class="h5 mb-3">Change password</h2>
            <form method="post" action="<?= e(url('profile.php')) ?>" class="needs-validation" novalidate>
                <?= csrf_field() ?><input type="hidden" name="action" value="change_password">
                <?= form_field('current_password', 'Current password', 'password', '', $passwordErrors['current_password'] ?? null, 'required', ['autocomplete' => 'current-password']) ?>
                <?= form_field('password', 'New password', 'password', '', $passwordErrors['password'] ?? null, 'required|password|max_bytes:72', ['autocomplete' => 'new-password'], "At least $min characters, with a letter and a number.") ?>
                <?= form_field('password_confirm', 'Confirm new password', 'password', '', $passwordErrors['password_confirm'] ?? null, 'required|same:password', ['autocomplete' => 'new-password']) ?>
                <button type="submit" class="btn btn-primary">Update password</button>
            </form>
        </div></div>
        <div class="card"><div class="card-body">
            <h2 class="h5 mb-2">Active sessions</h2>
            <p class="small text-muted">Other devices currently signed in: <strong><?= e($others) ?></strong></p>
            <form method="post" action="<?= e(url('profile.php')) ?>" data-confirm="Sign out of all other devices?">
                <?= csrf_field() ?><input type="hidden" name="action" value="revoke_sessions">
                <button type="submit" class="btn btn-outline-danger btn-sm"<?= $others ? '' : ' disabled' ?>>Sign out other devices</button>
            </form>
        </div></div>
    </div>
</div>
<?php require ICARS_ROOT . '/components/footer.php'; ?>
