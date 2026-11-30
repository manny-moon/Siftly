<?php

declare(strict_types=1);

namespace Siftly\Repositories;

/**
 * Shop: the 10 items, what a user owns, buying and equipping.
 * Buying is guarded inside SQL so points can never go below zero.
 */
final class ShopRepository extends Repository
{
    /** Every item with whether this user owns it and has it on. */
    public function itemsForUser(int $userId): array
    {
        return $this->all(
            'SELECT s.*, (ui.id IS NOT NULL) AS owned, COALESCE(ui.is_equipped, 0) AS equipped
             FROM shop_items s LEFT JOIN user_items ui ON ui.item_id = s.id AND ui.user_id = ?
             ORDER BY s.sort_order',
            [$userId]
        );
    }

    public function findItem(int $itemId): ?array
    {
        return $this->one('SELECT * FROM shop_items WHERE id = ?', [$itemId]);
    }

    public function owns(int $userId, int $itemId): bool
    {
        return (bool) $this->scalar('SELECT COUNT(*) FROM user_items WHERE user_id = ? AND item_id = ?', [$userId, $itemId]);
    }

    public function spent(int $userId): int
    {
        return (int) $this->scalar('SELECT COALESCE(SUM(price_paid), 0) FROM user_items WHERE user_id = ?', [$userId]);
    }

    /**
     * Buy an item. Returns true if bought, false if the user can't afford it.
     *
     * Two guards, both in the database:
     * 1. SELECT ... FOR UPDATE locks the user's row, so two purchases at the same
     *    moment run one after the other instead of both seeing the same balance.
     * 2. The INSERT ... SELECT only inserts when price <= (total XP - already spent).
     *    If the balance is short, the SELECT returns no row and nothing is inserted.
     */
    public function buy(int $userId, int $itemId): bool
    {
        $this->db->beginTransaction();
        try {
            $this->one('SELECT id FROM users WHERE id = ? FOR UPDATE', [$userId]);
            $inserted = $this->run(
                'INSERT INTO user_items (user_id, item_id, price_paid, is_equipped)
                 SELECT ?, s.id, s.price, 0
                 FROM shop_items s
                 WHERE s.id = ?
                   AND NOT EXISTS (SELECT 1 FROM user_items o WHERE o.user_id = ? AND o.item_id = s.id)
                   AND s.price <= (SELECT COALESCE(SUM(x.points), 0) FROM xp_events x WHERE x.user_id = ?)
                                - (SELECT COALESCE(SUM(p.price_paid), 0) FROM user_items p WHERE p.user_id = ?)',
                [$userId, $itemId, $userId, $userId, $userId]
            );
            $this->db->commit();
            return $inserted === 1;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** Put an item on (taking off whatever was in that slot), or take it off if already on. */
    public function toggleEquip(int $userId, int $itemId): bool
    {
        $item = $this->findItem($itemId);
        if ($item === null || !$this->owns($userId, $itemId)) {
            return false;
        }
        $this->db->beginTransaction();
        try {
            $wasOn = (bool) $this->scalar('SELECT is_equipped FROM user_items WHERE user_id = ? AND item_id = ?', [$userId, $itemId]);
            $this->run(
                'UPDATE user_items ui JOIN shop_items s ON s.id = ui.item_id
                 SET ui.is_equipped = 0 WHERE ui.user_id = ? AND s.slot = ?',
                [$userId, $item['slot']]
            );
            if (!$wasOn) {
                $this->run('UPDATE user_items SET is_equipped = 1 WHERE user_id = ? AND item_id = ?', [$userId, $itemId]);
            }
            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** slot => style for what the monster is wearing, e.g. ['hat' => 'straw', 'tint' => 'rose']. */
    public function equipped(int $userId): array
    {
        $rows = $this->all(
            'SELECT s.slot, s.style FROM user_items ui JOIN shop_items s ON s.id = ui.item_id
             WHERE ui.user_id = ? AND ui.is_equipped = 1',
            [$userId]
        );
        return array_column($rows, 'style', 'slot');
    }
}
