<?php

return [
    'column_toggle' => ['heading' => 'Колонки'],
    'columns' => [
        'actions' => ['label' => 'Действие|Действия'],
    ],
    'fields' => [
        'search' => [
            'label' => 'Поиск',
            'placeholder' => 'Поиск',
            'indicator' => 'Поиск',
        ],
    ],
    'actions' => [
        'filter' => ['label' => 'Фильтр'],
        'group' => ['label' => 'Группировать'],
        'open_bulk_actions' => ['label' => 'Массовые действия'],
        'toggle_columns' => ['label' => 'Колонки'],
    ],
    'empty' => [
        'heading' => 'Нет записей: :model',
        'description' => 'Создайте :model, чтобы начать.',
    ],
    'filters' => [
        'actions' => [
            'apply' => ['label' => 'Применить фильтры'],
            'remove' => ['label' => 'Убрать фильтр'],
            'remove_all' => ['label' => 'Убрать все фильтры', 'tooltip' => 'Убрать все фильтры'],
            'reset' => ['label' => 'Сбросить'],
        ],
        'heading' => 'Фильтры',
        'indicator' => 'Активные фильтры',
        'multi_select' => ['placeholder' => 'Все'],
        'select' => ['placeholder' => 'Все'],
    ],
    'selection_indicator' => [
        'selected_count' => 'Выбрана :count запись|Выбрано :count записей',
        'actions' => [
            'select_all' => ['label' => 'Выбрать все :count'],
            'deselect_all' => ['label' => 'Снять выбор'],
        ],
    ],
    'sorting' => [
        'fields' => [
            'column' => ['label' => 'Сортировать по'],
            'direction' => [
                'label' => 'Направление',
                'options' => ['asc' => 'По возрастанию', 'desc' => 'По убыванию'],
            ],
        ],
    ],
];
