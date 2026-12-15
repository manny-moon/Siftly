<?php

declare(strict_types=1);

namespace Siftly\Services;

use Siftly\Repositories\AccountRepository;
use Siftly\Repositories\CategoryRepository;
use Siftly\Repositories\RuleRepository;

/**
 * SampleData: fills a fresh account with categories, rules and a batch of fictional mail,
 * for demos and testing. The mail goes through ImportService::ingest like any other import,
 * so the rules and the deal detector really run. Safe to run twice: categories and rules are
 * matched by name and each email has a fixed uid, so nothing is duplicated.
 */
final class SampleData
{
    private const CATEGORIES = [
        'School' => 'oasis',
        'Shopping' => 'ochre',
        'Friends' => 'rose',
        'Travel' => 'sienna',
    ];

    /** name, field, operator, value, action, category (or null) */
    private const RULES = [
        ['Campus mail to School', 'sender', 'contains', 'campus.test', 'categorize', 'School'],
        ['Bookstore and sales to Shopping', 'sender', 'contains', 'oasisbooks', 'categorize', 'Shopping'],
        ['Classmates to Friends', 'sender', 'contains', '@mail.test', 'categorize', 'Friends'],
        ['Trips to Travel', 'sender', 'contains', 'caravantravel', 'categorize', 'Travel'],
        ['Receipts', 'subject', 'contains', 'receipt', 'mark_receipt', null],
        ['Newsletters', 'body', 'contains', 'unsubscribe', 'mark_newsletter', null],
    ];

    /** name, email, subject, body, hours ago, attachment, already read */
    private const MAIL = [
        ['Oasis Books', 'offers@oasisbooks.test', 'Weekend reads: 20% off with code READ20', "Pick any two paperbacks and take 20% off with code READ20.\n\nOffer ends in 3 days.", 3, false, false],
        ['Oasis Books', 'offers@oasisbooks.test', 'Flash sale: free shipping today', "Free shipping on every order today only. Use code SHIPFREE at checkout.\n\nEnds tonight at midnight.", 20, false, false],
        ['Caravan Travel', 'trips@caravantravel.test', 'Weekend escape: $40 off desert cabins', "Two nights under the stars. Take \$40 off any cabin with code STARRY40.\n\nOffer ends in 5 days.", 30, false, false],
        ['Caravan Travel', 'trips@caravantravel.test', 'Your trip is coming up', "Check-in opens Friday at 3pm. Bring layers, the desert gets cold.", 90, false, true],
        ['The Morning Grain', 'digest@morninggrain.test', 'Your briefing: camels, comets and coffee', "Three stories worth your time.\n\nYou're receiving this because you subscribed. Unsubscribe any time.", 6, false, false],
        ['The Morning Grain', 'digest@morninggrain.test', 'Your briefing: the dunes are moving', "Scientists clocked a dune moving 20 metres a year.\n\nUnsubscribe any time.", 30, false, false],
        ['The Morning Grain', 'digest@morninggrain.test', 'Your briefing: soup season', "Everything you need to know about soup.\n\nUnsubscribe any time.", 54, false, true],
        ['Dev Weekly', 'news@devweekly.test', 'Issue 212: databases without tears', "This week: indexes, transactions and why you should never build SQL from strings.\n\nUnsubscribe at the bottom of this email.", 12, false, false],
        ['Dev Weekly', 'news@devweekly.test', 'Issue 211: the humble foreign key', "Foreign keys keep your data honest.\n\nUnsubscribe at any time.", 180, false, true],
        ['Campus Bursar', 'bursar@campus.test', 'Receipt: printing credit top-up', "We received your payment of \$10.00 for printing credit.\nReceipt number: B55120", 8, true, false],
        ['Campus Bursar', 'bursar@campus.test', 'Receipt: parking permit', "Thanks for your payment of \$45.00. Your permit is attached.\nReceipt number: B55407", 100, true, true],
        ['Registrar', 'registrar@campus.test', 'Final exam schedule posted', "The final exam schedule is now on the portal. Check your times and rooms.", 14, false, false],
        ['Prof. Alvarez', 'alvarez@campus.test', 'Re: project presentation order', "Presentations are on Tuesday. Every team member speaks. See you there.", 4, false, false],
        ['Maya Okafor', 'maya.okafor@mail.test', 'Did you finish the ER diagram?', "Hey! Did you finish the ER diagram for the project? Mine has 15 tables and I am scared.\n\n- Maya", 2, false, false],
        ['Priya Raman', 'priya.r@mail.test', 'Lab partner?', "Want to pair up for the database lab on Friday? I'll bring snacks.", 26, false, false],
        ['Jordan Lee', 'jordan.lee@mail.test', 'Study group at 6?', "We are in the library, third floor. Bring your laptop.", 5, false, true],
        ['Trailhead', 'notify@trailhead.test', 'Jordan tagged you in a photo', "Jordan tagged you in \"golden hour at the overlook\".\n\nOpen the app to see it.", 40, false, false],
        ['City Transit', 'noreply@citytransit.test', 'Monthly bus pass renewal receipt', "Your monthly student pass has been renewed. Amount: \$42.00", 70, true, false],
        ['Pixel Print', 'hello@pixelprint.test', '48 hours only: 25% off posters', "Decorate your dorm. Take 25% off with code WALLS25.\n\nSale ends in 2 days. Unsubscribe any time.", 16, false, false],
        ['Bean There', 'rewards@beanthere.test', 'Your free coffee is waiting', "You have a free drink reward. Show this email at the counter before it expires on Friday.", 48, false, false],
        ['Security Team', 'security@campus.test', 'New sign-in to your account', "We noticed a new sign-in from a laptop. If this was you, no action is needed.", 9, false, false],
        ['Sam Rivera', 'sam.rivera@mail.test', 'Are you coming Saturday?', "Movie night at my place. Bring snacks.", 60, false, true],
        ['Oasis Books', 'offers@oasisbooks.test', 'Your order has shipped', "Your order is on its way. Tracking number: OB-88121.", 120, false, true],
        ['Pixel Print', 'hello@pixelprint.test', 'Welcome to Pixel Print', "Thanks for joining. Unsubscribe any time.", 200, false, true],
    ];

