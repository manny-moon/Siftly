<?php

declare(strict_types=1);

namespace Siftly\Controllers;

use Siftly\Core\Validator;
use Siftly\Mail\DemoSource;
use Siftly\Repositories\AccountRepository;
use Siftly\Repositories\CategoryRepository;
use Siftly\Repositories\DealRepository;
use Siftly\Repositories\EmailRepository;
use Siftly\Repositories\ReminderRepository;
use Siftly\Services\DealDetector;
use Siftly\Services\ImportService;
use Siftly\Services\RuleEngine;
use Siftly\Services\XpService;

/**
 * Inbox: the filtered list, one email's detail page, add/edit/delete,
 * and the actions that earn points (archive, unsubscribe) or tidy up (snooze, read/unread).
 */
final class InboxController extends Controller
{
    public const ACTIONS = [
        'index' => 'GET', 'show' => 'GET', 'create' => 'ANY', 'edit' => 'ANY', 'delete' => 'POST',
        'archive' => 'POST', 'unarchive' => 'POST', 'read' => 'POST', 'unsubscribe' => 'POST',
        'snooze' => 'POST', 'rules' => 'POST', 'sync' => 'POST', 'deal' => 'POST',
    ];

    private const PER_PAGE = 25;
    private const VIEWS = ['inbox' => 'Inbox', 'snoozed' => 'Snoozed', 'archived' => 'Archived', 'all' => 'All mail'];
    private const FLAGS = ['unread' => 'Unread', 'deals' => 'Deals', 'newsletters' => 'Newsletters', 'receipts' => 'Receipts', 'attachments' => 'Attachments'];

    private EmailRepository $emails;

    public function __construct()
    {
        $this->emails = new EmailRepository();
    }

    public function index(): void
    {
        $userId = $this->userId();
        $filters = $this->filtersFromQuery();
        $page = max(1, (int) input('p', '1'));
        $result = $this->emails->search($userId, $filters, $page, self::PER_PAGE);

        $this->render('inbox/index', [
            'title' => self::VIEWS[$filters['view']],
            'filters' => $filters,
            'views' => self::VIEWS,
            'flags' => self::FLAGS,
            'emails' => $result['rows'],
            'total' => $result['total'],
            'page' => $page,
            'pages' => max(1, (int) ceil($result['total'] / self::PER_PAGE)),
            'senders' => $this->emails->senders($userId),
            'categories' => (new CategoryRepository())->allForUser($userId),
            'filtered' => $this->isFiltered($filters),
        ]);
    }

    public function show(): void
    {
        $userId = $this->userId();
        $email = $this->load();
        if ((int) $email['is_read'] === 0) {
            $this->emails->markRead($userId, (int) $email['id']);
            $email['is_read'] = 1;
        }
        $this->render('inbox/show', [
            'title' => $email['subject'],
            'email' => $email,
            'deal' => (new DealRepository())->findByEmail($userId, (int) $email['id']),
            'reminder' => (new ReminderRepository())->openForEmail($userId, (int) $email['id']),
            'categories' => (new CategoryRepository())->allForUser($userId),
        ]);
    }

    public function create(): void
    {
        $userId = $this->userId();
        $data = ['title' => 'Add an email', 'email' => null, 'categories' => (new CategoryRepository())->allForUser($userId)];
        if (!is_post()) {
            $this->render('inbox/form', $data);
            return;
        }
        $v = $this->validate();
        if ($v->fails()) {
            $this->renderWithErrors('inbox/form', $data, $v->errors());
            return;
        }
        $accountId = (new AccountRepository())->ensure($userId, 'import', 'Imported files');
        $result = (new ImportService())->ingest($userId, $accountId, [[
            'uid' => 'manual-' . bin2hex(random_bytes(8)),
            'from_name' => $v->value('sender_name'),
            'from_email' => strtolower($v->value('sender_email')),
            'subject' => $v->value('subject'),
            'body' => $v->value('body_text'),
            'date' => date('Y-m-d H:i:s'),
            'has_attachment' => isset($_POST['has_attachment']),
            'is_newsletter' => isset($_POST['is_newsletter']),
            'is_receipt' => isset($_POST['is_receipt']),
            'category_id' => $this->categoryInput(),
        ]]);
        $extra = $result['deals'] > 0 ? ' Siftly spotted a deal in it, too.' : '';
        flash('success', 'Added to your inbox. Your rules have already had a look at it.' . $extra);
        redirect(url('inbox'));
    }

