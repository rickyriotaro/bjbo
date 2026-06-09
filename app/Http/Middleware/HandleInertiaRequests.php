<?php

namespace App\Http\Middleware;

use App\Models\Message;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user(),
                'unread_messages_count' => $request->user()
                    ? Message::query()
                        ->whereNull('read_at')
                        ->where('sender_id', '!=', $request->user()->id)
                        ->whereHas('conversation', fn ($query) => $query
                            ->where('buyer_id', $request->user()->id)
                            ->orWhere('seller_id', $request->user()->id))
                        ->count()
                    : 0,
            ],
        ];
    }
}
