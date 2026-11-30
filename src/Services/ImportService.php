<?php

declare(strict_types=1);

namespace Siftly\Services;

use Siftly\Core\HttpException;
use Siftly\Mail\EmailSource;
use Siftly\Mail\EmlParser;
use Siftly\Repositories\EmailRepository;
use Siftly\Repositories\RuleRepository;

/**
 * ImportService: the one pipeline every new message goes through, whatever its source
 * (demo, CSV, .eml, IMAP): store it (skipping duplicates by message_uid), run the
 * user's rules on it, then run the deal detector on it.
 */
final class ImportService
{
    public const MAX_CSV_ROWS = 500;

    /** @return array{added: int, skipped: int, deals: int, invalid: int} */
    public function ingest(int $userId, ?int $accountId, array $messages): array
    {
        $emails = new EmailRepository();
        $rules = new RuleEngine();
        $detector = new DealDetector();
        $activeRules = (new RuleRepository())->activeForUser($userId);
        $result = ['added' => 0, 'skipped' => 0, 'deals' => 0, 'invalid' => 0];

        foreach ($messages as $message) {
            $id = $emails->insertMessage($userId, $accountId, $message);
            if ($id === 0) {
                $result['skipped']++;
                continue;
            }
            $result['added']++;
            $row = $emails->find($userId, $id);
            $rules->applyToEmail($userId, $row, $activeRules);
            if ($detector->processEmail($userId, $row) > 0) {
                $result['deals']++;
            }
        }
        return $result;
    }

    public function fromSource(int $userId, int $accountId, EmailSource $source, int $limit): array
    {
        return $this->ingest($userId, $accountId, $source->fetch($limit));
    }

    /**
     * Check an uploaded file before reading it: no upload error, a real upload,
     * not too big, the right extension, and a text-like type sniffed from the content.
     */
    public static function validateUpload(array $file, array $extensions, int $maxBytes): string
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_NO_FILE) {
            throw new HttpException(422, 'Pick a file to import first.');
        }
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE || ($file['size'] ?? 0) > $maxBytes) {
            throw new HttpException(422, 'That file is too big. The limit is ' . round($maxBytes / 1048576, 1) . ' MB.');
        }
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '')) {
            throw new HttpException(422, "The upload didn't arrive in one piece. Try again.");
        }
        $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($ext, $extensions, true)) {
            throw new HttpException(422, 'That file type isn\'t supported here. Use a .' . implode(' or .', $extensions) . ' file.');
        }
        // Sniff the real type from the bytes; a renamed .exe won't pass as text.
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) ?: '';
        $textLike = str_starts_with($mime, 'text/') || in_array($mime, ['message/rfc822', 'application/csv', 'application/vnd.ms-excel', 'application/octet-stream'], true);
        $sample = (string) file_get_contents($file['tmp_name'], false, null, 0, 8192);
        if (!$textLike || str_contains($sample, "\0")) {
            throw new HttpException(422, "That file isn't plain text, so we can't read it as mail.");
        }
        return $file['tmp_name'];
    }

    /**
     * Read a CSV export. The first row must be headers; recognised columns:
     * from_name, from_email (or sender), subject, body, date, has_attachment.
     * @return array{messages: array, invalid: int}
     */
    public function parseCsv(string $path): array
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw new HttpException(422, "We couldn't open that file.");
        }
        $header = fgetcsv($handle, 0, ',', '"', '\\');
        if (!is_array($header)) {
            fclose($handle);
            throw new HttpException(422, 'That CSV is empty.');
        }
        $header = array_map(fn ($h) => strtolower(trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $h))), $header);
        $aliases = ['sender' => 'from_email', 'from' => 'from_email', 'email' => 'from_email', 'name' => 'from_name',
                    'received_at' => 'date', 'text' => 'body', 'attachment' => 'has_attachment'];
        $header = array_map(fn ($h) => $aliases[$h] ?? $h, $header);
        if (!in_array('from_email', $header, true) || !in_array('subject', $header, true)) {
            fclose($handle);
            throw new HttpException(422, 'The CSV needs at least "from_email" and "subject" columns in the first row.');
        }

        $messages = [];
        $invalid = 0;
        while (($cols = fgetcsv($handle, 0, ',', '"', '\\')) !== false && count($messages) < self::MAX_CSV_ROWS) {
            if ($cols === [null]) {
                continue; // blank line
            }
            $row = [];
            foreach ($header as $i => $key) {
                $row[$key] = trim((string) ($cols[$i] ?? ''));
            }
            $email = strtolower($row['from_email'] ?? '');
            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || ($row['subject'] ?? '') === '') {
                $invalid++;
                continue;
            }
            $time = !empty($row['date']) ? strtotime($row['date']) : false;
            $date = date('Y-m-d H:i:s', $time ?: time());
            $body = mb_substr($row['body'] ?? '', 0, 60000);
            $messages[] = [
                'uid' => 'csv-' . sha1($email . '|' . $row['subject'] . '|' . $date . '|' . $body),
                'from_name' => mb_substr($row['from_name'] ?? '', 0, 120),
                'from_email' => $email,
                'subject' => mb_substr($row['subject'], 0, 255),
                'body' => $body,
                'date' => $date,
                'has_attachment' => in_array(strtolower($row['has_attachment'] ?? ''), ['1', 'yes', 'true', 'y'], true),
            ];
        }
        fclose($handle);
        return ['messages' => $messages, 'invalid' => $invalid];
    }

    public function parseEml(string $path): array
    {
        $raw = (string) file_get_contents($path);
        if (trim($raw) === '' || !preg_match('/^(from|subject|date|message-id|received|return-path|mime-version):/im', $raw)) {
            throw new HttpException(422, "That doesn't look like an email file. An .eml starts with headers like From: and Subject:.");
        }
        return EmlParser::parse($raw);
    }
}
