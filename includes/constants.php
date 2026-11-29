<?php
declare(strict_types=1);

// Application-wide constants (non-secret). Secrets/environment values live in config/config.php.
const ROLE_USER  = 'user';
const ROLE_STAFF = 'staff';
const ROLE_ADMIN = 'admin';
const ROLES      = [ROLE_USER, ROLE_STAFF, ROLE_ADMIN];

// Valid bcrypt hash used only to equalise timing when a login email does not exist.
const AUTH_DUMMY_HASH = '$2y$10$dxhgFsbArN4WSO3nrtywreLVgoJEyfo3NegvQZawnn3dsBwVyAis.';

// Complaint lifecycle status names (rows of complaint_statuses).
const STATUS_SUBMITTED    = 'Submitted';
const STATUS_UNDER_REVIEW = 'Under Review';
const STATUS_ASSIGNED     = 'Assigned';
const STATUS_IN_PROGRESS  = 'In Progress';
const STATUS_RESOLVED     = 'Resolved';
const STATUS_CLOSED       = 'Closed';
const STATUS_REOPENED     = 'Reopened';

// Event types stored in complaint_history.event_type
const HIST_SUBMITTED  = 'submitted';
const HIST_STATUS     = 'status_changed';
const HIST_ASSIGNED   = 'assigned';
const HIST_CLASSIFIED = 'classification_updated';
const HIST_PROGRESS   = 'progress_update';
const HIST_RESOLUTION = 'resolution_recorded';
const HIST_FEEDBACK   = 'resolution_feedback';

/**
 * The lifecycle: the ONLY status changes an administrator may make (single source of truth).
 * "Assigned" is reached through the Assign action (it needs a staff member), not the status form.
 */
const COMPLAINT_TRANSITIONS = [
    STATUS_SUBMITTED    => [STATUS_UNDER_REVIEW, STATUS_ASSIGNED, STATUS_CLOSED],
    STATUS_UNDER_REVIEW => [STATUS_ASSIGNED, STATUS_CLOSED],
    STATUS_ASSIGNED     => [STATUS_IN_PROGRESS, STATUS_UNDER_REVIEW, STATUS_CLOSED],
    STATUS_IN_PROGRESS  => [STATUS_RESOLVED, STATUS_UNDER_REVIEW],
    STATUS_RESOLVED     => [STATUS_CLOSED, STATUS_REOPENED],
    STATUS_CLOSED       => [STATUS_REOPENED],
    STATUS_REOPENED     => [STATUS_UNDER_REVIEW, STATUS_ASSIGNED, STATUS_IN_PROGRESS],
];
// Moving to these statuses requires an explanatory note (shown to the complainant).
const STATUS_NEEDS_NOTE = [STATUS_RESOLVED, STATUS_CLOSED, STATUS_REOPENED];
// Statuses from which a complaint may be (re)assigned; first three move to "Assigned", the last two keep their status.
const ASSIGN_MOVES_TO_ASSIGNED = [STATUS_SUBMITTED, STATUS_UNDER_REVIEW, STATUS_REOPENED];
const ASSIGN_KEEPS_STATUS      = [STATUS_ASSIGNED, STATUS_IN_PROGRESS];
