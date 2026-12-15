<?php

declare(strict_types=1);

namespace Siftly\Controllers;

use RuntimeException;
use Siftly\Core\Crypto;
use Siftly\Core\HttpException;
use Siftly\Core\Logger;
use Siftly\Core\Validator;
use Siftly\Mail\DemoSource;
use Siftly\Mail\ImapSource;
use Siftly\Repositories\AccountRepository;
use Siftly\Repositories\AuditRepository;
use Siftly\Services\ImportService;

// where mail comes from: the demo mailbox, file import, or real imap with an app password.
// the password gets encrypted before it's stored. if php's imap extension is missing we say so
// instead of crashing
final class ConnectController extends Controller
{
    public const ACTIONS = ['index' => 'GET', 'imap' => 'POST', 'sync' => 'POST', 'delete' => 'POST'];

    private AccountRepository $accounts;

    public function __construct()
    {
        $this->accounts = new AccountRepository();
    }

    public function index(): void
    {
        $this->render('connect/index', $this->viewData());
    }

    public function imap(): void
    {
        $v = new Validator($_POST);
        $v->required('label', 'Name')->maxLength('label', 80, 'Name')
          ->required('host', 'Server')->maxLength('host', 190, 'Server')
          ->required('port', 'Port')->integer('port', 'Port', 1, 65535)
          ->required('username', 'Email address')->email('username', 'Email address')->maxLength('username', 190, 'Email address')
          ->required('app_password', 'App password')->maxLength('app_password', 200, 'App password');
        if ($v->value('host') !== '' && !ImapSource::validHost($v->value('host'))) {
            $v->addError('host', 'Use a server name like imap.gmail.com.');
        }
        if ($v->fails()) {
            $this->renderWithErrors('connect/index', $this->viewData(), $v->errors());
            return;
        }

        try {
            $secret = Crypto::encrypt(str_replace(' ', '', (string) $_POST['app_password']));
        } catch (RuntimeException $e) {
            Logger::error('Encryption failed: ' . $e->getMessage());
            flash('error', "Couldn't encrypt the password, so nothing was saved. Check that storage/ is writable.");
            redirect(url('connect'));
        }

        $id = $this->accounts->saveImap($this->userId(), $v->value('label'), strtolower($v->value('host')), (int) $v->value('port'), strtolower($v->value('username')), $secret);
        (new AuditRepository())->log($this->userId(), 'connect.imap_added', 'Connected ' . $v->value('host') . ' (password stored encrypted).');

        if (!ImapSource::extensionLoaded()) {
            flash('info', 'Saved. Syncing needs the PHP imap extension, which isn\'t installed.');
            redirect(url('connect'));
        }
        $this->syncAccount($this->accounts->find($this->userId(), $id));
    }

    public function sync(): void
    {
        $account = $this->accounts->find($this->userId(), input_id()) ?? throw HttpException::notFound('mailbox');
        $this->syncAccount($account);
    }

    public function delete(): void
    {
        $account = $this->accounts->find($this->userId(), input_id()) ?? throw HttpException::notFound('mailbox');
        if (!$this->accounts->delete($this->userId(), (int) $account['id'])) {
            flash('error', 'Only IMAP mailboxes can be removed.');
            redirect(url('connect'));
        }
        (new AuditRepository())->log($this->userId(), 'connect.imap_removed', 'Disconnected ' . $account['imap_host'] . '.');
        flash('success', "Disconnected {$account['label']}.");
        redirect(url('connect'));
    }

    private function syncAccount(array $account): never
    {
        $userId = $this->userId();
        try {
            $source = match ($account['provider']) {
                'demo' => new DemoSource(),
                'imap' => new ImapSource($account['imap_host'], (int) $account['imap_port'], $account['imap_username'], Crypto::decrypt($account['secret_encrypted'])),
                default => throw new RuntimeException('File imports are synced by uploading a file on the Import page.'),
            };
            $reason = $source->unavailableReason();
            if ($reason !== null) {
                flash('error', $reason);
                redirect(url('connect'));
            }
            $result = (new ImportService())->fromSource($userId, (int) $account['id'], $source, (int) config('imap.fetch_limit', 100));
        } catch (RuntimeException $e) {
            // bad password, no network etc. are normal here, so explain and move on
            Logger::warning('Sync failed for account #' . $account['id'] . ': ' . $e->getMessage());
            flash('error', $e->getMessage());
            redirect(url('connect'));
        }
        $this->accounts->touchSynced($userId, (int) $account['id']);
        flash('success', "Synced {$account['label']}: " . plural($result['added'], 'new email') . ', ' . plural($result['skipped'], 'already here') . ($result['deals'] ? ', ' . plural($result['deals'], 'deal') . ' found' : '') . '.');
        // new mail? go look at it
        redirect(url($result['added'] > 0 ? 'inbox' : 'connect'));
    }

    private function viewData(): array
    {
        return [
            'title' => 'Connect',
            'accounts' => $this->accounts->allForUser($this->userId()),
            'imapReady' => ImapSource::extensionLoaded(),
            'fetchLimit' => (int) config('imap.fetch_limit', 100),
        ];
    }
}
