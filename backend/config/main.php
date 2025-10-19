<?php
$params = array_merge(
    require __DIR__ . '/../../common/config/params.php',
    require __DIR__ . '/../../common/config/params-local.php',
    require __DIR__ . '/params.php',
    require __DIR__ . '/params-local.php'
);

return [
    'id' => 'app-backend',
    'basePath' => dirname(__DIR__),
    'controllerNamespace' => 'backend\controllers',
    'bootstrap' => ['log'],
    'modules' => [],
    'components' => [
        'request' => [
            'csrfParam' => '_csrf-backend',
        ],
        'user' => [
            'identityClass' => 'common\models\User',
            'enableAutoLogin' => true,
            'identityCookie' => ['name' => '_identity-backend', 'httpOnly' => true],
        ],
        'session' => [
            // this is the name of the session cookie used for login on the backend
            'name' => 'advanced-backend',
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => \yii\log\FileTarget::class,
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => [
                // API routes
                'POST api/auth/login' => 'api/auth/login',
                'POST api/auth/logout' => 'api/auth/logout',
                'POST api/auth/refresh' => 'api/auth/refresh',
                'OPTIONS api/auth/<action>' => 'api/auth/options',
                
                // User management API
                'GET api/users' => 'api/user/index',
                'POST api/users' => 'api/user/create',
                'GET api/users/<id:\d+>' => 'api/user/view',
                'PUT api/users/<id:\d+>' => 'api/user/update',
                'DELETE api/users/<id:\d+>' => 'api/user/delete',
                'OPTIONS api/users' => 'api/user/options',
                'OPTIONS api/users/<id:\d+>' => 'api/user/options',
                
                // Content management API
                'GET api/content' => 'api/content/index',
                'POST api/content' => 'api/content/create',
                'GET api/content/<id:\d+>' => 'api/content/view',
                'PUT api/content/<id:\d+>' => 'api/content/update',
                'DELETE api/content/<id:\d+>' => 'api/content/delete',
                'OPTIONS api/content' => 'api/content/options',
                'OPTIONS api/content/<id:\d+>' => 'api/content/options',
                
                // File management API
                'GET api/files' => 'api/file/index',
                'POST api/files' => 'api/file/create',
                'GET api/files/<id:\d+>' => 'api/file/view',
                'DELETE api/files/<id:\d+>' => 'api/file/delete',
                'OPTIONS api/files' => 'api/file/options',
                'OPTIONS api/files/<id:\d+>' => 'api/file/options',
                
                // Audit log API
                'GET api/audit-logs' => 'api/audit-log/index',
                'GET api/audit-logs/stats' => 'api/audit-log/stats',
                'GET api/audit-logs/export' => 'api/audit-log/export',
                'OPTIONS api/audit-logs' => 'api/audit-log/options',
                
                // Health check endpoints
                'GET health' => 'health/index',
                'GET health/detailed' => 'health/detailed',
                'GET health/database' => 'health/database',
                'GET health/cache' => 'health/cache',
                'GET health/storage' => 'health/storage',
            ],
        ],
    ],
    'params' => $params,
];
