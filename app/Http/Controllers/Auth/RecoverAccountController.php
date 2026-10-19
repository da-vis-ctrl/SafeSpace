<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RecoverAccountRequest;
use App\Models\User;
use App\Services\RecoveryCodes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RecoverAccountController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    private const LOCK_SECONDS = 900; // 15 minutes

    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(RecoverAccountRequest $request, RecoveryCodes $recoveryCodes): RedirectResponse
    {
        $key = 'recover|' . Str::lower((string) $request->input('alias')) . '|' . $request->ip();

        // 1. Locked after too many wrong codes?
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'recovery_code' => 'Too many attempts. Please wait ' . ceil(RateLimiter::availableIn($key) / 60) . ' minutes and try again.',
            ]);
        }

        $user = User::whereRaw('LOWER(alias) = ?', [Str::lower($request->validated('alias'))])->first();

        // 2. Use the code and change the password together: both happen, or neither does.
        //    Suspended accounts stop here, and their code is NOT used up.
        $changed = $user && ! $user->isSuspended() && DB::transaction(function () use ($user, $request, $recoveryCodes) {
            if (! $recoveryCodes->consume($user, $request->validated('recovery_code'))) {
                return false;
            }

            $user->update(['password' => $request->validated('password')]); // hashed automatically

            return true;
        });

        // 3. Same message for an unknown alias, a wrong code or a used code.
        if (! $changed) {
            RateLimiter::hit($key, self::LOCK_SECONDS);

            throw ValidationException::withMessages([
                'recovery_code' => "That alias and recovery code don't match. Check both and try again.",
            ]);
        }

        // 4. Sign the account out on every other device, then log in here with a new session ID.
        RateLimiter::clear($key);
        DB::table('sessions')->where('user_id', $user->id)->delete();
        Auth::login($user);
        $request->session()->regenerate();

        $left = $recoveryCodes->remaining($user);

        return redirect()->route('dashboard')->with(
            'status',
            "Your password has been changed. You have {$left} recovery " . Str::plural('code', $left) . ' left.'
        );
    }
}