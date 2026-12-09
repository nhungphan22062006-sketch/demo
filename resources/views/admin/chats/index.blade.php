@extends('layouts.admin')

@section('title', 'Chat Trực Tuyến Với Khách Hàng - TATA Admin')

@push('styles')
<style>
    .admin-chat-wrapper,
    .admin-chat-wrapper input,
    .admin-chat-wrapper button {
        font-family: 'Be Vietnam Pro', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
    }
    .admin-chat-wrapper .admin-chat-list-header {
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.04em;
    }
    .admin-chat-wrapper .admin-chat-conv-name {
        font-size: 0.875rem;
        font-weight: 600;
        line-height: 1.35;
    }
    .admin-chat-wrapper .admin-chat-conv-badge {
        font-size: 0.6875rem;
        font-weight: 600;
    }
    .admin-chat-wrapper .admin-chat-conv-preview {
        font-size: 0.8125rem;
        font-weight: 400;
        line-height: 1.4;
        color: #6b7280;
    }
    .admin-chat-wrapper .admin-chat-conv-time {
        font-size: 0.71875rem;
        font-weight: 500;
        font-variant-numeric: tabular-nums;
        color: #6b7280;
    }
    .admin-chat-wrapper .admin-chat-active-name {
        font-size: 1rem;
        font-weight: 700;
        line-height: 1.3;
    }
    .admin-chat-wrapper .admin-chat-active-meta {
        font-size: 0.8125rem;
        font-weight: 400;
    }
    .admin-chat-wrapper #adminChatMessages {
        height: 390px;
        overflow-y: auto;
        font-size: 0.9375rem;
        line-height: 1.55;
    }
    .admin-chat-wrapper .admin-chat-sender {
        font-size: 0.75rem;
        font-weight: 600;
        line-height: 1.25;
        letter-spacing: 0.01em;
    }
    .admin-chat-wrapper .admin-chat-bubble {
        font-size: 0.9375rem;
        font-weight: 400;
        line-height: 1.55;
        letter-spacing: 0.005em;
        max-width: 72%;
        overflow-wrap: anywhere;
        word-break: break-word;
    }
    .admin-chat-wrapper .admin-chat-time {
        font-size: 0.71875rem;
        font-weight: 500;
        line-height: 1.2;
        font-variant-numeric: tabular-nums;
        color: #6b7280;
    }
    .admin-chat-wrapper #adminChatReplyInput {
        font-size: 0.9375rem;
        font-weight: 400;
        line-height: 1.45;
    }
    .admin-chat-wrapper #adminChatReplyInput::placeholder {
        font-size: 0.875rem;
        font-weight: 400;
        color: #9ca3af;
    }
    .admin-chat-wrapper #adminChatReplyBtn {
        font-size: 0.9rem;
        font-weight: 600;
    }
