<?php

declare(strict_types=1);

namespace Siftly\Repositories;

/**
 * Rules: a user's "if this, then that" sorting rules.
 */
final class RuleRepository extends Repository
{
    public const FIELDS = ['sender', 'subject', 'body'];
    public const OPERATORS = ['contains', 'equals', 'starts_with', 'ends_with'];
    public const ACTIONS = ['categorize', 'archive', 'mark_read', 'mark_newsletter', 'mark_receipt'];

    public function allForUser(int $userId): array
    {
        return $this->all(
            'SELECT r.*, c.name AS category_name, c.color AS category_color
             FROM rules r LEFT JOIN categories c ON c.id = r.category_id AND c.user_id = r.user_id
             WHERE r.user_id = ? ORDER BY r.priority, r.id',
            [$userId]
        );
    }

    /** Active rules in the order they run (lowest priority number first). */
    public function activeForUser(int $userId): array
    {
        return $this->all(
            'SELECT * FROM rules WHERE user_id = ? AND is_active = 1 ORDER BY priority, id',
            [$userId]
        );
    }

    public function find(int $userId, int $id): ?array
    {
        return $this->one('SELECT * FROM rules WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    public function create(int $userId, array $d): int
    {
        return $this->insert(
            'INSERT INTO rules (user_id, name, match_field, match_operator, match_value, action, category_id, priority, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$userId, $d['name'], $d['match_field'], $d['match_operator'], $d['match_value'], $d['action'], $d['category_id'], $d['priority'], $d['is_active']]
        );
    }

    public function update(int $userId, int $id, array $d): void
    {
        $this->run(
            'UPDATE rules SET name = ?, match_field = ?, match_operator = ?, match_value = ?, action = ?,
                    category_id = ?, priority = ?, is_active = ?
             WHERE id = ? AND user_id = ?',
            [$d['name'], $d['match_field'], $d['match_operator'], $d['match_value'], $d['action'], $d['category_id'], $d['priority'], $d['is_active'], $id, $userId]
        );
    }

    public function toggle(int $userId, int $id): void
    {
        $this->run('UPDATE rules SET is_active = 1 - is_active WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    public function delete(int $userId, int $id): bool
    {
        return $this->run('DELETE FROM rules WHERE id = ? AND user_id = ?', [$id, $userId]) === 1;
    }

    public function countApplied(int $userId, int $id, int $times): void
    {
        $this->run('UPDATE rules SET times_applied = times_applied + ? WHERE id = ? AND user_id = ?', [$times, $id, $userId]);
    }
}
