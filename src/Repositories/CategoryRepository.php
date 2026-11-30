<?php

declare(strict_types=1);

namespace Siftly\Repositories;

/**
 * Categories: each user's own labels (School, Work...) with a palette colour.
 */
final class CategoryRepository extends Repository
{
    public const COLORS = ['dune', 'ochre', 'sienna', 'oasis', 'rose', 'stone'];

    /** All of a user's categories with how many inbox emails each holds. */
    public function allForUser(int $userId): array
    {
        return $this->all(
            'SELECT c.*, (SELECT COUNT(*) FROM emails e WHERE e.category_id = c.id AND e.is_archived = 0) AS email_count
             FROM categories c WHERE c.user_id = ? ORDER BY c.name',
            [$userId]
        );
    }

    public function find(int $userId, int $id): ?array
    {
        return $this->one('SELECT * FROM categories WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    public function nameTaken(int $userId, string $name, int $exceptId = 0): bool
    {
        return (bool) $this->scalar(
            'SELECT COUNT(*) FROM categories WHERE user_id = ? AND name = ? AND id <> ?',
            [$userId, $name, $exceptId]
        );
    }

    public function create(int $userId, string $name, string $color): int
    {
        return $this->insert('INSERT INTO categories (user_id, name, color) VALUES (?, ?, ?)', [$userId, $name, $color]);
    }

    public function update(int $userId, int $id, string $name, string $color): void
    {
        $this->run('UPDATE categories SET name = ?, color = ? WHERE id = ? AND user_id = ?', [$name, $color, $id, $userId]);
    }

    public function delete(int $userId, int $id): bool
    {
        // Emails and rules keep existing; their category_id becomes NULL (ON DELETE SET NULL).
        return $this->run('DELETE FROM categories WHERE id = ? AND user_id = ?', [$id, $userId]) === 1;
    }

    /** True if the category id belongs to this user (or is empty). Stops assigning someone else's category. */
    public function belongsTo(int $userId, ?int $id): bool
    {
        return $id === null || $this->find($userId, $id) !== null;
    }
}
