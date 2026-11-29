<?php
declare(strict_types=1);

/**
 * Write an audit-trail entry (rule 19). Later milestones call this for every
 * important complaint change, e.g. audit_log('status_change', 'complaint', 12, ['status'=>'Assigned'], ['status'=>'In Progress']).
 */
function audit_log(string $action, string $entityType, ?int $entityId = null, ?array $old = null, ?array $new = null, ?int $userId = null): void
{
    db_exec(
        'INSERT INTO audit_logs (user_id, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [
            $userId ?? auth_id(),
            $action,
            $entityType,
            $entityId,
            $old === null ? null : json_encode($old, JSON_UNESCAPED_UNICODE),
            $new === null ? null : json_encode($new, JSON_UNESCAPED_UNICODE),
            client_ip(),
            substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
        ]
    );
}
