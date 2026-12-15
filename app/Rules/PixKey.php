<?php

namespace App\Rules;

use App\Enums\PixKeyType;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * A Pix key, already in the canonical format, valid for its type. An unknown
 * type is left to the type's own rule.
 */
class PixKey implements ValidationRule
{
    public function __construct(private ?PixKeyType $type) {}

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($this->type !== null && is_string($value) && ! $this->type->isValid($value)) {
            $fail($this->type->invalidMessage());
        }
    }
}
