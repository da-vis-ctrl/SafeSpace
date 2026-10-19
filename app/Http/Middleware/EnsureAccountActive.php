<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** A suspension takes effect on the very next click, not just at the next login. */
class EnsureAccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isSuspended()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            // PLACEHOLDER wording: confirm with the moderation policy (same as the login message).
            return redirect()->route('login')->withErrors(['alias' => "This account can't sign in right now."]);
        }

        return $next($request);
    }
}