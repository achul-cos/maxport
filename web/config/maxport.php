<?php

return [
    'nav' => [
        [
            'label' => 'Dashboard',
            'icon' => 'dashboard',
            'route' => 'dashboard',
            'pattern' => 'dashboard',
        ],
        [
            'label' => 'Product Identification',
            'icon' => 'box',
            'route' => 'products.create',
            'pattern' => 'products.*',
        ],
        [
            'label' => 'Export Documents',
            'icon' => 'file-check',
            'route' => 'documents.index',
            'pattern' => 'documents.*',
        ],
        [
            'label' => 'Document Screening',
            'icon' => 'shield-check',
            'route' => 'screenings.index',
            'pattern' => 'screenings.*',
        ],
        [
            'label' => 'Classification History',
            'icon' => 'history',
            'route' => 'history.index',
            'pattern' => 'history.*',
        ],
        [
            'label' => 'My Products',
            'icon' => 'truck',
            'route' => 'listings.index',
            'pattern' => 'listings.*',
        ],
        [
            'label' => 'Product Catalog',
            'icon' => 'search',
            'route' => 'catalog.index',
            'pattern' => 'catalog.*',
            'roles' => ['buyer', 'exporter'],
        ],
        [
            'label' => 'Messages',
            'icon' => 'mail',
            'route' => 'messages.index',
            'pattern' => 'messages.*',
            'roles' => ['buyer', 'exporter'],
        ],
        [
            'label' => 'Settings',
            'icon' => 'settings',
            'route' => 'profile.edit',
            'pattern' => 'profile.*',
            'sidebar_only' => true,
            'roles' => ['buyer', 'exporter'],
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
