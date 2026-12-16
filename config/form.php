<?php

return [
    // 参加登録フォーム
    'sanka' => [
        'fixed_columns' => [1, 2, 3, 4, 13, 18],

        'fixed_groups' => [
            1  => 'text',
            2  => 'text',
            3  => 'text',
            4  => 'text',
            13 => 'mail',
            14 => 'mailcheck',
            15 => 'password',
            18 => 'textarea',
        ],
    ],

    // 講演登録フォーム
    'koen' => [
        'fixed_columns' => [3, 8],
        'presentation_type' => 'add_column_3',
        'presentation_title' => 'add_column_8',
    ],
];
