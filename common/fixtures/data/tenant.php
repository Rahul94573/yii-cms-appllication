<?php

return [
    'tenant1' => [
        'name' => 'Acme Corporation',
        'domain' => 'acme.example.com',
        'settings' => json_encode([
            'theme' => 'default',
            'logo' => '/uploads/logos/acme-logo.png',
            'primaryColor' => '#007bff',
            'maxUsers' => 50,
            'maxStorage' => 1024 * 1024 * 1024, // 1GB
        ]),
        'status' => 1,
        'created_at' => time(),
        'updated_at' => time(),
    ],
    'tenant2' => [
        'name' => 'TechStart Inc',
        'domain' => 'techstart.example.com',
        'settings' => json_encode([
            'theme' => 'modern',
            'logo' => '/uploads/logos/techstart-logo.png',
            'primaryColor' => '#28a745',
            'maxUsers' => 25,
            'maxStorage' => 512 * 1024 * 1024, // 512MB
        ]),
        'status' => 1,
        'created_at' => time(),
        'updated_at' => time(),
    ],
    'tenant3' => [
        'name' => 'Creative Agency',
        'domain' => 'creative.example.com',
        'settings' => json_encode([
            'theme' => 'creative',
            'logo' => '/uploads/logos/creative-logo.png',
            'primaryColor' => '#dc3545',
            'maxUsers' => 15,
            'maxStorage' => 2048 * 1024 * 1024, // 2GB
        ]),
        'status' => 1,
        'created_at' => time(),
        'updated_at' => time(),
    ],
];