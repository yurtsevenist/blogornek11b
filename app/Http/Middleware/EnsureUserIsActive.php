<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();
        if ($user && $user->is_suspended) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Hesabınız askıya alınmıştır.'], 403);
            }

            return redirect()->route('login')->withErrors([
                'email' => 'Hesabınız askıya alınmış. Ayrıntı için site yöneticisiyle iletişime geçin.',
            ]);
        }

        return $next($request);
    }
}
