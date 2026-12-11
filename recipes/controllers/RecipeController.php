<?php

namespace humhub\modules\recipes\controllers;

use humhub\modules\content\components\ContentContainerController;
use humhub\modules\content\models\Content;
use humhub\modules\content\permissions\CreatePublicContent;
use humhub\modules\recipes\components\RecipePdf;
use humhub\modules\recipes\models\Recipe;
use humhub\modules\recipes\models\RecipeMedia;
use humhub\modules\recipes\permissions\CreateRecipe;
use Yii;
use yii\base\UserException;
use yii\data\ActiveDataProvider;
use yii\helpers\FileHelper;
use yii\helpers\Inflector;
use yii\helpers\Url;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\web\UploadedFile;

class RecipeController extends ContentContainerController
{
    public function getAccessRules()
    {
        return [
            ['login' => ['edit', 'delete']],
        ];
    }

    public function actionIndex()
    {
        $q = trim((string) Yii::$app->request->get('q', ''));
        $query = Recipe::find()->contentContainer($this->contentContainer)->readable();
        if ($q !== '') {
            $query->andWhere(['or',
                ['like', 'recipes_recipe.title', $q],
                ['like', 'recipes_recipe.category', $q],
                ['like', 'recipes_recipe.ingredients', $q],
            ]);
        }
        $query->orderBy(['content.created_at' => SORT_DESC]);

        $provider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 12],
        ]);

        return $this->render('index', [
            'provider' => $provider,
            'container' => $this->contentContainer,
            'canCreate' => $this->canCreate(),
            'q' => $q,
        ]);
    }

    public function actionView($id)
    {
        $recipe = $this->findRecipe($id);

        return $this->render('view', [
            'recipe' => $recipe,
            'canEdit' => $recipe->content->canEdit(),
        ]);
    }

    public function actionEdit($id = null)
    {
        if ($id) {
            $recipe = $this->findRecipe($id);
            if (!$recipe->content->canEdit()) {
                throw new ForbiddenHttpException();
            }
        } else {
            if (!$this->canCreate()) {
                throw new ForbiddenHttpException();
            }
            $recipe = new Recipe($this->contentContainer);
            $recipe->base_servings = 4;
            $recipe->difficulty = 'media';
        }

        $request = Yii::$app->request;
        if ($request->isPost) {
            $recipe->load($request->post());
            $recipe->ingredients = Recipe::encodeIngredients(
                (array) $request->post('ing_qty', []),
                (array) $request->post('ing_unit', []),
                (array) $request->post('ing_name', []),
                (array) $request->post('ing_note', [])
            );
            if ($this->canPublic()) {
                $recipe->content->visibility = $request->post('public') ? Content::VISIBILITY_PUBLIC : Content::VISIBILITY_PRIVATE;
            }

            $transaction = Yii::$app->db->beginTransaction();
            try {
                if ($recipe->save()) {
                    $this->saveMedia($recipe);
                    $transaction->commit();
                    $this->view->saved();
                    return $this->redirect($recipe->getViewUrl());
                }
                $this->rollback($transaction);
            } catch (UserException $e) {
                $this->rollback($transaction);
                $recipe->addError('title', $e->getMessage());
            } catch (\Throwable $e) {
                $this->rollback($transaction);
                Yii::error($e, 'recipes');
                $recipe->addError('title', Yii::t('RecipesModule.base', 'Errore durante il salvataggio della ricetta.') . ' [' . get_class($e) . ': ' . $e->getMessage() . ']');
            }
        }

        return $this->render('edit', [
            'recipe' => $recipe,
            'container' => $this->contentContainer,
            'canPublic' => $this->canPublic(),
        ]);
    }

    public function actionDelete($id)
    {
        $this->forcePostRequest();
        $recipe = $this->findRecipe($id);
        if (!$recipe->content->canEdit()) {
            throw new ForbiddenHttpException();
        }
        $recipe->delete();
        return $this->redirect($this->contentContainer->createUrl('/recipes/recipe/index'));
    }

    /** Serve foto e video inline (con supporto Range per il seek dei video). */
    public function actionMedia($id)
    {
        $media = RecipeMedia::findOne((int) $id);
        if (!$media) {
            throw new NotFoundHttpException();
        }
        $this->findRecipe($media->recipe_id); // verifica contenitore e permessi di lettura

        $path = $media->getPath();
        if (!is_file($path)) {
            throw new NotFoundHttpException();
        }
        $mime = FileHelper::getMimeType($path) ?: $media->mime_type;
        if (!preg_match('#^(image/(jpeg|png|gif|webp)|video/(mp4|webm|ogg))$#', (string) $mime)) {
            throw new NotFoundHttpException();
        }

        return Yii::$app->response->sendFile($path, $media->file_name ?: basename($path), ['inline' => true, 'mimeType' => $mime]);
    }

    public function actionPdf($id, $servings = 0)
    {
        $recipe = $this->findRecipe($id);
        $servings = (int) $servings;
        if ($servings < 1) {
            $servings = (int) $recipe->base_servings ?: 4;
        }
        $servings = min($servings, 500);

        $author = $recipe->content->createdBy ? $recipe->content->createdBy->displayName : '';
        $pdf = (new RecipePdf($recipe, $servings, Url::to($recipe->getViewUrl(), true), (string) $author))->render();

        $name = Inflector::slug((string) $recipe->title) ?: 'ricetta';
        return Yii::$app->response->sendContentAsFile($pdf, $name . '.pdf', ['mimeType' => 'application/pdf', 'inline' => false]);
    }

    /* ---------------------------------------------------------------- */

    private function rollback($transaction): void
    {
        try {
            if ($transaction && $transaction->getIsActive()) {
                $transaction->rollBack();
            }
        } catch (\Throwable $e) {
            Yii::error($e, 'recipes');
        }
    }

    private function canCreate(): bool
    {
        return !Yii::$app->user->isGuest && $this->contentContainer->permissionManager->can(new CreateRecipe());
    }

    private function canPublic(): bool
    {
        return $this->contentContainer->permissionManager->can(new CreatePublicContent());
    }

    private function findRecipe($id): Recipe
    {
        $recipe = Recipe::find()->contentContainer($this->contentContainer)->readable()
            ->andWhere(['recipes_recipe.id' => (int) $id])->one();
        if (!$recipe) {
            throw new NotFoundHttpException(Yii::t('RecipesModule.base', 'Ricetta non trovata.'));
        }
        return $recipe;
    }

    private function saveMedia(Recipe $recipe): void
    {
        $request = Yii::$app->request;
        $captions = (array) $request->post('media_caption', []);
        $remove = array_map('intval', (array) $request->post('media_remove', []));

        foreach ($recipe->media as $m) {
            if (in_array((int) $m->id, $remove, true)) {
                $m->deleteWithFile();
                continue;
            }
            if (array_key_exists($m->id, $captions)) {
                $m->caption = mb_substr(trim((string) $captions[$m->id]), 0, 500);
                $m->save(false);
            }
        }

        $this->saveUploads($recipe, 'new_images', 'new_caption', RecipeMedia::KIND_IMAGE,
            ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
        $this->saveUploads($recipe, 'new_videos', 'new_video_caption', RecipeMedia::KIND_VIDEO,
            ['video/mp4', 'video/webm', 'video/ogg']);
    }

    private function saveUploads(Recipe $recipe, string $fileField, string $captionField, string $kind, array $mimes): void
    {
        $captions = (array) Yii::$app->request->post($captionField, []);
        $order = (int) RecipeMedia::find()->where(['recipe_id' => $recipe->id])->max('sort_order');

        foreach (array_keys($captions) as $k) {
            $upload = UploadedFile::getInstanceByName($fileField . '[' . $k . ']');
            if (!$upload || $upload->error !== UPLOAD_ERR_OK) {
                continue;
            }
            $mime = FileHelper::getMimeType($upload->tempName) ?: $upload->type;
            if (!in_array($mime, $mimes, true)) {
                throw new UserException(Yii::t('RecipesModule.base', 'Formato file non consentito: {name}', ['name' => $upload->name]));
            }

            $media = new RecipeMedia([
                'recipe_id' => $recipe->id,
                'file_guid' => bin2hex(random_bytes(16)),
                'file_name' => mb_substr((string) $upload->name, 0, 255),
                'mime_type' => $mime,
                'kind' => $kind,
                'caption' => mb_substr(trim((string) $captions[$k]), 0, 500),
                'sort_order' => ++$order,
            ]);
            FileHelper::createDirectory(dirname($media->getPath()));
            if (!$upload->saveAs($media->getPath())) {
                throw new UserException(Yii::t('RecipesModule.base', 'Impossibile salvare il file: {name}', ['name' => $upload->name]));
            }
            $media->save(false);
        }
    }
}
