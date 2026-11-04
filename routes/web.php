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
use App\Http\Controllers\Settings\PreferencesController;
use Illuminate\Support\Facades\Route;

// Public pages
Route::view('/', 'home')->name('home');
Route::view('/terms', 'legal.terms')->name('terms');
Route::view('/privacy', 'legal.privacy')->name('privacy');
Route::get('/help', HelpController::class)->name('help');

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
    Route::view('/dashboard', 'dashboard')->name('dashboard');
    Route::get('/mood', [MoodController::class, 'index'])->name('mood.index');
    Route::post('/mood', [MoodController::class, 'store'])->middleware('throttle:20,1')->name('mood.store');
    // Private journal (owner only). Addresses use the random public_id, never the internal number.
    Route::get('/journal', [JournalController::class, 'index'])->name('journal.index');
    Route::get('/journal/new', [JournalController::class, 'create'])->name('journal.create');
    Route::post('/journal', [JournalController::class, 'store'])->middleware('throttle:30,1')->name('journal.store');
    Route::get('/journal/{journalEntry}', [JournalController::class, 'show'])->name('journal.show');
    Route::get('/journal/{journalEntry}/edit', [JournalController::class, 'edit'])->name('journal.edit');
    Route::put('/journal/{journalEntry}', [JournalController::class, 'update'])->middleware('throttle:30,1')->name('journal.update');
    Route::delete('/journal/{journalEntry}', [JournalController::class, 'destroy'])->middleware('throttle:10,1')->name('journal.destroy');
    // Support rooms. Rooms use their readable slug; posts and replies use the random public_id.
    Route::get('/rooms', [RoomController::class, 'index'])->name('rooms.index');
    Route::get('/rooms/{room}', [RoomController::class, 'show'])->name('rooms.show');
    Route::get('/rooms/{room}/new', [PostController::class, 'create'])->name('posts.create');
    Route::post('/rooms/{room}/posts', [PostController::class, 'store'])->middleware('throttle:10,1')->name('posts.store');
    Route::get('/posts/{post}', [PostController::class, 'show'])->name('posts.show');
    Route::delete('/posts/{post}', [PostController::class, 'destroy'])->middleware('throttle:10,1')->name('posts.destroy');
    Route::post('/posts/{post}/replies', [CommentController::class, 'store'])->middleware('throttle:20,1')->name('comments.store');
    Route::delete('/replies/{comment}', [CommentController::class, 'destroy'])->middleware('throttle:20,1')->name('comments.destroy');
    Route::get('/recovery-codes', [RecoveryCodeController::class, 'show'])->name('recovery-codes.show');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    // Counselling requests (student side). CONFIDENTIAL: the student and the assigned counsellor only.
    Route::get('/counselling', [CounsellingController::class, 'index'])->name('counselling.index');
    Route::get('/counselling/new', [CounsellingController::class, 'create'])->name('counselling.create');
    Route::post('/counselling', [CounsellingController::class, 'store'])->middleware('throttle:5,1')->name('counselling.store');
    Route::get('/counselling/{supportRequest}', [CounsellingController::class, 'show'])->name('counselling.show');
    Route::post('/counselling/{supportRequest}/messages', [CounsellingController::class, 'message'])->middleware('throttle:20,1')->name('counselling.message');
    Route::post('/counselling/{supportRequest}/cancel', [CounsellingController::class, 'cancel'])->middleware('throttle:10,1')->name('counselling.cancel');

    // Peer supporters and mentors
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

    // Counsellor area
    Route::middleware('role:counsellor')->prefix('counsellor')->group(function () {
        Route::get('/', CounsellorDashboardController::class)->name('counsellor.home');
        Route::post('/requests/{supportRequest}/claim', [CounsellorRequestController::class, 'claim'])->middleware('throttle:30,1')->name('counsellor.requests.claim');
        Route::put('/requests/{supportRequest}', [CounsellorRequestController::class, 'update'])->middleware('throttle:30,1')->name('counsellor.requests.update');
        Route::put('/safety-events/{safetyEvent}', [SafetyEventController::class, 'update'])->middleware('throttle:30,1')->name('counsellor.safety-events.update');
        Route::get('/chat-alerts/{safetyEvent}', [ChatAlertController::class, 'show'])->name('counsellor.chat-alerts.show');
        Route::get('/applications', [CounsellorPeerApplicationController::class, 'index'])->name('counsellor.applications');
        Route::put('/applications/{peerApplication}', [CounsellorPeerApplicationController::class, 'decide'])->middleware('throttle:30,1')->name('counsellor.applications.decide');
        Route::get('/profiles', [ProfileVerificationController::class, 'index'])->name('counsellor.profiles');
        Route::put('/profiles/{supporterProfile}', [ProfileVerificationController::class, 'update'])->middleware('throttle:30,1')->name('counsellor.profiles.update');
    });
    Route::view('/moderation', 'staff.placeholder', ['area' => 'Moderation area'])->middleware('role:moderator')->name('moderation.home');
    Route::view('/admin', 'staff.placeholder', ['area' => 'Admin area'])->middleware('role:admin')->name('admin.home');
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
});