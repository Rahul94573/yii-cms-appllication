<?php

return [
    [
        'id' => 1,
        'name' => 'Test Tenant 1',
        'domain' => 'tenant1.example.com',
        'settings' => '{"theme": "default", "features": ["blog", "gallery"]}',
        'status' => 1,
        'created_at' => 1402312317,
        'updated_at' => 1402312317,
    ],
    [
        'id' => 2,
        'name' => 'Test Tenant 2',
        'domain' => 'tenant2.example.com',
        'settings' => '{"theme": "dark", "features": ["blog"]}',
        'status' => 1,
        'created_at' => 1402312318,
        'updated_at' => 1402312318,
    ],
    [
        'id' => 3,
        'name' => 'Inactive Tenant',
        'domain' => 'inactive.example.com',
        'settings' => '{}',
        'status' => 0,
        'created_at' => 1402312319,
        'updated_at' => 1402312319,
    ],
];