<?php

return [
    'title' => 'Вход',
    'heading' => 'Войти в аккаунт',
    'actions' => [
        'authenticate' => ['label' => 'Войти'],
        'register' => ['before' => 'или', 'label' => 'создать аккаунт'],
        'request_password_reset' => ['label' => 'Забыли пароль?'],
    ],
    'form' => [
        'email' => ['label' => 'Email'],
        'password' => ['label' => 'Пароль'],
        'remember' => ['label' => 'Запомнить меня'],
    ],
    'messages' => [
        'failed' => 'Неверный email или пароль.',
    ],
    'notifications' => [
        'throttled' => [
            'title' => 'Слишком много попыток',
            'body' => 'Попробуйте снова через :seconds секунд.',
        ],
    ],
];
