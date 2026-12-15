<?php

declare(strict_types=1);

namespace Siftly\Repositories;

// each user's own labels (School, Work...) with a color
final class CategoryRepository extends Repository
{
    public const COLORS = ['dune', 'ochre', 'sienna', 'oasis', 'rose', 'stone'];

    // with how many inbox emails each one has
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
        // emails and rules stay, their category_id goes NULL (ON DELETE SET NULL)
        return $this->run('DELETE FROM categories WHERE id = ? AND user_id = ?', [$id, $userId]) === 1;
    }

    // true if the id is this user's (or empty), so nobody can file mail under someone else's category
    public function belongsTo(int $userId, ?int $id): bool
    {
        return $id === null || $this->find($userId, $id) !== null;
    }
}
