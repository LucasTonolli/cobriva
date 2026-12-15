<?php

namespace App\Http\Requests\Charges;

use App\Enums\ChargeChannel;
use App\Enums\PixKeyType;
use App\Models\Charge;
use App\Models\Contact;
use App\Models\Setting;
use App\Rules\PixKey;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ChargeRequest extends FormRequest
{
    /**
     * Largest amount the database column holds, in cents.
     */
    public const int MAX_AMOUNT_CENTS = 2_147_483_647;

    /**
     * Tidy up the description and convert a specific Pix key to the canonical
     * format of its type, as the settings do (RN20).
     */
    protected function prepareForValidation(): void
    {
        $description = $this->input('description');
        $type = $this->pixKeyType();
        $key = $this->input('pix_key');

        $this->merge([
            'description' => is_string($description) ? trim($description) : $description,
            'pix_key' => $type !== null && is_string($key) ? $type->normalize($key) : $key,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'contact_id' => [
                'required',
                'integer',
                Rule::exists(Contact::class, 'id')->withoutTrashed(),
            ],
            'channel' => ['required', Rule::enum(ChargeChannel::class)],
            'amount_cents' => ['required', 'integer', 'min:1', 'max:'.self::MAX_AMOUNT_CENTS],
            'description' => ['required', 'string', 'max:255'],
            'due_date' => ['required', 'date_format:Y-m-d'],
            'send_date' => ['required', 'date_format:Y-m-d'],
            'send_slot' => ['required', 'string', Rule::in(Setting::current()->send_slots)],
            'use_specific_pix_key' => ['boolean'],
            'pix_key_type' => ['exclude_unless:use_specific_pix_key,true', 'required', Rule::enum(PixKeyType::class)],
            'pix_key' => [
                'exclude_unless:use_specific_pix_key,true',
                'required',
                'string',
                'max:77',
                new PixKey($this->pixKeyType()),
            ],
        ];
    }

    /**
     * Get the validated charge attributes. Without a specific key, both key
     * fields are null, so the charge uses the default key of the settings.
     *
     * @return array<string, mixed>
     */
    public function chargeAttributes(): array
    {
        $validated = $this->safe()->except('use_specific_pix_key');

        return [
            ...$validated,
            'pix_key_type' => $this->usesSpecificPixKey() ? $validated['pix_key_type'] : null,
            'pix_key' => $this->usesSpecificPixKey() ? $validated['pix_key'] : null,
        ];
    }

    /**
     * Get the "after" validation callables: Pix receiver configured, send moment in the future (RN05)
     * and an e-mail for the e-mail channel (RN16). The default key is needed only when the charge
     * has no specific key (RN20).
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $settings = Setting::current();

                $isKeyMissing = ! $this->usesSpecificPixKey() && blank($settings->pix_key);

                if ($isKeyMissing || blank($settings->pix_receiver_name) || blank($settings->pix_receiver_city)) {
                    $validator->errors()->add('pix', __('Configure the Pix receiver in the settings before saving charges.'));
                }
            },
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['contact_id', 'channel'])
                    || $this->enum('channel', ChargeChannel::class) !== ChargeChannel::Email) {
                    return;
                }

                if (blank(Contact::query()->find($this->integer('contact_id'))?->email)) {
                    $validator->errors()->add('channel', __('The contact has no e-mail. Choose WhatsApp or add an e-mail to the contact.'));
                }
            },
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['send_date', 'send_slot'])) {
                    return;
                }

                $scheduledFor = Charge::scheduledAt($this->string('send_date')->value(), $this->string('send_slot')->value());

                if (! $scheduledFor->isFuture()) {
                    $validator->errors()->add('send_date', __('The send date and slot must be in the future.'));
                }
            },
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'contact_id.exists' => __('Choose an active contact.'),
            'amount_cents.min' => __('The amount must be greater than zero.'),
            'send_slot.in' => __('Choose one of the configured send slots.'),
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
            'contact_id' => __('contact'),
            'channel' => __('channel'),
            'amount_cents' => __('amount'),
            'description' => __('description'),
            'due_date' => __('due date'),
            'send_date' => __('send date'),
            'send_slot' => __('send slot'),
            'pix_key_type' => __('Pix key type'),
            'pix_key' => __('Pix key'),
        ];
    }

    /**
     * Determine whether the charge uses a specific Pix key (RN20).
     */
    private function usesSpecificPixKey(): bool
    {
        return $this->boolean('use_specific_pix_key');
    }

    /**
     * Get the specific Pix key type sent in the request, if it is a known one.
     */
    private function pixKeyType(): ?PixKeyType
    {
        $type = $this->input('pix_key_type');

        return $this->usesSpecificPixKey() && is_string($type) ? PixKeyType::tryFrom($type) : null;
    }
}
