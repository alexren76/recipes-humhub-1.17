<?php

use humhub\modules\comment\widgets\Comments;
use humhub\modules\like\widgets\LikeLink;
use humhub\modules\recipes\assets\RecipesAsset;
use humhub\modules\recipes\models\Allergens;
use humhub\modules\recipes\models\Recipe;
use yii\helpers\Html;

/* @var $this \humhub\components\View */
/* @var $recipe Recipe */
/* @var $canEdit bool */

RecipesAsset::register($this);
$t = static fn(string $m): string => Yii::t('RecipesModule.base', $m);
$container = $recipe->content->container;
$base = (int) $recipe->base_servings ?: 4;
$pdfUrl = $container->createUrl('/recipes/recipe/pdf', ['id' => $recipe->id]);
$images = $recipe->getImages();
$videoFiles = $recipe->getVideoFiles();
$embeds = $recipe->getVideoEmbeds();
$ingredients = $recipe->getIngredientList();
$steps = $recipe->getStepList();
$total = (int) $recipe->prep_time + (int) $recipe->cook_time;
$hasCook = $recipe->cook_method || $recipe->cook_temp || $recipe->cook_time || trim((string) $recipe->cook_notes) !== '';
?>
<div class="rcp-wrap rcp-scalable" data-base="<?= $base ?>"
     data-label-one="<?= Html::encode($t('persona')) ?>" data-label-many="<?= Html::encode($t('persone')) ?>">

    <div class="rcp-panel">
        <h2 class="rcp-h2">🍳 <?= Html::encode($recipe->title) ?></h2>
        <div class="rcp-chips">
            <?php if ($recipe->category): ?><span class="rcp-chip"><?= Html::encode($recipe->category) ?></span><?php endif; ?>
            <span class="rcp-chip"><?= $t('Difficoltà') ?>: <?= Html::encode(Recipe::difficulties()[$recipe->difficulty] ?? '') ?></span>
            <?php if ($recipe->prep_time): ?><span class="rcp-chip"><?= $t('Preparazione') ?>: <?= (int) $recipe->prep_time ?> min</span><?php endif; ?>
            <?php if ($recipe->cook_time): ?><span class="rcp-chip"><?= $t('Cottura') ?>: <?= (int) $recipe->cook_time ?> min</span><?php endif; ?>
            <?php if ($total): ?><span class="rcp-chip">⏱️ <?= $t('Totale') ?>: <?= $total ?> min</span><?php endif; ?>
        </div>

        <div class="rcp-actions">
            <?= Html::a('📄 ' . $t('Scarica PDF'), $pdfUrl, [
                'class' => 'btn btn-default rcp-pdf-link', 'data-href' => $pdfUrl, 'data-pjax-prevent' => '1',
            ]) ?>
            <?php if ($canEdit): ?>
                <?= Html::a($t('Modifica'), $container->createUrl('/recipes/recipe/edit', ['id' => $recipe->id]), ['class' => 'btn btn-default']) ?>
                <?= Html::a($t('Elimina'), $container->createUrl('/recipes/recipe/delete', ['id' => $recipe->id]), [
                    'class' => 'btn btn-danger', 'data-method' => 'post', 'data-confirm' => $t('Eliminare definitivamente questa ricetta?'), 'data-pjax-prevent' => '1',
                ]) ?>
            <?php endif; ?>
            <?= Html::a($t('Tutte le ricette'), $container->createUrl('/recipes/recipe/index'), ['class' => 'btn btn-link']) ?>
        </div>

        <?php if (trim((string) $recipe->description) !== ''): ?>
            <p><?= nl2br(Html::encode($recipe->description)) ?></p>
        <?php endif; ?>

        <?php if ($images): ?>
            <div class="rcp-gallery">
                <?php foreach ($images as $m): ?>
                    <figure class="rcp-figure">
                        <a href="<?= Html::encode($recipe->mediaUrl($m)) ?>" data-ui-gallery="recipe-<?= (int) $recipe->id ?>" data-pjax-prevent="1">
                            <img src="<?= Html::encode($recipe->mediaUrl($m)) ?>" alt="<?= Html::encode($m->caption) ?>" loading="lazy">
                        </a>
                        <?php if (trim((string) $m->caption) !== ''): ?>
                            <figcaption><?= Html::encode($m->caption) ?></figcaption>
                        <?php endif; ?>
                    </figure>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($videoFiles || $embeds): ?>
            <div class="rcp-videos">
                <?php foreach ($videoFiles as $m): ?>
                    <div>
                        <div class="rcp-video-frame"><video controls preload="metadata" src="<?= Html::encode($recipe->mediaUrl($m)) ?>"></video></div>
                        <?php if (trim((string) $m->caption) !== ''): ?><div class="rcp-muted"><?= Html::encode($m->caption) ?></div><?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <?php foreach ($embeds as $v): ?>
                    <?php if ($v['type'] === 'iframe'): ?>
                        <div class="rcp-video-frame"><iframe src="<?= Html::encode($v['src']) ?>" allowfullscreen loading="lazy"
                                 allow="accelerometer; encrypted-media; picture-in-picture" referrerpolicy="strict-origin-when-cross-origin"></iframe></div>
                    <?php elseif ($v['type'] === 'video'): ?>
                        <div class="rcp-video-frame"><video controls preload="metadata" src="<?= Html::encode($v['src']) ?>"></video></div>
                    <?php else: ?>
                        <div><a href="<?= Html::encode($v['url']) ?>" target="_blank" rel="noopener noreferrer">▶ <?= Html::encode($v['url']) ?></a></div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($recipe->getAllergenList()): ?>
        <div class="rcp-panel">
            <h3 class="rcp-section-title">⚠️ <?= $t('Allergeni') ?></h3>
            <div class="rcp-allergens"><?= Allergens::html($recipe->getAllergenList()) ?></div>
        </div>
    <?php endif; ?>

    <div class="rcp-panel">
        <h3 class="rcp-section-title">🧂 <?= $t('Ingredienti') ?></h3>
        <div class="rcp-dose">
            <span><?= $t('Dosi per') ?></span>
            <button type="button" class="btn btn-default rcp-servings-minus" aria-label="−">−</button>
            <input type="number" min="1" max="500" class="form-control rcp-servings-input" value="<?= $base ?>">
            <button type="button" class="btn btn-default rcp-servings-plus" aria-label="+">+</button>
            <span class="rcp-servings-label"><?= $base === 1 ? $t('persona') : $t('persone') ?></span>
            <button type="button" class="btn btn-link rcp-servings-reset"><?= $t('Ripristina') ?></button>
        </div>
        <?php if (!$ingredients): ?>
            <p class="rcp-muted"><?= $t('Nessun ingrediente inserito.') ?></p>
        <?php else: ?>
            <ul class="rcp-ingredients">
                <?php foreach ($ingredients as $ing): ?>
                    <?php
                    $qty = $ing['qty'] ?? null;
                    $unit = (string) ($ing['unit'] ?? '');
                    $hasQty = is_numeric($qty);
                    [$qt, $un] = $hasQty ? Recipe::formatAmount((float) $qty, $unit) : ['', $unit];
                    ?>
                    <li class="rcp-ing"<?= $hasQty ? ' data-qty="' . Html::encode((string) $qty) . '" data-unit="' . Html::encode($unit) . '"' : '' ?>>
                        <span class="rcp-qty"><?= Html::encode($qt) ?></span>
                        <span class="rcp-unit"><?= Html::encode($un) ?></span>
                        <span class="rcp-name"><?= Html::encode($ing['name'] ?? '') ?></span>
                        <?php if (!empty($ing['note'])): ?><span class="rcp-muted">(<?= Html::encode($ing['note']) ?>)</span><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <?php if ($hasCook): ?>
        <div class="rcp-panel">
            <h3 class="rcp-section-title">🔥 <?= $t('Impostazioni di cottura') ?></h3>
            <div class="rcp-cook">
                <?php if ($recipe->cook_method): ?><div class="rcp-cook-item"><span class="rcp-muted"><?= $t('Metodo') ?></span><b><?= Html::encode($recipe->cook_method) ?></b></div><?php endif; ?>
                <?php if ($recipe->cook_temp): ?><div class="rcp-cook-item"><span class="rcp-muted"><?= $t('Temperatura') ?></span><b>🌡️ <?= (int) $recipe->cook_temp ?> °C</b></div><?php endif; ?>
                <?php if ($recipe->cook_time): ?><div class="rcp-cook-item"><span class="rcp-muted"><?= $t('Tempo di cottura') ?></span><b>⏱️ <?= (int) $recipe->cook_time ?> min</b></div><?php endif; ?>
            </div>
            <?php if (trim((string) $recipe->cook_notes) !== ''): ?>
                <p style="margin-top:12px"><?= nl2br(Html::encode($recipe->cook_notes)) ?></p>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($steps): ?>
        <div class="rcp-panel">
            <h3 class="rcp-section-title">👩‍🍳 <?= $t('Preparazione') ?></h3>
            <ol class="rcp-steps">
                <?php foreach ($steps as $s): ?><li><?= Html::encode($s) ?></li><?php endforeach; ?>
            </ol>
        </div>
    <?php endif; ?>

    <?php if (trim((string) $recipe->chef_tips) !== ''): ?>
        <div class="rcp-panel">
            <h3 class="rcp-section-title">💡 <?= $t('Consigli dello chef') ?></h3>
            <div class="rcp-tips"><?= nl2br(Html::encode($recipe->chef_tips)) ?></div>
        </div>
    <?php endif; ?>

    <div class="rcp-panel rcp-social">
        <?= LikeLink::widget(['object' => $recipe]) ?>
        <?= Comments::widget(['object' => $recipe]) ?>
    </div>
</div>
