<?php

declare(strict_types=1);

namespace Siftly\Mail;

/**
 * DemoSource: the default mailbox. The seeded mail is already in the database, so
 * "checking" the demo inbox delivers a few fresh, fictional messages from this pool.
 * Each has a fixed uid, so syncing twice never duplicates them.
 */
final class DemoSource implements EmailSource
{
    public function unavailableReason(): ?string
    {
        return null; // always works: no extension, no network, no credentials
    }

    public function fetch(int $limit): array
    {
        $now = time();
        $messages = [];
        foreach (self::POOL as $i => [$name, $email, $subject, $body, $attachment]) {
            $messages[] = [
                'uid' => 'demo-pool-' . ($i + 1),
                'from_name' => $name,
                'from_email' => $email,
                'subject' => $subject,
                'body' => $body,
                'date' => date('Y-m-d H:i:s', $now - $i * 420),
                'has_attachment' => $attachment,
            ];
        }
        return array_slice($messages, 0, $limit);
    }

    private const POOL = [
        ['Oasis Books', 'offers@oasisbooks.test', 'Midnight sale: 30% off every paperback', "Hi there,\n\nNight owls only: 30% off every paperback with code NIGHTOWL30.\n\nEnds tomorrow at midnight.\n\nOasis Books", false],
        ['The Morning Grain', 'digest@morninggrain.test', 'Your briefing: the dunes are moving (literally)', "Good morning.\n\nScientists clocked a dune moving 20 metres a year. Also: soup.\n\nYou're receiving this because you subscribed. Unsubscribe any time.", false],
        ['Maya Okafor', 'maya.okafor@mail.test', 'Did you finish the ER diagram?', "Hey! Did you finish the ER diagram for the project? Mine has 15 tables and I am scared.\n\n- Maya", false],
        ['Caravan Travel', 'trips@caravantravel.test', 'Weekend escape: $40 off desert cabins', "Two nights under the stars. Take \$40 off any cabin with code STARRY40.\n\nOffer ends in 5 days.\n\nCaravan Travel", false],
        ['Campus Bursar', 'bursar@campus.test', 'Receipt: printing credit top-up', "We received your payment of \$10.00 for printing credit.\nReceipt number: B55120\n\nThe receipt is attached.", true],
        ['Trailhead', 'notify@trailhead.test', 'Jordan tagged you in a photo', "Jordan tagged you in \"golden hour at the overlook\".\n\nOpen the app to see it.", false],
    ];
}
