<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Listing;
use App\Models\ListingPhoto;
use App\Models\Message;
use App\Models\User;
use App\Services\CloudinaryUploader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MessagingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['broadcasting.default' => 'null']);
    }

    public function test_buyer_can_start_or_reuse_conversation_for_listing(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $listing = $this->listingFor($seller);

        $this->actingAs($buyer)
            ->post(route('listings.chat', $listing))
            ->assertRedirect();

        $conversation = Conversation::firstOrFail();

        $this->assertDatabaseHas('conversations', [
            'listing_id' => $listing->id,
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
        ]);

        $this->actingAs($buyer)
            ->post(route('listings.chat', $listing))
            ->assertRedirect(route('messages.show', $conversation));

        $this->assertDatabaseCount('conversations', 1);
    }

    public function test_listing_owner_cannot_start_chat_with_self(): void
    {
        $seller = User::factory()->create();
        $listing = $this->listingFor($seller);

        $this->actingAs($seller)
            ->post(route('listings.chat', $listing))
            ->assertStatus(422);
    }

    public function test_messages_index_lists_conversations_for_buyer_and_seller(): void
    {
        $seller = User::factory()->create(['name' => 'Seller Bengkalis']);
        $buyer = User::factory()->create(['name' => 'Buyer Bengkalis']);
        $listing = $this->listingFor($seller, ['title' => 'Kursi jati minimalis']);
        $this->photoFor($listing);
        $conversation = Conversation::create([
            'listing_id' => $listing->id,
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
            'last_message_at' => now(),
        ]);
        Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $buyer->id,
            'body' => 'Masih tersedia?',
        ]);

        $this->actingAs($seller)
            ->get(route('messages.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Messages/Index')
                ->has('conversations', 1)
                ->where('conversations.0.listing.title', 'Kursi jati minimalis')
                ->where('conversations.0.other_user.name', 'Buyer Bengkalis')
                ->where('conversations.0.unread_count', 1)
            );
    }

    public function test_opening_chat_room_marks_incoming_messages_as_read(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $listing = $this->listingFor($seller);
        $this->photoFor($listing);
        $conversation = Conversation::create([
            'listing_id' => $listing->id,
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
            'last_message_at' => now(),
        ]);
        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $seller->id,
            'body' => 'Barang masih ready.',
        ]);

        $this->actingAs($buyer)
            ->get(route('messages.show', $conversation))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Messages/Show')
                ->where('messages.0.body', 'Barang masih ready.')
            );

        $this->assertNotNull($message->fresh()->read_at);
    }

    public function test_participants_can_send_text_and_photo_messages(): void
    {
        $this->fakeCloudinaryUploads();
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $listing = $this->listingFor($seller);
        $conversation = Conversation::create([
            'listing_id' => $listing->id,
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
        ]);

        $this->actingAs($buyer)
            ->post(route('messages.store', $conversation), [
                'body' => 'Saya kirim foto kondisi barang.',
                'image' => UploadedFile::fake()->image('chat.jpg'),
            ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('message.body', 'Saya kirim foto kondisi barang.')
            ->assertJsonPath('message.attachments.0.url', 'https://example.test/chat.jpg');

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $buyer->id,
            'body' => 'Saya kirim foto kondisi barang.',
        ]);
        $this->assertNotNull($conversation->fresh()->last_message_at);
    }

    public function test_non_participant_cannot_open_or_send_messages(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $otherUser = User::factory()->create();
        $listing = $this->listingFor($seller);
        $conversation = Conversation::create([
            'listing_id' => $listing->id,
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
        ]);

        $this->actingAs($otherUser)
            ->get(route('messages.show', $conversation))
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->post(route('messages.store', $conversation), ['body' => 'Halo'])
            ->assertForbidden();
    }

    private function fakeCloudinaryUploads(): void
    {
        $this->app->instance(CloudinaryUploader::class, new class extends CloudinaryUploader
        {
            public function uploadChatImage(UploadedFile $photo): array
            {
                return [
                    'public_id' => 'fake-chat-photo',
                    'url' => 'https://example.test/chat.jpg',
                    'thumbnail_url' => 'https://example.test/chat-thumb.jpg',
                ];
            }
        });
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

    private function photoFor(Listing $listing): ListingPhoto
    {
        return ListingPhoto::create([
            'listing_id' => $listing->id,
            'cloudinary_public_id' => 'photo-'.$listing->id,
            'url' => 'https://example.test/photo.jpg',
            'thumbnail_url' => 'https://example.test/photo.jpg',
            'sort_order' => 0,
            'is_primary' => true,
        ]);
    }
}
