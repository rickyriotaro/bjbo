<?php

namespace Tests\Feature;

use App\Models\Boost;
use App\Models\Conversation;
use App\Models\Listing;
use App\Models\Message;
use App\Models\Report;
use App\Models\User;
use App\Models\WantToBuy;
use App\Services\MidtransBoostService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PhaseSixFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_can_create_wtb_and_seller_can_chat_buyer(): void
    {
        config(['broadcasting.default' => 'null']);
        $buyer = User::factory()->create();
        $seller = User::factory()->create();

        $this->actingAs($buyer)
            ->post(route('wtb.store'), [
                'title' => 'Cari iPhone 13 area Bengkalis',
                'category' => 'Elektronik',
                'description' => 'Cari unit normal, baterai sehat, siap COD.',
                'budget_min' => 5000000,
                'budget_max' => 6500000,
                'district' => 'Bengkalis',
            ])
            ->assertRedirect(route('wtb.index'));

        $wtb = WantToBuy::firstOrFail();

        $this->get(route('wtb.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Wtb/Index')
                ->where('wtbs.data.0.title', 'Cari iPhone 13 area Bengkalis')
            );

        $this->actingAs($seller)
            ->post(route('wtb.chat', $wtb))
            ->assertRedirect();

        $this->assertDatabaseHas('conversations', [
            'want_to_buy_id' => $wtb->id,
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
        ]);
    }

    public function test_buyer_can_review_seller_after_sold_listing(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $listing = $this->listingFor($seller, ['status' => 'sold']);
        $conversation = Conversation::create([
            'listing_id' => $listing->id,
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
        ]);
        Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $buyer->id,
            'body' => 'Saya sudah beli barang ini.',
        ]);

        $this->actingAs($buyer)
            ->post(route('listings.reviews.store', $listing), [
                'rating' => 5,
                'comment' => 'Seller responsif dan barang sesuai.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('reviews', [
            'listing_id' => $listing->id,
            'reviewer_id' => $buyer->id,
            'reviewee_id' => $seller->id,
            'rating' => 5,
        ]);

        $this->get(route('sellers.show', $seller))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Sellers/Show')
                ->where('seller.rating_avg', 5)
                ->where('seller.reviews_count', 1)
                ->where('reviews.0.comment', 'Seller responsif dan barang sesuai.')
            );
    }

    public function test_reports_can_be_reviewed_and_targets_suspended_by_admin(): void
    {
        $reporter = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);
        $seller = User::factory()->create();
        $listing = $this->listingFor($seller);

        $this->actingAs($reporter)
            ->post(route('listings.reports.store', $listing), [
                'reason' => 'fraud',
                'description' => 'Nomor rekening mencurigakan.',
            ])
            ->assertRedirect();

        $report = Report::firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Index')
                ->where('reports.data.0.reason_label', 'Penipuan')
            );

        $this->actingAs($admin)
            ->patch(route('admin.listings.suspend', $listing))
            ->assertRedirect();

        $this->actingAs($admin)
            ->patch(route('admin.reports.resolve', $report))
            ->assertRedirect();

        $this->assertDatabaseHas('listings', [
            'id' => $listing->id,
            'status' => 'rejected',
        ]);
        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'status' => 'resolved',
            'resolved_by' => $admin->id,
        ]);
    }

    public function test_boost_webhook_activates_paid_boost_and_expire_command_disables_it(): void
    {
        config(['services.midtrans.server_key' => 'server-key']);
        $seller = User::factory()->create();
        $listing = $this->listingFor($seller);
        $boost = Boost::create([
            'listing_id' => $listing->id,
            'user_id' => $seller->id,
            'package_name' => 'Basic',
            'amount' => 5000,
            'midtrans_order_id' => 'BJBO-BOOST-1',
            'payment_status' => 'pending',
        ]);
        $grossAmount = '5000.00';
        $signature = hash('sha512', 'BJBO-BOOST-1200'.$grossAmount.'server-key');

        $this->postJson(route('midtrans.boost-webhook'), [
            'order_id' => 'BJBO-BOOST-1',
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'signature_key' => $signature,
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
        ])->assertOk();

        $this->assertDatabaseHas('boosts', [
            'id' => $boost->id,
            'payment_status' => 'paid',
        ]);
        $this->assertTrue($listing->fresh()->is_boosted);

        $boost->fresh()->update(['ends_at' => now()->subMinute()]);
        $this->artisan('boosts:expire')->assertExitCode(0);

        $this->assertDatabaseHas('boosts', [
            'id' => $boost->id,
            'payment_status' => 'expired',
        ]);
        $this->assertFalse($listing->fresh()->is_boosted);
    }

    public function test_seller_can_create_boost_payment_request(): void
    {
        $seller = User::factory()->create();
        $listing = $this->listingFor($seller);

        $this->app->instance(MidtransBoostService::class, new class extends MidtransBoostService
        {
            public function createPayment(Listing $listing, string $packageKey): Boost
            {
                $boost = Boost::create([
                    'listing_id' => $listing->id,
                    'user_id' => $listing->user_id,
                    'package_name' => 'Basic',
                    'amount' => 5000,
                    'midtrans_order_id' => 'FAKE-ORDER',
                    'payment_status' => 'pending',
                ]);

                $boost->snap_token = 'snap-token';
                $boost->snap_redirect_url = 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token';

                return $boost;
            }
        });

        $this->actingAs($seller)
            ->postJson(route('seller.listings.boosts.store', $listing), ['package' => 'basic'])
            ->assertCreated()
            ->assertJsonPath('snap_token', 'snap-token');
    }

    private function listingFor(User $user, array $overrides = []): Listing
    {
        return Listing::create(array_merge([
            'user_id' => $user->id,
            'title' => 'Sepeda lipat Pacific mulus',
            'slug' => 'sepeda-lipat-pacific-mulus-'.Str::random(6),
            'category' => 'Hobi',
            'description' => 'Sepeda masih mulus, ban tebal, rem normal.',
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
}
