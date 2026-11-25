<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasUlids, Notifiable;

    /**
     * SECURITY (mass assignment): only these fields may be filled from a form.
     * role, status and is_seed are deliberately NOT here, so nobody can
     * sign up as an admin by adding "role=admin" to a request.
     */
    protected $fillable = ['alias', 'password'];

    /** Never included when a user is turned into an array or JSON. */
    protected $hidden = ['password', 'remember_token'];
    
    /** Match the database default, so a brand-new account knows it is a student straight away. */
    protected $attributes = [
        'role' => 'student',
        'theme' => 'forest',
        'color_mode' => 'auto',
        'locale' => 'en',
    ];

    /** Only public_id gets a random ULID; the internal id stays a normal number. */
    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    protected function casts(): array
    {
        return [
            'password' => 'hashed',      // hashed automatically when set
            'role' => Role::class,       // always one of the five roles
            'is_seed' => 'boolean',
            'reduce_motion' => 'boolean',
            'high_contrast' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    /** URLs use the random public_id, never the guessable internal id. */
    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function hasRole(Role ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    public function copingItems(): HasMany
    {
        return $this->hasMany(CopingItem::class);
    }

    public function trainingCompletions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(TrainingCompletion::class);
    }

    public function counsellorProfile(): HasOne
    {
        return $this->hasOne(CounsellorProfile::class);
    }

    public function availabilities(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CounsellorAvailability::class)->orderBy('weekday')->orderBy('start_time');
    }

    public function timeOff(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CounsellorTimeOff::class)->orderBy('on_date');
    }

    public function emergencyContact(): HasOne
    {
        return $this->hasOne(EmergencyContact::class);
    }

    public function safetyPlan(): HasOne
    {
        return $this->hasOne(SafetyPlan::class);
    }

    public function supporterProfile(): HasOne
    {
        return $this->hasOne(SupporterProfile::class);
    }

    public function peerApplications(): HasMany
    {
        return $this->hasMany(PeerApplication::class);
    }

    /** PRIVACY: used only for routing counselling requests and nearby help. Never shown publicly. */
    public function campus(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    /** PRIVACY: only verification and disclosure code should call this. */
    public function identity(): HasOne
    {
        return $this->hasOne(IdentityRecord::class);
    }
        public function consents(): HasMany
    {
        return $this->hasMany(Consent::class);
    }
        public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }
        public function moodEntries(): HasMany
    {
        return $this->hasMany(MoodEntry::class);
    }

    public function journalEntries(): HasMany
    {
        return $this->hasMany(JournalEntry::class);
    }
       public function supportRequests(): HasMany
    {
        return $this->hasMany(SupportRequest::class, 'student_id');
    } 
        public function recoveryCodes(): HasMany
    {
        return $this->hasMany(RecoveryCode::class);
    }

    /** True if the student accepted the CURRENT version of a document and hasn't withdrawn. */
    public function hasAcceptedCurrent(string $document): bool
    {
        return $this->consents()
            ->where('document', $document)
            ->where('version', config("safespace.consent_versions.$document"))
            ->whereNull('withdrawn_at')
            ->exists();
    }
}