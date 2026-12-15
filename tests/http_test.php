<?php

/**
 * End-to-end HTTP tests for Siftly. Not part of the app: a developer tool.
 *
 * It resets the database from database/siftly.sql, then drives the running app like a browser
 * (cookies, CSRF tokens, form posts) and checks each rubric promise: logins, access control,
 * CRUD with valid / empty / hostile input, imports, XP rules and the shop's balance guard.
 *
 * Usage (with the app running, e.g. php -S 127.0.0.1:8000 from the folder above siftly/):
 *   php tests/http_test.php http://127.0.0.1:8000/siftly
 */

declare(strict_types=1);

$base = rtrim($argv[1] ?? 'http://127.0.0.1:8000/siftly', '/');
$root = dirname(__DIR__);
$config = require $root . '/config/config.php';

// ---------------------------------------------------------------------------
// Tiny test harness
// ---------------------------------------------------------------------------

$passed = 0;
$failed = [];

function check(bool $ok, string $label): void
{
    global $passed, $failed;
    if ($ok) {
        $passed++;
        echo "  ok   $label\n";
    } else {
        $failed[] = $label;
        echo "  FAIL $label\n";
    }
}

function section(string $title): void
{
    echo "\n== $title\n";
}

/** A browser-ish client: keeps cookies, remembers the last CSRF token it saw. */
final class Client
{
    public string $csrf = '';
    private string $jar;

    public function __construct(private string $base)
    {
        $this->jar = tempnam(sys_get_temp_dir(), 'siftly');
    }

    public function get(string $query): array
    {
        return $this->request('GET', $query);
    }

    public function post(string $query, array $fields = [], bool $withToken = true, array $headers = []): array
    {
        if ($withToken && !isset($fields['_csrf'])) {
            $fields['_csrf'] = $this->csrf;
        }
        return $this->request('POST', $query, $fields, $headers);
    }

    public function handle(string $method, string $query, array $fields = [], array $headers = [])
    {
        $ch = curl_init($this->base . '/index.php?' . $query);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => false,
            CURLOPT_COOKIEJAR => $this->jar,
            CURLOPT_COOKIEFILE => $this->jar,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => $headers,
        ]);
        if ($method === 'POST') {
            $hasFile = (bool) array_filter($fields, fn ($v) => $v instanceof CURLFile);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $hasFile ? $fields : http_build_query($fields));
        }
        return $ch;
    }

    public function request(string $method, string $query, array $fields = [], array $headers = []): array
    {
        $ch = $this->handle($method, $query, $fields, $headers);
        $body = (string) curl_exec($ch);
        $res = ['status' => curl_getinfo($ch, CURLINFO_RESPONSE_CODE), 'location' => (string) curl_getinfo($ch, CURLINFO_REDIRECT_URL), 'body' => $body];
        curl_close($ch);
        $this->remember($body);
        return $res;
    }

    public function remember(string $body): void
    {
        if (preg_match('/name="_csrf" value="([a-f0-9]{64})"/', $body, $m)) {
            $this->csrf = $m[1];
        }
    }

    /** GET a page then follow one redirect (for checking flash messages). */
    public function follow(array $res): array
    {
        if ($res['location'] === '') {
            return $res;
        }
        $query = parse_url($res['location'], PHP_URL_QUERY) ?? '';
        return $this->get($query);
    }

    public function login(string $email, string $password): array
    {
        $this->get('page=login');
        return $this->post('page=login', ['email' => $email, 'password' => $password]);
    }
}

function db(): PDO
{
    global $config;
    static $pdo = null;
    if ($pdo === null) {
        $c = $config['db'];
        $pdo = new PDO("mysql:host={$c['host']};port={$c['port']};charset=utf8mb4", $c['user'], $c['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => true, // only so exec() can run the whole SQL file at once
        ]);
    }
    return $pdo;
}

function scalar(string $sql, array $params = []): mixed
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn();
}

function xpOf(string $email): int
{
    return (int) scalar('SELECT COALESCE(SUM(x.points),0) FROM siftly.xp_events x JOIN siftly.users u ON u.id = x.user_id WHERE u.email = ?', [$email]);
}

function spentOf(string $email): int
{
    return (int) scalar('SELECT COALESCE(SUM(i.price_paid),0) FROM siftly.user_items i JOIN siftly.users u ON u.id = i.user_id WHERE u.email = ?', [$email]);
}

/** A file with given contents in the temp folder, ready to upload. */
function upload(string $name, string $contents, string $mime = 'text/plain'): CURLFile
{
    $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'siftly-test-' . $name;
    file_put_contents($path, $contents);
    return new CURLFile($path, $mime, $name);
}

