<?php

namespace App\Http\Requests;

use App\Models\Listing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;

class StoreReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Listing|null $listing */
        $listing = $this->route('listing');

        return $listing
            && $listing->status === 'sold'
            && $listing->user_id !== $this->user()?->id
            && $listing->reviews()->where('reviewer_id', $this->user()?->id)->doesntExist()
            && $listing->conversations()
                ->where('buyer_id', $this->user()?->id)
                ->where('seller_id', $listing->user_id)
                ->whereHas('messages', fn (Builder $query) => $query->where('sender_id', $this->user()?->id))
                ->exists();
    }

    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
