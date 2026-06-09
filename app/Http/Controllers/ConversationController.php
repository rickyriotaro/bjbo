<?php

namespace App\Http\Controllers;

use App\Events\MessagesRead;
use App\Models\Conversation;
use App\Models\Listing;
use App\Models\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ConversationController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $conversations = Conversation::query()
            ->with([
                'listing.photos',
                'wantToBuy',
                'buyer:id,name,avatar_url',
                'seller:id,name,avatar_url',
                'messages' => fn ($query) => $query->latest()->limit(1),
            ])
            ->where(fn ($query) => $query
                ->where('buyer_id', $user->id)
                ->orWhere('seller_id', $user->id))
            ->latest('last_message_at')
            ->latest()
            ->get()
            ->map(fn (Conversation $conversation) => $this->conversationListItem($conversation, $user->id));

        return Inertia::render('Messages/Index', [
            'conversations' => $conversations,
        ]);
    }

    public function start(Request $request, Listing $listing): RedirectResponse
    {
        abort_unless(in_array($listing->status, ['available', 'reserved'], true), 404);
        abort_if($listing->user_id === $request->user()->id, 422, 'Tidak bisa chat listing sendiri.');

        $conversation = Conversation::firstOrCreate([
            'listing_id' => $listing->id,
            'buyer_id' => $request->user()->id,
            'seller_id' => $listing->user_id,
        ], [
            'last_message_at' => now(),
        ]);

        return redirect()->route('messages.show', $conversation);
    }

    public function show(Request $request, Conversation $conversation): Response
    {
        $this->authorizeParticipant($conversation, $request->user()->id);

        $conversation->load([
            'listing.photos',
            'wantToBuy',
            'buyer:id,name,avatar_url',
            'seller:id,name,avatar_url',
            'messages.sender:id,name,avatar_url',
        ]);

        $this->markUnreadMessagesAsRead($conversation, $request->user()->id);

        return Inertia::render('Messages/Show', [
            'conversation' => $this->conversationDetail($conversation, $request->user()->id),
            'messages' => $conversation->messages
                ->sortBy('created_at')
                ->values()
                ->map(fn (Message $message) => $this->messageData($message)),
        ]);
    }

    public function read(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorizeParticipant($conversation, $request->user()->id);

        $conversation->load('messages');
        $this->markUnreadMessagesAsRead($conversation, $request->user()->id);

        return response()->json([
            'unread_messages_count' => $this->totalUnreadCount($request->user()->id),
        ]);
    }

    private function markUnreadMessagesAsRead(Conversation $conversation, int $userId): void
    {
        $messageIds = $conversation->messages
            ->reject(fn (Message $message) => $message->sender_id === $userId)
            ->whereNull('read_at')
            ->pluck('id')
            ->values()
            ->all();

        if ($messageIds === []) {
            return;
        }

        Message::whereIn('id', $messageIds)->update(['read_at' => now()]);
        $conversation->messages->each(function (Message $message) use ($messageIds) {
            if (in_array($message->id, $messageIds, true)) {
                $message->read_at = now();
            }
        });

        broadcast(new MessagesRead($conversation->id, $userId, $messageIds))->toOthers();
    }

    private function conversationListItem(Conversation $conversation, int $userId): array
    {
        $lastMessage = $conversation->messages->first();

        return $this->conversationBase($conversation, $userId) + [
            'last_message' => $lastMessage ? $this->messagePreview($lastMessage) : 'Belum ada pesan.',
            'last_message_at' => $conversation->last_message_at?->diffForHumans(),
            'unread_count' => $this->conversationUnreadCount($conversation->id, $userId),
        ];
    }

    private function conversationDetail(Conversation $conversation, int $userId): array
    {
        return $this->conversationBase($conversation, $userId) + [
            'unread_count' => $this->conversationUnreadCount($conversation->id, $userId),
        ];
    }

    private function conversationBase(Conversation $conversation, int $userId): array
    {
        $otherUser = $conversation->buyer_id === $userId ? $conversation->seller : $conversation->buyer;
        $listing = $conversation->listing;
        $wantToBuy = $conversation->wantToBuy;

        return [
            'id' => $conversation->id,
            'item' => [
                'type' => $listing ? 'listing' : 'wtb',
                'id' => $listing?->id ?? $wantToBuy?->id,
                'title' => $listing?->title ?? $wantToBuy?->title ?? 'Percakapan',
                'slug' => $listing?->slug,
                'price' => $listing?->price,
                'budget_min' => $wantToBuy?->budget_min,
                'budget_max' => $wantToBuy?->budget_max,
                'photo_url' => $listing?->photos->first()?->thumbnail_url,
            ],
            'listing' => [
                'id' => $listing?->id,
                'title' => $listing?->title ?? $wantToBuy?->title ?? 'Percakapan',
                'slug' => $listing?->slug,
                'price' => $listing?->price,
                'photo_url' => $listing?->photos->first()?->thumbnail_url,
            ],
            'other_user' => [
                'id' => $otherUser->id,
                'name' => $otherUser->name,
                'avatar_url' => $otherUser->avatar_url,
            ],
        ];
    }

    private function messageData(Message $message): array
    {
        return [
            'id' => $message->id,
            'sender_id' => $message->sender_id,
            'sender_name' => $message->sender->name,
            'body' => $message->body,
            'attachments' => $message->attachments ?? [],
            'read_at' => $message->read_at?->toISOString(),
            'created_at' => $message->created_at->toISOString(),
            'created_at_human' => $message->created_at->format('H:i'),
        ];
    }

    private function messagePreview(Message $message): string
    {
        if ($message->body !== '') {
            return $message->body;
        }

        return $message->attachments ? 'Mengirim foto' : 'Pesan';
    }

    private function conversationUnreadCount(int $conversationId, int $userId): int
    {
        return Message::query()
            ->where('conversation_id', $conversationId)
            ->where('sender_id', '!=', $userId)
            ->whereNull('read_at')
            ->count();
    }

    private function totalUnreadCount(int $userId): int
    {
        return Message::query()
            ->whereNull('read_at')
            ->where('sender_id', '!=', $userId)
            ->whereHas('conversation', fn ($query) => $query
                ->where('buyer_id', $userId)
                ->orWhere('seller_id', $userId))
            ->count();
    }

    private function authorizeParticipant(Conversation $conversation, int $userId): void
    {
        abort_unless(in_array($userId, [$conversation->buyer_id, $conversation->seller_id], true), 403);
    }
}
