<?php

declare(strict_types=1);

namespace Siftly\Mail;

use RuntimeException;

// reads the newest messages from a real mailbox (e.g. gmail). needs php's imap extension, which
// a lot of installs don't have, so unavailableReason() says that instead of crashing. opens the
// mailbox read-only and fetches with FT_PEEK so we never mark anything as read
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

    // hostnames only (letters, digits, dots, dashes) so nothing weird gets into the mailbox string
    public static function validHost(string $host): bool
    {
        return (bool) preg_match('/^(?=.{1,190}$)[a-z0-9]([a-z0-9\-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9\-]*[a-z0-9])?)+$/i', $host);
    }

    public function unavailableReason(): ?string
    {
        if (!self::extensionLoaded()) {
            return "PHP's imap extension isn't installed. Enable extension=imap in php.ini, or import files instead.";
        }
        if (!self::validHost($this->host)) {
            return "Invalid server name. For Gmail use imap.gmail.com.";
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
        // @ because imap_open warns on a bad password, we turn that into a clear message below
        $stream = @imap_open($mailbox, $this->username, $this->password, OP_READONLY, 1);
        if ($stream === false) {
            $error = imap_last_error() ?: 'unknown error';
            imap_errors(); // clear the queue so PHP doesn't print it at shutdown
            throw new RuntimeException(
                'Could not sign in to ' . $this->host . '. Gmail needs an app password. Server said: ' . $error
            );
        }

        try {
            $count = imap_num_msg($stream);
            $messages = [];
            for ($i = $count; $i >= 1 && count($messages) < $limit; $i--) {
                $uid = imap_uid($stream, $i);
                $raw = imap_fetchheader($stream, $i, FT_PREFETCHTEXT) . imap_body($stream, $i, FT_PEEK);
                $message = EmlParser::parse($raw, 'imap-' . $this->host . '-' . $uid);
                // prefer the server uid, message-ids are sometimes missing or reused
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
