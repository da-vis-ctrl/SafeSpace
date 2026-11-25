<?php

/**
 * The SafeSpace peer supporter academy: short modules with a three-question check at the end of each.
 * The wording is our own draft. A real service would have its counselling office review and approve it.
 */
return [
    'pass_percent' => 67,   // two out of three questions

    'modules' => [
        [
            'slug' => 'role',
            'title' => 'What a peer supporter is (and is not)',
            'minutes' => 5,
            'summary' => 'Your role in one page: a listener who has been there, not a counsellor.',
            'sections' => [
                ['A listener, not a therapist', 'A peer supporter is a fellow student who listens, shares what has helped them, and points people to the right help. You are not a counsellor, and you never diagnose, treat or promise to fix anything.'],
                ['Why peers matter', 'Many students find it easier to say "I am struggling" to someone who is in the same lecture halls, with the same deadlines and the same pressures. Being heard without being judged is often the first step towards getting more help.'],
                ['What you do', 'You listen, you stay kind, you share your own experience when it helps, and you hand over to a counsellor or a helpline when something is beyond what a peer can safely handle.'],
            ],
            'quiz' => [
                ['q' => 'Which of these is part of a peer supporter\'s role?', 'options' => ['Diagnosing what is wrong', 'Listening and pointing to the right help', 'Treating the student like a patient'], 'correct' => 1, 'why' => 'Peers listen and signpost. Diagnosis and treatment belong to trained professionals.'],
                ['q' => 'A student asks, "Do you think I have depression?" What do you do?', 'options' => ['Tell them yes or no', 'Say you cannot diagnose, listen, and suggest speaking to a counsellor', 'Change the subject'], 'correct' => 1, 'why' => 'You stay honest about your limits and encourage them to speak to a counsellor.'],
                ['q' => 'Why can a peer be especially helpful?', 'options' => ['They know more than counsellors', 'They understand student life from the inside', 'They can fix any problem quickly'], 'correct' => 1, 'why' => 'Shared experience builds trust. It does not replace professional training.'],
            ],
        ],
        [
            'slug' => 'listening',
            'title' => 'Listening well',
            'minutes' => 6,
            'summary' => 'Simple habits that make someone feel heard.',
            'sections' => [
                ['Listen to understand', 'Let the person finish. Do not plan your answer while they talk. Reflect back what you heard: "It sounds like the exams and money worries are both pressing on you."'],
                ['Ask gently, advise lightly', 'Open questions such as "How has that been for you?" invite more than "Why did you do that?". Offer ideas as things that helped you, not instructions: "What helped me was..."'],
                ['Avoid the common traps', 'Do not minimise ("others have it worse"), rush to fix, judge, or turn the conversation to yourself. Silence and a warm "I am here" are often enough.'],
            ],
            'quiz' => [
                ['q' => 'Someone says they failed a CAT and feel hopeless. Which reply is best?', 'options' => ['"Others have it worse, cheer up."', '"That sounds really hard. Do you want to tell me more?"', '"You should just study harder."'], 'correct' => 1, 'why' => 'It acknowledges the feeling and invites them to say more without judging or fixing.'],
                ['q' => 'Which is an open question?', 'options' => ['"Are you okay?"', '"How have things been for you this week?"', '"You are fine, right?"'], 'correct' => 1, 'why' => 'Open questions cannot be answered with yes or no, so they invite the person to talk.'],
                ['q' => 'When is it fine to share your own experience?', 'options' => ['Whenever, so the chat is about you', 'Briefly, if it helps them feel less alone', 'Never, in any situation'], 'correct' => 1, 'why' => 'A short, relevant story can help. Keep the focus on them.'],
            ],
        ],
        [
            'slug' => 'boundaries',
            'title' => 'Privacy and boundaries',
            'minutes' => 6,
            'summary' => 'Keeping people safe: pseudonyms, no contact details, and honest limits on confidentiality.',
            'sections' => [
                ['Everyone stays pseudonymous', 'On SafeSpace people use aliases. Never ask for, share or guess someone\'s real name, phone number, registration number or social media. SafeSpace blocks these in chats, and you should never try to get around it.'],
                ['Keep it on the platform', 'Do not move conversations to other apps or meet in private. If a student wants more support, point them to the counselling team, where trained staff can help.'],
                ['Be honest about confidentiality', 'Do not promise to "keep it secret". If someone may be in danger, a counsellor will be told, and you should say so kindly before it happens. Never share what you were told with other people.'],
            ],
            'quiz' => [
                ['q' => 'A student asks for your phone number so you can chat on WhatsApp. What do you do?', 'options' => ['Give it, they seem nice', 'Explain that chats stay on SafeSpace and offer to keep talking here', 'Ask for theirs instead'], 'correct' => 1, 'why' => 'Keeping contact details off the platform protects both of you.'],
                ['q' => 'Someone says, "Promise you will not tell anyone." Best response?', 'options' => ['"I promise."', '"I will respect your privacy, but if you may be in danger I have to get you help."', '"Tell me and I will decide."'], 'correct' => 1, 'why' => 'You cannot promise absolute secrecy when safety is at risk. Honesty keeps trust.'],
                ['q' => 'You learn which student a rumour is about. What do you do?', 'options' => ['Tell your friends', 'Keep it private and do not guess identities', 'Post it in a room'], 'correct' => 1, 'why' => 'Pseudonymity only works if everyone protects it.'],
            ],
        ],
        [
            'slug' => 'safety',
            'title' => 'When someone may be in danger',
            'minutes' => 7,
            'summary' => 'Spot warning signs, stay calm, and hand over safely.',
            'sections' => [
                ['Take it seriously', 'If someone talks about wanting to die, harming themselves, or being unsafe, take it seriously. Stay calm and kind. You do not need the right words: "I am glad you told me" is a good start.'],
                ['Hand over, do not carry it alone', 'Encourage them to contact a counsellor or a helpline. Share the Get help now page. SafeSpace may alert a counsellor automatically when messages suggest someone may be at risk, and you can tell the counselling team too.'],
                ['In immediate danger', 'If a person is in immediate danger, encourage them to contact emergency services or go to the nearest hospital right now. You are not expected to handle a crisis on your own, and you are never responsible for someone\'s safety.'],
            ],
            'quiz' => [
                ['q' => 'A student says they do not want to be here any more. What is the best first step?', 'options' => ['Ignore it, they are probably joking', 'Stay calm, take it seriously and point them to Get help now and a counsellor', 'Promise to keep it a secret'], 'correct' => 1, 'why' => 'Take it seriously, stay kind, and connect them to people who can help.'],
                ['q' => 'Who is responsible for keeping a student safe in a crisis?', 'options' => ['You, alone', 'Trained professionals and emergency services, with you supporting', 'Nobody'], 'correct' => 1, 'why' => 'Peers support. Professionals respond. You are never alone in this.'],
                ['q' => 'Which is NOT a good response to someone in distress?', 'options' => ['"I am here and I am glad you told me."', '"You are overreacting."', '"Would you like to speak with a counsellor?"'], 'correct' => 1, 'why' => 'Dismissing feelings pushes people away.'],
            ],
        ],
        [
            'slug' => 'self-care',
            'title' => 'Looking after yourself',
            'minutes' => 4,
            'summary' => 'You can only help others well if you are looking after yourself too.',
            'sections' => [
                ['Your wellbeing comes first', 'Supporting others can be heavy. Notice how you feel after conversations, take breaks, and step back when you are struggling. Saying "I need a pause" is responsible, not selfish.'],
                ['Share the load', 'You do not have to carry what you hear alone, and you must not share private details. You can speak with the counselling team about how you are finding the role.'],
                ['Know your limits', 'Set how many chats you take and when you are available. A supporter who is rested and clear-headed is far more helpful than one who is exhausted.'],
            ],
            'quiz' => [
                ['q' => 'You feel drained after a hard conversation. What is wise?', 'options' => ['Keep going, others need you', 'Take a break and talk to the counselling team if it is weighing on you', 'Stop caring'], 'correct' => 1, 'why' => 'Rest and support keep you able to help.'],
                ['q' => 'Can you tell a friend the details of what someone shared with you?', 'options' => ['Yes, to get advice', 'No, details stay private', 'Only if the friend is trustworthy'], 'correct' => 1, 'why' => 'Details stay private. Get support from the counselling team instead.'],
                ['q' => 'Why set limits on how many chats you take?', 'options' => ['So you stay rested and helpful', 'To avoid being busy', 'There is no reason'], 'correct' => 0, 'why' => 'Healthy limits protect you and the people you support.'],
            ],
        ],
    ],
];
