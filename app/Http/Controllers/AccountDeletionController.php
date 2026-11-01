<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Services\AccountDeletion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AccountDeletionController extends Controller
{
    public function destroy(Request $request, AccountDeletion $deletion): RedirectResponse
    {
        $user = $request->user();

        // Staff accounts are closed by an administrator, so their duties are handed over first.
        abort_unless($user->hasRole(Role::Student, Role::PeerSupporter), 403);

        $request->validateWithBag('delete', [
            'current_password' => ['required', 'current_password'],
            'confirm' => ['required', 'in:DELETE'],
        ], [
            'current_password.current_password' => "That isn't your current password.",
            'confirm.in' => 'Type DELETE in capital letters to confirm.',
            'confirm.required' => 'Type DELETE in capital letters to confirm.',
        ]);

        Auth::logout();
        $deletion->delete($user);

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('status', 'Your account and all its data have been deleted.');
    }
}