<?php
namespace backend\assets;
use yii\web\AssetBundle;
class TablerAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';
    // Pin versions; for air-gapped deployments download these to backend/web/vendor and change URLs.
    public $css=[
        'https://cdn.jsdelivr.net/npm/@tabler/core@1.4.0/dist/css/tabler.min.css',
        'https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@3.35.0/dist/tabler-icons.min.css',
        'css/app.css'
    ];
    public $js=['https://cdn.jsdelivr.net/npm/@tabler/core@1.4.0/dist/js/tabler.min.js','js/app.js'];
    public $depends=[\yii\web\YiiAsset::class];
}
