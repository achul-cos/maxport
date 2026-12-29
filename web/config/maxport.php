<?php

return [
    // Menu utama, dikelompokkan per judul. "roles" kosong = khusus eksportir.
    'nav' => [
        [
            'heading' => null,
            'items' => [
                ['label' => 'Dashboard', 'icon' => 'dashboard', 'route' => 'dashboard', 'pattern' => 'dashboard'],
                ['label' => 'Messages', 'icon' => 'mail', 'route' => 'messages.index', 'pattern' => 'messages.*', 'roles' => ['buyer', 'exporter']],
            ],
        ],
        [
            'heading' => 'Products',
            'items' => [
                ['label' => 'My Products', 'icon' => 'box', 'route' => 'products.index', 'pattern' => 'products.*'],
            ],
        ],
        [
            'heading' => 'Export',
            'items' => [
                ['label' => 'Export Documents', 'icon' => 'file-check', 'route' => 'documents.index', 'pattern' => 'documents.*'],
            ],
        ],
        [
            'heading' => 'Account',
            'items' => [
                ['label' => 'Business Profile', 'icon' => 'user', 'route' => 'business.edit', 'pattern' => 'business.*'],
                ['label' => 'Settings', 'icon' => 'settings', 'route' => 'profile.edit', 'pattern' => 'profile.*', 'roles' => ['buyer', 'exporter']],
            ],
        ],
    ],

    // Alamat WebSocket yang dipakai browser. Kosong = sama dengan alamat halaman
    // (di Docker, Nginx meneruskan /app ke Reverb).
    'websocket' => [
        'host' => env('REVERB_PUBLIC_HOST'),
        'port' => env('REVERB_PUBLIC_PORT'),
        'scheme' => env('REVERB_PUBLIC_SCHEME'),
    ],
];
