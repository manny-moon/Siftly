<?php

declare(strict_types=1);

namespace Siftly\Controllers;

use Siftly\Core\HttpException;
use Siftly\Core\Validator;
use Siftly\Repositories\CategoryRepository;
use Siftly\Repositories\RuleRepository;
use Siftly\Services\RuleEngine;

/**
 * Rules: full CRUD for "if this, then that" sorting rules, an on/off switch,
 * and a button to run them over the inbox right now.
 */
final class RuleController extends Controller
{
    public const ACTIONS = ['index' => 'GET', 'create' => 'ANY', 'edit' => 'ANY', 'delete' => 'POST', 'toggle' => 'POST', 'run' => 'POST'];

    private RuleRepository $rules;

    public function __construct()
    {
        $this->rules = new RuleRepository();
    }

    public function index(): void
    {
        $this->render('rules/index', ['title' => 'Rules', 'rules' => $this->rules->allForUser($this->userId())]);
    }

    public function create(): void
    {
        $data = ['title' => 'New rule', 'rule' => null, 'categories' => (new CategoryRepository())->allForUser($this->userId())];
        if (!is_post()) {
            $this->render('rules/form', $data);
            return;
        }
        [$v, $values] = $this->validate();
        if ($v->fails()) {
            $this->renderWithErrors('rules/form', $data, $v->errors());
            return;
        }
        $this->rules->create($this->userId(), $values);
        flash('success', 'Rule saved. It runs on new mail automatically, or hit "Run rules now".');
        redirect(url('rules'));
    }

    public function edit(): void
    {
        $rule = $this->load();
        $data = ['title' => 'Edit rule', 'rule' => $rule, 'categories' => (new CategoryRepository())->allForUser($this->userId())];
        if (!is_post()) {
            $this->render('rules/form', $data);
            return;
        }
        [$v, $values] = $this->validate();
        if ($v->fails()) {
            $this->renderWithErrors('rules/form', $data, $v->errors());
            return;
        }
        $this->rules->update($this->userId(), (int) $rule['id'], $values);
        flash('success', 'Rule updated.');
        redirect(url('rules'));
    }

    public function delete(): void
    {
        $rule = $this->load();
        $this->rules->delete($this->userId(), (int) $rule['id']);
        flash('success', "Deleted \"{$rule['name']}\". Mail it already sorted stays where it is.");
        redirect(url('rules'));
    }

    public function toggle(): void
    {
        $rule = $this->load();
        $this->rules->toggle($this->userId(), (int) $rule['id']);
        flash('info', (int) $rule['is_active'] === 1 ? "Paused \"{$rule['name']}\"." : "Switched \"{$rule['name']}\" back on.");
        redirect(url('rules'));
    }

    public function run(): void
    {
        $changed = (new RuleEngine())->applyToInbox($this->userId());
        flash('success', $changed === 0 ? 'Rules ran. Nothing in the inbox matched.' : 'Rules sorted ' . plural($changed, 'email') . '.');
        redirect(url('rules'));
    }

    private function load(): array
    {
        return $this->rules->find($this->userId(), input_id()) ?? throw HttpException::notFound('rule');
    }

    /** @return array{0: Validator, 1: array} */
    private function validate(): array
    {
        $v = new Validator($_POST);
        $v->required('name', 'Name')->maxLength('name', 80, 'Name')
          ->required('match_field', 'Field')->in('match_field', RuleRepository::FIELDS, 'field')
          ->required('match_operator', 'Match type')->in('match_operator', RuleRepository::OPERATORS, 'match type')
          ->required('match_value', 'Text to match')->maxLength('match_value', 190, 'Text to match')
          ->required('action', 'Action')->in('action', RuleRepository::ACTIONS, 'action')
          ->integer('priority', 'Priority', 1, 999);

        $categoryId = ctype_digit(input('category_id')) && (int) input('category_id') > 0 ? (int) input('category_id') : null;
        if ($v->value('action') === 'categorize') {
            if ($categoryId === null) {
                $v->addError('category_id', 'Pick the category this rule should file mail under.');
            } elseif (!(new CategoryRepository())->belongsTo($this->userId(), $categoryId)) {
                $v->addError('category_id', 'Pick one of your own categories.');
            }
        } else {
            $categoryId = null;
        }

        return [$v, [
            'name' => $v->value('name'),
            'match_field' => $v->value('match_field'),
            'match_operator' => $v->value('match_operator'),
            'match_value' => $v->value('match_value'),
            'action' => $v->value('action'),
            'category_id' => $categoryId,
            'priority' => $v->value('priority') !== '' ? (int) $v->value('priority') : 100,
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ]];
    }
}