    public function edit(): void
    {
        $userId = $this->userId();
        $email = $this->load();
        $data = ['title' => 'Edit email', 'email' => $email, 'categories' => (new CategoryRepository())->allForUser($userId)];
        if (!is_post()) {
            $this->render('inbox/form', $data);
            return;
        }
        $v = $this->validate();
        if ($v->fails()) {
            $this->renderWithErrors('inbox/form', $data, $v->errors());
            return;
        }
        $this->emails->update($userId, (int) $email['id'], [
            'sender_name' => $v->value('sender_name'),
            'sender_email' => strtolower($v->value('sender_email')),
            'subject' => $v->value('subject'),
            'body_text' => $v->value('body_text'),
            'category_id' => $this->categoryInput(),
            'has_attachment' => isset($_POST['has_attachment']) ? 1 : 0,
            'is_newsletter' => isset($_POST['is_newsletter']) ? 1 : 0,
            'is_receipt' => isset($_POST['is_receipt']) ? 1 : 0,
            'is_read' => isset($_POST['is_read']) ? 1 : 0,
        ]);
        flash('success', 'Saved. The sand has been rearranged.');
        redirect(url('inbox', ['action' => 'show', 'id' => $email['id']]));
    }

    public function delete(): void
    {
        $email = $this->load();
        $this->emails->delete($this->userId(), (int) $email['id']);
        flash('success', '"' . mb_strimwidth($email['subject'], 0, 60, '…') . '" is gone for good. Points you earned from it stay.');
        redirect(url('inbox'));
    }

    /** The signature action: archive and earn 5 points (once per email). */
    public function archive(): void
    {
        $email = $this->load();
        $result = (new XpService())->archive($this->userId(), (int) $email['id']);
        $message = $result['points'] > 0
            ? "Sifted! +{$result['points']} points."
            : 'Archived. (This one already paid out its points.)';
        if ($result['leveled_up']) {
            $message .= " Level {$result['summary']['level']}!";
        }
        foreach ($result['achievements'] as $badge) {
            $message .= " New badge: $badge.";
        }
        $this->respond(['xp' => $this->xpPayload($result)], 'success', $message, url('inbox'));
    }

    public function unarchive(): void
    {
        $email = $this->load();
        $this->emails->unarchive($this->userId(), (int) $email['id']);
        $this->respond([], 'info', 'Back in the inbox. The points stay yours.', url('inbox', ['view' => 'archived']));
    }

    public function read(): void
    {
        $email = $this->load();
        $read = (int) $email['is_read'] === 0;
        $this->emails->markRead($this->userId(), (int) $email['id'], $read);
        $this->respond(['is_read' => $read], 'info', $read ? 'Marked as read.' : 'Marked as unread.', url('inbox'));
    }

    public function unsubscribe(): void
    {
        $email = $this->load();
        if ((int) $email['is_newsletter'] !== 1) {
            $this->respond([], 'error', "That isn't a newsletter, so there's nothing to unsubscribe from.", url('inbox', ['action' => 'show', 'id' => $email['id']]));
        }
        $result = (new XpService())->unsubscribe($this->userId(), (int) $email['id']);
        // Siftly can't click the sender's real unsubscribe link (we never render email HTML),
        // so it records the decision and reminds the user to finish it in the original email.
        $message = $result['points'] > 0
            ? "Marked as unsubscribed. +{$result['points']} points. Use the sender's own unsubscribe link to make it stick."
            : 'Already marked as unsubscribed.';
        $this->respond(['xp' => $this->xpPayload($result)], 'success', $message, url('inbox', ['action' => 'show', 'id' => $email['id']]));
    }

    public function snooze(): void
    {
        $email = $this->load();
        $when = $this->snoozeTime(input('until'), input('custom'));
        if ($when === null) {
            flash('error', 'Pick when it should come back: a preset, or a date and time in the future.');
            redirect(url('inbox', ['action' => 'show', 'id' => $email['id']]));
        }
        $note = mb_substr(input('note'), 0, 190);
        (new ReminderRepository())->snooze($this->userId(), (int) $email['id'], $when, $note !== '' ? $note : null);
        $this->respond([], 'success', 'Buried in the sand until ' . date('D, M j \a\t g:ia', strtotime($when)) . '. It will dig itself out.', url('inbox'));
    }

    public function rules(): void
    {
        $changed = (new RuleEngine())->applyToInbox($this->userId());
        flash('success', $changed === 0 ? 'Your rules ran. Nothing matched, so nothing moved.' : 'Your rules sorted ' . plural($changed, 'email') . '.');
        $this->back(url('inbox'));
    }

