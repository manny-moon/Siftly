<?php

declare(strict_types=1);

namespace Siftly\Repositories;

// one sand monster per user (name and species). level and form aren't stored,
// XpService works them out from xp_events
final class MonsterRepository extends Repository
{
    public const SPECIES = ['dune', 'scarab', 'fennec'];

    // makes one on the spot if an account somehow doesn't have one
    public function forUser(int $userId): array
    {
        $monster = $this->one('SELECT * FROM monsters WHERE user_id = ?', [$userId]);
        if ($monster === null) {
            $this->run("INSERT IGNORE INTO monsters (user_id, name, species) VALUES (?, 'Dune', 'dune')", [$userId]);
            $monster = $this->one('SELECT * FROM monsters WHERE user_id = ?', [$userId]);
        }
        return $monster;
    }

    public function update(int $userId, string $name, string $species): void
    {
        $this->run('UPDATE monsters SET name = ?, species = ? WHERE user_id = ?', [$name, $species, $userId]);
    }
}