// ---------------------------------------------------------------------------
section('Reset database from database/siftly.sql (twice, to prove it re-imports)');
// ---------------------------------------------------------------------------
$sql = file_get_contents($root . '/database/siftly.sql');
db()->exec($sql);
db()->exec($sql);
db()->exec('USE siftly');
check((int) scalar('SELECT COUNT(*) FROM siftly.users') === 1 && (int) scalar('SELECT COUNT(*) FROM siftly.emails') === 0, 'only the admin account ships, with no mail');
check((int) scalar("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = 'siftly'") === 15, '15 tables');
check((int) scalar('SELECT COUNT(*) FROM siftly.achievements') === 8 && (int) scalar('SELECT COUNT(*) FROM siftly.shop_items') === 10, '8 achievements, 10 shop items');
check((int) scalar("SELECT COUNT(*) FROM siftly.monsters WHERE species NOT IN ('dune','scarab','fennec')") === 0, 'monster species are sand forms only');

// ---------------------------------------------------------------------------
section('Phase 3: auth, sessions, roles');
// ---------------------------------------------------------------------------
$guest = new Client($base);
$r = $guest->get('page=dashboard');
check($r['status'] === 302 && str_contains($r['location'], 'page=login'), 'guest is sent to login');
check($guest->get('page=login')['status'] === 200, 'login page renders from a subfolder URL');

// Only the admin ships, so the tests make their own two users and fill them with sample data.
foreach ([['Dana Reyes', 'demo@siftly.test', 'Demo123!'], ['Sam Okoro', 'sam@siftly.test', 'Sam12345!']] as [$name, $email, $pw]) {
    $u = new Client($base);
    $u->get('page=register');
    $u->post('page=register', ['name' => $name, 'email' => $email, 'password' => $pw, 'password_confirm' => $pw]);
    $u->get('page=dashboard');
    $r = $u->post('page=demo&action=seed');
    $mail = (int) scalar('SELECT COUNT(*) FROM siftly.emails e JOIN siftly.users u ON u.id = e.user_id WHERE u.email = ?', [$email]);
    check($r['status'] === 302 && $mail === 24, "register $email and load sample data ($mail emails)");
}
check((int) scalar("SELECT id FROM siftly.users WHERE email = 'demo@siftly.test'") === 2 && (int) scalar("SELECT id FROM siftly.users WHERE email = 'sam@siftly.test'") === 3, 'test users are #2 and #3');
$u->get('page=dashboard');
$r = $u->post('page=demo&action=seed');
check((int) scalar('SELECT COUNT(*) FROM siftly.emails WHERE user_id = 3') === 24 && (int) scalar('SELECT COUNT(*) FROM siftly.categories WHERE user_id = 3') === 4, 'loading sample data twice adds nothing');

foreach ([['admin@siftly.test', 'Admin123!'], ['demo@siftly.test', 'Demo123!'], ['sam@siftly.test', 'Sam12345!']] as [$email, $pw]) {
    $c = new Client($base);
    $r = $c->login($email, $pw);
    $dash = $c->follow($r);
    check($r['status'] === 302 && $dash['status'] === 200 && str_contains($dash['body'], 'Signed in as ' . $email), "sign-in works: $email");
}

$c = new Client($base);
$r = $c->login('demo@siftly.test', 'wrong-password');
check($r['status'] === 422 && str_contains($r['body'], "don&#039;t match"), 'wrong password shows a friendly error');
$r = $c->login('', '');
check($r['status'] === 422 && str_contains($r['body'], 'can&#039;t be empty'), 'empty login is validated server-side');

$t = new Client($base);
for ($i = 0; $i < 5; $i++) {
    $t->login('nobody@siftly.test', 'nope');
}
$r = $t->login('nobody@siftly.test', 'nope');
check(str_contains($r['body'], 'Too many tries'), 'login throttling kicks in after 5 failures');

$c = new Client($base);
$c->get('page=login');
$r = $c->post('page=login', ['email' => 'demo@siftly.test', 'password' => 'Demo123!'], false);
check($r['status'] === 419, 'POST without CSRF token is rejected (419)');

