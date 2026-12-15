<?php

namespace App\Http\Requests\Settings;

use App\Enums\PixKeyType;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SettingsUpdateRequest extends FormRequest
{
    /**
     * Earliest send slot allowed (business hours).
     */
    public const string FIRST_SLOT = '09:00';

    /**
     * Latest send slot allowed (business hours).
     */
    public const string LAST_SLOT = '18:00';

    /**
     * Convert the Pix key to the canonical format of the chosen type.
     */
    protected function prepareForValidation(): void
    {
        $type = $this->pixKeyType();
        $key = $this->input('pix_key');

        if ($type !== null && is_string($key)) {
            $this->merge(['pix_key' => $type->normalize($key)]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'pix_key_type' => ['required', Rule::enum(PixKeyType::class)],
            'pix_key' => [
                'required',
                'string',
                'max:77',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $type = $this->pixKeyType();

                    if ($type !== null && is_string($value) && ! $type->isValid($value)) {
                        $fail($type->invalidMessage());
                    }
                },
            ],
            'pix_receiver_name' => ['required', 'string', 'max:25'],
            'pix_receiver_city' => ['required', 'string', 'max:15'],
            'send_slots' => ['required', 'array', 'min:1'],
            'send_slots.*' => [
                'required',
                'string',
                'date_format:H:i',
                'distinct',
                'after_or_equal:'.self::FIRST_SLOT,
                'before_or_equal:'.self::LAST_SLOT,
            ],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        $outsideBusinessHours = __('Send slots must be between :first and :last.', [
            'first' => self::FIRST_SLOT,
            'last' => self::LAST_SLOT,
        ]);

        return [
            'send_slots.required' => __('Add at least one send slot.'),
            'send_slots.*.date_format' => __('Enter the send slot as HH:MM.'),
            'send_slots.*.distinct' => __('This send slot is repeated.'),
            'send_slots.*.after_or_equal' => $outsideBusinessHours,
            'send_slots.*.before_or_equal' => $outsideBusinessHours,
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'pix_key_type' => __('Pix key type'),
            'pix_key' => __('Pix key'),
            'pix_receiver_name' => __('receiver name'),
            'pix_receiver_city' => __('receiver city'),
            'send_slots' => __('send slots'),
            'send_slots.*' => __('send slot'),
        ];
    }

    /**
     * Get the Pix key type sent in the request, if it is a known one.
     */
    private function pixKeyType(): ?PixKeyType
    {
        $type = $this->input('pix_key_type');

        return is_string($type) ? PixKeyType::tryFrom($type) : null;
    }
}
