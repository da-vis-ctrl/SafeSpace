<?php

namespace App\Http\Controllers;

use App\Models\CopingItem;
use App\Support\StudentArea;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** A private list of things that help. Owner only, encrypted. */
class CopingController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(StudentArea::allows($request->user()), 403);

        $items = CopingItem::where('user_id', $request->user()->id)->latest()->get();
        $saved = $items->pluck('text')->map(fn ($t) => mb_strtolower($t))->all();

        return view('coping.index', [
            'items' => $items,
            'suggestions' => collect(config('safespace.coping_suggestions'))->reject(fn ($s) => in_array(mb_strtolower($s), $saved, true))->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(StudentArea::allows($request->user()), 403);

        $data = $request->validate(['text' => ['required', 'string', 'max:200']], [
            'text.required' => 'Write something that helps you.',
            'text.max' => 'Keep it short: up to 200 characters.',
        ]);
        abort_if(CopingItem::where('user_id', $request->user()->id)->count() >= 50, 422, 'Your toolbox is full (50 ideas).');

        $item = new CopingItem($data);
        $item->user()->associate($request->user());
        $item->save();

        return redirect()->route('coping.index')->with('status', 'Added to your toolbox.');
    }

    public function destroy(Request $request, CopingItem $copingItem): RedirectResponse
    {
        abort_unless((int) $copingItem->user_id === $request->user()->id, 404);
        $copingItem->delete();

        return redirect()->route('coping.index')->with('status', 'Removed.');
    }
}
