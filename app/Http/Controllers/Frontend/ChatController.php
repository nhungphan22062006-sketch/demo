<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    /**
     * Fetch messages and unread admin reply count for the current visitor or customer.
     */
    public function index(Request $request): JsonResponse
    {
        $conversation = $this->resolveConversation($request, false);

        if (!$conversation) {
            return response()->json([
                'conversation_id' => null,
                'messages' => [],
                'unread_count' => 0,
            ]);
        }

        if ($request->boolean('mark_read')) {
            $conversation->messages()
                ->where('sender_type', ChatMessage::SENDER_ADMIN)
                ->where('is_read', false)
                ->update(['is_read' => true]);
        }

        $messages = $conversation->messages()
            ->with('sender:id,name,role')
            ->get()
            ->map(fn (ChatMessage $msg): array => $this->formatMessage($msg))
            ->values();

        $unreadCount = $conversation->messages()
            ->where('sender_type', ChatMessage::SENDER_ADMIN)
            ->where('is_read', false)
            ->count();

        return response()->json([
            'conversation_id' => $conversation->id,
            'customer_name' => $conversation->customer_name,
            'messages' => $messages,
            'unread_count' => $unreadCount,
        ]);
    }

    /**
     * Store a new message sent by a customer or guest visitor.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
            'customer_name' => ['nullable', 'string', 'max:100'],
        ], [
            'message.required' => 'Vui lòng nhập nội dung tin nhắn.',
            'message.max' => 'Tin nhắn không được vượt quá 1000 ký tự.',
        ]);

        $conversation = $this->resolveConversation($request, true, $validated['customer_name'] ?? null);

        $chatMessage = $conversation->messages()->create([
            'sender_id' => $request->user()?->id,
            'sender_type' => ChatMessage::SENDER_CUSTOMER,
            'message' => trim($validated['message']),
            'is_read' => false,
        ]);

        $conversation->update([
            'last_message_at' => now(),
        ]);

        $chatMessage->load('sender:id,name,role');

        return response()->json([
            'conversation_id' => $conversation->id,
            'message' => $this->formatMessage($chatMessage),
        ], 201);
    }

    private function resolveConversation(Request $request, bool $createIfMissing, ?string $guestName = null): ?ChatConversation
    {
        $user = $request->user();
        $sessionToken = $request->hasSession() ? (string) $request->session()->get('chat_guest_token', '') : '';

        if ($user) {
            $conversation = ChatConversation::where('user_id', $user->id)->first();

            if (!$conversation && $sessionToken !== '') {
                $guestConversation = ChatConversation::where('guest_token', $sessionToken)
                    ->whereNull('user_id')
                    ->first();
                if ($guestConversation) {
                    $guestConversation->update([
                        'user_id' => $user->id,
                        'customer_name' => $user->name,
                        'customer_email' => $user->email,
                    ]);
                    $conversation = $guestConversation;
                }
            }

            if (!$conversation && $createIfMissing) {
                $conversation = ChatConversation::create([
                    'user_id' => $user->id,
                    'customer_name' => $user->name,
                    'customer_email' => $user->email,
                    'last_message_at' => now(),
                ]);
            }

            return $conversation;
        }

        if ($sessionToken === '') {
            if (!$createIfMissing) {
                return null;
            }
            $sessionToken = Str::random(40);
            if ($request->hasSession()) {
                $request->session()->put('chat_guest_token', $sessionToken);
            }
        }

        $conversation = ChatConversation::where('guest_token', $sessionToken)->first();
        $cleanName = trim((string) $guestName);

        if (!$conversation && $createIfMissing) {
            $conversation = ChatConversation::create([
                'guest_token' => $sessionToken,
                'customer_name' => $cleanName !== '' ? $cleanName : 'Khách vãng lai',
                'last_message_at' => now(),
            ]);
        } elseif ($conversation && $cleanName !== '' && $conversation->customer_name === 'Khách vãng lai') {
            $conversation->update(['customer_name' => $cleanName]);
        }

        return $conversation;
    }

    /**
     * @return array{id: int, sender_type: string, sender_name: string, message: string, time_formatted: string, is_read: bool}
     */
    private function formatMessage(ChatMessage $msg): array
    {
        $senderName = $msg->sender_type === ChatMessage::SENDER_ADMIN
            ? ($msg->sender?->name ?: 'Quản trị viên TATA')
            : ($msg->sender?->name ?: 'Bạn');

        return [
            'id' => $msg->id,
            'sender_type' => $msg->sender_type,
            'sender_name' => $senderName,
            'message' => $msg->message,
            'time_formatted' => $msg->created_at?->format('H:i d/m') ?? '',
            'is_read' => (bool) $msg->is_read,
        ];
    }
}
