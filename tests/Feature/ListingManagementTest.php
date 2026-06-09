<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\ListingPhoto;
use App\Models\User;
use App\Services\CloudinaryUploader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ListingManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_seller_can_create_listing_with_cloudinary_photos(): void
    {
        $this->fakeCloudinaryUploads();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('seller.listings.store'), $this->validPayload([
            'photos' => [
                UploadedFile::fake()->image('produk-1.jpg'),
                UploadedFile::fake()->image('produk-2.jpg'),
            ],
        ]));

        $response->assertRedirect(route('seller.listings.index'));
        $this->assertDatabaseHas('listings', [
            'user_id' => $user->id,
            'title' => 'Sepeda lipat Pacific mulus',
            'status' => 'available',
            'district' => 'Bengkalis',
        ]);
        $this->assertDatabaseCount('listing_photos', 2);
        $this->assertDatabaseHas('listing_photos', [
            'cloudinary_public_id' => 'fake-public-id-1',
            'is_primary' => true,
        ]);
    }

    public function test_seller_can_create_vehicle_listing_with_vehicle_details(): void
    {
        $this->fakeCloudinaryUploads();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('seller.listings.store'), $this->validPayload([
            'category' => 'Kendaraan',
            'vehicle' => $this->validVehiclePayload(),
        ]))->assertRedirect(route('seller.listings.index'));

        $listing = Listing::firstOrFail();

        $this->assertDatabaseHas('vehicle_details', [
            'listing_id' => $listing->id,
            'vehicle_type' => 'motorcycle',
            'brand' => 'Honda',
            'model' => 'Vario 160',
            'year' => 2023,
            'engine_capacity_cc' => 160,
            'condition_score' => 4,
            'documents' => 'both',
        ]);
    }

    public function test_listing_requires_at_least_one_photo_and_maximum_eight_photos(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('seller.listings.store'), $this->validPayload(['photos' => []]))
            ->assertSessionHasErrors('photos');

        $tooManyPhotos = collect(range(1, 9))
            ->map(fn (int $index) => UploadedFile::fake()->image("produk-{$index}.jpg"))
            ->all();

        $this->actingAs($user)
            ->post(route('seller.listings.store'), $this->validPayload(['photos' => $tooManyPhotos]))
            ->assertSessionHasErrors('photos');
    }

    public function test_seller_can_update_listing_and_status(): void
    {
        $this->fakeCloudinaryUploads();
        $user = User::factory()->create();
        $listing = $this->listingFor($user);
        $photo = ListingPhoto::create([
            'listing_id' => $listing->id,
            'cloudinary_public_id' => 'old-photo',
            'url' => 'https://example.test/old.jpg',
            'thumbnail_url' => 'https://example.test/old.jpg',
            'sort_order' => 0,
            'is_primary' => true,
        ]);

        $this->actingAs($user)
            ->post(route('seller.listings.update', $listing), $this->validPayload([
                '_method' => 'put',
                'title' => 'Sepeda lipat Pacific sudah servis',
                'remove_photo_ids' => [$photo->id],
                'photos' => [UploadedFile::fake()->image('baru.jpg')],
            ]))
            ->assertRedirect(route('seller.listings.index'));

        $this->assertDatabaseHas('listings', [
            'id' => $listing->id,
            'title' => 'Sepeda lipat Pacific sudah servis',
        ]);
        $this->assertDatabaseMissing('listing_photos', ['id' => $photo->id]);
        $this->assertDatabaseHas('listing_photos', [
            'listing_id' => $listing->id,
            'cloudinary_public_id' => 'fake-public-id-1',
        ]);

        $this->actingAs($user)
            ->patch(route('seller.listings.status', $listing), ['status' => 'sold'])
            ->assertRedirect();

        $this->assertDatabaseHas('listings', [
            'id' => $listing->id,
            'status' => 'sold',
        ]);
    }

    public function test_seller_can_soft_delete_own_listing(): void
    {
        $user = User::factory()->create();
        $listing = $this->listingFor($user);

        $this->actingAs($user)
            ->delete(route('seller.listings.destroy', $listing))
            ->assertRedirect();

        $this->assertSoftDeleted('listings', ['id' => $listing->id]);
    }

    public function test_other_users_cannot_manage_listing(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $listing = $this->listingFor($owner);

        $this->actingAs($otherUser)
            ->get(route('seller.listings.edit', $listing))
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->patch(route('seller.listings.status', $listing), ['status' => 'sold'])
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->delete(route('seller.listings.destroy', $listing))
            ->assertForbidden();
    }

    public function test_public_listing_detail_shows_available_listing(): void
    {
        $user = User::factory()->create(['phone' => '08123456789']);
        $listing = $this->listingFor($user);
        $this->photoFor($listing);

        $this->get(route('listings.show', $listing->slug))
            ->assertOk();
    }

    public function test_homepage_feed_prioritizes_active_boosted_listings(): void
    {
        $user = User::factory()->create();
        $newerListing = $this->listingFor($user, [
            'title' => 'Laptop kerja biasa',
            'slug' => 'laptop-kerja-biasa',
            'published_at' => now(),
            'created_at' => now(),
        ]);
        $boostedListing = $this->listingFor($user, [
            'title' => 'Kamera mirrorless boosted',
            'slug' => 'kamera-mirrorless-boosted',
            'is_boosted' => true,
            'boost_expires_at' => now()->addDay(),
            'published_at' => now()->subDay(),
            'created_at' => now()->subDay(),
        ]);
        $expiredBoost = $this->listingFor($user, [
            'title' => 'Sepeda expired boost',
            'slug' => 'sepeda-expired-boost',
            'is_boosted' => true,
            'boost_expires_at' => now()->subHour(),
            'published_at' => now()->addMinute(),
            'created_at' => now()->addMinute(),
        ]);

        $this->photoFor($newerListing);
        $this->photoFor($boostedListing, 'https://example.test/boosted.jpg');
        $this->photoFor($expiredBoost, 'https://example.test/expired.jpg');

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Listings/Index')
                ->where('listings.data.0.id', $boostedListing->id)
                ->where('listings.data.0.is_boosted', true)
                ->where('listings.data.1.id', $expiredBoost->id)
            );
    }

    public function test_feed_filters_and_sorts_listings(): void
    {
        $user = User::factory()->create();
        $matchingListing = $this->listingFor($user, [
            'title' => 'Phone Android mulus',
            'slug' => 'phone-android-mulus',
            'category' => 'Elektronik',
            'condition' => 'like_new',
            'price' => 1200000,
            'is_negotiable' => true,
            'district' => 'Bengkalis',
            'description' => 'Phone lengkap dengan charger original.',
        ]);
        $otherListing = $this->listingFor($user, [
            'title' => 'Phone koleksi mahal',
            'slug' => 'phone-koleksi-mahal',
            'category' => 'Hobi',
            'condition' => 'used',
            'price' => 4000000,
            'is_negotiable' => false,
            'district' => 'Mandau',
        ]);

        $this->photoFor($matchingListing);
        $this->photoFor($otherListing, 'https://example.test/other.jpg');

        $this->get(route('listings.index', [
            'q' => 'phone',
            'category' => 'Elektronik',
            'condition' => 'like_new',
            'price_min' => 1000000,
            'price_max' => 2000000,
            'district' => 'Bengkalis',
            'nego' => 1,
            'sort' => 'price_low',
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Listings/Index')
                ->has('listings.data', 1)
                ->where('listings.data.0.id', $matchingListing->id)
                ->where('listings.data.0.condition_label', 'Seperti Baru')
            );
    }

    public function test_listing_autocomplete_returns_matching_titles(): void
    {
        $user = User::factory()->create();
        $this->listingFor($user, [
            'title' => 'Honda Beat Street',
            'slug' => 'honda-beat-street',
            'category' => 'Kendaraan',
        ]);
        $this->listingFor($user, [
            'title' => 'Meja makan kayu',
            'slug' => 'meja-makan-kayu',
            'description' => 'Cocok untuk ruang keluarga.',
        ]);

        $this->getJson(route('listings.autocomplete', ['q' => 'Hon']))
            ->assertOk()
            ->assertJsonPath('suggestions.0', 'Honda Beat Street');
    }

    public function test_map_view_returns_listing_markers(): void
    {
        $user = User::factory()->create();
        $listing = $this->listingFor($user, [
            'title' => 'Kulkas dua pintu',
            'slug' => 'kulkas-dua-pintu',
            'category' => 'Rumah Tangga',
            'district' => 'Bantan',
            'latitude' => -1.4301,
            'longitude' => 102.1399,
        ]);
        $soldListing = $this->listingFor($user, [
            'title' => 'Barang sudah terjual',
            'slug' => 'barang-sudah-terjual',
            'status' => 'sold',
            'latitude' => -1.4305,
            'longitude' => 102.1391,
        ]);
        $this->photoFor($listing);
        $this->photoFor($soldListing, 'https://example.test/sold.jpg');

        $this->get(route('listings.map', ['district' => 'Bantan']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Listings/Map')
                ->has('markers', 1)
                ->where('markers.0.id', $listing->id)
                ->where('markers.0.latitude', -1.4301)
            );
    }

    public function test_listing_detail_includes_dynamic_seo_props(): void
    {
        $user = User::factory()->create();
        $listing = $this->listingFor($user, [
            'title' => 'iPhone 15 Pro Bengkalis',
            'slug' => 'iphone-15-pro-bengkalis',
            'description' => 'iPhone 15 Pro kondisi seperti baru, baterai sehat, siap dipakai.',
        ]);
        $this->photoFor($listing, 'https://example.test/iphone.jpg');

        $this->get(route('listings.show', $listing->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Listings/Show')
                ->where('seo.title', 'iPhone 15 Pro Bengkalis - BJBO')
                ->where('seo.image', 'https://example.test/iphone.jpg')
                ->where('seo.type', 'product')
            );
    }

    public function test_gemini_vehicle_price_recommendation_is_cached_for_same_specification(): void
    {
        Cache::flush();
        config([
            'services.gemini.api_key' => 'test-key',
            'services.gemini.model' => 'gemini-2.5-flash',
        ]);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'price_min' => 21000000,
                                'price_ideal' => 23000000,
                                'price_max' => 25000000,
                                'explanation' => 'Harga sesuai tahun, kondisi, dan kelengkapan surat di pasar lokal.',
                            ]),
                        ]],
                    ],
                ]],
            ]),
        ]);

        $user = User::factory()->create();
        $payload = $this->validVehiclePayload() + ['current_price' => 20000000];

        $this->actingAs($user)
            ->postJson(route('seller.vehicle-price-recommendation'), $payload)
            ->assertOk()
            ->assertJsonPath('recommendation.price_ideal', 23000000)
            ->assertJsonPath('recommendation.market_label', 'Di bawah harga pasar')
            ->assertJsonPath('recommendation.cached', false);

        $this->actingAs($user)
            ->postJson(route('seller.vehicle-price-recommendation'), $payload)
            ->assertOk()
            ->assertJsonPath('recommendation.cached', true);

        Http::assertSentCount(1);
    }

    private function fakeCloudinaryUploads(): void
    {
        $this->app->instance(CloudinaryUploader::class, new class extends CloudinaryUploader
        {
            private int $count = 0;

            public function uploadListingPhoto(UploadedFile $photo): array
            {
                $this->count++;

                return [
                    'public_id' => "fake-public-id-{$this->count}",
                    'url' => "https://res.cloudinary.com/demo/image/upload/fake-{$this->count}.jpg",
                    'thumbnail_url' => "https://res.cloudinary.com/demo/image/upload/c_thumb,w_320/fake-{$this->count}.jpg",
                ];
            }
        });
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Sepeda lipat Pacific mulus',
            'category' => 'Hobi',
            'condition' => 'used',
            'price' => 1500000,
            'is_negotiable' => true,
            'description' => 'Sepeda masih mulus, ban tebal, rem normal, cocok untuk keliling Bengkalis sore hari.',
            'district' => 'Bengkalis',
            'latitude' => -1.4897,
            'longitude' => 102.0797,
            'photos' => [UploadedFile::fake()->image('produk.jpg')],
        ], $overrides);
    }

    private function validVehiclePayload(array $overrides = []): array
    {
        return array_merge([
            'vehicle_type' => 'motorcycle',
            'brand' => 'Honda',
            'model' => 'Vario 160',
            'year' => 2023,
            'engine_capacity_cc' => 160,
            'condition_score' => 4,
            'documents' => 'both',
        ], $overrides);
    }

    private function listingFor(User $user, array $overrides = []): Listing
    {
        return Listing::create(array_merge([
            'user_id' => $user->id,
            'title' => 'Sepeda lipat Pacific mulus',
            'slug' => 'sepeda-lipat-pacific-mulus-'.Str::random(6),
            'category' => 'Hobi',
            'description' => 'Sepeda masih mulus, ban tebal, rem normal, cocok untuk keliling Bengkalis sore hari.',
            'price' => 1500000,
            'is_negotiable' => true,
            'condition' => 'used',
            'status' => 'available',
            'city' => 'Bengkalis',
            'district' => 'Bengkalis',
            'latitude' => -1.4897,
            'longitude' => 102.0797,
            'published_at' => now(),
        ], $overrides));
    }

    private function photoFor(Listing $listing, string $url = 'https://example.test/photo.jpg'): ListingPhoto
    {
        return ListingPhoto::create([
            'listing_id' => $listing->id,
            'cloudinary_public_id' => 'photo-'.$listing->id,
            'url' => $url,
            'thumbnail_url' => $url,
            'sort_order' => 0,
            'is_primary' => true,
        ]);
    }
}
