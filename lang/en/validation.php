<?php

/*
 * Plain, kind wording for SafeSpace's most common form mistakes.
 * Laravel merges this file with its built-in messages, so only these lines change.
 */
return [
    'required' => 'Please fill in this box.',
    'accepted' => 'Please tick this box to continue.',
    'confirmed' => "The two entries don't match. Please type them again.",
    'current_password' => "That isn't your current password.",
    'in' => 'Please choose one of the options given.',
    'max' => [
        'string' => 'This is too long. Please keep it under :max characters.',
    ],
    'min' => [
        'string' => 'This needs at least :min characters.',
    ],
    'password' => [
        'letters' => 'Your password needs at least one letter.',
        'numbers' => 'Your password needs at least one number.',
        'mixed' => 'Your password needs both capital and small letters.',
        'symbols' => 'Your password needs at least one symbol.',
        'uncompromised' => 'This password has appeared in a data leak elsewhere. Please choose a different one.',
    ],
];