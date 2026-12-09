<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class CaptchaService
{
    public function isEnabled(): bool
    {
        return (bool) config('services.captcha.enabled', true);
    }

    public function driver(): string
    {
        return (string) config('services.captcha.driver', 'builtin');
    }

    /**
     * Issue a server-side math challenge stored in the user's session.
     */
    public function issueBuiltinChallenge(Request $request, string $context): string
    {
        $a = random_int(2, 15);
        $b = random_int(1, 9);
        $question = "{$a} + {$b} = ?";

        if ($request->hasSession()) {
            $request->session()->put("captcha.{$context}", [
                'question' => $question,
                'answer' => (string) ($a + $b),
                'issued_at' => now()->timestamp,
            ]);
        }

        return $question;
    }

    /**
     * Get the current challenge question or create a fresh one.
     */
    public function getOrIssueBuiltinQuestion(Request $request, string $context): string
    {
        if ($request->hasSession()) {
            $existingQuestion = $request->session()->get("captcha.{$context}.question");
            $existingAnswer = $request->session()->get("captcha.{$context}.answer");
            if (
                is_string($existingQuestion) && $existingQuestion !== '' &&
                is_string($existingAnswer) && $existingAnswer !== ''
            ) {
                return $existingQuestion;
            }
        }

        return $this->issueBuiltinChallenge($request, $context);
    }

    /**
     * Render the builtin math challenge as a noisy, handwritten-style SVG data URI.
     */
    public function buildBuiltinSvgDataUri(string $question): string
    {
        $width = 360;
        $height = 88;

        $noiseDots = '';
        for ($i = 0; $i < 42; $i++) {
            $cx = random_int(6, $width - 6);
            $cy = random_int(6, $height - 6);
            $r = random_int(8, 16) / 10;
            $opacity = random_int(25, 50) / 100;
            $noiseDots .= "<circle cx=\"{$cx}\" cy=\"{$cy}\" r=\"{$r}\" fill=\"#94a3b8\" opacity=\"{$opacity}\"/>";
        }

        $noiseLines = '';
        for ($i = 0; $i < 3; $i++) {
            $x1 = random_int(8, 50);
            $y1 = random_int(14, $height - 14);
            $cx1 = random_int(100, 160);
            $cy1 = random_int(10, $height - 10);
            $cx2 = random_int(200, 260);
            $cy2 = random_int(10, $height - 10);
            $x2 = random_int($width - 50, $width - 8);
            $y2 = random_int(14, $height - 14);
            $noiseLines .= "<path d=\"M {$x1} {$y1} C {$cx1} {$cy1}, {$cx2} {$cy2}, {$x2} {$y2}\" fill=\"none\" stroke=\"#cbd5e1\" stroke-width=\"1.2\" opacity=\"0.75\"/>";
        }

        $tokens = preg_split('/\s+/', trim($question)) ?: [$question];
        $count = max(1, count($tokens));
        $paddingX = 34;
        $usableWidth = $width - ($paddingX * 2);
        $step = $usableWidth / $count;

        $textNodes = '';
        foreach ($tokens as $index => $token) {
            $escaped = htmlspecialchars($token, ENT_QUOTES, 'UTF-8');
            $x = (int) round($paddingX + ($step * ($index + 0.5)) + random_int(-3, 3));
            $y = 55 + random_int(-4, 4);
            $angle = random_int(-7, 7);
            $fontSize = in_array($token, ['+', '=', '?'], true) ? random_int(30, 34) : random_int(32, 36);

            $textNodes .= "<text x=\"{$x}\" y=\"{$y}\" text-anchor=\"middle\" font-family=\"'Segoe Print', 'Comic Sans MS', 'Chalkboard SE', cursive, sans-serif\" font-size=\"{$fontSize}\" font-weight=\"600\" fill=\"#1e293b\" transform=\"rotate({$angle} {$x} {$y})\">{$escaped}</text>";
        }

        $svg = "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 {$width} {$height}\" width=\"{$width}\" height=\"{$height}\" role=\"img\" aria-label=\"Phép tính xác thực chống bot\">"
            . "<rect width=\"{$width}\" height=\"{$height}\" rx=\"8\" fill=\"#f8fafc\"/>"
            . $noiseLines
            . $noiseDots
            . $textNodes
            . '</svg>';

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    /**
     * Detect whether the honeypot field was filled by an automated bot.
     */
    public function isBotDetected(Request $request): bool
    {
        return $request->filled('hp_website');
    }

    /**
     * Verify honeypot and server-side CAPTCHA token/answer.
     */
    public function verify(Request $request, string $context): bool
    {
        if ($this->isBotDetected($request)) {
            return false;
        }

        if (!$this->isEnabled()) {
            return true;
        }

        return match ($this->driver()) {
            'turnstile' => $this->verifyTurnstile($request),
            'recaptcha' => $this->verifyRecaptcha($request),
            default => $this->verifyBuiltin($request, $context),
        };
    }

    private function verifyBuiltin(Request $request, string $context): bool
    {
        if (!$request->hasSession()) {
            return false;
        }

        $expected = $request->session()->pull("captcha.{$context}.answer");
        $request->session()->forget("captcha.{$context}");

        $provided = trim((string) $request->input('captcha_answer', ''));

        return is_string($expected) && $expected !== '' && hash_equals($expected, $provided);
    }

    private function verifyTurnstile(Request $request): bool
    {
        $token = trim((string) $request->input('cf-turnstile-response', ''));
        $secret = (string) config('services.captcha.turnstile_secret_key', '');
        if ($token === '' || $secret === '') {
            return false;
        }

        try {
            $response = Http::asForm()->timeout(5)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => $secret,
                'response' => $token,
                'remoteip' => $request->ip(),
            ]);

            return $response->successful() && (bool) $response->json('success', false);
        } catch (\Throwable) {
            return false;
        }
    }

    private function verifyRecaptcha(Request $request): bool
    {
        $token = trim((string) $request->input('g-recaptcha-response', ''));
        $secret = (string) config('services.captcha.recaptcha_secret_key', '');
        if ($token === '' || $secret === '') {
            return false;
        }

        try {
            $response = Http::asForm()->timeout(5)->post('https://www.google.com/recaptcha/api/siteverify', [
                'secret' => $secret,
                'response' => $token,
                'remoteip' => $request->ip(),
            ]);

            return $response->successful() && (bool) $response->json('success', false);
        } catch (\Throwable) {
            return false;
        }
    }
}
