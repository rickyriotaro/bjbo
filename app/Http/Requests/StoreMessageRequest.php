<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        $conversation = $this->route('conversation');

        return $conversation
            && in_array($this->user()?->id, [$conversation->buyer_id, $conversation->seller_id], true);
    }

    public function rules(): array
    {
        return [
            'body' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'max:5120'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (! $this->filled('body') && ! $this->hasFile('image')) {
                    $validator->errors()->add('body', 'Isi pesan atau lampirkan gambar terlebih dahulu.');
                }
            },
        ];
    }
}
