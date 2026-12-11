<?php

namespace humhub\modules\recipes\models;

use humhub\components\ActiveRecord;
use Yii;

/**
 * @property int $id
 * @property int $recipe_id
 * @property string $file_guid identificativo casuale del file su disco
 * @property string $file_name nome originale
 * @property string $mime_type
 * @property string $kind image|video
 * @property string $caption
 * @property int $sort_order
 */
class RecipeMedia extends ActiveRecord
{
    const KIND_IMAGE = 'image';
    const KIND_VIDEO = 'video';

    public static function tableName()
    {
        return 'recipes_media';
    }

    public function rules()
    {
        return [
            [['recipe_id', 'file_guid'], 'required'],
            [['kind'], 'in', 'range' => [self::KIND_IMAGE, self::KIND_VIDEO]],
            [['caption'], 'string', 'max' => 500],
            [['file_name'], 'string', 'max' => 255],
            [['mime_type'], 'string', 'max' => 100],
            [['sort_order'], 'integer'],
        ];
    }

    /** Percorso del file: protected/runtime/recipes/<2 caratteri>/<guid> (fuori dalla webroot). */
    public function getPath(): string
    {
        $guid = preg_replace('/[^a-f0-9]/', '', (string) $this->file_guid);
        return Yii::getAlias('@runtime/recipes') . '/' . substr($guid, 0, 2) . '/' . $guid;
    }

    public function getRecipe()
    {
        return $this->hasOne(Recipe::class, ['id' => 'recipe_id']);
    }

    public function deleteWithFile()
    {
        $path = $this->getPath();
        if (is_file($path)) {
            @unlink($path);
        }
        return $this->delete();
    }
}