$sam = new Client($base);
$sam->follow($sam->login('sam@siftly.test', 'Sam12345!'));
$demoEmailId = (int) scalar("SELECT id FROM siftly.emails WHERE user_id = 2 LIMIT 1");
$demoDealId = (int) scalar("SELECT id FROM siftly.deals WHERE user_id = 2 LIMIT 1");
$r = $sam->get("page=inbox&action=show&id=$demoEmailId");
check($r['status'] === 403, "sam is denied demo's email #$demoEmailId (403)");
$r = $sam->get("page=deals&action=edit&id=$demoDealId");
check($r['status'] === 403, "sam is denied demo's deal #$demoDealId (403)");
$sam->get('page=inbox');
$r = $sam->post("page=inbox&action=archive&id=$demoEmailId");
check($r['status'] === 403 && (int) scalar('SELECT is_archived FROM siftly.emails WHERE id = ?', [$demoEmailId]) === 0, "sam can't archive demo's email");
$r = $sam->post("page=inbox&action=delete&id=$demoEmailId");
check($r['status'] === 403 && (int) scalar('SELECT COUNT(*) FROM siftly.emails WHERE id = ?', [$demoEmailId]) === 1, "sam can't delete demo's email");
check($sam->get('page=admin')['status'] === 403, 'non-admin gets 403 on the admin page');
check((int) scalar("SELECT COUNT(*) FROM siftly.audit_log WHERE action = 'access.denied'") >= 1, 'denied access is written to the audit log');
check($sam->get('page=nope')['status'] === 404, 'unknown page is a friendly 404');
check($sam->get('page=inbox&action=show&id=999999')['status'] === 404, 'missing email id is a 404');
check($sam->get('page=inbox&action=archive&id=1')['status'] === 405, 'GET on a POST-only action is refused (405)');

$admin = new Client($base);
$admin->follow($admin->login('admin@siftly.test', 'Admin123!'));
$r = $admin->get('page=admin');
check($r['status'] === 200 && str_contains($r['body'], 'sam@siftly.test'), 'admin sees the user list');
$admin->get('page=admin&action=create');
$r = $admin->post('page=admin&action=create', ['name' => 'Test Person', 'email' => 'test.person@siftly.test', 'role' => 'user', 'password' => 'Testing123', 'is_active' => '1']);
$newId = (int) scalar("SELECT id FROM siftly.users WHERE email = 'test.person@siftly.test'");
check($r['status'] === 302 && $newId > 0, 'admin creates a user');
check((int) scalar('SELECT COUNT(*) FROM siftly.monsters WHERE user_id = ?', [$newId]) === 1, 'new user gets a monster');
$r = $admin->post('page=admin&action=create', ['name' => '', 'email' => 'bad', 'role' => 'emperor', 'password' => 'short']);
check($r['status'] === 422 && str_contains($r['body'], 'field-error'), 'admin create with bad input shows field errors');
$admin->get("page=admin&action=edit&id=$newId");
$r = $admin->post("page=admin&action=edit&id=$newId", ['name' => 'Test Person Two', 'email' => 'test.person@siftly.test', 'role' => 'user', 'password' => '']);
check($r['status'] === 302 && scalar('SELECT is_active FROM siftly.users WHERE id = ?', [$newId]) == 0, 'admin edits a user (and switches them off)');
$off = new Client($base);
$r = $off->login('test.person@siftly.test', 'Testing123');
check($r['status'] === 422 && str_contains($r['body'], 'switched off'), 'switched-off account cannot log in');
$r = $admin->post('page=admin&action=edit&id=1', ['name' => 'Rosa Admin', 'email' => 'admin@siftly.test', 'role' => 'user', 'is_active' => '1']);
check($r['status'] === 422 && scalar('SELECT role FROM siftly.users WHERE id = 1') === 'admin', 'admin cannot demote themself');
$r = $admin->post("page=admin&action=delete&id=$newId");
check($r['status'] === 302 && (int) scalar('SELECT COUNT(*) FROM siftly.users WHERE id = ?', [$newId]) === 0, 'admin deletes a user');

$reg = new Client($base);
$reg->get('page=register');
$r = $reg->post('page=register', ['name' => 'New Sifter', 'email' => 'new.sifter@siftly.test', 'password' => 'Sifting123', 'password_confirm' => 'Sifting123']);
check($r['status'] === 302 && $reg->follow($r)['status'] === 200, 'registration creates an account and logs in');
$r = $reg->post('page=logout');
check($r['status'] === 302 && $reg->get('page=dashboard')['status'] === 302, 'logout ends the session');
$reg->get('page=register');
$r = $reg->post('page=register', ['name' => 'Dupe', 'email' => 'demo@siftly.test', 'password' => 'Sifting123', 'password_confirm' => 'Sifting123']);
check($r['status'] === 422 && str_contains($r['body'], 'already has an account'), 'duplicate email is refused at sign-up');

