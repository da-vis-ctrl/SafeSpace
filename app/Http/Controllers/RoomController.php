<?php

namespace App\Http\Controllers;

use App\Models\Room;
use Illuminate\View\View;

class RoomController extends Controller
{
    /** All active rooms, with how many visible posts each has. */
    public function index(): View
    {
        $rooms = Room::active()
            ->withCount(['posts' => fn ($query) => $query->visible()])
            ->withMax(['posts' => fn ($query) => $query->visible()], 'created_at')
            ->get();

        return view('rooms.index', ['rooms' => $rooms]);
    }

    /** One room: its visible posts, newest first, 15 per page. */
    public function show(Room $room): View
    {
        abort_unless($room->isOpen(), 404);

        $posts = $room->posts()
            ->visible()
            ->with('author:id,alias,role')   // PRIVACY: only what the page shows, never identity data
            ->withCount(['comments' => fn ($query) => $query->visible()])
            ->latest()
            ->paginate(15);

        return view('rooms.show', ['room' => $room, 'posts' => $posts, 'tips' => \App\Models\RoomTip::for($room)->limit(3)->get()]);
    }
}
