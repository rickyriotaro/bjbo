<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:5', 'max:160'],
            'category' => ['required', 'string', 'max:80'],
            'condition' => ['required', Rule::in(['new', 'like_new', 'used'])],
            'price' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'is_negotiable' => ['required', 'boolean'],
            'description' => ['required', 'string', 'min:20', 'max:5000'],
            'district' => ['required', 'string', 'max:120'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'photos' => ['required', 'array', 'min:1', 'max:8'],
            'photos.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'vehicle.vehicle_type' => ['required_if:category,Kendaraan', Rule::in(['motorcycle', 'car'])],
            'vehicle.brand' => ['required_if:category,Kendaraan', 'nullable', 'string', 'max:80'],
            'vehicle.model' => ['required_if:category,Kendaraan', 'nullable', 'string', 'max:100'],
            'vehicle.year' => ['required_if:category,Kendaraan', 'nullable', 'integer', 'between:1980,'.((int) date('Y') + 1)],
            'vehicle.engine_capacity_cc' => ['required_if:category,Kendaraan', 'nullable', 'integer', 'between:50,10000'],
            'vehicle.condition_score' => ['required_if:category,Kendaraan', 'nullable', 'integer', 'between:1,5'],
            'vehicle.documents' => ['required_if:category,Kendaraan', Rule::in(['stnk', 'bpkb', 'both', 'none'])],
        ];
    }
}
