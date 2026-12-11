<?php

namespace humhub\modules\recipes;

use humhub\modules\content\components\ContentContainerModule;
use humhub\modules\recipes\models\Recipe;
use humhub\modules\recipes\permissions\CreateRecipe;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use Yii;

class Module extends ContentContainerModule
{
    public function getContentContainerTypes()
    {
        return [Space::class, User::class];
    }

    public function getPermissions($contentContainer = null)
    {
        if ($contentContainer instanceof Space || $contentContainer instanceof User) {
            return [new CreateRecipe()];
        }
        return [];
    }

    public function getContentClasses(): array
    {
        return [Recipe::class];
    }

    public function getName()
    {
        return Yii::t('RecipesModule.base', 'Ricette');
    }

    public function getDescription()
    {
        return Yii::t('RecipesModule.base', 'Ricette di cucina con foto commentate, video, dosi regolabili, allergeni, cottura, consigli dello chef ed esportazione PDF.');
    }
}
