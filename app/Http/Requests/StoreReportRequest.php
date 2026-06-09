<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', Rule::in([
                'fraud',
                'unfair_price',
                'inappropriate_content',
                'spam',
                'other',
            ])],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
