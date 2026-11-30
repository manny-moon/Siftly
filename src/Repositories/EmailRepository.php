<?php

declare(strict_types=1);

namespace Siftly\Repositories;

/**
 * Emails: the inbox list with filters, single emails, and their CRUD.
 * Every method takes the user id and puts it in the WHERE clause, so one user
 * can never read or change another user's mail, even by editing an ID in the URL.
 */
final class EmailRepository extends Repository
{
    /** A snoozed email hides until its reminder time. Used inside WHERE clauses. */
    private const NOT_SNOOZED = 'NOT EXISTS (SELECT 1 FROM reminders r
        WHERE r.email_id = e.id AND r.is_done = 0 AND r.remind_at > NOW())';

    /**
     * The filtered inbox. $filters keys (all optional):
     *   view: inbox | archived | snoozed | all
     *   q, sender, from (date), to (date), category (id)
     *   attachments, deals, newsletters, receipts, unread (booleans)
     * Returns ['rows' => [...], 'total' => int].
     */
    public function search(int $userId, array $filters, int $page = 1, int $perPage = 25): array
    {
        $where = ['e.user_id = ?'];
        $params = [$userId];

        $view = $filters['view'] ?? 'inbox';
        if ($view === 'inbox') {
            $where[] = 'e.is_archived = 0';
            $where[] = self::NOT_SNOOZED;
        } elseif ($view === 'archived') {
            $where[] = 'e.is_archived = 1';
        } elseif ($view === 'snoozed') {
            $where[] = 'NOT (' . self::NOT_SNOOZED . ')';
        }

        if (!empty($filters['q'])) {
            $where[] = '(e.subject LIKE ? OR e.sender_name LIKE ? OR e.sender_email LIKE ? OR e.body_text LIKE ?)';
            $like = '%' . $this->escapeLike($filters['q']) . '%';
            array_push($params, $like, $like, $like, $like);
        }
        if (!empty($filters['sender'])) {
            $where[] = 'e.sender_email = ?';
            $params[] = $filters['sender'];
        }
        if (!empty($filters['from'])) {
            $where[] = 'e.received_at >= ?';
            $params[] = $filters['from'] . ' 00:00:00';
        }
        if (!empty($filters['to'])) {
            $where[] = 'e.received_at <= ?';
            $params[] = $filters['to'] . ' 23:59:59';
        }
        if (!empty($filters['category'])) {
            $where[] = 'e.category_id = ?';
            $params[] = (int) $filters['category'];
        }
        // Each checkbox maps to one fixed column, never to user text.
        $flags = [
            'attachments' => 'e.has_attachment = 1',
            'deals'       => 'e.is_deal = 1',
            'newsletters' => 'e.is_newsletter = 1',
            'receipts'    => 'e.is_receipt = 1',
            'unread'      => 'e.is_read = 0',
        ];
        foreach ($flags as $key => $condition) {
            if (!empty($filters[$key])) {
                $where[] = $condition;
            }
        }

        $whereSql = implode(' AND ', $where);
        $total = (int) $this->scalar("SELECT COUNT(*) FROM emails e WHERE $whereSql", $params);

        $offset = max(0, ($page - 1) * $perPage);
        $rows = $this->all(
            "SELECT e.id, e.sender_name, e.sender_email, e.subject, LEFT(e.body_text, 220) AS snippet,
                    e.received_at, e.is_read, e.is_archived, e.has_attachment, e.is_newsletter,
                    e.is_receipt, e.is_deal, e.unsubscribed_at, e.category_id,
                    c.name AS category_name, c.color AS category_color,
                    (SELECT r.remind_at FROM reminders r WHERE r.email_id = e.id AND r.is_done = 0 ORDER BY r.remind_at LIMIT 1) AS remind_at
             FROM emails e
             LEFT JOIN categories c ON c.id = e.category_id AND c.user_id = e.user_id
             WHERE $whereSql
             ORDER BY e.received_at DESC, e.id DESC
             LIMIT ? OFFSET ?",
            [...$params, $perPage, $offset]
        );

        return ['rows' => $rows, 'total' => $total];
    }

    public function find(int $userId, int $id): ?array
    {
        return $this->one(
            'SELECT e.*, c.name AS category_name, c.color AS category_color, a.label AS account_label
             FROM emails e
             LEFT JOIN categories c ON c.id = e.category_id AND c.user_id = e.user_id
             LEFT JOIN email_accounts a ON a.id = e.account_id AND a.user_id = e.user_id
             WHERE e.id = ? AND e.user_id = ?',
            [$id, $userId]
        );
    }

    /** Who owns an email id (used only to tell "not yours" apart from "doesn't exist"). */
    public function ownerOf(int $id): ?int
    {
        $owner = $this->scalar('SELECT user_id FROM emails WHERE id = ?', [$id]);
        return $owner === false ? null : (int) $owner;
    }

    /** Distinct senders for the sender filter dropdown. */
    public function senders(int $userId): array
    {
        return $this->all(
            'SELECT sender_email, MAX(sender_name) AS sender_name, COUNT(*) AS n
             FROM emails WHERE user_id = ?
             GROUP BY sender_email ORDER BY n DESC, sender_email LIMIT 60',
            [$userId]
        );
    }

    /**
     * Insert one message. Returns the new id, or 0 when this user already has a message
     * with the same message_uid (INSERT IGNORE + the unique key do the dedupe).
     */
    public function insertMessage(int $userId, ?int $accountId, array $m): int
    {
        $count = $this->run(
            'INSERT IGNORE INTO emails
                (user_id, account_id, category_id, message_uid, sender_name, sender_email, subject, body_text,
                 received_at, is_read, has_attachment, is_newsletter, is_receipt)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $userId, $accountId, $m['category_id'] ?? null, $m['uid'],
                mb_substr($m['from_name'] ?? '', 0, 120), mb_substr($m['from_email'], 0, 190),
                mb_substr($m['subject'] !== '' ? $m['subject'] : '(no subject)', 0, 255),
                $m['body'], $m['date'], !empty($m['is_read']) ? 1 : 0, !empty($m['has_attachment']) ? 1 : 0,
                !empty($m['is_newsletter']) ? 1 : 0, !empty($m['is_receipt']) ? 1 : 0,
            ]
        );
        return $count === 1 ? (int) $this->db->lastInsertId() : 0;
    }

    public function update(int $userId, int $id, array $data): void
    {
        $this->run(
            'UPDATE emails SET sender_name = ?, sender_email = ?, subject = ?, body_text = ?, category_id = ?,
                    has_attachment = ?, is_newsletter = ?, is_receipt = ?, is_read = ?
             WHERE id = ? AND user_id = ?',
            [
                $data['sender_name'], $data['sender_email'], $data['subject'], $data['body_text'], $data['category_id'],
                $data['has_attachment'], $data['is_newsletter'], $data['is_receipt'], $data['is_read'],
                $id, $userId,
            ]
        );
    }

    public function delete(int $userId, int $id): bool
    {
        return $this->run('DELETE FROM emails WHERE id = ? AND user_id = ?', [$id, $userId]) === 1;
    }

    /** Archive. Returns true only if this call changed it (an already archived email returns false). */
    public function archive(int $userId, int $id): bool
    {
        return $this->run(
            'UPDATE emails SET is_archived = 1, is_read = 1, archived_at = NOW() WHERE id = ? AND user_id = ? AND is_archived = 0',
            [$id, $userId]
        ) === 1;
    }

    public function unarchive(int $userId, int $id): void
    {
        $this->run('UPDATE emails SET is_archived = 0, archived_at = NULL WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    public function markRead(int $userId, int $id, bool $read = true): void
    {
        $this->run('UPDATE emails SET is_read = ? WHERE id = ? AND user_id = ?', [$read ? 1 : 0, $id, $userId]);
    }

    public function markUnsubscribed(int $userId, int $id): bool
    {
        return $this->run(
            'UPDATE emails SET unsubscribed_at = NOW() WHERE id = ? AND user_id = ? AND unsubscribed_at IS NULL',
            [$id, $userId]
        ) === 1;
    }

    /** Small field updates used by the rule engine and deal detector. */
    public function setFlag(int $userId, int $id, string $flag, int|string|null $value): void
    {
        // Whitelist: the column name comes from this list, never from input.
        $columns = ['category_id', 'is_read', 'is_newsletter', 'is_receipt', 'is_deal'];
        if (!in_array($flag, $columns, true)) {
            throw new \InvalidArgumentException("Unknown flag $flag");
        }
        $this->run("UPDATE emails SET $flag = ? WHERE id = ? AND user_id = ?", [$value, $id, $userId]);
    }

    /** Everything still in the inbox (for "run my rules now"). */
    public function inboxForRules(int $userId): array
    {
        return $this->all(
            'SELECT id, sender_name, sender_email, subject, body_text, category_id, is_read, is_newsletter, is_receipt
             FROM emails WHERE user_id = ? AND is_archived = 0',
            [$userId]
        );
    }

    /** Find the newest emails from one sender (for "unsubscribe from all of these"). */
    public function countFromSender(int $userId, string $senderEmail): int
    {
        return (int) $this->scalar(
            'SELECT COUNT(*) FROM emails WHERE user_id = ? AND sender_email = ? AND is_archived = 0',
            [$userId, $senderEmail]
        );
    }

    private function escapeLike(string $value): string
    {
        return addcslashes($value, '%_\\');
    }
}
