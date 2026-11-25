<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Conversation;
use App\Models\MoodEntry;
use App\Models\PeerApplication;
use App\Models\Post;
use App\Models\Report;
use App\Models\SafetyEvent;
use App\Models\SupporterProfile;
use App\Models\SupportRequest;
use App\Models\WellnessEvent;
use App\Support\Moods;
use App\Support\StudentArea;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Home: a short summary of each part of SafeSpace. Never shows anyone's private content. */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $me = $request->user();
        $student = StudentArea::allows($me);
        $hour = (int) now()->format('G');

        $data = [
            'me' => $me,
            'student' => $student,
            'greeting' => $hour < 12 ? __('Good morning') : ($hour < 17 ? __('Good afternoon') : __('Good evening')),
            'levels' => Moods::LEVELS,
            'latestPost' => Post::visible()->whereHas('room', fn ($q) => $q->where('is_active', true))->with('room:id,name,slug')->latest()->first(['id', 'room_id', 'created_at']),
            'nextEvent' => WellnessEvent::upcoming()->first(),
            'supportersReady' => SupporterProfile::listed()->where('accepting_chats', true)->count(),
        ];

        if ($student) {
            $data['todayMood'] = MoodEntry::where('user_id', $me->id)->whereDate('entry_date', now()->toDateString())->value('mood');
            $data['unreadChats'] = Conversation::where(fn ($q) => $q->where('student_id', $me->id)->orWhere('supporter_id', $me->id))
                ->get()->filter(fn (Conversation $c) => $c->isUnreadFor($me))->count();
            $data['openRequest'] = SupportRequest::where('student_id', $me->id)->whereNotIn('status', ['closed', 'cancelled'])->latest()->first();
            $data['nextSession'] = SupportRequest::where('student_id', $me->id)->where('status', 'scheduled')->where('booked_directly', true)
                ->where('scheduled_for', '>', now()->subHour())->orderBy('scheduled_for')->first();
            $data['journalCount'] = $me->journalEntries()->count();
            $data['copingCount'] = $me->copingItems()->count();
            $data['hasPlan'] = $me->safetyPlan()->exists();
            $data['hasEmergencyContact'] = $me->emergencyContact()->exists();
        }

        if ($me->hasRole(Role::Counsellor)) {
            $data['staff'] = [
                'route' => 'counsellor.home',
                'title' => __('Counsellor area'),
                'lines' => [
                    SafetyEvent::whereIn('status', ['open', 'acknowledged'])->count() . ' open safety alerts',
                    SupportRequest::whereNull('counsellor_id')->where('status', 'submitted')->count() . ' requests waiting',
                    PeerApplication::where('status', 'pending')->count() . ' peer applications',
                ],
            ];
            $data['unreadChats'] = Conversation::where('supporter_id', $me->id)->get()->filter(fn (Conversation $c) => $c->isUnreadFor($me))->count();
        } elseif ($me->hasRole(Role::Moderator)) {
            $data['staff'] = ['route' => 'moderation.home', 'title' => __('Moderation'), 'lines' => [Report::open()->count() . ' open reports']];
        } elseif ($me->hasRole(Role::Admin)) {
            $data['staff'] = ['route' => 'admin.home', 'title' => __('Admin area'), 'lines' => ['Help contacts, campuses and events']];
        }

        return view('dashboard', $data);
    }
}
