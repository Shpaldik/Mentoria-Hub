<?php

return [
    'column_toggle' => ['heading' => 'Бағандар'],
    'columns' => [
        'actions' => ['label' => 'Әрекет|Әрекеттер'],
    ],
    'fields' => [
        'search' => [
            'label' => 'Іздеу',
            'placeholder' => 'Іздеу',
            'indicator' => 'Іздеу',
        ],
    ],
    'actions' => [
        'filter' => ['label' => 'Сүзгі'],
        'group' => ['label' => 'Топтау'],
        'open_bulk_actions' => ['label' => 'Жаппай әрекеттер'],
        'toggle_columns' => ['label' => 'Бағандар'],
    ],
    'empty' => [
        'heading' => ':model жоқ',
        'description' => 'Бастау үшін :model жасаңыз.',
    ],
    'filters' => [
        'actions' => [
            'apply' => ['label' => 'Сүзгілерді қолдану'],
            'remove' => ['label' => 'Сүзгіні алып тастау'],
            'remove_all' => ['label' => 'Барлық сүзгіні алып тастау', 'tooltip' => 'Барлық сүзгіні алып тастау'],
            'reset' => ['label' => 'Қалпына келтіру'],
        ],
        'heading' => 'Сүзгілер',
        'indicator' => 'Белсенді сүзгілер',
        'multi_select' => ['placeholder' => 'Барлығы'],
        'select' => ['placeholder' => 'Барлығы'],
    ],
    'selection_indicator' => [
        'selected_count' => ':count жазба таңдалды',
        'actions' => [
            'select_all' => ['label' => 'Барлық :count таңдау'],
            'deselect_all' => ['label' => 'Таңдауды алып тастау'],
        ],
    ],
    'sorting' => [
        'fields' => [
            'column' => ['label' => 'Сұрыптау'],
            'direction' => [
                'label' => 'Бағыт',
                'options' => ['asc' => 'Өсу ретімен', 'desc' => 'Кему ретімен'],
            ],
        ],
    ],
];
