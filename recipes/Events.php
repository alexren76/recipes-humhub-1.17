<?php

namespace humhub\modules\recipes;

use humhub\modules\ui\menu\MenuLink;
use Yii;

class Events
{
    public static function onSpaceMenuInit($event)
    {
        $space = $event->sender->space ?? null;
        if ($space && $space->moduleManager->isEnabled('recipes')) {
            $event->sender->addEntry(new MenuLink([
                'label' => Yii::t('RecipesModule.base', 'Ricette'),
                'url' => $space->createUrl('/recipes/recipe/index'),
                'icon' => 'cutlery',
                'isActive' => MenuLink::isActiveState('recipes'),
                'sortOrder' => 450,
            ]));
        }
    }

    public static function onProfileMenuInit($event)
    {
        $user = $event->sender->user ?? null;
        if ($user && $user->moduleManager->isEnabled('recipes')) {
            $event->sender->addEntry(new MenuLink([
                'label' => Yii::t('RecipesModule.base', 'Ricette'),
                'url' => $user->createUrl('/recipes/recipe/index'),
                'icon' => 'cutlery',
                'isActive' => MenuLink::isActiveState('recipes'),
                'sortOrder' => 450,
            ]));
        }
    }
}
