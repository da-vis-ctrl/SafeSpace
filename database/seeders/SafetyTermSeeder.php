<?php

namespace Database\Seeders;

use App\Enums\SafetyLevel;
use App\Models\SafetyTerm;
use Illuminate\Database\Seeder;

class SafetyTermSeeder extends Seeder
{
    /**
     * PLACEHOLDER lexicon for development only (is_placeholder = true).
     * SAFETY: real HIGH and CRISIS phrases are NOT invented here. They will be
     * supplied and reviewed by the counselling office (Gate C). The [test-…]
     * markers let the mechanism be built and tested safely until then.
     */
    public function run(): void
    {
        $terms = [
            // [phrase, language, level, weight]
            ['stressed', 'en', 'LOW', 1],
            ['overwhelmed', 'en', 'LOW', 1],
            ['can\'t sleep', 'en', 'LOW', 1],
            ['hopeless', 'en', 'MODERATE', 2],
            ['can\'t cope', 'en', 'MODERATE', 2],
            ['nimechoka', 'sw', 'LOW', 1],          // "I am tired"
            ['niko stressed', 'sheng', 'LOW', 1],   // "I am stressed"
            ['[test-high]', 'en', 'HIGH', 5],       // test marker, not a real phrase
            ['[test-crisis]', 'en', 'CRISIS', 10],  // test marker, not a real phrase
        ];

        foreach ($terms as [$phrase, $language, $level, $weight]) {
            SafetyTerm::forceCreate([
                'phrase' => $phrase,
                'language' => $language,
                'level' => SafetyLevel::from($level),
                'weight' => $weight,
                'is_placeholder' => true,
            ]);
        }
    }
}