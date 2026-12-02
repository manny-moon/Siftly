<?php

declare(strict_types=1);

namespace Siftly\Services;

use PDO;
use Siftly\Core\Database;
use Siftly\Repositories\AchievementRepository;
use Siftly\Repositories\DealRepository;
use Siftly\Repositories\EmailRepository;
use Siftly\Repositories\ShopRepository;

/**
 * XpService: every action that earns points, each one inside a database transaction.
 *
 * Archiving an email (5), saving a deal (8) and unsubscribing (15) each:
 *   1. change the email or deal,
 *   2. insert a row into xp_events (the unique keys stop a second reward for the same email),
 *   3. check achievements,
 * and either all three happen or none do.
 *
 * Streak bonus: the first reward of each day also pays a bonus that grows with the streak
 * (2 points per day in a row, up to 20). The unique key on (user_id, bonus_day) means it
 * can only be paid once a day, however many tabs are open.
 */
final class XpService
{
    public const POINTS = ['archive' => 5, 'save_deal' => 8, 'unsubscribe' => 15];
    public const XP_PER_LEVEL = 100;
    public const BONUS_PER_DAY = 2;
    public const BONUS_MAX = 20;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public static function levelFor(int $totalXp): int
    {
        return intdiv(max(0, $totalXp), self::XP_PER_LEVEL) + 1;
    }

    /** The bonus for the Nth day in a row: 2, 4, 6 ... up to 20. */
    public static function streakBonus(int $day): int
    {
        return min(self::BONUS_MAX, max(1, $day) * self::BONUS_PER_DAY);
    }

    /** The monster's body changes at level 5 and level 10. */
    public static function formFor(int $level): string
    {
        return match (true) {
            $level >= 10 => 'guardian',
            $level >= 5 => 'creature',
            default => 'mound',
        };
    }

    public function archive(int $userId, int $emailId): array
    {
        return $this->transaction($userId, function () use ($userId, $emailId): array {
            $changed = (new EmailRepository())->archive($userId, $emailId);
            $awarded = $this->award($userId, 'archive', $emailId, null);
            return ['changed' => $changed, 'awarded' => $awarded];
        });
    }

    public function saveDeal(int $userId, int $dealId): array
    {
        return $this->transaction($userId, function () use ($userId, $dealId): array {
            $deals = new DealRepository();
            $deal = $deals->find($userId, $dealId);
            $changed = $deals->markSaved($userId, $dealId);
            $emailId = $deal['email_id'] !== null ? (int) $deal['email_id'] : null;
            $awarded = $this->award($userId, 'save_deal', $emailId, $dealId);
            return ['changed' => $changed, 'awarded' => $awarded];
        });
    }

    public function unsubscribe(int $userId, int $emailId): array
    {
        return $this->transaction($userId, function () use ($userId, $emailId): array {
            $changed = (new EmailRepository())->markUnsubscribed($userId, $emailId);
            $awarded = $this->award($userId, 'unsubscribe', $emailId, null);
            return ['changed' => $changed, 'awarded' => $awarded];
        });
    }

    /**
     * Demo panel: move the total to exactly $target points with one 'adjust' row (it can be
     * negative). Adjustments don't count as points earned today or toward the streak.
     */
    public function adjustTo(int $userId, int $target): array
    {
        return $this->transaction($userId, function () use ($userId, $target): array {
            $diff = max(0, $target) - $this->totalXp($userId);
            if ($diff !== 0) {
                $this->db->prepare("INSERT INTO xp_events (user_id, kind, points) VALUES (?, 'adjust', ?)")
                    ->execute([$userId, $diff]);
            }
            return ['changed' => $diff !== 0, 'awarded' => 0, 'adjusted' => $diff !== 0];
        });
    }

    /**
     * Points, level and progress for the top bar, dashboard and monster page.
     */
    public function summary(int $userId): array
    {
        $total = $this->totalXp($userId);
        $spent = (new ShopRepository())->spent($userId);
        $level = self::levelFor($total);
        $into = $total - ($level - 1) * self::XP_PER_LEVEL;
        $streak = $this->streak($userId);
        return [
            'total' => $total,
            'spent' => $spent,
            'spendable' => max(0, $total - $spent),
            'level' => $level,
            'into_level' => $into,
            'to_next' => self::XP_PER_LEVEL - $into,
            'progress' => (int) round($into / self::XP_PER_LEVEL * 100),
            'form' => self::formFor($level),
            'today' => $this->todayXp($userId),
            'streak' => $streak,
            // The next bonus to earn: tomorrow's if today already counts, otherwise today's.
            'next_bonus' => self::streakBonus($streak + 1),
        ];
    }