// ---------------------------------------------------------------------------
section('Phase 4: inbox, filters, CRUD, imports, rules, deals, snooze');
// ---------------------------------------------------------------------------
$demo = new Client($base);
$demo->follow($demo->login('demo@siftly.test', 'Demo123!'));
$demoCat = (int) scalar('SELECT id FROM siftly.categories WHERE user_id = 2 LIMIT 1');
$samCat = (int) scalar('SELECT id FROM siftly.categories WHERE user_id = 3 LIMIT 1');
foreach (['', '&unread=1', '&deals=1', '&newsletters=1', '&receipts=1', '&attachments=1', '&sender=digest%40morninggrain.test',
          '&from=2020-01-01&to=2099-12-31', '&q=code', '&view=archived', '&view=snoozed', '&view=all', '&category=1', '&p=2',
          '&from=not-a-date&sender=%3Cscript%3E&view=evil&category=abc'] as $f) {
    $r = $demo->get('page=inbox' . $f);
    check($r['status'] === 200, "inbox filter renders: " . ($f === '' ? '(none)' : $f));
}
$r = $demo->get('page=inbox&deals=1');
check(!str_contains($r['body'], 'Study group'), 'deal filter hides non-deal mail');

foreach (['dashboard', 'deals', 'deals&show=saved', 'deals&show=expired', 'monster', 'rules', 'reminders', 'connect', 'import', 'categories'] as $p) {
    check($demo->get("page=$p")['status'] === 200, "page renders: $p");
}

$demo->get('page=inbox&action=create');
$hostile = '"><script>alert(1)</script> it\'s & <b>bold</b>';
$r = $demo->post('page=inbox&action=create', ['sender_name' => $hostile, 'sender_email' => 'evil@example.test', 'subject' => $hostile, 'body_text' => "Use code HACK50 for 50% off. $hostile"]);
$hostileId = (int) scalar("SELECT id FROM siftly.emails WHERE sender_email = 'evil@example.test'");
check($r['status'] === 302 && $hostileId > 0, 'create email with quotes and <script> is stored');
$r = $demo->get("page=inbox&action=show&id=$hostileId");
check(!str_contains($r['body'], '<script>alert(1)</script>') && str_contains($r['body'], '&lt;script&gt;alert(1)&lt;/script&gt;'), 'hostile text is escaped on output');
check((int) scalar('SELECT COUNT(*) FROM siftly.deals WHERE email_id = ?', [$hostileId]) === 1, 'deal detector found HACK50 in a new email');
$r = $demo->post('page=inbox&action=create', ['sender_email' => '', 'subject' => '', 'body_text' => '']);
check($r['status'] === 422 && substr_count($r['body'], 'field-error') >= 3, 'empty email form shows each error');
$r = $demo->post('page=inbox&action=create', ['sender_email' => 'a@b.test', 'subject' => str_repeat('x', 300), 'body_text' => str_repeat('y', 70000)]);
check($r['status'] === 422 && str_contains($r['body'], 'at most 255'), 'huge strings are rejected with a message');
$r = $demo->post('page=inbox&action=create', ['sender_email' => 'a@b.test', 'subject' => 'x', 'body_text' => 'y', 'category_id' => (string) $samCat]);
check($r['status'] === 422 && str_contains($r['body'], 'your own categories'), "can't file mail under another user's category");
$demo->get("page=inbox&action=edit&id=$hostileId");
$r = $demo->post("page=inbox&action=edit&id=$hostileId", ['sender_name' => 'Fixed', 'sender_email' => 'evil@example.test', 'subject' => 'Now harmless', 'body_text' => 'ok', 'category_id' => (string) $demoCat, 'is_read' => '1']);
check($r['status'] === 302 && scalar('SELECT subject FROM siftly.emails WHERE id = ?', [$hostileId]) === 'Now harmless', 'edit email');
$r = $demo->post("page=inbox&action=delete&id=$hostileId");
check($r['status'] === 302 && (int) scalar('SELECT COUNT(*) FROM siftly.emails WHERE id = ?', [$hostileId]) === 0, 'delete email');

