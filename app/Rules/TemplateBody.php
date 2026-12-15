<?php

namespace App\Rules;

use App\Support\TemplateBody as Body;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * A template body that uses only the closed list of variables, and that Meta accepts.
 */
class TemplateBody implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        foreach ((new Body($value))->errors() as $error) {
            $fail($error);
        }
    }
}
