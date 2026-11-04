<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Post extends Model
{
    use HasFactory, HasUlids;

    /**
     * SECURITY (mass assignment): a form can only fill title and body.
     * The author, room and status are always set by the server.
     */
    protected $fillable = ['title', 'body'];

    protected static function booted(): void
    {
        // Reports point at posts and replies by type and number, so remove them with the post.
        static::deleting(function (Post $post) {
            Report::where('reportable_type', 'comment')
                ->whereIn('reportable_id', $post->comments()->pluck('id'))
                ->delete();
            Report::where('reportable_type', 'post')->where('reportable_id', $post->id)->delete();
        });
    }

    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    protected function casts(): array
    {
        return ['is_seed' => 'boolean'];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /** The alias account that wrote the post. Never use this to reach identity data. */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
        public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(Reaction::class);
    }

    public function reports(): MorphMany
    {
        return $this->morphMany(Report::class, 'reportable');
    }

    /** What students are allowed to see. */
    public function scopeVisible(Builder $query): void
    {
        $query->where('status', 'visible');
    }
}