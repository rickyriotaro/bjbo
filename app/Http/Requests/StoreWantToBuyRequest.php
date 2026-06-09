<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWantToBuyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', 'max:60'],
            'description' => ['required', 'string', 'max:2000'],
            'budget_min' => ['nullable', 'integer', 'min:0'],
            'budget_max' => ['nullable', 'integer', 'min:0', 'gte:budget_min'],
            'district' => ['required', Rule::in([
                'Bantan',
                'Bengkalis',
                'Bukit Batu',
                'Mandau',
                'Pinggir',
                'Rupat',
                'Rupat Utara',
                'Siak Kecil',
                'Talang Muandau',
            ])],
        ];
    }
}
