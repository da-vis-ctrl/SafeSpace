<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CampusController extends Controller
{
    public function index(): View
    {
        return view('admin.campuses.index', ['campuses' => Campus::withCount('users')->orderBy('sort_order')->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100', Rule::unique('campuses', 'name')]]);
        Campus::create(['name' => $data['name'], 'slug' => Str::slug($data['name']) . '-' . Str::lower(Str::random(4)), 'is_active' => true, 'sort_order' => Campus::max('sort_order') + 1]);

        return back()->with('status', 'Campus added.');
    }

    public function update(Request $request, Campus $campus): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('campuses', 'name')->ignore($campus->id)],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $campus->update(['name' => $data['name'], 'is_active' => $request->boolean('is_active')]);

        return back()->with('status', 'Campus updated.');
    }
}
