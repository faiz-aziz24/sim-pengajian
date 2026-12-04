<?php
$config=require dirname(__DIR__,2).'/common/config/main.php';
if ((getenv('APP_ENV') ?: 'prod') === 'prod' && strlen(getenv('COOKIE_VALIDATION_KEY') ?: '') < 32) {
    throw new \RuntimeException('COOKIE_VALIDATION_KEY harus minimal 32 karakter pada produksi.');
}

return \yii\helpers\ArrayHelper::merge($config,[
    'id'=>'sim-pengajian-backend','basePath'=>dirname(__DIR__),
    'controllerNamespace'=>'backend\controllers',
    'bootstrap'=>['log'],
    'components'=>[
        'request'=>[
            'cookieValidationKey'=>getenv('COOKIE_VALIDATION_KEY') ?: 'SET_COOKIE_VALIDATION_KEY',
            'csrfParam'=>'_csrf_sim_pengajian',
            'enableCsrfValidation'=>true,
            'parsers'=>['application/json'=>\yii\web\JsonParser::class],
        ],
        'user'=>['identityClass'=>\common\models\Jamaah::class,'enableAutoLogin'=>false,'loginUrl'=>['site/login']],
        'session'=>['name'=>'SIM_PENGAJIAN_SESSID', 'cookieParams'=>['httpOnly'=>true,'sameSite'=>'Lax', 'secure'=>(getenv('FORCE_HTTPS')==='1')]],
        'assetManager'=>['appendTimestamp'=>true],
        'urlManager'=>[
            'enablePrettyUrl'=>true,
            'showScriptName'=>false,
            'rules'=>[
                'admin/master/<entity:[a-z]+>' => 'admin/index',
                'admin/master/<entity:[a-z]+>/data' => 'admin/data',
                'admin/master/<entity:[a-z]+>/<id:\d+>/edit' => 'admin/form',
                'admin/master/<entity:[a-z]+>/tambah' => 'admin/form',
                'admin/master/<entity:[a-z]+>/<id:\d+>/hapus' => 'admin/delete',
            ],
        ],
    ],
]);
