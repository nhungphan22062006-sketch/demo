<style>
    #tataCustomerChatWidget,
    #tataCustomerChatWidget input,
    #tataCustomerChatWidget button {
        font-family: 'Be Vietnam Pro', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
    }
    #tataCustomerChatWidget .tata-chat-title {
        font-size: 0.92rem;
        font-weight: 700;
        line-height: 1.3;
        letter-spacing: -0.01em;
    }
    #tataCustomerChatWidget .tata-chat-subtitle {
        font-size: 0.75rem;
        font-weight: 400;
        line-height: 1.35;
        color: rgba(255, 255, 255, 0.85);
    }
    #tataCustomerChatWidget #tataChatMessages {
        height: 290px;
        overflow-y: auto;
        font-size: 0.9rem;
        line-height: 1.55;
    }
    #tataCustomerChatWidget .tata-chat-empty {
        font-size: 0.84rem;
        font-weight: 400;
        line-height: 1.55;
        color: #6b7280;
    }
    #tataCustomerChatWidget .tata-chat-sender {
        font-size: 0.75rem;
        font-weight: 600;
        line-height: 1.25;
        letter-spacing: 0.01em;
    }
    #tataCustomerChatWidget .tata-chat-bubble {
        font-size: 0.9rem;
        font-weight: 400;
        line-height: 1.55;
        letter-spacing: 0.005em;
        max-width: 82%;
        overflow-wrap: anywhere;
        word-break: break-word;
    }
    #tataCustomerChatWidget .tata-chat-time {
        font-size: 0.6875rem;
        font-weight: 500;
        line-height: 1.2;
        font-variant-numeric: tabular-nums;
        color: #6b7280;
    }
    #tataCustomerChatWidget #tataChatGuestName,
    #tataCustomerChatWidget #tataChatInput {
        font-size: 0.875rem;
        font-weight: 400;
        line-height: 1.45;
    }
    #tataCustomerChatWidget #tataChatGuestName::placeholder,
    #tataCustomerChatWidget #tataChatInput::placeholder {
        font-size: 0.84rem;
        font-weight: 400;
        color: #9ca3af;
    }
    #tataCustomerChatWidget #tataChatError {
        font-size: 0.8rem;
        font-weight: 500;
        line-height: 1.4;
    }
    #tataCustomerChatWidget #tataChatToggleBtn {
        font-size: 0.875rem;
        font-weight: 600;
        letter-spacing: 0.005em;
    }
</style>

<div id="tataCustomerChatWidget" class="position-fixed" style="bottom: 20px; right: 20px; z-index: 1060;">
    {{-- Chat popup panel --}}
    <div id="tataChatPanel"
        class="card border-0 shadow-lg rounded-4 overflow-hidden mb-2 d-none"
        style="width: 340px; max-width: calc(100vw - 24px);">
        <div class="bg-tata text-white px-3 py-2 d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <span class="rounded-circle bg-white text-tata d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 34px; height: 34px;">
                    <i class="bi bi-headset fs-6"></i>
                </span>
                <div class="min-w-0">
                    <div class="tata-chat-title text-truncate">Hỗ Trợ Trực Tuyến TATA</div>
                    <div class="tata-chat-subtitle text-truncate">Nhắn tin trực tiếp với Quản trị viên</div>
                </div>
            </div>
            <button type="button" id="tataChatCloseBtn" class="btn btn-sm text-white border-0 p-1" aria-label="Đóng khung chat">
                <i class="bi bi-dash-lg fs-6"></i>
            </button>
        </div>

        <div id="tataChatMessages"
            class="p-3 bg-light">
            <div class="text-center tata-chat-empty py-4" id="tataChatEmptyState">
                <i class="bi bi-chat-heart text-tata fs-3 d-block mb-2"></i>
                Xin chào! Hãy nhắn tin cho quản trị viên TATA nếu bạn cần tư vấn món ăn hoặc hỗ trợ đơn hàng.
            </div>
        </div>

        <div id="tataChatError" class="px-3 py-1 bg-danger-subtle text-danger d-none"></div>

        <form id="tataChatForm" class="p-2 bg-white border-top">
            @guest
            <div class="mb-2" id="tataGuestNameWrapper">
                <input type="text"
                    id="tataChatGuestName"
                    class="form-control form-control-sm"
                    placeholder="Tên của bạn (tùy chọn)"
                    maxlength="100">
            </div>
            @endguest
            <div class="input-group input-group-sm">
                <input type="text"
                    id="tataChatInput"
                    class="form-control rounded-start-pill ps-3"
                    placeholder="Nhập tin nhắn..."
                    maxlength="1000"
                    autocomplete="off"
                    required>
                <button type="submit" id="tataChatSendBtn" class="btn btn-tata rounded-end-pill px-3" aria-label="Gửi tin nhắn">
                    <i class="bi bi-send-fill"></i>
                </button>
            </div>
        </form>
    </div>

    {{-- Floating launcher button --}}
    <div class="d-flex justify-content-end">
        <button type="button"
            id="tataChatToggleBtn"
            class="btn btn-tata rounded-pill shadow-lg px-3 py-2 d-inline-flex align-items-center gap-2 position-relative"
            aria-label="Mở khung chat hỗ trợ">
            <i class="bi bi-chat-dots-fill fs-5"></i>
            <span>Chat với TATA</span>
            <span id="tataChatUnreadBadge"
                class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-warning text-dark d-none">
                0
            </span>
        </button>
    </div>
