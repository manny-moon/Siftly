<?php

declare(strict_types=1);

namespace Siftly\Core;

// server-side form checks. each field keeps its first error, worded to sit under the input.
//   $v = new Validator($_POST);
//   $v->required('email', 'Email')->email('email');
//   if ($v->fails()) { ... $v->errors() ... }
final class Validator
{
    private array $errors = [];

    public function __construct(private array $data)
    {
    }

    public function value(string $field): string
    {
        $value = $this->data[$field] ?? '';
        return is_string($value) ? trim($value) : '';
    }

    public function required(string $field, string $label): self
    {
        if ($this->value($field) === '') {
            $this->add($field, "$label can't be empty.");
        }
        return $this;
    }

    public function email(string $field, string $label = 'Email'): self
    {
        $value = $this->value($field);
        if ($value !== '' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            $this->add($field, "$label doesn't look like an email address.");
        }
        return $this;
    }

    public function minLength(string $field, int $min, string $label): self
    {
        if ($this->value($field) !== '' && mb_strlen($this->value($field)) < $min) {
            $this->add($field, "$label needs at least $min characters.");
        }
        return $this;
    }

    public function maxLength(string $field, int $max, string $label): self
    {
        if (mb_strlen($this->value($field)) > $max) {
            $this->add($field, "$label can be at most $max characters.");
        }
        return $this;
    }

    // has to be one of a fixed list (enum columns, selects)
    public function in(string $field, array $allowed, string $label): self
    {
        $value = $this->value($field);
        if ($value !== '' && !in_array($value, $allowed, true)) {
            $this->add($field, "Pick a valid $label.");
        }
        return $this;
    }

    public function integer(string $field, string $label, int $min = PHP_INT_MIN, int $max = PHP_INT_MAX): self
    {
        $value = $this->value($field);
        if ($value === '') {
            return $this;
        }
        if (filter_var($value, FILTER_VALIDATE_INT) === false || (int) $value < $min || (int) $value > $max) {
            $this->add($field, "$label must be a whole number between $min and $max.");
        }
        return $this;
    }

    // takes whatever html date and datetime-local inputs send
    public function dateTime(string $field, string $label): self
    {
        $value = $this->value($field);
        if ($value !== '' && self::parseDate($value) === null) {
            $this->add($field, "$label isn't a date we understand.");
        }
        return $this;
    }

    public function future(string $field, string $label): self
    {
        $value = $this->value($field);
        $parsed = $value !== '' ? self::parseDate($value) : null;
        if ($parsed !== null && strtotime($parsed) <= time()) {
            $this->add($field, "$label has to be in the future.");
        }
        return $this;
    }

    // at least 8 characters with a letter and a number
    public function password(string $field, string $label = 'Password'): self
    {
        $value = $this->data[$field] ?? '';
        if (!is_string($value) || $value === '') {
            return $this;
        }
        if (strlen($value) < 8 || !preg_match('/[A-Za-z]/', $value) || !preg_match('/\d/', $value)) {
            $this->add($field, "$label needs at least 8 characters, including a letter and a number.");
        }
        if (strlen($value) > 72) {
            // bcrypt ignores anything past 72 bytes, so refuse instead of quietly cutting it off
            $this->add($field, "$label can be at most 72 characters.");
        }
        return $this;
    }

    public function matches(string $field, string $other, string $label): self
    {
        if (($this->data[$field] ?? '') !== ($this->data[$other] ?? '')) {
            $this->add($field, "$label doesn't match.");
        }
        return $this;
    }

    // for checks that need the db, like "email already taken"
    public function addError(string $field, string $message): self
    {
        $this->add($field, $message);
        return $this;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function errors(): array
    {
        return $this->errors;
    }

    // date/datetime-local value to a mysql DATETIME, or null if it's junk
    public static function parseDate(string $value): ?string
    {
        foreach (['Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d'] as $format) {
            $date = \DateTime::createFromFormat('!' . $format, $value);
            if ($date !== false && $date->format($format) === $value) {
                if ($format === 'Y-m-d') {
                    $date->setTime(23, 59, 0);
                }
                return $date->format('Y-m-d H:i:s');
            }
        }
        return null;
    }

    private function add(string $field, string $message): void
    {
        $this->errors[$field] ??= $message;
    }
}