    public function totalXp(int $userId): int
    {
        $stmt = $this->db->prepare('SELECT COALESCE(SUM(points), 0) FROM xp_events WHERE user_id = ?');
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }

    public function todayXp(int $userId): int
    {
        $stmt = $this->db->prepare("SELECT COALESCE(SUM(points), 0) FROM xp_events WHERE user_id = ? AND kind <> 'adjust' AND created_at >= CURDATE()");
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Streak: how many days in a row the user earned points. Today counts if they have,
     * but a streak isn't broken until a whole day passes with nothing.
     */
    public function streak(int $userId): int
    {
        $stmt = $this->db->prepare(
            "SELECT DISTINCT DATEDIFF(CURDATE(), DATE(created_at)) AS days_ago
             FROM xp_events WHERE user_id = ? AND kind <> 'adjust' AND created_at >= CURDATE() - INTERVAL 400 DAY
             ORDER BY days_ago"
        );
        $stmt->execute([$userId]);
        $days = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        if ($days === []) {
            return 0;
        }
        $expected = $days[0] === 0 ? 0 : 1; // start today, or yesterday if today is empty so far
        $streak = 0;
        foreach ($days as $d) {
            if ($d < $expected) {
                continue;
            }
            if ($d !== $expected) {
                break;
            }
            $streak++;
            $expected++;
        }
        return $streak;
    }

    /**
     * Insert the reward row. INSERT IGNORE + the unique key means a repeat reward is
     * silently skipped and rowCount() tells us whether points were really added.
     */
    private function award(int $userId, string $kind, ?int $emailId, ?int $dealId): int
    {
        $stmt = $this->db->prepare(
            'INSERT IGNORE INTO xp_events (user_id, email_id, deal_id, kind, points) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $emailId, $dealId, $kind, self::POINTS[$kind]]);
        return $stmt->rowCount() === 1 ? self::POINTS[$kind] : 0;
    }

    /**
     * Pay today's streak bonus if it hasn't been paid yet. Called right after a reward, so
     * the streak already includes today. INSERT IGNORE + uq_xp_bonus makes it once a day.
     */
    private function awardStreakBonus(int $userId): int
    {
        $points = self::streakBonus($this->streak($userId));
        $stmt = $this->db->prepare(
            "INSERT IGNORE INTO xp_events (user_id, kind, points, bonus_day) VALUES (?, 'streak_bonus', ?, CURDATE())"
        );
        $stmt->execute([$userId, $points]);
        return $stmt->rowCount() === 1 ? $points : 0;
    }

    /**
     * Runs $work in a transaction, then checks achievements and reports what changed,
     * including whether the user levelled up or the monster changed form.
     */
    private function transaction(int $userId, callable $work): array
    {
        $before = $this->totalXp($userId);
        $this->db->beginTransaction();
        try {
            $result = $work();
            $result['bonus'] = $result['awarded'] > 0 ? $this->awardStreakBonus($userId) : 0;
            $newBadges = $result['awarded'] > 0 || !empty($result['adjusted']) ? $this->checkAchievements($userId) : [];
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        $summary = $this->summary($userId);
        $levelBefore = self::levelFor($before);
        return $result + [
            'points' => $result['awarded'],
            'leveled_up' => $summary['level'] > $levelBefore,
            'form_changed' => self::formFor($summary['level']) !== self::formFor($levelBefore),
            'achievements' => $newBadges,
            'summary' => $summary,
        ];
    }

    /** Award any badges whose threshold is now met. Returns the names of new ones. */
    private function checkAchievements(int $userId): array
    {
        $repo = new AchievementRepository();
        $metrics = $this->metrics($userId);
        $earned = [];
        foreach ($repo->unearned($userId) as $badge) {
            if (($metrics[$badge['metric']] ?? 0) >= (int) $badge['threshold'] && $repo->award($userId, (int) $badge['id'])) {
                $earned[] = $badge['name'];
            }
        }
        return $earned;
    }

    private function metrics(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT SUM(kind = 'archive') AS archived, SUM(kind = 'save_deal') AS deals_saved,
                    SUM(kind = 'unsubscribe') AS unsubscribed, COALESCE(SUM(points), 0) AS total
             FROM xp_events WHERE user_id = ?"
        );
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        return [
            'archived' => (int) $row['archived'],
            'deals_saved' => (int) $row['deals_saved'],
            'unsubscribed' => (int) $row['unsubscribed'],
            'streak' => $this->streak($userId),
            'level' => self::levelFor((int) $row['total']),
        ];
    }
}
