<?php
return [
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm'   => '@vendor/npm-asset',
        '@uploads' => '@frontend/web/uploads',
        '@uploadsUrl' => '/uploads',
    ],
    'vendorPath' => dirname(dirname(__DIR__)) . '/vendor',
    'timeZone' => 'UTC',
    'components' => [
        'cache' => [
            'class' => \yii\caching\FileCache::class,
        ],
        'tenantManager' => [
            'class' => \common\components\TenantManager::class,
        ],
        'fileManager' => [
            'class' => \common\components\FileManager::class,
            'uploadPath' => '@uploads',
            'uploadUrl' => '@uploadsUrl',
            'maxFileSize' => 10 * 1024 * 1024, // 10MB
            'allowedExtensions' => ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'txt'],
            'allowedMimeTypes' => [
                'image/jpeg',
                'image/png', 
                'image/gif',
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'text/plain',
            ],
        ],
        'auditLogger' => [
            'class' => \common\components\AuditLogger::class,
        ],
        'performanceMonitor' => [
            'class' => \common\components\PerformanceMonitor::class,
            'logSlowQueries' => true,
            'slowQueryThreshold' => 1.0,
            'logSlowRequests' => true,
            'slowRequestThreshold' => 2.0,
            'monitorMemory' => true,
            'memoryThreshold' => 50 * 1024 * 1024, // 50MB
        ],
        'formatter' => [
            'class' => 'yii\i18n\Formatter',
            'dateFormat' => 'php:Y-m-d',
            'datetimeFormat' => 'php:Y-m-d H:i:s',
            'timeFormat' => 'php:H:i:s',
            'defaultTimeZone' => 'UTC',
        ],
        'i18n' => [
            'translations' => [
                'app*' => [
                    'class' => 'yii\i18n\PhpMessageSource',
                    'basePath' => '@common/messages',
                    'sourceLanguage' => 'en-US',
                    'fileMap' => [
                        'app' => 'app.php',
                        'app/error' => 'error.php',
                    ],
                ],
            ],
        ],
    ],
];
