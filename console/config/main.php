<?php
$config=require dirname(__DIR__,2).'/common/config/main.php';
return \yii\helpers\ArrayHelper::merge($config,[
    'id'=>'sim-pengajian-console','basePath'=>dirname(__DIR__),
    'controllerNamespace'=>'console\controllers',
    'controllerMap'=>[
        'migrate'=>['class'=>\yii\console\controllers\MigrateController::class,'migrationPath'=>dirname(__DIR__).'/migrations'],
    ],
    'components'=>['log'=>['targets'=>[['class'=>\yii\log\FileTarget::class,'levels'=>['error','warning'],'logVars'=>[]]]]],
]);
