<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Campus;
use App\Models\WellnessResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admins enter help contacts and places ON BEHALF of the counselling office.
 * SAFETY: "confirmed" may be ticked only after the details were confirmed with the counselling office, or (for a
 * publicly listed entry) checked against the public source written on the entry, with the date.
 */
class ResourceController extends Controller
{
    public function index(): View
    {
        return view('admin.resources.index', [
            'resources' => WellnessResource::with('campus:id,name')->orderBy('category')->orderBy('sort_order')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.resources.form', ['resource' => new WellnessResource(['is_active' => true, 'category' => 'counselling', 'listing_basis' => 'office']), 'campuses' => Campus::active()->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $resource = new WellnessResource();
        $this->save($request, $resource);
        \App\Support\OfflineKit::build();

        return redirect()->route('admin.resources.index')->with('status', 'The entry has been added.');
    }

    public function edit(WellnessResource $resource): View
    {
        return view('admin.resources.form', ['resource' => $resource, 'campuses' => Campus::active()->get()]);
    }

    public function update(Request $request, WellnessResource $resource): RedirectResponse
    {
        $this->save($request, $resource);

        \App\Support\OfflineKit::build();

        return redirect()->route('admin.resources.index')->with('status', 'The entry has been updated.');
    }

    private function save(Request $request, WellnessResource $resource): void
    {
        $data = $request->validate([
            'category' => ['required', Rule::in(['emergency', 'counselling', 'self_help', 'article'])],
            'service_type' => ['nullable', Rule::in(array_keys(config('safespace.service_types')))],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:5000'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+\s\/()-]+$/'],
            'whatsapp' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+\s-]+$/'],
            'url' => ['nullable', 'url:https', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'opening_hours' => ['nullable', 'string', 'max:150'],
            'campus_id' => ['nullable', Rule::exists('campuses', 'id')],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'listing_basis' => ['nullable', Rule::in(['office', 'public'])],
            'source_url' => ['nullable', 'url:https', 'max:255', 'required_if:listing_basis,public'],
            'last_checked_on' => ['nullable', 'date', 'before_or_equal:today', 'required_if:listing_basis,public'],
            'confirmed' => ['nullable', 'boolean'],
        ], [
            'phone.regex' => 'Use only numbers, spaces, +, -, / and brackets.',
            'whatsapp.regex' => 'Use only numbers, spaces, + and -. Include the country code, e.g. +254.',
            'url.url' => 'Enter a full secure web address starting with https://',
            'source_url.url' => 'Enter a full secure web address starting with https://',
            'source_url.required_if' => 'For a publicly listed entry, add the page where you checked the details.',
            'last_checked_on.required_if' => 'For a publicly listed entry, say the date you checked the details.',
        ]);

        $data['listing_basis'] = $data['listing_basis'] ?? 'office';

        $wasVerified = (bool) $resource->is_verified;
        $verified = $request->boolean('confirmed');

        $resource->fill(collect($data)->except('confirmed')->all() + ['sort_order' => $data['sort_order'] ?? 0]);
        $resource->forceFill([
            'is_active' => $request->boolean('is_active'),
            'show_in_crisis_panel' => $request->boolean('show_in_crisis_panel'),
            'is_verified' => $verified,
            'verified_at' => $verified ? ($wasVerified ? $resource->verified_at : now()) : null,
        ])->save();

        if ($verified !== $wasVerified) {
            AuditLog::record($request->user(), $verified ? 'RESOURCE_VERIFIED' : 'RESOURCE_UNVERIFIED', $resource, $resource->isPublicListing() ? 'Checked against a public source' : 'Confirmed with the counselling office');
        }
    }
}
