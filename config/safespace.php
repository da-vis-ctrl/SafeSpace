<?php

/**
 * SafeSpace settings. Values marked PLACEHOLDER must be confirmed
 * with the counselling office before the pilot.
 */
return [
    'consent_versions' => [
        'terms' => '2026-10',
        'privacy' => '2026-10',
    ],

    // PLACEHOLDER: supportive reactions students can give a post.
    'reaction_types' => [
        'support' => 'Sending support',
        'relate' => 'I relate',
        'hug' => 'Virtual hug',
    ],

    // Reasons a student can choose when reporting a post or comment.
    'report_reasons' => [
        'harassment' => 'Harassment or bullying',
        'spam' => 'Spam or advertising',
        'harmful' => 'Harmful or unsafe content',
        'personal_info' => 'Shares someone\'s personal information',
        'other' => 'Something else',
    ],
];