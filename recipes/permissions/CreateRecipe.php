<?php

namespace humhub\modules\recipes\permissions;

use humhub\libs\BasePermission;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use Yii;

class CreateRecipe extends BasePermission
{
    protected $id = 'create_recipe';
    protected $moduleId = 'recipes';

    protected $defaultAllowedGroups = [
        Space::USERGROUP_OWNER,
        Space::USERGROUP_ADMIN,
        Space::USERGROUP_MODERATOR,
        Space::USERGROUP_MEMBER,
        User::USERGROUP_SELF,
    ];

    protected $fixedGroups = [
        Space::USERGROUP_USER,
        User::USERGROUP_FRIEND,
        User::USERGROUP_GUEST,
    ];

    public function getTitle()
    {
        return Yii::t('RecipesModule.base', 'Creare ricette');
    }

    public function getDescription()
    {
        return Yii::t('RecipesModule.base', 'Consente di pubblicare nuove ricette.');
    }
}
