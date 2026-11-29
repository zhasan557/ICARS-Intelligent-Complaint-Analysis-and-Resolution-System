<?php
require_once dirname(__DIR__, 2) . '/includes/app_init.php';
require_role(ROLE_ADMIN);

$pageTitle   = 'User Management';
$layout      = 'app';
$pageScripts = ['js/pages/admin-users.js'];
require ICARS_ROOT . '/components/header.php';
$min = (int)config('security.password_min_length', 8);
?>
<div id="users-app" data-self-id="<?= e(auth_id()) ?>">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">User Management</h1>
        <button type="button" class="btn btn-primary" id="btn-add-user">Add user</button>
    </div>

    <div class="card mb-3"><div class="card-body">
        <form id="filter-form" class="row g-2" autocomplete="off">
            <div class="col-md-5"><input type="search" class="form-control" id="filter-q" placeholder="Search name or email" maxlength="100"></div>
            <div class="col-md-3"><select class="form-select" id="filter-role"><option value="">All roles</option></select></div>
            <div class="col-md-3">
                <select class="form-select" id="filter-status">
                    <option value="">All statuses</option><option value="active">Active</option><option value="inactive">Inactive</option>
                </select>
            </div>
        </form>
    </div></div>

    <div class="card"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr>
                <th>User</th><th>Role</th><th>Department</th><th>Status</th><th>Last login</th><th class="text-end">Actions</th>
            </tr></thead>
            <tbody id="users-body"><tr><td colspan="6" class="text-center text-muted py-4">Loading…</td></tr></tbody>
        </table>
    </div></div>
    <div class="d-flex justify-content-between align-items-center mt-3 small">
        <span id="users-summary" class="text-muted"></span>
        <div class="btn-group">
            <button class="btn btn-outline-secondary btn-sm" id="btn-prev">Previous</button>
            <button class="btn btn-outline-secondary btn-sm" id="btn-next">Next</button>
        </div>
    </div>
</div>

<div class="modal fade" id="userModal" tabindex="-1" aria-labelledby="userModalTitle" aria-hidden="true">
    <div class="modal-dialog"><div class="modal-content">
        <form id="user-form" novalidate>
            <div class="modal-header">
                <h2 class="modal-title h5" id="userModalTitle">Add user</h2>
                <button type="button" class="btn-close" data-modal-close aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="user-form-alert" class="alert alert-danger d-none" role="alert"></div>
                <input type="hidden" name="id" value="">
                <?= form_field('full_name', 'Full name', 'text', '', null, 'required|min:2|max:120|name', ['maxlength' => 120]) ?>
                <?= form_field('email', 'Email', 'email', '', null, 'required|email|max:190', ['maxlength' => 190]) ?>
                <?= form_field('phone', 'Phone (optional)', 'tel', '', null, 'phone|max:20', ['maxlength' => 20]) ?>
                <div class="mb-3">
                    <label for="f-role" class="form-label">Role</label>
                    <select class="form-select" id="f-role" name="role" data-rules="required"></select>
                    <div class="invalid-feedback"></div>
                </div>
                <div id="staff-fields" class="d-none">
                    <div class="mb-3">
                        <label for="f-department_id" class="form-label">Department</label>
                        <select class="form-select" id="f-department_id" name="department_id" data-rules=""></select>
                        <div class="invalid-feedback"></div>
                    </div>
                    <?= form_field('job_title', 'Job title (optional)', 'text', '', null, 'max:100', ['maxlength' => 100]) ?>
                </div>
                <?= form_field('password', 'Password', 'password', '', null, 'required|password|max_bytes:72', ['autocomplete' => 'new-password'], '') ?>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="f-is_active" name="is_active" checked>
                    <label class="form-check-label" for="f-is_active">Account active</label>
                </div>
                <input type="hidden" id="password-min" value="<?= e($min) ?>">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary" id="btn-save-user">Save</button>
            </div>
        </form>
    </div></div>
</div>
<div id="modal-backdrop" class="modal-backdrop" hidden></div>
<?php require ICARS_ROOT . '/components/footer.php'; ?>
