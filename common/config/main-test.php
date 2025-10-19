<?php
/**
 * Test environment configuration
 */
return [
    'components' => [
        'db' => [
            'class' => \yii\db\Connection::class,
            'dsn' => 'mysql:host=localhost;dbname=cms_test_db',
            'username' => 'root',
            'password' => '',
            'charset' => 'utf8mb4',
        ],
        
        'cache' => [
            'class' => 'yii\caching\ArrayCache',
        ],
        
        'mailer' => [
            'class' => \yii\symfonymailer\Mailer::class,
            'viewPath' => '@common/mail',
            'useFileTransport' => true,
            'transport' => [
                'scheme' => 'null',
            ],
        ],
        
        'log' => [
            'traceLevel' => 3,
            'targets' => [
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['error', 'warning', 'info'],
                    'logFile' => '@runtime/logs/test.log',
                ],
            ],
        ],
        
        'authManager' => [
            'class' => 'yii\rbac\PhpManager',
            'itemFile' => '@common/rbac/items.php',
            'assignmentFile' => '@common/rbac/assignments.php',
            'ruleFile' => '@common/rbac/rules.php',
        ],
    ],
];