<?php

declare(strict_types=1);

namespace Siftly\Repositories;

// users and sign-in attempts. password hashes never leave this class except for the
// password_verify in Auth
final class UserRepository extends Repository
{
    public function find(int $id): ?array
    {
        return $this->one('SELECT * FROM users WHERE id = ?', [$id]);
    }

    public function findByEmail(string $email): ?array
    {
        return $this->one('SELECT * FROM users WHERE email = ?', [strtolower($email)]);
    }

    public function emailTaken(string $email, int $exceptId = 0): bool
    {
        return (bool) $this->scalar('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?', [strtolower($email), $exceptId]);
    }

    // for the admin list, with a few numbers per account
    public function allWithStats(): array
    {
        return $this->all(
            'SELECT u.id, u.name, u.email, u.role, u.is_active, u.created_at, u.last_login_at,
                    (SELECT COUNT(*) FROM emails e WHERE e.user_id = u.id) AS email_count,
                    (SELECT COALESCE(SUM(x.points), 0) FROM xp_events x WHERE x.user_id = u.id) AS total_xp
             FROM users u
             ORDER BY u.created_at DESC'
        );
    }

    // makes the user and their monster together
    public function create(string $name, string $email, string $password, string $role = 'user', bool $active = true): int
    {
        $this->db->beginTransaction();
        try {
            $id = $this->insert(
                'INSERT INTO users (name, email, password_hash, role, is_active) VALUES (?, ?, ?, ?, ?)',
                [$name, strtolower($email), password_hash($password, PASSWORD_DEFAULT), $role, $active ? 1 : 0]
            );
            $this->run('INSERT INTO monsters (user_id, name, species) VALUES (?, ?, ?)', [$id, 'Dune', 'dune']);
            $this->run("INSERT INTO email_accounts (user_id, provider, label) VALUES (?, 'demo', 'Demo inbox')", [$id]);
            $this->db->commit();
            return $id;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function update(int $id, string $name, string $email, string $role, bool $active): void
    {
        $this->run(
            'UPDATE users SET name = ?, email = ?, role = ?, is_active = ? WHERE id = ?',
            [$name, strtolower($email), $role, $active ? 1 : 0, $id]
        );
    }

    public function updatePassword(int $id, string $password): void
    {
        $this->run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $id]);
    }

    public function delete(int $id): void
    {
        // ON DELETE CASCADE takes their emails, deals, monster and the rest with them
        $this->run('DELETE FROM users WHERE id = ?', [$id]);
    }

    public function countActiveAdmins(): int
    {
        return (int) $this->scalar("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1");
    }

    public function touchLastLogin(int $id): void
    {
        $this->run('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$id]);
    }

    public function recordLogin(string $email, string $ip, bool $succeeded): void
    {
        $this->run(
            'INSERT INTO login_attempts (email, ip_address, succeeded) VALUES (?, ?, ?)',
            [mb_substr($email, 0, 190), mb_substr($ip, 0, 45), $succeeded ? 1 : 0]
        );
    }

    // failed sign-ins for this email from this ip since the last success, inside the window
    public function recentFailedLogins(string $email, string $ip, int $minutes): int
    {
        return (int) $this->scalar(
            'SELECT COUNT(*) FROM login_attempts
             WHERE email = ? AND ip_address = ? AND succeeded = 0
               AND attempted_at > NOW() - INTERVAL ? MINUTE
               AND attempted_at > COALESCE(
                   (SELECT MAX(attempted_at) FROM login_attempts WHERE email = ? AND ip_address = ? AND succeeded = 1),
                   \'1970-01-01\')',
            [$email, $ip, $minutes, $email, $ip]
        );
    }
}
