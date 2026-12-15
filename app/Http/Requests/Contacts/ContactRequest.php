<?php

namespace App\Http\Requests\Contacts;

use App\Models\Contact;
use App\Support\PhoneNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContactRequest extends FormRequest
{
    /**
     * Convert the phone to E.164 and tidy up the name and e-mail.
     */
    protected function prepareForValidation(): void
    {
        $name = $this->input('name');
        $phone = $this->input('phone');
        $email = $this->input('email');

        if (is_string($email)) {
            $email = trim($email);
        }

        $this->merge([
            'name' => is_string($name) ? trim($name) : $name,
            'phone' => is_string($phone) && trim($phone) !== '' ? PhoneNumber::normalize($phone) : $phone,
            'email' => $email === '' ? null : (is_string($email) ? mb_strtolower($email) : $email),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Contact|null $contact */
        $contact = $this->route('contact');

        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => [
                'required',
                'string',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && ! PhoneNumber::isBrazilianMobile($value)) {
                        $fail(__('Enter a Brazilian mobile number with area code.'));
                    }
                },
                Rule::unique(Contact::class, 'phone')->withoutTrashed()->ignore($contact),
            ],
            'email' => ['nullable', 'string', 'email', 'max:255'],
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
            'phone.unique' => __('A contact with this phone already exists.'),
            'email.email' => __('Enter a valid e-mail.'),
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
            'name' => __('name'),
            'phone' => __('phone'),
            'email' => __('e-mail'),
        ];
    }
}
