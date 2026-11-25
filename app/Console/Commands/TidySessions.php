<?php

namespace App\Console\Commands;

use App\Models\SupportRequest;
use Illuminate\Console\Command;

/**
 * PRIVACY: a phone number a student gave for one session is deleted once that session is a day in the past,
 * even if the counsellor forgot to close it. Booked slots from long ago are also released.
 */
class TidySessions extends Command
{
    protected $signature = 'appointments:tidy';

    protected $description = 'Delete phone numbers left over from finished counselling sessions';

    public function handle(): int
    {
        $count = SupportRequest::whereNotNull('booked_directly')->where('booked_directly', true)
            ->where(fn ($q) => $q->whereNotNull('session_phone')->orWhereNotNull('slot_key'))
            ->where('scheduled_for', '<', now()->subDay())
            ->update(['session_phone' => null, 'slot_key' => null]);

        $this->info("Cleared {$count} finished sessions.");

        return self::SUCCESS;
    }
}
