<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Services\AliasGenerator;
use App\Services\RecoveryCodes;
use App\Services\StudentRegistration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisterController extends Controller
{
    /** Show the sign-up form with a suggested alias kept safely in the session. */
    public function create(Request $request, AliasGenerator $aliases): View
    {
        if (! $request->session()->has('pending_alias')) {
            $request->session()->put('pending_alias', $aliases->generate());
        }

        return view('auth.register', ['alias' => $request->session()->get('pending_alias')]);
    }

    /** "Give me a different alias" */
    public function regenerateAlias(Request $request, AliasGenerator $aliases): RedirectResponse
    {
        $request->session()->put('pending_alias', $aliases->generate());

        return redirect()->route('register');
    }

    public function store(RegisterRequest $request, StudentRegistration $registration, RecoveryCodes $recoveryCodes): RedirectResponse
    {
        // SECURITY: the alias comes from the session, NEVER from the submitted form.
        $alias = $request->session()->pull('pending_alias');

        $user = $registration->register($alias, $request->validated('password'));

        Auth::login($user);
        $request->session()->regenerate(); // new session ID after login (prevents session fixation)

        // Show the new recovery codes exactly once, on the next page.
        $request->session()->flash('recovery_codes', $recoveryCodes->regenerate($user));

        return redirect()->route('recovery-codes.show');
    }
}