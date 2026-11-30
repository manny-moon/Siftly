<?php

declare(strict_types=1);

namespace Siftly\Controllers;

use Siftly\Core\Database;
use Siftly\Core\Validator;
use Siftly\Repositories\AchievementRepository;
use Siftly\Repositories\MonsterRepository;
use Siftly\Repositories\ShopRepository;

/**
 * Monster page: the creature itself, its level, badges, the shop (buy and equip),
 * and renaming / choosing a species.
 */
final class MonsterController extends Controller
{
    public const ACTIONS = ['index' => 'GET', 'rename' => 'POST', 'buy' => 'POST', 'equip' => 'POST'];

    public function index(): void
    {
        $userId = $this->userId();
        $stmt = Database::connection()->prepare(
            "SELECT x.kind, x.points, x.created_at, e.subject, d.store
             FROM xp_events x
             LEFT JOIN emails e ON e.id = x.email_id AND e.user_id = x.user_id
             LEFT JOIN deals d ON d.id = x.deal_id AND d.user_id = x.user_id
             WHERE x.user_id = ? ORDER BY x.created_at DESC, x.id DESC LIMIT 8"
        );
        $stmt->execute([$userId]);

        $this->render('monster/index', [
            'title' => 'Monster',
            'items' => (new ShopRepository())->itemsForUser($userId),
            'badges' => (new AchievementRepository())->allForUser($userId),
            'history' => $stmt->fetchAll(),
        ]);
    }

    public function rename(): void
    {
        $v = new Validator($_POST);
        $v->required('name', 'Name')->maxLength('name', 40, 'Name')
          ->required('species', 'Species')->in('species', MonsterRepository::SPECIES, 'species');
        if ($v->fails()) {
            flash('error', implode(' ', $v->errors()));
            redirect(url('monster'));
        }
        (new MonsterRepository())->update($this->userId(), $v->value('name'), $v->value('species'));
        flash('success', "Say hello to {$v->value('name')} the {$v->value('species')}.");
        redirect(url('monster'));
    }

    public function buy(): void
    {
        $shop = new ShopRepository();
        $item = $shop->findItem(input_id());
        if ($item === null) {
            flash('error', "That item isn't in the shop.");
            redirect(url('monster'));
        }
        if ($shop->owns($this->userId(), (int) $item['id'])) {
            flash('info', "You already own the {$item['name']}.");
            redirect(url('monster'));
        }
        if (!$shop->buy($this->userId(), (int) $item['id'])) {
            flash('error', "Not enough points for the {$item['name']} yet. It costs {$item['price']}. Go sift some mail!");
            redirect(url('monster'));
        }
        $shop->toggleEquip($this->userId(), (int) $item['id']); // wear it straight away
        flash('success', "Bought the {$item['name']} for {$item['price']} points. It's already on.");
        redirect(url('monster'));
    }

    public function equip(): void
    {
        $shop = new ShopRepository();
        $item = $shop->findItem(input_id());
        if ($item === null || !$shop->toggleEquip($this->userId(), (int) $item['id'])) {
            flash('error', "You can only wear things you own.");
        }
        redirect(url('monster'));
    }
}
