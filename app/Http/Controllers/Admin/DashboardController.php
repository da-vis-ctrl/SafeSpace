<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\User;
use App\Models\WellnessResource;
use Illuminate\View\View;

/** Admins manage accounts and settings, not content. They never see journals, chats or counselling content. */
class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'counts' => [
                'accounts' => User::count(),
                'unverified' => WellnessResource::where('is_verified', false)->where('is_active', true)->count(),
                'campuses' => Campus::count(),
            ],
        ]);
    }
}
