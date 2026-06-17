<?php

namespace App\Rules;

use Closure;
use DateTimeImmutable;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Accepts any parseable ISO8601 datetime string (Z suffix, numeric offset, etc.).
 */
final class Iso8601Date implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            $fail('Each :attribute value must be a parseable ISO8601 timestamp.');

            return;
        }

        try {
            new DateTimeImmutable($value);
        } catch (\Exception) {
            $fail('Each :attribute value must be a parseable ISO8601 timestamp.');
        }
    }
}
