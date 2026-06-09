<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class SellerProfileController extends Controller
{
    public function show(User $user): Response
    {
        $reviews = Review::query()
            ->with(['reviewer:id,name,avatar_url', 'listing:id,title,slug'])
            ->where('reviewee_id', $user->id)
            ->latest()
            ->get();

        return Inertia::render('Sellers/Show', [
            'seller' => [
                'id' => $user->id,
                'name' => $user->name,
                'avatar_url' => $user->avatar_url,
                'city' => $user->city,
                'district' => $user->district,
                'joined_at' => $user->created_at->format('M Y'),
                'status' => $user->status,
                'rating_avg' => round((float) $reviews->avg('rating'), 1),
                'reviews_count' => $reviews->count(),
                'transactions_count' => $user->listings()->where('status', 'sold')->count(),
            ],
            'reviews' => $reviews->map(fn (Review $review) => [
                'id' => $review->id,
                'rating' => $review->rating,
                'comment' => $review->comment,
                'created_at' => $review->created_at->diffForHumans(),
                'reviewer' => [
                    'name' => $review->reviewer->name,
                    'avatar_url' => $review->reviewer->avatar_url,
                ],
                'listing' => [
                    'title' => $review->listing?->title,
                    'slug' => $review->listing?->slug,
                ],
            ]),
        ]);
    }
}
