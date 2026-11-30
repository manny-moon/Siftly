<?php

declare(strict_types=1);

namespace Siftly\Repositories;

/**
 * Audit log: a short history of security-relevant events (logins, admin edits,
 * blocked access attempts) that admins can read on the admin page.
 */
final class AuditRepository extends Repository
{
    public function log(?int $userId, string $action, string $details = ''): void
    {
        $this->run(
            'INSERT INTO audit_log (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)',
            [$userId ?: null, $action, mb_substr($details, 0, 255), $_SERVER['REMOTE_ADDR'] ?? null]
        );
    }

    public function recent(int $limit = 25): array
    {
        return $this->all(
            'SELECT a.*, u.name AS user_name FROM audit_log a
             LEFT JOIN users u ON u.id = a.user_id
             ORDER BY a.created_at DESC, a.id DESC
             LIMIT ?',
            [max(1, min(200, $limit))]
        );
    }
}
