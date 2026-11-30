<?php

declare(strict_types=1);

namespace Siftly\Mail;

/**
 * Anything that can hand Siftly a batch of messages: the demo inbox or a real IMAP mailbox.
 *
 * Each message is an array:
 *   uid (string, unique per mailbox), from_name, from_email, subject,
 *   body (plain text), date ('Y-m-d H:i:s'), has_attachment (bool)
 */
interface EmailSource
{
    /** Is this source usable right now? Returns null if yes, or a friendly reason if not. */
    public function unavailableReason(): ?string;

    /** @return array<int, array> the most recent messages, newest first, at most $limit */
    public function fetch(int $limit): array;
}
