<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Creates a new STUDENT account and records consent, all-or-nothing.
 */
class StudentRegistration
{
    public function __construct(private AliasGenerator $aliases)
    {
    }

    public function register(?string $alias, string $password): User
    {
        // A transaction means: if any part fails, nothing is saved at all.
        return DB::transaction(function () use ($alias, $password) {
            // If the suggestion expired or was taken a moment ago, pick a fresh one.
            if ($alias === null || $this->aliases->isTaken($alias)) {
                $alias = $this->aliases->generate();
            }

            // role is not fillable, so it always falls back to the database default: student.
            $user = User::create(['alias' => $alias, 'password' => $password]);

            foreach (config('safespace.consent_versions') as $document => $version) {
                $user->consents()->create([
                    'document' => $document,
                    'version' => $version,
                    'accepted_at' => now(),
                ]);
            }

            return $user;
        });
    }
}
