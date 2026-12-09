<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChatController extends Controller
{
    /**
     * Display the admin live chat inbox and selected customer conversation.
     */
    public function index(Request $request): View
    {
        $conversations = $this->getConversationList();
        $requestedId = (int) $request->query('conversation', 0);

        $activeConversation = $requestedId > 0
            ? $conversations->firstWhere('id', $requestedId)
            : $conversations->first();

        if ($activeConversation) {
            $activeConversation->messages()
                ->where('sender_type', ChatMessage::SENDER_CUSTOMER)
                ->where('is_read', false)
                ->update(['is_read' => true]);

            $activeConversation->unread_count = 0;
            $activeConversation->load(['user', 'messages.sender:id,name,role']);
        }

        return view('admin.chats.index', compact('conversations', 'activeConversation'));
    }

    /**
     * Return messages for a conversation and mark customer messages as read.
     */
    public function messages(ChatConversation $conversation): JsonResponse
    {
        $conversation->messages()
            ->where('sender_type', ChatMessage::SENDER_CUSTOMER)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $messages = $conversation->messages()
            ->with('sender:id,name,role')
            ->get()
            ->map(fn(ChatMessage $msg): array => $this->formatMessage($msg))
            ->values();

        $totalUnread = ChatMessage::where('sender_type', ChatMessage::SENDER_CUSTOMER)
            ->where('is_read', false)
            ->count();

        return response()->json([
            'conversation_id' => $conversation->id,
            'messages' => $messages,
            'total_unread' => $totalUnread,
        ]);
    }

    /**
     * Send an administrator reply into the selected customer conversation.
     */
    public function reply(Request $request, ChatConversation $conversation): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
        ], [
            'message.required' => 'Vui lòng nhập nội dung phản hồi.',
            'message.max' => 'Tin nhắn không được vượt quá 1000 ký tự.',
        ]);

        $conversation->messages()
            ->where('sender_type', ChatMessage::SENDER_CUSTOMER)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $chatMessage = $conversation->messages()->create([
            'sender_id' => $request->user()->id,
            'sender_type' => ChatMessage::SENDER_ADMIN,
            'message' => trim($validated['message']),
            'is_read' => false,
        ]);

        $conversation->update([
            'last_message_at' => now(),
        ]);

        $chatMessage->load('sender:id,name,role');

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $this->formatMessage($chatMessage),
            ], 201);
        }

        return redirect()->route('admin.chats.index', ['conversation' => $conversation->id])
            ->with('success', 'Đã gửi phản hồi cho khách hàng.');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, ChatConversation>
     */
    private function getConversationList()
    {
        return ChatConversation::with(['user:id,name,email', 'latestMessage'])
            ->withCount([
                'messages as unread_count' => function ($query): void {
                    $query->where('sender_type', ChatMessage::SENDER_CUSTOMER)
                        ->where('is_read', false);
                },
            ])
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @return array{id: int, sender_type: string, sender_name: string, message: string, time_formatted: string, is_read: bool}
     */
    private function formatMessage(ChatMessage $msg): array
    {
        $senderName = $msg->sender_type === ChatMessage::SENDER_ADMIN
            ? ($msg->sender?->name ?: 'Quản trị viên TATA')
            : ($msg->conversation?->customer_name ?: 'Khách hàng');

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
