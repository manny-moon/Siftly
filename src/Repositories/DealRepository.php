<?php

declare(strict_types=1);

namespace Siftly\Repositories;

/**
 * Deals: offers and promo codes, found in mail by DealDetector or added by hand.
 */
final class DealRepository extends Repository
{
    public const STATUSES = ['new', 'saved', 'used', 'dismissed'];

    /**
     * Deals grouped for the Deals page. $show: active | saved | expired | all
     */
    public function listForUser(int $userId, string $show = 'active', string $q = ''): array
    {
        $where = ['d.user_id = ?'];
        $params = [$userId];
        $where[] = match ($show) {
            'saved' => "d.status = 'saved'",
            'expired' => "(d.expires_at IS NOT NULL AND d.expires_at < NOW() OR d.status IN ('used', 'dismissed'))",
            'all' => '1 = 1',
            default => "(d.expires_at IS NULL OR d.expires_at >= NOW()) AND d.status IN ('new', 'saved')",
        };
        if ($q !== '') {
            $where[] = '(d.store LIKE ? OR d.title LIKE ? OR d.promo_code LIKE ?)';
            $like = '%' . addcslashes($q, '%_\\') . '%';
            array_push($params, $like, $like, $like);
        }
        return $this->all(
            'SELECT d.*, e.subject AS email_subject
             FROM deals d LEFT JOIN emails e ON e.id = d.email_id AND e.user_id = d.user_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY (d.expires_at IS NULL), d.expires_at, d.id DESC',
            $params
        );
    }

    /** Live deals ending within $hours, soonest first (dashboard and recommendations). */
    public function expiringSoon(int $userId, int $hours = 48, int $limit = 5): array
    {
        return $this->all(
            "SELECT * FROM deals
             WHERE user_id = ? AND status IN ('new', 'saved')
               AND expires_at BETWEEN NOW() AND NOW() + INTERVAL ? HOUR
             ORDER BY expires_at LIMIT ?",
            [$userId, $hours, $limit]
        );
    }

    public function find(int $userId, int $id): ?array
    {
        return $this->one('SELECT * FROM deals WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    public function findByEmail(int $userId, int $emailId): ?array
    {
        return $this->one('SELECT * FROM deals WHERE email_id = ? AND user_id = ?', [$emailId, $userId]);
    }

    public function ownerOf(int $id): ?int
    {
        $owner = $this->scalar('SELECT user_id FROM deals WHERE id = ?', [$id]);
        return $owner === false ? null : (int) $owner;
    }

    /** INSERT IGNORE: an email that already has a deal keeps the one it has. Returns id or 0. */
    public function create(int $userId, array $d): int
    {
        $count = $this->run(
            'INSERT IGNORE INTO deals (user_id, email_id, store, title, promo_code, discount_label, expires_at, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$userId, $d['email_id'] ?? null, $d['store'], $d['title'], $d['promo_code'] ?: null, $d['discount_label'] ?: null, $d['expires_at'] ?: null, $d['status'] ?? 'new']
        );
        return $count === 1 ? (int) $this->db->lastInsertId() : 0;
    }

    public function update(int $userId, int $id, array $d): void
    {
        $this->run(
            'UPDATE deals SET store = ?, title = ?, promo_code = ?, discount_label = ?, expires_at = ?, status = ?
             WHERE id = ? AND user_id = ?',
            [$d['store'], $d['title'], $d['promo_code'] ?: null, $d['discount_label'] ?: null, $d['expires_at'] ?: null, $d['status'], $id, $userId]
        );
    }

    /** Mark as saved. Returns true only on the first save. */
    public function markSaved(int $userId, int $id): bool
    {
        return $this->run(
            "UPDATE deals SET status = 'saved', saved_at = COALESCE(saved_at, NOW()) WHERE id = ? AND user_id = ? AND status <> 'saved'",
            [$id, $userId]
        ) === 1;
    }

    public function setStatus(int $userId, int $id, string $status): void
    {
        if (!in_array($status, self::STATUSES, true)) {
            throw new \InvalidArgumentException('Bad status');
        }
        $this->run('UPDATE deals SET status = ? WHERE id = ? AND user_id = ?', [$status, $id, $userId]);
    }

    public function delete(int $userId, int $id): bool
    {
        return $this->run('DELETE FROM deals WHERE id = ? AND user_id = ?', [$id, $userId]) === 1;
    }

    public function counts(int $userId): array
    {
        return $this->one(
            "SELECT
                SUM((expires_at IS NULL OR expires_at >= NOW()) AND status IN ('new', 'saved')) AS active,
                SUM(status = 'saved') AS saved,
                SUM((expires_at IS NOT NULL AND expires_at < NOW()) OR status IN ('used', 'dismissed')) AS expired,
                SUM(expires_at BETWEEN NOW() AND NOW() + INTERVAL 48 HOUR AND status IN ('new', 'saved')) AS ending
             FROM deals WHERE user_id = ?",
            [$userId]
        ) ?? [];
    }
}
