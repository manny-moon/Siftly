<?php

declare(strict_types=1);

namespace Siftly\Mail;

// anything that can hand us messages: the demo mailbox or real imap. each message is an array:
// uid (unique per mailbox), from_name, from_email, subject, body (plain text),
// date ('Y-m-d H:i:s'), has_attachment
interface EmailSource
{
    // null if it's usable, otherwise a reason we can show
    public function unavailableReason(): ?string;

    // newest first, at most $limit
    public function fetch(int $limit): array;
}
