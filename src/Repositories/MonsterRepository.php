<?php

declare(strict_types=1);

namespace Siftly\Repositories;

/**
 * Monsters: one sand creature per user (name and species).
 * Level and form are not stored; XpService works them out from xp_events.
 */
final class MonsterRepository extends Repository
{
    public const SPECIES = ['dune', 'scarab', 'fennec'];

    /** The user's monster, created on first use for accounts that somehow lack one. */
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