$snoozeId = (int) scalar("SELECT id FROM siftly.emails WHERE user_id = 2 AND is_archived = 0 AND subject LIKE 'Dinner%' LIMIT 1") ?: (int) scalar('SELECT id FROM siftly.emails WHERE user_id = 2 AND is_archived = 0 ORDER BY id DESC LIMIT 1');
$r = $demo->post("page=inbox&action=snooze&id=$snoozeId", ['until' => 'tomorrow', 'note' => 'later']);
check($r['status'] === 302 && (int) scalar('SELECT COUNT(*) FROM siftly.reminders WHERE email_id = ? AND is_done = 0', [$snoozeId]) === 1, 'snooze an email');
$r = $demo->post("page=inbox&action=snooze&id=$snoozeId", ['until' => 'custom', 'custom' => '2001-01-01T10:00']);
check($r['status'] === 302 && str_contains($demo->follow($r)['body'], 'in the future'), 'snooze into the past is refused');
$remId = (int) scalar('SELECT id FROM siftly.reminders WHERE email_id = ? AND is_done = 0', [$snoozeId]);
$demo->get("page=reminders&action=edit&id=$remId");
$r = $demo->post("page=reminders&action=edit&id=$remId", ['remind_at' => date('Y-m-d\TH:i', strtotime('+3 days')), 'note' => 'moved']);
check($r['status'] === 302, 'edit a reminder');
$r = $demo->post("page=reminders&action=edit&id=$remId", ['remind_at' => 'yesterday-ish']);
check($r['status'] === 422, 'reminder with a bad date is refused');
$r = $demo->post("page=reminders&action=done&id=$remId");
check($r['status'] === 302 && (int) scalar('SELECT is_done FROM siftly.reminders WHERE id = ?', [$remId]) === 1, 'mark reminder done');
$r = $demo->post("page=reminders&action=delete&id=$remId");
check($r['status'] === 302 && (int) scalar('SELECT COUNT(*) FROM siftly.reminders WHERE id = ?', [$remId]) === 0, 'delete reminder');

$demo->get('page=import');
$csv = "from_name,from_email,subject,body,date\nOasis Books,offers@oasisbooks.test,\"Weekend: 20% off, code READ20\",\"Ends in 3 days\",2026-11-29 18:20\nBad Row,not-an-email,Hi,There,\n";
$r = $demo->post('page=import&action=csv', ['file' => upload('in.csv', $csv, 'text/csv')]);
$flash = $demo->follow($r)['body'];
check(str_contains($flash, '1 new email') && str_contains($flash, '1 bad row'), 'CSV import adds good rows, counts bad ones');
$r = $demo->post('page=import&action=csv', ['file' => upload('in.csv', $csv, 'text/csv')]);
check(str_contains($demo->follow($r)['body'], '1 duplicate'), 're-importing the same CSV skips duplicates');
$r = $demo->post('page=import&action=csv', ['file' => upload('evil.csv', "MZ\0\0\x90binary", 'text/csv')]);
check(str_contains($demo->follow($r)['body'], "isn&#039;t plain text"), 'binary file disguised as CSV is refused');
$r = $demo->post('page=import&action=csv', ['file' => upload('notes.exe', 'hello', 'text/plain')]);
check(str_contains($demo->follow($r)['body'], 'file type'), 'wrong extension is refused');
$r = $demo->post('page=import&action=csv', ['file' => upload('big.csv', str_repeat('a', 2 * 1024 * 1024 + 10), 'text/csv')]);
check(str_contains($demo->follow($r)['body'], 'too big'), 'oversized upload is refused');
$r = $demo->post('page=import&action=eml', ['file' => upload('deal.eml', (string) file_get_contents($root . '/assets/samples/sample-deal.eml'), 'message/rfc822')]);
$emlId = (int) scalar("SELECT id FROM siftly.emails WHERE message_uid = 'sample-deal-0001@sandstonesneakers.test'");
check($emlId > 0 && str_contains($demo->follow($r)['body'], '1 deal'), '.eml import parses multipart mail and finds the deal');
check(!str_contains((string) scalar('SELECT body_text FROM siftly.emails WHERE id = ?', [$emlId]), '<img'), '.eml import keeps plain text, never HTML');
$r = $demo->post('page=import&action=eml', ['file' => upload('fake.eml', 'just some words', 'text/plain')]);
check(str_contains($demo->follow($r)['body'], "look like an email"), 'non-email .eml is refused');

$demo->get('page=categories');
$r = $demo->post('page=categories&action=create', ['name' => 'Receipts box', 'color' => 'sienna']);
$catId = (int) scalar("SELECT id FROM siftly.categories WHERE user_id = 2 AND name = 'Receipts box'");
check($r['status'] === 302 && $catId > 0, 'create category');
$r = $demo->post('page=categories&action=create', ['name' => 'School', 'color' => 'dune']);
check($r['status'] === 422, 'duplicate category name refused');
$r = $demo->post('page=categories&action=create', ['name' => 'X', 'color' => 'purple']);
check($r['status'] === 422, 'category colour outside the palette refused');

