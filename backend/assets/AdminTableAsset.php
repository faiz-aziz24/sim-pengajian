<?php

namespace backend\assets;

use yii\web\AssetBundle;

class AdminTableAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';
    public $css = ['vendor/datatables/dataTables.bootstrap5.min.css'];
    public $js = [
        'vendor/datatables/dataTables.min.js',
        'vendor/datatables/dataTables.bootstrap5.min.js',
        'js/admin-table.js',
    ];
    public $depends = [TablerAsset::class];
}
