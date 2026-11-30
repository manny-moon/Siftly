<?php

declare(strict_types=1);

namespace Siftly\Repositories;

/**
 * Achievements: the 8 badges and which ones each user has earned.
 */
final class AchievementRepository extends Repository
{
    public function allForUser(int $userId): array
    {
        return $this->all(
            'SELECT a.*, ua.earned_at FROM achievements a
             LEFT JOIN user_achievements ua ON ua.achievement_id = a.id AND ua.user_id = ?
             ORDER BY a.sort_order',
            [$userId]
        );
    }

    public function unearned(int $userId): array
    {
        return $this->all(
            'SELECT a.* FROM achievements a
             WHERE NOT EXISTS (SELECT 1 FROM user_achievements ua WHERE ua.achievement_id = a.id AND ua.user_id = ?)
             ORDER BY a.sort_order',
            [$userId]
        );
    }

    /** Returns true if this call awarded it (INSERT IGNORE skips badges already earned). */
    public function award(int $userId, int $achievementId): bool
    {
        return $this->run(
            'INSERT IGNORE INTO user_achievements (user_id, achievement_id) VALUES (?, ?)',
            [$userId, $achievementId]
        ) === 1;
    }

    public function countEarned(int $userId): int
    {
        return (int) $this->scalar('SELECT COUNT(*) FROM user_achievements WHERE user_id = ?', [$userId]);
    }
}
