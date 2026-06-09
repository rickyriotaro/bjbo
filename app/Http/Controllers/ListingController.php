<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreListingRequest;
use App\Http\Requests\UpdateListingRequest;
use App\Http\Requests\UpdateListingStatusRequest;
use App\Models\Listing;
use App\Models\Review;
use App\Services\CloudinaryUploader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ListingController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $this->feedFilters($request);
        $listings = $this->feedQuery($filters)
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Listing $listing) => $this->listingCard($listing));

        return Inertia::render('Listings/Index', [
            'listings' => $listings,
            'filters' => $filters,
            'categories' => $this->categories(),
            'conditions' => $this->conditions(),
            'districts' => $this->districts(),
            'sortOptions' => $this->sortOptions(),
        ]);
    }

    public function autocomplete(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('q'));

        if (mb_strlen($search) < 2) {
            return response()->json(['suggestions' => []]);
        }

        $suggestions = Listing::query()
            ->whereIn('status', ['available', 'reserved'])
            ->where(function ($query) use ($search) {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            })
            ->orderByRaw('CASE WHEN title LIKE ? THEN 0 ELSE 1 END', ["{$search}%"])
            ->limit(8)
            ->pluck('title');

        return response()->json(['suggestions' => $suggestions]);
    }

    public function map(Request $request): Response
    {
        $filters = $this->feedFilters($request);
        $markers = $this->feedQuery($filters)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->limit(300)
            ->get()
            ->map(fn (Listing $listing) => $this->listingMarker($listing));

        return Inertia::render('Listings/Map', [
            'markers' => $markers,
            'filters' => $filters,
            'categories' => $this->categories(),
            'conditions' => $this->conditions(),
            'districts' => $this->districts(),
            'sortOptions' => $this->sortOptions(),
        ]);
    }

    public function show(Listing $listing): Response
    {
        abort_unless(in_array($listing->status, ['available', 'reserved', 'sold'], true), 404);

        $listing->load(['photos', 'user:id,name,email,phone,avatar_url,city,district,created_at', 'vehicleDetail']);

        return Inertia::render('Listings/Show', [
            'listing' => $this->listingDetail($listing),
            'seo' => $this->listingSeo($listing),
        ]);
    }

    public function dashboard(): Response
    {
        $listings = request()->user()
            ->listings()
            ->with('photos')
            ->latest()
            ->paginate(10)
            ->through(fn (Listing $listing) => $this->sellerListing($listing));

        return Inertia::render('Seller/Listings/Index', [
            'listings' => $listings,
            'statusOptions' => $this->statusOptions(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Seller/Listings/Create', [
            'categories' => $this->categories(),
            'conditions' => $this->conditions(),
        ]);
    }

    public function store(StoreListingRequest $request, CloudinaryUploader $uploader): RedirectResponse
    {
        $listing = DB::transaction(function () use ($request, $uploader) {
            $listing = $request->user()->listings()->create($this->listingPayload($request->validated()) + [
                'slug' => $this->uniqueSlug($request->string('title')->toString()),
                'status' => 'available',
                'published_at' => now(),
                'city' => 'Bengkalis',
            ]);

            foreach ($request->file('photos') as $index => $photo) {
                $uploaded = $uploader->uploadListingPhoto($photo);

                $listing->photos()->create([
                    'cloudinary_public_id' => $uploaded['public_id'],
                    'url' => $uploaded['url'],
                    'thumbnail_url' => $uploaded['thumbnail_url'],
                    'sort_order' => $index,
                    'is_primary' => $index === 0,
                ]);
            }

            $this->syncVehicleDetail($listing, $request->validated());

            return $listing;
        });

        return redirect()
            ->route('seller.listings.index')
            ->with('success', "Listing {$listing->title} berhasil dibuat.");
    }

    public function edit(Listing $listing): Response
    {
        $this->authorizeOwner($listing);

        $listing->load(['photos', 'vehicleDetail']);

        return Inertia::render('Seller/Listings/Edit', [
            'listing' => $this->listingFormData($listing),
            'categories' => $this->categories(),
            'conditions' => $this->conditions(),
        ]);
    }

    public function update(UpdateListingRequest $request, Listing $listing, CloudinaryUploader $uploader): RedirectResponse
    {
        DB::transaction(function () use ($request, $listing, $uploader) {
            $listing->update($this->listingPayload($request->validated()));

            $removeIds = $request->input('remove_photo_ids', []);
            if ($removeIds !== []) {
                $listing->photos()->whereIn('id', $removeIds)->delete();
            }

            $nextSortOrder = (int) $listing->photos()->max('sort_order') + 1;
            foreach ($request->file('photos', []) as $photo) {
                $uploaded = $uploader->uploadListingPhoto($photo);

                $listing->photos()->create([
                    'cloudinary_public_id' => $uploaded['public_id'],
                    'url' => $uploaded['url'],
                    'thumbnail_url' => $uploaded['thumbnail_url'],
                    'sort_order' => $nextSortOrder++,
                    'is_primary' => false,
                ]);
            }

            $firstPhotoId = $listing->photos()->orderBy('sort_order')->value('id');
            $listing->photos()->update(['is_primary' => false]);
            $listing->photos()->whereKey($firstPhotoId)->update(['is_primary' => true]);

            $this->syncVehicleDetail($listing, $request->validated());
        });

        return redirect()
            ->route('seller.listings.index')
            ->with('success', "Listing {$listing->title} berhasil diperbarui.");
    }

    public function updateStatus(UpdateListingStatusRequest $request, Listing $listing): RedirectResponse
    {
        $listing->update(['status' => $request->validated('status')]);

        return back()->with('success', 'Status listing berhasil diperbarui.');
    }

    public function destroy(Listing $listing): RedirectResponse
    {
        $this->authorizeOwner($listing);

        $listing->delete();

        return back()->with('success', 'Listing berhasil dihapus.');
    }

    private function listingPayload(array $validated): array
    {
        return [
            'title' => $validated['title'],
            'category' => $validated['category'],
            'condition' => $validated['condition'],
            'price' => $validated['price'],
            'is_negotiable' => $validated['is_negotiable'],
            'description' => $validated['description'],
            'district' => $validated['district'],
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
            'location_name' => $validated['district'].', Bengkalis',
        ];
    }

    private function syncVehicleDetail(Listing $listing, array $validated): void
    {
        if ($validated['category'] !== 'Kendaraan') {
            $listing->vehicleDetail()->delete();

            return;
        }

        $listing->vehicleDetail()->updateOrCreate(
            ['listing_id' => $listing->id],
            $validated['vehicle']
        );
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title);
        $slug = $base;
        $counter = 2;

        while (Listing::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    private function authorizeOwner(Listing $listing): void
    {
        abort_unless($listing->user_id === request()->user()?->id, 403);
    }

    private function listingCard(Listing $listing): array
    {
        return [
            'id' => $listing->id,
            'title' => $listing->title,
            'slug' => $listing->slug,
            'category' => $listing->category,
            'condition' => $listing->condition,
            'status' => $listing->status,
            'status_label' => $this->statusLabel($listing->status),
            'price' => $listing->price,
            'is_negotiable' => $listing->is_negotiable,
            'condition_label' => $this->conditionLabel($listing->condition),
            'district' => $listing->district,
            'photo_url' => $listing->photos->first()?->thumbnail_url,
            'is_boosted' => $listing->is_boosted && $listing->boost_expires_at?->isFuture(),
            'seller' => [
                'name' => $listing->user->name,
                'avatar_url' => $listing->user->avatar_url,
                'location' => $listing->user->district ?: $listing->user->city,
            ],
        ];
    }

    private function sellerListing(Listing $listing): array
    {
        return $this->listingCard($listing) + [
            'created_at' => $listing->created_at->diffForHumans(),
        ];
    }

    private function listingDetail(Listing $listing): array
    {
        return $this->listingCard($listing) + [
            'description' => $listing->description,
            'city' => $listing->city,
            'latitude' => $listing->latitude,
            'longitude' => $listing->longitude,
            'photos' => $listing->photos->map(fn ($photo) => [
                'id' => $photo->id,
                'url' => $photo->url,
                'thumbnail_url' => $photo->thumbnail_url,
            ]),
            'seller' => [
                'id' => $listing->user->id,
                'name' => $listing->user->name,
                'email' => $listing->user->email,
                'phone' => $listing->user->phone,
                'avatar_url' => $listing->user->avatar_url,
                'city' => $listing->user->city,
                'district' => $listing->user->district,
                'joined_at' => $listing->user->created_at->format('M Y'),
            ],
            'vehicle_detail' => $listing->vehicleDetail ? $this->vehicleDetailData($listing->vehicleDetail) : null,
            'can_review' => $this->canReviewListing($listing),
            'seller_rating' => $this->sellerRating($listing->user_id),
        ];
    }

    private function canReviewListing(Listing $listing): bool
    {
        $user = request()->user();

        if (! $user || $listing->status !== 'sold' || $listing->user_id === $user->id) {
            return false;
        }

        return $listing->conversations()
            ->where('buyer_id', $user->id)
            ->where('seller_id', $listing->user_id)
            ->whereHas('messages', fn ($query) => $query->where('sender_id', $user->id))
            ->exists()
            && $listing->reviews()->where('reviewer_id', $user->id)->doesntExist();
    }

    private function sellerRating(int $sellerId): array
    {
        $reviews = Review::query()->where('reviewee_id', $sellerId);

        return [
            'average' => round((float) $reviews->avg('rating'), 1),
            'count' => (clone $reviews)->count(),
        ];
    }

    private function listingMarker(Listing $listing): array
    {
        return $this->listingCard($listing) + [
            'latitude' => (float) $listing->latitude,
            'longitude' => (float) $listing->longitude,
            'url' => route('listings.show', $listing->slug),
        ];
    }

    private function listingFormData(Listing $listing): array
    {
        return [
            'id' => $listing->id,
            'title' => $listing->title,
            'category' => $listing->category,
            'condition' => $listing->condition,
            'price' => $listing->price,
            'is_negotiable' => $listing->is_negotiable,
            'description' => $listing->description,
            'district' => $listing->district,
            'latitude' => $listing->latitude,
            'longitude' => $listing->longitude,
            'photos' => $listing->photos->map(fn ($photo) => [
                'id' => $photo->id,
                'url' => $photo->url,
                'thumbnail_url' => $photo->thumbnail_url,
            ]),
            'vehicle' => $listing->vehicleDetail ? $this->vehicleDetailData($listing->vehicleDetail) : [
                'vehicle_type' => 'motorcycle',
                'brand' => '',
                'model' => '',
                'year' => '',
                'engine_capacity_cc' => '',
                'condition_score' => 3,
                'documents' => 'both',
            ],
        ];
    }

    private function vehicleDetailData($vehicleDetail): array
    {
        return [
            'vehicle_type' => $vehicleDetail->vehicle_type,
            'vehicle_type_label' => $vehicleDetail->vehicle_type === 'car' ? 'Mobil' : 'Motor',
            'brand' => $vehicleDetail->brand,
            'model' => $vehicleDetail->model,
            'year' => $vehicleDetail->year,
            'engine_capacity_cc' => $vehicleDetail->engine_capacity_cc,
            'condition_score' => $vehicleDetail->condition_score,
            'documents' => $vehicleDetail->documents,
            'documents_label' => $this->documentLabel($vehicleDetail->documents),
        ];
    }

    private function documentLabel(string $documents): string
    {
        return [
            'stnk' => 'STNK',
            'bpkb' => 'BPKB',
            'both' => 'STNK + BPKB',
            'none' => 'Tidak Ada',
        ][$documents] ?? $documents;
    }

    private function categories(): array
    {
        return ['Elektronik', 'Kendaraan', 'Properti', 'Rumah Tangga', 'Fashion', 'Hobi', 'Jasa', 'Lainnya'];
    }

    private function conditions(): array
    {
        return [
            ['value' => 'new', 'label' => 'Baru'],
            ['value' => 'like_new', 'label' => 'Seperti Baru'],
            ['value' => 'used', 'label' => 'Bekas'],
        ];
    }

    private function conditionLabel(string $condition): string
    {
        return collect($this->conditions())->firstWhere('value', $condition)['label'] ?? ucfirst($condition);
    }

    private function districts(): array
    {
        return [
            'Bantan',
            'Bengkalis',
            'Bukit Batu',
            'Mandau',
            'Pinggir',
            'Rupat',
            'Rupat Utara',
            'Siak Kecil',
            'Talang Muandau',
        ];
    }

    private function sortOptions(): array
    {
        return [
            ['value' => 'latest', 'label' => 'Terbaru'],
            ['value' => 'price_low', 'label' => 'Termurah'],
            ['value' => 'price_high', 'label' => 'Termahal'],
        ];
    }

    private function feedFilters(Request $request): array
    {
        return [
            'q' => trim((string) $request->query('q')),
            'category' => (string) $request->query('category', ''),
            'price_min' => (string) $request->query('price_min', ''),
            'price_max' => (string) $request->query('price_max', ''),
            'condition' => (string) $request->query('condition', ''),
            'district' => (string) $request->query('district', ''),
            'nego' => $request->boolean('nego'),
            'sort' => (string) $request->query('sort', 'latest'),
        ];
    }

    private function feedQuery(array $filters)
    {
        $query = Listing::query()
            ->with(['photos', 'user:id,name,avatar_url,city,district'])
            ->whereIn('status', ['available', 'reserved']);

        if ($filters['q'] !== '') {
            $search = $filters['q'];
            $query->where(function ($query) use ($search) {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($filters['category'] !== '') {
            $query->where('category', $filters['category']);
        }

        if ($filters['price_min'] !== '') {
            $query->where('price', '>=', (int) $filters['price_min']);
        }

        if ($filters['price_max'] !== '') {
            $query->where('price', '<=', (int) $filters['price_max']);
        }

        if ($filters['condition'] !== '') {
            $query->where('condition', $filters['condition']);
        }

        if ($filters['district'] !== '') {
            $query->where('district', $filters['district']);
        }

        if ($filters['nego']) {
            $query->where('is_negotiable', true);
        }

        $query->orderByRaw('CASE WHEN is_boosted = 1 AND boost_expires_at > ? THEN 0 ELSE 1 END', [
            now()->toDateTimeString(),
        ]);

        match ($filters['sort']) {
            'price_low' => $query->orderBy('price')->latest(),
            'price_high' => $query->orderByDesc('price')->latest(),
            default => $query->latest(),
        };

        return $query;
    }

    private function listingSeo(Listing $listing): array
    {
        $photo = $listing->photos->first()?->url;
        $description = Str::limit(strip_tags($listing->description), 150);

        return [
            'title' => "{$listing->title} - BJBO",
            'description' => $description,
            'image' => $photo,
            'url' => route('listings.show', $listing->slug),
            'type' => 'product',
        ];
    }

    private function statusOptions(): array
    {
        return [
            ['value' => 'available', 'label' => 'Tersedia'],
            ['value' => 'reserved', 'label' => 'Dipesan'],
            ['value' => 'sold', 'label' => 'Terjual'],
        ];
    }

    private function statusLabel(string $status): string
    {
        return collect($this->statusOptions())->firstWhere('value', $status)['label'] ?? ucfirst($status);
    }
}
