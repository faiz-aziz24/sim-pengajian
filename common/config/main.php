<?php
return [
    'id'=>'sim-pengajian-common',
    // Asset Packagist menginstal asset Bower pada vendor/bower-asset.
    'aliases'=>[
        '@bower'=>'@vendor/bower-asset',
        '@npm'=>'@vendor/npm-asset',
    ],
    'language'=>'id-ID','timeZone'=>'Asia/Jakarta',
    'vendorPath'=>dirname(__DIR__,2).'/vendor',
    'components'=>[
        'db'=>[
            'class'=>\yii\db\Connection::class,
            'dsn'=>getenv('DB_DSN') ?: 'mysql:host=127.0.0.1;dbname=sim_pengajian',
            'username'=>getenv('DB_USER') ?: 'sim_pengajian',
            'password'=>getenv('DB_PASSWORD') ?: '',
            'charset'=>'utf8mb4',
            'enableSchemaCache'=>true, 'schemaCacheDuration'=>600,
        ],
        'cache'=>['class'=>\yii\caching\FileCache::class, 'keyPrefix'=>'sim-pengajian-schema-20261209-musyawarah-muda-mudi'],
        'formatter'=>['class'=>\yii\i18n\Formatter::class,'locale'=>'id-ID','defaultTimeZone'=>'Asia/Jakarta'],
        'log'=>['traceLevel'=>0,'targets'=>[['class'=>\yii\log\FileTarget::class,'levels'=>['error','warning'], 'logVars'=>[]]]],
    ],
    'params'=>[
        'waGateway'=>['url'=>getenv('WA_GATEWAY_URL') ?: '', 'token'=>getenv('WA_GATEWAY_TOKEN') ?: ''],
        'qrKey'=>getenv('QR_SIGNING_KEY') ?: '',
    ],
];
