<?php

declare(strict_types=1);

namespace Siftly\Repositories;

/**
 * Reminders: snoozed emails. While remind_at is in the future the email hides
 * from the inbox; once it passes, the email is "back" and shows as due.
 */
final class ReminderRepository extends Repository
{
    public function listForUser(int $userId, bool $includeDone = false): array
    {
        return $this->all(
            'SELECT r.*, e.subject, e.sender_name, e.sender_email, (r.remind_at <= NOW()) AS is_due
             FROM reminders r JOIN emails e ON e.id = r.email_id AND e.user_id = r.user_id
             WHERE r.user_id = ?' . ($includeDone ? '' : ' AND r.is_done = 0') . '
             ORDER BY r.is_done, r.remind_at',
            [$userId]
        );
    }

    public function due(int $userId, int $limit = 5): array
    {
        return $this->all(
            'SELECT r.*, e.subject, e.sender_name FROM reminders r
             JOIN emails e ON e.id = r.email_id AND e.user_id = r.user_id
             WHERE r.user_id = ? AND r.is_done = 0 AND r.remind_at <= NOW()
             ORDER BY r.remind_at LIMIT ?',
            [$userId, $limit]
        );
    }

    public function find(int $userId, int $id): ?array
    {
        return $this->one(
            'SELECT r.*, e.subject FROM reminders r JOIN emails e ON e.id = r.email_id
             WHERE r.id = ? AND r.user_id = ?',
            [$id, $userId]
        );
    }

    public function openForEmail(int $userId, int $emailId): ?array
    {
        return $this->one(
            'SELECT * FROM reminders WHERE email_id = ? AND user_id = ? AND is_done = 0 ORDER BY id DESC LIMIT 1',
            [$emailId, $userId]
        );
    }

    /** Snooze an email: update its open reminder or create one. */
    public function snooze(int $userId, int $emailId, string $remindAt, ?string $note): int
    {
        $existing = $this->openForEmail($userId, $emailId);
        if ($existing) {
            $this->run('UPDATE reminders SET remind_at = ?, note = ? WHERE id = ? AND user_id = ?', [$remindAt, $note, $existing['id'], $userId]);
            return (int) $existing['id'];
        }
        return $this->insert(
            'INSERT INTO reminders (user_id, email_id, remind_at, note) VALUES (?, ?, ?, ?)',
            [$userId, $emailId, $remindAt, $note]
        );
    }

    public function update(int $userId, int $id, string $remindAt, ?string $note): void
    {
        $this->run('UPDATE reminders SET remind_at = ?, note = ? WHERE id = ? AND user_id = ?', [$remindAt, $note, $id, $userId]);
    }

    public function markDone(int $userId, int $id): void
    {
        $this->run('UPDATE reminders SET is_done = 1 WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    public function delete(int $userId, int $id): bool
    {
        return $this->run('DELETE FROM reminders WHERE id = ? AND user_id = ?', [$id, $userId]) === 1;
    }

    public function countDue(int $userId): int
    {
        return (int) $this->scalar('SELECT COUNT(*) FROM reminders WHERE user_id = ? AND is_done = 0 AND remind_at <= NOW()', [$userId]);
    }
}
