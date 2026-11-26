<?php

use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\RecoveryCodeController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RecoverAccountController;
use App\Http\Controllers\AccountSettingsController;
use App\Http\Controllers\AccountDeletionController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\MoodController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\CounsellingController;
use App\Http\Controllers\Counsellor\DashboardController as CounsellorDashboardController;
use App\Http\Controllers\Counsellor\RequestController as CounsellorRequestController;
use App\Http\Controllers\Counsellor\SafetyEventController;
use App\Http\Controllers\Counsellor\ChatAlertController;
use App\Http\Controllers\Counsellor\PeerApplicationController as CounsellorPeerApplicationController;
use App\Http\Controllers\Counsellor\ProfileVerificationController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\PeerApplicationController;
use App\Http\Controllers\SupporterDirectoryController;
use App\Http\Controllers\SupporterProfileController;
use App\Http\Controllers\CommunityEventController;
use App\Http\Controllers\TrainingController;
use App\Http\Controllers\ProgrammeController;
use App\Http\Controllers\Counsellor\TipController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CounsellorDirectoryController;
use App\Http\Controllers\Counsellor\ProfileController as CounsellorProfileController;
use App\Http\Controllers\Counsellor\AvailabilityController;
use App\Http\Controllers\Counsellor\SessionController as CounsellorSessionController;
use App\Http\Controllers\Admin\ReportsController;
use App\Http\Controllers\Admin\AlertResponseController;
use App\Http\Controllers\Settings\EmergencyContactController as SettingsEmergencyContactController;
use App\Http\Controllers\Counsellor\EmergencyContactController as CounsellorEmergencyContactController;
use App\Http\Controllers\Moderation\EventReviewController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventManagementController;
use App\Http\Controllers\HelpDirectoryController;
use App\Http\Controllers\Moderation\QueueController as ModerationQueueController;
use App\Http\Controllers\ReactionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\CopingController;
use App\Http\Controllers\SafetyPlanController;
use App\Http\Controllers\Admin\CampusController as AdminCampusController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ResourceController as AdminResourceController;
use App\Http\Controllers\Settings\PreferencesController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\PwaController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\Counsellor\QuestionAnswerController;
use App\Http\Controllers\Settings\DataAccessController;
use App\Http\Controllers\Admin\InsightsController;
use Illuminate\Support\Facades\Route;

// Public pages
Route::view('/', 'home')->name('home');
Route::view('/terms', 'legal.terms')->name('terms');
Route::view('/privacy', 'legal.privacy')->name('privacy');
Route::get('/help', HelpController::class)->name('help');
Route::get('/help/directory', HelpDirectoryController::class)->name('help.directory');
Route::view('/calm', 'calm.index')->name('calm.index');

// Installable app and language switch for visitors
Route::get('/manifest.webmanifest', [PwaController::class, 'manifest'])->name('pwa.manifest');
Route::get('/language/{locale}', LanguageController::class)->middleware('throttle:30,1')->name('language.switch');

// Typing /logout in the address bar just goes home. It never logs anyone out (only the button does).
Route::get('/logout', fn () => redirect()->route('home'));

// Guests only (logged-in users are sent to their dashboard instead)
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');

    Route::post('/register/alias', [RegisterController::class, 'regenerateAlias'])
        ->middleware('throttle:20,1')   // at most 20 new suggestions per minute
        ->name('register.alias');

    Route::post('/register', [RegisterController::class, 'store'])
        ->middleware('throttle:5,1')    // at most 5 sign-up attempts per minute
        ->name('register.store');

    // Temporary page until Step 3.3 builds the real login.
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:30,1')->name('login.store');
    Route::get('/forgot-password', [RecoverAccountController::class, 'create'])->name('password.forgot');
    Route::post('/forgot-password', [RecoverAccountController::class, 'store'])->middleware('throttle:20,1')->name('password.forgot.store');
});