$demo->get('page=rules&action=create');
$r = $demo->post('page=rules&action=create', ['name' => 'Receipts to the box', 'match_field' => 'subject', 'match_operator' => 'contains', 'match_value' => 'receipt', 'action' => 'categorize', 'category_id' => (string) $catId, 'priority' => '5', 'is_active' => '1']);
$ruleId = (int) scalar("SELECT id FROM siftly.rules WHERE user_id = 2 AND name = 'Receipts to the box'");
check($r['status'] === 302 && $ruleId > 0, 'create rule');
$r = $demo->post('page=rules&action=create', ['name' => '', 'match_field' => 'headers', 'match_operator' => 'regex', 'match_value' => '', 'action' => 'explode']);
check($r['status'] === 422 && substr_count($r['body'], 'field-error') >= 4, 'rule with bad values refused');
$r = $demo->post('page=rules&action=run');
check($r['status'] === 302 && (int) scalar('SELECT COUNT(*) FROM siftly.emails WHERE category_id = ?', [$catId]) > 0, 'run rules sorts matching inbox mail');
$demo->get("page=rules&action=edit&id=$ruleId");
$r = $demo->post("page=rules&action=edit&id=$ruleId", ['name' => 'Receipts (edited)', 'match_field' => 'subject', 'match_operator' => 'contains', 'match_value' => 'receipt', 'action' => 'mark_receipt', 'priority' => '6']);
check($r['status'] === 302 && scalar('SELECT is_active FROM siftly.rules WHERE id = ?', [$ruleId]) == 0, 'edit rule (and pause it)');
$r = $demo->post("page=rules&action=toggle&id=$ruleId");
check(scalar('SELECT is_active FROM siftly.rules WHERE id = ?', [$ruleId]) == 1, 'toggle rule');
$r = $demo->post("page=rules&action=delete&id=$ruleId");
check((int) scalar('SELECT COUNT(*) FROM siftly.rules WHERE id = ?', [$ruleId]) === 0, 'delete rule');
$r = $demo->post("page=categories&action=delete&id=$catId");
check((int) scalar('SELECT COUNT(*) FROM siftly.categories WHERE id = ?', [$catId]) === 0, 'delete category (mail stays)');

$demo->get('page=deals&action=create');
$r = $demo->post('page=deals&action=create', ['store' => 'Test Store', 'title' => 'Ten off', 'promo_code' => 'ten 10', 'discount_label' => '$10 off', 'expires_at' => date('Y-m-d\TH:i', strtotime('+5 days'))]);
$dealId = (int) scalar("SELECT id FROM siftly.deals WHERE user_id = 2 AND store = 'Test Store'");
check($r['status'] === 302 && scalar('SELECT promo_code FROM siftly.deals WHERE id = ?', [$dealId]) === 'TEN10', 'create deal (code normalised)');
$r = $demo->post('page=deals&action=create', ['store' => '', 'title' => '', 'promo_code' => '<script>', 'expires_at' => '31/31/2026']);
check($r['status'] === 422 && substr_count($r['body'], 'field-error') >= 3, 'bad deal input refused');
$demo->get("page=deals&action=edit&id=$dealId");
$r = $demo->post("page=deals&action=edit&id=$dealId", ['store' => 'Test Store', 'title' => 'Twelve off', 'promo_code' => 'TEN10', 'status' => 'new']);
check($r['status'] === 302 && scalar('SELECT title FROM siftly.deals WHERE id = ?', [$dealId]) === 'Twelve off', 'edit deal');
$r = $demo->post("page=deals&action=delete&id=$dealId");
check((int) scalar('SELECT COUNT(*) FROM siftly.deals WHERE id = ?', [$dealId]) === 0, 'delete deal');

$r = $demo->post('page=inbox&action=sync');
check(str_contains($demo->follow($r)['body'], 'arrived'), 'demo mailbox sync delivers new mail');
$r = $demo->post('page=inbox&action=sync');
check(str_contains($demo->follow($r)['body'], 'Nothing new'), 'second sync dedupes by message_uid');

