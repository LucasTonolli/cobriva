<?php

namespace App\Http\Requests\Charges;

use App\Models\Charge;
use App\Models\Contact;
use App\Models\Setting;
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
     * Tidy up the description.
     */
    protected function prepareForValidation(): void
    {
        $description = $this->input('description');

        $this->merge([
            'description' => is_string($description) ? trim($description) : $description,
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
            'amount_cents' => ['required', 'integer', 'min:1', 'max:'.self::MAX_AMOUNT_CENTS],
            'description' => ['required', 'string', 'max:255'],
            'due_date' => ['required', 'date_format:Y-m-d'],
            'send_date' => ['required', 'date_format:Y-m-d'],
            'send_slot' => ['required', 'string', Rule::in(Setting::current()->send_slots)],
        ];
    }

    /**
     * Get the "after" validation callables: Pix receiver configured and send moment in the future (RN05).
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $settings = Setting::current();

                if (blank($settings->pix_key) || blank($settings->pix_receiver_name) || blank($settings->pix_receiver_city)) {
                    $validator->errors()->add('pix', __('Configure the Pix receiver in the settings before saving charges.'));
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
            'amount_cents' => __('amount'),
            'description' => __('description'),
            'due_date' => __('due date'),
            'send_date' => __('send date'),
            'send_slot' => __('send slot'),
        ];
    }
}
