<?php

namespace App\Http\Controllers;

use App\Services\CaptchaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CaptchaController extends Controller
{
    public function __construct(
        protected CaptchaService $captchaService
    ) {}

    /**
     * Issue a new server-side builtin math challenge and return its SVG data URI.
     */
    public function refresh(Request $request, string $context): JsonResponse
    {
        if (!$this->captchaService->isEnabled()) {
            return response()->json(['enabled' => false], 404);
        }

        $question = $this->captchaService->issueBuiltinChallenge($request, $context);

        return response()->json([
            'image_src' => $this->captchaService->buildBuiltinSvgDataUri($question),
        ]);
    }
}
