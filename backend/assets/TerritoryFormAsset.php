<?php

namespace backend\assets;

use yii\web\AssetBundle;

class TerritoryFormAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';
    public $css = ['vendor/select2/select2.min.css'];
    public $js = ['vendor/select2/select2.min.js', 'js/territory-form.js'];
    public $depends = [TablerAsset::class];
}