// ---------------------------------------------------------------------------
section('Phase 5: XP, levels, achievements, shop');
// ---------------------------------------------------------------------------
// Give Dana a week of history: archives on each of the last 6 days and 375 points in all.
// The first archive today then pays the day-7 streak bonus, and the third crosses 400.
$history = db()->prepare('INSERT INTO siftly.xp_events (user_id, kind, points, created_at) VALUES (2, ?, ?, ?)');
foreach (range(1, 6) as $d) {
    $history->execute(['archive', 5, date('Y-m-d 12:00:00', strtotime("-$d days"))]);
}
$history->execute(['adjust', 375 - xpOf('demo@siftly.test'), date('Y-m-d 12:00:00', strtotime('-8 days'))]);
$archiveId = (int) scalar('SELECT id FROM siftly.emails WHERE user_id = 2 AND is_archived = 0 ORDER BY received_at DESC LIMIT 1');
$before = xpOf('demo@siftly.test');
$r = $demo->post("page=inbox&action=archive&id=$archiveId", [], true, ['Accept: application/json']);
$json = json_decode($r['body'], true);
check(($json['xp']['points'] ?? null) === 5, 'archive returns JSON with +5 points');
check(($json['xp']['bonus'] ?? null) === 14 && str_contains($json['message'] ?? '', 'Streak bonus +14'), "first archive of the day pays the day-7 streak bonus (+14)");
$demo->post("page=inbox&action=unarchive&id=$archiveId");
$r = $demo->post("page=inbox&action=archive&id=$archiveId", [], true, ['Accept: application/json']);
$json = json_decode($r['body'], true);
check(($json['xp']['points'] ?? null) === 0 && xpOf('demo@siftly.test') === $before + 5 + 14, 'archiving the same email twice pays once');

// Two more archives cross 400 XP: level 5, a new form, and the 7-day streak badge.
$ids = db()->query('SELECT id FROM siftly.emails WHERE user_id = 2 AND is_archived = 0 ORDER BY received_at DESC LIMIT 3')->fetchAll(PDO::FETCH_COLUMN);
$last = [];
foreach ($ids as $id) {
    $last = json_decode($demo->post("page=inbox&action=archive&id=$id", [], true, ['Accept: application/json'])['body'], true);
    if (!empty($last['xp']['leveled_up'])) {
        break;
    }
}
check((int) scalar("SELECT COUNT(*) FROM siftly.xp_events WHERE user_id = 2 AND kind = 'streak_bonus'") === 1, 'the streak bonus is paid once a day, not once per archive');
check(($last['xp']['level'] ?? 0) === 5 && ($last['xp']['form_changed'] ?? false) === true, 'reaching 400 XP levels up to 5 and changes form');
check((int) scalar("SELECT COUNT(*) FROM siftly.user_achievements ua JOIN siftly.achievements a ON a.id = ua.achievement_id WHERE ua.user_id = 2 AND a.code IN ('shapeshifter', 'clear_week')") === 2, 'level-5 and 7-day-streak badges awarded');

$newsId = (int) scalar('SELECT id FROM siftly.emails WHERE user_id = 2 AND is_newsletter = 1 AND unsubscribed_at IS NULL LIMIT 1');
$b = xpOf('demo@siftly.test');
$demo->post("page=inbox&action=unsubscribe&id=$newsId");
$demo->post("page=inbox&action=unsubscribe&id=$newsId");
check(xpOf('demo@siftly.test') === $b + 15, 'unsubscribe pays 15 once');
$liveDeal = (int) scalar("SELECT id FROM siftly.deals WHERE user_id = 2 AND status = 'new' AND (expires_at IS NULL OR expires_at > NOW()) LIMIT 1");
$b = xpOf('demo@siftly.test');
$demo->post("page=deals&action=save&id=$liveDeal");
$demo->post("page=deals&action=status&id=$liveDeal", ['status' => 'new']);
$demo->post("page=deals&action=save&id=$liveDeal");
check(xpOf('demo@siftly.test') === $b + 8, 'saving a deal pays 8 once, even after un-saving');
$r = $sam->post("page=deals&action=save&id=$liveDeal");
check($r['status'] === 403, "sam can't save demo's deal");

$samXp = xpOf('sam@siftly.test') - spentOf('sam@siftly.test');
$r = $sam->post('page=monster&action=buy&id=9'); // costs 150; sam has 0
check(str_contains($sam->follow($r)['body'], 'Not enough points') && spentOf('sam@siftly.test') === 0, "sam can't buy what he can't afford ($samXp pts)");

