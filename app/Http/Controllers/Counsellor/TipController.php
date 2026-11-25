<?php

namespace App\Http\Controllers\Counsellor;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\RoomTip;
use App\Support\ContactInfoFilter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Counsellors leave short tips at the top of a room (or every room). Students read them; nobody replies to them. */
class TipController extends Controller
{
    public function index(): View
    {
        return view('counsellor.tips', ['tips' => RoomTip::with('room:id,name')->latest()->get(), 'rooms' => Room::orderBy('sort_order')->get(['id', 'name'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'room_id' => ['nullable', Rule::exists('rooms', 'id')],
            'body' => ['required', 'string', 'max:300'],
        ], ['body.required' => 'Write the tip.']);

        if ($found = ContactInfoFilter::find($data['body'])) {
            throw ValidationException::withMessages(['body' => "Please take out {$found}. Tips are shown to every student."]);
        }

        $tip = new RoomTip($data);
        $tip->forceFill(['created_by' => $request->user()->id])->save();

        return redirect()->route('counsellor.tips')->with('status', 'Tip added. Students will see it at the top of the room.');
    }

    public function destroy(RoomTip $tip): RedirectResponse
    {
        $tip->delete();

        return redirect()->route('counsellor.tips')->with('status', 'Tip removed.');
    }
}
