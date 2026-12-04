<?php
$config=require dirname(__DIR__,2).'/common/config/main.php';
if ((getenv('APP_ENV') ?: 'prod') === 'prod' && strlen(getenv('FRONTEND_COOKIE_KEY') ?: '') < 32) {
    throw new \RuntimeException('FRONTEND_COOKIE_KEY harus minimal 32 karakter pada produksi.');
}

return \yii\helpers\ArrayHelper::merge($config,[
    'id'=>'sim-pengajian-frontend','basePath'=>dirname(__DIR__),
    'controllerNamespace'=>'frontend\\controllers',
    'components'=>['request'=>['cookieValidationKey'=>getenv('FRONTEND_COOKIE_KEY') ?: 'SET_A_DIFFERENT_RANDOM_KEY'],
        'urlManager'=>['enablePrettyUrl'=>true,'showScriptName'=>false]],
]);
