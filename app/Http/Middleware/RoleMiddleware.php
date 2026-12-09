<?php

namespace App\Http\Middleware;

use App\Services\AuditLogService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function __construct(
        protected AuditLogService $auditLogService
    ) {
    }
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$roles
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }

            if ($request->is('admin') || $request->is('admin/*')) {
                return redirect()->route('admin.login')->with('error', 'Vui lòng đăng nhập tài khoản quản trị để tiếp tục.');
            }

            return redirect()->route('login')->with('error', 'Vui lòng đăng nhập để tiếp tục.');
        }

        if ($user->trashed() || !$user->isActive()) {
            auth()->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Tài khoản của bạn đã bị khóa hoặc ngừng kích hoạt.'], 401);
            }

            return redirect()->route('login')->with('error', 'Tài khoản của bạn đã bị khóa hoặc ngừng kích hoạt.');
        }

        if (empty($roles)) {
            return $next($request);
        }

        if (in_array($user->role, $roles, true)) {
            return $next($request);
        }

        $this->auditLogService->record(
            'access.denied',
            $user,
            [
                'path' => $request->path(),
                'method' => $request->method(),
                'user_role' => $user->role,
                'required_roles' => $roles,
            ],
            $user,
            $request
        );

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Bạn không có quyền truy cập.'], 403);
        }

        abort(403, 'Bạn không có quyền truy cập khu vực này.');
    }
}
