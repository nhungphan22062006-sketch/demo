@php
    $captchaService = app(\App\Services\CaptchaService::class);
    $captchaContext = $context ?? 'default';
    $showChallenge = ($alwaysShow ?? true) && $captchaService->isEnabled();
    $driver = $captchaService->driver();
    $canRefresh = in_array($captchaContext, ['customer_login', 'customer_register', 'admin_login'], true);
@endphp

{{-- Honeypot trap against automated form bots --}}
<div class="d-none" aria-hidden="true">
    <label for="hp_website_{{ $captchaContext }}">Website</label>
    <input type="text" name="hp_website" id="hp_website_{{ $captchaContext }}" value="" tabindex="-1" autocomplete="off">
</div>

@if($showChallenge)
    <div class="mb-3">
        @if($driver === 'turnstile')
            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
            <div class="cf-turnstile" data-sitekey="{{ config('services.captcha.turnstile_site_key') }}"></div>
            @error('captcha_answer')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
        @elseif($driver === 'recaptcha')
            <script src="https://www.google.com/recaptcha/api.js" async defer></script>
            <div class="g-recaptcha" data-sitekey="{{ config('services.captcha.recaptcha_site_key') }}"></div>
            @error('captcha_answer')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
        @else
            @php
                $question = $captchaService->getOrIssueBuiltinQuestion(request(), $captchaContext);
                $captchaSvgUri = $captchaService->buildBuiltinSvgDataUri($question);
            @endphp
            <div class="border rounded-4 p-3 bg-white shadow-sm" style="border-color: #e5e7eb !important;">
                <div class="text-center mb-2">
                    <div class="fw-bold text-dark" style="font-size: 0.98rem;">
                        Xác minh bạn là con người
                    </div>
                    <div class="text-muted" style="font-size: 0.8rem;">
                        Giải phép tính bên dưới để tiếp tục.
                    </div>
                </div>

                <div class="position-relative border rounded-3 overflow-hidden mb-3 d-flex align-items-center justify-content-center"
                     style="background-color: #f8fafc; border-color: #e2e8f0 !important; min-height: 86px;">
                    <img src="{{ $captchaSvgUri }}"
                         alt="Phép tính xác thực chống bot"
                         class="img-fluid user-select-none"
                         style="max-height: 88px; width: 100%; object-fit: contain;"
                         data-captcha-img="{{ $captchaContext }}">
                    @if($canRefresh)
                        <button type="button"
                                class="btn btn-sm btn-light border text-secondary position-absolute top-0 end-0 m-2 py-0 px-2 rounded-2"
                                title="Đổi phép tính khác"
                                aria-label="Đổi phép tính khác"
                                data-captcha-refresh="{{ $captchaContext }}"
                                data-refresh-url="{{ route('captcha.refresh', $captchaContext) }}">
                            <i class="bi bi-arrow-clockwise"></i>
                        </button>
                    @endif
                </div>

                <div>
                    <label for="captcha_answer_{{ $captchaContext }}" class="form-label fw-semibold small text-dark mb-1">
                        Nhập câu trả lời <span class="text-danger">*</span>
                    </label>
                    <input type="text"
                           name="captcha_answer"
                           id="captcha_answer_{{ $captchaContext }}"
                           class="form-control @error('captcha_answer') is-invalid @enderror"
                           placeholder="Câu trả lời của bạn"
                           inputmode="numeric"
                           autocomplete="off"
                           data-captcha-input="{{ $captchaContext }}"
                           required>
                    @error('captcha_answer')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    @error('hp_website')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            @if($canRefresh)
                <script>
                    if (!window.__tataCaptchaRefreshBound) {
                        window.__tataCaptchaRefreshBound = true;
                        document.addEventListener('click', async function (event) {
                            const btn = event.target.closest('[data-captcha-refresh]');
                            if (!btn) {
                                return;
                            }

                            const context = btn.getAttribute('data-captcha-refresh');
                            const url = btn.getAttribute('data-refresh-url');
                            const img = document.querySelector('[data-captcha-img="' + context + '"]');
                            const input = document.querySelector('[data-captcha-input="' + context + '"]');
                            if (!url || !img) {
                                return;
                            }

                            btn.disabled = true;
                            try {
                                const response = await fetch(url, {
                                    headers: { 'Accept': 'application/json' },
                                    credentials: 'same-origin'
                                });
                                if (response.ok) {
                                    const data = await response.json();
                                    if (data.image_src) {
                                        img.src = data.image_src;
                                    }
                                    if (input) {
                                        input.value = '';
                                        input.focus();
                                    }
                                }
                            } catch (_) {
                            } finally {
                                btn.disabled = false;
                            }
                        });
                    }
                </script>
            @endif
        @endif
    </div>
@endif
