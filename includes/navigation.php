<?php
declare(strict_types=1);

/**
 * Sidebar menu per role. Later milestones append items here (no layout changes needed).
 * Each item: ['label' => string, 'path' => relative to public/]
 */
function nav_items(string $role): array
{
    $profile = ['label' => 'My Profile', 'path' => 'profile.php'];
    $items = [
        ROLE_USER  => [
            ['label' => 'Dashboard', 'path' => 'user/dashboard.php'],
            ['label' => 'Submit Complaint', 'path' => 'user/complaint-new.php'],
            ['label' => 'My Complaints', 'path' => 'user/complaints.php'],
            $profile,
        ],
        ROLE_STAFF => [
            ['label' => 'Dashboard', 'path' => 'staff/dashboard.php'],
            // Next: Assigned Complaints
            $profile,
        ],
        ROLE_ADMIN => [
            ['label' => 'Dashboard', 'path' => 'admin/dashboard.php'],
            ['label' => 'Analytics', 'path' => 'admin/dashboard.php#admin-analytics'],
            ['label' => 'Complaints', 'path' => 'admin/complaints.php'],
            ['label' => 'User Management', 'path' => 'admin/users.php'],
            ['label' => 'AI Status', 'path' => 'admin/ai-status.php'],
            $profile,
        ],
    ];
    return $items[$role] ?? [];
}

function nav_is_active(string $path): bool
{
    $script = (string)($_SERVER['SCRIPT_NAME'] ?? '');
    $aliases = ['admin/complaints.php' => ['admin/complaint.php'], 'user/complaints.php' => ['complaints/view.php']];   // detail pages keep their list highlighted
    foreach (array_merge([$path], $aliases[$path] ?? []) as $p) {
        if (str_ends_with($script, '/' . ltrim($p, '/'))) { return true; }
    }
    return false;
}
