<?php

use humhub\modules\recipes\assets\RecipesAsset;
use humhub\modules\recipes\models\Allergens;
use humhub\modules\recipes\models\Recipe;
use yii\helpers\Html;

/* @var $this \humhub\components\View */
/* @var $recipe Recipe */
/* @var $container \humhub\modules\content\components\ContentContainerActiveRecord */
/* @var $canPublic bool */

RecipesAsset::register($this);
$t = static fn(string $m): string => Yii::t('RecipesModule.base', $m);

$ingredients = $recipe->getIngredientList();
if (!$ingredients) {
    $ingredients = [['qty' => null, 'unit' => '', 'name' => '', 'note' => ''], ['qty' => null, 'unit' => '', 'name' => '', 'note' => ''], ['qty' => null, 'unit' => '', 'name' => '', 'note' => '']];
}
$cancelUrl = $recipe->isNewRecord
    ? $container->createUrl('/recipes/recipe/index')
    : $container->createUrl('/recipes/recipe/view', ['id' => $recipe->id]);
$formUrl = $container->createUrl('/recipes/recipe/edit', $recipe->isNewRecord ? [] : ['id' => $recipe->id]);
$allergenItems = [];
foreach (Allergens::all() as $key => $a) {
    $allergenItems[$key] = $a;
}
?>
<div class="rcp-wrap rcp-form">
    <div class="rcp-head">
        <h2 class="rcp-h2">🍳 <?= $recipe->isNewRecord ? $t('Nuova ricetta') : $t('Modifica ricetta') ?></h2>
    </div>

    <?php if ($recipe->hasErrors()): ?>
        <div class="alert alert-danger"><?= Html::errorSummary($recipe, ['header' => '']) ?></div>
    <?php endif; ?>

    <?= Html::beginForm($formUrl, 'post', ['enctype' => 'multipart/form-data', 'id' => 'rcp-form']) ?>

    <!-- Dati generali -->
    <div class="rcp-panel">
        <h3 class="rcp-section-title"><?= $t('Dati generali') ?></h3>
        <label class="rcp-label"><?= $t('Titolo') ?> *</label>
        <?= Html::textInput('Recipe[title]', $recipe->title, ['class' => 'form-control', 'maxlength' => 200, 'required' => true]) ?>

        <label class="rcp-label"><?= $t('Descrizione') ?></label>
        <?= Html::textarea('Recipe[description]', $recipe->description, ['class' => 'form-control', 'rows' => 3]) ?>

        <div class="rcp-form-grid">
            <div>
                <label class="rcp-label"><?= $t('Categoria') ?></label>
                <?= Html::textInput('Recipe[category]', $recipe->category, ['class' => 'form-control', 'list' => 'rcp-categories', 'maxlength' => 100]) ?>
                <datalist id="rcp-categories">
                    <?php foreach (['Antipasti', 'Primi', 'Secondi', 'Contorni', 'Dolci', 'Pizze e lievitati', 'Zuppe', 'Salse', 'Bevande'] as $c): ?>
                        <option value="<?= Html::encode($c) ?>">
                    <?php endforeach; ?>
                </datalist>
            </div>
            <div>
                <label class="rcp-label"><?= $t('Difficoltà') ?></label>
                <?= Html::dropDownList('Recipe[difficulty]', $recipe->difficulty, Recipe::difficulties(), ['class' => 'form-control']) ?>
            </div>
            <div>
                <label class="rcp-label"><?= $t('Persone (dosi base)') ?></label>
                <?= Html::input('number', 'Recipe[base_servings]', $recipe->base_servings, ['class' => 'form-control', 'min' => 1, 'max' => 500]) ?>
            </div>
            <div>
                <label class="rcp-label"><?= $t('Preparazione (min)') ?></label>
                <?= Html::input('number', 'Recipe[prep_time]', $recipe->prep_time, ['class' => 'form-control', 'min' => 0]) ?>
            </div>
        </div>
    </div>

    <!-- Ingredienti -->
    <div class="rcp-panel">
        <h3 class="rcp-section-title">🧂 <?= $t('Ingredienti') ?></h3>
        <p class="rcp-muted"><?= $t('Le quantità vengono ricalcolate in base al numero di persone. Accettate: 250, 1,5, 1/2. Per "q.b." scrivilo nel campo quantità.') ?></p>
        <div id="rcp-ing-list">
            <?php foreach ($ingredients as $ing): ?>
                <div class="rcp-row rcp-ing-row">
                    <?= Html::textInput('ing_qty[]', isset($ing['qty']) && $ing['qty'] !== null ? str_replace('.', ',', (string) $ing['qty']) : '', ['class' => 'form-control rcp-in-qty', 'placeholder' => $t('Qtà')]) ?>
                    <?= Html::textInput('ing_unit[]', $ing['unit'] ?? '', ['class' => 'form-control rcp-in-unit', 'list' => 'rcp-units', 'placeholder' => $t('Unità')]) ?>
                    <?= Html::textInput('ing_name[]', $ing['name'] ?? '', ['class' => 'form-control rcp-in-name', 'placeholder' => $t('Ingrediente')]) ?>
                    <?= Html::textInput('ing_note[]', $ing['note'] ?? '', ['class' => 'form-control rcp-in-note', 'placeholder' => $t('Nota (facoltativa)')]) ?>
                    <button type="button" class="btn btn-default" data-rcp-remove aria-label="<?= Html::encode($t('Rimuovi')) ?>">✕</button>
                </div>
            <?php endforeach; ?>
        </div>
        <button type="button" class="btn btn-default" data-rcp-add="#rcp-tpl-ing" data-rcp-target="#rcp-ing-list">+ <?= $t('Aggiungi ingrediente') ?></button>
        <datalist id="rcp-units">
            <?php foreach (Recipe::units() as $u): ?><option value="<?= Html::encode($u) ?>"><?php endforeach; ?>
        </datalist>
    </div>

    <!-- Allergeni -->
    <div class="rcp-panel">
        <h3 class="rcp-section-title">⚠️ <?= $t('Allergeni') ?></h3>
        <?= Html::checkboxList('Recipe[allergenList]', $recipe->getAllergenList(), array_combine(array_keys($allergenItems), array_keys($allergenItems)), [
            'unselect' => '',
            'class' => 'rcp-allergen-grid',
            'item' => static function ($index, $key, $name, $checked, $value) use ($allergenItems) {
                $a = $allergenItems[$value];
                return '<label class="rcp-allergen-opt"><input type="checkbox" name="' . Html::encode($name) . '" value="' . Html::encode($value) . '"'
                    . ($checked ? ' checked' : '') . '> <span class="rcp-allergen-icon">' . $a['icon'] . '</span> ' . Html::encode($a['label']) . '</label>';
            },
        ]) ?>
    </div>

    <!-- Preparazione -->
    <div class="rcp-panel">
        <h3 class="rcp-section-title">👩‍🍳 <?= $t('Preparazione') ?></h3>
        <p class="rcp-muted"><?= $t('Un passaggio per riga: la numerazione è automatica.') ?></p>
        <?= Html::textarea('Recipe[steps]', $recipe->steps, ['class' => 'form-control', 'rows' => 8]) ?>
    </div>

    <!-- Cottura -->
    <div class="rcp-panel">
        <h3 class="rcp-section-title">🔥 <?= $t('Impostazioni di cottura') ?></h3>
        <div class="rcp-form-grid">
            <div>
                <label class="rcp-label"><?= $t('Metodo di cottura') ?></label>
                <?= Html::textInput('Recipe[cook_method]', $recipe->cook_method, ['class' => 'form-control', 'list' => 'rcp-methods', 'maxlength' => 100]) ?>
                <datalist id="rcp-methods">
                    <?php foreach (Recipe::cookMethods() as $m): ?><option value="<?= Html::encode($m) ?>"><?php endforeach; ?>
                </datalist>
            </div>
            <div>
                <label class="rcp-label"><?= $t('Temperatura (°C)') ?></label>
                <?= Html::input('number', 'Recipe[cook_temp]', $recipe->cook_temp, ['class' => 'form-control', 'min' => 0]) ?>
            </div>
            <div>
                <label class="rcp-label"><?= $t('Cottura (min)') ?></label>
                <?= Html::input('number', 'Recipe[cook_time]', $recipe->cook_time, ['class' => 'form-control', 'min' => 0]) ?>
            </div>
        </div>
        <label class="rcp-label"><?= $t('Note di cottura') ?></label>
        <?= Html::textarea('Recipe[cook_notes]', $recipe->cook_notes, ['class' => 'form-control', 'rows' => 3, 'placeholder' => $t('Preriscaldare, posizione della griglia, livello di fiamma...')]) ?>
    </div>

    <!-- Consigli -->
    <div class="rcp-panel">
        <h3 class="rcp-section-title">💡 <?= $t('Consigli dello chef') ?></h3>
        <?= Html::textarea('Recipe[chef_tips]', $recipe->chef_tips, ['class' => 'form-control', 'rows' => 4]) ?>
    </div>

    <!-- Foto -->
    <div class="rcp-panel">
        <h3 class="rcp-section-title">📷 <?= $t('Foto e commenti') ?></h3>
        <?php foreach ($recipe->getImages() as $m): ?>
            <div class="rcp-media-edit">
                <img class="rcp-thumb" src="<?= Html::encode($recipe->mediaUrl($m)) ?>" alt="">
                <?= Html::textInput('media_caption[' . $m->id . ']', $m->caption, ['class' => 'form-control', 'maxlength' => 500, 'placeholder' => $t('Commento alla foto')]) ?>
                <label><input type="checkbox" name="media_remove[]" value="<?= (int) $m->id ?>"> <?= $t('Rimuovi') ?></label>
            </div>
        <?php endforeach; ?>
        <div id="rcp-img-list" data-next="0"></div>
        <button type="button" class="btn btn-default" data-rcp-add="#rcp-tpl-img" data-rcp-target="#rcp-img-list">+ <?= $t('Aggiungi foto') ?></button>
        <p class="rcp-muted"><?= $t('Formati: JPG, PNG, GIF, WebP. Il limite di dimensione dipende dalle impostazioni file di HumHub e di PHP.') ?></p>
    </div>

    <!-- Video -->
    <div class="rcp-panel">
        <h3 class="rcp-section-title">🎬 <?= $t('Video') ?></h3>
        <label class="rcp-label"><?= $t('Link video (YouTube, Vimeo o file .mp4/.webm), uno per riga') ?></label>
        <?= Html::textarea('Recipe[video_urls]', $recipe->video_urls, ['class' => 'form-control', 'rows' => 3, 'placeholder' => 'https://www.youtube.com/watch?v=...']) ?>
        <?php foreach ($recipe->getVideoFiles() as $m): ?>
            <div class="rcp-media-edit" style="margin-top:8px">
                <span>🎞️</span>
                <?= Html::textInput('media_caption[' . $m->id . ']', $m->caption, ['class' => 'form-control', 'maxlength' => 500, 'placeholder' => $t('Titolo del video')]) ?>
                <label><input type="checkbox" name="media_remove[]" value="<?= (int) $m->id ?>"> <?= $t('Rimuovi') ?></label>
            </div>
        <?php endforeach; ?>
        <div id="rcp-vid-list" data-next="0" style="margin-top:8px"></div>
        <button type="button" class="btn btn-default" data-rcp-add="#rcp-tpl-vid" data-rcp-target="#rcp-vid-list">+ <?= $t('Carica un video') ?></button>
        <p class="rcp-muted"><?= $t('Formati: MP4, WebM, OGG. Per video pesanti è consigliato il link YouTube/Vimeo.') ?></p>
    </div>

    <div class="rcp-panel">
        <?php if ($canPublic): ?>
            <label><input type="checkbox" name="public" value="1" <?= $recipe->content->isPublic() ? 'checked' : '' ?>> <?= $t('Visibile pubblicamente') ?></label>
            <br><br>
        <?php endif; ?>
        <button type="submit" class="btn btn-primary"><?= $t('Salva ricetta') ?></button>
        <?= Html::a($t('Annulla'), $cancelUrl, ['class' => 'btn btn-default']) ?>
    </div>

    <?= Html::endForm() ?>

    <!-- Modelli per le righe dinamiche -->
    <template id="rcp-tpl-ing">
        <div class="rcp-row rcp-ing-row">
            <input type="text" name="ing_qty[]" class="form-control rcp-in-qty" placeholder="<?= Html::encode($t('Qtà')) ?>">
            <input type="text" name="ing_unit[]" class="form-control rcp-in-unit" list="rcp-units" placeholder="<?= Html::encode($t('Unità')) ?>">
            <input type="text" name="ing_name[]" class="form-control rcp-in-name" placeholder="<?= Html::encode($t('Ingrediente')) ?>">
            <input type="text" name="ing_note[]" class="form-control rcp-in-note" placeholder="<?= Html::encode($t('Nota (facoltativa)')) ?>">
            <button type="button" class="btn btn-default" data-rcp-remove>✕</button>
        </div>
    </template>
    <template id="rcp-tpl-img">
        <div class="rcp-row rcp-media-edit">
            <input type="file" name="new_images[__i__]" accept="image/jpeg,image/png,image/gif,image/webp">
            <input type="text" name="new_caption[__i__]" class="form-control" maxlength="500" placeholder="<?= Html::encode($t('Commento alla foto')) ?>">
            <button type="button" class="btn btn-default" data-rcp-remove>✕</button>
        </div>
    </template>
    <template id="rcp-tpl-vid">
        <div class="rcp-row rcp-media-edit">
            <input type="file" name="new_videos[__i__]" accept="video/mp4,video/webm,video/ogg">
            <input type="text" name="new_video_caption[__i__]" class="form-control" maxlength="500" placeholder="<?= Html::encode($t('Titolo del video')) ?>">
            <button type="button" class="btn btn-default" data-rcp-remove>✕</button>
        </div>
    </template>
</div>
