<?php

declare(strict_types=1);

namespace Siftly\Controllers;

use Siftly\Core\HttpException;
use Siftly\Core\Validator;
use Siftly\Repositories\CategoryRepository;

/**
 * Categories: create, rename/recolour, and delete a user's own labels.
 * The list and the "add" form share one page; editing has its own small form.
 */
final class CategoryController extends Controller
{
    public const ACTIONS = ['index' => 'GET', 'create' => 'POST', 'edit' => 'ANY', 'delete' => 'POST'];

    private CategoryRepository $categories;

    public function __construct()
    {
        $this->categories = new CategoryRepository();
    }

    public function index(): void
    {
        $this->render('categories/index', ['title' => 'Categories', 'categories' => $this->categories->allForUser($this->userId())]);
    }

    public function create(): void
    {
        $v = $this->validate(0);
        if ($v->fails()) {
            $this->renderWithErrors('categories/index', ['title' => 'Categories', 'categories' => $this->categories->allForUser($this->userId())], $v->errors());
            return;
        }
        $this->categories->create($this->userId(), $v->value('name'), $v->value('color'));
        flash('success', "Made a new pile called \"{$v->value('name')}\".");
        redirect(url('categories'));
    }

    public function edit(): void
    {
        $category = $this->load();
        $data = ['title' => 'Edit category', 'category' => $category];
        if (!is_post()) {
            $this->render('categories/edit', $data);
            return;
        }
        $v = $this->validate((int) $category['id']);
        if ($v->fails()) {
            $this->renderWithErrors('categories/edit', $data, $v->errors());
            return;
        }
        $this->categories->update($this->userId(), (int) $category['id'], $v->value('name'), $v->value('color'));
        flash('success', 'Category saved.');
        redirect(url('categories'));
    }

    public function delete(): void
    {
        $category = $this->load();
        $this->categories->delete($this->userId(), (int) $category['id']);
        flash('success', "\"{$category['name']}\" is gone. Its emails are still here, just uncategorised.");
        redirect(url('categories'));
    }

    private function load(): array
    {
        return $this->categories->find($this->userId(), input_id()) ?? throw HttpException::notFound('category');
    }

    private function validate(int $exceptId): Validator
    {
        $v = new Validator($_POST);
        $v->required('name', 'Name')->maxLength('name', 40, 'Name')
          ->required('color', 'Colour')->in('color', CategoryRepository::COLORS, 'colour');
        if (!$v->fails() && $this->categories->nameTaken($this->userId(), $v->value('name'), $exceptId)) {
            $v->addError('name', 'You already have a category with that name.');
        }
        return $v;
    }
}
