<?php

declare(strict_types=1);

namespace Siftly\Controllers;

use Siftly\Core\Validator;
use Siftly\Repositories\DealRepository;
use Siftly\Services\XpService;

/**
 * Deals: the deal finder's results plus hand-added deals. Saving a deal earns 8 points
 * once; marking used or dismissed tidies the list.
 */
final class DealController extends Controller
{
    public const ACTIONS = ['index' => 'GET', 'create' => 'ANY', 'edit' => 'ANY', 'delete' => 'POST', 'save' => 'POST', 'status' => 'POST'];
    private const TABS = ['active' => 'Live', 'saved' => 'Saved', 'expired' => 'Expired & used', 'all' => 'All'];

    private DealRepository $deals;

    public function __construct()
    {
        $this->deals = new DealRepository();
    }

    public function index(): void
    {
        $show = array_key_exists(input('show'), self::TABS) ? input('show') : 'active';
        $q = mb_substr(input('q'), 0, 80);
        $this->render('deals/index', [
            'title' => 'Deals',
            'show' => $show,
            'tabs' => self::TABS,
            'q' => $q,
            'deals' => $this->deals->listForUser($this->userId(), $show, $q),
            'counts' => $this->deals->counts($this->userId()),
        ]);
    }

    public function create(): void
    {
        $data = ['title' => 'Add a deal', 'deal' => null];
        if (!is_post()) {
            $this->render('deals/form', $data);
            return;
        }
        [$v, $values] = $this->validate(false);
        if ($v->fails()) {
            $this->renderWithErrors('deals/form', $data, $v->errors());
            return;
        }
        $this->deals->create($this->userId(), $values + ['status' => 'new']);
        flash('success', 'Deal added. Save it to earn points and keep it handy.');
        redirect(url('deals'));
    }

    public function edit(): void
    {
        $deal = $this->load();
        $data = ['title' => 'Edit deal', 'deal' => $deal];
        if (!is_post()) {
            $this->render('deals/form', $data);
            return;
        }
        [$v, $values] = $this->validate(true);
        if ($v->fails()) {
            $this->renderWithErrors('deals/form', $data, $v->errors());
            return;
        }
        $this->deals->update($this->userId(), (int) $deal['id'], $values);
        flash('success', 'Deal updated.');
        redirect(url('deals'));
    }

    public function delete(): void
    {
        $deal = $this->load();
        $this->deals->delete($this->userId(), (int) $deal['id']);
        flash('success', "Deleted the {$deal['store']} deal.");
        $this->back(url('deals'));
    }

    public function save(): void
    {
        $deal = $this->load();
        $result = (new XpService())->saveDeal($this->userId(), (int) $deal['id']);
        $message = $result['points'] > 0 ? "Saved! +{$result['points']} points." : 'Saved. (This deal already paid out its points.)';
        foreach ($result['achievements'] as $badge) {
            $message .= " New badge: $badge.";
        }
        $s = $result['summary'];
        $this->respond(['xp' => ['points' => $result['points'], 'level' => $s['level'], 'progress' => $s['progress'], 'spendable' => $s['spendable'], 'leveled_up' => $result['leveled_up'], 'achievements' => $result['achievements']]], 'success', $message, url('deals'));
    }

    public function status(): void
    {
        $deal = $this->load();
        $status = input('status');
        if (!in_array($status, ['used', 'dismissed', 'new'], true)) {
            flash('error', "That isn't a status a deal can have.");
            redirect(url('deals'));
        }
        $this->deals->setStatus($this->userId(), (int) $deal['id'], $status);
        $words = ['used' => 'Marked as used. Enjoy the loot.', 'dismissed' => 'Dismissed. Back into the sand it goes.', 'new' => 'Back on the live list.'];
        $this->respond([], 'info', $words[$status], url('deals'));
    }

    private function load(): array
    {
        $id = input_id();
        return $this->owned($this->deals->find($this->userId(), $id), $this->deals->ownerOf($id), 'deal');
    }

    /** @return array{0: Validator, 1: array} */
    private function validate(bool $editing): array
    {
        $v = new Validator($_POST);
        $v->required('store', 'Store')->maxLength('store', 120, 'Store')
          ->required('title', 'What the deal is')->maxLength('title', 190, 'What the deal is')
          ->maxLength('promo_code', 60, 'Promo code')
          ->maxLength('discount_label', 60, 'Discount')
          ->dateTime('expires_at', 'End date');
        if ($editing) {
            $v->required('status', 'Status')->in('status', DealRepository::STATUSES, 'status');
        }
        $code = strtoupper(preg_replace('/\s+/', '', $v->value('promo_code')) ?? '');
        if ($code !== '' && !preg_match('/^[A-Z0-9\-_]+$/', $code)) {
            $v->addError('promo_code', 'Promo codes are letters, numbers and dashes only.');
        }
        return [$v, [
            'store' => $v->value('store'),
            'title' => $v->value('title'),
            'promo_code' => $code,
            'discount_label' => $v->value('discount_label'),
            'expires_at' => $v->value('expires_at') !== '' ? Validator::parseDate($v->value('expires_at')) : null,
            'status' => $v->value('status') ?: 'new',
        ]];
    }
}
