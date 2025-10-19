<?php

return [
    'tenant1' => [
        'id' => 1,
        'name' => 'Tenant One',
        'domain' => 'tenant1.example.com',
        'settings' => json_encode(['theme' => 'default']),
        'status' => 1,
        'created_at' => time() - 86400,
        'updated_at' => time() - 86400,
    ],
    'tenant2' => [
        'id' => 2,
        'name' => 'Tenant Two',
        'domain' => 'tenant2.example.com',
        'settings' => json_encode(['theme' => 'dark']),
        'status' => 1,
        'created_at' => time() - 86400,
        'updated_at' => time() - 86400,
    ],
];