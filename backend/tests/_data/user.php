<?php

return [
    'admin' => [
        'id' => 1,
        'username' => 'admin',
        'auth_key' => 'test100key',
        'password_hash' => '$2y$13$EjaPFBnZOQsHdGuHI.xvhuDp1fHpo8hKRSk6yshqa9c5EG8s3C3lO', // password
        'password_reset_token' => null,
        'email' => 'admin@tenant1.com',
        'status' => 10,
        'tenant_id' => 1,
        'role' => 'admin',
        'created_at' => time() - 86400,
        'updated_at' => time() - 86400,
    ],
    'editor' => [
        'id' => 2,
        'username' => 'editor',
        'auth_key' => 'test200key',
        'password_hash' => '$2y$13$EjaPFBnZOQsHdGuHI.xvhuDp1fHpo8hKRSk6yshqa9c5EG8s3C3lO', // password
        'password_reset_token' => null,
        'email' => 'editor@tenant1.com',
        'status' => 10,
        'tenant_id' => 1,
        'role' => 'editor',
        'created_at' => time() - 86400,
        'updated_at' => time() - 86400,
    ],
    'viewer' => [
        'id' => 3,
        'username' => 'viewer',
        'auth_key' => 'test300key',
        'password_hash' => '$2y$13$EjaPFBnZOQsHdGuHI.xvhuDp1fHpo8hKRSk6yshqa9c5EG8s3C3lO', // password
        'password_reset_token' => null,
        'email' => 'viewer@tenant1.com',
        'status' => 10,
        'tenant_id' => 1,
        'role' => 'viewer',
        'created_at' => time() - 86400,
        'updated_at' => time() - 86400,
    ],
    'admin2' => [
        'id' => 4,
        'username' => 'admin2',
        'auth_key' => 'test400key',
        'password_hash' => '$2y$13$EjaPFBnZOQsHdGuHI.xvhuDp1fHpo8hKRSk6yshqa9c5EG8s3C3lO', // password
        'password_reset_token' => null,
        'email' => 'admin@tenant2.com',
        'status' => 10,
        'tenant_id' => 2,
        'role' => 'admin',
        'created_at' => time() - 86400,
        'updated_at' => time() - 86400,
    ],
];