<?php

use humhub\modules\recipes\assets\RecipesAsset;
use humhub\modules\recipes\models\Allergens;
use humhub\modules\recipes\models\Recipe;
use humhub\widgets\LinkPager;
use yii\helpers\Html;

/* @var $this \humhub\components\View */
/* @var $provider \yii\data\ActiveDataProvider */
/* @var $container \humhub\modules\content\components\ContentContainerActiveRecord */
/* @var $canCreate bool */
/* @var $q string */

RecipesAsset::register($this);
$t = static fn(string $m): string => Yii::t('RecipesModule.base', $m);
?>
<div class="rcp-wrap">
    <div class="rcp-head">
        <h2 class="rcp-h2">🍳 <?= $t('Ricette') ?></h2>
        <div class="rcp-search">
            <?= Html::beginForm($container->createUrl('/recipes/recipe/index'), 'get', ['class' => 'rcp-search']) ?>
            <?= Html::textInput('q', $q, ['class' => 'form-control', 'placeholder' => $t('Cerca ricetta o ingrediente')]) ?>
            <button type="submit" class="btn btn-default"><?= $t('Cerca') ?></button>
            <?= Html::endForm() ?>
            <?php if ($canCreate): ?>
                <?= Html::a('+ ' . $t('Nuova ricetta'), $container->createUrl('/recipes/recipe/edit'), ['class' => 'btn btn-primary']) ?>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($provider->getCount() === 0): ?>
        <div class="rcp-panel"><?= $t('Nessuna ricetta trovata.') ?></div>
    <?php else: ?>
        <div class="rcp-grid">
            <?php foreach ($provider->getModels() as $r): /* @var $r Recipe */ ?>
                <?php $imgs = $r->getImages(); $total = (int) $r->prep_time + (int) $r->cook_time; ?>
                <a class="rcp-card" href="<?= Html::encode($r->getViewUrl()) ?>">
                    <div class="rcp-card-img">
                        <?php if ($imgs): ?>
                            <img loading="lazy" alt="" src="<?= Html::encode($r->mediaUrl($imgs[0])) ?>">
                        <?php else: ?>
                            <span>🍽️</span>
                        <?php endif; ?>
                    </div>
                    <div class="rcp-card-body">
                        <div class="rcp-card-title"><?= Html::encode($r->title) ?></div>
                        <div class="rcp-muted">
                            <?= Html::encode(Recipe::difficulties()[$r->difficulty] ?? '') ?>
                            <?= $total ? ' · ⏱️ ' . $total . ' min' : '' ?> · 👥 <?= (int) $r->base_servings ?>
                        </div>
                        <?php if ($r->getAllergenList()): ?>
                            <div class="rcp-allergens" style="margin-top:6px"><?= Allergens::html($r->getAllergenList(), false) ?></div>
                        <?php endif; ?>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
        <?= LinkPager::widget(['pagination' => $provider->pagination]) ?>
    <?php endif; ?>
</div>