</style>
@endpush

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h3 class="fw-bold text-dark mb-1">
            <i class="bi bi-chat-left-text-fill text-danger me-2"></i> Hộp Thư Chat Trực Tuyến
        </h3>
        <p class="text-muted small mb-0">Nhắn tin trực tiếp với khách hàng đang truy cập website TATA.</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white admin-chat-wrapper">
    <div class="row g-0" style="min-height: 540px;">
        {{-- Conversations List --}}
        <div class="col-md-4 col-lg-3 border-end bg-light">
            <div class="p-3 border-bottom bg-white text-uppercase text-secondary admin-chat-list-header">
                Cuộc hội thoại ({{ $conversations->count() }})
            </div>
            <div class="list-group list-group-flush" style="max-height: 490px; overflow-y: auto;">
                @forelse($conversations as $conv)
                    @php
                        $isActive = $activeConversation && $activeConversation->id === $conv->id;
                    @endphp
                    <a href="{{ route('admin.chats.index', ['conversation' => $conv->id]) }}"
                       class="list-group-item list-group-item-action py-3 px-3 border-bottom {{ $isActive ? 'bg-danger bg-opacity-10 border-start border-4 border-danger' : '' }}">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <div class="text-dark text-truncate admin-chat-conv-name">
                                {{ $conv->customer_name }}
                                @if($conv->user_id)
                                    <span class="badge bg-primary-subtle text-primary ms-1 admin-chat-conv-badge">Thành viên</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary ms-1 admin-chat-conv-badge">Khách</span>
                                @endif
                            </div>
                            @if(($conv->unread_count ?? 0) > 0)
                                <span class="badge rounded-pill bg-danger">{{ $conv->unread_count }}</span>
                            @endif
                        </div>
                        <div class="text-truncate admin-chat-conv-preview">
                            {{ $conv->latestMessage?->message ?? 'Chưa có tin nhắn' }}
                        </div>
                        @if($conv->last_message_at)
                            <div class="mt-1 admin-chat-conv-time">
                                {{ $conv->last_message_at->format('H:i d/m/Y') }}
                            </div>
                        @endif
                    </a>
                @empty
                    <div class="p-4 text-center text-muted small">
                        <i class="bi bi-chat-square-dots fs-2 d-block mb-2"></i>
                        Chưa có cuộc hội thoại nào từ khách hàng.
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Active Conversation Thread --}}
        <div class="col-md-8 col-lg-9 d-flex flex-column">
            @if($activeConversation)
                <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2 bg-white">
                    <div>
                        <h6 class="text-dark mb-0 admin-chat-active-name">{{ $activeConversation->customer_name }}</h6>
                        <div class="text-muted admin-chat-active-meta">
                            @if($activeConversation->user)
                                {{ $activeConversation->user->email }} ·
                                <a href="{{ route('admin.customers.show', $activeConversation->user->id) }}" class="text-decoration-none">Xem hồ sơ</a>
                            @else
                                Khách vãng lai trên website
                            @endif
                        </div>
                    </div>
                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                        <i class="bi bi-circle-fill me-1" style="font-size: 0.5rem;"></i> Trực tuyến
                    </span>
                </div>

                <div id="adminChatMessages" class="p-3 flex-grow-1 bg-light">
                    @foreach($activeConversation->messages as $msg)
                        @if($msg->sender_type === \App\Models\ChatMessage::SENDER_ADMIN)
                            <div class="d-flex flex-column align-items-end mb-2">
                                <span class="text-muted mb-1 admin-chat-sender">{{ $msg->sender?->name ?? 'Quản trị viên' }}</span>
                                <div class="bg-danger text-white px-3 py-2 rounded-3 shadow-sm admin-chat-bubble">
                                    {{ $msg->message }}
                                </div>
                                <span class="mt-1 admin-chat-time">{{ $msg->created_at?->format('H:i d/m') }}</span>
                            </div>
                        @else
                            <div class="d-flex flex-column align-items-start mb-2">
                                <span class="text-dark mb-1 admin-chat-sender">{{ $activeConversation->customer_name }}</span>
                                <div class="bg-white text-dark border px-3 py-2 rounded-3 shadow-sm admin-chat-bubble">
                                    {{ $msg->message }}
                                </div>
                                <span class="mt-1 admin-chat-time">{{ $msg->created_at?->format('H:i d/m') }}</span>
                            </div>
                        @endif
                    @endforeach
                </div>

                <form id="adminChatReplyForm"
                      action="{{ route('admin.chats.reply', $activeConversation->id) }}"
                      method="POST"
                      class="p-3 bg-white border-top">
                    @csrf
                    <div class="input-group">
                        <input type="text"
                               name="message"
                               id="adminChatReplyInput"
                               class="form-control rounded-start-pill ps-3"
                               placeholder="Nhập tin nhắn trả lời khách hàng..."
                               maxlength="1000"
                               autocomplete="off"
                               required>
                        <button type="submit" id="adminChatReplyBtn" class="btn btn-danger rounded-end-pill px-4">
                            <i class="bi bi-send-fill me-1"></i> Gửi
                        </button>
                    </div>
                </form>
            @else
                <div class="d-flex flex-column align-items-center justify-content-center h-100 p-5 text-muted text-center">
                    <i class="bi bi-chat-dots fs-1 mb-2"></i>
                    <p class="mb-0">Chọn một cuộc hội thoại ở bên trái để bắt đầu nhắn tin với khách hàng.</p>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@if($activeConversation)
@push('scripts')
<script>
    (function () {
        const box = document.getElementById('adminChatMessages');
        const form = document.getElementById('adminChatReplyForm');
        const input = document.getElementById('adminChatReplyInput');
        const sendBtn = document.getElementById('adminChatReplyBtn');
        if (!box || !form || !input) {
            return;
        }

        const messagesUrl = @json(route('admin.chats.messages', $activeConversation->id));
        const replyUrl = @json(route('admin.chats.reply', $activeConversation->id));
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        box.scrollTop = box.scrollHeight;
        let lastSignature = '';

        function esc(value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function render(messages) {
            const sig = messages.map(m => `${m.id}:${m.is_read}`).join('|');
            if (sig === lastSignature) {
                return;
            }
            lastSignature = sig;

            box.innerHTML = messages.map(msg => {
                if (msg.sender_type === 'admin') {
                    return `
                        <div class="d-flex flex-column align-items-end mb-2">
                            <span class="text-muted mb-1 admin-chat-sender">${esc(msg.sender_name)}</span>
                            <div class="bg-danger text-white px-3 py-2 rounded-3 shadow-sm admin-chat-bubble">
                                ${esc(msg.message)}
                            </div>
                            <span class="mt-1 admin-chat-time">${esc(msg.time_formatted)}</span>
                        </div>
                    `;
                }

                return `
                    <div class="d-flex flex-column align-items-start mb-2">
                        <span class="text-dark mb-1 admin-chat-sender">${esc(msg.sender_name)}</span>
                        <div class="bg-white text-dark border px-3 py-2 rounded-3 shadow-sm admin-chat-bubble">
                            ${esc(msg.message)}
                        </div>
                        <span class="mt-1 admin-chat-time">${esc(msg.time_formatted)}</span>
                    </div>
                `;
            }).join('');

            box.scrollTop = box.scrollHeight;
        }

        async function refreshMessages() {
            try {
                const res = await fetch(messagesUrl, {
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin'
                });
                if (!res.ok) {
                    return;
                }
                const data = await res.json();
                render(data.messages || []);
            } catch (_) {
            }
        }

        form.addEventListener('submit', async function (event) {
            event.preventDefault();
            const text = input.value.trim();
            if (!text) {
                return;
            }

            sendBtn.disabled = true;
            try {
                const res = await fetch(replyUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({ message: text })
                });
                if (res.ok) {
                    input.value = '';
                    await refreshMessages();
                }
            } catch (_) {
            } finally {
                sendBtn.disabled = false;
                input.focus();
            }
        });

        setInterval(refreshMessages, 3500);
    })();
</script>
@endpush
@endif
