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

/**
 * Connect an inbox: the demo mailbox (always available), file import, or a real IMAP
 * mailbox using an app password. The password is encrypted with AES-256-GCM before it
 * is stored, and Siftly explains clearly when PHP's imap extension is missing.
 */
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
            $v->addError('host', 'Use a server name like imap.gmail.com (letters, numbers, dots and dashes).');
        }
        if ($v->fails()) {
            $this->renderWithErrors('connect/index', $this->viewData(), $v->errors());
            return;
        }

        try {
            $secret = Crypto::encrypt(str_replace(' ', '', (string) $_POST['app_password']));
        } catch (RuntimeException $e) {
            Logger::error('Encryption failed: ' . $e->getMessage());
            flash('error', "Siftly couldn't lock away the password safely, so it didn't save it. Make sure the storage folder is writable.");
            redirect(url('connect'));
        }

        $id = $this->accounts->createImap($this->userId(), $v->value('label'), strtolower($v->value('host')), (int) $v->value('port'), strtolower($v->value('username')), $secret);
        (new AuditRepository())->log($this->userId(), 'connect.imap_added', 'Connected ' . $v->value('host') . ' (password stored encrypted).');

        if (!ImapSource::extensionLoaded()) {
            flash('info', 'Saved, with the password encrypted. Syncing needs the PHP imap extension, which this server lacks. Everything else still works.');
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
            flash('error', 'Only connected IMAP mailboxes can be removed. The demo and import mailboxes stay.');
            redirect(url('connect'));
        }
        (new AuditRepository())->log($this->userId(), 'connect.imap_removed', 'Disconnected ' . $account['imap_host'] . '.');
        flash('success', "Disconnected {$account['label']} and deleted its stored password. Mail already imported stays.");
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
            // IMAP and decryption problems are expected (bad password, no network): explain and carry on.
            Logger::warning('Sync failed for account #' . $account['id'] . ': ' . $e->getMessage());
            flash('error', $e->getMessage());
            redirect(url('connect'));
        }
        $this->accounts->touchSynced($userId, (int) $account['id']);
        flash('success', "Synced {$account['label']}: " . plural($result['added'], 'new email') . ', ' . plural($result['skipped'], 'already here') . ($result['deals'] ? ', ' . plural($result['deals'], 'deal') . ' found' : '') . '.');
        redirect(url('connect'));
    }

    private function viewData(): array
    {
        return [
            'title' => 'Connect an inbox',
            'accounts' => $this->accounts->allForUser($this->userId()),
            'imapReady' => ImapSource::extensionLoaded(),
            'fetchLimit' => (int) config('imap.fetch_limit', 100),
        ];
    }
}
