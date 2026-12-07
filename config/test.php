<?php

// Конфигурация консольного приложения для PHPUnit-тестов.
// БД берётся из config/db.php (env-driven): в CI это сервисный контейнер,
// локально — отдельная тестовая база, чтобы не затирать рабочие данные.
$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/db.php';

return [
    'id' => 'basic-tests',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm' => '@vendor/npm-asset',
        '@webroot' => dirname(__DIR__) . '/web',
    ],
    'components' => [
        'db' => $db,
        'log' => [
            'targets' => [
                [
                    'class' => \yii\log\FileTarget::class,
                    'levels' => ['error'],
                    'logFile' => '@runtime/logs/test.log',
                ],
            ],
        ],
    ],
    'params' => $params,
];
