<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Language switch for visitors who aren't logged in. It only changes this visit
 * (the session). Logged-in students choose their language in Settings instead,
 * where it is saved to their account.
 */
class LanguageController extends Controller
{
    public function __invoke(Request $request, string $locale): RedirectResponse
    {
        abort_unless(array_key_exists($locale, config('safespace.locales')), 404);

        if ($request->user()) {
            return redirect()->route('settings.appearance.edit');
        }

        $request->session()->put('locale', $locale);

        // Only ever go back to a page on this site.
        $back = url()->previous();
        $sameSite = parse_url($back, PHP_URL_HOST) === $request->getHost();

        return redirect()->to($sameSite ? $back : route('home'));
    }
}
