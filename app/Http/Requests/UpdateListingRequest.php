<?php

namespace App\Http\Requests;

use App\Models\Listing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Listing|null $listing */
        $listing = $this->route('listing');

        return $listing !== null && $listing->user_id === $this->user()?->id;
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
            'photos' => ['nullable', 'array', 'max:8'],
            'photos.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_photo_ids' => ['nullable', 'array'],
            'remove_photo_ids.*' => ['integer', 'distinct'],
            'vehicle.vehicle_type' => ['required_if:category,Kendaraan', Rule::in(['motorcycle', 'car'])],
            'vehicle.brand' => ['required_if:category,Kendaraan', 'nullable', 'string', 'max:80'],
            'vehicle.model' => ['required_if:category,Kendaraan', 'nullable', 'string', 'max:100'],
            'vehicle.year' => ['required_if:category,Kendaraan', 'nullable', 'integer', 'between:1980,'.((int) date('Y') + 1)],
            'vehicle.engine_capacity_cc' => ['required_if:category,Kendaraan', 'nullable', 'integer', 'between:50,10000'],
            'vehicle.condition_score' => ['required_if:category,Kendaraan', 'nullable', 'integer', 'between:1,5'],
            'vehicle.documents' => ['required_if:category,Kendaraan', Rule::in(['stnk', 'bpkb', 'both', 'none'])],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                /** @var Listing $listing */
                $listing = $this->route('listing');
                $removeCount = $listing->photos()
                    ->whereIn('id', $this->input('remove_photo_ids', []))
                    ->count();
                $newCount = count($this->file('photos', []));
                $remainingCount = $listing->photos()->count() - $removeCount + $newCount;

                if ($remainingCount < 1) {
                    $validator->errors()->add('photos', 'Listing wajib memiliki minimal 1 foto.');
                }

                if ($remainingCount > 8) {
                    $validator->errors()->add('photos', 'Listing maksimal memiliki 8 foto.');
                }
            },
        ];
    }
}