    /** @return array{emails: int, deals: int, categories: int, rules: int} */
    public function load(int $userId): array
    {
        $categories = new CategoryRepository();
        $made = ['categories' => 0, 'rules' => 0];

        $ids = [];
        foreach (self::CATEGORIES as $name => $color) {
            if ($categories->nameTaken($userId, $name)) {
                foreach ($categories->allForUser($userId) as $c) {
                    if ($c['name'] === $name) {
                        $ids[$name] = (int) $c['id'];
                    }
                }
                continue;
            }
            $ids[$name] = $categories->create($userId, $name, $color);
            $made['categories']++;
        }

        $rules = new RuleRepository();
        $have = array_column($rules->allForUser($userId), 'name');
        foreach (self::RULES as $i => [$name, $field, $operator, $value, $action, $category]) {
            if (in_array($name, $have, true)) {
                continue;
            }
            $rules->create($userId, [
                'name' => $name, 'match_field' => $field, 'match_operator' => $operator, 'match_value' => $value,
                'action' => $action, 'category_id' => $category !== null ? $ids[$category] : null,
                'priority' => 10 + $i, 'is_active' => 1,
            ]);
            $made['rules']++;
        }

        $now = time();
        $messages = [];
        foreach (self::MAIL as $i => [$name, $email, $subject, $body, $hoursAgo, $attachment, $read]) {
            $messages[] = [
                'uid' => 'sample-' . ($i + 1),
                'from_name' => $name,
                'from_email' => $email,
                'subject' => $subject,
                'body' => $body,
                'date' => date('Y-m-d H:i:s', $now - $hoursAgo * 3600),
                'has_attachment' => $attachment,
                'is_read' => $read,
            ];
        }
        $accountId = (new AccountRepository())->ensure($userId, 'demo', 'Demo inbox');
        $result = (new ImportService())->ingest($userId, $accountId, $messages);

        return ['emails' => $result['added'], 'deals' => $result['deals']] + $made;
    }
}
