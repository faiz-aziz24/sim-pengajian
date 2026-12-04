<?php
require dirname(__DIR__, 2) . '/common/config/bootstrap-mac.php';

// Configure debug/environment before loading the Yii2 core.
defined('YII_DEBUG') or define('YII_DEBUG', getenv('APP_DEBUG') === '1');
defined('YII_ENV') or define('YII_ENV', getenv('APP_ENV') ?: 'prod');

require dirname(__DIR__, 2) . '/vendor/autoload.php';
require dirname(__DIR__, 2) . '/vendor/yiisoft/yii2/Yii.php';

(new yii\web\Application(require dirname(__DIR__) . '/config/main.php'))->run();
