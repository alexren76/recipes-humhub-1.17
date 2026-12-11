<?php

namespace humhub\modules\recipes\models;

use humhub\modules\content\components\ContentActiveRecord;
use humhub\modules\recipes\widgets\WallEntry;
use Yii;

/**
 * @property int $id
 * @property string $title
 * @property string $description
 * @property string $category
 * @property string $difficulty
 * @property int|null $prep_time minuti
 * @property int|null $cook_time minuti
 * @property int $base_servings
 * @property string $ingredients JSON [{qty,unit,name,note}]
 * @property string $steps
 * @property string $allergens chiavi separate da virgola
 * @property string $cook_method
 * @property int|null $cook_temp gradi Celsius
 * @property string $cook_notes
 * @property string $chef_tips
 * @property string $video_urls un URL per riga
 *
 * @property RecipeMedia[] $media
 */
class Recipe extends ContentActiveRecord
{
    public $wallEntryClass = WallEntry::class;

    public static function tableName()
    {
        return 'recipes_recipe';
    }

    public function rules()
    {
        return [
            [['title'], 'required'],
            [['title'], 'string', 'max' => 200],
            [['category', 'cook_method'], 'string', 'max' => 100],
            [['description', 'steps', 'chef_tips', 'cook_notes', 'video_urls', 'ingredients'], 'string'],
            [['difficulty'], 'in', 'range' => array_keys(self::difficulties())],
            [['prep_time', 'cook_time', 'cook_temp'], 'default', 'value' => null],
            [['prep_time', 'cook_time', 'cook_temp'], 'integer', 'min' => 0, 'max' => 100000],
            [['base_servings'], 'default', 'value' => 4],
            [['base_servings'], 'integer', 'min' => 1, 'max' => 500],
            [['allergenList'], 'safe'],
        ];
    }

    public function attributeLabels()
    {
        $t = static fn(string $m): string => Yii::t('RecipesModule.base', $m);
        return [
            'title' => $t('Titolo'),
            'description' => $t('Descrizione'),
            'category' => $t('Categoria'),
            'difficulty' => $t('Difficoltà'),
            'prep_time' => $t('Preparazione (min)'),
            'cook_time' => $t('Cottura (min)'),
            'base_servings' => $t('Persone'),
            'steps' => $t('Preparazione'),
            'cook_method' => $t('Metodo di cottura'),
            'cook_temp' => $t('Temperatura (°C)'),
            'cook_notes' => $t('Note di cottura'),
            'chef_tips' => $t('Consigli dello chef'),
            'video_urls' => $t('Video (link)'),
        ];
    }

    /* ---------- ContentActiveRecord ---------- */

    public function getContentName()
    {
        return Yii::t('RecipesModule.base', 'Ricetta');
    }

    public function getContentDescription()
    {
        return (string) $this->title;
    }

    public function beforeDelete()
    {
        foreach ($this->media as $m) {
            $m->deleteWithFile();
        }
        return parent::beforeDelete();
    }

    /* ---------- Liste di scelta ---------- */

    public static function difficulties(): array
    {
        $t = static fn(string $m): string => Yii::t('RecipesModule.base', $m);
        return ['facile' => $t('Facile'), 'media' => $t('Media'), 'difficile' => $t('Difficile')];
    }

    public static function cookMethods(): array
    {
        return ['Forno statico', 'Forno ventilato', 'Fornello', 'Pentola a pressione', 'Friggitrice ad aria',
            'Griglia / BBQ', 'Bagnomaria', 'Slow cooker', 'Microonde', 'Vapore', 'Senza cottura'];
    }

    public static function units(): array
    {
        return ['g', 'kg', 'ml', 'l', 'cl', 'cucchiaio', 'cucchiaino', 'tazza', 'pizzico', 'spicchio', 'fetta', 'foglia', 'rametto', 'pz'];
    }

    /* ---------- Allergeni ---------- */

    public function getAllergenList(): array
    {
        return array_values(array_filter(explode(',', (string) $this->allergens)));
    }

    public function setAllergenList($value)
    {
        $valid = array_keys(Allergens::all());
        $this->allergens = implode(',', array_values(array_intersect((array) $value, $valid)));
    }

    /* ---------- Ingredienti ---------- */

    public function getIngredientList(): array
    {
        $list = json_decode((string) $this->ingredients, true);
        return is_array($list) ? $list : [];
    }

