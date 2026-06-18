<?php

return [
    'single' => [
        'label' => 'Өшіру',
        'modal' => [
            'heading' => ':label өшіру',
            'actions' => ['delete' => ['label' => 'Өшіру']],
        ],
        'notifications' => ['deleted' => ['title' => 'Өшірілді']],
    ],
    'multiple' => [
        'label' => 'Таңдалғанды өшіру',
        'modal' => [
            'heading' => 'Таңдалған :label өшіру',
            'actions' => ['delete' => ['label' => 'Өшіру']],
        ],
        'notifications' => ['deleted' => ['title' => 'Өшірілді']],
    ],
];
