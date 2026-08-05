<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BatchNotificationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'recipients' => ['required', 'array'],
            'recipients.*' => ['integer', 'exists:recipients,id'],
            'channel' => ['required', 'in:SMS,EMAIL'],
            'message' => ['required', 'string'],
            'transactional' => ['sometimes', 'boolean'],
            'priority' => ['sometimes', 'integer', 'min:0', 'max:10'],
        ];
    }
}
