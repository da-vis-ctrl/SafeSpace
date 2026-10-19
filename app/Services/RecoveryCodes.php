<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Creates and checks one-time recovery codes such as "K7PQ-3MXA".
 *
 * SECURITY: codes are random (32^8, about 1 trillion possibilities) and stored
 * only as an HMAC-SHA256 hash keyed with APP_KEY, so the database alone
 * cannot reveal them. Each code can be used once.
 */
class RecoveryCodes
{
    public const COUNT = 8;

    /** No look-alike characters: no 0/O and no 1/I. */
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /**
     * Replace ALL of a student's codes with fresh ones.
     * Returns the plain codes. Show them to the student ONCE, then forget them.
     */
    public function regenerate(User $user): array
    {
        $codes = [];

        DB::transaction(function () use ($user, &$codes) {
            $user->recoveryCodes()->delete(); // old codes stop working

            for ($i = 0; $i < self::COUNT; $i++) {
                $code = $this->randomCode();
                $user->recoveryCodes()->create(['code_hash' => $this->hash($code)]);
                $codes[] = $code;
            }
        });

        return $codes;
    }

    /** Use a code. Returns true once for a valid unused code, false otherwise. */
    public function consume(User $user, string $input): bool
    {
        // ONE database command: "mark it used only if it is still unused".
        // If two requests race with the same code, only one can change the row.
        $updated = $user->recoveryCodes()
            ->whereNull('used_at')
            ->where('code_hash', $this->hash($input))
            ->update(['used_at' => now()]);

        return $updated === 1;
    }

    public function remaining(User $user): int
    {
        return $user->recoveryCodes()->whereNull('used_at')->count();
    }

    private function randomCode(): string
    {
        $chars = '';
        for ($i = 0; $i < 8; $i++) {
            $chars .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return substr($chars, 0, 4) . '-' . substr($chars, 4); // e.g. K7PQ-3MXA
    }

    /** Ignore capitals, spaces and dashes, so "k7pq 3mxa" matches "K7PQ-3MXA". */
    private function hash(string $code): string
    {
        $normalised = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code));

        return hash_hmac('sha256', $normalised, config('app.key'));
    }
}