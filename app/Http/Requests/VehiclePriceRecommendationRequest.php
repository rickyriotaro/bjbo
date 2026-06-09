<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VehiclePriceRecommendationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'vehicle_type' => ['required', Rule::in(['motorcycle', 'car'])],
            'brand' => ['required', 'string', 'max:80'],
            'model' => ['required', 'string', 'max:100'],
            'year' => ['required', 'integer', 'between:1980,'.((int) date('Y') + 1)],
            'engine_capacity_cc' => ['required', 'integer', 'between:50,10000'],
            'condition_score' => ['required', 'integer', 'between:1,5'],
            'documents' => ['required', Rule::in(['stnk', 'bpkb', 'both', 'none'])],
            'current_price' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
        ];
    }
}
