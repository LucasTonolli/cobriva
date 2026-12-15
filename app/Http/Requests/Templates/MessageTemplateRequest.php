<?php

namespace App\Http\Requests\Templates;

use App\Rules\TemplateBody;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class MessageTemplateRequest extends FormRequest
{
    /**
     * Trim the body and normalize its line breaks.
     */
    protected function prepareForValidation(): void
    {
        $body = $this->input('body');

        $this->merge([
            'body' => is_string($body) ? trim(str_replace("\r\n", "\n", $body)) : $body,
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
            'body' => ['required', 'string', new TemplateBody],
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
            'body' => __('message'),
        ];
    }
}
