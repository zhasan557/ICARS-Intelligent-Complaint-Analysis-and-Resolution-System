<?php
declare(strict_types=1);
/**
 * User service: the single place that reads/writes users, staff profiles and roles.
 * Registration, admin management and profile pages all reuse these functions.
 */

const USER_SELECT = 'SELECT u.id, u.full_name, u.email, u.phone, u.is_active, u.last_login_at, u.created_at,
                            u.password_changed_at, r.name AS role,
                            sp.department_id, d.name AS department_name, sp.job_title
                       FROM users u
                       JOIN roles r ON r.id = u.role_id
                  LEFT JOIN staff_profiles sp ON sp.user_id = u.id
                  LEFT JOIN departments d ON d.id = sp.department_id';

/* ---------- Lookups ---------- */
function roles_all(): array
{
    static $roles = null;
    return $roles ??= db_all('SELECT id, name, description FROM roles ORDER BY id');
}

function role_id(string $name): ?int
{
    foreach (roles_all() as $r) {
        if ($r['name'] === $name) {
            return (int)$r['id'];
        }
    }
    return null;
}

function departments_all(bool $activeOnly = true): array
{
    return db_all('SELECT id, name FROM departments' . ($activeOnly ? ' WHERE is_active = 1' : '') . ' ORDER BY name');
}

function user_find(int $id): ?array
{
    return db_one(USER_SELECT . ' WHERE u.id = ? LIMIT 1', [$id]);
}

function user_email_exists(string $email, ?int $exceptId = null): bool
{
    return (bool)db_value('SELECT 1 FROM users WHERE email = ? AND id <> ? LIMIT 1', [$email, $exceptId ?? 0]);
}

/* ---------- Input normalisation & validation ---------- */

