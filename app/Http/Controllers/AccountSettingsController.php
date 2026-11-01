<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use App\Services\AliasGenerator;
use App\Services\PersonalDataExport;
use App\Services\RecoveryCodes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AccountSettingsController extends Controller
{
    // ----- Pages (GET) -----------------------------------------------------

    /** The list of settings. Each row opens its own page. */
    public function show(Request $request, RecoveryCodes $recoveryCodes): View
    {
        return view('settings.index', [
            'user' => $request->user(),
            'codesLeft' => $recoveryCodes->remaining($request->user()),
        ]);
    }

    public function editAlias(Request $request, AliasGenerator $aliases): View
    {
        // Keep one suggested new alias in the session (never taken from a form).
        if (! $request->session()->has('pending_new_alias')) {
            $request->session()->put('pending_new_alias', $aliases->generate());
        }

        return view('settings.alias', [
            'user' => $request->user(),
            'suggestedAlias' => $request->session()->get('pending_new_alias'),
        ]);
    }

    public function editPassword(): View
    {
        return view('settings.password');
    }

    public function editRecoveryCodes(Request $request, RecoveryCodes $recoveryCodes): View
    {
        return view('settings.recovery-codes', [
            'codesLeft' => $recoveryCodes->remaining($request->user()),
        ]);
    }

    public function editExport(): View
    {
        return view('settings.export');
    }

    public function confirmDelete(Request $request): View
    {
        return view('settings.delete', ['user' => $request->user()]);
    }

    // ----- Actions (PUT / POST) -------------------------------------------

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->update(['password' => $request->validated('password')]); // hashed automatically

        // New session ID for THIS browser, then sign out every OTHER device.
        $request->session()->regenerate(true);
        DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        return redirect()->route('settings.show')
            ->with('status', 'Your password has been changed. Any other devices have been signed out.');
    }

    /** Replace ALL recovery codes. The new ones are shown once, on the Step 3.2 page. */
    public function regenerateRecoveryCodes(Request $request, RecoveryCodes $recoveryCodes): RedirectResponse
    {
        $request->validateWithBag('recoveryCodes', [
            'current_password' => ['required', 'current_password'],
        ], [
            'current_password.current_password' => "That isn't your current password.",
        ]);

        $request->session()->flash('recovery_codes', $recoveryCodes->regenerate($request->user()));

        return redirect()->route('recovery-codes.show');
    }

    /** "Suggest a different one" */
    public function suggestAlias(Request $request, AliasGenerator $aliases): RedirectResponse
    {
        $request->session()->put('pending_new_alias', $aliases->generate());

        return redirect()->route('settings.alias.edit');
    }

    public function updateAlias(Request $request, AliasGenerator $aliases): RedirectResponse
    {
        $request->validateWithBag('alias', [
            'current_password' => ['required', 'current_password'],
        ], [
            'current_password.current_password' => "That isn't your current password.",
        ]);

        // SECURITY: the new alias comes from the session, NEVER from the submitted form.
        $alias = $request->session()->get('pending_new_alias');

        if (! $alias || $aliases->isTaken($alias)) {
            $request->session()->put('pending_new_alias', $aliases->generate());

            return redirect()->route('settings.alias.edit')->withErrors(
                ['alias' => 'That alias was just taken by someone else. Here is a new suggestion; please confirm again.'],
                'alias'
            );
        }

        $request->user()->update(['alias' => $alias]);
        $request->session()->forget('pending_new_alias');

        return redirect()->route('settings.show')->with('status', "Your alias is now {$alias}.");
    }

    /** Download a copy of everything SafeSpace holds about this student. */
    public function exportData(Request $request, PersonalDataExport $export): JsonResponse
    {
        $request->validateWithBag('export', [
            'current_password' => ['required', 'current_password'],
        ], [
            'current_password.current_password' => "That isn't your current password.",
        ]);

        $filename = 'safespace-my-data-' . now()->format('Y-m-d') . '.json';

        return response()->json(
            $export->build($request->user()),
            200,
            [
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'Cache-Control' => 'no-store, private',
            ],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
    }
}