</div>

@push('scripts')
<script>
    (function() {
        const panel = document.getElementById('tataChatPanel');
        const toggleBtn = document.getElementById('tataChatToggleBtn');
        const closeBtn = document.getElementById('tataChatCloseBtn');
        const messagesBox = document.getElementById('tataChatMessages');
        const form = document.getElementById('tataChatForm');
        const input = document.getElementById('tataChatInput');
        const guestNameInput = document.getElementById('tataChatGuestName');
        const guestNameWrapper = document.getElementById('tataGuestNameWrapper');
        const sendBtn = document.getElementById('tataChatSendBtn');
        const unreadBadge = document.getElementById('tataChatUnreadBadge');
        const errorBox = document.getElementById('tataChatError');

        if (!panel || !toggleBtn || !messagesBox || !form || !input) {
            return;
        }

        const fetchUrl = @json(route('chat.messages'));
        const storeUrl = @json(route('chat.store'));
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        let isOpen = false;
        let lastRenderedSignature = '';

        function esc(value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function updateBadge(count) {
            const total = parseInt(count, 10) || 0;
            unreadBadge.textContent = total > 99 ? '99+' : String(total);
            unreadBadge.classList.toggle('d-none', total <= 0 || isOpen);
        }

        function renderMessages(messages) {
            if (!Array.isArray(messages) || messages.length === 0) {
                if (lastRenderedSignature !== 'empty') {
                    messagesBox.innerHTML = `
                        <div class="text-center tata-chat-empty py-4">
                            <i class="bi bi-chat-heart text-tata fs-3 d-block mb-2"></i>
                            Xin chào! Hãy nhắn tin cho quản trị viên TATA nếu bạn cần tư vấn món ăn hoặc hỗ trợ đơn hàng.
                        </div>
                    `;
                    lastRenderedSignature = 'empty';
                }
                return;
            }

            if (guestNameWrapper) {
                guestNameWrapper.classList.add('d-none');
            }

            const signature = messages.map(m => `${m.id}:${m.is_read}`).join('|');
            if (signature === lastRenderedSignature) {
                return;
            }
            lastRenderedSignature = signature;

            messagesBox.innerHTML = messages.map(msg => {
                const isCustomer = msg.sender_type === 'customer';
                if (isCustomer) {
                    return `
                        <div class="d-flex flex-column align-items-end mb-2">
                            <div class="bg-tata text-white px-3 py-2 rounded-3 shadow-sm tata-chat-bubble">
                                ${esc(msg.message)}
                            </div>
                            <span class="tata-chat-time mt-1">${esc(msg.time_formatted)}</span>
                        </div>
                    `;
                }

                return `
                    <div class="d-flex flex-column align-items-start mb-2">
                        <span class="tata-chat-sender text-danger mb-1">${esc(msg.sender_name)}</span>
                        <div class="bg-white text-dark border px-3 py-2 rounded-3 shadow-sm tata-chat-bubble">
                            ${esc(msg.message)}
                        </div>
                        <span class="tata-chat-time mt-1">${esc(msg.time_formatted)}</span>
                    </div>
                `;
            }).join('');

            messagesBox.scrollTop = messagesBox.scrollHeight;
        }

        async function loadMessages(markRead) {
            try {
                const url = markRead ? `${fetchUrl}?mark_read=1` : fetchUrl;
                const response = await fetch(url, {
                    headers: {
                        'Accept': 'application/json'
                    },
                    credentials: 'same-origin'
                });
                if (!response.ok) {
                    return;
                }
                const data = await response.json();
                renderMessages(data.messages || []);
                updateBadge(data.unread_count || 0);
            } catch (_) {}
        }

        function setOpen(open) {
            isOpen = open;
            panel.classList.toggle('d-none', !open);
            if (open) {
                updateBadge(0);
                loadMessages(true);
                input.focus();
            }
        }

        toggleBtn.addEventListener('click', function() {
            setOpen(!isOpen);
        });

        if (closeBtn) {
            closeBtn.addEventListener('click', function() {
                setOpen(false);
            });
        }

        form.addEventListener('submit', async function(event) {
            event.preventDefault();
            const text = input.value.trim();
            if (!text) {
                return;
            }

            errorBox.classList.add('d-none');
            errorBox.textContent = '';
            sendBtn.disabled = true;

            try {
                const payload = {
                    message: text,
                    customer_name: guestNameInput ? guestNameInput.value.trim() : null
                };
                const response = await fetch(storeUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify(payload)
                });

                if (!response.ok) {
                    const errData = await response.json().catch(() => ({}));
                    errorBox.textContent = errData.message || 'Không thể gửi tin nhắn. Vui lòng thử lại.';
                    errorBox.classList.remove('d-none');
                    return;
                }

                input.value = '';
                await loadMessages(true);
            } catch (_) {
                errorBox.textContent = 'Lỗi kết nối. Vui lòng thử lại.';
                errorBox.classList.remove('d-none');
            } finally {
                sendBtn.disabled = false;
                input.focus();
            }
        });

        loadMessages(false);
        setInterval(function() {
            loadMessages(isOpen);
        }, 4000);
    })();
</script>
@endpush