    public static function encodeIngredients(array $qtys, array $units, array $names, array $notes): string
    {
        $out = [];
        foreach ($names as $i => $name) {
            $name = trim((string) $name);
            if ($name === '') {
                continue;
            }
            $raw = trim((string) ($qtys[$i] ?? ''));
            $unit = trim((string) ($units[$i] ?? ''));
            $qty = self::parseQuantity($raw);
            if ($qty === null && $raw !== '') {
                $unit = trim($raw . ' ' . $unit); // es. "q.b."
            }
            $out[] = [
                'qty' => $qty,
                'unit' => mb_substr($unit, 0, 30),
                'name' => mb_substr($name, 0, 200),
                'note' => mb_substr(trim((string) ($notes[$i] ?? '')), 0, 200),
            ];
        }
        return json_encode($out, JSON_UNESCAPED_UNICODE);
    }

    public static function parseQuantity($value): ?float
    {
        $v = trim((string) $value);
        if ($v === '') {
            return null;
        }
        $v = strtr($v, ['½' => ' 1/2', '¼' => ' 1/4', '¾' => ' 3/4', ',' => '.']);
        $v = trim($v);
        if (preg_match('/^(\d+)\s+(\d+)\/(\d+)$/', $v, $m) && (int) $m[3] > 0) {
            return (float) $m[1] + $m[2] / $m[3];
        }
        if (preg_match('/^(\d+)\/(\d+)$/', $v, $m) && (int) $m[2] > 0) {
            return $m[1] / $m[2];
        }
        return is_numeric($v) ? (float) $v : null;
    }

    /**
     * Formatta una quantità (con conversione g->kg, ml->l). Stessa logica di recipes.js.
     * @return array [testo, unità]
     */
    public static function formatAmount(float $qty, string $unit): array
    {
        $u = mb_strtolower(trim($unit));
        if ($u === 'g' && $qty >= 1000) {
            $qty /= 1000;
            $unit = 'kg';
        } elseif ($u === 'ml' && $qty >= 1000) {
            $qty /= 1000;
            $unit = 'l';
        } elseif ($u === 'kg' && $qty < 1) {
            $qty *= 1000;
            $unit = 'g';
        } elseif ($u === 'l' && $qty < 1) {
            $qty *= 1000;
            $unit = 'ml';
        }
        $dec = $qty >= 100 ? 0 : ($qty >= 10 ? 1 : 2);
        $s = number_format($qty, $dec, ',', '');
        if (strpos($s, ',') !== false) {
            $s = rtrim(rtrim($s, '0'), ',');
        }
        return [$s, $unit];
    }

    /* ---------- Passaggi ---------- */

    public function getStepList(): array
    {
        $steps = [];
        foreach (preg_split('/\R+/', trim((string) $this->steps), -1, PREG_SPLIT_NO_EMPTY) as $line) {
            $line = trim(preg_replace('/^\s*(\d+[\.\)]|[-•*])\s*/u', '', $line));
            if ($line !== '') {
                $steps[] = $line;
            }
        }
        return $steps;
    }

    /* ---------- Media ---------- */

    public function getMedia()
    {
        return $this->hasMany(RecipeMedia::class, ['recipe_id' => 'id'])->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC]);
    }

    /** @return RecipeMedia[] */
    public function getImages(): array
    {
        return array_values(array_filter($this->media, static fn($m) => $m->kind === RecipeMedia::KIND_IMAGE));
    }

    /** @return RecipeMedia[] */
    public function getVideoFiles(): array
    {
        return array_values(array_filter($this->media, static fn($m) => $m->kind === RecipeMedia::KIND_VIDEO));
    }

    public function mediaUrl(RecipeMedia $media): string
    {
        return $this->content->container->createUrl('/recipes/recipe/media', ['id' => $media->id]);
    }

    public function getViewUrl(): string
    {
        return $this->content->container->createUrl('/recipes/recipe/view', ['id' => $this->id]);
    }

    /** Link video esterni: YouTube/Vimeo (iframe), file diretti (video), altro (link). */
    public function getVideoEmbeds(): array
    {
        $out = [];
        foreach (preg_split('/\R+/', (string) $this->video_urls, -1, PREG_SPLIT_NO_EMPTY) as $line) {
            $url = trim($line);
            if (!preg_match('#^https?://#i', $url)) {
                continue;
            }
            if (preg_match('#(?:youtube\.com/(?:watch\?(?:[^\s]*&)?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})#', $url, $m)) {
                $out[] = ['type' => 'iframe', 'src' => 'https://www.youtube-nocookie.com/embed/' . $m[1], 'url' => $url];
            } elseif (preg_match('#vimeo\.com/(?:video/)?(\d+)#', $url, $m)) {
                $out[] = ['type' => 'iframe', 'src' => 'https://player.vimeo.com/video/' . $m[1], 'url' => $url];
            } elseif (preg_match('#\.(mp4|webm|ogv)(\?.*)?$#i', $url)) {
                $out[] = ['type' => 'video', 'src' => $url, 'url' => $url];
            } else {
                $out[] = ['type' => 'link', 'src' => $url, 'url' => $url];
            }
        }
        return $out;
    }
}
