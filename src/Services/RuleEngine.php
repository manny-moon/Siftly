<?php

declare(strict_types=1);

namespace Siftly\Services;

use Siftly\Repositories\EmailRepository;
use Siftly\Repositories\RuleRepository;

/**
 * RuleEngine: applies a user's rules to emails.
 *
 * A rule is "if <field> <operator> <value>, then <action>". Rules run in priority order
 * (lowest number first) and every matching rule applies. Matching is case-insensitive.
 * Archiving by rule earns no points on purpose: points are for cleanup you do yourself.
 */
final class RuleEngine
{
    private EmailRepository $emails;
    private RuleRepository $rules;

    public function __construct()
    {
        $this->emails = new EmailRepository();
        $this->rules = new RuleRepository();
    }

    /** Pure check, no database: does this rule match this email? */
    public static function matches(array $rule, array $email): bool
    {
        $haystack = match ($rule['match_field']) {
            'sender' => ($email['sender_name'] ?? '') . ' <' . ($email['sender_email'] ?? '') . '>',
            'subject' => $email['subject'] ?? '',
            'body' => $email['body_text'] ?? '',
            default => '',
        };
        $haystack = mb_strtolower($haystack);
        $needle = mb_strtolower(trim((string) $rule['match_value']));
        if ($needle === '') {
            return false;
        }

        // For "sender equals/ends with" compare against the address itself, which is what people mean.
        if ($rule['match_field'] === 'sender' && in_array($rule['match_operator'], ['equals', 'ends_with', 'starts_with'], true)) {
            $haystack = mb_strtolower($email['sender_email'] ?? '');
        }

        return match ($rule['match_operator']) {
            'contains' => str_contains($haystack, $needle),
            'equals' => $haystack === $needle,
            'starts_with' => str_starts_with($haystack, $needle),
            'ends_with' => str_ends_with($haystack, $needle),
            default => false,
        };
    }

    /**
     * Apply all active rules to one email. Returns the number of rules that matched.
     * $rules can be passed in to avoid re-loading them for every email in a batch.
     */
    public function applyToEmail(int $userId, array $email, ?array $rules = null): int
    {
        $rules ??= $this->rules->activeForUser($userId);
        $matched = 0;
        foreach ($rules as $rule) {
            if (!self::matches($rule, $email)) {
                continue;
            }
            $this->perform($userId, (int) $email['id'], $rule);
            $this->rules->countApplied($userId, (int) $rule['id'], 1);
            $matched++;
        }
        return $matched;
    }

    /** "Run my rules now" over everything in the inbox. Returns how many emails changed. */
    public function applyToInbox(int $userId): int
    {
        $rules = $this->rules->activeForUser($userId);
        if ($rules === []) {
            return 0;
        }
        $touched = 0;
        foreach ($this->emails->inboxForRules($userId) as $email) {
            if ($this->applyToEmail($userId, $email, $rules) > 0) {
                $touched++;
            }
        }
        return $touched;
    }

    private function perform(int $userId, int $emailId, array $rule): void
    {
        match ($rule['action']) {
            'categorize' => $rule['category_id'] !== null
                ? $this->emails->setFlag($userId, $emailId, 'category_id', (int) $rule['category_id'])
                : null,
            'archive' => $this->emails->archive($userId, $emailId),
            'mark_read' => $this->emails->markRead($userId, $emailId),
            'mark_newsletter' => $this->emails->setFlag($userId, $emailId, 'is_newsletter', 1),
            'mark_receipt' => $this->emails->setFlag($userId, $emailId, 'is_receipt', 1),
            default => null,
        };
    }

    /** Human sentence for a rule, used in the rules list. */
    public static function describe(array $rule): string
    {
        $op = str_replace('_', ' ', $rule['match_operator']);
        $then = match ($rule['action']) {
            'categorize' => 'file it under ' . ($rule['category_name'] ?? 'a category'),
            'archive' => 'archive it',
            'mark_read' => 'mark it read',
            'mark_newsletter' => 'tag it as a newsletter',
            'mark_receipt' => 'tag it as a receipt',
            default => 'do nothing',
        };
        return "If the {$rule['match_field']} $op \"{$rule['match_value']}\", $then.";
    }
}
