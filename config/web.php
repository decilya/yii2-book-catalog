<?php

$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/db.php';

// Ключ валидации cookie не храним в репозитории: берём из окружения,
// без него приложение не стартует (fail-fast вместо тихого дефолта).
$cookieValidationKey = getenv('COOKIE_VALIDATION_KEY');
if ($cookieValidationKey === false || $cookieValidationKey === '') {
    throw new RuntimeException('Переменная окружения COOKIE_VALIDATION_KEY не задана');
}

$config = [
    'id' => 'basic',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'language' => 'ru-RU',
    'container' => [
        'definitions' => [
            \app\interfaces\BookRepositoryInterface::class => \app\repositories\BookRepository::class,
            \app\interfaces\AuthorRepositoryInterface::class => \app\repositories\AuthorRepository::class,
            \app\interfaces\SubscriptionRepositoryInterface::class => \app\repositories\SubscriptionRepository::class,
        ],
    ],
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm' => '@vendor/npm-asset',
    ],
    'components' => [
        'request' => [
            'cookieValidationKey' => $cookieValidationKey,
        ],
        'cache' => [
            'class' => \yii\caching\FileCache::class,
        ],
        'user' => [
            'identityClass' => \app\models\User::class,
            'enableAutoLogin' => true,
        ],
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['error', 'warning', 'info'],
                    'categories' => ['book', 'sms', 'yii\httpclient\*'],
                    // _POST намеренно не логируем: туда попадают пароли формы входа.
                    'logVars' => ['_GET'],
                ],
            ],
        ],
        'db' => $db,
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => [
                'books' => 'book/index',
                'book/<id:\d+>' => 'book/view',
                'book/create' => 'book/create',
                'book/update/<id:\d+>' => 'book/update',
                'book/delete/<id:\d+>' => 'book/delete',

                'authors' => 'author/index',
                'author/<id:\d+>' => 'author/view',
                'author/create' => 'author/create',
                'author/update/<id:\d+>' => 'author/update',
                'author/delete/<id:\d+>' => 'author/delete',

                'subscribe' => 'site/subscribe',
                'top-authors' => 'site/top-authors',
                'top-authors/<year:\d{4}>' => 'site/top-authors',

                '' => 'book/index',
                'login' => 'site/login',
                'logout' => 'site/logout',
            ],
        ],
    ],
    'params' => $params,
];

if (YII_ENV_DEV) {
    $config['bootstrap'][] = 'debug';
    $config['modules']['debug'] = [
        'class' => \yii\debug\Module::class,
    ];

    $config['bootstrap'][] = 'gii';
    $config['modules']['gii'] = [
        'class' => \yii\gii\Module::class,
    ];
}

return $config;
