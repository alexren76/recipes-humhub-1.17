<?php

namespace humhub\modules\recipes\assets;

use humhub\components\assets\AssetBundle;

class RecipesAsset extends AssetBundle
{
    public $css = ['css/recipes.css'];
    public $js = ['js/recipes.js'];
    public $depends = ['yii\web\JqueryAsset'];

    public function init()
    {
        $this->sourcePath = dirname(__DIR__) . '/resources';
        parent::init();
    }
}
