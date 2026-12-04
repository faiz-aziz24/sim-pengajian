<?php
require dirname(__DIR__, 2) . '/common/config/bootstrap-mac.php';

// Yii2 sets defaults during BaseYii.php loading; configure environment first.
defined('YII_DEBUG') or define('YII_DEBUG', getenv('APP_DEBUG') === '1');
defined('YII_ENV') or define('YII_ENV', getenv('APP_ENV') ?: 'prod');

require dirname(__DIR__, 2) . '/vendor/autoload.php';
require dirname(__DIR__, 2) . '/vendor/yiisoft/yii2/Yii.php';

Yii::setAlias('@backend', dirname(__DIR__));
Yii::setAlias('@common', dirname(__DIR__, 2) . '/common');

$config = require dirname(__DIR__) . '/config/main.php';
(new yii\web\Application($config))->run();
