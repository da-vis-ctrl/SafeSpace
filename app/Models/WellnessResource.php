<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Managed by admins. SAFETY: only verified items should be shown without a "sample" label. */
class WellnessResource extends Model
{
    use HasFactory;

    protected $fillable = [
        'category', 'title', 'description', 'body', 'phone', 'url',
        'is_verified', 'show_in_crisis_panel', 'is_active', 'sort_order',
        'service_type', 'address', 'latitude', 'longitude', 'whatsapp', 'opening_hours', 'campus_id',
        'listing_basis', 'source_url', 'last_checked_on',
    ];

    protected function casts(): array
    {
        return [
            'is_verified' => 'boolean',
            'show_in_crisis_panel' => 'boolean',
            'is_active' => 'boolean',
            'is_seed' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
            'verified_at' => 'datetime',
            'last_checked_on' => 'date',
        ];
    }

    public function campus(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    /** Taken from a public source (a service's own page or a public listing) rather than confirmed by the counselling office. */
    public function isPublicListing(): bool
    {
        return $this->listing_basis === 'public';
    }

    /** Places and services in the help directory: verified, active, with a service type. */
    public function scopeDirectory(Builder $query): void
    {
        $query->active()->where('is_verified', true)->whereNotNull('service_type');
    }

    /** A phone link that dials with one tap (digits and + only). */
    public function telHref(): ?string
    {
        $digits = preg_replace('/[^0-9+]/', '', (string) $this->phone);

        return $digits !== '' ? 'tel:' . $digits : null;
    }

    /** WhatsApp click-to-chat link (international digits, no +). */
    public function whatsappHref(): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $this->whatsapp);

        return $digits !== '' ? 'https://wa.me/' . $digits : null;
    }

    /** Opens the place in the student's own maps app or site. Nothing loads until they tap. */
    public function mapsHref(): ?string
    {
        if ($this->latitude !== null && $this->longitude !== null) {
            return 'https://www.google.com/maps/search/?api=1&query=' . $this->latitude . ',' . $this->longitude;
        }

        return $this->address ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($this->address) : null;
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort_order');
    }

    /** Contacts for the always-visible crisis panel. */
    public function scopeCrisisPanel(Builder $query): void
    {
        $query->active()->where('show_in_crisis_panel', true);
    }
}