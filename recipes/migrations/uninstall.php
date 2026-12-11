<?php

use humhub\components\Migration;
use humhub\modules\recipes\models\Recipe;

class uninstall extends Migration
{
    public function up()
    {
        try {
            foreach (Recipe::find()->each() as $recipe) {
                $recipe->delete();
            }
        } catch (\Throwable $e) {
            Yii::error($e->getMessage(), 'recipes');
        }
        $this->safeDropTable('recipes_media');
        $this->safeDropTable('recipes_recipe');
    }

    public function down()
    {
        echo "uninstall non supporta il down.\n";
        return false;
    }
}
