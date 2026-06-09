<?php

namespace App\Http\Controllers;

use App\Events\MessageSent;
use App\Http\Requests\StoreMessageRequest;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\CloudinaryUploader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class MessageController extends Controller
{
    public function store(
        StoreMessageRequest $request,
        Conversation $conversation,
        CloudinaryUploader $uploader,
    ): RedirectResponse|JsonResponse {
        $user = $request->user();
        $validated = $request->validated();

        $message = DB::transaction(function () use ($conversation, $request, $uploader, $user, $validated) {
            $attachments = [];

            if ($request->hasFile('image')) {
                $uploaded = $uploader->uploadChatImage($request->file('image'));
                $attachments[] = [
                    'type' => 'image',
                    'public_id' => $uploaded['public_id'],
                    'url' => $uploaded['url'],
                    'thumbnail_url' => $uploaded['thumbnail_url'],
                ];
            }

            $message = $conversation->messages()->create([
                'sender_id' => $user->id,
                'body' => trim((string) ($validated['body'] ?? '')),
                'attachments' => $attachments,
            ]);

            $conversation->update(['last_message_at' => $message->created_at]);

            return $message;
        });

        $message->load('sender:id,name,avatar_url');
        $recipientId = $conversation->buyer_id === $user->id
            ? $conversation->seller_id
            : $conversation->buyer_id;

        broadcast(new MessageSent(
            $message,
            $recipientId,
            $this->unreadCountFor($recipientId),
        ))->toOthers();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $this->messageData($message),
            ], 201);
        }

        return back();
    }

    private function unreadCountFor(int $userId): int
    {
        return Message::query()
            ->whereNull('read_at')
            ->where('sender_id', '!=', $userId)
            ->whereHas('conversation', fn ($query) => $query
                ->where('buyer_id', $userId)
                ->orWhere('seller_id', $userId))
            ->count();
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
}
