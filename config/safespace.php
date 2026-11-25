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
        'pole' => 'Pole sana',          // Kiswahili: so sorry, sending comfort
        'pamoja' => 'Tuko pamoja',      // Kiswahili: we are together
        'nakuelewa' => 'Nakuelewa',     // Kiswahili: I understand you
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
        'screened_sources' => ['post', 'comment', 'support_request', 'chat_message', 'counsellor_question'],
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

    // Presentation demo: the number and school shown for DemoStudent's emergency contact.
    // Set DEMO_CONTACT_PHONE in your own .env (never committed). Without it a harmless placeholder is used.
    'demo' => [
        'contact_phone' => env('DEMO_CONTACT_PHONE', '0700 000 000'),
        'contact_school' => env('DEMO_CONTACT_SCHOOL', 'Mount Kenya University, Nairobi Campus'),
    ],

    // OPTIONAL emergency contact: a student may leave a number and school so a counsellor can try to reach them
    // when a high-risk safety alert is raised. Not verified. Shown to counsellors only, one alert at a time, and logged.
    // NOTE FOR THE REPORT: these steps are our own suggested protocol. A real deployment would need the counselling
    // office to agree or replace them first.
    'emergency_contact' => [
        'enabled' => true,
        'min_level' => 'HIGH',   // alert level from which a counsellor may reveal the contact
        'protocol_steps' => [
            'Say who you are and that you are calling because the student chose to share this number on SafeSpace.',
            'Ask if they are safe and whether it is a good time to talk. Never mention posts or messages in front of other people.',
            'If there is no answer, try again after 10 minutes and ask a second counsellor to try as well. Note what you did on the alert.',
            'If you believe the student is in immediate danger, follow the university emergency procedure and contact emergency services.',
        ],
    ],

    // Students must finish the peer academy (config/training.php) before they can apply to be a peer supporter.
    'peer_training' => ['required' => true],

    // Text sizes in Settings > Appearance.
    'text_sizes' => ['normal' => 'Normal', 'large' => 'Large', 'larger' => 'Extra large'],

    // Where the offline safety kit page is written (null = public/safety-kit.html).
    'offline_kit_path' => null,

    // Booking a counselling session. PLACEHOLDERS: the counselling office would set these in a real service.
    'booking' => [
        'join_minutes_before' => 10,   // the video link appears this many minutes before a session
        'max_upcoming_per_student' => 2,
        'video_hosts' => ['meet.google.com', 'teams.microsoft.com', 'teams.live.com'],
        'topics_note' => 'The short note a student adds is private: only the counsellor they book can read it.',
    ],

    // Events that students post themselves. PLACEHOLDERS until the counselling office / supervisor confirm them.
    'events' => [
        'max_pending_per_student' => 3,   // events waiting for a moderator, per student
        'poster_max_kb' => 4096,          // biggest poster upload accepted
        'poster_max_edge' => 1200,        // posters are shrunk so neither side is longer than this (pixels)
    ],

    // Help directory: kinds of places and services.
    'service_types' => [
        'helpline' => 'Helpline',
        'counselling' => 'Counselling',
        'therapy' => 'Therapy',
        'hospital' => 'Hospital',
        'clinic' => 'Clinic',
    ],

    // PLACEHOLDER (counselling office to approve): gentle prompts shown when writing in the journal.
    'journal_prompts' => [
        "What's one thing that went okay today, even if it was small?",
        'What has been on your mind the most this week?',
        'Who or what made you feel a little better recently?',
        "What would you say to a friend who felt the way you feel right now?",
        "What's one thing you're looking forward to?",
        'What drained your energy today, and what gave you some back?',
        'Write about a moment this week when you felt calm.',
    ],

    // PLACEHOLDER (counselling office to approve): ideas students can add to their coping toolbox.
    'coping_suggestions' => [
        'Go for a short walk outside',
        'Call or text someone I trust',
        'Listen to a song that calms me',
        'Do the box breathing exercise',
        'Drink a glass of water and eat something',
        'Write down what I am feeling',
        'Take a shower or wash my face',
        'Step away from my phone for 20 minutes',
        'Stretch for five minutes',
        'Make a small plan for the next hour',
    ],

    // PLACEHOLDER (counselling office to approve): the sections of a personal safety plan.
    'safety_plan_sections' => [
        'warning_signs' => ['My warning signs', 'Thoughts, feelings or situations that tell me things are getting hard.'],
        'coping_steps' => ['Things I can do on my own', 'Small things that help me feel calmer or safer.'],
        'distractions' => ['People and places that take my mind off things', 'Somewhere I can go, or someone I can spend time with.'],
        'people' => ['People I can ask for help', 'Friends or family I can talk to when things are hard.'],
        'professionals' => ['Professionals I can contact', 'The counselling office, a doctor, or a helpline. Use contacts from "Get help now".'],
        'safe_place' => ['Making my space safer', 'Things I can do to keep myself safe where I am.'],
        'reasons' => ['What matters to me', 'The people, plans and things that keep me going.'],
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
    // "Ask a counsellor" board. PLACEHOLDERS until the counselling office confirms them.
    'questions' => [
        'max_pending_per_student' => 3,
        'min_length' => 15,
        'max_length' => 1500,
    ],

    // Anonymous insights for admins. Any group smaller than this is never shown, so no
    // number can point back to a few identifiable students (NEEDS CONFIRMATION: DPIA).
    'insights' => [
        'min_group_size' => 10,
        'weeks' => 12,
    ],

    // Installable app. The home-screen name can be made more discreet if the counselling
    // office prefers (NEEDS CONFIRMATION). The service worker never stores pages, only
    // fonts, icons and the offline notice, so nothing private is kept on the phone.
    'pwa' => [
        'short_name' => env('SAFESPACE_PWA_SHORT_NAME', 'SafeSpace'),
    ],

    'quick_exit_url' => env('SAFESPACE_QUICK_EXIT_URL', 'https://www.google.com/search?q=weather+nairobi'),
];