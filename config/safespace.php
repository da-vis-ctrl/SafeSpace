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
        // PLACEHOLDER: counselling request options, to be agreed with the counselling office.
    'support_request' => [
        'topics' => [
            'academic' => 'Studies and exams',
            'relationships' => 'Relationships and family',
            'wellbeing' => 'Stress, mood or sleep',
            'finances' => 'Money worries',
            'other' => 'Something else',
        ],
        'modes' => [
            'in_person' => 'In person',
            'phone' => 'Phone call',
            'online' => 'Online session',
        ],
        'statuses' => ['submitted', 'accepted', 'scheduled', 'closed', 'cancelled'],
    ],
      // Safety routing. PRIVACY: journals are deliberately NOT in this list and must never be.
    'safety' => [
        'screened_sources' => ['post', 'comment', 'support_request'],
        'languages' => ['en', 'sw', 'sheng'],
    ],  
];