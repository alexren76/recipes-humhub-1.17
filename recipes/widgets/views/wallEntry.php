<?php

use humhub\modules\recipes\models\Allergens;
use humhub\modules\recipes\models\Recipe;
use yii\helpers\Html;

/* @var $recipe Recipe */

$t = static fn(string $m): string => Yii::t('RecipesModule.base', $m);
$images = $recipe->getImages();
$total = (int) $recipe->prep_time + (int) $recipe->cook_time;
?>
<div class="rcp-wrap">
    <h4 style="margin-top:0">🍳 <?= Html::a(Html::encode($recipe->title), $recipe->getViewUrl()) ?></h4>
    <?php if ($images): ?>
        <a href="<?= Html::encode($recipe->getViewUrl()) ?>">
            <img src="<?= Html::encode($recipe->mediaUrl($images[0])) ?>" alt="" loading="lazy"
                 style="width:100%;max-height:320px;object-fit:cover;border-radius:6px">
        </a>
    <?php endif; ?>
    <div class="rcp-chips">
        <?php if ($recipe->category): ?><span class="rcp-chip"><?= Html::encode($recipe->category) ?></span><?php endif; ?>
        <span class="rcp-chip"><?= Html::encode(Recipe::difficulties()[$recipe->difficulty] ?? '') ?></span>
        <?php if ($total): ?><span class="rcp-chip">⏱️ <?= $total ?> min</span><?php endif; ?>
        <span class="rcp-chip">👥 <?= (int) $recipe->base_servings ?></span>
    </div>
    <?php if (trim((string) $recipe->description) !== ''): ?>
        <p><?= nl2br(Html::encode(mb_strimwidth((string) $recipe->description, 0, 280, '…'))) ?></p>
    <?php endif; ?>
    <?php if ($recipe->getAllergenList()): ?>
        <div class="rcp-allergens"><?= Allergens::html($recipe->getAllergenList(), false) ?></div>
    <?php endif; ?>
    <p style="margin-top:10px"><?= Html::a($t('Apri la ricetta'), $recipe->getViewUrl(), ['class' => 'btn btn-primary btn-sm']) ?></p>
</div>
