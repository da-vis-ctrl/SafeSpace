<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

/**
 * The web app manifest, so SafeSpace can be added to a phone's home screen.
 *
 * Deliberately plain: the name on the home screen is just "SafeSpace" and the icon is
 * a heart, so the app doesn't announce "mental health" to anyone glancing at the phone.
 * The name is configurable (safespace.pwa.short_name) in case the counselling office
 * prefers something more discreet.
 */
class PwaController extends Controller
{
    public function manifest(): JsonResponse
    {
        return response()->json([
            'name' => config('app.name'),
            'short_name' => config('safespace.pwa.short_name', config('app.name')),
            'description' => __('You are not alone'),
            'lang' => app()->getLocale(),
            'start_url' => route('dashboard', absolute: false) . '?source=app',
            'scope' => '/',
            'display' => 'standalone',
            'background_color' => '#f1f5f1',
            'theme_color' => '#2f6f62',
            'icons' => [
                ['src' => asset('icons/safespace.svg'), 'sizes' => 'any', 'type' => 'image/svg+xml'],
                ['src' => asset('icons/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png'],
                ['src' => asset('icons/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png'],
                ['src' => asset('icons/maskable-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ], 200, [
            'Content-Type' => 'application/manifest+json',
            'Cache-Control' => 'public, max-age=3600',
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
