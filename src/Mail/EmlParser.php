<?php

declare(strict_types=1);

namespace Siftly\Mail;

/**
 * EmlParser: turns a raw email (an .eml file, or what IMAP returns) into Siftly's message array.
 *
 * It reads the headers, walks multipart bodies, decodes base64 / quoted-printable,
 * and keeps only plain text. If a message has only HTML, the tags are stripped,
 * because Siftly never renders email HTML (that's how tracking pixels and scripts get in).
 */
final class EmlParser
{
    public static function parse(string $raw, string $fallbackUid = ''): array
    {
        $raw = str_replace("\r\n", "\n", $raw);
        [$headerText, $body] = self::split($raw);
        $headers = self::parseHeaders($headerText);

        [$fromName, $fromEmail] = self::parseAddress($headers['from'] ?? '');
        $date = isset($headers['date']) ? strtotime(preg_replace('/\s*\(.*\)$/', '', $headers['date'])) : false;

        $parts = ['text' => null, 'html' => null, 'attachments' => 0];
        self::walk($headers, $body, $parts);

        $text = $parts['text'] ?? ($parts['html'] !== null ? self::htmlToText($parts['html']) : '');
        $messageId = trim($headers['message-id'] ?? '', " <>\t");

        return [
            'uid' => $messageId !== '' ? mb_substr($messageId, 0, 190) : ($fallbackUid !== '' ? $fallbackUid : 'eml-' . sha1($raw)),
            'from_name' => $fromName,
            'from_email' => $fromEmail !== '' ? $fromEmail : 'unknown@unknown.invalid',
            'subject' => self::decodeHeader($headers['subject'] ?? ''),
            'body' => self::clean($text),
            'date' => date('Y-m-d H:i:s', $date ?: time()),
            'has_attachment' => $parts['attachments'] > 0,
        ];
    }

    /** Split at the first blank line: headers above, body below. */
    private static function split(string $raw): array
    {
        $pos = strpos($raw, "\n\n");
        return $pos === false ? [$raw, ''] : [substr($raw, 0, $pos), substr($raw, $pos + 2)];
    }

    /** Header names lower-cased; folded (indented) lines joined back on. */
    private static function parseHeaders(string $text): array
    {
        $text = preg_replace("/\n[ \t]+/", ' ', $text);
        $headers = [];
        foreach (explode("\n", $text) as $line) {
            if (str_contains($line, ':')) {
                [$name, $value] = explode(':', $line, 2);
                $name = strtolower(trim($name));
                $headers[$name] ??= trim($value); // first one wins (e.g. multiple Received:)
            }
        }
        return $headers;
    }

    /** Recursively collect the first text/plain part, first text/html part, and count attachments. */
    private static function walk(array $headers, string $body, array &$parts, int $depth = 0): void
    {
        if ($depth > 10) {
            return; // a malicious file with endless nesting stops here
        }
        $type = strtolower($headers['content-type'] ?? 'text/plain');
        $disposition = strtolower($headers['content-disposition'] ?? '');

        if (str_starts_with($type, 'multipart/') && preg_match('/boundary="?([^";]+)"?/i', $headers['content-type'], $m)) {
            $chunks = explode('--' . $m[1], $body);
            array_shift($chunks); // preamble
            foreach ($chunks as $chunk) {
                if (str_starts_with($chunk, '--')) {
                    break; // closing boundary
                }
                [$h, $b] = self::split(ltrim($chunk, "\n"));
                self::walk(self::parseHeaders($h), $b, $parts, $depth + 1);
            }
            return;
        }

        if (str_starts_with($disposition, 'attachment') || preg_match('/name=/i', $type)) {
            $parts['attachments']++;
            return;
        }

        $decoded = self::decodeBody($body, strtolower($headers['content-transfer-encoding'] ?? ''), $type);
        if (str_starts_with($type, 'text/plain') && $parts['text'] === null) {
            $parts['text'] = $decoded;
        } elseif (str_starts_with($type, 'text/html') && $parts['html'] === null) {
            $parts['html'] = $decoded;
        }
    }

    private static function decodeBody(string $body, string $encoding, string $type): string
    {
        $body = match ($encoding) {
            'base64' => (string) base64_decode(preg_replace('/\s+/', '', $body)),
            'quoted-printable' => quoted_printable_decode($body),
            default => $body,
        };
        if (preg_match('/charset="?([\w\-]+)"?/i', $type, $m) && strtolower($m[1]) !== 'utf-8') {
            $converted = @mb_convert_encoding($body, 'UTF-8', $m[1]);
            if ($converted !== false) {
                $body = $converted;
            }
        }
        return $body;
    }

    /** "=?UTF-8?B?...?=" encoded words in headers, decoded to UTF-8 text. */
    public static function decodeHeader(string $value): string
    {
        $decoded = function_exists('iconv_mime_decode') ? @iconv_mime_decode($value, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8') : false;
        if ($decoded === false) {
            $decoded = mb_decode_mimeheader($value);
        }
        return trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $decoded) ?? '');
    }

    /** '"Maya Okafor" <maya@mail.test>' => ['Maya Okafor', 'maya@mail.test'] */
    public static function parseAddress(string $value): array
    {
        $value = self::decodeHeader($value);
        if (preg_match('/^(.*)<([^>]+)>/', $value, $m)) {
            $email = strtolower(trim($m[2]));
            $name = trim($m[1], " \"'\t");
        } else {
            $email = strtolower(trim($value, " <>\t"));
            $name = '';
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $email = '';
        }
        return [mb_substr($name, 0, 120), mb_substr($email, 0, 190)];
    }

    /** Last resort for HTML-only mail: drop scripts and styles, strip tags, keep line breaks. */
    public static function htmlToText(string $html): string
    {
        $html = preg_replace('#<(script|style|head)\b[^>]*>.*?</\1>#is', '', $html) ?? '';
        $html = preg_replace('#<(br|/p|/div|/li|/tr|/h\d)\b[^>]*>#i', "\n", $html) ?? '';
        $text = strip_tags($html);
        return html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /** Normalise whitespace, drop control characters, and cap the size. */
    private static function clean(string $text): string
    {
        $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8'); // replaces invalid byte sequences
        $text = preg_replace('/[^\P{C}\n\t]+/u', '', $text) ?? '';
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? '';
        return mb_substr(trim($text), 0, 60000);
    }
}
