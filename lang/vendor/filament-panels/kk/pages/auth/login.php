<?php

return [
    'title' => 'Кіру',
    'heading' => 'Аккаунтқа кіру',
    'actions' => [
        'authenticate' => ['label' => 'Кіру'],
        'register' => ['before' => 'немесе', 'label' => 'аккаунт жасау'],
        'request_password_reset' => ['label' => 'Құпиясөзді ұмыттыңыз ба?'],
    ],
    'form' => [
        'email' => ['label' => 'Email'],
        'password' => ['label' => 'Құпиясөз'],
        'remember' => ['label' => 'Мені есте сақтау'],
    ],
    'messages' => [
        'failed' => 'Email немесе құпиясөз қате.',
    ],
    'notifications' => [
        'throttled' => [
            'title' => 'Әрекет тым көп',
            'body' => ':seconds секундтан кейін қайталап көріңіз.',
        ],
    ],
];
