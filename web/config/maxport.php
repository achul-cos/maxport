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
            'label' => 'Settings',
            'icon' => 'settings',
            'route' => 'profile.edit',
            'pattern' => 'profile.*',
            'sidebar_only' => true,
        ],
    ],
];
