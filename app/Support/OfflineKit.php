<?php

namespace App\Support;

use App\Models\WellnessResource;

/**
 * Builds the offline "safety kit" page: breathing, grounding and the confirmed crisis contacts.
 *
 * PRIVACY: the page is the same for everyone and contains nothing about any student, so it is safe for the app to keep
 * a copy on the phone (see public/sw.js). It is a plain static file, rebuilt whenever an admin changes a help entry.
 */
final class OfflineKit
{
    public static function path(): string
    {
        return config('safespace.offline_kit_path') ?: public_path('safety-kit.html');
    }

    public static function build(): void
    {
        $contacts = WellnessResource::query()->active()->crisisPanel()->where('is_verified', true)->orderBy('sort_order')->get();

        $html = view('offline.safety-kit', ['contacts' => $contacts, 'built' => now()])->render();

        file_put_contents(self::path(), $html);
    }
}
