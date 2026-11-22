<?php

namespace App\Providers;

use App\Models\ChatMessage;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Models\SupportRequest;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Store short names ("post", "comment") in polymorphic columns
        // instead of internal class names like "App\Models\Post".
        Relation::enforceMorphMap([
            'user' => User::class,
            'post' => Post::class,
            'comment' => Comment::class,
            'support_request' => SupportRequest::class,
            'chat_message' => ChatMessage::class,
            'counsellor_question' => \App\Models\CounsellorQuestion::class,
            'event' => \App\Models\WellnessEvent::class,
        ]);
    }
}