<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    /** Wrong passwords allowed for one alias (from one network) before a short lock. */
    private const MAX_ATTEMPTS = 5;

    private const LOCK_SECONDS = 60;

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $key = $this->throttleKey($request);

        // 1. Locked? Refuse before even checking the password.
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'alias' => 'Too many attempts. Please wait ' . RateLimiter::availableIn($key) . ' seconds and try again.',
            ]);
        }

        // 2. Find the alias in any capitals ("calmriver42" finds "CalmRiver42").
        $user = User::whereRaw('LOWER(alias) = ?', [Str::lower($request->validated('alias'))])->first();

        // 3. Same message whether the alias or the password is wrong: no hints for guessers.
        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            RateLimiter::hit($key, self::LOCK_SECONDS);

            throw ValidationException::withMessages([
                'alias' => "That alias and password don't match. Check both and try again.",
            ]);
        }

        // 4. Only someone with the right password ever learns the account is suspended.
        //    PLACEHOLDER wording: confirm with the moderation policy.
        if ($user->isSuspended()) {
            throw ValidationException::withMessages([
                'alias' => "This account can't sign in right now.",
            ]);
        }

        // 5. Success: reset the counter, log in, new session ID (prevents session fixation).
        RateLimiter::clear($key);
        Auth::login($user); // no "remember me": shared computers are common on campus
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();      // throw the old session away completely
        $request->session()->regenerateToken(); // and get a fresh CSRF token

        return redirect()->route('home');
    }

    /** One counter per alias per network, so one attacked alias doesn't lock out a whole hostel. */
    private function throttleKey(Request $request): string
    {
        return 'login|' . Str::lower((string) $request->input('alias')) . '|' . $request->ip();
    }
}