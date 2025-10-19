<?php

return [
    'file1' => [
        'id' => 1,
        'tenant_id' => 1,
        'filename' => 'sample-image.jpg',
        'original_name' => 'Sample Image.jpg',
        'mime_type' => 'image/jpeg',
        'size' => 102400,
        'path' => '/uploads/tenant1/sample-image.jpg',
        'uploader_id' => 1,
        'created_at' => time() - 86400,
    ],
    'file2' => [
        'id' => 2,
        'tenant_id' => 1,
        'filename' => 'document.pdf',
        'original_name' => 'Important Document.pdf',
        'mime_type' => 'application/pdf',
        'size' => 512000,
        'path' => '/uploads/tenant1/document.pdf',
        'uploader_id' => 2,
        'created_at' => time() - 3600,
    ],
    'file3' => [
        'id' => 3,
        'tenant_id' => 2,
        'filename' => 'tenant2-file.png',
        'original_name' => 'Tenant 2 File.png',
        'mime_type' => 'image/png',
        'size' => 256000,
        'path' => '/uploads/tenant2/tenant2-file.png',
        'uploader_id' => 4,
        'created_at' => time() - 7200,
    ],
];