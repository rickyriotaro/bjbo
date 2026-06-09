<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class CloudinaryUploader
{
    /**
     * @return array{public_id: string, url: string, thumbnail_url: string|null}
     */
    public function uploadListingPhoto(UploadedFile $photo): array
    {
        $result = cloudinary()->uploadApi()->upload($photo->getRealPath(), [
            'folder' => 'bjbo/listings',
            'resource_type' => 'image',
            'public_id' => Str::uuid()->toString(),
            'overwrite' => false,
        ]);

        return [
            'public_id' => (string) Arr::get($result, 'public_id'),
            'url' => (string) Arr::get($result, 'secure_url', Arr::get($result, 'url')),
            'thumbnail_url' => (string) Arr::get($result, 'secure_url', Arr::get($result, 'url')),
        ];
    }

    /**
     * @return array{public_id: string, url: string, thumbnail_url: string|null}
     */
    public function uploadChatImage(UploadedFile $photo): array
    {
        $result = cloudinary()->uploadApi()->upload($photo->getRealPath(), [
            'folder' => 'bjbo/messages',
            'resource_type' => 'image',
            'public_id' => Str::uuid()->toString(),
            'overwrite' => false,
        ]);

        return [
            'public_id' => (string) Arr::get($result, 'public_id'),
            'url' => (string) Arr::get($result, 'secure_url', Arr::get($result, 'url')),
            'thumbnail_url' => (string) Arr::get($result, 'secure_url', Arr::get($result, 'url')),
        ];
    }
}