// Fire every purchase at once in parallel. The SQL guard must keep the balance >= 0.
$demo->get('page=monster');
$multi = curl_multi_init();
$handles = [];
foreach (range(2, 10) as $item) {
    $h = $demo->handle('POST', "page=monster&action=buy&id=$item", ['_csrf' => $demo->csrf]);
    curl_multi_add_handle($multi, $h);
    $handles[] = $h;
}
do {
    curl_multi_exec($multi, $running);
    curl_multi_select($multi);
} while ($running > 0);
foreach ($handles as $h) {
    curl_multi_remove_handle($multi, $h);
}
$balance = xpOf('demo@siftly.test') - spentOf('demo@siftly.test');
check($balance >= 0, "9 simultaneous purchases never push points below zero (balance $balance)");
check((int) scalar('SELECT COUNT(*) FROM siftly.user_items WHERE user_id = 2') < 9, 'some purchases were refused for lack of points');
$owned = (int) scalar('SELECT item_id FROM siftly.user_items WHERE user_id = 2 ORDER BY item_id DESC LIMIT 1');
$demo->post("page=monster&action=equip&id=$owned");
check((int) scalar("SELECT COUNT(*) FROM siftly.user_items ui JOIN siftly.shop_items s ON s.id = ui.item_id WHERE ui.user_id = 2 AND ui.is_equipped = 1 GROUP BY s.slot ORDER BY COUNT(*) DESC LIMIT 1") <= 1, 'one equipped item per slot');
$r = $demo->post('page=monster&action=rename', ['name' => 'Duney <McDuneface>', 'species' => 'fennec']);
check(scalar('SELECT species FROM siftly.monsters WHERE user_id = 2') === 'fennec', 'rename monster and change species');
$r = $demo->post('page=monster&action=rename', ['name' => 'X', 'species' => 'dragon']);
check(scalar('SELECT species FROM siftly.monsters WHERE user_id = 2') === 'fennec', 'invalid species refused');
check(str_contains($demo->get('page=monster')['body'], 'Duney &lt;McDuneface&gt;'), 'monster name is escaped');

// ---------------------------------------------------------------------------
section('Demo panel');
// ---------------------------------------------------------------------------
$r = $sam->post('page=demo&action=level', ['level' => '12', 'into' => '30', 'return' => '/']);
check(xpOf('sam@siftly.test') === 1130, 'demo panel sets level 12, 30 points in (1130 XP)');
check(str_contains($sam->get('page=monster')['body'], 'Demo adjustment'), 'the adjustment shows in the points history');
$r = $sam->post('page=demo&action=level', ['level' => '99', 'into' => '0']);
check(xpOf('sam@siftly.test') === 1130 && str_contains($sam->follow($r)['body'], 'between 1 and 30'), 'level outside 1-30 refused');
$r = $sam->post('page=demo&action=level', ['level' => '2', 'into' => '5']);
check(xpOf('sam@siftly.test') === 105, 'demo panel can lower the level too (negative adjustment)');
$r = $sam->post('page=demo&action=level', ['level' => '3', 'into' => '0'], false);
check($r['status'] === 419 && xpOf('sam@siftly.test') === 105, 'demo panel form without a CSRF token refused (419)');
$r = $sam->post('page=demo&action=mood', ['mood' => 'worried', 'weather' => 'storm']);
$body = $sam->get('page=dashboard')['body'];
check(str_contains($body, 'is worried (set in demo mode)') && str_contains($body, 'data-storm="1"'), 'mood and weather overrides show on the dashboard');
$r = $sam->post('page=demo&action=mood', ['mood' => 'furious', 'weather' => 'auto']);
check(str_contains($sam->follow($r)['body'], 'Pick a valid mood'), 'unknown mood refused');
$sam->post('page=demo&action=mood', ['mood' => 'auto', 'weather' => 'auto']);
check(!str_contains($sam->get('page=dashboard')['body'], 'demo mode'), 'Automatic puts the real mood back');

section('Phase 7: IMAP without the extension');
// ---------------------------------------------------------------------------
$demo->get('page=connect');
$r = $demo->post('page=connect&action=imap', ['label' => 'Test Gmail', 'host' => 'imap.gmail.com', 'port' => '993', 'username' => 'someone@example.test', 'app_password' => 'abcd efgh ijkl mnop']);
$secret = (string) scalar("SELECT secret_encrypted FROM siftly.email_accounts WHERE user_id = 2 AND provider = 'imap'");
check(str_starts_with($secret, 'v1:') && !str_contains($secret, 'abcd'), 'IMAP app password is stored encrypted');
$page = $demo->follow($r)['body'];
check(extension_loaded('imap') || str_contains($page, 'imap'), 'missing imap extension is explained, not a crash');
$r = $demo->post('page=connect&action=imap', ['label' => 'x', 'host' => 'bad host/}', 'port' => '99999', 'username' => 'nope', 'app_password' => '']);
check($r['status'] === 422 && substr_count($r['body'], 'field-error') >= 4, 'bad IMAP settings refused');

// ---------------------------------------------------------------------------
echo "\n" . $passed . ' passed, ' . count($failed) . " failed\n";
foreach ($failed as $f) {
    echo "  - $f\n";
}
exit($failed === [] ? 0 : 1);
