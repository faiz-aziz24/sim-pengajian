<?php

namespace backend\assets;

use yii\web\AssetBundle;

class PengeluaranFormAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';
    public $css = ['css/pengeluaran-form.css'];
    public $js = ['js/pengeluaran-form.js'];
    public $depends = [TablerAsset::class];
}
