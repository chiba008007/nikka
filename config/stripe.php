<?php

return [
    'enabled_key' => 'stripe',
    'mode_key' => 'stripemode',

    'environments' => [
        'test' => [
            'label' => 'テスト',
            'keys' => [
                'public' => 'stripetpk',
                'secret' => 'stripetsk',
                'webhook' => 'stripetwh',
            ],
            'prefixes' => [
                'public' => 'pk_test_',
                'secret' => 'sk_test_',
                'webhook' => 'whsec_',
            ],
        ],
        'live' => [
            'label' => '本番',
            'keys' => [
                'public' => 'stripelpk',
                'secret' => 'stripelsk',
                'webhook' => 'stripelwh',
            ],
            'prefixes' => [
                'public' => 'pk_live_',
                'secret' => 'sk_live_',
                'webhook' => 'whsec_',
            ],
        ],
    ],

    'fields' => [
        'public' => [
            'label' => '公開キー',
            'encrypted' => false,
        ],
        'secret' => [
            'label' => '秘密キー',
            'encrypted' => true,
        ],
        'webhook' => [
            'label' => 'Webhook署名キー',
            'encrypted' => true,
        ],
    ],
];
