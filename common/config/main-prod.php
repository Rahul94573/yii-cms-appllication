<?php
/**
 * Production environment configuration
 */
return [
    'components' => [
        'db' => [
            'class' => \yii\db\Connection::class,
            'dsn' => 'mysql:host=' . getenv('DB_HOST') . ';dbname=' . getenv('DB_NAME'),
            'username' => getenv('DB_USERNAME'),
            'password' => getenv('DB_PASSWORD'),
            'charset' => 'utf8mb4',
            'enableSchemaCache' => true,
            'schemaCacheDuration' => 3600,
            'schemaCache' => 'cache',
        ],
        
        'cache' => [
            'class' => 'yii\redis\Cache',
            'redis' => 'redis',
        ],
        
        'redis' => [
            'class' => 'yii\redis\Connection',
            'hostname' => getenv('REDIS_HOST') ?: 'localhost',
            'port' => getenv('REDIS_PORT') ?: 6379,
            'database' => getenv('REDIS_DB') ?: 0,
            'password' => getenv('REDIS_PASSWORD'),
        ],
        
        'session' => [
            'class' => 'yii\redis\Session',
            'redis' => 'redis',
            'timeout' => 3600,
        ],
        
        'mailer' => [
            'class' => \yii\symfonymailer\Mailer::class,
            'viewPath' => '@common/mail',
            'useFileTransport' => false,
            'transport' => [
                'scheme' => 'smtp',
                'host' => getenv('SMTP_HOST'),
                'username' => getenv('SMTP_USERNAME'),
                'password' => getenv('SMTP_PASSWORD'),
                'port' => getenv('SMTP_PORT') ?: 587,
                'encryption' => getenv('SMTP_ENCRYPTION') ?: 'tls',
            ],
        ],
        
        'log' => [
            'traceLevel' => 0,
            'targets' => [
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['error', 'warning'],
                    'logFile' => '@runtime/logs/app.log',
                    'maxFileSize' => 1024 * 10, // 10MB
                    'maxLogFiles' => 50,
                    'rotateByCopy' => true,
                ],
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['info'],
                    'categories' => ['audit'],
                    'logFile' => '@runtime/logs/audit.log',
                    'maxFileSize' => 1024 * 10, // 10MB
                    'maxLogFiles' => 100,
                    'rotateByCopy' => true,
                ],
                [
                    'class' => 'yii\log\SyslogTarget',
                    'levels' => ['error'],
                    'identity' => 'multi-tenant-cms',
                ],
            ],
        ],
        
        'authManager' => [
            'class' => 'yii\rbac\DbManager',
            'cache' => 'cache',
            'cacheDuration' => 3600,
        ],
    ],
];