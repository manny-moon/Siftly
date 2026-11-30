<?php

declare(strict_types=1);

namespace Siftly\Mail;

use RuntimeException;

/**
 * ImapSource: reads the newest messages from a real mailbox over IMAP (e.g. Gmail).
 *
 * Needs PHP's imap extension, which many installs don't have. unavailableReason()
 * says so in plain words instead of letting a missing function crash the page.
 * Opens the mailbox read-only and fetches with FT_PEEK, so Siftly never marks mail as read.
 */
final class ImapSource implements EmailSource
{
    public function __construct(
        private string $host,
        private int $port,
        private string $username,
        private string $password,
    ) {
    }

    public static function extensionLoaded(): bool
    {
        return extension_loaded('imap') && function_exists('imap_open');
    }

    /** Hostnames only (letters, digits, dots, dashes), so nothing odd ends up in the mailbox string. */
    public static function validHost(string $host): bool
    {
        return (bool) preg_match('/^(?=.{1,190}$)[a-z0-9]([a-z0-9\-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9\-]*[a-z0-9])?)+$/i', $host);
    }

    public function unavailableReason(): ?string
    {
        if (!self::extensionLoaded()) {
            return "This PHP install doesn't have the IMAP extension, so Siftly can't talk to a real mailbox. "
                . 'Everything else works. You can import CSV or .eml files instead, or turn on extension=imap in php.ini and restart Apache.';
        }
        if (!self::validHost($this->host)) {
            return "That server name doesn't look right. For Gmail it's imap.gmail.com.";
        }
        return null;
    }

    public function fetch(int $limit): array
    {
        $reason = $this->unavailableReason();
        if ($reason !== null) {
            throw new RuntimeException($reason);
        }

        imap_timeout(IMAP_OPENTIMEOUT, 15);
        imap_timeout(IMAP_READTIMEOUT, 20);
        $mailbox = sprintf('{%s:%d/imap/ssl/novalidate-cert}INBOX', $this->host, $this->port);
        // @ because imap_open warns on bad passwords; we turn that into a clear message below.
        $stream = @imap_open($mailbox, $this->username, $this->password, OP_READONLY, 1);
        if ($stream === false) {
            $error = imap_last_error() ?: 'unknown error';
            imap_errors(); // clear the queue so PHP doesn't print it at shutdown
            throw new RuntimeException(
                'Could not sign in to ' . $this->host . '. For Gmail, use an app password (Google Account > Security > App passwords), not your normal password. Server said: ' . $error
            );
        }

        try {
            $count = imap_num_msg($stream);
            $messages = [];
            for ($i = $count; $i >= 1 && count($messages) < $limit; $i--) {
                $uid = imap_uid($stream, $i);
                $raw = imap_fetchheader($stream, $i, FT_PREFETCHTEXT) . imap_body($stream, $i, FT_PEEK);
                $message = EmlParser::parse($raw, 'imap-' . $this->host . '-' . $uid);
                // Prefer the server UID: Message-IDs are sometimes missing or reused.
                $message['uid'] = 'imap-' . $this->host . '-' . $this->username . '-' . $uid;
                $messages[] = $message;
            }
            return $messages;
        } finally {
            imap_errors();
            imap_close($stream);
        }
    }
}