/** Normalise raw input ($_POST or decoded JSON) to known keys/types. Unknown keys are dropped (no mass assignment). */
function user_clean_input(array $src): array
{
    $str = static fn(string $k): string => isset($src[$k]) && is_string($src[$k]) ? trim($src[$k]) : '';
    $raw = static fn(string $k): string => isset($src[$k]) && is_string($src[$k]) ? $src[$k] : '';   // passwords: never trimmed
    return [
        'id'               => isset($src['id']) ? (int)$src['id'] : 0,
        'full_name'        => preg_replace('/\s+/', ' ', $str('full_name')),
        'email'            => strtolower($str('email')),
        'phone'            => $str('phone'),
        'password'         => $raw('password'),
        'password_confirm' => $raw('password_confirm'),
        'role'             => $str('role'),
        'department_id'    => (int)($src['department_id'] ?? 0) ?: null,
        'job_title'        => $str('job_title'),
        'is_active'        => filter_var($src['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN),
    ];
}

/**
 * Contexts: register | admin_create | admin_update | profile
 * Returns [field => message].
 */
function user_validate(array $in, string $context, ?int $userId = null): array
{
    $isAdmin = in_array($context, ['admin_create', 'admin_update'], true);
    $rules   = ['full_name' => 'required|min:2|max:120|name', 'phone' => 'phone|max:20'];

    if (in_array($context, ['register', 'admin_create'], true)) {
        $rules['email'] = 'required|email|max:190';
    }
    if ($context === 'register') {
        $rules['password']         = 'required|password|max_bytes:72';   // bcrypt ignores bytes beyond 72
        $rules['password_confirm'] = 'required|same:password';
    } elseif ($context === 'admin_create') {
        $rules['password'] = 'required|password|max_bytes:72';
    } elseif ($context === 'admin_update') {
        $rules['password'] = 'password|max_bytes:72';                    // optional: blank keeps current
    }
    if ($isAdmin || $context === 'register') {
        $rules['role']      = 'required|in:' . implode(',', array_column(roles_all(), 'name'));
    }
    if ($isAdmin) {
        $rules['job_title'] = 'max:100';
    }

    $errors = validate($in, $rules);

    if (isset($rules['email']) && !isset($errors['email']) && user_email_exists($in['email'], $userId)) {
        $errors['email'] = 'An account with this email already exists.';
    }
    if (in_array($context, ['register', 'admin_create', 'admin_update'], true) && ($in['role'] ?? '') === ROLE_STAFF && !isset($errors['role'])) {
        $ok = $in['department_id'] && db_value('SELECT 1 FROM departments WHERE id = ? AND is_active = 1', [$in['department_id']]);
        if (!$ok) {
            $errors['department_id'] = 'Select a department for staff members.';
        }
    }
    return $errors;
}

/* ---------- Writes ---------- */

function staff_profile_save(int $userId, ?int $departmentId, string $jobTitle): void
{
    db_exec(
        'INSERT INTO staff_profiles (user_id, department_id, job_title) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE department_id = VALUES(department_id), job_title = VALUES(job_title)',
        [$userId, $departmentId, $jobTitle !== '' ? $jobTitle : null]
    );
}

/** Create a user (input must already be validated). Returns the new id. */
function user_create(array $d, ?int $actorId = null): int
{
    try {
        return (int)db_transaction(function () use ($d, $actorId): int {
            db_exec(
                'INSERT INTO users (role_id, full_name, email, password_hash, phone, is_active, password_changed_at)
                 VALUES (?, ?, ?, ?, ?, ?, NOW())',
                [role_id($d['role']), $d['full_name'], $d['email'], password_hash($d['password'], PASSWORD_DEFAULT),
                 $d['phone'] !== '' ? $d['phone'] : null, $d['is_active'] ? 1 : 0]
            );
            $id = db_last_id();
            if ($d['role'] === ROLE_STAFF) {
                staff_profile_save($id, $d['department_id'], $d['job_title']);
            }
            audit_log('user_create', 'user', $id, null,
                ['email' => $d['email'], 'role' => $d['role'], 'is_active' => $d['is_active'], 'department_id' => $d['department_id']],
                $actorId ?? $id);
            return $id;
        });
    } catch (PDOException $ex) {
        if (($ex->errorInfo[1] ?? 0) === 1062) {           // duplicate email (race-safe backstop)
            throw new ValidationException(['email' => 'An account with this email already exists.']);
        }
        throw $ex;
    }
}

/** Admin update of an existing user, with safety guards. Input must already be validated. */
function user_update(int $id, array $d, int $actorId): void
{
    db_transaction(function () use ($id, $d, $actorId): void {
        $old = db_one('SELECT u.id, u.full_name, u.phone, u.is_active, r.name AS role,
                              (SELECT department_id FROM staff_profiles WHERE user_id = u.id) AS department_id
                         FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ? FOR UPDATE', [$id]);
        if (!$old) {
            throw new ValidationException(['form' => 'User not found.'], 'User not found.');
        }
        $active  = (bool)$d['is_active'];

        if ($id === $actorId && ($d['role'] !== $old['role'] || !$active)) {
            throw new ValidationException(['form' => 'You cannot change your own role or deactivate your own account.']);
        }
        if ($old['role'] === ROLE_ADMIN && ($d['role'] !== ROLE_ADMIN || !$active)) {
            $others = (int)db_value("SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id
                                      WHERE r.name = 'admin' AND u.is_active = 1 AND u.id <> ?", [$id]);
            if ($others < 1) {
                throw new ValidationException(['form' => 'At least one active administrator must remain.']);
            }
        }

        db_exec('UPDATE users SET role_id = ?, full_name = ?, phone = ?, is_active = ? WHERE id = ?',
            [role_id($d['role']), $d['full_name'], $d['phone'] !== '' ? $d['phone'] : null, $active ? 1 : 0, $id]);

        $passwordReset = $d['password'] !== '';
        if ($passwordReset) {
            db_exec('UPDATE users SET password_hash = ?, password_changed_at = NOW() WHERE id = ?',
                [password_hash($d['password'], PASSWORD_DEFAULT), $id]);
        }

        if ($d['role'] === ROLE_STAFF) {
            staff_profile_save($id, $d['department_id'], $d['job_title']);
        } else {
            db_exec('DELETE FROM staff_profiles WHERE user_id = ?', [$id]);
        }

        if (!$active || $passwordReset) {
            auth_revoke_sessions($id);                     // takes effect immediately
        }

        audit_log('user_update', 'user', $id,
            ['role' => $old['role'], 'is_active' => (bool)$old['is_active'], 'full_name' => $old['full_name'], 'department_id' => $old['department_id']],
            ['role' => $d['role'], 'is_active' => $active, 'full_name' => $d['full_name'], 'department_id' => $d['department_id'], 'password_reset' => $passwordReset],
            $actorId);
    });
}

/** Self-service profile edit (name, phone only). */
function user_update_profile(int $id, string $fullName, string $phone): void
{
    $old = db_one('SELECT full_name, phone FROM users WHERE id = ?', [$id]);
    db_exec('UPDATE users SET full_name = ?, phone = ? WHERE id = ?', [$fullName, $phone !== '' ? $phone : null, $id]);
    audit_log('profile_update', 'user', $id, $old, ['full_name' => $fullName, 'phone' => $phone], $id);
}

/** Self-service password change. Caller has verified the current password. */
function user_change_password(int $id, string $newPassword): void
{
    db_exec('UPDATE users SET password_hash = ?, password_changed_at = NOW() WHERE id = ?',
        [password_hash($newPassword, PASSWORD_DEFAULT), $id]);
    audit_log('password_change', 'user', $id, null, null, $id);
}

/** Paginated, filterable list for the admin table. */
function user_list(array $f): array
{
    $where  = ['1 = 1'];
    $params = [];

    if (($f['q'] ?? '') !== '') {
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $f['q']) . '%';
        $where[] = '(u.full_name LIKE ? OR u.email LIKE ?)';
        array_push($params, $like, $like);
    }
    if (in_array($f['role'] ?? '', array_column(roles_all(), 'name'), true)) {
        $where[]  = 'r.name = ?';
        $params[] = $f['role'];
    }
    if (in_array($f['status'] ?? '', ['active', 'inactive'], true)) {
        $where[]  = 'u.is_active = ?';
        $params[] = $f['status'] === 'active' ? 1 : 0;
    }
    $cond = implode(' AND ', $where);

    $per   = max(1, min(50, (int)($f['per_page'] ?? 10)));
    $page  = max(1, (int)($f['page'] ?? 1));
    $total = (int)db_value("SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE $cond", $params);
    $off   = ($page - 1) * $per;

    // LIMIT/OFFSET are integer-cast above, so inlining them is injection-safe.
    $rows = db_all(USER_SELECT . " WHERE $cond ORDER BY u.id DESC LIMIT $per OFFSET $off", $params);

    return ['users' => $rows, 'total' => $total, 'page' => $page, 'per_page' => $per];
}
