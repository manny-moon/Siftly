<?php

declare(strict_types=1);

namespace Siftly\Services;

use PDO;
use Siftly\Core\Database;
use Siftly\Repositories\DealRepository;
use Siftly\Repositories\ReminderRepository;

/**
 * StatsService: the numbers behind the dashboard (today, this week, top senders),
 * the recommendations, and the inbox "health" that sets the monster's mood and the weather.
 */
final class StatsService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /** Today's counts. Inbox numbers leave out archived and snoozed mail. */
    public function today(int $userId): array
    {
        $row = $this->row(
            "SELECT
                SUM(received_at >= CURDATE()) AS received,
                SUM(archived_at >= CURDATE()) AS archived,
                SUM(is_archived = 0 AND is_read = 0 AND NOT EXISTS (
                    SELECT 1 FROM reminders r WHERE r.email_id = emails.id AND r.is_done = 0 AND r.remind_at > NOW())) AS unread,
                SUM(is_archived = 0) AS in_inbox
             FROM emails WHERE user_id = ?",
            [$userId]
        );
        return array_map('intval', $row + ['received' => 0, 'archived' => 0, 'unread' => 0, 'in_inbox' => 0]);
    }

    /**
     * The last 7 days, oldest first: [['date' => 'Y-m-d', 'label' => 'Mon', 'received' => n, 'archived' => n], ...]
     */
    public function week(int $userId): array
    {
        $received = $this->countsByDay('SELECT DATE(received_at) d, COUNT(*) n FROM emails WHERE user_id = ? AND received_at >= CURDATE() - INTERVAL 6 DAY GROUP BY d', $userId);
        $archived = $this->countsByDay('SELECT DATE(archived_at) d, COUNT(*) n FROM emails WHERE user_id = ? AND archived_at >= CURDATE() - INTERVAL 6 DAY GROUP BY d', $userId);

        $days = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-$i days"));
            $days[] = [
                'date' => $date,
                'label' => $i === 0 ? 'Today' : date('D', strtotime($date)),
                'received' => $received[$date] ?? 0,
                'archived' => $archived[$date] ?? 0,
                'is_today' => $i === 0,
            ];
        }
        return $days;
    }

    /** Who fills the inbox most right now. */
    public function topSenders(int $userId, int $limit = 5): array
    {
        $stmt = $this->db->prepare(
            'SELECT sender_email, MAX(sender_name) AS sender_name, COUNT(*) AS n, MAX(is_newsletter) AS is_newsletter,
                    MAX(unsubscribed_at IS NOT NULL) AS unsubscribed
             FROM emails WHERE user_id = ? AND is_archived = 0
             GROUP BY sender_email ORDER BY n DESC, sender_email LIMIT ?'
        );
        $stmt->execute([$userId, $limit]);
        return $stmt->fetchAll();
    }

    /**
     * Inbox health 0-100 and the monster's mood.
     *   thrilled: they've earned 20+ points today (cleanup in progress)
     *   worried:  15+ unread emails, or a reminder is overdue by a day
     *   calm:     everything else
     */
    public function health(int $userId, array $today, int $xpToday): array
    {
        $overdue = (int) $this->value(
            'SELECT COUNT(*) FROM reminders WHERE user_id = ? AND is_done = 0 AND remind_at < NOW() - INTERVAL 1 DAY',
            [$userId]
        );
        $score = max(0, min(100, 100 - $today['unread'] * 3 - $overdue * 10 + min(20, $xpToday)));
        $mood = match (true) {
            $xpToday >= 20 => 'thrilled',
            $today['unread'] >= 15 || $overdue > 0 => 'worried',
            default => 'calm',
        };
        // Weather: 0 (clear skies) to 1 (full sandstorm), driven by unread mail.
        $storm = round(min(1, max(0, ($today['unread'] - 4) / 26)), 2);
        return ['score' => $score, 'mood' => $mood, 'storm' => $storm];
    }

    /** Words for the status line under the monster. */
    public static function moodLine(string $mood, string $name, int $unread): string
    {
        return match ($mood) {
            'thrilled' => "$name is doing laps. Keep sifting!",
            'worried' => "$name is leaking sand over " . plural($unread, 'unread email') . '. Help.',
            default => "$name is calm and slightly smug.",
        };
    }

    /**
     * Up to 4 concrete suggestions, most useful first. Each: ['text' => ..., 'link' => url, 'cta' => ...]
     */
    public function recommendations(int $userId, array $today): array
    {
        $recs = [];

        foreach ((new ReminderRepository())->due($userId, 1) as $r) {
            $recs[] = [
                'text' => '"' . $r['subject'] . '" is back from the dunes. You snoozed it for now.',
                'link' => url('inbox', ['action' => 'show', 'id' => $r['email_id']]),
                'cta' => 'Open it',
            ];
        }

        $ending = (new DealRepository())->expiringSoon($userId, 48, 3);
        if ($ending) {
            $first = $ending[0];
            $recs[] = [
                'text' => count($ending) > 1
                    ? count($ending) . ' deals end in the next two days, starting with ' . $first['store'] . ' ' . time_until($first['expires_at']) . '.'
                    : $first['store'] . "'s " . strtolower($first['discount_label'] ?: 'deal') . ' ends ' . time_until($first['expires_at']) . '.',
                'link' => url('deals'),
                'cta' => 'See deals',
            ];
        }

        $noisy = $this->value(
            'SELECT CONCAT(MAX(sender_name), CHAR(31), sender_email, CHAR(31), COUNT(*)) FROM emails
             WHERE user_id = ? AND is_newsletter = 1 AND is_archived = 0 AND unsubscribed_at IS NULL
             GROUP BY sender_email HAVING COUNT(*) >= 3 ORDER BY COUNT(*) DESC LIMIT 1',
            [$userId]
        );
        if ($noisy) {
            [$name, $email, $count] = explode("\x1F", (string) $noisy);
            $recs[] = [
                'text' => "$name sent you $count newsletters you haven't touched. Unsubscribing is worth 15 points.",
                'link' => url('inbox', ['sender' => $email]),
                'cta' => 'Review them',
            ];
        }

        if ($today['unread'] >= 10) {
            $recs[] = [
                'text' => "{$today['unread']} unread emails are piling up like a dune. Start with the newsletters: they go fastest.",
                'link' => url('inbox', ['unread' => 1, 'newsletters' => 1]),
                'cta' => 'Sift newsletters',
            ];
        }

        if ($recs === []) {
            $recs[] = [
                'text' => 'Nothing urgent. Write a rule so tomorrow\'s mail sorts itself.',
                'link' => url('rules', ['action' => 'create']),
                'cta' => 'New rule',
            ];
        }

        return array_slice($recs, 0, 4);
    }

    private function countsByDay(string $sql, int $userId): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId]);
        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $out[$row['d']] = (int) $row['n'];
        }
        return $out;
    }

    private function row(string $sql, array $params): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row === false ? [] : array_map(fn ($v) => $v ?? 0, $row);
    }

    private function value(string $sql, array $params): mixed
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }
}
