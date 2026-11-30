<?php

declare(strict_types=1);

namespace Siftly\Controllers;

use Siftly\Core\HttpException;
use Siftly\Core\Validator;
use Siftly\Repositories\ReminderRepository;

/**
 * Snoozed mail: list reminders, change when one comes back, mark done, or unsnooze.
 * (Reminders are created from an email's page with the Snooze form.)
 */
final class ReminderController extends Controller
{
    public const ACTIONS = ['index' => 'GET', 'edit' => 'ANY', 'done' => 'POST', 'delete' => 'POST'];

    private ReminderRepository $reminders;

    public function __construct()
    {
        $this->reminders = new ReminderRepository();
    }

    public function index(): void
    {
        $showDone = input('done') === '1';
        $this->render('reminders/index', [
            'title' => 'Snoozed',
            'reminders' => $this->reminders->listForUser($this->userId(), $showDone),
            'showDone' => $showDone,
        ]);
    }

    public function edit(): void
    {
        $reminder = $this->load();
        $data = ['title' => 'Change reminder', 'reminder' => $reminder];
        if (!is_post()) {
            $this->render('reminders/edit', $data);
            return;
        }
        $v = new Validator($_POST);
        $v->required('remind_at', 'Time')->dateTime('remind_at', 'Time')->future('remind_at', 'Time')
          ->maxLength('note', 190, 'Note');
        if ($v->fails()) {
            $this->renderWithErrors('reminders/edit', $data, $v->errors());
            return;
        }
        $note = $v->value('note');
        $this->reminders->update($this->userId(), (int) $reminder['id'], Validator::parseDate($v->value('remind_at')), $note !== '' ? $note : null);
        flash('success', 'Reminder moved.');
        redirect(url('reminders'));
    }

    public function done(): void
    {
        $reminder = $this->load();
        $this->reminders->markDone($this->userId(), (int) $reminder['id']);
        flash('success', 'Done. One less thing buried in the sand.');
        $this->back(url('reminders'));
    }

    public function delete(): void
    {
        $reminder = $this->load();
        $this->reminders->delete($this->userId(), (int) $reminder['id']);
        flash('success', 'Unsnoozed. "' . mb_strimwidth($reminder['subject'], 0, 50, '…') . '" is back in the inbox.');
        redirect(url('reminders'));
    }

    private function load(): array
    {
        return $this->reminders->find($this->userId(), input_id()) ?? throw HttpException::notFound('reminder');
    }
}
