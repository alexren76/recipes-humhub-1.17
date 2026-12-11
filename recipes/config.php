<?php

use humhub\modules\recipes\Events;
use humhub\modules\recipes\Module;
use humhub\modules\space\widgets\Menu as SpaceMenu;
use humhub\modules\user\widgets\ProfileMenu;

return [
    'id' => 'recipes',
    'class' => Module::class,
    'namespace' => 'humhub\modules\recipes',
    'events' => [
        [SpaceMenu::class, SpaceMenu::EVENT_INIT, [Events::class, 'onSpaceMenuInit']],
        [ProfileMenu::class, ProfileMenu::EVENT_INIT, [Events::class, 'onProfileMenuInit']],
    ],
];
