<?php

declare(strict_types=1);

namespace Siftly\Services;

use Siftly\Repositories\DealRepository;
use Siftly\Repositories\EmailRepository;

// pulls an offer out of an email: the promo code, the discount ("25% off", "$10 off",
// "free shipping") and when it ends. just regexes, so it's fast and easy to explain. it only
// calls something a deal if it finds a code or a discount, to keep false alarms down
final class DealDetector
{
    // ['promo_code', 'discount_label', 'expires_at', 'title'], or null if there's no deal
    public static function detect(string $subject, string $body, string $receivedAt): ?array
    {
        $text = $subject . "\n" . $body;

        $code = self::findCode($text);
        $discount = self::findDiscount($text);
        // a bare "code XYZ" is too loose on its own (bounces say "code NXDOMAIN", sign-in mails say
        // "code 482913"), so it only counts when there's a discount in there too
        if ($code !== null && !$code['promo'] && $discount === null) {
            $code = null;
        }
        if ($code === null && $discount === null) {
            return null;
        }

        return [
            'promo_code' => $code['code'] ?? null,
            'discount_label' => $discount,
            'expires_at' => self::findExpiry($text, $receivedAt),
            'title' => self::titleFrom($subject, $discount),
        ];
    }

    // "use code SUNSET25", "promo code: DUNE-20", "code SAVE10 at checkout".
    // promo is true when the wording says it's a shopping code (promo code, coupon, use code...).
    // "with code" doesn't count, bounces say "responded with code NXDOMAIN"
    public static function findCode(string $text): ?array
    {
        if (!preg_match('/\b(promo\s*code|coupon(?:\s*code)?|discount\s*code|voucher(?:\s*code)?|(?:use|enter|apply)\s*code|(?:with\s*)?code)\s*[:\-]?\s*["\']?([A-Z0-9][A-Z0-9\-]{2,19})\b/i', $text, $m)) {
            return null;
        }
        $code = strtoupper($m[2]);
        // a real code has a digit in it or was all caps in the original
        if (!preg_match('/\d/', $code) && $m[2] !== $code) {
            return null;
        }
        return ['code' => $code, 'promo' => !preg_match('/^(with\s*)?code$/i', $m[1])];
    }

    // "25% off", "up to 40% off", "$10 off", "free shipping", "buy one get one"
    public static function findDiscount(string $text): ?string
    {
        if (preg_match('/\b(up to\s+)?(\d{1,2})\s?%\s?off\b/i', $text, $m)) {
            return trim(($m[1] ?? '') . $m[2] . '% off');
        }
        if (preg_match('/\$\s?(\d{1,4})\s?off\b/i', $text, $m)) {
            return '$' . $m[1] . ' off';
        }
        if (preg_match('/\bfree\s+shipping\b/i', $text)) {
            return 'free shipping';
        }
        if (preg_match('/\b(buy one,? get one|bogo)\b/i', $text)) {
            return 'buy one, get one';
        }
        return null;
    }

    // "ends in 3 days", "expires in 6 hours", "ends tonight", "valid until December 5",
    // "expires 2026-12-05". relative ones count from when the email arrived
    public static function findExpiry(string $text, string $receivedAt): ?string
    {
        $base = strtotime($receivedAt) ?: time();

        if (preg_match('/\b(?:ends?|expires?|valid|good)\s+(?:for|in)\s+(\d{1,3})\s+(hour|day|week)s?\b/i', $text, $m)) {
            $seconds = ['hour' => 3600, 'day' => 86400, 'week' => 604800][strtolower($m[2])];
            return date('Y-m-d H:i:s', $base + (int) $m[1] * $seconds);
        }
        if (preg_match('/\b(?:ends?|expires?)\s+(tonight|today|at midnight)\b/i', $text)) {
            return date('Y-m-d 23:59:00', $base);
        }
        if (preg_match('/\b(?:ends?|expires?)\s+tomorrow\b/i', $text)) {
            return date('Y-m-d 23:59:00', $base + 86400);
        }
        if (preg_match('/\b(?:ends?|expires?|valid (?:until|through)|until|through)\s*(?:on\s+)?(\d{4}-\d{2}-\d{2}|(?:jan|feb|mar|apr|may|jun|jul|aug|sep|oct|nov|dec)[a-z]*\.?\s+\d{1,2}(?:,?\s*\d{4})?)/i', $text, $m)) {
            $parsed = strtotime($m[1], $base);
            if ($parsed !== false) {
                // "Dec 5" with no year that's already passed means next year
                if ($parsed < $base - 86400 && !preg_match('/\d{4}/', $m[1])) {
                    $parsed = strtotime('+1 year', $parsed);
                }
                return date('Y-m-d 23:59:00', $parsed);
            }
        }
        return null;
    }

    private static function titleFrom(string $subject, ?string $discount): string
    {
        $title = trim(preg_replace('/\s+/', ' ', $subject));
        if ($title === '' && $discount !== null) {
            $title = ucfirst($discount);
        }
        return mb_substr($title, 0, 190);
    }

    // detect and save. returns the deal id or 0
    public function processEmail(int $userId, array $email): int
    {
        $found = self::detect($email['subject'], $email['body_text'], $email['received_at']);
        if ($found === null) {
            return 0;
        }
        $store = trim($email['sender_name']) !== '' ? $email['sender_name'] : $email['sender_email'];
        $dealId = (new DealRepository())->create($userId, [
            'email_id' => (int) $email['id'],
            'store' => mb_substr($store, 0, 120),
            'title' => $found['title'],
            'promo_code' => $found['promo_code'],
            'discount_label' => $found['discount_label'],
            'expires_at' => $found['expires_at'],
        ]);
        (new EmailRepository())->setFlag($userId, (int) $email['id'], 'is_deal', 1);
        return $dealId;
    }
}
