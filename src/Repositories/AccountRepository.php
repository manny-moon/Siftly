<?php

declare(strict_types=1);

namespace Siftly\Repositories;

/**
 * Email accounts: where a user's mail comes from (demo, file import, IMAP).
 * The IMAP app password is stored encrypted; this class never sees it in plain text.
 */
final class AccountRepository extends Repository
{
    public function allForUser(int $userId): array
    {
        return $this->all(
            'SELECT a.id, a.provider, a.label, a.imap_host, a.imap_port, a.imap_username, a.last_synced_at, a.created_at,
                    (a.secret_encrypted IS NOT NULL) AS has_secret,
                    (SELECT COUNT(*) FROM emails e WHERE e.account_id = a.id) AS email_count
             FROM email_accounts a WHERE a.user_id = ? ORDER BY a.id',
            [$userId]
        );
    }

    public function find(int $userId, int $id): ?array
    {
        return $this->one('SELECT * FROM email_accounts WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    /** The user's account of a given provider, created if it doesn't exist yet. */
    public function ensure(int $userId, string $provider, string $label): int
    {
        $id = $this->scalar('SELECT id FROM email_accounts WHERE user_id = ? AND provider = ? ORDER BY id LIMIT 1', [$userId, $provider]);
        if ($id !== false) {
            return (int) $id;
        }
        return $this->insert('INSERT INTO email_accounts (user_id, provider, label) VALUES (?, ?, ?)', [$userId, $provider, $label]);
    }

    public function createImap(int $userId, string $label, string $host, int $port, string $username, string $secretEncrypted): int
    {
        return $this->insert(
            "INSERT INTO email_accounts (user_id, provider, label, imap_host, imap_port, imap_username, secret_encrypted)
             VALUES (?, 'imap', ?, ?, ?, ?, ?)",
            [$userId, $label, $host, $port, $username, $secretEncrypted]
        );
    }

    public function touchSynced(int $userId, int $id): void
    {
        $this->run('UPDATE email_accounts SET last_synced_at = NOW() WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    public function delete(int $userId, int $id): bool
    {
        // Emails from this account stay; their account_id becomes NULL.
        return $this->run("DELETE FROM email_accounts WHERE id = ? AND user_id = ? AND provider = 'imap'", [$id, $userId]) === 1;
    }
}
