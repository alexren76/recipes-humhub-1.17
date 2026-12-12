<?php

namespace humhub\modules\recipes\widgets;

use humhub\modules\content\widgets\stream\WallStreamModuleEntryWidget;
use Yii;
use yii\helpers\Html;

class WallEntry extends WallStreamModuleEntryWidget
{
    public $editRoute = '/recipes/recipe/edit';

    public function init(): void
    {
        parent::init();
        $const = static::class . '::EDIT_MODE_NEW_WINDOW';
        if (property_exists($this, 'editMode') && defined($const)) {
            $this->editMode = constant($const);
        }
    }

    /** Titolo mostrato nell'intestazione della voce dello stream (metodo astratto del widget padre). */
    public function getTitle(): string
    {
        return (string) ($this->model->title ?? '');
    }

    /** Icona accanto al titolo nello stream. */
    public function getIcon(): string
    {
        return 'cutlery';
    }

    protected function renderContent(): string
    {
        try {
            return (string) $this->render('wallEntry', ['recipe' => $this->model]);
        } catch (\Throwable $e) {
            Yii::error($e, 'recipes');
            return Html::encode(YII_DEBUG ? $e->getMessage() : Yii::t('RecipesModule.base', 'Impossibile mostrare questa ricetta.'));
        }
    }
}