// Logged-in users only
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', \App\Http\Controllers\DashboardController::class)->name('dashboard');
    Route::get('/mood', [MoodController::class, 'index'])->name('mood.index');
    Route::get('/mood/year', [MoodController::class, 'year'])->name('mood.year');
    Route::post('/mood', [MoodController::class, 'store'])->middleware('throttle:20,1')->name('mood.store');
    // Private journal (owner only). Addresses use the random public_id, never the internal number.
    Route::get('/journal', [JournalController::class, 'index'])->name('journal.index');
    Route::get('/journal/new', [JournalController::class, 'create'])->name('journal.create');
    Route::post('/journal', [JournalController::class, 'store'])->middleware('throttle:30,1')->name('journal.store');
    Route::get('/journal/{journalEntry}', [JournalController::class, 'show'])->name('journal.show');
    Route::get('/journal/{journalEntry}/edit', [JournalController::class, 'edit'])->name('journal.edit');
    Route::put('/journal/{journalEntry}', [JournalController::class, 'update'])->middleware('throttle:30,1')->name('journal.update');
    Route::delete('/journal/{journalEntry}', [JournalController::class, 'destroy'])->middleware('throttle:10,1')->name('journal.destroy');
    // Private tools (owner only, encrypted)
    Route::get('/coping', [CopingController::class, 'index'])->name('coping.index');
    Route::post('/coping', [CopingController::class, 'store'])->middleware('throttle:30,1')->name('coping.store');
    Route::delete('/coping/{copingItem}', [CopingController::class, 'destroy'])->middleware('throttle:30,1')->name('coping.destroy');
    Route::get('/safety-plan', [SafetyPlanController::class, 'show'])->name('safety-plan.show');
    Route::put('/safety-plan', [SafetyPlanController::class, 'update'])->middleware('throttle:20,1')->name('safety-plan.update');

    // Support rooms. Rooms use their readable slug; posts and replies use the random public_id.
    Route::get('/rooms', [RoomController::class, 'index'])->name('rooms.index');
    Route::get('/rooms/{room}', [RoomController::class, 'show'])->name('rooms.show');
    Route::get('/rooms/{room}/new', [PostController::class, 'create'])->name('posts.create');
    Route::post('/rooms/{room}/posts', [PostController::class, 'store'])->middleware('throttle:10,1')->name('posts.store');
    Route::get('/posts/{post}', [PostController::class, 'show'])->name('posts.show');
    Route::delete('/posts/{post}', [PostController::class, 'destroy'])->middleware('throttle:10,1')->name('posts.destroy');
    Route::post('/posts/{post}/replies', [CommentController::class, 'store'])->middleware('throttle:20,1')->name('comments.store');
    Route::delete('/replies/{comment}', [CommentController::class, 'destroy'])->middleware('throttle:20,1')->name('comments.destroy');
    Route::post('/posts/{post}/reactions', [ReactionController::class, 'toggle'])->middleware('throttle:60,1')->name('reactions.toggle');
    Route::post('/reports', [ReportController::class, 'store'])->middleware('throttle:10,1')->name('reports.store');
    Route::get('/recovery-codes', [RecoveryCodeController::class, 'show'])->name('recovery-codes.show');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    // Counselling requests (student side). CONFIDENTIAL: the student and the assigned counsellor only.
    Route::get('/counselling', [CounsellingController::class, 'index'])->name('counselling.index');
    Route::get('/counselling/new', [CounsellingController::class, 'create'])->name('counselling.create');
    Route::post('/counselling', [CounsellingController::class, 'store'])->middleware('throttle:5,1')->name('counselling.store');
    Route::get('/counselling/team', [CounsellorDirectoryController::class, 'index'])->name('counselling.team');
    Route::get('/counselling/team/{profile}', [CounsellorDirectoryController::class, 'show'])->name('counselling.book');
    Route::post('/counselling/team/{profile}/book', [BookingController::class, 'store'])->middleware('throttle:10,1')->name('counselling.book.store');
    Route::get('/counselling/{supportRequest}', [CounsellingController::class, 'show'])->name('counselling.show');
    Route::get('/counselling/{supportRequest}/calendar', [CounsellingController::class, 'calendar'])->name('counselling.calendar');
    Route::post('/counselling/{supportRequest}/messages', [CounsellingController::class, 'message'])->middleware('throttle:20,1')->name('counselling.message');
    Route::post('/counselling/{supportRequest}/cancel', [CounsellingController::class, 'cancel'])->middleware('throttle:10,1')->name('counselling.cancel');

    // Ask a counsellor (anonymous questions, answered publicly)
    Route::get('/ask', [QuestionController::class, 'index'])->name('questions.index');
    Route::get('/ask/new', [QuestionController::class, 'create'])->name('questions.create');
    Route::post('/ask', [QuestionController::class, 'store'])->middleware('throttle:5,1')->name('questions.store');
    Route::get('/ask/{question}', [QuestionController::class, 'show'])->name('questions.show');
    Route::delete('/ask/{question}', [QuestionController::class, 'destroy'])->middleware('throttle:10,1')->name('questions.destroy');

    // Peer supporters and mentors
    Route::middleware('role:student,peer_supporter')->group(function () {
        Route::get('/programmes', [ProgrammeController::class, 'index'])->name('programmes.index');
        Route::get('/programmes/{slug}', [ProgrammeController::class, 'show'])->name('programmes.show');
        Route::post('/programmes/{slug}/days/{day}', [ProgrammeController::class, 'toggle'])->middleware('throttle:60,1')->whereNumber('day')->name('programmes.toggle');
        Route::get('/academy', [TrainingController::class, 'index'])->name('academy.index');
        Route::get('/academy/certificate', [TrainingController::class, 'certificate'])->name('academy.certificate');
        Route::get('/academy/{slug}', [TrainingController::class, 'show'])->name('academy.show');
        Route::post('/academy/{slug}', [TrainingController::class, 'submit'])->middleware('throttle:30,1')->name('academy.submit');
    });
    Route::get('/peer-support', [PeerApplicationController::class, 'show'])->name('peer.apply');
    Route::post('/peer-support', [PeerApplicationController::class, 'store'])->middleware('throttle:5,1')->name('peer.apply.store');
    Route::post('/peer-support/{peerApplication}/withdraw', [PeerApplicationController::class, 'withdraw'])->name('peer.apply.withdraw');
    Route::get('/supporters', [SupporterDirectoryController::class, 'index'])->name('supporters.index');
    Route::get('/supporters/{supporterProfile}', [SupporterDirectoryController::class, 'show'])->name('supporters.show');
    Route::post('/supporters/{supporterProfile}/chat', [ChatController::class, 'start'])->middleware('throttle:10,1')->name('chats.start');
    Route::get('/my-supporter-profile', [SupporterProfileController::class, 'edit'])->name('supporter-profile.edit');
    Route::put('/my-supporter-profile', [SupporterProfileController::class, 'update'])->middleware('throttle:20,1')->name('supporter-profile.update');

    // One-to-one chats (the two people in the chat only)
    Route::get('/chats', [ChatController::class, 'index'])->name('chats.index');
    Route::get('/chats/{conversation}', [ChatController::class, 'show'])->name('chats.show');
    Route::post('/chats/{conversation}/messages', [ChatController::class, 'send'])->middleware('throttle:30,1')->name('chats.send');
    Route::post('/chats/{conversation}/end', [ChatController::class, 'end'])->middleware('throttle:10,1')->name('chats.end');
    Route::post('/chats/{conversation}/block', [ChatController::class, 'block'])->middleware('throttle:10,1')->name('chats.block');

    // Wellness events
    Route::get('/events', [EventController::class, 'index'])->name('events.index');
    // Students post their own events. Nothing is public until a moderator approves it.
    Route::middleware('role:student,peer_supporter')->group(function () {
        Route::get('/events/submit', [CommunityEventController::class, 'create'])->name('events.submit');
        Route::post('/events/submit', [CommunityEventController::class, 'store'])->middleware('throttle:5,60')->name('events.submit.store');
        Route::get('/events/mine', [CommunityEventController::class, 'mine'])->name('events.mine');
        Route::delete('/events/mine/{wellnessEvent}', [CommunityEventController::class, 'withdraw'])->middleware('throttle:20,1')->name('events.withdraw');
    });
    Route::middleware('role:moderator,admin')->group(function () {
        Route::get('/events/review', [EventReviewController::class, 'index'])->name('events.review');
        Route::post('/events/review/{wellnessEvent}', [EventReviewController::class, 'decide'])->middleware('throttle:60,1')->name('events.review.decide');
    });
    Route::middleware('role:counsellor,admin')->group(function () {
        Route::get('/events/manage', [EventManagementController::class, 'index'])->name('events.manage');
        Route::get('/events/manage/new', [EventManagementController::class, 'create'])->name('events.create');
        Route::post('/events/manage', [EventManagementController::class, 'store'])->middleware('throttle:20,1')->name('events.store');
        Route::get('/events/manage/{wellnessEvent}/edit', [EventManagementController::class, 'edit'])->name('events.edit');
        Route::put('/events/manage/{wellnessEvent}', [EventManagementController::class, 'update'])->middleware('throttle:20,1')->name('events.update');
        Route::delete('/events/manage/{wellnessEvent}', [EventManagementController::class, 'destroy'])->middleware('throttle:20,1')->name('events.destroy');
    });
    Route::get('/events/{wellnessEvent}', [EventController::class, 'show'])->name('events.show');
    Route::get('/events/{wellnessEvent}/poster', [EventController::class, 'poster'])->name('events.poster');
    Route::get('/events/{wellnessEvent}/calendar', [EventController::class, 'calendar'])->name('events.calendar');
    Route::post('/events/{wellnessEvent}/interest', [EventController::class, 'interest'])->middleware('throttle:30,1')->name('events.interest');

    // Counsellor area
    Route::middleware('role:counsellor')->prefix('counsellor')->group(function () {
        Route::get('/', CounsellorDashboardController::class)->name('counsellor.home');
        Route::get('/profile', [CounsellorProfileController::class, 'edit'])->name('counsellor.profile');
        Route::put('/profile', [CounsellorProfileController::class, 'update'])->middleware('throttle:20,1')->name('counsellor.profile.update');
        Route::get('/availability', [AvailabilityController::class, 'index'])->name('counsellor.availability');
        Route::post('/availability', [AvailabilityController::class, 'store'])->middleware('throttle:30,1')->name('counsellor.availability.store');
        Route::delete('/availability/{availability}', [AvailabilityController::class, 'destroy'])->middleware('throttle:30,1')->name('counsellor.availability.destroy');
        Route::post('/time-off', [AvailabilityController::class, 'storeOff'])->middleware('throttle:30,1')->name('counsellor.timeoff.store');
        Route::delete('/time-off/{off}', [AvailabilityController::class, 'destroyOff'])->middleware('throttle:30,1')->name('counsellor.timeoff.destroy');
        Route::get('/sessions', [CounsellorSessionController::class, 'index'])->name('counsellor.sessions');
        Route::get('/tips', [TipController::class, 'index'])->name('counsellor.tips');
        Route::post('/tips', [TipController::class, 'store'])->middleware('throttle:30,1')->name('counsellor.tips.store');
        Route::delete('/tips/{tip}', [TipController::class, 'destroy'])->middleware('throttle:30,1')->name('counsellor.tips.destroy');
        Route::post('/requests/{supportRequest}/claim', [CounsellorRequestController::class, 'claim'])->middleware('throttle:30,1')->name('counsellor.requests.claim');
        Route::put('/requests/{supportRequest}', [CounsellorRequestController::class, 'update'])->middleware('throttle:30,1')->name('counsellor.requests.update');
        Route::put('/safety-events/{safetyEvent}', [SafetyEventController::class, 'update'])->middleware('throttle:30,1')->name('counsellor.safety-events.update');
        Route::post('/safety-events/{safetyEvent}/emergency-contact', [CounsellorEmergencyContactController::class, 'show'])->middleware('throttle:20,1')->name('counsellor.safety-events.contact');
        Route::get('/chat-alerts/{safetyEvent}', [ChatAlertController::class, 'show'])->name('counsellor.chat-alerts.show');
        Route::get('/questions', [QuestionAnswerController::class, 'index'])->name('questions.answer.index');
        Route::get('/questions/{question}', [QuestionAnswerController::class, 'edit'])->name('questions.answer.edit');
        Route::put('/questions/{question}', [QuestionAnswerController::class, 'update'])->middleware('throttle:30,1')->name('questions.answer.update');
        Route::get('/applications', [CounsellorPeerApplicationController::class, 'index'])->name('counsellor.applications');
        Route::put('/applications/{peerApplication}', [CounsellorPeerApplicationController::class, 'decide'])->middleware('throttle:30,1')->name('counsellor.applications.decide');
        Route::get('/profiles', [ProfileVerificationController::class, 'index'])->name('counsellor.profiles');
        Route::put('/profiles/{supporterProfile}', [ProfileVerificationController::class, 'update'])->middleware('throttle:30,1')->name('counsellor.profiles.update');
    });
    // Moderation: reported items only.
    Route::middleware('role:moderator')->prefix('moderation')->group(function () {
        Route::get('/', [ModerationQueueController::class, 'index'])->name('moderation.home');
        Route::post('/decisions', [ModerationQueueController::class, 'decide'])->middleware('throttle:60,1')->name('moderation.decide');
        Route::post('/posts/{post}/restore', [ModerationQueueController::class, 'restore'])->middleware('throttle:30,1')->name('moderation.restore');
    });
    // Admin area: accounts and settings, never private content.
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('/', AdminDashboardController::class)->name('admin.home');
        Route::get('/insights', InsightsController::class)->name('admin.insights');
        Route::get('/alerts', AlertResponseController::class)->name('admin.alerts');
        Route::get('/reports', [ReportsController::class, 'index'])->name('admin.reports');
        Route::get('/reports/view', [ReportsController::class, 'show'])->middleware('throttle:20,1')->name('admin.reports.view');
        Route::get('/reports/spreadsheet', [ReportsController::class, 'csv'])->middleware('throttle:20,1')->name('admin.reports.csv');
        Route::get('/resources', [AdminResourceController::class, 'index'])->name('admin.resources.index');
        Route::get('/resources/new', [AdminResourceController::class, 'create'])->name('admin.resources.create');
        Route::post('/resources', [AdminResourceController::class, 'store'])->middleware('throttle:30,1')->name('admin.resources.store');
        Route::get('/resources/{resource}/edit', [AdminResourceController::class, 'edit'])->name('admin.resources.edit');
        Route::put('/resources/{resource}', [AdminResourceController::class, 'update'])->middleware('throttle:30,1')->name('admin.resources.update');
        Route::get('/campuses', [AdminCampusController::class, 'index'])->name('admin.campuses.index');
        Route::post('/campuses', [AdminCampusController::class, 'store'])->middleware('throttle:30,1')->name('admin.campuses.store');
        Route::put('/campuses/{campus}', [AdminCampusController::class, 'update'])->middleware('throttle:30,1')->name('admin.campuses.update');
    });
    Route::get('/settings', [AccountSettingsController::class, 'show'])->name('settings.show');
    Route::put('/settings/password', [AccountSettingsController::class, 'updatePassword'])->middleware('throttle:10,1')->name('settings.password');
    Route::post('/settings/recovery-codes', [AccountSettingsController::class, 'regenerateRecoveryCodes'])->middleware('throttle:10,1')->name('settings.recovery-codes');
    Route::post('/settings/alias/suggest', [AccountSettingsController::class, 'suggestAlias'])->middleware('throttle:20,1')->name('settings.alias.suggest');
    Route::put('/settings/alias', [AccountSettingsController::class, 'updateAlias'])->middleware('throttle:10,1')->name('settings.alias');
    Route::post('/settings/export', [AccountSettingsController::class, 'exportData'])->middleware('throttle:5,1')->name('settings.export');
    Route::delete('/settings/account', [AccountDeletionController::class, 'destroy'])->middleware('throttle:5,1')->name('settings.account.destroy');
    Route::get('/settings/alias', [AccountSettingsController::class, 'editAlias'])->name('settings.alias.edit');
    Route::get('/settings/password', [AccountSettingsController::class, 'editPassword'])->name('settings.password.edit');
    Route::get('/settings/recovery-codes', [AccountSettingsController::class, 'editRecoveryCodes'])->name('settings.recovery-codes.edit');
    Route::get('/settings/export', [AccountSettingsController::class, 'editExport'])->name('settings.export.edit');
    Route::get('/settings/delete', [AccountSettingsController::class, 'confirmDelete'])->name('settings.delete');
    Route::get('/settings/appearance', [PreferencesController::class, 'editAppearance'])->name('settings.appearance.edit');
    Route::put('/settings/appearance', [PreferencesController::class, 'updateAppearance'])->middleware('throttle:20,1')->name('settings.appearance');
    Route::get('/settings/campus', [PreferencesController::class, 'editCampus'])->name('settings.campus.edit');
    Route::put('/settings/campus', [PreferencesController::class, 'updateCampus'])->middleware('throttle:20,1')->name('settings.campus');
    Route::get('/settings/data-access', DataAccessController::class)->name('settings.data-access');
    Route::middleware('role:student,peer_supporter')->group(function () {
        Route::get('/settings/emergency-contact', [SettingsEmergencyContactController::class, 'edit'])->name('settings.emergency.edit');
        Route::put('/settings/emergency-contact', [SettingsEmergencyContactController::class, 'update'])->middleware('throttle:10,1')->name('settings.emergency');
        Route::delete('/settings/emergency-contact', [SettingsEmergencyContactController::class, 'destroy'])->middleware('throttle:10,1')->name('settings.emergency.destroy');
    });
});