<?php
declare(strict_types=1);

// Минимальное консольное приложение Yii для тестов: даёт AR, валидаторы,
// security и i18n. БД берётся из config/db.php (env-driven).
defined('YII_DEBUG') or define('YII_DEBUG', true);
defined('YII_ENV') or define('YII_ENV', 'test');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../vendor/yiisoft/yii2/Yii.php';

new yii\console\Application(require __DIR__ . '/../config/test.php');
