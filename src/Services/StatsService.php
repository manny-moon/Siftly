<?php

declare(strict_types=1);

namespace Siftly\Services;

use PDO;
use Siftly\Core\Database;
use Siftly\Repositories\DealRepository;
use Siftly\Repositories\ReminderRepository;

// the numbers behind the dashboard, the suggestions, and the inbox "health" that sets the
// monster's mood and the weather
final class StatsService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    // inbox numbers leave out archived and snoozed mail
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

    // last 7 days, oldest first: date, label ('Mon'), received, archived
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

    // who's filling the inbox right now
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

    // inbox health 0-100 and the mood:
    //   thrilled: 20+ points today
    //   worried:  15+ unread, or a reminder overdue by a day
    //   calm:     anything else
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
        // weather: 0 is clear, 1 is a full sandstorm, driven by unread mail
        $storm = round(min(1, max(0, ($today['unread'] - 4) / 26)), 2);
        return ['score' => $score, 'mood' => $mood, 'storm' => $storm, 'overdue' => $overdue, 'xp_today' => $xpToday];
    }

    // the mood and why, e.g. "Dune is worried: 16 unread emails."
    public static function moodLine(array $health, string $name, int $unread): string
    {
        return match (true) {
            !empty($health['demo']) => "$name is {$health['mood']} (set in demo mode).",
            $health['mood'] === 'thrilled' => "$name is thrilled: {$health['xp_today']} points today.",
            $health['mood'] === 'worried' && $unread >= 15 => "$name is worried: " . plural($unread, 'unread email') . '.',
            $health['mood'] === 'worried' => "$name is worried: " . plural($health['overdue'], 'reminder') . ' overdue.',
            $unread === 0 => "$name is calm: inbox zero.",
            default => "$name is calm: only " . plural($unread, 'unread email') . '.',
        };
    }

    // up to 4 suggestions, most useful first. each one: text, link, cta
    public function recommendations(int $userId, array $today): array
    {
        $recs = [];

        foreach ((new ReminderRepository())->due($userId, 1) as $r) {
            $recs[] = [
                'text' => '"' . $r['subject'] . '" is due.',
                'link' => url('inbox', ['action' => 'show', 'id' => $r['email_id']]),
                'cta' => 'Open',
            ];
        }

        $ending = (new DealRepository())->expiringSoon($userId, 48, 3);
        if ($ending) {
            $first = $ending[0];
            $recs[] = [
                'text' => count($ending) > 1
                    ? count($ending) . ' deals end in the next two days, starting with ' . $first['store'] . ' ' . time_until($first['expires_at']) . '.'
                    : $first['store'] . (str_ends_with($first['store'], 's') ? "' " : "'s ") . strtolower($first['discount_label'] ?: 'deal') . ' ends ' . time_until($first['expires_at']) . '.',
                'link' => url('deals'),
                'cta' => 'Deals',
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
                'text' => "$count unread newsletters from $name.",
                'link' => url('inbox', ['sender' => $email]),
                'cta' => 'View',
            ];
        }

        if ($today['unread'] >= 10) {
            $recs[] = [
                'text' => "{$today['unread']} unread emails.",
                'link' => url('inbox', ['unread' => 1, 'newsletters' => 1]),
                'cta' => 'Newsletters first',
            ];
        }

        if ($recs === []) {
            $recs[] = [
                'text' => 'Nothing urgent.',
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
