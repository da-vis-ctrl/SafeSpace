<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Appearance (colour theme, light/dark), language and campus. */
class PreferencesController extends Controller
{
    public function editAppearance(Request $request): View
    {
        return view('settings.appearance', [
            'user' => $request->user(),
            'themes' => config('safespace.themes'),
            'modes' => config('safespace.color_modes'),
            'locales' => config('safespace.locales'),
            'textSizes' => config('safespace.text_sizes'),
        ]);
    }

    public function updateAppearance(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'theme' => ['required', Rule::in(array_keys(config('safespace.themes')))],
            'color_mode' => ['required', Rule::in(array_keys(config('safespace.color_modes')))],
            'locale' => ['required', Rule::in(array_keys(config('safespace.locales')))],
            'text_size' => ['required', Rule::in(array_keys(config('safespace.text_sizes')))],
        ], [
            'text_size.in' => 'Choose one of the text sizes.',
            'theme.in' => 'Choose one of the colour themes.',
            'color_mode.in' => 'Choose light, dark or match my device.',
            'locale.in' => 'Choose one of the languages.',
        ]);

        $user = $request->user();
        $user->forceFill($data + ['reduce_motion' => $request->boolean('reduce_motion'), 'high_contrast' => $request->boolean('high_contrast')])->save();

        return redirect()->route('settings.appearance.edit')
            ->with('status', __('Your appearance settings have been saved.'));
    }

    public function editCampus(Request $request): View
    {
        return view('settings.campus', [
            'user' => $request->user(),
            'campuses' => Campus::active()->get(),
        ]);
    }

    public function updateCampus(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'campus_id' => ['nullable', Rule::exists('campuses', 'id')->where('is_active', true)],
        ], [
            'campus_id.exists' => 'Choose a campus from the list.',
        ]);

        $request->user()->forceFill(['campus_id' => $data['campus_id'] ?? null])->save();

        return redirect()->route('settings.show')->with('status', 'Your campus has been saved.');
    }
}
