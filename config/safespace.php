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
        'status_labels' => [
            'submitted' => 'Waiting for a counsellor',
            'accepted' => 'A counsellor is on it',
            'scheduled' => 'Session booked',
            'closed' => 'Closed',
            'cancelled' => 'Cancelled',
        ],
        // NEEDS CONFIRMATION (counselling office): may counsellors see a queue of unassigned
        // requests? If true, the queue shows topic, preferred way to talk, campus and time only.
        // The student's message is shown only AFTER a counsellor takes the request.
        'show_unassigned_queue' => true,
    ],
      // Safety routing. PRIVACY: journals are deliberately NOT in this list and must never be.
    'safety' => [
        'screened_sources' => ['post', 'comment', 'support_request', 'chat_message'],
        'languages' => ['en', 'sw', 'sheng'],
        // PLACEHOLDER (Gate C): from this level up, a post, reply or chat message is held back
        // and a counsellor is alerted. The counselling office decides the final threshold.
        'hold_from_level' => 'HIGH',
    ],

    // One-to-one peer chats. PLACEHOLDERS until the counselling office and the DPIA confirm them.
    'chat' => [
        'retention_days' => 180,          // messages are deleted automatically after this many days
        'max_open_per_student' => 5,      // how many chats a student can have open at once
        'hold_flagged_messages' => false, // false: a flagged message is still delivered, and a counsellor is alerted
    ],

    // Areas a peer supporter or mentor can say they help with (shown on their profile).
    'supporter_topics' => [
        'academic' => 'Studies and exams',
        'relationships' => 'Relationships and family',
        'loneliness' => 'Loneliness and fitting in',
        'money' => 'Money worries',
        'wellbeing' => 'Stress, mood or sleep',
        'first_year' => 'Starting university',
    ],

    // Wellness events
    'event_categories' => [
        'workshop' => 'Workshop',
        'group' => 'Support group',
        'activity' => 'Activity',
        'talk' => 'Talk',
        'other' => 'Event',
    ],

    // Help directory: kinds of places and services.
    'service_types' => [
        'helpline' => 'Helpline',
        'counselling' => 'Counselling',
        'therapy' => 'Therapy',
        'hospital' => 'Hospital',
        'clinic' => 'Clinic',
    ],

    // Colour themes a student can choose under Settings > Appearance.
    'themes' => [
        'forest' => 'Forest',
        'ocean' => 'Ocean',
        'sunset' => 'Sunset',
        'lavender' => 'Lavender',
    ],
    'color_modes' => [
        'auto' => 'Match my device',
        'light' => 'Light',
        'dark' => 'Dark',
    ],

    // Interface languages. Kiswahili is a BETA translation that still needs checking.
    'locales' => [
        'en' => 'English',
        'sw' => 'Kiswahili (beta)',
    ],

    // Quick exit sends the page here instantly. A neutral, everyday website.
    'quick_exit_url' => env('SAFESPACE_QUICK_EXIT_URL', 'https://www.google.com/search?q=weather+nairobi'),
];