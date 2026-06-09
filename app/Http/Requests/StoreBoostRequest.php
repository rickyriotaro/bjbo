<?php

namespace App\Http\Requests;

use App\Models\Listing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBoostRequest extends FormRequest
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
            'package' => ['required', Rule::in(['basic', 'standard', 'premium'])],
        ];
    }
}