    /** Check the demo mailbox for "new" mail (a fixed pool, deduped by uid). */
    public function sync(): void
    {
        $userId = $this->userId();
        $accounts = new AccountRepository();
        $accountId = $accounts->ensure($userId, 'demo', 'Demo inbox');
        $result = (new ImportService())->fromSource($userId, $accountId, new DemoSource(), (int) config('imap.fetch_limit', 100));
        $accounts->touchSynced($userId, $accountId);
        flash('success', $result['added'] === 0
            ? 'Checked the demo mailbox. Nothing new blew in.'
            : plural($result['added'], 'new email') . ' blew in' . ($result['deals'] ? ', including ' . plural($result['deals'], 'deal') : '') . '.');
        $this->back(url('inbox'));
    }

    /** Run the deal detector on one email by hand. */
    public function deal(): void
    {
        $email = $this->load();
        $id = (new DealDetector())->processEmail($this->userId(), $email);
        flash($id ? 'success' : 'info', $id ? 'Found a deal and pinned it to the Deals page.' : "No promo code or discount in this one. It's just sand.");
        redirect(url('inbox', ['action' => 'show', 'id' => $email['id']]));
    }

    // ----- helpers ----------------------------------------------------------

    private function load(): array
    {
        $id = input_id();
        return $this->owned($this->emails->find($this->userId(), $id), $this->emails->ownerOf($id), 'email');
    }

    private function filtersFromQuery(): array
    {
        $view = input('view', 'inbox');
        $filters = [
            'view' => array_key_exists($view, self::VIEWS) ? $view : 'inbox',
            'q' => mb_substr(input('q'), 0, 100),
            'sender' => filter_var(input('sender'), FILTER_VALIDATE_EMAIL) ? input('sender') : '',
            'from' => Validator::parseDate(input('from')) ? input('from') : '',
            'to' => Validator::parseDate(input('to')) ? input('to') : '',
            'category' => ctype_digit(input('category')) ? (int) input('category') : 0,
        ];
        foreach (array_keys(self::FLAGS) as $flag) {
            $filters[$flag] = input($flag) === '1';
        }
        return $filters;
    }

    private function isFiltered(array $f): bool
    {
        return $f['q'] !== '' || $f['sender'] !== '' || $f['from'] !== '' || $f['to'] !== '' || $f['category'] > 0
            || in_array(true, array_intersect_key($f, self::FLAGS), true);
    }

    private function validate(): Validator
    {
        $v = new Validator($_POST);
        $v->maxLength('sender_name', 120, 'Sender name')
          ->required('sender_email', 'Sender email')->email('sender_email', 'Sender email')->maxLength('sender_email', 190, 'Sender email')
          ->required('subject', 'Subject')->maxLength('subject', 255, 'Subject')
          ->required('body_text', 'Message')->maxLength('body_text', 60000, 'Message');
        $category = $this->categoryInput();
        if (input('category_id') !== '' && ($category === null || !(new CategoryRepository())->belongsTo($this->userId(), $category))) {
            $v->addError('category_id', 'Pick one of your own categories.');
        }
        return $v;
    }

    private function categoryInput(): ?int
    {
        $raw = input('category_id');
        return ctype_digit($raw) && (int) $raw > 0 ? (int) $raw : null;
    }

    /** Snooze presets in plain words, or a custom future date. */
    private function snoozeTime(string $preset, string $custom): ?string
    {
        return match ($preset) {
            'later' => date('Y-m-d H:i:s', strtotime('+3 hours')),
            'tomorrow' => date('Y-m-d 09:00:00', strtotime('tomorrow')),
            'weekend' => date('Y-m-d 10:00:00', strtotime('next saturday')),
            'nextweek' => date('Y-m-d 09:00:00', strtotime('next monday')),
            'custom' => ($d = Validator::parseDate($custom)) !== null && strtotime($d) > time() ? $d : null,
            default => null,
        };
    }

    /** What the front end needs to animate the XP counter and level bar. */
    private function xpPayload(array $result): array
    {
        $s = $result['summary'];
        return [
            'points' => $result['points'],
            'level' => $s['level'],
            'progress' => $s['progress'],
            'spendable' => $s['spendable'],
            'form' => $s['form'],
            'leveled_up' => $result['leveled_up'],
            'form_changed' => $result['form_changed'],
            'achievements' => $result['achievements'],
        ];
    }
}
